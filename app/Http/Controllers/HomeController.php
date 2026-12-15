<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Authorizer;

class HomeController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        $user = auth()->user();
        $permissions = $this->authorizer->allPermissions($user);

        return view('home', compact('permissions'));
    }
}
