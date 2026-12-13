# Phased task tracker

## Automatic report tracking — 4 December 2026

- [x] Show View report and Create/Edit post on the administrator Dashboard and Report Review. Add Track to My reports and highlight requests for immediate assistance.
- [x] Refresh visible report lists, open reports, public progress and notifications without a page reload. Protect municipal response drafts from stale saves.
- [x] Pass 155 Laravel tests, PHP static analysis and the web build. Verify in Chromium that an open administrator dashboard picks up a new urgent report and that a mobile reporter sees verification and response updates without reloading. Document the refresh intervals and draft conflict behavior.

## Administrator activity and application security — 4 December 2026

- [x] Record sensitive administrator reads and completed, denied and rate-limited outcomes. Add an Outcome filter and a redacted blocked-action count to security monitoring.
- [x] Apply shared login and recovery quotas, administrator and media rate limits, and request body bounds. Review access checks, input validation, browser controls, uploads and secrets against OWASP guidance.
- [x] Apply the additive migration to local MySQL. Verify 154 Laravel tests, 13 Chromium scenarios, PHP formatting and static analysis, the production web build, generated documentation, dependency audits and the source secret scan.

## Workspace deletion retention — 4 December 2026

- [x] Retain deleted news comments, reactions, achievements and push registrations with boolean flags. Continue hiding them from public lists, counts, profiles and delivery work.
- [x] Archive prior dashboard backgrounds and changed hotline lists privately. Preserve report, news post and administrator deletion history. Clear revoked credentials and withdrawn identity files.
- [x] Apply the additive migration to local MySQL and verify active badge uniqueness with a temporary fixture table. Pass 150 Laravel tests, six focused Chromium tests, PHP formatting and static analysis, and generated documentation checks.

## News post soft deletion — 4 December 2026

- [x] Reproduce the post-removal 500 with a soft-deleted reporter account and handle the missing reporter in the API response.
- [x] Add the Delete post action and the boolean news_post_deleted flag. Preserve post data and verified-report progress while hiding deleted news from public URLs and search.
- [x] Apply the additive migration to the local MySQL database. Pass 149 Laravel tests, all four community review browser scenarios across focused runs, PHP formatting/static analysis, the web build and generated documentation checks.

## Four-role MuniAlert walkthrough

- [x] Add a 75-second Remotion how-to promotion with role graphics, interface callouts, and narration across the citizen, barangay, municipal, and responder handoffs.
- [x] Capture the interface through isolated Chromium scenarios with fictitious reports and accounts. Verify the capture and narration hashes in the publication gate.

## Four-role incident operations — 8 December 2026

- [x] Route citizen submissions to Municipal Admin and the selected barangay’s officials. Record on-site findings and support reasoned urgent municipal decisions.
- [x] Assign verified incidents to an individual responder, scope private access, and let responders update field progress from a phone.
- [x] Update policy access disclosures, staff onboarding, the user guide and capstone documents.
- [x] Exercise the municipal and phone field workflows in Chromium. Verify 31 focused backend tests against a fresh, isolated MySQL 8.0.44 instance.

## Verified report review, publication and activity logs — 3 December 2026

- [x] Open accepted reports in a read-only public preview and add an explicit edit action. Review one evidence photo at a time and use the compact map picker for verified locations.
- [x] Add a separate news composer in the report row actions. Respect reporter choices for names and reviewed images in the feed and share page.
- [x] Add administrator activity logs with role, action and Philippine date filters. Apply the additive migration to the configured local database.
- [x] Verified locally with 148 Laravel tests and 17 Chromium scenarios, including a focused rerun of the municipal workflow and reporter sharing checks. Production web build, PHP formatting and static analysis, and generated documentation checks passed.

- [x] Update Laravel 12.73.0 to 12.74.0 to address CVE-2026-142612, which the first pre-push dependency audit flagged.

## Image review spacing and administrator reauthentication — 3 December 2026

- [x] Restore padding inside photo review cards on desktop and mobile.
- [x] Require recent verification for administrator deletion in Users. Use the signed-in administrator session for routine reviews, settings and account management. Keep sign-in MFA and recovery-code protection.
- [x] Verified locally with 146 Laravel tests and 21 focused Chromium tests. A final desktop and phone image-review check passed after spacing and notes-field adjustments. Production web and Android asset builds completed.

## Verified report progress and community map photos — 3 December 2026

- [x] Surface the existing resolution stages in verified report details and give administrators a direct route to the response form. Publish only separately written community notes.
- [x] Preview authorized evidence on the map and provide a reduced public thumbnail after reporter permission and administrator review.
- [x] Keep the local Vue DevTools dock and inspector highlight accessible in the active native dialog.
- [x] Applied the additive migration to the configured local MySQL database and verified that report and user counts were preserved. All 146 Laravel tests and 12 focused Chromium tests passed. The live inspector passed source selection and stacked-dialog checks. Production build, Android asset sync, PHP checks and documentation verification passed locally.

## Category-specific reporting and incident verification — 3 December 2026

- [x] Show applicable incident details by category, mark missing required fields and enforce the 13-barangay boundary on new incident pins.
- [x] Allow authorized administrators to accept remaining incident photos and record the factual verification in one transaction. Make individual image notes optional and label decisions with check, cross and pending icons.
- [x] Verified locally with 144 Laravel tests and 16 focused Chromium tests. PHP formatting and static analysis, the production client build, Android asset sync and generated documentation checks passed. Municipal boundary acceptance and physical-device testing remain pending.

## Hostinger upload security and fresh collaborator setup — 2 December 2026

- [x] Require verified resident access for duplicate lookup, keep coordinates out of URLs, and omit distance from results.
- [x] Block unscanned production uploads and configure loopback or mutually authenticated TLS for scanner traffic.
- [x] Update both READMEs and document the local database switch, starter seeding and rollback.
- [x] Rehearse fresh MySQL setup and verify scanner transport against a synthetic mutual TLS gateway. Pass 141 backend tests and eight focused Chromium cases.
- [ ] Verify private scanner, evidence access and backup restoration on the approved Hostinger staging account.

## Local starter sign-in and account handoff — 2 December 2026

