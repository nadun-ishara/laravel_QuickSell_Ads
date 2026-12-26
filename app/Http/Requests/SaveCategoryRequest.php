<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/** Used to create and to update a category. */
class SaveCategoryRequest extends FormRequest
{
    protected string $table = 'categories';

    protected string $parameter = 'category';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => is_string($this->name) ? Str::slug($this->name) : null]);
    }

    public function rules(): array
    {
        $current = $this->route($this->parameter);

        return [
            'name' => ['bail', 'required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if ($this->slug === '') {
                    $fail('The name must contain letters or numbers.');
                }
            }],
            // "Home Services" and "home services" share a slug, so both count as duplicates
            'slug' => [Rule::unique($this->table)->ignore($current?->id)],
            'parent_id' => [
                'nullable',
                Rule::exists($this->table, 'id'),
                Rule::notIn($current ? [$current->id, ...$current->descendantIds()] : []),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => "This {$this->parameter} already exists.",
            'parent_id.not_in' => "A {$this->parameter} can't be placed under itself.",
        ];
    }
}
