<x-layout title="Detail Stock Opname">
    <h2 class="text-xl font-bold mb-4">Detail Stock Opname</h2>

    <div class="grid grid-2 gap-4 mb-4">
        <div class="card">
            <h3 class="text-lg font-bold mb-2">Informasi Opname</h3>
            <p><strong>No. Opname:</strong> {{ $opname->opname_no }}</p>
            <p><strong>Tanggal:</strong> {{ $opname->created_at }}</p>
            <p><strong>Status:</strong>
                <span class="badge {{ $opname->status === 'posted' ? 'bg-green-100' : 'bg-yellow-100' }}">
                    {{ $opname->status }}
                </span>
            </p>
            <p><strong>Dihitung Oleh:</strong> {{ $opname->counted_by ?? '-' }}</p>
            <p><strong>Diposting Oleh:</strong> {{ $opname->posted_by ?? '-' }}</p>
            @if($opname->posted_at)
                <p><strong>Tanggal Posting:</strong> {{ $opname->posted_at }}</p>
            @endif
        </div>
    </div>

    @if($items->isEmpty())
        <p class="text-gray-600">Belum ada item opname.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>SKU</th>
                <th>Nama</th>
                <th>Qty Sistem</th>
                <th>Qty Hitung</th>
                <th>Selisih</th>
                <th>Alasan</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $item)
            <tr>
                <td>{{ $item->sparepart->sku ?? '-' }}</td>
                <td>{{ $item->sparepart->name ?? '-' }}</td>
                <td>{{ number_format($item->system_qty, 3, ',', '.') }}</td>
                <td>
                    @if($opname->status === 'draft' || $opname->status === 'counting')
                        <input type="number" name="items[{{ $item->id }}][counted_qty]" value="{{ old('items.'.$item->id.'.counted_qty', $item->counted_qty ?? '') }}" min="0" step="0.001" class="w-full">
                    @else
                        {{ number_format($item->counted_qty, 3, ',', '.') }}
                    @endif
                </td>
                <td>
                    @php $diff = ($item->counted_qty ?? 0) - $item->system_qty; @endphp
                    <span class="font-bold {{ $diff > 0 ? 'text-green-600' : ($diff < 0 ? 'text-red-600' : 'text-gray-600') }}">
                        {{ number_format($diff, 3, ',', '.') }}
                    </span>
                </td>
                <td>{{ $item->reason ?? '-' }}</td>
                <td>
                    @if($opname->status === 'draft' || $opname->status === 'counting')
                        <form method="POST" action="{{ route('inventory.opname.count', $opname) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="items[{{ $item->id }}][id]" value="{{ $item->id }}">
                            <input type="hidden" name="items[{{ $item->id }}][counted_qty]" value="">
                            <button type="submit" class="btn small btn-primary">Simpan Hitung</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($opname->status === 'counting')
        @can('stock_opname.update')
            <form method="POST" action="{{ route('inventory.opname.review', $opname) }}" style="display:inline">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn primary small" onclick="return confirm('Tandai opname sebagai ditinjau? Owner dapat memposting setelah ditinjau.')">Tinjau</button>
            </form>
        @endcan
    @endif

    @if($opname->status === 'reviewed')
        @can('stock_opname.approve')
            <form method="POST" action="{{ route('inventory.opname.post', $opname) }}" style="display:inline; margin-left: 0.5rem">
                @csrf
                @method('PATCH')
                <button type="submit" class="btn primary small" onclick="return confirm('Posting opname akan membuat mutasi penyesuaian stok. Lanjutkan?')">Posting</button>
            </form>
        @endcan
    @endif
</x-layout>
