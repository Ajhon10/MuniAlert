import { test, expect } from './fixtures';

test('the guest download page supports phone navigation, direct access and home-screen installation', async ({ page }) => {
  await page.setViewportSize({ width: 320, height: 740 });
  await page.goto('/?demo=1');
  await page.getByRole('button', { name: 'More navigation' }).click();
  await page.getByRole('button', { name: 'Download app', exact: true }).click();
  await expect(page).toHaveURL(/view=download/);
  await expect(page.getByRole('heading', { level: 1, name: 'Download app' })).toBeVisible();
  await expect(page.getByRole('region', { name: 'Android' })).toContainText('Install from Chrome');
  await expect(page.getByRole('region', { name: 'iPhone & iPad' })).toContainText('Install from Safari');
  await expect(page.getByText('Android APK is currently unavailable.')).toBeVisible();
  await expect(page.getByText('Native iOS app is currently unavailable.')).toBeVisible();
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBe(320);

  const manifestUrl = await page.locator('link[rel="manifest"]').getAttribute('href');
  const manifestResponse = await page.request.get(manifestUrl!);
  expect(manifestResponse.ok()).toBe(true);
  const manifest = await manifestResponse.json();
  expect(manifest).toMatchObject({ name: 'MuniAlert', display: 'standalone', start_url: './' });
  for (const icon of manifest.icons) {
    const response = await page.request.get(new URL(icon.src, manifestResponse.url()).href);
    expect(response.ok()).toBe(true);
    expect(response.headers()['content-type']).toBe('image/png');
  }

  await page.reload();
  await expect(page.getByRole('heading', { level: 1, name: 'Download app' })).toBeVisible();
  await page.goBack();
  await expect(page.getByRole('heading', { level: 1, name: /ka-bayan/ })).toBeVisible();
});
