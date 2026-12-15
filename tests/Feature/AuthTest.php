<?php

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;

test('login dengan kredensial benar berhasil', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'owner',
        'email' => 'owner@example.com',
        'full_name' => 'Owner Uji',
        'password_hash' => bcrypt('rahasia123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $role = Role::where('code', 'OWN')->first();
    $user->roles()->sync([$role->id]);

    $response = $this->post(route('login.post'), [
        'login' => 'owner',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

test('login dengan kata sandi salah gagal', function () {
    User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'owner',
        'email' => 'owner@example.com',
        'full_name' => 'Owner Uji',
        'password_hash' => bcrypt('rahasia123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->post(route('login.post'), [
        'login' => 'owner',
        'password' => 'salah',
    ]);

    $response->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('login akun nonaktif gagal', function () {
    User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'inactive',
        'email' => 'inactive@example.com',
        'full_name' => 'Inactive User',
        'password_hash' => bcrypt('rahasia123'),
        'is_active' => false,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $response = $this->post(route('login.post'), [
        'login' => 'inactive',
        'password' => 'rahasia123',
    ]);

    $response->assertSessionHasErrors('login');
    $this->assertGuest();
});

test('ganti kata sandi berhasil', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'user1',
        'email' => 'user1@example.com',
        'full_name' => 'User Satu',
        'password_hash' => bcrypt('lama1234'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->post(route('password.change.post'), [
        'current_password' => 'lama1234',
        'password' => 'baru1234',
        'password_confirmation' => 'baru1234',
    ]);

    $response->assertRedirect();
    $this->assertTrue($user->fresh()->checkPassword('baru1234'));
});

test('ganti kata sandi dengan kata sandi saat ini salah gagal', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'user1',
        'email' => 'user1@example.com',
        'full_name' => 'User Satu',
        'password_hash' => bcrypt('lama1234'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->actingAs($user);

    $response = $this->post(route('password.change.post'), [
        'current_password' => 'salah',
        'password' => 'baru1234',
        'password_confirmation' => 'baru1234',
    ]);

    $response->assertSessionHasErrors('current_password');
});
