<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Contracts\NullStockReservationService;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Models\Approval;
use App\Modules\Service\Models\Estimate;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CustomerDecisionController extends Controller
{
    protected Authorizer $authorizer;

    protected Settings $settings;

    protected StockReservationService $stockService;

    public function __construct(Authorizer $authorizer, Settings $settings)
    {
        $this->authorizer = $authorizer;
        $this->settings = $settings;
        $this->stockService = app(NullStockReservationService::class);
    }

    public function create(WorkOrder $workOrder, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.approve'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        return view('service.approval.create', compact('workOrder', 'estimate'));
    }

    public function store(Request $request, WorkOrder $workOrder, Estimate $estimate)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'estimate.approve'), 403);

        if ($estimate->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'decided_by_name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'string', 'in:lisan,whatsapp,telepon,tertulis'],
            'note' => ['nullable', 'string'],
            'evidence_note' => ['nullable', 'string'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mencatat keputusan pelanggan atas estimasi',
            $request->ip(),
            function () use ($request, $workOrder, $estimate, $user) {
                if ($estimate->status !== 'sent') {
                    return back()->withErrors(['estimate' => 'Estimasi belum dalam status dikirim.']);
                }

                $decision = $request->input('decision');

                // Create approval record
                Approval::create([
                    'id' => (string) Str::uuid(),
                    'estimate_id' => $estimate->id,
                    'decision' => $decision,
                    'decided_by_name' => $request->input('decided_by_name'),
                    'channel' => $request->input('channel'),
                    'decided_at' => now(),
                    'recorded_by' => $user->id,
                    'note' => $request->input('note'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                if ($decision === 'approved') {
                    // Estimate sent -> approved
                    $estimate->update([
                        'status' => 'approved',
                        'updated_at' => now(),
                    ]);

                    // WO awaiting_approval -> approved
                    $workOrder->update([
                        'status' => 'approved',
                        'updated_at' => now(),
                    ]);

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'entity_type' => 'work_order',
                        'entity_id' => $workOrder->id,
                        'from_status' => 'awaiting_approval',
                        'to_status' => 'approved',
                        'changed_at' => now(),
                        'changed_by' => $user->id,
                        'reason' => 'Estimasi disetujui pelanggan',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    // Sync work_order_items from estimate items (snapshot harga)
                    $this->syncWorkOrderItems($workOrder, $estimate);

                    // Reserve stock via StockReservationService (null implementation for E4)
                    $result = $this->stockService->reserveForWorkOrder($workOrder);
                    if ($result->hasShortage) {
                        $workOrder->update(['status' => 'waiting_for_parts']);
                        DB::table('status_history')->insert([
                            'id' => (string) Str::uuid(),
                            'entity_type' => 'work_order',
                            'entity_id' => $workOrder->id,
                            'from_status' => 'approved',
                            'to_status' => 'waiting_for_parts',
                            'changed_at' => now(),
                            'changed_by' => $user->id,
                            'reason' => 'Stok tidak cukup untuk beberapa item',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                } else {
                    // Estimate sent -> rejected
                    $estimate->update([
                        'status' => 'rejected',
                        'updated_at' => now(),
                    ]);

                    // WO awaiting_approval -> cancelled (D-11: without cost)
                    $workOrder->update([
                        'status' => 'cancelled',
                        'cancel_reason' => 'Estimasi ditolak pelanggan: '.($request->input('note') ?? '-'),
                        'updated_at' => now(),
                    ]);

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'entity_type' => 'work_order',
                        'entity_id' => $workOrder->id,
                        'from_status' => 'awaiting_approval',
                        'to_status' => 'cancelled',
                        'changed_at' => now(),
                        'changed_by' => $user->id,
                        'reason' => 'Estimasi ditolak pelanggan',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        if ($request->input('decision') === 'approved') {
            return redirect()->route('service.work-orders.show', $workOrder)->with('success', 'Estimasi disetujui. WO menjadi Approved.');
        }

        return redirect()->route('service.work-orders.index')->with('success', 'Estimasi ditolak. WO dibatalkan.');
    }

    protected function syncWorkOrderItems(WorkOrder $workOrder, Estimate $estimate): void
    {
        $estimateItems = $estimate->items()->get();

        foreach ($estimateItems as $ei) {
            $costPrice = 0;
            if ($ei->item_type === 'barang' && $ei->sparepart_id) {
                $sp = Sparepart::where('id', $ei->sparepart_id)->first();
                $costPrice = $sp ? (int) $sp->cost_price : 0;
            }

            WorkOrderItem::create([
                'id' => (string) Str::uuid(),
                'branch_id' => $workOrder->branch_id,
                'work_order_id' => $workOrder->id,
                'estimate_item_id' => $ei->id,
                'item_type' => $ei->item_type,
                'service_id' => $ei->service_id,
                'sparepart_id' => $ei->sparepart_id,
                'description' => $ei->description,
                'qty' => $ei->qty,
                'unit_price' => $ei->unit_price,
                'cost_price' => $costPrice,
                'is_additional' => $estimate->version > 1,
                'is_done' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
