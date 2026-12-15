<x-layout title="Katalog Layanan">
    <h2 class="text-xl font-bold mb-4">Katalog Layanan</h2>
    
    <table>
        <thead>
            <tr>
                <th>Kode</th>
                <th>Nama</th>
                <th>Durasi (menit)</th>
                <th>Harga Default</th>
                <th>Aktif</th>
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
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
