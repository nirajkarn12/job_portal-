@extends('layouts.public')

@section('title', 'Sign in')
@section('meta_description', 'Sign in to your job seeker or employer account.')

@section('content')
<section class="account-page" aria-labelledby="account-login-title">
    <div class="account-card">
        <p class="portal-eyebrow">WELCOME BACK</p>
        <h1 id="account-login-title">Sign in to your account</h1>
        <p class="account-intro">Access your job seeker, employer, or trainer workspace. Trainer logins are provided by the portal team.</p>

        <form class="account-form" method="POST" action="{{ route('account.login.store') }}">
            @csrf
            <label for="account-email">Email address</label>
            <input id="account-email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

            <label for="account-password">Password</label>
            <input id="account-password" name="password" type="password" autocomplete="current-password" required>

            <label class="account-remember" for="remember">
                <input id="remember" name="remember" type="checkbox" value="1">
                <span>Remember me</span>
            </label>

            <button class="job-search-submit" type="submit">Sign in</button>
        </form>

        <p class="account-switch-link">New here? <a href="{{ route('account.register') }}">Create an account</a></p>
        <p class="account-switch-link">Managing a company? <a href="{{ route('account.register', ['type' => 'employer']) }}">Register as an employer</a></p>
    </div>
</section>
@endsection
