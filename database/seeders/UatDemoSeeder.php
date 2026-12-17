<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Billing\Models\Invoice;
use App\Modules\Billing\Models\InvoiceItem;
use App\Modules\Billing\Models\Payment;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UatDemoSeeder extends Seeder
{
    /** Branch ID untuk demo (satu cabang MVP) */
    protected string $branchId = '00000000-0000-0000-0000-000000000001';

    public function run(): void
    {
        $this->createRolesAndPermissions();
        $this->createUsers();
        $this->createCustomersAndVehicles();
        $this->createWorkOrders();
        $this->createInvoicesAndPayments();

        $this->command->info('Data demo UAT berhasil dibuat.');
    }

    protected function createRolesAndPermissions(): void
    {
        // Roles and permissions are seeded by db/02_seed.sql.
        // This seeder only ensures demo users can reference them.
    }

    protected function createUsers(): void
    {
        $ownerRole = Role::where('code', 'OWN')->first();
        $admRole = Role::where('code', 'ADM')->first();
        $mekRole = Role::where('code', 'MEK')->first();
        $gdgRole = Role::where('code', 'GDG')->first();
        $ksrRole = Role::where('code', 'KSR')->first();

        $users = [
            [
                'username' => 'owner_demo',
                'email' => 'owner@demo.bengkel',
                'full_name' => 'Owner Demo',
                'role' => $ownerRole,
            ],
            [
                'username' => 'adm_demo',
                'email' => 'adm@demo.bengkel',
                'full_name' => 'Admin Demo',
                'role' => $admRole,
            ],
            [
                'username' => 'mek_demo',
                'email' => 'mek@demo.bengkel',
                'full_name' => 'Mekanik Demo',
                'role' => $mekRole,
            ],
            [
                'username' => 'gdg_demo',
                'email' => 'gdg@demo.bengkel',
                'full_name' => 'Gudang Demo',
                'role' => $gdgRole,
            ],
            [
                'username' => 'ksr_demo',
                'email' => 'ksr@demo.bengkel',
                'full_name' => 'Kasir Demo',
                'role' => $ksrRole,
            ],
        ];

        foreach ($users as $u) {
            $user = User::firstOrCreate(
                ['username' => $u['username']],
                [
                    'branch_id' => $this->branchId,
                    'email' => $u['email'],
                    'full_name' => $u['full_name'],
                    'password_hash' => bcrypt('password123'),
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            if ($u['role']) {
                $user->roles()->syncWithoutDetaching([$u['role']->id]);
            }
        }
    }

    protected function createCustomersAndVehicles(): void
    {
        $customer = Customer::firstOrCreate(
            ['phone' => '628123456789'],
            [
                'id' => (string) Str::uuid(),
                'branch_id' => $this->branchId,
                'name' => 'Budi Santoso',
                'email' => 'budi@example.com',
                'address' => 'Jalan Merdeka No. 1, Jakarta',
                'consent_at' => now(),
                'consent_channel' => 'lisan',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        Vehicle::firstOrCreate(
            ['plate_number' => 'B1234XYZ', 'branch_id' => $this->branchId],
            [
                'id' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'brand' => 'Toyota',
                'model' => 'Avanza',
                'year' => 2020,
                'type' => 'MPV',
                'chassis_number' => 'MH123456789',
                'last_odometer' => 45000,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    protected function createWorkOrders(): void
    {
        $customer = Customer::where('phone', '628123456789')->first();
        $vehicle = Vehicle::where('plate_number', 'B1234XYZ')->first();

        if (! $customer || ! $vehicle) {
            return;
        }

        $workOrder = WorkOrder::firstOrCreate(
            ['wo_no' => 'WO-DEMO-001', 'branch_id' => $this->branchId],
            [
                'id' => (string) Str::uuid(),
                'customer_id' => $customer->id,
                'vehicle_id' => $vehicle->id,
                'status' => 'completed',
                'started_at' => now()->subDays(2),
                'completed_at' => now()->subDay(),
                'created_at' => now()->subDays(3),
                'updated_at' => now()->subDay(),
            ]
        );

        // Create a completed WO item
        WorkOrderItem::firstOrCreate(
            ['work_order_id' => $workOrder->id, 'description' => 'Ganti Oli Mesin'],
            [
                'id' => (string) Str::uuid(),
                'item_type' => 'jasa',
                'service_id' => null,
                'sparepart_id' => null,
                'qty' => 1,
                'unit_price' => 150000,
                'cost_price' => 0,
                'is_done' => true,
                'is_additional' => false,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDay(),
            ]
        );

        WorkOrderItem::firstOrCreate(
            ['work_order_id' => $workOrder->id, 'description' => 'Filter Oli'],
            [
                'id' => (string) Str::uuid(),
                'item_type' => 'barang',
                'service_id' => null,
                'sparepart_id' => null,
                'qty' => 1,
                'unit_price' => 75000,
                'cost_price' => 50000,
                'is_done' => true,
                'is_additional' => false,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDay(),
            ]
        );
    }

    protected function createInvoicesAndPayments(): void
    {
        $workOrder = WorkOrder::where('wo_no', 'WO-DEMO-001')->first();
        if (! $workOrder) {
            return;
        }

        $customer = Customer::where('phone', '628123456789')->first();

        $invoice = Invoice::firstOrCreate(
            ['invoice_no' => 'INV-DEMO-001', 'branch_id' => $this->branchId],
            [
                'id' => (string) Str::uuid(),
                'work_order_id' => $workOrder->id,
                'customer_id' => $customer?->id,
                'status' => 'paid',
                'issued_at' => now()->subDay(),
                'subtotal' => 225000,
                'discount' => 0,
                'tax' => 24750,
                'total' => 249750,
                'paid_amount' => 249750,
                'created_at' => now()->subDay(),
                'updated_at' => now(),
            ]
        );

        // Invoice items
        foreach ($workOrder->items as $woItem) {
            InvoiceItem::firstOrCreate(
                ['invoice_id' => $invoice->id, 'work_order_item_id' => $woItem->id],
                [
                    'id' => (string) Str::uuid(),
                    'description' => $woItem->description,
                    'qty' => $woItem->qty,
                    'unit_price' => (int) $woItem->unit_price,
                    'created_at' => now()->subDay(),
                    'updated_at' => now(),
                ]
            );
        }

        // Payment
        Payment::firstOrCreate(
            ['invoice_id' => $invoice->id, 'method' => 'transfer'],
            [
                'id' => (string) Str::uuid(),
                'amount' => 249750,
                'paid_at' => now()->subDay(),
                'reference_no' => 'TRF-DEMO-001',
                'status' => 'recorded',
                'recorded_by' => User::where('username', 'ksr_demo')->first()->id ?? null,
                'created_at' => now()->subDay(),
                'updated_at' => now(),
            ]
        );
    }
}
