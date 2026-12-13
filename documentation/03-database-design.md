# 03 — Database design and data dictionary

## Department availability and CSV catalogs — 12 November 2026

The additive department-availability migration adds boolean departments.is_active (default true) while retaining office IDs, existing reports and foreign keys. Archiving requires reassigned categories; routing changes affect future reports. The current seed entry point validates CSV reference/sample catalogs, fills missing records, and preserves existing accounts/passwords and administrator settings. Saved-code password recovery uses the existing encrypted MFA recovery-code hashes for both password accounts and enrolled 2FA users; no new plaintext recovery table is introduced. See [the implementation and data inventory](REUSABLE_WORKFLOWS_2026-11-12.md).

## Database baseline

Production target: MySQL with `utf8mb4`. Schema source: `hazard-server/database/migrations`. SQLite is a portable automated-test substitute; a separate MariaDB database is also used for local MySQL-compatible testing. Do not use test reset commands against a real municipal database.

```mermaid
erDiagram
    users ||--o{ hazard_reports : submits
    departments ||--o{ categories : routes
    categories ||--o{ hazard_reports : classifies
    departments ||--o{ hazard_reports : assigned_to
    hazard_reports ||--o{ hazard_photos : includes
    hazard_reports ||--o{ report_status_history : records
    users ||--o{ report_status_history : acts
    hazard_reports ||--o{ report_confirmations : receives
    users ||--o{ report_confirmations : confirms
    hazard_reports ||--o{ audit_logs : audits
    users ||--o{ audit_logs : performs
    users ||--o{ notifications : receives
    users ||--o{ device_tokens : registers
    users ||--o{ personal_access_tokens : authenticates
    users ||--o{ social_accounts : connects
    users ||--o{ social_auth_attempts : authorizes
    hazard_reports ||--o{ news_reactions : receives
    users ||--o{ news_reactions : reacts
    hazard_reports ||--o{ news_comments : receives
    users ||--o{ news_comments : comments
```

Notifications and personal access tokens use Laravel's polymorphic owner fields. Notification report identifiers are stored inside JSON data; they are not separate foreign-key columns.

## Business tables

### users

| Field | Type / rule | Meaning |
| --- | --- | --- |
| id | Unsigned bigint primary key | Account identifier |
| name | String | Display name |
| email | String, unique | Login identifier, normalized to lowercase on registration |
| password | String, hidden | Password hash via Laravel's hashed cast |
| role | String, default `citizen` | `citizen` or `admin`; not mass-assignable from registration |
| email_verified_at | Nullable timestamp | Provider email assertion; local recovery uses separate local_email_verified_at |
| remember_token | Nullable, hidden | Framework authentication field |
| created_at / updated_at | Timestamps | Account lifecycle |

### departments and categories

| Table | Fields | Meaning |
| --- | --- | --- |
| departments | `id` string PK; `name` string; `is_active` boolean | Administrator-managed offices; archiving requires reassigned categories and preserves existing report references |
| categories | `id` string PK; `name`; `department_id` FK | Ten hazard categories and default department routing |

Seeded categories: road accident, fallen tree, flooding, fire, road damage, overgrown vegetation, broken streetlight, electrical hazard, waste/obstruction, other hazard. Department names are provisional defaults requiring municipal confirmation.

### hazard_reports

| Field(s) | Type / rule | Meaning |
| --- | --- | --- |
| id | UUID primary key | Internal report identifier |
| reference_number | Unique string | Human-facing `HZ-{year}-{random}` reference |
| user_id | FK users | Reporter; private |
| category_id | FK categories | Hazard classification |
| title | String ≤120 | Short title |
| description | Text; API ≤2000 | Citizen description |
| address | String ≤200 | Street/landmark |
| barangay | String ≤80 | Citizen-entered barangay; not yet a boundary-validated lookup |
| selected_latitude / selected_longitude | Double, required | Citizen hazard pin; latitude −90..90, longitude −180..180 |
| gps_latitude / gps_longitude | Nullable double, paired | Original phone GPS, private |
| gps_accuracy | Nullable double, 0..100000 | Device-reported radius in meters; private |
| location_source | `gps`, `gps_adjusted`, `manual` | Location acquisition method |
| location_difference_meters | Nullable double | Server-computed GPS-to-pin distance |
| verified_latitude / verified_longitude | Nullable paired doubles | Administrator-reviewed coordinates |
| severity | `low`, `moderate`, `high`, `critical` | Current priority |
| status | Valid workflow string | Submitted through closed, or rejected |
| department_id | FK departments | Current responsible department |
| assigned_responder | Nullable string | Team/person name; no responder-account relationship yet |
| verified_at / responded_at / resolved_at | Nullable timestamps | First arrival at each lifecycle milestone |
| created_at / updated_at | Timestamps | Record lifecycle |

