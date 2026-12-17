<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Intake extends Model
{
    protected $table = 'intakes';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'booking_id',
        'customer_id',
        'vehicle_id',
        'arrived_at',
        'odometer',
        'complaint_note',
        'condition_note',
        'received_by',
    ];

    protected $casts = [
        'arrived_at' => 'datetime',
        'odometer' => 'integer',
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

    public function booking()
    {
        return $this->belongsTo(WorkOrder::class, 'booking_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function workOrder()
    {
        return $this->hasOne(WorkOrder::class, 'intake_id');
    }
}
