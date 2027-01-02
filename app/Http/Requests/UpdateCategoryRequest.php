<?php

namespace App\Http\Requests;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('manage-categories') ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $category = $this->route('category');
        $categoryId = $category instanceof Category ? $category->getKey() : $category;

        $uniqueName = Rule::unique('categories', 'name')->ignore($categoryId);

        if ($this->isMethod('put')) {
            return [
                'name' => ['required', 'string', 'max:255', $uniqueName],
                'description' => ['present', 'nullable', 'string'],
            ];
        }

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255', $uniqueName],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }
}
