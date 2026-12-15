<x-layout title="Tambah Layanan">
    <h2 class="text-xl font-bold mb-4">Tambah Layanan Katalog</h2>

    <form method="POST" action="{{ route('services.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group">
            <label>Kode Layanan</label>
            <input type="text" name="code" value="{{ old('code') }}" required>
            @error('code')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Nama Layanan</label>
            <input type="text" name="name" value="{{ old('name') }}" required>
            @error('name')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="description" rows="3">{{ old('description') }}</textarea>
        </div>

        <div class="form-group">
            <label>Durasi Default (menit)</label>
            <input type="number" name="default_duration_min" value="{{ old('default_duration_min', 60) }}" min="1" required>
            @error('default_duration_min')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Harga Default (Rp)</label>
            <input type="number" name="default_price" value="{{ old('default_price', 0) }}" min="0" required>
            @error('default_price')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Aktif</label>
            <select name="is_active">
                <option value="1" {{ old('is_active', true) ? 'selected' : '' }}>Ya</option>
                <option value="0" {{ ! old('is_active', true) ? 'selected' : '' }}>Tidak</option>
            </select>
        </div>

        <div class="form-group flex items-end">
            <button type="submit" class="btn primary">Simpan Layanan</button>
            <a href="{{ route('services.index') }}" class="btn ml-2">Batal</a>
        </div>
    </form>
</x-layout>
