<?php

namespace App\Http\Controllers\Admin;

use App\Grids\TrainingGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainingRequest;
use App\Models\Trainer;
use App\Models\Training;
use App\Services\MediaLibraryStorage;
use App\Services\TrainingMediaStorage;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $trainings = Training::with('trainer')->withCount('registrations');
        if (! $request->user()->isAdmin()) {
            $trainings->where('trainer_id', $request->user()->trainer->id);
        }

        $tableData = $table->paginate(
            $request,
            $trainings,
            ['title', 'tagline', 'trainer.name', 'status'],
            [
                'status' => [
                    'label' => 'Status',
                    'options' => array_combine(Training::STATUSES, array_map(
                        static fn (string $status): string => Str::headline($status),
                        Training::STATUSES,
                    )),
                ],
            ],
            ['title' => 'Title', 'starts_on' => 'Start date', 'status' => 'Status', 'registrations_count' => 'Students', 'created_at' => 'Created'],
            'created_at',
        );

        return view('admin.trainings.index', [
            ...$tableData,
            'headers' => TrainingGrid::headers(),
            'routeName' => $this->routeName($request),
        ]);
    }

    public function show(Request $request, Training $training): View
    {
        $this->authorizeTraining($request, $training);
        $training->load('trainer')->loadCount('registrations');

        return view('admin.partials.resource-show', [
            'record' => $training,
            'headers' => TrainingGrid::headers(),
            'routeName' => $this->routeName($request),
            'resourceTitle' => 'Training',
        ]);
    }

    public function create(Request $request, MediaLibraryStorage $media): View
    {
        return view('admin.trainings.form', [
            'training' => new Training,
            'trainers' => $request->user()->isAdmin()
                ? Trainer::where('is_active', true)->orderBy('name')->get()
                : collect([$request->user()->trainer]),
            'mediaItems' => $media->publicImages(),
            'routeName' => $this->routeName($request),
        ]);
    }

    public function store(Request $request, TrainingRequest $trainingRequest, MediaLibraryStorage $media): RedirectResponse
    {
        $data = $trainingRequest->safe()->except(['banner_file', 'remove_banner', 'banner_media_id']);
        if (! $request->user()->isAdmin()) {
            $data['trainer_id'] = $request->user()->trainer->id;
        }
        $training = Training::create($data);

        if ($file = $trainingRequest->file('banner_file')) {
            $media->store($training, $file, 'training_banner', 'public');
        } elseif ($trainingRequest->filled('banner_media_id')) {
            $media->copyLibraryImage(Media::findOrFail($trainingRequest->integer('banner_media_id')), $training, 'training_banner');
        }

        return redirect()->route($this->routeName($request).'.index')->with('status', 'Training created.');
    }

    public function edit(Request $request, Training $training, MediaLibraryStorage $media): View
    {
        $this->authorizeTraining($request, $training);

        return view('admin.trainings.form', [
            'training' => $training,
            'trainers' => $request->user()->isAdmin()
                ? Trainer::where('is_active', true)->orWhere('id', $training->trainer_id)->orderBy('name')->get()
                : collect([$request->user()->trainer]),
            'mediaItems' => $media->publicImages(),
            'routeName' => $this->routeName($request),
        ]);
    }

    public function update(
        Request $request,
        TrainingRequest $trainingRequest,
        Training $training,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaLibrary,
    ): RedirectResponse {
        $this->authorizeTraining($request, $training);

        $data = $trainingRequest->safe()->except(['banner_file', 'remove_banner', 'banner_media_id']);
        if (! $request->user()->isAdmin()) {
            $data['trainer_id'] = $request->user()->trainer->id;
        }
        $oldBannerPath = $training->banner_path;
        $training->update($data);

        if ($file = $trainingRequest->file('banner_file')) {
            $mediaLibrary->store($training, $file, 'training_banner', 'public');
            $training->forceFill(['banner_path' => null, 'banner_original_name' => null])->save();
        } elseif ($trainingRequest->filled('banner_media_id')) {
            $mediaLibrary->copyLibraryImage(Media::findOrFail($trainingRequest->integer('banner_media_id')), $training, 'training_banner');
            $training->forceFill(['banner_path' => null, 'banner_original_name' => null])->save();
        } elseif ($trainingRequest->boolean('remove_banner')) {
            $mediaLibrary->clear($training, 'training_banner');
            $training->forceFill(['banner_path' => null, 'banner_original_name' => null])->save();
        }

        if ($oldBannerPath && ($trainingRequest->hasFile('banner_file') || $trainingRequest->filled('banner_media_id') || $trainingRequest->boolean('remove_banner'))) {
            $media->delete($oldBannerPath, 'banners');
        }

        return redirect()->route($this->routeName($request).'.index')->with('status', 'Training updated.');
    }

    public function destroy(
        Request $request,
        Training $training,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaLibrary,
    ): RedirectResponse {
        $this->authorizeTraining($request, $training);

        if ($training->registrations()->exists()) {
            return back()->withErrors(['resource' => 'Remove or move this training’s student registrations before deleting it.']);
        }

        $bannerPath = $training->banner_path;
        $mediaLibrary->clear($training, 'training_banner');
        $training->delete();
        $media->delete($bannerPath, 'banners');

        return redirect()->route($this->routeName($request).'.index')->with('status', 'Training deleted.');
    }

    public function banner(
        Request $request,
        Training $training,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        $this->authorizeTraining($request, $training);

        if ($banner = $training->bannerMedia()) {
            return $mediaStorage->preview($banner);
        }

        abort_unless($training->banner_path && $training->banner_original_name, 404);

        return $media->preview($training->banner_path, 'banners', $training->banner_original_name);
    }

    private function authorizeTraining(Request $request, Training $training): void
    {
        if (! $request->user()->isAdmin()) {
            abort_unless($training->trainer_id === $request->user()->trainer->id, 404);
        }
    }

    private function routeName(Request $request): string
    {
        return $request->user()->isAdmin() ? 'admin.trainings' : 'trainer.trainings';
    }
}
