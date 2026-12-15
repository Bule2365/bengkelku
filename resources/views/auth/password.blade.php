<x-layout title="Ubah Kata Sandi">
    <div class="card w-full max-w-md mx-auto">
        <h2 class="text-xl font-bold mb-4">Ubah Kata Sandi</h2>
        <form method="POST" action="{{ route('password.change.post') }}" class="space-y-2">
            @csrf
            <div class="form-group">
                <label>Kata Sandi Saat Ini</label>
                <input type="password" name="current_password" required>
            </div>
            <div class="form-group">
                <label>Kata Sandi Baru</label>
                <input type="password" name="password" required minlength="8">
            </div>
            <div class="form-group">
                <label>Konfirmasi Kata Sandi Baru</label>
                <input type="password" name="password_confirmation" required minlength="8">
            </div>
            <button type="submit" class="btn primary w-full">Ubah Kata Sandi</button>
        </form>
    </div>
</x-layout>
