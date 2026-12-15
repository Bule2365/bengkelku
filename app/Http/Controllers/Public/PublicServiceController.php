<?php

declare(strict_types=1);

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class PublicServiceController extends Controller
{
    public function index()
    {
        $services = DB::table('services')
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return response()->json($services);
    }
}
