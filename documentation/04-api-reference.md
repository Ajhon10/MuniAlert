# 04 — REST API reference

## Conventions and authentication

### Shared workflow additions — 12 November 2026

Validation failures return HTTP 422 with `message`, `code: validation_error` and field-keyed `errors`, available in browser Network responses. No password, token or evidence is echoed for debugging. See [shared workflow behavior](REUSABLE_WORKFLOWS_2026-11-12.md).

| Method / path | Access and behavior |
| --- | --- |
| GET `/api/admin/departments` | Administrator; all offices and category routing |
| POST `/api/admin/departments` | Administrator; unique lowercase/hyphen office `id` and `name`; creates active office |
| PATCH `/api/admin/departments/{department}` | Administrator; `name`, boolean `is_active`; archive requires reassigned categories and preserves report history |
| PATCH `/api/admin/categories/{category}/routing` | Administrator; existing active `department_id`; applies to future reports |
| POST `/api/auth/recovery/code` | Public, rate limited; `email`, saved `code`, `password`, `password_confirmation`; consumes one saved code under the user lock, revokes credentials, retains admin 2FA, generic invalid/inactive/unknown failure |

POST `/api/security/recovery-codes` also supports password-bearing citizen accounts after recent verification. It returns ten new codes once, revokes previous codes/other credentials, and preserves the current verified session. Enrolled users share this set with existing 2FA backup codes. Email-link recovery remains separately configured. No sign-in session is issued by password recovery.

Development API origin: `http://localhost:8000`. Vite proxies `/api`, `/auth`, `/sanctum`, `/storage`, and `/news`. Production should use one HTTPS origin for the frontend and Laravel routes. Set `VITE_API_BASE_URL` to the HTTPS server origin for Android; it must not include a trailing `/api`.

Send `Accept: application/json`. JSON mutations use `Content-Type: application/json`; uploads use multipart form data with repeated `photos[]` parts. Single-report responses use `{ "data": { ... } }`. Lists use Laravel's `data`, `links`, and `meta` pagination envelope, with 100 reports per page.

For web authentication: `GET /sanctum/csrf-cookie`, then `POST /auth/register` or `/auth/login`, sending the decoded `XSRF-TOKEN` cookie as `X-XSRF-TOKEN` and including cookies. For Android: citizen registration/login returns a Sanctum token; administrator login returns a limited MFA challenge first, as specified below. Send it as `Authorization: Bearer <token>`. Native credentials persist until logout/security revocation by default (AUTH_PERSISTENT_LOGIN=true); the optional expiring policy still rejects expired/revoked tokens before renewal. They are revoked at logout and removed from secure native storage. Web sign-in issues an HttpOnly remember cookie and a persistent session cookie; SESSION_LIFETIME defaults to 129600 minutes and SESSION_EXPIRE_ON_CLOSE=false. Browser device proofs can rebuild session/MFA state without granting recent-action verification; browser/OS retention, cleared site/app data and security revocation can still require sign-in.

The health endpoint returns `{ "status": "ok" }` after a successful database query, or HTTP 503 with `{ "status": "unavailable" }` when that query fails. It does not return database error details. Local development adds a hashed workspace identity header for safe launcher reuse; production omits it.

All API/authentication responses now use private/no-store caching and baseline security headers. Password creation requires 12 or more characters and no more than 72 UTF-8 bytes; login/password confirmation rejects inputs above the same byte limit. Malformed credential fields return 422. Public registration/profile updates cannot set privileged account fields. Production disables debug details and enforces Secure/HttpOnly session cookies; local HTTP remains supported.

