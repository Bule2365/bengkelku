<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\RoleRequest;
use App\Http\Requests\Settings\UserRequest;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Support\Authorizer;
use App\Support\DbContext;
use Illuminate\Http\Request;

class UserController extends Controller
{
    protected Authorizer $authorizer;

    public function __construct(Authorizer $authorizer)
    {
        $this->authorizer = $authorizer;
    }

    public function index()
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.view'), 403);

        $users = User::with('roles')->orderBy('created_at', 'desc')->get();
        $roles = Role::orderBy('code')->get();

        return view('settings.users.index', compact('users', 'roles'));
    }

    public function store(UserRequest $request)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.create'), 403);

        DbContext::transaction(
            auth()->user()->id,
            'Membuat pengguna baru',
            request()->ip(),
            function () use ($request) {
                $user = User::create([
                    'branch_id' => $request->input('branch_id'),
                    'username' => $request->input('username'),
                    'email' => $request->input('email'),
                    'full_name' => $request->input('full_name'),
                    'password_hash' => bcrypt($request->input('password')),
                    'is_active' => true,
                ]);

                $roleCodes = $request->input('roles', []);
                $roles = Role::whereIn('code', $roleCodes)->get();
                $user->roles()->sync($roles->pluck('id'));
            }
        );

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil dibuat.');
    }

    public function update(UserRequest $request, User $user)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.update'), 403);

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah data pengguna',
            request()->ip(),
            function () use ($request, $user) {
                $user->update([
                    'branch_id' => $request->input('branch_id'),
                    'username' => $request->input('username'),
                    'email' => $request->input('email'),
                    'full_name' => $request->input('full_name'),
                    'is_active' => $request->boolean('is_active'),
                ]);
            }
        );

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil diubah.');
    }

    public function syncRoles(RoleRequest $request, User $user)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.update'), 403);

        DbContext::transaction(
            auth()->user()->id,
            'Mengubah peran pengguna',
            request()->ip(),
            function () use ($request, $user) {
                $roleCodes = $request->input('roles', []);
                $roles = Role::whereIn('code', $roleCodes)->get();
                $user->roles()->sync($roles->pluck('id'));
                $this->authorizer->flushCache($user);
            }
        );

        return redirect()->route('users.index')->with('success', 'Peran pengguna berhasil diubah.');
    }

    public function resetPassword(Request $request, User $user)
    {
        abort_unless($this->authorizer->can(auth()->user(), 'account.update'), 403);

        $request->validate(['password' => ['required', 'string', 'min:8']]);

        DbContext::transaction(
            auth()->user()->id,
            'Reset kata sandi pengguna',
            request()->ip(),
            function () use ($user, $request) {
                $user->setPassword($request->input('password'));
                $user->resetFailedLogin();
                $user->save();
            }
        );

        return back()->with('success', 'Kata sandi berhasil di-reset.');
    }
}
