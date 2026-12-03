<?php

namespace App\Http\Requests\Admin;

use App\Models\BlogPost;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BlogPostRequest extends FormRequest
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
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:191'],
            'slug' => ['required', 'string', 'max:191', 'alpha_dash', Rule::unique('blog_posts', 'slug')->ignore($this->route('blog'))],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'body_markdown' => ['required', 'string', 'max:200000'],
            'status' => ['required', Rule::in(BlogPost::STATUSES)],
            'published_at' => ['nullable', 'date'],
            'banner_url' => ['nullable', 'url:https', 'max:2000'],
            'banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'banner_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'remove_banner' => ['sometimes', 'boolean'],
            'category_name' => ['required', 'string', 'max:191'],
            'category_url' => ['nullable', 'url:https', 'max:2000'],
        ];
    }
}
