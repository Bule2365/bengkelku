<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Models\PartIssue;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PartIssueConfirmController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'part_issue.confirm'), 403);

        $branchId = auth()->user()->branch_id;
        $issues = PartIssue::where('branch_id', $branchId)
            ->where('status', 'requested')
            ->orderBy('created_at')
            ->get();

        return view('service.part-issue.confirm', compact('issues'));
    }

    public function confirm(Request $request, PartIssue $issue)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'part_issue.confirm'), 403);

        if ($issue->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'confirm' => ['required', 'boolean'],
            'reject_reason' => ['nullable', 'string'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Konfirmasi pemakaian sparepart (part_issues)',
            $request->ip(),
            function () use ($issue, $request, $user) {
                if ($issue->status !== 'requested') {
                    return back()->withErrors(['status' => 'Permintaan pemakaian sudah diproses.']);
                }

                if ($request->boolean('confirm')) {
                    // Cek ketersediaan stok: on_hand - reservasi_lain >= qty
                    $sparepart = Sparepart::where('id', $issue->sparepart_id)
                        ->where('branch_id', $issue->branch_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $sparepart) {
                        return back()->withErrors(['sparepart' => 'Sparepart tidak ditemukan.']);
                    }

                    $onHand = DB::table('stock_movements')
                        ->where('sparepart_id', $issue->sparepart_id)
                        ->sum(DB::raw('direction * qty')) ?? 0;

                    $reservedOthers = DB::table('stock_reservations')
                        ->where('sparepart_id', $issue->sparepart_id)
                        ->where('status', 'active')
                        ->where('work_order_item_id', '!=', $issue->work_order_item_id)
                        ->sum('qty') ?? 0;

                    $available = (float) $onHand - (float) $reservedOthers;
                    $requestedQty = (float) $issue->qty;

                    if ($available < $requestedQty) {
                        // Galat domain: STOK_DIRESERVASI_WO_LAIN
                        $issue->update([
                            'status' => 'rejected',
                            'reject_reason' => 'STOK_DIRESERVASI_WO_LAIN: stok tersedia '.number_format($available, 3, ',', '.').' kurang dari permintaan '.number_format($requestedQty, 3, ',', '.'),
                            'updated_at' => now(),
                        ]);

                        return back()->withErrors(['stock' => 'Stok tidak cukup untuk konfirmasi pemakaian. Stok telah diperuntukkan WO lain.']);
                    }

                    // Buat mutasi wo_usage
                    $movementId = (string) Str::uuid();
                    DB::table('stock_movements')->insert([
                        'id' => $movementId,
                        'branch_id' => $issue->branch_id,
                        'sparepart_id' => $issue->sparepart_id,
                        'movement_type' => 'wo_usage',
                        'direction' => -1,
                        'qty' => $requestedQty,
                        'unit_cost' => $sparepart->cost_price,
                        'ref_type' => 'work_order',
                        'ref_id' => DB::table('work_order_items')
                            ->where('id', $issue->work_order_item_id)
                            ->value('work_order_id'),
                        'reason' => 'Pemakaian sparepart WO',
                        'approved_by' => $user->id,
                        'created_at' => now(),
                        'created_by' => $user->id,
                    ]);

                    // Konfirmasi part_issue
                    $issue->update([
                        'status' => 'confirmed',
                        'confirmed_by' => $user->id,
                        'confirmed_at' => now(),
                        'movement_id' => $movementId,
                        'updated_at' => now(),
                    ]);

                    // Kurangi reservasi atau tandai consumed
                    $reservation = DB::table('stock_reservations')
                        ->where('work_order_item_id', $issue->work_order_item_id)
                        ->where('status', 'active')
                        ->first();

                    if ($reservation) {
                        $currentQty = (float) $reservation->qty;
                        $newQty = $currentQty - $requestedQty;

                        if ($newQty <= 0) {
                            DB::table('stock_reservations')
                                ->where('id', $reservation->id)
                                ->update(['status' => 'consumed', 'updated_at' => now()]);
                        } else {
                            DB::table('stock_reservations')
                                ->where('id', $reservation->id)
                                ->update(['qty' => $newQty, 'updated_at' => now()]);
                        }
                    }
                } else {
                    // Tolak dengan alasan
                    $issue->update([
                        'status' => 'rejected',
                        'reject_reason' => $request->input('reject_reason', 'Ditolak oleh gudang'),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        return back()->with('success', 'Permintaan pemakaian sparepart telah diproses.');
    }
}
