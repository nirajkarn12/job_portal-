@extends('layouts.panel')

@section('page-title', 'Edit profile')

@section('panel-content')
<section class="account-page account-profile-page" aria-labelledby="account-profile-title">
    <div class="account-card">
        <p class="portal-eyebrow">ACCOUNT SETTINGS</p>
        <h1 id="account-profile-title">Edit your profile</h1>
        <p class="account-intro">Only your own profile information can be changed here.</p>

        <form class="account-form" method="POST" enctype="multipart/form-data" action="{{ route('account.profile.update') }}">
            @csrf
            @method('PUT')

            <label for="profile-name">Full name</label>
            <input id="profile-name" name="name" value="{{ old('name', $account->name) }}" maxlength="255" required>
            @error('name') <span class="field-error">{{ $message }}</span> @enderror

            <label for="profile-email">Email address</label>
            <input id="profile-email" name="email" type="email" value="{{ old('email', $account->email) }}" maxlength="191" required>
            @error('email') <span class="field-error">{{ $message }}</span> @enderror

            <label for="profile-phone">Phone</label>
            <input id="profile-phone" name="phone" value="{{ old('phone', $account->phone) }}" maxlength="40">
            @error('phone') <span class="field-error">{{ $message }}</span> @enderror

            <label for="profile-headline">Professional headline</label>
            <input id="profile-headline" name="headline" value="{{ old('headline', $account->headline) }}" maxlength="191">
            @error('headline') <span class="field-error">{{ $message }}</span> @enderror

            <label for="profile-location">Location</label>
            <input id="profile-location" name="location" value="{{ old('location', $account->location) }}" maxlength="191">
            @error('location') <span class="field-error">{{ $message }}</span> @enderror

            <label for="profile-bio">About you</label>
            <textarea id="profile-bio" name="bio" rows="5">{{ old('bio', $account->bio) }}</textarea>
            @error('bio') <span class="field-error">{{ $message }}</span> @enderror

            <fieldset class="account-employer-fields">
                <legend>Profile photo</legend>
                @if ($account->profilePhoto())
                    <img class="profile-photo-preview" src="{{ route('account.profile.photo') }}" alt="Current profile photo">
                @endif
                <label for="profile-photo-file">Upload a profile photo (JPG, PNG, GIF or WEBP; max 5 MB)</label>
                <input id="profile-photo-file" name="profile_photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('profile_photo_file') <span class="field-error">{{ $message }}</span> @enderror
                @if ($account->profilePhoto())
                    <label class="account-remember" for="remove-profile-photo">
                        <input id="remove-profile-photo" name="remove_profile_photo" type="checkbox" value="1">
                        <span>Remove current profile photo</span>
                    </label>
                @endif
            </fieldset>

            <fieldset class="account-employer-fields">
                <legend>Change password</legend>
                <p class="account-field-hint">Leave these fields blank to keep your current password.</p>
                <label for="current-password">Current password</label>
                <input id="current-password" name="current_password" type="password" autocomplete="current-password">
                @error('current_password') <span class="field-error">{{ $message }}</span> @enderror
                <label for="new-password">New password</label>
                <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="8">
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
                <label for="new-password-confirmation">Confirm new password</label>
                <input id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8">
            </fieldset>

            @if ($account->isCandidate())
                <fieldset class="account-employer-fields">
                    <legend>Resume</legend>
                    <label for="resume-url">External resume link</label>
                    <input id="resume-url" name="resume_url" type="url" value="{{ old('resume_url', $account->resume_url) }}" placeholder="https://">
                    @error('resume_url') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="resume-file">Upload a resume (max 10 MB)</label>
                    <input id="resume-file" name="resume_file" type="file" accept=".pdf,.doc,.docx,.rtf,.odt,.txt,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                    @error('resume_file') <span class="field-error">{{ $message }}</span> @enderror

                    @if ($account->resumeMedia() || ($account->resume_path && $account->resume_original_name))
                        <a class="subtle-link" href="{{ route('account.profile.resume') }}">Download current resume: {{ $account->resumeMedia()?->name ?: $account->resume_original_name }}</a>
                        <label class="account-remember" for="remove-resume">
                            <input id="remove-resume" name="remove_resume" type="checkbox" value="1">
                            <span>Remove current resume</span>
                        </label>
                    @endif
                </fieldset>
            @endif

            @if ($account->isEmployer() && $account->company)
                <fieldset class="account-employer-fields">
                    <legend>Company profile</legend>
                    <label for="company-name">Company name</label>
                    <input id="company-name" name="company_name" value="{{ old('company_name', $account->company->name) }}" maxlength="191" required>
                    @error('company_name') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-email">Company email</label>
                    <input id="company-email" name="company_email" type="email" value="{{ old('company_email', $account->company->email) }}" maxlength="191">
                    @error('company_email') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-phone">Company phone</label>
                    <input id="company-phone" name="company_phone" value="{{ old('company_phone', $account->company->phone) }}" maxlength="40">
                    @error('company_phone') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-website">Website (HTTPS)</label>
                    <input id="company-website" name="company_website" type="url" value="{{ old('company_website', $account->company->website) }}" placeholder="https://">
                    @error('company_website') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-industry">Industry</label>
                    <input id="company-industry" name="company_industry" value="{{ old('company_industry', $account->company->industry) }}" maxlength="100">
                    @error('company_industry') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-location">Company location</label>
                    <input id="company-location" name="company_location" value="{{ old('company_location', $account->company->location) }}" maxlength="191">
                    @error('company_location') <span class="field-error">{{ $message }}</span> @enderror

                    <label for="company-address">Company address</label>
                    <textarea id="company-address" name="company_address" rows="3">{{ old('company_address', $account->company->address) }}</textarea>
                    @error('company_address') <span class="field-error">{{ $message }}</span> @enderror
                    <p class="account-field-hint">Company approval and job listings are managed by the portal administrators.</p>
                </fieldset>
            @endif

            @if ($account->isTrainer() && $account->trainer)
                <fieldset class="account-employer-fields">
                    <legend>Trainer photo</legend>
                    @if ($account->trainer->photoMedia() || $account->trainer->photo_path)
                        <img class="company-logo-preview company-logo-large" src="{{ route('trainers.photo', $account->trainer) }}" alt="Current trainer photo">
                    @endif
                    <label for="trainer-photo">Upload profile photo (max 5 MB)</label>
                    <input id="trainer-photo" name="photo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                    @error('photo_file') <span class="field-error">{{ $message }}</span> @enderror
                    @if ($account->trainer->photoMedia() || $account->trainer->photo_path)
                        <label class="account-remember" for="remove-photo">
                            <input id="remove-photo" name="remove_photo" type="checkbox" value="1">
                            <span>Remove current photo</span>
                        </label>
                    @endif
                </fieldset>
            @endif

            <button class="job-search-submit" type="submit">Save profile</button>
        </form>

        <p class="account-switch-link"><a href="{{ $account->isTrainer() ? route('trainer.dashboard') : route('admin.dashboard') }}">Back to dashboard</a></p>
    </div>
</section>
@endsection
