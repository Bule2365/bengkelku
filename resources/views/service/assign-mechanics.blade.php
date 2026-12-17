<x-layout title="Tugaskan Mekanik - WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Tugaskan Mekanik</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    <form method="POST" action="{{ route('service.work-orders.assign.store', $workOrder) }}">
        @csrf

        <div class="form-group">
            <label>Pilih Mekanik (satu atau lebih)</label>
            <select name="mechanic_ids[]" multiple class="w-full" style="height:auto;">
                @foreach($mechanics as $m)
                    <option value="{{ $m->id }}" {{ in_array($m->id, $assignedIds) ? 'selected' : '' }}>{{ $m->name }}</option>
                @endforeach
            </select>
            <p class="text-xs text-gray-500 mt-1">Mekanik yang dipilih hanya akan melihat WO ini dalam daftar WO-nya.</p>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Penugasan</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
