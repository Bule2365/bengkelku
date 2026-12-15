<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class Settings
{
    protected string $branchId;

    public function __construct(string $branchId)
    {
        $this->branchId = $branchId;
    }

    public static function forBranch(string $branchId): self
    {
        return new self($branchId);
    }

    public function raw(string $key, mixed $default = null): mixed
    {
        $cacheKey = "bengkel.settings.{$this->branchId}.{$key}";

        return Cache::tags(['settings'])->remember($cacheKey, 300, function () use ($key, $default) {
            $row = DB::table('workshop_settings')
                ->where('branch_id', $this->branchId)
                ->where('key', $key)
                ->value('value');

            if ($row === null || $row === '') {
                return $default;
            }

            $decoded = json_decode($row, true);

            return json_last_error() === JSON_ERROR_NONE ? $decoded : $row;
        });
    }

    public function flushCache(): void
    {
        Cache::tags(['settings'])->flush();
    }

    public function capacityMaxPerSlot(): int
    {
        return (int) $this->raw('capacity.max_per_slot', 0);
    }

    public function capacitySlotMinutes(): int
    {
        return (int) $this->raw('capacity.slot_minutes', 60);
    }

    public function weeklyHours(): array
    {
        $value = $this->raw('hours.weekly', []);

        if (! is_array($value)) {
            return [];
        }

        return $value;
    }

    public function businessHours(string $day): ?array
    {
        $weekly = $this->weeklyHours();
        $day = strtolower($day);

        if (! isset($weekly[$day])) {
            return null;
        }

        $hours = $weekly[$day];

        if ($hours === null) {
            return null;
        }

        if (! is_array($hours) || ! isset($hours['open'], $hours['close'])) {
            return null;
        }

        return ['open' => $hours['open'], 'close' => $hours['close']];
    }

    public function inspectionTemplate(): array
    {
        $value = $this->raw('inspection.template', []);

        if (! is_array($value)) {
            return [];
        }

        return array_values($value);
    }

    public function publicWhatsappNumber(): string
    {
        $value = $this->raw('public.whatsapp_number', '');

        return is_string($value) ? $value : '';
    }

    public function maxPendingPerPhone(): int
    {
        return (int) $this->raw('booking.max_pending_per_phone', 2);
    }

    public function pendingExpiryMinutes(): int
    {
        return (int) $this->raw('booking.pending_expiry_minutes', 1440);
    }

    public function noshowToleranceMinutes(): int
    {
        return (int) $this->raw('booking.noshow_tolerance_minutes', 30);
    }

    public function stockAdjustmentThreshold(): int
    {
        return (int) $this->raw('approval.stock_adjustment_value', 500000);
    }

    public function opnameDiffPercent(): int
    {
        return (int) $this->raw('approval.opname_diff_percent', 5);
    }

    public function invoiceDiscountThreshold(): int
    {
        return (int) $this->raw('approval.invoice_discount_value', 100000);
    }

    public function vatPercent(): int
    {
        return (int) $this->raw('tax.vat_percent', 0);
    }

    public function costingMethod(): string
    {
        $value = $this->raw('costing.method', 'moving_average');

        return is_string($value) ? $value : 'moving_average';
    }
}
