# Security review (December 2026)

What was checked, what was wrong, what was fixed, and what stays as a known limit. Every fix has an automated test in `backend/tests/Feature/Security/`, and the tests were shown to fail without the fix.

## Problems found and fixed

| # | Severity | Problem | Fix |
|---|---|---|---|
| 1 | High | **Known security holes in libraries.** More than 60 advisories in the backend packages, plus a critical one in the app's build tools | All backend packages updated: 0 advisories left. App moved to Expo SDK 58 |
| 2 | High | **Unconfirmed accounts could read other students' data.** Anyone can type an address ending in @ua.edu.lb. Before confirming it, the account could already read profiles, trust scores and every open loan request | Profiles, student search, trust scores and loans now need a confirmed email |
| 3 | High | **Trust score farming with fake accounts.** A seller could "sell" to unconfirmed accounts, which then rated them 5 stars | Buyer and rater must have a confirmed email |
| 4 | High | **Test account with a public password.** Seeding a server created `202300000@ua.edu.lb` with the password `password` | Not created in production, and the demo data refuses to run there |
| 5 | Medium | **Forged links in verification emails.** The link used the address in the request, which the sender can change | Links always use the configured address |
| 6 | Medium | **Sign-up failed when the mail server was down**: an error, but the account existed, so trying again said "already taken" | Sign-up succeeds, and "Resend" gives a clear message |
| 7 | Medium | **Address squatting.** Signing up with someone else's address blocked that student forever | Accounts never confirmed are removed after 7 days |
| 8 | Medium | **No general request limit**, and password guessing was limited per account but not per visitor | 240 requests a minute per student, 60 sign-in attempts a minute per address |
| 9 | Low | No security headers, and answers with personal data could be cached on the way | `nosniff`, no framing, no referrer, strict content policy, `no-store`, HSTS over HTTPS |
| 10 | Low | The AI service compared its token letter by letter and accepted any body size | Constant-time comparison, 4 MB limit, at most 20 amounts |
| 11 | Low | Any website could call the API from a browser | Only the listed addresses (`CORS_ALLOWED_ORIGINS`) |

## How each layer is protected

| Layer | Protection |
|---|---|
| Sign-in | Passwords hashed with bcrypt. JWT valid for 1 hour, renewable for 2 weeks, and dead after signing out |
| Identity | University domain checked at sign-up, then a signed link that expires after 1 hour |
| Permissions | Every route needs a token except sign-up, sign-in, renew and the email link (a test lists them, so a new open route fails the build). Policies check the owner of each record |
| Input | Every request is validated. Queries use bound parameters. Extra fields such as `trust_score` are ignored |
| Messages | AES-256 encrypted in the database, HTTPS on the way. **Not** end-to-end encrypted: the server can read them |
| Phone | The token is in the iOS Keychain or Android Keystore |
| Forgotten password | A one-time link, valid for 1 hour. The answer never tells whether an account exists. A new password signs out every other phone |
| Photos | The server draws every photo again: this removes the GPS position phones hide in photos and anything that is not a picture. Size limits stop oversized files |
| Server | Debug off, database and AI service not reachable from outside, secrets created on the machine and never in Git |

## Known limits (say them in the report)

- **The university domain proves an address, not a person.** Whoever controls a @ua.edu.lb mailbox counts as a student, including graduates.
- **No money moves through the app**, so two students can lie together about a loan or a sale. The anti-collusion rules limit what that earns; they cannot make it impossible.
- **A seller chooses the buyer** when marking an item as sold, and the buyer is not asked. The effect is small and capped (+10 for the buyer).
- **Three new, confirmed friends can give the full +75 vouch bonus.**
- **Repaying a defaulted loan is possible, but the -150 stays.**
- A few advisories remain in Expo's build tools. They run on the developer's laptop, are not inside the app, and need an update from Expo.
- **Listing photos have no sign-in of their own.** The address contains 40 random letters and is only given to signed-in students, but a student who copies it can share it.
- **Nobody checks photos before they appear.** Students can report the seller.
