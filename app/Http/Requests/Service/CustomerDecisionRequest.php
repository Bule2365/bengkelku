<?php

declare(strict_types=1);

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class CustomerDecisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', 'in:approved,rejected'],
            'decided_by_name' => ['required', 'string', 'max:255'],
            'channel' => ['required', 'string', 'in:lisan,whatsapp,telepon,tertulis'],
            'note' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'decision.required' => 'Keputusan wajib dipilih.',
            'decided_by_name.required' => 'Nama pemutus keputusan wajib diisi.',
            'channel.required' => 'Kanal persetujuan wajib dipilih.',
        ];
    }
}
