<?php

declare(strict_types=1);

namespace App\Http\Controllers\Service;

use App\Http\Controllers\Controller;
use App\Support\Authorizer;
use Illuminate\Support\Facades\DB;

class ServiceController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'service_catalog.view'), 403);

        $services = DB::table('services')
            ->where('branch_id', auth()->user()->branch_id)
            ->orderBy('code')
            ->get();

        return view('services.index', compact('services'));
    }
}
