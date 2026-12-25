@extends('layouts.public')

@section('title', $blogPost->title)
@section('meta_description', $metaDescription)
@section('canonical', route('blogs.show', $blogPost))

@section('content')
<a class="portal-back-link" href="{{ route('blogs.index') }}">← All blog posts</a>
<div class="blog-detail-layout">
    <article class="blog-article">
        @if ($blogPost->bannerMedia() || $blogPost->banner_url)
            <div class="blog-article-banner">
                <img src="{{ $blogPost->bannerMedia() ? route('blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()->id]) : $blogPost->banner_url }}" alt="Banner for {{ $blogPost->title }}" decoding="async">
            </div>
        @endif
        <header class="blog-article-heading">
            <h1>{{ $blogPost->title }}</h1>
            @if ($blogPost->excerpt)<p>{{ $blogPost->excerpt }}</p>@endif
            <div class="blog-article-meta">
                <span>Category:
                    @if ($blogPost->category_url)
                        <a href="{{ $blogPost->category_url }}" target="_blank" rel="noopener noreferrer">{{ $blogPost->category_name }}</a>
                    @else
                        {{ $blogPost->category_name }}
                    @endif
                </span>
                <span>Date: {{ ($blogPost->published_at ?: $blogPost->created_at)->format('M j, Y') }}</span>
                <span>Total Views: {{ number_format($blogPost->view_count) }}</span>
                <nav class="blog-share-buttons" aria-label="Share this blog post">
                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blogs.show', $blogPost)) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Facebook" title="Share on Facebook">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.6 1.6-1.6h1.7V3.8c-.3 0-1.3-.1-2.5-.1-2.5 0-4.2 1.5-4.2 4.3V10H7.3v3h2.8v8z"/></svg>
                    </a>
                    <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('blogs.show', $blogPost)) }}&amp;text={{ urlencode($blogPost->title) }}" target="_blank" rel="noopener noreferrer" aria-label="Share on Twitter" title="Share on Twitter">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path fill="currentColor" d="M23.4 4.8a9.2 9.2 0 0 1-2.7.7 4.7 4.7 0 0 0 2-2.6 9.4 9.4 0 0 1-3 1.1 4.7 4.7 0 0 0-8.1 4.3A13.3 13.3 0 0 1 2 3.4a4.7 4.7 0 0 0 1.5 6.3 4.7 4.7 0 0 1-2.1-.6v.1a4.7 4.7 0 0 0 3.8 4.6 4.7 4.7 0 0 1-2.1.1 4.7 4.7 0 0 0 4.4 3.3A9.4 9.4 0 0 1 1.6 19a13.3 13.3 0 0 0 20.5-11.2v-.6a9.5 9.5 0 0 0 2.3-2.4z"/></svg>
                    </a>
                    <button type="button" data-blog-native-share data-share-url="{{ route('blogs.show', $blogPost) }}" data-share-title="{{ $blogPost->title }}" aria-label="Share on Instagram" title="Share on Instagram">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.5" cy="6.5" r=".75" fill="currentColor" stroke="none"/></svg>
                    </button>
                    <button type="button" data-blog-copy-link data-share-url="{{ route('blogs.show', $blogPost) }}" aria-label="Copy link" title="Copy link">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.1 0l3-3A5 5 0 0 0 13 2.9l-1.7 1.7"/><path d="M14 11a5 5 0 0 0-7.1 0l-3 3A5 5 0 0 0 11 21.1l1.7-1.7"/></svg>
                    </button>
                </nav>
                <span class="sr-only" data-blog-share-status aria-live="polite"></span>
            </div>
        </header>
        <div class="blog-article-content markdown-content">
            {!! \Illuminate\Support\Str::markdown($blogPost->body_markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
        </div>
    </article>
    @if ($popularBlogPosts->isNotEmpty() || $recentBlogPosts->isNotEmpty())
        <aside class="blog-suggestions" aria-label="Suggested blog posts">
            @if ($popularBlogPosts->isNotEmpty())
                <section class="blog-suggestion-card" aria-labelledby="popular-blog-heading">
                    <h2 id="popular-blog-heading">Popular posts</h2>
                    <ol>
                        @foreach ($popularBlogPosts as $suggestion)
                            <li>
                                <a href="{{ route('blogs.show', $suggestion) }}">{{ $suggestion->title }}</a>
                                <small>{{ number_format($suggestion->view_count) }} views</small>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
            @if ($recentBlogPosts->isNotEmpty())
                <section class="blog-suggestion-card" aria-labelledby="recent-blog-heading">
                    <h2 id="recent-blog-heading">Recent posts</h2>
                    <ol>
                        @foreach ($recentBlogPosts as $suggestion)
                            <li>
                                <a href="{{ route('blogs.show', $suggestion) }}">{{ $suggestion->title }}</a>
                                <small>{{ ($suggestion->published_at ?: $suggestion->created_at)->format('M j, Y') }}</small>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif
        </aside>
    @endif
</div>
@endsection
