<x-layout title="Komplain / Rework">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Komplain
        @can('work_order.create')
            <a href="{{ route('service.complaint.create', 0) }}" class="btn primary small">Tambah Komplain</a>
        @endcan
    </h2>

    @if($complaints->isEmpty())
        <p class="text-gray-600">Belum ada komplain.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>WO Asal</th>
                <th>Pelanggan</th>
                <th>Deskripsi</th>
                <th>Status</th>
                <th>Tanggal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($complaints as $c)
            <tr>
                <td>{{ $c->workOrder->wo_no ?? '-' }}</td>
                <td>{{ $c->customer->name ?? '-' }}</td>
                <td>{{ $c->description }}</td>
                <td>
                    <span class="badge {{ $c->status === 'resolved' ? 'bg-green-100' : 'bg-yellow-100' }}">
                        {{ ucfirst($c->status) }}
                    </span>
                </td>
                <td>{{ $c->created_at }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
