<x-layout title="Penerimaan Barang">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Penerimaan Barang
        <a href="{{ route('inventory.goods-receipt.create') }}" class="btn primary small">Terima Barang Baru</a>
    </h2>

    @if($receipts->isEmpty())
        <p class="text-gray-600">Belum ada penerimaan barang.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>No. Penerimaan</th>
                <th>Tanggal</th>
                <th>Supplier</th>
                <th>No. Dokumen Supplier</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($receipts as $r)
            <tr>
                <td>{{ $r->receipt_no }}</td>
                <td>{{ $r->received_at }}</td>
                <td>{{ $r->supplier->name ?? '-' }}</td>
                <td>{{ $r->supplier_doc_no ?? '-' }}</td>
                <td>
                    <span class="badge {{ $r->status === 'confirmed' ? 'bg-green-100' : 'bg-yellow-100' }}">
                        {{ $r->status === 'draft' ? 'Draft' : 'Dikonfirmasi' }}
                    </span>
                </td>
                <td>
                    @if($r->status === 'draft' && @can('goods_receipt.approve'))
                        <form method="POST" action="{{ route('inventory.goods-receipt.confirm', $r->id) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn small btn-primary" onclick="return confirm('Konfirmasi penerimaan ini? Stok akan bertambah dan HPP akan diperbarui.')">Konfirmasi</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</x-layout>
