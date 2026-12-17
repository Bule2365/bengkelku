<x-layout title="Daftar Sparepart">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Sparepart
        @can('sparepart.create')
            <a href="{{ route('inventory.create') }}" class="btn primary small">Tambah Sparepart</a>
        @endcan
    </h2>

    @if($spareparts->isEmpty())
        <p class="text-gray-600">Belum ada sparepart dalam katalog.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama</th>
                <th>Merk</th>
                <th>Satuan</th>
                <th>Harga Beli</th>
                <th>Harga Jual</th>
                <th>Lokasi</th>
                <th>Stok Min</th>
                <th>Aktif</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($spareparts as $s)
            <tr>
                <td>{{ $s->sku }}</td>
                <td>{{ $s->name }}</td>
                <td>{{ $s->brand ?? '-' }}</td>
                <td>{{ $s->uom }}</td>
                <td>Rp {{ number_format($s->cost_price, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($s->sell_price, 0, ',', '.') }}</td>
                <td>{{ $s->location ?? '-' }}</td>
                <td>{{ number_format($s->min_stock, 3, ',', '.') }}</td>
                <td>
                    <span class="badge {{ $s->is_active ? 'bg-green-100' : 'bg-red-100' }}">
                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td>
                    @can('sparepart.update')
                        <a href="{{ route('inventory.edit', $s->id) }}" class="btn small">Ubah</a>
                    @endcan
                    @can('sparepart.delete')
                        <form method="POST" action="{{ route('inventory.deactivate', $s->id) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn danger small" onclick="return confirm('Nonaktifkan sparepart ini?')">Nonaktifkan</button>
                        </form>
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
