<x-layout title="Tambah Supplier">
    <h2 class="text-xl font-bold mb-4">Tambah Supplier</h2>

    <form method="POST" action="{{ route('inventory.supplier.store') }}">
        @csrf

        <div class="form-group">
            <label>Nama Supplier</label>
            <input type="text" name="name" required>
        </div>

        <div class="form-group">
            <label>Kontak Person</label>
            <input type="text" name="contact_name">
        </div>

        <div class="form-group">
            <label>Telepon</label>
            <input type="text" name="phone">
        </div>

        <div class="form-group">
            <label>Alamat</label>
            <textarea name="address" rows="2"></textarea>
        </div>

        <div class="form-group">
            <label>Catatan</label>
            <textarea name="note" rows="2"></textarea>
        </div>

        <div class="form-group">
            <label>Aktif</label>
            <select name="is_active">
                <option value="1" selected>Aktif</option>
                <option value="0">Nonaktif</option>
            </select>
        </div>

        <div style="grid-column: 1 / -1;">
            <button type="submit" class="btn primary">Simpan Supplier</button>
            <a href="{{ route('inventory.supplier.index') }}" class="btn">Batal</a>
        </div>
    </form>
</x-layout>
