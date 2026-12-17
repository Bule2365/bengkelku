<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Settings\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class WorkOrderItem extends Model
{
    protected $table = 'work_order_items';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'work_order_id',
        'estimate_item_id',
        'item_type',
        'service_id',
        'sparepart_id',
        'description',
        'qty',
        'unit_price',
        'cost_price',
        'is_additional',
        'is_done',
        'done_at',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'unit_price' => 'integer',
        'cost_price' => 'integer',
        'is_additional' => 'boolean',
        'is_done' => 'boolean',
        'done_at' => 'datetime',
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

    public function workOrder()
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    public function estimateItem()
    {
        return $this->belongsTo(EstimateItem::class, 'estimate_item_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'sparepart_id');
    }
}
