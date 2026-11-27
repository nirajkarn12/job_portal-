<?php

namespace App\Http\Controllers\Admin;

use App\Grids\SponsoredAdvertisementGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SponsoredAdvertisementRequest;
use App\Models\SponsoredAdvertisement;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SponsoredAdvertisementController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            SponsoredAdvertisement::with('media'),
            ['title', 'link_url'],
            ['position' => ['label' => 'Position', 'options' => SponsoredAdvertisement::POSITIONS]],
            ['title' => 'Advertisement', 'position' => 'Position', 'sort_order' => 'Order', 'is_active' => 'Active'],
            'sort_order',
            'asc',
        );

        return view('admin.sponsored-advertisements.index', [
            ...$tableData,
            'headers' => SponsoredAdvertisementGrid::headers(),
            'routeName' => 'admin.sponsored-advertisements',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.sponsored-advertisements.form', [
            'advertisement' => new SponsoredAdvertisement(['is_active' => true]),
            'mediaItems' => $media->publicImages(),
            'positions' => SponsoredAdvertisement::POSITIONS,
        ]);
    }

    public function store(SponsoredAdvertisementRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $advertisement = SponsoredAdvertisement::create($request->safe()->except([
            'image_file', 'image_media_id',
        ]));
        $this->saveImage($request, $advertisement, $media);

        return redirect()->route('admin.sponsored-advertisements.index')->with('status', 'Sponsored advertisement created.');
    }

    public function edit(SponsoredAdvertisement $sponsoredAdvertisement, MediaLibraryStorage $media): View
    {
        return view('admin.sponsored-advertisements.form', [
            'advertisement' => $sponsoredAdvertisement,
            'mediaItems' => $media->publicImages(),
            'positions' => SponsoredAdvertisement::POSITIONS,
        ]);
    }

    public function update(
        SponsoredAdvertisementRequest $request,
        SponsoredAdvertisement $sponsoredAdvertisement,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $sponsoredAdvertisement->update($request->safe()->except([
            'image_file', 'image_media_id',
        ]));
        $this->saveImage($request, $sponsoredAdvertisement, $media);

        return redirect()->route('admin.sponsored-advertisements.index')->with('status', 'Sponsored advertisement updated.');
    }

    public function destroy(
        SponsoredAdvertisement $sponsoredAdvertisement,
        MediaLibraryStorage $media,
    ): RedirectResponse {
        $media->clear($sponsoredAdvertisement, 'sponsored_advertisement');
        $sponsoredAdvertisement->delete();

        return redirect()->route('admin.sponsored-advertisements.index')->with('status', 'Sponsored advertisement deleted.');
    }

    private function saveImage(
        SponsoredAdvertisementRequest $request,
        SponsoredAdvertisement $advertisement,
        MediaLibraryStorage $media,
    ): void {
        if ($file = $request->file('image_file')) {
            $media->store($advertisement, $file, 'sponsored_advertisement', 'public');
        } elseif ($request->filled('image_media_id')) {
            $media->copyLibraryImage(
                Media::findOrFail($request->integer('image_media_id')),
                $advertisement,
                'sponsored_advertisement',
            );
        }
    }
}
