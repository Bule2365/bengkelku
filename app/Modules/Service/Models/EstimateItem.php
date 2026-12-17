<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Settings\Models\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EstimateItem extends Model
{
    protected $table = 'estimate_items';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'estimate_id',
        'item_type',
        'service_id',
        'sparepart_id',
        'description',
        'qty',
        'unit_price',
    ];

    protected $casts = [
        'qty' => 'decimal:3',
        'unit_price' => 'integer',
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

    public function estimate()
    {
        return $this->belongsTo(Estimate::class, 'estimate_id');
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
