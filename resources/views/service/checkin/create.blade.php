<x-layout title="Check-in Kendaraan">
    <h2 class="text-xl font-bold mb-4">Check-in Kendaraan</h2>

    <form method="POST" action="{{ route('service.checkin.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Dari Booking</label>
            <select name="booking_id" id="booking_id">
                <option value="">-- Pilih Booking (kosongkan untuk walk-in) --</option>
            </select>
            <p class="text-xs text-gray-500 mt-1">Pilih booking yang sudah dikonfirmasi, atau kosongkan untuk walk-in.</p>
        </div>

        <div class="form-group">
            <label>Pelanggan</label>
            <select name="customer_id" id="customer_id" required>
                <option value="">-- Pilih Pelanggan --</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                @endforeach
            </select>
            @error('customer_id') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group" id="new-customer-fields" style="display:none;">
            <label>Nama Pelanggan Baru</label>
            <input type="text" name="customer_name" placeholder="Nama lengkap">
        </div>

        <div class="form-group" id="new-customer-phone">
            <label>Nomor Telepon</label>
            <input type="text" name="customer_phone" placeholder="08123456789">
        </div>

        <div class="form-group">
            <label>Kendaraan</label>
            <select name="vehicle_id" id="vehicle_id">
                <option value="">-- Pilih Kendaraan Pelanggan --</option>
            </select>
        </div>

        <div class="form-group" id="new-vehicle-fields" style="display:none;">
            <label>Nomor Polisi</label>
            <input type="text" name="plate_number" placeholder="B1234XYZ">
        </div>

        <div class="form-group" id="new-vehicle-brand">
            <label>Merk</label>
            <input type="text" name="vehicle_brand" placeholder="Toyota">
        </div>

        <div class="form-group" id="new-vehicle-model">
            <label>Model</label>
            <input type="text" name="vehicle_model" placeholder="Avanza">
        </div>

        <div class="form-group" id="new-vehicle-year">
            <label>Tahun</label>
            <input type="number" name="vehicle_year" min="1950" max="2100">
        </div>

        <div class="form-group" id="new-vehicle-type">
            <label>Jenis</label>
            <select name="vehicle_type">
                <option value="mobil">Mobil</option>
                <option value="motor">Motor</option>
                <option value="lainnya">Lainnya</option>
            </select>
        </div>

        <div class="form-group">
            <label>Kilometer Terakhir</label>
            <input type="number" name="odometer" required min="0">
            @error('odometer') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Keluhan</label>
            <textarea name="complaint_note" rows="3" required placeholder="Contoh: AC tidak dingin, mesin berisik"></textarea>
            @error('complaint_note') <span class="text-red-600 text-sm">{{ $message }}</span> @enderror
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Kondisi Saat Diterima</label>
            <textarea name="condition_note" rows="2" placeholder="Catatan kondisi fisik kendaraan saat diterima"></textarea>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Check-in</button>
            <a href="{{ route('service.work-orders.index') }}" class="btn">Batal</a>
        </div>
    </form>

    <script>
        document.getElementById('customer_id').addEventListener('change', function () {
            const hasNewFields = document.getElementById('new-customer-fields');
            const phoneField = document.getElementById('new-customer-phone');
            const vehicleFields = document.getElementById('new-vehicle-fields');
            const brandField = document.getElementById('new-vehicle-brand');
            const modelField = document.getElementById('new-vehicle-model');
            const yearField = document.getElementById('new-vehicle-year');
            const typeField = document.getElementById('new-vehicle-type');

            if (this.value === '') {
                hasNewFields.style.display = 'block';
                phoneField.style.display = 'block';
                vehicleFields.style.display = 'block';
                brandField.style.display = 'block';
                modelField.style.display = 'block';
                yearField.style.display = 'block';
                typeField.style.display = 'block';
            } else {
                hasNewFields.style.display = 'none';
                phoneField.style.display = 'none';
                vehicleFields.style.display = 'none';
                brandField.style.display = 'none';
                modelField.style.display = 'none';
                yearField.style.display = 'none';
                typeField.style.display = 'none';
            }
        });

        document.getElementById('vehicle_id').addEventListener('change', function () {
            const newVehicleFields = document.getElementById('new-vehicle-fields');
            const brandField = document.getElementById('new-vehicle-brand');
            const modelField = document.getElementById('new-vehicle-model');
            const yearField = document.getElementById('new-vehicle-year');
            const typeField = document.getElementById('new-vehicle-type');

            if (this.value === '') {
                newVehicleFields.style.display = 'block';
                brandField.style.display = 'block';
                modelField.style.display = 'block';
                yearField.style.display = 'block';
                typeField.style.display = 'block';
            } else {
                newVehicleFields.style.display = 'none';
                brandField.style.display = 'none';
                modelField.style.display = 'none';
                yearField.style.display = 'none';
                typeField.style.display = 'none';
            }
        });
    </script>
</x-layout>
