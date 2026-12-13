# 02 — System architecture and source structure

## Accepted technology baseline

Dynamic settings gives departments, dashboard appearance, map and hotlines, and achievements separate full-width sections. Achievement definitions remain in the badge catalog and feed both the public list and profile progress. Administrators create, edit, and delete achievement entries using their signed-in administrator session. The existing migration initializes the standard milestones once so reseeding preserves later threshold edits and deletions.

The 16 November compact dashboard moves municipality/workspace context from the sidebar into a Philippine-time greeting. The shared `WorkspaceHeader` owns the live clock on all breakpoints. `InfoTooltip` centralizes hover/focus/tap explanations, Escape/outside dismissal and viewport-bounded floating placement; page context, metric explanations and map/report captions no longer require full-width paragraphs. Critical errors and form instructions remain visible.

InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Provision and manage staff in **Users → Staff accounts**. Deleting another administrator requires recent verification, protects the current and last active accounts, and preserves municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

The [12 November shared-interface and workflow update](REUSABLE_WORKFLOWS_2026-11-12.md) centralizes modal/form/table controls, adds administrator-managed departments/category routing, provides visible CSV seed catalogs with one configured seed entry point, and adds one-time saved-code password recovery. Community coordinate editing is replaced by confirmed map-pin actions. Server JSON remains authoritative for validation; floating feedback does not consume modal layout space. Social sharing exports only reviewed public fields, with copied Facebook captions and a deployed public link needed for crawler previews.

On 12 November 2026, the user confirmed that Ajhon10/MuniAlert should remain a **public source repository** and authorized pushing the current changes. This supersedes the earlier private-source preference described below. Public source access does not publish environment files, incident records, private evidence or credentials and does not deploy the application.

The user selected one private `Ajhon10/MuniAlert` GitHub workspace repository on 9 November 2026 for team testing. The Vue client and Laravel server remain separate applications in `hazard-client/` and `hazard-server/`; shared tests, capstone documentation and deployment examples live at the root. Earlier local Git histories are preserved in ignored backups. This repository consolidation does not change the accepted stack or hosting architecture. Web releases package Vue inside Laravel’s public directory for one-origin Hostinger deployment. The confirmed deployment target is Hostinger Web/Cloud hosting, with Android plus responsive web as clients. See [the selected hosting guide](HOSTINGER_WEB_CLOUD.md), [stack review](STACK_AND_HOSTINGER.md) and [team setup](TEAM_TESTING.md).

Vue 3 + TypeScript + Vite provides the client application. Capacitor packages the same client for Android. Laravel 12 exposes the REST API, Sanctum authenticates requests, and MySQL persists application data. MapLibre renders the map; a configurable tile/style provider supplies cartography. Laravel Filesystem stores evidence on a private local evidence disk or an operator-verified private Cloudflare R2 bucket. Authenticated media requests authorize each report/photo; original files are never published by the UI. Database notifications work independently of Firebase; a queued job can send FCM HTTP v1 messages when configured.

The client now presents role-specific navigation: citizens see reporting, verified news, notifications and their profile; administrators see report review, dynamic settings and their profile. The API independently checks roles for every privileged mutation. A public settings endpoint supplies approved hotlines and the initial map center. Public discovery requires factual acceptance; news additionally requires explicit publication of a reviewed public title/summary; citizen comments and reactions are stored separately. Achievement badges are calculated from verified report counts and their definitions are managed by administrators. The Philippine clock is formatted in the browser with the `Asia/Manila` time zone and updates every second.

![Application architecture](diagrams/architecture.svg)

```mermaid
flowchart TB
    Citizen[Citizen phone browser] --> Vue[Vue 3 / TypeScript workspace]
    Android[Capacitor Android: camera, GPS, push] --> Vue
    Admin[Municipal administrator] --> Vue
    Vue -->|HTTPS JSON / multipart| API[Laravel API + Sanctum]
    Vue --> Map[MapLibre + configured map tiles]
    API --> Request[Validation / authorization]
    Request --> Rules[Workflow and location rules]
    Rules --> DB[(MySQL)]
    API --> Photos[PhotoStorage: decode / WebP / size limits]
    Photos --> R2[Local storage or Cloudflare R2]
    DB --> Inbox[Private notification inbox]
    Rules --> Queue[Database queue]
    Queue --> FCM[Firebase Cloud Messaging]
    Scheduler[Laravel scheduler] --> Cleanup[Expired token / stale device cleanup]
```

## Repository structure

