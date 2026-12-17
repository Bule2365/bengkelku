<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class GoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => ['nullable', 'uuid'],
            'supplier_doc_no' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sparepart_id' => ['required', 'uuid'],
            'items.*.qty' => ['required', 'numeric', 'min:0.001'],
            'items.*.unit_cost' => ['required', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu item penerimaan wajib diisi.',
            'items.min' => 'Minimal satu item penerimaan wajib diisi.',
            'items.*.sparepart_id.required' => 'Sparepart wajib dipilih untuk setiap item.',
            'items.*.qty.required' => 'Jumlah wajib diisi untuk setiap item.',
            'items.*.qty.numeric' => 'Jumlah harus angka.',
            'items.*.qty.min' => 'Jumlah harus lebih besar dari nol.',
            'items.*.unit_cost.required' => 'Harga satuan wajib diisi untuk setiap item.',
            'items.*.unit_cost.integer' => 'Harga satuan harus bilangan bulat.',
            'items.*.unit_cost.min' => 'Harga satuan tidak boleh negatif.',
        ];
    }
}
