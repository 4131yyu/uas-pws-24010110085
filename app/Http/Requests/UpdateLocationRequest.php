<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLocationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-locations') ?? true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('put')) {
            return [
                'name' => ['required', 'string', 'max:255'],
                'building' => ['required', 'string', 'max:255'],
                'floor' => ['required', 'string', 'max:255'],
                'room' => ['required', 'string', 'max:255'],
                'capacity' => ['present', 'nullable', 'integer', 'min:1'],
            ];
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'building' => ['sometimes', 'required', 'string', 'max:255'],
            'floor' => ['sometimes', 'required', 'string', 'max:255'],
            'room' => ['sometimes', 'required', 'string', 'max:255'],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1'],
        ];
    }
}