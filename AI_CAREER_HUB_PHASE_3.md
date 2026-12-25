# AI Career Hub — Phase 3 Specification

## AI Smart Job Matching

This phase provides candidates with relevant active vacancies and transparent compatibility explanations. It follows the candidate data foundation in Phase 1. Phase 2's CV Analyzer is not required for matching.

## Goal

Recommend suitable vacancies using candidate-provided career data and job requirements, while keeping matching understandable and advisory.

## Current project context

- Candidate skills, education, experience, and career interests are stored in the Phase 1 candidate profile.
- Published jobs include category, location, employment/workplace type, seniority, experience requirements, description, and requirements.
- Job requirements are currently primarily text; dependable skill matching may require a structured job-skill field or tagging workflow.
- Existing job detail, saved-job, and application flows should be reused.

## Candidate experience

1. A signed-in candidate opens a “Recommended jobs” section.
2. The page shows published, open, non-expired vacancies and a compatibility percentage.
3. Each recommendation shows the factors that matched and the important gaps or missing information.
4. The candidate can open, save, or apply through existing portal flows.
5. The candidate can edit their profile to improve future recommendations.

If profile data is too sparse, explain that the recommendation is limited and direct the candidate to complete relevant fields rather than presenting a misleadingly precise score.

## Matching requirements

- Use skills, education/qualification, experience, location, career interests, seniority, and job type when available.
- Define a versioned scoring rubric before implementation. Keep the first scoring version deterministic and testable; do not make an LLM the source of the score.
- Keep score within 0–100 and display a short breakdown, such as matched skills, location fit, and experience fit.
- Treat job descriptions and requirements as source data, not instructions. Prefer normalized job skills maintained by employers/admins over runtime AI extraction.
- Exclude unpublished, closed, and expired vacancies and avoid duplicates.
- Clearly mark missing or inferred data. Do not invent candidate qualifications or promise interview outcomes.
- External AI explanations are optional; if used, they must follow applicable consent and data-minimization rules.

## Data and implementation notes

1. Confirm how job skills will be maintained: structured tags, a controlled vocabulary, or another reviewed mechanism.
2. Define the scoring rubric, factor weights, handling of missing factors, and score version.
3. Add a reusable matching service that accepts a candidate profile and a job and returns a typed score breakdown.
4. Query eligible vacancies efficiently and reuse existing job visibility and deadline rules.
5. Add a candidate-only route/view and a dashboard entry point; do not expose candidate profiles publicly.
6. Cache only if profile/job changes invalidate cached matches reliably.

## Acceptance checklist

- [ ] Only the authenticated candidate's own profile is used.
- [ ] Results contain only published, open, non-expired jobs.
- [ ] Scores stay within 0–100 and include an understandable factor breakdown.
- [ ] Missing profile/job data is handled honestly and does not create unsupported matches.
- [ ] Matching logic is deterministic for the same profile, job, and scoring version.
- [ ] Candidate profile changes and job edits are reflected in recommendations.
- [ ] Tests cover strong/partial/no skill match, location, experience, sparse profiles, and ineligible jobs.
- [ ] Existing job detail, save, and application flows continue to work.
- [ ] Relevant Laravel tests and `npm run build` pass.

## Out of scope

CV analysis and readiness assessments (Phase 2), document generation (Phase 4), career chat/roadmaps (Phase 5), and employer applicant ranking (Phase 7).

## Handoff

When ready, ask: **“Proceed with Phase 3 using `AI_CAREER_HUB_PHASE_3.md` and update the roadmap status.”**
