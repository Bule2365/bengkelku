<x-layout title="Buat Komplain - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Buat Komplain / Rework</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO Asal:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    <p class="text-sm mb-4">Komplain akan dicatat ke WO asal. Untuk rework, buat WO baru dengan origin_wo_id melalui check-in E4.</p>

    <form method="POST" action="{{ route('service.complaint.store', $workOrder) }}">
        @csrf

        <div class="form-group">
            <label>Pelanggan</label>
            <input type="hidden" name="customer_id" value="{{ $workOrder->customer_id }}">
            {{ $workOrder->customer->name ?? '-' }}
        </div>

        <div class="form-group">
            <label>Deskripsi Komplain <span class="text-red-600">wajib</span></label>
            <textarea name="description" rows="3" required placeholder="Jelaskan komplain pelanggan"></textarea>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Komplain</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
