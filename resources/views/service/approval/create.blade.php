<x-layout title="Catat Keputusan Pelanggan - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Catat Keputusan Pelanggan</h2>

    <p class="text-sm text-gray-600 mb-4">
        <strong>WO:</strong> {{ $workOrder->wo_no }} |
        <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }} |
        <strong>Estimasi v{{ $estimate->version }}</strong> -
        <span class="badge {{ $estimate->status === 'sent' ? 'bg-yellow-100' : 'bg-gray-100' }}">{{ ucfirst(str_replace('_', ' ', $estimate->status)) }}</span>
    </p>

    <p class="text-sm mb-4"><strong>Total Estimasi:</strong> Rp {{ number_format($estimate->total, 0, ',', '.') }}</p>

    <form method="POST" action="{{ route('service.decision.store', [$workOrder, $estimate]) }}">
        @csrf

        <div class="form-group">
            <label>Keputusan Pelanggan</label>
            <div class="grid grid-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="decision" value="approved" required checked>
                    Setuju
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="decision" value="rejected">
                    Tolak
                </label>
            </div>
        </div>

        <div class="form-group">
            <label>Nama Pemutus Keputusan</label>
            <input type="text" name="decided_by_name" required placeholder="Contoh: Budi Santoso">
        </div>

        <div class="form-group">
            <label>Kanal Persetujuan</label>
            <select name="channel" required>
                <option value="whatsapp">WhatsApp</option>
                <option value="telepon">Telepon</option>
                <option value="lisan">Lisan</option>
                <option value="tertulis">Tertulis</option>
            </select>
        </div>

        <div class="form-group">
            <label>Catatan</label>
            <textarea name="note" rows="2" placeholder="Catatan tambahan (opsional)"></textarea>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Keputusan</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
