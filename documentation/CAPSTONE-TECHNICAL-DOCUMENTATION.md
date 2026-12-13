# Municipal Emergency and Public Hazard Reporting System with Photo and Location-Based Incident Tracking

## Capstone technical documentation appendix

Application name: **MuniAlert**. Baseline: 2026-10-02. Institution, proponents and adviser: **to be supplied**. Municipality: **Basista, Pangasinan**.

This appendix documents the implementation and testing evidence. It does not invent field research, cloud deployment or evaluation findings.

<!-- Source SHA256: 69f22fa8bb1c7b8ebdcecd03906aa7ec4a1e3df23cfe057ebd2ef11cca18b5e8 -->

# 01 — Project overview and requirements

## Project identity

**Formal title:** Municipal Emergency and Public Hazard Reporting System with Photo and Location-Based Incident Tracking.\
**Application name:** MuniAlert (short for the municipal emergency and public hazard reporting system).\
**Managing office:** Basista Municipal Hall, Pangasinan; the 13 barangays confirmed by the user.\
**Proponents, institution, adviser, and academic year:** to be supplied by the project team.

## Problem statement

The supplied Filipino interview reports an existing phone-based response process that the respondent says has no major reporting problem. Incidents are recorded manually, and the proposed system can improve organized records, completeness, timeliness and weekly/monthly consolidation. Road accidents are a frequent report; rescue, police and RHU coordinate according to need. Victim privacy and simple instructions are explicit requirements. This is qualitative evidence from the supplied document, not a measured response-time failure, respondent-count claim or proof of municipal acceptance. See the [interview and screenshot review](INTERVIEW_ALIGNMENT_2026-11-08.md).

## General objective

Develop and evaluate a mobile-friendly system through which citizens submit photographed, geographically identified hazards and municipal administrators verify, assign, respond to, and close those reports.

## Specific objectives

1. Provide a citizen workflow for a hazard category, description, photo evidence, barangay, and landmark.
2. Support device GPS and manually placed or adjusted pins, requiring explicit location confirmation.
3. Preserve GPS coordinates/accuracy and the selected pin independently, and display their distance for administrator review.
4. Provide a map-centered dashboard, filtering, status history, department routing, and responder assignment.
5. Reduce duplicate dispatches by suggesting recent, same-category reports within 100 meters and recording citizen confirmations.
6. Reduce storage and bandwidth through photo compression and configurable object storage.
7. Notify reporters of status changes through an in-app inbox and configured push integrations.
8. Verify the implementation using automated tests and subsequently evaluate it with actual municipal users.

## Stakeholders and roles

| Actor | Responsibilities |
| --- | --- |
| Citizen | Submit incident reports, follow private progress and confirm another active hazard |
| Barangay Official | Receive reports for the assigned barangay, visit the site and submit on-site findings |
| Municipal Admin (MDRRMO Operations) | Receive all submissions, make final verification or rejection decisions, assign verified incidents and administer MuniAlert |
| Emergency Responder | Receive individual verified assignments, get directions and record response and resolution |

Guests can browse accepted public hazards and published news. Maintainers and municipal advisers are project stakeholders outside the four application roles.

## Functional requirements

| ID | Requirement | Acceptance criterion |
| --- | --- | --- |
| FR-01 | Separate web and API applications | Vue frontend and Laravel backend build/run independently |
| FR-02 | Authentication and role enforcement | Public registration creates only citizens; admin operations reject citizens; remembered sessions survive browser/app restarts and logout revokes access |
| FR-03 | Photo reporting | At least one and at most three valid photos; final images at most 1 MB and 1920 pixels per side |
| FR-04 | GPS capture | GPS latitude, longitude and accuracy stored as a complete group |
| FR-05 | Manual/adjusted location | A manually selected pin is valid without GPS; adjusted GPS remains separate |
| FR-06 | Location confirmation | Submitting without explicit confirmation fails; editing a pin resets confirmation |
| FR-07 | Location verification | Admin sees source, distance and accuracy, and stores independent verified coordinates |
| FR-08 | Map and discovery | Only fact-checked, accepted hazards appear in community map/list/search; owners and admins retain private submission access |
| FR-09 | Duplicate detection | Suggest only accepted active same-category hazards within 100 m and six hours |
| FR-10 | Confirmations | One confirmation per citizen/report; reporters cannot confirm their own report |
| FR-11 | Workflow and routing | Assign, respond, resolve and close verified reports in order. Community views show dated stages, optional public updates and a map thumbnail when permitted and reviewed. |
| FR-12 | Traceability | Status notes, actor references, timestamps and audit entries are retained |
| FR-13 | Notifications | Status updates create a private inbox entry; configured FCM job delivers push |
| FR-14 | Android integration | Capacitor project contains camera, geolocation and push integrations |
| FR-15 | Documentation and release verification | Phase tracker and capstone attachments maintained; all required checks pass before any GitHub push |
| FR-16 | Private evidence and reviewed publication | Raw report details go to the owner and authorized staff with jurisdiction or an assignment. Public news requires separate administrator review. |
| FR-17 | Incident observations | Optional incident time and affected-person estimate; explicit yes/no/unknown injury observation; no victim identity fields |
| FR-18 | Resolution evidence | Municipal Admin and the assigned responder may add up to three private resolution photos, separately typed from the three incident photos |
| FR-19 | Period consolidation | Admin can filter up to 366 days and export weekly/monthly report counts with PHT dates and unknown-time fallback disclosed |
| FR-20 | Consistent application identity | MuniAlert is displayed in the web interface and Android label; the full user-approved capstone title appears in the guide and current documents |
| FR-21 | Feature guidance and user manual | Guests, citizens and admins can browse role-specific instructions, search topics and run a six-step highlighted tour |
| FR-22 | Promotional deliverables | Remotion source and editable preview plus user-requested MP4 exports use clearly labeled synthetic demonstrations |
| FR-23 | Clear, configurable map | Clear/Streets/Dark styles, independently switchable boundary levels, fit/area controls and synchronized hazard-category filtering remain usable on phones |
| FR-24 | Basista service area | New reports require an approved barangay name and an incident pin within the reference boundary of Basista’s 13 barangays |

## Nonfunctional requirements

| ID | Requirement | Verification approach |
| --- | --- | --- |
| NFR-01 | Responsive access | Browser checks from 320px to 1920px, including tablet and landscape, with responsive report cards and no page-wide horizontal overflow |
| NFR-02 | Privacy and authorization | Public responses omit raw descriptions, precise coordinates, injury observations, original photos, private account/contact fields and GPS; an explicit reviewed news post may credit the submitter display name; direct unauthorized media requests fail |
| NFR-03 | Data integrity | Foreign keys, unique confirmations, transactional history/notifications/audits, guarded status transitions |
| NFR-04 | Maintainability | Separate services/composables/configuration, migrations, reproducible lockfiles and documented commands |
| NFR-05 | Honest failure feedback | Unavailable server, denied GPS, image failure and unconfigured push show understandable messages |
| NFR-06 | Low operating dependency | Local development storage works; R2, map provider and Firebase are configurable |
| NFR-07 | Deployment safety | HTTPS, private environment files, least-privilege DB credentials and worker/scheduler supervision |

Performance targets, availability SLA, recovery time, retention period and usability thresholds must be approved before evaluation. No numerical performance achievement is claimed without a measured test.

## Scope and limitations

Implemented: citizen/admin workflows, photo compression, GPS/manual pins, evidence comparison, map/list dashboard, basic routing, status history, confirmations, in-app notifications, integration code, and technical documentation.

Not yet externally validated: real R2 access, FCM delivery, signed APK/AAB, actual barangay boundaries, Hostinger deployment, device field performance, backup restoration on the target host, and municipal UAT.

Outside this version: offline submission/synchronization, native iOS packaging, continuous location tracking, emergency dispatch guarantees, AI hazard classification, real-time responder tracking, verified identity enrollment, heatmaps, advanced analytics, and an administrative account-management UI. A report is not an emergency call.

## Social authentication extension

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature.

## FR-25 — Readable controls, feedback and motion

The interface provides shared success/error/information toast feedback for user operations, animated dashboard/summary counts and account-scoped reading settings in Settings, with device-local guest preferences available without sign-in. Text sizes span 100%–200%, with bold text, high contrast, wider reading spacing, reduced motion and persistent messages. Validation uses one accessible toast with focus and field descriptions. Device reduced-motion preferences override animation, and browser zoom remains enabled. Verify small-screen reflow and keyboard behavior locally; physical Android/TalkBack and broad-age usability require separate acceptance. See [the dated implementation review](ACCESSIBILITY_FEEDBACK_2026-11-10.md).

## FR-26 — Privileged identity and continued security phases

Administrators must complete operator-approved authenticator enrollment and MFA before receiving an administrator session/token, on web and Android. Sensitive administration requires recent device/session verification. Versioned credentials enforce suspension and authority changes. Generic, verified-local-email recovery, one-use proofs/codes, encrypted secrets, private queued mail, enforced production CSP, optional fail-closed scanner/quarantine integration, redacted security events and maintained source checks extend the baseline. Real services, deployment policy and operational acceptance remain separate. See [the Phase 2/3 record](SECURITY_PHASE_2_2026-11-10.md).

## FR-27 — Durable device access and dashboard appearance

Closing/reopening the browser or Android app retains login on the same device. Explicit logout revokes that device; password/security changes still revoke affected credentials. MFA remains required for initial administrator login, and restored access does not grant recent verification. Administrators can preview, publish and remove an approved bounded dashboard background, with readable cards and a high-contrast override. Reading preferences in Settings and initial/navigation entry motion respect reading/motion preferences. Phase 3 adds aggregate monitoring and a guarded synthetic MySQL backup rehearsal. See [the continuation](SECURITY_PHASE_3_DASHBOARD_2026-11-10.md).

## FR-28 — Private submissions, factual review, news posts and hazard achievements

Other members cannot discover unaccepted reports through list/map/stat/search/nearby endpoints; owners retain My reports and admins the private queue. Admin acceptance records factual method, attestation, private note, actor/time and verified location. A separate privacy-reviewed publication action is required for news/share pages. Members can share reviewed posts through native/copy/Facebook/X/WhatsApp controls. Each private profile tracks three creative milestones for each of ten hazard categories using only that account's currently accepted reports. See [the implementation](COMMUNITY_REVIEW_ACHIEVEMENTS_2026-11-10.md).

## FR-29 — Actionable notifications and emergency-first reporting

Notifications use the bell/mobile Updates dialog with owned single-item read and authorized report navigation, replacing the sidebar page. Reporting asks about immediate assistance, provides searchable approved hotlines with optional coordinate-based nearest sorting and retains online submission without a call. Committed submissions alert active administrators with configurable per-category sounds while the app is active. Private assistance flags, manual agency contacts/minimal responder briefs and a floating highlighted tour improve navigation without automating emergency dispatch. Approved contacts, actual delivery/audio/device/workload acceptance remain separate.

## FR-30 — Private local image screening and administrator confirmation

Photos remain on MuniAlert; an optional loopback-only local classifier produces advisory estimates through bounded ID-only jobs. Unavailable/unconfigured checks never claim authenticity. New incident images need explicit recorded human review and independent corroboration before factual acceptance; stale results cannot overwrite manual decisions. Public/reporting-user responses exclude internal assessment metadata. A maintained configured classifier, measured accuracy and hosting capability remain pending. See [implementation/readiness](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).

## FR-31 — Administrative statistical charts and office exports

Administrators compare counts by hazard type on Dashboard and Incident summary using daily, weekly, monthly or yearly charts, exact tables, date/category filters and an explicit submission/incident date basis in Philippine time. Downloadable PDF, Word DOCX and Excel XLSX reports include the selected aggregate chart and counts without private report details. The shared header account menu contains Profile, Settings and Log out, with guest Sign in in the header and reading settings available to guests. Notification previews remain bounded to the notification header height. See [details](ADMIN_STATISTICS_ACCOUNT_MENU_2026-11-12.md).


## FR-32 ? Verified reporter onboarding and policy consent

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. Encrypted ID images require separate consent, a public operator privacy contact and bounded private handling/deletion. BASISTA MUNICIPAL HALL is the proposed operator. Live host mail, retention approval and municipal/device acceptance remain separate.
## FR-33 — Administrator lifecycle

Provide a deployable initial administrator seeder with private credentials and idempotent behavior; allow an authenticated administrator with recent MFA-backed verification to create other admins, authorize bounded MFA setup and delete other admins without self-deletion or loss of the last active administrator. Revoke removed credentials and retain municipal history and a removal audit.

## FR-34 — Four-role incident handoff

A barangay field check informs final municipal review. Urgent decisions without findings require an internal reason. Verified assignments reach only the selected responder.


---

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


---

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


---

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


---

# 05 — Testing and validation

## MuniAlert identity and local environment continuation — 24 November 2026

The rename/local-environment continuation passed 133 backend tests / 1,273 assertions, static checks and native/web builds. The local environment and sample have the same 86 keys/order, with encryption/database/SMTP settings preserved privately and the application database unchanged. Two full browser attempts each passed 93 of 94 cases: the first found a routing-save synchronization race and the second a brief recovery-notice clock race. Assertions now wait for completed routing refresh and explicitly control the recovery timer. All 17 connection/native/reusable-workflow retests and two responsive checks passed. Android synchronization, Node/PHP dependency audits, documentation/capstone checks and promotional checks passed separately; dependency findings were zero. These results do not constitute one new all-green full gate; a future push still requires a fresh complete exact-state run. See [the scoped evidence](evidence/munialert-identity-local-2026-11-24.json). No host/device/municipal acceptance or deployment is claimed.

## Current revision 3 verification

The optional-ID/admin-lifecycle change passes 133 backend tests / 1,273 assertions, a separate 25-test / 247-assertion isolated MySQL run, five focused new-feature browser cases and a 24-case broad retest. The first broad run passed 85/93 browser cases: failures exposed obsolete demo-name/provider-return expectations, profile-name overflow at 200% phone text and a notification measurement race between separate layout reads. Fixtures now use synthetic identities, manual return tests follow email sign-in, profile names wrap, and notification rows are sampled together while retaining equal-height/header/clamping assertions. The 24-case retest includes all eight failures. The subsequent fresh complete run passed all 21 checks, including 133 backend tests / 1,273 assertions and all 93 browser cases. Native synchronization and dependency/document/source-secret checks passed. Result-record/export updates received refreshed document/artifact/source checks afterward; a future push still requires its own fresh exact-state gate. Historical counts below do not replace this result.


## Ready sample accounts and compact dashboard — 16 November 2026

All 134 isolated backend tests pass with 1260 assertions. Updated seed checks cover default shared-password role/login behavior, in-app administrator MFA before token issuance, shared overrides, byte/length rejection, existing-account preservation, sample opt-out and production reference-only seeding. The actual local database then received three missing sample accounts; their roles/password hashes were verified and all four previous account records remained unchanged. No destructive migration/reset was run.

The initial full Chromium run passed 88 of 96 cases. Eight failures identified old dashboard-title/display-name/removed-caption assertions and a connection-error regression discarding HTTP 503 response messages. The assertions now follow the requested UI/identities; service errors retain useful server text alongside the specific HTTP connection message. A final 32-case rerun covers every failure plus greeting/clock, tooltips, enlarged-text header reflow, connection-banner and validation/session regressions. Desktop and 320-pixel/200% screenshots were inspected. Production/native/web builds, Android asset synchronization and PHPStan pass; Gitleaks scanned 499 intended source files with no findings. These results do not constitute a fresh full nineteen-check publication gate, physical-device acceptance or deployment.

## Connection banner checks — 16 November 2026

The focused run of `connection-banner`, `dashboard-resilience`, `native-session`, `social-auth`, `header` and `accessibility-feedback` passed all 32 Chromium cases using the existing isolated SQLite browser runner. Eight new cases cover persistent internet/server outages, scrolling/navigation, manual/automatic recovery, three-second confirmation/dismissal, renewed outage cancellation, malformed health responses, HTTP/transport/timeout feedback, preserved offline sign-in values, authoritative field validation, demo separation and 320-pixel/200% reduced-motion reflow. Desktop and enlarged mobile screenshots were inspected. An initial font-only fixture omitted the app's reading-layout flags; using the actual saved text-size setting fixed the fixture without changing assertions. These local results do not replace the full pre-push gate or establish hosting/physical Android acceptance.

Final follow-up reran all eight banner cases after the recovery wording update. Five guide and three emergency-notification cases also passed after retaining the original unsent-form warning and replacing the removed indicator readiness selector: 40 distinct passing browser cases across these runs. Final production build/type checking, generated-document consistency and Capacitor Android asset sync passed.

## Administrative chart/export and account navigation checks — 12 November 2026

