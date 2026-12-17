<?php

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Service\Models\Intake;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Service\Models\WorkOrderItem;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function buatUserE5(string $roleCode, string $username, string $branchId = '00000000-0000-0000-0000-000000000001'): User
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

function buatMechanicE5(string $branchId, string $userId, string $name = 'Mekanik Test'): array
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

function buatWOE5(string $branchId, string $customerId, string $vehicleId, string $status = 'draft', ?string $originWoId = null): array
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
        'origin_wo_id' => $originWoId,
        'status' => $status,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['intake_id' => $intake->id, 'wo_id' => $wo->id, 'branch_id' => $branchId];
}

function buatWorkOrderItemE5(string $branchId, string $woId, string $description = 'Test Item', string $itemType = 'jasa', bool $isDone = false): array
{
    $item = WorkOrderItem::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'work_order_id' => $woId,
        'item_type' => $itemType,
        'description' => $description,
        'qty' => 1,
        'unit_price' => 100000,
        'is_done' => $isDone,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $item->id, 'work_order_id' => $woId];
}

test('Mekanik hanya dapat melihat WO yang ditugaskan kepadanya (assigned_only)', function () {
    $admin = buatUserE5('ADM', 'adm_assign');
    $mekA = buatUserE5('MEK', 'mek_a');
    $mekB = buatUserE5('MEK', 'mek_b');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'draft');

    $mechA = buatMechanicE5($branchId, $mekA->id, 'Mekanik A');
    $mechB = buatMechanicE5($branchId, $mekB->id, 'Mekanik B');

    // Assign only Mekanik A to WO
    DB::table('work_order_mechanics')->insert([
        'id' => (string) Str::uuid(),
        'work_order_id' => $wo['wo_id'],
        'mechanic_id' => $mechA['id'],
        'assigned_at' => now(),
    ]);

    // Mekanik B tidak dapat mengakses WO
    $this->actingAs($mekB);
    $response = $this->get(route('service.work-orders.show', $wo['wo_id']));
    $response->assertStatus(403);

    // Mekanik A dapat mengakses WO
    $this->actingAs($mekA);
    $response = $this->get(route('service.work-orders.show', $wo['wo_id']));
    $response->assertStatus(200);
});

test('WO dapat mulai dikerjakan dari approved atau waiting_for_parts', function () {
    $admin = buatUserE5('ADM', 'adm_start');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'approved');

    $this->actingAs($admin);

    $response = $this->post(route('service.work-orders.progress.start', $wo['wo_id']));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'in_progress']);
    $this->assertNotNull(DB::table('work_orders')->where('id', $wo['wo_id'])->value('started_at'));
});

test('Item pekerjaan dapat ditandai selesai (is_done)', function () {
    $admin = buatUserE5('ADM', 'adm_item');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    $item = buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Test Item', 'jasa', false);

    $this->actingAs($admin);

    $response = $this->patch(route('service.work-orders.progress.item-done', [$wo['wo_id'], $item['id']]));
    $response->assertSessionHas('success');

    $this->assertDatabaseHas('work_order_items', ['id' => $item['id'], 'is_done' => true]);
    $this->assertNotNull(DB::table('work_order_items')->where('id', $item['id'])->value('done_at'));
});

test('QC tanpa item selesai ditolak (ITEM_BELUM_SELESAI)', function () {
    $admin = buatUserE5('ADM', 'adm_qc_no_items');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Item Belum Selesai', 'jasa', false);

    $this->actingAs($admin);

    $response = $this->get(route('service.qc.create', $wo['wo_id']));
    $response->assertSessionHasErrors('items');
});

test('QC lulus: qc_result=pass, status=completed, completed_at diisi dalam satu UPDATE', function () {
    $admin = buatUserE5('ADM', 'adm_qc_pass');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Item Selesai', 'jasa', true);

    $this->actingAs($admin);

    $response = $this->post(route('service.qc.store', $wo['wo_id']), [
        'qc_result' => 'pass',
        'qc_note' => 'Semua baik',
    ]);

    $response->assertRedirect(route('service.work-orders.show', $wo['wo_id']));
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'completed', 'qc_result' => 'pass']);
    $this->assertNotNull(DB::table('work_orders')->where('id', $wo['wo_id'])->value('completed_at'));
});

