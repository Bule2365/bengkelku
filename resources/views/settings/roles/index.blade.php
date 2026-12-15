<x-layout title="Kelola Peran">
    <h2 class="text-xl font-bold mb-4">Kelola Peran dan Izin</h2>
    
    <div class="card">
        <h3 class="font-semibold mb-2">Daftar Peran</h3>
        <table>
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama</th>
                    <th>Deskripsi</th>
                    <th>Izin</th>
                </tr>
            </thead>
            <tbody>
                @foreach($roles as $role)
                <tr>
                    <td>{{ $role->code }}</td>
                    <td>{{ $role->name }}</td>
                    <td>{{ $role->description ?? '-' }}</td>
                    <td>{{ $role->permissions->pluck('code')->join(', ') }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="card mt-4">
        <h3 class="font-semibold mb-2">Daftar Izin</h3>
        <table>
            <thead>
                <tr>
                    <th>Kode Izin</th>
                    <th>Deskripsi</th>
                    <th>Fase</th>
                </tr>
            </thead>
            <tbody>
                @foreach($permissions as $perm)
                <tr>
                    <td>{{ $perm->code }}</td>
                    <td>{{ $perm->description }}</td>
                    <td>{{ $perm->phase }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layout>
