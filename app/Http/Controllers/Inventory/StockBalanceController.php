<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use Illuminate\Support\Facades\DB;

class StockBalanceController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'sparepart.view'), 403);

        $branchId = auth()->user()->branch_id;

        // Ambil data stok dari view v_stock_balance langsung
        $balances = DB::table('v_stock_balance')
            ->where('branch_id', $branchId)
            ->orderBy('sku')
            ->get();

        return view('inventory.balance', compact('balances'));
    }
}
