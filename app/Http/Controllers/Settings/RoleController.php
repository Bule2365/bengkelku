<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Role;
use App\Support\Authorizer;

class RoleController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.view'), 403);

        $roles = Role::with('permissions')->orderBy('code')->get();
        $permissions = Permission::orderBy('code')->get();

        return view('settings.roles.index', compact('roles', 'permissions'));
    }
}
