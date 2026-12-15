<x-layout title="Ubah Layanan">
    <h2 class="text-xl font-bold mb-4">Ubah Layanan: {{ $service->code }}</h2>

    <form method="POST" action="{{ route('services.update', $service) }}" class="grid grid-2">
        @csrf
        @method('PATCH')

        <div class="form-group">
            <label>Kode Layanan</label>
            <input type="text" name="code" value="{{ old('code', $service->code) }}" required>
            @error('code')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Nama Layanan</label>
            <input type="text" name="name" value="{{ old('name', $service->name) }}" required>
            @error('name')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Deskripsi</label>
            <textarea name="description" rows="3">{{ old('description', $service->description) }}</textarea>
        </div>

        <div class="form-group">
            <label>Durasi Default (menit)</label>
            <input type="number" name="default_duration_min" value="{{ old('default_duration_min', $service->default_duration_min) }}" min="1" required>
            @error('default_duration_min')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Harga Default (Rp)</label>
            <input type="number" name="default_price" value="{{ old('default_price', $service->default_price) }}" min="0" required>
            @error('default_price')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Alasan perubahan</label>
            <textarea name="reason" rows="2" placeholder="Wajib diisi bila mengubah harga (Admin)"></textarea>
        </div>

        <div class="form-group">
            <label>Aktif</label>
            <select name="is_active">
                <option value="1" {{ old('is_active', $service->is_active) ? 'selected' : '' }}>Ya</option>
                <option value="0" {{ ! old('is_active', $service->is_active) ? 'selected' : '' }}>Tidak</option>
            </select>
        </div>

        <div class="form-group flex items-end gap-2">
            <button type="submit" class="btn primary">Simpan Perubahan</button>
            <form method="POST" action="{{ route('services.deactivate', $service) }}" style="display:inline">
                @csrf
                @method('PATCH')
                @can('service_catalog.delete')
                    <button type="submit" class="btn danger small">Nonaktifkan</button>
                @endcan
            </form>
            <a href="{{ route('services.index') }}" class="btn ml-2">Batal</a>
        </div>
    </form>
</x-layout>
