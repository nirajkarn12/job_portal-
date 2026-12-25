@extends('layouts.public')

@section('title', $metaTitle.' | '.$websiteSettings->site_name)
@section('meta_description', $metaDescription)
@section('robots', $robots)
@section('canonical', $canonicalUrl)

@section('content')
@php
    $jobsPageBanner = $websiteSettings->heroBannerMedia();
    $categoryFilterBase = array_filter([
        'q' => $filters['q'],
        'location' => $filters['location'],
        'employment_types' => $filters['employment_types'] ?: null,
        'workplace_types' => $filters['workplace_types'] ?: null,
        'seniority_level' => $filters['seniority_level'],
        'experience_required' => $filters['experience_required'],
        'locations' => $filters['locations'] ?: null,
        'salary_min' => $filters['salary_active'] ? $filters['salary_min'] : null,
        'salary_max' => $filters['salary_active'] ? $filters['salary_max'] : null,
    ], fn ($value) => $value !== null && $value !== '' && $value !== []);
    $clearSalaryFilters = array_filter([
        'q' => $filters['q'],
        'location' => $filters['location'],
        'category' => $filters['category'],
        'employment_types' => $filters['employment_types'] ?: null,
        'workplace_types' => $filters['workplace_types'] ?: null,
        'seniority_level' => $filters['seniority_level'],
        'experience_required' => $filters['experience_required'],
        'locations' => $filters['locations'] ?: null,
    ], fn ($value) => $value !== null && $value !== '' && $value !== []);
@endphp
<section class="jobs-page-heading public-page-hero page-banner-heading{{ $jobsPageBanner ? ' has-page-banner' : '' }}">
    @if ($jobsPageBanner)
        <img class="page-heading-banner-image" src="{{ route('website.hero-banner', ['v' => $websiteSettings->heroBannerMedia()?->id]) }}" alt="" aria-hidden="true">
    @endif
    <div class="jobs-page-heading-content">
        <div class="jobs-page-heading-copy">
            <p class="portal-eyebrow">CAREER OPPORTUNITIES</p>
            <h1>{{ $filters['q'] ? 'Jobs for “'.$filters['q'].'”' : 'Find your next job' }}</h1>
            <p>Explore current vacancies and filter by category, employment type, location, experience, or salary.</p>
        </div>
        @if ($sponsoredAdvertisements->has('jobs_title_sidebar'))
            <div class="jobs-title-advertisements">
                @foreach ($sponsoredAdvertisements->get('jobs_title_sidebar') as $sponsoredAdvertisement)
                    @include('jobs.partials.sponsored-advertisement', ['advertisement' => $sponsoredAdvertisement, 'placement' => 'jobs_title_sidebar'])
                @endforeach
            </div>
        @endif
    </div>
    @include('jobs.partials.search-form', ['filters' => $filters])
