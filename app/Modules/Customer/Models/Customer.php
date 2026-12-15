<?php

declare(strict_types=1);

namespace App\Modules\Customer\Models;

use App\Modules\Settings\Models\Branch;
use App\Support\Phone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Customer extends Model
{
    protected $table = 'customers';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id', 'name', 'phone', 'email', 'address',
        'consent_at', 'consent_channel', 'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'consent_at' => 'datetime',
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

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function vehicles()
    {
        return $this->hasMany(Vehicle::class, 'customer_id')->orderBy('created_at', 'desc');
    }

    public function ownershipHistories()
    {
        return $this->hasMany(VehicleOwnershipHistory::class, 'customer_id')->orderBy('from_date', 'desc');
    }

    public static function normalizePhone(string $phone): string
    {
        return (string) Phone::normalize($phone);
    }
}
