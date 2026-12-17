<?php

declare(strict_types=1);

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;

class InspectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'checklist' => ['required', 'array'],
            'checklist.*.item' => ['required', 'string'],
            'checklist.*.status' => ['required', 'string', 'in:lulus,gagal,tidak_diperiksa'],
            'checklist.*.note' => ['nullable', 'string'],
            'finding_note' => ['nullable', 'string'],
        ];
    }
}