Reports also have nullable `deleted_at`. Only the owner can soft-delete a submitted or under-verification report. Soft-deleted reports leave public, personal and news queries; audit and evidence records remain for administrative retention review.

`location_confirmed` is an accepted submission assertion, not a separate stored coordinate or timestamp. The report's original submission time is retained. Private map markers prefer verified coordinates when present; originals remain unchanged. Public coordinates are rounded to two decimal places and must not be used for directions.

### Community content and achievements

| Table | Fields | Meaning |
| --- | --- | --- |
| `municipal_settings` | `key` PK, JSON `value`, timestamps | Admin-managed `map` center/zoom and `hotlines` list. Default hotlines are empty until approved locally. |
| `badges` | ID, unique `threshold`, `name`, `color`, `description`, `reward_type`, nullable `cash_amount`/`reward_description`, timestamps | Fixed milestones: 50 bronze, 100 silver, 1,000 gold, 10,000 platinum. Admins edit display/reward metadata. |
| `news_reactions` | ID, report FK, user FK, `type`, timestamps, unique report/user pair | A citizen has at most one active reaction per confirmed report. |
| `news_comments` | ID, report FK, user FK, `body`, timestamps | Citizen comments with owner/admin deletion. |

Achievement status is calculated from each user's current confirmed-report count rather than stored in a separate award table. This avoids stale awards when a report is rejected or deleted. Reward metadata records a possible municipal benefit; it is not a payout or gift fulfillment ledger.

### Interview-aligned incident fields

Migration `2026_11_08_000001_align_interview_records` adds nullable indexed `occurred_at` (UTC), `injuries` (`unknown` by default; API accepts `yes`/`no`/`unknown`), nullable integer `people_affected` (0?1,000,000, reporter estimate), nullable `public_title` (120 characters) and `public_summary` (API maximum 1,000 characters). Existing reports retain unknown incident time/observations and no public summary; migration never copies private descriptions into public fields. Personal victim names, ages, addresses and diagnoses are not introduced.

### hazard_photos

| Field | Type / rule | Meaning |
| --- | --- | --- |
| id | UUID PK | Photo identifier |
| hazard_report_id | FK, cascade on report deletion | Parent report |
| disk / path | Strings | Local/R2 disk and UUID-based object key |
| original_name | String | Filename received by the API; client compression may have changed it |
| sha256 | 64-character string | Hash of uploaded compressed bytes before server re-encoding |
| bytes | Unsigned integer | Size of the stored WebP |
| photo_type | String, defaults to `incident` | `incident` or `resolution`; independent three-photo limits |
| created_at / updated_at | Timestamps | Upload record times |

The system does not retain the original full-resolution phone image. The stored hash must not be described as a forensic hash of an original camera file. Public JSON returns an empty photo array. Owner/admin JSON returns photo ID, type and an authenticated API media path; disk, original filename, hash and object key remain internal.

### Other application tables

| Table | Core fields and constraints | Purpose |
| --- | --- | --- |
| report_status_history | bigint PK; report FK; actor user FK; status; note; timestamps | Ordered response history |
| report_confirmations | bigint PK; report FK; user FK; unique `(hazard_report_id,user_id)`; timestamps | Idempotent community confirmation |
| audit_logs | bigint PK; actor FK; report FK; action; JSON data; timestamps | Administrative/application traceability |
| notifications | UUID PK; type; polymorphic owner; text JSON data; read_at; timestamps | Reporter inbox |
| device_tokens | bigint PK; user FK; token; unique SHA-256 token_hash; platform; timestamps | FCM recipient registration |
| personal_access_tokens | bigint PK; polymorphic owner; name; unique token hash; abilities; last_used_at; expires_at; timestamps | Sanctum mobile sessions |

### Framework tables

`sessions` supports web login sessions; `password_reset_tokens` is scaffold infrastructure without a password-reset user flow; `cache` and `cache_locks` support configured caching; `jobs`, `job_batches`, and `failed_jobs` support queues; `migrations` records applied schema versions.

## Indexing and integrity

- Unique email, reference number, mobile-token hash, device-token hash and citizen/report confirmation keys prevent duplicate identities and confirmation rows.
- `hazard_reports(status, created_at)` supports status browsing; `(category_id, created_at)` supports duplicate candidates; selected coordinate indexes are provided for future geographic filters.
- Foreign keys preserve report/user/category/department relationships. Application transactions bundle related writes.
- Photo objects are outside MySQL; their storage metadata remains inside the database.
- GPS values are not overwritten during admin verification. API validation restricts ranges and source semantics.
- Database and object-storage backups must correspond to the same restore point. A database backup alone does not contain photographs.

