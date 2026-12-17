<x-layout title="Buat Penyesuaian Stok">
    <h2 class="text-xl font-bold mb-4">Buat Penyesuaian Stok</h2>

    <p class="text-sm text-gray-600 mb-4">Ambang persetujuan Owner: Rp {{ number_format($threshold, 0, ',', '.') }}. Nilai penyesuaian (qty × HPP) di atas ambang memerlukan persetujuan Owner.</p>

    <form method="POST" action="{{ route('inventory.adjustment.store') }}">
        @csrf

        <div class="form-group">
            <label>Sparepart</label>
            <select name="sparepart_id" required>
                <option value="">-- Pilih Sparepart --</option>
                @foreach($spareparts as $sp)
                    <option value="{{ $sp->id }}">{{ $sp->sku }} - {{ $sp->name }}</option>
                @endforeach
            </select>
            @error('sparepart_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Arah Mutasi</label>
            <select name="direction" required>
                <option value="1">Masuk (penambahan stok)</option>
                <option value="-1">Keluar (pengurangan stok)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Qty</label>
            <input type="number" name="qty" required min="0.001" step="0.001">
            @error('qty') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Alasan</label>
            <textarea name="reason" rows="3" required placeholder="Jelaskan mengapa stok perlu disesuaikan"></textarea>
            @error('reason') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Ajukan Penyesuaian</button>
            <a href="{{ route('inventory.adjustment.index') }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
