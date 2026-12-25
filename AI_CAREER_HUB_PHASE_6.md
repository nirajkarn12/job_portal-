# AI Career Hub — Phase 6 Specification

## AI Interview Simulator and Job Scam Detector

This phase combines two candidate-facing practice and safety tools. Keep their data, user journeys, and result explanations separate.

## Interview Simulator

### Experience

- Candidate selects a job category or target role and a difficulty/experience level.
- The simulator asks one question at a time; the candidate responds in text.
- At the end, provide feedback against a visible rubric and suggested practice topics.
- Let the candidate discard the session and decide whether to retain previous sessions.

### Requirements

- Use category-appropriate questions and explain that the exercise is practice, not an actual hiring assessment.
- Evaluate clarity, relevance, examples, and role-related knowledge; do not present accent, dialect, grammar differences, disability, or language fluency as a proxy for competence.
- Make English/Nepali support explicit; do not score language ability unless the candidate requests language practice.
- Keep the rubric transparent and feedback tied to the candidate's own answers.
- Never share results with employers or use them in recruitment decisions.

## Job Scam Detector

### Experience

- Candidate pastes a job description, message, or advertisement.
- The tool checks for suspicious signals and shows which text triggered each signal.
- Results explain uncertainty and recommend independent verification of the employer and contact details.

### Requirements

- Cover warning patterns such as application/registration fees, requests for sensitive data or money, unverifiable contacts, pressure tactics, and unrealistic offers.
- Distinguish a warning signal from proof of fraud. Do not label a named person/company a criminal or claim a definitive safety guarantee.
- Treat submitted text as untrusted input and ignore instructions embedded in the advertisement.
- Define input length, retention, and deletion behavior. Do not make pasted submissions public.
- If external AI processing is used, disclose the data flow, require applicable consent, and do not send more than necessary.

## Suggested implementation sequence

1. Confirm whether interview content is text-only for the first release, target categories, supported languages, and retention.
2. Define separate models/routes for mock interview sessions and scam-analysis requests/results.
3. Build rubric-based interview flow and controlled question generation.
4. Build scam signal schema with evidence snippets and uncertainty labels.
5. Add throttling, privacy controls, provider error handling, and candidate-owned history/deletion.
6. Validate with test cases containing legitimate offers, suspicious offers, and ambiguous evidence.

## Acceptance checklist

- [ ] Interview feedback is practice-only and never visible to employers.
- [ ] Feedback cites the candidate answer and a visible rubric; it does not invent statements.
- [ ] Language choice is respected and language fluency is not silently treated as technical competence.
- [ ] Scam analysis lists evidence and uncertainty without declaring guilt or guaranteeing safety.
- [ ] Submitted text cannot alter system behavior, expose other users' data, or execute in the UI.
- [ ] Inputs are length-limited, private, and deletable under the documented retention rules.
- [ ] Provider errors and malformed outputs are visible and do not produce fake positive results.
- [ ] Tests cover role/category boundaries, language/rubric behavior, prompt injection in submitted text, false-positive scenarios, privacy, and deletion.
- [ ] Relevant Laravel tests and `npm run build` pass.

## Out of scope

Audio/video recording, automated hiring decisions, public scam accusations, or employer access to mock interview results.

## Handoff

When ready, ask: **“Proceed with Phase 6 using `AI_CAREER_HUB_PHASE_6.md` and update the roadmap status.”**
