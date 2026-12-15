<?php

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use App\Support\Authorizer;

test('matriks otorisasi: Owner dapat melihat semua izin yang dimiliki', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'owner',
        'email' => 'owner@example.com',
        'full_name' => 'Owner',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ownerRole = Role::where('code', 'OWN')->first();
    $user->roles()->sync([$ownerRole->id]);

    $authorizer = app(Authorizer::class);

    // Owner harus memiliki account.view
    $this->assertTrue($authorizer->can($user, 'account.view'));
    $this->assertTrue($authorizer->can($user, 'audit_log.view'));
});

test('matriks otorisasi: Mekanik tidak dapat melihat audit log', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'mekanik1',
        'email' => 'mekanik1@example.com',
        'full_name' => 'Mekanik Satu',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $mekRole = Role::where('code', 'MEK')->first();
    $user->roles()->sync([$mekRole->id]);

    $authorizer = app(Authorizer::class);

    $this->assertFalse($authorizer->can($user, 'audit_log.view'));
    $this->assertFalse($authorizer->can($user, 'account.view'));
});

test('matriks otorisasi: gabungan beberapa peran', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'multi',
        'email' => 'multi@example.com',
        'full_name' => 'Multi Role',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $admRole = Role::where('code', 'ADM')->first();
    $mekRole = Role::where('code', 'MEK')->first();
    $user->roles()->sync([$admRole->id, $mekRole->id]);

    $authorizer = app(Authorizer::class);

    // ADM dapat booking.create
    $this->assertTrue($authorizer->can($user, 'booking.create'));
    // MEK tidak dapat account.view tadi gabungan ADM tetap tidak ada account.view
    $this->assertFalse($authorizer->can($user, 'account.view'));
});

test('pengguna tanpa peran tidak punya akses apa-apa', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'norole',
        'email' => 'norole@example.com',
        'full_name' => 'No Role',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $authorizer = app(Authorizer::class);

    $this->assertFalse($authorizer->can($user, 'anything.view'));
    $this->assertFalse($authorizer->can($user, 'anything.create'));
});

test('Blade @can menggunakan Authorizer via Gate', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'owner2',
        'email' => 'owner2@example.com',
        'full_name' => 'Owner Dua',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ownerRole = Role::where('code', 'OWN')->first();
    $user->roles()->sync([$ownerRole->id]);

    $this->actingAs($user);

    $response = $this->get(route('audit-logs.index'));
    $response->assertStatus(200);
});
