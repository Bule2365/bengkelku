<x-layout title="Daftar Pelanggan">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-xl font-bold">Daftar Pelanggan</h2>
            @can('customer.create')
                <a href="{{ route('customers.create') }}" class="btn primary">Tambah Pelanggan</a>
            @endcan
        </div>
        <form method="GET" action="{{ route('customers.index') }}" class="grid grid-2 gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nama atau telepon..." class="w-full">
            <button type="submit" class="btn primary">Cari</button>
        </form>
        @can('customer.create')
            <form method="POST" action="{{ route('imports.customers') }}" enctype="multipart/form-data" style="display:inline-block; margin-top:0.5rem;">
                @csrf
                <input type="file" name="file" accept=".csv" class="ml-2">
                <button type="submit" class="btn primary small">Impor CSV</button>
            </form>
        @endcan
    </div>

    @if(session('warning'))
        <div class="flash error">{{ session('warning') }}</div>
    @endif

    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Telepon</th>
                <th>Email</th>
                <th>Kendaraan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($customers as $customer)
            <tr>
                <td>
                    @can('customer.update')
                        <a href="{{ route('customers.show', $customer) }}">{{ $customer->name }}</a>
                    @else
                        {{ $customer->name }}
                    @endcan
                </td>
                <td>{{ $customer->phone }}</td>
                <td>{{ $customer->email ?? '-' }}</td>
                <td>{{ $customer->vehicles->count() }}</td>
                <td>
                    @can('customer.update')
                        <a href="{{ route('customers.edit', $customer) }}" class="btn small">Ubah</a>
                    @endcan
                    @can('vehicle.create')
                        <a href="{{ route('vehicles.create') }}?customer_id={{ $customer->id }}" class="btn small">+ Kendaraan</a>
                    @endcan
                    @can('customer.delete')
                        <form method="POST" action="{{ route('customers.deactivate', $customer) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn danger small" onclick="return confirm('Nonaktifkan pelanggan ini?')">Nonaktifkan</button>
                        </form>
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($customers->isEmpty())
        <p class="text-gray-600 mt-2">Belum ada pelanggan.</p>
    @endif
</x-layout>
