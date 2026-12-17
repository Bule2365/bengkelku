<x-layout title="Serahkan Kendaraan - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Penyerahan Kendaraan</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    <form method="POST" action="{{ route('service.delivery.store', $workOrder) }}">
        @csrf

        <div class="form-group">
            <label>Penerima Kendaraan</label>
            <input type="text" name="delivered_to" required placeholder="Nama penerima">
        </div>

        <div class="form-group">
            <label>Kilometer Keluar (opsional)</label>
            <input type="number" name="delivered_odometer" min="0">
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Selesaikan Penyerahan</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
