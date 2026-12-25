@extends('layouts.panel')

@section('page-title', 'Blog post')

@section('panel-content')
<div class="page-toolbar">
    <div>
        <h2>{{ $blogPost->title }}</h2>
        <p><span class="status-chip">{{ \Illuminate\Support\Str::headline($blogPost->status) }}</span>
            @if ($blogPost->published_at) · {{ $blogPost->published_at->format('M j, Y H:i') }}@endif
        </p>
    </div>
    <div class="action-cell">
        <a class="text-button" href="{{ route('admin.blogs.index') }}">Back to list</a>
        <a class="primary-link" href="{{ route('admin.blogs.edit', $blogPost) }}">Edit</a>
    </div>
</div>
<article class="table-card admin-blog-preview">
    @if ($blogPost->bannerMedia() || $blogPost->banner_url)
        <img
            class="admin-blog-banner"
            src="{{ $blogPost->bannerMedia() ? route('admin.blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()->id]) : $blogPost->banner_url }}"
            alt="Banner for {{ $blogPost->title }}"
        >
    @endif
    @if ($blogPost->excerpt)<p class="blog-card-excerpt">{{ $blogPost->excerpt }}</p>@endif
    <div class="markdown-content">{!! \Illuminate\Support\Str::markdown($blogPost->body_markdown, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}</div>
</article>
@endsection
