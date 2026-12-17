<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CancelWorkOrderController extends Controller
{
    protected Authorizer $authorizer;

    protected StockReservationService $stockService;

    public function __construct(Authorizer $authorizer, StockReservationService $stockService)
    {
        $this->authorizer = $authorizer;
        $this->stockService = $stockService;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $cancellable = ['draft', 'awaiting_approval', 'approved', 'waiting_for_parts', 'in_progress', 'invoiced'];
        if (! in_array($workOrder->status, $cancellable, true)) {
            return back()->withErrors(['status' => 'WO tidak dapat dibatalkan dari status ini.']);
        }

        return view('service.cancel.create', compact('workOrder'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'cancel_reason' => ['required', 'string'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Membatalkan WO: '.$request->input('cancel_reason'),
            $request->ip(),
            function () use ($workOrder, $request, $user) {
                $fromStatus = $workOrder->status;

                $workOrder->update([
                    'status' => 'cancelled',
                    'cancel_reason' => $request->input('cancel_reason'),
                    'updated_at' => now(),
                ]);

                // Release stock reservations
                $this->stockService->releaseForWorkOrder($workOrder);

                // Reject requested part_issues
                DB::table('part_issues')
                    ->where('work_order_id', $workOrder->id)
                    ->where('status', 'requested')
                    ->update(['status' => 'rejected', 'reject_reason' => 'WO dibatalkan', 'updated_at' => now()]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'cancelled',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'WO dibatalkan: '.$request->input('cancel_reason'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('service.work-orders.index')->with('success', 'WO telah dibatalkan.');
    }
}
