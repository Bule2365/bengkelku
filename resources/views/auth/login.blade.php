<x-layout title="Masuk">
    <div class="card w-full max-w-md mx-auto">
        <h2 class="text-xl font-bold mb-4">Masuk ke Sistem</h2>
        <form method="POST" action="{{ route('login.post') }}" class="space-y-2">
            @csrf
            <div class="form-group">
                <label>Username atau Email</label>
                <input type="text" name="login" value="{{ old('login') }}" required autofocus>
            </div>
            <div class="form-group">
                <label>Kata Sandi</label>
                <input type="password" name="password" required>
            </div>
            <div class="form-group flex items-center gap-2">
                <input type="checkbox" name="remember" id="remember">
                <label for="remember" class="text-sm">Ingat saya</label>
            </div>
            <button type="submit" class="btn primary w-full">Masuk</button>
        </form>
        <p class="text-sm text-center text-gray-600 mt-4">
            Belum punya akun? Hubungi Owner untuk membuat akun.
        </p>
    </div>
</x-layout>
