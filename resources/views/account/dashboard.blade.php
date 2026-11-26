@extends('layouts.public')

@section('title', 'My account')

@section('content')
<section class="account-dashboard" aria-labelledby="account-dashboard-title">
    <div class="account-dashboard-heading">
        <div class="account-dashboard-identity">
            @if ($account->profilePhoto())
                <img class="account-dashboard-avatar" src="{{ route('account.profile.photo') }}" alt="">
            @endif
            <div>
                <p class="portal-eyebrow">{{ match ($account->account_type) { 'employer' => 'EMPLOYER ACCOUNT', 'trainer' => 'TRAINER ACCOUNT', default => 'JOB SEEKER ACCOUNT' } }}</p>
                <h1 id="account-dashboard-title">Welcome, {{ $account->name }}</h1>
                <p>{{ $account->email }}</p>
            </div>
        </div>
        <div class="account-dashboard-actions">
            <a class="portal-button portal-button-secondary" href="{{ route('account.profile.edit') }}">Edit profile</a>
            <a class="portal-button" href="{{ route('jobs.index') }}">Browse jobs <span aria-hidden="true">→</span></a>
        </div>
    </div>

    @if ($account->account_type === 'employer')
        <section class="account-panel" aria-labelledby="employer-status-title">
            <h2 id="employer-status-title">Employer profile</h2>
            @if ($account->company)
                <p class="account-company-name">{{ $account->company->name }}</p>
                <span class="status-chip {{ $account->company->is_active ? 'status-positive' : 'status-neutral' }}">
                    {{ $account->company->is_active ? 'Approved' : 'Pending approval' }}
                </span>
                @if ($account->company->is_active)
                    <p>Your company profile is active. Job listings are currently managed by the portal administrators.</p>
                @else
                    <p>Your company profile is hidden from the public site until an administrator approves it. Job listings are managed by the portal administrators.</p>
                @endif
            @else
                <p>No company is linked to this account yet. Contact the portal team to complete your employer profile.</p>
            @endif
            @if ($contactEmail)
                <a class="portal-text-link" href="mailto:{{ $contactEmail }}">Contact the portal team</a>
            @endif
        </section>
    @elseif ($account->account_type === 'candidate')
        <section class="account-panel" aria-labelledby="applications-heading">
            <div class="portal-section-heading">
                <div><p class="portal-eyebrow">YOUR ACTIVITY</p><h2 id="applications-heading">Recent applications</h2></div>
                <a class="portal-text-link" href="{{ route('jobs.index') }}">Find more jobs <span aria-hidden="true">→</span></a>
            </div>
            @forelse ($applications as $application)
                <a class="account-application-row" href="{{ route('jobs.show', ['job' => $application->job->slug]) }}">
                    <span><strong>{{ $application->job->title }}</strong><small>{{ $application->job->company->name }}</small></span>
                    <span class="status-chip">{{ \Illuminate\Support\Str::headline($application->status) }}</span>
                </a>
            @empty
                <p>You have no applications yet. Browse current openings to find your next opportunity.</p>
            @endforelse
        </section>
        <section class="account-panel" aria-labelledby="saved-jobs-heading">
            <div class="portal-section-heading">
                <div><p class="portal-eyebrow">YOUR LIST</p><h2 id="saved-jobs-heading">Saved jobs</h2></div>
                <a class="portal-text-link" href="{{ route('jobs.index') }}">Browse jobs <span aria-hidden="true">→</span></a>
            </div>
            @forelse ($savedJobs as $savedJob)
                <a class="account-application-row" href="{{ route('jobs.show', ['job' => $savedJob->slug]) }}">
                    <span><strong>{{ $savedJob->title }}</strong><small>{{ $savedJob->company->name }} · {{ $savedJob->location }}</small></span>
                    <span class="status-chip">{{ $savedJob->application_deadline && $savedJob->application_deadline->lt(today()) ? 'Expired' : 'View job' }}</span>
                </a>
            @empty
                <p>You have no saved jobs yet. Save roles that interest you to find them here.</p>
            @endforelse
        </section>
    @else
        <section class="account-panel" aria-labelledby="trainer-link-title">
            <h2 id="trainer-link-title">Trainer profile setup</h2>
            <p>Your trainer login is not linked to an active trainer profile yet. Please contact the portal administrator to finish setup.</p>
            @if ($contactEmail)
                <a class="portal-text-link" href="mailto:{{ $contactEmail }}">Contact the portal team</a>
            @endif
        </section>
    @endif
</section>
@endsection
