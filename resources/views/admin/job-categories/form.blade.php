@extends('layouts.panel')

@section('page-title', $category->exists ? 'Edit category' : 'Add category')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Job category</h2><p>Use categories to help candidates find related vacancies.</p></div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $category->exists ? route('admin.job-categories.update', $category) : route('admin.job-categories.store') }}">
        @csrf
        @if ($category->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Category name *</label>
                <input id="name" name="name" value="{{ old('name', $category->name) }}" required maxlength="100">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $category->slug) }}" maxlength="191" placeholder="generated-from-name">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="5">{{ old('description', $category->description) }}</textarea>
                @error('description') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="image_file">Upload category image (JPG, PNG, GIF, WEBP or BMP; max 5 MB)</label>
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
                @if ($category->imageMedia())
                    <img class="category-image-preview" src="{{ route('job-categories.image', ['jobCategory' => $category, 'v' => $category->imageMedia()->id]) }}" alt="Current image for {{ $category->name }}">
                    <label class="checkbox-field"><input type="checkbox" name="remove_image" value="1"> Remove current image</label>
                @endif
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.job-categories.index', 'submitLabel' => $category->exists ? 'Save category' : 'Create category'])
    </form>
</section>
@endsection
