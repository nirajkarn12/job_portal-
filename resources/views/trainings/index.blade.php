@extends('layouts.public')

@section('title', 'Professional trainings')

@section('content')
@php
    $trainingPageBanner = $websiteSettings->heroBannerMedia();
@endphp
<section class="training-hero public-page-hero page-banner-heading{{ $trainingPageBanner ? ' has-page-banner' : '' }}">
    @if ($trainingPageBanner)
        <img class="page-heading-banner-image" src="{{ route('website.hero-banner', ['v' => $websiteSettings->heroBannerMedia()?->id]) }}" alt="" aria-hidden="true">
    @endif
    <p class="eyebrow">LEARN AND GROW</p>
    <h1>Professional trainings</h1>
    <p>Practical programs designed to help you build skills and move your career forward.</p>
</section>
<section class="training-card-grid" aria-label="Available trainings">
    @forelse ($trainings as $training)
        <article class="public-training-card">
            <a class="training-card-image" href="{{ route('trainings.show', $training) }}">
                @if ($training->bannerMedia() || $training->banner_path)
                    <img src="{{ route('trainings.banner', ['training' => $training, 'v' => $training->bannerMedia()?->id]) }}" alt="" loading="lazy" decoding="async">
                @elseif ($training->banner_url)
                    <img src="{{ $training->banner_url }}" alt="" loading="lazy" decoding="async">
                @else
                    <span class="training-image-placeholder" aria-hidden="true">Training</span>
                @endif
            </a>
            <div class="training-card-body">
                <p class="eyebrow">{{ $training->starts_on->format('M j, Y') }} · {{ $training->session_count }} sessions</p>
                <h2><a href="{{ route('trainings.show', $training) }}">{{ $training->title }}</a></h2>
                @if ($training->tagline)<p class="training-tagline">{{ $training->tagline }}</p>@endif
                <p class="training-card-trainer">With {{ $training->trainer->name }}</p>
                <a class="text-button" href="{{ route('trainings.show', $training) }}">View details →</a>
            </div>
        </article>
    @empty
        <p class="empty-state">There are no published trainings at the moment.</p>
    @endforelse
</section>
<div class="pagination-wrap">{{ $trainings->links() }}</div>
@endsection
