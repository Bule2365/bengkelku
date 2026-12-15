<?php

declare(strict_types=1);

namespace App\Modules\Customer\Models;

use App\Modules\Settings\Models\Branch;
use App\Support\PlateNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Vehicle extends Model
{
    protected $table = 'vehicles';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id', 'customer_id', 'plate_number', 'brand', 'model',
        'year', 'vehicle_type', 'vin', 'last_odometer', 'is_active',
    ];

    protected $casts = [
        'year' => 'integer',
        'last_odometer' => 'integer',
        'is_active' => 'boolean',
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

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function ownershipHistories()
    {
        return $this->hasMany(VehicleOwnershipHistory::class, 'vehicle_id')->orderBy('from_date', 'desc');
    }

    public static function normalizePlate(string $plate): string
    {
        return (string) PlateNumber::normalize($plate);
    }
}
