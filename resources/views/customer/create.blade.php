<x-layout title="Tambah Pelanggan">
    <h2 class="text-xl font-bold mb-4">Tambah Pelanggan</h2>

    <form method="POST" action="{{ route('customers.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name') }}" required>
            @error('name')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Nomor Telepon</label>
            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="Contoh: 08123456789 atau 628123456789" required>
            <p class="text-xs text-gray-600 mt-1">Dinyormalisasi otomatis ke format 62xxxxxxxxxx</p>
            @error('phone')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email') }}">
            @error('email')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="address" rows="3">{{ old('address') }}</textarea>
        </div>

        <div class="form-group">
            <label>Persetujuan Data Pribadi</label>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="consent_at" value="1" {{ old('consent_at') ? 'checked' : '' }}>
                <label>Saya setuju data pribadi diproses</label>
            </div>
            <select name="consent_channel" class="w-full mt-1">
                <option value="">Kanal persetujuan (opsional)</option>
                <option value="lisan">Lisan</option>
                <option value="whatsapp">WhatsApp</option>
                <option value="telepon">Telepon</option>
                <option value="tertulis">Tertulis</option>
            </select>
        </div>

        <div class="form-group flex items-end">
            <button type="submit" class="btn primary">Simpan Pelanggan</button>
            <a href="{{ route('customers.index') }}" class="btn ml-2">Batal</a>
        </div>
    </form>
</x-layout>
