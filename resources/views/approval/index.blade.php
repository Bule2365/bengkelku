<x-layout title="Permintaan Persetujuan">
    <h2 class="text-xl font-bold mb-4">Permintaan Persetujuan Owner</h2>
    
    @if(count($requests) === 0)
        <div class="card">
            <p class="text-gray-600">Tidak ada permintaan persetujuan pending.</p>
        </div>
    @else
    <table>
        <thead>
            <tr>
                <th>Tipe</th>
                <th>Entitas</th>
                <th>Alasan</th>
                <th>Diajukan Oleh</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($requests as $req)
            <tr>
                <td>{{ $req->request_type }}</td>
                <td>{{ $req->entity_type }} {{ $req->entity_id }}</td>
                <td>{{ $req->reason }}</td>
                <td>{{ $req->requested_by ?? '-' }}</td>
                <td>{{ $req->created_at }}</td>
                <td>
                    <form method="POST" action="{{ route('approval-requests.decide', $req->id) }}" style="display:inline">
                        @csrf
                        <input type="hidden" name="decision" value="approved">
                        <input type="hidden" name="decision_note" value="Disetujui">
                        <button type="submit" class="btn small btn-primary" onclick="return confirm('Setujui permintaan ini?')">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('approval-requests.decide', $req->id) }}" style="display:inline; margin-left: 0.5rem">
                        @csrf
                        <input type="hidden" name="decision" value="rejected">
                        <input type="hidden" name="decision_note" value="Ditolak">
                        <button type="submit" class="btn small btn-danger" onclick="return confirm('Tolak permintaan ini?')">Tolak</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</x-layout>
