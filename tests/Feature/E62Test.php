<?php

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Contracts\PartUsageChecker;
use App\Modules\Service\Models\Intake;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\PartIssue;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function buatUserE62(string $roleCode, string $username, string $branchId = '00000000-0000-0000-0000-000000000001'): User
{
    $user = User::create([
        'branch_id' => $branchId,
        'username' => $username,
        'email' => "{$username}@example.com",
        'full_name' => ucfirst($username),
        'password_hash' => bcrypt('rahasia123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $role = Role::where('code', $roleCode)->first();
    $user->roles()->sync([$role->id]);

    return $user;
}

function buatMechanicE62(string $branchId, string $userId, string $name = 'Mekanik Test'): array
{
    $mechanic = Mechanic::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'user_id' => $userId,
        'name' => $name,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $mechanic->id, 'user_id' => $userId];
}

function buatWOE62(string $branchId, string $customerId, string $vehicleId, string $status = 'draft'): array
{
    $intake = Intake::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customerId,
        'vehicle_id' => $vehicleId,
        'odometer' => 50000,
        'complaint_note' => 'Test complaint',
        'condition_note' => 'Baik',
        'received_by' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $wo = WorkOrder::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'wo_no' => 'WO-2026-000001',
        'intake_id' => $intake->id,
        'customer_id' => $customerId,
        'vehicle_id' => $vehicleId,
        'status' => $status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['intake_id' => $intake->id, 'wo_id' => $wo->id, 'branch_id' => $branchId];
}

function buatWorkOrderItemE62(string $branchId, string $woId, string $description = 'Test Item', string $itemType = 'barang', float $qty = 10, int $unitPrice = 100000, ?string $sparepartId = null): array
{
    $item = WorkOrderItem::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_id' => $woId,
        'estimate_item_id' => null,
        'item_type' => $itemType,
        'service_id' => null,
        'sparepart_id' => $sparepartId,
        'description' => $description,
        'qty' => $qty,
        'unit_price' => $unitPrice,
        'cost_price' => 60000,
        'is_additional' => false,
        'is_done' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $item->id, 'work_order_id' => $woId];
}

function buatSparepartE62(string $branchId, string $sku = 'SP-001', int $sellPrice = 100000, int $costPrice = 60000): array
{
    $sp = Sparepart::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'sku' => $sku,
        'name' => 'Sparepart Test',
        'uom' => 'pcs',
        'cost_price' => $costPrice,
        'sell_price' => $sellPrice,
        'min_stock' => 0,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $sp->id, 'branch_id' => $branchId, 'sell_price' => $sellPrice, 'cost_price' => $costPrice];
}

function insertMovementE62(string $sparepartId, string $branchId, string $movementType, int $direction, float $qty, int $unitCost, string $refType, string $refId, string $reason): void
{
    DB::table('stock_movements')->insert([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'sparepart_id' => $sparepartId,
        'movement_type' => $movementType,
        'direction' => $direction,
        'qty' => $qty,
        'unit_cost' => $unitCost,
        'ref_type' => $refType,
        'ref_id' => $refId,
        'reason' => $reason,
        'approved_by' => null,
        'created_at' => now(),
        'created_by' => null,
    ]);
}

test('Reservasi parsial: reserve only what is available, shortage reported', function () {
    $admin = buatUserE62('ADM', 'adm_reserve');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-001', 100000, 60000);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 10, 100000, $sp['id']);

    // Stok hanya 5, tapi butuh 10
    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 5, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $service = app(StockReservationService::class);
    $result = $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));

    $this->assertTrue($result->hasShortage);
    $this->assertCount(1, $result->shortages);
    $this->assertSame(5, (float) $result->reservations[0]['reserved']);
});

test('WO waiting_for_parts otomatis saat reservasi shortage (via StockReservationService)', function () {
    $admin = buatUserE62('ADM', 'adm_waiting');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-002', 100000, 60000);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 10, 100000, $sp['id']);

    // Tidak ada stok sama sekali
    $service = app(StockReservationService::class);
    $result = $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));

    $this->assertTrue($result->hasShortage);
});

test('Penerimaan barang melengkapi reservasi WO waiting_for_parts', function () {
    $admin = buatUserE62('ADM', 'adm_receipt');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-003', 100000, 60000);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 5, 100000, $sp['id']);

    $this->actingAs($admin);

    // Coba reserve - stok 0, jadi shortage
    $service = app(StockReservationService::class);
    $result = $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));
    $this->assertTrue($result->hasShortage);

    // Sekarang terima barang 10 unit
    $this->post(route('inventory.goods-receipt.store'), [
        'supplier_id' => null,
        'supplier_doc_no' => 'INV-001',
        'items' => [
            0 => [
                'sparepart_id' => $sp['id'],
                'qty' => 10,
                'unit_cost' => 60000,
            ],
        ],
    ]);

    $receipt = DB::table('goods_receipts')->where('branch_id', $branchId)->first();

    // Konfirmasi penerimaan
    $this->patch(route('inventory.goods-receipt.confirm', $receipt->id), []);

    // Setelah konfirmasi, reserve lagi - stok sekarang cukup
    $result2 = $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));
    $this->assertFalse($result2->hasShortage);
});

