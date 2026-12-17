<?php

declare(strict_types=1);

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class CheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['nullable', 'uuid'],
            'customer_id' => ['nullable', 'uuid'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_phone' => ['nullable', 'string'],
            'vehicle_id' => ['nullable', 'uuid'],
            'plate_number' => ['nullable', 'string'],
            'vehicle_brand' => ['nullable', 'string', 'max:100'],
            'vehicle_model' => ['nullable', 'string', 'max:100'],
            'vehicle_year' => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'vehicle_type' => ['nullable', 'string', 'in:mobil,motor,lainnya'],
            'odometer' => ['required', 'integer', 'min:0'],
            'complaint_note' => ['required', 'string'],
            'condition_note' => ['nullable', 'string'],
            'is_walkin' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'odometer.required' => 'Kilometer wajib diisi.',
            'odometer.integer' => 'Kilometer harus berupa angka.',
            'complaint_note.required' => 'Keluhan wajib diisi.',
        ];
    }
}
