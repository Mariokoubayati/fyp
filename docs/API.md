# API reference

Base: `https://YOUR-ADDRESS/api/v1`. The list of routes comes from the code (`php artisan route:list`).

- Send `Accept: application/json` and `Authorization: Bearer TOKEN`.
- Success: the answer is inside `data`. Lists have 20 items a page (`?page=2`).
- Errors: `message`, plus `errors` per field for a 422.
- **Who**: *anyone* = no token, *signed in* = a token, *confirmed* = a token and a confirmed university email.

| Code | Meaning |
|---|---|
| 401 | No token, or it expired |
| 403 | Not allowed, or the email is not confirmed |
| 404 | It was removed or never existed |
| 409 | Too late: full, sold or already done |
| 422 | Something in the request is wrong |
| 429 | Too many requests, wait a minute |

Limits per minute: 240 requests per student, 30 messages, 10 reports; per address 10 sign-ups and 60 sign-ins (5 per account).

## Account

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| POST | `/auth/password/forgot` | anyone | `email` | Emails a link to choose a new password. Same answer whether the account exists or not |
| POST | `/auth/email/resend` | signed in |  | Sends the verification email again (503 if email is down) |
| GET | `/auth/email/verify/{id}/{hash}` | anyone | signed link | Confirms the email. A page in a browser, JSON for an API client |
| POST | `/auth/login` | anyone | `email`, `password` | Returns a token |
| POST | `/auth/logout` | signed in |  | Kills the token |
| POST | `/auth/refresh` | anyone |  | Swaps a valid or recently expired token for a new one |
| POST | `/auth/register` | anyone | `name`, `email`, `password` (8+) | Creates the account, sends the verification email, returns a token |

## You

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/me` | signed in |  | Your account |
| PATCH | `/me` | signed in | `name`, `major`, `study_year` 1-6, `bio`, `interests[]`, `skills[]` (max 10) | Edit your profile |
| GET | `/me/activity` | signed in |  | Dashboard: totals, last 4 months, badges |
| GET | `/me/badges` | signed in |  | Unread messages and notifications (the red numbers) |
| GET | `/me/courses` | signed in |  | Your courses |
| PUT | `/me/courses/{course}` | signed in |  | Add a course |
| DELETE | `/me/courses/{course}` | signed in |  | Drop a course |
| GET | `/me/trust` | signed in |  | Score, tier, limit, breakdown, flags, AI result, history |

## Home, courses and notifications

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/courses` | signed in | `?search=` | Course catalogue |
| GET | `/notifications` | signed in |  | Latest 50 |
| POST | `/notifications/read` | signed in | `ids[]` (empty = all) | Mark as read |
| GET | `/recommendations` | signed in |  | Home feed, with `source`: `model` or `rules` |

## Other students

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/users` | confirmed | `?search=` (2+ letters) | Find students by name |
| GET | `/users/{user}` | confirmed |  | Public profile, no email |
| PUT | `/users/{user}/block` | signed in |  | Block |
| DELETE | `/users/{user}/block` | signed in |  | Unblock |
| POST | `/users/{user}/report` | confirmed | `reason`: harassment, spam, scam, inappropriate, other; `details`; `conversation_id` | Report |
| GET | `/users/{user}/trust` | confirmed |  | Score, tier, limit |
| PUT | `/users/{user}/vouch` | confirmed |  | Vouch (max 10 given) |
| DELETE | `/users/{user}/vouch` | signed in |  | Take it back |

## Messages

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/conversations` | signed in |  | Your chats |
| POST | `/conversations` | confirmed | `user_id` | Open a chat (returns the existing one) |
| GET | `/conversations/{conversation}/messages` | signed in | `?after=ID` | Latest 50, or only newer ones. Marks them read |
| POST | `/conversations/{conversation}/messages` | signed in | `body` (max 2000) | Send |

