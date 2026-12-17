<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Estimate extends Model
{
    protected $table = 'estimates';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'work_order_id',
        'version',
        'status',
        'total',
        'sent_at',
        'sent_channel',
    ];

    protected $casts = [
        'version' => 'integer',
        'total' => 'integer',
        'sent_at' => 'datetime',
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

    public function items()
    {
        return $this->hasMany(EstimateItem::class, 'estimate_id')->orderBy('id');
    }

    public function approvals()
    {
        return $this->hasMany(Approval::class, 'estimate_id')->orderBy('created_at', 'desc');
    }
}