```text
MuniAlert/
├── hazard-client/
│   ├── src/
│   │   ├── views/DashboardView.vue      # Workspace composition
│   │   ├── components/                # Map, report form, auth, detail, dialog
│   │   ├── composables/useDashboard.ts # Workspace state and actions
│   │   ├── services/                  # HTTP, media/GPS, push integrations
│   │   ├── config/api.ts              # Configured API server origin
│   │   ├── types/index.ts             # Typed API/domain contracts
│   │   ├── data/demo.ts               # Explicit fictional preview fixtures
│   │   └── assets/main.css            # Responsive UI styles
│   ├── android/                      # Capacitor native project
│   └── capacitor.config.ts
├── hazard-server/
│   ├── app/Http/Controllers/Api/      # HTTP orchestration
│   ├── app/Http/Requests/             # Input validation
│   ├── app/Http/Resources/            # Public/private JSON projection
│   ├── app/Models/                    # Eloquent entities and relations
│   ├── app/Services/PhotoStorage.php  # Image processing/storage boundary
│   ├── app/Support/                   # Location mathematics, status rules
│   ├── app/Jobs/SendReportPush.php    # Queued FCM delivery
│   ├── app/Console/Commands/          # Administrator provisioning
│   ├── database/migrations/          # Canonical schema
│   ├── database/seeders/             # Categories/departments only
│   ├── routes/                       # API, web auth, scheduler registration
│   └── tests/Feature/                 # Isolated workflow/security tests
├── deployment/                       # Nginx, worker and environment guidance
├── documentation/                    # Capstone and operational attachments
├── scripts/                          # Verification, test server, docs build
├── tests/                            # Playwright browser tests
├── hazard-client/.github/workflows/  # Client verification
├── hazard-server/.github/workflows/  # Server verification
├── AGENTS.md / MEMORY.md / TASKS.md
└── package.json
```

## Principles adapted from PDEA

The reference was read from the existing local `PDEA/pdea-server` and `PDEA/pdea-client` source, including `composer.json`, `routes/api.php`, `app/Services/FileStorageService.php`, `tests/Feature/SecurityHardeningTest.php`, `src/config/api.ts`, `src/services/authService.ts`, and the frontend `views`, `layout`, and `composables` directories. PDEA's historical architecture HTML labels itself historical, so current source took precedence.

| Reference principle | Application in MuniAlert |
| --- | --- |
| Separate Vue client and Laravel server | Independent `hazard-client/` and `hazard-server/` roots |
| API controller namespace | `Http/Controllers/Api` with Sanctum-protected routes |
| Storage isolated behind service/config | Active `PhotoStorage` and configured local/R2 disk |
| Shared frontend API configuration and services | `config/api.ts`, `services/api.ts`, device integration services |
| Reusable frontend logic and components | `composables/useDashboard.ts`, components, workspace view |
| Role checks and security feature tests | Owner/admin privacy, role enforcement, token and workflow tests |
| Migrations and operational handover | Versioned schema, deployment guide, task/release records |

PDEA's domain-specific museum modules, data, credentials, DigitalOcean settings, legacy bootstrap layout, and historical deployment details were not copied. MuniAlert uses the Laravel 12 application skeleton and its accepted R2/MySQL design. The single workspace uses local view state rather than PDEA's larger multi-page router structure.

## Report submission sequence

```mermaid
sequenceDiagram
    actor C as Citizen
    participant V as Vue / Capacitor
    participant A as Laravel API
    participant S as Photo storage
    participant D as MySQL
    C->>V: Add category, photos and description
    V->>V: Compress photo; get GPS or manual pin
    C->>V: Confirm selected location
    V->>A: Look for same-category nearby reports
    A->>D: Active reports within six-hour/latitude filter
    A-->>V: Candidates within 100 meters
    C->>V: Confirm duplicate or submit new report
    V->>A: Authenticated multipart submission
    A->>A: Validate fields, GPS source, confirmation, files
    A->>S: Re-encode and store WebP photos
    A->>D: Transaction: report, photos, history, audit and scoped inbox alerts
    A-->>V: Reference number and submitted status
```

If persistence fails after photos are stored, the application attempts to delete those newly stored objects. Operational monitoring should check for orphaned objects if a storage provider is unavailable during cleanup.

## Interview-aligned records and privacy ? 8 November 2026

Android phones are the primary client; responsive web remains supported. The existing custom Vue UI is retained; Vuetify is not installed or required. The Filipino interview supports private evidence, simple instructions, safe emergency calling and periodic incident records. See the [source-by-source review](INTERVIEW_ALIGNMENT_2026-11-08.md).

Raw report text, exact incident location and photos go to the reporter and authorized staff according to jurisdiction or assignment. Account contact fields, original GPS and full private history are reserved for the owner and Municipal Admin. Public lists show generic or reviewed titles, separate reviewed summaries, barangay and coordinates rounded to two decimals. Public search does not search private title/address fields. Public news requires explicit summary publication even after verification. Evidence is fetched with the existing cookie or Android bearer credential and displayed through temporary blob URLs; no token is embedded in an image URL.

