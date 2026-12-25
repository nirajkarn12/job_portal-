@extends('layouts.panel')

@section('page-title', $locationImage->exists ? 'Edit location image' : 'Add location image')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Homepage location image</h2><p>Match the location name used on job listings. This only adds an image to homepage location cards; job location fields remain unchanged.</p></div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $locationImage->exists ? route('admin.location-images.update', $locationImage) : route('admin.location-images.store') }}">
        @csrf
        @if ($locationImage->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field form-field-wide">
                <label for="name">Location name *</label>
                <input id="name" name="name" value="{{ old('name', $locationImage->name) }}" required maxlength="191" placeholder="e.g. Kathmandu">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="image_file">Upload location image (JPG, PNG, GIF, WEBP or BMP; max 5 MB)</label>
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
                @if ($locationImage->imageMedia())
                    <img class="location-image-preview" src="{{ route('location-images.image', ['locationImage' => $locationImage, 'v' => $locationImage->imageMedia()->id]) }}" alt="Current image for {{ $locationImage->name }}">
                    <label class="checkbox-field"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                @endif
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.location-images.index', 'submitLabel' => $locationImage->exists ? 'Save location image' : 'Create location image'])
    </form>
</section>
@endsection