- [x] Scope password-only sign-in to the configured local starter and preserve MFA for replacement and production administrators.
- [x] Verify policy acceptance, password reauthentication, replacement enrollment, starter revocation and idempotent reseeding with isolated feature tests.
- [x] Initialize a fresh local MySQL schema, archive the previous runtime files and replace the private first-sign-in note.
- [x] Verify live browser sign-in, session restoration and sign-out while leaving first-time policy acceptance pending. Pass the 138 backend tests and 12 focused Chromium cases.

## GitHub verification and publishing — 1 December 2026

- [x] Use the locked Playwright release's bundled Chromium and operating system libraries in GitHub Actions.
- [x] Create and publish a working branch for each future set of GitHub changes.

## Verification resends and security emails — 1 December 2026

- [x] Keep verification links valid until their deadline or successful email verification and preserve newest-only password resets.
- [x] Refresh the HTML and plain-text security emails with the exact Philippine-time expiry. Confirm SMTP acceptance for the requested local administrator verification.
- [x] Simplify both email layouts and review the action and expiry at desktop and phone widths.

## Dynamic settings and achievement cards — 1 December 2026

- [x] Use the available workspace width in Settings and give Dynamic settings full-width content sections with responsive controls.
- [x] Add achievement cards with separate add, edit, and delete dialogs. Verify unique thresholds and preservation of intentional deletions across reseeding in SQLite and MySQL.

## Vue source inspector — 1 December 2026

- [x] Add Vue DevTools to the localhost-only `npm run dev:inspect` mode. Verify that clicking the iOS heading on the download page opens its source line in VS Code.

## Administrator workspace and local mail — 1 December 2026

- [x] Move administrator listing and creation from Settings to the administrator-only Users page.
- [x] Open administrator creation in the shared modal. Verify draft retention, validation feedback, and list refresh in Chromium.
- [x] Show the sound alert prompt below the workspace header. Keep its visibility preference separate from sound, and let administrators restore it in Settings.
- [x] Run the bounded security-mail worker with the local API launcher. Confirm that SMTP accepted the pending administrator verification email.

## Starter administrator first sign-in — 1 December 2026

- [x] Seed a private starter administrator once. Preserve existing accounts and credentials on subsequent seeds.
- [x] Let the starter administrator begin their own authenticator enrollment on first sign-in. Keep each setup challenge short-lived and consume the first-setup permission when enrollment succeeds.
- [x] Verify delayed sign-in, policy acceptance, administrator access without email verification, profile and password changes, and reseeding on an isolated database.

## Mobile installation and dialog dismissal — 1 December 2026

- [x] Rename the local checkout folder to `MuniAlert` and update the workspace and public storage junctions.
- [x] Prevent backdrop and Escape dismissal in shared dialogs and the feature tour.
- [x] Add public Android and iOS download options and home-screen installation instructions.
- [x] Pass 16 focused Chromium tests and verify that the manifest and icons load from the development and packaged web builds.
- [ ] Verify signed native releases, a phone-reachable HTTPS backend, and physical-device installation before publishing their links.

## Administrator email verification — 1 December 2026

- [x] Require current policy acceptance and authenticator MFA for administrator access. Keep administrator email verification optional for recovery.
- [x] Require a locally verified email and current policies for community reporting and confirmations.
- [x] Exercise administration and optional administrator ID review with an unverified email in the Laravel and Chromium test paths.

## Unified identity and local environment ? 24 November 2026

- [x] Use MuniAlert throughout current app labels, policies, source/package names, deployment templates and documentation; preserve historical evidence and required storage migration aliases.
- [x] Align private local .env and sample keys/layout, preserve configured encryption/database/SMTP values and local settings, remove retired keys, protect rollback copy and clear configuration cache.
- [x] Update the unreleased Android ID/source path and MuniAlert storage names, preserving old-key migration and logout/revocation behavior.
- [x] Refresh document exports/screenshots, validate local environment/native flows and produce a superseding MuniAlert deployment candidate (187 manifest hashes checked). Backend 133/1,273 and all six continuation checks pass; both full-run browser timing failures are corrected and included in 17 passing focused retests, with two responsive checks passing separately.
- [ ] Before a future authorized push, rerun the complete exact-state gate; the two preceding full browser runs each recorded 93/94 and are not complete passes. Hostinger/device/municipal acceptance remains separate.

## Optional identity and administrator management — revision 3

- [x] Remove old demo accounts/CSV/seeder and Google/Facebook sign-in routes/UI/native integrations; preserve email/password, recovery, MFA and news sharing.
- [x] Seed the privately configured starter admin through normal deployment db:seed; preserve existing/deleted accounts and provide Settings creation/deletion/MFA setup with access revocation and audit/history safeguards.
- [x] Make one-ID review optional for both roles and display a blue verified identity profile badge; retain required email/policies, admin MFA, consent/privacy/deletion and no self-approval.
- [x] Apply additive admin-lifecycle migration and remove five known demos (three current samples and two legacy residents), preserving the other two accounts and report counts.
- [x] Pass the fresh 21-check gate: 133 backend tests / 1,273 assertions and all 93 browser cases; separate MySQL 25 tests / 247 assertions. Refresh and validate capstone exports and prepare the superseding Hostinger candidate.
- [ ] Owner configures production starter credentials, real host/domain/SMTP/cron/scanner/privacy/backup and municipal/device acceptance.

Earlier sections preserve historical evidence. Revision 3 supersedes their mandatory-ID, demo and provider-sign-in instructions.

## Both-role identity, Hostinger candidate and editable capstone ? 24 November 2026

- [x] Require one government ID, email and current policy acceptance for administrators as well as community members; retain MFA, limit incomplete admins to own setup and prevent self-approval.
- [x] Add independent operator-in-person first-admin review, deletion/provenance and role-change/withdrawal checks; apply only additive review-method migration, preserving seven accounts/zero reports.
- [x] Confirm local SMTP credentials are now present/configuration-ready without displaying values or sending real email.
- [x] Prepare allowlisted Hostinger packaging, production environment template and owner checklist; preserve undecided tier/domain/public privacy contact.
- [x] Write/export editable five-chapter college capstone with references, proposed evaluation, honest results and editable academic details.
- [x] Pass all 21 release-preparation checks after the Laravel 12.73.0 advisory patch: 148 backend tests / 1,438 assertions and 98 browser cases; separate post-patch MySQL run passes 27 tests / 291 assertions. Refresh/check result documentation and artifacts afterward. No deployment/push is authorized by preparation.
- [ ] Owner selects actual hosting tier/domain, public privacy contact, service/retention/reviewer decisions, independent real admin verification and host-side delivery/backup/UAT acceptance.

