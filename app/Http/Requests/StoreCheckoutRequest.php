<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_address' => ['required', 'string', 'min:5', 'max:255'],
            'delivery_city' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'min:7', 'max:50'],
            'shipping_id' => ['required', 'integer', 'exists:shipping,id'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_address.required' => 'Please enter your Trinidad & Tobago street delivery address.',
            'delivery_city.required' => 'Please select your city or borough in Trinidad & Tobago.',
            'contact_phone.required' => 'Please enter a local contact phone number for delivery coordination.',
            'shipping_id.required' => 'Please choose a shipping method.',
        ];
    }
}
