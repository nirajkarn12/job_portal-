@extends('layouts.panel')

@section('page-title', $account->exists ? 'Edit user' : 'Add user')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>User account</h2><p>Manage account details, role access, and administrator permissions.</p></div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $account->exists ? route('admin.users.update', $account) : route('admin.users.store') }}">
        @csrf
        @if ($account->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="name">Full name *</label>
                <input id="name" name="name" value="{{ old('name', $account->name) }}" required maxlength="255">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="email">Email address *</label>
                <input id="email" name="email" type="email" value="{{ old('email', $account->email) }}" required>
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="password">Password {{ $account->exists ? '(leave blank to keep current)' : '*' }}</label>
                <input id="password" name="password" type="password" autocomplete="new-password" {{ $account->exists ? '' : 'required' }}>
                @error('password') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="password_confirmation">Confirm password</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
            </div>
            <div class="form-field">
                <label for="account_type">Account type *</label>
                <select id="account_type" name="account_type" required>
                    @foreach (['candidate' => 'Job seeker', 'employer' => 'Employer', 'trainer' => 'Trainer'] as $value => $label)
                        <option value="{{ $value }}" @selected(old('account_type', $account->account_type ?? 'candidate') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('account_type') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="company_id">Company</label>
                <select id="company_id" name="company_id">
                    <option value="">No company linked</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $account->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
                @error('company_id') <span class="field-error">{{ $message }}</span> @enderror
                <span class="muted-copy">Only employer accounts use this link. Link trainer logins to a trainer profile in Trainers.</span>
            </div>
            <div class="form-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $account->phone) }}">
                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="headline">Professional headline</label>
                <input id="headline" name="headline" value="{{ old('headline', $account->headline) }}" maxlength="191">
                @error('headline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="location">Location</label>
                <input id="location" name="location" value="{{ old('location', $account->location) }}" maxlength="191">
                @error('location') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="resume_url">External resume link</label>
                <input id="resume_url" name="resume_url" type="url" value="{{ old('resume_url', $account->resume_url) }}" placeholder="https://">
                @error('resume_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="resume_file">Resume attachment (PDF, DOC/DOCX, text or image; max 10 MB)</label>
                <input id="resume_file" name="resume_file" type="file" accept=".pdf,.doc,.docx,.rtf,.odt,.txt,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('resume_file') <span class="field-error">{{ $message }}</span> @enderror
                @if ($account->resumeMedia() || ($account->resume_path && $account->resume_original_name))
                    <a class="subtle-link" href="{{ route('admin.users.resume', $account) }}">Download current file: {{ $account->resumeMedia()?->name ?: $account->resume_original_name }}</a>
                    <label class="checkbox-field"><input type="checkbox" name="remove_resume" value="1"> Remove current attachment</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="bio">Profile summary</label>
                <textarea id="bio" name="bio" rows="6">{{ old('bio', $account->bio) }}</textarea>
                @error('bio') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <input type="hidden" name="is_admin" value="0">
                <label class="checkbox-field"><input type="checkbox" name="is_admin" value="1" @checked(old('is_admin', $account->is_admin ?? false))> Administrator access</label>
                @error('is_admin') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.users.index', 'submitLabel' => $account->exists ? 'Save user' : 'Create user'])
    </form>
</section>
@endsection
