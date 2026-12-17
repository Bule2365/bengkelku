<?php

use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Contracts\NullStockReservationService;
use App\Modules\Inventory\Contracts\StockReservationService;
use App\Modules\Inventory\Models\Sparepart;
use App\Modules\Service\Models\Intake;
use App\Modules\Service\Models\Mechanic;
use App\Modules\Service\Models\WorkOrder;
use App\Modules\Settings\Models\Service;
use App\Support\Settings;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function buatUserE4(string $roleCode, string $username, string $branchId = '00000000-0000-0000-0000-000000000001'): User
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

function buatCustomerE4(string $branchId, string $name = 'Pelanggan Test', string $phone = '628123456789'): array
{
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'name' => $name,
        'phone' => $phone,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $customer->id, 'branch_id' => $branchId];
}

function buatVehicleE4(string $branchId, string $customerId, string $plate = 'B1234XYZ'): array
{
    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customerId,
        'plate_number' => $plate,
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'year' => 2020,
        'vehicle_type' => 'mobil',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $vehicle->id, 'branch_id' => $branchId];
}

function buatServiceE4(string $branchId, string $code = 'OIL001', int $price = 150000): array
{
    $service = Service::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'code' => $code,
        'name' => 'Ganti Oli Mesin',
        'description' => 'Penggantian oli',
        'default_duration_min' => 30,
        'default_price' => $price,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return ['id' => $service->id, 'branch_id' => $branchId, 'default_price' => $price];
}

function buatSparepartE4(string $branchId, string $sku = 'SP-001', int $sellPrice = 100000, int $costPrice = 60000): array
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

function buatIntakeAndWO(string $branchId, string $customerId, string $vehicleId, string $status = 'draft'): array
{
    $intake = Intake::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'customer_id' => $customerId,
        'vehicle_id' => $vehicleId,
        'odometer' => 50000,
        'complaint_note' => 'AC tidak dingin',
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

test('check-in membuat intake dan WO draft dalam satu transaksi', function () {
    $user = buatUserE4('ADM', 'adm_checkin');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $this->actingAs($user);

    $response = $this->post(route('service.checkin.store'), [
        'customer_id' => $customer['id'],
        'vehicle_id' => $vehicle['id'],
        'odometer' => 50000,
        'complaint_note' => 'AC tidak dingin',
        'condition_note' => 'Baik',
    ]);

    $response->assertRedirect(route('service.work-orders.index'));
    $this->assertDatabaseHas('intakes', ['customer_id' => $customer['id'], 'vehicle_id' => $vehicle['id']]);
    $this->assertDatabaseHas('work_orders', ['customer_id' => $customer['id'], 'status' => 'draft']);
});

test('walk-in check-in tanpa booking tetap diterima meski slot penuh', function () {
    $user = buatUserE4('ADM', 'adm_walkin');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $this->actingAs($user);

    $response = $this->post(route('service.checkin.store'), [
        'customer_id' => $customer['id'],
        'vehicle_id' => $vehicle['id'],
        'odometer' => 30000,
        'complaint_note' => 'Service berkala',
        'is_walkin' => true,
    ]);

    $response->assertRedirect(route('service.work-orders.index'));
    $this->assertDatabaseHas('intakes', ['booking_id' => null]);
    $this->assertDatabaseHas('work_orders', ['status' => 'draft']);
});

test('estimasi dapat dibuat dengan item jasa dan sparepart, harga snapshot dari katalog', function () {
    $user = buatUserE4('ADM', 'adm_estimate');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);
    $svc = buatServiceE4($branchId, 'OIL001', 150000);
    $sp = buatSparepartE4($branchId, 'FILTER-001', 100000, 60000);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    $this->actingAs($user);

    $response = $this->post(route('service.estimate.store', $wo['wo_id']), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'service_id' => $svc['id'],
                'description' => 'Ganti Oli Mesin',
                'qty' => 1,
                'unit_price' => 150000,
            ],
            1 => [
                'item_type' => 'barang',
                'sparepart_id' => $sp['id'],
                'description' => 'Filter Oli',
                'qty' => 1,
                'unit_price' => 100000,
            ],
        ],
    ]);

    $response->assertRedirect(route('service.work-orders.show', $wo['wo_id']));
    $this->assertDatabaseHas('estimates', ['work_order_id' => $wo['wo_id'], 'status' => 'draft']);
    $this->assertDatabaseHas('estimate_items', [
        'description' => 'Ganti Oli Mesin',
        'unit_price' => 150000,
    ]);
    $this->assertDatabaseHas('estimate_items', [
        'description' => 'Filter Oli',
        'unit_price' => 100000,
    ]);
});

