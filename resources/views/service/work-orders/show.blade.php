<x-layout title="Detail WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4 flex items-center gap-2">
        Detail WO {{ $workOrder->wo_no }}
        <span class="badge {{ $workOrder->status === 'approved' ? 'bg-blue-100' : ($workOrder->status === 'draft' ? 'bg-gray-100' : 'bg-yellow-100') }}">
            {{ ucfirst(str_replace('_', ' ', $workOrder->status)) }}
        </span>
    </h2>

    <div class="grid grid-2 gap-4 mb-4">
        <div class="card">
            <h3 class="text-lg font-bold mb-2">Informasi WO</h3>
            <p><strong>No. WO:</strong> {{ $workOrder->wo_no }}</p>
            <p><strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>
            <p><strong>Kendaraan:</strong> {{ $workOrder->vehicle->plate_number ?? '-' }} - {{ $workOrder->vehicle->brand ?? '-' }} {{ $workOrder->vehicle->model ?? '-' }}</p>
            <p><strong>Keluhan:</strong> {{ $workOrder->intake->complaint_note ?? '-' }}</p>
            <p><strong>KM Saat Check-in:</strong> {{ $workOrder->intake->odometer ?? '-' }}</p>
            <p><strong>Dibuat:</strong> {{ $workOrder->created_at }}</p>
        </div>

        <div class="card">
            <h3 class="text-lg font-bold mb-2">Aksi Status</h3>
            @foreach($allowedTransitions as $transition)
                <form method="POST" action="{{ route('service.work-orders.transition', $workOrder) }}" style="display:inline-block; margin-right: 0.5rem; margin-bottom: 0.5rem;">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="to_status" value="{{ $transition['to_status'] }}">
                    @if($transition['requires_reason'])
                        <input type="text" name="reason" placeholder="Alasan" required style="padding:0.25rem;margin-right:0.25rem;">
                    @endif
                    <button type="submit" class="btn small btn-primary">{{ ucfirst(str_replace('_', ' ', $transition['to_status'])) }}</button>
                </form>
            @endforeach
            <p class="text-xs text-gray-500 mt-2">Tombol hanya menampilkan transisi yang sah untuk peran Anda.</p>
        </div>
    </div>

    <div class="grid grid-2 gap-4">
        <div class="card" style="grid-column: 1 / -1;">
            <h3 class="text-lg font-bold mb-2">Pekerjaan &amp; Sparepart (Item WO)</h3>
            @if($items->isEmpty())
                <p class="text-gray-600">Belum ada item pekerjaan. Buat estimasi terlebih dahulu.</p>
            @else
            <table>
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Tipe</th>
                        <th>Qty</th>
                        <th>Harga Satuan</th>
                        <th>Total</th>
                        <th>Selesai</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                    <tr>
                        <td>{{ $item->description }}</td>
                        <td>{{ $item->item_type }}</td>
                        <td>{{ number_format($item->qty, 3, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->unit_price, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($item->line_total, 0, ',', '.') }}</td>
                        <td>
                            <input type="checkbox" {{ $item->is_done ? 'checked' : '' }} disabled>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>

        <div class="card">
            <h3 class="text-lg font-bold mb-2">Mekanik yang Ditugaskan</h3>
            @if($mechanics->isEmpty())
                <p class="text-gray-600">Belum ada mekanik yang ditugaskan.</p>
            @else
            <ul class="list-disc list-inside">
                @foreach($mechanics as $m)
                    <li>{{ $m->name }}</li>
                @endforeach
            </ul>
            @endif
            @can('work_order.update')
                <form method="POST" action="{{ route('service.work-orders.assign', $workOrder) }}" class="mt-2">
                    @csrf
                    @method('PATCH')
                    <label>Mekanik:</label>
                    <select name="mechanic_ids[]" multiple class="w-full" style="height:auto;">
                        @php
                            $mechanicsAll = \App\Modules\Service\Models\Mechanic::where('branch_id', auth()->user()->branch_id)->where('is_active', true)->get();
                        @endphp
                        @foreach($mechanicsAll as $m)
                            <option value="{{ $m->id }}" {{ in_array($m->id, $mechanics->pluck('id')->toArray()) ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn small btn-primary mt-1">Simpan</button>
                </form>
            @endcan
        </div>

        @if($inspection)
        <div class="card" style="grid-column: 1 / -1;">
            <h3 class="text-lg font-bold mb-2">Hasil Inspeksi</h3>
            <p><strong>Dikelola Oleh:</strong> {{ $inspection->inspector->name ?? '-' }}</p>
            <p><strong>Tanggal:</strong> {{ $inspection->inspected_at }}</p>
            @if($inspection->finding_note)
                <p><strong>Temuan:</strong> {{ $inspection->finding_note }}</p>
            @endif
            <table>
                <thead>
                    <tr>
                        <th>Item Periksa</th>
                        <th>Status</th>
                        <th>Catatan</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($inspection->checklist as $c)
                    <tr>
                        <td>{{ $c['item'] }}</td>
                        <td>{{ $c['status'] }}</td>
                        <td>{{ $c['note'] ?? '-' }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif

        @if($estimate)
        <div class="card" style="grid-column: 1 / -1;">
            <h3 class="text-lg font-bold mb-2">Estimasi v{{ $estimate->version }} - {{ ucfirst(str_replace('_', ' ', $estimate->status)) }}</h3>
            <p><strong>Total:</strong> Rp {{ number_format($estimate->total, 0, ',', '.') }}</p>
            @if($estimate->status === 'sent')
                <p class="text-sm text-gray-600">Estimasi telah dikirim pada {{ $estimate->sent_at }} via {{ $estimate->sent_channel }}.</p>
                <a href="{{ route('service.decision.create', [$workOrder, $estimate]) }}" class="btn primary small">Catat Keputusan Pelanggan</a>
            @elseif($estimate->status === 'draft')
                <a href="{{ route('service.estimate.items', $estimate) }}" class="btn primary small">Edit Item Estimasi</a>
                <a href="{{ route('service.estimate.send', [$workOrder, $estimate]) }}" class="btn btn-primary small">Kirim Estimasi</a>
            @elseif($estimate->status === 'approved')
                <p class="text-green-600">Estimasi telah disetujui pelanggan.</p>
                <a href="{{ route('service.estimate.revise', [$workOrder, $estimate]) }}" class="btn small btn-primary">Revisi Estimasi</a>
            @endif
        </div>
        @endif
    </div>

    <div class="mt-4 card">
        <h3 class="text-lg font-bold mb-2">Riwayat Status</h3>
        @if($statusHistories->isEmpty())
            <p class="text-gray-600">Belum ada riwayat status.</p>
        @else
        <table>
            <thead>
                <tr>
                    <th>Dari</th>
                    <th>Ke</th>
                    <th>Waktu</th>
                    <th>Oleh</th>
                    <th>Alasan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($statusHistories as $h)
                <tr>
                    <td>{{ $h->from_status ?? '(baru)' }}</td>
                    <td>{{ $h->to_status }}</td>
                    <td>{{ $h->changed_at }}</td>
                    <td>{{ $h->changed_by ?? '-' }}</td>
                    <td>{{ $h->reason ?? '-' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
        @endif
    </div>
</x-layout>
