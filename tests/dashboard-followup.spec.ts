import { test, expect, finishAdminMfa, openReading, navigateWorkspace, accountOption } from './fixtures';
import type { Page } from '@playwright/test';

async function adminLogin(page: Page) {
  await page.goto('/'); await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  const auth = page.getByRole('dialog', { name: 'Welcome to your community' });
  await auth.getByLabel('Email address', { exact: true }).fill('admin@munialert.test');
  await auth.getByLabel('Password', { exact: true }).fill(process.env.E2E_ADMIN_PASSWORD!);
  await auth.getByRole('button', { name: 'Sign in', exact: true }).click(); await finishAdminMfa(page);
  await expect(page.locator('.header-account')).toContainText('Municipal administrator');
}

test('administrator reopens with only its persistent device cookie and logout prevents replay', async ({ page, context, browser, baseURL }) => {
  await adminLogin(page);
  const device = (await context.cookies()).filter(cookie => cookie.name === 'munialert_device');
  expect(device).toHaveLength(1); expect(device[0]!.httpOnly).toBe(true);
  expect(device[0]!.expires).toBeGreaterThan(Date.now() / 1000 + 300 * 86400);
  const reopened = await browser.newContext({ baseURL, storageState: { cookies: device, origins: [] } });
  try {
    const returned = await reopened.newPage(); await returned.goto('/');
    await expect(returned.locator('.header-account')).toContainText('Municipal administrator');
    expect(await returned.evaluate(async () => (await fetch('/api/admin/reports', { headers: { Accept: 'application/json' } })).status)).toBe(200);
    expect(await returned.evaluate(async () => {
      const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))!.slice(11);
      return (await fetch('/api/admin/dashboard-background', { method: 'POST', headers: { Accept: 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) } })).status;
    })).toBe(428);
    await accountOption(returned, 'Log out');
    await returned.getByRole('dialog', { name: 'Sign out?' }).getByRole('button', { name: 'Sign out', exact: true }).click();
    await expect(returned.locator('.header-account')).toContainText('Community guest');
    await reopened.clearCookies(); await reopened.addCookies(device);
    await returned.reload();
    await expect(returned.locator('.header-account')).toContainText('Community guest');
    expect(await returned.evaluate(async () => (await fetch('/api/admin/reports', { headers: { Accept: 'application/json' } })).status)).toBe(401);
  } finally { await reopened.close(); }
});

