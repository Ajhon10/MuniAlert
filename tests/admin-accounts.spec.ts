import { test, expect, accountOption, finishAdminMfa, navigateWorkspace } from './fixtures';

test('administrator creates an account on a restored device and verifies identity only when deleting it', async ({ page: signInPage, browser, baseURL }) => {
  await signInPage.goto('/');
  await signInPage.getByRole('button', { name: 'Sign in', exact: true }).click();
  const auth = signInPage.getByRole('dialog', { name: 'Welcome to your community', exact: true });
  await auth.getByLabel('Email address').fill('admin@munialert.test');
  await auth.getByLabel('Password', { exact: true }).fill(process.env.E2E_ADMIN_PASSWORD!);
  await auth.getByRole('button', { name: 'Sign in', exact: true }).click();
  await finishAdminMfa(signInPage);
  const device = (await signInPage.context().cookies()).filter(cookie => cookie.name === 'munialert_device');
  expect(device).toHaveLength(1);
  const viewport = signInPage.viewportSize() ?? undefined;
  await signInPage.close();

  // The original page has in-flight requests that can write its session cookie.
  const restoredContext = await browser.newContext({ baseURL, viewport });
  try {
    await restoredContext.addCookies(device);
    const page = await restoredContext.newPage();
    await page.goto('/');
    await expect(page.locator('.header-account')).toContainText('Municipal administrator');
    await accountOption(page, 'Settings');
    const panel = page.getByRole('region', { name: 'Administrator accounts', exact: true });
    await expect(panel).toHaveCount(0);
    await navigateWorkspace(page, 'Users');
    await expect(page.getByRole('heading', { name: 'Users', exact: true })).toBeVisible();
    await expect(panel).toContainText('Current account');
    await page.reload();
    await expect(panel).toContainText('Current account');
    const createButton = panel.getByRole('button', { name: 'Create administrator', exact: true });
    const creation = page.getByRole('dialog', { name: 'Create administrator', exact: true });
    const nameInput = creation.getByLabel('Administrator name', { exact: true });
    const emailInput = creation.getByLabel('Administrator email', { exact: true });
    const passwordInput = creation.getByLabel('Initial password', { exact: true });
    const submit = creation.getByRole('button', { name: 'Create administrator', exact: true });
    await expect(creation).toHaveCount(0);
    await createButton.click();
    await expect(nameInput).toBeFocused();
    await nameInput.fill('Unsaved administrator');
    await passwordInput.fill('synthetic-private-admin-password');
    const bounds = await creation.boundingBox();
    await page.mouse.click(bounds!.x / 2, bounds!.y + bounds!.height / 2);
    await page.keyboard.press('Escape');
    await expect(nameInput).toHaveValue('Unsaved administrator');
    await creation.getByRole('button', { name: 'Close dialog', exact: true }).click();
    await expect(creation).toHaveCount(0);
    await expect(createButton).toBeFocused();

    await createButton.click();
    await expect(nameInput).toHaveValue('');
    await expect(passwordInput).toHaveValue('');
    await page.screenshot({ path: 'test-results/admin-create-desktop.png', animations: 'disabled' });
    await page.setViewportSize({ width: 375, height: 667 });
    await expect(submit).toBeInViewport();
    await expect(creation.getByRole('button', { name: 'Close dialog' })).toBeInViewport();
    await page.screenshot({ path: 'test-results/admin-create-phone.png', animations: 'disabled' });

    const name = `Synthetic Replacement ${Date.now()}`;
    await nameInput.fill(name);
    await emailInput.fill('admin@munialert.test');
    await passwordInput.fill('synthetic-private-admin-password');
    await submit.click();
    await expect(emailInput).toBeFocused();
    await expect(emailInput).toHaveAttribute('aria-invalid', 'true');
    await expect(nameInput).toHaveValue(name);

    await emailInput.fill(`admin-replacement-${Date.now()}@example.test`);
    await submit.click();
    await expect(creation).toHaveCount(0);
    const proof = page.getByRole('dialog', { name: 'Verify your identity', exact: true });
    await expect(proof).toHaveCount(0);
    await expect(createButton).toBeFocused();
    const row = panel.getByRole('row').filter({ hasText: name });
    await expect(row).toContainText('MFA setup pending');
    await expect(row.getByRole('img', { name: 'Identity verified', exact: true })).toHaveCount(0);
    await page.setViewportSize({ width: 375, height: 900 });
    const overflow = await page.evaluate(() => [...document.querySelectorAll('main *')].map(node => ({ tag: node.tagName, class: node.className, right: Math.round(node.getBoundingClientRect().right), width: Math.round(node.getBoundingClientRect().width) })).filter(node => node.right > innerWidth + 1).slice(0, 14));
    if (overflow.length) console.log(JSON.stringify(overflow));
    await expect.poll(() => page.evaluate(() => document.documentElement.scrollWidth <= innerWidth)).toBe(true);
    await panel.screenshot({ path: 'test-results/admin-accounts-phone.png' });
    await row.getByRole('button', { name: `Delete ${name}`, exact: true }).click();
    const dialog = page.getByRole('dialog', { name: 'Delete administrator?', exact: true });
    await expect(dialog).toContainText('Municipal action history will be retained.');
    const deletionStatuses: number[] = [];
    page.on('response', response => {
      if (response.request().method() === 'DELETE' && /\/api\/admin\/accounts\/\d+$/.test(new URL(response.url()).pathname)) {
        deletionStatuses.push(response.status());
      }
    });
    await dialog.getByRole('button', { name: 'Delete administrator', exact: true }).click();
    await expect(proof).toBeVisible();
    expect(deletionStatuses).toEqual([428]);
    await proof.getByLabel('Current password', { exact: true }).fill(process.env.E2E_ADMIN_PASSWORD!);
    await proof.getByRole('button', { name: 'Show current password', exact: true }).click();
    await expect(proof.getByLabel('Current password', { exact: true })).toHaveAttribute('type', 'text');
    await proof.getByRole('button', { name: 'Hide current password', exact: true }).click();
    await expect(proof.getByLabel('Current password', { exact: true })).toHaveAttribute('type', 'password');
    await proof.getByRole('button', { name: 'Use a recovery code', exact: true }).click();
    await proof.getByLabel('Recovery code', { exact: true }).fill(process.env.E2E_ADMIN_RECOVERY_CODE!);
    await proof.getByRole('button', { name: 'Verify identity', exact: true }).click();
    await expect(dialog).toHaveCount(0); await expect(row).toHaveCount(0);
    expect(deletionStatuses).toEqual([428, 200]);
    await expect(panel).toContainText('Current account');
  } finally {
    await restoredContext.close();
  }
});

test('signed-out visitors cannot open the administrator Users page', async ({ page }) => {
  const accountRequests: string[] = [];
  page.on('request', request => {
    if (new URL(request.url()).pathname === '/api/admin/accounts') accountRequests.push(request.url());
  });
  await page.goto('/?view=users');
  await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
  await expect(page.locator('.sidebar nav').getByRole('button', { name: 'Users', exact: true })).toHaveCount(0);
  await expect(page.getByRole('region', { name: 'Administrator accounts', exact: true })).toHaveCount(0);
  expect(accountRequests).toEqual([]);
});
