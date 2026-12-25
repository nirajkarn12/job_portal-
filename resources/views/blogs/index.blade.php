@extends('layouts.public')

@section('title', 'Career blog')
@section('meta_description', 'Career advice, insights, and updates from Nepal Job Portal.')
@section('canonical', route('blogs.index'))

@section('content')
@php($blogIndexBanner = $websiteSettings->blogIndexBannerMedia())
<section class="blog-page-heading public-page-hero page-banner-heading{{ $blogIndexBanner ? ' has-page-banner' : '' }}">
    @if ($blogIndexBanner)
        <img class="page-heading-banner-image" src="{{ route('website.blog-index-banner', ['v' => $websiteSettings->blogIndexBannerMedia()?->id]) }}" alt="" aria-hidden="true">
    @endif
    <p class="portal-eyebrow">INSIGHTS AND ADVICE</p>
    <h1>Career blog</h1>
    <p>Ideas and guidance to help you move forward in your career.</p>
</section>
<section class="blog-card-grid" aria-label="Published blog posts">
    @forelse ($blogPosts as $blogPost)
        <article class="blog-card">
            @if ($blogPost->bannerMedia() || $blogPost->banner_url)
                <a class="blog-card-banner" href="{{ route('blogs.show', $blogPost) }}">
                    <img src="{{ $blogPost->bannerMedia() ? route('blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()->id]) : $blogPost->banner_url }}" alt="" loading="lazy">
                </a>
            @endif
            <p class="blog-card-date">{{ ($blogPost->published_at ?: $blogPost->created_at)->format('M j, Y') }}</p>
            <h2><a href="{{ route('blogs.show', $blogPost) }}">{{ $blogPost->title }}</a></h2>
            @if ($blogPost->excerpt)
                <p class="blog-card-excerpt">{{ $blogPost->excerpt }}</p>
            @endif
            <a class="portal-text-link" href="{{ route('blogs.show', $blogPost) }}">Read article <span aria-hidden="true">→</span></a>
        </article>
    @empty
        <p class="portal-empty portal-empty-card">No blog posts are published yet. Please check back soon.</p>
    @endforelse
</section>
<div class="pagination-wrap">{{ $blogPosts->links() }}</div>
@endsection
