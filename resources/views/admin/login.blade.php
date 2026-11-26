@extends('layouts.admin')

@section('title', 'Administrator sign in')

@section('content')
<main class="login-page">
    <section class="login-card" aria-labelledby="login-title">
        <a class="brand-mark" href="{{ url('/') }}" aria-label="Nepal Job Portal home">N</a>
        <p class="eyebrow">Nepal Job Portal</p>
        <h1 id="login-title">Admin sign in</h1>
        <p class="muted-copy">Sign in with your administrator account to continue.</p>

        <form method="POST" action="{{ route('admin.login.store') }}" class="login-form">
            @csrf
            <label for="email">Email address</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus>

            <label for="password">Password</label>
            <input id="password" name="password" type="password" autocomplete="current-password" required>

            <label class="remember-option" for="remember">
                <input id="remember" name="remember" type="checkbox" value="1">
                <span>Remember me</span>
            </label>

            <button type="submit" class="primary-button">Sign in to dashboard</button>
        </form>
        <p class="login-footnote">Administrator access only</p>
    </section>
</main>
@endsection
