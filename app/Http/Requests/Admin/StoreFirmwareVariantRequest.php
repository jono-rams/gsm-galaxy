<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreFirmwareVariantRequest extends FormRequest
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
            'rom_type' => ['required', 'string', 'in:Global,EEA,CN'],
            'supports_band_4' => ['nullable', 'boolean'],
            'gms_preinstalled' => ['nullable', 'boolean'],
            'price_ttd' => ['required', 'numeric', 'min:500', 'max:99999.99'],
            'stock_quantity' => ['required', 'integer', 'min:0', 'max:10000'],
            'disclaimer_text' => ['required', 'string', 'max:1000'],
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
            'rom_type.in' => 'ROM type must be Global, EEA, or CN.',
            'disclaimer_text.required' => 'Please provide regional compatibility notes for this ROM variant.',
        ];
    }
}
