<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TrainerRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $name = $this->input('name');
        if (! $this->filled('slug') && is_string($name) && trim($name) !== '') {
            $this->merge(['slug' => Str::slug($name)]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', Rule::unique('trainers', 'slug')->ignore($this->route('trainer'))],
            'role' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:191'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where('account_type', 'trainer'),
                Rule::unique('trainers', 'user_id')->ignore($this->route('trainer')),
            ],
            'phone' => ['nullable', 'string', 'max:40'],
            'photo_url' => ['nullable', 'url:https', 'max:2000'],
            'photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'photo_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'remove_photo' => ['sometimes', 'boolean'],
            'bio' => ['nullable', 'string', 'max:20000'],
            'is_active' => ['required', 'boolean'],
        ];
    }
}
