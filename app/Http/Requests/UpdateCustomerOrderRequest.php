<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomerOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $id = $this->route('customer_order') ?? $this->route('customerOrder') ?? $this->route('id');

        return [
            'number' => ['sometimes','string','max:255','unique:customer_orders,number,'.$id],
            'client_id' => ['sometimes','exists:clients,id'],
            'order_date' => ['nullable','date'],
            'requested_delivery_date' => ['nullable','date'],
            'priority' => ['nullable','in:NORMAL,URGENT'],
        ];
    }
}
