function httpsUrl(value: string | undefined): URL | undefined {
  if (!value) return;
  try {
    const url = new URL(value);
    if (url.protocol === 'https:' && !url.username && !url.password) return url;
  } catch {
    // Keep the web app instructions available if a release URL is misconfigured.
  }
}

const apk = httpsUrl(import.meta.env.VITE_ANDROID_APK_URL);
const ios = httpsUrl(import.meta.env.VITE_IOS_APP_URL);

export const androidApkUrl = apk && /\.apk$/i.test(apk.pathname) ? apk.href : undefined;
export const iosAppUrl = ios && ['apps.apple.com', 'testflight.apple.com'].includes(ios.hostname) ? ios.href : undefined;
export const iosAppLabel = ios?.hostname === 'testflight.apple.com' ? 'Open in TestFlight' : 'View on the App Store';