## Study groups

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/study-groups` | signed in | `?course_id=`, `?mine=1` | Upcoming groups |
| POST | `/study-groups` | confirmed | `course_id` (one of yours), `title`, `starts_at`, `capacity` 2-30, `location`, `description` | Start a group |
| GET | `/study-groups/recommended` | signed in |  | For you |
| GET | `/study-groups/{study_group}` | signed in |  | One group |
| PATCH | `/study-groups/{study_group}` | signed in | same fields | Edit (creator) |
| DELETE | `/study-groups/{study_group}` | signed in |  | Cancel (creator) |
| DELETE | `/study-groups/{study_group}/membership` | signed in |  | Leave |
| PUT | `/study-groups/{study_group}/membership` | confirmed |  | Join (409 if full) |

## Events

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/events` | signed in | `?filter=` all, going, mine; `?tag=`; `?search=` | Upcoming events |
| POST | `/events` | confirmed | `title`, `location`, `starts_at`, `ends_at`, `tags[]` 1-3, `capacity` 2-500, `description`, `course_id` | Post an event |
| GET | `/events/recommended` | signed in |  | For you |
| GET | `/events/{event}` | signed in |  | One event |
| PATCH | `/events/{event}` | signed in | same fields | Edit (creator) |
| DELETE | `/events/{event}` | signed in |  | Cancel (creator); everyone going is told |
| DELETE | `/events/{event}/rsvp` | signed in |  | Not going |
| PUT | `/events/{event}/rsvp` | confirmed |  | I'm going (409 if full) |

## Projects

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/projects` | signed in | `?filter=` all, mine, joined; `?tag=`; `?search=` | Projects |
| POST | `/projects` | confirmed | `title`, `description`, `skills_needed[]` 1-8, `tags[]` 1-3, `team_size` 2-10, `course_id` | Post a project |
| GET | `/projects/recommended` | signed in |  | For you |
| GET | `/projects/{project}` | signed in |  | One project; the owner also sees the requests |
| PATCH | `/projects/{project}` | signed in | same fields, `is_open` | Edit (owner) |
| DELETE | `/projects/{project}` | signed in |  | Delete (owner) |
| PUT | `/projects/{project}/members/{user}` | signed in | `status`: accepted, declined | Answer a request (owner) |
| DELETE | `/projects/{project}/request` | signed in |  | Withdraw or leave |
| PUT | `/projects/{project}/request` | confirmed | `message` | Ask to join |

## Marketplace

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/listings` | signed in | `?search=`, `?category=`, `?course_id=`, `?max_price=`, `?mine=1` | Items for sale |
| POST | `/listings` | confirmed | `title`, `price`, `category`, `condition`, `description`, `course_id` | Sell an item |
| GET | `/listings/{listing}` | signed in |  | One item |
| PATCH | `/listings/{listing}` | signed in | same fields, `status`: available, reserved | Edit (seller) |
| DELETE | `/listings/{listing}` | signed in |  | Remove (seller) |
| POST | `/listings/{listing}/rating` | confirmed | `stars` 1-5, `comment` | Rate the seller (buyer, once) |
| POST | `/listings/{listing}/photos` | confirmed | `photo` (file: JPG, PNG or WebP, 8 MB) | Add a photo, up to 4 (seller) |
| DELETE | `/listings/{listing}/photos/{photo}` | signed in |  | Remove a photo (seller) |
| POST | `/listings/{listing}/sold` | signed in | `buyer_id` (confirmed student) | Mark as sold (seller) |

## Lending

| Method | Path | Who | Send | What it does |
|---|---|---|---|---|
| GET | `/loans` | confirmed | `?role=` borrowed, lent | Open requests from others, or your own loans |
| POST | `/loans` | confirmed | `amount`, `due_date` (within 60 days), `purpose` | Ask for a loan |
| GET | `/loans/{loan}` | confirmed |  | One loan (the two students, or anyone while it is open) |
| POST | `/loans/{loan}/accept` | confirmed |  | Fund it |
| POST | `/loans/{loan}/cancel` | signed in |  | Cancel before the handover |
| POST | `/loans/{loan}/confirm-handover` | signed in |  | I confirm the cash changed hands |
| POST | `/loans/{loan}/confirm-repayment` | signed in |  | I confirm it was paid back |

## Pages outside the API

| Method | Path | What it does |
|---|---|---|
| GET | `/photos/{file}` | A listing photo. The random name is the key |
| GET, POST | `/reset-password/...` | The page to choose a new password, opened from the email |

## AI service (internal)

Only Laravel can reach it, with a secret token.

| Method | Path | What it does |
|---|---|---|
| GET | `/health` | Is it up, and which models |
| POST | `/trust/assess` | Default risk for one student at up to 20 amounts |
| POST | `/recommend/groups`, `/listings`, `/events`, `/projects` | Ranks up to 500 items for one student |
