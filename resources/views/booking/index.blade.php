<x-layout title="Daftar Booking">
    <div class="flex justify-between items-end mb-4">
        <div>
            <h2 class="text-xl font-bold">Daftar Booking</h2>
            @can('booking.create')
                <a href="{{ route('bookings.create') }}" class="btn primary">Buat Booking</a>
            @endcan
        </div>
        <form method="GET" action="{{ route('bookings.index') }}" class="grid grid-2 gap-2">
            <input type="text" name="search" value="{{ $search ?? '' }}" placeholder="Cari nomor booking, nama, telepon..." class="w-full">
            <select name="status" class="w-full">
                <option value="">Semua status</option>
                <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Menunggu Konfirmasi</option>
                <option value="confirmed" {{ $status === 'confirmed' ? 'selected' : '' }}>Terkonfirmasi</option>
                <option value="checked_in" {{ $status === 'checked_in' ? 'selected' : '' }}>Sudah Datang</option>
                <option value="cancelled" {{ $status === 'cancelled' ? 'selected' : '' }}>Dibatalkan</option>
                <option value="no_show" {{ $status === 'no_show' ? 'selected' : '' }}>Tidak Datang</option>
            </select>
            <button type="submit" class="btn primary">Filter</button>
        </form>
    </div>

    <table>
        <thead>
            <tr>
                <th>No. Booking</th>
                <th>Tanggal</th>
                <th>Nama</th>
                <th>Telepon</th>
                <th>Status</th>
                <th>Sumber</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($bookings as $booking)
            <tr>
                <td>{{ $booking->booking_no }}</td>
                <td>{{ \Carbon\Carbon::parse($booking->scheduled_start)->format('d M Y H:i') }}</td>
                <td>{{ $booking->contact_name }}</td>
                <td>{{ $booking->contact_phone }}</td>
                <td>
                    <span class="badge {{ $booking->status === 'pending' ? 'bg-yellow-100' : ($booking->status === 'confirmed' ? 'bg-blue-100' : ($booking->status === 'cancelled' || $booking->status === 'no_show') ? 'bg-red-100' : 'bg-green-100')) }}">
                        {{ ucfirst(str_replace('_', ' ', $booking->status)) }}
                    </span>
                </td>
                <td>{{ ucfirst($booking->source) }}</td>
                <td>
                    <a href="{{ route('bookings.show', $booking->id) }}" class="btn small">Detail</a>
                    @if($booking->status === 'pending')
                        <form method="POST" action="{{ route('bookings.transition', $booking->id) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="to_status" value="cancelled">
                            <input type="hidden" name="reason" value="Dibatalkan oleh admin">
                            <button type="submit" class="btn danger small" onclick="return confirm('Batalkan booking ini?')">Batalkan</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    @if($bookings->isEmpty())
        <p class="text-gray-600 mt-2">Belum ada booking.</p>
    @endif

    {{ $bookings->links() }}
</x-layout>