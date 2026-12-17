<x-layout title="Daftar Work Order">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Work Order
        @can('work_order.create')
            <a href="{{ route('service.checkin.create') }}" class="btn primary small">Check-in Baru</a>
        @endcan
    </h2>

    @if($workOrders->isEmpty())
        <p class="text-gray-600">Belum ada work order.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>No. WO</th>
                <th>Pelanggan</th>
                <th>Kendaraan</th>
                <th>Status</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($workOrders as $wo)
            <tr>
                <td>{{ $wo->wo_no }}</td>
                <td>{{ $wo->customer->name ?? '-' }}</td>
                <td>{{ $wo->vehicle->plate_number ?? '-' }} {{ $wo->vehicle->brand ?? '' }} {{ $wo->vehicle->model ?? '' }}</td>
                <td>
                    <span class="badge {{ $wo->status === 'approved' ? 'bg-blue-100' : ($wo->status === 'draft' ? 'bg-gray-100' : 'bg-yellow-100') }}">
                        {{ ucfirst(str_replace('_', ' ', $wo->status)) }}
                    </span>
                </td>
                <td>{{ $wo->created_at }}</td>
                <td>
                    <a href="{{ route('service.work-orders.show', $wo) }}" class="btn small">Detail</a>
                    @can('work_order.update')
                        @if($wo->status === 'draft')
                            <a href="{{ route('service.estimate.create', $wo) }}" class="btn small btn-primary">Buat Estimasi</a>
                        @endif
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
