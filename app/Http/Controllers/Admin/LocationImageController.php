<?php

namespace App\Http\Controllers\Admin;

use App\Grids\LocationImageGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationImageRequest;
use App\Models\LocationImage;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class LocationImageController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            LocationImage::with('media'),
            ['name'],
            [],
            ['name' => 'Location'],
            'name',
            'asc',
        );

        return view('admin.location-images.index', [
            ...$tableData,
            'headers' => LocationImageGrid::headers(),
            'routeName' => 'admin.location-images',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.location-images.form', [
            'locationImage' => new LocationImage,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function store(LocationImageRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $locationImage = LocationImage::create($request->safe()->except(['image_file', 'image_media_id', 'remove_image']));
        $this->saveImage($request, $locationImage, $media);

        return redirect()->route('admin.location-images.index')->with('status', 'Location image created.');
    }

    public function edit(LocationImage $locationImage, MediaLibraryStorage $media): View
    {
        return view('admin.location-images.form', [
            'locationImage' => $locationImage,
            'mediaItems' => $media->publicImages(),
        ]);
    }

    public function update(
        LocationImageRequest $request,
        LocationImage $locationImage,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $locationImage->update($request->safe()->except(['image_file', 'image_media_id', 'remove_image']));
        $this->saveImage($request, $locationImage, $media);

        return redirect()->route('admin.location-images.index')->with('status', 'Location image updated.');
    }

    public function destroy(LocationImage $locationImage, MediaLibraryStorage $media): RedirectResponse
    {
        $media->clear($locationImage, 'location_image');
        $locationImage->delete();

        return redirect()->route('admin.location-images.index')->with('status', 'Location image deleted.');
    }

    private function saveImage(
        LocationImageRequest $request,
        LocationImage $locationImage,
        MediaLibraryStorage $media,
    ): void {
        if ($file = $request->file('image_file')) {
            $media->store($locationImage, $file, 'location_image', 'public');
        } elseif ($request->filled('image_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('image_media_id')), $locationImage, 'location_image');
        } elseif ($request->boolean('remove_image')) {
            $media->clear($locationImage, 'location_image');
        }
    }
}
