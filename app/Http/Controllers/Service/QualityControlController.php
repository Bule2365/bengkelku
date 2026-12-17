<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Service\Contracts\PartUsageChecker;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QualityControlController extends Controller
{
    protected Authorizer $authorizer;

    protected PartUsageChecker $partUsageChecker;

    public function __construct(Authorizer $authorizer, PartUsageChecker $partUsageChecker)
    {
        $this->authorizer = $authorizer;
        $this->partUsageChecker = $partUsageChecker;
    }

    public function create(WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        // Cek semua item selesai
        $items = $workOrder->items()->where('is_done', false)->get();
        if ($items->isNotEmpty()) {
            return back()->withErrors([
                'items' => 'ITEM_BELUM_SELESAI: masih ada item pekerjaan yang belum ditandai selesai: '.implode(', ', $items->pluck('description')->toArray()),
            ]);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        // Restriction: tester_not_the_worker - penguji QC bukan pekerja bila ada orang lain
        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if ($mechanic && $workOrder->mechanics->contains($mechanic)) {
                // Ada mekanik lain yang tidak dia?
                $otherMechanics = $workOrder->mechanics->filter(fn ($m) => $m->id !== $mechanic->id);
                if ($otherMechanics->isNotEmpty()) {
                    abort(403, 'Penguji QC tidak boleh mekanik yang mengerjakan WO yang sama bila ada orang lain.');
                }
            }
        }

        $unmetItems = $this->partUsageChecker->unmetItems($workOrder);

        return view('service.qc.create', compact('workOrder', 'unmetItems'));
    }

    public function store(Request $request, WorkOrder $workOrder)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'work_order.update'), 403);

        if ($workOrder->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'qc_result' => ['required', 'string', 'in:pass,fail'],
            'qc_note' => ['nullable', 'string'],
        ]);

        // Cek semua item selesai sebelum QC
        $items = $workOrder->items()->where('is_done', false)->get();
        if ($items->isNotEmpty()) {
            return back()->withErrors([
                'items' => 'ITEM_BELUM_SELESAI: masih ada item pekerjaan yang belum ditandai selesai: '.implode(', ', $items->pluck('description')->toArray()),
            ]);
        }

        // Cek part usage (E5 menggunakan NullPartUsageChecker, E6.2 mengganti)
        $unmetItems = $this->partUsageChecker->unmetItems($workOrder);
        if ($unmetItems) {
            return back()->withErrors([
                'items' => 'PEMAKAIAN_BELUM_TERCATAT: pemakaian sparepart belum tercatat untuk semua item.',
            ]);
        }

        $user = auth()->user();
        $userRoles = $user->getRoleNames()->toArray();

        // Restriction: tester_not_the_worker
        if (in_array('MEK', $userRoles)) {
            $mechanic = Mechanic::where('user_id', $user->id)->first();
            if ($mechanic && $workOrder->mechanics->contains($mechanic)) {
                $otherMechanics = $workOrder->mechanics->filter(fn ($m) => $m->id !== $mechanic->id);
                if ($otherMechanics->isNotEmpty()) {
                    abort(403, 'Penguji QC tidak boleh mekanik yang mengerjakan WO yang sama bila ada orang lain.');
                }
            }
        }

        DbContext::transaction(
            $user->id,
            'QC WO: '.$request->input('qc_result'),
            request()->ip(),
            function () use ($workOrder, $request, $user) {
                $fromStatus = $workOrder->status;
                $qcResult = $request->input('qc_result');

                if ($qcResult === 'pass') {
                    $workOrder->update([
                        'qc_result' => 'pass',
                        'qc_note' => $request->input('qc_note'),
                        'qc_by' => $user->id,
                        'status' => 'completed',
                        'completed_at' => now(),
                        'updated_at' => now(),
                    ]);

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'entity_type' => 'work_order',
                        'entity_id' => $workOrder->id,
                        'from_status' => $fromStatus,
                        'to_status' => 'completed',
                        'changed_at' => now(),
                        'changed_by' => $user->id,
                        'reason' => 'QC lulus',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    if (empty($request->input('qc_note'))) {
                        return back()->withErrors(['qc_note' => 'Catatan temuan wajib untuk QC gagal.']);
                    }

                    $workOrder->update([
                        'qc_result' => 'fail',
                        'qc_note' => $request->input('qc_note'),
                        'qc_by' => $user->id,
                        'status' => 'in_progress',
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
                        'reason' => 'QC gagal: '.$request->input('qc_note'),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        if ($request->input('qc_result') === 'pass') {
            return redirect()->route('service.work-orders.show', $workOrder)->with('success', 'QC lulus. WO selesai.');
        }

        return back()->with('success', 'QC gagal. WO kembali ke Dikerjakan.');
    }
}
