<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Http\Requests\Inventory\StockOpnameRequest;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Inventory\Models\StockOpname;
use App\Modules\Inventory\Models\StockOpnameItem;
use App\Support\Authorizer;
use App\Support\DbContext;
use App\Support\DocumentNumber;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StockOpnameController extends Controller
{
    protected Authorizer $authorizer;

    protected DocumentNumber $documentNumber;

    public function __construct(Authorizer $authorizer, DocumentNumber $documentNumber)
    {
        $this->authorizer = $authorizer;
        $this->documentNumber = $documentNumber;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.view'), 403);

        $branchId = auth()->user()->branch_id;
        $opnames = StockOpname::where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->get();

        return view('inventory.opname.index', compact('opnames'));
    }

    public function create()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.create'), 403);

        $branchId = auth()->user()->branch_id;
        $spareparts = Sparepart::where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('sku')
            ->get();

        // Ambil saldo sistem saat ini sebagai system_qty
        $balances = DB::table('v_stock_balance')
            ->where('branch_id', $branchId)
            ->get()
            ->keyBy('sparepart_id');

        return view('inventory.opname.create', compact('spareparts', 'balances'));
    }

    public function store(StockOpnameRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.create'), 403);

        $user = auth()->user();
        $branchId = $user->branch_id;

        DbContext::transaction(
            $user->id,
            'Membuat stock opname baru',
            $request->ip(),
            function () use ($request, $branchId) {
                $opnameNo = app(DocumentNumber::class)->next($branchId, 'OPN');

                $opname = StockOpname::create([
                    'id' => (string) Str::uuid(),
                    'branch_id' => $branchId,
                    'opname_no' => $opnameNo,
                    'status' => 'draft',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($request->input('items') as $item) {
                    StockOpnameItem::create([
                        'id' => (string) Str::uuid(),
                        'opname_id' => $opname->id,
                        'sparepart_id' => $item['sparepart_id'],
                        'system_qty' => $item['system_qty'],
                        'counted_qty' => $item['counted_qty'],
                        'reason' => $item['reason'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        );

        return redirect()->route('inventory.opname.show', ['opname' => 'placeholder'])->with('success', 'Stock opname draft berhasil dibuat.');
    }

    public function show(StockOpname $opname)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.view'), 403);

        if ($opname->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $items = StockOpnameItem::where('opname_id', $opname->id)
            ->get();

        return view('inventory.opname.show', compact('opname', 'items'));
    }

    public function count(Request $request, StockOpname $opname)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.update'), 403);

        if ($opname->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $request->validate([
            'items' => ['required', 'array'],
            'items.*.id' => ['required', 'uuid'],
            'items.*.counted_qty' => ['required', 'numeric', 'min:0'],
        ]);

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Menyimpan hitungan stok opname',
            $request->ip(),
            function () use ($opname, $request, $user) {
                if ($opname->status !== 'draft' && $opname->status !== 'counting') {
                    return back()->withErrors(['status' => 'Opname tidak dapat diubah dari status ini.']);
                }

                foreach ($request->input('items') as $item) {
                    StockOpnameItem::where('id', $item['id'])
                        ->where('opname_id', $opname->id)
                        ->update([
                            'counted_qty' => $item['counted_qty'],
                            'updated_at' => now(),
                        ]);
                }

                StockOpname::where('id', $opname->id)
                    ->update(['status' => 'counting', 'counted_by' => $user->id, 'updated_at' => now()]);
            }
        );

        return redirect()->route('inventory.opname.show', $opname)->with('success', 'Hitungan stok telah disimpan.');
    }

    public function review(Request $request, StockOpname $opname)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.update'), 403);

        if ($opname->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Meninjau stock opname',
            $request->ip(),
            function () use ($opname) {
                if ($opname->status !== 'counting') {
                    return back()->withErrors(['status' => 'Opname harus dalam status counting sebelum ditinjau.']);
                }

                $items = StockOpnameItem::where('opname_id', $opname->id)->get();
                foreach ($items as $item) {
                    if ($item->counted_qty === null) {
                        return back()->withErrors(['items' => 'Semua item harus sudah diisi hitungannya.']);
                    }
                }

                StockOpname::where('id', $opname->id)
                    ->update(['status' => 'reviewed', 'updated_at' => now()]);
            }
        );

        return redirect()->route('inventory.opname.show', $opname)->with('success', 'Stock opname telah ditinjau. Siap untuk diposting oleh Owner.');
    }

    public function post(Request $request, StockOpname $opname)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.approve'), 403);

        if ($opname->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Posting stock opname dan membuat mutasi penyesuaian',
            $request->ip(),
            function () use ($opname, $user) {
                if ($opname->status !== 'reviewed') {
                    return back()->withErrors(['status' => 'Opname harus dalam status reviewed sebelum diposting.']);
                }

                $items = StockOpnameItem::where('opname_id', $opname->id)->get();

                foreach ($items as $item) {
                    $diff = (float) $item->diff_qty;
                    if ($diff === 0) {
                        continue;
                    }

                    $direction = $diff > 0 ? 1 : -1;
                    $qty = abs($diff);

                    $sparepart = Sparepart::where('id', $item->sparepart_id)
                        ->lockForUpdate()
                        ->first();

                    if (! $sparepart) {
                        continue;
                    }

                    DB::table('stock_movements')->insert([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $opname->branch_id,
                        'sparepart_id' => $item->sparepart_id,
                        'movement_type' => 'adjustment',
                        'direction' => $direction,
                        'qty' => $qty,
                        'unit_cost' => $sparepart->cost_price,
                        'ref_type' => 'stock_opname',
                        'ref_id' => $opname->id,
                        'reason' => 'Selisih opname '.$opname->opname_no.': '.$item->reason ?? '',
                        'approved_by' => $user->id,
                        'created_at' => now(),
                        'created_by' => $user->id,
                    ]);
                }

                StockOpname::where('id', $opname->id)
                    ->update([
                        'status' => 'posted',
                        'posted_by' => $user->id,
                        'posted_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        );

        return redirect()->route('inventory.opname.index')->with('success', 'Stock opname telah diposting. Mutasi penyesuaian telah dibuat.');
    }

    public function cancel(Request $request, StockOpname $opname)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_opname.update'), 403);

        if ($opname->branch_id !== auth()->user()->branch_id) {
            abort(403);
        }

        $user = auth()->user();

        DbContext::transaction(
            $user->id,
            'Membatalkan stock opname',
            $request->ip(),
            function () use ($opname) {
                StockOpname::where('id', $opname->id)
                    ->update(['status' => 'cancelled', 'updated_at' => now()]);
            }
        );

        return redirect()->route('inventory.opname.index')->with('success', 'Stock opname telah dibatalkan.');
    }
}
