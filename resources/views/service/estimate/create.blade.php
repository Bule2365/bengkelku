<x-layout title="Buat Estimasi WO {{ $workOrder->wo_no }}">
    <h2 class="text-xl font-bold mb-4">Buat Estimasi</h2>

    <p class="text-sm text-gray-600 mb-4"><strong>WO:</strong> {{ $workOrder->wo_no }} | <strong>Pelanggan:</strong> {{ $workOrder->customer->name ?? '-' }}</p>

    <form method="POST" action="{{ route('service.estimate.store', $workOrder) }}" class="grid grid-2">
        @csrf

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Item Estimasi</label>
            <div id="items-container">
                @foreach($services as $index => $svc)
                <div class="item-row grid grid-2 gap-2 mb-2" style="background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;">
                    <input type="hidden" name="items[{{ $index }}][item_type]" value="jasa">
                    <input type="hidden" name="items[{{ index }}][service_id]" value="{{ $svc->id }}">
                    <div>
                        <label class="text-sm font-semibold block mb-1">Jasa</label>
                        <input type="text" name="items[{{ $index }}][description]" value="{{ $svc->name }}" readonly class="w-full bg-gray-100">
                    </div>
                    <div>
                        <label class="text-sm font-semibold block mb-1">Qty</label>
                        <input type="number" name="items[{{ $index }}][qty]" value="1" required min="0.001" step="0.001" class="w-full">
                    </div>
                    <div>
                        <label class="text-sm font-semibold block mb-1">Harga Satuan</label>
                        <input type="number" name="items[{{ $index }}][unit_price]" value="{{ $svc->default_price }}" required min="0" class="w-full">
                    </div>
                </div>
                @endforeach
            </div>
            <button type="button" onclick="addItem()" class="btn small mt-2">+ Tambah Item Sparepart/Jasa</button>
            <p class="text-xs text-gray-500 mt-1">Harga akan disalin dari katalog saat item ditambahkan (snapshot).</p>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Estimasi (Draft)</button>
            <a href="{{ route('service.work-orders.show', $workOrder) }}" class="btn">Batal</a>
        </div>
    </form>

    <script>
        let itemIndex = {{ $services->count() }};
        function addItem() {
            const container = document.getElementById('items-container');
            const row = document.createElement('div');
            row.className = 'item-row grid grid-2 gap-2 mb-2';
            row.style = 'background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;';
            row.innerHTML = `
                <div>
                    <label class="text-sm font-semibold block mb-1">Tipe Item</label>
                    <select name="items[${itemIndex}][item_type]" onchange="toggleItemFields(this)" class="w-full">
                        <option value="jasa">Jasa</option>
                        <option value="barang">Sparepart</option>
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Referensi</label>
                    <select name="items[${itemIndex}][service_id]" class="service-select w-full">
                        <option value="">-- Pilih Jasa --</option>
                        @foreach($services as $svc)
                            <option value="{{ $svc->id }}">{{ $svc->name }} (Rp {{ number_format($svc->default_price, 0, ',', '.') }})</option>
                        @endforeach
                    </select>
                    <select name="items[${itemIndex}][sparepart_id]" class="sparepart-select w-full" style="display:none;">
                        <option value="">-- Pilih Sparepart --</option>
                        @foreach($spareparts as $sp)
                            <option value="{{ $sp->id }}" data-price="{{ $sp->sell_price }}">{{ $sp->sku }} - {{ $sp->name }} (Rp {{ number_format($sp->sell_price, 0, ',', '.') }})</option>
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
                    <input type="number" name="items[${itemIndex}][unit_price]" required min="0" class="w-full price-input">
                </div>
                <div style="align-self:end;">
                    <button type="button" onclick="removeItem(this)" class="btn danger small">Hapus</button>
                </div>
            `;
            container.appendChild(row);
            itemIndex++;
        }

        function toggleItemFields(select) {
            const row = select.closest('.item-row');
            const serviceSelect = row.querySelector('.service-select');
            const sparepartSelect = row.querySelector('.sparepart-select');
            const priceInput = row.querySelector('.price-input');

            if (select.value === 'jasa') {
                serviceSelect.style.display = 'block';
                sparepartSelect.style.display = 'none';
            } else {
                serviceSelect.style.display = 'none';
                sparepartSelect.style.display = 'block';
            }
        }

        document.addEventListener('change', function(e) {
            if (e.target.classList.contains('service-select') || e.target.classList.contains('sparepart-select')) {
                const row = e.target.closest('.item-row');
                const priceInput = row.querySelector('.price-input');
                const selected = e.target.options[e.target.selectedIndex];
                if (selected.dataset.price) {
                    priceInput.value = selected.dataset.price;
                }
                const descInput = row.querySelector('input[name*="[description]"]');
                if (selected.text && !descInput.value) {
                    descInput.value = selected.text;
                }
            }
        });

        function removeItem(btn) {
            btn.closest('.item-row').remove();
        }
    </script>
</x-layout>
