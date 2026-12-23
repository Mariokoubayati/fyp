# What to do now, step by step

The code is finished and frozen. What is left needs people: phones, students, the report. Do the steps in this order; each one depends on the one before.

## Day 1: merge and put it online (about 1.5 hours)

1. **Merge the pull request** on GitHub (green checks first), then on your laptop: `git checkout main && git pull`.
2. **Email Dr. Kassem and ask for the defense date.** Every date below depends on it.
3. **Put the real server online**: `docs/DEPLOYMENT.md`, parts 1 to 4. You are done when `./unicircle status` shows PASS on every line.
4. **Create your real account** in the app with your @ua.edu.lb email. Ask Ahmad to do the same.
5. **Do DEPLOY-01 to DEPLOY-08** in `docs/TEST-PLAN.md`, section 4 (DEPLOY-06 needs a 2-day wait).
6. Optional but worth it for the defense: the **Android APK** (DEPLOYMENT.md, part 5).

## Day 2: try everything yourself (about 3 hours per phone)

1. In `deploy`: `./unicircle demo start`, then in `mobile`: `npx expo start -c`.
2. First do only the 🔥 cases in `docs/TEST-PLAN.md`, section 3 (20 minutes). If one fails, stop and get it fixed.
3. Then the full checklist on the **iPhone**, and again on an **Android** phone (borrow one).
4. Write each problem as a GitHub issue, with a screenshot.
5. Finish with `./unicircle demo stop`, so the app points to the real server again.

Start with what a browser cannot test and nobody has tried yet: picking photos on an iPhone and an Android, the keyboard over the chat, the date picker, the Android back button, the largest text size, and the app coming back after 5 minutes in the background.

## Days 3 to 5: usability study (5 to 8 students, 25 minutes each)

1. Build the Google Form: `docs/usability/google-form.md`.
2. Run the sessions: `docs/usability/README.md`. Use the demo campus and `./unicircle demo reset` before each student.
3. Score it: `python docs/usability/score_sus.py responses.csv observations.csv > results.md`
4. Fix only what several students got stuck on.

## Days 5 to 12: report and slides

1. Paste the corrected references into the proposal (`UniCircle proposal corrections.docx`).
2. Write the chapters from `docs/REPORT-OUTLINE.md`. The facts are in `docs/`; the words should be yours and Ahmad's.
3. Make the slides, then two full rehearsals, with a timer.

## The day before the defense

- [ ] `./unicircle backup`, and copy it with `deploy/.env` to a USB stick
- [ ] `./unicircle status` is all PASS, laptop plugged in, sleep off (`caffeinate -dims` on a Mac)
- [ ] The app opens on both phones **on 4G**, not on your home Wi-Fi
- [ ] A screen recording of the whole demo, in case the internet fails in the room
- [ ] Both of you can explain the trust score and the AI check without notes (`docs/ALGORITHMS.md`)

A good demo uses the demo campus (busy, with 40 students). Show the real server for 30 seconds to prove it is live.
