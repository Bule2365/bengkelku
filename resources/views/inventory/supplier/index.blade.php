<x-layout title="Daftar Supplier">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Daftar Supplier
        @can('supplier.create')
            <a href="{{ route('inventory.supplier.create') }}" class="btn primary small">Tambah Supplier</a>
        @endcan
    </h2>

    @if($suppliers->isEmpty())
        <p class="text-gray-600">Belum ada supplier.</p>
    @else
    <table>
        <thead>
            <tr>
                <th>Nama</th>
                <th>Kontak</th>
                <th>Telepon</th>
                <th>Alamat</th>
                <th>Catatan</th>
                <th>Aktif</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            @foreach($suppliers as $s)
            <tr>
                <td>{{ $s->name }}</td>
                <td>{{ $s->contact_name ?? '-' }}</td>
                <td>{{ $s->phone ?? '-' }}</td>
                <td>{{ $s->address ?? '-' }}</td>
                <td>{{ $s->note ?? '-' }}</td>
                <td>
                    <span class="badge {{ $s->is_active ? 'bg-green-100' : 'bg-red-100' }}">
                        {{ $s->is_active ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </td>
                <td>
                    @can('supplier.delete')
                        <form method="POST" action="{{ route('inventory.supplier.deactivate', $s->id) }}" style="display:inline">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn danger small" onclick="return confirm('Nonaktifkan supplier ini?')">Nonaktifkan</button>
                        </form>
                    @endcan
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</x-layout>