## Reporter verification and feature audit ? 24 November 2026

- [x] Audit current features/mobile readiness and preserve existing unfinished external-service/operational acceptance items.
- [x] Automatically queue SMTP verification at signup; require current policy acceptance and verified email plus approved government ID for citizen reports/confirmations.
- [x] Add private encrypted one-ID submission, consent, admin review, rejection/resubmission, withdrawal, name-change revocation and seven-day cleanup.
- [x] Add accessible signup policy disclosures, citizen verification Settings and admin review queue; document schema/API/manual/activation.
- [x] Apply the additive local migration, preserving seven users and zero reports/photos.
- [x] Pass 143 isolated backend tests / 1,377 assertions, MySQL onboarding/security regressions, the final 22-case browser rerun plus 15 form/phone checks after the consent-text correction, builds/type checking, PHPStan, formatting, documentation and source-secret checks. Keep initial broad-run failures and final retests explicit in the audit.
- [x] Supply separate MuniAlert Gmail credentials privately; workstation SMTP authentication-only check passes without sending email.
- [ ] Supply an operator-approved public privacy contact; approve operational record/backup retention and policy wording.
- [ ] Verify real SMTP/cron delivery, deploy only when authorized, and build/sign/test Android on physical devices.

See [audit and implementation evidence](documentation/REPORTER_VERIFICATION_AUDIT_2026-11-24.md). No complete-release, deployment or physical-device claim is made.

## NGINX deployment prerequisite — 19 November 2026

- [x] Add an independent read-only checker for the alternative VPS and document all five nginx2root CVEs, exact vendor backports, restart and running-binary verification.
- [x] Verify 26 local checker policy/syntax/unsupported-host cases; keep the selected provider-managed Hostinger Web/Cloud architecture.
- [ ] Obtain provider patch confirmation for managed hosting, or run the checker and patch/verify the real VPS before activation. No host patch or production acceptance is claimed.

## Ready sample accounts and compact Dashboard — 16 November 2026

- [x] Provide three new CSV demo identities with one shared documented password, automatically created by local seeding without terminal password setup.
- [x] Preserve existing accounts, transactional validation, hashed passwords, deployment exclusions and administrator authenticator enrollment; update fixtures, setup guides and production configuration checks.
- [x] Seed/verify three sample accounts on the local database while preserving all four previous accounts unchanged.
- [x] Move municipality/workspace information into a personalized Philippine-time Dashboard greeting; keep the live clock in the shared header across breakpoints.
- [x] Replace repeated page/metric/map/report explanations with shared hover/focus/tap info tooltips and review desktop/320-pixel enlarged-text output.
- [x] Pass 134 isolated backend tests / 1260 assertions, static analysis, builds, Android sync and source-secret scanning; rerun all initial browser failures with the final 32-case targeted group.
- [ ] Production deployment, physical Android acceptance and a future exact-state publication gate remain separate.

## Persistent connection banner — 16 November 2026

- [x] Replace the header indicator with a top banner that persists during outages, animates entry/exit and shows Connected for three seconds after recovery.
- [x] Distinguish browser-reported internet loss, unreachable server, HTTP service failure and request timeout; preserve backend field validation and unsent input.
- [x] Add bounded health checks, offline/online recovery, server retry, demo isolation, reduced motion and mobile sticky-header offsets.
- [x] Pass 40 distinct focused isolated Chromium cases across regression/final runs covering the banner, dashboard resilience, native sessions, social sign-in, headers, reading/feedback, manual and emergency notifications; inspect desktop and 320-pixel/200% screenshots.
- [x] Pass final production build/type checking, documentation generation/consistency and Capacitor Android asset sync.
- [ ] Hosting and physical Android verification remain separate; this change is not a deployment or GitHub publication.

## Admin statistical charts, exports and account menu — 12 November 2026

- [x] Share category trend/totals charts across admin Dashboard and Incident summary with Philippine day/month/year grouping, explicit date basis and zero-filled periods.
- [x] Export the selected statistics/chart as genuine PDF, Word DOCX and Excel XLSX files using administrator-authorized server generation.
- [x] Move profile/settings/logout to an accessible header account dropdown; move guest sign-in to the header and remove sidebar account controls/settings navigation.
- [x] Match compact notification rows to the notification-dialog header height while retaining truncation, full-content navigation and enlarged-text access.
- [x] Add count/export/authorization/menu/phone regression coverage and refresh implementation records and manuals. Focused browser/feature checks pass; publication remains guarded by the mandatory exact-state nineteen-check hook.

See [implementation and limits](documentation/ADMIN_STATISTICS_ACCOUNT_MENU_2026-11-12.md). Real hosting, physical Android downloads and manual Microsoft Office acceptance remain separate.

## Reusable interface, routing, seed data and recovery — 12 November 2026

- [x] Centralize modal padding/optional action footers, shared native form controls/table and server validation; keep feedback floating inside the active dialog's accessible layer.
- [x] Bound notification previews and preserve destination navigation; isolate achievement-card expansion; hide inactive social sign-in; keep report coordinates behind map controls.
- [x] Add administrator-managed departments/category routing using the established management-page pattern; apply only the local additive flag migration with existing rows preserved.
- [x] Move reference/sample seeding data to validated CSV files and provide one configured seed command without publishing credentials or overwriting existing accounts/customizations.
- [x] Provide reviewed share text and public link previews, respecting each platform's supported composer behavior and localhost limits.
- [x] Add saved-code password recovery alongside the existing email-link flow with one-time redemption, throttling and session revocation.
- [x] Add reusable lessons to canonical PROJECTS skills; update project rules, documentation and manuals; focused backend/browser/security/data checks pass.

Publication must pass the full nineteen-check gate on the exact committed state. See [implementation and limits](documentation/REUSABLE_WORKFLOWS_2026-11-12.md). Real email/social delivery, physical Safari/Android and hosting acceptance remain separate configuration/verification work.

## Collaborator MySQL setup clarification — 12 November 2026

