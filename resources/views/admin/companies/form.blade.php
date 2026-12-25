@extends('layouts.panel')

@section('page-title', $company->exists ? 'Edit company' : 'Add company')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Company profile</h2>
        <p>Contact details and public profile information for an employer.</p>
    </div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $company->exists ? route('admin.companies.update', $company) : route('admin.companies.store') }}">
        @csrf
        @if ($company->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Company name *</label>
                <input id="name" name="name" value="{{ old('name', $company->name) }}" required maxlength="191">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $company->slug) }}" maxlength="191" placeholder="generated-from-name">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="email">Contact email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $company->email) }}">
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $company->phone) }}">
                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="website">Website</label>
                <input id="website" name="website" type="url" value="{{ old('website', $company->website) }}" placeholder="https://">
                @error('website') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="industry">Industry</label>
                <input id="industry" name="industry" value="{{ old('industry', $company->industry) }}">
                @error('industry') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="company_size">Company size</label>
                <input id="company_size" name="company_size" value="{{ old('company_size', $company->company_size) }}" placeholder="e.g. 10-50 employees">
                @error('company_size') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="location">Location</label>
                <input id="location" name="location" value="{{ old('location', $company->location) }}">
                @error('location') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="address">Address</label>
                <input id="address" name="address" value="{{ old('address', $company->address) }}">
                @error('address') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="logo_url">Logo URL</label>
                <input id="logo_url" name="logo_url" type="url" value="{{ old('logo_url', $company->logo_url) }}" placeholder="https://">
                @error('logo_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="logo_file">Upload company logo (JPG, PNG, GIF, WEBP or BMP; max 5 MB)</label>
                <input id="logo_file" name="logo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('logo_file') <span class="field-error">{{ $message }}</span> @enderror
                <label for="logo_media_id">Or choose an image from the media library</label>
                <select id="logo_media_id" name="logo_media_id">
                    <option value="">Keep the current logo</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('logo_media_id') == $mediaItem->id)>
                            {{ $mediaItem->name }}
                        </option>
                    @endforeach
                </select>
                @error('logo_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($company->logoMedia() || ($company->logo_path && $company->logo_original_name))
                    <img class="company-logo-preview company-logo-large" src="{{ route('admin.companies.logo', ['company' => $company, 'v' => $company->logoMedia()?->id ?? $company->updated_at?->format('Uu')]) }}" alt="Current logo for {{ $company->name }}">
                    <span class="muted-copy">{{ $company->logoMedia()?->name ?: $company->logo_original_name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_logo" value="1"> Remove current logo</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="description">Company description</label>
                <textarea id="description" name="description" rows="5">{{ old('description', $company->description) }}</textarea>
                @error('description') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-field"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $company->exists ? $company->is_active : true))> Active company profile</label>
                @error('is_active') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.companies.index', 'submitLabel' => $company->exists ? 'Save company' : 'Create company'])
    </form>
</section>
@endsection
