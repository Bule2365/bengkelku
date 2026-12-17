<x-layout title="Tambah Sparepart">
    <h2 class="text-xl font-bold mb-4">Tambah Sparepart</h2>

    <form method="POST" action="{{ route('inventory.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group">
            <label>SKU</label>
            <input type="text" name="sku" value="{{ old('sku') }}" required placeholder="Contoh: OIL-001">
            @error('sku') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Nama Sparepart</label>
            <input type="text" name="name" value="{{ old('name') }}" required placeholder="Contoh: Freon R134a">
            @error('name') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Kategori</label>
            <select name="category_id">
                <option value="">-- Pilih Kategori --</option>
                @foreach($categories as $cat)
                    <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Merk</label>
            <input type="text" name="brand" value="{{ old('brand') }}" placeholder="Contoh: Denso">
        </div>

        <div class="form-group">
            <label>Spesifikasi</label>
            <textarea name="spec" rows="2">{{ old('spec') }}</textarea>
        </div>

        <div class="form-group">
            <label>Satuan</label>
            <select name="uom" required>
                <option value="pcs" {{ old('uom', 'pcs') === 'pcs' ? 'selected' : '' }}>pcs</option>
                <option value="lusin" {{ old('uom') === 'lusin' ? 'selected' : '' }}>lusin</option>
                <option value="botol" {{ old('uom') === 'botol' ? 'selected' : '' }}>botol</option>
                <option value="set" {{ old('uom') === 'set' ? 'selected' : '' }}>set</option>
                <option value="lembar" {{ old('uom') === 'lembar' ? 'selected' : '' }}>lembar</option>
                <option value="kaleng" {{ old('uom') === 'kaleng' ? 'selected' : '' }}>kaleng</option>
            </select>
        </div>

        <div class="form-group">
            <label>Harga Beli</label>
            <input type="number" name="cost_price" value="{{ old('cost_price', 0) }}" required min="0">
            @error('cost_price') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Harga Jual</label>
            <input type="number" name="sell_price" value="{{ old('sell_price', 0) }}" required min="0">
            @error('sell_price') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Lokasi</label>
            <input type="text" name="location" value="{{ old('location') }}" placeholder="Contoh: Rak A-01">
        </div>

        <div class="form-group">
            <label>Stok Minimum</label>
            <input type="number" name="min_stock" value="{{ old('min_stock', 0) }}" required min="0" step="0.001">
            @error('min_stock') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group">
            <label>Aktif</label>
            <select name="is_active">
                <option value="1" selected>Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Sparepart</button>
            <a href="{{ route('inventory.index') }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
