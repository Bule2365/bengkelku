<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\Complaint;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class ComplaintController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        return view('service.complaint.create', compact('workOrder'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'customer_id' => ['required', 'uuid'],
            'description' => ['required', 'string'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mencatat komplain/rework WO',
            $request->ip(),
            function () use ($workOrder, $request) {
                Complaint::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $workOrder->branch_id,
                    'work_order_id' => $workOrder->id,
                    'customer_id' => $request->input('customer_id'),
                    'description' => $request->input('description'),
                    'status' => 'open',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return redirect()->route('service.work-orders.show', $workOrder)->with('success', 'Komplain telah dicatat. Buat WO baru dengan origin_wo_id untuk rework.');
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.view'), 403);

        $branchId = auth()->user()->branch_id;
        $complaints = Complaint::where('branch_id', $branchId)
            ->with(['workOrder', 'customer'])
            ->orderBy('created_at', 'desc')
            ->get();

        return view('service.complaint.index', compact('complaints'));
    }
}
