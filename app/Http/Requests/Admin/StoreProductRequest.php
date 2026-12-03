<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->role === 'admin';
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'brand_name' => ['required', 'string', 'max:100'],
            'model_name' => ['required', 'string', 'max:150'],
            'chipset' => ['required', 'string', 'max:150'],
            'ram_gb' => ['required', 'integer', 'min:4', 'max:32'],
            'storage_gb' => ['required', 'integer', 'min:64', 'max:2048'],
            'display_refresh_hz' => ['required', 'integer', 'in:60,90,120,144,165'],
            'main_camera_mp' => ['required', 'integer', 'min:8', 'max:250'],
            'has_ois' => ['nullable', 'boolean'],
            'ip_rating' => ['required', 'string', 'in:IP68,IP67,IP65,IP54,None'],
            'battery_mah' => ['required', 'integer', 'min:2000', 'max:10000'],
            'price_ttd' => ['required', 'numeric', 'min:500', 'max:99999.99'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'classification' => ['required', 'string', 'in:default,featured,exclusive,upcoming'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'short_description' => ['required', 'string', 'max:500'],
            'full_description' => ['required', 'string', 'max:3000'],
            'image_url' => ['nullable', 'string', 'max:255'],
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
            'brand_name.required' => 'Please enter the smartphone brand.',
            'model_name.required' => 'Please enter the smartphone model name.',
            'price_ttd.min' => 'Price must be at least TT$500.',
        ];
    }
}