## Endpoint inventory

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| GET | `/api/health` | Public | Database-backed API health check |
| GET | `/api/catalog` | Public | Categories and departments |
| GET | `/api/stats` | Public | Accepted-only counts; pending is always zero |
| GET | `/api/admin/analytics` | Administrator | Daily/weekly/monthly/yearly category statistics by PHT dates and submission/incident basis |
| GET | `/api/admin/analytics/export/{format}` | Administrator | Genuine PDF/DOCX/XLSX with the same aggregate filters and an embedded chart; 6 requests/minute |
| GET | `/api/reports/{report}/photos/{photo}` | Owner/admin | Authorized WebP bytes; private/no-store; scoped photo ID |
| POST | `/api/reports/{report}/resolution-photos` | Administrator | One to three private resolution uploads; three total per report |
| GET | `/api/reports` | Public | Only fact-checked, accepted reports with safe public fields |
| GET | `/api/reports/{report}/progress` | Public | Current verified stage, recorded milestone dates, and up to 25 recent community notes |
| GET | `/api/reports/{report}/map-photo` | Public | One approved WebP thumbnail when reporter permission and incident photo review are current |
| PATCH | `/api/reports/{report}/map-photo-permission` | Report owner | Set `allowed` as a boolean. Withdrawing removes any approved thumbnail. |
| PUT | `/api/admin/reports/{report}/map-photo` | Administrator | Set an accepted incident `photo_id` with `privacy_reviewed`, or send a null `photo_id` to remove it. Reporter permission is required to publish. |
| POST | `/api/reports/nearby` | Verified resident | Looks up up to five accepted active duplicate candidates using JSON request coordinates |
| GET | `/api/settings` | Public | Municipal map center/zoom and emergency hotlines |
| GET | `/api/badges` | Public | Badge definitions and reward descriptions |
| GET | `/api/news` | Public | Explicitly published fact-checked news, 20 per page; optional `report` UUID |
| GET | `/api/news/{report}/comments` | Public | 25 comments per page; optional nonnegative `after` comment ID |
| POST | `/auth/register` | Web/CSRF | Register a citizen and start a session |
| POST | `/auth/login` | Web/CSRF | Start a web session |
| POST | `/api/auth/register` | Public/mobile | Register and issue a mobile token |
| POST | `/api/auth/login` | Public/mobile | Issue a mobile token |
| GET | `/api/auth/me` | Authenticated | Current user |
| GET/PATCH | `/api/profile` | Authenticated | Profile, verified-report count and earned badges; edit name/email/password |
| POST | `/api/auth/logout` | Authenticated | Revoke current mobile token or invalidate session |
| GET | `/api/reports/mine` | Authenticated | Current reporter's records, including rejected |
| GET | `/api/admin/reports` | Administrator | Municipal list including rejected |
| POST | `/api/reports` | Citizen | Submit report and photos |
| GET | `/api/reports/{report}` | Owner/admin | Full report and private history/evidence |
| PATCH | `/api/reports/{report}` | Administrator | Verify location, route and update workflow. The web editor sends `response_version`, the latest private history entry ID (0 for empty history). A newer history entry makes the save return 409 before writing. |
| POST | `/api/reports/{report}/confirm` | Authenticated | Confirm someone else's active report |
| DELETE | `/api/reports/{report}` | Owner, before verification | Soft-delete an unverified report; audited and removed from public lists |
| PUT | `/api/admin/settings` | Administrator | Publish map center, zoom and up to 20 hotlines |
| POST | `/api/admin/badges` | Administrator | Create an achievement badge with a unique verified-report threshold |
| PATCH | `/api/admin/badges/{badge}` | Administrator | Edit the badge name, description, threshold, color, and reward |
| DELETE | `/api/admin/badges/{badge}` | Administrator | Soft-delete the badge and hide it from the catalog and profile achievement lists |
| POST | `/api/news/{report}/reactions` | Citizen | Toggle one `helpful` or `support` reaction. Toggling off keeps the row and hides it from counts. |
| POST | `/api/news/{report}/comments` | Citizen | Post a 2–1000 character comment |
| DELETE | `/api/news/{report}/comments/{comment}` | Comment owner/admin | Soft-delete a comment and exclude it from listings and counts |
| GET | `/api/notifications` | Authenticated | Latest 50 private notifications |
| PATCH | `/api/notifications/read` | Authenticated | Mark the user's unread inbox items as read |
| POST | `/api/devices` | Authenticated | Register/reassign a push token to the current user |
| DELETE | `/api/devices` | Authenticated | Revoke the current user’s push registration, clear its token and retain registration history |

