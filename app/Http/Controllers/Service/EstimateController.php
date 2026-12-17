<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Models\Estimate;
use App\Modules\Service\Models\EstimateItem;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Settings\Models\Service as ServiceCatalog;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EstimateController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $existingOpen = Estimate::where('work_order_id', $workOrder->id)
            ->whereIn('status', ['draft', 'sent'])
            ->first();

        if ($existingOpen) {
            return back()->with('info', 'Estimasi terbuka (draft/sent) sudah ada untuk WO ini.');
        }

        $services = ServiceCatalog::where('branch_id', $workOrder->branch_id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $spareparts = Sparepart::where('branch_id', $workOrder->branch_id)
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        return view('service.estimate.create', compact('workOrder', 'services', 'spareparts'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_type' => ['required', 'string', 'in:jasa,barang'],
            'items.*.service_id' => ['nullable', 'uuid'],
            'items.*.sparepart_id' => ['nullable', 'uuid'],
            'items.*.description' => ['required', 'string'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Membuat estimasi baru untuk WO',
            $request->ip(),
            function () use ($workOrder, $request) {
                $lastVersion = Estimate::where('work_order_id', $workOrder->id)
                    ->max('version') ?? 0;

                $estimate = Estimate::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $workOrder->branch_id,
                    'work_order_id' => $workOrder->id,
                    'version' => $lastVersion + 1,
                    'status' => 'draft',
                    'total' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($request->input('items') as $item) {
                    $unitPrice = (int) $item['unit_price'];

                    // Snapshot harga dari katalog jika belum ditentukan
                    if ($item['item_type'] === 'jasa' && $item['service_id'] && empty($item['unit_price'])) {
                        $svc = ServiceCatalog::where('id', $item['service_id'])->first();
                        $unitPrice = $svc ? (int) $svc->default_price : 0;
                    }

                    if ($item['item_type'] === 'barang' && $item['sparepart_id'] && empty($item['unit_price'])) {
                        $sp = Sparepart::where('id', $item['sparepart_id'])->first();
                        $unitPrice = $sp ? (int) $sp->sell_price : 0;
                    }

                    EstimateItem::create([
                        'id' => (string) Str::uuid(),
                        'estimate_id' => $estimate->id,
                        'item_type' => $item['item_type'],
                        'service_id' => $item['service_id'],
                        'sparepart_id' => $item['sparepart_id'],
                        'description' => $item['description'],
                        'qty' => $item['qty'],
                        'unit_price' => $unitPrice,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        return back()->with('success', 'Estimasi versi '.($request->input('version', 1)).' berhasil dibuat (draft).');
    }

    public function updateItems(Request $request, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.update'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        if ($estimate->status !== 'draft') {
            return back()->withErrors(['estimate' => 'Estimasi sudah dikirim. Buat revisi untuk mengubahnya.']);
        }

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['nullable', 'uuid'],
            'items.*.item_type' => ['required', 'string', 'in:jasa,barang'],
            'items.*.description' => ['required', 'string'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_price' => ['required', 'integer', 'min:0'],
            'items.*._method' => ['nullable', 'string', 'in:DELETE'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mengubah item estimasi',
            $request->ip(),
            function () use ($estimate, $request) {
                $existingIds = [];

                foreach ($request->input('items') as $item) {
                    if (! empty($item['_method']) && $item['_method'] === 'DELETE') {
                        if (! empty($item['id'])) {
                            EstimateItem::where('id', $item['id'])->where('estimate_id', $estimate->id)->delete();
                        }

                        continue;
                    }

                    if (! empty($item['id'])) {
                        EstimateItem::where('id', $item['id'])->where('estimate_id', $estimate->id)->update([
                            'item_type' => $item['item_type'],
                            'description' => $item['description'],
                            'qty' => $item['qty'],
                            'unit_price' => (int) $item['unit_price'],
                            'updated_at' => now(),
                        ]);
                        $existingIds[] = $item['id'];
                    } else {
                        EstimateItem::create([
                            'id' => (string) Str::uuid(),
                            'estimate_id' => $estimate->id,
                            'item_type' => $item['item_type'],
                            'service_id' => $item['service_id'] ?? null,
                            'sparepart_id' => $item['sparepart_id'] ?? null,
                            'description' => $item['description'],
                            'qty' => $item['qty'],
                            'unit_price' => (int) $item['unit_price'],
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }

                // Delete items not in the request
                EstimateItem::where('estimate_id', $estimate->id)
                    ->whereNotIn('id', $existingIds)
                    ->delete();
            }
        );

        return back()->with('success', 'Item estimasi berhasil diubah.');
    }

    public function send(WorkOrder $workOrder, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.update'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request = request();
        $request->validate([
            'sent_channel' => ['required', 'string', 'in:lisan,whatsapp,telepon,tertulis'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mengirim estimasi ke pelanggan',
            $request->ip(),
            function () use ($workOrder, $estimate, $request, $user) {
                if ($estimate->status !== 'draft') {
                    return back()->withErrors(['estimate' => 'Estimasi sudah dikirim.']);
                }

                $estimate->update([
                    'status' => 'sent',
                    'sent_at' => now(),
                    'sent_channel' => $request->input('sent_channel'),
                    'updated_at' => now(),
                ]);

                // WO draft -> awaiting_approval
                $workOrder->update([
                    'status' => 'awaiting_approval',
                    'updated_at' => now(),
                ]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => 'draft',
                    'to_status' => 'awaiting_approval',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'Estimasi dikirim ke pelanggan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Estimasi telah dikirim ke pelanggan.');
    }
}
