<x-layout title="Terbit Invoice">
    <h2 class="text-xl font-bold mb-4">Terbit Invoice Baru</h2>

    <form method="POST" action="{{ route('invoices.store') }}" class="space-y-2">
        @csrf
        <div class="form-group">
            <label>Pilih Work Order (Completed)</label>
            <select name="work_order_id" required>
                <option value="">-- Pilih WO --</option>
                @foreach($completedWOs as $wo)
                    <option value="{{ $wo->id }}">{{ $wo->wo_no }} - {{ $wo->customer->name ?? 'Pelanggan' }}</option>
                @endforeach
            </select>
            @if(count($completedWOs) === 0)
                <p class="text-xs text-gray-500 mt-1">Tidak ada WO dengan status Completed yang belum memiliki invoice aktif.</p>
            @endif
        </div>

        <div class="form-group">
            <label>Diskon (Rp)</label>
            <input type="number" name="discount" value="{{ old('discount', 0) }}" min="0">
            <p class="text-xs text-gray-600 mt-1">Diskon di atas ambang butuh persetujuan Owner.</p>
        </div>

        <button type="submit" class="btn primary w-full">Terbitkan Invoice</button>
    </form>
</x-layout>
