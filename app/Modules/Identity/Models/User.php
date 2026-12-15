<?php

declare(strict_types=1);

namespace App\Modules\Identity\Models;

use App\Modules\Settings\Models\Branch;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use Notifiable;

    protected $table = 'users';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id', 'username', 'email', 'password_hash', 'full_name',
        'is_active', 'last_login_at', 'failed_login_count', 'locked_until',
        'two_factor_enabled', 'two_factor_secret',
    ];

    protected $hidden = [
        'password_hash', 'two_factor_secret', 'failed_login_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'failed_login_count' => 'integer',
        'last_login_at' => 'datetime',
        'locked_until' => 'datetime',
    ];

    public static function boot(): void
    {
        parent::boot();

        static::creating(function (self $model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function getAuthPassword(): string
    {
        return $this->password_hash;
    }

    public function setPassword(string $password): void
    {
        $this->password_hash = Hash::make($password);
    }

    public function checkPassword(string $password): bool
    {
        return Hash::check($password, $this->password_hash);
    }

    public function incrementFailedLogin(): void
    {
        $this->failed_login_count += 1;
        $this->save();
    }

    public function resetFailedLogin(): void
    {
        $this->failed_login_count = 0;
        $this->locked_until = null;
        $this->save();
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until > now();
    }

    public function roles()
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function hasRole(string $code): bool
    {
        return $this->roles->contains('code', $code);
    }
}
