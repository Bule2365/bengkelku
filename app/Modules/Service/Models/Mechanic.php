<?php

declare(strict_types=1);

namespace App\Modules\Service\Models;

use App\Modules\Identity\Models\User;
use App\Modules\Settings\Models\Branch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Mechanic extends Model
{
    protected $table = 'mechanics';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'branch_id',
        'user_id',
        'name',
        'is_active',
    ];

    protected $casts = [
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

    public function branch()
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function workOrders()
    {
        return $this->belongsToMany(WorkOrder::class, 'work_order_mechanics', 'mechanic_id', 'work_order_id');
    }
}
