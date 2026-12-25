@extends('layouts.admin')

@section('title')
    @yield('page-title', 'Dashboard') · {{ config('app.name', 'Sajilo Rojgaar') }}
@endsection

@section('content')
@php
    $panelUser = auth()->user();
    $isAdmin = $panelUser->isAdmin();
    $isEmployer = $panelUser->isEmployer();
    $isCandidate = $panelUser->isCandidate();
    $isTrainer = $panelUser->isTrainer();
    $workspaceLabel = $isAdmin ? 'ADMIN WORKSPACE' : ($isEmployer ? 'EMPLOYER WORKSPACE' : ($isCandidate ? 'JOB SEEKER WORKSPACE' : 'TRAINER WORKSPACE'));
@endphp
<div class="admin-shell" data-admin-nav-ready="false">
    <aside class="admin-sidebar" id="admin-sidebar" data-admin-sidebar>
        <a class="sidebar-brand" href="{{ $isTrainer ? route('trainer.dashboard') : route('admin.dashboard') }}">
            <img class="brand-mark brand-mark-small brand-mark-image" src="{{ route('website.favicon') }}" alt="" aria-hidden="true">
            <span>Sajilo Rojgaar<span class="brand-subtitle">{{ $workspaceLabel }}</span></span>
        </a>
        <p class="nav-caption">{{ $workspaceLabel }}</p>
        <nav class="admin-navigation" aria-label="{{ $workspaceLabel }}">
            @if ($isAdmin)
                <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <x-admin-icon name="home" /> Overview
                </a>
                <a class="sidebar-link {{ request()->routeIs('account.profile.*') ? 'active' : '' }}" href="{{ route('account.profile.edit') }}">
                    <x-admin-icon name="profile" /> Edit profile
                </a>

                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.website-settings.*', 'admin.media.*')) open @endif>
                    <summary><x-admin-icon name="settings" /> Site and media</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.website-settings.*') ? 'active' : '' }}" href="{{ route('admin.website-settings.edit') }}"><x-admin-icon name="settings" /> Website settings</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.media.*') ? 'active' : '' }}" href="{{ route('admin.media.index') }}"><x-admin-icon name="media" /> Media library</a>
                        <a class="sidebar-link" href="{{ route('home') }}"><x-admin-icon name="external" /> View website</a>
                    </div>
                </details>

                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.companies.*', 'admin.job-categories.*', 'admin.location-images.*', 'admin.sponsored-advertisements.*', 'admin.jobs.*', 'admin.applications.*')) open @endif>
                    <summary><x-admin-icon name="jobs" /> Jobs and companies</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.companies.*') ? 'active' : '' }}" href="{{ route('admin.companies.index') }}"><x-admin-icon name="companies" /> Companies</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.job-categories.*') ? 'active' : '' }}" href="{{ route('admin.job-categories.index') }}"><x-admin-icon name="categories" /> Job categories</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.location-images.*') ? 'active' : '' }}" href="{{ route('admin.location-images.index') }}"><x-admin-icon name="categories" /> Location images</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.sponsored-advertisements.*') ? 'active' : '' }}" href="{{ route('admin.sponsored-advertisements.index') }}"><x-admin-icon name="media" /> Sponsored ads</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.jobs.*') ? 'active' : '' }}" href="{{ route('admin.jobs.index') }}"><x-admin-icon name="jobs" /> Vacancies</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}" href="{{ route('admin.applications.index') }}"><x-admin-icon name="applications" /> Applications</a>
                    </div>
                </details>

                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.users.*', 'admin.trainers.*', 'admin.training-registrations.*')) open @endif>
                    <summary><x-admin-icon name="users" /> People</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><x-admin-icon name="users" /> User accounts</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.trainers.*') ? 'active' : '' }}" href="{{ route('admin.trainers.index') }}"><x-admin-icon name="trainers" /> Trainers</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.training-registrations.*') ? 'active' : '' }}" href="{{ route('admin.training-registrations.index') }}"><x-admin-icon name="registrations" /> Training students</a>
                    </div>
                </details>

                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.trainings.*', 'admin.blogs.*')) open @endif>
                    <summary><x-admin-icon name="trainings" /> Training and content</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.trainings.*') ? 'active' : '' }}" href="{{ route('admin.trainings.index') }}"><x-admin-icon name="trainings" /> Trainings</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.blogs.*') ? 'active' : '' }}" href="{{ route('admin.blogs.index') }}"><x-admin-icon name="blogs" /> Blog posts</a>
                    </div>
                </details>

            @elseif ($isEmployer)
                <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <x-admin-icon name="home" /> Overview
                </a>
                <a class="sidebar-link {{ request()->routeIs('account.profile.*') ? 'active' : '' }}" href="{{ route('account.profile.edit') }}">
                    <x-admin-icon name="profile" /> Company and profile
                </a>
                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.jobs.*', 'admin.applications.*')) open @endif>
                    <summary><x-admin-icon name="jobs" /> Hiring</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.jobs.index') ? 'active' : '' }}" href="{{ route('admin.jobs.index') }}"><x-admin-icon name="jobs" /> My vacancies</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.jobs.create') ? 'active' : '' }}" href="{{ route('admin.jobs.create') }}"><x-admin-icon name="add" /> Add vacancy</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}" href="{{ route('admin.applications.index') }}"><x-admin-icon name="applications" /> Applications</a>
                    </div>
                </details>
                <a class="sidebar-link" href="{{ route('home') }}"><x-admin-icon name="external" /> View website</a>
            @elseif ($isCandidate)
                <a class="sidebar-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                    <x-admin-icon name="home" /> Overview
                </a>
                <a class="sidebar-link {{ request()->routeIs('account.profile.*') ? 'active' : '' }}" href="{{ route('account.profile.edit') }}">
                    <x-admin-icon name="profile" /> Edit profile
                </a>
                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('admin.jobs.*', 'admin.applications.*')) open @endif>
                    <summary><x-admin-icon name="jobs" /> Jobs</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('admin.jobs.index') ? 'active' : '' }}" href="{{ route('admin.jobs.index') }}"><x-admin-icon name="jobs" /> Browse jobs</a>
                        <a class="sidebar-link {{ request()->routeIs('admin.applications.*') ? 'active' : '' }}" href="{{ route('admin.applications.index') }}"><x-admin-icon name="applications" /> My applications</a>
                    </div>
                </details>
                <a class="sidebar-link" href="{{ route('home') }}"><x-admin-icon name="external" /> View website</a>
            @else
                <a class="sidebar-link {{ request()->routeIs('trainer.dashboard') ? 'active' : '' }}" href="{{ route('trainer.dashboard') }}">
                    <x-admin-icon name="home" /> Overview
                </a>
                <details class="admin-nav-group" data-admin-nav-group @if (request()->routeIs('trainer.trainings.*')) open @endif>
                    <summary><x-admin-icon name="trainings" /> My trainings</summary>
                    <div class="admin-nav-submenu">
                        <a class="sidebar-link {{ request()->routeIs('trainer.trainings.index') ? 'active' : '' }}" href="{{ route('trainer.trainings.index') }}"><x-admin-icon name="trainings" /> All trainings</a>
                        <a class="sidebar-link {{ request()->routeIs('trainer.trainings.create') ? 'active' : '' }}" href="{{ route('trainer.trainings.create') }}"><x-admin-icon name="add" /> Add training</a>
                    </div>
                </details>
                <a class="sidebar-link {{ request()->routeIs('account.profile.*') ? 'active' : '' }}" href="{{ route('account.profile.edit') }}">
                    <x-admin-icon name="profile" /> Edit profile
                </a>
                <a class="sidebar-link" href="{{ route('home') }}"><x-admin-icon name="external" /> View website</a>
            @endif

            <details class="admin-nav-group" data-admin-nav-group @if ($isAdmin && request()->routeIs('admin.sessions.*')) open @endif>
                <summary><x-admin-icon name="sessions" /> System</summary>
                <div class="admin-nav-submenu">
                    @if ($isAdmin)
                        <a class="sidebar-link {{ request()->routeIs('admin.sessions.*') ? 'active' : '' }}" href="{{ route('admin.sessions.index') }}"><x-admin-icon name="sessions" /> Sessions</a>
                    @endif
                    <form class="admin-nav-logout-form" method="POST" action="{{ $isAdmin ? route('admin.logout') : route('account.logout') }}">
                        @csrf
                        <button class="sidebar-link admin-nav-logout" type="submit"><x-admin-icon name="logout" /> Logout</button>
                    </form>
                </div>
            </details>
        </nav>
        <div class="sidebar-note">
            <span class="status-dot"></span>
            <span>{{ $isAdmin ? 'Administrator access' : ($isEmployer ? 'Employer account active' : ($isCandidate ? 'Job seeker account active' : 'Trainer account active')) }}</span>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-header">
            <button class="admin-sidebar-edge-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="admin-sidebar" data-admin-nav-toggle>
                <span aria-hidden="true" data-admin-nav-icon>☰</span>
            </button>
            <div class="admin-header-titlebar">
                <div>
                    {{-- <p class="eyebrow">{{ $workspaceLabel }}</p> --}}
                    <h1>@yield('page-title', 'Dashboard')</h1>
                </div>
            </div>
            <div class="header-user">
                @if ($isEmployer || $isCandidate)
                    <details
                        class="header-notifications-menu"
                        data-notifications-menu
                        data-notifications-url="{{ route('account.notifications.index') }}"
                        data-notification-read-url-template="{{ route('account.notifications.read', ['notification' => '__notification__']) }}"
                    >
                        <summary class="header-notifications" aria-label="Notifications" aria-expanded="false">
                            <x-admin-icon name="notifications" />
                            <span class="header-notification-count" data-notification-count hidden></span>
                        </summary>
                        <div class="header-notifications-dropdown">
                            <h2>Notifications</h2>
                            <div class="header-notifications-panel" data-notifications-panel role="status" aria-live="polite">
                                <p>Loading notifications...</p>
                            </div>
                        </div>
                    </details>
                @endif
                <details class="header-user-menu">
                    <summary class="user-avatar" aria-label="Account options">
                        @if ($panelUser->profilePhoto())
                            <img class="user-avatar-image" src="{{ route('account.profile.photo') }}" alt="">
                        @else
                            {{ strtoupper(substr($panelUser->name, 0, 1)) }}
                        @endif
                    </summary>
                    <div class="header-user-dropdown">
                        <a href="{{ route('account.profile.edit') }}">Edit profile</a>
                        <form method="POST" action="{{ $isAdmin ? route('admin.logout') : route('account.logout') }}">
                            @csrf
                            <button type="submit">Sign out</button>
                        </form>
                    </div>
                </details>
                <span class="header-user-name">{{ $panelUser->name }}</span>
                <form method="POST" action="{{ $isAdmin ? route('admin.logout') : route('account.logout') }}">
                    @csrf
                    <button class="text-button" type="submit">Sign out</button>
                </form>
            </div>
        </header>

        <main class="dashboard-content">
            @yield('panel-content')
            <footer class="admin-footer">Nepal Job Portal · {{ $workspaceLabel }}</footer>
        </main>
    </div>
</div>
@endsection
