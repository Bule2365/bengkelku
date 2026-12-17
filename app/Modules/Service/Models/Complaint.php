<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Customer\Models\Customer;
use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Complaint extends Model
{
    protected $table = 'complaints';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'work_order_id',
        'customer_id',
        'description',
        'status',
        'resolution_wo_id',
    ];

    protected $casts = [
        'status' => 'string',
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

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function resolutionWorkOrder()
    {
        return $this->belongsTo(WorkOrder::class, 'resolution_wo_id');
    }
}
