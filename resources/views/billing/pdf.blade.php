<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $invoice->invoice_no }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; margin: 0; padding: 20px; color: #111827; }
        .invoice { max-width: 800px; margin: 0 auto; }
        .header { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .logo h1 { font-size: 24px; margin: 0; color: #1f2937; }
        .logo p { margin: 4px 0 0; color: #6b7280; font-size: 14px; }
        .invoice-title { text-align: right; }
        .invoice-title h2 { margin: 0; font-size: 28px; color: #1f2937; }
        .invoice-title .no { font-size: 16px; color: #6b7280; }
        .details { display: flex; justify-content: space-between; margin-bottom: 30px; }
        .details div { flex: 1; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { padding: 10px; text-align: left; border-bottom: 1px solid #e5e7bb; }
        th { background: #f9fafb; font-weight: 600; font-size: 14px; }
        td { font-size: 14px; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; font-size: 16px; border-top: 2px solid #111827; }
        .footer { margin-top: 40px; padding-top: 20px; border-top: 1px solid #e5e7bb; font-size: 12px; color: #6b7280; }
        @media print { body { padding: 0; } .no-print { display: none; } }
    </style>
</head>
<body>
    <div class="invoice">
        <div class="header">
            <div class="logo">
                <h1>{{ $settings->raw('business.name', 'Bengkel Ku') }}</h1>
                <p>{{ $settings->raw('business.address', '') }}</p>
                <p>{{ $settings->raw('business.phone', '') }}</p>
            </div>
            <div class="invoice-title">
                <h2>INVOICE</h2>
                <div class="no">{{ $invoice->invoice_no }}</div>
            </div>
        </div>

        <div class="details">
            <div>
                <p><strong>Tanggal:</strong> {{ \Carbon\Carbon::parse($invoice->issued_at)->format('d/m/Y') }}</p>
                <p><strong>WO:</strong> {{ $invoice->workOrder->wo_no ?? '-' }}</p>
                <p><strong>Pelanggan:</strong> {{ $invoice->customer->name ?? '-' }}</p>
            </div>
            <div class="text-right">
                <p><strong>Status:</strong> {{ __($invoice->status) }}</p>
            </div>
        </div>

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
                <tr>
                    <td colspan="3" class="text-right"><strong>Subtotal</strong></td>
                    <td class="text-right">Rp {{ number_format($invoice->subtotal, 0, ',', '.') }}</td>
                </tr>
                @if($invoice->discount > 0)
                <tr>
                    <td colspan="3" class="text-right"><strong>Diskon</strong></td>
                    <td class="text-right">- Rp {{ number_format($invoice->discount, 0, ',', '.') }}</td>
                </tr>
                @endif
                <tr>
                    <td colspan="3" class="text-right"><strong>Pajak</strong></td>
                    <td class="text-right">Rp {{ number_format($invoice->tax, 0, ',', '.') }}</td>
                </tr>
                <tr class="total-row">
                    <td colspan="3" class="text-right"><strong>Total</strong></td>
                    <td class="text-right">Rp {{ number_format($invoice->total, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-right"><strong>Terbayar</strong></td>
                    <td class="text-right">Rp {{ number_format($invoice->paid_amount, 0, ',', '.') }}</td>
                </tr>
                <tr>
                    <td colspan="3" class="text-right"><strong>Sisa Tagihan</strong></td>
                    <td class="text-right">Rp {{ number_format($invoice->remaining(), 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>

        <div class="footer">
            <p>Dokumen ini dibuat secara otomatis oleh Sistem Manajemen Bengkel.</p>
            <p>Invoice terbit tidak dapat diubah. Koreksi hanya melalui pembatalan dan terbit ulang.</p>
        </div>
    </div>
</body>
</html>
