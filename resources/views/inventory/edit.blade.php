<x-layout title="Ubah Sparepart">
    <h2 class="text-xl font-bold mb-4">Ubah Sparepart</h2>

    <form method="POST" action="{{ route('inventory.update', $sparepart->id) }}" class="grid grid-2">
        @csrf
        @method('PATCH')

        <div class="form-group">
            <label>SKU</label>
            <input type="text" name="sku" value="{{ old('sku', $sparepart->sku) }}" required>
            @error('sku') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Nama Sparepart</label>
            <input type="text" name="name" value="{{ old('name', $sparepart->name) }}" required>
            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Kategori</label>
            <select name="category_id">
                <option value="">-- Pilih Kategori --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}" {{ old('category_id', $sparepart->category_id) === $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Merk</label>
            <input type="text" name="brand" value="{{ old('brand', $sparepart->brand) }}">
        </div>

        <div class="form-group">
            <label>Spesifikasi</label>
            <textarea name="spec" rows="2">{{ old('spec', $sparepart->spec) }}</textarea>
        </div>

        <div class="form-group">
            <label>Satuan</label>
            <select name="uom" required>
                <option value="pcs" {{ old('uom', $sparepart->uom) === 'pcs' ? 'selected' : '' }}>pcs</option>
                <option value="lusin" {{ old('uom', $sparepart->uom) === 'lusin' ? 'selected' : '' }}>lusin</option>
                <option value="botol" {{ old('uom', $sparepart->uom) === 'botol' ? 'selected' : '' }}>botol</option>
                <option value="set" {{ old('uom', $sparepart->uom) === 'set' ? 'selected' : '' }}>set</option>
                <option value="lembar" {{ old('uom', $sparepart->uom) === 'lembar' ? 'selected' : '' }}>lembar</option>
                <option value="kaleng" {{ old('uom', $sparepart->uom) === 'kaleng' ? 'selected' : '' }}>kaleng</option>
            </select>
        </div>

        <div class="form-group">
            <label>Harga Beli</label>
            <input type="number" name="cost_price" value="{{ old('cost_price', $sparepart->cost_price) }}" required min="0">
            @error('cost_price') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Harga Jual</label>
            <input type="number" name="sell_price" value="{{ old('sell_price', $sparepart->sell_price) }}" required min="0">
            @error('sell_price') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Lokasi</label>
            <input type="text" name="location" value="{{ old('location', $sparepart->location) }}">
        </div>

        <div class="form-group">
            <label>Stok Minimum</label>
            <input type="number" name="min_stock" value="{{ old('min_stock', $sparepart->min_stock) }}" required min="0" step="0.001">
            @error('min_stock') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Aktif</label>
            <select name="is_active">
                <option value="1" {{ old('is_active', $sparepart->is_active) ? 'selected' : '' }}>Aktif</option>
                <option value="0" {{ ! old('is_active', $sparepart->is_active) ? 'selected' : '' }}>Nonaktif</option>
            </select>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Perubahan</button>
            <a href="{{ route('inventory.index') }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
