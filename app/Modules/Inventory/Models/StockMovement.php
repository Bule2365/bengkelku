<?php

declare(strict_types=1);

namespace App\Modules\Inventory\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class StockMovement extends Model
{
    protected $table = 'stock_movements';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'sparepart_id',
        'movement_type',
        'direction',
        'qty',
        'unit_cost',
        'ref_type',
        'ref_id',
        'reason',
        'approved_by',
    ];

    protected $casts = [
        'direction' => 'integer',
        'qty' => 'decimal:3',
        'unit_cost' => 'integer',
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

    public function sparepart()
    {
        return $this->belongsTo(Sparepart::class, 'sparepart_id');
    }
}
