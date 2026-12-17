<x-layout title="Inspeksi WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Inspeksi WO {{ $workOrder->wo_no }}</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }} | <strong>Kendaraan:</strong> {{ $workOrder->vehicle->plate_number ?? '-' }} | <strong>Keluhan:</strong> {{ $workOrder->intake->complaint_note ?? '-' }}</p>

    <form method="POST" action="{{ route('service.inspection.store', $workOrder) }}" class="grid grid-2">
        @csrf
        @method('POST')

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Daftar Periksa</label>
            <div class="space-y-2">
                @foreach($checklistItems as $index => $item)
                <div class="border p-2 rounded bg-gray-50">
                    <div class="flex justify-between items-start mb-1">
                        <strong>{{ $item }}</strong>
                        <span class="text-xs text-gray-500">Item {{ $index + 1 }}</span>
                    </div>
                    <div class="grid grid-3 gap-2">
                        <div>
                            <label class="text-xs font-semibold block mb-1">Status</label>
                            <select name="checklist[{{ $index }}][status]" required class="w-full">
                                <option value="lulus">Lulus</option>
                                <option value="gagal">Gagal</option>
                                <option value="tidak_diperiksa">Tidak diperiksa</option>
                            </select>
                        </div>
                        <div style="grid-column: 1 / -1;">
                            <label class="text-xs font-semibold block mb-1">Catatan</label>
                            <input type="text" name="checklist[{{ $index }}][note]" placeholder="Catatan opsional" class="w-full">
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Catatan Temuan</label>
            <textarea name="finding_note" rows="3" placeholder="Catatan temuan penting dari inspeksi"></textarea>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Inspeksi</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
