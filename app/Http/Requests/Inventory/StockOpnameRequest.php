<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StockOpnameRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.sparepart_id' => ['required', 'uuid'],
            'items.*.system_qty' => ['required', 'numeric', 'min:0'],
            'items.*.counted_qty' => ['required', 'numeric', 'min:0'],
            'items.*.reason' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Minimal satu item opname wajib diisi.',
            'items.min' => 'Minimal satu item opname wajib diisi.',
            'items.*.sparepart_id.required' => 'Sparepart wajib dipilih untuk setiap item.',
            'items.*.system_qty.required' => 'Stok sistem wajib diisi untuk setiap item.',
            'items.*.system_qty.numeric' => 'Stok sistem harus angka.',
            'items.*.system_qty.min' => 'Stok sistem tidak boleh negatif.',
            'items.*.counted_qty.required' => 'Jumlah hitung wajib diisi untuk setiap item.',
            'items.*.counted_qty.numeric' => 'Jumlah hitung harus angka.',
            'items.*.counted_qty.min' => 'Jumlah hitung tidak boleh negatif.',
        ];
    }
}
