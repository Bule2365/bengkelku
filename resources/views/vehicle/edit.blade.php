<x-layout title="Ubah Kendaraan">
    <h2 class="text-xl font-bold mb-4">Ubah Kendaraan: {{ $vehicle->plate_number }}</h2>

    <form method="POST" action="{{ route('vehicles.update', $vehicle) }}" class="grid grid-2">
        @csrf
        @method('PATCH')

        <div class="form-group">
            <label>Nomor Polisi</label>
            <input type="text" name="plate_number" value="{{ old('plate_number', $vehicle->plate_number) }}" required>
            @error('plate_number')
                <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="form-group">
            <label>Merek</label>
            <input type="text" name="brand" value="{{ old('brand', $vehicle->brand) }}">
        </div>

        <div class="form-group">
            <label>Model</label>
            <input type="text" name="model" value="{{ old('model', $vehicle->model) }}">
        </div>

        <div class="form-group">
            <label>Tahun</label>
            <input type="number" name="year" value="{{ old('year', $vehicle->year) }}" min="1950" max="2100">
        </div>

        <div class="form-group">
            <label>Jenis Kendaraan</label>
            <select name="vehicle_type">
                <option value="mobil" {{ old('vehicle_type', $vehicle->vehicle_type) === 'mobil' ? 'selected' : '' }}>Mobil</option>
                <option value="motor" {{ old('vehicle_type', $vehicle->vehicle_type) === 'motor' ? 'selected' : '' }}>Motor</option>
                <option value="lainnya" {{ old('vehicle_type', $vehicle->vehicle_type) === 'lainnya' ? 'selected' : '' }}>Lainnya</option>
            </select>
        </div>

        <div class="form-group">
            <label>Nomor Rangka (VIN)</label>
            <input type="text" name="vin" value="{{ old('vin', $vehicle->vin) }}">
        </div>

        <div class="form-group">
            <label>Kilometer Terakhir</label>
            <input type="number" name="last_odometer" value="{{ old('last_odometer', $vehicle->last_odometer) }}" min="0">
        </div>

        <div class="form-group flex items-end gap-2">
            <button type="submit" class="btn primary">Simpan Perubahan</button>
            <a href="{{ route('customers.show', $vehicle->customer_id) }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