- [x] Explain the reported Workbench Access denied branch, local MySQL versus application passwords, saved-password behavior and authorized recovery.
- [x] Document server/host/port checks, a schema-scoped local database user, matching private Laravel configuration and a read-only connection checkpoint before migrations.
- [x] Link the canonical checklist from both READMEs/team setup and identify example password placeholders without distributing credentials.
- [ ] Collaborator confirms successful Workbench Test Connection and Laravel database access on their own PC; no remote credentials or local database resets are part of this documentation change.

## GitHub enlarged-text layout repair — 12 November 2026

- [x] Reproduce both Ubuntu CI failures locally with the Arial/sans-serif fallback: the guide heading causes horizontal overflow and the Updates label exceeds its equal-width dock button at 200% text size.
- [x] Wrap guide content and size dock buttons by their labels, retaining at least 44-pixel touch targets and the existing floating-guide clearance.
- [x] Extend both existing regressions to platform/fallback fonts and 320/375-pixel widths, preserving overflow, label-fit, landscape-form and tour-focus assertions.

The exact-state nineteen-check gate and subsequent GitHub run remain the publication evidence; see [testing notes](documentation/05-testing-and-validation.md). The failing workflow verifies the workspace and does not deploy the application.

## Emergency-first reports, actionable notifications and image review — 11 November 2026

- [x] Replace notification sidebar/page with a bell/mobile dialog, owned single read and authorized destination/report opening.
- [x] Ask about immediate assistance first; searchable approved hotlines, optional closest sorting and no-call online submission; preserve private assistance flag.
- [x] Insert safe active-admin alerts atomically; add per-hazard sound patterns/volume/test/mute, initial-inbox baseline and bounded account-scoped state.
- [x] Add manual responder contact/minimal copy brief and a bottom-right highlighted guide above the dock with focus restoration.
- [x] Keep photos on MuniAlert; add bounded numeric-loopback detector adapter/jobs and explicit private admin image-review gating, with stale-result protection.
- [x] Apply only additive local migrations preserving four accounts/zero reports; intermediate SQLite/MySQL checks pass.
- [x] Complete the nineteen-check gate, refreshed manual/technical exports, final review and redacted evidence.
- [x] Restore Lenovo ownership across 75 scopes, preserve all 42 sampled access permissions and complete post-record documentation/secret checks.
- [ ] Publish approved agency contacts/coordinates, configure/evaluate a maintained local classifier on supported hosting, and validate real devices/audio/municipal/workload operation.

See [implementation/readiness](documentation/EMERGENCY_NOTIFICATIONS_IMAGE_REVIEW_2026-11-11.md).

## Settings, per-account reading and PDEA-style 2FA/email — 11 November 2026

- [x] Move reading and user guide into Settings; remove their header/sidebar shortcuts and the community callout.
- [x] Persist allowlisted reading customizations per account, with separate guest/cache scopes, autosave/retry and stale-account request guards.
- [x] Change demo admin defaults to a sample .test address and sample display name; preserve existing personal accounts.
- [x] Add accessible six-digit authenticator entry with paste, keyboard navigation and separate recovery mode; retain security controls.
- [x] Prepare separate Gmail SMTP configuration, HTML/plaintext verification/recovery and opt-in verified own-report status mail through bounded transactional queues.
- [x] Apply only the additive preference migration on localhost, preserving four accounts/zero reports; copy no PDEA credentials and send no real mail.
- [x] Complete all nineteen local checks, refreshed manual/technical exports and redacted evidence.
- [x] Restore Lenovo ownership across 64 scopes with all 32 sampled access permissions preserved; complete post-record documentation/secret checks.
- [ ] Add a separate Gmail app password directly to MuniAlert's ignored server environment and validate authorized real delivery/public HTTPS links; deployment/device/municipal acceptance remain open.

See [implementation/readiness](documentation/SETTINGS_2FA_EMAIL_2026-11-11.md).

## Single validation toasts, password visibility and schema audit — 11 November 2026

- [x] Remove duplicate inline validation, suppress native bubbles, retain validation rules and persistent accessible toast/field focus.
- [x] Add eight independent show/hide password controls, masked defaults, preserved values/autocomplete and no submit/visibility persistence.
- [x] Inspect configured/reached MySQL schema and identify separate tests/archived collaborator copy using read-only counts/metadata.
- [x] Focused UI checks pass after correcting the capture-event timing probe; keep MFA/location/session assertions against the new single-toast presentation.
- [x] Record the 19-check gate (110 backend tests / 994 assertions; 72 browser tests), then 11 passing focused checks and refreshed builds/sync after final large-text spacing correction. Regenerate manuals/evidence and restore Lenovo ownership across 52 scopes with all 23 sampled access-control lists preserved.

See [the refinement](documentation/TOAST_PASSWORD_SCHEMAS_2026-11-11.md). No database deletion or deployment is included.

## Community navigation and reviewed news detail — 10 November 2026

- [x] Remove redundant community Verified hazards navigation, redirect legacy links to the map and preserve administrator report review.
- [x] Verify all eight own submission statuses and rejection history; clarify My reports and reset incoming filters.
- [x] Add reviewed feed/share incident details and actual display-name/time snapshots, with anonymous publication option and protected contacts/evidence.
- [x] Apply additive snapshot migration locally without backfilling old posts or changing account/report counts.
- [x] Focused SQLite/MySQL and browser checks pass, including all statuses, snapshot/escaping/privacy, old links and 200% phone reflow.
- [x] Record all 19 release checks: 110 backend tests / 994 assertions, 69 browser tests and zero dependency findings. Refresh manuals/evidence and restore Lenovo ownership across 49 scoped paths, preserving all 19 sampled access-control lists.

See [the refinement](documentation/COMMUNITY_NAVIGATION_NEWS_DETAILS_2026-11-10.md). Municipal attribution policy, real hosting/social-platform/device/workload acceptance and deployment remain separate.

## Community privacy, factual review, news and hazard achievements — 10 November 2026

