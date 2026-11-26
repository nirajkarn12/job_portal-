@extends('layouts.public')

@section('title', 'Create an account')
@section('meta_description', 'Create a job seeker or employer account.')

@section('content')
<section class="account-page" aria-labelledby="account-register-title">
    <div class="account-card">
        <p class="portal-eyebrow">GET STARTED</p>
        <h1 id="account-register-title">Create your account</h1>
        <p class="account-intro">Join the portal to explore opportunities or register your company.</p>

        <form class="account-form" method="POST" action="{{ route('account.register.store') }}" data-account-registration>
            @csrf
            <label for="account-type">I am registering as</label>
            <select id="account-type" name="account_type" required>
                <option value="candidate" @selected(old('account_type', $accountType) === 'candidate')>Job seeker</option>
                <option value="employer" @selected(old('account_type', $accountType) === 'employer')>Employer</option>
            </select>

            <label for="register-name">Full name</label>
            <input id="register-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="255" required>
            @error('name') <span class="field-error">{{ $message }}</span> @enderror

            <label for="register-email">Email address</label>
            <input id="register-email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="191" required>
            @error('email') <span class="field-error">{{ $message }}</span> @enderror

            <label for="register-phone">Phone (optional)</label>
            <input id="register-phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" maxlength="40">
            @error('phone') <span class="field-error">{{ $message }}</span> @enderror

            <fieldset class="account-employer-fields" data-employer-fields @if (old('account_type', $accountType) !== 'employer') hidden @endif>
                <legend>Company details</legend>
                <label for="company-name">Company name</label>
                <input id="company-name" name="company_name" value="{{ old('company_name') }}" maxlength="191" data-required-for-employer>
                @error('company_name') <span class="field-error">{{ $message }}</span> @enderror

                <label for="company-industry">Industry (optional)</label>
                <input id="company-industry" name="company_industry" value="{{ old('company_industry') }}" maxlength="100">
                @error('company_industry') <span class="field-error">{{ $message }}</span> @enderror

                <label for="company-location">Location (optional)</label>
                <input id="company-location" name="company_location" value="{{ old('company_location') }}" maxlength="191">
                @error('company_location') <span class="field-error">{{ $message }}</span> @enderror

                <label for="company-website">Website (HTTPS, optional)</label>
                <input id="company-website" name="company_website" type="url" value="{{ old('company_website') }}" placeholder="https://" maxlength="191">
                @error('company_website') <span class="field-error">{{ $message }}</span> @enderror

                <label for="company-phone">Company phone (optional)</label>
                <input id="company-phone" name="company_phone" type="tel" value="{{ old('company_phone') }}" maxlength="40">
                @error('company_phone') <span class="field-error">{{ $message }}</span> @enderror
                <p class="account-field-hint">Employer profiles remain hidden until an administrator approves them.</p>
            </fieldset>

            <label for="register-password">Password</label>
            <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="8" required>
            @error('password') <span class="field-error">{{ $message }}</span> @enderror

            <label for="register-password-confirmation">Confirm password</label>
            <input id="register-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="8" required>

            <button class="job-search-submit" type="submit">Create account</button>
        </form>

        <p class="account-switch-link">Already registered? <a href="{{ route('account.login') }}">Sign in</a></p>
    </div>
</section>
@endsection
