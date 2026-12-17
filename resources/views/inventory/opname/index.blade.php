<x-layout title="Stock Opname">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Stock Opname
        <a href="{{ route('inventory.opname.create') }}" class="btn primary small">Opname Baru</a>
    </h2>

    @if($opnames->isEmpty())
        <p class="text-gray-600">Belum ada stock opname.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>No. Opname</th>
                <th>Tanggal</th>
                <th>Status</th>
                <th>Dihitung Oleh</th>
                <th>Diposting Oleh</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($opnames as $o)
            <tr>
                <td>{{ $o->opname_no }}</td>
                <td>{{ $o->created_at }}</td>
                <td>
                    <span class="badge {{ $o->status === 'posted' ? 'bg-green-100' : 'bg-yellow-100' }}">
                        {{ $o->status }}
                    </span>
                </td>
                <td>{{ $o->counted_by ?? '-' }}</td>
                <td>{{ $o->posted_by ?? '-' }}</td>
                <td>
                    <a href="{{ route('inventory.opname.show', $o) }}" class="btn small">Detail</a>
                    @if($o->status === 'draft' || $o->status === 'counting')
                        <form method="POST" action="{{ route('inventory.opname.cancel', $o) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn danger small" onclick="return confirm('Batalkan opname ini?')">Batalkan</button>
                        </form>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @endif
</x-layout>