Public list queries accept `search` (maximum 120 characters), `category` (category ID), `status`, and `page` (positive integer). Statistics are municipality-wide, not the filtered page's counts. Nearby queries require `category`, `latitude`, and `longitude` and return at most five matches with `distance` in meters.

`/api/news` requires an accepted lifecycle status, factual review, publication timestamp and reviewed public title/summary. Verification alone does not publish. Public links use `/news/{report}`; the older `?news=<UUID>` app return link remains supported. The private profile counts only its own currently accepted reports and includes ten category tracks at 1/5/15. Existing overall 50/100/1,000/10,000 milestones/reward descriptions remain; no payment or gift is dispatched automatically.

Profile password changes require `current_password`, a new password of at least 12 characters, and `password_confirmation`. Map values are validated as latitude −90..90, longitude −180..180 and zoom 3..19. Hotline numbers permit digits, spaces, parentheses, hyphens and `+`. CMS and profile mutations require explicit confirmation in the supplied client. Authentication, report submission, news comments, and reactions use separate rate-limit buckets so browsing does not exhaust the registration limit.

## Comment pagination

GET `/api/news/{report}/comments?after=123` returns `{ "data": [...], "meta": { "has_more": true, "next_cursor": 148 } }`. Omit `after` for the first page; supply `next_cursor` to continue. Ordering is ascending by comment ID, limited to 25. IDs from another report never expose its comments. Negative/noninteger cursors return 422. The client offers Load more comments; posting/deleting reloads the first page and retains the draft on failure.

## Account payloads

```json
{
  "name": "Example Citizen",
  "email": "citizen@example.test",
  "password": "at-least-twelve-characters"
}
```

Login uses only email and password. Registration ignores unsupported privilege fields; it never creates an administrator. Provision administrators with `php artisan hazard:admin <email>` and the hidden password prompt.

## Report submission

The following scalar fields are multipart fields, not a single JSON `data` part:

```json
{
  "category_id": "tree",
  "title": "Fallen tree along Riverside Road",
  "description": "A fallen tree blocks half of the road near the school entrance.",
  "address": "Riverside Road, beside the school",
  "barangay": "Palma",
  "severity": "high",
  "selected_latitude": 15.864,
  "selected_longitude": 120.399,
  "gps_latitude": 15.8641,
  "gps_longitude": 120.3991,
  "gps_accuracy": 9.2,
  "location_source": "gps_adjusted",
  "location_confirmed": "1"
}
```

Append one to three image files under `photos[]`. JPEG, PNG, and WebP are accepted only when decoding succeeds. Each upload must already be at most 1 MB and 1920 pixels per side; the server re-encodes it to WebP and enforces the final size again. The provided frontend compresses larger camera photos before sending.

An optional `map_photo_allowed` boolean records the reporter’s permission for a reviewed thumbnail. The default is false. Private originals require owner or administrator authorization.

Each `/api/catalog` category includes an `incident_details` flag. Incident time, injuries and estimated people affected are optional for road accidents, fallen trees, flooding, fire, electrical hazards and other hazards. These inputs also apply whenever `assistance_needed` is true. For routine road damage, overgrown vegetation, broken streetlights and waste or obstruction without immediate assistance, the server excludes those inputs from the stored report.

For `manual`, omit all GPS fields. For `gps` or `gps_adjusted`, provide the complete GPS trio. A `gps` source requires the selected point to equal the GPS point within the documented tolerance. Administrator-only fields such as status, verified coordinates and reporter ID are not accepted from the citizen payload.

Successful creation returns HTTP 201 with a unique reference, the submitted status and authenticated photo API paths (not public object URLs). The client does not claim success until the API responds successfully. A nearby-check failure does not silently bypass the duplicate check in the supplied frontend.

The duplicate lookup accepts `category`, `latitude`, and `longitude` in the JSON body and requires verified resident email and current policy acceptance. It returns candidate IDs, reference numbers and reviewed or generic titles. Distance and private coordinates stay on the server. Update web and native clients together when replacing the former GET route.

