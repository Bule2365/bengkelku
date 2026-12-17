<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;

class WorkOrderListController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.view'), 403);

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();
        $branchId = $user->branch_id;

        $query = WorkOrder::where('branch_id', $branchId);

        // Restriction: MEK hanya WO yang ditugaskan (assigned_only)
        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if ($mechanic) {
                $query->whereHas('mechanics', function ($q) use ($mechanic) {
                    $q->where('mechanic_id', $mechanic->id);
                });
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $statusFilter = request('status');
        if ($statusFilter) {
            $query->where('status', $statusFilter);
        }

        $workOrders = $query->orderBy('created_at', 'desc')->get();

        $statuses = ['draft', 'awaiting_approval', 'approved', 'waiting_for_parts', 'in_progress', 'pending_customer_decision', 'quality_control', 'completed', 'invoiced', 'closed', 'cancelled'];

        return view('service.work-orders.index', compact('workOrders', 'statuses', 'statusFilter'));
    }
}
