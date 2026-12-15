<?php

declare(strict_types=1);

namespace App\Support;

use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Authorizer
{
    public function can(User $user, string $permissionCode): bool
    {
        $permissions = $this->permissionsForUser($user);

        return isset($permissions[$permissionCode]);
    }

    public function restriction(User $user, string $permissionCode): ?string
    {
        $permissions = $this->permissionsForUser($user);

        return $permissions[$permissionCode]['restriction'] ?? null;
    }

    public function allPermissions(User $user): array
    {
        return array_keys($this->permissionsForUser($user));
    }

    protected function permissionsForUser(User $user): array
    {
        $cacheKey = "bengkel.authorizer.{$user->id}";

        return Cache::tags(['authorizer'])->remember($cacheKey, 300, function () use ($user) {
            $rows = DB::table('role_permissions')
                ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
                ->join('user_roles', 'role_permissions.role_id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $user->id)
                ->select('permissions.code as code', 'role_permissions.restriction as restriction')
                ->get();

            $result = [];
            foreach ($rows as $row) {
                $result[$row->code] = ['restriction' => $row->restriction];
            }

            return $result;
        });
    }

    public function flushCache(User $user): void
    {
        Cache::tags(['authorizer'])->forget("bengkel.authorizer.{$user->id}");
    }
}
