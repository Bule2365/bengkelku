<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResumeFromWaitingForPartsController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $userRoles = auth()->user()->getRoleNames()->toArray();
        $allowed = ['GDG', 'ADM'];
        $hasPermission = array_intersect($userRoles, $allowed);
        if (empty($hasPermission)) {
            abort(403);
        }

        if ($workOrder->status !== 'waiting_for_parts') {
            return back()->withErrors(['status' => 'WO tidak dalam status menunggu sparepart.']);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Melanjutkan WO dari menunggu sparepart',
            $request->ip(),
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
                    'reason' => 'Stok tersedia, lanjut pengerjaan',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'WO dilanjutkan ke Dikerjakan.');
    }
}
