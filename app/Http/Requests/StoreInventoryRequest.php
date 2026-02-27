<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
     return [
            'number' => ['required','string','max:255','unique:inventories,number'],
            'type' => ['nullable','string','max:50'],
            'start_date' => ['nullable','date'],
            'warehouse_id' => ['nullable','exists:warehouses,id'],
        ];
    }
}
