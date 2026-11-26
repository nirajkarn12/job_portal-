<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountProfileRequest extends FormRequest
{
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
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'required_with:current_password', 'string', 'min:8', 'confirmed'],
        ];

        if (! $user->is_admin && $user->account_type === 'candidate') {
            $rules += [
                'resume_url' => ['nullable', 'url', 'max:191'],
                'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,rtf,odt,txt,jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
                'remove_resume' => ['sometimes', 'boolean'],
            ];
        }

        if (! $user->is_admin && $user->account_type === 'employer' && $user->company) {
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

        if (! $user->is_admin && $user->account_type === 'trainer' && $user->trainer) {
            $rules += [
                'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
                'remove_photo' => ['sometimes', 'boolean'],
            ];
        }

        return $rules;
    }
}
