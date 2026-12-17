<x-layout title="Invoice {{ $invoice->invoice_no }}">
    <h2 class="text-xl font-bold mb-4">Invoice {{ $invoice->invoice_no }}</h2>

    <div class="grid grid-2 mb-4">
        <div class="card">
            <h3 class="font-semibold mb-2">Informasi Invoice</h3>
            <table>
                <tbody>
                    <tr><td style="width:40%"><strong>Nomor</strong></td><td>{{ $invoice->invoice_no }}</td></tr>
                    <tr><td><strong>Work Order</strong></td><td>{{ $invoice->workOrder->wo_no ?? '-' }}</td></tr>
                    <tr><td><strong>Pelanggan</strong></td><td>{{ $invoice->customer->name ?? '-' }}</td></tr>
                    <tr><td><strong>Tanggal Terbit</strong></td><td>{{ \Carbon\Carbon::parse($invoice->issued_at)->format('d/m/Y H:i') }}</td></tr>
                    <tr><td><strong>Status</strong></td><td>
                        <span class="badge 
                            @switch($invoice->status)
                                @case('issued') bg-yellow-100 @break
                                @case('partially_paid') bg-blue-100 @break
                                @case('paid') bg-green-100 @break
                                @case('cancelled') bg-red-100 @break
                            @endswitch
                        ">
                            {{ __($invoice->status) }}
                        </span>
                    </td></tr>
                    @if($invoice->cancel_reason)
                    <tr><td><strong>Alasan Pembatalan</strong></td><td>{{ $invoice->cancel_reason }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3 class="font-semibold mb-2">Ringkasan Biaya</h3>
            <table>
                <tbody>
                    <tr><td><strong>Subtotal</strong></td><td style="text-align:right">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td></tr>
                    <tr><td><strong>Diskon</strong></td><td style="text-align:right">- Rp {{ number_format($invoice->discount, 0, ',', '.') }}</td></tr>
                    <tr><td><strong>Pajak</strong></td><td style="text-align:right">Rp {{ number_format($invoice->tax, 0, ',', '.') }}</td></tr>
                    <tr style="border-top:1px solid #333"><td><strong>Total</strong></td><td style="text-align:right"><strong>Rp {{ number_format($invoice->total, 0, ',', '.') }}</strong></td></tr>
                    <tr><td><strong>Terbayar</strong></td><td style="text-align:right">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td></tr>
                    <tr><td><strong>Sisa Tagihan</strong></td><td style="text-align:right"><strong>Rp {{ number_format($invoice->remaining(), 0, ',', '.') }}</strong></td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Item Invoice</h3>
        <table>
            <thead>
                <tr>
                    <th>Deskripsi</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Harga Satuan</th>
                    <th class="text-right">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td class="text-right">{{ $item->qty }}</td>
                    <td class="text-right">Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($item->line_total, 0, ',', '.') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if($invoice->status !== 'cancelled' && $invoice->remaining() > 0)
    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Catat Pembayaran</h3>
        <form method="POST" action="{{ route('invoices.payments.store', $invoice) }}" class="space-y-2">
            @csrf
            <div class="grid grid-2">
                <div class="form-group">
                    <label>Metode</label>
                    <select name="method" required>
                        <option value="tunai">Tunai</option>
                        <option value="transfer">Transfer</option>
                        <option value="qris">QRIS</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Jumlah (Rp)</label>
                    <input type="number" name="amount" required min="1" max="{{ $invoice->remaining() }}">
                </div>
            </div>
            <div class="form-group">
                <label>Referensi (opsional)</label>
                <input type="text" name="reference_no" placeholder="No. transfer / referensi">
            </div>
            <button type="submit" class="btn primary">Catat Pembayaran</button>
        </form>

        @if($invoice->paid_amount > 0)
        <h4 class="font-semibold mt-4 mb-2">Riwayat Pembayaran</h4>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Metode</th>
                    <th>Jumlah</th>
                    <th>Referensi</th>
                    <th>Dicatat Oleh</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $pay)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($pay->paid_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $pay->method }}</td>
                    <td>Rp {{ number_format($pay->amount, 0, ',', '.') }}</td>
                    <td>{{ $pay->reference_no ?? '-' }}</td>
                    <td>{{ $pay->recorded_by ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $pay->isVoided() ? 'bg-red-100' : 'bg-green-100' }}">
                            {{ $pay->isVoided() ? 'Divoid' : 'Tercatat' }}
                        </span>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif

        @if($invoice->status !== 'cancelled' && $invoice->paid_amount > 0)
        <form method="POST" action="{{ route('payments.void-request', $payments->first()) }}" style="display:inline; margin-top: 1rem" onsubmit="return confirm('Ajukan void pembayaran ini? Butuh persetujuan Owner.')">
            @csrf
            <input type="hidden" name="reason" value="Permintaan void pembayaran">
            <button type="submit" class="btn danger small">Ajukan Void Pembayaran</button>
        </form>
        @endif

        @if($invoice->paid_amount === 0 && $invoice->status !== 'cancelled')
        <form method="POST" action="{{ route('invoices.cancel-request', $invoice) }}" style="display:inline; margin-top: 1rem" onsubmit="return confirm('Ajukan pembatalan invoice? Butuh persetujuan Owner.')">
            @csrf
            <input type="hidden" name="reason" value="Permintaan pembatalan invoice">
            <button type="submit" class="btn danger small">Ajukan Pembatalan Invoice</button>
        </form>
        @endif
    </div>
    @endif

    <a href="{{ route('invoices.pdf', $invoice) }}" class="btn">Cetak PDF</a>
    <a href="{{ route('invoices.index') }}" class="btn">Kembali ke Daftar</a>
</x-layout>