Four `StatisticsExportTest` cases pass with 67 assertions: Philippine day/year boundaries, category and date-basis selection, zero periods, admin-only access, bounded invalid inputs, six-per-minute export limits, actual PDF/Word/Excel structures, embedded charts, numeric/literal spreadsheet cells and private temporary-file cleanup. The eight existing InterviewAlignmentTest cases pass with 85 assertions, retaining all-record weekly/monthly contracts. Two new statistics/account browser cases pass alongside ten existing account/reusable/phone cases. They compare UI totals with the API, exercise all three downloads and retained applied filters, check keyboard/guest settings access and enlarged-text notification sizing. The required full nineteen-check hook remains the publication gate on the exact committed state. Office application review, physical Android file saving, hosting and municipal workload acceptance remain separate; see [scope](ADMIN_STATISTICS_ACCOUNT_MENU_2026-11-12.md).

## Shared workflow verification — 12 November 2026

The [shared-interface update](REUSABLE_WORKFLOWS_2026-11-12.md) adds backend and browser checks for administrator routing, repeat CSV seeding, saved-code password reset/replay/lockout/revocation, floating server validation, bounded notifications/destination opening, independent achievement expansion, prepared public sharing and recovery choices. The focused backend run passed 127 tests / 1176 assertions. Initial browser failures exposed old removed-control selectors and a real overlay interaction with persistent messages; all original privacy, location confirmation, field-focus and MFA assertions remain active. The exact-state full gate is required before publication; these intermediate results do not claim deployment or real social/email/device acceptance.

## Cross-platform enlarged-text CI repair — 12 November 2026

GitHub's Ubuntu workspace verification completed migrations and seeders, then failed two of 77 Chromium cases at 200% text size. Windows' default Segoe UI had concealed the fallback-font differences. Forcing Arial/sans-serif locally reproduced a 379-pixel document in a 375-pixel viewport (the manual heading) and a 71-pixel Updates label inside a 67-pixel dock button. The guide now wraps long words, and dock buttons distribute space according to their labels with a 44-pixel minimum and wrapping on narrower screens.

The existing manual/form and floating-guide tests now exercise both platform and Arial/sans-serif fonts at 320/375-pixel widths. They preserve the document-overflow and label-fit assertions, enlarged landscape-form usability, guide clearance and keyboard-focus restoration. Supplemental rendered checks cover 320/375/768-pixel widths with bold text and extra reading spacing. No overflow clipping, test skips, relaxed tolerances, schema changes or workflow bypasses are used. The mandatory exact-state nineteen-check pre-push gate and GitHub's subsequent Linux run provide release verification; this workflow does not deploy to Hostinger.

## Single validation toasts and password visibility — 11 November 2026

The client refinement checks one visible/persistent sign-in error, retry/dismissal behavior, native validation cancellation, first-field focus, accessible field links/cleanup, all eight password fields, value/autocomplete preservation, no submission from visibility buttons, registration-mode reset and 200% phone reflow. Existing MFA, location-denial and session checks retain their assertions while looking for the sole toast. Database inspection uses read-only metadata/count queries on localhost and reports no cleanup action. Final results and inventory are in [the refinement](TOAST_PASSWORD_SCHEMAS_2026-11-11.md) and its evidence. Earlier dated results below are historical.

Final result: **all 19 checks passed; 110 backend tests / 994 assertions; 72 browser tests; zero PHPStan errors and dependency findings**. Production/native/web builds, Android asset synchronization and refreshed manuals/technical exports are included. Old selectors were updated to target the same intended input/error outcomes after the presentation changed; no assertions or cases were skipped. MySQL schemas were inspected without modification. No deployment or physical-device acceptance is claimed.

After that gate, screenshot review found the global input-padding rule overriding password-toggle spacing at 200%. The final scoped-selector correction passed **11 focused browser checks**, including a computed text-reservation versus button-width assertion. Native/web builds and Android asset synchronization were refreshed. The full gate precedes this final CSS refinement; a future push still requires a fresh exact-state gate.

## Reading and feedback follow-up — 10 November 2026

The new [reading/feedback review](ACCESSIBILITY_FEEDBACK_2026-11-10.md) records 51 passing isolated Chromium browser tests, including six new cases for 200% reflow, saved/reset preferences, denied storage, device reduced motion, correct number animation, modal-safe error feedback, dismissal/pause behavior and enlarged-text landscape controls. Existing citizen/admin reporting, CMS, profile, news, map, session, provider-return and modal regressions passed. Vue type checking, production build, same-origin web packaging, Capacitor Android asset sync, documentation consistency and Git whitespace checks also passed. The generated technical appendix was refreshed.

These are relevant local checks for the client change, not a fresh full 14-check release gate. Backend source and existing local records were preserved; the browser runner used only its isolated test database. No APK/physical-device/TalkBack, cloud, deployment, workload or municipal acceptance is claimed. Evidence: [local check record](evidence/accessibility-feedback-2026-11-10.json).

## Latest confirmed-hosting follow-up

The user selected Hostinger Web/Cloud with Android plus responsive web. [The hosting guide](HOSTINGER_WEB_CLOUD.md) records the bounded scheduled worker and relocated public entry; its final verification record supersedes the earlier UI baseline for these changes. Scheduler tests cover bounded batches, overlap, expired-lock recovery, preservation without Firebase and environment-controlled registration.

## Latest UI / stack review

See [4 November 2026 review](UI_STACK_REVIEW_2026-11-04.md) for current PHP 8.5, liquid-glass/responsive UI, comments, push durability, dependency and combined-hosting verification. Earlier records below describe their stated dates and must not override the latest result. No signed Android or real cloud-service result is claimed.

## Mandatory release rule

The user requires **all tests to pass before a GitHub push**. Run parent `npm run verify` on the exact code intended for the push and run each application's own verification command. Each repository has a pre-push hook and CI workflow. Do not bypass the hooks, skip failing tests, or describe incomplete execution as a pass. Any subsequent change invalidates affected results.

The gate covers Composer validation, PHP formatting, Vue type checking, production build, Laravel tests, browser integration, Capacitor synchronization, dependency audits, and documentation consistency. Its local record is `.cache/verification-last.json`. GitHub submission still requires a user request.

## Automated test environment

- Windows development workspace; Node 22.21.0; PHP 8.2.30 with GD/WebP, PDO MySQL and PDO SQLite.
- Laravel 12, Sanctum 4, PHPUnit 11; Vue 3 with Vite and TypeScript; Playwright Chromium.
- SQLite in memory for the default Laravel suite.
- Isolated local MariaDB/MySQL-compatible databases on a separate port for migration/workflow and browser verification. These are not existing municipal databases.
- Browser tests start their own API and Vite processes and shut them down after testing. They use ports 18000 and 15173 by default so normal development servers can stay running. The default browser database is `.cache/e2e.sqlite`; the optional MySQL database is explicitly named `municipal_hazards_e2e`.

## Feature tests

Source: `hazard-server/tests/Feature/HazardWorkflowTest.php`.

| Case | Verified behavior |
| --- | --- |
| Manual submission | Unconfirmed location rejected; valid manual submission persists a compressed photo, history and audit |
| Adjusted GPS | Distant GPS is preserved and flagged while the report remains submitted |
| Source and coordinate validation | Incorrect `gps` labels, missing coordinates and out-of-range values rejected |
| Photo safety | More than three photos, oversized images, invalid content and excessive dimensions rejected |
| Authorization/privacy | Citizens cannot update reports or access another reporter's private evidence; public data excludes private GPS/identity |
| Admin progression | Invalid skipping rejected; full workflow, independent verified coordinates, history, notifications and audits retained |
| Nearby and confirmations | Same-category/radius filtering; unique confirmations; resolved reports cannot be confirmed |
| Account/token controls | Registration cannot assign admin privileges; logout revokes the mobile token |
| Distance calculation | Zero and known-distance cases remain correct |

## Browser tests

Source: `tests/reporting.spec.ts`.

1. Explicit demo dashboard, category filtering, report detail, CSV download, phone viewport, navigation drawer and absence of page-wide horizontal overflow.
2. Real web signup through CSRF/session authentication, client-side photo compression, manual coordinates, explicit confirmation, API submission, photo retrieval, private history, session persistence after reload, own-report list and logout.
3. GPS capture with browser permission, confirmation requirement, pin adjustment, `gps_adjusted` source and invalidation of previous confirmation.

## Current execution record

Executed on **2 October 2026** in the local environment described above:

| Check | Recorded result |
| --- | --- |
| Composer manifest and lockfile | Passed strict validation |
| PHP formatting | Passed |
| Vue TypeScript validation | Passed |
| Production frontend build | Passed |
| Laravel tests, SQLite | 11 passed / 71 assertions |
| Browser tests, isolated SQLite API | 3 passed |
| Laravel tests, isolated MariaDB/MySQL-compatible engine | 11 passed / 71 assertions |
| Browser tests, isolated MariaDB/MySQL-compatible API | 3 passed |
| Capacitor Android synchronization | Passed; not an APK build |
| npm dependency audit | Zero vulnerabilities reported |
| Composer dependency audit | No vulnerability advisories reported |
| Documentation | Local links, 15 requirements, API-route coverage and generated appendix freshness passed |

The two Laravel scaffold smoke tests are included in the 11-test count. The [baseline gate record](evidence/verification-baseline.json) preserves a successful consolidated run. Subsequent evidence/documentation cleanup is verified again with the same gate; `.cache/verification-last.json` is the current local result. Before every push, rerun the full gate on the exact project state. A historical pass does not authorize a later push.

GitHub Actions is configured but has not run remotely because this project has not been pushed. The local compatibility run used MariaDB; the workflow separately specifies MySQL 8.4, whose remote execution remains unobserved.

## Interface evidence

### Local setup regression follow-up

After the split into `hazard-client` and `hazard-server`, the user's local MySQL instance authenticated successfully. `php artisan migrate:status` showed all application migrations as run. The explicit `DemoAccountSeeder` created one administrator and two citizens, and local read-only checks verified each role and distinct password hash. The Laravel suite now passes **14 tests / 83 assertions**, including two seeder cases. No phone APK or real-device result is claimed.

Initially, the local MySQL instance rejected the example's empty password. The correct account password was added to the ignored `.env`, and migrations subsequently completed. `AdminCommandTest` still checks that a pasted Markdown email link is rejected before any database connection. The full release gate must be rerun before a future push.

The following screenshots were captured by the browser test using **fictional, read-only demo records**. They demonstrate interface layout, not real municipal incident collection or field evaluation.

The current MuniAlert captures below were refreshed on 24 November 2026 from the fictional preview. Original captures remain in the evidence directory as historical records.

![MuniAlert desktop fictional preview](evidence/munialert-dashboard-desktop-2026-11-24.png)

![MuniAlert phone fictional preview, 320-pixel viewport](evidence/munialert-dashboard-phone-320-2026-11-24.png)

## Reproduction

```sh
npm ci
composer --working-dir=hazard-server install
# Copy hazard-server/.env.example to hazard-server/.env if missing; generate APP_KEY.
php hazard-server/artisan key:generate
npx playwright install chromium
npm run verify
```

For the optional MySQL test run, create dedicated empty `municipal_hazards_test` and `municipal_hazards_e2e` databases. Set `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`, and `DB_DATABASE=municipal_hazards_test` for the Laravel suite; set `HAZARD_E2E_MYSQL=1` for browser tests. Never point either at a production database. CI provides an isolated MySQL 8.4 service.

## External validation still required

### Responsive layouts and persistent sessions follow-up

The [follow-up record](RESPONSIVE_SESSIONS_2026-11-03.md) supersedes the earlier
memory-only Android policy and closes the password-change credential-revocation
finding. It documents the responsive changes, 90-day configurable persistent-login
policy and [Android phone testing procedure](ANDROID_TESTING.md). Final executed
results and source hashes are in its linked evidence. Browser device emulation
and a simulated Capacitor secure-storage bridge are separate from physical
Android testing; no APK compilation or real-device acceptance is claimed.

Follow-up final result: **23 Laravel tests / 150 assertions and 16 browser tests
passed**. Production build, type checking, PHP formatting, Android sync and
documentation checks passed. A normal-runtime smoke check also passed. The
release script stops at the nine-vulnerability npm audit; the separately run
Composer audit still fails on `symfony/mime`. Earlier 19/nine counts below remain
historical. See the dated follow-up evidence for source hashes and exact results.

### Runtime and feature review - 3 November 2026

The [current feature audit](FEATURE_AUDIT_2026-11-03.md) records the PHP 8.5/API
rendering repair, moved photo-storage junction, CMS loading repair, feature
inventory and remaining implementation gaps. Historical clean dependency audits
above no longer represent the current state: npm reports nine vulnerabilities
and Composer reports one advisory. The release gate is not currently passing.

The normal running Vue/Laravel application passed a read-only browser smoke check
at 375px with no page errors. Laravel passed 19 tests / 133 assertions on isolated
in-memory SQLite. The production client build and Android asset/plugin sync
passed; no signed APK or physical-device claim is made. New browser coverage
checks malformed/partial API responses and recovery, municipal response through
closure, citizen inbox/mark-read, profile persistence and unverified deletion.

Final combined browser result: **9 tests passed (23.2 seconds)**. `npm run verify`
passed manifest, formatting, type checking, build, 19 Laravel tests, nine browser
tests and Capacitor synchronization, then stopped at the npm audit. Composer
audit separately failed on one advisory; documentation checks separately passed.
The [review evidence](evidence/feature-review-2026-11-03.json) retains these
results and source hashes. No passing release gate, deployment, field validation
or workload acceptance is claimed.


| Area | Evidence required before claiming completion |
| --- | --- |
| Cloudflare R2 | Actual upload, URL retrieval, error handling, deletion/retention, configured access control |
| Firebase web and Android | Real-device permission, token registration, foreground/background receipt, invalid-token cleanup |
| Native Android | Signed APK/AAB, SDK/JDK build log, physical device camera/GPS tests |
| Municipal geography | Approved boundary source, coordinates within/near actual covered barangays |
| Hostinger Web/Cloud | HTTPS, session/cookie behavior, bounded scheduled push, permissions and backup/restore |
| Usability and field accuracy | Approved participant procedure, observed completion time/errors and actual GPS results |
| Capacity and reliability | Defined workload, measured throughput/latency, outage and recovery tests |

Automated simulated GPS is not a measurement of real phone GPS accuracy. A successful database notification is not proof that a push reached a device. Map rendering requires network tiles and compatible WebGL.

## UAT record template

Record: case ID, requirement, software commit, tester role, date, device/OS/browser, network, prerequisites, steps, expected result, actual result, pass/fail, screenshot/log reference, defect ID, retest date, and evaluator approval. Use the cases and blank acceptance form in [Traceability and acceptance](10-traceability-and-acceptance.md). Do not fabricate respondent counts, satisfaction scores, performance percentages or deployment evidence.

## Community-feature verification (2026-10-02)

The isolated Laravel feature suite now checks CMS authorization/validation, confirmed-only news privacy, reactions and comments, badge thresholds, profile password checks, soft deletion, and separation of browsing and registration rate limits. The Playwright suite checks citizen submission and logout confirmations, profile badge visibility, an administrator publishing a hotline through the CMS, and confirmed-news reactions, comments and sharing links. The test runner creates random-password accounts only in its isolated test database. Real emergency numbers, map coordinates, physical-device behavior, and reward fulfillment remain to be validated by the municipality.

## Social authentication follow-up

Historical provider-flow tests have been retired with the removed feature. SocialAuthenticationTest now asserts that all old provider/prepare/callback/exchange/link endpoints return 404 without creating accounts. social-auth.spec.ts verifies email/password-only UI and absence of provider requests/forged-return authentication at desktop and phone widths. Existing email/MFA/recovery and native-session cases remain applicable.

## Interview and Android alignment ? 8 November 2026

See the [dated review](INTERVIEW_ALIGNMENT_2026-11-08.md) and [evidence record](evidence/interview-alignment-2026-11-08.json). Added API coverage checks private projections and search, owner/admin media access and no-store headers, reviewed publication, incident observation/time validation, resolution-photo limits/cleanup, more-than-one-page PHT period totals and legacy evidence repair. Browser coverage exercises the full lifecycle with distinct resolution evidence, reviewed news, phone reporting with denied-GPS fallback, and phone summary CSV. These are local automated results; no physical Android, actual R2/FCM/OAuth, deployment or municipal UAT is implied.

The new alignment suite additionally passed on isolated MySQL 8.0.44 (eight tests, 85 assertions). A pre-migration test-database guard rejects unapproved schemas. Normal startup/browser/database smoke and simulated 200% text enlargement at 320px passed; OS scaling and physical hardware remain untested. The initial Composer audit failure is preserved in the dated review; five minimal Symfony 7.4.23 patches address the reported findings without a framework migration.

Final local result: **all 12 release checks passed**, including **60 backend tests / 475 assertions, 31 browser tests and five launcher tests**, with zero npm findings and no Composer advisories. The separate MySQL alignment suite passed eight tests / 85 assertions. See [the final gate](evidence/interview-gate-final-2026-11-08.json). This records local verification, not physical Android, live cloud delivery, deployment, workload acceptance or municipal UAT.

