<x-layout title="Daftar Kekurangan Stok">
    <h2 class="text-xl font-bold mb-4">Daftar Kekurangan Stok</h2>

    @if($shortages->isEmpty())
        <p class="text-green-600">Tidak ada kekurangan stok sparepart untuk WO yang sedang berjalan.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>WO</th>
                <th>Status WO</th>
                <th>Sparepart</th>
                <th>Dibutuhkan</th>
                <th>Terreservasi</th>
                <th>Terpakai</th>
                <th>Kekurangan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($shortages as $s)
            <tr>
                <td>{{ $s->wo_no }}</td>
                <td>{{ ucfirst(str_replace('_', ' ', $s->wo_status)) }}</td>
                <td>{{ $s->sku }} - {{ $s->name }}</td>
                <td>{{ number_format($s->needed, 3, ',', '.') }}</td>
                <td>{{ number_format($s->reserved, 3, ',', '.') }}</td>
                <td>{{ number_format($s->issued, 3, ',', '.') }}</td>
                <td class="font-bold text-red-600">{{ number_format($s->shortage, 3, ',', '.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
