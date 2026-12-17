<?php

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Modules\Inventory\Models\Sparepart;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

function buatSparepart(array $overrides = []): array
{
    $id = (string) Str::uuid();
    $branchId = '00000000-0000-0000-0000-000000000001';

    $data = array_merge([
        'id' => $id,
        'branch_id' => $branchId,
        'sku' => 'TEST-'.substr($id, 0, 8),
        'name' => 'Sparepart Test',
        'uom' => 'pcs',
        'cost_price' => 100000,
        'sell_price' => 150000,
        'min_stock' => 5,
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ], $overrides);

    Sparepart::create($data);

    return ['id' => $id, 'branch_id' => $branchId];
}

function buatUserInventoryInventory(string $roleCode, string $username, string $branchId = '00000000-0000-0000-0000-000000000001'): User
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

function insertMovement(string $sparepartId, string $branchId, string $movementType, int $direction, float $qty, int $unitCost, string $refType, string $refId, string $reason, ?string $userId = null): void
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
        'approved_by' => $userId,
        'created_at' => now(),
        'created_by' => $userId,
    ]);
}

test('sparepart dapat dibuat dengan SKU unik per cabang', function () {
    $sp = buatSparepart([
        'sku' => 'OIL-001',
        'name' => 'Filter Oli',
        'cost_price' => 50000,
        'sell_price' => 75000,
    ]);

    $this->assertDatabaseHas('spareparts', [
        'id' => $sp['id'],
        'sku' => 'OIL-001',
        'name' => 'Filter Oli',
        'cost_price' => 50000,
        'sell_price' => 75000,
    ]);
});

test('SKU duplikat di cabang yang sama ditolak database', function () {
    buatSparepart(['sku' => 'DUP-001']);

    $this->expectException(QueryException::class);
    buatSparepart(['sku' => 'DUP-001']);
});

test('tidak ada kolom saldo pada tabel spareparts', function () {
    $columns = DB::getSchemaBuilder()->getColumnListing('spareparts');
    $this->assertArrayNotHasKey('stok', $columns);
    $this->assertArrayNotHasKey('saldo', $columns);
    $this->assertArrayNotHasKey('on_hand', $columns);
    $this->assertArrayNotHasKey('stock', $columns);
});

test('HPP rata-rata bergerak: stok 0 maka HPP = harga beli penerimaan', function () {
    $sp = buatSparepart(['cost_price' => 0, 'sell_price' => 100000]);

    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 10, 50000, 'goods_receipt', (string) Str::uuid(), 'Penerimaan pertama');

    $this->assertDatabaseHas('spareparts', [
        'id' => $sp['id'],
        'cost_price' => 50000,
    ]);
});

test('HPP rata-rata bergerak: stok > 0 maka HPP = pembulatan setengah ke atas dari rata-rata bobot', function () {
    $sp = buatSparepart(['cost_price' => 100000, 'sell_price' => 150000]);

    // Stok awal: 10 @ 100.000
    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 10, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    // Penerimaan baru: 10 @ 120.000
    // HPP baru = (10*100000 + 10*120000) / 20 = 110.000
    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 10, 120000, 'goods_receipt', (string) Str::uuid(), 'Penerimaan baru');

    $this->assertDatabaseHas('spareparts', [
        'id' => $sp['id'],
        'cost_price' => 110000,
    ]);
});

test('HPP pembulatan setengah ke atas saat pembagian menghasilkan desimal', function () {
    $sp = buatSparepart(['cost_price' => 100000, 'sell_price' => 150000]);

    // Stok awal: 3 @ 100.000 = 300.000
    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 3, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    // Penerimaan: 2 @ 101.000 = 202.000
    // HPP baru = (300000 + 202000) / 5 = 100.400 -> pembulatan ke atas = 100.400 (tidak ada desimal dalam rupiah integer)
    // Coba kasus yang menghasilkan desimal: (1*100000 + 1*100001) / 2 = 100000.5 -> 100001
    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 1, 100001, 'goods_receipt', (string) Str::uuid(), 'Penerimaan');

    $this->assertDatabaseHas('spareparts', [
        'id' => $sp['id'],
        'cost_price' => 100001,
    ]);
});

test('mutasi stok tidak dapat diubah (immutable)', function () {
    $sp = buatSparepart();

    $movement = DB::table('stock_movements')->insertGetId([
        'id' => (string) Str::uuid(),
        'branch_id' => $sp['branch_id'],
        'sparepart_id' => $sp['id'],
        'movement_type' => 'receipt',
        'direction' => 1,
        'qty' => 5,
        'unit_cost' => 50000,
        'ref_type' => 'goods_receipt',
        'ref_id' => (string) Str::uuid(),
        'reason' => 'Test immutable',
        'created_at' => now(),
        'created_by' => null,
    ]);

    $this->expectException(QueryException::class);
    DB::table('stock_movements')->where('id', $movement)->update(['qty' => 10]);
});

test('mutasi stok tidak dapat dihapus (immutable)', function () {
    $sp = buatSparepart();

    $movement = DB::table('stock_movements')->insertGetId([
        'id' => (string) Str::uuid(),
        'branch_id' => $sp['branch_id'],
        'sparepart_id' => $sp['id'],
        'movement_type' => 'receipt',
        'direction' => 1,
        'qty' => 5,
        'unit_cost' => 50000,
        'ref_type' => 'goods_receipt',
        'ref_id' => (string) Str::uuid(),
        'reason' => 'Test immutable delete',
        'created_at' => now(),
        'created_by' => null,
    ]);

    $this->expectException(QueryException::class);
    DB::table('stock_movements')->where('id', $movement)->delete();
});

