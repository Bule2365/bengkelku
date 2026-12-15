<x-layout title="Ubah Pelanggan">
    <h2 class="text-xl font-bold mb-4">Ubah Pelanggan: {{ $customer->name }}</h2>

    <form method="POST" action="{{ route('customers.update', $customer) }}" class="grid grid-2">
        @csrf
        @method('PATCH')

        <div class="form-group">
            <label>Nama Lengkap</label>
            <input type="text" name="name" value="{{ old('name', $customer->name) }}" required>
            @error('name')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Nomor Telepon</label>
            <input type="text" name="phone" value="{{ old('phone', $customer->phone) }}" required>
            @error('phone')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="{{ old('email', $customer->email) }}">
            @error('email')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="address" rows="3">{{ old('address', $customer->address) }}</textarea>
        </div>

        <div class="form-group">
            <label>Persetujuan Data Pribadi</label>
            <div class="flex items-center gap-2">
                <input type="checkbox" name="consent_at" value="1" {{ old('consent_at', $customer->consent_at !== null) ? 'checked' : '' }}>
                <label>Saya setuju data pribadi diproses</label>
            </div>
            <select name="consent_channel" class="w-full mt-1">
                <option value="" {{ old('consent_channel', $customer->consent_channel) === '' ? 'selected' : '' }}>Kanal persetujuan (opsional)</option>
                <option value="lisan" {{ old('consent_channel', $customer->consent_channel) === 'lisan' ? 'selected' : '' }}>Lisan</option>
                <option value="whatsapp" {{ old('consent_channel', $customer->consent_channel) === 'whatsapp' ? 'selected' : '' }}>WhatsApp</option>
                <option value="telepon" {{ old('consent_channel', $customer->consent_channel) === 'telepon' ? 'selected' : '' }}>Telepon</option>
                <option value="tertulis" {{ old('consent_channel', $customer->consent_channel) === 'tertulis' ? 'selected' : '' }}>Tertulis</option>
            </select>
        </div>

        <div class="form-group flex items-end gap-2">
            <button type="submit" class="btn primary">Simpan Perubahan</button>
            <a href="{{ route('customers.show', $customer) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
