<x-layout title="Buat Stock Opname">
    <h2 class="text-xl font-bold mb-4">Buat Stock Opname</h2>

    <p class="text-sm text-gray-600 mb-4">Masukkan jumlah hitungan fisik untuk setiap sparepart. Saldo sistem ditampilkan sebagai referensi.</p>

    <form method="POST" action="{{ route('inventory.opname.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Item Opname</label>
            <div id="items-container">
                @foreach($spareparts as $sp)
                    <?php $balance = $balances->first(fn ($b) => $b->sparepart_id === $sp->id); ?>
                    <div class="item-row grid grid-2 gap-2 mb-2" style="background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;">
                        <input type="hidden" name="items[{{ $loop->index }}][sparepart_id]" value="{{ $sp->id }}">
                        <div>
                            <label class="text-sm font-semibold block mb-1">{{ $sp->sku }} - {{ $sp->name }}</label>
                            <span class="text-xs text-gray-500">Sistem: {{ number_format($balance->on_hand ?? 0, 3, ',', '.') }}</span>
                        </div>
                        <div>
                            <label class="text-sm font-semibold block mb-1">Qty Sistem</label>
                            <input type="number" name="items[{{ $loop->index }}][system_qty]" value="{{ $balance->on_hand ?? 0 }}" readonly class="w-full bg-gray-100">
                        </div>
                        <div>
                            <label class="text-sm font-semibold block mb-1">Qty Hitung</label>
                            <input type="number" name="items[{{ $loop->index }}][counted_qty]" required min="0" step="0.001" class="w-full">
                        </div>
                        <div>
                            <label class="text-sm font-semibold block mb-1">Alasan Selisih</label>
                            <input type="text" name="items[{{ $loop->index }}][reason]" class="w-full">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Draft Opname</button>
            <a href="{{ route('inventory.opname.index') }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
