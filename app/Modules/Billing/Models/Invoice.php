<?php

declare(strict_types=1);

namespace App\Modules\Billing\Models;

use App\Modules\Customer\Models\Customer;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Invoice extends Model
{
    protected $table = 'invoices';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'invoice_no',
        'work_order_id',
        'customer_id',
        'status',
        'issued_at',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'cancel_reason',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'discount' => 'integer',
        'tax' => 'integer',
        'total' => 'integer',
        'paid_amount' => 'integer',
        'issued_at' => 'datetime',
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

    public function items()
    {
        return $this->hasMany(InvoiceItem::class, 'invoice_id')->orderBy('id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'invoice_id')->orderBy('paid_at', 'desc');
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPartiallyPaid(): bool
    {
        return $this->status === 'partially_paid';
    }

    public function remaining(): int
    {
        return $this->total - $this->paid_amount;
    }
}
