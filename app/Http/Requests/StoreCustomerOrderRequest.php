<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerOrderRequest extends FormRequest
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
            'number' => ['required','string','max:255','unique:customer_orders,number'],
            'client_id' => ['required','exists:clients,id'],
            'order_date' => ['nullable','date'],
            'requested_delivery_date' => ['nullable','date'],
            'priority' => ['nullable','in:NORMAL,URGENT'],
        ];
    }
}
