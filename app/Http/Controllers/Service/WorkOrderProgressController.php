<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Contracts\PartUsageChecker;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WorkOrderProgressController extends Controller
{
    protected Authorizer $authorizer;

    protected PartUsageChecker $partUsageChecker;

    public function __construct(Authorizer $authorizer, PartUsageChecker $partUsageChecker)
    {
        $this->authorizer = $authorizer;
        $this->partUsageChecker = $partUsageChecker;
    }

    public function start(WorkOrder $workOrder)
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

        $validFrom = ['approved', 'waiting_for_parts'];
        if (! in_array($workOrder->status, $validFrom, true)) {
            back()->withErrors(['status' => 'WO tidak dapat mulai dikerjakan dari status ini.']);
        }

        DbContext::transaction(
            $user->id,
            'Memulai pengerjaan WO',
            request()->ip(),
            function () use ($workOrder, $user) {
                $fromStatus = $workOrder->status;
                $workOrder->update([
                    'status' => 'in_progress',
                    'started_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'in_progress',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'Mulai pengerjaan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Pengerjaan WO dimulai.');
    }

    public function markItemDone(Request $request, WorkOrder $workOrder, WorkOrderItem $item)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        if ($item->work_order_id !== $workOrder->id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if (! $mechanic || ! $workOrder->mechanics->contains($mechanic)) {
                abort(403);
            }
        }

        DbContext::transaction(
            $user->id,
            'Tandai item pekerjaan selesai',
            request()->ip(),
            function () use ($item) {
                $item->update([
                    'is_done' => true,
                    'done_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Item pekerjaan ditandai selesai.');
    }

    public function reportAdditionalFinding(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if (! $mechanic || ! $workOrder->mechanics->contains($mechanic)) {
                abort(403);
            }
        }

        $request->validate([
            'finding_note' => ['required', 'string'],
        ]);

        DbContext::transaction(
            $user->id,
            'Laporkan temuan tambahan WO',
            request()->ip(),
            function () use ($workOrder, $request, $user) {
                $fromStatus = $workOrder->status;
                $workOrder->update([
                    'status' => 'pending_customer_decision',
                    'updated_at' => now(),
                ]);

                DB::table('status_history')->insert([
                    'id' => (string) Str::uuid(),
                    'entity_type' => 'work_order',
                    'entity_id' => $workOrder->id,
                    'from_status' => $fromStatus,
                    'to_status' => 'pending_customer_decision',
                    'changed_at' => now(),
                    'changed_by' => $user->id,
                    'reason' => 'Temuan tambahan: '.$request->input('finding_note'),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Temuan tambahan telah dilaporkan. WO menunggu keputusan pelanggan.');
    }
}
