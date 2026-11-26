@extends('layouts.public')

@section('title', $metaTitle.' | '.$websiteSettings->site_name)
@section('meta_description', $metaDescription)
@section('robots', $robots)
@section('canonical', $canonicalUrl)

@section('content')
<section class="jobs-page-heading">
    <p class="portal-eyebrow">CAREER OPPORTUNITIES</p>
    <h1>{{ $filters['q'] ? 'Jobs for “'.$filters['q'].'”' : 'Find your next job' }}</h1>
    <p>Explore current vacancies and narrow results by location or category.</p>
    @include('jobs.partials.search-form', ['filters' => $filters])
</section>
<div class="jobs-page-layout">
    <details class="jobs-filter-sidebar" open data-jobs-filter>
        <summary><h2>Popular categories</h2><span class="jobs-filter-chevron" aria-hidden="true"></span></summary>
        <div class="jobs-filter-content">
            <a class="filter-category-link {{ $filters['category'] === '' ? 'selected' : '' }}" href="{{ route('jobs.index', array_filter(['q' => $filters['q'], 'location' => $filters['location']])) }}">All categories</a>
            @foreach ($categories as $category)
                <a class="filter-category-link {{ $filters['category'] === $category->slug ? 'selected' : '' }}" href="{{ route('jobs.index', array_filter(['q' => $filters['q'], 'location' => $filters['location'], 'category' => $category->slug])) }}">
                    <span>{{ $category->name }}</span><small>{{ $category->jobs_count }}</small>
                </a>
            @endforeach
            <div class="jobs-sidebar-tip"><strong>Searching for a new path?</strong><p>Try a different title, skill, or location to see more opportunities.</p></div>
        </div>
    </details>
    <section class="jobs-results" aria-label="Job search results">
        <div class="jobs-results-heading">
            <div><h2>{{ $jobs->total() }} {{ \Illuminate\Support\Str::plural('job', $jobs->total()) }} found</h2><p>New opportunities from employers across Nepal.</p></div>
            @if ($filters['q'] || $filters['location'] || $filters['category'])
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
@endsection
