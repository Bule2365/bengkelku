<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Service\Models\WorkOrderItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class InvoiceItem extends Model
{
    protected $table = 'invoice_items';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'invoice_id',
        'work_order_item_id',
        'description',
        'qty',
        'unit_price',
        'line_total',
    ];

    protected $casts = [
        'qty' => 'float',
        'unit_price' => 'integer',
        'line_total' => 'integer',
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

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function workOrderItem()
    {
        return $this->belongsTo(WorkOrderItem::class, 'work_order_item_id');
    }
}
