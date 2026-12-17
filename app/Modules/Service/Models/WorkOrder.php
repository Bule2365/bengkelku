<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WorkOrder extends Model
{
    protected $table = 'work_orders';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'wo_no',
        'intake_id',
        'customer_id',
        'vehicle_id',
        'origin_wo_id',
        'status',
        'started_at',
        'completed_at',
        'qc_result',
        'qc_note',
        'qc_by',
        'delivered_at',
        'delivered_to',
        'delivered_odometer',
        'cancel_reason',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'delivered_at' => 'datetime',
        'delivered_odometer' => 'integer',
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

    public function intake()
    {
        return $this->belongsTo(Intake::class, 'intake_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicle_id');
    }

    public function originWorkOrder()
    {
        return $this->belongsTo(WorkOrder::class, 'origin_wo_id');
    }

    public function estimate()
    {
        return $this->hasOne(Estimate::class, 'work_order_id');
    }

    public function estimates()
    {
        return $this->hasMany(Estimate::class, 'work_order_id')->orderBy('version', 'desc');
    }

    public function items()
    {
        return $this->hasMany(WorkOrderItem::class, 'work_order_id');
    }

    public function mechanics()
    {
        return $this->belongsToMany(Mechanic::class, 'work_order_mechanics', 'work_order_id', 'mechanic_id');
    }

    public function inspection()
    {
        return $this->hasOne(Inspection::class, 'work_order_id');
    }
}