test('Konfirmasi pemakaian ditolak bila mengambil stok yang sudah di-reservasi WO lain (STOK_DIRESERVASI_WO_LAIN)', function () {
    $admin = buatUserE62('ADM', 'adm_confirm');
    $gudang = buatUserE62('GDG', 'gudang_confirm');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-004', 100000, 60000);

    // Stok hanya 5 unit
    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 5, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $wo1 = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item1 = buatWorkOrderItemE62($branchId, $wo1['wo_id'], 'Filter Oli', 'barang', 5, 100000, $sp['id']);

    $wo2 = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item2 = buatWorkOrderItemE62($branchId, $wo2['wo_id'], 'Filter Oli Kedua', 'barang', 5, 100000, $sp['id']);

    // Reserve semua stok 5 untuk WO1
    $service = app(StockReservationService::class);
    $service->reserveForWorkOrder(WorkOrder::find($wo1['wo_id']));

    // Buat part_issue untuk WO2 yang meminta 5 unit (sama sparepart)
    $partIssue = PartIssue::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_item_id' => $item2['id'],
        'sparepart_id' => $sp['id'],
        'qty' => 5,
        'status' => 'requested',
        'requested_by' => $admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($gudang);

    // Coba konfirmasi part_issue WO2 - stok sudah di-reservasi WO1, harus ditolak
    $response = $this->post(route('service.part-issue.confirm', $partIssue->id), [
        'confirm' => true,
    ]);

    $response->assertSessionHasErrors('stock');
    $this->assertDatabaseHas('part_issues', ['id' => $partIssue->id, 'status' => 'rejected']);
});

test('Pemakaian mengurangi stok dan tercatat dengan referensi WO (UAT-10)', function () {
    $admin = buatUserE62('ADM', 'adm_usage');
    $gudang = buatUserE62('GDG', 'gudang_usage');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-005', 100000, 60000);

    // Stok 10 unit
    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 10, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 3, 100000, $sp['id']);

    // Reserve 3 untuk WO
    $service = app(StockReservationService::class);
    $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));

    // Buat part_issue requested
    $partIssue = PartIssue::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_item_id' => $item['id'],
        'sparepart_id' => $sp['id'],
        'qty' => 3,
        'status' => 'requested',
        'requested_by' => $admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($gudang);

    // Konfirmasi pemakaian
    $this->post(route('service.part-issue.confirm', $partIssue->id), [
        'confirm' => true,
    ]);

    $this->assertDatabaseHas('part_issues', ['id' => $partIssue->id, 'status' => 'confirmed']);
    $this->assertDatabaseHas('stock_movements', [
        'sparepart_id' => $sp['id'],
        'movement_type' => 'wo_usage',
        'direction' => -1,
        'qty' => 3,
    ]);

    // Stok sekarang 7 (10 - 3)
    $balance = DB::table('v_stock_balance')->where('sparepart_id', $sp['id'])->first();
    $this->assertSame(7, (int) $balance->on_hand);
});

test('Daftar kekurangan hilang setelah barang masuk (UAT-26)', function () {
    $admin = buatUserE62('ADM', 'adm_shortage');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-006', 100000, 60000);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 10, 100000, $sp['id']);

    $this->actingAs($admin);

    // Sebelum barang masuk, ada kekurangan
    $shortagesBefore = DB::table('v_stock_shortage')->where('work_order_id', $wo['wo_id'])->get();
    $this->assertCount(1, $shortagesBefore);

    // Terima barang 10 unit
    $this->post(route('inventory.goods-receipt.store'), [
        'supplier_id' => null,
        'supplier_doc_no' => 'INV-002',
        'items' => [
            0 => [
                'sparepart_id' => $sp['id'],
                'qty' => 10,
                'unit_cost' => 60000,
            ],
        ],
    ]);

    $receipt = DB::table('goods_receipts')->where('branch_id', $branchId)->first();
    $this->patch(route('inventory.goods-receipt.confirm', $receipt->id), []);

    // Setelah barang masuk dan reserve, kekurangan seharusnya hilang
    $shortagesAfter = DB::table('v_stock_shortage')->where('work_order_id', $wo['wo_id'])->get();
    $this->assertCount(0, $shortagesAfter);
});

test('QC ditolak bila pemakaian sparepart belum tercatat (PEMAKAIAN_BELUM_TERCATAT)', function () {
    $admin = buatUserE62('ADM', 'adm_qc_no_usage');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-007', 100000, 60000);

    // Stok cukup
    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 10, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'in_progress');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 5, 100000, $sp['id']);

    // Reserve tapi belum konfirmasi pemakaian
    $service = app(StockReservationService::class);
    $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));

    $this->actingAs($admin);

    // Coba QC - harus ditolak karena pemakaian belum tercatat
    $response = $this->get(route('service.qc.create', $wo['wo_id']));
    $response->assertSessionHasErrors('items');
});