test('admin previews publishes and removes the shared dashboard image', async ({ page }) => {
  await adminLogin(page); await page.getByRole('button', { name: 'Dynamic settings', exact: true }).click();
  const image = await page.evaluate(() => { const canvas = document.createElement('canvas'); canvas.width = 960; canvas.height = 540; const ctx = canvas.getContext('2d')!; ctx.fillStyle = '#175b46'; ctx.fillRect(0, 0, 960, 540); ctx.fillStyle = '#dbba83'; ctx.fillRect(480, 0, 480, 540); return canvas.toDataURL('image/png').split(',')[1]!; });
  await page.getByLabel('Choose background image', { exact: true }).setInputFiles({ name: 'approved-community.png', mimeType: 'image/png', buffer: Buffer.from(image, 'base64') });
  await expect(page.getByAltText('Dashboard background preview')).toHaveAttribute('src', /^blob:/);
  await page.getByRole('button', { name: 'Publish dashboard background', exact: true }).click();
  await page.getByRole('dialog', { name: 'Publish dashboard background?' }).getByRole('button', { name: 'Publish background', exact: true }).click();
  await expect(page.getByAltText('Dashboard background preview')).toHaveAttribute('src', /\/api\/dashboard-background\//);
  await page.getByRole('button', { name: 'Dashboard', exact: true }).click();
  await expect(page.locator('.dashboard-backdrop')).toBeVisible();
  await page.reload(); await expect(page.locator('.dashboard-backdrop')).toBeVisible();
  await page.screenshot({ path: 'test-results/dashboard-custom-background.png', fullPage: true, animations: 'disabled' });
  await page.getByRole('button', { name: 'Dynamic settings', exact: true }).click();
  await page.getByRole('button', { name: 'Remove background', exact: true }).click();
  await page.getByRole('dialog', { name: 'Remove dashboard background?' }).getByRole('button', { name: 'Remove background', exact: true }).click();
  await expect(page.getByAltText('Dashboard background preview')).toHaveCount(0);
});

test('reading controls live in Settings and reflow at 200 percent', async ({ page }) => {
  await page.addInitScript(() => localStorage.setItem('munialert-reading-v1', JSON.stringify({ textSize: 200 })));
  await page.setViewportSize({ width: 375, height: 812 }); await page.goto('/?demo=1');
  await expect(page.locator('.reading-link')).toHaveCount(0);
  await expect(page.locator('.community-card')).toHaveCount(0);
  await expect(page.locator('.topbar').getByRole('button', { name: 'Reading and accessibility settings', exact: true })).toHaveCount(0);
  await openReading(page);
  const panel = page.getByRole('dialog', { name: 'Reading & accessibility', exact: true });
  await expect(panel).toBeVisible();
  expect(await panel.evaluate(el => el.scrollWidth <= el.clientWidth + 1)).toBe(true);
  await page.screenshot({ path: 'test-results/settings-reading-200.png', animations: 'disabled' });
});

test('dynamic settings use the available width and manage achievement cards in dialogs', async ({ page }) => {
  await page.setViewportSize({ width: 1536, height: 960 });
  await adminLogin(page);
  await accountOption(page, 'Settings');
  const reading = page.getByRole('heading', { name: 'Reading & accessibility', exact: true });
  const guide = page.getByRole('heading', { name: 'Help & user guide', exact: true });
  await expect(reading).toBeVisible();
  const [readingBounds, guideBounds] = await Promise.all([reading.boundingBox(), guide.boundingBox()]);
  expect(guideBounds!.x).toBeGreaterThan(readingBounds!.x + readingBounds!.width);
  await page.screenshot({ path: 'test-results/settings-wide.png', animations: 'disabled' });

  await navigateWorkspace(page, 'Dynamic settings');
  await expect(page.getByRole('heading', { name: 'Dynamic settings', exact: true })).toBeVisible();
  const preview = page.locator('.background-preview');
  const upload = page.getByLabel('Choose background image', { exact: true });
  const [previewBounds, uploadBounds] = await Promise.all([preview.boundingBox(), upload.boundingBox()]);
  expect(uploadBounds!.x).toBeGreaterThan(previewBounds!.x + previewBounds!.width);
  await page.locator('.dashboard-appearance').screenshot({ path: 'test-results/background-settings-wide.png', animations: 'disabled' });
  const achievements = page.getByRole('region', { name: 'Achievement badges & rewards' });
  const bronze = achievements.getByRole('article', { name: 'Bronze', exact: true });
  const silver = achievements.getByRole('article', { name: 'Silver', exact: true });
  await expect(bronze).toBeVisible();
  const [bronzeBounds, silverBounds, actionsBounds] = await Promise.all([
    bronze.boundingBox(), silver.boundingBox(), bronze.getByRole('button', { name: 'Delete Bronze' }).boundingBox(),
  ]);
  expect(silverBounds!.x).toBeGreaterThan(bronzeBounds!.x);
  expect(actionsBounds!.x).toBeGreaterThan(bronzeBounds!.x + bronzeBounds!.width / 2);
  expect(actionsBounds!.y).toBeLessThan(bronzeBounds!.y + 40);
  await achievements.screenshot({ path: 'test-results/achievement-settings-wide.png', animations: 'disabled' });

  const add = achievements.getByRole('button', { name: 'Add achievement', exact: true });
  await add.click();
  const editor = page.getByRole('dialog', { name: 'Add achievement', exact: true });
  const threshold = editor.getByLabel('Verified reports required');
  await editor.getByLabel('Badge name').fill('Community Watch');
  await threshold.fill('50');
  await editor.getByLabel('Description').fill('Recognizes verified reports from community members.');
  await editor.getByRole('button', { name: 'Save achievement' }).click();
  await expect(threshold).toBeFocused();
  await expect(threshold).toHaveAttribute('aria-invalid', 'true');
  await expect(editor.getByLabel('Badge name')).toHaveValue('Community Watch');
  await threshold.fill('25');
  await editor.getByRole('button', { name: 'Save achievement' }).click();
  await expect(editor).toHaveCount(0);

  const added = achievements.getByRole('article', { name: 'Community Watch', exact: true });
  await expect(added).toContainText('25 verified reports');
  await added.getByRole('button', { name: 'Edit Community Watch', exact: true }).click();
  const editing = page.getByRole('dialog', { name: 'Edit achievement', exact: true });
  await editing.getByLabel('Badge name').fill('Community Steward');
  await editing.getByLabel('Verified reports required').fill('35');
  await editing.getByLabel('Reward', { exact: true }).selectOption('gift');
  await page.setViewportSize({ width: 375, height: 812 });
  await editing.getByLabel('Gift description').fill('Certificate of recognition');
  await expect(editing.getByRole('button', { name: 'Save achievement' })).toBeInViewport();
  await editing.screenshot({ path: 'test-results/achievement-edit-phone.png', animations: 'disabled' });
  await editing.getByRole('button', { name: 'Save achievement' }).click();
  await expect(editing).toHaveCount(0);
  await page.reload();

  const steward = achievements.getByRole('article', { name: 'Community Steward', exact: true });
  await expect(steward).toContainText('35 verified reports');
  await expect(steward).toContainText('Certificate of recognition');
  await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
  await steward.getByRole('button', { name: 'Delete Community Steward', exact: true }).click();
  const deletion = page.getByRole('dialog', { name: 'Delete achievement?', exact: true });
  await expect(deletion).toContainText('Community Steward');
  await deletion.getByRole('button', { name: 'Close dialog' }).click();
  await expect(steward).toBeVisible();
  await steward.getByRole('button', { name: 'Delete Community Steward', exact: true }).click();
  await deletion.getByRole('button', { name: 'Delete achievement', exact: true }).click();
  await expect(steward).toHaveCount(0);
  await expect(add).toBeFocused();
  await page.reload();
  await expect(bronze).toBeVisible();
  await expect(steward).toHaveCount(0);
});

test('navigation plays entry motion and obeys system and app reduced motion', async ({ page }) => {
  await page.emulateMedia({ reducedMotion: 'no-preference' });
  await page.addInitScript(() => { const original = Element.prototype.animate; (window as any).__entryMotion = 0; Element.prototype.animate = function(...args: Parameters<Element['animate']>) { if (this.id === 'main-content') (window as any).__entryMotion++; return original.apply(this, args); }; });
  await page.goto('/?demo=1');
  await expect.poll(() => page.evaluate(() => (window as any).__entryMotion)).toBeGreaterThan(0);
  const first = await page.evaluate(() => (window as any).__entryMotion);
  await page.getByRole('button', { name: 'Verified news', exact: true }).click();
  await expect.poll(() => page.evaluate(() => (window as any).__entryMotion)).toBeGreaterThan(first);
  await page.emulateMedia({ reducedMotion: 'reduce' });
  const reduced = await page.evaluate(() => (window as any).__entryMotion);
  await page.getByRole('button', { name: 'Dashboard', exact: true }).click();
  expect(await page.evaluate(() => (window as any).__entryMotion)).toBe(reduced);
  await page.emulateMedia({ reducedMotion: 'no-preference' });
  await openReading(page);
  await page.getByRole('switch', { name: 'Reduce motion', exact: true }).check();
  await page.getByRole('button', { name: 'Close dialog', exact: true }).click();
  // Entering Settings played motion before the preference was enabled.
  const appReduced = await page.evaluate(() => (window as any).__entryMotion);
  await page.getByRole('button', { name: 'Verified news', exact: true }).click();
  expect(await page.evaluate(() => (window as any).__entryMotion)).toBe(appReduced);
  await page.getByRole('button', { name: 'Dashboard', exact: true }).click();
  expect(await page.evaluate(() => (window as any).__entryMotion)).toBe(appReduced);
});
