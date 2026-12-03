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

@if ($companies->isNotEmpty() || $sponsoredAdvertisements->has('home_company_marquee'))
    <section class="top-employers-section" id="top-employers" aria-labelledby="top-employers-heading">
        <div class="portal-section-heading">
        
            <a class="portal-text-link" href="{{ route('companies.index') }}">View all companies <span aria-hidden="true">→</span></a>
        </div>
        @if ($sponsoredAdvertisements->has('home_company_marquee'))
            @foreach ($sponsoredAdvertisements->get('home_company_marquee') as $sponsoredAdvertisement)
                @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'home_company_marquee'])
            @endforeach
        @else
            <div class="employer-marquee" aria-label="Active companies">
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
        @endif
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
                @if ($category->imageMedia())
                    <img class="category-tile-icon category-tile-image" src="{{ route('job-categories.image', $category) }}" alt="" loading="lazy">
                @else
                    <span class="category-tile-icon" aria-hidden="true">{{ mb_substr($category->name, 0, 1) }}</span>
                @endif
                <span class="category-tile-copy"><strong>{{ $category->name }}</strong><small>{{ $category->jobs_count }} open roles</small></span>
                <span class="category-tile-arrow" aria-hidden="true">↗</span>
            </a>
        @empty
            <p class="portal-empty">Job categories will appear here as listings are added.</p>
        @endforelse
    </div>
</section>

@if ($popularLocations->isNotEmpty())
    <section class="portal-section home-location-section" aria-labelledby="home-location-heading">
        @if ($sponsoredAdvertisements->has('home_location_heading'))
            <div class="home-location-sponsored-slot">
                @foreach ($sponsoredAdvertisements->get('home_location_heading') as $sponsoredAdvertisement)
                    @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'home_location_heading'])
                @endforeach
            </div>
        @endif
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">EXPLORE BY LOCATION</p>
                <h2 id="home-location-heading">Find jobs near you</h2>
            </div>
            <a class="portal-text-link" href="{{ route('jobs.index') }}">View all jobs <span aria-hidden="true">→</span></a>
        </div>
        <div class="home-location-grid">
            @foreach ($popularLocations as $popularLocation)
                @php($locationImage = $locationImages->get(mb_strtolower(trim($popularLocation->location))))
                <a class="home-location-card" href="{{ route('jobs.index', ['location' => $popularLocation->location]) }}">
                    @if ($locationImage && $locationImage->imageMedia())
                        <img class="home-location-image" src="{{ route('location-images.image', $locationImage) }}" alt="" loading="lazy">
                    @else
                        <span class="home-location-image-fallback" aria-hidden="true">{{ mb_substr($popularLocation->location, 0, 1) }}</span>
                    @endif
                    <span class="home-location-copy"><strong>{{ $popularLocation->location }}</strong><small>{{ $popularLocation->jobs_count }} {{ \Illuminate\Support\Str::plural('job', $popularLocation->jobs_count) }}</small></span>
                    <span aria-hidden="true">→</span>
                </a>
            @endforeach
        </div>
    </section>
@endif

<section class="latest-opportunity-layout{{ $training ? ' has-training' : '' }}{{ $latestBlogPosts->isNotEmpty() ? ' has-blog' : '' }}{{ $sponsoredAdvertisements->has('home_jobs_sidebar') ? ' has-home-sidebar' : '' }}" aria-label="Latest jobs, training, and blog posts">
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

    @if ($training || $latestBlogPosts->isNotEmpty() || $sponsoredAdvertisements->has('home_jobs_sidebar'))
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
            @foreach ($sponsoredAdvertisements->get('home_jobs_sidebar', collect()) as $sponsoredAdvertisement)
                @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'home_jobs_sidebar'])
            @endforeach
        </div>
    @endif
</section>

@if ($companies->isNotEmpty())
    <section class="portal-section home-company-section" aria-labelledby="home-company-heading">
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">EMPLOYERS AND OPPORTUNITIES</p>
                <h2 id="home-company-heading">Companies and their open jobs</h2>
            </div>
            <a class="portal-text-link" href="{{ route('companies.index') }}">All companies <span aria-hidden="true">→</span></a>
        </div>
        <div class="home-company-grid">
            @foreach ($companies as $company)
                @include('jobs.partials.company-opportunity-card', ['company' => $company])
            @endforeach
        </div>
    </section>
@endif

@guest
    @foreach ($sponsoredAdvertisements->get('before_next_step', collect()) as $sponsoredAdvertisement)
        @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'before_next_step'])
    @endforeach
    <section class="portal-section home-audience-section" aria-labelledby="home-audience-heading">
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">YOUR NEXT STEP</p>
                <h2 id="home-audience-heading">Find opportunities. Hire with confidence.</h2>
            </div>
        </div>
        <div class="home-audience-grid">
            <a class="home-audience-card home-audience-candidate" href="{{ route('account.register', ['type' => 'candidate']) }}">
                <span class="home-audience-art" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="11" y="5" width="26" height="38" rx="4"></rect>
                        <path d="M18 15h12M18 21h12M18 27h6"></path>
                        <circle cx="32" cy="33" r="7"></circle>
                        <path d="m29 33 2 2 4-4"></path>
                    </svg>
                </span>
                <span class="home-audience-copy">
                    <span class="home-audience-label">FOR JOB SEEKERS</span>
                    <strong>Find your next opportunity</strong>
                    <span>Create a profile and keep track of roles that fit your goals.</span>
                    <span class="home-audience-action">Join as a job seeker <span aria-hidden="true">→</span></span>
                </span>
            </a>
            <a class="home-audience-card home-audience-employer" href="{{ route('account.register', ['type' => 'employer']) }}">
                <span class="home-audience-art" aria-hidden="true">
                    <svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 42V12a3 3 0 0 1 3-3h19a3 3 0 0 1 3 3v30M4 42h40M15 17h4m-4 7h4m-4 7h4m5-14h3m-3 7h3m-3 7h3"></path>
                        <path d="M32 23h7a3 3 0 0 1 3 3v16M35 31h1m-1 6h1"></path>
                    </svg>
                </span>
                <span class="home-audience-copy">
                    <span class="home-audience-label">FOR EMPLOYERS</span>
                    <strong>Meet your next great hire</strong>
                    <span>Set up an employer account to publish vacancies and manage applicants.</span>
                    <span class="home-audience-action">Create an employer account <span aria-hidden="true">→</span></span>
                </span>
            </a>
        </div>
    </section>
    @foreach ($sponsoredAdvertisements->get('after_next_step', collect()) as $sponsoredAdvertisement)
        @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'after_next_step'])
    @endforeach
@endguest
@endsection
