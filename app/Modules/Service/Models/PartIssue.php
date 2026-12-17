<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Inventory\Models\Sparepart;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PartIssue extends Model
{
    protected $table = 'part_issues';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'work_order_item_id',
        'sparepart_id',
        'qty',
        'status',
        'requested_by',
        'confirmed_by',
        'confirmed_at',
        'movement_id',
        'reject_reason',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'confirmed_at' => 'datetime',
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

    public function workOrderItem()
    {
        return $this->belongsTo(WorkOrderItem::class, 'work_order_item_id');
    }

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'sparepart_id');
    }
}
