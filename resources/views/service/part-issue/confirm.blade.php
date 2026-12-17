<x-layout title="Konfirmasi Pemakaian Sparepart (Gudang)">
    <h2 class="text-xl font-bold mb-4">Konfirmasi Pemakaian Sparepart</h2>

    @if($issues->isEmpty())
        <p class="text-gray-600">Tidak ada permintaan pemakaian sparepart yang menunggu konfirmasi.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>WO</th>
                <th>Sparepart</th>
                <th>Qty Diminta</th>
                <th>Diminta Oleh</th>
                <th>Tanggal</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($issues as $issue)
            <tr>
                <td>{{ $issue->workOrderItem->workOrder->wo_no ?? '-' }}</td>
                <td>{{ $issue->sparepart->sku ?? '-' }} - {{ $issue->sparepart->name ?? '-' }}</td>
                <td>{{ number_format($issue->qty, 3, ',', '.') }}</td>
                <td>{{ $issue->requestedBy->name ?? '-' }}</td>
                <td>{{ $issue->created_at }}</td>
                <td>
                    <form method="POST" action="{{ route('service.part-issue.confirm', $issue) }}" style="display:inline-block; margin-right: 0.5rem;">
                        @csrf
                        <input type="hidden" name="confirm" value="1">
                        <button type="submit" class="btn small btn-primary" onclick="return confirm('Konfirmasi pemakaian sparepart ini?')">Setujui</button>
                    </form>
                    <form method="POST" action="{{ route('service.part-issue.confirm', $issue) }}" style="display:inline-block;">
                        @csrf
                        <input type="hidden" name="confirm" value="0">
                        <input type="text" name="reject_reason" placeholder="Alasan tolak" required style="padding:0.25rem;margin-right:0.25rem;">
                        <button type="submit" class="btn small btn-danger">Tolak</button>
                    </form>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
