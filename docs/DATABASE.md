# Database schema

MySQL 8, 22 application tables. Generated from the live production database on 2026-12-23. The source of truth is `backend/database/migrations/`.

Laravel also creates its own tables (`cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `sessions`, `migrations`, `password_reset_tokens`). They hold no student data worth describing here, apart from signed-out tokens and rate-limit counters in `cache`.

## Diagram

GitHub draws this. For the report, open the file on GitHub and take a screenshot, or paste the block into mermaid.live.

```mermaid
erDiagram
    courses ||--o{ course_user : "course_id"
    users ||--o{ course_user : "user_id"
    users ||--o{ vouches : "vouchee_id"
    users ||--o{ vouches : "voucher_id"
    users ||--o{ user_badges : "user_id"
    courses ||--o{ study_groups : "course_id"
    users ||--o{ study_groups : "creator_id"
    study_groups ||--o{ study_group_user : "study_group_id"
    users ||--o{ study_group_user : "user_id"
    courses ||--o{ events : "course_id"
    users ||--o{ events : "creator_id"
    events ||--o{ event_user : "event_id"
    users ||--o{ event_user : "user_id"
    courses ||--o{ projects : "course_id"
    users ||--o{ projects : "owner_id"
    projects ||--o{ project_user : "project_id"
    users ||--o{ project_user : "user_id"
    users ||--o{ listings : "buyer_id"
    courses ||--o{ listings : "course_id"
    users ||--o{ listings : "seller_id"
    listings ||--o{ listing_photos : "listing_id"
    listings ||--o{ listing_ratings : "listing_id"
    users ||--o{ listing_ratings : "ratee_id"
    users ||--o{ listing_ratings : "rater_id"
    users ||--o{ loans : "borrower_id"
    users ||--o{ loans : "lender_id"
    users ||--o{ trust_events : "counterparty_id"
    users ||--o{ trust_events : "user_id"
    users ||--o{ trust_score_logs : "user_id"
    users ||--o{ conversations : "user_one_id"
    users ||--o{ conversations : "user_two_id"
    conversations ||--o{ messages : "conversation_id"
    users ||--o{ messages : "sender_id"
    users ||--o{ blocks : "blocked_id"
    users ||--o{ blocks : "blocker_id"
    conversations ||--o{ user_reports : "conversation_id"
    users ||--o{ user_reports : "reported_id"
    users ||--o{ user_reports : "reporter_id"
```

## People

### `users`

One row per student. `trust_score` is a copy of the latest score for fast lists.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `name` | varchar(255) | no |  |
| `email` | varchar(255) | no |  |
| `major` | varchar(100) | yes |  |
| `study_year` | tinyint unsigned | yes |  |
| `bio` | varchar(500) | yes |  |
| `interests` | json | yes |  |
| `skills` | json | yes |  |
| `trust_score` | smallint unsigned | no |  |
| `email_verified_at` | timestamp | yes |  |
| `password` | varchar(255) | no |  |
| `password_changed_at` | timestamp | yes |  |
| `remember_token` | varchar(100) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `email`

### `courses`

The university catalogue, loaded from `database/data/courses.csv`.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `code` | varchar(255) | no |  |
| `name` | varchar(255) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `code`

### `course_user`

Which student takes which course.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `course_id` | bigint unsigned | no | → `courses`, deleted with it |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `course_id`, `user_id`

### `vouches`

Student A vouches for student B, at most once.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `voucher_id` | bigint unsigned | no | → `users`, deleted with it |
| `vouchee_id` | bigint unsigned | no | → `users`, deleted with it |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `voucher_id`, `vouchee_id`

### `user_badges`

Badges earned, once each.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `badge` | varchar(40) | no |  |
| `earned_at` | timestamp | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `user_id`, `badge`

## Campus

### `study_groups`

Study sessions for one course.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `course_id` | bigint unsigned | no | → `courses`, deleted with it |
| `creator_id` | bigint unsigned | no | → `users`, deleted with it |
| `title` | varchar(120) | no |  |
| `description` | text | yes |  |
| `location` | varchar(120) | yes |  |
| `starts_at` | datetime | no |  |
| `capacity` | tinyint unsigned | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `study_group_user`

Who joined.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `study_group_id` | bigint unsigned | no | → `study_groups`, deleted with it |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `study_group_id`, `user_id`

### `events`

Campus events. `tags` is a JSON list of topics.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `creator_id` | bigint unsigned | no | → `users`, deleted with it |
| `course_id` | bigint unsigned | yes | → `courses`, becomes empty if it is deleted |
| `title` | varchar(120) | no |  |
| `description` | text | yes |  |
| `location` | varchar(120) | no |  |
| `starts_at` | datetime | no |  |
| `ends_at` | datetime | yes |  |
| `capacity` | smallint unsigned | yes |  |
| `tags` | json | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `event_user`

Who said "I'm going".

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `event_id` | bigint unsigned | no | → `events`, deleted with it |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `event_id`, `user_id`

### `projects`

Student projects looking for members.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `owner_id` | bigint unsigned | no | → `users`, deleted with it |
| `course_id` | bigint unsigned | yes | → `courses`, becomes empty if it is deleted |
| `title` | varchar(120) | no |  |
| `description` | text | no |  |
| `skills_needed` | json | no |  |
| `tags` | json | no |  |
| `team_size` | tinyint unsigned | no |  |
| `is_open` | tinyint(1) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `project_user`

Join requests and members (`status`: pending, accepted, declined).

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `project_id` | bigint unsigned | no | → `projects`, deleted with it |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `status` | varchar(20) | no |  |
| `message` | varchar(300) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `project_id`, `user_id`

## Marketplace

### `listings`

Items for sale. `buyer_id` is filled when it is sold.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `seller_id` | bigint unsigned | no | → `users`, deleted with it |
| `buyer_id` | bigint unsigned | yes | → `users`, becomes empty if it is deleted |
| `course_id` | bigint unsigned | yes | → `courses`, becomes empty if it is deleted |
| `title` | varchar(120) | no |  |
| `description` | text | yes |  |
| `price` | decimal(8,2) | no |  |
| `category` | varchar(20) | no |  |
| `condition` | varchar(20) | no |  |
| `status` | varchar(20) | no |  |
| `sold_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `listing_photos`

Up to 4 photos per item. `file` is the random name in the photo storage.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `listing_id` | bigint unsigned | no | → `listings`, deleted with it |
| `file` | varchar(255) | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `file`

### `listing_ratings`

One rating per sale, by the buyer.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `listing_id` | bigint unsigned | no | → `listings`, deleted with it |
| `rater_id` | bigint unsigned | no | → `users`, deleted with it |
| `ratee_id` | bigint unsigned | no | → `users`, deleted with it |
| `stars` | tinyint unsigned | no |  |
| `comment` | varchar(300) | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `listing_id`

## Lending and trust

### `loans`

The ledger. Each side's confirmation has its own time column, so a step only counts when both exist.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `borrower_id` | bigint unsigned | no | → `users`, deleted with it |
| `lender_id` | bigint unsigned | yes | → `users`, becomes empty if it is deleted |
| `amount` | decimal(8,2) | no |  |
| `purpose` | varchar(200) | yes |  |
| `due_date` | date | no |  |
| `status` | varchar(20) | no |  |
| `lender_handover_at` | timestamp | yes |  |
| `borrower_handover_at` | timestamp | yes |  |
| `lender_repayment_at` | timestamp | yes |  |
| `borrower_repayment_at` | timestamp | yes |  |
| `activated_at` | timestamp | yes |  |
| `repaid_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `trust_events`

Everything that can move a score. Unique per student, type and subject, so nothing counts twice.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `counterparty_id` | bigint unsigned | yes | → `users`, becomes empty if it is deleted |
| `type` | varchar(40) | no |  |
| `subject_type` | varchar(255) | yes |  |
| `subject_id` | bigint unsigned | yes |  |
| `value` | tinyint unsigned | yes |  |
| `discount_reason` | varchar(40) | yes |  |
| `occurred_at` | timestamp | no |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `user_id`, `type`, `subject_type`, `subject_id`

### `trust_score_logs`

Every change of a score, with the breakdown and what caused it.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `user_id` | bigint unsigned | no | → `users`, deleted with it |
| `score` | smallint unsigned | no |  |
| `tier` | varchar(20) | no |  |
| `breakdown` | json | no |  |
| `trigger` | varchar(40) | yes |  |
| `created_at` | timestamp | no |  |

## Messaging and safety

### `conversations`

One chat per pair of students (the lower id is always `user_one_id`).

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `user_one_id` | bigint unsigned | no | → `users`, deleted with it |
| `user_two_id` | bigint unsigned | no | → `users`, deleted with it |
| `last_message_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `user_one_id`, `user_two_id`

### `messages`

`body` holds ciphertext only.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `conversation_id` | bigint unsigned | no | → `conversations`, deleted with it |
| `sender_id` | bigint unsigned | no | → `users`, deleted with it |
| `body` | text | no |  |
| `read_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

### `blocks`

Student A blocked student B.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `blocker_id` | bigint unsigned | no | → `users`, deleted with it |
| `blocked_id` | bigint unsigned | no | → `users`, deleted with it |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `blocker_id`, `blocked_id`

### `user_reports`

Reports. `reviewed_at` is empty until someone reviews it.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | bigint unsigned | no | primary key |
| `reporter_id` | bigint unsigned | no | → `users`, deleted with it |
| `reported_id` | bigint unsigned | no | → `users`, deleted with it |
| `conversation_id` | bigint unsigned | yes | → `conversations`, becomes empty if it is deleted |
| `reason` | varchar(20) | no |  |
| `details` | text | yes |  |
| `reviewed_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

Unique: `reporter_id`, `reported_id`

### `notifications`

The bell.

| Column | Type | Empty allowed | Link |
|---|---|---|---|
| `id` | char(36) | no | primary key |
| `type` | varchar(255) | no |  |
| `notifiable_type` | varchar(255) | no |  |
| `notifiable_id` | bigint unsigned | no |  |
| `data` | text | no |  |
| `read_at` | timestamp | yes |  |
| `created_at` | timestamp | yes |  |
| `updated_at` | timestamp | yes |  |

## Design choices to defend

- **Rules live in the database too.** Unique keys on `trust_events`, `listing_ratings`, `vouches`, `event_user` and `conversations` mean that two requests at the same moment cannot count something twice, even if the PHP code missed it.
- **The score is never only a number.** It can always be rebuilt from `trust_events`, and `trust_score_logs` shows how it got there.
- **No bank data.** There is no column for a card, an account or an ID number, because no money moves through the app.
- **Messages are encrypted** with `APP_KEY` before they reach MySQL. A stolen database file does not reveal them. Losing `APP_KEY` makes them unreadable forever.
