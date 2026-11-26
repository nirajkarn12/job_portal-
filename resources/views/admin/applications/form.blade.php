@extends('layouts.panel')

@section('page-title', $application->exists ? 'Edit application' : 'Add application')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Job application</h2><p>Manage a candidate’s application and hiring status.</p></div>
    <form class="resource-form" method="POST" enctype="multipart/form-data" action="{{ $application->exists ? route('admin.applications.update', $application) : route('admin.applications.store') }}">
        @csrf
        @if ($application->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="job_id">Vacancy *</label>
                <select id="job_id" name="job_id" required>
                    <option value="">Select a vacancy</option>
                    @foreach ($jobs as $job)
                        <option value="{{ $job->id }}" @selected(old('job_id', $application->job_id) == $job->id)>{{ $job->title }} · {{ $job->company->name }}</option>
                    @endforeach
                </select>
                @error('job_id') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="user_id">Candidate *</label>
                <select id="user_id" name="user_id" required>
                    <option value="">Select a candidate</option>
                    @foreach ($candidates as $candidate)
                        <option value="{{ $candidate->id }}" @selected(old('user_id', $application->user_id) == $candidate->id)>{{ $candidate->name }} · {{ $candidate->email }}</option>
                    @endforeach
                </select>
                @error('user_id') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="status">Application status *</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\JobApplication::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $application->status ?? 'pending') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="submitted_at">Submitted at</label>
                <input id="submitted_at" name="submitted_at" type="datetime-local" value="{{ old('submitted_at', $application->submitted_at?->format('Y-m-d\TH:i')) }}">
                @error('submitted_at') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="resume_url">External resume link</label>
                <input id="resume_url" name="resume_url" type="url" value="{{ old('resume_url', $application->resume_url) }}" placeholder="https://">
                @error('resume_url') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="resume_file">Resume attachment (PDF, DOC/DOCX, text or image; max 10 MB)</label>
                <input id="resume_file" name="resume_file" type="file" accept=".pdf,.doc,.docx,.rtf,.odt,.txt,.jpg,.jpeg,.png,.gif,.webp,.bmp">
                @error('resume_file') <span class="field-error">{{ $message }}</span> @enderror
                @if ($application->resumeMedia() || ($application->resume_path && $application->resume_original_name))
                    <a class="subtle-link" href="{{ route('admin.applications.resume', $application) }}">Download current file: {{ $application->resumeMedia()?->name ?: $application->resume_original_name }}</a>
                    <label class="checkbox-field"><input type="checkbox" name="remove_resume" value="1"> Remove current attachment</label>
                @endif
            </div>
            <div class="form-field form-field-wide">
                <label for="cover_letter">Cover letter</label>
                <textarea id="cover_letter" name="cover_letter" rows="7">{{ old('cover_letter', $application->cover_letter) }}</textarea>
                @error('cover_letter') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.applications.index', 'submitLabel' => $application->exists ? 'Save application' : 'Create application'])
    </form>
</section>
@endsection
