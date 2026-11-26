@extends('layouts.panel')

@section('page-title', $trainingRegistration->exists ? 'Edit student registration' : 'Add student registration')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>Student registration</h2>
        <p>Review or correct the information submitted for a training program.</p>
    </div>
    <form class="resource-form" method="POST" action="{{ $trainingRegistration->exists ? route('admin.training-registrations.update', $trainingRegistration) : route('admin.training-registrations.store') }}">
        @csrf
        @if ($trainingRegistration->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field form-field-wide">
                <label for="training_id">Training *</label>
                <select id="training_id" name="training_id" required>
                    @foreach ($trainings as $training)
                        <option value="{{ $training->id }}" @selected(old('training_id', $trainingRegistration->training_id) == $training->id)>{{ $training->title }}</option>
                    @endforeach
                </select>
                @error('training_id') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="name">Student name *</label>
                <input id="name" name="name" value="{{ old('name', $trainingRegistration->name) }}" required maxlength="191">
                @error('name') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="email">Email *</label>
                <input id="email" name="email" type="email" value="{{ old('email', $trainingRegistration->email) }}" required maxlength="191">
                @error('email') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="phone">Phone</label>
                <input id="phone" name="phone" value="{{ old('phone', $trainingRegistration->phone) }}" maxlength="40">
                @error('phone') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="organization">Organization</label>
                <input id="organization" name="organization" value="{{ old('organization', $trainingRegistration->organization) }}" maxlength="191">
                @error('organization') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\TrainingRegistration::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $trainingRegistration->status ?? 'registered') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="registered_at">Registration date</label>
                <input id="registered_at" name="registered_at" type="datetime-local" value="{{ old('registered_at', $trainingRegistration->registered_at?->format('Y-m-d\TH:i')) }}">
                @error('registered_at') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="notes">Student notes</label>
                <textarea id="notes" name="notes" rows="4">{{ old('notes', $trainingRegistration->notes) }}</textarea>
                @error('notes') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.training-registrations.index', 'submitLabel' => $trainingRegistration->exists ? 'Save registration' : 'Create registration'])
    </form>
</section>
@endsection
