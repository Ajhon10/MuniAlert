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
