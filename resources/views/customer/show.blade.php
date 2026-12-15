<x-layout title="Detail Pelanggan">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-xl font-bold">Detail Pelanggan</h2>
            @can('customer.update')
                <a href="{{ route('customers.edit', $customer) }}" class="btn primary small">Ubah Data</a>
            @endcan
        </div>
    </div>

    <div class="grid grid-2 gap-4">
        <div class="card">
            <h3 class="font-bold mb-2">Data Pelanggan</h3>
            <table>
                <tr><th>Nama</th><td>{{ $customer->name }}</td></tr>
                <tr><th>Telepon</th><td>{{ $customer->phone }}</td></tr>
                <tr><th>Email</th><td>{{ $customer->email ?? '-' }}</td></tr>
                <tr><th>Alamat</th><td>{{ $customer->address ?? '-' }}</td></tr>
                <tr><th>Status</th><td><span class="badge {{ $customer->is_active ? 'bg-green-100' : 'bg-red-100' }}">{{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}</span></td></tr>
                <tr><th>Persetujuan Data</th><td>{{ $customer->consent_at ? 'Disetujui ('.$customer->consent_channel ?? '-')' : 'Belum' }}</td></tr>
            </table>
        </div>

        <div class="card">
            <h3 class="font-bold mb-2 flex justify-between items-center">
                Kendaraan
                @can('vehicle.create')
                    <a href="{{ route('vehicles.create') }}?customer_id={{ $customer->id }}" class="btn primary small">+ Tambah</a>
                @endcan
            </h3>
            <table>
                <thead>
                    <tr><th>No. Polisi</th><th>Merek/Model</th><th>Tahun</th><th>Jenis</th><th>KM Terakhir</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    @foreach($vehicles as $vehicle)
                    <tr>
                        <td>{{ $vehicle->plate_number }}</td>
                        <td>{{ $vehicle->brand ?? '-' }} {{ $vehicle->model ?? '-' }}</td>
                        <td>{{ $vehicle->year ?? '-' }}</td>
                        <td>{{ $vehicle->vehicle_type }}</td>
                        <td>{{ $vehicle->last_odometer ?? '-' }}</td>
                        <td>
                            @can('vehicle.update')
                                <a href="{{ route('vehicles.edit', $vehicle) }}" class="btn small">Ubah</a>
                            @endcan
                            @can('vehicle.delete')
                                <form method="POST" action="{{ route('vehicles.deactivate', $vehicle) }}" style="display:inline">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn danger small" onclick="return confirm('Nonaktifkan kendaraan?')">Nonaktifkan</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @if($vehicles->isEmpty())
                <p class="text-gray-600 text-sm">Belum ada kendaraan.</p>
            @endif
        </div>
    </div>
</x-layout>
