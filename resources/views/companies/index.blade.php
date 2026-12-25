@extends('layouts.public')

@section('title', $metaTitle.' | '.$websiteSettings->site_name)
@section('meta_description', $metaDescription)
@section('robots', $robots)
@section('canonical', $canonicalUrl)

@section('content')
<section class="jobs-page-heading">
    <p class="portal-eyebrow">EMPLOYERS AND OPPORTUNITIES</p>
    <h1>Explore companies</h1>
    <p>Get to know employers and find out who is hiring.</p>
    <form class="company-search-form" method="GET" action="{{ route('companies.index') }}">
        <label class="sr-only" for="company-search">Search companies</label>
        <input id="company-search" name="q" value="{{ $keyword }}" placeholder="Search company names">
        <button class="job-search-submit" type="submit">Search companies <span aria-hidden="true">→</span></button>
    </form>
</section>
<section class="company-directory-grid">
    @forelse ($companies as $company)
        <a class="company-directory-card" href="{{ route('companies.show', ['company' => $company->slug]) }}">
            <span class="company-directory-logo">
                @if ($company->logoMedia() || $company->logo_path)
                    <img src="{{ route('companies.logo', ['company' => $company->slug, 'v' => $company->logoMedia()?->id]) }}" alt="{{ $company->name }} logo" loading="lazy" decoding="async">
                @elseif ($company->logo_url)
                    <img src="{{ $company->logo_url }}" alt="{{ $company->name }} logo" loading="lazy" decoding="async">
                @else
                    <span class="employer-logo-fallback" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>
                @endif
            </span>
            <strong>{{ $company->name }}</strong>
            <span>{{ $company->industry ?: $company->location ?: 'Employer' }}</span>
            <small>{{ $company->jobs_count }} open {{ \Illuminate\Support\Str::plural('role', $company->jobs_count) }}</small>
        </a>
    @empty
        <p class="portal-empty portal-empty-card">No companies match your search.</p>
    @endforelse
</section>
<div class="pagination-wrap">{{ $companies->links() }}</div>
@endsection
