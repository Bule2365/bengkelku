<x-layout title="Terima Barang Masuk">
    <h2 class="text-xl font-bold mb-4">Terima Barang Masuk</h2>

    <form method="POST" action="{{ route('inventory.goods-receipt.store') }}" class="grid grid-2">
        @csrf

        <div class="form-group">
            <label>Supplier</label>
            <select name="supplier_id">
                <option value="">-- Pilih Supplier (opsional) --</option>
                @foreach($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="form-group">
            <label>No. Dokumen Supplier</label>
            <input type="text" name="supplier_doc_no" placeholder="No. faktur/delivery order">
        </div>

        <div class="form-group" style="grid-column: 1 / -1;">
            <label>Item Penerimaan</label>
            <div id="items-container">
                <div class="item-row grid grid-2 gap-2 mb-2" style="background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;">
                    <div>
                        <label class="text-sm font-semibold block mb-1">Sparepart</label>
                        <select name="items[0][sparepart_id]" required class="w-full">
                            <option value="">-- Pilih Sparepart --</option>
                            @foreach($spareparts as $sp)
                                <option value="{{ $sp->id }}">{{ $sp->sku }} - {{ $sp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="text-sm font-semibold block mb-1">Qty</label>
                        <input type="number" name="items[0][qty]" required min="0.001" step="0.001" class="w-full">
                    </div>
                    <div>
                        <label class="text-sm font-semibold block mb-1">Harga Satuan</label>
                        <input type="number" name="items[0][unit_cost]" required min="0" class="w-full">
                    </div>
                    <div style="align-self:end;">
                        <button type="button" onclick="removeItem(this)" class="btn danger small">Hapus</button>
                    </div>
                </div>
            </div>
            <button type="button" onclick="addItem()" class="btn small mt-2">+ Tambah Item</button>
            <p class="text-xs text-gray-500 mt-1">Masukkan setiap sparepart yang diterima sebagai satu baris item.</p>
        </div>

        <div class="grid-2" style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan sebagai Draft</button>
            <a href="{{ route('inventory.goods-receipt.index') }}" class="btn">Batal</a>
        </div>
    </form>

    <script>
        let itemIndex = 1;
        function addItem() {
            const container = document.getElementById('items-container');
            const row = document.createElement('div');
            row.className = 'item-row grid grid-2 gap-2 mb-2';
            row.style = 'background:#f9fafb;padding:0.75rem;border-radius:0.375rem;border:1px solid #e5e7bb;';
            row.innerHTML = `
                <div>
                    <label class="text-sm font-semibold block mb-1">Sparepart</label>
                    <select name="items[${itemIndex}][sparepart_id]" required class="w-full">
                        <option value="">-- Pilih Sparepart --</option>
                        @foreach($spareparts as $sp)
                            <option value="{{ $sp->id }}">{{ $sp->sku }} - {{ $sp->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Qty</label>
                    <input type="number" name="items[${itemIndex}][qty]" required min="0.001" step="0.001" class="w-full">
                </div>
                <div>
                    <label class="text-sm font-semibold block mb-1">Harga Satuan</label>
                    <input type="number" name="items[${itemIndex}][unit_cost]" required min="0" class="w-full">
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