## Social authentication migration

Historical social_accounts/social_auth_attempts schema is retained for migration/history compatibility; sign-in integration and routes are removed. No provider credentials/tokens are used for authentication.

## Account security extension — 10 November 2026

Additive migration: `2026_11_10_000001_add_account_security.php`. Existing roles, passwords, reports and location evidence are preserved.

| Table | Added state / constraints |
| --- | --- |
| users | `is_active` default true; `security_version` default zero; encrypted nullable `mfa_secret` and recovery-hash array; nullable MFA confirmation/enrollment-window/last-step state; `mfa_failures` and `mfa_locked_until` account-wide verification limit; separate `local_email_verified_at` |
| personal_access_tokens | Credential security version, MFA verification timestamp and recent reauthentication timestamp; old admin tokens lack a verified factor and fail closed |
| security_challenges | UUID primary key, cascading user FK, unique SHA-256 proof hash, purpose/version/role/fingerprint/platform/binding, encrypted nullable payload, bounded attempts, consumed flag, indexed expiry and timestamps |
| security_events | Primary key, nullable user FK with null-on-delete, indexed event name/time, nullable keyed source-IP hash; no credential/incident context column |

Local email verification enables account recovery only when delivery is configured. Provider `email_verified_at` remains a separate assertion. Security challenges use user-first row locking and atomic consumption; recovery/enrollment changes invalidate older proofs. Cleanup batches are bounded. This does not establish municipal retention for incident records or production backups.

## Durable devices and dashboard background

`2026_11_10_000002` adds `web_device_sessions`: UUID primary key, cascading user FK, SHA-256 token hash, security version, nullable MFA verification time, last-used and creation times. Only a matching encrypted HttpOnly cookie can restore a new session. Current sessions check the device registration remains valid. Rows persist until logout/revocation; restoration does not grant recent-action verification.

`2026_11_10_000003` adds a nullable `dashboard_background` setting, privately storing the active UUID/path; the public API projects only the approved image URL. `2026_11_10_000004` removes expiry only from active mobile tokens when the persistence flag is enabled. It never revives expired tokens or changes other token types. Schema rollback cannot reconstruct original expiration dates. Back up private branding alongside private evidence, the database and separately held application keys; the synthetic drill is not a real backup.

## Explicit factual review and news publication

Migration `2026_11_10_000006_add_reviewed_news_attribution.php` adds nullable `public_reporter_name` (display-name snapshot) and `public_occurred_at` (incident-time snapshot). It never backfills names or times on existing posts. Explicit admin publication takes these values from the private report/account; the optional name can be withheld. Account-name/private incident-time edits do not silently change published snapshots. Delete post preserves both snapshots in storage. Rejection clears active publication details and retains posts already soft-deleted.

Migration 2026_11_10_000005 adds nullable indexed `fact_checked_at` and `published_at`, nullable `fact_checked_by`/`published_by` user foreign keys (null on delete), `fact_check_method` and private `fact_check_note`. Existing public title/summary columns remain. Legacy states/text are retained privately without fabricating fact checks or publication times. Actual acceptance/publication is an explicit admin action.

Accepted-status plus factual review defines public hazard eligibility; accepted status plus factual review/publication time/nonempty public text defines published news. Verification/notification/audit writes are transactional and publication/rejection serialize on the report row. Category achievements are derived with an owner-scoped grouped count; pending/rejected/deleted/other-user records and confirmations contribute nothing, and repeated workflow/publication cannot duplicate a report's credit. No extra award table is needed for these reversible milestones.

## Private account preferences — 11 November 2026

Additive migration 2026_11_11_000001_add_account_preferences adds nullable users.reading_preferences JSON and users.email_report_updates boolean default false. Display preferences contain textSize (100–200, steps of five), boldText, highContrast, readingSpace, reduceMotion and keepMessages. They appear only in the authenticated user's account/profile representation; public report/news resources do not serialize them. No account, role, password, MFA or report is rewritten. The localhost application migration preserved four accounts and zero reports. Tests use isolated schemas.

Existing notifications hold a safe status snapshot used for optional report emails. Jobs contain only the notification UUID, with no recipient, private note, original evidence or location. Email opt-in is rechecked with local email verification and current report ownership at delivery; deleting a report or opting out prevents pending delivery.

## Assistance and private image review fields

