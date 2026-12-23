# UniCircle

A mobile app that puts campus life for university students in one place: study groups, a campus-only marketplace, and peer-to-peer micro-lending with a trust score.

Final Year Project, Antonine University (Faculty of Engineering and Technology). Supervisor: Dr. Ahmad Kassem. Students: Ahmad Shmoury, Mario Koubayati.

## Stack

| Layer | Technology |
| --- | --- |
| Mobile app | React Native (Expo) |
| Backend API | Laravel 13 (PHP 8.3), JWT auth (`php-open-source-saver/jwt-auth`) |
| Database | MySQL |
| AI (trust model, recommender) | Python + Flask + scikit-learn (`ml/`) |

## Repository layout

```
backend/   Laravel REST API (/api/v1)
mobile/    Expo / React Native app
ml/        Python AI service: trust model, recommender, synthetic data, evaluation (see ml/README.md)
deploy/    The real server: one command, `./unicircle` (see docs/DEPLOYMENT.md)
docs/      Technical docs, test plan, build plan
```

## Backend: run it locally

Requirements: PHP 8.3+, Composer, MySQL (XAMPP works).

```sh
cd backend
composer install
cp .env.example .env          # then set DB_* values to your MySQL
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php artisan serve             # http://127.0.0.1:8000
```

Demo data (40 students, study groups, listings, loans, vouches; every password is `password`, demo login `202300000@ua.edu.lb`):

```sh
php artisan migrate:fresh --seed
php artisan db:seed --class=DemoSeeder
```

Run the tests (uses in-memory SQLite, no MySQL needed):

```sh
cd backend
php artisan test
```

Run the same tests on MySQL (what CI does, catches strict-mode, enum and foreign-key differences):

```sh
cd backend
DB_CONNECTION=mysql DB_DATABASE=unicircle_test DB_USERNAME=root DB_PASSWORD= \
  php -d variables_order=EGPCS vendor/bin/phpunit
```

Check the whole running app end to end (start `php artisan serve` and seed `DemoSeeder` first; prints PASS/FAIL per check):

```sh
cd backend
php artisan app:e2e            # or --base=https://your-domain/api/v1
```

Test accounts from `DemoSeeder` (password `password`): `202300000@ua.edu.lb` (Test User), `202300001` and `202300002` (same courses, for two-student flows), `202300009` (unverified). The mobile app also runs in a browser (`npx expo start`, then `w`) so a second student can be played without a second phone. The full manual checklist is `docs/TEST-PLAN.md`.

CI (`.github/workflows/ci.yml`) runs the backend suite on MySQL 8 and SQLite, the mobile typecheck and lint, and the ML tests, on every pull request.

## Documentation

| Document | What is in it |
| --- | --- |
| [`docs/NEXT-STEPS.md`](docs/NEXT-STEPS.md) | What is left to do, step by step |
| [`docs/DEPLOYMENT.md`](docs/DEPLOYMENT.md) | The real server, the public address, the app on phones |
| [`docs/API.md`](docs/API.md) | All 69 endpoints |
| [`docs/DATABASE.md`](docs/DATABASE.md) | Every table and the ER diagram |
| [`docs/ALGORITHMS.md`](docs/ALGORITHMS.md) | Trust score, AI risk check, recommender, loan states |
| [`docs/SECURITY.md`](docs/SECURITY.md) | Security review and known limits |
| [`docs/USER-GUIDE.md`](docs/USER-GUIDE.md) | For students |
| [`docs/TEST-PLAN.md`](docs/TEST-PLAN.md), [`docs/TEST-RESULTS.md`](docs/TEST-RESULTS.md) | How it is tested, and the results |
| [`docs/REPORT-OUTLINE.md`](docs/REPORT-OUTLINE.md) | Outline of the final report |

## Lending and trust

UniCircle is a ledger: no money moves through the app. A loan goes `requested -> accepted -> active -> repaid`,
or `active -> overdue -> defaulted` (and still `-> repaid` late). All transitions go through `LoanStateMachine`.
`php artisan loans:process-due` (every hour) moves unpaid loans to overdue/defaulted and writes trust events.

The trust score is rule-based and explainable (`config/trust.php`): baseline 500 plus three capped components
(repayment 60%, marketplace 25%, vouches 15% of a +/-500 range), clamped to 0-1000.
Tiers: below 400 no borrowing, 400-699 up to $20, 700+ up to $100. A new verified student starts at 500 (basic).

Anti-collusion rules, because no money moves and friends could fake activity:

| Rule | Effect |
| --- | --- |
| Same-pair cap | Only 2 rewards per partner per component in any 90 days |
| Minimum loan duration | A loan repaid within 48h of handover is logged but earns nothing |
| Lender diversity | Repayment rewards x min(1, different lenders / 3) |
| Vouch rules | Vouches from unverified or sub-400 students count 0; mutual vouches count half |
| Circular lending | A->B->A or A->B->C->A within 90 days holds the tier at basic (flag `circular_lending`) |
| New account | Accounts under 14 days old cannot reach the top tier (flag `new_account`) |

Penalties are never capped. `tests/Feature/Services/Trust/CollusionAttackTest.php` runs the attacks through the API.

**Messaging.** Message bodies are encrypted at rest with Laravel's `encrypted` cast (AES-256 with the app key), and traffic is encrypted in transit over HTTPS when deployed. There is no end-to-end encryption. A block stops messages both ways. Unreviewed reports from 3 different students stop a student from starting new chats (replies still work) until `reviewed_at` is set on the reports. In-app notifications cover new messages (one per conversation until read), accepted loans, loans due in 2 days and overdue loans.

**AI risk check.** When `TRUST_MODEL_ENABLED=true`, Laravel sends the student's history to the Flask service, which
predicts the default risk for each loan size the rules allow. The tier drops to the largest size with risk under 30%.
The model can only lower a tier, the displayed score stays the rule score, and if the service is down the rules decide
alone. Results against the rule baseline: [`ml/reports/RESULTS.md`](ml/reports/RESULTS.md).

## Branch and review rules

Work on a feature branch (`feature/<name>`) and merge into `main` through a pull request reviewed by the other student.
