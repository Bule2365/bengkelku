<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class SparepartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'uuid'],
            'brand' => ['nullable', 'string', 'max:100'],
            'spec' => ['nullable', 'string'],
            'uom' => ['required', 'string', 'max:20', 'in:pcs,lusin,botol,set,lembar,kaleng'],
            'cost_price' => ['required', 'integer', 'min:0'],
            'sell_price' => ['required', 'integer', 'min:0'],
            'location' => ['nullable', 'string', 'max:100'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'SKU wajib diisi.',
            'sku.max' => 'SKU maksimal 50 karakter.',
            'name.required' => 'Nama sparepart wajib diisi.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'uom.required' => 'Satuan wajib dipilih.',
            'cost_price.required' => 'Harga beli wajib diisi.',
            'cost_price.integer' => 'Harga beli harus bilangan bulat.',
            'cost_price.min' => 'Harga beli tidak boleh negatif.',
            'sell_price.required' => 'Harga jual wajib diisi.',
            'sell_price.integer' => 'Harga jual harus bilangan bulat.',
            'sell_price.min' => 'Harga jual tidak boleh negatif.',
            'min_stock.required' => 'Stok minimum wajib diisi.',
            'min_stock.numeric' => 'Stok minimum harus angka.',
            'min_stock.min' => 'Stok minimum tidak boleh negatif.',
        ];
    }
}
