<?php

namespace App\Http\Requests\Admin;

use App\Models\Job;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class JobRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->user()?->isEmployer()) {
            $this->merge(['company_id' => $this->user()->company_id]);
        }

        if (! $this->filled('slug') && $this->filled('title')) {
            $this->merge(['slug' => Str::slug($this->input('title'))]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->isAdmin() || $this->user()?->isEmployer();
    }

    public function rules(): array
    {
        return [
            'company_id' => ['required', 'integer', 'exists:companies,id'],
            'job_category_id' => ['nullable', 'integer', 'exists:job_categories,id'],
            'title' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', Rule::unique('job_listings', 'slug')->ignore($this->route('job'))],
            'employment_type' => ['required', Rule::in(Job::EMPLOYMENT_TYPES)],
            'workplace_type' => ['required', Rule::in(Job::WORKPLACE_TYPES)],
            'location' => ['required', 'string', 'max:191'],
            'seniority_level' => ['nullable', Rule::in(Job::SENIORITY_LEVELS)],
            'experience_required' => ['nullable', 'string', 'max:191'],
            'salary_period' => ['nullable', Rule::in(Job::SALARY_PERIODS)],
            'description' => ['required', 'string'],
            'requirements' => ['nullable', 'string'],
            'responsibilities' => ['nullable', 'string'],
            'salary_min' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'salary_max' => ['nullable', 'numeric', 'gte:salary_min', 'max:9999999999.99'],
            'salary_currency' => ['required', 'string', 'size:3', 'alpha'],
            'openings' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['required', Rule::in(Job::STATUSES)],
            'application_deadline' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
        ];
    }
}
