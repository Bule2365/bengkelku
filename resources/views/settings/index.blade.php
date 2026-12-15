<x-layout title="Pengaturan Bengkel">
    <h2 class="text-xl font-bold mb-4">Pengaturan Bengkel</h2>
    
    <form method="POST" action="{{ route('settings.update') }}" class="grid grid-2">
        @csrf
        @foreach($settings as $setting)
        <div class="form-group">
            <label>{{ $setting->key }}</label>
            <input type="text" name="settings[{{ $setting->key }}]" value="{{ is_bool($setting->value) ? ($setting->value ? '1' : '0') : $setting->value }}">
            <p class="text-xs text-gray-600 mt-1">{{ $setting->description ?? '' }}</p>
        </div>
        @endforeach
        <div class="form-group flex items-end">
            <button type="submit" class="btn primary">Simpan Pengaturan</button>
        </div>
    </form>
</x-layout>