## Administrator update

```json
{
  "status": "verified",
  "severity": "high",
  "department_id": "engineering",
  "assigned_responder": null,
  "note": "Location reviewed; tree is obstructing the northbound lane.",
  "verified_latitude": 14.59964,
  "verified_longitude": 120.98432
}
```

Both verified coordinates are required when transitioning to `verified`. A team/responder is required when transitioning to `assigned`. The allowed progression is documented in the architecture attachment. The caller supplies a response note of 5–1000 characters. Updates preserve original selected/GPS values.

An administrator updating a verified report may add a separate `public_progress_note` of up to 500 characters. This note appears in the public resolution timeline. The private response note and its audit trail stay protected.

## Push token payload

```json
{ "token": "device-token-returned-by-firebase", "platform": "android" }
```

Use `web` for browser messaging. Native iOS packaging/FCM registration is outside this release; do not pass a raw APNs token as an FCM token. Logout unregisters the locally remembered push token before ending the session.

## Errors and limits

| Status | Meaning | Client action |
| --- | --- | --- |
| 401 | Missing/expired login | Sign in again |
| 403 | Wrong role or private record | Do not retry with the same permissions |
| 404 | Report missing | Refresh the list |
| 409 | Another administrator changed the report | Load the current response before saving the draft |
| 413 | Request body exceeds the API limit | Reduce the size of the request |
| 419 | Web session/CSRF expired | Reload and sign in again |
| 422 | Invalid fields, workflow or inactive confirmation | Display `errors` or `message` and correct input |
| 429 | Rate limit | Wait before retrying |
| 500/503 | Storage, database or service failure | Show failure; inspect server logs; do not report success |

The API route group allows 120 requests per minute per throttle identity. Web and API login share a 10-per-minute source limit and a 20-failure account limit over 15 minutes. Recovery mail requests allow five per minute from each source and five per hour per account. Registration and report creation retain their five- and ten-per-minute limits respectively. Selected administrator changes share a limit of 30 per minute per account. Selected administrator reads and private report evidence each have separate 60-per-minute account limits. Public map photos, news photos and dashboard backgrounds share a 60-per-minute source limit. Stricter limits on individual routes still apply. Use `Retry-After` on 429 responses to determine when to retry.

The application rejects API and authentication bodies over 64 KiB for non-multipart requests and 4 MiB for multipart requests. Keep upstream request limits and PHP upload limits enabled. Upload routes retain independent file count, per-file size and content validation. Set `APP_DEBUG=false` in production.

