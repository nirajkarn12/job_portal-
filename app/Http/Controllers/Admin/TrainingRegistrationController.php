<?php

namespace App\Http\Controllers\Admin;

use App\Grids\TrainingRegistrationGrid;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TrainingRegistrationRequest;
use App\Models\Training;
use App\Models\TrainingRegistration;
use App\Support\AdminTable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TrainingRegistrationController extends Controller
{
    public function index(Request $request, AdminTable $table): View
    {
        $tableData = $table->paginate(
            $request,
            TrainingRegistration::with('training'),
            ['training.title', 'name', 'email', 'phone', 'organization'],
            [
                'status' => [
                    'label' => 'Status',
                    'options' => array_combine(TrainingRegistration::STATUSES, array_map(
                        static fn (string $status): string => Str::headline($status),
                        TrainingRegistration::STATUSES,
                    )),
                ],
            ],
            ['registered_at' => 'Registered', 'name' => 'Student', 'email' => 'Email', 'status' => 'Status'],
            'registered_at',
        );

        return view('admin.training-registrations.index', [
            ...$tableData,
            'headers' => TrainingRegistrationGrid::headers(),
            'routeName' => 'admin.training-registrations',
        ]);
    }

    public function show(TrainingRegistration $trainingRegistration): View
    {
        $trainingRegistration->load('training');

        return view('admin.partials.resource-show', [
            'record' => $trainingRegistration,
            'headers' => TrainingRegistrationGrid::headers(),
            'routeName' => 'admin.training-registrations',
            'resourceTitle' => 'Student registration',
        ]);
    }

    public function create(): View
    {
        return view('admin.training-registrations.form', [
            'trainingRegistration' => new TrainingRegistration,
            'trainings' => Training::orderBy('title')->get(),
        ]);
    }

    public function store(TrainingRegistrationRequest $request): RedirectResponse
    {
        TrainingRegistration::create($request->safe()->all());

        return redirect()->route('admin.training-registrations.index')->with('status', 'Student registration created.');
    }

    public function edit(TrainingRegistration $trainingRegistration): View
    {
        return view('admin.training-registrations.form', [
            'trainingRegistration' => $trainingRegistration,
            'trainings' => Training::orderBy('title')->get(),
        ]);
    }

    public function update(
        TrainingRegistrationRequest $request,
        TrainingRegistration $trainingRegistration,
    ): RedirectResponse {
        $trainingRegistration->update($request->safe()->all());

        return redirect()->route('admin.training-registrations.index')->with('status', 'Student registration updated.');
    }

    public function destroy(TrainingRegistration $trainingRegistration): RedirectResponse
    {
        $trainingRegistration->delete();

        return redirect()->route('admin.training-registrations.index')->with('status', 'Student registration deleted.');
    }
}
