<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AssignMechanicsController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $mechanics = Mechanic::where('branch_id', auth()->user()->branch_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $assignedIds = $workOrder->mechanics->pluck('id')->toArray();

        return view('service.assign-mechanics', compact('workOrder', 'mechanics', 'assignedIds'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'mechanic_ids' => ['required', 'array'],
            'mechanic_ids.*' => ['uuid', 'exists:mechanics,id'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Menugaskan mekanik ke WO',
            $request->ip(),
            function () use ($workOrder, $request) {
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

        return redirect()->route('service.work-orders.show', $workOrder)->with('success', 'Mekanik berhasil ditugaskan.');
    }
}
