<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\PartIssue;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PartIssueController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        // MEK: assigned_only restriction
        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if (! $mechanic || ! $workOrder->mechanics->contains($mechanic)) {
                abort(403);
            }
        }

        $items = $workOrder->items()->where('item_type', 'barang')->get();
        $issues = PartIssue::where('work_order_id', $workOrder->id)->get();

        return view('service.part-issue.index', compact('workOrder', 'items', 'issues'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        // MEK: assigned_only restriction
        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if (! $mechanic || ! $workOrder->mechanics->contains($mechanic)) {
                abort(403);
            }
        }

        $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.work_order_item_id' => ['required', 'uuid'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
        ]);

        DbContext::transaction(
            $user->id,
            'Minta pemakaian sparepart (part_issues)',
            $request->ip(),
            function () use ($workOrder, $request, $user) {
                foreach ($request->input('items') as $item) {
                    $woItem = WorkOrderItem::where('id', $item['work_order_item_id'])
                        ->where('work_order_id', $workOrder->id)
                        ->where('item_type', 'barang')
                        ->first();

                    if (! $woItem) {
                        continue;
                    }

                    // Qty batas terhadap item WO
                    $requestedQty = (float) $item['qty'];
                    $maxQty = (float) $woItem->qty;

                    if ($requestedQty <= 0 || $requestedQty > $maxQty) {
                        continue;
                    }

                    PartIssue::create([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $workOrder->branch_id,
                        'work_order_item_id' => $woItem->id,
                        'sparepart_id' => $woItem->sparepart_id,
                        'qty' => $requestedQty,
                        'status' => 'requested',
                        'requested_by' => $user->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        return back()->with('success', 'Permintaan pemakaian sparepart telah diajukan.');
    }
}
