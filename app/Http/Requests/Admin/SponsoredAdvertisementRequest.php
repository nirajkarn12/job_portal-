<?php

namespace App\Http\Requests\Admin;

use App\Models\SponsoredAdvertisement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SponsoredAdvertisementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    public function rules(): array
    {
        $advertisement = $this->route('sponsoredAdvertisement');
        $needsImage = ! $advertisement || ! $advertisement->imageMedia();

        return [
            'title' => ['required', 'string', 'max:191'],
            'position' => ['required', Rule::in(array_keys(SponsoredAdvertisement::POSITIONS))],
            'link_url' => ['nullable', 'url:http,https', 'max:2048'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:10000'],
            'is_active' => ['required', 'boolean'],
            'image_file' => [$needsImage ? 'required_without:image_media_id' : 'nullable', 'file', 'mimes:jpg,jpeg,png,gif,webp,bmp', 'max:5120'],
            'image_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->where(fn ($query) => $query
                ->where('collection_name', 'library')
                ->where('custom_properties->visibility', 'public')
                ->whereIn('mime_type', ['image/jpeg', 'image/png', 'image/gif', 'image/webp', 'image/bmp']))],
        ];
    }
}
