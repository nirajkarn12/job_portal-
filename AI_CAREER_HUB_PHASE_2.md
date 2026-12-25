# AI Career Hub — Phase 2 Specification

## Career Passport and CV Analyzer

This document defines the next implementation phase after the foundation in Phase 1. It is a feature specification and implementation handoff; it does not mean Phase 2 has been implemented.

## Goal

Help a candidate understand how complete their career profile and CV are, identify evidence-backed strengths and gaps, and decide what to improve next. The result is career guidance, not a hiring decision or a guarantee of employment.

## Existing foundation

- Candidate career details are stored in the `candidate_profiles` table and exposed through `User::candidateProfile`.
- Candidates can edit skills, education, work experience, and career interests from their account profile.
- AI processing consent is optional, revocable, versioned, and checked by `CandidateProfile::hasCurrentAiProcessingConsent()`.
- Resume files are stored privately through the existing Media Library integration.
- `config/ai.php` provides provider-neutral settings, but no provider is configured and there is no active AI request implementation.

Before starting, inspect the current worktree and preserve existing changes. Apply the Phase 1 migration to the intended database if it has not already been applied.

## Candidate experience

1. A candidate opens **Career Passport** from their account.
2. The page shows profile completeness and any available assessment, with clear status such as queued, processing, complete, or failed.
3. If analysis requires an external AI provider and the candidate has not granted current consent, explain what data would be processed and let them opt in. Do not send profile or resume data before consent.
4. The candidate selects their existing resume or uploads a supported PDF/DOCX CV for analysis.
5. The candidate can review the assessment, its evidence, and suggested improvements. The candidate remains in control of their profile and CV.
6. The candidate can request a new assessment after updating their profile or resume and can remove stored assessment results.

If no provider is configured, do not present a successful-looking AI result. Keep local profile-completeness information available and show a clear unavailable status for AI analysis.

## Feature requirements

### Career Passport

- Show profile completeness separately from AI-generated feedback.
- Present a readiness indicator with its components and explanations. Define and document the scoring rubric before implementation; it must not be presented as a prediction of hiring success.
- Summarize candidate-provided skills, education, and work history.
- Offer practical improvement steps grounded in missing or incomplete profile information.
- Do not infer sensitive characteristics or penalize age, gender, ethnicity, disability, or a photo.
- Keep job compatibility percentages and full vacancy matching in Phase 3. Phase 2 may show general next steps, but must not claim to provide the Phase 3 matching feature.

### CV Analyzer

- Accept PDF and DOCX for analysis only. The existing general resume-upload field accepts additional formats; do not assume every accepted attachment is analyzable.
- Validate file size and content type server-side. Handle corrupt, scanned/unreadable, encrypted, and unsupported documents with explicit user-facing outcomes.
- Assess CV structure, clarity, chronology, relevance, skills evidence, and use of concrete achievements.
- Compare skills only against a clearly identified source, such as the candidate's stated target role or published portal vacancies. Explain when there is not enough information to identify a skill gap.
- Return actionable suggestions and identify the CV text or profile evidence behind each major finding.
- Never fabricate employers, dates, degrees, achievements, or skills. Treat extracted content and provider output as untrusted.

## Data and processing design

Use the existing private resume media rather than copying the full CV into a new database column. Add an assessment record that belongs to the candidate and can represent asynchronous processing. Before implementation, agree the exact schema; it should support at least:

- candidate owner and resume/media reference;
- processing status (`pending`, `processing`, `completed`, `failed`);
- validated structured result data and assessment timestamp;
- provider/model metadata needed for operational traceability, without storing secrets;
- optional expiration or deletion metadata.

Keep the structured result separate from the uploaded file. Store only data needed to display the assessment. Deleting the assessment must not unexpectedly delete the candidate's resume; deleting the resume must not leave an assessment that implies the deleted CV is still available.

Run analysis in a queued job with bounded retries, a timeout, and an explicit terminal failure state. Prevent duplicate in-flight analyses for the same candidate and resume. Add throttling to assessment requests. Provider logs must not contain CV text, profile payloads, API keys, or sensitive response data.

Use a provider-neutral application service and validate the provider response against a strict schema before saving or rendering it. Do not add a provider package or enable external processing until a provider is chosen and its credentials are configured outside source control.

## Suggested implementation sequence

1. Confirm the provider, data-retention policy, analyzer file-size limit, and assessment expiration behavior.
2. Define the assessment model, migration, ownership policy, status transitions, and result schema.
3. Add a provider contract and one configured implementation with explicit timeout/error handling.
4. Add extraction for PDF/DOCX, strict validation, queue job, request throttling, and tests for failure paths.
5. Add candidate-only routes and views for the Career Passport and analysis workflow.
6. Add consent/revocation checks and assessment deletion behavior.
7. Verify accessibility, private file access, and mobile layouts; run focused tests and the frontend production build.

## Acceptance checklist

- [ ] Current consent is required before any external processing of candidate profile or CV data.
- [ ] A candidate cannot view, delete, or trigger another candidate's assessment.
- [ ] No configured provider produces a clear unavailable state, not a fabricated success.
- [ ] Unsupported, oversized, corrupt, and unreadable files produce explicit outcomes.
- [ ] Queue processing exposes pending, completed, and failed states and handles provider timeouts.
- [ ] Assessment results pass strict schema validation before persistence or display.
- [ ] Findings provide explanations and evidence; uncertain or missing data is not invented.
- [ ] CV contents and secrets do not appear in routine logs.
- [ ] Candidates can remove saved assessment results without accidental deletion of unrelated profile data.
- [ ] Focused feature tests cover consent, authorization, file validation, queue status, provider failure, malformed output, and deletion.
- [ ] Relevant Laravel tests and `npm run build` pass.

## Explicitly out of scope

- Job compatibility scores and personalized vacancy ranking (Phase 3).
- CV template generation, PDF export, cover letters, or application emails (Phase 4).
- Interview simulation, conversational career assistant, employer candidate analysis, or automated hiring decisions.
- Sending CVs or assessment results to employers.

## Resume instruction

When ready, ask: **“Proceed with Phase 2 using `AI_CAREER_HUB_PHASE_2.md` and update the status in `AI_CAREER_HUB_ROADMAP.md`.”**