`EvidenceController` validates and saves up to three resolution photos separately from incident evidence, locks the report before checking status/count, and records an audit. `AnalyticsController` aggregates all matching records in SQL by PHT day, then regroups at most 366 daily rows into weeks/months. Incident time is used when supplied; otherwise submission time is explicitly identified as a fallback. Summaries count reports, including unverified ones, and exclude rejected/deleted records. They do not establish unique incidents, injuries or causes.

## State model

```mermaid
stateDiagram-v2
    [*] --> submitted
    submitted --> under_verification
    submitted --> rejected
    under_verification --> verified
    under_verification --> rejected
    verified --> assigned
    verified --> rejected
    assigned --> responding
    responding --> resolved
    resolved --> closed
    rejected --> [*]
    closed --> [*]
```

An administrator may add notes or adjust nonterminal records without changing the current status. Closed and rejected reports are terminal. Verification requires verified coordinates; new assignments require an eligible Emergency Responder account. Updates lock the database row, validate the transition, and write history, audit and the citizen notification transactionally. When FCM is configured, one database job per registered device is inserted on the same database before commit. Report changes, history, audit, inbox and queue insertion therefore commit or roll back together. The report-push worker retries each device independently; delivery remains at least once across a provider-accepted/worker-crash boundary.

The verified report detail shows five resolution stages and the timestamps available for each. The public progress endpoint returns the current accepted stage and up to 25 recent, explicitly written community notes. Private response notes, actor details and original evidence stay in the owner and administrator views. Community notes and status transitions share the response-update transaction.

Map previews load when a marker receives pointer hover or keyboard focus. The server serves one reduced WebP thumbnail for a verified report after the reporter opts in and an administrator approves an accepted incident photo from that report. The thumbnail is created from bounded bytes on the private evidence disk. The endpoint returns no storage key or original file and prevents caching. Permission withdrawal, photo removal, adverse photo review and report rejection remove the preview from the map.

## Incident operations

1. A Citizen submits a report with a confirmed pin and the barangay where the incident happened. The same transaction creates in-app alerts for Municipal Admin and active officials assigned to that barangay. Queues prioritize assistance requests and higher-severity reports.
2. A Barangay Official records a completed site visit and one finding: confirmed, not found or inconclusive. The first finding is retained with actor, time and notes. It advances a submitted report to Under verification and alerts Municipal Admin.
3. Municipal Admin verifies or rejects the report. Regular decisions require the field check. An immediate assistance request, critical priority or reported injuries makes early municipal review available. The administrator records a reason and verifies using independent information and the existing photo-review requirements. Screening scores support human judgment. Municipal Admin can accept an incident corroborated independently even when a field visit is inconclusive. A late field check can be recorded before closure without changing the municipal decision.
4. Municipal Admin assigns the verified report to an active Emergency Responder who completed MFA and accepted current policies. The selected responder receives an in-app notice. Responders see only their assignments and record Responding or Resolved in order. Municipal Admin may coordinate updates, change assignments and close a resolved report.

The report row serializes decisions, findings, assignment and response transitions. The municipal edit form sends its last-read history version and receives a conflict if the report changed. Reassignment ends the former responder’s private access. Historic text-only assignments and verification records remain readable. Users in staff roles accept policy revision 2026-12-08-r4 and complete MFA before accessing operations. The public map and news use the existing public projections.

MDRRMO Operations is the municipal operating context for the app's Municipal Admin role. Republic Act No. 10121, Section 12 describes DRRM operations centers, coordination and supervision of response teams. [Republic Act No. 10121](https://lawphil.net/statutes/repacts/ra2010/ra_10121_2010.html)

## Location model

`gps_latitude`, `gps_longitude`, and `gps_accuracy` describe one requested device reading. `selected_latitude`/`selected_longitude` describe the citizen's hazard pin. `verified_latitude`/`verified_longitude` describe the administrator's review. These are not continuous device tracking.

`location_source` is `gps`, `gps_adjusted`, or `manual`. The server rejects a `gps` label when the pin differs from GPS beyond a one-millionth-degree tolerance. A GPS-to-pin distance above 250 meters or reported GPS accuracy worse than 100 meters prompts review. These configurable heuristics do not prove accuracy, fraud, or invalidity.

The Haversine formula calculates approximate distance in meters. A latitude-band/category/time query reduces nearby candidates before distance filtering. There is no PostGIS dependency and no claim of survey-grade precision.

## Authentication boundaries

