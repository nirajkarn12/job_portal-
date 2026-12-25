@extends('layouts.panel')

@section('page-title', $blogPost->exists ? 'Edit blog post' : 'Add blog post')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Blog post details</h2>
        <p>Drafts stay private. Published posts appear on the blog page at their publish date.</p>
    </div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $blogPost->exists ? route('admin.blogs.update', $blogPost) : route('admin.blogs.store') }}">
        @csrf
        @if ($blogPost->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="title">Title *</label>
                <input id="title" name="title" value="{{ old('title', $blogPost->title) }}" required maxlength="191">
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $blogPost->slug) }}" maxlength="191" placeholder="generated-from-title">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\BlogPost::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $blogPost->status ?? 'draft') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="published_at">Publish date and time</label>
                <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $blogPost->published_at?->format('Y-m-d\\TH:i')) }}">
                <span class="muted-copy">Leave blank to publish immediately when status is Published.</span>
                @error('published_at') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="category_name">Category *</label>
                <input id="category_name" name="category_name" value="{{ old('category_name', $blogPost->category_name) }}" required maxlength="191">
                @error('category_name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="category_url">Category link (HTTPS)</label>
                <input id="category_url" name="category_url" type="url" value="{{ old('category_url', $blogPost->category_url) }}" maxlength="2000" placeholder="https://">
                @error('category_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="excerpt">Excerpt</label>
                <textarea id="excerpt" name="excerpt" rows="3" maxlength="1000">{{ old('excerpt', $blogPost->excerpt) }}</textarea>
                @error('excerpt') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="banner_url">Banner image URL (HTTPS)</label>
                <input id="banner_url" name="banner_url" type="url" value="{{ old('banner_url', $blogPost->banner_url) }}" maxlength="2000" placeholder="https://">
                @error('banner_url') <span class="field-error">{{ $message }}</span> @enderror
                <label for="banner_file">Upload blog banner (JPG, PNG, GIF, WEBP or BMP; max 10 MB)</label>
                <input id="banner_file" name="banner_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('banner_file') <span class="field-error">{{ $message }}</span> @enderror
                <label for="banner_media_id">Or choose an image from the media library</label>
                <select id="banner_media_id" name="banner_media_id">
                    <option value="">Keep the current banner</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('banner_media_id') == $mediaItem->id)>{{ $mediaItem->name }}</option>
                    @endforeach
                </select>
                @error('banner_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($blogPost->bannerMedia() || $blogPost->banner_url)
                    <img class="hero-banner-preview" src="{{ $blogPost->bannerMedia() ? route('admin.blogs.banner', ['blog' => $blogPost, 'v' => $blogPost->bannerMedia()->id]) : $blogPost->banner_url }}" alt="Current banner for {{ $blogPost->title }}">
                    <label class="checkbox-field"><input type="checkbox" name="remove_banner" value="1"> Remove current banner</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="body_markdown">Article content (Markdown) *</label>
                <div class="markdown-editor" data-markdown-editor>
                    <div class="markdown-toolbar" role="toolbar" aria-label="Markdown formatting">
                        <button type="button" data-markdown-wrap="**">Bold</button>
                        <button type="button" data-markdown-wrap="_">Italic</button>
                        <button type="button" data-markdown-prefix="## ">Heading</button>
                        <button type="button" data-markdown-prefix="- ">List item</button>
                        <button type="button" data-markdown-link>Link</button>
                    </div>
                    <textarea id="body_markdown" name="body_markdown" rows="18" required data-markdown-source>{{ old('body_markdown', $blogPost->body_markdown) }}</textarea>
                </div>
                <span class="muted-copy">Markdown is rendered safely on the public page; raw HTML is removed.</span>
                @error('body_markdown') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.blogs.index', 'submitLabel' => $blogPost->exists ? 'Save blog post' : 'Create blog post'])
    </form>
</section>
@endsection
