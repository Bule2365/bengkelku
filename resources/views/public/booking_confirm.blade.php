<x-layout title="Booking Diterima">
    <h2 class="text-xl font-bold mb-4">Booking Diterima</h2>

    <div class="card">
        <h3 class="font-bold mb-2">Nomor Booking: {{ $booking->booking_no }}</h3>
        <table>
            <tr><th>Status</th><td><span class="badge bg-yellow-100">Menunggu Konfirmasi</span></td></tr>
            <tr><th>Tanggal</th><td>{{ \Carbon\Carbon::parse($booking->scheduled_start)->format('d M Y H:i') }}</td></tr>
            <tr><th>Nama</th><td>{{ $booking->contact_name }}</td></tr>
            <tr><th>Telepon</th><td>{{ $booking->contact_phone }}</td></tr>
            <tr><th>Nomor Polisi</th><td>{{ $booking->contact_vehicle ?? '-' }}</td></tr>
        </table>

        <p class="mt-2 text-sm text-gray-600">Booking Anda telah diterima dan menunggu konfirmasi dari admin. Kami akan menghubungi Anda lewat WhatsApp atau telepon.</p>

        @if($booking->contact_phone)
        <div class="mt-3">
            <a href="https://wa.me/{{ ltrim($booking->contact_phone, '+') }}?text=Halo,%20saya%20ingin%20konfirmasi%20booking%20{{ $booking->booking_no }}" class="btn primary" target="_blank">Konfirmasi lewat WhatsApp</a>
        </div>
        @endif
    </div>
</x-layout>