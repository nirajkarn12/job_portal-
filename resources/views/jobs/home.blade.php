@extends('layouts.public')

@section('title', $websiteSettings->meta_title ?: 'Find Jobs in Nepal')
@section('meta_description', $websiteSettings->meta_description ?: 'Explore current vacancies, search by role and location, and connect with employers across Nepal.')
@section('canonical', route('home'))

@section('content')
@php($heroForeground = $websiteSettings->heroForegroundMedia())
<section class="job-hero{{ $websiteSettings->heroBannerMedia() ? ' has-hero-image' : '' }}{{ $heroForeground ? ' has-hero-foreground' : '' }}" aria-labelledby="homepage-hero-title">
    @if ($websiteSettings->heroBannerMedia())
        <img class="job-hero-image" src="{{ route('website.hero-banner', ['v' => $websiteSettings->heroBannerMedia()->id]) }}" alt="" fetchpriority="high" decoding="async">
    @endif
    <div class="job-hero-shade" aria-hidden="true"></div>
    @if ($heroForeground)
        <img class="job-hero-foreground-image" src="{{ route('website.hero-foreground', ['v' => $heroForeground->id]) }}" alt="" aria-hidden="true" fetchpriority="high" decoding="async">
    @endif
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

@if ($sponsoredAdvertisements->has('home_location_heading'))
    <div class="home-location-sponsored-slot" aria-label="Sponsored advertisements">
        @foreach ($sponsoredAdvertisements->get('home_location_heading') as $sponsoredAdvertisement)
            @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'home_location_heading'])
        @endforeach
    </div>
@endif

<section class="latest-opportunity-layout{{ $training ? ' has-training' : '' }}{{ $latestBlogPosts->isNotEmpty() ? ' has-blog' : '' }}{{ $sponsoredAdvertisements->has('home_jobs_sidebar') ? ' has-sponsored-ad' : '' }}" aria-label="Latest jobs, training, and blog posts">
    <div class="latest-jobs-section">
        <div class="portal-section-heading">
            <div><p class="portal-eyebrow">FRESH OPPORTUNITIES</p><h2 id="latest-jobs-heading">Latest job openings</h2></div>
            <a class="portal-text-link" href="{{ route('jobs.index') }}">View all jobs <span aria-hidden="true">→</span></a>
        </div>
        <div class="job-result-list home-latest-job-grid">
            @forelse ($latestJobs as $job)
                @include('jobs.partials.card', ['job' => $job, 'compactActions' => true])
            @empty
                <p class="portal-empty portal-empty-card">No vacancies are published yet. Please check back soon.</p>
            @endforelse
        </div>
    </div>

    @if ($training || $latestBlogPosts->isNotEmpty() || $sponsoredAdvertisements->has('home_jobs_sidebar'))
        <div class="home-side-column">
            @if ($sponsoredAdvertisements->has('home_jobs_sidebar'))
                <div class="home-sponsored-ad-sidebar" aria-label="Sponsored advertisements">
                    @foreach ($sponsoredAdvertisements->get('home_jobs_sidebar') as $sponsoredAdvertisement)
                        @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'home_jobs_sidebar'])
                    @endforeach
                </div>
            @endif
            @if ($training)
                <aside class="training-side-card" aria-labelledby="training-side-heading">
                    @if ($training->bannerMedia() || $training->banner_path)
                        <img class="training-side-banner" src="{{ route('trainings.banner', ['training' => $training, 'v' => $training->bannerMedia()?->id]) }}" alt="Banner for {{ $training->title }}" loading="lazy">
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
                                    <img src="{{ $blogPost->bannerMedia() ? route('blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()?->id]) : $blogPost->banner_url }}" alt="" loading="lazy">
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

