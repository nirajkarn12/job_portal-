# AI Career Hub — Phase 7 Specification

## Employer Recruitment Assistant

This phase assists authorized employers with reviewing applications. It must not automate hiring decisions.

## Prerequisites

- The current portal has employer accounts, but vacancies and applications are presently managed through administrator routes. Implement and verify employer-owned vacancy management and application access before adding the assistant.
- Confirm each employer's company ownership and define how multiple employer users can be authorized for one company.
- Define what candidate information may be visible to an employer. AI-processing consent from Phase 1 is not, by itself, consent to disclose a candidate's profile to an employer.
- Review legal, privacy, accessibility, and bias requirements for any candidate scoring or ranking. The recommended first release should avoid ranking candidates.

## Goal and workflow

1. An authorized employer opens applications only for a vacancy they own or are explicitly permitted to manage.
2. The assistant summarizes the application and compares available candidate evidence with the vacancy's stated requirements.
3. It highlights supporting evidence, possible gaps, and uncertainty.
4. The employer reviews the original application and makes every shortlist, interview, and rejection decision manually.

## Requirements

- Enforce authorization in every route, query, download, queued job, and result lookup—not only in the interface.
- Use only candidate/application data the employer is authorized to see. Do not expose private profile fields or unrelated applications.
- Compare evidence to explicit vacancy requirements. If requirements are vague, say so instead of inventing criteria.
- Include evidence references (application/profile fields) for each finding and distinguish missing evidence from evidence that a candidate lacks a skill.
- Avoid protected or sensitive characteristics and proxies. Do not infer age, gender, ethnicity, disability, family status, or similar attributes.
- Do not automatically shortlist, reject, rank out, or change application status. Do not frame an AI score as a suitability decision.
- Keep summaries auditable, time-stamped, and clearly identified as AI-generated. Preserve the source application for human review.
- Define retention and deletion for summaries; delete summaries when underlying applications are removed or access is revoked.
- If external AI processing is used, define candidate notice/consent and employer data handling before sending application data off-site.

## Suggested implementation sequence

1. Complete employer-owned vacancy management and test company/user/application authorization.
2. Define the candidate data disclosure policy and consent separate from AI-processing consent.
3. Define summary fields and evidence links; avoid opaque candidate ranking.
4. Implement a provider-neutral queued analysis service with strict ownership checks and sanitized logs.
5. Add employer-only views with original application context and explicit human-review controls.
6. Conduct bias, privacy, and authorization review before enabling the feature for real applicants.

## Acceptance checklist

- [ ] Employers can only access applications associated with vacancies they are authorized to manage.
- [ ] Resume downloads and AI summaries obey the same ownership boundary.
- [ ] No unauthorized candidate data is sent to the provider or shown in the result.
- [ ] Every summary claim is traceable to application/profile evidence; absent data is labeled “not provided” rather than “does not have.”
- [ ] AI does not rank, reject, shortlist, advance, or change candidate status automatically.
- [ ] Human review is required and the original application remains available.
- [ ] Candidate notice/consent and summary retention/deletion rules are documented and enforced.
- [ ] Tests cover cross-company access, revoked access, queued-job authorization, privacy, malformed output, and human-only decisions.
- [ ] Bias/privacy review and relevant Laravel tests pass before rollout.

## Out of scope

Automated hiring or rejection, candidate-facing score visibility, public candidate search, and use of mock interview or scam-detector data in hiring.

## Handoff

When ready, ask: **“Proceed with Phase 7 using `AI_CAREER_HUB_PHASE_7.md` and verify the employer ownership prerequisites first.”**
