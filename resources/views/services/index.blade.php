<x-layout title="Katalog Layanan">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Katalog Layanan
        @can('service_catalog.create')
            <a href="{{ route('services.create') }}" class="btn primary small">Tambah Layanan</a>
        @endcan
    </h2>

    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Durasi (menit)</th>
                <th>Harga Default</th>
                <th>Aktif</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($services as $service)
            <tr>
                <td>{{ $service->code }}</td>
                <td>{{ $service->name }}</td>
                <td>{{ $service->default_duration_min }}</td>
                <td>Rp {{ number_format($service->default_price, 0, ',', '.') }}</td>
                <td>
                    <span class="badge {{ $service->is_active ? 'bg-green-100' : 'bg-red-100' }}">
                        {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td>
                    @can('service_catalog.update')
                        <a href="{{ route('services.edit', $service) }}" class="btn small">Ubah</a>
                    @endcan
                    @can('service_catalog.delete')
                        <form method="POST" action="{{ route('services.deactivate', $service) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn danger small" onclick="return confirm('Nonaktifkan layanan ini?')">Nonaktifkan</button>
                        </form>
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($services->isEmpty())
        <p class="text-gray-600 mt-2">Belum ada layanan dalam katalog.</p>
    @endif
</x-layout>