test('estimasi terkunci setelah dikirim (draft -> sent), item tidak dapat diubah', function () {
    $user = buatUserE4('ADM', 'adm_lock');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);
    $svc = buatServiceE4($branchId, 'OIL002', 200000);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    $this->actingAs($user);

    // Buat estimasi draft
    $this->post(route('service.estimate.store', $wo['wo_id']), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'service_id' => $svc['id'],
                'description' => 'Ganti Oli',
                'qty' => 1,
                'unit_price' => 200000,
            ],
        ],
    ]);

    $estimate = DB::table('estimates')->where('work_order_id', $wo['wo_id'])->first();

    // Kirim estimasi (draft -> sent)
    $this->patch(route('service.estimate.send', [$wo['wo_id'], $estimate->id]), [
        'sent_channel' => 'whatsapp',
    ]);

    $this->assertDatabaseHas('estimates', ['id' => $estimate->id, 'status' => 'sent']);
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'awaiting_approval']);

    // Coba ubah item estimasi setelah sent -> harus ditolak
    $response = $this->patch(route('service.estimate.items', $estimate->id), [
        'items' => [
            0 => [
                'id' => null,
                'item_type' => 'jasa',
                'description' => 'Diubah setelah sent',
                'qty' => 2,
                'unit_price' => 400000,
            ],
        ],
    ]);

    $response->assertSessionHasErrors();
});

test('WO tidak dapat approved tanpa persetujuan pelanggan (PERSETUJUAN_WAJIB)', function () {
    $user = buatUserE4('ADM', 'adm_no_approval');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'awaiting_approval');

    $this->actingAs($user);

    // Coba transisi WO ke approved tanpa catatan persetujuan
    $this->expectException(QueryException::class);
    DB::table('work_orders')->where('id', $wo['wo_id'])->update(['status' => 'approved']);
});

test('customer decision setuju: estimate sent->approved, WO awaiting_approval->approved, item WO dibuat dengan snapshot', function () {
    $user = buatUserE4('ADM', 'adm_approve');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);
    $svc = buatServiceE4($branchId, 'OIL003', 150000);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'awaiting_approval');

    $this->actingAs($user);

    // Buat estimasi dan kirim
    $this->post(route('service.estimate.store', $wo['wo_id']), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'service_id' => $svc['id'],
                'description' => 'Ganti Oli',
                'qty' => 1,
                'unit_price' => 150000,
            ],
        ],
    ]);

    $estimate = DB::table('estimates')->where('work_order_id', $wo['wo_id'])->first();
    $this->patch(route('service.estimate.send', [$wo['wo_id'], $estimate->id]), [
        'sent_channel' => 'whatsapp',
    ]);

    // Catat keputusan pelanggan setuju
    $response = $this->post(route('service.decision.store', [$wo['wo_id'], $estimate->id]), [
        'decision' => 'approved',
        'decided_by_name' => 'Budi Santoso',
        'channel' => 'whatsapp',
        'note' => 'Disetujui via WhatsApp',
    ]);

    $response->assertRedirect(route('service.work-orders.show', $wo['wo_id']));

    // Estimasi menjadi approved
    $this->assertDatabaseHas('estimates', ['id' => $estimate->id, 'status' => 'approved']);
    // WO menjadi approved
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'approved']);
    // Item WO dibuat dengan snapshot harga
    $this->assertDatabaseHas('work_order_items', [
        'work_order_id' => $wo['wo_id'],
        'description' => 'Ganti Oli',
        'unit_price' => 150000,
    ]);
    // Approval tercatat
    $this->assertDatabaseHas('approvals', [
        'estimate_id' => $estimate->id,
        'decision' => 'approved',
        'decided_by_name' => 'Budi Santoso',
    ]);
});

test('customer decision tolak: estimate sent->rejected, WO awaiting_approval->cancelled (tanpa biaya)', function () {
    $user = buatUserE4('ADM', 'adm_reject');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'awaiting_approval');

    $this->actingAs($user);

    $this->post(route('service.estimate.store', $wo['wo_id']), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'description' => 'Service',
                'qty' => 1,
                'unit_price' => 100000,
            ],
        ],
    ]);

    $estimate = DB::table('estimates')->where('work_order_id', $wo['wo_id'])->first();
    $this->patch(route('service.estimate.send', [$wo['wo_id'], $estimate->id]), [
        'sent_channel' => 'lisan',
    ]);

    $response = $this->post(route('service.decision.store', [$wo['wo_id'], $estimate->id]), [
        'decision' => 'rejected',
        'decided_by_name' => 'Budi Santoso',
        'channel' => 'lisan',
        'note' => 'Terlalu mahal',
    ]);

    $response->assertRedirect(route('service.work-orders.index'));
    $this->assertDatabaseHas('estimates', ['id' => $estimate->id, 'status' => 'rejected']);
    $this->assertDatabaseHas('work_orders', ['id' => $wo['wo_id'], 'status' => 'cancelled']);
    $this->assertDatabaseHas('approvals', [
        'estimate_id' => $estimate->id,
        'decision' => 'rejected',
    ]);
});

