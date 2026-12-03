<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationImageRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $locationImage = $this->route('locationImage');

        return [
            'name' => ['required', 'string', 'max:191', Rule::unique('location_images', 'name')->ignore($locationImage)],
            'image_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'image_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }
}
