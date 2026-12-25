@extends('layouts.panel')

@section('page-title', $trainer->exists ? 'Edit trainer' : 'Add trainer')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Trainer profile</h2>
        <p>Trainer records are separate from trainings and can be reused across events.</p>
    </div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $trainer->exists ? route('admin.trainers.update', $trainer) : route('admin.trainers.store') }}">
        @csrf
        @if ($trainer->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Name *</label>
                <input id="name" name="name" value="{{ old('name', $trainer->name) }}" required maxlength="191">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $trainer->slug) }}" maxlength="191" placeholder="generated-from-name">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="role">Role *</label>
                <input id="role" name="role" value="{{ old('role', $trainer->role ?? 'Trainer') }}" required maxlength="100">
                @error('role') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $trainer->email) }}" maxlength="191">
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="user_id">Trainer login</label>
                <select id="user_id" name="user_id">
                    <option value="">No login linked</option>
                    @foreach ($trainerAccounts as $trainerAccount)
                        <option value="{{ $trainerAccount->id }}" @selected(old('user_id', $trainer->user_id) == $trainerAccount->id)>
                            {{ $trainerAccount->name }} · {{ $trainerAccount->email }}
                        </option>
                    @endforeach
                </select>
                @error('user_id') <span class="field-error">{{ $message }}</span> @enderror
                <span class="muted-copy">Create a Trainer account in Users first. Only the linked account can manage this trainer’s trainings.</span>
            </div>
            <div class="form-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $trainer->phone) }}" maxlength="40">
                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="photo_url">Profile photo URL (HTTPS)</label>
                <input id="photo_url" name="photo_url" type="url" value="{{ old('photo_url', $trainer->photo_url) }}" placeholder="https://">
                @error('photo_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="photo_file">Upload profile photo (JPG, PNG, GIF, WEBP or BMP; max 5 MB)</label>
                <input id="photo_file" name="photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('photo_file') <span class="field-error">{{ $message }}</span> @enderror
                <label for="photo_media_id">Or choose an image from the media library</label>
                <select id="photo_media_id" name="photo_media_id">
                    <option value="">Keep the current photo</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('photo_media_id') == $mediaItem->id)>
                            {{ $mediaItem->name }}
                        </option>
                    @endforeach
                </select>
                @error('photo_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($trainer->photoMedia() || ($trainer->photo_path && $trainer->photo_original_name))
                    <img class="company-logo-preview company-logo-large" src="{{ route('admin.trainers.photo', ['trainer' => $trainer, 'v' => $trainer->photoMedia()?->id ?? $trainer->updated_at?->format('Uu')]) }}" alt="Current photo of {{ $trainer->name }}">
                    <span class="muted-copy">{{ $trainer->photoMedia()?->name ?: $trainer->photo_original_name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_photo" value="1"> Remove uploaded photo</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="bio">Bio</label>
                <textarea id="bio" name="bio" rows="5">{{ old('bio', $trainer->bio) }}</textarea>
                @error('bio') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <input type="hidden" name="is_active" value="0">
                <label class="checkbox-field"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $trainer->exists ? $trainer->is_active : true))> Active trainer</label>
                @error('is_active') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.trainers.index', 'submitLabel' => $trainer->exists ? 'Save trainer' : 'Create trainer'])
    </form>
</section>
@endsection
