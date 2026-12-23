# Final report outline

An outline, not text to paste. Each line says what to write and where the facts are. Check your faculty's template for the exact order, page count and its **rules on using AI tools**: if they ask, say how you used them.

Two rules that save marks: every number needs a source or a test behind it, and every weakness is better coming from you than from the jury.

| # | Chapter | Pages | What to write | Facts |
|---|---|---|---|---|
| | Abstract | 1 | Problem, what you built, best three results, one limit. Write it last | `TEST-RESULTS.md` |
| 1 | Introduction | 2-3 | Fragmented campus life, the goal, the objectives from the proposal | Proposal I, III, IV |
| 2 | Background | 4-6 | WhatsApp, LMS, Facebook Marketplace, lending apps, trust systems, what is missing | Proposal II with the **corrected references** |
| 3 | Requirements | 3-4 | Actors, use cases, Must / Should / Stretch, what changed since the proposal and why | `supervisor-response.md`, `PLAN.md` |
| 4 | Design | 6-8 | Architecture diagram, database, API style, screens, security design | `DEPLOYMENT.md`, `DATABASE.md`, `API.md`, `SECURITY.md` |
| 5 | Trust score and AI | 6-8 | Rules with one worked example, cheating and the rules against it, the model, the synthetic data, results | `ALGORITHMS.md` 1-2, `ml/reports/RESULTS.md` |
| 6 | Recommender | 3-4 | Features, why logistic regression, comparison with the rules | `ALGORITHMS.md` 3, `ml/reports/RECOMMENDER.md` |
| 7 | Implementation | 4-6 | 3 or 4 interesting problems and how you solved them, not a tour of every file | see below |
| 8 | Testing and evaluation | 6-8 | Automated tests, end-to-end, security, load, phones, **usability study** | `TEST-RESULTS.md`, `usability/` |
| 9 | Discussion and limits | 2-3 | What works, what does not, what it would need on a real campus | `SECURITY.md` (known limits), `RESULTS.md` (limitations) |
| 10 | Conclusion and future work | 1-2 | Objectives met one by one, then what comes next | `PLAN.md` 3 |
| | References | 1-2 | IEEE | `references-check.md` |
| | Appendices | | User guide, API table, database tables, SUS questionnaire, test checklist | `docs/` |

## Good stories for chapter 7

1. **The fake-loan attack**: 885 points became 592, and why honest friends pay a small price.
2. **Two students take the last place at the same moment**: how the database stops it.
3. **When the AI service dies**, the app does not notice. How the fallback works.
4. **A clean-up job at 2 AM on a laptop that sleeps**: why the jobs run every hour.

## Figures to make

Architecture, ER diagram, loan states, trust score example, reliability diagram and ROC (already in `ml/reports/*.png`), recommender comparison, 6 to 8 screenshots, SUS result.

## Still empty until you do it

- SUS score, task success and what confused people (chapter 8). **Do not estimate these.**
- The phone checklist result (chapter 8).
- Load test numbers from your own laptop (chapter 8).
- Who did what. Write what really happened: the jury can see the Git history, so agree on this section with Ahmad first.

## Questions the jury will probably ask

| Question | Where the answer is |
|---|---|
| Your data is synthetic. Why should we believe the AI? | `ALGORITHMS.md` 2, last paragraphs |
| Can two friends cheat the score? | `ALGORITHMS.md` 1, `SECURITY.md` known limits |
| Why 30% as the limit? | A policy choice: it keeps over 98% of the good requests that the rules allow. Show the trade-off table in `RESULTS.md` |
| Is lending money between students legal? | No money moves through the app; it is a record of a private agreement. Say that a real launch needs legal advice |
| What if someone does not pay back? | -60, then -150, no new loans. The app cannot force anyone |
| Are messages end-to-end encrypted? | No, and we do not claim it |
| Why not Firebase? | Your own reasons, prepare them |
