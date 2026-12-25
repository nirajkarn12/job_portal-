<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $profile = $this->input('candidate_profile');
        if (! is_array($profile)) {
            return;
        }

        if (is_array($profile['skills'] ?? null)) {
            $profile['skills'] = array_values(array_filter(
                $profile['skills'],
                fn ($skill) => ! is_string($skill) || trim($skill) !== '',
            ));
        }

        foreach (['education', 'experience'] as $section) {
            if (is_array($profile[$section] ?? null)) {
                $profile[$section] = array_values(array_filter(
                    $profile[$section],
                    fn ($row) => ! is_array($row) || collect($row)->contains(
                        fn ($value) => filled($value),
                    ),
                ));
            }
        }

        $this->merge(['candidate_profile' => $profile]);
    }

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $user = $this->user();
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:40'],
            'headline' => ['nullable', 'string', 'max:191'],
            'location' => ['nullable', 'string', 'max:191'],
            'bio' => ['nullable', 'string', 'max:20000'],
            'profile_photo_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'remove_profile_photo' => ['sometimes', 'boolean'],
            'current_password' => ['nullable'],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ];

        if ($this->filled('password')) {
            $rules['current_password'] = ['required', 'current_password'];
        }

        if ($user->isCandidate()) {
            $rules += [
                'resume_url' => ['nullable', 'url', 'max:191'],
                'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,rtf,odt,txt,jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
                'remove_resume' => ['sometimes', 'boolean'],
                'candidate_profile' => ['sometimes', 'array:skills,education,experience,career_interests,ai_processing_consent'],
                'candidate_profile.skills' => ['sometimes', 'array', 'max:50'],
                'candidate_profile.skills.*' => ['required', 'string', 'max:191', 'distinct:ignore_case'],
                'candidate_profile.education' => ['sometimes', 'array', 'max:20'],
                'candidate_profile.education.*' => ['array:institution,qualification,field_of_study,start_year,end_year'],
                'candidate_profile.education.*.institution' => ['required', 'string', 'max:191'],
                'candidate_profile.education.*.qualification' => ['required', 'string', 'max:191'],
                'candidate_profile.education.*.field_of_study' => ['nullable', 'string', 'max:191'],
                'candidate_profile.education.*.start_year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 10)],
                'candidate_profile.education.*.end_year' => ['nullable', 'integer', 'between:1900,'.(now()->year + 10)],
                'candidate_profile.experience' => ['sometimes', 'array', 'max:30'],
                'candidate_profile.experience.*' => ['array:employer,job_title,location,started_on,ended_on,current,description'],
                'candidate_profile.experience.*.employer' => ['required', 'string', 'max:191'],
                'candidate_profile.experience.*.job_title' => ['required', 'string', 'max:191'],
                'candidate_profile.experience.*.location' => ['nullable', 'string', 'max:191'],
                'candidate_profile.experience.*.started_on' => ['nullable', 'date'],
                'candidate_profile.experience.*.ended_on' => ['nullable', 'date'],
                'candidate_profile.experience.*.current' => ['required', 'boolean'],
                'candidate_profile.experience.*.description' => ['nullable', 'string', 'max:5000'],
                'candidate_profile.career_interests' => ['nullable', 'string', 'max:10000'],
                'candidate_profile.ai_processing_consent' => ['required', 'boolean'],
            ];
        }

        if ($user->isEmployer() && $user->company) {
            $rules += [
                'company_name' => ['required', 'string', 'max:191'],
                'company_email' => ['nullable', 'email', 'max:191'],
                'company_phone' => ['nullable', 'string', 'max:40'],
                'company_website' => ['nullable', 'url:https', 'max:191'],
                'company_industry' => ['nullable', 'string', 'max:100'],
                'company_location' => ['nullable', 'string', 'max:191'],
                'company_address' => ['nullable', 'string', 'max:1000'],
            ];
        }

        if ($user->isTrainer() && $user->trainer) {
            $rules += [
                'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
                'remove_photo' => ['sometimes', 'boolean'],
            ];
        }

        return $rules;
    }
}
