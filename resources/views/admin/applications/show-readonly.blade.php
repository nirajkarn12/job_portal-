@extends('layouts.panel')

@section('page-title', 'Job application')

@section('panel-content')
<section class="resource-form-card">
    <div class="form-intro">
        <h2>{{ $application->job?->title ?? 'Job application' }}</h2>
        <p>Application submitted {{ $application->submitted_at?->format('M j, Y') ?? '—' }}.</p>
    </div>

    <dl class="resource-details">
        <div><dt>Status</dt><dd>{{ \Illuminate\Support\Str::headline($application->status) }}</dd></div>
        <div><dt>Candidate</dt><dd>{{ $application->user?->name ?? '—' }}</dd></div>
        <div><dt>Email</dt><dd>{{ $application->user?->email ?? '—' }}</dd></div>
        @if ($application->resumeMedia() || ($application->resume_path && $application->resume_original_name))
            <div><dt>Resume</dt><dd><a class="subtle-link" href="{{ route('admin.applications.resume', $application) }}">Download resume</a></dd></div>
        @elseif ($application->resume_url)
            <div><dt>Resume</dt><dd><a class="subtle-link" href="{{ $application->resume_url }}" target="_blank" rel="noopener noreferrer">Open resume link</a></dd></div>
        @endif
        @if ($application->cover_letter)
            <div><dt>Cover letter</dt><dd>{{ $application->cover_letter }}</dd></div>
        @endif
    </dl>

    <div class="form-actions">
        <a class="secondary-link" href="{{ route('admin.applications.index') }}">Back to applications</a>
    </div>
</section>
@endsection
