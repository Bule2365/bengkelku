<x-layout title="Buat Booking">
    <h2 class="text-xl font-bold mb-4">Buat Booking</h2>

    <form method="POST" action="{{ route('bookings.store') }}" class="grid grid-2 gap-4">
        @csrf

        <div class="form-group">
            <label>Pelanggan</label>
            <select name="customer_id">
                <option value="">Pilih pelanggan (opsional)</option>
                @foreach($customers as $customer)
                    <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Kendaraan</label>
            <select name="vehicle_id">
                <option value="">Pilih kendaraan (opsional)</option>
                @foreach($vehicles as $vehicle)
                    <option value="{{ $vehicle->id }}">{{ $vehicle->plate_number }} - {{ $vehicle->brand ?? '-' }} {{ $vehicle->model ?? '-' }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>Nama Kontak</label>
            <input type="text" name="contact_name" required>
        </div>

        <div class="form-group">
            <label>Telepon Kontak</label>
            <input type="tel" name="contact_phone" required>
        </div>

        <div class="form-group">
            <label>Nomor Polisi (opsional)</label>
            <input type="text" name="contact_vehicle" placeholder="B1234XYZ">
        </div>

        <div class="form-group">
            <label>Tanggal Mulai</label>
            <input type="datetime-local" name="scheduled_start" required>
        </div>

        <div class="form-group">
            <label>Tanggal Selesai</label>
            <input type="datetime-local" name="scheduled_end" required>
        </div>

        <div class="form-group">
            <label>Sumber</label>
            <select name="source">
                <option value="admin">Admin</option>
                <option value="telepon">Telepon</option>
                <option value="whatsapp">WhatsApp</option>
            </select>
        </div>

        <div class="form-group">
            <label>Layanan</label>
            <div class="space-y-2">
                @foreach($services as $service)
                <label class="flex items-center gap-2">
                    <input type="checkbox" name="service_ids[]" value="{{ $service->id }}">
                    {{ $service->code }} - {{ $service->name }} (Rp {{ number_format($service->default_price, 0, ',', '.') }})
                </label>
                @endforeach
            </div>
        </div>

        <div class="form-group">
            <label>Keluhan</label>
            <textarea name="complaint_note" rows="3"></textarea>
        </div>

        <div class="form-group col-span-2 flex items-end">
            <button type="submit" class="btn primary">Simpan Booking</button>
            <a href="{{ route('bookings.index') }}" class="btn ml-2">Batal</a>
        </div>
    </form>
</x-layout>