## MuniAlert identity, guidance and promotion — 9 November 2026

The branding/guide follow-up passed 61 backend tests / 487 assertions, 36 browser tests and five launcher tests. Coverage includes the unchanged browser-session cookie, guide return after social sign-in, the complete highlighted tour, manual search and phone reflow. A separate normal-runtime guide smoke passed at 320px with simulated 200% text enlargement. Final gate, video lint/audit, MP4 audio/metadata/playback and preview results are recorded in [dated evidence](evidence/branding-guide-promo-2026-11-09.json) and the [handover](BRANDING_GUIDE_PROMO_2026-11-09.md). These results supersede earlier local test counts and retain physical-device/cloud/municipal limitations.

## Basista map follow-up — 9 November 2026

`BasistaScopeTest` covers the 13-name allowlist, ASCII/case normalization, rejection outside the list and the count-preserving conditional camera migration. `maps.spec.ts` uses real MapLibre rendering and the actual local boundary files with deterministic base styles, covering geometry visibility, Fire/accident filtering, synchronized expansion, persisted modes/layers, retry recovery, packaged paths, 320–1440px reflow, simulated 200% text and retained confirmed pins. A separate real-provider review loads Clear/Streets/Dark and attributed labels with synthetic reports. Final results and source hashes are in [the Basista map evidence](evidence/basista-map-2026-11-09.json) and [handover](BASISTA_MAP_2026-11-09.md). Reference boundaries and browser simulation do not establish physical-device or municipal operational acceptance.

## Fresh collaborator download — 9 November 2026

A separate source archive of the published repository was extracted without `.git`, real environments, dependencies, uploaded evidence or compiled builds. Example-based local configuration, a new app key and a new MySQL schema were created; locked npm/Composer installation, platform checks, migrations/seeding and a frontend production build passed. Phone-sized Chromium exercised citizen registration, a synthetic report, confirmed Basista coordinates and authenticated private-photo loading. A separately provisioned administrator signed in and saved a response. No owner database dump or original key/upload folder was needed. The administrator command used scripted prompt answers in the headless harness; interactive terminal password entry and physical USB/Android behavior remain manual checks.

See [the collaborator handover](COLLABORATOR_SETUP_2026-11-09.md) and [evidence](evidence/collaborator-setup-2026-11-09.json). This is a fresh-source test on the existing workstation with prerequisites already installed, not a clean operating-system or physical-device certification.

## Security Phase 1 — 9 November 2026

New tests exercise anonymous private/admin API requests, protected registration/profile fields, malformed email arrays, bcrypt's byte ceiling and multibyte boundary, generic/throttled login, actual CSRF enforcement, CORS denial, no-store/security headers and production debug/Secure/HttpOnly behavior. The explicit seeder is tested for production refusal, invalid/missing/reused passwords, configurable/noncolliding email and existing-account preservation. The read-only deployment configuration checker is tested with unsafe local and safe/unsafe synthetic production settings. See [the dated review](SECURITY_PHASE_1_2026-11-09.md), [machine-readable result](evidence/security-phase-1-2026-11-09.json) and [remaining phases](SECURITY_IMPLEMENTATION_PLAN.md). These checks do not establish MFA, CSP, malware scanning or production operational readiness.

The final gate passed all 14 checks: **79 backend tests / 626 assertions, 45 browser tests and five launcher tests**, with zero npm findings and no Composer advisories. It includes rejected embedded-null-byte credentials and the neutral, per-run synthetic administrator identity. All tests are local; this phase is not pushed or deployed.

## Security Phase 2 and Phase 3 automation — 10 November 2026

New checks exercise administrator MFA before credential issuance, encrypted setup material, operator-approved enrollment, one-use TOTP/recovery codes, account-wide five-failure lockout, challenge expiry/browser binding, suspension/role changes, last-active-admin protection and credential-bound recent verification. Recovery checks cover generic responses, trusted origins, separate local email ownership, ID-only transactional mail jobs, atomic consumption and retained MFA. Upload checks cover both original/converted bytes, private bounded quarantine and unavailable-scanner rejection. Mail/providers/scanner verdicts are isolated fakes; protocol parsing is tested separately from a real ClamAV service.

The focused MySQL suite passed **37 tests / 339 assertions**. Seven browser security checks passed on isolated MySQL, including a race across two independent PHP processes, cancellation of a delayed sign-in response, local QR/large-text reflow, preserved CMS edits through recent verification, recovery-fragment removal and real packaged CSP enforcement. Full regression and the expanded 18-check gate are recorded in [the current evidence](evidence/security-phase-2-2026-11-10.json) and [review](SECURITY_PHASE_2_2026-11-10.md). These local results do not establish real SMTP, maintained malware scanning, remote CI, hosting, backup/alerts, physical Android or municipal/workload acceptance.

The final gate passed **all 18 checks**, including **98 backend tests / 786 assertions, 58 browser tests and five launcher tests**, zero PHPStan errors, source-secret and negative-fixture checks, current production builds/Android asset synchronization and zero dependency findings. Final result recording and refreshed documentation/manual exports are local, uncommitted artifacts. The local production-readiness configuration check correctly remains unsuccessful while administrator enrollment and real mail/scanning/hosting requirements are unmet.

## Phase 3, durable sessions and dashboard follow-up

`PersistentSessionTest` adds default non-expiring native credentials, explicit revocation and migration boundaries while retaining the optional rolling-expiry tests. `DashboardBackgroundTest` checks administrator/recent-verification restrictions, image type/dimension rejection, sanitized public selection and old-file cleanup. `SecurityMonitorTest` checks stale heartbeat, aggregated authentication/queue failures and private-data omission. Browser tests restore administrator access from only a device cookie, reject replay after logout, preserve a second browser after the first logs out, retain password-change revocation, exercise background preview/publication/removal, 200% sidebar alignment and actual page-animation calls with OS/app reduced motion. See [current local evidence](evidence/security-phase-3-dashboard-2026-11-10.json); real hosting/service/device/production restore acceptance remains pending.


Final continuation result: **19 checks passed; 103 backend tests / 825 assertions; 63 browser tests; five launcher tests; zero dependency findings.** Separate MySQL verification: **22 backend tests / 171 assertions and 14 browser tests**, including a two-process MFA race. The synthetic encrypted restore/hash/tamper rehearsal passed without dumping application records. Current PDFs and ownership repair are recorded in [the continuation](SECURITY_PHASE_3_DASHBOARD_2026-11-10.md). Production alert/cron, real backup/keys, hosting/service/device and municipal acceptance remain unverified.


## Text-size slider and rolling counters

The UI continuation passed **65 browser tests**, then **eight focused checks after final percentage-badge polish**. Checks exercise drag/keyboard/min/max/5% steps, intermediate-size persistence, denied storage, 165%/200% phone reflow, exact grouped/zero-padded reel values, retained counter instances through rapid background updates, stale-animation cancellation and device reduced motion. Type checking, native/web builds, same-origin packaging and Android asset synchronization passed. Both manual PDFs and the technical export were refreshed. See [the follow-up](SLIDER_ROLLING_NUMBERS_2026-11-10.md) and [evidence](evidence/slider-rolling-numbers-2026-11-10.json). No fresh full backend/security gate, deployment or physical-device acceptance is claimed for this frontend-only change.

## Private community access, fact-checking, publication and achievements

The navigation/news refinement additionally verifies every own lifecycle status, rejection history, legacy community report-list redirects, reviewed attribution/time snapshots, stale-snapshot behavior on account edits, name withholding, escaped HTML and absence of private contact/evidence fields. News preview/feed use the same incident-detail component and pass 200% phone reflow. Results are recorded in [the refinement](COMMUNITY_NAVIGATION_NEWS_DETAILS_2026-11-10.md) and its linked evidence; earlier counts below remain historical.

Final navigation/news refinement: **19 checks passed; 110 backend tests / 994 assertions; 69 browser tests; zero PHPStan errors and dependency findings.** Focused isolated MySQL: **33 tests / 411 assertions**. The final gate includes the report-form/privacy-guide attribution notice, production/native/web builds and Android asset synchronization. Both user manuals and the technical appendix were regenerated. No real incident/identity publication, external social message, deployment or physical-device acceptance is claimed.

CommunityReviewTest covers accepted-only discovery and private owner/admin permissions. It checks legacy draft privacy, factual attestation, internal notes, separate explicit publication, escaped server-rendered sharing, withdrawal/rejection and per-category ownership/threshold counts. Existing workflow/inbox/push/publication tests now use the explicit review/post boundaries without bypassing authentication/MFA. Browser tests exercise real member/admin/owner flows, share URLs/HTML, separate profiles, 200% category-card reflow and private-cache clearing while public reads remain blocked. Final results and limitations are recorded in [the review](COMMUNITY_REVIEW_ACHIEVEMENTS_2026-11-10.md) and [evidence](evidence/community-review-achievements-2026-11-10.json). Synthetic tests do not determine real incident truth or complete municipal/hosting/social-platform/device acceptance.

Final local result: **19 checks passed; 108 backend tests / 928 assertions; 68 browser tests; zero PHPStan errors and dependency findings.** The focused isolated MySQL suite passed **31 tests / 345 assertions**. The nine focused browser checks also cover persistent-session and private-cache regressions. Production builds and Android asset synchronization passed; regenerated manuals and the technical appendix include the new review/publication instructions. No real incident was certified or published, and no external social message, push or deployment occurred.
## Settings, account preferences, 2FA and email refinement

AccountPreferencesMailTest checks allowlisted per-account reading saves, invalid/stale identity requests, transaction rollback and private ID-only report mail, delivery eligibility/opt-out/deletion and transport readiness. Account settings browser tests cover separate guest/account scopes, switching accounts, a fresh browser restoring settings, removed shortcuts/callout, Settings/manual navigation, opt-out with unavailable email and six-digit code paste/keyboard access at 200% phone text. Existing enrollment, replay, step-up and delayed-MFA cancellation checks remain in the full gate. The focused MySQL run passed 25 tests / 190 assertions on municipal_hazards_test. Real mail uses no live credentials in automated tests; Gmail delivery/public HTTPS links, physical Android/TalkBack and municipal acceptance remain pending. See [implementation and current verification](SETTINGS_2FA_EMAIL_2026-11-11.md).

### Final Settings verification

The final Settings/2FA/email gate passed all **19 checks**, including **114 backend tests / 1030 assertions and 74 browser tests**, zero PHPStan errors and zero dependency findings. Separate isolated MySQL checks passed **25 tests / 190 assertions**. Native/web production assets and Android synchronization are current. Initial failures were stale motion counting after entering Settings and repeated dismissal during a toast leave transition; both test corrections retain the behavior assertions. Both manuals and the technical appendix are refreshed. No real email, deployment or physical-device acceptance is claimed; MuniAlert still needs its separate Gmail app password. Result-record changes receive documentation/secret checks, and future pushes require a fresh exact-state gate.

See [redacted feature evidence](evidence/settings-2fa-email-2026-11-11.json) and [nineteen-check report](evidence/settings-2fa-email-gate-final-2026-11-11.json).

## Emergency-first flow, notification routing, audio and image review

EmergencyImageReviewTest covers safe active-admin submission alerts, owned/role-scoped single reads, stale action proof exemptions, new-photo review gating, reporter/public analysis privacy, loopback-only endpoints, redirects/malformed/outage results, bounded ID-only jobs, stale-result/manual-review cancellation, probability outcomes without automatic lifecycle changes, transactional rollback/file cleanup and optional hotline coordinate validation. All122 backend tests /1131 assertions passed during implementation; isolated MySQL coverage passed33 tests /427 assertions. These are intermediate implementation checks, not the final gate result.

Browser scenarios cover emergency Yes/search/location sorting/no-call submission at200% phone text, assistance persistence through registration, configured category frequencies/patterns with a silent AudioContext fixture, mute/initial-inbox baseline, item read/navigation, private image review and floating-tour geometry/focus. Existing reporting tests explicitly complete No and human image confirmation without bypassing server gates. Real model accuracy, call/audio delivery on physical devices, agency coverage and dispatch/workload acceptance are not established by synthetic tests.

### Final emergency-workflow result

Final emergency-workflow verification passed all **19 checks**, including **122 backend tests / 1131 assertions and 77 browser tests**, zero PHPStan errors and zero dependency findings. Separate isolated MySQL checks passed **33 tests / 427 assertions**. The native/web builds, single-origin package and Android synchronization are current. Both user manuals and the technical appendix are refreshed. No real classifier, agency call, external image transfer, deployment or physical-device/workload acceptance is claimed. Approved contacts and a maintained evaluated local classifier remain configuration tasks. Result-record changes receive documentation/secret checks; a future push requires a fresh exact-state gate.

See [feature evidence](evidence/emergency-workflow-2026-11-11.json) and [gate report](evidence/emergency-workflow-gate-final-2026-11-11.json).


## Reporter-verification regression ? 24 November 2026

ReporterVerificationTest covers required/current policy acceptance, privilege/verification injection, transactional queued signup link and one-use redemption, stale-email proof, missing SMTP, reporting/confirmation gate, public-contact fail-closed behavior, explicit consent, upload type/dimensions/rate limits, encrypted storage, cross-account denial, recent-admin verification, approval/image deletion/replay, rejection/resubmission, withdrawal, expiry and profile/email/policy changes. Existing incident suites use explicit verifiedReporter factory states. Browser fixtures are isolated to .cache/e2e.sqlite or municipal_hazards_e2e and synthetic email domains, never a runtime exemption.

reporter-verification.spec.ts exercises the actual signup/policies/consume/upload/admin-image-review/reporting chain at desktop/phone widths with synthetic evidence. Reading a test queued proof is not live SMTP verification. Screenshots are reviewed locally; physical Android acceptance remains separate. Final results and remaining limits are recorded in [the audit](REPORTER_VERIFICATION_AUDIT_2026-11-24.md).


## Administrator identity and delivery checks

AdminIdentityTest covers restricted admin GET/mutations, allowed own setup, own-ID upload, no self-approval, another verified reviewer, operator attestation, missing/stale setup and immediate withdrawal/name-change denial. admin-identity.spec.ts tests the real restricted-admin journey and reload at phone width. Business fixtures explicitly represent already-reviewed administrators only in isolated test schemas. The Hostinger package test includes private-data canaries and refuses destination reuse. Capstone export validates required cover/chapter text and well-formed DOCX XML; artifact hashes detect stale PDF/DOCX/HTML/Markdown. Final command results are recorded in MEMORY/TASKS and the preparation record.


## Framework advisory detected during preparation

The initial expanded gate passed 148 backend tests / 1,438 assertions and all 98 browser cases, then Composer audit stopped it for GHSA-63hm-g96r-2m2q (CVE-2026-128083), affecting locked Laravel 12.69.3. The final dependency update changes only laravel/framework to 12.73.0, retains the PHP 8.2 baseline and Laravel 12 stack, and raises the manifest floor to ^12.71. Composer dry-run installation confirms lock/installed parity and the package audit is clean. This is a dependency finding, not proof of an exposed concurrency route or exploitation. Four framework-teardown test-mock failures were corrected by allowing empty connection enumeration while preserving the original never-connect assertions. The fresh complete patched run passed all 21 checks, 148 backend tests / 1,438 assertions and 98 browser cases; the separate post-patch MySQL run passed 27 tests / 291 assertions. Result documentation/exports received refreshed checks afterward; a future push still requires a fresh exact-state gate. The initial failed run is not recorded as a complete pass.


---

# 06 — Citizen and administrator user manual

## Install MuniAlert on your phone

Open **Download app** in the sidebar. On a phone, use **More → Download app**. Follow the instructions for Android Chrome or iPhone and iPad Safari to add MuniAlert to your home screen. The page offers the Android APK or an App Store or TestFlight link when a native release is available.

## Dashboard greeting and compact help — 16 November 2026

The Dashboard welcomes you with Magandang umaga, Magandang hapon or Magandang gabi using Philippine time, and your first name after sign-in. Basista Municipal Hall and your workspace label now appear beside this welcome, freeing the sidebar for navigation. The live date/time stays in the header on both desktop and phones.

Use the small **info** icons beside page headings, dashboard metrics and map/report headings to read explanations. Hover with a mouse, focus with the keyboard or tap on a phone. You can move the pointer over the explanation to read it; press Escape, tap the icon again or tap elsewhere to close it. These replace repeated explanatory strips, including the public hazard-visibility notice. Validation errors, connection failures and required form instructions still appear when needed. [Ready-to-login sample accounts](TEST_ACCOUNTS.md) are available for local development without terminal password setup; administrator authenticator enrollment remains in the app.

## Connection status

A banner stays at the top while connecting or disconnected. **Not connected to the internet** means your device reports it is offline: enable Wi-Fi or mobile data. **Not connected to the municipal server** means the app cannot confirm server availability: check your connection and try **Retry connection**, or wait for automatic retries. The app cannot always distinguish an internet outage from a server outage when the device still reports being online. Request errors also identify server timeouts and HTTP service failures.

