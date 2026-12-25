# AI Career Hub Implementation Roadmap

This document is the handoff plan for implementing the AI Career Hub in phases. Update the status and acceptance checklist here as each phase is completed.

## Project snapshot

- The application is Laravel 12 with candidate, employer, trainer, and administrator accounts.
- Candidates can maintain basic profile details, upload a private resume, apply for jobs, and save jobs.
- Candidate career details and AI-processing consent are implemented in Phase 1.
- AI provider configuration is present, but no provider is selected and no AI requests are active.
- Resume files use private Media Library storage. Keep CVs and AI results private.
- Employer accounts currently do not manage their own vacancies; portal administrators manage listings. Address this before employer-facing recruitment assistance.

## Phase status

| Phase | Scope | Status |
|---|---|---|
| 1 | Candidate data and AI foundation | **Implemented; apply migration to the target database** |
| 2 | AI Career Passport and CV Analyzer | Planned |
| 3 | AI Smart Job Matching | Planned |
| 4 | AI CV Builder and Cover Letter Generator | Planned |
| 5 | AI Career Assistant and Career Roadmap | Planned |
| 6 | AI Interview Simulator and Job Scam Detector | Planned |
| 7 | Employer Recruitment Assistant | Planned |

## Phase 1 — Candidate data and AI foundation

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_1.md](AI_CAREER_HUB_PHASE_1.md).

**Status:** Implemented. The feature tests exercised the migration; run `php artisan migrate` in the intended local or deployment database before using the profile fields there.

### Delivered

- Candidate career profile with skills, education, work experience, and career interests.
- Candidate-only profile editing with nested validation.
- Optional, revocable AI-processing consent stored with a timestamp and consent version.
- `CandidateProfile::hasCurrentAiProcessingConsent()` for future AI features to check before processing profile data.
- Provider-neutral configuration in `config/ai.php` and placeholders in `.env.example`.
- Dynamic profile form rows for skills, education, and experience.

### Main files

- `app/Models/CandidateProfile.php`
- `app/Models/User.php`
- `app/Http/Requests/AccountProfileRequest.php`
- `app/Http/Controllers/AccountProfileController.php`
- `database/migrations/2026_12_22_000001_create_candidate_profiles_table.php`
- `resources/views/account/profile.blade.php`
- `resources/js/candidate-profile.js`
- `config/ai.php`

### Completion checks

- [x] Candidate profile data can be saved and edited.
- [x] AI consent can be granted and withdrawn.
- [x] Non-candidate accounts cannot write candidate career data.
- [x] Focused profile tests pass; frontend build and PHP formatting pass.
- [ ] Run the migration against the intended non-test database.
- [ ] Choose an AI provider and set credentials only in the environment, not source control, before enabling AI requests.

## Phase 2 — AI Career Passport and CV Analyzer

Detailed scope and implementation handoff: [AI_CAREER_HUB_PHASE_2.md](AI_CAREER_HUB_PHASE_2.md).

### Scope

- Build a Career Passport view with profile completeness, career readiness, CV quality, skill strengths, skill gaps, and suitable next steps.
- Analyze candidate-uploaded PDF and DOCX resumes. Keep this analyzer-specific file allowlist narrower than the portal's general attachment support.
- Return structured results that the UI can render and the candidate can review.
- Explain scores and recommendations; distinguish measurable profile completeness from subjective AI feedback.
- Use the Phase 1 consent check before sending personal data to an external provider.

### Acceptance checks

- Only the authenticated candidate can view or remove their own analysis.
- Unsupported, corrupt, and oversized files produce clear validation errors.
- Processing runs through the queue with visible pending/failure states; provider failures are logged without logging CV contents.
- Results identify evidence and recommendations without claiming uncertain facts as true.
- Tests cover consent denial, private ownership, supported file types, malformed provider output, and provider failure.

## Phase 3 — AI Smart Job Matching

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_3.md](AI_CAREER_HUB_PHASE_3.md).

### Scope

- Recommend active vacancies using candidate skills, education, experience, location, and career interests.
- Show an understandable compatibility percentage and the factors that raised or lowered the match.
- Begin with deterministic, testable scoring over structured profile and job data; use AI only to improve explanations where appropriate.
- Exclude closed, expired, and unpublished vacancies. Link to the existing job detail and application flows.

### Acceptance checks

