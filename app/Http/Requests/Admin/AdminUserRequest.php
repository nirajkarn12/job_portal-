<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AdminUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $creating = $user === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$creating ? 'required' : 'nullable', 'string', 'min:8', 'confirmed'],
            'role_id' => ['required', 'integer', Rule::in([
                User::ROLE_USER,
                User::ROLE_TRAINER,
                User::ROLE_EMPLOYER,
                User::ROLE_ADMIN,
            ])],
            'company_id' => ['nullable', 'required_if:role_id,'.User::ROLE_EMPLOYER, 'integer', 'exists:companies,id'],
            'phone' => ['nullable', 'string', 'max:40'],
            'headline' => ['nullable', 'string', 'max:191'],
            'location' => ['nullable', 'string', 'max:191'],
            'bio' => ['nullable', 'string', 'max:20000'],
            'resume_url' => ['nullable', 'url', 'max:191'],
            'resume_file' => ['nullable', 'file', 'mimes:pdf,doc,docx,rtf,odt,txt,jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'remove_resume' => ['sometimes', 'boolean'],
        ];
    }
}
