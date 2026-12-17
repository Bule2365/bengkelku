<x-layout title="Daftar Work Order">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Work Order
        @can('work_order.create')
            <a href="{{ route('service.checkin.create') }}" class="btn primary small">Check-in Baru</a>
        @endcan
        @can('work_order.update')
            <a href="{{ route('service.work-orders.assign.create', 0) }}" class="btn small btn-primary" style="display:none;" id="assign-btn">Tugaskan Mekanik</a>
        @endcan
    </h2>

    <div class="grid grid-2 gap-2 mb-4">
        <div class="form-group">
            <label>Filter Status</label>
            <select name="status" id="status-filter" class="w-full">
                <option value="">-- Semua Status --</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" {{ $statusFilter === $status ? 'selected' : '' }}>
                        {{ ucfirst(str_replace('_', ' ', $status)) }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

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
                <th>Mekanik</th>
                <th>Dibuat</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($workOrders as $wo)
            <tr>
                <td>{{ $wo->wo_no }}</td>
                <td>{{ $wo->customer->name ?? '-' }}</td>
                <td>{{ $wo->vehicle->plate_number ?? '-' }} {{ $wo->vehicle->brand ?? '' }}</td>
                <td>
                    <span class="badge {{ $wo->status === 'completed' ? 'bg-green-100' : ($wo->status === 'in_progress' ? 'bg-blue-100' : ($wo->status === 'draft' ? 'bg-gray-100' : 'bg-yellow-100')) }}">
                        {{ ucfirst(str_replace('_', ' ', $wo->status)) }}
                    </span>
                </td>
                <td>
                    @foreach($wo->mechanics as $m)
                        <span class="badge bg-gray-100">{{ $m->name }}</span><br>
                    @endforeach
                    - 
                </td>
                <td>{{ $wo->created_at }}</td>
                <td>
                    <a href="{{ route('service.work-orders.show', $wo) }}" class="btn small">Detail</a>
                    @can('work_order.update')
                        @if($wo->status === 'draft')
                            <a href="{{ route('service.estimate.create', $wo) }}" class="btn small btn-primary">Buat Estimasi</a>
                        @elseif($wo->status === 'approved' || $wo->status === 'waiting_for_parts')
                            <form method="POST" action="{{ route('service.work-orders.progress.start', $wo) }}" style="display:inline">
                                @csrf
                                <button type="submit" class="btn small btn-primary">Mulai Kerja</button>
                            </form>
                        @endif
                        @if($wo->status === 'waiting_for_parts')
                            <form method="POST" action="{{ route('service.work-orders.resume', $wo) }}" style="display:inline; margin-left: 0.25rem">
                                @csrf
                                <button type="submit" class="btn small btn-primary">Lanjutkan</button>
                            </form>
                        @endif
                        @if(in_array($wo->status, ['draft', 'awaiting_approval', 'approved', 'waiting_for_parts', 'in_progress', 'invoiced']))
                            <a href="{{ route('service.work-orders.cancel.create', $wo) }}" class="btn small btn-danger">Batalkan</a>
                        @endif
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
