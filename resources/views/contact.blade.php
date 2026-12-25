@extends('layouts.public')

@section('title', 'Contact '.$websiteSettings->site_name)
@section('meta_description', 'Contact '.$websiteSettings->site_name.' for help and enquiries.')
@section('canonical', route('contact'))

@section('content')
@php($contactPageBanner = $websiteSettings->contactPageBannerMedia())
<section class="contact-page" aria-labelledby="contact-page-title">
    <div class="contact-page-heading public-page-hero page-banner-heading{{ $contactPageBanner ? ' has-page-banner' : '' }}">
        @if ($contactPageBanner)
            <img class="page-heading-banner-image" src="{{ route('website.contact-banner', ['v' => $websiteSettings->contactPageBannerMedia()?->id]) }}" alt="" aria-hidden="true">
        @endif
        <p class="portal-eyebrow">WE’RE HERE TO HELP</p>
        <h1 id="contact-page-title">Contact us</h1>
        <p>Get in touch with our team using the details below.</p>
    </div>
    <div class="contact-content-grid">
        <section class="contact-details-card" aria-labelledby="contact-details-heading">
            <h2 id="contact-details-heading">Contact details</h2>
            <div class="contact-detail-list">
                @if ($websiteSettings->contact_email)
                    <a class="contact-detail" href="mailto:{{ $websiteSettings->contact_email }}">
                        <svg class="contact-detail-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <span class="contact-detail-copy"><strong>Email</strong><span>{{ $websiteSettings->contact_email }}</span></span>
                    </a>
                @endif
                @if ($websiteSettings->contact_phone)
                    <a class="contact-detail" href="tel:{{ $websiteSettings->contact_phone }}">
                        <svg class="contact-detail-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.2 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.96.36 1.9.7 2.79a2 2 0 0 1-.45 2.11L8.1 9.87a16 16 0 0 0 6 6l1.25-1.25a2 2 0 0 1 2.11-.45c.89.34 1.83.58 2.79.7A2 2 0 0 1 22 16.92z"/></svg>
                        <span class="contact-detail-copy"><strong>Phone</strong><span>{{ $websiteSettings->contact_phone }}</span></span>
                    </a>
                @endif
                @if ($websiteSettings->contact_address)
                    <div class="contact-detail">
                        <svg class="contact-detail-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span class="contact-detail-copy"><strong>Address</strong><span>{{ $websiteSettings->contact_address }}</span></span>
                    </div>
                @endif
                @unless ($websiteSettings->contact_email || $websiteSettings->contact_phone || $websiteSettings->contact_address)
                    <p class="contact-empty">Contact details will be added soon.</p>
                @endunless
            </div>
        </section>
        <section class="contact-map-card" aria-labelledby="contact-map-heading">
            <h2 id="contact-map-heading">Find us</h2>
            <iframe
                class="contact-map-frame"
                src="https://maps.google.com/maps?q={{ urlencode($websiteSettings->contact_map_location ?: 'Nepal') }}&amp;output=embed"
                title="Map showing {{ $websiteSettings->contact_map_location ?: 'Nepal' }}"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen>
            </iframe>
        </section>
    </div>
</section>
@endsection