test('Pembatalan WO melepas reservasi dan menolak part_issues requested', function () {
    $admin = buatUserE62('ADM', 'adm_cancel_wo');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-008', 100000, 60000);

    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 10, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 5, 100000, $sp['id']);

    // Reserve
    $service = app(StockReservationService::class);
    $service->reserveForWorkOrder(WorkOrder::find($wo['wo_id']));

    // Buat part_issue requested
    $partIssue = PartIssue::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_item_id' => $item['id'],
        'sparepart_id' => $sp['id'],
        'qty' => 5,
        'status' => 'requested',
        'requested_by' => $admin->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($admin);

    $response = $this->post(route('service.work-orders.cancel.store', $wo['wo_id']), [
        'cancel_reason' => 'Pelanggan batalkan',
    ]);

    $response->assertRedirect(route('service.work-orders.index'));
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'cancelled']);
    $this->assertDatabaseHas('part_issues', ['id' => $partIssue->id, 'status' => 'rejected']);
    $this->assertDatabaseHas('stock_reservations', [
        'work_order_item_id' => $item['id'],
        'status' => 'released',
    ]);
});

test('Konkurensi: dua WO berebut stok terakhir, satu berhasil satu gagal', function () {
    $admin = buatUserE62('ADM', 'adm_concurrency');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $sp = buatSparepartE62($branchId, 'FILTER-009', 100000, 60000);

    // Stok hanya 5 unit
    insertMovementE62($sp['id'], $branchId, 'receipt', 1, 5, 60000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    $wo1 = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item1 = buatWorkOrderItemE62($branchId, $wo1['wo_id'], 'Filter Oli 1', 'barang', 5, 100000, $sp['id']);

    $wo2 = buatWOE62($branchId, $customer->id, $vehicle->id, 'approved');
    $item2 = buatWorkOrderItemE62($branchId, $wo2['wo_id'], 'Filter Oli 2', 'barang', 5, 100000, $sp['id']);

    $service = app(StockReservationService::class);

    // WO1 reserve dulu - mendapat 5 unit
    $result1 = $service->reserveForWorkOrder(WorkOrder::find($wo1['wo_id']));
    $this->assertFalse($result1->hasShortage);

    // WO2 reserve setelahnya - stok sudah 0, shortage
    $result2 = $service->reserveForWorkOrder(WorkOrder::find($wo2['wo_id']));
    $this->assertTrue($result2->hasShortage);
});

test('DatabasePartUsageChecker mengembalikan item yang pemakaian belum tercatat', function () {
    $admin = buatUserE62('ADM', 'adm_usage_checker');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'in_progress');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 5, 100000);

    $checker = app(PartUsageChecker::class);
    $unmet = $checker->unmetItems(WorkOrder::find($wo['wo_id']));

    $this->assertContains($item['id'], $unmet);
});

test('DatabasePartUsageChecker mengembalikan kosong bila semua pemakaian tercatat', function () {
    $admin = buatUserE62('ADM', 'adm_usage_checker_ok');
    $branchId = $admin->branch_id;
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => 'Pelanggan Test',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $wo = buatWOE62($branchId, $customer->id, $vehicle->id, 'in_progress');
    $item = buatWorkOrderItemE62($branchId, $wo['wo_id'], 'Filter Oli', 'barang', 5, 100000);

    // Buat part_issue confirmed yang mencakup qty item
    PartIssue::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_item_id' => $item['id'],
        'sparepart_id' => null,
        'qty' => 5,
        'status' => 'confirmed',
        'requested_by' => $admin->id,
        'confirmed_by' => $admin->id,
        'confirmed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $checker = app(PartUsageChecker::class);
    $unmet = $checker->unmetItems(WorkOrder::find($wo['wo_id']));

    $this->assertNotContains($item['id'], $unmet);
});

test('Owner dapat mengakses halaman konfirmasi pemakaian sparepart', function () {
    $user = buatUserE62('OWN', 'owner_confirm');
    $this->actingAs($user);

    $response = $this->get(route('service.part-issue.confirm.index'));
    $response->assertStatus(200);
});

test('Gudang dapat mengakses halaman konfirmasi pemakaian sparepart', function () {
    $user = buatUserE62('GDG', 'gudang_confirm_access');
    $this->actingAs($user);

    $response = $this->get(route('service.part-issue.confirm.index'));
    $response->assertStatus(200);
});

test('Mekanik tidak dapat mengakses halaman konfirmasi pemakaian sparepart (403)', function () {
    $user = buatUserE62('MEK', 'mek_confirm_access');
    $this->actingAs($user);

    $response = $this->get(route('service.part-issue.confirm.index'));
    $response->assertStatus(403);
});

test('Owner dapat mengakses daftar kekurangan stok', function () {
    $user = buatUserE62('OWN', 'owner_shortage');
    $this->actingAs($user);

    $response = $this->get(route('service.stock-shortage.index'));
    $response->assertStatus(200);
});
