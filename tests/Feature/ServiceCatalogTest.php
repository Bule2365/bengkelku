<?php

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Settings\Models\Service;
use Illuminate\Support\Facades\DB;

function buatUser(string $roleCode, string $username, string $branchId = '00000000-0000-0000-0000-000000000001'): User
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

test('OWN dapat membuat layanan katalog baru', function () {
    $user = buatUser('OWN', 'owner_set');
    $this->actingAs($user);

    $response = $this->post(route('services.store'), [
        'code' => 'OIL001',
        'name' => 'Ganti Oli Mesin',
        'description' => 'Penggantian oli mesin berkala',
        'default_duration_min' => 30,
        'default_price' => 150000,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('services.index'));
    $this->assertDatabaseHas('services', [
        'branch_id' => $user->branch_id,
        'code' => 'OIL001',
        'name' => 'Ganti Oli Mesin',
        'default_price' => 150000,
    ]);
});

test('ADM dapat membuat layanan katalog baru', function () {
    $user = buatUser('ADM', 'adm_set');
    $this->actingAs($user);

    $response = $this->post(route('services.store'), [
        'code' => 'BRK001',
        'name' => 'Ganti Rem',
        'description' => 'Penggantian rem depan',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('services.index'));
    $this->assertDatabaseHas('services', ['code' => 'BRK001']);
});

test('MEK tidak dapat membuat layanan katalog (403)', function () {
    $user = buatUser('MEK', 'mek_set');
    $this->actingAs($user);

    $response = $this->post(route('services.store'), [
        'code' => 'OIL002',
        'name' => 'Ganti Oli',
        'default_duration_min' => 30,
        'default_price' => 150000,
    ]);

    $response->assertStatus(403);
});

test('OWN mengubah harga layanan langsung tanpa persetujuan', function () {
    $user = buatUser('OWN', 'owner_price');
    $this->actingAs($user);

    $service = Service::create([
        'branch_id' => $user->branch_id,
        'code' => 'OIL003',
        'name' => 'Ganti Oli',
        'default_duration_min' => 30,
        'default_price' => 150000,
        'is_active' => true,
    ]);

    $response = $this->patch(route('services.update', $service), [
        'code' => 'OIL003',
        'name' => 'Ganti Oli Mesin',
        'description' => 'Oli synthetik',
        'default_duration_min' => 30,
        'default_price' => 180000,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('services.index'));
    $this->assertDatabaseHas('services', ['id' => $service->id, 'default_price' => 180000]);
    $this->assertDatabaseMissing('approval_requests', ['entity_type' => 'service', 'entity_id' => $service->id]);
});

test('ADM mengubah harga layanan membuat permintaan persetujuan (price_change)', function () {
    $user = buatUser('ADM', 'adm_price');
    $this->actingAs($user);

    $service = Service::create([
        'branch_id' => $user->branch_id,
        'code' => 'BRK002',
        'name' => 'Ganti Rem',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $response = $this->patch(route('services.update', $service), [
        'code' => 'BRK002',
        'name' => 'Ganti Rem Depan',
        'description' => 'Rem ceramik',
        'default_duration_min' => 45,
        'default_price' => 250000,
        'reason' => 'Harga naik',
    ]);

    $response->assertRedirect(route('services.index'));
    $response->assertSessionHas('info');

    // Harga belum berubah di services
    $this->assertDatabaseHas('services', ['id' => $service->id, 'default_price' => 200000]);
    // Permintaan persetujuan dibuat
    $this->assertDatabaseHas('approval_requests', [
        'request_type' => 'price_change',
        'entity_type' => 'service',
        'entity_id' => $service->id,
        'status' => 'pending',
    ]);
});

test('Owner menyetujui permintaan perubahan harga lalu harga berubah', function () {
    $owner = buatUser('OWN', 'owner_approve');
    $admin = buatUser('ADM', 'adm_approve');
    $this->actingAs($admin);

    $service = Service::create([
        'branch_id' => $admin->branch_id,
        'code' => 'BRK003',
        'name' => 'Ganti Rem',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $this->patch(route('services.update', $service), [
        'code' => 'BRK003',
        'name' => 'Ganti Rem Depan',
        'description' => 'Rem ceramik',
        'default_duration_min' => 45,
        'default_price' => 250000,
        'reason' => 'Harga naik',
    ]);

    $request = DB::table('approval_requests')
        ->where('request_type', 'price_change')
        ->where('entity_id', $service->id)
        ->first();

    // Owner memutuskan
    $this->actingAs($owner);
    $response = $this->post(route('approval-requests.decide', $request->id), [
        'decision' => 'approved',
        'decision_note' => 'Disetujui',
    ]);

    $response->assertRedirect(route('approval-requests.index'));
    $this->assertDatabaseHas('services', ['id' => $service->id, 'default_price' => 250000]);
    $this->assertDatabaseHas('approval_requests', ['id' => $request->id, 'status' => 'approved']);
});

test('Owner menolak permintaan perubahan harga lalu harga tidak berubah', function () {
    $owner = buatUser('OWN', 'owner_reject');
    $admin = buatUser('ADM', 'adm_reject');
    $this->actingAs($admin);

    $service = Service::create([
        'branch_id' => $admin->branch_id,
        'code' => 'BRK004',
        'name' => 'Ganti Rem',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $this->patch(route('services.update', $service), [
        'code' => 'BRK004',
        'name' => 'Ganti Rem Depan',
        'default_duration_min' => 45,
        'default_price' => 250000,
        'reason' => 'Harga naik',
    ]);

    $request = DB::table('approval_requests')
        ->where('request_type', 'price_change')
        ->where('entity_id', $service->id)
        ->first();

    $this->actingAs($owner);
    $this->post(route('approval-requests.decide', $request->id), [
        'decision' => 'rejected',
        'decision_note' => 'Terlalu mahal',
    ]);

    $this->assertDatabaseHas('services', ['id' => $service->id, 'default_price' => 200000]);
    $this->assertDatabaseHas('approval_requests', ['id' => $request->id, 'status' => 'rejected']);
});

test('ADM mengubah deskripsi/durasi tanpa harga tidak butuh persetujuan', function () {
    $user = buatUser('ADM', 'adm_desc');
    $this->actingAs($user);

    $service = Service::create([
        'branch_id' => $user->branch_id,
        'code' => 'BRK005',
        'name' => 'Ganti Rem',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $response = $this->patch(route('services.update', $service), [
        'code' => 'BRK005',
        'name' => 'Ganti Rem Depan',
        'description' => 'Rem ceramik premium',
        'default_duration_min' => 60,
        'default_price' => 200000,
    ]);

    $response->assertRedirect(route('services.index'));
    $this->assertDatabaseHas('services', ['id' => $service->id, 'default_price' => 200000, 'default_duration_min' => 60]);
    $this->assertDatabaseMissing('approval_requests', ['entity_type' => 'service', 'entity_id' => $service->id]);
});

test('ADM menonaktifkan layanan (soft delete via is_active)', function () {
    $user = buatUser('ADM', 'adm_deact');
    $this->actingAs($user);

    $service = Service::create([
        'branch_id' => $user->branch_id,
        'code' => 'BRK006',
        'name' => 'Ganti Rem',
        'default_duration_min' => 45,
        'default_price' => 200000,
        'is_active' => true,
    ]);

    $response = $this->patch(route('services.deactivate', $service));

    $response->assertRedirect(route('services.index'));
    $this->assertDatabaseHas('services', ['id' => $service->id, 'is_active' => false]);
});

test('Validasi gagal bila durasi <= 0 atau harga negatif', function () {
    $user = buatUser('ADM', 'adm_val');
    $this->actingAs($user);

    $response = $this->post(route('services.store'), [
        'code' => 'BAD001',
        'name' => 'Buruk',
        'default_duration_min' => 0,
        'default_price' => -1000,
    ]);

    $response->assertSessionHasErrors(['default_duration_min', 'default_price']);
});
