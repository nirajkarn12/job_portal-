<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTrainingRegistrationRequest;
use App\Models\Training;
use App\Models\TrainingRegistration;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TrainingRegistrationController extends Controller
{
    public function store(
        StoreTrainingRegistrationRequest $request,
        Training $training,
    ): RedirectResponse {
        $data = $request->safe()->all();

        try {
            DB::transaction(function () use ($training, $request, $data): void {
                $lockedTraining = Training::whereKey($training->id)->lockForUpdate()->firstOrFail();
                if (! $lockedTraining->registrationIsOpen()) {
                    throw ValidationException::withMessages([
                        'registration' => 'Registration is closed or all seats have been filled.',
                    ]);
                }

                TrainingRegistration::create([
                    'training_id' => $lockedTraining->id,
                    ...$data,
                    'user_id' => $request->user()?->id,
                    'status' => 'registered',
                    'registered_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'email' => 'This email is already registered for this training.',
            ]);
        }

        return redirect()
            ->route('trainings.show', $training)
            ->with('status', 'Your training registration has been received.');
    }
}