## Social signup and login (FR-02)

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature. Retired /api/auth/providers, /api/auth/social/* and /auth/social/* now return 404.

## Interview-aligned fields, private media and consolidation ? 8 November 2026

Submission optionally accepts `occurred_at` (ISO timestamp with offset, no future time), `injuries` (`unknown`, `yes`, `no`) and nullable integer `people_affected` (0?1,000,000, an estimate). The phone converts local incident time to UTC. Omitted incident time stays null; it is never invented during migration. Citizen-supplied publication fields are not accepted.

Response PATCH cannot publish text or bypass factual acceptance. Use the explicit fact-check and publication endpoints below. Public list/news projections remain redacted even for an authenticated administrator; private endpoints retain owner/admin evidence and original data.

Private photo GET returns authorized `image/webp` bytes with `Cache-Control: private, no-store`, `nosniff` and no-referrer. Guests receive 401, other citizens 403, and a mismatched report/photo pair 404. Android sends its bearer credential on the image request and uses a temporary blob URL, never a token URL. Resolution-photo POST uses multipart `photos[]`, the same image limits as incident uploads, and a separate maximum of three resolution photos per report. Only an administrator on assigned/responding/resolved records may upload; invalid writes clean up newly stored files. It adds an audit entry but does not independently claim dispatch or change the report status.

Admin analytics GET requires `from`/`to` as `YYYY-MM-DD`, `group=day|week|month|year`, optional category ID and `basis=submitted|incident`. The UI defaults to submission dates; omitting basis in an API call retains the original incident-time/submission-fallback contract. Daily/weekly/monthly ranges allow at most 366 inclusive calendar days; yearly ranges allow at most 20 calendar years. Dates are in Asia/Manila; weeks begin Monday. SQL aggregates all matching records, independent of report-list pagination. Response adds `basis`, `category`, `categories[{id,name,total}]` and per-period `categories` keyed by category ID to the existing `from`, `to`, `group`, `timezone`, `date_basis`, `total`, `known_time` and `periods[{period,total,accidents,known_time}]` fields. Empty periods/categories remain zero; first/last buckets may be partial. Unverified reports count; rejected and deleted records do not. The aggregate has no victim identity, injury totals or diagnosis, and does not establish unique incidents or causation. Invalid input returns JSON 422 field errors; anonymous/non-admin access returns 401/403.

GET `/api/admin/analytics/export/{format}` accepts the identical query and only `pdf`, `docx` or `xlsx`. Each response is an attachment with its proper document MIME type, aggregate table, date basis, range and embedded category trend chart. Exports recompute the selected statistics from current records. No individual report content, identity, GPS or evidence is included. The route independently enforces administrator access, bounded inputs, a six-per-minute throttle and no-store caching. PDF rendering disables remote resources, JavaScript and PHP; spreadsheet text is explicitly typed to prevent formula execution. Random private temporary files are removed after generation. Requires GD, XML and ZIP plus the locked Composer document libraries.


## Basista reporting scope

New reports accept the 13 barangays in server `config/municipality.php`, matching Basista Municipal Hall’s approved coverage. Case and ASCII spelling variants normalize to the canonical name. Unknown barangays receive 422 with a `barangay` validation error. Incident pins outside the bundled 13-barangay boundary receive 422 on `selected_latitude` at submission or `latitude` during nearby lookup. The original GPS stays separate from the incident pin.

## Phase 2 identity contracts

For administrators subject to MFA, a valid email and password return a limited MFA response (`mfa_required`, `enrollment_required`, `challenge_token`, `expires_in`). Approved enrollment also returns a private setup key and otpauth URI. With password-only local setup enabled, the eligible seeded starter receives the usual browser session or native `user` and `token` response. Current policy acceptance still gates municipal access. `/api/security/status` and `/api/admin/accounts` report whether MFA applies to the respective account.

| Method | Path | Access / behavior |
| --- | --- | --- |
| POST | `/api/auth/mfa/verify` | Native limited challenge + code; full credential only after atomic verification |
| POST | `/auth/mfa/verify` | Web challenge + session binding + code, with CSRF; no bearer token returned |
| GET | `/auth/mfa/pending` | Pull this browser's pending provider MFA challenge once |
| GET | `/api/auth/security-options` | Public delivery-availability flag, no account information |
| POST | `/api/auth/recovery` | Email input; same generic response for all account states, throttled |
| POST | `/api/auth/recovery/consume` | One-use fragment proof, purpose reset/verify; reset requires confirmed bounded password |
| GET | `/api/security/status` | Current account factor/recovery-count/local-email/delivery flags; no secret values |
| POST | `/api/security/reauthenticate` | Current password when present plus fresh factor when enabled; current-device proof lasts five minutes |
| POST | `/api/security/recovery-codes` | Fresh verification required; replace codes once and revoke other credentials |
| POST | `/api/security/verify-email` | Authenticated request to the stored email. Each verification link keeps its original 30-minute deadline. Successful verification closes the remaining links for the account. |

Code/proof errors return generic 422; expired/revoked/suspended or insufficient administrator credentials return 401. Deleting another administrator or regenerating personal recovery codes requires recent verification. When the current-device proof has expired, the endpoint returns 428 with `reauthentication_required`, `password_required` and `mfa_required` before changing data. The client verifies then retries once. Each TOTP step and recovery code is single-use. Setup requires a separately approved operator window. Generic recovery does not auto-login or remove MFA. Admin settings/report/evidence writes also record redacted security events.

Production requires malware scanning for image writes. Infected images return 422. A disabled or unavailable production scanner returns 503 before evidence is accepted. Direct web HTML receives enforced CSP, and static files use the emitted host headers. See [Hostinger security activation](HOSTINGER_WEB_CLOUD.md#upload-scanner-and-private-r2).

## Approved dashboard background

| Method | Path | Access / behavior |
| --- | --- | --- |
| GET | `/api/dashboard-background/{id}` | Public approved decoration only; current UUID or 404; image/webp and nosniff |
| POST | `/api/admin/dashboard-background` | Administrator; multipart `image` JPG/PNG/WebP, up to 1 MB and 1920px per side; sanitized/scanned through existing pipeline; returns `dashboard_background` URL |
| DELETE | `/api/admin/dashboard-background` | Administrator. Restores the default and archives the previous image in private storage. |

`/api/settings` includes nullable `dashboard_background` URL and no private storage path. Oversized/invalid images return 422, enabled-scanner unavailability returns 503. Browser/native login still uses established endpoints; a verified persistent device restores browser access without recent-action proof. Mobile tokens default to no automatic expiry, with logout/security revocation retained.

## Factual acceptance, reviewed posts and category achievements

| Method | Path | Access / behavior |
| --- | --- | --- |
| GET | `/api/admin/stats` | Authenticated administrator; full queue counts including pending |
| POST | `/api/admin/reports/{report}/verify` | Admin; `confirmed_happened` accepted, `method` site_visit/responder_confirmation/official_record/cross_checked_evidence, `verification_note` 15–1,000 characters, required verified latitude/longitude. Records actor/time and accepts a new report. Repeated checks/rejected records fail 422. |
| POST | `/api/admin/reports/{report}/post` | Admin with accepted factual review; public_title 5–120, public_summary 15–1,000, privacy_reviewed accepted and optional news_photo_ids array of up to three eligible incident photos. The reporter controls the name and photo permission. |
| DELETE | `/api/admin/reports/{report}/post` | Admin. Sets news_post_deleted to 1 and preserves the stored post. The feed, share page and news photo endpoints hide the post. Repeated deletes are safe. |
| GET | `/news/{report}` | Public HTML share page for a currently published, fact-checked accepted incident; otherwise 404. Escaped reviewed text, allowed thumbnails, and social metadata. |

Private admin report responses include factual method/note/actor; reporter responses omit those internal review fields. Public data omits original text/photos/private identity/contact fields/GPS and unpublished draft text. A published post may include public_reporter_name and public_occurred_at snapshots taken from the report at explicit publication; callers cannot supply an arbitrary name/time. Private report responses include the reporter’s sharing preferences and selected news photo IDs. Only the report owner can change the preferences. Existing reports default to anonymous attribution and private photos. Public news returns approved news_photo_urls while sharing is permitted. Deleting a post preserves the stored snapshots and hides them from report and news responses. Reporter consent changes still apply to stored attribution and photo selections. GET `/api/profile` adds `hazard_achievements`: category id/name, verified_count, next_threshold and three levels with id/name/threshold/earned; it never selects another user's profile through query parameters. Status-only legacy records remain private until explicitly reviewed/published. Rejection removes public eligibility and progress. Deleting a post preserves the verified incident, its progress and the reporter’s accepted-report credit.

## Personal Settings preferences

| Method | Path | Access / behavior |
| --- | --- | --- |
| PUT | `/api/preferences/reading` | Authenticated, current secure account; account_id must equal the authenticated ID (403 otherwise). preferences contains exactly textSize integer100–200/multiple of5 and required boolean boldText/highContrast/readingSpace/reduceMotion/keepMessages. Unknown/invalid fields fail422. Returns preferences. |
| PUT | `/api/preferences/email` | Authenticated, account_id current-ID guard and required boolean email_report_updates. Returns the saved flag. Enabling does not bypass delivery-time verification/eligibility checks. |

These personal preference writes do not need administrative recent-action verification; administrator MFA and credential-version checks still apply. Auth/me and own-profile responses include reading_preferences and email_report_updates for restoration. Security status additionally exposes email_eligible and email_report_updates, without configuration/secret values. No other account can be selected by either endpoint. Guest display preferences remain local.

## Actionable notifications, assistance and image review

| Method | Path | Access / behavior |
| --- | --- | --- |
| PATCH | `/api/notifications/{notification}/read` | Current secure account, UUID, current-role owned notification only; unknown/foreign returns404. Marks one idempotently. No admin recent-action prompt; MFA/version checks retained. |
| POST | `/api/admin/reports/{report}/photos/{photo}/review` | Admin. Takes a report-bound photo UUID, integer `assessment_version`, verdict `accepted_evidence`, `suspected_ai` or `inconclusive`, optional `review_note` up to 1,000 characters, and `confirmed_reviewed`. Returns 409 for a stale assessment. Manual review can cancel pending inference. |

The existing `/api/admin/reports/{report}/verify` action also accepts `confirmed_all_images: true` and `image_reviews`, a list of `photo_id` and `assessment_version` pairs for all required pending incident photos shown to the administrator. The same transaction records the supporting-evidence decisions and factual verification. Changed photo assessments or review sets return 409. Previously suspected or inconclusive photos require individual review before acceptance. The verification method, internal verification note and factual attestation remain required.

POST reports accepts optional boolean assistance_needed; the private resource returns it to owner/admin only. Active admins receive separate safe report_submitted notifications transactionally. GET notifications filters the current role; bulk read retains that scope. Selecting an item still requires the existing report authorization. No arbitrary notification redirect URL is accepted.

Private admin photo projections add authenticity.required/status/probability/model/version and nullable review.verdict/note/at/version. Owners retain photos without that metadata; public photos remain empty. New required incident evidence without a current accepted review blocks factual verification422, without blocking responder contact. No score changes report lifecycle automatically.

Hotline settings additionally accept optional service police/fire/medical/rescue/other, area<=80, address<=160 and paired bounded latitude/longitude. Old name/number-only contacts remain valid. No geolocation data is sent to a discovery service. See [workflow/local detector contract](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).


## Verified reporter onboarding ? 24 November 2026

| Method / path | Contract |
| --- | --- |
| GET `/api/policies` | Public; current version, operator/public privacy contact, terms/privacy paragraphs; no credentials |
| GET `/api/account/verification` | Authenticated; own email/policy/identity status, readiness, supported types and can_report; no image/path |
| POST `/api/account/policies` | Authenticated; accepted=true, version=current; idempotent acceptance |
| POST `/api/account/identity` | Either role with current policy acceptance; community members also need verified local email; document_type, consent=true, version=current and one multipart image; private JPEG/PNG/WebP <=1 MB, <=1920px; 3 attempts/hour; 409 for already pending/approved; 503 without public privacy contact |
| DELETE `/api/account/identity` | Own submission only; deletes image and removes optional badge; reporting/admin access is preserved |
| GET `/api/admin/identities` | Admin; 20 pending nonexpired rows/page, deterministic creation/UUID order |
| GET `/api/admin/identities/{identity}/image` | Admin; nonexpired pending image only; authenticated WebP/no-store; 30/minute |
| POST `/api/admin/identities/{identity}/review` | Admin; decision=approved/rejected, checked=true; rejection reason=unreadable/name_mismatch/unsupported_document/cannot_verify; locks current account/submission, rejects changed/expired state with 409; deletes image; 20/minute |

Web `/auth/register` and native `/api/auth/register` additionally require accepted=true and policy_version=current. Registration queues the existing SMTP challenge when configured; local_email_verified_at remains null until the existing consume endpoint redeems its single-use 30-minute proof. Missing credentials never grant eligibility. Existing users accept policies and send email verification from Settings. POST `/api/reports` and POST `/api/reports/{report}/confirm` return 403 plus verification_required=true until local email and current policies pass (ID is optional), including existing tokens. Profile name changes revoke identity; email changes clear email verification. All private responses remain no-store. See [audit](REPORTER_VERIFICATION_AUDIT_2026-11-24.md).


## Both-role verification

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. User/login/profile and verification responses expose server-derived account_ready and identity_verified booleans. account_verified remains a compatibility alias for identity_verified, never an authorization input. Client-supplied role/verification flags cannot award a badge.

| Method | Route | Contract |
| --- | --- | --- |
| GET | `/api/admin/accounts` | Authenticated administrator; 20-row paginated safe account fields |
| POST | `/api/admin/accounts` | Name, unused email, private 12–72 byte password; fixed admin role, no auto-verification; MFA setup window 15 minutes |
| POST | `/api/admin/accounts/{administrator}/enrollment` | Authorize a new 15-minute window only for an active admin without enrolled MFA |
| DELETE | `/api/admin/accounts/{administrator}` | Requires recent administrator verification, protects the current and last active accounts, revokes access, soft-deletes the target and retains audit history |

## News sharing preferences and activity logs

| Method | Endpoint | Access and behavior |
| --- | --- | --- |
| PATCH | `/api/reports/{report}/post-preferences` | Report owner. Send either or both boolean fields `show_reporter_name` and `news_photos_allowed`. Withdrawing either permission removes the respective name or photos from published news. These fields are also optional on initial submission. |
| GET | `/api/reports/{report}/news-photo/{photo}` | Public when the post is published, the reporter allows it, and the selected incident photo remains eligible. Returns a bounded WebP thumbnail with caching disabled. |
| GET | `/api/admin/activity-logs` | Administrator. Returns up to 25 actions per page with actor name and role, action, outcome, optional report reference, and timestamp. Optional `role`, `action`, `outcome` (`completed`, `denied`, or `throttled`), `day` (YYYY-MM-DD in Philippine time), and `page` (1 to 10,000). |

Saving a changed hotline list through PUT /api/admin/settings retains the previous nonempty list in the municipal settings archive. The public settings endpoint returns the current list.

## Four-role incident operations

| Method and path | Authorization and behavior |
| --- | --- |
| GET `/api/operations/reports` | Barangay Official or Emergency Responder. Returns the private scoped queue with existing search, category, status and pagination parameters. Barangay scope uses the report's barangay. Responder scope requires municipal verification and a current assignment to that user. |
| GET `/api/operations/stats` | The same role scopes, aggregated independently of pagination. |
| POST `/api/operations/reports/{report}/field-check` | Official in the report's barangay. Requires accepted visited_site, result (confirmed, not_found or inconclusive) and note (15–1,000 chars). Returns the updated incident. A duplicate check or terminal incident returns 409. |
| POST `/api/operations/reports/{report}/response` | Assigned Emergency Responder only. Requires status (responding or resolved) and note (5–1,000 chars). Returns the updated incident and records the transition and reporter notification. Wrong transition returns 409. |
| GET `/api/admin/responders` | Municipal Admin only. Optional name search up to 80 characters. Returns up to 50 active eligible responder IDs and names. |

The staff creation endpoint accepts an optional role (admin, barangay_official or responder) and requires a canonical assigned_barangay for a Barangay Official. Without a role it creates a Municipal Admin. It uses the existing setup window and account management checks.

Municipal verification accepts barangay_field_check as a method when the official confirmed the incident. For a regular report, verification and first rejection require findings. For urgent decisions without findings, verify or PATCH requires urgent_review_reason of 15–1,000 characters. The reason is private to Municipal Admin. Assignment requires assigned_responder_id for the Verified → Assigned transition. Reassignment is supported while Assigned or Responding. PATCH accepts a response_version from the private admin response and returns 409 when it is stale. Invalid fields and unmet workflow requirements return 422. Scoped object access failures return 403. All private incident and media routes keep private, no-store responses.

Notification types include report_submitted for Municipal Admin and eligible officials, field_check_recorded for Municipal Admin, response_assigned for the selected responder and report_updated for the citizen. Inbox entries are inserted with their associated state change. Reporter identity, device GPS and internal review notes are omitted from barangay and responder responses.
