<x-layout title="Permintaan Pemakaian Sparepart - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Permintaan Pemakaian Sparepart</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    <form method="POST" action="{{ route('service.part-issue.store', $workOrder) }}" class="grid grid-2">
        @csrf

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Item Sparepart</label>
            <table class="w-full">
                <thead>
                    <tr>
                        <th>Sparepart</th>
                        <th>Qty Item</th>
                        <th>Tersedia</th>
                        <th>Qty Permintaan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                    <tr>
                        <td>{{ $item->sparepart->sku ?? '-' }} - {{ $item->sparepart->name ?? '-' }}</td>
                        <td>{{ number_format($item->qty, 3, ',', '.') }}</td>
                        <td>
                            @php
                                $balance = \Illuminate\Support\Facades\DB::table('v_stock_balance')->where('sparepart_id', $item->sparepart_id)->first();
                                $available = $balance ? (float)$balance->available : 0;
                            @endphp
                            {{ number_format($available, 3, ',', '.') }}
                        </td>
                        <td>
                            <input type="hidden" name="items[{{ $loop->index }}][work_order_item_id]" value="{{ $item->id }}">
                            <input type="number" name="items[{{ $loop->index }}][qty]" required min="0.001" step="0.001" max="{{ $item->qty }}" class="w-full">
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Ajukan Pemakaian</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