@if ($companies->isNotEmpty())
    @php($activeBrowseTab = in_array(request('tab'), ['Individual', 'ByCompany', 'ByIndustry', 'ByLocation'], true) ? request('tab') : 'ByCompany')
    <section class="portal-section home-company-section" aria-labelledby="home-company-heading">
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">EMPLOYERS AND OPPORTUNITIES</p>
                <h2 id="home-company-heading">Companies and their open jobs</h2>
            </div>
            <a class="portal-text-link" href="{{ route('companies.index') }}">All companies <span aria-hidden="true">→</span></a>
        </div>
        <nav class="home-browse-tabs" aria-label="Browse jobs" role="tablist" data-home-browse-tabs>
            <button id="home-browse-tab-individual" type="button" role="tab" data-home-browse-tab="Individual" aria-controls="home-browse-panel-individual" aria-selected="{{ $activeBrowseTab === 'Individual' ? 'true' : 'false' }}" tabindex="{{ $activeBrowseTab === 'Individual' ? '0' : '-1' }}">Individual Jobs</button>
            <button id="home-browse-tab-company" type="button" role="tab" data-home-browse-tab="ByCompany" aria-controls="home-browse-panel-company" aria-selected="{{ $activeBrowseTab === 'ByCompany' ? 'true' : 'false' }}" tabindex="{{ $activeBrowseTab === 'ByCompany' ? '0' : '-1' }}">Jobs By Company</button>
            <button id="home-browse-tab-industry" type="button" role="tab" data-home-browse-tab="ByIndustry" aria-controls="home-browse-panel-industry" aria-selected="{{ $activeBrowseTab === 'ByIndustry' ? 'true' : 'false' }}" tabindex="{{ $activeBrowseTab === 'ByIndustry' ? '0' : '-1' }}">Jobs By Industry</button>
            <button id="home-browse-tab-location" type="button" role="tab" data-home-browse-tab="ByLocation" aria-controls="home-browse-panel-location" aria-selected="{{ $activeBrowseTab === 'ByLocation' ? 'true' : 'false' }}" tabindex="{{ $activeBrowseTab === 'ByLocation' ? '0' : '-1' }}">Jobs By Location</button>
        </nav>
        <div class="home-browse-panels">
            <section id="home-browse-panel-individual" class="home-browse-panel" role="tabpanel" aria-labelledby="home-browse-tab-individual" data-home-browse-panel="Individual" tabindex="0" @if ($activeBrowseTab !== 'Individual') hidden @endif>
                <div class="home-browse-job-grid">
                    @forelse ($browseJobs as $job)
                        @include('jobs.partials.home-browse-job-card', ['job' => $job])
                    @empty
                        <p class="portal-empty portal-empty-card">No vacancies are published yet. Please check back soon.</p>
                    @endforelse
                </div>
            </section>
            <section id="home-browse-panel-company" class="home-browse-panel" role="tabpanel" aria-labelledby="home-browse-tab-company" data-home-browse-panel="ByCompany" tabindex="0" @if ($activeBrowseTab !== 'ByCompany') hidden @endif>
                <div class="home-company-grid">
                    @foreach ($companies as $company)
                        @include('jobs.partials.company-opportunity-card', ['company' => $company])
                    @endforeach
                </div>
            </section>
            <section id="home-browse-panel-industry" class="home-browse-panel" role="tabpanel" aria-labelledby="home-browse-tab-industry" data-home-browse-panel="ByIndustry" tabindex="0" @if ($activeBrowseTab !== 'ByIndustry') hidden @endif>
                <div class="home-browse-group-grid">
                    @forelse ($browseCategories as $category)
                        <article class="home-browse-group">
                            <div class="home-browse-group-heading">
                                <h3><a href="{{ route('jobs.index', ['category' => $category->slug]) }}">{{ $category->name }}</a></h3>
                                <span>{{ $category->jobs_count }} {{ \Illuminate\Support\Str::plural('job', $category->jobs_count) }}</span>
                            </div>
                            <div class="home-browse-group-jobs">
                                @foreach ($category->jobs as $job)
                                    @include('jobs.partials.home-browse-job-card', ['job' => $job])
                                @endforeach
                            </div>
                            <a class="home-browse-more" href="{{ route('jobs.index', ['category' => $category->slug]) }}">View all jobs <span aria-hidden="true">→</span></a>
                        </article>
                    @empty
                        <p class="portal-empty portal-empty-card">Industry listings will appear here as jobs are added.</p>
                    @endforelse
                </div>
            </section>
            <section id="home-browse-panel-location" class="home-browse-panel" role="tabpanel" aria-labelledby="home-browse-tab-location" data-home-browse-panel="ByLocation" tabindex="0" @if ($activeBrowseTab !== 'ByLocation') hidden @endif>
                <div class="home-browse-group-grid">
                    @forelse ($popularLocations as $popularLocation)
                        @php($locationJobs = $jobsByLocation->get($popularLocation->location, collect()))
                        <article class="home-browse-group">
                            <div class="home-browse-group-heading">
                                <h3><a href="{{ route('jobs.index', ['location' => $popularLocation->location]) }}">{{ $popularLocation->location }}</a></h3>
                                <span>{{ $popularLocation->jobs_count }} {{ \Illuminate\Support\Str::plural('job', $popularLocation->jobs_count) }}</span>
                            </div>
                            <div class="home-browse-group-jobs">
                                @foreach ($locationJobs as $job)
                                    @include('jobs.partials.home-browse-job-card', ['job' => $job])
                                @endforeach
                            </div>
                            <a class="home-browse-more" href="{{ route('jobs.index', ['location' => $popularLocation->location]) }}">View all jobs <span aria-hidden="true">→</span></a>
                        </article>
                    @empty
                        <p class="portal-empty portal-empty-card">Location listings will appear here as jobs are added.</p>
                    @endforelse
                </div>
            </section>
        </div>
    </section>
