<?php

use App\Modules\Customer\DTO\CustomerVisibility;
use App\Modules\Customer\Models\Customer;
use App\Modules\Customer\Models\Vehicle;
use App\Modules\Customer\Models\VehicleOwnershipHistory;
use App\Support\Phone;
use App\Support\PlateNumber;
use Illuminate\Support\Str;

test('Phone normalisasi berbagai format input ke 62xxxxxxxxxx', function () {
    $cases = [
        '08123456789' => '628123456789',
        '+628123456789' => '628123456789',
        '628123456789' => '628123456789',
        '0812 3456 789' => '628123456789',
        '+62 812-3456-789' => '628123456789',
    ];

    foreach ($cases as $input => $expected) {
        $this->assertSame($expected, (string) Phone::normalize($input)->value);
    }
});

test('Phone menolak format tidak valid', function () {
    $phone = Phone::normalize('123');
    $this->assertFalse($phone->isValid());

    $phone = Phone::normalize('abc');
    $this->assertFalse($phone->isValid());
});

test('Phone valid cocokkan pola database', function () {
    $phone = Phone::normalize('08123456789');
    $this->assertTrue($phone->isValid());
    $this->assertMatchesRegularExpression('/^62[0-9]{7,13}$/', $phone->value);
});

test('PlateNumber normalisasi ke huruf besar tanpa spasi', function () {
    $cases = [
        'b1234xyz' => 'B1234XYZ',
        'B 1234 XYZ' => 'B1234XYZ',
        'B1234XYZ' => 'B1234XYZ',
        '  B 12 34 XY Z  ' => 'B1234XYZ',
    ];

    foreach ($cases as $input => $expected) {
        $this->assertSame($expected, (string) PlateNumber::normalize($input)->value);
    }
});

test('PlateNumber menolak karakter invalid', function () {
    $this->expectException(InvalidArgumentException::class);
    PlateNumber::normalize('B-1234-XYZ');
});

test('CustomerVisibility hanya expose nama dan kendaraan (tanpa telepon/alamat)', function () {
    $customer = new stdClass;
    $customer->id = (string) Str::uuid();
    $customer->name = 'Budi Santoso';
    $customer->vehicles = [
        (object) ['id' => (string) Str::uuid(), 'plate_number' => 'B1234XYZ', 'brand' => 'Toyota', 'model' => 'Avanza', 'vehicle_type' => 'mobil'],
    ];

    $visibility = CustomerVisibility::fromCustomer($customer, true);

    $this->assertSame($customer->id, $visibility->id);
    $this->assertSame('Budi Santoso', $visibility->name);
    $this->assertCount(1, $visibility->vehicles);
    $this->assertSame('B1234XYZ', $visibility->vehicles[0]['plate_number']);
    $this->assertArrayNotHasKey('phone', (array) $visibility);
    $this->assertArrayNotHasKey('address', (array) $visibility);
});

test('CustomerVisibility tanpa kendaraan bila includeVehicles false', function () {
    $customer = new stdClass;
    $customer->id = (string) Str::uuid();
    $customer->name = 'Budi Santoso';

    $visibility = CustomerVisibility::fromCustomer($customer, false);

    $this->assertNull($visibility->vehicles);
});

test('Customer model dapat dibuat dan diakses', function () {
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'name' => 'Budi Santoso',
        'phone' => '628123456789',
        'email' => 'budi@example.com',
        'address' => 'Jl. Raya No. 1',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->assertDatabaseHas('customers', ['id' => $customer->id, 'name' => 'Budi Santoso']);
});

test('Vehicle model dapat dibuat terkait customer', function () {
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'name' => 'Budi Santoso',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $customer->branch_id,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'year' => 2020,
        'vehicle_type' => 'mobil',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->assertDatabaseHas('vehicles', ['id' => $vehicle->id, 'plate_number' => 'B1234XYZ']);
    $this->assertSame($customer->id, $vehicle->customer->id);
});

test('VehicleOwnershipHistory mencatat riwayat pemilik', function () {
    $customer = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'name' => 'Budi Santoso',
        'phone' => '628123456789',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $customer->branch_id,
        'customer_id' => $customer->id,
        'plate_number' => 'B1234XYZ',
        'brand' => 'Toyota',
        'model' => 'Avanza',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    VehicleOwnershipHistory::create([
        'id' => (string) Str::uuid(),
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'from_date' => now()->toDateString(),
        'to_date' => null,
    ]);

    $this->assertDatabaseHas('vehicle_ownership_history', [
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer->id,
        'to_date' => null,
    ]);
});

test('Pindah pemilik menutup riwayat lama dan buat baru', function () {
    $customer1 = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'name' => 'Pemilik Lama',
        'phone' => '628111111111',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $customer2 = Customer::create([
        'id' => (string) Str::uuid(),
        'branch_id' => '00000000-0000-0000-0000-000000000001',
        'name' => 'Pemilik Baru',
        'phone' => '628222222222',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $vehicle = Vehicle::create([
        'id' => (string) Str::uuid(),
        'branch_id' => $customer1->branch_id,
        'customer_id' => $customer1->id,
        'plate_number' => 'B9999XYZ',
        'brand' => 'Honda',
        'model' => 'Beat',
        'is_active' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    // Riwayat awal
    VehicleOwnershipHistory::create([
        'id' => (string) Str::uuid(),
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer1->id,
        'from_date' => now()->toDateString(),
        'to_date' => null,
    ]);

    // Simulasi pindah pemilik
    VehicleOwnershipHistory::where('vehicle_id', $vehicle->id)
        ->whereNull('to_date')
        ->update(['to_date' => now()->toDateString()]);

    VehicleOwnershipHistory::create([
        'id' => (string) Str::uuid(),
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer2->id,
        'from_date' => now()->toDateString(),
        'to_date' => null,
    ]);

    $vehicle->update(['customer_id' => $customer2->id]);

    $this->assertDatabaseHas('vehicle_ownership_history', [
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer1->id,
    ]);
    $this->assertDatabaseHas('vehicle_ownership_history', [
        'vehicle_id' => $vehicle->id,
        'customer_id' => $customer2->id,
        'to_date' => null,
    ]);
    $this->assertSame($customer2->id, $vehicle->fresh()->customer_id);
});
