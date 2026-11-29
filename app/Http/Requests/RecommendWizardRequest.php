<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecommendWizardRequest extends FormRequest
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
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'intent' => ['required', 'string', 'in:videography,gaming,durability,balanced'],
            'priority_camera' => ['required', 'integer', 'min:1', 'max:5'],
            'priority_durability' => ['required', 'integer', 'min:1', 'max:5'],
            'priority_gaming' => ['required', 'integer', 'min:1', 'max:5'],
            'priority_battery' => ['required', 'integer', 'min:1', 'max:5'],
            'require_ois' => ['nullable', 'boolean'],
            'require_ip68' => ['nullable', 'boolean'],
            'min_refresh_hz' => ['nullable', 'integer', 'in:60,120,144,165'],
            'min_storage_gb' => ['nullable', 'integer', 'in:128,256,512'],
            'max_budget_ttd' => ['required', 'numeric', 'min:2000', 'max:15000'],
            'rom_preference' => ['required', 'string', 'in:verified_only,all_roms'],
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
            'intent.required' => 'Please choose your primary smartphone lifestyle goal.',
            'max_budget_ttd.required' => 'Please enter your maximum budget in TTD.',
            'max_budget_ttd.min' => 'Budget ceiling must be at least TT$2,000.',
            'rom_preference.in' => 'Please select a valid regional firmware preference.',
        ];
    }
}
