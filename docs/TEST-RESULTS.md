# Final test results

**Date:** 23 December 2026 · **Code:** branch `feature/password-unblock-photos`

## Automated

| Test | Result |
|---|---|
| Backend tests, SQLite and MySQL 8 | **394 / 394** on both |
| AI service tests | **38 / 38** |
| App type-check, lint, `expo-doctor` | Clean, 20 / 20 |
| App bundles for iPhone and Android | Build without errors |
| End-to-end check on the production build, AI on | **139 / 139** |
| Known holes in backend packages | **0** (more than 60 before) |

The security tests were also run without the fixes, to prove that they catch the problems: they failed, as they should.

## The app, two students in a phone-sized browser

**26 / 26**: sign-in and wrong password, Home with AI suggestions, all tabs, a study group, an event and an edit, a project request accepted, a sale and a 5-star rating, a loan refused above the limit and then a full loan, a live chat with Arabic and emoji, badges, course search, an unconfirmed student, offline, the smallest phone, sign-out, selling with photos, block and unblock from the chat and the profile, and a forgotten password from start to finish.

## The real server, installed from zero

| Test | Result |
|---|---|
| 3 students sign up, get a real email over SMTP, confirm through the HTTPS route | Pass |
| Unconfirmed student opens Lending | Refused |
| Tampered email link | Refused, with a clear page |
| 6 wrong passwords | 5 refused, then locked for a minute. The same student on another network can still sign in |
| Loan past its date | The scheduled job marked it overdue, -60 points, borrower told |
| Messages in the database | Encrypted |
| Backup, delete the data, restore | Everything back, messages readable, photos too |
| Forgotten password by email over HTTPS | Works once, and the old phone is signed out |
| A 4.4 MB photo taken sideways, with a GPS position | Saved upright, 1600 px, position removed. A 12 MB file is refused |
| Restart of Docker (like a reboot) | Back by itself in about 9 seconds |
| App process killed | Back within 12 seconds |
| AI service stopped | Home and trust score keep working on rules |

## Load

Simulated students opening a new screen every 1 to 3 seconds, on a small 2-CPU machine that also ran the test itself. Times are p95: 95 of 100 requests were faster.

| | 30 students | 100 students |
|---|---|---|
| Home (4 AI rankings) | 0.71 s | 4.8 s |
| Study groups | 0.68 s | 3.1 s |
| Marketplace | 0.30 s | 2.8 s |
| Lending | 0.20 s | 2.8 s |
| Trust score | 0.21 s | 3.0 s |
| Failed requests | **0** | **0** |

30 at the same moment is comfortable, and that is a campus of several hundred users, since few have the app open in the same second. At 100 it gets slow but nothing breaks. Run `./unicircle load 30 60` on your laptop and put **those** numbers in the report.

## Not tested, because it needs you

- **Real phones.** Everything on screen was tested in a browser. Picking a photo is the part that differs most on a phone, so test MKT-12 to MKT-14 first.
- **The public address itself.** It needs your Tailscale account. Everything behind it was tested by sending requests exactly the way the tunnel does.
- **Gmail and the university inbox.** Email was tested with a local mail server.
- **The installed Android app.** It needs your Expo account.
- **Real students**: the usability study.
