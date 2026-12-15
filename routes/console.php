<?php

use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bengkel:create-owner', function () {
    $username = $this->ask('Username');
    $email = $this->ask('Email');
    $fullName = $this->ask('Nama lengkap');
    $password = $this->secret('Kata sandi (minimal 8 karakter)');

    if (strlen($password) < 8) {
        $this->error('Kata sandi minimal 8 karakter.');

        return 1;
    }

    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => $username,
        'email' => $email,
        'full_name' => $fullName,
        'password_hash' => bcrypt($password),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $ownerRole = Role::where('code', 'OWN')->first();
    if ($ownerRole) {
        $user->roles()->sync([$ownerRole->id]);
    }

    $this->info("Owner berhasil dibuat: {$username} (ID: {$user->id})");
})->purpose('Membuat Owner pertama untuk sistem bengkel');
