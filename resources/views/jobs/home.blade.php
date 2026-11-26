@extends('layouts.public')

@section('title', $websiteSettings->meta_title ?: 'Find Jobs in Nepal')
@section('meta_description', $websiteSettings->meta_description ?: 'Explore current vacancies, search by role and location, and connect with employers across Nepal.')
@section('canonical', route('home'))

@section('content')
<section class="job-hero{{ $websiteSettings->heroBannerMedia() ? ' has-hero-image' : '' }}" aria-labelledby="homepage-hero-title">
    @if ($websiteSettings->heroBannerMedia())
        <img class="job-hero-image" src="{{ route('website.hero-banner') }}" alt="" fetchpriority="high">
    @endif
    <div class="job-hero-shade" aria-hidden="true"></div>
    <div class="job-hero-copy">
        <p class="portal-eyebrow">{{ $websiteSettings->hero_eyebrow ?: 'YOUR NEXT OPPORTUNITY STARTS HERE' }}</p>
        <h1 id="homepage-hero-title">{{ $websiteSettings->hero_title ?: 'Find work that moves you forward.' }}</h1>
        <p>{{ $websiteSettings->tagline ?: 'Discover meaningful opportunities and take the next step in your career.' }}</p>
        @include('jobs.partials.search-form', ['filters' => []])
        <div class="hero-trust-row">
            <span class="search-hint">Search current openings from companies across Nepal.</span>
            <div class="hero-stat-list" aria-label="Current job portal statistics">
                <div><strong>{{ number_format($liveJobCount) }}</strong><span>live jobs</span></div>
                <div><strong>{{ number_format($openPositionCount) }}</strong><span>open positions</span></div>
                <div><strong>{{ number_format($hiringCompanyCount) }}</strong><span>hiring companies</span></div>
            </div>
        </div>
    </div>
    <div class="job-hero-art" aria-hidden="true">
        <span class="hero-art-orbit hero-art-orbit-one"></span>
        <span class="hero-art-orbit hero-art-orbit-two"></span>
        <div class="hero-art-card hero-art-card-main">
            <span class="hero-art-check">✓</span>
            <span class="hero-art-line hero-art-line-long"></span>
            <span class="hero-art-line"></span>
            <span class="hero-art-chip"></span>
        </div>
        <div class="hero-art-card hero-art-card-small">
            <span class="hero-art-dot"></span>
            <span class="hero-art-line"></span>
            <span class="hero-art-line hero-art-line-long"></span>
        </div>
    </div>
</section>

@if ($companies->isNotEmpty())
    <section class="top-employers-section" id="top-employers" aria-labelledby="top-employers-heading">
        <div class="portal-section-heading">
        
            <a class="portal-text-link" href="{{ route('companies.index') }}">View all companies <span aria-hidden="true">→</span></a>
        </div>
        <div class="employer-marquee" aria-label="Companies currently hiring">
            <div class="employer-marquee-track">
                <div class="employer-marquee-group">
                    @foreach ($companies as $company)
                        @include('jobs.partials.employer-marquee-item', ['company' => $company, 'decorative' => false])
                    @endforeach
                </div>
                <div class="employer-marquee-group" aria-hidden="true">
                    @foreach ($companies as $company)
                        @include('jobs.partials.employer-marquee-item', ['company' => $company, 'decorative' => true])
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif

<section class="portal-section category-section" aria-labelledby="category-heading">
    <div class="portal-section-heading">
        <div><p class="portal-eyebrow">EXPLORE BY FIELD</p><h2 id="category-heading">Browse popular categories</h2></div>
        <a class="portal-text-link" href="{{ route('jobs.index') }}">All jobs <span aria-hidden="true">→</span></a>
    </div>
    <div class="category-tile-grid">
        @forelse ($categories as $category)
            <a class="category-tile" href="{{ route('jobs.index', ['category' => $category->slug]) }}">
                <span class="category-tile-icon" aria-hidden="true">{{ mb_substr($category->name, 0, 1) }}</span>
                <span class="category-tile-copy"><strong>{{ $category->name }}</strong><small>{{ $category->jobs_count }} open roles</small></span>
                <span class="category-tile-arrow" aria-hidden="true">↗</span>
            </a>
        @empty
            <p class="portal-empty">Job categories will appear here as listings are added.</p>
        @endforelse
    </div>
