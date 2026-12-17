<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\GoodsReceiptRequest;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Models\GoodsReceipt;
use App\Modules\Inventory\Models\GoodsReceiptItem;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Inventory\Models\Supplier;
use App\Modules\Service\Models\WorkOrder;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GoodsReceiptController extends Controller
{
    protected Authorizer $authorizer;

    protected DocumentNumber $documentNumber;

    protected StockReservationService $stockService;

    public function __construct(Authorizer $authorizer, DocumentNumber $documentNumber, StockReservationService $stockService)
    {
        $this->authorizer = $authorizer;
        $this->documentNumber = $documentNumber;
        $this->stockService = $stockService;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'goods_receipt.view'), 403);

        $branchId = auth()->user()->branch_id;
        $receipts = GoodsReceipt::where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('inventory.goods-receipt.index', compact('receipts'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'goods_receipt.create'), 403);

        $suppliers = Supplier::where('branch_id', auth()->user()->branch_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $spareparts = Sparepart::where('branch_id', auth()->user()->branch_id)
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        return view('inventory.goods-receipt.create', compact('suppliers', 'spareparts'));
    }

    public function store(GoodsReceiptRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'goods_receipt.create'), 403);

        $user = auth()->user();
        $branchId = $user->branch_id;
        $idempotencyKey = $request->header('Idempotency-Key');

        // Cek idempotensi
        if ($idempotencyKey) {
            $existing = DB::table('idempotency_keys')
                ->where('key', $idempotencyKey)
                ->where('endpoint', 'goods_receipts.store')
                ->first();

            if ($existing) {
                return back()->with('info', 'Penerimaan barang dengan kunci idempotensi yang sama sudah diproses sebelumnya.');
            }
        }

        DbContext::transaction(
            $user->id,
            'Menerima barang masuk (penerimaan)',
            $request->ip(),
            function () use ($request, $branchId, $user, $idempotencyKey) {
                $receiptNo = app(DocumentNumber::class)->next($branchId, 'GR');

                $receipt = GoodsReceipt::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'receipt_no' => $receiptNo,
                    'supplier_id' => $request->input('supplier_id'),
                    'supplier_doc_no' => $request->input('supplier_doc_no'),
                    'received_at' => now(),
                    'received_by' => $user->id,
                    'status' => 'draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($request->input('items') as $item) {
                    GoodsReceiptItem::create([
                        'id' => (string) Str::uuid(),
                        'goods_receipt_id' => $receipt->id,
                        'sparepart_id' => $item['sparepart_id'],
                        'qty' => $item['qty'],
                        'unit_cost' => (int) $item['unit_cost'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                // Simpan kunci idempotensi
                if ($idempotencyKey) {
                    DB::table('idempotency_keys')->insert([
                        'id' => (string) Str::uuid(),
                        'key' => $idempotencyKey,
                        'endpoint' => 'goods_receipts.store',
                        'request_hash' => md5(json_encode($request->all())),
                        'response' => json_encode(['receipt_no' => $receiptNo]),
                        'created_at' => now(),
                    ]);
                }
            }
        );

        return redirect()->route('inventory.goods-receipt.index')->with('success', 'Penerimaan barang berhasil dibuat (draft). Konfirmasi untuk mencatat mutasi stok.');
    }

    public function confirm(Request $request, GoodsReceipt $receipt)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'goods_receipt.approve'), 403);

        if ($receipt->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Mengonfirmasi penerimaan barang dan mencatat mutasi stok',
            $request->ip(),
            function () use ($receipt, $user) {
                // Validasi status masih draft
                if ($receipt->status !== 'draft') {
                    back()->withErrors(['status' => 'Penerimaan sudah dikonfirmasi atau dibatalkan.']);
                }

                $items = $receipt->items()->get();

                foreach ($items as $item) {
                    $sparepart = Sparepart::where('id', $item->sparepart_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $sparepart) {
                        continue;
                    }

                    // Hitung on_hand sebelum mutasi
                    $onHandBefore = DB::table('stock_movements')
                        ->where('sparepart_id', $item->sparepart_id)
                        ->sum(DB::raw('direction * qty')) ?? 0;

                    // Insert mutasi receipt (direction = 1)
                    $movementId = (string) Str::uuid();
                    DB::table('stock_movements')->insert([
                        'id' => $movementId,
                        'branch_id' => $receipt->branch_id,
                        'sparepart_id' => $item->sparepart_id,
                        'movement_type' => 'receipt',
                        'direction' => 1,
                        'qty' => $item->qty,
                        'unit_cost' => $item->unit_cost,
                        'ref_type' => 'goods_receipt',
                        'ref_id' => $receipt->id,
                        'reason' => 'Penerimaan barang '.$receipt->receipt_no,
                        'approved_by' => $user->id,
                        'created_at' => now(),
                        'created_by' => $user->id,
                    ]);

                    // Hitung HPP baru (moving average, pembulatan setengah ke atas)
                    $newQty = $onHandBefore + (float) $item->qty;
                    if ($onHandBefore <= 0) {
                        $newCost = $item->unit_cost;
                    } else {
                        $newCost = (int) ceil((
                            (float) $onHandBefore * (float) $sparepart->cost_price +
                            (float) $item->qty * (float) $item->unit_cost
                        ) / $newQty);
                    }

                    // Update HPP sparepart
                    Sparepart::where('id', $item->sparepart_id)
                        ->update(['cost_price' => $newCost, 'updated_at' => now()]);
                }

                // Update status penerimaan
                GoodsReceipt::where('id', $receipt->id)
                    ->update(['status' => 'confirmed', 'updated_at' => now()]);

                // Barang masuk melengkapi reservasi WO waiting_for_parts (A8 butir 4)
                $waitingWOs = WorkOrder::where('branch_id', $receipt->branch_id)
                    ->where('status', 'waiting_for_parts')
                    ->orderBy('created_at', 'asc')
                    ->get();

                foreach ($waitingWOs as $waitingWo) {
                    $result = $this->stockService->reserveForWorkOrder($waitingWo);
                    if (! $result->hasShortage) {
                        // Tandai siap dilanjutkan via status_history
                        DB::table('status_history')->insert([
                            'id' => (string) Str::uuid(),
                            'entity_type' => 'work_order',
                            'entity_id' => $waitingWo->id,
                            'from_status' => 'waiting_for_parts',
                            'to_status' => 'waiting_for_parts',
                            'changed_at' => now(),
                            'changed_by' => $user->id,
                            'reason' => 'Stok mencukupi, siap dilanjutkan',
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }
                }
            }
        );

        return redirect()->route('inventory.goods-receipt.index')->with('success', 'Penerimaan barang dikonfirmasi. Stok dan HPP telah diperbarui.');
    }
}