test('stok tidak boleh negatif saat mutasi keluar melebihi on_hand', function () {
    $sp = buatSparepart();

    // Stok awal: 5 @ 100.000
    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 5, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    // Coba keluar 10 (melebihi stok 5)
    $this->expectException(QueryException::class);
    insertMovement($sp['id'], $sp['branch_id'], 'wo_usage', -1, 10, 100000, 'work_order', (string) Str::uuid(), 'Penggunaan melebihi stok');
});

test('stok cukup untuk mutasi keluar', function () {
    $sp = buatSparepart();

    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 10, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok awal');

    // Keluar 5 (di bawah stok 10) harus berhasil
    insertMovement($sp['id'], $sp['branch_id'], 'wo_usage', -1, 5, 100000, 'work_order', (string) Str::uuid(), 'Penggunaan normal');

    $onHand = DB::table('stock_movements')
        ->where('sparepart_id', $sp['id'])
        ->sum(DB::raw('direction * qty'));

    $this->assertSame(5, (int) $onHand);
});

test('view v_stock_balance menampilkan on_hand, reserved, available, below_min', function () {
    $sp = buatSparepart(['min_stock' => 10]);

    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 20, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok');

    $balance = DB::table('v_stock_balance')->where('sparepart_id', $sp['id'])->first();

    $this->assertSame(20, (int) $balance->on_hand);
    $this->assertSame(0, (int) $balance->reserved);
    $this->assertSame(20, (int) $balance->available);
    $this->assertFalse((bool) $balance->below_min);
});

test('view v_stock_balance menampilkan below_min saat on_hand di bawah minimum', function () {
    $sp = buatSparepart(['min_stock' => 10]);

    insertMovement($sp['id'], $sp['branch_id'], 'receipt', 1, 3, 100000, 'goods_receipt', (string) Str::uuid(), 'Stok kurang');

    $balance = DB::table('v_stock_balance')->where('sparepart_id', $sp['id'])->first();

    $this->assertTrue((bool) $balance->below_min);
});

test('Owner dapat mengakses halaman stok (balance)', function () {
    $user = buatUserInventory('OWN', 'owner_stock');
    $this->actingAs($user);

    $response = $this->get(route('inventory.index'));
    $response->assertStatus(200);
});

test('Gudang dapat mengakses halaman stok (balance)', function () {
    $user = buatUserInventory('GDG', 'gudang_stock');
    $this->actingAs($user);

    $response = $this->get(route('inventory.index'));
    $response->assertStatus(200);
});

test('Admin dapat mengakses halaman stok (balance) hanya lihat', function () {
    $user = buatUserInventory('ADM', 'adm_stock');
    $this->actingAs($user);

    $response = $this->get(route('inventory.index'));
    $response->assertStatus(200);
});

test('Mekanik tidak dapat mengakses halaman stok (403)', function () {
    $user = buatUserInventory('MEK', 'mek_stock');
    $this->actingAs($user);

    $response = $this->get(route('inventory.index'));
    $response->assertStatus(403);
});

test('Kasir tidak dapat mengakses halaman stok (403)', function () {
    $user = buatUserInventory('KSR', 'ksr_stock');
    $this->actingAs($user);

    $response = $this->get(route('inventory.index'));
    $response->assertStatus(403);
});

test('Owner dapat membuat sparepart baru', function () {
    $user = buatUserInventory('OWN', 'owner_create_sp');
    $this->actingAs($user);

    $response = $this->post(route('inventory.store'), [
        'sku' => 'NEW-001',
        'name' => 'Sparepart Baru',
        'uom' => 'pcs',
        'cost_price' => 100000,
        'sell_price' => 150000,
        'min_stock' => 5,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('inventory.index'));
    $this->assertDatabaseHas('spareparts', ['sku' => 'NEW-001']);
});

test('Gudang dapat membuat sparepart baru', function () {
    $user = buatUserInventory('GDG', 'gudang_create_sp');
    $this->actingAs($user);

    $response = $this->post(route('inventory.store'), [
        'sku' => 'NEW-002',
        'name' => 'Sparepart Gudang',
        'uom' => 'pcs',
        'cost_price' => 100000,
        'sell_price' => 150000,
        'min_stock' => 5,
        'is_active' => true,
    ]);

    $response->assertRedirect(route('inventory.index'));
    $this->assertDatabaseHas('spareparts', ['sku' => 'NEW-002']);
});

test('Admin tidak dapat membuat sparepart (403 - hanya Gudang dan Owner)', function () {
    $user = buatUserInventory('ADM', 'adm_create_sp');
    $this->actingAs($user);

    $response = $this->post(route('inventory.store'), [
        'sku' => 'NEW-003',
        'name' => 'Sparepart Admin',
        'uom' => 'pcs',
        'cost_price' => 100000,
        'sell_price' => 150000,
        'min_stock' => 5,
        'is_active' => true,
    ]);

    $response->assertStatus(403);
});

test('nonaktifkan sparepart pakai is_active (tidak ada DELETE)', function () {
    $sp = buatUserInventory('GDG', 'gudang_deact');
    $sparepart = buatSparepart(['sku' => 'DEACT-001']);

    $user = buatUserInventory('GDG', 'gudang_deact_user');
    $this->actingAs($user);

    $response = $this->patch(route('inventory.deactivate', $sparepart['id']));

    $response->assertRedirect(route('inventory.index'));
    $this->assertDatabaseHas('spareparts', ['id' => $sparepart['id'], 'is_active' => false]);
});
