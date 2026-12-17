<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockAdjustmentRequest;
use App\Modules\Inventory\Models\Sparepart;
use App\Support\ApprovalApplierRegistry;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\Settings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockAdjustmentController extends Controller
{
    protected Authorizer $authorizer;

    protected ApprovalApplierRegistry $registry;

    protected Settings $settings;

    public function __construct(Authorizer $authorizer, ApprovalApplierRegistry $registry, Settings $settings)
    {
        $this->authorizer = $authorizer;
        $this->registry = $registry;
        $this->settings = $settings;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.view'), 403);

        $branchId = auth()->user()->branch_id;
        $adjustments = DB::table('stock_movements')
            ->where('branch_id', $branchId)
            ->where('movement_type', 'adjustment')
            ->orderBy('moved_at', 'desc')
            ->get();

        return view('inventory.adjustment.index', compact('adjustments'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.create'), 403);

        $branchId = auth()->user()->branch_id;
        $spareparts = Sparepart::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        $threshold = $this->settings->stockAdjustmentThreshold();

        return view('inventory.adjustment.create', compact('spareparts', 'threshold'));
    }

    public function store(StockAdjustmentRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.create'), 403);

        $user = auth()->user();
        $branchId = $user->branch_id;
        $sparepartId = $request->input('sparepart_id');
        $qty = (float) $request->input('qty');
        $direction = (int) $request->input('direction');
        $reason = $request->input('reason');
        $unitCost = (int) Sparepart::where('id', $sparepartId)
            ->where('branch_id', $branchId)
            ->value('cost_price') ?? 0;

        $value = $qty * $unitCost;
        $threshold = $this->settings->stockAdjustmentThreshold();

        // Jika di bawah ambang, langsung buat mutasi
        if ($value <= $threshold) {
            DbContext::transaction(
                $user->id,
                'Mencatat penyesuaian stok',
                $request->ip(),
                function () use ($sparepartId, $branchId, $direction, $qty, $unitCost, $reason, $user) {
                    DB::table('stock_movements')->insert([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $branchId,
                        'sparepart_id' => $sparepartId,
                        'movement_type' => 'adjustment',
                        'direction' => $direction,
                        'qty' => $qty,
                        'unit_cost' => $unitCost,
                        'ref_type' => 'adjustment',
                        'ref_id' => Str::uuid(),
                        'reason' => $reason,
                        'approved_by' => $user->id,
                        'created_at' => now(),
                        'created_by' => $user->id,
                    ]);
                }
            );

            return redirect()->route('inventory.adjustment.index')->with('success', 'Penyesuaian stok berhasil dicatat.');
        }

        // Di atas ambang: buat permintaan persetujuan Owner
        DbContext::transaction(
            $user->id,
            'Mengajukan persetujuan penyesuaian stok di atas ambang',
            $request->ip(),
            function () use ($sparepartId, $branchId, $direction, $qty, $unitCost, $value, $reason, $user) {
                DB::table('approval_requests')->insert([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'request_type' => 'stock_adjustment',
                    'entity_type' => 'sparepart',
                    'entity_id' => $sparepartId,
                    'payload' => json_encode([
                        'movement_type' => 'adjustment',
                        'direction' => $direction,
                        'qty' => $qty,
                        'unit_cost' => $unitCost,
                        'value' => $value,
                    ]),
                    'reason' => $reason,
                    'status' => 'pending',
                    'requested_by' => $user->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        );

        return back()->with('info', 'Nilai penyesuaian melebihi ambang (Rp '.number_format($threshold, 0, ',', '.').'). Permintaan persetujuan Owner telah dibuat.');
    }

    public function apply(Request $request, $id)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_adjustment.approve'), 403);

        $row = DB::table('approval_requests')
            ->where('id', $id)
            ->where('request_type', 'stock_adjustment')
            ->where('status', 'pending')
            ->first();

        if (! $row) {
            return back()->withErrors(['decision' => 'Permintaan tidak ditemukan atau sudah diputuskan.']);
        }

        $decision = $request->input('decision');
        $note = $request->input('decision_note');

        DbContext::transaction(
            auth()->user()->id,
            'Memutuskan permintaan penyesuaian stok',
            $request->ip(),
            function () use ($row, $decision, $note) {
                DB::table('approval_requests')
                    ->where('id', $row->id)
                    ->update([
                        'status' => $decision,
                        'decided_by' => auth()->user()->id,
                        'decided_at' => now(),
                        'decision_note' => $note,
                        'updated_at' => now(),
                    ]);

                if ($decision === 'approved') {
                    $payload = is_string($row->payload) ? json_decode($row->payload, true) : ($row->payload ?? []);

                    DB::table('stock_movements')->insert([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $row->branch_id,
                        'sparepart_id' => $row->entity_id,
                        'movement_type' => 'adjustment',
                        'direction' => (int) $payload['direction'],
                        'qty' => (float) $payload['qty'],
                        'unit_cost' => (int) $payload['unit_cost'],
                        'ref_type' => 'adjustment',
                        'ref_id' => Str::uuid(),
                        'reason' => 'Penyesuaian stok disetujui Owner: '.$row->reason,
                        'approved_by' => auth()->user()->id,
                        'created_at' => now(),
                        'created_by' => auth()->user()->id,
                    ]);
                }
            }
        );

        return redirect()->route('inventory.adjustment.index')->with('success', 'Keputusan penyesuaian stok telah dicatat.');
    }
}
