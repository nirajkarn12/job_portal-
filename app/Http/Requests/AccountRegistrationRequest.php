<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRegistrationRequest extends FormRequest
{
    public function rules(): array
    {
        $isEmployer = $this->input('account_type') === 'employer';

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_type' => ['required', Rule::in(['candidate', 'employer'])],
            'phone' => ['nullable', 'string', 'max:40'],
            'company_name' => [Rule::requiredIf($isEmployer), 'nullable', 'string', 'max:191'],
            'company_industry' => ['nullable', 'string', 'max:100'],
            'company_location' => ['nullable', 'string', 'max:191'],
            'company_website' => ['nullable', 'url:https', 'max:191'],
            'company_phone' => ['nullable', 'string', 'max:40'],
        ];
    }
}
