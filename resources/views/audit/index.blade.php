<x-layout title="Audit Log">
    <h2 class="text-xl font-bold mb-4">Audit Log</h2>
    
    <table>
        <thead>
            <tr>
                <th>Waktu</th>
                <th>Pelaku</th>
                <th>Aksi</th>
                <th>Entitas</th>
                <th>ID Entitas</th>
                <th>Alasan</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
            <tr>
                <td>{{ $log->occurred_at }}</td>
                <td>{{ $log->user_name ?? 'Sistem' }}</td>
                <td>{{ $log->action }}</td>
                <td>{{ $log->entity_type }}</td>
                <td>{{ $log->entity_id ?? '-' }}</td>
                <td>{{ $log->reason ?? '-' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{ $links }}
</x-layout>