- [x] Restrict public list/map/stat/search/nearby/confirmation to fact-checked accepted records; keep own submissions and full admin queue private.
- [x] Record explicit administrator factual attestation, method, private notes, actor/time and verified location with transactional audit/inbox updates.
- [x] Separate reviewed news publication/edit/unpublish from response updates; add protected public share pages and Facebook/X/WhatsApp/native/copy sharing controls.
- [x] Add ten private category tracks with creative 1/5/15 milestones, accessible progress and current accepted-own-report counts without duplicate status/publication credit.
- [x] Clear cached report/stat/selection data on sign-out, expiry and identity changes before public replacement reads.
- [x] Apply the additive localhost migration with unchanged application account/report counts and no automatic legacy acceptance/publication.
- [x] Focused backend/MySQL and real admin/member/browser flows pass, including private notes, publication gating, sharing, category progress, 200% phone reflow and delayed-read cache privacy.
- [x] Record all 19 gate checks: 108 backend tests / 928 assertions, 68 browser tests and zero dependency findings. Regenerate manuals/evidence and restore Lenovo ownership across 62 scoped paths, preserving all 16 sampled access-control lists.
- [ ] Obtain real municipal factual/reward-policy, public-host/social-platform, physical-device and workload acceptance. No push/deployment is included.

See [the continuation](documentation/COMMUNITY_REVIEW_ACHIEVEMENTS_2026-11-10.md).

## Text-size slider and rolling dashboard digits — 10 November 2026

- [x] Replace text-size presets with a native 100–200% slider, percentage readout, 5% minus/plus steps, keyboard access and stable preview/release behavior.
- [x] Preserve saved legacy sizes and support intermediate 5% sizes, including responsive large-text layouts from 150% upward.
- [x] Add lottery-style dashboard digit reels with staggered settling, grouped/zero-padded exact values, immediate screen-reader values and system/app reduced-motion cancellation.
- [x] Focused browser checks passed, including range interaction/persistence, phone reflow, rolling grouped counts and reduced motion; type checking and web production build passed.
- [x] Browser regression passed 65 tests; final percentage-badge polish passed all eight focused checks. Production/native/web builds, type checking, Android asset sync and updated manuals passed. Affected project ownership is restored to Lenovo with permissions preserved.

See [the follow-up](documentation/SLIDER_ROLLING_NUMBERS_2026-11-10.md). This UI continuation does not establish a fresh full backend/security gate or external-service/device acceptance.

## Phase 3, saved login and dashboard follow-up — 10 November 2026

- [x] Preserve login after browser/Android closure using revocable device credentials; retain administrator MFA and recent-action checks, per-device logout and security-change revocation.
- [x] Apply the three additive localhost migrations; keep account/report counts, roles and passwords intact and never revive expired credentials.
- [x] Align the reading shortcut above the community card and replace its icon with a consistent text-size icon in sidebar/header.
- [x] Rename overview navigation to Dashboard and implement approved admin background preview/publish/discard/remove with sanitized bounded uploads and readable/high-contrast presentation.
- [x] Animate initial/navigation entry while preserving the map and respecting system/app Reduce motion.
- [x] Add aggregate operational monitoring/cron heartbeat and guarded encrypted synthetic MySQL dump/restore rehearsal; test tamper/schema safeguards.
- [x] Focused MySQL checks: 22 tests / 171 assertions; initial browser checks: six passed. Synthetic encrypted restore/hash/tamper checks passed without application data.
- [x] Final 19-check gate passed: 103 backend tests / 825 assertions, 63 browser tests, five launcher tests, static/secret checks and zero dependency findings. Separate MySQL browser suite: 14 tests including two-process MFA race. Manuals/technical PDF refreshed; affected files restored to Lenovo ownership with permissions preserved.
- [ ] Complete external GitHub/staging/hosting/mail/scanner/alert/production restore/device/municipal acceptance; no push/deployment is included.

See [the continuation](documentation/SECURITY_PHASE_3_DASHBOARD_2026-11-10.md).

## Continued security phases — 10 November 2026

- [x] Phase 2 source: operator-approved MFA enrollment, shared password/social/native verification boundary, one-use codes, attempt/expiry/version guards and current-account checks.
- [x] Phase 2 source: device/session recent verification, operator suspension/role/recovery controls and last-active-admin protection.
- [x] Phase 2 source: distinct verified-local-email recovery, generic single-use reset, ID-only transactional mail queue and bounded scheduled worker.
- [x] Phase 2 source: production CSP/meta/static headers, fail-closed scanner adapter, private bounded quarantine and redacted security events/cleanup.
- [x] Phase 3 source: maintained PHP static analysis, strict TypeScript, checksum-pinned redacted Gitleaks with negative fixtures, and full Action revision pins.
- [x] Focused local checks: MySQL feature security suite and dual-PHP-process MFA consumption; complete browser regression passed during implementation.
- [x] Final expanded gate: all 18 checks passed, including 98 backend tests / 786 assertions, 58 browser tests, five launcher tests, static/secret analysis and zero dependency findings. Focused isolated MySQL: 37 feature tests / 339 assertions and seven browser security checks with a dual-process MFA race.
- [x] Apply the additive security migration to localhost MySQL without changing account/report counts; restore Lenovo ownership of affected paths while preserving permissions.
- [ ] Obtain real enrollment/recovery approval; configure/validate mail, scanner, hosting/CI branch rules, staging scan, backup restore, alerts, physical Android and municipal/workload acceptance.

See [implementation](documentation/SECURITY_PHASE_2_2026-11-10.md) and [activation/remaining operations](documentation/SECURITY_OPERATIONS_2026-11-10.md). Source checkmarks do not mean real services are enabled or that deployment is accepted.

## Reading, action feedback and motion — 10 November 2026

- [x] Add shared success/error/information toast feedback across user actions, retaining inline errors and safe modal placement.
- [x] Animate dashboard/period-summary counts with accurate assistive-technology values and device/app reduced-motion support.
- [x] Add saved text sizes up to 200%, bold text, high contrast, reading spacing, reduced motion and persistent-message controls.
- [x] Use relative typography and improve phone/dialog reflow, keyboard focus, touch targets and the enlarged-text skip link.
- [x] Document the controls in the in-app and capstone manuals; add focused accessibility and feedback browser checks.
- [x] Record final local checks: 51 browser tests, Vue type checking/production build, same-origin web package, Android asset sync and documentation consistency passed. See [the dated review](documentation/ACCESSIBILITY_FEEDBACK_2026-11-10.md).
- [ ] Validate physical Android/TalkBack and actual older-user/low-vision usability; local browser checks do not establish field acceptance.

## Security guidance and test accounts — 9 November 2026

See [the full three-phase plan](documentation/SECURITY_IMPLEMENTATION_PLAN.md), [Phase 1 review](documentation/SECURITY_PHASE_1_2026-11-09.md) and [test accounts](documentation/TEST_ACCOUNTS.md).

