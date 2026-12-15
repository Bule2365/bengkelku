<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

class DbContext
{
    public static function transaction(string $userId, ?string $reason, ?string $ip, Closure $callback): mixed
    {
        return DB::transaction(function () use ($userId, $reason, $ip, $callback) {
            DB::statement("SELECT set_config('app.user_id', ?, true)", [$userId]);
            DB::statement("SELECT set_config('app.reason', ?, true)", [$reason ?? '']);
            DB::statement("SELECT set_config('app.ip', ?, true)", [$ip ?? '']);

            return $callback();
        });
    }
}
