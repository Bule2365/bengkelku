<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Sparepart extends Model
{
    protected $table = 'spareparts';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'sku',
        'name',
        'category_id',
        'brand',
        'spec',
        'uom',
        'cost_price',
        'sell_price',
        'location',
        'min_stock',
        'is_active',
    ];

    protected $casts = [
        'cost_price' => 'integer',
        'sell_price' => 'integer',
        'min_stock' => 'decimal:3',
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

    public function category()
    {
        return $this->belongsTo(SparepartCategory::class, 'category_id');
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class, 'sparepart_id');
    }

    public function stockReservations()
    {
        return $this->hasMany(StockReservation::class, 'sparepart_id');
    }

    public function partIssues()
    {
        return $this->hasMany(PartIssue::class, 'sparepart_id');
    }
}