</section>

<section class="latest-opportunity-layout{{ $training ? ' has-training' : '' }}{{ $latestBlogPosts->isNotEmpty() ? ' has-blog' : '' }}" aria-label="Latest jobs, training, and blog posts">
    <div class="latest-jobs-section">
        <div class="portal-section-heading">
            <div><p class="portal-eyebrow">FRESH OPPORTUNITIES</p><h2 id="latest-jobs-heading">Latest job openings</h2></div>
            <a class="portal-text-link" href="{{ route('jobs.index') }}">View all jobs <span aria-hidden="true">→</span></a>
        </div>
        <div class="job-result-list">
            @forelse ($latestJobs as $job)
                @include('jobs.partials.card', ['job' => $job])
            @empty
                <p class="portal-empty portal-empty-card">No vacancies are published yet. Please check back soon.</p>
            @endforelse
        </div>
    </div>

    @if ($training || $latestBlogPosts->isNotEmpty())
        <div class="home-side-column">
            @if ($training)
                <aside class="training-side-card" aria-labelledby="training-side-heading">
                    @if ($training->bannerMedia() || $training->banner_path)
                        <img class="training-side-banner" src="{{ route('trainings.banner', $training) }}" alt="Banner for {{ $training->title }}" loading="lazy">
                    @elseif ($training->banner_url)
                        <img class="training-side-banner" src="{{ $training->banner_url }}" alt="Banner for {{ $training->title }}" loading="lazy">
                    @else
                        <div class="training-side-banner training-side-banner-placeholder" aria-hidden="true">Upcoming training</div>
                    @endif
                    <p class="portal-eyebrow">UPCOMING TRAINING</p>
                    <div class="training-side-date" aria-label="Starts {{ $training->starts_on->format('F j, Y') }}">
                        <span>{{ $training->starts_on->format('M') }}</span>
                        <strong>{{ $training->starts_on->format('d') }}</strong>
                        <small>{{ $training->starts_on->format('Y') }}</small>
                    </div>
                    <h2 id="training-side-heading">{{ $training->title }}</h2>
                    @if ($training->tagline)
                        <p class="training-side-tagline">{{ $training->tagline }}</p>
                    @endif
                    <dl class="training-side-facts">
                        <div><dt>Sessions</dt><dd>{{ $training->session_count }}</dd></div>
                        <div><dt>Format</dt><dd>{{ $training->venue }}</dd></div>
                    </dl>
                    <a class="portal-button portal-button-full" href="{{ route('trainings.show', $training) }}">View training <span aria-hidden="true">→</span></a>
                    <a class="training-side-all-link" href="{{ route('trainings.index') }}">Browse all trainings</a>
                </aside>
            @endif
            @if ($latestBlogPosts->isNotEmpty())
                <aside class="blog-side-card" aria-labelledby="blog-side-heading">
                    <div class="blog-side-heading">
                        <div><p class="portal-eyebrow">CAREER INSIGHTS</p><h2 id="blog-side-heading">From the blog</h2></div>
                        <a class="blog-side-all-link" href="{{ route('blogs.index') }}">All posts</a>
                    </div>
                    @foreach ($latestBlogPosts as $blogPost)
                        <article class="blog-side-item">
                            @if ($blogPost->bannerMedia() || $blogPost->banner_url)
                                <a class="blog-side-banner" href="{{ route('blogs.show', $blogPost) }}">
                                    <img src="{{ $blogPost->bannerMedia() ? route('blogs.banner', $blogPost) : $blogPost->banner_url }}" alt="" loading="lazy">
                                </a>
                            @endif
                            <p class="blog-card-date">{{ ($blogPost->published_at ?: $blogPost->created_at)->format('M j, Y') }}</p>
                            <h3><a href="{{ route('blogs.show', $blogPost) }}">{{ $blogPost->title }}</a></h3>
                            @if ($blogPost->excerpt)
                                <p>{{ \Illuminate\Support\Str::limit($blogPost->excerpt, 105) }}</p>
                            @endif
                        </article>
                    @endforeach
                </aside>
            @endif
        </div>
    @endif
</section>
@endsection
