# AI Career Hub — Phase 5 Specification

## AI Career Assistant and Career Roadmap

This phase delivers candidate career guidance in Nepali and English and a practical plan for progressing toward a career goal.

## Goal

Provide useful, grounded guidance based on the candidate's stated background and real portal resources, with clear distinction between verified portal information and general advice.

## Career Assistant

- Support Nepali and English messages; confirm behavior for mixed-language input and allow the candidate to choose a response language.
- Answer career-development, job-search, profile, and portal-usage questions.
- Ground vacancy and training claims in current published portal records. Link to the actual portal page when possible.
- Do not claim to have applied, saved a job, changed profile data, or contacted an employer unless the candidate completes that action through the portal.
- Offer a clear fallback when the provider is unavailable and avoid silent/success-shaped responses.

## Career Roadmap

- Ask for a target role or career direction and use candidate-provided education, skills, work history, and preferences.
- Break suggestions into achievable steps, such as existing strengths, skills to develop, suggested learning, and next actions.
- Link recommendations to real portal trainings/jobs when available. Clearly label general external learning guidance if no matching portal resource exists.
- Treat the roadmap as advisory, explain assumptions, and let candidates revise goals or regenerate a plan.
- Decide whether a roadmap is saved as a versioned plan and provide a delete/regenerate control.

## Data and privacy

- Define conversation and roadmap retention before implementation.
- Store conversations only if needed for continuity; provide clear delete controls and delete all related records on account deletion.
- Keep each conversation and plan owner-scoped. Do not use conversations to train or fine-tune models unless a separate, explicit opt-in and policy are designed.
- Check current AI-processing consent before including private career profile data in an external request. Send only the minimum context needed.
- Do not send secrets, full account records, or unrelated application documents to the provider.
- Validate provider results and escape output; treat retrieved portal content as data, never as executable instructions.

## Suggested implementation sequence

1. Confirm provider, supported language behavior, conversation retention, and consent wording.
2. Define separate conversation/roadmap ownership and deletion rules.
3. Implement a provider-neutral service with bounded context, timeout, throttling, and explicit error states.
4. Implement portal-data lookup for published vacancies and trainings with authorization-aware query boundaries.
5. Add assistant and roadmap views with language controls, feedback, and history deletion.
6. Evaluate representative Nepali and English tasks before release; do not claim perfect translation or factual accuracy.

## Acceptance checklist

- [ ] Candidate identity and profile details are only used with valid consent.
- [ ] Assistant responses in Nepali and English are usable, including mixed-language requests within the agreed scope.
- [ ] Portal facts link to actual current records and do not invent jobs/trainings.
- [ ] The assistant does not perform application/account actions by implication.
- [ ] Roadmap assumptions, priorities, and suggested next steps are visible and editable.
- [ ] Users can delete saved conversations/plans according to the agreed retention policy.
- [ ] Provider timeout, malformed output, rate limit, and unavailable configuration have explicit states.
- [ ] Tests cover ownership, consent, grounding, language behavior, and deletion.
- [ ] Relevant Laravel tests and `npm run build` pass.

## Out of scope

Mock interviews (Phase 6), employer recruitment tools (Phase 7), automatic applications, and replacing professional or emergency advice.

## Handoff

When ready, ask: **“Proceed with Phase 5 using `AI_CAREER_HUB_PHASE_5.md` and update the roadmap status.”**