- [x] Phase 1: audit existing account roles without exposing credentials; make explicit local/test seeding configurable, transactional and safe for existing accounts.
- [x] Phase 1: enforce shared bcrypt byte limits, reject malformed email fields, add response/cache headers and production debug/Secure/HttpOnly guards.
- [x] Phase 1: add negative auth/role/CSRF/CORS/throttle/credential tests and a read-only production configuration checker.
- [x] Phase 1 verification: all 14 checks passed, including 79 backend tests / 626 assertions, 45 browser tests and five launcher tests; zero dependency audit findings. Record is local/uncommitted; no push or deployment.
- [x] Phase 2 source is implemented in the 10 November continuation above; real service/policy/hosting acceptance remains pending.
- [ ] Phase 3: static/expanded secret analysis, protected releases, authorized staging scan, real hosting/network checks, isolated backup restore, alerts and municipal/device/workload acceptance.

No complete ASVS assessment, production acceptance or deployment is claimed. Later operational work needs the real test/hosting services and approved recovery/retention/access policies.

## Startup and repository ownership repair - 4 November 2026

- [x] Restore the user's ownership of affected project/repository directories without disabling Git ownership checks.
- [x] Replace duplicate-prone development startup with healthy-instance reuse, fixed ports and PHP 8.5.
- [x] Add launcher collision, reuse, proxy and safe-health tests.
- [x] Record final release checks and the normal runtime browser/API smoke result: all 12 checks, 35 backend / 20 browser / five launcher tests passed.

## Confirmed Web/Cloud hosting follow-up - 4 November 2026

- [x] Record Hostinger Web/Cloud and Android + responsive web as the confirmed targets.
- [x] Implement bounded scheduled push delivery with database overlap locking and interrupted-lock recovery tests.
- [x] Supply the relocated public entry and one hPanel cron template with deployment instructions.
- [x] Record the final follow-up release-gate result: 32 backend tests / 209 assertions, 20 browser tests, all 11 gate checks passed.
- [ ] Validate actual account PHP, process/cron limits, storage, HTTPS and real FCM latency.

## UI, feature completion and Hostinger review - 4 November 2026

- [x] Review the existing stack and record a combined web deployment recommendation while retaining the Android-capable client.
- [x] Apply LUMA system typography, glass controls, readable content and mobile navigation.
- [x] Implement view URLs/back navigation, filter clearing and protected sign-in resumption.
- [x] Keep demo news separate from live data and paginate comments beyond 100.
- [x] Queue per-device push jobs in the report/inbox transaction and add failure/retry coverage.
- [x] Prepare single-origin web packaging, worker/cron paths and PHP 8.5 command helpers.
- [x] Refresh compatible dependencies and both npm lockfiles; resolve current audits without exceptions.
- [x] Record final full verification and screenshots in [the dated review](documentation/UI_STACK_REVIEW_2026-11-04.md).
- [ ] Upgrade Capacitor/native plugins and target API 36 before a new Google Play release; validate on Android hardware.
- [ ] Plan Laravel 13 maintenance before Laravel 12 security support ends on 24 February 2027.
- [ ] Configure/validate real cloud services, physical Android, Hostinger operations, backups and municipal UAT.

Earlier unchecked review items below are historical. The dated review above supersedes them only for work explicitly evidenced there.

## Responsive layout and remembered sessions - 3 November 2026

- [x] Apply ui-ux-pro-max layout guidance to desktop, tablet and phone content.
- [x] Add mobile report cards, readable controls, drawer keyboard handling and responsive forms.
- [x] Persist web login through HttpOnly remember cookies and Android login through secure native storage.
- [x] Revoke other browser/mobile credentials after a password change while preserving the current device.
- [x] Document USB browser testing and the native Android build/install procedure.
- [ ] Build and validate an APK and persistent Keystore storage on a physical Android device.
- [ ] Resolve dependency advisories and push-delivery durability before release acceptance.

## Runtime review - 3 November 2026

- [x] Repair PHP 8.5 JSON contamination and reject invalid/incomplete dashboard responses.
- [x] Repair the moved project's local photo-storage junction.
- [x] Prevent CMS loading from replacing in-progress hotline edits.
- [x] Inspect the feature inventory and record [the feature audit](documentation/FEATURE_AUDIT_2026-11-03.md).
- [ ] Resolve current npm/Composer advisories and rerun every release gate.
- [ ] Close credential-revocation and durable-push findings before operational acceptance.

Historical phase checkmarks below retain their original evidence dates and do not override this review.

Owner: project development team. Updated: 2026-10-02.

`[x]` = implemented or evidenced as stated. `[ ]` = outstanding. Code completion does not imply external-service or field validation.

## Phase 1 — Requirements and project foundation

- [x] Read both supplied requirements and apply the replacement stack.
- [x] Create a dedicated project with separate frontend and backend directories.
- [x] Split the applications into local `hazard-client` and `hazard-server` repositories under `MuniAlert` and add independent development commands.
- [ ] Publish the user-selected single private Ajhon10/MuniAlert workspace after exact-state verification; preserve earlier local histories.
- [x] Scaffold Vue 3/TypeScript and Laravel 12/Sanctum with lockfiles.
- [x] Record the accepted stack and persistent user preferences in `MEMORY.md`.
- [x] Inspect PDEA's current Laravel/Vue code and identify applicable conventions.
- [x] Separate API controllers, requests, resources, services, jobs, support rules, Vue views, composables, services, configuration, and types.
- [ ] Confirm official municipality name, geographic coverage, branding, school template, and project proponents.

## Phase 2 — Data and authentication

- [x] MySQL-compatible migrations, relationships, foreign keys, and indexes.
- [x] Seed hazard categories and department-routing defaults without shared passwords.
- [x] Add an explicit local-only demo-account seeder with environment-provided passwords for one administrator and two citizens.
- [x] Citizen registration and login; administrator creation through a hidden-password CLI prompt.
- [x] Sanctum cookie/CSRF web authentication and expiring mobile tokens.
- [x] Enforce administrative permissions and reporter-only private history.
- [x] Include audit logs and public/private response filtering.
- [x] Validate administrator email before database access and document MySQL authentication/setup troubleshooting.
- [x] Verify the user's regular local MySQL connection and completed application migrations on port 3306.
- [x] Seed and verify one local administrator and two sample citizen accounts without storing plaintext passwords in Git.