</section>
<div class="jobs-page-layout">
    <details class="jobs-filter-sidebar" open data-jobs-filter>
        <summary><h2>Popular categories</h2><span class="jobs-filter-chevron" aria-hidden="true"></span></summary>
        <div class="jobs-filter-content" id="job-category-filter">
            <a class="filter-category-link {{ $filters['category'] === '' ? 'selected' : '' }}" href="{{ route('jobs.index', $categoryFilterBase) }}">All categories</a>
            @foreach ($categories as $category)
                <a class="filter-category-link {{ $filters['category'] === $category->slug ? 'selected' : '' }}" href="{{ route('jobs.index', array_merge($categoryFilterBase, ['category' => $category->slug])) }}">
                    <span>{{ $category->name }}</span><small>{{ $category->jobs_count }}</small>
                </a>
            @endforeach
            <form class="jobs-sidebar-filter-form" method="GET" action="{{ route('jobs.index') }}" data-salary-filter>
                @foreach (['q', 'location', 'category'] as $name)
                    @if ($filters[$name] !== '')
                        <input type="hidden" name="{{ $name }}" value="{{ $filters[$name] }}">
                    @endif
                @endforeach
                <fieldset class="jobs-filter-group" id="job-location-filter">
                    <legend>Job location</legend>
                    <div class="jobs-filter-checkbox-list">
                        @forelse ($locationsList as $jobLocation)
                            <label><input type="checkbox" name="locations[]" value="{{ $jobLocation }}" @checked(in_array($jobLocation, $filters['locations'], true))><span>{{ $jobLocation }}</span></label>
                        @empty
                            <p class="jobs-filter-empty">No locations available.</p>
                        @endforelse
                    </div>
                </fieldset>
                <fieldset class="jobs-filter-group">
                    <legend>Employment type</legend>
                    <div class="jobs-filter-checkbox-list">
                        @foreach (\App\Models\Job::EMPLOYMENT_TYPES as $employmentType)
                            <label><input type="checkbox" name="employment_types[]" value="{{ $employmentType }}" @checked(in_array($employmentType, $filters['employment_types'], true))><span>{{ \Illuminate\Support\Str::headline($employmentType) }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="jobs-filter-group">
                    <legend>Location type</legend>
                    <div class="jobs-filter-checkbox-list">
                        @foreach (\App\Models\Job::WORKPLACE_TYPES as $workplaceType)
                            <label><input type="checkbox" name="workplace_types[]" value="{{ $workplaceType }}" @checked(in_array($workplaceType, $filters['workplace_types'], true))><span>{{ $workplaceType === 'onsite' ? 'On-site' : \Illuminate\Support\Str::headline($workplaceType) }}</span></label>
                        @endforeach
                    </div>
                </fieldset>
                <fieldset class="jobs-filter-group">
                    <legend>Experience</legend>
                    <label class="jobs-filter-select-label" for="seniority_level">Experience level</label>
                    <select id="seniority_level" name="seniority_level" class="jobs-filter-select">
                        <option value="">All levels</option>
                        @foreach (\App\Models\Job::SENIORITY_LEVELS as $seniorityLevel)
                            <option value="{{ $seniorityLevel }}" @selected($filters['seniority_level'] === $seniorityLevel)>{{ \Illuminate\Support\Str::headline($seniorityLevel) }}</option>
                        @endforeach
                    </select>
                    <label class="jobs-filter-select-label" for="experience_required">Experience required</label>
                    <select id="experience_required" name="experience_required" class="jobs-filter-select">
                        <option value="">Any requirement</option>
                        @foreach ($experienceOptions as $experienceOption)
                            <option value="{{ $experienceOption }}" @selected($filters['experience_required'] === $experienceOption)>{{ $experienceOption }}</option>
                        @endforeach
                    </select>
                </fieldset>
                <fieldset class="jobs-filter-group jobs-salary-filter">
                    <legend>Salary</legend>
                    <p>Enter range (monthly NPR; maximum includes higher salaries)</p>
                    <label class="salary-filter-label" for="salary_min">Minimum salary</label>
                    <div class="salary-filter-control">
                        <input id="salary_min" name="salary_min" type="range" min="0" max="{{ $salarySliderMaximum }}" step="1000" value="{{ $filters['salary_min'] }}">
                        <input type="number" min="0" max="{{ $salarySliderMaximum }}" step="1000" value="{{ $filters['salary_min'] }}" data-salary-min-value aria-label="Enter minimum monthly salary in NPR">
                    </div>
                    <label class="salary-filter-label" for="salary_max">
                        <span>Maximum salary</span>
                        <small>NRs. {{ number_format($salarySliderMaximum) }}+</small>
                    </label>
                    <div class="salary-filter-control">
                        <input id="salary_max" name="salary_max" type="range" min="0" max="{{ $salarySliderMaximum }}" step="1000" value="{{ $filters['salary_max'] }}">
                        <input type="number" min="0" max="{{ $salarySliderMaximum }}" step="1000" value="{{ $filters['salary_max'] }}" data-salary-max-value aria-label="Enter maximum monthly salary in NPR">
                    </div>
                </fieldset>
                <button class="salary-filter-submit" type="submit">Apply filters</button>
                @if ($filters['salary_active'])
                    <a class="salary-filter-clear" href="{{ route('jobs.index', $clearSalaryFilters) }}">Clear salary filter</a>
                @endif
            </form>
            <div class="jobs-sidebar-tip"><strong>Searching for a new path?</strong><p>Try a different title, skill, or location to see more opportunities.</p></div>
        </div>
    </details>
    <section class="jobs-results" aria-label="Job search results">
        <div class="jobs-results-heading">
            <div><h2>{{ $jobs->total() }} {{ \Illuminate\Support\Str::plural('job', $jobs->total()) }} found</h2><p>New opportunities from employers across Nepal.</p></div>
            @if ($filters['q'] || $filters['location'] || $filters['category'] || $filters['employment_types'] || $filters['workplace_types'] || $filters['seniority_level'] || $filters['experience_required'] || $filters['locations'] || $filters['salary_active'])
                <a class="clear-filters-link" href="{{ route('jobs.index') }}">Clear filters</a>
            @endif
        </div>
        <div class="job-result-list">
            @forelse ($jobs as $job)
                @include('jobs.partials.card', ['job' => $job])
            @empty
                <div class="portal-empty portal-empty-card"><strong>No matching jobs found.</strong><p>Try changing your search terms or browse all current vacancies.</p><a class="portal-text-link" href="{{ route('jobs.index') }}">Browse all jobs →</a></div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $jobs->links() }}</div>
    </section>
</div>
@if ($matchingCompanies->isNotEmpty())
    <section class="portal-section home-company-section jobs-company-section" aria-labelledby="job-index-company-heading">
        <div class="portal-section-heading">
            <div>
                <p class="portal-eyebrow">EMPLOYERS AND OPPORTUNITIES</p>
                <h2 id="job-index-company-heading">Companies and their open jobs</h2>
            </div>
            <a class="portal-text-link" href="{{ route('companies.index') }}">All companies <span aria-hidden="true">→</span></a>
        </div>
        <div class="home-company-grid">
            @foreach ($matchingCompanies as $company)
                @include('jobs.partials.company-opportunity-card', ['company' => $company])
            @endforeach
        </div>
    </section>
@endif
@endsection
