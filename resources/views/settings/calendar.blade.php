<x-layout title="Kalender Bisnis">
    <h2 class="text-xl font-bold mb-4">Kalender Bisnis &amp; Jam Buka</h2>

    <form method="POST" action="{{ route('settings.calendar.update') }}" class="grid grid-2">
        @csrf

        <div class="form-group">
            <label>Tanggal</label>
            <input type="date" name="date" required>
        </div>

        <div class="form-group">
            <label>Tutup seluruh hari</label>
            <select name="is_closed">
                <option value="0">Tidak (buka)</option>
                <option value="1">Ya (tutup)</option>
            </select>
        </div>

        <div class="form-group">
            <label>Jam Buka</label>
            <input type="time" name="open_time">
        </div>

        <div class="form-group">
            <label>Jam Tutup</label>
            <input type="time" name="close_time">
        </div>

        <div class="form-group">
            <label>Catatan</label>
            <input type="text" name="note" placeholder="Contoh: Hari libur nasional">
        </div>

        <div class="form-group flex items-end">
            <button type="submit" class="btn primary">Simpan</button>
        </div>
    </form>

    <div class="card mt-4">
        <h3 class="font-bold mb-2">Jadwal Libur / Jam Khusus</h3>
        <table>
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th>Buka</th>
                    <th>Tutup</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($calendar as $item)
                <tr>
                    <td>{{ $item->date }}</td>
                    <td>{{ $item->is_closed ? 'Tutup' : 'Buka' }}</td>
                    <td>{{ $item->open_time ?? '-' }}</td>
                    <td>{{ $item->close_time ?? '-' }}</td>
                    <td>{{ $item->note ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layout>