Migration 2026_11_11_000002 adds hazard_reports.assistance_needed default false. The flag is private, reporter-declared and cannot certify severity/facts. Existing reports remain unchanged. Admin report_submitted and reporter report_updated notifications share the existing table but are role-scoped on reads; single read is owner-scoped. Submission alert insertion is transactional.

Migration 2026_11_11_000003 adds hazard_photos.authenticity_review_required default false, ai_status, nullable ai_probability/model/time, assessment_version and nullable review_verdict/note/by/at/reviewed_assessment_version. New stored photos require review; legacy photos are not retroactively certified. Only required incident images gate factual acceptance. Results/notes are admin-only and never public/reporter projections. A separate image-screening queue contains opaque photo UUIDs only. Localhost additive migration preserved four accounts/zero reports.


## Verified reporter records ? 24 November 2026

Migration 2026_11_24_000001 creates policy_acceptances (user FK, unique user/version, acceptance time) and identity_verifications (UUID, unique user FK, account-name snapshot, supported document type, status, nullable encrypted-file path, consent version/time, expiry, reviewer FK/time, allowlisted rejection reason, timestamps). Both cascade on account deletion; reviewer deletion clears the reviewer FK. Only pending reviews have images. Public/auth user projections do not include these tables or file paths; admin queue projects only UUID/name/type/creation/expiry. No ID number or original filename is stored. Existing local seven users/zero reports/zero photos were preserved by the additive migration. See [retention/access](REPORTER_VERIFICATION_AUDIT_2026-11-24.md).


## Independent administrator review provenance

Additive migration 2026_11_24_000002 adds nullable identity_verifications.review_method. New staff decisions record administrator with reviewed_by; the designated server operator's first-admin original-ID attestation records operator_in_person with a separate redacted security event. Existing records are not certified/backfilled. Email verification, consent, expiry and account-name checks are retained. The local migration preserved seven accounts and zero reports; no real ID approval occurred.

## Administrator lifecycle and trust badge

The additive 2026_11_24_000003 migration adds nullable users.deleted_at and admin_account_actions (id, actor_id, target_id, action, created_at). User soft deletion preserves municipal-history foreign keys while excluding deleted accounts from authentication and management lists. Account deletion additionally sets inactive and revokes credentials/devices. Badge state is derived from existing approved identity/name/email/policy state; it is not a writable users flag. Reporting/admin eligibility no longer depends on the optional ID record. InitialAccountSeeder never marks email, ID, consent or MFA as verified.

## Reporter-managed news privacy and activity logs

The additive December 3 migration stores `show_reporter_name` and `news_photos_allowed` on `hazard_reports`, defaulting both to false, and a nullable list of approved `news_photo_ids`. Report locks serialize publication, reviewer removal, and permission changes. Existing name snapshots are withheld until the report owner grants permission.

The `activity_logs` table stores the actor ID and role, a defined action label, an optional report reference, and a UTC event timestamp. Migration `2026_12_04_000003_add_workspace_activity_outcome.php` adds the indexed `outcome` field and marks existing events as `completed`. A nullable foreign key preserves the activity row if its user record is removed. The workspace resolves visible actor names separately and uses indexed role, action, and date filters. Recording starts when the migration and updated application are in use.

Migration `2026_12_04_000001_add_news_post_deleted_flag.php` adds `hazard_reports.news_post_deleted` as a boolean stored as 0 or 1. Existing reports default to 0. Delete post changes it to 1 and preserves the post text, publication metadata and selected photos. Published queries require 0. A later explicit publication resets the flag and writes the newly reviewed content to the same report row.

## Workspace record retention

Migration 2026_12_04_000002 adds is_deleted flags to badges, news comments, news reactions, and push registrations. Active records use 0. Deleted records use 1. The generated active_threshold gives active badges unique thresholds and allows archived badge definitions to retain their original thresholds. The existing report and user deleted_at columns and news_post_deleted flag retain those records.

Municipal setting archives preserve retired dashboard background metadata and prior nonempty hotline lists. Background files stay on the private branding disk and only the current setting grants public access. Revoked push registrations retain the user, platform and timestamps. Their delivery token and hash are cleared. These records and archives require the updated readers. Once archives exist, the migration refuses a downgrade that would make deleted rows active or discard archived settings.

## Incident operations schema

The additive incident-operations migration adds nullable `users.assigned_barangay` and report fields for field-check result, note, time and inspecting user, urgent decision reason and the assigned responder user ID. User foreign keys preserve provenance. Staff are soft deleted. The existing `assigned_responder` text retains the historical name snapshot. No legacy report is marked field-checked or linked to a responder by the migration. Barangay and staff indexes support queue routing and reads. History retains the actor and event time for each finding and response transition.
