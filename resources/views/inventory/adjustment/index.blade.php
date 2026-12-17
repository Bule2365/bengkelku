<x-layout title="Penyesuaian Stok">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Penyesuaian Stok
        <a href="{{ route('inventory.adjustment.create') }}" class="btn primary small">Buat Penyesuaian</a>
    </h2>

    <p class="text-sm text-gray-600 mb-4">Ambang persetujuan Owner: Rp {{ number_format($threshold, 0, ',', '.') }}. Penyesuaian di atas ambang memerlukan persetujuan Owner.</p>

    @if($adjustments->isEmpty())
        <p class="text-gray-600">Belum ada mutasi penyesuaian stok.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>Tanggal</th>
                <th>SKU</th>
                <th>Nama</th>
                <th>Arah</th>
                <th>Qty</th>
                <th>HPP</th>
                <th>Nilai</th>
                <th>Alasan</th>
                <th>Disetujui Oleh</th>
            </tr>
        </thead>
        <tbody>
            @foreach($adjustments as $a)
            <tr>
                <td>{{ $a->moved_at }}</td>
                <td>{{ $a->sparepart_id }}</td>
                <td>-</td>
                <td>{{ $a->direction === 1 ? 'Masuk' : 'Keluar' }}</td>
                <td>{{ number_format($a->qty, 3, ',', '.') }}</td>
                <td>Rp {{ number_format($a->unit_cost, 0, ',', '.') }}</td>
                <td>Rp {{ number_format((float)$a->qty * $a->unit_cost, 0, ',', '.') }}</td>
                <td>{{ $a->reason ?? '-' }}</td>
                <td>{{ $a->approved_by ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
