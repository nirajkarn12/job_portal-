<?php

namespace App\Http\Controllers\Admin;

use App\Grids\TrainerGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainerRequest;
use App\Models\Trainer;
use App\Models\User;
use App\Services\MediaLibraryStorage;
use App\Services\TrainingMediaStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainerController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            Trainer::withCount('trainings'),
            ['name', 'role', 'email', 'phone'],
            [
                'is_active' => [
                    'label' => 'Status',
                    'options' => ['1' => 'Active', '0' => 'Inactive'],
                ],
            ],
            ['name' => 'Name', 'role' => 'Role', 'email' => 'Email', 'trainings_count' => 'Trainings', 'created_at' => 'Created'],
            'created_at',
        );

        return view('admin.trainers.index', [
            ...$tableData,
            'headers' => TrainerGrid::headers(),
            'routeName' => 'admin.trainers',
        ]);
    }

    public function show(Trainer $trainer): View
    {
        $trainer->loadCount('trainings');

        return view('admin.partials.resource-show', [
            'record' => $trainer,
            'headers' => TrainerGrid::headers(),
            'routeName' => 'admin.trainers',
            'resourceTitle' => 'Trainer',
        ]);
    }

    public function create(MediaLibraryStorage $media): View
    {
        return view('admin.trainers.form', [
            'trainer' => new Trainer,
            'mediaItems' => $media->publicImages(),
            'trainerAccounts' => $this->availableTrainerAccounts(),
        ]);
    }

    public function store(TrainerRequest $request, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $request->safe()->except(['photo_file', 'remove_photo', 'photo_media_id']);
        $trainer = Trainer::create($data);

        if ($file = $request->file('photo_file')) {
            $media->store($trainer, $file, 'trainer_photo', 'public');
        } elseif ($request->filled('photo_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($request->integer('photo_media_id')), $trainer, 'trainer_photo');
        }
        $this->syncLinkedAccount($trainer);

        return redirect()->route('admin.trainers.index')->with('status', 'Trainer created.');
    }

    public function edit(Trainer $trainer, MediaLibraryStorage $media): View
    {
        return view('admin.trainers.form', [
            'trainer' => $trainer,
            'mediaItems' => $media->publicImages(),
            'trainerAccounts' => $this->availableTrainerAccounts($trainer),
        ]);
    }

    public function update(
        TrainerRequest $request,
        Trainer $trainer,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaLibrary,
    ): RedirectResponse {
        $data = $request->safe()->except(['photo_file', 'remove_photo', 'photo_media_id']);
        $oldPhotoPath = $trainer->photo_path;
        $trainer->update($data);

        if ($file = $request->file('photo_file')) {
            $mediaLibrary->store($trainer, $file, 'trainer_photo', 'public');
            $trainer->forceFill(['photo_path' => null, 'photo_original_name' => null])->save();
        } elseif ($request->filled('photo_media_id')) {
            $mediaLibrary->copyLibraryImage(Media::findOrFail($request->integer('photo_media_id')), $trainer, 'trainer_photo');
            $trainer->forceFill(['photo_path' => null, 'photo_original_name' => null])->save();
        } elseif ($request->boolean('remove_photo')) {
            $mediaLibrary->clear($trainer, 'trainer_photo');
            $trainer->forceFill(['photo_path' => null, 'photo_original_name' => null])->save();
        }

        if ($oldPhotoPath && ($request->hasFile('photo_file') || $request->filled('photo_media_id') || $request->boolean('remove_photo'))) {
            $media->delete($oldPhotoPath, 'trainers');
        }
        $this->syncLinkedAccount($trainer);

        return redirect()->route('admin.trainers.index')->with('status', 'Trainer updated.');
    }

    public function destroy(
        Trainer $trainer,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaLibrary,
    ): RedirectResponse {
        if ($trainer->trainings()->exists()) {
            return back()->withErrors(['resource' => 'Reassign or remove this trainer’s trainings before deleting them.']);
        }

        $photoPath = $trainer->photo_path;
        $mediaLibrary->clear($trainer, 'trainer_photo');
        $trainer->delete();
        $media->delete($photoPath, 'trainers');

        return redirect()->route('admin.trainers.index')->with('status', 'Trainer deleted.');
    }

    public function photo(
        Trainer $trainer,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        if ($photo = $trainer->photoMedia()) {
            return $mediaStorage->preview($photo);
        }

        abort_unless($trainer->photo_path && $trainer->photo_original_name, 404);

        return $media->preview($trainer->photo_path, 'trainers', $trainer->photo_original_name);
    }

    private function availableTrainerAccounts(?Trainer $trainer = null): \Illuminate\Database\Eloquent\Collection
    {
        return User::query()
            ->where('account_type', 'trainer')
            ->where(function ($query) use ($trainer): void {
                $query->whereDoesntHave('trainer');
                if ($trainer?->user_id) {
                    $query->orWhereKey($trainer->user_id);
                }
            })
            ->orderBy('name')
            ->get();
    }

    private function syncLinkedAccount(Trainer $trainer): void
    {
        if (! $trainer->user) {
            return;
        }

        $trainer->user->forceFill([
            'name' => $trainer->name,
            'email' => $trainer->email ?: $trainer->user->email,
            'phone' => $trainer->phone,
        ])->save();
    }
}