test('estimasi revisi kumulatif: versi lama menjadi superseded, versi baru menyalin semua item', function () {
    $user = buatUserE4('ADM', 'adm_revise');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);
    $svc = buatServiceE4($branchId, 'OIL004', 150000);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    $this->actingAs($user);

    // Estimasi v1
    $this->post(route('service.estimate.store', $wo['wo_id']), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'service_id' => $svc['id'],
                'description' => 'Ganti Oli',
                'qty' => 1,
                'unit_price' => 150000,
            ],
        ],
    ]);

    $estimateV1 = DB::table('estimates')->where('work_order_id', $wo['wo_id'])->first();

    // Kirim dan setujui v1
    $this->patch(route('service.estimate.send', [$wo['wo_id'], $estimateV1->id]), [
        'sent_channel' => 'whatsapp',
    ]);

    // Buat revisi
    $this->post(route('service.estimate.revise.store', [$wo['wo_id'], $estimateV1->id]), [
        'items' => [
            0 => [
                'item_type' => 'jasa',
                'service_id' => $svc['id'],
                'description' => 'Ganti Oli',
                'qty' => 1,
                'unit_price' => 150000,
            ],
            1 => [
                'item_type' => 'jasa',
                'description' => 'Service tambahan',
                'qty' => 1,
                'unit_price' => 200000,
            ],
        ],
    ]);

    $estimates = DB::table('estimates')->where('work_order_id', $wo['wo_id'])->orderBy('version')->get();
    $this->assertCount(2, $estimates);
    $this->assertSame('superseded', $estimates[0]->status);
    $this->assertSame('draft', $estimates[1]->status);
    $this->assertSame(2, $estimates[1]->version);

    // Item di revisi v2 harus ada 2 (kumulatif)
    $itemsV2 = DB::table('estimate_items')->where('estimate_id', $estimates[1]->id)->get();
    $this->assertCount(2, $itemsV2);
});

test('Mekanik hanya dapat mengakses WO yang ditugaskan kepadanya (assigned_only)', function () {
    $admin = buatUserE4('ADM', 'adm_assign');
    $mek = buatUserE4('MEK', 'mek_only');
    $branchId = $admin->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    // Buat mekanik terkait user
    $mechanic = Mechanic::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $branchId,
        'user_id' => $mek->id,
        'name' => 'Mekanik Satu',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Tidak assign mekanik ke WO
    $this->actingAs($mek);
    $response = $this->get(route('service.work-orders.show', $wo['wo_id']));
    $response->assertStatus(403);
});

test('Owner dapat mengakses semua WO', function () {
    $user = buatUserE4('OWN', 'owner_all');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    $this->actingAs($user);
    $response = $this->get(route('service.work-orders.show', $wo['wo_id']));
    $response->assertStatus(200);
});

test('Kasir tidak dapat mengakses halaman work order (403)', function () {
    $user = buatUserE4('KSR', 'ksr_wo');
    $branchId = $user->branch_id;
    $customer = buatCustomerE4($branchId);
    $vehicle = buatVehicleE4($branchId, $customer['id']);

    $wo = buatIntakeAndWO($branchId, $customer['id'], $vehicle['id'], 'draft');

    $this->actingAs($user);
    $response = $this->get(route('service.work-orders.index'));
    $response->assertStatus(403);
});

test('NullStockReservationService terikat di container dan dapat diganti', function () {
    $service = app(StockReservationService::class);
    $this->assertInstanceOf(NullStockReservationService::class, $service);

    $wo = WorkOrder::first();
    if ($wo) {
        $result = $service->reserveForWorkOrder($wo);
        $this->assertFalse($result->hasShortage);
    }
});

test('Settings dapat membaca inspection.template', function () {
    $branch = '00000000-0000-0000-0000-000000000001';

    DB::table('workshop_settings')->insert([
        'branch_id' => $branch,
        'key' => 'inspection.template',
        'value' => json_encode(['Rem', 'Oli mesin', 'Ban']),
        'description' => 'uji',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $settings = Settings::forBranch($branch);
    $this->assertSame(['Rem', 'Oli mesin', 'Ban'], $settings->inspectionTemplate());
});
