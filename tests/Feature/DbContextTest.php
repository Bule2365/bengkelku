<?php

use App\Modules\Identity\Models\User;
use App\Support\DbContext;
use Illuminate\Support\Facades\DB;

test('DbContext menyetel app.user_id, app.reason, app.ip', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'ctxuser',
        'email' => 'ctxuser@example.com',
        'full_name' => 'Ctx User',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DbContext::transaction($user->id, 'alasan uji', '127.0.0.1', function () {
        $this->assertSame($user->id, DB::selectOne("SELECT current_setting('app.user_id', true) AS id")->id);
        $this->assertSame('alasan uji', DB::selectOne("SELECT current_setting('app.reason', true) AS reason")->reason);
        $this->assertSame('127.0.0.1', DB::selectOne("SELECT current_setting('app.ip', true) AS ip")->ip);
    });
});

test('DbContext commit data dalam transaksi', function () {
    $user = User::create([
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'username' => 'ctxuser2',
        'email' => 'ctxuser2@example.com',
        'full_name' => 'Ctx User 2',
        'password_hash' => bcrypt('password123'),
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DbContext::transaction($user->id, 'create service', '127.0.0.1', function () {
        DB::table('services')->insert([
            'id' => '00000000-0000-0000-0000-000000000001',
            'branch_id' => '00000000-0000-0000-0000-000000000001',
            'code' => 'TEST',
            'name' => 'Test Service',
            'default_duration_min' => 60,
            'default_price' => 100000,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    });

    $this->assertDatabaseHas('services', ['code' => 'TEST']);
});
