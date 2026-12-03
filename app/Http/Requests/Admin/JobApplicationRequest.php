<?php

namespace App\Http\Requests\Admin;

use App\Models\JobApplication;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JobApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $application = $this->route('application');

        return [
            'job_id' => [
                'required',
                'integer',
                'exists:job_listings,id',
                Rule::unique('job_applications', 'job_id')
                    ->where(fn ($query) => $query->where('user_id', $this->input('user_id')))
                    ->ignore($application),
            ],
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('account_type', 'candidate'),
            ],
            'status' => ['required', Rule::in(JobApplication::STATUSES)],
            'cover_letter' => ['nullable', 'string', 'max:20000'],
            'resume_url' => ['nullable', 'url', 'max:191'],
            'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,rtf,odt,txt,jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'remove_resume' => ['sometimes', 'boolean'],
            'submitted_at' => ['nullable', 'date'],
        ];
    }
}