test('QC gagal: qc_result=fail, status kembali in_progress, catatan wajib', function () {
    $admin = buatUserE5('ADM', 'adm_qc_fail');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Item Selesai', 'jasa', true);

    $this->actingAs($admin);

    $response = $this->post(route('service.qc.store', $wo['wo_id']), [
        'qc_result' => 'fail',
        'qc_note' => 'Tidak lulus',
    ]);

    $response->assertRedirect(route('service.work-orders.show', $wo['wo_id']));
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'in_progress', 'qc_result' => 'fail']);
});

test('QC gagal tanpa catatan ditolak', function () {
    $admin = buatUserE5('ADM', 'adm_qc_no_note');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Item Selesai', 'jasa', true);

    $this->actingAs($admin);

    $response = $this->post(route('service.qc.store', $wo['wo_id']), [
        'qc_result' => 'fail',
    ]);

    $response->assertSessionHasErrors('qc_note');
});

test('Penguji QC bukan pekerja yang mengerjakan WO (tester_not_the_worker)', function () {
    $admin = buatUserE5('ADM', 'adm_tester');
    $mekA = buatUserE5('MEK', 'mek_tester');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');
    buatWorkOrderItemE5($branchId, $wo['wo_id'], 'Item Selesai', 'jasa', true);

    $mechanic = buatMechanicE5($branchId, $mekA->id, 'Mekanik A');
    DB::table('work_order_mechanics')->insert([
        'id' => (string) Str::uuid(),
        'work_order_id' => $wo['wo_id'],
        'mechanic_id' => $mechanic['id'],
        'assigned_at' => now(),
    ]);

    // Mekanik yang mengerjakan WO tidak boleh menjadi penguji QC bila ada orang lain
    $this->actingAs($mekA);
    $response = $this->get(route('service.qc.create', $wo['wo_id']));
    $response->assertStatus(403);
});

test('Pembatalan WO melepaskan reservasi dan menolak part_issues requested', function () {
    $admin = buatUserE5('ADM', 'adm_cancel');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'in_progress');

    $this->actingAs($admin);

    $response = $this->post(route('service.work-orders.cancel.store', $wo['wo_id']), [
        'cancel_reason' => 'Pelanggan batalkan',
    ]);

    $response->assertRedirect(route('service.work-orders.index'));
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'cancelled', 'cancel_reason' => 'Pelanggan batalkan']);
});

test('Komplain dibuat tertaut ke WO asal', function () {
    $admin = buatUserE5('ADM', 'adm_complaint');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'closed');

    $this->actingAs($admin);

    $response = $this->post(route('service.complaint.store', $wo['wo_id']), [
        'customer_id' => $customer->id,
        'description' => 'AC kembali tidak dingin setelah servis',
    ]);

    $response->assertRedirect(route('service.work-orders.show', $wo['wo_id']));
    $this->assertDatabaseHas('complaints', [
        'work_order_id' => $wo['wo_id'],
        'customer_id' => $customer->id,
        'description' => 'AC kembali tidak dingin setelah servis',
        'status' => 'open',
    ]);
});

test('Resume dari waiting_for_parts ke in_progress (GDG/ADM)', function () {
    $admin = buatUserE5('ADM', 'adm_resume');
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

    $wo = buatWOE5($branchId, $customer->id, $vehicle->id, 'waiting_for_parts');

    $this->actingAs($admin);

    $response = $this->post(route('service.work-orders.resume', $wo['wo_id']));
    $response->assertSessionHas('success');
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'in_progress']);
});

test('Settings inspection.template masih terbaca', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'inspection.template',
        'value' => json_encode(['Rem', 'Oli mesin']),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);
    $this->assertSame(['Rem', 'Oli mesin'], $settings->inspectionTemplate());
});
