@extends('layouts.panel')

@section('page-title', 'Website settings')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Public website branding and SEO</h2>
        <p>These details are stored in the database and used by public pages, search previews and the sitemap.</p>
    </div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ route('admin.website-settings.update') }}">
        @csrf
        @method('PUT')
        <div class="form-grid">
            <div class="form-field">
                <label for="site_name">Website name *</label>
                <input id="site_name" name="site_name" value="{{ old('site_name', $settings->site_name) }}" required maxlength="191">
                @error('site_name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="tagline">Tagline</label>
                <input id="tagline" name="tagline" value="{{ old('tagline', $settings->tagline) }}" maxlength="255">
                @error('tagline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="hero_eyebrow">Homepage hero eyebrow</label>
                <input id="hero_eyebrow" name="hero_eyebrow" value="{{ old('hero_eyebrow', $settings->hero_eyebrow) }}" maxlength="100">
                @error('hero_eyebrow') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="hero_title">Homepage hero headline</label>
                <input id="hero_title" name="hero_title" value="{{ old('hero_title', $settings->hero_title) }}" maxlength="191">
                @error('hero_title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="logo_url">Logo URL (HTTPS)</label>
                <input id="logo_url" name="logo_url" type="url" value="{{ old('logo_url', $settings->logo_url) }}" placeholder="https://">
                @error('logo_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="logo_file">Upload logo (JPG, PNG, GIF, WEBP or BMP; max 5 MB)</label>
                <input id="logo_file" name="logo_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('logo_file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">
                    The active PHP per-file upload limit is {{ ini_get('upload_max_filesize') }} and the request limit is {{ ini_get('post_max_size') }}.
                    Larger limits must be set in the PHP configuration used by Apache, then Apache restarted.
                </p>
                <label for="logo_media_id">Or choose an image from the media library</label>
                <select id="logo_media_id" name="logo_media_id">
                    <option value="">Keep the current logo</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('logo_media_id') == $mediaItem->id)>
                            {{ $mediaItem->name }}
                        </option>
                    @endforeach
                </select>
                @error('logo_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($settings->logoMedia() || ($settings->logo_path && $settings->logo_original_name))
                    <img class="site-logo-preview" src="{{ route('admin.website-settings.logo', ['v' => $settings->logoMedia()?->id ?? $settings->updated_at?->format('Uu')]) }}" alt="Current website logo">
                    <span class="muted-copy">{{ $settings->logoMedia()?->name ?: $settings->logo_original_name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_logo" value="1"> Remove uploaded logo</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="hero_banner_file">Homepage hero banner (JPG, PNG, GIF, WEBP or BMP; max 10 MB)</label>
                <input id="hero_banner_file" name="hero_banner_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('hero_banner_file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">Upload an image you own or are licensed to use. It is stored in the shared Spatie media library; without a banner, the homepage displays its built-in color artwork.</p>
                <label for="hero_banner_media_id">Or choose a public image from the media library</label>
                <select id="hero_banner_media_id" name="hero_banner_media_id">
                    <option value="">Keep the current banner</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('hero_banner_media_id') == $mediaItem->id)>
                            {{ $mediaItem->name }}
                        </option>
                    @endforeach
                </select>
                @error('hero_banner_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($settings->heroBannerMedia())
                    <img class="hero-banner-preview" src="{{ route('website.hero-banner', ['v' => $settings->heroBannerMedia()->id]) }}" alt="Current homepage hero banner preview">
                    <span class="muted-copy">{{ $settings->heroBannerMedia()->name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_hero_banner" value="1"> Remove homepage banner</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="hero_foreground_file">Homepage hero cutout image (PNG, JPG or GIF; max 10 MB)</label>
                <input id="hero_foreground_file" name="hero_foreground_file" type="file" accept=".png,.jpg,.jpeg,.gif">
                @error('hero_foreground_file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">This image layers over the right side of the existing homepage hero. A transparent PNG gives the cleanest cutout effect; GIF animation is preserved.</p>
                @if ($settings->heroForegroundMedia())
                    <img class="hero-foreground-preview" src="{{ route('website.hero-foreground', ['v' => $settings->heroForegroundMedia()->id]) }}" alt="Current homepage hero cutout preview">
                    <span class="muted-copy">{{ $settings->heroForegroundMedia()->name }}</span>
                    <label class="checkbox-field"><input type="checkbox" name="remove_hero_foreground" value="1" @checked(old('remove_hero_foreground'))> Remove homepage hero cutout image</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="contact_banner_file">Contact page banner (JPG, PNG, GIF, WEBP or BMP; max 10 MB)</label>
                <input id="contact_banner_file" name="contact_banner_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('contact_banner_file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">Leave this empty to use the homepage hero banner. Upload an image or choose one from the public media library.</p>
                <label for="contact_banner_media_id">Choose a public image from the media library</label>
                <select id="contact_banner_media_id" name="contact_banner_media_id">
                    <option value="">Keep the current banner</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('contact_banner_media_id') == $mediaItem->id)>{{ $mediaItem->name }}</option>
                    @endforeach
                </select>
                @error('contact_banner_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($settings->contactPageBannerMedia())
                    <img class="hero-banner-preview" src="{{ route('website.contact-banner', ['v' => $settings->contactPageBannerMedia()->id]) }}" alt="Current Contact page banner preview">
                    <span class="muted-copy">{{ $settings->getFirstMedia('contact_page_banner')?->name ?: 'Currently using the homepage hero banner.' }}</span>
                @endif
                @if ($settings->getFirstMedia('contact_page_banner'))
                    <label class="checkbox-field"><input type="checkbox" name="remove_contact_banner" value="1" @checked(old('remove_contact_banner'))> Remove Contact page banner and use the homepage hero banner</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="blog_index_banner_file">Blog page banner (JPG, PNG, GIF, WEBP or BMP; max 10 MB)</label>
                <input id="blog_index_banner_file" name="blog_index_banner_file" type="file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('blog_index_banner_file') <span class="field-error">{{ $message }}</span> @enderror
                <p class="muted-copy">Leave this empty to use the homepage hero banner. Upload an image or choose one from the public media library.</p>
                <label for="blog_index_banner_media_id">Choose a public image from the media library</label>
                <select id="blog_index_banner_media_id" name="blog_index_banner_media_id">
                    <option value="">Keep the current banner</option>
                    @foreach ($mediaItems as $mediaItem)
                        <option value="{{ $mediaItem->id }}" @selected(old('blog_index_banner_media_id') == $mediaItem->id)>{{ $mediaItem->name }}</option>
                    @endforeach
                </select>
                @error('blog_index_banner_media_id') <span class="field-error">{{ $message }}</span> @enderror
                @if ($settings->blogIndexBannerMedia())
                    <img class="hero-banner-preview" src="{{ route('website.blog-index-banner', ['v' => $settings->blogIndexBannerMedia()->id]) }}" alt="Current Blog page banner preview">
                    <span class="muted-copy">{{ $settings->getFirstMedia('blog_index_banner')?->name ?: 'Currently using the homepage hero banner.' }}</span>
                @endif
                @if ($settings->getFirstMedia('blog_index_banner'))
                    <label class="checkbox-field"><input type="checkbox" name="remove_blog_index_banner" value="1" @checked(old('remove_blog_index_banner'))> Remove Blog page banner and use the homepage hero banner</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="meta_title">Default SEO title</label>
                <input id="meta_title" name="meta_title" value="{{ old('meta_title', $settings->meta_title) }}" maxlength="191">
                @error('meta_title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="meta_description">Default SEO description</label>
                <textarea id="meta_description" name="meta_description" rows="3" maxlength="320">{{ old('meta_description', $settings->meta_description) }}</textarea>
                @error('meta_description') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="meta_keywords">SEO keywords (optional)</label>
                <textarea id="meta_keywords" name="meta_keywords" rows="2" maxlength="2000">{{ old('meta_keywords', $settings->meta_keywords) }}</textarea>
                @error('meta_keywords') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="contact_email">Public contact email</label>
                <input id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $settings->contact_email) }}" maxlength="191">
                @error('contact_email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="contact_phone">Public contact phone</label>
                <input id="contact_phone" name="contact_phone" value="{{ old('contact_phone', $settings->contact_phone) }}" maxlength="40">
                @error('contact_phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="contact_address">Public contact address</label>
                <textarea id="contact_address" name="contact_address" rows="3" maxlength="1000">{{ old('contact_address', $settings->contact_address) }}</textarea>
                @error('contact_address') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="contact_map_location">Map location</label>
                <input id="contact_map_location" name="contact_map_location" value="{{ old('contact_map_location', $settings->contact_map_location ?: 'Nepal') }}" maxlength="255">
                <p class="muted-copy">Enter a place name or address to show it on the contact page map. Leave blank to use Nepal.</p>
                @error('contact_map_location') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="facebook_url">Facebook page URL (HTTPS)</label>
                <input id="facebook_url" name="facebook_url" type="url" value="{{ old('facebook_url', $settings->facebook_url) }}" placeholder="https://facebook.com/your-page">
                @error('facebook_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="instagram_url">Instagram profile URL (HTTPS)</label>
                <input id="instagram_url" name="instagram_url" type="url" value="{{ old('instagram_url', $settings->instagram_url) }}" placeholder="https://instagram.com/your-profile">
                @error('instagram_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="linkedin_url">LinkedIn page URL (HTTPS)</label>
                <input id="linkedin_url" name="linkedin_url" type="url" value="{{ old('linkedin_url', $settings->linkedin_url) }}" placeholder="https://linkedin.com/company/your-page">
                @error('linkedin_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="youtube_url">YouTube channel URL (HTTPS)</label>
                <input id="youtube_url" name="youtube_url" type="url" value="{{ old('youtube_url', $settings->youtube_url) }}" placeholder="https://youtube.com/@your-channel">
                @error('youtube_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="x_url">X profile URL (HTTPS)</label>
                <input id="x_url" name="x_url" type="url" value="{{ old('x_url', $settings->x_url) }}" placeholder="https://x.com/your-profile">
                @error('x_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="footer_text">Footer text</label>
                <input id="footer_text" name="footer_text" value="{{ old('footer_text', $settings->footer_text) }}" maxlength="255">
                @error('footer_text') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.dashboard', 'submitLabel' => 'Save website settings'])
    </form>
</section>
@endsection