## Phase 3 — Citizen reporting and location evidence

- [x] Mobile-friendly category, description, barangay, and landmark fields.
- [x] Browser photo selection and Capacitor camera integration.
- [x] Client compression and server re-encoding; three photos, 1920 pixels, 1 MB each.
- [x] Browser/Capacitor current GPS with reported accuracy.
- [x] Manual pin placement, adjustment, and coordinate-entry fallback.
- [x] Explicit location confirmation; edits invalidate earlier confirmation.
- [x] Preserve GPS, selected coordinates, and `location_source` independently.
- [x] Nearby duplicate suggestions within 100 meters and six hours.
- [x] Idempotent citizen confirmation of an existing hazard.
- [x] Citizen report history and an emergency-call distinction.

## Phase 4 — Municipal monitoring and response

- [x] Map dashboard, statistics, search, category/status filters, pagination, CSV page export.
- [x] Separate verified coordinates and GPS-to-pin distance/review indication.
- [x] Validate the report status progression and record transition history.
- [x] Route categories to departments; administrator override and responder assignment.
- [x] In-app notifications and administrative audit entries in the update transaction.
- [ ] Import authoritative municipal/barangay boundaries and approve actual department names.

## Phase 5 — Cloud and mobile delivery

- [x] Cloudflare R2 filesystem configuration and local-storage fallback.
- [x] Firebase web token registration, Android token registration, and queued FCM HTTP v1 delivery code.
- [x] Queue/scheduler commands and token cleanup.
- [x] Generate the Capacitor Android project and declare GPS/notification permissions.
- [x] Document the dedicated Android installation workflow and phone-reachable API requirement.
- [x] Add a manual CI workflow to build a debug Android APK from a supplied HTTPS API origin.
- [ ] Validate real R2 upload, public retrieval, deletion/retention, and account limits.
- [ ] Supply Firebase project configuration and validate foreground/background delivery.
- [ ] Build and sign an APK/AAB using a configured Android SDK/JDK and test on physical devices.
- [ ] Validate camera/GPS behavior with denied permissions, poor reception, and real mobile networks.

## Phase 6 — Verification and GitHub release gate

- [x] Add feature tests for location evidence, photo limits, privacy, authorization, workflow, confirmations, and token revocation.
- [x] Exercise the feature suite with SQLite and an isolated MySQL-compatible database.
- [x] Add browser tests for signup/report tracking, photo compression/upload, GPS confirmation, filtering, export, and mobile layout.
- [x] Complete browser/build/format/dependency/documentation verification; rerun the full gate after final evidence updates.
- [x] Record executed test results and attach reproducible evidence.
- [x] Install the tracked pre-push hook and configure CI verification (remote execution requires a future authorized push).
- [ ] **Before every GitHub push: run `npm run verify`; every check must pass on the exact state being pushed.** Never bypass, skip, or weaken checks. Repeat after relevant changes.
- [ ] The user authorized the initial private Ajhon10/MuniAlert push on 9 November; later pushes still require authorization.

## Phase 7 — Capstone documentation and handover

- [x] Complete the requirements, architecture, ERD/data dictionary, API reference, test plan/results, user manual, security notes, deployment/maintenance guide, and traceability matrix.
- [x] Provide a capstone manuscript guide and a consolidated printable technical appendix in Markdown, HTML and PDF.
- [x] Validate document links, review schema/route consistency, and distinguish implemented from externally verified features.
- [x] Capture representative screenshots with demo data clearly labeled.
- [ ] Have the school adviser review the manuscript against the institution's required format.
- [ ] Conduct and record actual municipal UAT; collect approved participant consent/evaluation forms under the institution's process.
- [ ] Add actual evaluation findings and conclusions only after the study is performed.

## Phase 8 — Deployment and operations

- [ ] Configure the selected Hostinger Web/Cloud account, domain, HTTPS, PHP, MySQL, R2, Firebase and the hPanel scheduler cron.
- [ ] Apply migrations, create the authorized administrator, and verify public/private access.
- [ ] Complete and record backup-and-restore, field workflow, and release acceptance checks.
- [ ] Obtain the municipality's operational approval and perform an explicitly authorized deployment.

## Phase 9 ? Role workspaces, community content, and achievements

- [x] Implement distinct citizen and municipal administrator navigation and server authorization for CMS actions.
- [x] Add admin-managed emergency hotlines, default map center/zoom, and badge/reward descriptions.
- [x] Add confirmed-only news feed with citizen reactions, comments, and social sharing links.
- [x] Add profile editing and milestone badges for 50, 100, 1,000, and 10,000 verified reports.
- [x] Add Philippine time clock and confirmation dialogs for submission, logout, report discard/deletion, status updates, CMS publication, and comments.
- [x] Run migration `2026_10_02_000002` against the configured local development database.
- [x] Add isolated API feature tests and extend the citizen browser flow for confirmations/profile.
- [x] Verify the admin CMS in an isolated desktop browser flow.
- [x] Verify confirmed news, citizen reactions/comments, and social sharing links in an isolated browser flow.
- [ ] Validate the Android build and new screens on a physical device.
- [ ] Approve real emergency numbers, municipality coordinates, badge language and reward fulfillment policy before public release.

## Google and Facebook authentication follow-up

- [x] Implement server Socialite redirects, citizen creation and stable identity login.
- [x] Add explicit password-confirmed account linking and collision protection.
- [x] Add responsive provider buttons and Android external browser/cold-launch code exchange.
- [x] Finish local regression gate and record current evidence (52 backend / 390 assertions, 28 browser, five launcher tests).
- [ ] Configure actual Google/Meta app credentials, approved callbacks and public audience/review.
- [ ] Validate real providers on HTTPS and physical Android; no deployment is authorized.

## Interview and Android alignment ? 8 November 2026

