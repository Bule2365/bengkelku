<x-layout title="Beranda">
    <h2 class="text-xl font-bold mb-4">Selamat Datang, {{ auth()->user()->full_name }}</h2>
    <div class="grid grid-2">
        <div class="card">
            <h3 class="font-semibold mb-2">Aksi Cepat</h3>
            <div class="space-y-2">
                @can('service_catalog.view')
                    <a href="{{ route('services.index') }}" class="btn w-full text-left">Katalog Layanan</a>
                @endcan
                @can('account.view')
                    <a href="{{ route('users.index') }}" class="btn w-full text-left">Kelola Pengguna</a>
                @endcan
                @can('audit_log.view')
                    <a href="{{ route('audit-logs.index') }}" class="btn w-full text-left">Audit Log</a>
                @endcan
                @can('stock_adjustment.view')
                    <a href="{{ route('approval-requests.index') }}" class="btn w-full text-left">Permintaan Persetujuan</a>
                @endcan
                <a href="{{ route('password.change') }}" class="btn w-full text-left">Ubah Kata Sandi</a>
            </div>
        </div>
        <div class="card">
            <h3 class="font-semibold mb-2">Informasi Akun</h3>
            <p><strong>Username:</strong> {{ auth()->user()->username }}</p>
            <p><strong>Email:</strong> {{ auth()->user()->email }}</p>
            <p><strong>Cabang:</strong> {{ auth()->user()->branch_id }}</p>
            <p><strong>Peran:</strong> {{ auth()->user()->roles->pluck('code')->join(', ') }}</p>
        </div>
    </div>
</x-layout>
