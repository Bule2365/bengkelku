<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Contracts\NullStockReservationService;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\StatusMachine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkOrderController extends Controller
{
    protected Authorizer $authorizer;

    protected StatusMachine $statusMachine;

    protected StockReservationService $stockService;

    public function __construct(Authorizer $authorizer, StatusMachine $statusMachine)
    {
        $this->authorizer = $authorizer;
        $this->statusMachine = $statusMachine;
        $this->stockService = app(NullStockReservationService::class);
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.view'), 403);

        $branchId = auth()->user()->branch_id;
        $userRoles = auth()->user()->getRoleNames()->toArray();

        $workOrders = WorkOrder::where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('service.work-orders.index', compact('workOrders', 'userRoles'));
    }

    public function show(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.view'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();
        $isAssigned = $this->isAssignedToWorkOrder($workOrder->id, $user->id);

        // Restriction: assigned_only for MEK
        if (in_array('MEK', $userRoles) && ! $isAssigned) {
            abort(403);
        }

        $inspection = $workOrder->inspection;
        $estimate = $workOrder->estimate;
        $items = $workOrder->items;
        $mechanics = $workOrder->mechanics;
        $statusHistories = DB::table('status_history')
            ->where('entity_type', 'work_order')
            ->where('entity_id', $workOrder->id)
            ->orderBy('changed_at', 'desc')
            ->get();

        $allowedTransitions = $this->statusMachine->allowedTransitions(
            'work_order',
            $workOrder->status,
            $userRoles
        );

        return view('service.work-orders.show', compact(
            'workOrder',
            'inspection',
            'estimate',
            'items',
            'mechanics',
            'statusHistories',
            'allowedTransitions',
            'isAssigned'
        ));
    }

    public function assignMechanics(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'mechanic_ids' => ['required', 'array'],
            'mechanic_ids.*' => ['uuid'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Menugaskan mekanik ke WO',
            $request->ip(),
            function () use ($workOrder, $request) {
                // Clear existing assignments
                DB::table('work_order_mechanics')
                    ->where('work_order_id', $workOrder->id)
                    ->delete();

                foreach ($request->input('mechanic_ids') as $mechanicId) {
                    DB::table('work_order_mechanics')->insert([
                        'id' => (string) Str::uuid(),
                        'work_order_id' => $workOrder->id,
                        'mechanic_id' => $mechanicId,
                        'assigned_at' => now(),
                    ]);
                }
            }
        );

        return back()->with('success', 'Mekanik berhasil ditugaskan.');
    }

    public function transition(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'to_status' => ['required', 'string'],
            'reason' => ['nullable', 'string'],
        ]);

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        if (! $this->statusMachine->isValidTransition('work_order', $workOrder->status, $request->input('to_status'), $userRoles)) {
            abort(409, 'Transisi status tidak diizinkan dari status saat ini.');
        }

        $requiresReason = $this->statusMachine->transitionRequiresReason(
            'work_order',
            $workOrder->status,
            $request->input('to_status')
        );

        if ($requiresReason && empty($request->input('reason'))) {
            abort(422, 'Alasan wajib diisi untuk aksi ini.');
        }

        DbContext::transaction(
            $user->id,
            'Transisi status WO ke '.$request->input('to_status'),
            $request->ip(),
            function () use ($workOrder, $request, $user) {
                $fromStatus = $workOrder->status;
                $toStatus = $request->input('to_status');

                $workOrder->update([
                    'status' => $toStatus,
                    'updated_at' => now(),
                ]);

                if ($toStatus === 'in_progress') {
                    $workOrder->update(['started_at' => now()]);
                }

                if ($toStatus === 'completed') {
                    $workOrder->update(['completed_at' => now()]);
                }

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => $fromStatus,
                    'to_status' => $toStatus,
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => $request->input('reason'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Status WO telah diubah.');
    }

    protected function isAssignedToWorkOrder(string $workOrderId, string $userId): bool
    {
        $mechanic = Mechanic::where('user_id', $userId)->first();
        if (! $mechanic) {
            return false;
        }

        return DB::table('work_order_mechanics')
            ->where('work_order_id', $workOrderId)
            ->where('mechanic_id', $mechanic->id)
            ->exists();
    }
}
