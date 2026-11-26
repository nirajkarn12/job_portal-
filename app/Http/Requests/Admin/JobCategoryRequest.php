<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JobCategoryRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('slug') && $this->filled('name')) {
            $this->merge(['slug' => Str::slug($this->input('name'))]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        $category = $this->route('jobCategory');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('job_categories', 'name')->ignore($category)],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', Rule::unique('job_categories', 'slug')->ignore($category)],
            'description' => ['nullable', 'string'],
        ];
    }
}
