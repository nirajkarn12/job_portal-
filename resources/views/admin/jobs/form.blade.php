@extends('layouts.panel')

@section('page-title', $job->exists ? 'Edit vacancy' : 'Add vacancy')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro"><h2>Job vacancy</h2><p>Set the employer, job details, compensation and publication status.</p></div>
    <form class="resource-form" method="POST" action="{{ $job->exists ? route('admin.jobs.update', $job) : route('admin.jobs.store') }}">
        @csrf
        @if ($job->exists) @method('PUT') @endif
        <div class="form-grid">
            <div class="form-field">
                <label for="title">Job title *</label>
                <input id="title" name="title" value="{{ old('title', $job->title) }}" required maxlength="191">
                @error('title') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="slug">URL slug</label>
                <input id="slug" name="slug" value="{{ old('slug', $job->slug) }}" maxlength="191" placeholder="generated-from-title">
                @error('slug') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="company_id">Company *</label>
                <select id="company_id" name="company_id" required>
                    <option value="">Select a company</option>
                    @foreach ($companies as $company)
                        <option value="{{ $company->id }}" @selected(old('company_id', $job->company_id) == $company->id)>{{ $company->name }}</option>
                    @endforeach
                </select>
                @error('company_id') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="job_category_id">Category</label>
                <select id="job_category_id" name="job_category_id">
                    <option value="">Uncategorized</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('job_category_id', $job->job_category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('job_category_id') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="employment_type">Employment type *</label>
                <select id="employment_type" name="employment_type" required>
                    @foreach (\App\Models\Job::EMPLOYMENT_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('employment_type', $job->employment_type ?? 'full_time') === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                    @endforeach
                </select>
                @error('employment_type') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="workplace_type">Workplace *</label>
                <select id="workplace_type" name="workplace_type" required>
                    @foreach (\App\Models\Job::WORKPLACE_TYPES as $type)
                        <option value="{{ $type }}" @selected(old('workplace_type', $job->workplace_type ?? 'onsite') === $type)>{{ \Illuminate\Support\Str::headline($type) }}</option>
                    @endforeach
                </select>
                @error('workplace_type') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="location">Location *</label>
                <input id="location" name="location" value="{{ old('location', $job->location) }}" required maxlength="191">
                @error('location') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="seniority_level">Job level</label>
                <select id="seniority_level" name="seniority_level">
                    <option value="">Not specified</option>
                    @foreach (\App\Models\Job::SENIORITY_LEVELS as $level)
                        <option value="{{ $level }}" @selected(old('seniority_level', $job->seniority_level) === $level)>{{ \Illuminate\Support\Str::headline($level) }}</option>
                    @endforeach
                </select>
                @error('seniority_level') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="experience_required">Experience</label>
                <input id="experience_required" name="experience_required" value="{{ old('experience_required', $job->experience_required) }}" maxlength="191" placeholder="e.g. Less than 1 year">
                @error('experience_required') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="status">Status *</label>
                <select id="status" name="status" required>
                    @foreach (\App\Models\Job::STATUSES as $status)
                        <option value="{{ $status }}" @selected(old('status', $job->status ?? 'draft') === $status)>{{ \Illuminate\Support\Str::headline($status) }}</option>
                    @endforeach
                </select>
                @error('status') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="salary_min">Minimum salary</label>
                <input id="salary_min" name="salary_min" type="number" min="0" step="0.01" value="{{ old('salary_min', $job->salary_min) }}">
                @error('salary_min') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="salary_max">Maximum salary</label>
                <input id="salary_max" name="salary_max" type="number" min="0" step="0.01" value="{{ old('salary_max', $job->salary_max) }}">
                @error('salary_max') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="salary_currency">Currency code *</label>
                <input id="salary_currency" name="salary_currency" value="{{ old('salary_currency', $job->salary_currency ?? 'NPR') }}" minlength="3" maxlength="3" required>
                @error('salary_currency') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="salary_period">Salary period</label>
                <select id="salary_period" name="salary_period">
                    <option value="">Not specified</option>
                    @foreach (\App\Models\Job::SALARY_PERIODS as $period)
                        <option value="{{ $period }}" @selected(old('salary_period', $job->salary_period) === $period)>{{ \Illuminate\Support\Str::headline($period) }}</option>
                    @endforeach
                </select>
                @error('salary_period') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="openings">Vacancies *</label>
                <input id="openings" name="openings" type="number" min="1" value="{{ old('openings', $job->openings ?? 1) }}" required>
                @error('openings') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="application_deadline">Application deadline</label>
                <input id="application_deadline" name="application_deadline" type="date" value="{{ old('application_deadline', $job->application_deadline?->format('Y-m-d')) }}">
                @error('application_deadline') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field">
                <label for="published_at">Published at</label>
                <input id="published_at" name="published_at" type="datetime-local" value="{{ old('published_at', $job->published_at?->format('Y-m-d\TH:i')) }}">
                @error('published_at') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="description">Description *</label>
                <textarea id="description" name="description" rows="7" required>{{ old('description', $job->description) }}</textarea>
                @error('description') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="requirements">Requirements</label>
                <textarea id="requirements" name="requirements" rows="5">{{ old('requirements', $job->requirements) }}</textarea>
                @error('requirements') <span class="field-error">{{ $message }}</span> @enderror
            </div>
            <div class="form-field form-field-wide">
                <label for="responsibilities">Responsibilities</label>
                <textarea id="responsibilities" name="responsibilities" rows="5">{{ old('responsibilities', $job->responsibilities) }}</textarea>
                @error('responsibilities') <span class="field-error">{{ $message }}</span> @enderror
            </div>
        </div>
        @include('admin.partials.form-actions', ['indexRoute' => 'admin.jobs.index', 'submitLabel' => $job->exists ? 'Save vacancy' : 'Create vacancy'])
    </form>
</section>
@endsection
