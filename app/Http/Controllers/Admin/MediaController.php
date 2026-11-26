<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminMediaRequest;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MediaController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            Media::query(),
            ['name', 'file_name', 'custom_properties->alt_text'],
            [
                'visibility' => [
                    'label' => 'Visibility',
                    'column' => 'custom_properties->visibility',
                    'options' => ['public' => 'Public', 'private' => 'Private'],
                ],
            ],
            ['name' => 'Name', 'size' => 'File size', 'created_at' => 'Uploaded'],
            'created_at',
        );

        return view('admin.media.index', [
            ...$tableData,
            'mediaItems' => $tableData['records'],
            'routeName' => 'admin.media',
        ]);
    }

    public function store(AdminMediaRequest $request, MediaLibraryStorage $storage): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $data = $request->validated();
        $storage->storeInLibrary(
            $user,
            $request->file('file'),
            $data['visibility'],
            $data['alt_text'] ?? null,
        );

        return redirect()->route('admin.media.index')->with('status', 'Media uploaded to the library.');
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $data = $request->validate([
            'alt_text' => ['nullable', 'string', 'max:255'],
        ]);
        $media->setCustomProperty('alt_text', $data['alt_text'] ?? null);
        $media->save();

        return redirect()->route('admin.media.index')->with('status', 'Media details updated.');
    }

    public function preview(Media $media, MediaLibraryStorage $storage): StreamedResponse
    {
        abort_unless(str_starts_with((string) $media->mime_type, 'image/'), 404);

        return $storage->preview($media);
    }

    public function download(Media $media, MediaLibraryStorage $storage): StreamedResponse
    {
        return $storage->download($media);
    }

    public function destroy(Media $media, MediaLibraryStorage $storage): RedirectResponse
    {
        if ($media->collection_name !== 'library') {
            return back()->withErrors([
                'resource' => 'Media attached to a record cannot be deleted here. Replace or remove it from its record first.',
            ]);
        }

        $storage->delete($media);

        return redirect()->route('admin.media.index')->with('status', 'Media deleted.');
    }
}
