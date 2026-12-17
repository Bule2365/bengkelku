<x-layout title="QC - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Quality Control</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    @if(count($unmetItems) > 0)
    <div class="flash error">
        <p>Pemakaian sparepart belum tercatat untuk item berikut:</p>
        <ul class="list-disc list-inside mt-1">
            @foreach($unmetItems as $itemId)
                <li>{{ $itemId }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <form method="POST" action="{{ route('service.qc.store', $workOrder) }}">
        @csrf

        <div class="form-group">
            <label>Hasil QC</label>
            <div class="grid grid-2">
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="qc_result" value="pass" required>
                    Lulus
                </label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input type="radio" name="qc_result" value="fail">
                    Gagal
                </label>
            </div>
        </div>

        <div class="form-group">
            <label>Catatan QC</label>
            <textarea name="qc_note" rows="3" placeholder="Catatan hasil inspeksi akhir"></textarea>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Hasil QC</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
