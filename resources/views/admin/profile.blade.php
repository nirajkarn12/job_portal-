@extends('layouts.panel')

@section('page-title', 'Edit profile')

@section('panel-content')
<div class="page-toolbar">
    <div>
    <h2>Administrator profile</h2>
        <p>Update your administrator profile, photo, and password.</p>
    </div>
</div>

<section class="resource-form-card">
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ route('account.profile.update') }}">
        @csrf
        @method('PUT')

        <div class="form-grid">
            <div class="form-field">
                <label for="profile-name">Full name</label>
                <input id="profile-name" name="name" value="{{ old('name', $account->name) }}" maxlength="255" required>
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="profile-email">Email address</label>
                <input id="profile-email" name="email" type="email" value="{{ old('email', $account->email) }}" maxlength="191" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="profile-phone">Phone</label>
                <input id="profile-phone" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="40">
                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="profile-headline">Professional headline</label>
                <input id="profile-headline" name="headline" value="{{ old('headline', $account->headline) }}" maxlength="191">
                @error('headline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="profile-location">Location</label>
                <input id="profile-location" name="location" value="{{ old('location', $account->location) }}" maxlength="191">
                @error('location') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="profile-bio">About you</label>
                <textarea id="profile-bio" name="bio" rows="5">{{ old('bio', $account->bio) }}</textarea>
                @error('bio') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="profile-photo-file">Profile photo (JPG, PNG, GIF or WEBP; max 5 MB)</label>
                @if ($account->profilePhoto())
                    <img class="profile-photo-preview" src="{{ route('account.profile.photo') }}" alt="Current profile photo">
                @endif
                <input id="profile-photo-file" name="profile_photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('profile_photo_file') <span class="field-error">{{ $message }}</span> @enderror
                @if ($account->profilePhoto())
                    <label class="checkbox-field">
                        <input name="remove_profile_photo" type="checkbox" value="1">
                        Remove current profile photo
                    </label>
                @endif
            </div>
            <div class="form-field">
                <label for="current-password">Current password</label>
                <input id="current-password" name="current_password" type="password" autocomplete="current-password">
                @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="new-password">New password</label>
                <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8">
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="new-password-confirmation">Confirm new password</label>
                <input id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
            </div>
        </div>

        <div class="form-actions">
            <a class="text-button" href="{{ route('admin.dashboard') }}">Cancel</a>
            <button class="primary-button" type="submit">Save profile</button>
        </div>
    </form>
</section>
@endsection