An authenticated administrator session with the required sign-in MFA and current policy acceptance is sufficient for municipal work, including image reviews, report updates and the Users account list. Deleting another administrator requires current-device verification with the existing password and MFA rules. Regenerating personal recovery codes also requires recent verification.

InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Manage administrators in Users > Administrator accounts. Deleting another administrator requires recent verification, protects the current and last active accounts, and preserves municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter. Password input validation, HTTP-only browser sessions and native secure storage remain in force.

Web clients obtain Laravel's CSRF cookie and retain HttpOnly session/remember cookies plus a registered encrypted per-device proof. Session state has a configurable lifetime (default 90 days), while the device proof can rebuild authenticated/MFA state after closure without granting recent-action verification. Browser/OS storage retention still applies. Android uses Capacitor secure-storage 7.1.3 and Android Keystore; native credentials default to no automatic expiry with AUTH_PERSISTENT_LOGIN=true. The optional expiring policy still checks expiry before renewal. Logout revokes the current device; password/security changes revoke affected tokens/registrations. Login and credential changes lock the user row. Public registration cannot grant administrator authority, and private history/GPS remain owner/admin protected. See [the continuation](SECURITY_PHASE_3_DASHBOARD_2026-11-10.md) and [Laravel Sanctum](https://laravel.com/docs/12.x/sanctum).

## Scheduled push on the selected hosting plan

With `HAZARD_SCHEDULED_PUSH=true`, the hPanel scheduler cron runs a CLI-only `hazard:work-push` batch every permitted minute. A database lock prevents overlapping scheduled workers; each batch exits after three jobs or a 30-second between-job budget. Jobs remain durable in the same application database. The 180-second worker lock recovers after a killed process; reserved jobs can retry after 90 seconds. Missing Firebase configuration preserves pending jobs. OAuth requests are bounded independently of optional PHP signal timeouts. This mode needs no persistent daemon. In-app inbox persistence remains independent of delayed FCM delivery. The real account's limits and accepted latency must still be measured.

## Google and Facebook authentication

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature.

## MuniAlert identity, local guidance and promotional authoring

The user approved the full capstone title: **Municipal Emergency and Public Hazard Reporting System with Photo and Location-Based Incident Tracking**. The selected short application name is **MuniAlert**, with subtitle **Emergency & Public Hazard Reporting**. Display names and current documentation are updated; stable Android package/auth identifiers stay compatible with existing installations and callbacks. Client identity lives in `src/config/identity.json`.

The default browser-session cookie is `munialert_session`; explicit SESSION_COOKIE settings remain supported. Existing registered-device/remember proofs keep their own MuniAlert identity. The unreleased Android package and scheme are ph.municipal.munialert. New native credentials use munialert.session, with a read-and-delete migration for earlier keys when those records are available in the same app storage. A changed Android application ID is a separate installation, not an update to an older debug package; no signed or physical-device release is claimed.

`?view=guide` loads a bundled static, searchable citizen/admin manual. It needs no new API, database, account privilege or external service. The six-step `FeatureTour` uses a native dialog, highlights real overview controls, supports back/next/skip/ESC, and can be replayed. Instructions describe only implemented behavior; public reading of administrator instructions grants no administrative access. Browser print support produces an expanded manual.

The requested Remotion video is a separate **React + TypeScript** authoring artifact under `promo-video/`, with its own lockfile and local Studio. This stack is explicitly supplied by the user through the Remotion request; it does not migrate the Vue application. The video has no backend/database/hosting requirement. The user explicitly requested **MP4 plus editable preview**. Use synthetic demonstration screens and locally generated narration/music, with no credentials or real incident evidence in public video assets. Local source, rendered media, deployment and physical-device acceptance remain distinct.

At the user's request, narration now matches KIKOS Order Planner's generic Kokoro `af_heart` preset and q8 model. The separate video project carries the pinned speech tools and generated WAVs; large model files stay in an ignored local cache and are unnecessary for preview/rendering. The source gate verifies voice/clip hashes and scene timing. See [narration reproduction](../promo-video/NARRATION.md).

## Basista map and service area — 9 November 2026

The user confirmed **Basista Municipal Hall, Pangasinan**, covering Anambongan, Bayoyong, Cabeldatan, Dumpay, Malimpec East, Mapolopolo, Nalneran, Navatat, Obong, Osmeña Sr., Palma, Patacbo and Poblacion. New reports require an allowed barangay name and an incident pin inside the union of the 13 bundled reference polygons. Laravel enforces the boundary during duplicate lookup and submission. The form immediately flags pins outside the map extent and displays more precise server errors beside the location controls. The provenance check compares the server copy with the bundled map asset. The selected pin governs coverage. The system retains original GPS as evidence and flags differences for review. Existing reports retain their saved locations.

