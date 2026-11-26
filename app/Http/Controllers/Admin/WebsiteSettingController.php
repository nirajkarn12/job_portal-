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

        if ($file = $request->file('hero_banner_file')) {
            $media->store($settings, $file, 'homepage_hero', 'public');
        } elseif ($request->filled('hero_banner_media_id')) {
            $media->copyLibraryImage(
                Media::findOrFail($request->integer('hero_banner_media_id')),
                $settings,
                'homepage_hero',
            );
        } elseif ($request->boolean('remove_hero_banner')) {
            $media->clear($settings, 'homepage_hero');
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

        return $mediaStorage->preview($banner, true);
    }
}