- Scores remain within 0–100 and explain their main contributing factors.
- Missing profile data lowers confidence or reduces available factors rather than inventing data.
- Recommendations do not expose another candidate's profile.
- Tests cover exact/partial skill matches, location, missing fields, and closed or expired vacancies.

## Phase 4 — AI CV Builder and Cover Letter Generator

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_4.md](AI_CAREER_HUB_PHASE_4.md).

### Scope

- Build editable, ATS-friendly CVs from candidate profile data with a small set of accessible templates.
- Allow preview and private PDF download.
- Generate a vacancy-specific cover letter and application email using the candidate's real experience and the selected job description.
- Keep generated content editable and require candidate review; never submit an application automatically.

### Acceptance checks

- Generated text does not invent degrees, employers, dates, or skills absent from candidate data.
- CV and letter previews are private to the owner and downloadable only through authenticated routes.
- PDF output handles long sections and Nepali/English text as supported by the selected fonts.
- Tests cover ownership, editing, downloads, empty profiles, and unsupported or missing job data.

## Phase 5 — AI Career Assistant and Career Roadmap

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_5.md](AI_CAREER_HUB_PHASE_5.md).

### Scope

- Add a candidate-facing assistant that supports Nepali and English career questions, job-search help, and skill-development guidance.
- Generate a career roadmap based on education, interests, current skills, and stated goals.
- Ground job-related answers in published portal data and route users to existing application, profile, and training pages.
- Keep conversation history controls and clear handling for provider errors.

### Acceptance checks

- The assistant does not claim to have applied for a job or changed account data unless the user performs the action in the portal.
- Answers distinguish portal facts from general guidance and avoid making up vacancies or training programs.
- Users can clear or remove their conversation history; private profile details are only used with valid consent.
- Tests cover English and Nepali handling, grounding, consent, ownership, and provider failure.

## Phase 6 — AI Interview Simulator and Job Scam Detector

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_6.md](AI_CAREER_HUB_PHASE_6.md).

### Scope

- Run text-based mock interviews by job category, evaluate responses against a visible rubric, and provide practical feedback.
- Analyze pasted job descriptions or advertisements for suspicious patterns such as payment requests, unverifiable contacts, or unrealistic promises.
- Show evidence and uncertainty. Scam analysis is a warning aid, not a definitive accusation or guarantee of safety.

### Acceptance checks

- Interview feedback is practice-only and is not shared with employers or used in hiring decisions.
- Scam results list the exact warning signals found and recommend independent verification.
- Tests cover incomplete answers, unsupported categories, mixed legitimate/suspicious evidence, and provider errors.

## Phase 7 — Employer Recruitment Assistant

Detailed implementation handoff: [AI_CAREER_HUB_PHASE_7.md](AI_CAREER_HUB_PHASE_7.md).

### Prerequisites

- Define and implement employer-owned vacancy management and application access. Currently, portal administrators manage job listings.
- Decide what candidate data employers may see and obtain appropriate candidate consent before sharing AI-generated profile analysis.

### Scope

- Summarize applications and compare candidate evidence with vacancy requirements.
- Highlight relevant experience and missing requirements without making unsupported claims.
- Help employers organize a shortlist while leaving every selection/rejection decision to a human.

### Acceptance checks

- Employers can access only applications for vacancies they own or are authorized to manage.
- AI does not automatically reject, rank out, or advance candidates.
- Recommendations include source evidence and are auditable; tests cover authorization, candidate privacy, and human review.

## Shared implementation and privacy rules

Apply these rules in every phase:

1. Check `hasCurrentAiProcessingConsent()` before sending candidate profile or CV data to an AI provider. Do not treat account creation or resume upload as consent.
2. Keep API keys in `.env` or the deployment secret store. Never add keys, CV contents, or full prompts containing personal data to source control or routine logs.
3. Use server-side validation, authorization, request throttling, timeouts, and queued work for longer AI tasks. Handle provider errors explicitly.
4. Minimize data sent to providers, document retention, and give users a way to delete AI-generated personal results.
5. Treat AI output as untrusted input: validate expected response structure and escape rendered text.
6. Do not make hiring decisions automatically. Scores and generated advice must be explainable and subject to human judgment.
7. Add focused Laravel tests for behavior and authorization. Run the relevant feature tests and `npm run build` for frontend changes.

## Resuming work

Before starting a phase, inspect `git status --short` and preserve existing changes. Then update the phase status and acceptance checks in this document as work progresses.

To continue, ask: **“Proceed with Phase 2 from `AI_CAREER_HUB_ROADMAP.md`.”**
