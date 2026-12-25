<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WebsiteSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:191'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'hero_eyebrow' => ['nullable', 'string', 'max:100'],
            'hero_title' => ['nullable', 'string', 'max:191'],
            'logo_url' => ['nullable', 'url:https', 'max:2000'],
            'logo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'hero_banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'hero_foreground_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif', 'max:10240'],
            'contact_banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'blog_index_banner_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:10240'],
            'logo_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'hero_banner_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'contact_banner_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'blog_index_banner_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'remove_logo' => ['sometimes', 'boolean'],
            'remove_hero_banner' => ['sometimes', 'boolean'],
            'remove_hero_foreground' => ['sometimes', 'boolean'],
            'remove_contact_banner' => ['sometimes', 'boolean'],
            'remove_blog_index_banner' => ['sometimes', 'boolean'],
            'meta_title' => ['nullable', 'string', 'max:191'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'meta_keywords' => ['nullable', 'string', 'max:2000'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'contact_phone' => ['nullable', 'string', 'max:40'],
            'contact_address' => ['nullable', 'string', 'max:1000'],
            'contact_map_location' => ['nullable', 'string', 'max:255'],
            'facebook_url' => ['nullable', 'url:https', 'max:2000'],
            'instagram_url' => ['nullable', 'url:https', 'max:2000'],
            'linkedin_url' => ['nullable', 'url:https', 'max:2000'],
            'youtube_url' => ['nullable', 'url:https', 'max:2000'],
            'x_url' => ['nullable', 'url:https', 'max:2000'],
            'footer_text' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            foreach (['logo_file', 'hero_banner_file', 'hero_foreground_file', 'contact_banner_file', 'blog_index_banner_file'] as $field) {
                $uploadError = $_FILES[$field]['error'] ?? UPLOAD_ERR_OK;
                if ($uploadError === UPLOAD_ERR_INI_SIZE) {
                    $validator->errors()->add(
                        $field,
                        'The file exceeds the active PHP upload_max_filesize limit of '.ini_get('upload_max_filesize').'.',
                    );
                }
            }

            $requestSize = (int) $this->server('CONTENT_LENGTH', 0);
            $postLimit = $this->iniSizeToBytes((string) ini_get('post_max_size'));
            if ($postLimit > 0 && $requestSize > $postLimit) {
                $message = 'The entire form exceeds the active PHP post_max_size limit of '.ini_get('post_max_size').'.';
                $validator->errors()->add('logo_file', $message);
                $validator->errors()->add('hero_banner_file', $message);
                $validator->errors()->add('hero_foreground_file', $message);
                $validator->errors()->add('contact_banner_file', $message);
                $validator->errors()->add('blog_index_banner_file', $message);
            }
        });
    }

    private function iniSizeToBytes(string $value): int
    {
        $value = trim($value);
        $unit = strtolower(substr($value, -1));
        $size = (int) $value;

        return match ($unit) {
            'g' => $size * 1024 * 1024 * 1024,
            'm' => $size * 1024 * 1024,
            'k' => $size * 1024,
            default => $size,
        };
    }
}
