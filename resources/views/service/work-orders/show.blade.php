<x-layout title="Detail WO - {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Detail WO {{ $workOrder->wo_no }}
        <span class="badge {{ $workOrder->status === 'completed' ? 'bg-green-100' : ($workOrder->status === 'in_progress' ? 'bg-blue-100' : ($workOrder->status === 'draft' ? 'bg-gray-100' : 'bg-yellow-100')) }}">
            {{ ucfirst(str_replace('_', ' ', $workOrder->status)) }}
        </span>
    </h2>

    <div class="grid grid-2 gap-4 mb-4">
        <div class="card">
            <h3 class="text-lg font-bold mb-2">Informasi WO</h3>
            <p><strong>No. WO:</strong> {{ $workOrder->wo_no }}</p>
            <p><strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>
            <p><strong>Kendaraan:</strong> {{ $workOrder->vehicle->plate_number ?? '-' }} - {{ $workOrder->vehicle->brand ?? '-' }} {{ $workOrder->vehicle->model ?? '-' }}</p>
            <p><strong>Keluhan:</strong> {{ $workOrder->intake->complaint_note ?? '-' }}</p>
            <p><strong>KM Saat Check-in:</strong> {{ $workOrder->intake->odometer ?? '-' }}</p>
            <p><strong>Dibuat:</strong> {{ $workOrder->created_at }}</p>
            @if($workOrder->started_at)
                <p><strong>Mulai Pengerjaan:</strong> {{ $workOrder->started_at }}</p>
            @endif
        </div>

        <div class="card">
            <h3 class="text-lg font-bold mb-2">Aksi Cepat</h3>
            @can('work_order.update')
                @if($workOrder->status === 'approved' || $workOrder->status === 'waiting_for_parts')
                    <form method="POST" action="{{ route('service.work-orders.progress.start', $workOrder) }}" style="display:inline-block; margin-bottom: 0.5rem;">
                        @csrf
                        <button type="submit" class="btn primary small">Mulai Pengerjaan</button>
                    </form>
                @endif
                @if($workOrder->status === 'in_progress')
                    <form method="POST" action="{{ route('service.work-orders.progress.item-done', $workOrder, 0) }}" style="display:inline-block; margin-bottom: 0.5rem;" id="mark-done-form">
                        @csrf
                        <input type="hidden" name="item_id" id="item-id-input">
                        <button type="submit" class="btn primary small" id="mark-done-btn" disabled>Tandai Item Selesai</button>
                    </form>
                    <form method="POST" action="{{ route('service.work-orders.progress.additional-finding', $workOrder) }}" style="display:inline-block; margin-bottom: 0.5rem;">
                        @csrf
                        <button type="submit" class="btn primary small">Temuan Tambahan</button>
                    </form>
                    <a href="{{ route('service.qc.create', $workOrder) }}" class="btn primary small">Ke QC</a>
                @endif
                @if($workOrder->status === 'waiting_for_parts')
                    <form method="POST" action="{{ route('service.work-orders.resume', $workOrder) }}" style="display:inline-block; margin-bottom: 0.5rem;">
                        @csrf
                        <button type="submit" class="btn primary small">Lanjutkan Pengerjaan</button>
                    </form>
                @endif
                @if(in_array($workOrder->status, ['draft', 'awaiting_approval', 'approved', 'waiting_for_parts', 'in_progress', 'invoiced']))
                    <a href="{{ route('service.work-orders.cancel.create', $workOrder) }}" class="btn danger small">Batalkan WO</a>
                @endif
                @if($workOrder->status === 'invoiced')
                    <a href="{{ route('service.delivery.create', $workOrder) }}" class="btn primary small">Serahkan Kendaraan</a>
                @endif
            @endcan
        </div>
    </div>

    <div class="card">
        <h3 class="text-lg font-bold mb-2">Daftar Pekerjaan</h3>
        @if($workOrder->items->isEmpty())
            <p class="text-gray-600">Belum ada item pekerjaan.</p>
        @else
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Selesai</th>
                </tr>
            </thead>
            <tbody>
                @foreach($workOrder->items as $item)
                <tr>
                    <td>{{ $item->description }}</td>
                    <td>{{ number_format($item->qty, 3, ',', '.') }}</td>
                    <td>
                        <input type="checkbox" {{ $item->is_done ? 'checked' : '' }} 
                               onclick="markItemDone('{{ $item->id }}', this.checked)">
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>

    <script>
        function markItemDone(itemId, isDone) {
            document.getElementById('item-id-input').value = itemId;
            document.getElementById('mark-done-btn').disabled = false;
            document.getElementById('mark-done-form').action = '{{ route('service.work-orders.progress.item-done', ['work_order' => $workOrder, 'item' => 'PLACEHOLDER']) }}'.replace('PLACEHOLDER', itemId);
            document.getElementById('mark-done-form').submit();
        }
    </script>
</x-layout>
