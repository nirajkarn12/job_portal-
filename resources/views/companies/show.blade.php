@extends('layouts.public')

@section('title', $metaTitle.' | '.$websiteSettings->site_name)
@section('meta_description', $metaDescription)
@section('canonical', $canonicalUrl)

@section('content')
<a class="portal-back-link" href="{{ route('companies.index') }}">← Browse companies</a>
<section class="company-profile-card">
    <div class="company-profile-logo">
        @if ($company->logoMedia() || $company->logo_path)
            <img src="{{ route('companies.logo', ['company' => $company->slug, 'v' => $company->logoMedia()?->id]) }}" alt="{{ $company->name }} logo">
        @elseif ($company->logo_url)
            <img src="{{ $company->logo_url }}" alt="{{ $company->name }} logo">
        @else
            <span class="employer-logo-fallback" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>
        @endif
    </div>
    <div class="company-profile-copy">
        <p class="portal-eyebrow">COMPANY PROFILE</p>
        <h1>{{ $company->name }}</h1>
        <div class="job-result-tags">
            @if ($company->industry)<span>{{ $company->industry }}</span>@endif
            @if ($company->location)<span>{{ $company->location }}</span>@endif
            @if ($company->company_size)<span>{{ $company->company_size }}</span>@endif
        </div>
        @if ($company->website)<a class="portal-text-link" href="{{ $company->website }}" target="_blank" rel="noopener noreferrer">Visit website ↗</a>@endif
    </div>
</section>
@if ($company->description)
    <section class="company-description-card">
        <h2>About {{ $company->name }}</h2>
        <p>{{ $company->description }}</p>
    </section>
@endif
<section class="portal-section company-jobs-section">
    <div class="portal-section-heading"><div><p class="portal-eyebrow">OPEN OPPORTUNITIES</p><h2>Jobs at {{ $company->name }}</h2></div></div>
    <div class="job-result-list">
        @forelse ($jobs as $job)
            @include('jobs.partials.card', ['job' => $job])
        @empty
            <p class="portal-empty portal-empty-card">This company has no current published openings.</p>
        @endforelse
    </div>
    <div class="pagination-wrap">{{ $jobs->links() }}</div>
</section>
@endsection
