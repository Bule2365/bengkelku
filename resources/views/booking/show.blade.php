<x-layout title="Detail Booking">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-xl font-bold">Detail Booking</h2>
            <div class="badge {{ $booking->status === 'pending' ? 'bg-yellow-100' : ($booking->status === 'confirmed' ? 'bg-blue-100' : ($booking->status === 'cancelled' || $booking->status === 'no_show') ? 'bg-red-100' : 'bg-green-100')) }}">
                {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
            </div>
        </div>
        <a href="{{ route('bookings.index') }}" class="btn">Kembali</a>
    </div>

    <div class="grid grid-2 gap-4">
        <div class="card">
            <h3 class="font-bold mb-2">Informasi Booking</h3>
            <table>
                <tr><th>No. Booking</th><td>{{ $booking->booking_no }}</td></tr>
                <tr><th>Tanggal</th><td>{{ \Carbon\Carbon::parse($booking->scheduled_start)->format('d M Y H:i') }} - {{ \Carbon\Carbon::parse($booking->scheduled_end)->format('H:i') }}</td></tr>
                <tr><th>Nama Kontak</th><td>{{ $booking->contact_name }}</td></tr>
                <tr><th>Telepon</th><td>{{ $booking->contact_phone }}</td></tr>
                <tr><th>Nomor Polisi</th><td>{{ $booking->contact_vehicle ?? '-' }}</td></tr>
                <tr><th>Status</th><td>{{ ucfirst(str_replace('_', ' ', $booking->status)) }}</td></tr>
                <tr><th>Sumber</th><td>{{ ucfirst($booking->source) }}</td></tr>
                <tr><th>Keluhan</th><td>{{ $booking->complaint_note ?? '-' }}</td></tr>
            </table>
        </div>

        <div class="card">
            <h3 class="font-bold mb-2">Layanan</h3>
            <table>
                <thead>
                    <tr><th>Kode</th><th>Nama</th><th>Harga</th></tr>
                </thead>
                <tbody>
                    @foreach($services as $svc)
                    <tr>
                        <td>{{ $svc->code }}</td>
                        <td>{{ $svc->name }}</td>
                        <td>Rp {{ number_format($svc->default_price, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @can('booking.update')
    <div class="card mt-4">
        <h3 class="font-bold mb-2">Ubah Jadwal / Status</h3>
        <form method="POST" action="{{ route('bookings.update', $booking->id) }}" class="grid grid-2 gap-4">
            @csrf
            @method('PATCH')

            <div class="form-group">
                <label>Tanggal Mulai</label>
                <input type="datetime-local" name="scheduled_start" value="{{ \Carbon\Carbon::parse($booking->scheduled_start)->format('Y-m-d\H:i') }}">
            </div>

            <div class="form-group">
                <label>Tanggal Selesai</label>
                <input type="datetime-local" name="scheduled_end" value="{{ \Carbon\Carbon::parse($booking->scheduled_end)->format('Y-m-d\H:i') }}">
            </div>

            <div class="form-group">
                <label>Nama Kontak</label>
                <input type="text" name="contact_name" value="{{ $booking->contact_name }}">
            </div>

            <div class="form-group">
                <label>Telepon</label>
                <input type="tel" name="contact_phone" value="{{ $booking->contact_phone }}">
            </div>

            <div class="form-group">
                <label>Nomor Polisi</label>
                <input type="text" name="contact_vehicle" value="{{ $booking->contact_vehicle ?? '' }}">
            </div>

            <div class="form-group">
                <label>Keluhan</label>
                <textarea name="complaint_note" rows="3">{{ $booking->complaint_note ?? '' }}</textarea>
            </div>

            <div class="form-group col-span-2 flex items-end gap-2">
                <button type="submit" class="btn primary">Simpan Perubahan</button>
                @if($booking->status === 'pending')
                    <form method="POST" action="{{ route('bookings.transition', $booking->id) }}" style="display:inline">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="to_status" value="cancelled">
                        <input type="hidden" name="reason" value="Dibatalkan dari halaman detail">
                        <button type="submit" class="btn danger small" onclick="return confirm('Batalkan booking ini?')">Batalkan</button>
                    </form>
                @endif
                <a href="{{ route('bookings.show', $booking->id) }}" class="btn">Batal</a>
            </div>
        </form>
    </div>
    @endcan

    <div class="card mt-4">
        <h3 class="font-bold mb-2">Riwayat Status</h3>
        <table>
            <thead>
                <tr><th>Waktu</th><th>Dari</th><th>Ke</th><th>Alasan</th></tr>
            </thead>
            <tbody>
                @foreach($history as $h)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($h->changed_at)->format('d M Y H:i') }}</td>
                    <td>{{ $h->from_status ?? '(baru)' }}</td>
                    <td>{{ $h->to_status }}</td>
                    <td>{{ $h->reason ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card mt-4">
        <h3 class="font-bold mb-2">Transisi Status</h3>
        <form method="POST" action="{{ route('bookings.transition', $booking->id) }}" class="grid grid-2 gap-4">
            @csrf
            @method('PATCH')

            <div class="form-group">
                <label>Status Tujuan</label>
                <select name="to_status">
                    @if($booking->status === 'pending')
                        <option value="confirmed">Konfirmasi</option>
                        <option value="cancelled">Batalkan</option>
                    @elseif($booking->status === 'confirmed')
                        <option value="rescheduled">Jadwal Ulang</option>
                        <option value="checked_in">Check-in</option>
                        <option value="cancelled">Batalkan</option>
                        <option value="no_show">No-show</option>
                    @elseif($booking->status === 'rescheduled')
                        <option value="confirmed">Konfirmasi</option>
                        <option value="cancelled">Batalkan</option>
                    @endif
                </select>
            </div>

            <div class="form-group">
                <label>Alasan (wajib untuk pembatalan)</label>
                <input type="text" name="reason" placeholder="Masukkan alasan">
            </div>

            <div class="form-group col-span-2 flex items-end">
                <button type="submit" class="btn primary">Ubah Status</button>
            </div>
        </form>
    </div>
</x-layout>