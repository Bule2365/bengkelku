<x-layout title="Impor Sparepart dan Stok Awal">
    <h2 class="text-xl font-bold mb-4">Impor Sparepart dan Stok Awal</h2>

    <div class="card mb-4">
        <h3 class="text-lg font-bold mb-2">Impor Master Sparepart</h3>
        <p class="text-sm text-gray-600 mb-2">Impor data sparepart baru dari file CSV. Kolom wajib: sku, nama. Kolom opsional: merek, satuan, harga_beli, harga_jual, lokasi, stok_minimum.</p>
        <form method="POST" action="{{ route('inventory.import.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="type" value="master">
            <div class="form-group">
                <label>Berkas CSV</label>
                <input type="file" name="file" accept=".csv,.txt" required>
            </div>
            <button type="submit" class="btn primary">Impor Master</button>
        </form>
    </div>

    <div class="card">
        <h3 class="text-lg font-bold mb-2">Impor Stok Awal</h3>
        <p class="text-sm text-gray-600 mb-2">Impor stok awal sparepart dari file CSV. Kolom wajib: sku, nama, qty. Kolom opsional: merek, satuan, harga_beli, harga_jual, lokasi, stok_minimum.</p>
        <p class="text-sm text-red-600 mb-2">Stok awal akan dicatat sebagai mutasi <code>opening</code> dengan referensi <code>opening_import</code>.</p>
        <form method="POST" action="{{ route('inventory.import.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="type" value="opening">
            <div class="form-group">
                <label>Berkas CSV</label>
                <input type="file" name="file" accept=".csv,.txt" required>
            </div>
            <button type="submit" class="btn primary">Impor Stok Awal</button>
        </form>
    </div>

    <div class="mt-4 card">
        <h3 class="text-lg font-bold mb-2">Format CSV</h3>
        <pre class="text-sm bg-gray-100 p-2 overflow-x-auto">sku,nama,merek,satuan,harga_beli,harga_jual,lokasi,stok_minimum,qty
OIL-001,Filter Oli,Denso,pcs,50000,75000,Rak A-01,5,100
BRK-001,Rem Depan,Bosch,set,250000,350000,Rak B-02,2,50</pre>
    </div>
</x-layout>
