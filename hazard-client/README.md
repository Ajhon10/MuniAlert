# hazard-client

Vue 3, TypeScript, Vite, MapLibre, and Capacitor Android client for MuniAlert. It lives in the `hazard-client` folder of the private Ajhon10/MuniAlert workspace; the Laravel API is in the sibling `hazard-server` folder. **First download: follow [the collaborator quickstart](../documentation/COLLABORATOR_QUICKSTART.md) from the repository root**, which installs both apps and configures the local database/accounts.

## Local development

After completing the root quickstart's PHP/Composer/MySQL setup, run from the **repository root** with Node 22.13+ (Node 22):

```powershell
if (!(Test-Path hazard-client/.env)) {
    Copy-Item hazard-client/.env.example hazard-client/.env
}
npm.cmd ci
npm.cmd run dev
```

Open `http://localhost:5173`. Leave `VITE_API_BASE_URL` blank for this browser workflow. Vite proxies API/auth/photo requests to the local server on port 8000. `?demo=1` shows fictional read-only records without the API. Never overwrite an existing environment during an update. To start only the client after the API is already running, use `npm run dev -w hazard-client`.

The development command reuses an existing client from this workspace instead of failing when its port is occupied. From the parent MuniAlert folder, prefer `npm run dev` to start/check both API and web together. A server from another project on that port is reported and left untouched.

### Jump from the browser to a Vue source file

If the Vue DevTools dock is missing, check which command started MuniAlert. Stop the regular dev server with **Ctrl+C** in its terminal. From the MuniAlert root, run `npm.cmd run dev:inspect` and look for **Vue DevTools** in the startup output. Reload `http://localhost:5173/`, then select the crosshair on the dock. Hover over an element to see its source, then click it to open the file and line in VS Code.

Press **Alt+Shift+D** to toggle the DevTools panel, or open `http://localhost:5173/__devtools__/` in a separate window. The dock follows the active dialog in inspector mode, including when a confirmation opens on top. Inspector mode listens on localhost. Use `npm.cmd run dev` when you need the regular server for LAN testing.

Run `npm run typecheck` and `npm run build` to verify the client. For Android, configure a reachable HTTPS `VITE_API_BASE_URL` before `npm run android:sync`.

Citizens see hazard reporting, confirmed-report news, comments/reactions, emergency hotlines, and their profile/badges. Administrators see an operations workspace with report review and **Dynamic settings** for hotlines, default map center, and badge/reward descriptions. The header clock uses Philippine time. The app confirms report submission, discarding/deleting a report, logout, and publishing edits. Cash/gift details are display-only until the municipality fulfills them through a separate process.

Keep `.env`, Firebase configuration, signing keys, generated builds, and dependencies out of Git. Use the separate `hazard-server` setup guide for MySQL and administrator creation.

## Dedicated Android app

The `android/` project is an installable Capacitor app with its own app ID (`ph.municipal.munialert`), launcher icon, camera, location, and notification permissions. The native app uses the same citizen and administrator accounts as the web app. It is a separate installed application, not a browser shortcut.

Install Android Studio with its bundled JDK and Android SDK Platform 35. In `.env`, set `VITE_API_BASE_URL` to the **phone-reachable HTTPS origin** of `hazard-server` (for example, `https://api.your-domain.example`). Do not use `localhost` or `127.0.0.1`: on a phone, those refer to the phone itself. Keep the API available while testing. For native requests, the server's `FRONTEND_URLS` must allow `https://localhost`, which the example server configuration already includes.

```sh
npm ci
npm run android:sync
npm run android:open
```

In Android Studio, connect an Android phone with USB debugging enabled, select it, then click **Run** to build and install the debug app. Alternatively, `npm run android:run` builds and deploys from the command line once the SDK and device are ready. The app appears on the phone as **MuniAlert**. To make a shareable debug APK, use Android Studio's **Build APK(s)** action. A release APK/AAB needs a private signing key and deployment testing.

The native app's web assets are bundled during `android:sync`; `npm run dev` is for the browser workflow. Firebase push notifications need a configured Firebase project and `android/app/google-services.json`; the in-app Notifications view works without push delivery. No APK has been built or tested on a physical phone in this workspace yet.

The root **Build Android debug APK** manual workflow can build an installable test APK without a local Android SDK. In the repository's **Actions** tab, run that workflow with the approved HTTPS API origin. Download the `munialert-android-debug` artifact from the completed run. No built APK or hosted test API is supplied by the source download; a debug APK is for testing, while a production release needs private signing and device validation.

## Responsive layouts and saved sign-in

Desktop uses fluid map/list panels; phones show report cards, stacked filters and larger touch controls. Web login survives browser closing through HttpOnly cookies. Android tokens are saved through native secure storage, not browser localStorage; normal app restarts retain the session. Defaults allow 90 days of inactivity. Explicit logout removes the saved credential; a password change revokes other devices. Sign in once after installing this update.

To test the running website without an APK, connect Android over USB debugging. In desktop Chrome, open chrome://inspect/#devices and forward device 5173 to localhost:5173. Open http://localhost:5173 in phone Chrome. Forwarding 8000 is optional for packaged-web/direct-API debugging; ordinary API/photos use Vite's 5173 proxy. Leave the client API origin blank for this browser route. For an installed APK use the Android Studio workflow above with JDK 21 and SDK 35. Secure storage is pinned to 7.1.3 for the existing Capacitor 7 / Gradle 8.11.1 setup, with AGP 8.7.3. Physical-device validation remains required.

Android is the primary device. Reporting includes simple Filipino hints, explicit unknown injury observations and optional incident time/affected estimates. Original evidence and exact locations are private; public maps use approximate areas and separate reviewed text. Admins can upload resolution evidence and use **More ? Incident summary** for complete weekly/monthly records and CSV. Asset synchronization and browser emulation do not establish physical Android acceptance.
