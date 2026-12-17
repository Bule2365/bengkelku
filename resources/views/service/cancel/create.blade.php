<x-layout title="Batalkan WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Batalkan Work Order</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Status saat ini:</strong> {{ ucfirst(str_replace('_', ' ', $workOrder->status)) }}</p>

    <div class="card">
        <p>Pembatalan WO akan melepaskan reservasi stok yang aktif. Pemakaian sparepart yang sudah dikonfirmasi tetap tercatat.</p>
    </div>

    <form method="POST" action="{{ route('service.work-orders.cancel.store', $workOrder) }}">
        @csrf

        <div class="form-group">
            <label>Alasan Pembatalan <span class="text-red-600">wajib</span></label>
            <textarea name="cancel_reason" rows="3" required placeholder="Jelaskan alasan pembatalan WO"></textarea>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn danger">Batalkan WO</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
