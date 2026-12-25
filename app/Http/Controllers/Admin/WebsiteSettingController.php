<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\WebsiteSettingRequest;
use App\Models\WebsiteSetting;
use App\Services\MediaLibraryStorage;
use App\Services\WebsiteLogoStorage;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WebsiteSettingController extends Controller
{
    public function edit(MediaLibraryStorage $media): View
    {
        return view('admin.website-settings.form', [
            'settings' => WebsiteSetting::query()->find(1) ?? new WebsiteSetting([
                'site_name' => 'Nepal Job Portal',
                'tagline' => 'Find the right opportunity for your next step.',
                'hero_eyebrow' => 'YOUR NEXT OPPORTUNITY STARTS HERE',
                'hero_title' => 'Find work that moves you forward.',
                'meta_title' => 'Find Jobs in Nepal',
                'meta_description' => 'Explore job opportunities across Nepal and connect with employers.',
            ]),
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function update(
        WebsiteSettingRequest $request,
        WebsiteLogoStorage $logos,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $settings = WebsiteSetting::query()->find(1) ?? new WebsiteSetting;
        $data = $request->safe()->except([
            'logo_file',
            'remove_logo',
            'logo_media_id',
            'hero_banner_file',
            'hero_banner_media_id',
            'remove_hero_banner',
            'hero_foreground_file',
            'remove_hero_foreground',
            'contact_banner_file',
            'contact_banner_media_id',
            'remove_contact_banner',
            'blog_index_banner_file',
            'blog_index_banner_media_id',
            'remove_blog_index_banner',
        ]);
        $oldLogoPath = $settings->logo_path;

        $settings->fill($data);
        if (! $settings->exists) {
            $settings->id = 1;
        }
        $settings->save();

        if ($file = $request->file('logo_file')) {
            $media->store($settings, $file, 'website_logo', 'public');
            $settings->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        } elseif ($request->filled('logo_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('logo_media_id')), $settings, 'website_logo');
            $settings->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        } elseif ($request->boolean('remove_logo')) {
            $media->clear($settings, 'website_logo');
            $settings->forceFill(['logo_path' => null, 'logo_original_name' => null])->save();
        }

        foreach ([
            ['file' => 'hero_banner_file', 'media' => 'hero_banner_media_id', 'remove' => 'remove_hero_banner', 'collection' => 'homepage_hero'],
            ['file' => 'contact_banner_file', 'media' => 'contact_banner_media_id', 'remove' => 'remove_contact_banner', 'collection' => 'contact_page_banner'],
            ['file' => 'blog_index_banner_file', 'media' => 'blog_index_banner_media_id', 'remove' => 'remove_blog_index_banner', 'collection' => 'blog_index_banner'],
        ] as $banner) {
            $this->saveBanner(
                $request,
                $settings,
                $media,
                $banner['file'],
                $banner['media'],
                $banner['remove'],
                $banner['collection'],
            );
        }

        if ($file = $request->file('hero_foreground_file')) {
            $media->store($settings, $file, 'homepage_hero_foreground', 'public');
        } elseif ($request->boolean('remove_hero_foreground')) {
            $media->clear($settings, 'homepage_hero_foreground');
        }

        if ($oldLogoPath && ($request->hasFile('logo_file') || $request->filled('logo_media_id') || $request->boolean('remove_logo'))) {
            $logos->delete($oldLogoPath);
        }

        return redirect()->route('admin.website-settings.edit')->with('status', 'Website settings updated.');
    }

    public function logo(WebsiteLogoStorage $logos, MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $settings = WebsiteSetting::current();
        if ($media = $settings->logoMedia()) {
            return $mediaStorage->preview($media);
        }

        abort_unless($settings->logo_path && $settings->logo_original_name, 404);

        return $logos->preview($settings->logo_path, $settings->logo_original_name);
    }

    public function heroBanner(MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $banner = WebsiteSetting::current()->heroBannerMedia();
        abort_unless($banner, 404);

        return $mediaStorage->preview($banner, true, 'homepage-hero-webp');
    }

    public function heroForeground(MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $image = WebsiteSetting::current()->heroForegroundMedia();
        abort_unless($image, 404);

        return $mediaStorage->preview($image, true, 'homepage-hero-foreground-webp');
    }

    public function contactBanner(MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $banner = WebsiteSetting::current()->contactPageBannerMedia();
        abort_unless($banner, 404);

        return $mediaStorage->preview($banner, true);
    }

    public function blogIndexBanner(MediaLibraryStorage $mediaStorage): StreamedResponse
    {
        $banner = WebsiteSetting::current()->blogIndexBannerMedia();
        abort_unless($banner, 404);

        return $mediaStorage->preview($banner, true);
    }

    private function saveBanner(
        WebsiteSettingRequest $request,
        WebsiteSetting $settings,
        MediaLibraryStorage $media,
        string $fileField,
        string $mediaField,
        string $removeField,
        string $collection,
    ): void {
        if ($file = $request->file($fileField)) {
            $media->store($settings, $file, $collection, 'public');
        } elseif ($request->filled($mediaField)) {
            $media->copyLibraryImage(
                Media::findOrFail($request->integer($mediaField)),
                $settings,
                $collection,
            );
        } elseif ($request->boolean($removeField)) {
            $media->clear($settings, $collection);
        }
    }
}