The existing MapLibre renderer now offers Clear (OpenFreeMap Positron), Streets (OpenStreetMap raster), Dark (OpenFreeMap Dark), and an optional configured municipal style. Preferences store only display mode and boundary booleans in guarded browser storage. Changing style retains the map camera, report markers, selected incident pin and original GPS; `style.load` reinstalls enabled boundary layers. Quiet report refreshes with unchanged locations retain the camera. The map's category selector shares the dashboard filter/query, and overview/map expansion preserves filters. Map pagination explicitly covers report pages rather than implying all database records are loaded.

Bundled GeoJSON provides 13 detailed Basista barangays, six nearby city/municipality outlines and Pangasinan province context (approximately 102 KB total uncompressed). These public geographic assets are separate from private incident evidence. Names appear as zoom-dependent labels; overlays have separate switches, colors and line styles. The worker requests local files only when enabled, while basemap tiles/fonts still need network access. `VITE_BARANGAY_GEOJSON_URL`, `VITE_CITY_GEOJSON_URL` and `VITE_PROVINCE_GEOJSON_URL` can replace the reference files with approved data. See [map source and acceptance notes](BASISTA_MAP_2026-11-09.md).

The camera migration changes only the former generic Manila center to Basista; it retains customized camera settings and never edits users or reports. This is source implementation and local verification, not field boundary acceptance or Android hardware certification.

## Compact header and team publication — 9 November 2026

Compact widths (up to 1023 CSS pixels) use bottom **More** as their workspace navigation entry. The header shows the app name and account menu; guest Sign in is in the header. Connection feedback now uses the persistent top banner described below. Profile, Settings and Log out are in the account dropdown, with Settings also available to guests. The former Settings icon and sidebar account/profile/settings controls are removed. Clock/page context remains in the content heading. Desktop utilities share the page-heading row, with no dedicated blank toolbar row. A shared `WorkspaceHeader` and `AccountMenu` render in the appropriate location when the breakpoint changes. The menu supports arrow keys, Home/End, Escape, outside dismissal and focus return. The header uses a solid reading surface. Keyboard drawer dismissal restores focus to More.

## Persistent connection banner — 16 November 2026

`services/connection.ts` separates browser-reported internet loss from an unreachable/unavailable municipal API. The workspace monitors online/offline events and checks when the page becomes visible, using the existing `/api/health` endpoint every 15 seconds with an eight-second timeout and no cached response. Only successful JSON `{ status: 'ok' }` health responses establish recovery; stale responses cannot override newer failures. Browser online status alone does not prove internet reachability. API/CSRF failures share specific internet, server, HTTP-5xx and timeout messages; field validation, permission and session errors retain their existing semantics.

`ConnectionBanner` stays at the viewport top during checking/outages, offers server retry, and shows Connected for three seconds before collapsing. Renewed outages cancel dismissal. Its measured height offsets compact sticky headers and fixed navigation. Motion respects system and saved reading preferences, status updates use a polite live region, and demo mode hides live-connection claims and suspends health polling. Recovery refreshes the dashboard snapshot without automatically submitting pending forms. This adds no server route, schema change, external probe or dependency.

The compact header attaches to the viewport's top edge with no forced margin or sticky breathing offset. Real device safe-area padding is inside the header surface, rather than an empty band above it. Desktop heading placement is unchanged by this compact-only rule.

Native modal dialogs use three flex regions: a fixed header, one keyboard-focusable scrolling body and a fixed named footer slot. Authentication and report components own their modal so their reactive actions can populate that footer directly. Footer submit buttons associate with uniquely identified forms, preserving browser validation and Enter submission. Nested confirmations share a reference-counted body-scroll lock. The outer dialog clips overflow to prevent photo/focus changes from scrolling its chrome. The feature-tour sheet uses the same header/body/footer pattern. The viewport requests content resizing for Android's onscreen keyboard; real-device behavior remains an acceptance check.

The root pre-push hook runs the complete gate and rejects an uncommitted publication state. CI checks the same workspace using PHP 8.5 and Node 22, including source-publication safety and the separate Remotion lint/audit. A manual Android debug-APK workflow accepts only a public HTTPS API origin without credentials. GitHub source access does not host the API or establish physical-device acceptance. The fraud guide separates existing verification/rate-limit controls from proposed contact verification and account moderation; no automatic fraud classifier was introduced.

Collaborators can run an independent local website from the tracked source, lockfiles, environment examples and migrations. They create their own environment/key/database/accounts; original owner environment files, database dumps and evidence are not runtime dependencies. Android Chrome uses the PC development site through USB forwarding. An installed APK or a phone-only remote test additionally needs an actually reachable HTTPS backend. The [first-download quickstart](COLLABORATOR_QUICKSTART.md) and [file handoff checklist](COLLABORATOR_FILE_CHECKLIST.md) distinguish these routes and optional cloud integrations.

