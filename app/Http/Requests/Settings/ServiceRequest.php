<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class ServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:50'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'default_duration_min' => ['required', 'integer', 'min:1'],
            'default_price' => ['required', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode layanan wajib diisi.',
            'name.required' => 'Nama layanan wajib diisi.',
            'default_duration_min.required' => 'Durasi layanan wajib diisi.',
            'default_duration_min.min' => 'Durasi layanan harus lebih dari 0 menit.',
            'default_price.required' => 'Harga default wajib diisi.',
            'default_price.min' => 'Harga default tidak boleh negatif.',
        ];
    }
}