When the server becomes reachable, the banner shows **Connected** for three seconds and disappears with a short animation. Reduced-motion settings disable the animation. Keep an unsent form open and retry its action after recovery; reconnection does not automatically submit it. Demo preview has no live connection banner.

## Updated controls and recovery — 12 November 2026

Dismiss dialogs using the X in their header. Outside clicks and Escape leave the dialog and any entered information open. Errors float above the page without reducing form space; dismiss a message or use Go to field to correct the server-reported field. Notifications preview at most two lines: select one to open its full authorized report. Opening an achievement card grows that card only.

Report location uses GPS or a map pin. Pan/tap/drag the map, or choose Place pin at map center, then confirm the location. Raw latitude/longitude inputs are hidden. Dynamic settings lets administrators add/edit offices and set each hazard's responsible office; reassign categories before archiving an office. New routing does not rewrite existing report history.

Forgot your password offers Send email reset link or Use recovery code. Email needs a verified deliverable account address and configured municipal mail. Save one-time recovery codes from Settings before losing access. A password reset signs out old sessions and keeps administrator authenticator 2FA required. Google/Facebook sign-in has been removed.

A news post's Facebook/X/WhatsApp action opens prepared reviewed text. For Facebook, use Copy post & open Facebook, then paste the copied text into the composer. A live preview requires the deployed public HTTPS news URL; localhost cannot be reached by Facebook or other users. Private evidence and exact locations are excluded. See [workflow notes](REUSABLE_WORKFLOWS_2026-11-12.md).

**MuniAlert — Emergency & Public Hazard Reporting** is the shortened application name for **Municipal Emergency and Public Hazard Reporting System with Photo and Location-Based Incident Tracking**.

## Before starting

Use the municipality's published HTTPS address. The web application supports phone and desktop browsers. A configured Android build can use the same API. A **Demo workspace** banner means the visible incidents are fictional; preview mode does not submit reports.

If someone is in immediate danger, contact local emergency services directly. A municipal report is not an emergency call. The application shows a call link only when a verified local number has been configured.

## Reading and accessibility

Open **Settings** from the header or navigation (under **More** on a phone), then **Reading and accessibility settings**. The user guide is also in Settings. No sign-in is required for these controls.

- Drag the **Text size** slider from 100% to 200%. The preview changes while dragging; release to apply the size to the app. Minus/plus and keyboard arrows adjust it in 5% steps.
- Enable **Bold text**, **High contrast** or **More reading space** for clearer text.
- Enable **Reduce motion** to stop decorative movement and show final totals immediately. The device's own reduced-motion preference is always respected.
- Enable **Keep messages visible** if you need more time. Success/information messages otherwise dismiss after eight seconds, pausing during focus or hover. Errors stay until corrected, cleared or dismissed. Use the close button on each message.
- Signed-in preferences save separately to your account and restore on other devices after sign-in. Guest preferences stay on this device. If account sync fails, your local changes remain and Settings offers **Retry saving preferences**. **Reset reading settings** restores defaults; browser zoom and phone text settings remain available.

Action messages use words and icons as well as color. Validation appears once in a persistent Please check toast. Go to field focuses an invalid field; correct it and retry. Required/type/length constraints and server validation remain enforced. Download feedback confirms file preparation, not that Android or the browser saved it. A photo-prepared message does not mean a report or resolution upload has finished. Messages also appear inside open dialogs without covering their footer actions.

Every password field has a Show/Hide control. It preserves what you typed and does not submit or save anything. Each starts masked, and visibility is not remembered. Registration-mode changes clear the password; backgrounding hides visible passwords. The controls are available in sign-in, registration, profile changes, provider linking, recovery and identity verification.

## Citizen: create an account

1. Select **Sign in**, then **Create an account**.
2. Enter your name, email and a password of at least 12 characters.
3. Submit. A successful login identifies your account in the sidebar.

Passwords are not displayed or returned by the API. Verified-local-email recovery is available only after the municipality enables real email delivery; otherwise use its approved support process. Never share an administrator login with citizens.

## Citizen: report a hazard

1. Tap **Report a hazard** and answer whether someone needs immediate assistance. **Yes** opens searchable approved agency hotlines; **Show closest agencies** optionally uses your location for contacts with saved coordinates. Call if possible, or use **Continue to report online** if you cannot call. Internet is required and dispatch is not guaranteed. **No** continues normally. Sign in if prompted.
2. Choose the hazard category.
3. Take or select one to three photos from a safe position. The client resizes and compresses them before upload. Review the thumbnails; remove an incorrect image with its close button.
4. Choose **Use current location** or **Choose location on map**.
5. With GPS, inspect the reported accuracy and green hazard pin. Use **Adjust pin** if needed. The blue dot retains the original phone location.
6. With manual selection, tap the map or use **Place pin at map center**. GPS permission is optional for a manual pin.
7. Select **Confirm location**. Changing the point invalidates the previous confirmation. The incident must be within Basista’s 13 covered barangays. If the pin is outside the area, use **Return map to Basista** to correct it only if the incident actually happened there.
8. Choose the barangay, then enter the street or landmark, title, description and apparent severity. The form shows incident time, injuries and estimated people affected for relevant hazard types and when immediate assistance is needed.
9. Submit. An exclamation icon and message identify each missing required field. If similar recent hazards appear, use **Same hazard** when appropriate or choose to submit a different hazard. Review the submission confirmation before sending. Closing the form asks whether to discard it.
10. Wait for a reference number. A network failure or preview message means a real submission has not been confirmed.

Your original description, exact incident location, observations, photos, account identity, device GPS and response history are private to you and authorized municipal administrators. Public views use a separate reviewed summary and approximate area. Avoid including faces, unrelated people, contact details or victim identities even in private evidence. Do not delay calling for emergency help to capture a photo.

## Citizen: follow the response

- Open **My reports** and choose **Track report** to see the latest status, assigned team when available, and municipal response. Open reports update automatically while the app is visible, including before verification. Immediate-assistance reports check for changes about every five seconds.
- Open any verified report from the dashboard or map to see **Resolution progress**, milestone dates and updates the municipality shared with the community. The progress view checks for updates automatically.
- Hover over a map pin or focus it with the keyboard to see its status and any available photo preview. On a touch screen, tap the pin to open the report.
- To let the municipality share a reviewed thumbnail, use the photo option on submission or **Allow a community map photo** in **My reports**. You can withdraw permission from the same report.
- Open the **bell** or mobile **Updates** for your notification dialog. Select an item to open its report in **My reports** and mark only that item read. Notifications has no sidebar page. **Mark all read** changes only your inbox.
- **Enable push** requests notification permission when Firebase is configured. If configuration or permission is missing, the in-app inbox still works.
- Confirm another active report when you observed the same hazard. Repeated taps do not add multiple confirmations.
- Use **Sign out** when finished, especially on a shared device. Android retains a protected device credential across normal application restarts; clearing app data, revocation or expiry requires sign-in again.

## Citizen: news, profile and achievements

Open **Verified news** to read separately reviewed community summaries. Citizens can react, comment, and share using the Share button, Facebook, X, WhatsApp, or a copied link. Comments show your account name. Publication requires recorded factual acceptance and a separate administrator publication of a reviewed public title and summary; verification alone does not publish a report. Rejected and unverified reports are excluded.

Open **My profile** to change your name, email, or password. Password changes require the current password. The standard bronze, silver, gold and platinum badges start at 50, 100, 1,000 and 10,000 of your reports currently in confirmed states. The profile shows the municipality's current thresholds and reward descriptions.

Administrators open **Dynamic settings**, then **Achievement badges & rewards**. Select **Add achievement**, or use the Edit and Delete controls in the upper-right corner of a card. Save a name, description, unique verified-report threshold, color, and any reward in the dialog. Confirm deletion to remove the badge from the catalog and from profiles. The municipality fulfills cash and gift rewards.

For a report still **Submitted** or **Under verification**, open it and choose **Delete unverified report**. Confirm the deletion. It disappears from listings; an audit record remains. A reporter cannot delete a verified report.

## Administrator: review and respond

1. Sign in using an administrator account provisioned by the maintainer.
2. Use the map, list, search, category and status filters to locate reports. Marker position uses the verified location when available.
3. Open a report and review its description, photos, reporter information and timeline.
4. Compare selected coordinates with phone GPS, accuracy, source and distance. A large difference is a review flag, not an automatic rejection.
5. Move the verified pin if necessary. This does not alter the citizen's original location evidence.
6. Inspect the incident photos and corroborate the incident. Under **Fact-check incident**, choose a method, record internal verification notes and confirm that the incident happened. To accept all remaining incident photos together, check the photo attestation and select **Verify photos and incident**. You can also save an individual image decision with optional notes under **Private image authenticity review**. Resolve suspected or inconclusive decisions there before accepting the incident. Record a clear response reason for rejection.
7. From **Resolution progress**, select **Update response**. Choose the responsible department and response team, set the status to **Assigned**, and save.
8. Set **Responding** when the team starts work, **Resolved** when the hazard has been addressed, and **Closed** after final review. Each saved stage becomes visible on the verified report.
9. Add the response note for the reporter. Write a separate **Community update** when there is progress to share publicly. Select **Save response update** and confirm.
10. If the reporter allowed thumbnail sharing, use **Community map photo** to select an accepted incident photo and confirm that it is safe for the public to see. **Remove map photo** removes the thumbnail.

Use **Dynamic settings** to set the initial map center and zoom, add approved emergency hotlines, and edit badge descriptions and cash/gift information. Confirm each publication. Hotline changes become visible to citizens immediately. Test the numbers with the municipality before publishing them.

Administrators see operations navigation and cannot submit citizen reports. All roles can edit their profile and see their badges. Philippine time appears in the desktop utilities or the compact screen's content heading.

Closed and rejected records cannot be reopened in this version. The application blocks skipping workflow stages. Responder assignment identifies a team/person by name; it is not a live dispatch or responder-tracking subsystem.

## Filters, exports and maps

Private search matches the original title, reference, barangay or address. Public search matches reviewed public titles, reference and barangay only; it cannot reveal private text through search. Category and status filters affect the current list query. Use page controls to view additional records. **Export page** downloads the displayed result page as CSV; it is not a full database backup. Spreadsheet formula-like fields are escaped.

Base-map roads and labels come from the configured tile provider. Supplied barangay boundaries are an optional overlay. Do not assume a default map center establishes the municipality's jurisdiction.

## Troubleshooting

| Symptom | Action |
| --- | --- |
| GPS denied/unavailable | Allow location on HTTPS, or manually choose and confirm the hazard pin |
| GPS accuracy is poor | Inspect landmarks and adjust the selected pin; preserve the displayed accuracy |
| Map unavailable | Use coordinate entry where offered and contact support; check WebGL and tile connectivity |
| Photo rejected | Select a valid JPEG/PNG/WebP; wait for compression; use a smaller image if necessary |
| Server unavailable | Check connectivity, retry, and do not assume the report was submitted |
| Duplicate suggestion | Confirm the matching report or explicitly submit a different hazard |
| Expired session | Reload and sign in again |
| Push not configured | Continue using Notifications; a maintainer must supply Firebase configuration |
| No real incidents in demo | Exit preview and connect to the configured municipal API |

Screenshots in the documentation evidence folder are generated from clearly labeled demo data. Replace them with approved deployment screenshots only after removing private information.

## Returning to MuniAlert

Sign in once on your personal browser or Android app. Normal closing/reopening retains the account; the default inactivity window is 90 days. Use Sign out on shared devices. Clearing cookies/app data, uninstalling, a revoked credential or prolonged inactivity requires sign-in again. A password change keeps this device signed in and signs other devices out. Existing accounts should sign in once after this update. See [Android testing](ANDROID_TESTING.md) for phone access.

## Sign up or sign in with Google or Facebook

Google/Facebook authentication has been removed from the application. Use email/password, authenticator MFA for administrators and the existing email/saved-code recovery flows. Historical social tables remain for migration compatibility, with no active provider routes. Sharing reviewed news to Facebook or other platforms remains available.

## Incident observations, resolution and period records

In **A few details**, enter incident time only if known, choose whether injuries are observed (or **Not sure / Hindi tiyak**) and optionally estimate the number of people affected. Unknown is different from zero or “none observed.” Do not include victim identity or clinical diagnoses. These observations remain private. Call emergency services before trying to gather evidence when someone is in danger.

Administrators can use **Add resolution photos** on assigned/responding/resolved reports. Select up to three photos, wait for compression and choose **Upload resolution photos**. These remain separate from the three incident photos. The reporter sees both labeled evidence groups in their private report; public news contains no raw evidence. Add action taken in the private response update. Do not make unsafe photography a prerequisite for field response.

In the administrator **Dashboard** or **Review reports**, use **Create post** beside **View report** after verification. Write the public title and summary in the news composer. If the reporter allowed photo sharing, select reviewed incident photos to display below the text. Review the preview and confirm privacy before choosing **Publish news post**. Return through **Edit post** to revise it or choose **Delete post**. Deletion hides the post and its share link while keeping the verified report and its progress available. Keep contact details, victim identities, injury details and precise addresses out of the narrative.

Use **Incident summary** in the admin navigation (on a phone, **More → Incident summary**). Set dates/category and weekly or monthly grouping, then update the summary. **Export summary** covers the complete filtered period; **Export page** remains limited to the displayed report page. Dates use Philippine time. Records without a supplied incident time use their submission time and are counted explicitly as a fallback. Counts describe reports, including unverified reports, not confirmed casualties or unique incidents.

## In-app feature guide and searchable manual

Open **Settings → Open guide and user manual** (on a phone, use **More → Settings**). The page is also linked by `?view=guide`. Choose **Citizen guide** or **Administrator guide**, then open a topic or search for GPS, photos, privacy, updates or summary exports. A no-match message lets you clear the search and recover. Use **Back to settings** to return. The manual text is bundled with the application and can be read even if API requests fail after the app loads; this does not imply offline submission or offline web installation.

Choose **Start feature tour** for a highlighted walkthrough of the overview, reporting/metrics, filters, map, report list and account area. Use Back and Next to move through the tour, or use the close button to leave it. The final step returns to the manual. On the web, **Print / save PDF** expands the currently displayed topics for printing. Clear the search first to print the selected audience’s complete instructions. Standalone exports are available as the [citizen manual PDF](MUNIALERT-CITIZEN-MANUAL.pdf) and [administrator manual PDF](MUNIALERT-ADMIN-MANUAL.pdf).


## Map styles, boundaries and hazard types

On phones/tablets, **More** in the bottom dock opens the full navigation. The header has no second menu button. Its Settings/account actions remain available while reading, with a solid background. Desktop utilities sit beside the page heading without a separate empty header row.

Beside the map, choose **Clear**, **Streets** or **Dark**. Open **Boundaries** to switch the Basista barangays, Basista/nearby municipalities or Pangasinan province outlines. Labels appear as you zoom in. These are reference boundaries, not proof of legal jurisdiction. Mode and boundary choices are remembered on this device.

Use **Show hazard type** to see only Fire, Road accident or another category. This stays synchronized with the report category filter; status and search still apply. **Show all hazard types** clears only the category choice. **Fit reports** fits the currently loaded page; **Basista area** returns to the covered area. Map counts and page controls identify partial pages rather than implying every record is shown at once. If map content fails, use **Retry map**, another mode, or the report list.

Administrators should follow [the false-report review guide](FRAUD_PREVENTION.md). Sign-in, rate limits and evidence review reduce abuse but do not prove a report genuine. Local-email verification/recovery and operator suspension are implemented; actual enrollment policy/delivery still need approval. Phone verification is not implemented. Local image screening requires a configured/evaluated classifier and explicit administrator image review; no detector is currently configured. Do not delay urgent assistance while completing documentary review.

## Reading and completing popups

Sign-in, reporting, report details and confirmations keep their title/close button at the top and actions at the bottom. Scroll the middle to reach the remaining fields or history. **Submit hazard report**, **Save response update**, confirmation choices and **Close** remain reachable without scrolling to the end. Required fields still need completion before a form can be submitted. A confirmation's **Go back** returns to the form underneath. The feature tour follows the same layout: its explanation scrolls while the title and Back/Next controls remain visible.

## Administrator: authenticator and recovery codes

The starter administrator signs in with the email and initial password provided at deployment. Scan the private QR code with your authenticator or enter its setup key, then enter a fresh code. If the setup challenge expires, sign in again. Save the ten recovery codes privately outside the phone. Each code works once. Never share the setup key, QR code, password or recovery codes in a report or comment.

Later sign-ins need the six-digit authenticator code or a saved recovery code. Paste a complete code into the first cell or type the six digits; keyboard arrows move between cells. Choose **Use a recovery code** for a backup code. If a code was just used, wait for a fresh code. Expired setup needs a new sign-in and, if the operator window expired, fresh operator approval. **Settings → Account security & email** shows unused-code count and lets you replace codes after verification. Sensitive administrative changes may ask for your password/code again; your pending edit is retained. Cancelling verification does not save it.

