<?php

namespace App\Http\Controllers;

use App\Models\Trainer;
use App\Models\Training;
use App\Services\MediaLibraryStorage;
use App\Services\TrainingMediaStorage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrainingCatalogController extends Controller
{
    public function index(): View
    {
        return view('trainings.index', [
            'trainings' => Training::with('trainer')->withCount('registrations', 'activeRegistrations')
                ->where('status', 'published')
                ->orderBy('starts_on')
                ->paginate(12),
        ]);
    }

    public function show(Training $training): View
    {
        abort_unless($training->status === 'published', 404);

        $training->load('trainer')->loadCount('registrations', 'activeRegistrations');

        return view('trainings.show', compact('training'));
    }

    public function banner(
        Training $training,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        abort_unless($training->status === 'published', 404);
        if ($banner = $training->bannerMedia()) {
            return $mediaStorage->preview($banner, true);
        }

        abort_unless($training->banner_path && $training->banner_original_name, 404);

        return $media->preview($training->banner_path, 'banners', $training->banner_original_name);
    }

    public function trainerPhoto(
        Trainer $trainer,
        TrainingMediaStorage $media,
        MediaLibraryStorage $mediaStorage,
    ): StreamedResponse {
        abort_unless($trainer->is_active && $trainer->trainings()->where('status', 'published')->exists(), 404);
        if ($photo = $trainer->photoMedia()) {
            return $mediaStorage->preview($photo, true);
        }

        abort_unless($trainer->photo_path && $trainer->photo_original_name, 404);

        return $media->preview($trainer->photo_path, 'trainers', $trainer->photo_original_name);
    }
}
