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
use Illuminate\Support\Str;

class EstimateRevisionController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(WorkOrder $workOrder, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.create'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $services = ServiceCatalog::where('branch_id', $workOrder->branch_id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        $spareparts = Sparepart::where('branch_id', $workOrder->branch_id)
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        $previousEstimates = $workOrder->estimates()->get();

        return view('service.estimate.revise', compact('workOrder', 'estimate', 'services', 'spareparts', 'previousEstimates'));
    }

    public function store(Request $request, WorkOrder $workOrder, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.create'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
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
            'Membuat revisi estimasi (versi baru)',
            $request->ip(),
            function () use ($workOrder, $estimate, $request) {
                // Mark previous approved/sent estimates as superseded
                Estimate::where('work_order_id', $workOrder->id)
                    ->whereIn('status', ['approved', 'sent'])
                    ->update(['status' => 'superseded', 'updated_at' => now()]);

                // If current estimate is draft/sent, mark as superseded too
                if (in_array($estimate->status, ['draft', 'sent'])) {
                    $estimate->update(['status' => 'superseded', 'updated_at' => now()]);
                }

                // Create new revision
                $lastVersion = Estimate::where('work_order_id', $workOrder->id)
                    ->max('version') ?? 0;

                $newEstimate = Estimate::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $workOrder->branch_id,
                    'work_order_id' => $workOrder->id,
                    'version' => $lastVersion + 1,
                    'status' => 'draft',
                    'total' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Copy all items from the previous approved estimate (kumulatif, N-05)
                $sourceEstimate = Estimate::where('work_order_id', $workOrder->id)
                    ->where('status', 'superseded')
                    ->orderBy('version', 'desc')
                    ->first();

                $sourceItems = [];
                if ($sourceEstimate) {
                    $sourceItems = $sourceEstimate->items()->get();
                } else {
                    // Fallback: copy from the estimate being revised
                    $sourceItems = $estimate->items()->get();
                }

                foreach ($sourceItems as $si) {
                    EstimateItem::create([
                        'id' => (string) Str::uuid(),
                        'estimate_id' => $newEstimate->id,
                        'item_type' => $si->item_type,
                        'service_id' => $si->service_id,
                        'sparepart_id' => $si->sparepart_id,
                        'description' => $si->description,
                        'qty' => $si->qty,
                        'unit_price' => $si->unit_price,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Apply new items from request (override or add new)
                foreach ($request->input('items') as $item) {
                    $unitPrice = (int) $item['unit_price'];

                    if ($item['item_type'] === 'jasa' && $item['service_id']) {
                        $svc = ServiceCatalog::where('id', $item['service_id'])->first();
                        if ($svc && empty($item['unit_price'])) {
                            $unitPrice = (int) $svc->default_price;
                        }
                    }

                    if ($item['item_type'] === 'barang' && $item['sparepart_id']) {
                        $sp = Sparepart::where('id', $item['sparepart_id'])->first();
                        if ($sp && empty($item['unit_price'])) {
                            $unitPrice = (int) $sp->sell_price;
                        }
                    }

                    // Check if this is a new item (not matching existing by description)
                    $existing = $sourceItems->first(fn ($s) => $s->description === $item['description']);

                    if ($existing) {
                        // Update existing item - mark as additional if qty changed
                        EstimateItem::where('id', $existing->id)
                            ->where('estimate_id', $newEstimate->id)
                            ->update([
                                'qty' => $item['qty'],
                                'unit_price' => $unitPrice,
                                'updated_at' => now(),
                            ]);
                    } else {
                        // New additional item
                        EstimateItem::create([
                            'id' => (string) Str::uuid(),
                            'estimate_id' => $newEstimate->id,
                            'item_type' => $item['item_type'],
                            'service_id' => $item['service_id'] ?? null,
                            'sparepart_id' => $item['sparepart_id'] ?? null,
                            'description' => $item['description'],
                            'qty' => $item['qty'],
                            'unit_price' => $unitPrice,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        );

        return back()->with('success', 'Revisi estimasi versi '.($request->input('version', 1)).' berhasil dibuat (draft).');
    }
}
