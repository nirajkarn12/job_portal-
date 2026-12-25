<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ route('website.favicon') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $websiteSettings->meta_title ?: $websiteSettings->site_name) · {{ $websiteSettings->site_name }}</title>
    <meta name="description" content="@yield('meta_description', $websiteSettings->meta_description)">
    @if ($websiteSettings->meta_keywords)
        <meta name="keywords" content="{{ $websiteSettings->meta_keywords }}">
    @endif
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="{{ $websiteSettings->site_name }}">
    <meta property="og:title" content="@yield('title', $websiteSettings->meta_title ?: $websiteSettings->site_name)">
    <meta property="og:description" content="@yield('meta_description', $websiteSettings->meta_description)">
    <meta property="og:type" content="website">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    @if ($websiteSettings->heroBannerMedia() || $websiteSettings->logoMedia() || $websiteSettings->logo_path || $websiteSettings->logo_url)
        <meta property="og:image" content="{{ $websiteSettings->heroBannerMedia() ? route('website.hero-banner', ['v' => $websiteSettings->heroBannerMedia()->id]) : (($websiteSettings->logoMedia() || $websiteSettings->logo_path) ? route('website.logo', ['v' => $websiteSettings->logoMedia()?->id ?? $websiteSettings->updated_at?->format('Uu')]) : $websiteSettings->logo_url) }}">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    @yield('structured-data')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="public-body">
    @include('partials.flash-toast')
    @php($socialLinks = [
        ['setting' => 'facebook_url', 'name' => 'facebook', 'label' => 'Facebook'],
        ['setting' => 'instagram_url', 'name' => 'instagram', 'label' => 'Instagram'],
        ['setting' => 'linkedin_url', 'name' => 'linkedin', 'label' => 'LinkedIn'],
        ['setting' => 'youtube_url', 'name' => 'youtube', 'label' => 'YouTube'],
        ['setting' => 'x_url', 'name' => 'x', 'label' => 'X'],
    ])
    @if ($websiteSettings->contact_email || $websiteSettings->contact_phone || $websiteSettings->facebook_url || $websiteSettings->instagram_url || $websiteSettings->linkedin_url || $websiteSettings->youtube_url || $websiteSettings->x_url)
        <div class="public-topbar">
            <div class="public-topbar-inner">
                <div class="public-topbar-contact" aria-label="Contact details">
                    @if ($websiteSettings->contact_email)
                        <a href="mailto:{{ $websiteSettings->contact_email }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <span>{{ $websiteSettings->contact_email }}</span>
                        </a>
                    @endif
                    @if ($websiteSettings->contact_phone)
                        <a href="tel:{{ preg_replace('/[^0-9+]/', '', $websiteSettings->contact_phone) }}">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2A19.8 19.8 0 0 1 11.2 19a19.4 19.4 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.4 2.8a2 2 0 0 1-.6 1.7L7.5 9.6a16 16 0 0 0 6 6l1.4-1.4a2 2 0 0 1 1.7-.6l2.8.4a2 2 0 0 1 1.6 1.9z"/></svg>
                            <span>{{ $websiteSettings->contact_phone }}</span>
                        </a>
                    @endif
                </div>
                <nav class="public-topbar-socials" aria-label="Social media">
                    @foreach ($socialLinks as $socialLink)
                        @if ($websiteSettings->{$socialLink['setting']})
                            <a href="{{ $websiteSettings->{$socialLink['setting']} }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $socialLink['label'] }}">
                                <x-social-icon :name="$socialLink['name']" />
                            </a>
                        @endif
                    @endforeach
                </nav>
            </div>
        </div>
    @endif
    <header class="public-header">
        <a class="public-brand" href="{{ route('home') }}">
            @if ($websiteSettings->logoMedia() || $websiteSettings->logo_path)
                <img src="{{ route('website.logo', ['v' => $websiteSettings->logoMedia()?->id ?? $websiteSettings->updated_at?->format('Uu')]) }}" alt="">
            @elseif ($websiteSettings->logo_url)
                <img src="{{ $websiteSettings->logo_url }}" alt="">
            @else
                <span class="public-brand-mark" aria-hidden="true">{{ mb_substr($websiteSettings->site_name, 0, 1) }}</span>
            @endif
            {{-- <span class="public-brand-name">{{ $websiteSettings->site_name }}</span> --}}
        </a>
        <button class="public-nav-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="public-header-menu" data-public-nav-toggle>
            <span class="public-nav-toggle-icon" aria-hidden="true"><span></span><span></span><span></span></span>
        </button>
        <div class="public-header-menu" id="public-header-menu" data-public-header-menu>
            <nav class="public-nav" aria-label="Main navigation">
                <a class="public-nav-link" href="{{ route('home') }}">Home</a>
                <details class="public-nav-dropdown">
                    <summary class="public-nav-link">Find jobs <span aria-hidden="true"></span></summary>
                    <div class="public-nav-menu">
                        <a class="public-nav-menu-feature" href="{{ route('jobs.index') }}">Browse all jobs <span aria-hidden="true">→</span></a>
                        @if ($navigationCategories->isNotEmpty())
                            <span class="public-nav-menu-label">Browse by category</span>
                            @foreach ($navigationCategories as $category)
                                <a href="{{ route('jobs.index', ['category' => $category->slug]) }}">{{ $category->name }}</a>
                            @endforeach
                        @endif
                    </div>
                </details>
                <details class="public-nav-dropdown">
                    <summary class="public-nav-link">Trainings <span aria-hidden="true"></span></summary>
                    <div class="public-nav-menu">
                        <a class="public-nav-menu-feature" href="{{ route('trainings.index') }}">Browse all trainings <span aria-hidden="true">→</span></a>
                        @if ($navigationTrainings->isNotEmpty())
                            <span class="public-nav-menu-label">Upcoming trainings</span>
                            @foreach ($navigationTrainings as $training)
                                <a class="public-nav-training-item" href="{{ route('trainings.show', $training) }}">
                                    @if ($training->bannerMedia() || $training->banner_path)
                                        <img class="public-nav-content-thumb" src="{{ route('trainings.banner', ['training' => $training, 'v' => $training->bannerMedia()?->id]) }}" alt="" loading="lazy">
                                    @elseif ($training->banner_url)
                                        <img class="public-nav-content-thumb" src="{{ $training->banner_url }}" alt="" loading="lazy">
                                    @else
                                        <span class="public-nav-content-thumb public-nav-content-fallback" aria-hidden="true">{{ mb_substr($training->title, 0, 1) }}</span>
                                    @endif
                                    <span class="public-nav-training-copy">
                                        <strong>{{ $training->title }}</strong>
                                        <small>{{ $training->starts_on->format('M j, Y') }}</small>
                                    </span>
                                </a>
                            @endforeach
                        @endif
                    </div>
                </details>
                <details class="public-nav-dropdown public-nav-dropdown-blog">
                    <summary class="public-nav-link">Blog <span aria-hidden="true"></span></summary>
                    <div class="public-nav-menu public-nav-menu-blog">
                        <a class="public-nav-menu-feature" href="{{ route('blogs.index') }}">Browse all articles <span aria-hidden="true">→</span></a>
                        @if ($navigationBlogPosts->isNotEmpty())
                            <span class="public-nav-menu-label">Recent articles</span>
                            @foreach ($navigationBlogPosts as $blogPost)
                                <a class="public-nav-blog-item" href="{{ route('blogs.show', $blogPost) }}">
                                    @if ($blogPost->bannerMedia())
                                        <img class="public-nav-content-thumb" src="{{ route('blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()?->id]) }}" alt="" loading="lazy">
                                    @elseif ($blogPost->banner_url)
                                        <img class="public-nav-content-thumb" src="{{ $blogPost->banner_url }}" alt="" loading="lazy">
                                    @else
                                        <span class="public-nav-content-thumb public-nav-content-fallback" aria-hidden="true">{{ mb_substr($blogPost->title, 0, 1) }}</span>
                                    @endif
                                    <span class="public-nav-blog-copy">
                                        <strong>{{ $blogPost->title }}</strong>
                                        <small>{{ ($blogPost->published_at ?: $blogPost->created_at)->format('M j, Y') }}</small>
                                    </span>
                                </a>
                            @endforeach
                        @endif
                    </div>
                </details>
                <a class="public-nav-link" href="{{ route('contact') }}">Contact</a>
            </nav>
            <nav class="public-nav-actions" aria-label="Account navigation">
                @guest
                    <details class="public-nav-dropdown public-nav-account-dropdown">
                        <summary class="public-nav-register public-nav-account-trigger">
                            <svg class="public-nav-account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            <span>Jobseeker</span>
                            <span class="public-nav-account-chevron" aria-hidden="true"></span>
                        </summary>
                        <div class="public-nav-menu public-nav-account-menu">
                            <span class="public-nav-menu-label">Job seeker account</span>
                            <a href="{{ route('account.login') }}">Sign in</a>
                            <a href="{{ route('account.register', ['type' => 'candidate']) }}">Register</a>
                        </div>
                    </details>
                    <details class="public-nav-dropdown public-nav-account-dropdown">
                        <summary class="public-nav-employer public-nav-account-trigger">
                            <svg class="public-nav-account-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="7" width="18" height="14" rx="2"></rect><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18M10 12v2h4v-2"></path></svg>
                            <span>Employer</span>
                            <span class="public-nav-account-chevron" aria-hidden="true"></span>
                        </summary>
                        <div class="public-nav-menu public-nav-account-menu">
                            <span class="public-nav-menu-label">Employer account</span>
                            <a href="{{ route('account.login') }}">Sign in</a>
                            <a href="{{ route('account.register', ['type' => 'employer']) }}">Register</a>
                        </div>
                    </details>
                @else
                    @if (auth()->user()->isAdmin())
                        <a class="public-nav-signin" href="{{ route('admin.dashboard') }}">Admin panel</a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button class="public-nav-logout" type="submit">Sign out</button>
                        </form>
                    @else
                        <a class="public-nav-signin" href="{{ route('account.dashboard') }}">My account</a>
                        <a class="public-nav-signin" href="{{ route('account.profile.edit') }}">Edit profile</a>
                        <form method="POST" action="{{ route('account.logout') }}">
                            @csrf
                            <button class="public-nav-logout" type="submit">Sign out</button>
                        </form>
                    @endif
                @endguest
            </nav>
        </div>
    </header>
    <main class="public-content">
        @yield('content')
    </main>
    <footer class="public-footer">
        <div class="public-footer-inner">
            <div class="footer-brand">
                <a class="public-brand footer-logo-link" href="{{ route('home') }}" aria-label="Home">
                    <img class="footer-brand-logo" src="{{ route('website.footer-logo') }}" alt="{{ $websiteSettings->site_name }}">
                </a>
                <p>{{ $websiteSettings->tagline ?: 'Find your next opportunity and take the next step in your career.' }}</p>
                <div class="footer-contact-list">
                    @if ($websiteSettings->contact_email)
                        <a class="footer-contact-link" href="mailto:{{ $websiteSettings->contact_email }}">
                            <svg class="footer-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                            <span>{{ $websiteSettings->contact_email }}</span>
                        </a>
                    @endif
                    @if ($websiteSettings->contact_phone)
                        <a class="footer-contact-link" href="tel:{{ $websiteSettings->contact_phone }}">
                            <svg class="footer-contact-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.79a2 2 0 0 1-.45 2.11L8.1 9.87a16 16 0 0 0 6 6l1.25-1.25a2 2 0 0 1 2.11-.45c.89.34 1.83.58 2.79.7A2 2 0 0 1 22 16.92z"/></svg>
                            <span>{{ $websiteSettings->contact_phone }}</span>
                        </a>
                    @endif
                </div>
            </div>
            <div class="footer-link-column">
                <h2>Explore</h2>
                <a href="{{ route('home') }}">Home</a>
                <a href="{{ route('jobs.index') }}">Find jobs</a>
                <a href="{{ route('companies.index') }}">Companies</a>
                <a href="{{ route('trainings.index') }}">Trainings</a>
                <a href="{{ route('blogs.index') }}">Blog</a>
                <a href="{{ route('contact') }}">Contact</a>
            </div>
            <div class="footer-link-column">
                <h2>For employers</h2>
                <a href="{{ route('account.login') }}">Account sign in</a>
                <a href="{{ route('login') }}">Admin sign in</a>
                <a href="{{ route('companies.index') }}">Browse employers</a>
            </div>
            <div class="footer-bottom">
                <span>{{ $websiteSettings->footer_text ?: '©' }} · {{ now()->year }}</span>
                <a href="{{ route('sitemap') }}">Sitemap</a>
            </div>
        </div>
    </footer>
</body>
</html>
