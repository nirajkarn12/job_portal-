# AI Career Hub — Phase 1 Specification

## Candidate data and AI foundation

**Status:** Implemented in code. The migration must still be applied to each intended non-test database.

## Goal

Provide candidate-owned structured career information and an explicit, revocable consent record before later phases introduce external AI processing.

## Delivered

- Candidate profile fields for skills, education, work experience, and career interests.
- Candidate-only editing with nested server-side validation.
- Optional AI-processing consent stored with a timestamp and consent version.
- `CandidateProfile::hasCurrentAiProcessingConsent()` for future server-side consent checks.
- Provider-neutral configuration in `config/ai.php`; no provider is selected and no AI requests are active.
- Dynamic form rows for the structured candidate details.

## Main implementation files

- `database/migrations/2026_12_22_000001_create_candidate_profiles_table.php`
- `app/Models/CandidateProfile.php`
- `app/Models/User.php`
- `app/Http/Requests/AccountProfileRequest.php`
- `app/Http/Controllers/AccountProfileController.php`
- `resources/views/account/profile.blade.php`
- `resources/js/candidate-profile.js`
- `config/ai.php`
- `.env.example`
- `tests/Feature/AccountProfileTest.php`

## Operational steps

1. Inspect `git status --short` and preserve existing changes.
2. Back up the target database according to the project's normal deployment process.
3. Apply the migration with `php artisan migrate` in the intended environment.
4. Confirm the candidate profile edit page can save and reload the new data.
5. Keep `AI_PROVIDER`, `AI_MODEL`, and `AI_API_KEY` unset until a provider is deliberately chosen and a later phase implements its integration. Store credentials in environment/deployment secrets only.

## Verification completed

- [x] Candidate profile fields save and reload.
- [x] Consent can be granted and revoked.
- [x] Employer accounts cannot write candidate career data.
- [x] `php artisan test --filter=AccountProfileTest` passed (6 tests, 44 assertions).
- [x] Frontend production build passed.
- [x] PHP formatting and diff checks passed.
- [ ] Apply migration to each intended non-test database.

## Out of scope

No AI provider calls, CV analysis, readiness scores, job matching, generated documents, chat assistant, or employer AI features are implemented in this phase.

## Handoff

Use [AI_CAREER_HUB_ROADMAP.md](AI_CAREER_HUB_ROADMAP.md) for phase status. Before proceeding, verify the migration state for the target database.
