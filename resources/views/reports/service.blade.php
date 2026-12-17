<x-layout title="Laporan Servis">
    <h2 class="text-xl font-bold mb-4">Laporan Servis</h2>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Filter Periode</h3>
        <form method="GET" action="{{ route('reports.service') }}" class="grid grid-2 gap-4">
            <div class="form-group">
                <label>Dari Tanggal</label>
                <input type="date" name="from" value="{{ $from }}">
            </div>
            <div class="form-group">
                <label>Sampai Tanggal</label>
                <input type="date" name="to" value="{{ $to }}">
            </div>
            <div class="form-group flex items-end">
                <button type="submit" class="btn primary">Tampilkan</button>
            </div>
        </form>

        <p class="text-sm text-gray-600 mt-2">
            <strong>Definisi:</strong><br>
            • Jumlah WO per status dalam periode.<br>
            • Rata-rata waktu pengerjaan dari status_history (mulai in_progress → Completed).
        </p>
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">WO per Status</h3>
        <table>
            <thead>
                <tr>
                    <th>Status</th>
                    <th class="text-right">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @foreach($woByStatus as $item)
                <tr>
                    <td>{{ __($item->status) }}</td>
                    <td class="text-right">{{ $item->total }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @if(count($woByStatus) === 0)
        <p class="text-sm text-gray-600">Tidak ada WO dalam periode ini.</p>
        @endif
    </div>

    <div class="card mb-4">
        <h3 class="font-semibold mb-2">Rata-rata Waktu Penyelesaian</h3>
        <div class="text-3xl font-bold">
            @if($avgCompletion && $avgCompletion->avg_hours)
                {{ number_format((float) $avgCompletion->avg_hours, 1) }} jam
            @else
                - jam
            @endif
        </div>
        <p class="text-sm text-gray-600">Dari in_progress → Completed (status_history)</p>
    </div>
</x-layout>
