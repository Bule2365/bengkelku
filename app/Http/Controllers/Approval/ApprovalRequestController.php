<?php

declare(strict_types=1);

namespace App\Http\Controllers\Approval;

use App\Http\Controllers\Controller;
use App\Support\ApprovalApplierRegistry;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApprovalRequestController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.view'), 403);

        $branchId = auth()->user()->branch_id;
        $requests = DB::table('approval_requests')
            ->where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('approval.index', compact('requests'));
    }

    public function decide(Request $request, $id)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.approve'), 403);

        $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'decision_note' => ['nullable', 'string'],
        ]);

        DbContext::transaction(
            auth()->user()->id,
            'Memutuskan permintaan persetujuan',
            $request->ip(),
            function () use ($request, $id) {
                $row = DB::table('approval_requests')->where('id', $id)->where('status', 'pending')->first();
                if (! $row) {
                    return back()->withErrors(['decision' => 'Permintaan tidak ditemukan atau sudah diputuskan.']);
                }

                DB::table('approval_requests')
                    ->where('id', $id)
                    ->update([
                        'status' => $request->input('decision'),
                        'decided_by' => auth()->user()->id,
                        'decided_at' => now(),
                        'decision_note' => $request->input('decision_note'),
                        'updated_at' => now(),
                    ]);

                // Penerapan: registri penerap dipanggil oleh epik berikutnya
                app(ApprovalApplierRegistry::class)->apply($row->request_type, $row, $request->boolean('decision') === true);
            }
        );

        return redirect()->route('approval-requests.index')->with('success', 'Keputusan permintaan persetujuan telah dicatat.');
    }
}
