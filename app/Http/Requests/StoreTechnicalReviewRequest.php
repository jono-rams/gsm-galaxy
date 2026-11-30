<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTechnicalReviewRequest extends FormRequest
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
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'headline' => ['required', 'string', 'min:4', 'max:120'],
            'notes' => ['required', 'string', 'min:15', 'max:1000'],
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
            'product_id.required' => 'Please select the smartphone you are reviewing.',
            'rating.required' => 'Please choose a rating between 1 and 5 stars.',
            'headline.min' => 'Please provide a short headline of at least 4 characters.',
            'notes.min' => 'Please share at least 15 characters of technical feedback (camera, battery, or ROM notes).',
        ];
    }
}
