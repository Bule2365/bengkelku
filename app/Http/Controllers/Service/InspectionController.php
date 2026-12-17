<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Models\Inspection;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InspectionController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'inspection.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        // Restriction: assigned_only for MEK
        if (in_array('MEK', $userRoles) && ! $this->isAssigned($workOrder->id, $user->id)) {
            abort(403);
        }

        $template = (string) app(Settings::class)->forBranch($user->branch_id)
            ->raw('inspection.template', '[]');
        $checklistItems = json_decode($template, true) ?? [];

        return view('service.inspection.create', compact('workOrder', 'checklistItems'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'inspection.create'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'checklist' => ['required', 'array'],
            'checklist.*.item' => ['required', 'string'],
            'checklist.*.status' => ['required', 'string', 'in:lulus,gagal,tidak_diperiksa'],
            'checklist.*.note' => ['nullable', 'string'],
            'finding_note' => ['nullable', 'string'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mencatat inspeksi WO',
            $request->ip(),
            function () use ($workOrder, $request, $user) {
                // Delete existing inspection if any
                Inspection::where('work_order_id', $workOrder->id)->delete();

                $checklist = [];
                foreach ($request->input('checklist') as $item) {
                    $checklist[] = [
                        'item' => $item['item'],
                        'status' => $item['status'],
                        'note' => $item['note'] ?? null,
                    ];
                }

                Inspection::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $workOrder->branch_id,
                    'work_order_id' => $workOrder->id,
                    'inspected_by' => $user->id,
                    'checklist' => $checklist,
                    'finding_note' => $request->input('finding_note'),
                    'inspected_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('success', 'Inspeksi berhasil dicatat.');
    }

    public function edit(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'inspection.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();
        $inspection = $workOrder->inspection;
        $template = (string) app(Settings::class)->forBranch($user->branch_id)
            ->raw('inspection.template', '[]');
        $checklistItems = json_decode($template, true) ?? [];

        return view('service.inspection.edit', compact('workOrder', 'inspection', 'checklistItems'));
    }

    protected function isAssigned(string $workOrderId, string $userId): bool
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
