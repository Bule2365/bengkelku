<?php

declare(strict_types=1);

namespace App\Http\Requests\Customer;

use Illuminate\Foundation\Http\FormRequest;

class VehicleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'uuid'],
            'plate_number' => ['required', 'string', 'max:20'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'vehicle_type' => ['sometimes', 'in:mobil,motor,lainnya'],
            'vin' => ['nullable', 'string', 'max:50'],
            'last_odometer' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'Pelanggan wajib dipilih.',
            'plate_number.required' => 'Nomor polisi wajib diisi.',
            'year.min' => 'Tahun kendaraan tidak valid.',
            'year.max' => 'Tahun kendaraan tidak valid.',
            'vehicle_type.in' => 'Jenis kendaraan tidak valid.',
            'last_odometer.min' => 'Kilometer tidak boleh negatif.',
        ];
    }
}
