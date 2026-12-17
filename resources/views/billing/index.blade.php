<x-layout title="Daftar Invoice">
    <h2 class="text-xl font-bold mb-4">Daftar Invoice</h2>
    
    <div class="mb-4 flex gap-2">
        <a href="{{ route('invoices.create') }}" class="btn primary">Terbit Invoice Baru</a>
    </div>

    @if(count($invoices) === 0)
        <div class="card">
            <p class="text-gray-600">Belum ada invoice.</p>
        </div>
    @else
    <table>
        <thead>
            <tr>
                <th>No. Invoice</th>
                <th>WO</th>
                <th>Pelanggan</th>
                <th>Tanggal</th>
                <th>Total</th>
                <th>Terbayar</th>
                <th>Sisa</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($invoices as $inv)
            <tr>
                <td>{{ $inv->invoice_no }}</td>
                <td>{{ $inv->workOrder->wo_no ?? '-' }}</td>
                <td>{{ $inv->customer->name ?? '-' }}</td>
                <td>{{ $inv->issued_at ? \Carbon\Carbon::parse($inv->issued_at)->format('d/m/Y H:i') : '-' }}</td>
                <td>Rp {{ number_format($inv->total, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($inv->paid_amount, 0, ',', '.') }}</td>
                <td>Rp {{ number_format($inv->remaining(), 0, ',', '.') }}</td>
                <td>
                    <span class="badge 
                        @switch($inv->status)
                            @case('issued') bg-yellow-100 @break
                            @case('partially_paid') bg-blue-100 @break
                            @case('paid') bg-green-100 @break
                            @case('cancelled') bg-red-100 @break
                        @endswitch
                    ">
                        {{ __($inv->status) }}
                    </span>
                </td>
                <td>
                    <a href="{{ route('invoices.show', $inv) }}" class="btn small">Detail</a>
                    @if($inv->status === 'issued' || $inv->status === 'partially_paid')
                        <a href="{{ route('invoices.pdf', $inv) }}" class="btn small">PDF</a>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</x-layout>
