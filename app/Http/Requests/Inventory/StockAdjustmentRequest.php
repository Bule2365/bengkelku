<?php

declare(strict_types=1);

namespace App\Http\Requests\Inventory;

use Illuminate\Foundation\Http\FormRequest;

class StockAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sparepart_id' => ['required', 'uuid'],
            'movement_type' => ['required', 'string', 'in:adjustment'],
            'direction' => ['required', 'integer', 'in:1,-1'],
            'qty' => ['required', 'numeric', 'min:0.001'],
            'reason' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'sparepart_id.required' => 'Sparepart wajib dipilih.',
            'movement_type.required' => 'Jenis mutasi wajib diisi.',
            'direction.required' => 'Arah mutasi wajib diisi (1 untuk masuk, -1 untuk keluar).',
            'qty.required' => 'Jumlah wajib diisi.',
            'qty.numeric' => 'Jumlah harus angka.',
            'qty.min' => 'Jumlah harus lebih besar dari nol.',
            'reason.required' => 'Alasan penyesuaian wajib diisi.',
        ];
    }
}
