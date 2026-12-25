# AI Career Hub — Phase 4 Specification

## AI CV Builder and Cover Letter Generator

This phase creates candidate-controlled application documents from saved profile details and a selected vacancy.

## Goal

Help candidates prepare editable, professional documents without inventing personal history or submitting applications without the candidate's action.

## Candidate experience

### CV Builder

1. Candidate chooses a template and the profile sections to include.
2. The portal creates an editable draft from candidate-provided profile data.
3. Candidate reviews and edits the preview.
4. Candidate downloads a private PDF or returns later to continue editing.

### Cover letter and application email

1. Candidate selects a published vacancy.
2. The portal drafts a vacancy-specific letter/email from the candidate's profile and the job description.
3. Candidate edits and reviews the content before copying, downloading, or using the existing application flow.

## Requirements

- Begin with a small set of clean, accessible, ATS-friendly templates; avoid graphics that disrupt text extraction.
- Preserve edits in a candidate-owned draft record. Define whether generated drafts are retained and provide deletion controls.
- Use only candidate-provided facts. Do not invent degrees, employers, dates, skills, achievements, or metrics.
- Align cover-letter claims to specific candidate evidence and vacancy requirements; flag missing information instead of fabricating it.
- Allow the candidate to regenerate or edit individual sections without losing unrelated edits.
- Keep previews and downloads behind authenticated ownership checks. Use private storage for generated files.
- Use a maintained PDF generation approach that supports the required fonts and Nepali/English output; choose the library during implementation after checking current project dependencies.
- If an external AI provider receives personal profile data, require current consent, minimize the payload, and handle provider errors explicitly.
- Do not auto-submit, email, or share generated documents with an employer.

## Suggested implementation sequence

1. Confirm supported languages/fonts, template count, document retention, and whether drafts are saved.
2. Define a candidate-owned draft model and safe document-rendering boundary.
3. Build the editable form/preview from structured profile fields.
4. Add private PDF generation and secure download.
5. Add cover-letter/email generation with explicit evidence grounding and candidate editing.
6. Add tests for authorization, data fidelity, malicious markup, PDF output, and provider failures.

## Acceptance checklist

- [ ] Only the owner can view, edit, download, or delete their drafts.
- [ ] Empty or incomplete profiles produce a usable editable draft and identify missing fields.
- [ ] Generated text never fabricates candidate facts.
- [ ] User edits survive preview and download.
- [ ] PDF text is readable, printable, and handles long sections and supported Nepali/English characters.
- [ ] Rendered user/provider content is escaped and cannot execute markup or scripts.
- [ ] External AI processing checks current consent and provider errors never appear as successful output.
- [ ] No document is automatically sent or submitted.
- [ ] Focused Laravel tests and the frontend build pass.

## Out of scope

CV analysis (Phase 2), job recommendations (Phase 3), conversational assistant and roadmap (Phase 5), interview practice, scam analysis, and employer-side review.

## Handoff

When ready, ask: **“Proceed with Phase 4 using `AI_CAREER_HUB_PHASE_4.md` and update the roadmap status.”**
