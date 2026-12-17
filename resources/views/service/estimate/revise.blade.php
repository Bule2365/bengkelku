<x-layout title="Revisi Estimasi WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Revisi Estimasi v{{ $estimate->version + 1 }}</h2>

    <p class="text-sm text-gray-600 mb-4">
        <strong>WO:</strong> {{ $workOrder->wo_no }} |
        <strong>Estimasi Saat Ini:</strong> v{{ $estimate->version }} ({{ ucfirst(str_replace('_', ' ', $estimate->status)) }})
    </p>

    <p class="text-sm text-gray-600 mb-4">Revisi akan menyalin semua item dari versi sebelumnya (kumulatif). Item tambahan baru akan ditandai sebagai tambahan.</p>

    <form method="POST" action="{{ route('service.estimate.revise', [$workOrder, $estimate]) }}" class="grid grid-2">
        @csrf

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Item Estimasi Revisi</label>
            <div id="items-container">
                @php $itemIndex = 0; @endphp
                @foreach($previousEstimates as $prevEst)
                    @foreach($prevEst->items as $item)
                    <div class="item-row grid grid-2 gap-2 mb-2" style="background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;">
                        <input type="hidden" name="items[{{ $itemIndex }}][item_type]" value="{{ $item->item_type }}">
                        @if($item->service_id)
                            <input type="hidden" name="items[{{ $itemIndex }}][service_id]" value="{{ $item->service_id }}">
                        @endif
                        @if($item->sparepart_id)
                            <input type="hidden" name="items[{{ $itemIndex }}][sparepart_id]" value="{{ $item->sparepart_id }}">
                        @endif
                        <div>
                            <label class="text-sm font-semibold block mb-1">Deskripsi</label>
                            <input type="text" name="items[{{ $itemIndex }}][description]" value="{{ $item->description }}" required class="w-full">
                        </div>
                        <div>
                            <label class="text-sm font-semibold block mb-1">Qty</label>
                            <input type="number" name="items[{{ $itemIndex }}][qty]" value="{{ $item->qty }}" required min="0.001" step="0.001" class="w-full">
                        </div>
                        <div>
                            <label class="text-sm font-semibold block mb-1">Harga Satuan</label>
                            <input type="number" name="items[{{ $itemIndex }}][unit_price]" value="{{ $item->unit_price }}" required min="0" class="w-full">
                        </div>
                        <div style="align-self:end;">
                            <button type="button" onclick="removeItem(this)" class="btn danger small">Hapus</button>
                        </div>
                    </div>
                    @php $itemIndex++; @endphp
                    @endforeach
                @endforeach
            </div>
            <button type="button" onclick="addItem()" class="btn small mt-2">+ Tambah Item Baru</button>
            <p class="text-xs text-gray-500 mt-1">Item baru yang ditambahkan akan ditandai sebagai pekerjaan tambahan (is_additional).</p>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Revisi (Draft)</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>

    <script>
        let itemIndex = {{ $itemIndex }};
        function addItem() {
            const container = document.getElementById('items-container');
            const row = document.createElement('div');
            row.className = 'item-row grid grid-2 gap-2 mb-2';
            row.style = 'background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;';
            row.innerHTML = `
                <div>
                    <label class="text-sm font-semibold block mb-1">Tipe Item</label>
                    <select name="items[${itemIndex}][item_type]" class="w-full">
                        <option value="jasa">Jasa</option>
                        <option value="barang">Sparepart</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Referensi</label>
                    <select name="items[${itemIndex}][service_id]" class="w-full">
                        <option value="">-- Pilih Jasa --</option>
                        @foreach($services as $svc)
                            <option value="{{ $svc->id }}">{{ $svc->name }}</option>
                        @endforeach
                    </select>
                    <select name="items[${itemIndex}][sparepart_id]" class="w-full" style="display:none;">
                        <option value="">-- Pilih Sparepart --</option>
                        @foreach($spareparts as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->sku }} - {{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Deskripsi</label>
                    <input type="text" name="items[${itemIndex}][description]" required class="w-full">
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Qty</label>
                    <input type="number" name="items[${itemIndex}][qty]" required min="0.001" step="0.001" class="w-full">
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Harga Satuan</label>
                    <input type="number" name="items[${itemIndex}][unit_price]" required min="0" class="w-full">
                </div>
                <div style="align-self:end;">
                    <button type="button" onclick="removeItem(this)" class="btn danger small">Hapus</button>
                </div>
            `;
            container.appendChild(row);
            itemIndex++;
        }
        function removeItem(btn) {
            btn.closest('.item-row').remove();
        }
    </script>
</x-layout>
