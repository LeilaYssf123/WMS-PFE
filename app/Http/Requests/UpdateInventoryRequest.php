<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateInventoryRequest extends FormRequest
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
       $id = $this->route('inventory'); // si route model binding, sinon adapte
        return [
            'number' => ['sometimes','string','max:255','unique:inventories,number,'.$id],
            'type' => ['sometimes','string','max:50'],
            'start_date' => ['nullable','date'],
            'warehouse_id' => ['nullable','exists:warehouses,id'],
        ];
    }
}
