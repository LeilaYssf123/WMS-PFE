<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'weightKg' => ['nullable', 'numeric', 'min:0'],
            'volumeM3' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:CREATED,PACKED,SHIPPED,IN_TRANSIT,DELIVERED'],
        ];
    }
}