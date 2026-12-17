<x-layout title="Laporan Stok dan Pemakaian">
    <h2 class="text-xl font-bold mb-4">Laporan Stok dan Pemakaian</h2>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Filter Periode</h3>
        <form method="GET" action="{{ route('reports.stock') }}" class="grid grid-2 gap-4">
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="from" value="{{ $from }}">
            </div>
            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $to }}">
            </div>
            <div class="form-group flex items-end">
                <button type="submit" class="btn primary">Tampilkan</button>
            </div>
        </form>

        <p class="text-sm text-gray-600 mt-2">
            <strong>Definisi:</strong><br>
            • Nilai stok = Σ on_hand × cost_price (dari v_stock_balance).<br>
            • Pemakaian = stock_movements jenis <em>wo_usage</em> keluar dalam periode.
        </p>
    </div>

    <div class="grid grid-3 mb-4">
        <div class="card">
            <h3 class="font-semibold mb-2">Nilai Stok</h3>
            <div class="text-3xl font-bold">Rp {{ number_format($stockValue, 0, ',', '.') }}</div>
            <p class="text-sm text-gray-600">Σ on_hand × cost_price</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">Pemakaian Periode</h3>
            <div class="text-3xl font-bold">{{ number_format($usageTotal, 3) }}</div>
            <p class="text-sm text-gray-600">Qty sparepart keluar (wo_usage)</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">Stok Menipis</h3>
            <div class="text-3xl font-bold text-red-700">{{ $lowStock->count() }}</div>
            <p class="text-sm text-gray-600">Item dengan on_hand < min_stock</p>
        </div>
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Daftar Stok</h3>
        <table>
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Nama</th>
                    <th class="text-right">On Hand</th>
                    <th class="text-right">Harga Pokok</th>
                    <th class="text-right">Nilai Stok</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($stockBalance as $item)
                <tr>
                    <td>{{ $item->sku ?? '-' }}</td>
                    <td>{{ $item->name ?? '-' }}</td>
                    <td class="text-right">{{ $item->on_hand ?? 0 }}</td>
                    <td class="text-right">Rp {{ number_format($item->cost_price ?? 0, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format(((int) ($item->on_hand ?? 0) * (int) ($item->cost_price ?? 0)), 0, ',', '.') }}</td>
                    <td>
                        <span class="badge {{ ($item->below_min ?? false) ? 'bg-red-100' : 'bg-green-100' }}">
                            {{ ($item->below_min ?? false) ? 'Menipis' : 'Aman' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if(count($stockBalance) === 0)
        <p class="text-sm text-gray-600">Tidak ada data stok.</p>
        @endif
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Pemakaian Sparepart per Periode</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Sparepart</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Biaya</th>
                    <th>WO</th>
                </tr>
            </thead>
            <tbody>
                @foreach($usage as $m)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($m->created_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $m->sparepart_id ?? '-' }}</td>
                    <td class="text-right">{{ number_format((float) $m->qty, 3) }}</td>
                    <td class="text-right">Rp {{ number_format((int) ($m->unit_cost ?? 0) * (float) $m->qty, 0, ',', '.') }}</td>
                    <td>{{ $m->ref_id ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="mt-4">
        <a href="{{ route('reports.csv', 'stock') . '?from=' . $from . '&to=' . $to }}" class="btn primary">Ekspor CSV</a>
    </div>
</x-layout>
