@extends('layouts.panel')

@section('page-title', $advertisement->exists ? 'Edit sponsored advertisement' : 'Add sponsored advertisement')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Sponsored banner</h2><p>Choose an image and placement. If a link URL is provided, clicking the banner opens it in a new tab.</p></div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $advertisement->exists ? route('admin.sponsored-advertisements.update', $advertisement) : route('admin.sponsored-advertisements.store') }}">
        @csrf
        @if ($advertisement->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="title">Advertisement name *</label>
                <input id="title" name="title" value="{{ old('title', $advertisement->title) }}" required maxlength="191">
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="position">Website position *</label>
                <select id="position" name="position" required>
                    @foreach ($positions as $value => $label)
                        <option value="{{ $value }}" @selected(old('position', $advertisement->position) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('position') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="link_url">Link URL (optional)</label>
                <input id="link_url" name="link_url" type="url" value="{{ old('link_url', $advertisement->link_url) }}" maxlength="2048" placeholder="https://example.com">
                @error('link_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="sort_order">Display order</label>
                <input id="sort_order" name="sort_order" type="number" min="0" max="10000" value="{{ old('sort_order', $advertisement->sort_order ?? 0) }}" required>
                @error('sort_order') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label class="checkbox-field"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $advertisement->is_active ?? true))> Active on the website</label>
                @error('is_active') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="image_file">Banner image (JPG, PNG, GIF, WEBP or BMP; max 5 MB) *</label>
                <input id="image_file" name="image_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('image_file') <span class="field-error">{{ $message }}</span> @enderror
                <label for="image_media_id">Or choose a public image from the media library</label>
                <select id="image_media_id" name="image_media_id">
                    <option value="">Keep the current image</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('image_media_id') == $mediaItem->id)>{{ $mediaItem->name }}</option>
                    @endforeach
                </select>
                @error('image_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($advertisement->imageMedia())
                    <img class="sponsored-ad-preview" src="{{ route('sponsored-advertisements.image', ['sponsoredAdvertisement' => $advertisement, 'v' => $advertisement->imageMedia()->id]) }}" alt="Current banner for {{ $advertisement->title }}">
                @endif
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.sponsored-advertisements.index', 'submitLabel' => $advertisement->exists ? 'Save advertisement' : 'Create advertisement'])
    </form>
</section>
@endsection
