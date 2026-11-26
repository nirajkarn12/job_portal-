<?php

namespace App\Http\Requests\Admin;

use App\Models\Training;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TrainingRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $title = $this->input('title');
        if (! $this->filled('slug') && is_string($title) && trim($title) !== '') {
            $this->merge(['slug' => Str::slug($title)]);
        }
    }

    public function authorize(): bool
    {
        return (bool) (
            $this->user()?->is_admin
            || ($this->user()?->account_type === 'trainer' && $this->user()?->trainer?->is_active)
        );
    }

    public function rules(): array
    {
        $isAdmin = (bool) $this->user()?->is_admin;

        return [
            'trainer_id' => $isAdmin
                ? ['required', 'integer', 'exists:trainers,id']
                : ['prohibited'],
            'title' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', Rule::unique('trainings', 'slug')->ignore($this->route('training'))],
            'tagline' => ['nullable', 'string', 'max:191'],
            'summary_markdown' => ['nullable', 'string', 'max:50000'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'session_count' => ['required', 'integer', 'min:1', 'max:1000'],
            'timing' => ['required', 'string', 'max:191'],
            'venue' => ['required', 'string', 'max:191'],
            'duration_hours' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
            'registration_deadline' => ['nullable', 'date', 'before_or_equal:starts_on'],
            'seat_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'banner_url' => ['nullable', 'url:https', 'max:2000'],
            'banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'banner_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'remove_banner' => ['sometimes', 'boolean'],
            'status' => ['required', Rule::in(Training::STATUSES)],
        ];
    }
}