If municipal email delivery is enabled, verify your local email from **Settings → Account security & email**. Enable **Report update emails** there if you want emails with the reference and status of your own reports; this is off by default. Private notes, original evidence, exact locations and reporter contact details are not emailed. Sample addresses cannot receive mail. **Forgot your password?** requests a link only for an eligible verified account. Links work once for 30 minutes. A password reset signs out other credentials and retains administrator MFA. Provider-only accounts use their provider's recovery process. If the phone and recovery codes are lost, contact approved municipal support for independently verified operator recovery. Do not create another administrator or bypass verification.

## Dashboard background, reading and saved login

Dashboard replaces the Overview/Operations navigation label. Administrators open Dynamic settings → Dashboard background to preview an approved JPG/PNG/WebP up to 1 MB and 1920 pixels per side, then confirm publication. Everyone sees the background on the dashboard; use an approved image without personal information or incident evidence. Discard preview cancels the draft; Remove background restores the default and archives the previous image privately. High contrast hides decoration on that device.

Reading & accessibility now uses a text-size icon and aligned label above the sidebar community card. Page entry fades/headings and count animations run unless system/app Reduce motion is enabled. Closing/reopening retains signed-in access on the device while cookies/app storage remain. Explicit Sign out revokes that device; password resets, suspension and other security changes can also revoke access. Restored administrators still verify identity for sensitive changes. The in-app guide and both printable manuals contain these instructions.

## Private reports, separate publication and hazard collections

Members use **My reports** for every undeleted submission across all eight statuses, including pending, accepted and rejected records. Clear status/search/category filters to see the full collection. **Dashboard**, **Hazard map** and nearby suggestions contain only incidents fact-checked and accepted by the municipality. The redundant community **Verified hazards** menu is removed; old report-list links open the hazard map. Administrators retain **Review reports**. Other members cannot see your unreviewed submissions. Public counters do not show the private queue.

Administrators open **Review reports**, inspect the original evidence and location, then complete **Fact-check incident** and confirm **Accept incident**. Internal verification notes are for authorized administrators. After acceptance, **View report** opens the public preview and resolution progress. Choose **Edit report** to update the municipal response. Use the arrows in **Private image authenticity review** to inspect each photo. Tap the map or move its pin to adjust the verified location. Choose **Create post** or **Edit post** from the report row to manage a separate news post, including for accepted closed reports.

Verified news shows the reviewed narrative, submitter credit, category, barangay, priority, incident time when known, reporting/verification dates, responsible office and reference number. The reporter controls display-name visibility and photo permission. The newsfeed and share page display eligible photos after the summary. The display name and incident time are publication snapshots. Contact information, full account identity, exact addresses, original evidence and internal review notes remain private. Feed and shared HTML use the same public fields.

In **My profile → Hazard achievement collection**, each of ten categories has milestones at 1, 5 and 15 accepted own reports. Progress is private; confirmation taps, pending/rejected/deleted/other-user reports do not contribute. Expand **Explore three milestones** to read creative earned/upcoming badges. Overall municipal reward definitions remain separate; no automatic payment is promised. Report from a safe distance.

## Sounds, nearby agencies and floating help

Administrators can tap **Enable sound alerts** or **Hide sound alert prompt** below the workspace header. Use **Settings → Hazard sound alerts** to show the prompt again, choose per-category chime, pulse or urgent patterns, set volume, test and mute. Prompt visibility is saved for this administrator on this device. A browser restart may need another enable tap. Old unread reports do not ring during initial synchronization. Sounds require an open app and browser/device audio permission; they are attention cues, not dispatch guarantees.

Urgent assistance requests are private reporter flags. Open the report from the bell, then **Contact agencies & responders**. Approved numbers and **Copy responder brief** remain available before factual/image checks. The brief includes reference/category/area and selected or verified incident coordinates; review it before sharing with an authorized agency. It excludes private photos, identity and notes. Nothing is automatically forwarded.

In Dynamic settings, add approved agency numbers with service/area/address and optional paired coordinates. Closest means straight-line distance to the saved agency location. No contacts are currently published in the localhost database; publish approved contacts before public use. Do not use fictional test numbers as real hotlines.

The bottom-right **Help tour** button launches the highlighted walkthrough above the phone dock. The searchable manual remains in Settings. The close button returns keyboard focus to the launcher. See [implementation and service readiness](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).


## Email setup and optional verified identity

1. Register with your name/email/password and accept the current terms/privacy notice.
2. Open the SMTP verification link, return to Settings and refresh verification status. Once email/policies are complete you can submit or confirm a report without an ID.
3. Optionally select one Philippine government ID in Settings to earn the blue profile check badge. Cover ID number, QR/barcode, signature, birth date and address; retain readable name/photo/issuer/type. Supply one redacted JPEG/PNG/WebP, read the separate consent and submit privately. Do not email an ID when collection is unavailable.
4. A municipal reviewer approves or requests resubmission. The image is deleted after review/withdrawal or seven-day expiry. Withdrawal or name change removes the badge, while reporting remains available. Email changes require fresh email verification.
5. View the badge beside your name in My profile. It records manual identity review, not incident truth or endorsement. Admins review optional submissions in **Settings → Government-ID review**. Another authorized administrator must review an administrator’s submission.

## Administrator account verification

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. Open **Users** in the workspace menu to see administrator accounts. Use **Create staff account** to set up an account with a private initial password. You can also authorize MFA setup or delete another administrator. To delete, confirm the action and provide your current password and an authenticator code if the app asks for fresh verification. Your own account cannot be deleted while you use it. Deletion removes sign-in access and retains municipal action history. InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Deleting another administrator in Users requires recent verification and retains municipal history. The last active administrator is protected. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

## News privacy and administration activity

In **Report a hazard** or **My reports → Community news sharing**, community members choose whether to share a display name and whether reviewed incident photos can appear in news. Both choices start off. Turning either choice off removes the name or photos from the app’s published copy.

Administrators open **Activity logs** from the workspace navigation. On phones, open **More** first. Filter by role, action, outcome, or Philippine date. The list includes completed account and report actions, access to private records, and analytics exports. Denied or rate-limited administrator actions appear in the Outcome column. Repeated sensitive list views and repeated blocked actions are recorded at most once per minute per administrator for the same action and outcome.

## Deleted workspace items

Deleting an achievement hides it from the catalog and member profiles. Deleting a news comment removes it from the conversation and its count. Removing a reaction updates the displayed totals. These actions keep their database records. Saving a hotline removal keeps the previous list in municipal history.

## Incident operations by role

- **Citizen**. Select the barangay where the incident actually happened, confirm the pin and send the report. Open **My reports** or the notification bell to follow the decision and response.
- **Barangay Official**. Open **Barangay reports** or select an alert from the bell. Use directions to locate the incident, visit when safe, choose what you found and select **Send field check**. The municipality receives your findings.
- **Municipal Admin (MDRRMO Operations)**. Open **Review reports**, read the barangay findings and check the incident photos and independent information. Verify using **Fact-check incident** or select **Rejected** in the municipal response form and give the reporter a reason. If the case is urgent and the field check is pending, give the internal reason for deciding early. Select **Assign responder** after verification and choose the person who should respond. Use **Users → Create staff account** to add a Municipal Admin, Barangay Official or Emergency Responder. Set one barangay for an official.
- **Emergency Responder**. Open **Assigned incidents** or select the assignment notification. Use directions to navigate to the verified location. Add a note and select **Mark as responding**, then **Mark as resolved** once the response is complete. Attach private resolution photos when safe and useful.

A report submission and its in-app alerts support coordination. Call the appropriate agency directly for immediate danger. Staff complete authenticator MFA and accept the current policies before working in the queues.


---

# 07 — Deployment, Android build and maintenance

## Prerequisites

Development: Node 22.12 or later compatible with the lockfile, npm, PHP 8.3+ with `gd` (WebP/FreeType), `fileinfo`, `mbstring`, `openssl`, XML/DOM/SimpleXML/XMLReader/XMLWriter, ZIP, PDO MySQL and PDO SQLite, Composer 2, and MySQL. Document exports use locked Dompdf, PHPWord and PhpSpreadsheet packages. Composer resolves development dependencies against PHP 8.3 so the code formatter can receive security fixes. The application still requires PHP 8.2+, and production installs without development dependencies (`composer install --no-dev`) remain compatible with that runtime. This workstation runs commands with PHP 8.5. Check development installs with `composer check-platform-reqs --lock`; check production hosts with `composer check-platform-reqs --no-dev --lock`. SQLite is required for default tests, not the production database. PHP upload limits must permit the accepted multipart request: `upload_max_filesize=2M`, `post_max_size=8M` are sufficient for three 1-MB photos.

Production target: **Hostinger Web/Cloud hosting**, one HTTPS origin, PHP/MySQL, compiled Vue assets and one hPanel scheduler cron with bounded push batches. Clients are **Android app + responsive web**. Node is needed only at build time. Follow [the concrete Web/Cloud guide](HOSTINGER_WEB_CLOUD.md), including the private Laravel/public_html split and relocated entry point. No hosting account is provisioned by this repository.

## Local setup

From the `MuniAlert` parent folder:

```sh
npm ci --prefix hazard-client
composer --working-dir=hazard-server install
```

Copy `hazard-server/.env.example` to `hazard-server/.env` and `hazard-client/.env.example` to `hazard-client/.env`. On PowerShell use `Copy-Item`; on Linux/macOS use `cp`. Generate the Laravel key:

```sh
php hazard-server/artisan key:generate
```

Create a new MySQL database named `municipal_hazards`, configure its credentials in `hazard-server/.env`, then:

```sh
php hazard-server/artisan migrate --seed
php hazard-server/artisan db:seed --force
```

Start both services from MuniAlert with `npm run dev` (`npm.cmd run dev` in PowerShell). It checks/reuses existing matching instances and verifies the client-to-API proxy before reporting success. The separate `composer run serve` and client `npm run dev` commands remain available. Use the PHP 8.5 PATH prefix for Composer in Git Bash. See [the startup repair](STARTUP_REPAIR_2026-11-04.md).

The administrator command prompts for the name and a hidden password; no shared password is seeded. Open `http://localhost:5173`. API: `http://localhost:8000/api/health`. Use one hostname consistently for browser session cookies. A separate terminal can run `php hazard-server/artisan queue:work --tries=3`; the default database queue is required for configured FCM delivery.

`http://localhost:5173/?demo=1` provides an explicitly fictional read-only preview without a backend database. The default map center is Basista, Pangasinan. Local boundaries are reference data and still require municipal review before operational use.

## Local database troubleshooting

`SQLSTATE[HY000] [1045] Access denied ... (using password: NO)` means the server was reached but rejected login without a password. Passing isolated automated tests does not configure credentials for the separately installed local MySQL server.

1. Stop the server and client terminals with Ctrl+C before restarting with changed configuration.
2. Edit `hazard-server/.env` locally using the credentials for the intended MySQL server. Do not send passwords through chat or commit them. Preserve the rest of the environment file; copying `.env.example` over it would erase saved settings.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=municipal_hazards
DB_USERNAME=root
DB_PASSWORD="replace-with-your-actual-local-password"
```

`root` and port `3306` are examples, not guaranteed settings. If multiple MySQL/MariaDB installations run on the machine, use the port and account belonging to the intended instance. Quote passwords containing spaces or `#` appropriately for dotenv. Keep the real password out of shell command arguments and documentation.

3. Run `php hazard-server/artisan config:clear` after editing. For an unknown-database error (1049), create `municipal_hazards` through your database administration client with `utf8mb4` character set. A permission error requires an account with access to this project's database; resetting the server or changing unrelated databases is unnecessary.
4. Run each command separately and stop if it fails:

```sh
php hazard-server/artisan migrate --seed
php hazard-server/artisan db:seed --force
```

Start both applications separately as shown above.

Use a **plain email address**, not `[admin@example.test](mailto:admin@example.test)`. The command validates the email before database access, then prompts privately for the administrator password. An existing `hazard-server/public/storage` link does not need to be recreated; the `storage:link` message saying it already exists is harmless when that link points to `hazard-server/storage/app/public`.

The Vite and PHP server startup messages only confirm that HTTP servers started. They do not prove database authentication or migrations succeeded. If the MySQL password is unknown, obtain it from the owner of that local installation or follow that installation's authorized account-recovery process before continuing.

InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Later administrators are created/deleted in Users > Administrator accounts, with recent authentication, no self-deletion, last-active-admin protection and retained municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

Before deployment, run `node scripts/php.mjs hazard-server/artisan hazard:security-check` against the intended production configuration. It is read-only, prints no configuration values, and must fail for the normal local HTTP/root-database/demo setup. It checks only the Phase 1 configuration baseline; complete [all remaining security phases](SECURITY_IMPLEMENTATION_PLAN.md), hosting/TLS checks and operational acceptance separately. Production requests additionally suppress debug details and force Secure/HttpOnly cookies. Verify HTTPS/trusted proxy behavior on the real hosting account rather than assuming these source guards configure the server.

## R2 configuration

Create a bucket and narrowly scoped credentials in the owning Cloudflare account. Configure:

```dotenv
HAZARD_EVIDENCE_DISK=r2
R2_ACCESS_KEY_ID=your-access-key
R2_SECRET_ACCESS_KEY=your-secret
R2_BUCKET=your-bucket
R2_ENDPOINT=https://your-account-id.r2.cloudflarestorage.com
R2_PUBLIC_URL=
```