- [x] Read all 14 Filipino interview responses and review six supplied proposal screenshots.
- [x] Record corrected rationale, screenshot verdicts, architecture/ERD/permission differences and scope gaps.
- [x] Protect original evidence, observations and precise incident data; require a separate reviewed summary for news.
- [x] Add optional incident time/affected-person estimate, explicit unknown injury observation, and private resolution photos.
- [x] Add complete weekly/monthly PHT record summaries with date/category filters and CSV.
- [x] Enlarge phone text/touch controls, repair help-text overrides, add Filipino hints and a full-height phone form.
- [x] Apply the additive local migration; inspect legacy public evidence (zero local records).
- [x] Record final full verification: 12 checks, 60 backend tests / 475 assertions, 31 browser tests, five launcher tests, and eight separate MySQL alignment tests / 85 assertions; zero audit findings.
- [x] Apply the user's final capstone-title decision (MuniAlert follow-up).
- [ ] Obtain adviser/municipal manuscript approval, real hotlines and administrator access policy.
- [ ] Validate physical Android, cloud/hosting operations, workload and municipal UAT.
- [ ] Agree scope before implementing screenshot-only category/department CRUD, citizen administration or an audit-log viewer.

## MuniAlert identity, guide and promotional video ? 8 November 2026

- [x] Apply the user-approved full capstone title and shorter MuniAlert display name.
- [x] Add citizen/admin feature highlights, searchable manual and replayable highlighted tour.
- [x] Check guide navigation, search, tour, phone/desktop reflow and API-unavailable reading.
- [x] Finish current documentation and phone screenshots, including 320px simulated 200% text checks and separate citizen/admin manual PDFs.
- [x] Build the Remotion promotion from the finished UI with synthetic demonstration data.
- [x] Deliver portrait/landscape MP4s plus editable preview; review sampled frames, decoded audio, metadata and browser playback.
- [x] Record all 12 final gate checks: 61 backend tests / 487 assertions, 36 browser tests, five launcher tests and zero dependency findings. Restore Lenovo ownership on 76,868 files with zero failures; preserve access permissions.
- [x] Distinguish local results from physical Android, cloud/hosting and municipal acceptance.

## Basista map and geographic coverage — 9 November 2026

- [x] Record Basista Municipal Hall and the user's exact 13 covered barangays.
- [x] Add Clear/Streets/Dark modes, separate boundary switches, fit/service-area controls and local preference persistence.
- [x] Provide an explicit map hazard-type selector synchronized with report queries; preserve filters on map expansion and show map pagination.
- [x] Extract detailed local barangay and nearby municipal geometry, reject the overly coarse version and retain source/hash attribution.
- [x] Use a Basista barangay selector/API allowlist, canonical name normalization and a reference-area pin warning.
- [x] Apply the camera migration without changing local accounts/report counts; move fictional demo reports into Basista.
- [x] Finish all 12 exact-state checks: 65 backend tests / 502 assertions, 40 browser tests and five launcher tests; zero dependency findings. Update manual exports, real-provider screenshots and scoped Lenovo ownership checks with unchanged access permissions.
- [ ] Have Basista validate reference boundaries, actual hotlines, field behavior and operational access before release.


## Header, Android development and private team repository ? 9 November 2026

- [x] Remove the compact header menu; retain bottom More and keyboard focus restoration.
- [x] Use an opaque compact header and eliminate the stretched desktop utility bar.
- [x] Document implemented fraud controls, municipal review and unimplemented additions.
- [x] Update Android USB/native instructions and one-clone team setup.
- [x] Verify Ajhon10 authentication and create the private MuniAlert repository; owner handles collaborators.
- [x] Preserve local Git histories, consolidate the workspace and review the selected publication contents.
- [x] Pass all 14 workspace checks: 65 backend tests / 502 assertions, 42 browser tests, five launcher tests and clean dependency audits. The pre-push hook repeats the gate on the committed state.
- [x] Document the private publication workflow and separate physical Android testing from automated results. Record the external push/CI outcome in the local publication receipt.

## Fixed modal regions, shared desktop heading and refreshed video — 9 November 2026

- [x] Keep dialog titles/close buttons and action footers visible while only the body scrolls, including sign-in, reporting, details, confirmations and the feature tour.
- [x] Preserve native form validation, nested confirmation focus/scroll behavior and 320px/short-landscape layouts; prevent photo-focus changes from scrolling the outer dialog.
- [x] Move desktop utilities beside the page heading to remove the remaining empty toolbar row; retain the compact mobile header.
- [x] Refresh the nine synthetic UI captures with Basista locations, map filtering/boundaries and fixed modal actions. Re-render portrait/landscape MP4s and verify their changed hashes, audio, metadata, playback and eight sample frames per format.
- [x] Verify the editable Studio compositions, update both user manuals and technical appendix, and pass all 14 checks: 65 backend tests / 502 assertions, 45 browser tests and five launcher tests.
- [x] Prepare the checked source for the continuing private team repository update. The pre-push hook repeats the complete gate; the remote commit/CI outcome is recorded separately in the local publication receipt.

## KIKOS narrator and flush mobile header — 9 November 2026

- [x] Identify the reference narrator as Kokoro `af_heart`, match the preset/model hashes and synthesize all seven MuniAlert lines locally.
- [x] Replace the Windows narrator generator, keep speech within scene windows and add narration byte/timing checks to the existing gate.
- [x] Remove the forced compact-header top margin/offset; keep real device safe-area padding inside the header. Verify 320–1023px widths and desktop regression coverage.
- [x] Resolve the new tool dependency audit findings with a reviewed Sharp 0.35.5 override; retain every required test/audit and use CPU-only ONNX installation in CI.
- [x] Refresh captures and both MP4s; check encoded speech against the new clips, metadata/audio levels, playback, Studio and eight samples per format.
- [x] Pass all 14 local checks: 65 backend tests / 502 assertions, 45 browser tests, five launcher tests and zero dependency findings. Prepare the continuing private update with final publication evidence kept separately.

## Collaborator download and Android/website setup — 9 November 2026

- [x] Audit the published source, required setup files and intentionally excluded local/cloud artifacts without printing credentials.
- [x] Add a complete first-download guide and owner handoff checklist; distinguish desktop web, USB Android Chrome, native APK and phone-only/shared-hosted tests.
- [x] Correct the APK artifact name, root/workspace commands, guarded environment copies and private-photo storage instructions.
- [x] Install a fresh source archive with locked dependencies, new example-based configuration/key and a separate MySQL schema; migrate, seed and build successfully.
- [x] Verify citizen registration/report/photo loading and administrator review using phone-sized/desktop Chromium, with scripted administrator prompt answers and no owner data copied.
- [x] Prepare the documentation update for private publication; record the exact pre-push/remote CI result separately. Physical Android and native/shared-hosting acceptance remain separate.
