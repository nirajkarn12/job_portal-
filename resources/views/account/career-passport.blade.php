@extends('layouts.panel')

@section('page-title', 'Career Passport')

@section('panel-content')
@php($latestAssessment = $assessments->firstWhere('status', \App\Models\CareerAssessment::STATUS_COMPLETED))
<section class="account-dashboard" aria-labelledby="career-passport-title">
    <section class="welcome-panel">
        <div>
            <p class="eyebrow">AI CAREER HUB</p>
            <h2 id="career-passport-title">Career Passport</h2>
            <p>Review your profile readiness and get private, evidence-based feedback on your CV.</p>
        </div>
        <div class="dashboard-actions">
            <a class="secondary-link" href="{{ route('account.profile.edit') }}">Edit career profile</a>
            <a class="primary-link" href="{{ route('admin.dashboard') }}">Back to dashboard</a>
        </div>
    </section>

    <section class="stats-grid" aria-label="Career readiness summary">
        <article class="stat-card">
            <span class="stat-label">Profile completeness</span>
            <strong>{{ $profileReadiness['score'] }}%</strong>
            <span class="stat-hint">A checklist score, not a prediction of employment.</span>
        </article>
        @if ($latestAssessment)
            <article class="stat-card">
                <span class="stat-label">AI career readiness</span>
                <strong>{{ $latestAssessment->result['readiness_score'] }}%</strong>
                <span class="stat-hint">Guidance based on your submitted CV and career profile.</span>
            </article>
            <article class="stat-card">
                <span class="stat-label">CV quality</span>
                <strong>{{ $latestAssessment->result['cv_quality_score'] }}%</strong>
                <span class="stat-hint">Review the feedback below before making changes.</span>
            </article>
        @else
            <article class="stat-card">
                <span class="stat-label">AI career readiness</span>
                <strong>Not assessed</strong>
                <span class="stat-hint">Complete an AI CV analysis to receive this guidance score.</span>
            </article>
        @endif
    </section>

    <section class="table-card" aria-labelledby="profile-completeness-title">
        <div class="section-heading">
            <div>
                <h2 id="profile-completeness-title">Profile completeness</h2>
                <p>Improve these areas to give future career tools more useful information.</p>
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Profile area</th><th>Progress</th><th>Next step</th></tr></thead>
                <tbody>
                @foreach ($profileReadiness['factors'] as $factor)
                    <tr>
                        <td class="table-name">{{ $factor['label'] }}</td>
                        <td>{{ $factor['earned'] }} / {{ $factor['maximum'] }}</td>
                        <td>{{ $factor['suggestion'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </section>

    <section class="table-card" aria-labelledby="ai-consent-title">
        <div class="section-heading">
            <div>
                <h2 id="ai-consent-title">AI processing consent</h2>
                <p>Consent is optional and can be withdrawn at any time.</p>
            </div>
            <span class="status-chip {{ $aiConsent ? 'status-positive' : 'status-neutral' }}">
                {{ $aiConsent ? 'Enabled' : 'Not enabled' }}
            </span>
        </div>
        <p>When enabled, the CV you submit (which may contain your name or contact details) and relevant career profile details are sent to OpenAI for analysis. Account contact fields are not added separately. Requests ask OpenAI not to store the response, but provider data policies may still apply. Results stay private to you and remain until you delete them.</p>
        <form method="POST" action="{{ route('account.career-passport.consent') }}">
            @csrf
            <input type="hidden" name="enabled" value="0">
            <label class="account-remember" for="career-ai-consent">
                <input id="career-ai-consent" name="enabled" type="checkbox" value="1" @checked(old('enabled', $aiConsent))>
                <span>I agree to have the submitted CV and relevant career profile details processed by OpenAI for career feedback.</span>
            </label>
            @error('enabled') <span class="field-error">{{ $message }}</span> @enderror
            <div class="form-actions">
                <button class="primary-button" type="submit">{{ $aiConsent ? 'Update consent' : 'Save consent' }}</button>
            </div>
        </form>
    </section>

    <section class="table-card" aria-labelledby="cv-analysis-title">
        <div class="section-heading">
            <div>
                <h2 id="cv-analysis-title">CV Analyzer</h2>
                <p>Analyze a PDF or DOCX up to {{ (int) config('ai.resume_max_kb', 10240) / 1024 }} MB.</p>
            </div>
        </div>

        @if (! $providerConfigured)
            <div class="empty-state">OpenAI analysis is not configured yet. An administrator must add the API key and model to the environment. Your CV will not be sent until the analyzer is configured.</div>
        @elseif (! $aiConsent)
            <div class="empty-state">Enable AI processing consent above before requesting an analysis.</div>
        @else
            <form class="admin-form-grid" method="POST" enctype="multipart/form-data" action="{{ route('account.career-passport.assessments.store') }}">
                @csrf
                <fieldset class="account-employer-fields">
                    <legend>Choose a resume source</legend>
                    <label class="account-remember" for="assessment-source-upload">
                        <input id="assessment-source-upload" name="source" type="radio" value="upload" data-career-assessment-source @checked(old('source', 'upload') === 'upload')>
                        <span>Upload a PDF or DOCX for this assessment. Your profile resume will not be replaced.</span>
                    </label>
                    @if ($existingResumeAvailable)
                        <label class="account-remember" for="assessment-source-existing">
                            <input id="assessment-source-existing" name="source" type="radio" value="existing" data-career-assessment-source @checked(old('source') === 'existing')>
                            <span>Use the resume already saved to my profile.</span>
                        </label>
                    @endif
                    @error('source') <span class="field-error">{{ $message }}</span> @enderror
                </fieldset>
                <div data-career-assessment-upload>
                    <label for="career-assessment-resume">Resume file</label>
                    <input id="career-assessment-resume" name="resume_file" type="file" accept=".pdf,.docx,application/pdf,application/vnd.openxmlformats-officedocument.wordprocessingml.document" required>
                    @error('resume_file') <span class="field-error">{{ $message }}</span> @enderror
                </div>
                <p class="account-field-hint">The analysis is private to your account. The file is stored privately with this assessment and is deleted when you delete the assessment.</p>
                <div class="form-actions">
                    <button class="primary-button" type="submit">Analyze CV</button>
                </div>
            </form>
        @endif
    </section>

    <section class="table-card" aria-labelledby="assessment-history-title">
        <div class="section-heading">
            <div>
                <h2 id="assessment-history-title">Your assessments</h2>
                <p>Results are retained until you delete them.</p>
            </div>
            <a class="subtle-link" href="{{ route('account.career-passport') }}">Refresh status</a>
        </div>
        @forelse ($assessments as $assessment)
            @php($statusLabel = match ($assessment->status) {
                \App\Models\CareerAssessment::STATUS_PENDING => 'Queued',
                \App\Models\CareerAssessment::STATUS_PROCESSING => 'Processing',
                \App\Models\CareerAssessment::STATUS_COMPLETED => 'Complete',
                \App\Models\CareerAssessment::STATUS_CANCELLED => 'Cancelled',
                default => 'Failed',
            })
            <article class="account-panel">
                <div class="section-heading">
                    <div>
                        <h3>CV assessment · {{ $assessment->created_at->format('M j, Y g:i A') }}</h3>
                        <span class="status-chip {{ $assessment->status === \App\Models\CareerAssessment::STATUS_COMPLETED ? 'status-positive' : 'status-neutral' }}">{{ $statusLabel }}</span>
                    </div>
                    <form method="POST" action="{{ route('account.career-passport.assessments.destroy', $assessment) }}">
                        @csrf
                        @method('DELETE')
                        <button class="text-button" type="submit">Delete assessment and CV copy</button>
                    </form>
                </div>

                @if ($assessment->status === \App\Models\CareerAssessment::STATUS_COMPLETED && is_array($assessment->result))
                    <p>{{ $assessment->result['readiness_summary'] }}</p>
                    <p>{{ $assessment->result['cv_quality_summary'] }}</p>

                    @if ($assessment->result['strengths'])
                        <h4>Strengths found</h4>
                        <ul>@foreach ($assessment->result['strengths'] as $strength)<li>{{ $strength }}</li>@endforeach</ul>
                    @endif

                    @if ($assessment->result['weaknesses'])
                        <h4>Areas to improve</h4>
                        <ul>
                            @foreach ($assessment->result['weaknesses'] as $weakness)
                                <li><strong>{{ $weakness['area'] }}:</strong> {{ $weakness['finding'] }} {{ $weakness['suggestion'] }} <small>Evidence: {{ $weakness['evidence'] }}</small></li>
                            @endforeach
                        </ul>
                    @endif

                    @if ($assessment->result['skills_found'])
                        <h4>Skills identified in your CV</h4>
                        <p>{{ implode(', ', $assessment->result['skills_found']) }}</p>
                    @endif

                    @if ($assessment->result['skills_to_develop'])
                        <h4>Skills to consider developing</h4>
                        <ul>@foreach ($assessment->result['skills_to_develop'] as $item)<li><strong>{{ $item['skill'] }}:</strong> {{ $item['reason'] }}</li>@endforeach</ul>
                    @endif

                    @if ($assessment->result['recommendations'])
                        <h4>Suggested next steps</h4>
                        <ul>@foreach ($assessment->result['recommendations'] as $recommendation)<li>{{ $recommendation }}</li>@endforeach</ul>
                    @endif
                    <p class="account-field-hint">AI-generated career guidance can be incomplete. Review it and verify any important details.</p>
                @elseif ($assessment->status === \App\Models\CareerAssessment::STATUS_FAILED)
                    <p>The analysis could not be completed. Check the OpenAI configuration and queue worker, then submit the CV again.</p>
                @elseif ($assessment->status === \App\Models\CareerAssessment::STATUS_CANCELLED)
                    <p>The analysis was cancelled because AI processing consent was withdrawn.</p>
                @else
                    <p>The assessment is queued or processing. Refresh this page to see the latest status.</p>
                @endif
            </article>
        @empty
            <div class="empty-state">You have no CV assessments yet.</div>
        @endforelse
    </section>
</section>
@endsection