Use a **private evidence bucket**: disable r2.dev and public/custom-domain access. Evidence is streamed only through the authenticated report/photo endpoint; `R2_PUBLIC_URL` is unused for private delivery. The endpoint is the S3 API origin and the SDK uses the R2-compatible `auto` region; see [Cloudflare's PHP S3 example](https://developers.cloudflare.com/r2/examples/aws/aws-sdk-php/). For local storage use `HAZARD_EVIDENCE_DISK=evidence`, rooted outside public storage. The old `HAZARD_PHOTO_DISK` setting no longer selects new-upload storage. The application rejects public or unsupported evidence disks.

Do not commit credentials or embed them in `VITE_*` variables. Confirm authenticated retrieval, unauthenticated denial, disabled public-bucket access, billing ownership, retention and cleanup before deployment. Inspect legacy local public evidence with `php hazard-server/artisan hazard:secure-evidence`; after backup use `--apply` to copy/verify/private-route the bytes and remove the public copies. The command can recover leftover public copies after interruption. Review R2 and previously cached public files separately. No fixed free-tier or pricing claim is assumed in this documentation.

## Firebase Cloud Messaging

1. Create/configure the municipality-owned Firebase project and enable the FCM API.
2. Place the service-account JSON outside `public/`, restrict file permissions, and set `FCM_PROJECT_ID` and the absolute `GOOGLE_APPLICATION_CREDENTIALS` path on the backend.
3. For web push, set all `VITE_FIREBASE_*` fields and the public VAPID key in the frontend environment, then rebuild. Serve over HTTPS (localhost is suitable for development).
4. For Android, register `ph.municipal.munialert` (or the deliberately changed application ID) in Firebase and place its `google-services.json` in `hazard-client/android/app/`. That file is ignored by Git.
5. Keep a queue worker running. Enable push from a signed-in client and change one of that citizen's report statuses using a separate administrator account.
6. Record real foreground/background delivery and token cleanup results. The in-app inbox is the fallback when push is unavailable.

The server requests a short-lived OAuth access token and uses [FCM HTTP v1](https://firebase.google.com/docs/cloud-messaging/send/v1-api). Per-device jobs are inserted into the same database transaction as the report update and private inbox row. The `report-push` database queue avoids the commit-to-enqueue gap; one failed device does not repeat all successful devices. Worker retries are still at least once: a crash after provider acceptance can repeat a push, whose data includes a stable `notification_id`. Monitor failed jobs and use reviewed `queue:retry` recovery. Native Android registration uses [Capacitor Push Notifications](https://capacitorjs.com/docs/apis/push-notifications). Native iOS/APNs conversion is outside this release.

## Map provider and boundaries

Set `VITE_MAP_STYLE_URL` to a compatible provider's style, and `VITE_BARANGAY_GEOJSON_URL` to an approved GeoJSON FeatureCollection. Publish the actual default center and zoom through the administrator's Content management screen; the map reads these from `/api/settings`. Configure provider domains/tokens and quotas before operational use.

The default OpenStreetMap tile endpoint is for small development use; preserve attribution and follow its [tile usage policy](https://operations.osmfoundation.org/policies/tiles/). The code does not bulk-download tiles or offer offline tile caching. A production municipality should approve an appropriate tile provider and capacity plan.

## Android project

See [Android phone testing](ANDROID_TESTING.md) for USB forwarding of the running website, persistent-login checks and the installed-app procedure. This workstation has no configured SDK/JDK or attached device.

The generated native project is in `hazard-client/android` and installs as **MuniAlert** (`ph.municipal.munialert`). Install Android Studio with its bundled JDK and SDK Platform 35, matching `hazard-client/android/variables.gradle`. Set `VITE_API_BASE_URL` in `hazard-client/.env` to a phone-reachable HTTPS Laravel origin. A phone cannot use the computer's `localhost`; the server must be reachable from the phone. Then:

```sh
npm run android:sync -w hazard-client
npm run android:open -w hazard-client
```

Connect an Android phone with USB debugging, select it in Android Studio and click **Run** to install the debug app. `npm run android:run -w hazard-client` is the command-line alternative once the SDK and device are ready. Android Studio can also build a debug APK for device validation and a signed APK/AAB for release. Keep signing material outside source control. GPS and notification permissions are declared; the camera plugin launches the system capture flow. Browser and native GPS implementations are in `services/mediaService.ts`; behavior should be checked against [Capacitor Geolocation](https://capacitorjs.com/docs/v7/apis/geolocation).

Syncing native assets is not evidence of a successful Gradle build or physical-device validation. The development environment used here does not have a configured Android SDK/JDK, so no signed artifact is claimed.

The client repository also includes a manual GitHub Actions workflow, **Build Android debug APK**, which accepts a public HTTPS API origin and uploads an installable debug APK artifact. It can be run after the private `hazard-client` repository is published. It has not yet executed remotely and does not replace phone testing or a signed release build.

## Alternative VPS deployment procedure (not the selected target)

1. Provision the approved domain, TLS certificate, Linux service account, MySQL database/user and PHP-FPM runtime.
2. Place an approved, tested release under a path such as `/var/www/munialert`. Do not expose the repository root through the web server.
3. Install backend production dependencies with `composer install --no-dev --prefer-dist --optimize-autoloader` inside `hazard-server`.
4. Install locked frontend dependencies using `npm ci`, then run `npm run build:web` to package same-origin assets inside `hazard-server/public/app`.
5. Configure `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, a unique `APP_KEY`, MySQL credentials, `SESSION_SECURE_COOKIE=true`, the exact frontend host in `SANCTUM_STATEFUL_DOMAINS`, and appropriate `FRONTEND_URLS`.
6. Restrict environment/service-account file permissions. Grant the PHP service account write access only to Laravel's `storage` and `bootstrap/cache` as required.
7. Back up before schema changes, then run `php artisan migrate --force --seed`, `php artisan storage:link` for local images, and `php artisan optimize`.
8. Adapt `deployment/nginx/munialert.conf.example`, serve only `hazard-server/public`, with compiled assets at `/app/` and dynamic requests through `index.php`, then validate Nginx configuration before reload.
9. Install/adapt the queue service example and add the scheduler cron. Restart workers after deploying new code.
10. Verify login/CSRF, upload/retrieval, admin authorization, notifications, HTTPS, failed-job handling and a restore rehearsal. Record acceptance before operational use.

The included Nginx example is an HTTP server block intended to sit behind configured TLS termination or be extended by the operator's certificate configuration. It is not a complete HTTPS deployment by itself.

## Worker and scheduler

For the selected Web/Cloud target, set `HAZARD_SCHEDULED_PUSH=true` and use the [single hPanel cron template](../deployment/hostinger/cron-command.example). `schedule:run` invokes the overlap-protected `hazard:work-push` command; no persistent worker is required. Follow the Web/Cloud guide for soft time limits, delayed push and failed-job monitoring. The systemd example and following persistent-worker commands apply only to the alternative VPS setup with scheduled push disabled.

```sh
php artisan queue:work report-push --sleep=3 --tries=3 --timeout=60
php artisan schedule:run
```

Run `schedule:run` every minute via cron, as shown in `deployment/scheduler.cron.example`. The registered daily jobs prune expired Sanctum tokens and stale push devices. Queue concepts and process supervision are described in [Laravel queues](https://laravel.com/docs/12.x/queues).

## Backup, recovery and upkeep

- Back up the MySQL database and photo objects together under authorized access. Keep `APP_KEY` and deployment credentials in the operator's secret-management/backup procedure.
- Use a restricted MySQL option file or secret-management tool for backup credentials rather than putting passwords in command arguments. Store dumps outside web roots and source control.
- Restore to an isolated environment first; run migrations/status checks, sample report/photo retrieval, role checks and notification checks, and record the restoration date and result.
- Keep worker logs, failed-job monitoring, storage usage, certificates and dependency updates under an assigned maintainer.
- Do not roll back a database migration containing real evidence without a reviewed backup/restore plan. Redeploy a compatible prior application release when appropriate.
- Complete all automated gates before pushing a maintenance update and update the capstone/change records when behavior changes.

## Optional Google/Facebook setup

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature.

## Basista map assets

The build includes `public/boundaries/` under the correct Vite base (`/app/` on the combined website and root on Android). Keep the GeoJSON files and `provenance.json` in the release. Clear/Dark basemaps use OpenFreeMap; Streets uses OpenStreetMap raster tiles. Preserve displayed attribution and validate real connectivity on the target hosting/device. Operators may set `VITE_BARANGAY_GEOJSON_URL`, `VITE_CITY_GEOJSON_URL` and `VITE_PROVINCE_GEOJSON_URL` to approved replacement FeatureCollections; use a `name` property for labels. Rebuild/synchronize Android after changing public configuration. The new camera migration replaces only the generic Manila center, retaining customized settings. See [the Basista map handover](BASISTA_MAP_2026-11-09.md).

## Phase 2 activation and Phase 3 operations

Review [the security operations guide](SECURITY_OPERATIONS_2026-11-10.md) before applying the additive security migration. Existing password-only administrator credentials are rejected; coordinate approved authenticator enrollment. Configure real security mail/scanner services and retain the single bounded hPanel scheduler path. `hazard:security-check --phase=2` reports readiness flags without secret values and is expected to fail until those prerequisites are met. Verify actual static CSP/HTTPS/private-storage behavior separately. Source gates and pinned workflow revisions do not establish deployed protection, remote GitHub checks, branch rules, alerts or backup restoration.

## Durable devices and Phase 3 local operational tools

Apply the three additive follow-up migrations without resets. `AUTH_PERSISTENT_LOGIN=true` is the new default for non-expiring native access; existing active mobile credentials are extended, expired ones stay invalid. Browser device proofs use encrypted HttpOnly cookies, current security versions and preserved MFA state. Keep the application key stable/secret and serve only Laravel public. Include private branding in the real backup scope. Review the security implications of persistent access on shared devices and retain explicit logout/security revocation.

Run `hazard:security-monitor` to collect aggregate JSON and a failure exit code. The existing scheduler updates its heartbeat. `SECURITY_MONITOR_ENABLED=true` writes aggregate warnings to the configured log; integrate approved private collection/alerts separately. `node scripts/security-backup-drill.mjs` rehearses synthetic localhost MySQL restore and archive authentication with guarded temporary targets; it is not a real application backup. `MYSQL_CLIENT_DIR` may select installed matching MySQL client tools; PHP remains workstation 8.5. See [the continuation](SECURITY_PHASE_3_DASHBOARD_2026-11-10.md).

## Fact-check/publication activation

Apply the additive fact-check/publication migration without resets. It adds nullable fields and does not certify or publish legacy records. Operators must review old accepted statuses/text explicitly; do not backfill factual attestation from status alone. Copy the full Laravel public root, including news-share.css and news-icon.png, in addition to packaged app assets. Serve `/news/{report}` through Laravel so unpublished/rejected/deleted posts cannot remain publicly accessible from a static export. Preserve no-store/private response handling and CSP, and test real social crawlers on the intended public HTTPS host. Existing external copies cannot be recalled by unpublishing. Approve municipal factual evidence/reward policy and review standards separately from code tests.

## Settings and separate Gmail delivery — 11 November 2026

InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Later administrators are created/deleted in Users > Administrator accounts, with recent authentication, no self-deletion, last-active-admin protection and retained municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

Gmail SMTP is the selected provider, matching PDEA's provider with separate MuniAlert credentials. Configure MAIL_ENABLED=true, MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_SCHEME=smtp, MAIL_REQUIRE_TLS=true, MAIL_USERNAME and MAIL_FROM_ADDRESS with the authorized sender, and MAIL_PASSWORD with its separate app password in the ignored server environment. Use SECURITY_RECOVERY_ENABLED=true and an exact public HTTPS SECURITY_FRONTEND_URL (no path/query/fragment). Local loopback HTTP is allowed only for local/testing. Keep the application key stable for encrypted delivery proofs. Run config:clear after local changes or rebuild the production config cache during deployment. Never put mail secrets in frontend variables or copy another project's app password.

Keep the existing single scheduler cron; hazard:work-security-mail runs bounded batches of up to three jobs/30seconds under an overlap lock. Do not run a competing persistent daemon on shared hosting. Enable email verification in Settings before testing optional Report update emails. Validate delivery only with an authorized recipient, including spam folders, failed-job handling and the actual public HTTPS link. Current local code tests use fake mail and do not establish Gmail delivery. Google requires 2-Step Verification for [app passwords](https://support.google.com/accounts/answer/185833). See [the feature/readiness record](SETTINGS_2FA_EMAIL_2026-11-11.md).

## Emergency workflow activation and local classifier

Apply the two additive assistance/image-review migrations without resets. Publish municipality-approved contacts in Content management; coordinates are optional but needed for closest sorting. No real numbers are seeded. Configure image inference only with a maintained evaluated classifier on the same trusted host. IMAGE_DETECTOR_ENABLED defaults false; numeric-loopback IMAGE_DETECTOR_URL and server-only optional IMAGE_DETECTOR_TOKEN never reach frontend settings. No third-party photo egress is permitted.

The existing single scheduler can run hazard:work-image-screening in bounded overlapping-safe batches when enabled. Verify actual hosting support for local inference; shared-hosting PHP alone does not supply a model/service. Leave automated screening off and use explicit human review if unavailable. Test actual browser/device sound, background/push delivery, agency contact accuracy, workload and municipal operating policy separately. See [configuration/limits](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).

## NGINX security gate ? 19 November 2026

The selected Hostinger Web/Cloud plan is provider-managed. Ask Hostinger to confirm
the web server, affected features and vendor security fixes for all five CVEs.
Do not try to install OS packages, add sudo privileges or require systemd on
shared hosting. The following checker applies only to the alternative Linux VPS
configuration when its operator has authorized shell access.

Before release, verify fixes for CVE-2026-123007, CVE-2026-123633, CVE-2026-123634,
CVE-2026-121810 and CVE-2026-113425. Upstream fixed releases are **1.30.7 stable**
and **1.31.9 mainline**: <https://nginx.org/en/security_advisories.html>.
Ubuntu still listed supported packages as vulnerable at review time; recheck
<https://ubuntu.com/security/CVE-2026-123007> and the other four vendor records.
An ordinary APT success or application dependency update is not proof of a fix.

For a standard Linux host with /usr/sbin/nginx and nginx.service, DevOps can run
the standalone read-only checker from a reviewed, operator-controlled copy of
this project's source, using PHP 8.2+ (no Composer install or .env is needed):

```sh
sudo /usr/bin/php deployment/nginx-security/check.php
```

Do not grant standing generic sudo PHP access to application-owned source. The
checker rejects an unverified package, invalid config, inactive master, stale
master/worker executable or inaccessible process evidence. It prints sanitized
JSON only after all checks pass. Never dump nginx -T into a public ticket or CI
log. Its --version option is an offline policy test and does not inspect a host.

If the package is unpatched, back up /etc/nginx outside include directories,
review the signed package origin and dynamic modules, install a vendor-confirmed
fixed package, run nginx -t, then restart nginx.service and rerun the checker.
A reload keeps the old master executable. Plan a brief service interruption and
retain a tested compatible configuration rollback; do not blindly downgrade to
the vulnerable binary. No package repository migration is authorized by this
example. Return sanitized package, restart, running-binary and HTTPS smoke-test
evidence before accepting production protection.

An older-version vendor backport requires a root-owned, non-writable-by-others
regular file at /etc/munialert/nginx-security.json. The operator must first
confirm all five fixes, then record package_version (exact dpkg-query nginx
version), binary_sha256 (exact /usr/sbin/nginx hash), and an advisories object
mapping each CVE above to its HTTPS Ubuntu, Debian, NGINX or F5 notice. This is
operator attestation, not automated interpretation of vendor notices. A package
or binary change invalidates it; HTTP/2 mitigation alone is insufficient.

If no fixed package is available, temporarily remove http2 from every exposed
listen directive and turn existing http2 on directives off where supported;
validate and restart to end old connections. Confirm h2 is not negotiated on
any exposed hostname/port, including direct origins. Inspect HTTP/3/QUIC,
variable upstream resolver use with SSI/mirror and mail proxy exposure
separately. This mitigates only the two HTTP/2 CVEs and does not pass the full
patch gate. See <https://cert.europa.eu/publications/security-advisories/2026-022/pdf>.

The supplied template keeps its existing protocol/routing configuration. Do not
add HTTP/2/QUIC until patch verification. Local checker tests are separate from
Linux host execution, deployment and workload acceptance.


## Reporter verification activation

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. Set a public privacy contact before collecting optional ID images, protect private storage/keys and run the existing hourly cleanup. InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Later administrators are created/deleted in Users > Administrator accounts, with recent authentication, no self-deletion, last-active-admin protection and retained municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter. Complete host mail/cron/scanner/backup and municipal acceptance separately.

## Local MuniAlert environment alignment

The server .env.example is the canonical local key list and layout. The private .env uses the same keys with the operator's own APP_KEY, MySQL and SMTP values. Keep APP_ENV=local, local HTTP origins and SESSION_SECURE_COOKIE=false until deployment. Retired provider/demo keys are removed. Production configuration is a separate deployment template; do not copy its production/debug/cookie settings over local development. The current MuniAlert Hostinger layout uses munialert/hazard-server beside public_html. Older archives and templates using another private directory are superseded.


---

# 08 — Capstone manuscript preparation guide

## Complete editable draft ? 24 November 2026

The five-chapter manuscript is now available as [editable Word](capstone/MUNIALERT-CAPSTONE.docx), [PDF](capstone/MUNIALERT-CAPSTONE.pdf), [HTML](capstone/MUNIALERT-CAPSTONE.html) and [Markdown](capstone/MANUSCRIPT.md). The seven numbered chapter/front-matter/reference files under `documentation/capstone/` are the editable sources. Run `npm run docs:capstone` after source changes; regeneration replaces generated files, so transfer Word-only edits into source first if they must be retained.

The draft includes Introduction, Related Literature and Systems, Methodology/Design, Implementation/Results, Conclusions/Recommendations, references and proposed evaluation forms. Academic identity fields remain editable as requested. It preserves the actual interview review's finding that no major telephone-reporting problem was identified. Chapter 4 distinguishes engineering evidence from unperformed municipal evaluation; Chapter 5 makes no invented field-effectiveness claims. Follow the institution's approved structure before submission.

This is an adaptable technical manuscript guide, not a fabricated completed study. Follow the institution's required chapter structure, citation style, approval process and formatting.

## Suggested front matter

- Title page: formal title, proponents, department/institution, adviser, municipality and academic year.
- Approval sheet and institutional declarations using approved templates.
- Acknowledgments, table of contents, list of figures, list of tables and abbreviations.
- Abstract containing the actual implemented scope and measured evaluation results only.

## Abstract draft

The Municipal Emergency and Public Hazard Reporting System with Photo and Location-Based Incident Tracking is a mobile-friendly application intended to support citizen hazard reporting and municipal response monitoring. Citizens submit a category, description, compressed photographs and a confirmed location captured through GPS or a manually selected map pin. The system preserves device GPS, reported accuracy, citizen-selected coordinates and administrator-verified coordinates separately. Municipal administrators review reports through a map-centered dashboard, compare location evidence, assign departments and response teams, and record status updates. The implementation uses Vue 3, TypeScript and Capacitor for the client, Laravel and Sanctum for the API, MySQL for persistence, MapLibre for mapping, and configurable Cloudflare R2 and Firebase integrations. Automated verification covers reporting, authorization, photo limits, location validation, duplicate confirmation and status transitions. **Insert actual evaluation method, participants, measured findings and supported conclusions after approved testing.**

## Chapter 1 — Introduction

Develop the municipal context and supported problem statement. Present the general/specific objectives, stakeholders, significance, scope, limitations and definitions. Use [Project overview](01-project-overview.md) as the implementation-aligned requirements baseline. Establish the local problem using evidence gathered with authorization; do not claim interview or survey findings that were not collected.

## Chapter 2 — Related literature and systems

Review peer-reviewed and primary sources about participatory reporting, geographic information quality, mobile usability and public-service response tracking. Distinguish scholarly literature from vendor documentation. Compare real existing systems using criteria such as reporting workflow, location evidence, verification, privacy, cost model and maintainability. Do not invent citations, deployment statistics or competitor features.

Useful primary implementation references, consulted 2026-10-02, include:

- [Laravel Sanctum](https://laravel.com/docs/12.x/sanctum): session and mobile authentication.
- [Laravel queues](https://laravel.com/docs/12.x/queues): background processing.
- [MapLibre API](https://maplibre.org/maplibre-gl-js/docs/API/): interactive mapping.
- [Capacitor Geolocation](https://capacitorjs.com/docs/apis/geolocation): device location APIs and permissions.
- [Capacitor Push Notifications](https://capacitorjs.com/docs/apis/push-notifications): native push integration.
- [Cloudflare R2 PHP example](https://developers.cloudflare.com/r2/examples/aws/aws-sdk-php/): S3-compatible storage access.
- [Firebase HTTP v1 messaging](https://firebase.google.com/docs/cloud-messaging/send/v1-api): server-to-device messaging.

Check the applicable documentation version against the lockfiles and preserve access dates in the school's required reference style.

## Chapter 3 — Methodology and design

Describe the development method actually followed, including requirements elicitation, phased implementation, review and validation. Include approved research design, participant selection, evaluation instruments, data handling and analysis procedures. No respondents have been surveyed by this development task.

Use the architecture, report sequence/state diagrams, database ERD/data dictionary, requirements and API contracts from Attachments 01–04. Explain why original GPS and selected coordinates are distinct and why a location discrepancy triggers review rather than rejection. Describe student-maintenance constraints without assuming permanent cloud free tiers.

## Chapter 4 — Implementation and results

Present screens and workflows tied to requirements. Identify the tested software version and runtime. Include actual automated results and defects corrected; report untested R2/FCM/device/deployment items separately. Add measured UAT, usability and performance results only after those activities occur. Synthetic demo screenshots demonstrate layout, not real incident response.

Suggested result tables: requirement acceptance, automated case results, defect/retest log, device/browser compatibility, measured completion times, participant feedback, and unresolved limitations. Explain the sampling and analysis method before computing summary scores.

## Chapter 5 — Conclusions and recommendations

Relate each conclusion to evidence for a stated objective. Separate implementation achievements from study outcomes. Document remaining requirements such as authoritative boundaries, cloud validation, real-device build testing, account recovery, municipal operating policy and field deployment. Recommend work according to recorded limitations rather than claiming all operational requirements are complete.

## Suggested appendix package

1. Requirements and traceability matrix.
2. Architecture diagram, sequence/state model, ERD and data dictionary.
3. API reference and source-structure description.
4. Citizen/admin user manual with sanitized screenshots.
5. Test plan, automated results, defect log and signed UAT record.
6. Deployment, environment, backup/restore and maintenance guide.
7. Approved evaluation instruments and participant information/consent materials.
8. Project phases, version history and release-gate evidence.

Never attach secrets, passwords, service-account JSON, real reporter GPS/identity, unapproved hazard images, database dumps or private system logs to a capstone submission.


---

# 09 — Security, privacy and operational decisions

This attachment describes implemented controls and open operational decisions. It does not assert legal compliance, certify the application, or establish a municipality's retention policy.

The user's pasted security guidance is mapped into [three implementation phases](SECURITY_IMPLEMENTATION_PLAN.md). See [Phase 1 evidence](SECURITY_PHASE_1_2026-11-09.md) and [local test accounts](TEST_ACCOUNTS.md). ASVS Level 2 is a proposed assessment target; no complete ASVS certification or production acceptance is claimed.

For false reports, follow [the operational review guide](FRAUD_PREVENTION.md): account/rate-limit/duplicate controls support human verification, while GPS and photo contents remain untrusted evidence. Verified-local-email recovery and operator suspension are implemented with separate service/policy acceptance. Phone verification and automatic fraud classification are not implemented. Public discovery requires explicit factual acceptance; published news additionally requires an administrator-reviewed post.

## Access matrix

| Information/action | Guest | Citizen | Report owner | Administrator |
| --- | --- | --- | --- | --- |
| Accepted approximate list/map; published reviewed summary | Accepted/published only | Accepted/published only | Accepted/published only | Accepted/published only |
| Other users pending/unreviewed submission metadata | No | No | Own report only | Yes |
| Internal fact-check method/notes/actor | No | No | No | Yes |
| Raw description, exact location and incident/resolution photos | No | No | Own report | Yes |
| Submit a report | No | Yes | Yes | No (current citizen-only workflow) |
| Confirm another active report | No | Yes | Yes, except own report | Yes, except own report |
| Original GPS and accuracy | No | No | Own report | Yes |
| Private account record (name/email) and full history | No | No | Own report | Yes |
| Reviewed display-name snapshot on a published news post | Published credit only | Published credit only | Published credit only | Published credit only |
| Modify status/verified pin/assignment | No | No | No | Yes |
| Private notification inbox | No | Own account | Own account | Own account |
| Administrator provisioning | No | No | No | Maintainer CLI process |

## Implemented controls

- Sanctum cookie sessions/CSRF and revocable persistent device proofs for web; hashed, revocable native tokens with persistent default and optional expiry policy.
- Registration validates allowed fields and cannot assign the admin role.
- API role/ownership checks apply independently of hidden/visible UI controls.
- Server-side field validation, coordinate ranges, location-source rules, file size/count/dimension checks and actual image decoding.
- Server WebP re-encoding strips original image metadata; images are stored under generated UUID keys.
- Three separate location records prevent administrators from overwriting original GPS evidence.
- Public JSON projection omits private device evidence and live reporter identity/contact fields. An administrator-reviewed display-name snapshot may accompany an explicitly published post; it can be withheld, and legacy names are not backfilled.
- Unique confirmations, foreign keys, transactional report/history/audit writes, and locked workflow updates.
- Authentication and report submission throttles; parameterized database queries.
- HTML templates escape report text; map markers use text content; CSV fields escape formula-leading characters.
- Secrets and private artifacts are ignored by Git; R2/Firebase secrets are backend-only. Firebase web application identifiers are public configuration, not service-account credentials.
- Dependency audits and tests are part of the required pre-push gate.
- Local/test account seeding is explicit, transactional, environment restricted and preserves existing accounts. It uses configurable test email and three distinct private passwords; no default password is committed.
- New credentials require at least 12 characters and at most 72 UTF-8 bytes for the current bcrypt driver. Login/current-password inputs enforce the same byte ceiling; malformed email arrays return validation errors.
- Laravel responses include `nosniff`, frame denial, referrer policy and permissions allowing same-origin camera/GPS while denying microphone use. API/authentication responses are private/no-store. HTTPS production responses include HSTS without subdomain/preload assumptions.
- Production requests disable debug exception details and force Secure/HttpOnly session cookies before session middleware. Local HTTP development remains supported. `hazard:security-check` checks stored Phase 1 production configuration without returning secret values; it does not validate TLS, private bucket access, firewall, MFA, CSP, backups or operational readiness.

## Important limitations

GPS is client-supplied evidence and can be inaccurate or spoofed; consistency flags are review aids, not proof. New reports select from the 13 user-approved Basista barangays and the API enforces the same allowlist. Coordinate bounds only prompt a reference-area warning; there is no legal polygon-based geofence. Raw evidence and descriptions are now private. A separately reviewed public summary or citizen comment can still disclose personal information if its author includes it; there is no automatic face detection or text anonymization.

Uploaded images are resized/compressed before receipt, so the stored SHA-256 value is not a forensic hash of the original camera image. Original full-resolution files and their EXIF metadata are not retained. A closed report is an application workflow state, not an immutable records archive.

Administrator MFA, recovery/local-email verification, CSP, a scanner adapter and security-event cleanup are now implemented in source. Real mail/scanner configuration and operational approval remain pending; a formal incident-retention/purge workflow is not implemented. Native mobile tokens are retained through Capacitor secure-storage 7.1.3 using Android Keystore-backed AES-GCM storage. Browser tokens/passwords are never placed in localStorage. Web sessions use HttpOnly session/remember cookies with CSRF protection. The default inactivity window is 90 days; logout and password changes still revoke access. Simulated bridge tests verify lifecycle, not physical Keystore security. Browser Google Fonts and map tile requests contact third-party providers; a municipality may self-host fonts or choose an approved map provider.

## Decisions required before operational deployment

1. Approve who can administer reports and how access is reviewed, revoked and recovered.
2. Approve the public fields/photos policy, user-facing notice, moderation process and process for correcting/removing sensitive uploads.
3. Define retention and deletion periods for reports, photos, notifications, logs, devices and backups.
4. Define backup encryption, access, off-site copies, restore testing and incident contacts.
5. Configure HTTPS, secure session cookies, production error handling and least-privilege service credentials.
6. Approve the emergency hotline and explain that reports do not replace emergency calls.
7. Review cloud and map providers, account ownership and operating budgets without assuming permanent free tiers.
8. Complete the institution's research approval, participant information and consent process before collecting evaluation data.

## Incident response outline

Record the time, affected component and observed behavior without copying secrets into tickets. Restrict the affected credential/account, preserve relevant logs under authorized access, determine affected records, restore service, and verify the fix using a reproduction test. Follow the municipality's approved notification and escalation procedures. Review the event and update this document and the task tracker.

## Community content and account changes

Confirmed-report news requires explicit publication of a separate admin-reviewed title/summary and always applies the public projection, including for a signed-in administrator. No original photo, raw title/description, exact address, precise GPS, injury observation or private workflow history is returned by that feed. Comments display the commenter's account name and body; authors and administrators may remove comments. Reaction uniqueness is enforced by a database constraint. Admin CMS and reward edits require an authenticated administrator; client navigation alone is not an authorization boundary.

Report deletion is a soft delete available only to the owner before verification. It removes the report from application listings and news, and records an audit entry. Database records and uploaded evidence remain subject to a municipal retention and removal policy; this feature is not a personal-data erasure workflow. New uploads default to a private evidence disk. Existing local public evidence must be inspected and secured using `hazard:secure-evidence --apply`; the command verifies copied bytes before updating the storage pointer and removing the old public copy. R2 must use a private bucket with public/custom-domain access disabled; application authorization cannot protect an independently public bucket. Historical external copies/cache entries require separate operator remediation. Do not publish a real cash/gift promise until the municipality approves and funds it; the application records descriptions only.

Profile password changes require the current password. Separate rate-limit prefixes prevent public browsing from exhausting authentication or mutation quotas.

## Social identities and sign-in attempts

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature.

## Phase 2 implementation and operational boundary — 10 November 2026

The [Phase 2 record](SECURITY_PHASE_2_2026-11-10.md) supersedes earlier not-implemented statements only for the source capabilities it identifies. Admin MFA covers password, browser-provider and native-provider paths before full credential issuance. Operator-approved enrollment prevents password-only bootstrap. Recent verification is credential-bound; version/status checks and operator changes revoke prior authority. Recovery uses distinct verified local email, generic responses, atomic expiring proofs, queued private mail and retained MFA. Secrets use encrypted casts; hashes and current-source scanning are not claims of zero risk.

The packaged web/native CSP is enforced and locally tested. Malware scanning is an implemented fail-closed adapter with private bounded quarantine, but real scanning is disabled/unaccepted until a maintained daemon is supplied. Security logs have bounded cleanup; incident/backup retention, real service delivery, hosting access, recovery/alerts, physical Android and municipal/workload approval remain open. See [activation and acceptance tasks](SECURITY_OPERATIONS_2026-11-10.md).

## Durable device and public-background boundary

Persistent browser device proofs are hashed in MySQL and encrypted in HttpOnly same-site cookies; restoration checks active status, credential version and administrator MFA state. Rebuilt sessions do not gain recent verification. Logout deletes the current registration; version changes revoke affected registrations/tokens. Active native credentials have no automatic expiry by default, as requested; explicit logout/security revocation remain required. Browser/OS storage retention is outside the application's guarantee.

Dashboard decoration is explicitly public approved content. Its API serves only the current opaque image ID after administrator/recent-verification upload, decoding/re-encoding and optional scanning. Original incident photos remain private and cannot be selected by a path/URL field. High contrast suppresses decoration locally. Operational monitoring exposes aggregates only; synthetic backup credentials/key/artifacts are temporary and excluded from publication. Real production backups, alert routing/contacts, staging authorization and municipal approval remain open.

## Explicit factual acceptance and public-post boundary

CommunityVisible requires accepted lifecycle status plus factual review; Published adds publication time and reviewed nonempty public text. One shared query/predicate boundary protects discovery, counters, nearby suggestions, news and share-page access. Nearby matching runs only in the verified resident reporting workflow, with coordinates in the POST body and no distance in the result. Public search excludes unpublished draft titles. Owner/admin private routes remain separate, and internal factual notes never enter reporter notifications/public resources. Role/session changes clear browser snapshots before replacement reads finish.

Verification and publication are locked, separately authorized actions with audit records and fresh administrative verification. Legacy data is not auto-certified. A human administrator can still make an incorrect decision; software enforces the record/permission boundary rather than establishing truth. Achievements derive only from the current account's accepted records, with no public leaderboard, no confirmation-based credit and no per-status double award. Rejection/removal changes current eligibility. Approved social pages contain only reviewed text and the application emblem, never original evidence. External publication/caching requires separate host/platform verification and cannot be recalled automatically.

## Account display preferences and optional email

Reading settings are private to the current account. The server ignores client ownership choices and requires a matching account-context guard before saving only allowlisted display fields. Guest preferences and signed-in caches use separate storage scopes; signing out restores the guest scope. Public resources never expose settings/email opt-in.

Authenticator 2FA uses six-digit TOTP from an app, not email sign-in codes. QR generation stays local; hashed recovery codes, replay prevention, enrollment approval, lockout and recent-action verification remain in force. Initial administrator seeding requires a reachable non-reserved email in production and never changes existing accounts.

Real mail requires enabled TLS SMTP with separate credentials and a deliverable sender. Reserved/sample recipient addresses are blocked. Report emails are off by default, require a locally verified recipient, contain only a reference/status/sign-in link and recheck eligibility at delivery. Private notes/photos/locations and credentials are excluded from ordinary queue payloads/logs. Security proofs remain encrypted and expire after30minutes. SMTP acknowledgement loss can cause an at-least-once retry; delivery is not guaranteed by the local fake-mail tests. See [readiness and limits](SETTINGS_2FA_EMAIL_2026-11-11.md).

## Emergency inbox and image-authenticity boundary

Active-admin report alerts contain no original title, identity, address, image or private note. Current-role inbox filtering and owner-scoped item-read prevent former-role/foreign-notification exposure. Report opening reauthorizes through the existing private endpoint; no caller-supplied redirect URL is followed. Stale identity replies cannot reopen another account's data.

User consent restricts private photos to MuniAlert. The detector adapter rejects public/DNS names and redirects, streams at most16KB of response, bounds image/time, and suppresses response bodies/credentials in failures. Queue payloads contain UUIDs only. Scores never establish factual authenticity or automatically accept/reject/publish. Admin human confirmation and corroboration are required for new incident evidence. Report/photo locks and version checks reject stale decisions; late automatic results cannot overwrite a manual choice. Public/reporter responses omit internal scores/notes. No actual external transfer, model accuracy or emergency dispatch is claimed.


## Administrator identity requirement

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. Private ID processing keeps its separate consent, public-contact prerequisite, stable user locks, no self-review, encrypted images, immediate decision/withdrawal deletion and seven-day expiry. Admin lifecycle actions require recent authentication, fixed-role/allowlisted input, duplicate-email protection and durable actor/target audit. Deleted admins retain history through soft deletion, with credentials revoked. InitialAccountSeeder is called by the normal DatabaseSeeder in local and production deployments. It provides a starter administrator identity (Municipal Administrator / admin@munialert.test) and requires a private INITIAL_ADMIN_PASSWORD; production also requires a real INITIAL_ADMIN_EMAIL. No shared password or demo residents are included. Set INITIAL_ADMIN_NAME/EMAIL/PASSWORD privately, run db:seed --force, and sign in with those credentials when ready. The starter administrator enrolls their own authenticator on first sign-in by default. The seeded local .test starter can use password-only sign-in when explicitly enabled in the local environment. Each sign-in challenge expires after a few minutes and can be started again until setup is complete. Reruns preserve existing accounts and never recreate a deleted starter admin. Later administrators are created/deleted in Users > Administrator accounts, with recent authentication, no self-deletion, last-active-admin protection and retained municipal history. A replacement administrator must enroll in MFA, accept the current policies and sign in before removing the starter.

## Incident operations access

Policy revision 2026-12-08-r4 lists the staff roles that handle incident data. New operations routes require an active staff account with MFA and current policy acceptance. Barangay staff are scoped to the selected barangay and responders to verified incidents assigned to their account. Private evidence follows the same scope as the report. Neither role receives reporter account contact fields, raw device GPS or internal municipal findings. Barangay staff see their field findings. Only Municipal Admin sees the early decision reason. Public response filters and reviewed publication remain in force. Reassignment revokes the former responder’s report and evidence access.


---

# 10 — Requirements traceability and acceptance

## Traceability matrix

| Requirement | Implementation entry points | Automated or manual evidence |
| --- | --- | --- |
| FR-01 Separation | `hazard-client/`, `hazard-server/`, root workspace scripts | Type check, production build, Laravel suite |
| FR-02 Authentication | `Api/AuthController`, `services/api`, `config/api` | Registration/token/role and persistent-session tests; browser signup, remembered reopen, cross-device password revocation and logout |
| FR-03 Photos | `ReportForm`, `mediaService`, `StoreReportRequest`, `PhotoStorage` | Photo count/size/content/dimension tests; browser compression/upload/retrieval |
| FR-04 GPS | `mediaService`, `ReportForm`, report schema | GPS completeness and adjusted-GPS feature tests; simulated browser GPS |
| FR-05 Manual/adjusted pin | `HazardMap`, `ReportForm`, `StoreReportRequest` | Manual submission, invalid-source test, browser adjustment |
| FR-06 Confirmation | `ReportForm`, `StoreReportRequest` | Unconfirmed location rejected; browser confirmation reset |
| FR-07 Admin evidence | `HazardResource`, `ReportDetail`, `Location` | Original coordinates preserved and discrepancy flag test; field validation pending |
| FR-08 Discovery | `useDashboard`, `DashboardView`, `ReportController` | Browser filters/export/mobile layout; live provider approval pending |
| FR-09 Duplicates | `ReportController::nearby`, `Location` | Recent/category/radius test |
| FR-10 Confirmations | `ReportController::confirm`, unique DB constraint | Idempotency and inactive-report rejection tests |
| FR-11 Workflow | `Workflow`, report updates, public progress and permission-gated map thumbnails | Municipal lifecycle, community projection, valid transitions and photo publication/revocation checks |
| FR-12 Audit/history | History/audit tables and controller transactions | Persistence and update counts in feature suite |
| FR-13 Notifications | Inbox routes, `SendReportPush`, `notificationService` | Inbox creation tested; actual FCM delivery pending credentials/device tests |
| FR-14 Android | Capacitor config/project/plugins/manifest | Asset/plugin sync; actual signed build and device tests pending |
| FR-15 Documentation/gate | `TASKS.md`, `MEMORY.md`, `AGENTS.md`, scripts, hook, CI | Documentation checker and full `npm run verify` |
| FR-16 Private evidence/publication | `HazardResource`, `EvidenceController`, `SecureEvidence`, `ReportDetail`, `EvidencePhotos` | `InterviewAlignmentTest`: public projection/search/news, cross-user and cross-report media access, no-store headers and legacy repair |
| FR-17 Incident observations | New migration, `StoreReportRequest`, `ReportForm`, `ReportDetail` | `InterviewAlignmentTest`: incident timezone, input limits, public-field protection; Android browser guidance |
| FR-18 Resolution evidence | `EvidenceController`, `ReportDetail`, typed photos | Count/status/ownership/upload cleanup tests and complete municipal browser lifecycle |
| FR-19 Period records | `AnalyticsController`, `IncidentAnalytics` | More-than-one-page totals, PHT boundaries, unknown-time fallback, weekly starts, rejected/deleted exclusion, phone CSV export |

## Municipal UAT scenarios

| Case | Role | Procedure | Expected acceptance |
| --- | --- | --- | --- |
| UAT-01 | Citizen | Create account and sign in on a phone | Can access reporting and own reports without admin privileges |
| UAT-02 | Citizen | Photograph a safe simulated hazard using GPS | Photo is compressed; accuracy shown; confirmation required; reference returned |
| UAT-03 | Citizen | Deny GPS and place a manual pin | Submission works after pin confirmation; source is manual; no invented GPS |
| UAT-04 | Citizen | Move a GPS-derived pin | Original GPS persists; source changes; reconfirmation required |
| UAT-05 | Citizen | Submit near a same-category active report | Duplicate suggestion appears; same-hazard confirmation is not duplicated |
| UAT-06 | Admin | Review large GPS-to-pin distance | Difference and accuracy visible; original evidence retained; no automatic rejection |
| UAT-07 | Admin | Verify, assign, respond, resolve and close | Only allowed transitions work; history and citizen inbox update |
| UAT-08 | Citizen | Open another user's private detail route | Access denied; public overview remains available |
| UAT-09 | Operator | Disable network during submission | Clear failure; no false success/ref number; controlled retry |
| UAT-10 | Operator | Validate real R2 and FCM | Photo retrieval and foreground/background push documented with timestamps |
| UAT-11 | Maintainer | Restore an isolated backup | Reports, photos, roles and configuration are consistent after recovery |
| UAT-12 | Maintainer | Run release verification before push | Every required check passes; failures block the push |

Use safe, labeled simulated hazards for evaluation. Do not create a real hazard or delay emergency reporting to conduct a test.

## Acceptance record — blank form

| Field | Value to be completed by evaluator |
| --- | --- |
| Project/version/commit | |
| Municipality/institution | |
| Evaluator and role | |
| Test date and location | |
| Device, OS and browser/app build | |
| Network and deployment environment | |
| UAT case / requirement IDs | |
| Expected result | |
| Actual observation | |
| Pass / fail / not executed | |
| Screenshot/log evidence reference | |
| Defect and severity | |
| Retest result/date | |
| Reviewer approval and remarks | |

## Study measurements — planning template

Before collecting results, define target users, authorized sample selection, approved consent/information procedures, tasks, measurement units, success criteria and analysis methods. Potential observations include task completion, input errors, time to a valid report, GPS-to-landmark consistency and clarity of status tracking. Choose an appropriate validated usability instrument with the adviser if required. Leave scores and respondent counts blank until collected; avoid retrofitting success thresholds after observing results.

## Release acceptance conditions

- The requested feature scope and known limitations are documented.
- `npm run verify` passes on the exact revision; optional live-integration/release-specific checks are completed before claiming those capabilities validated.
- No secrets, real evidence or private user information are included in source control or capstone attachments.
- Documentation and environment examples match code and migrations.
- The administrator, service owners, backup operator and support contacts are approved.
- Production publication occurs only after explicit authorization and recorded operational acceptance.

## FR-02 social sign-in extension

Google and Facebook authentication have been removed: provider/prepare/callback/exchange/link routes, frontend integration, native callback, Socialite and native App/Browser dependencies are retired. Email/password, MFA and email/saved-code recovery remain. Historical social tables/migrations are preserved without reset; they provide no sign-in route. Former provider-only accounts must establish a password using the existing verified-email or saved-code recovery process. Social sharing of reviewed news remains a separate feature. SocialAuthenticationTest and social-auth.spec.ts now verify removal and absence of automatic provider authentication.

## Identity, guidance and promotion extension

| Requirement | Implementation | Evidence |
| --- | --- | --- |
| FR-20 | Shared client identity, HTML title, modal/brand header, native display label, CSV filenames and capstone export builder; stable auth identifiers | Brand/title assertions in `guide.spec.ts`, persistent-session cookie check, summary CSV check, typecheck/build and Android asset sync |
| FR-21 | `UserGuide`, `FeatureTour`, static manual data and `?view=guide` navigation | Phone/desktop reflow, search/no-match recovery, citizen/admin instructions, complete tour/ESC, API-unavailable reading |
| FR-22 | Independent `promo-video/` Remotion authoring project | Studio preview, source checks, sampled frames, MP4 metadata/audio and recorded rendering result |
| FR-23 | `MapControls`, map preferences, boundary-layer service and persistent MapLibre instance | `maps.spec.ts`: actual rendered boundary change, fire/accident/empty filtering, synchronized expansion, retained markers/preferences, failed-style recovery and 320–1440px reflow |
| FR-24 | Barangay allowlist and server validation of incident pins during submission and nearby lookup | `BasistaScopeTest`, browser out-of-area GPS check and consistency check for the two bundled GeoJSON copies |

## FR-25 — Reading, feedback and motion extension

| Requirement | Implementation | Evidence and remaining acceptance |
| --- | --- | --- |
| FR-25 | Shared toast service/host; component action feedback; Reading & accessibility panel; relative typography; cancellable numbers and device/app reduced motion | `accessibility-feedback.spec.ts`, dialog/workflow/browser regressions and builds. Saved/reset preferences, blocked storage, 200% phone/desktop/landscape reflow, toast visibility/dismissal/timing and accurate counts are automated locally. Physical Android/TalkBack and older-user/low-vision trials remain open. |

See [the dated review](ACCESSIBILITY_FEEDBACK_2026-11-10.md). Local evidence is separate from deployment and municipal acceptance.

## FR-26 — Continued security phases

| Requirement | Implementation | Local evidence / remaining acceptance |
| --- | --- | --- |
| FR-26 | Shared MFA/full-credential boundary across password/web/native; approved enrollment; replay/expiry/attempt guards; recent verification; version/status enforcement; verified-local-email recovery; private queued mail; CSP; fail-closed scanner adapter; redacted events; static/secret CI checks | AccountSecurityTest, SocialAuthenticationTest, UploadSecurityTest, security-phase2 browser tests, isolated MySQL dual-process consumption, PHPStan/TypeScript, Gitleaks positive/negative fixtures and full gate. Real enrollment/recovery policy, mail/scanner/Hostinger, staging, backup, alerts, Android and municipal/workload acceptance remain pending. |

Detailed states: [implementation](SECURITY_PHASE_2_2026-11-10.md), [operations](SECURITY_OPERATIONS_2026-11-10.md), [evidence](evidence/security-phase-2-2026-11-10.json).

## FR-27 — Durable device access and dashboard appearance

| Requirement | Implementation | Evidence / remaining acceptance |
| --- | --- | --- |
| FR-27 | WebDeviceSessions/restore middleware; default persistent native credentials; per-device logout/version revocation; sanitized current-only background API and preview/publish/remove UI; aligned text-size shortcut; map-preserving entry motion; aggregate monitor and synthetic restore rehearsal | PersistentSessionTest, DashboardBackgroundTest, SecurityMonitorTest, dashboard-followup/sessions/native-session browser tests, negative archive/schema checks and synthetic MySQL drill. Exact final local counts are in [the continuation evidence](evidence/security-phase-3-dashboard-2026-11-10.json). Physical Android, real mail/scanner/alerts, hosting, production restore, remote CI/branch rules, authorized staging and municipal/workload acceptance remain pending. |

## FR-28 — Community privacy, factual review, news and category achievements

The user's navigation/news refinement removes the duplicated community list, preserves all eight own statuses, and adds reviewed submitter-name/time snapshots and incident metadata to preview/feed/share pages. CommunityReviewTest covers all-status ownership, snapshot derivation/escaping/withholding and withdrawal; browser checks cover legacy map redirects, rejected history and 200% news reflow. See [the refinement](COMMUNITY_NAVIGATION_NEWS_DETAILS_2026-11-10.md).

| Requirement | Implementation | Evidence / limits |
| --- | --- | --- |
| FR-28 | Shared accepted/published scopes; private own/admin views and admin statistics; explicit factual review and separate news-post controllers/forms; redacted server-rendered share page; ten category tracks at 1/5/15; client snapshot clearing on authority changes | CommunityReviewTest plus workflow/community/interview/push regressions; community-review browser cases for admin/member/owner sharing, category milestones/large text and pending-public-read privacy. See [the evidence](evidence/community-review-achievements-2026-11-10.json). Real incident truth, municipal review/reward policy, live social/host/device/workload acceptance remain separate. |

## FR-25/FR-26 Settings and email refinement — 11 November 2026

FR-25 now puts reading preferences and the guide in Settings and saves signed-in preferences per account, retaining separate device-local guest state. FR-26 retains authenticator TOTP and adds PDEA-style six-digit entry plus separately configured Gmail SMTP, verification/recovery and optional own-report status mail. AccountPreferencesMailTest covers ownership, invalid/stale writes, transaction rollback, private ID-only jobs, eligibility/opt-out/deletion and real-transport readiness; account-settings browser tests cover account switching, a fresh browser, Settings navigation and phone200% code entry. Existing enrollment/replay/recent-verification/browser security checks remain required. Real Gmail delivery, deployed HTTPS links, Android/TalkBack and municipal/workload acceptance remain separate. See [the feature/readiness record](SETTINGS_2FA_EMAIL_2026-11-11.md).

## FR-29/FR-30 emergency, attention and image-review extension

| Requirement | Implementation | Evidence / remaining acceptance |
| --- | --- | --- |
| FR-29 | EmergencyFirst/HotlineDirectory, owned actionable NotificationPanel, active-admin transactional alerts, scoped bounded Web Audio preferences, ResponderContacts and floating highlighted tour | EmergencyImageReviewTest, emergency-notifications browser cases, updated workflow/navigation suites. Approved real contacts, physical audio/push/call behavior, hosting/device/municipal/workload remain pending. |
| FR-30 | Optional numeric-loopback LocalImageDetector, bounded image-screening queue, private per-photo versioned results and explicit admin review gating factual acceptance | PHP fake-local responses test malformed/outage/late results/privacy/rollback; UI checks manual confirmation. No actual classifier is configured or calibrated; model evaluation and host capability remain open. |

See [dated implementation and limits](EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).

## FR-31 administrative statistics and header navigation

`IncidentStatistics`, `StatisticsExport`, `IncidentAnalytics`, `StatisticsChart` and `AccountMenu` implement category counts, daily/weekly/monthly/yearly charts, bounded administrator PDF/DOCX/XLSX exports and the requested account navigation. `StatisticsExportTest` verifies counts, dates, empty periods, authorization and document contents. `admin-statistics.spec.ts` exercises charts/downloads and keyboard account access; the notification preview test compares row/header height at normal/enlarged text. Hosting, native downloads, actual office-application rendering and municipal workload acceptance remain separate. See [implementation scope](ADMIN_STATISTICS_ACCOUNT_MENU_2026-11-12.md).


## FR-32 ? Verified reporter onboarding

| Requirement | Implementation | Evidence / limits |
| --- | --- | --- |
| FR-32 | AccountOnboarding, RequireVerifiedReporter, transactional signup mail/policy acceptance, private encrypted IdentityVerificationController, versioned policies, Settings panels and bounded identity cleanup; profile-name revocation and commit-time rechecks | ReporterVerificationTest, existing incident/privacy regressions and reporter-verification.spec.ts. Separate Gmail password/public privacy contact, operator policy/retention approval, live delivery and physical-device acceptance remain open. See [audit](REPORTER_VERIFICATION_AUDIT_2026-11-24.md). |


## FR-32 administrator extension and delivery artifacts

All four roles accept the current policies (2026-12-08-r4). Citizens verify email before reporting or confirming hazards. Staff enroll in authenticator MFA and can verify email to enable email recovery. One Philippine government ID is optional. Approval earns a blue verified identity badge on the profile; absent, pending, rejected, expired, withdrawn or name-changed ID status does not block reporting or administration. Identity review is independent of incident factual review. Self-approval remains prohibited; another authorized administrator reviews optional admin IDs, or an independently attested operator can perform that optional review. The badge disappears after withdrawal, changes to the applicant name or unmet role-specific account requirements. ReporterVerificationTest exercises reporting without an ID and badge approval/withdrawal/privacy; AdminIdentityTest exercises optional admin badges and the policy gate and administrator access with unverified email. The Hostinger template and capstone follow revision 3; older mandatory-ID packages are superseded.


## FR-33 — Administrator lifecycle

InitialAccountSeeder, AdminAccountController and AdminAccountsPanel implement private initial provisioning, idempotency, creation, bounded MFA setup and deletion. InitialAccountSeederTest/AdminAccountsTest and admin-accounts.spec.ts cover production seed configuration, no implicit promotion/verification, fresh authentication, self-deletion denial, credential revocation, retained audits and the Settings journey. Host-side seed/login/acceptance remain separate.

## Verified report, news and activity review

| Requirement | Implementation | Automated check |
| --- | --- | --- |
| Open verified reports in preview or explicitly enter edit mode | ReportDetail, NewsPostPreview, ImageReviewPanel and HazardMap | municipal-workflow.spec.ts |
| Open the news composer from the report row and honor the reporter’s permissions | ReportReviewActions, NewsPostComposer, ReportPublicationController and PublicIncidentPhoto | CommunityReviewTest, community-review.spec.ts |
| Inspect authorized activity records for both roles | RecordWorkspaceActivity, ActivityLogController and ActivityLogsPanel | ActivityLogTest, community-review.spec.ts |

| Requirement | Implementation | Verification |
| --- | --- | --- |
| FR-34 | Scoped report and media authorization, MFA-protected staff accounts, field checks, urgent decision audit and verified assignment | IncidentOperationsTest covers role boundaries, duplicate findings, private data, stale updates, urgent review and reassignment. municipal-workflow.spec.ts exercises municipal review and the phone handoff. |
