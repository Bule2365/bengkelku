<x-layout title="Pengelolaan Pengguna">
    <h2 class="text-xl font-bold mb-4">Kelola Pengguna</h2>
    
    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Buat Pengguna Baru</h3>
        <form method="POST" action="{{ route('users.store') }}" class="grid grid-2">
            @csrf
            <div class="form-group">
                <label>Cabang</label>
                <input type="text" name="branch_id" value="{{ old('branch_id', '00000000-0000-0000-0000-000000000001') }}" readonly>
            </div>
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" value="{{ old('username') }}" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" required minlength="8">
            </div>
            <div class="form-group">
                <label>Peran</label>
                <select name="roles[]" multiple>
                    @foreach($roles as $role)
                        <option value="{{ $role->code }}">{{ $role->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="form-group flex items-end">
                <button type="submit" class="btn primary">Buat Pengguna</button>
            </div>
        </form>
    </div>

    <div class="card">
        <h3 class="font-semibold mb-2">Daftar Pengguna</h3>
        <table>
            <thead>
                <tr>
                    <th>Username</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Peran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($users as $user)
                <tr>
                    <td>{{ $user->username }}</td>
                    <td>{{ $user->full_name }}</td>
                    <td>{{ $user->email }}</td>
                    <td>{{ $user->roles->pluck('code')->join(', ') }}</td>
                    <td>
                        <span class="badge {{ $user->is_active ? 'bg-green-100' : 'bg-red-100' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </td>
                    <td>
                        <button class="btn small" onclick="document.getElementById('reset-{{ $user->id }}').submit()">Reset Sandi</button>
                        <form id="reset-{{ $user->id }}" action="{{ route('users.reset-password', $user) }}" method="POST" class="hidden">
                            @csrf
                            <input type="password" name="password" value="password123" style="display:none">
                        </form>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layout>
