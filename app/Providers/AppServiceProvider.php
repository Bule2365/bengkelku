<?php

namespace App\Providers;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\Payment;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Services\DatabaseStockReservationService;
use App\Modules\Inventory\Services\StockService;
use App\Modules\Service\Contracts\DatabasePartUsageChecker;
use App\Modules\Service\Contracts\PartUsageChecker;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Settings\Models\Service;
use App\Support\ApprovalApplierRegistry;
use App\Support\Authorizer;
use App\Support\Captcha\CaptchaVerifier;
use App\Support\Captcha\LocalCaptchaVerifier;
use App\Support\DbContext;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Authorizer::class, function ($app) {
            return new Authorizer;
        });

        $this->app->singleton(CaptchaVerifier::class, function ($app) {
            return new LocalCaptchaVerifier;
        });

        $this->app->singleton(StockService::class, function ($app) {
            return new StockService;
        });

        $this->app->singleton(StockReservationService::class, function ($app) {
            return new DatabaseStockReservationService;
        });

        $this->app->singleton(PartUsageChecker::class, function ($app) {
            return new DatabasePartUsageChecker;
        });
    }

    public function boot(): void
    {
        Gate::before(function (User $user, string $ability) {
            return app(Authorizer::class)->can($user, $ability);
        });

        app(ApprovalApplierRegistry::class)->register('price_change', function ($request, bool $approved): void {
            if (! $approved) {
                return;
            }

            $payload = is_string($request->payload) ? json_decode($request->payload, true) : ($request->payload ?? []);
            if (! isset($payload['default_price'])) {
                return;
            }

            DbContext::transaction(
                $request->decided_by ? (string) $request->decided_by : null,
                'Menerapkan persetujuan perubahan harga layanan',
                null,
                function () use ($request, $payload) {
                    $service = Service::where('id', $request->entity_id)->first();
                    if (! $service) {
                        return;
                    }

                    $service->update(['default_price' => (int) $payload['default_price']]);

                    DB::table('audit_logs')->insert([
                        'id' => (string) Str::uuid(),
                        'occurred_at' => now(),
                        'user_id' => $request->decided_by,
                        'action' => 'update',
                        'entity_type' => 'services',
                        'entity_id' => $service->id,
                        'old_value' => null,
                        'new_value' => json_encode(['default_price' => $payload['default_price']]),
                        'reason' => 'Persetujuan perubahan harga layanan (Owner)',
                        'ip_address' => null,
                    ]);
                }
            );
        });

        app(ApprovalApplierRegistry::class)->register('stock_adjustment', function ($request, bool $approved): void {
            if (! $approved) {
                return;
            }

            $payload = is_string($request->payload) ? json_decode($request->payload, true) : ($request->payload ?? []);

            DbContext::transaction(
                $request->decided_by ? (string) $request->decided_by : null,
                'Menerapkan persetujuan penyesuaian stok (Owner)',
                null,
                function () use ($request, $payload) {
                    DB::table('stock_movements')->insert([
                        'id' => (string) Str::uuid(),
                        'branch_id' => $request->branch_id,
                        'sparepart_id' => $request->entity_id,
                        'movement_type' => 'adjustment',
                        'direction' => (int) ($payload['direction'] ?? 1),
                        'qty' => (float) ($payload['qty'] ?? 0),
                        'unit_cost' => (int) ($payload['unit_cost'] ?? 0),
                        'ref_type' => 'adjustment',
                        'ref_id' => (string) Str::uuid(),
                        'reason' => 'Penyesuaian stok disetujui Owner: '.$request->reason,
                        'approved_by' => $request->decided_by,
                        'created_at' => now(),
                        'created_by' => $request->decided_by,
                    ]);
                }
            );
        });

        app(ApprovalApplierRegistry::class)->register('discount', function ($request, bool $approved): void {
            if (! $approved) {
                return;
            }

            $payload = is_string($request->payload) ? json_decode($request->payload, true) : ($request->payload ?? []);
            if (! isset($payload['invoice_id'], $payload['discount'])) {
                return;
            }

            DbContext::transaction(
                $request->decided_by ? (string) $request->decided_by : null,
                'Menerapkan persetujuan diskon invoice (Owner)',
                null,
                function () use ($request, $payload) {
                    $invoice = Invoice::where('id', $payload['invoice_id'])->first();
                    if (! $invoice || $invoice->status !== 'issued') {
                        return;
                    }

                    $discount = (int) $payload['discount'];
                    $subtotal = (int) $invoice->subtotal;
                    $vatPercent = (int) Settings::forBranch($invoice->branch_id)->vatPercent();
                    $taxableBase = $subtotal - $discount;
                    $tax = (int) round(($taxableBase * $vatPercent) / 100.0);
                    $total = $taxableBase + $tax;

                    $invoice->update([
                        'discount' => $discount,
                        'tax' => $tax,
                        'total' => $total,
                        'updated_at' => now(),
                    ]);

                    DB::table('audit_logs')->insert([
                        'id' => (string) Str::uuid(),
                        'occurred_at' => now(),
                        'user_id' => $request->decided_by,
                        'action' => 'update',
                        'entity_type' => 'invoices',
                        'entity_id' => $invoice->id,
                        'old_value' => null,
                        'new_value' => json_encode(['discount' => $discount, 'tax' => $tax, 'total' => $total]),
                        'reason' => 'Persetujuan diskon invoice (Owner): '.$request->reason,
                        'ip_address' => null,
                    ]);
                }
            );
        });

        app(ApprovalApplierRegistry::class)->register('payment_void', function ($request, bool $approved): void {
            if (! $approved) {
                return;
            }

            $payment = Payment::where('id', $request->entity_id)->first();
            if (! $payment || $payment->isVoided()) {
                return;
            }

            DbContext::transaction(
                $request->decided_by ? (string) $request->decided_by : null,
                'Menerapkan void pembayaran (Owner)',
                null,
                function () use ($request, $payment) {
                    $payment->update([
                        'status' => 'voided',
                        'void_reason' => $request->reason,
                        'voided_by' => $request->decided_by,
                        'updated_at' => now(),
                    ]);

                    DB::table('audit_logs')->insert([
                        'id' => (string) Str::uuid(),
                        'occurred_at' => now(),
                        'user_id' => $request->decided_by,
                        'action' => 'update',
                        'entity_type' => 'payments',
                        'entity_id' => $payment->id,
                        'old_value' => null,
                        'new_value' => json_encode(['status' => 'voided', 'void_reason' => $request->reason]),
                        'reason' => 'Void pembayaran disetujui Owner: '.$request->reason,
                        'ip_address' => null,
                    ]);
                }
            );
        });

        app(ApprovalApplierRegistry::class)->register('invoice_cancel', function ($request, bool $approved): void {
            if (! $approved) {
                return;
            }

            $invoice = Invoice::where('id', $request->entity_id)->first();
            if (! $invoice || $invoice->status === 'cancelled') {
                return;
            }

            if ($invoice->paid_amount > 0) {
                return;
            }

            DbContext::transaction(
                $request->decided_by ? (string) $request->decided_by : null,
                'Menerapkan pembatalan invoice (Owner)',
                null,
                function () use ($request, $invoice) {
                    $invoice->update([
                        'status' => 'cancelled',
                        'cancel_reason' => $request->reason,
                        'updated_at' => now(),
                    ]);

                    // Kembalikan WO dari invoiced ke completed
                    $workOrder = WorkOrder::where('id', $invoice->work_order_id)->first();
                    if ($workOrder && $workOrder->status === 'invoiced') {
                        $workOrder->update([
                            'status' => 'completed',
                            'updated_at' => now(),
                        ]);
                    }

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'occurred_at' => now(),
                        'user_id' => $request->decided_by,
                        'action' => 'update',
                        'entity_type' => 'invoices',
                        'entity_id' => $invoice->id,
                        'old_value' => null,
                        'new_value' => json_encode(['status' => 'cancelled', 'cancel_reason' => $request->reason]),
                        'reason' => 'Pembatalan invoice disetujui Owner: '.$request->reason,
                        'ip_address' => null,
                    ]);

                    DB::table('status_history')->insert([
                        'id' => (string) Str::uuid(),
                        'occurred_at' => now(),
                        'user_id' => $request->decided_by,
                        'action' => 'update',
                        'entity_type' => 'work_orders',
                        'entity_id' => $invoice->work_order_id,
                        'old_value' => null,
                        'new_value' => json_encode(['status' => 'completed']),
                        'reason' => 'Kembali ke Completed setelah invoice dibatalkan',
                        'ip_address' => null,
                    ]);
                }
            );
        });
    }
}