@endif

@foreach ($sponsoredAdvertisements->get('before_next_step', collect()) as $sponsoredAdvertisement)
    @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'before_next_step'])
@endforeach

<section class="portal-section home-training-section" aria-labelledby="upcoming-trainings-heading">
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">LEARN AND GROW</p>
                <h2 id="upcoming-trainings-heading">Upcoming training programs</h2>
            </div>
            <a class="portal-text-link" href="{{ route('trainings.index') }}">All trainings <span aria-hidden="true">→</span></a>
        </div>
        @if ($upcomingTrainings->isNotEmpty())
            <div class="home-training-carousel" data-home-training-carousel>
                <button class="home-training-carousel-control" type="button" data-home-training-previous aria-label="Previous trainings" disabled>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path></svg>
                </button>
                <div id="home-training-track" class="home-training-carousel-track" data-home-training-track tabindex="0" role="region" aria-label="Upcoming trainings">
                    @foreach ($upcomingTrainings as $upcomingTraining)
                        <article class="home-training-card">
                            <a class="home-training-card-image" href="{{ route('trainings.show', $upcomingTraining) }}" aria-label="View {{ $upcomingTraining->title }}">
                                @if ($upcomingTraining->bannerMedia() || $upcomingTraining->banner_path)
                                    <img src="{{ route('trainings.banner', ['training' => $upcomingTraining, 'v' => $upcomingTraining->bannerMedia()?->id]) }}" alt="" loading="lazy">
                                @elseif ($upcomingTraining->banner_url)
                                    <img src="{{ $upcomingTraining->banner_url }}" alt="" loading="lazy">
                                @else
                                    <span class="home-training-image-placeholder" aria-hidden="true">Upcoming training</span>
                                @endif
                            </a>
                            <div class="home-training-card-body">
                                <p class="home-training-card-meta">{{ $upcomingTraining->starts_on->format('M j, Y') }} <span aria-hidden="true">·</span> {{ $upcomingTraining->session_count }} sessions</p>
                                <h3><a href="{{ route('trainings.show', $upcomingTraining) }}">{{ $upcomingTraining->title }}</a></h3>
                                @if ($upcomingTraining->tagline)
                                    <p class="home-training-card-tagline">{{ $upcomingTraining->tagline }}</p>
                                @endif
                                <div class="home-training-card-footer">
                                    <span>With {{ $upcomingTraining->trainer->name }}</span>
                                    <a href="{{ route('trainings.show', $upcomingTraining) }}">Details <span aria-hidden="true">→</span></a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
                <button class="home-training-carousel-control" type="button" data-home-training-next aria-label="Next trainings">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </button>
            </div>
        @else
            <p class="home-training-empty">No upcoming trainings yet. <a href="{{ route('trainings.index') }}">Browse all trainings <span aria-hidden="true">→</span></a></p>
        @endif
</section>

@foreach ($sponsoredAdvertisements->get('after_next_step', collect()) as $sponsoredAdvertisement)
    @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'after_next_step'])
@endforeach
@endsection
