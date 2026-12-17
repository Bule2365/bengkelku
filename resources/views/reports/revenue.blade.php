<x-layout title="Pendapatan vs Piutang">
    <h2 class="text-xl font-bold mb-4">Laporan Pendapatan vs Piutang</h2>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Filter Periode</h3>
        <form method="GET" action="{{ route('reports.revenue') }}" class="grid grid-2 gap-4">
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
            <strong>Definisi hitung:</strong><br>
            • Pendapatan = total pembayaran dengan status <em>recorded</em> (bukan voided) dalam periode.<br>
            • Piutang = sisa tagihan invoice dengan status <em>issued</em> atau <em>partially_paid</em>.<br>
            • Invoice yang belum dibayar <strong>tidak</strong> dihitung sebagai pendapatan (piutang, bukan pendapatan).
        </p>
    </div>

    <div class="grid grid-2 mb-4">
        <div class="card">
            <h3 class="font-semibold mb-2">Pendapatan</h3>
            <div class="text-3xl font-bold">Rp {{ number_format($revenue, 0, ',', '.') }}</div>
            <p class="text-sm text-gray-600">Pembayaran recorded dalam periode</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">Piutang</h3>
            <div class="text-3xl font-bold text-yellow-700">Rp {{ number_format($receivables, 0, ',', '.') }}</div>
            <p class="text-sm text-gray-600">Sisa tagihan invoice belum lunas</p>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">Laba Kotor</h3>
            <div class="text-3xl font-bold">Rp {{ number_format($grossProfit, 0, ',', '.') }}</div>
            <p class="text-sm text-gray-600">Σ(unit_price − cost_price) × qty; jasa cost_price = 0</p>
        </div>
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Rincian Pembayaran</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Invoice</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Referensi</th>
                    <th>Dicatat Oleh</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $pay)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($pay->paid_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $pay->invoice->invoice_no ?? '-' }}</td>
                    <td>{{ $pay->method }}</td>
                    <td class="text-right">Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                    <td>{{ $pay->reference_no ?? '-' }}</td>
                    <td>{{ $pay->recorded_by ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if(count($payments) === 0)
        <p class="text-sm text-gray-600">Tidak ada pembayaran dalam periode ini.</p>
        @endif
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Invoice Belum Lunas (Piutang)</h3>
        <table>
            <thead>
                <tr>
                    <th>No. Invoice</th>
                    <th>WO</th>
                    <th>Pelanggan</th>
                    <th>Total</th>
                    <th>Terbayar</th>
                    <th class="text-right">Sisa</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoices as $inv)
                <tr>
                    <td>{{ $inv->invoice_no }}</td>
                    <td>{{ $inv->workOrder->wo_no ?? '-' }}</td>
                    <td>{{ $inv->customer->name ?? '-' }}</td>
                    <td class="text-right">Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($inv->remaining(), 0, ',', '.') }}</strong></td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if(count($invoices) === 0)
        <p class="text-sm text-gray-600">Tidak ada invoice belum lunas.</p>
        @endif
    </div>

    @if($ownRecapOnly)
    <div class="card mt-4">
        <p class="text-sm text-gray-600">
            <strong>Catatan:</strong> Anda melihat rekap kas milik sendiri saja (pembatasan <em>own_daily_cash_recap_only</em>).
        </p>
    </div>
    @endif
</x-layout>
