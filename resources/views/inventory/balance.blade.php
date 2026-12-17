<x-layout title="Daftar Sparepart dan Stok">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Sparepart dan Stok
        @can('sparepart.create')
            <a href="{{ route('inventory.create') }}" class="btn primary small">Tambah Sparepart</a>
        @endcan
        @can('sparepart.create')
            <a href="{{ route('inventory.import.create') }}" class="btn small">Impor CSV</a>
        @endcan
    </h2>

    @if($balances->isEmpty())
        <div class="card">
            <p class="text-gray-600">Belum ada data sparepart.</p>
        </div>
    @else
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama</th>
                <th>Satuan</th>
                <th>Fisik</th>
                <th>Direservasi</th>
                <th>Tersedia</th>
                <th>Min Stok</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($balances as $b)
            <tr>
                <td>{{ $b->sku }}</td>
                <td>{{ $b->name }}</td>
                <td>{{ old('uom', 'pcs') }}</td>
                <td>{{ number_format($b->on_hand, 3, ',', '.') }}</td>
                <td>{{ number_format($b->reserved, 3, ',', '.') }}</td>
                <td>{{ number_format($b->available, 3, ',', '.') }}</td>
                <td>{{ number_format($b->min_stock, 3, ',', '.') }}</td>
                <td>
                    <span class="badge {{ $b->below_min ? 'bg-red-100' : 'bg-green-100' }}">
                        {{ $b->below_min ? 'Di bawah minimum' : 'Aman' }}
                    </span>
                </td>
                <td>
                    @can('sparepart.update')
                        <a href="{{ route('inventory.edit', $b->sparepart_id) }}" class="btn small">Ubah</a>
                    @endcan
                    @can('sparepart.delete')
                        <form method="POST" action="{{ route('inventory.deactivate', $b->sparepart_id) }}" style="display:inline">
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
    @endif

    <div class="mt-4 card">
        <h3 class="text-lg font-bold mb-2">Peringatan Stok Minimum</h3>
        @php
            $lowStock = $balances->filter(fn ($b) => $b->below_min);
        @endphp
        @if($lowStock->isEmpty())
            <p class="text-green-600">Tidak ada sparepart di bawah stok minimum.</p>
        @else
        <ul class="list-disc list-inside text-red-600">
            @foreach($lowStock as $b)
                <li>{{ $b->sku }} - {{ $b->name }}: tersedia {{ number_format($b->available, 3, ',', '.') }} (minimum {{ number_format($b->min_stock, 3, ',', '.') }})</li>
            @endforeach
        </ul>
        @endif
    </div>
</x-layout>