## Mobile installation and downloads — 1 December 2026

The public `?view=download` screen uses the existing Vue navigation and shows Android and iPhone or iPad installation steps. The web manifest uses paths relative to its own location so installed copies open the correct client at either `/` or Hostinger’s `/app/`. The web app requires a connection for live reports. The web build accepts optional public native release links through `VITE_ANDROID_APK_URL` and `VITE_IOS_APP_URL`. Native iOS packaging and distribution remain pending. See [mobile release setup](ANDROID_TESTING.md#public-downloads).

## Reading and action feedback — 10 November 2026

The client uses a shared `services/feedback.ts` store and component-scoped feedback watchers, rendered by `ToastHost`/`ToastMessage`. Native modal dialogs make the surrounding page inert; the host relocates messages to the active open dialog and gives them bounded layout space above its scrolling body. Success/info timers pause during focus, hover or document hiding. Validation uses a single persistent toast with field descriptions, focus and Go to field where applicable; duplicate inline errors and the native validation bubble are suppressed. Clearing/leaving a source removes its stale error. Only the latest four messages are kept. PasswordInput provides independent, temporary visibility controls while preserving native input constraints/autocomplete. No toast or password-visibility data is persisted or sent to another service. See [the refinement and schema inventory](TOAST_PASSWORD_SCHEMAS_2026-11-11.md).

`services/accessibility.ts` validates display preferences and keeps per-account local caches, with a separate guest cache. Root classes and relative font units apply text size, boldness, contrast, spacing and reduced motion throughout existing screens. The native text-size slider supports every 5% step from 100–200%, with local drag preview and app-wide commit on release. A shared reactive motion preference combines OS and user settings. Dashboard `RollingNumber` uses cancellable browser animations on vertical digit strips; other `AnimatedNumber` summaries retain cancellable requestAnimationFrame count-up. Both expose a separate accurate final value to assistive technology. Signed-in preferences now sync through the authenticated reading-preferences API; see the 11 November Settings extension below. See [the original record](ACCESSIBILITY_FEEDBACK_2026-11-10.md) and [slider/reel follow-up](SLIDER_ROLLING_NUMBERS_2026-11-10.md).

## Phase 2 identity and Phase 3 checks — 10 November 2026

`AccountMfa` owns limited login/enrollment challenges; `SecuritySessions` owns full credential issuance, versions and recent verification. Password and social/native paths converge on that decision. `RequireSecureAccount` checks every authenticated route and rejects old password-only administrator credentials. MFA verification locks the user then challenge row, consumes monotonically newer time steps or hashed recovery codes, and rejects changed/expired state. Enrollment requires separate operator authorization.

`AccountRecovery` inserts a private encrypted delivery proof and ID-only `SendSecurityMail` job in the same database transaction on the `security-mail` connection. The bounded scheduled worker rechecks authority/expiry and never uses a log mailer in real deployment. Local email verification is separate from provider email assertions. Reset revokes credentials but retains MFA. Web tokens remain HttpOnly; native full credentials enter the secure vault only after MFA.

A trusted server operator can use `hazard:account-security <email> --send-admin-reset` for an active administrator who has lost access before verifying a mailbox. The one-time reset goes to the recorded mailbox. Redeeming it verifies that address, revokes old credentials and opens a 15-minute enrollment window if initial MFA setup is still pending. The public reset endpoint continues to require a verified address and returns a generic response.

Production Vite builds emit CSP meta/static headers and a policy manifest reused by Laravel. UploadProtection scans original/re-encoded bytes through a bounded ClamAV adapter when configured and rejects unavailable/infected scans. Quarantine is private and bounded. SecurityEvents stores only names, private IDs, timestamps and keyed source hashes. PHPStan/Larastan, strict TypeScript, CSP tests and pinned/redacted Gitleaks extend the exact-state gate. See [implementation](SECURITY_PHASE_2_2026-11-10.md) and [activation/remaining operations](SECURITY_OPERATIONS_2026-11-10.md).

## Durable device access and dashboard decoration

`WebDeviceSessions` stores hashed, per-device browser proofs with credential version/MFA state. `RestoreDeviceLogin` runs after session startup and before auth, checks current authority, regenerates the session and restores access without recent-action proof. Laravel?s legacy remember cookie cannot restore access after device revocation. Native credentials default to no automatic expiry, retaining secure storage and revocation. `DashboardBackgroundController` serves only the current approved WebP from private branding storage; administrator changes use a valid administrator session and record redacted events. `usePageMotion` animates entry without remounting the map. `SecurityMonitor` provides aggregate CLI/log signals; the isolated synthetic backup rehearsal remains separate from production recovery. See [the continuation](SECURITY_PHASE_3_DASHBOARD_2026-11-10.md).

## Factual review, separate publication and private achievements

HazardReport owns communityVisible/published query scopes and predicates. ReportController uses these scopes for public listings and statistics and for verified resident duplicate checks. Coordinates travel in the duplicate request body and the result omits distance. Administrator statistics and owner/admin evidence use separate authenticated routes. Fact-check and post controllers lock/recheck the report before changing state, recording private review/audit metadata and reporter-safe notifications through the shared transactional ReportUpdates service. HazardResource keeps original data private regardless of the caller's role on public routes. The Delete post action marks the news post with a boolean flag and records an audit entry under the report lock. Deleted posts stay in storage and disappear from news, share pages, thumbnails and public title searches. The verified report stays available. Frontend authority changes clear cached report/stat/selection state before loading public data.

FactCheckPanel and NewsPostComposer expose separate review and publication steps. NewsShareController renders only current published text in escaped HTML with Open Graph metadata; `/news` is proxied in development and served by Laravel in the combined deployment. HazardAchievements groups accepted reports by owner/category and applies configured 1/5/15 milestones; the UI uses category medallions, disclosure and accessible progress. No public leaderboard or duplicate per-status award rows are created. See [the continuation](COMMUNITY_REVIEW_ACHIEVEMENTS_2026-11-10.md).

The community navigation refinement removes the standalone Verified hazards destination; the dashboard/map retain accepted discovery, Verified news provides editorial updates and My reports includes every own undeleted lifecycle status. Legacy community `view=reports` links normalize to the map; administrator report review remains separate. Public post detail now includes reviewed display-name and incident-time snapshots plus safe category/area/priority/office/date/reference metadata. NewsIncidentDetails is shared by composer preview/feed; the escaped server share page uses the same contract. Private reporter records are never loaded into the public projection. See [the navigation/news refinement](COMMUNITY_NAVIGATION_NEWS_DETAILS_2026-11-10.md).

## Account settings and Gmail email — 11 November 2026

Settings owns the reading panel, guide and Account security & email. The old header/sidebar reading and guide shortcuts and community callout are removed. readingAccount serializes debounced preference saves, keeps account-specific dirty caches for retry and changes scope synchronously when identity changes. The server authenticates ownership and requires an account_id matching the current identity to reject delayed cross-account requests. Six explicit display fields are allowlisted; other profile/security state cannot be written through this endpoint.

TwoFactorInput supplies six numeric cells with whole-code paste, keyboard navigation, one-time-code autocomplete and a separate recovery-code mode. Existing TOTP, operator enrollment, replay/lockout/recent-verification controls are preserved. AccountMailDelivery admits configured TLS SMTP only outside tests; sample addresses are excluded. Gmail uses MuniAlert's own credentials, never PDEA's. SendReportEmail queues only a notification UUID transactionally and rechecks current owner, active/verified/opt-in state and report existence before delivery. Bounded security-mail batches serve both security and optional report mail. See [implementation and readiness](SETTINGS_2FA_EMAIL_2026-11-11.md).

## Emergency-first reporting and private local screening

EmergencyFirst precedes authentication/report entry and reuses HotlineDirectory, whose search works without GPS. Optional permission sorts only saved agency coordinates. Assistance remains reporter-declared private state. NotificationPanel replaces a page with a native dialog; item navigation loads the report through existing authorization, marks that owned notification and opens My reports/admin review. Identity guards reject stale responses. Existing activity links open the dialog. The highlighted tour has a floating safe-area-aware launcher.

AdminReportAlerts inserts active-admin inbox rows inside the report transaction. useAdminReportAlerts uses an authenticated-inbox readiness baseline to avoid replaying old reports, bounded seen history and account-scoped Web Audio preferences. Visible clients poll every15seconds; initial/navigation data refresh remains separate. Browser gesture/audio limitations preserve visible notifications when sound cannot play.

LocalImageDetector accepts numeric-loopback endpoints only, bounded sanitized private bytes and strictly validated small JSON responses. Separate image-screening database jobs are atomic with photo creation and run in bounded scheduled batches. ImageReviewController locks report then photo, checks assessment version and records confirmed administrator verdict/notes. A queued manual decision cancels late automatic mutation. Factual acceptance enforces required incident-image review independently of a score. No local model installation, external image transfer, real inference or dispatch is implied. See [contract/readiness](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).

## NGINX deployment boundary — 19 November

Hostinger Web/Cloud remains provider-managed. Its operator must obtain web-server
patch confirmation from the provider before production acceptance. The optional
VPS uses a standalone read-only NGINX checker before activation; it verifies the
installed and running executable rather than assuming a reload or application
upgrade patches NGINX. See the **NGINX security gate** in
[deployment and maintenance](07-deployment-and-maintenance.md). No root daemon,
new hosting choice, application dependency or host patch is introduced here.

## Admin statistics and document generation — 12 November

`IncidentAnalytics` and `StatisticsChart` are shared by administrator Dashboard and Incident summary. `IncidentStatistics` aggregates SQL counts by category and Philippine period across all matching records. Daily/weekly/monthly queries allow 366 days and annual queries allow 20 calendar years. The UI selects submission dates by default; explicit incident-time fallback remains available and is still the default for old API callers. `StatisticsExport` generates PDF/DOCX/XLSX attachments with a GD chart, counts and date metadata, using Dompdf/PHPWord/PhpSpreadsheet. Generation is admin-only, bounded, rate-limited and private, with no remote PDF resources or spreadsheet formula inference. No schema change is needed. NotificationPanel observes its dialog header to keep rows equally sized. See [implementation and verification scope](ADMIN_STATISTICS_ACCOUNT_MENU_2026-11-12.md).


## Verified reporter boundary

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. AccountOnboarding separately derives account_ready and identity_verified; the compatibility account_verified field refers to the badge. Reporter submission is rechecked under the user lock. ID consent/encryption/private storage/deletion/expiry remain unchanged. A missing public privacy contact blocks optional ID collection only.

## Administrator identity boundary

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. RequireSecureAccount limits admins pending policy acceptance to their own setup. AdminAccountController manages administrator creation, bounded MFA setup authorization and soft deletion. Deleted admins are inactive; browser/native credentials and push devices are revoked. users.deleted_at preserves incident-history foreign keys; admin_account_actions records actor, target, action and time. InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Manage administrators in Users > Administrator accounts. Deleting another administrator requires recent verification, protects the current and last active accounts, and preserves municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

## Verified report review, news and activity logs

Verified report details open on a public preview with resolution progress. Edit mode loads private evidence controls, the photo review carousel, and a movable verification pin. News composition has its own dialog and displays selected photos below the reviewed text.

The report owner sets display-name and news-photo consent. `ReportPublicationController` locks the report while setting publication data and approved image references. `PublicIncidentPhoto` renders reduced images for both map and news from private storage. A permission withdrawal, unpublication, rejection, or adverse photo review blocks access to the corresponding news images. The public resource and share page honor the same attribution choice.

The authenticated API records workspace actions, private report and account views, and HTTP 403 or 429 outcomes for covered administrator actions through `RecordWorkspaceActivity`. Registration, sign-in, and credential recovery are recorded at completion. Repeated sensitive list views and blocked actions are recorded at most once per minute per actor, action and outcome. `ActivityLogController` exposes records to administrators with role, action, outcome, and Philippine date filters. Audit rows omit request payloads, credentials, identity evidence and network metadata. The security monitor reports the aggregate count of recent blocked administrator actions.

## Automatic report tracking

The administrator Dashboard and Report Review use the same View report and Create/Edit post actions. My reports provides Track report from submission. The reporter sees the current status, latest municipal response and assigned team in the private detail. Verified incidents expose the existing public milestones and explicitly shared updates through the public progress endpoint.

Visible signed-in report lists and totals refresh about every eight seconds. The open private detail checks every five seconds for an immediate-assistance request and every ten seconds for other reports. Public progress checks every ten seconds and guest lists refresh every thirty seconds. The client pauses background requests in hidden tabs, retries with backoff, and resumes when visible or online. Requests use the same authorization and rate limits as manual reads. Private detail audit entries are coalesced for one minute per actor and report. No persistent server process is needed.

An administrator response draft keeps its original status-history ID. The update endpoint checks that ID under the report lock and rejects a stale save with HTTP 409. The editor shows the current report, keeps draft notes, and lets the administrator reload status and routing before trying again.

## Deleted workspace records

Deleted achievement definitions are excluded from the catalog and profiles. Deleted comments are excluded from pagination and counts. Removing a reaction excludes it from totals and the member’s selection. Reacting again reactivates the stored reaction. Removing or replacing a dashboard background archives its metadata and retains its file on private storage. Removing a hotline and saving archives the previous list.

Revoked push registrations retain operational history with the token and hash cleared. The scheduler, report-update queue and delivery worker use active registrations for new work. Registering a revoked device creates a new delivery record, so an old queued job cannot target it. Session and credential revocation still destroy authentication credentials. Identity withdrawal retains the submission status record and erases any stored government ID image.
