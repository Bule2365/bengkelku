<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use Illuminate\Support\Facades\DB;

class StockShortageController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'stock_shortage.view'), 403);

        $branchId = auth()->user()->branch_id;
        $shortages = DB::table('v_stock_shortage')
            ->where('branch_id', $branchId)
            ->orderBy('wo_status', 'asc')
            ->orderBy('shortage', 'desc')
            ->get();

        return view('service.stock-shortage.index', compact('shortages'));
    }
}
