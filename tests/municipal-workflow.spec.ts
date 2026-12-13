import { test, expect, captureWalkthrough, seedOperationsStaff, staffApiToken, recordFieldCheck, reviewIncidentImagesApi, policyAcceptance, verifyReporterFixture, finishAdminMfa, adminApiToken, accountOption, useStableBaseMap } from './fixtures';
import type { Page } from '@playwright/test';

async function signIn(page: Page, email: string, password: string) {
  await page.getByRole('button', { name: 'Sign in', exact: true }).click();
  const dialog = page.getByRole('dialog', { name: 'Welcome to your community' });
  await dialog.getByLabel('Email address').fill(email);
  await dialog.getByLabel('Password', { exact: true }).fill(password);
  await dialog.getByRole('button', { name: 'Sign in', exact: true }).click();
  if (['admin@munialert.test', 'barangay_official@munialert.test', 'responder@munialert.test'].includes(email)) await finishAdminMfa(page);
  await expect(dialog).toHaveCount(0);
}

test('municipal lifecycle reaches the citizen inbox and community map, and unverified deletion works', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(150000);
  await useStableBaseMap(page);
  const errors: string[] = [];
  page.on('pageerror', error => errors.push(error.message));
  const origin = `http://127.0.0.1:${process.env.HAZARD_API_PORT || '18000'}`;
  const email = `workflow-${Date.now()}@example.test`;
  const password = 'isolated-municipal-workflow-password';
  const registration = await request.post(`${origin}/api/auth/register`, {
    headers: { Accept: 'application/json' }, data: { ...policyAcceptance, name: 'Workflow Citizen', email, password },
  });
  expect(registration.status()).toBe(201); verifyReporterFixture(email);
  const token = (await registration.json()).token as string;
  await page.goto('/');
  const image = await page.evaluate(() => {
    const canvas = document.createElement('canvas'); canvas.width = canvas.height = 20;
    return canvas.toDataURL('image/png').split(',')[1];
  });
  const reports = [];
  for (const title of ['Municipal lifecycle test hazard', 'Unverified deletion test hazard']) {
    const response = await request.post(`${origin}/api/reports`, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      multipart: { category_id: 'tree', title, description: 'Synthetic hazard used only in isolated browser verification.', address: 'Test Road', barangay: 'Anambongan', severity: 'high', selected_latitude: '15.864', selected_longitude: '120.399', location_source: 'manual', location_confirmed: '1', map_photo_allowed: '1',
        'photos[0]': { name: 'hazard.png', mimeType: 'image/png', buffer: Buffer.from(image, 'base64') },
        'photos[1]': { name: 'hazard-second.png', mimeType: 'image/png', buffer: Buffer.from(image, 'base64') } },
    });
    expect(response.status()).toBe(201);
    reports.push((await response.json()).data);
  }
  seedOperationsStaff();
  const official = await staffApiToken(request, origin, 'barangay_official@munialert.test');
  await recordFieldCheck(request, origin, official, reports[0].id);
  await signIn(page, 'admin@munialert.test', process.env.E2E_ADMIN_PASSWORD!);
  await page.getByRole('button', { name: /^Review reports(?: \d+)?$/ }).click();
  await page.getByRole('button', { name: /Municipal lifecycle test hazard/ }).click();
  const detail = page.getByRole('dialog', { name: 'Hazard report', exact: true });
  await expect(detail.getByRole('heading', { name: 'Report timeline' })).toBeVisible();
  await expect(detail.getByLabel('Verified latitude', { exact: true })).toHaveCount(0);
  await expect(detail.getByLabel('Verified longitude', { exact: true })).toHaveCount(0);
  const style = detail.getByRole('combobox', { name: 'Location map style' });
  await expect(style).toBeVisible();
  expect((await style.boundingBox())!.height).toBeLessThanOrEqual(44);
  const canvas = detail.locator('.picker-map canvas');
  const pin = detail.locator('.picker-map .maplibregl-marker');
  await expect(pin).toBeVisible();
  const originalPin = await pin.getAttribute('style');
  await canvas.click({ position: { x: 175, y: 110 } });
  await expect(pin).not.toHaveAttribute('style', originalPin!);
  let verifiedPoint: { verified_latitude: number; verified_longitude: number };
  for (const status of ['under_verification', 'verified', 'assigned', 'responding', 'resolved', 'closed']) {
    if (status === 'verified') {
      const imageReview = detail.getByRole('form', { name: 'Incident photo 1 review', exact: true });
      await expect(imageReview.getByLabel('Image review notes', { exact: true })).not.toHaveAttribute('required', '');
      await expect(imageReview.locator('option[value=accepted_evidence]')).toContainText('✓');
      await expect(imageReview.locator('option[value=suspected_ai]')).toContainText('✕');
      await expect(imageReview.locator('option[value=inconclusive]')).toContainText('◷');
      await detail.getByLabel('Verification method', { exact: true }).selectOption('responder_confirmation');
      await detail.getByLabel('Internal verification notes', { exact: true }).fill('A municipal responder independently checked this fictional incident.');
      await detail.getByRole('checkbox', { name: 'I verified that this incident actually happened.' }).check();
      const verify = detail.getByRole('button', { name: 'Verify photos and incident', exact: true });
      await expect(verify).toBeDisabled();
      await detail.getByRole('checkbox', { name: /I accept all remaining incident photos as supporting evidence/ }).check();
      await captureWalkthrough(verify.locator('xpath=ancestor::section[1]'), 'verify');
      await verify.click();
      await page.getByRole('dialog', { name: 'Accept this verified incident?' }).getByRole('button', { name: 'Accept incident', exact: true }).click();
      const preview = detail.getByRole('article', { name: 'Public preview · verified incident' });
      await expect(preview.locator('[aria-current="step"]')).toHaveText(/Verified/);
      await expect(detail.getByRole('combobox', { name: 'Status', exact: true })).toHaveCount(0);
      await expect(detail.getByRole('button', { name: 'Save response update' })).toHaveCount(0);
      await detail.getByRole('button', { name: 'Edit report', exact: true }).click();
      await expect(detail.getByRole('heading', { name: 'Private report details' })).toBeFocused();
      await expect(detail.getByText(/Last decision: accepted evidence/)).toHaveCount(1);
      await detail.getByRole('button', { name: 'Next photo', exact: true }).click();
      await expect(detail.getByRole('form', { name: 'Incident photo 2 review' }).getByText(/Last decision: accepted evidence/)).toBeVisible();
      const mapPhoto = detail.getByLabel('Photo for the community map', { exact: true });
      await mapPhoto.selectOption({ label: 'Incident photo 1' });
      await detail.getByRole('checkbox', { name: 'I reviewed this image and confirm it can be shared publicly.' }).check();
      await detail.getByRole('button', { name: 'Publish map photo', exact: true }).click();
      await expect(detail.getByText('Photo thumbnail published to the community map.', { exact: true })).toBeVisible();
      await expect(detail.getByRole('combobox', { name: 'Status', exact: true })).toBeVisible();
      continue;
    }
    const edit = detail.getByRole('button', { name: 'Edit report', exact: true });
    if (await edit.count()) await edit.click();
    if (status === 'resolved') {
      await detail.getByLabel('Resolution evidence', { exact: true }).setInputFiles({ name: 'resolution.png', mimeType: 'image/png', buffer: Buffer.from(image, 'base64') });
      await detail.getByRole('button', { name: 'Upload resolution photos', exact: true }).click();
      await expect(detail.getByText('Resolution photos saved privately.', { exact: true })).toBeVisible();
      await detail.getByRole('button', { name: 'Next photo', exact: true }).click();
      await detail.getByRole('button', { name: 'Next photo', exact: true }).click();
      await expect(detail.getByRole('img', { name: 'Resolution evidence photo 1' })).toBeVisible();
    }
    await detail.getByRole('combobox', { name: 'Status', exact: true }).selectOption(status);
    if (status === 'assigned') await detail.getByLabel('Emergency responder', { exact: true }).selectOption({ label: 'Synthetic Emergency Responder' });
    await detail.getByLabel('Response update').fill(`Municipal test transition to ${status}.`);
    if (status === 'assigned') await captureWalkthrough(detail.locator('.assignment-fields'), 'assign');
    if (status === 'responding') {
      await detail.getByLabel('Community update (optional)', { exact: true }).fill('The crew is clearing the road.');
    }
    await detail.getByRole('button', { name: 'Save response update', exact: true }).click();
    const saved = page.waitForResponse(response => response.request().method() === 'PATCH' && response.url().endsWith('/api/reports/' + reports[0].id));
    await page.getByRole('dialog', { name: 'Save municipal response?' }).getByRole('button', { name: 'Save response', exact: true }).click();
    expect((await saved).ok()).toBe(true);
    verifiedPoint = (await (await saved).json()).data;
    expect(verifiedPoint.verified_latitude).not.toBe(15.864);
    await expect(page.getByRole('dialog', { name: 'Save municipal response?' })).toHaveCount(0);
    if (status === 'under_verification') await expect(detail.locator('.detail-badges .status')).toHaveClass(`status ${status}`);
  }
  await expect(detail.getByRole('heading', { name: 'Municipal response' })).toHaveCount(0);
  await expect(detail.getByRole('article', { name: 'Public preview · verified incident' }).locator('[aria-current="step"]')).toHaveText(/Closed/);
  const community = await browser.newContext({ baseURL });
  try {
    const map = await community.newPage();
    await useStableBaseMap(map);
    await map.goto('/?view=map');
    await map.getByRole('combobox', { name: 'Map hazard category', exact: true }).selectOption('tree');
    const marker = map.locator('.map-pin').filter({ visible: true }).and(map.getByRole('button', { name: 'Fallen tree: Fallen tree report', exact: true })).first();
    await marker.focus();
    const preview = map.getByRole('tooltip').filter({ hasText: 'Fallen tree report' });
    await expect(preview).toContainText('Closed');
    await marker.press('Escape');
    await expect(preview).toHaveCount(0);
    await marker.hover();
    const image = preview.getByRole('img', { name: 'Reported hazard at the incident site', exact: true });
    await expect.poll(() => image.evaluate((element: HTMLImageElement) => element.naturalWidth)).toBeGreaterThan(0);
    await marker.click();
    const communityReport = map.getByRole('dialog', { name: 'Hazard report', exact: true });
    await expect(communityReport).toContainText(reports[0].reference_number);
    const progress = communityReport.getByRole('region', { name: 'Resolution progress', exact: true });
    await expect(progress.locator('[aria-current="step"]')).toContainText('Closed');
    await expect(progress.getByText('The crew is clearing the road.', { exact: true })).toBeVisible();
    await expect(progress.locator('time')).toHaveCount(6);
    await expect(communityReport).not.toContainText('Municipal test transition');
    await expect(communityReport).not.toContainText('Synthetic Emergency Responder');
  } finally {
    await community.close();
  }
  await detail.getByRole('button', { name: 'Close dialog' }).click();
  await accountOption(page, 'Log out');
  await page.getByRole('dialog', { name: 'Sign out?' }).getByRole('button', { name: 'Sign out', exact: true }).click();
  await expect(page.locator('.header-account')).toContainText('Community guest');
  await signIn(page, email, password);
  await page.getByRole('button', { name: 'Open notifications', exact: true }).click();
  await expect(page.locator('.notification-row')).toHaveCount(6);
  await page.getByRole('button', { name: 'Mark all read' }).click();
  await expect(page.locator('.notification-row.unread')).toHaveCount(0);
  await page.locator('.notification-row').first().click();
  await expect(detail.locator('.detail-badges .status')).toHaveText('Closed');
  await expect(detail.locator('.location-evidence')).toContainText(verifiedPoint!.verified_latitude.toFixed(6) + ', ' + verifiedPoint!.verified_longitude.toFixed(6));
  await expect(detail.getByRole('img', { name: 'Resolution evidence photo 1' })).toBeVisible();
  await detail.getByRole('button', { name: 'Close dialog' }).click();
  await accountOption(page, 'My profile');
  await page.getByLabel('Name', { exact: true }).fill('Updated Workflow Citizen');
  await page.getByRole('button', { name: 'Save profile', exact: true }).click();
  await page.getByRole('dialog', { name: 'Save profile changes?' }).getByRole('button', { name: 'Save profile', exact: true }).click();
  await expect(page.getByText('Profile updated.', { exact: true })).toBeVisible();
  await page.reload();
  await expect(page.locator('.header-account')).toContainText('Updated Workflow Citizen');
  await page.getByRole('button', { name: 'My reports', exact: true }).click();
  await page.getByRole('button', { name: /Unverified deletion test hazard/ }).click();
  await expect(detail.getByRole('button', { name: 'Delete unverified report' })).toBeVisible();
  await detail.getByRole('button', { name: 'Delete unverified report' }).click();
  await page.getByRole('dialog', { name: 'Delete this report?' }).getByRole('button', { name: 'Delete report', exact: true }).click();
  await expect(detail).toHaveCount(0);
  await expect(page.locator('tbody')).not.toContainText('Unverified deletion test hazard');
  const deleted = await request.get(`${origin}/api/reports/${reports[1].id}`, { headers: { Accept: 'application/json', Authorization: `Bearer ${token}` } });
  expect(deleted.status()).toBe(404);
  expect(errors).toEqual([]);
});
test('barangay staff and emergency responders can finish their handoffs on a phone', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(105000);
  seedOperationsStaff();
  const origin = `http://127.0.0.1:${process.env.HAZARD_API_PORT || '18000'}`;
  const email = `handoff-${Date.now()}@example.test`;
  const password = 'isolated-handoff-citizen-password';
  const registration = await request.post(`${origin}/api/auth/register`, { data: { ...policyAcceptance, name: 'Handoff Citizen', email, password } });
  expect(registration.ok()).toBe(true);
  verifyReporterFixture(email);
  await page.goto('/');
  const bytes = await page.evaluate(() => {
    const canvas = document.createElement('canvas');
    canvas.width = canvas.height = 25;
    return canvas.toDataURL('image/png').split(',')[1];
  });
  const title = `Synthetic phone handoff ${Date.now()}`;
  const submitted = await request.post(`${origin}/api/reports`, {
    headers: { Authorization: `Bearer ${(await registration.json()).token}` },
    multipart: {
      category_id: 'tree', title, description: 'Synthetic hazard for the operations browser check.', address: 'Test Road',
      barangay: 'Anambongan', severity: 'high', selected_latitude: '15.864', selected_longitude: '120.399',
      location_source: 'manual', location_confirmed: '1',
      'photos[0]': { name: 'fixture.png', mimeType: 'image/png', buffer: Buffer.from(bytes, 'base64') },
    },
  });
  expect(submitted.status()).toBe(201);
  const report = (await submitted.json()).data;
  const phone = await browser.newContext({ baseURL, viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true });
  try {
    const local = await phone.newPage();
    await useStableBaseMap(local);
    await local.goto('/');
    await signIn(local, 'barangay_official@munialert.test', process.env.E2E_CITIZEN_PASSWORD!);
    await expect(local.getByRole('heading', { name: 'Barangay reports', exact: true })).toBeVisible();
    await local.getByRole('button', { name: 'Open notifications', exact: true }).click();
    await local.getByRole('dialog', { name: 'Notifications', exact: true }).getByRole('button', { name: new RegExp(report.reference_number) }).click();
    const field = local.getByRole('dialog', { name: 'Hazard report' });
    await expect(field.getByRole('link', { name: /Get directions/ })).toBeVisible();
    await expect(field.getByRole('button', { name: /Verify and accept/ })).toHaveCount(0);
    await field.getByLabel('What did you find?').selectOption('confirmed');
    await field.getByRole('textbox', { name: 'On-site findings', exact: true }).fill('The synthetic barangay official observed the incident at the registered site.');
    await field.getByRole('checkbox', { name: 'I visited the incident location.' }).check();
    const sendCheck = field.getByRole('button', { name: 'Send field check' });
    await captureWalkthrough(sendCheck.locator('xpath=ancestor::section[1]'), 'field');
    await sendCheck.click();
    await expect(field.getByText('Field check sent to Municipal Admin.')).toBeVisible();
    await expect.poll(() => field.evaluate(element => element.scrollWidth <= element.clientWidth + 1)).toBe(true);
    await field.screenshot({ path: 'test-results/incident-field-check-phone.png' });
  } finally { await phone.close(); }

  const admin = await adminApiToken(request, origin);
  const headers = { Authorization: `Bearer ${admin}` };
  await reviewIncidentImagesApi(request, origin, admin, report.id);
  const verified = await request.post(`${origin}/api/admin/reports/${report.id}/verify`, {
    headers,
    data: { confirmed_happened: true, method: 'barangay_field_check', verification_note: 'The verified site matches the field findings and reviewed evidence.', verified_latitude: 15.864, verified_longitude: 120.399 },
  });
  expect(verified.ok()).toBe(true);
  const responders = await request.get(`${origin}/api/admin/responders`, { headers });
  expect(responders.ok()).toBe(true);
  const responder = (await responders.json()).find((item: { name: string }) => item.name === 'Synthetic Emergency Responder');
  expect(responder).toBeTruthy();
  const assigned = await request.patch(`${origin}/api/reports/${report.id}`, {
    headers, data: { status: 'assigned', severity: 'high', department_id: report.department.id, assigned_responder_id: responder.id, note: 'Synthetic response assigned.' },
  });
  expect(assigned.ok()).toBe(true);

  const responsePhone = await browser.newContext({ baseURL, viewport: { width: 320, height: 780 }, isMobile: true, hasTouch: true });
  try {
    const crew = await responsePhone.newPage();
    await useStableBaseMap(crew);
    await crew.goto('/');
    await signIn(crew, 'responder@munialert.test', process.env.E2E_CITIZEN_PASSWORD!);
    await expect(crew.getByRole('heading', { name: 'Assigned incidents', exact: true })).toBeVisible();
    await crew.getByRole('button', { name: 'Open notifications', exact: true }).click();
    await crew.getByRole('dialog', { name: 'Notifications', exact: true }).getByRole('button', { name: new RegExp(report.reference_number) }).click();
    const detail = crew.getByRole('dialog', { name: 'Hazard report' });
    await detail.getByLabel('Response note').fill('The crew is heading to the incident.');
    const startResponse = detail.getByRole('button', { name: 'Mark as responding' });
    await captureWalkthrough(startResponse.locator('xpath=ancestor::section[1]'), 'response');
    await startResponse.click();
    await expect(detail.getByText('Response update saved.')).toBeVisible();
    await detail.getByLabel('Response note').fill('The synthetic crew secured the road.');
    await detail.getByRole('button', { name: 'Mark as resolved' }).click();
    await expect(detail.getByText('Resolution recorded.', { exact: false })).toBeVisible();
    await expect.poll(() => detail.evaluate(element => element.scrollWidth <= element.clientWidth + 1)).toBe(true);
    await detail.screenshot({ path: 'test-results/incident-response-phone.png' });
  } finally { await responsePhone.close(); }
});

test('dashboard actions and an urgent report stay current across open admin and reporter sessions', async ({ page, request, browser, baseURL }) => {
  test.setTimeout(100000);
  const origin = `http://127.0.0.1:${process.env.HAZARD_API_PORT || '18000'}`;
  const email = `live-workflow-${Date.now()}@example.test`;
  const password = 'isolated-live-workflow-password';
  const registration = await request.post(`${origin}/api/auth/register`, {
    headers: { Accept: 'application/json' }, data: { ...policyAcceptance, name: 'Live Workflow Citizen', email, password },
  });
  expect(registration.status()).toBe(201);
  const { token } = await registration.json();
  verifyReporterFixture(email);

  await useStableBaseMap(page);
  await page.goto('/');
  await signIn(page, 'admin@munialert.test', process.env.E2E_ADMIN_PASSWORD!);
  await expect(page.getByRole('heading', { name: /Magandang/ })).toBeVisible();
  const owner = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true });
  try {
    const mobile = await owner.newPage();
    await useStableBaseMap(mobile);
    await mobile.goto('/');
    await signIn(mobile, email, password);
    await mobile.getByRole('button', { name: 'More navigation', exact: true }).click();
    await mobile.locator('.sidebar nav').getByRole('button', { name: 'My reports', exact: true }).click();
    await expect(mobile.getByRole('heading', { name: 'No reports found' })).toBeVisible();

    const photo = await mobile.evaluate(() => {
      const canvas = document.createElement('canvas');
      canvas.width = canvas.height = 16;
      return canvas.toDataURL('image/png').split(',')[1];
    });
    const hazard = await request.post(`${origin}/api/reports`, {
      headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
      multipart: {
        category_id: 'tree', title: 'Urgent live tracking fixture', description: 'Synthetic urgent incident used only during browser verification.',
        address: 'Fixture Road', barangay: 'Anambongan', severity: 'critical', assistance_needed: '1',
        selected_latitude: '15.864', selected_longitude: '120.399', location_source: 'manual', location_confirmed: '1',
        'photos[0]': { name: 'hazard.png', mimeType: 'image/png', buffer: Buffer.from(photo, 'base64') },
      },
    });
    const { data: report, errors } = await hazard.json();
    expect(hazard.status(), JSON.stringify(errors ?? {})).toBe(201);
    await mobile.getByRole('button', { name: 'Refresh reports', exact: true }).click();
    await page.getByRole('button', { name: /Review reports/ }).click();
    const adminRow = page.getByRole('row').filter({ hasText: report.reference_number });
    await expect(adminRow).toContainText('Immediate help requested');
    const post = adminRow.getByRole('button', { name: `Create post for ${report.reference_number}`, exact: true });
    await expect(post).toBeDisabled();

    const track = mobile.getByRole('button', { name: `Track report ${report.reference_number}`, exact: true });
    await track.click();
    const ownerDialog = mobile.getByRole('dialog', { name: 'Hazard report', exact: true });
    const tracking = ownerDialog.getByRole('region', { name: 'Report tracking', exact: true });
    await expect(tracking).toContainText('Submitted');

    await adminRow.getByRole('button', { name: `View report ${report.reference_number}`, exact: true }).click();
    const adminDialog = page.getByRole('dialog', { name: 'Hazard report', exact: true });
    const adminDraft = adminDialog.getByLabel('Response update');
    await adminDraft.fill('Draft waiting for municipal coordination.');
    const saved = await page.evaluate(async ({ id }) => {
      const csrf = document.cookie.split('; ').find(item => item.startsWith('XSRF-TOKEN='))!.slice(11);
      const result = await fetch('/api/reports/' + id, {
        method: 'PATCH',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-XSRF-TOKEN': decodeURIComponent(csrf) },
        body: JSON.stringify({ status: 'under_verification', severity: 'critical', department_id: 'engineering', note: 'Municipal staff are checking the urgent report.' }),
      });
      return result.status;
    }, { id: report.id });
    expect(saved).toBe(200);
    await expect(tracking).toContainText('Under verification');
    await expect(tracking).toContainText('Municipal staff are checking the urgent report.');
    await expect(adminDialog.getByText('Another administrator updated this report.', { exact: false })).toBeVisible();
    await expect(adminDraft).toHaveValue('Draft waiting for municipal coordination.');
    await expect(adminDialog.getByRole('button', { name: 'Save response update', exact: true })).toBeDisabled();
    await adminDialog.getByRole('button', { name: 'Load latest response', exact: true }).click();
    await expect(adminDraft).toHaveValue('Draft waiting for municipal coordination.');

    await adminDialog.getByLabel('Reason for deciding before the barangay field check', { exact: true }).fill('Municipal response is needed before the barangay visit.');
    await adminDialog.getByLabel('Verification method', { exact: true }).selectOption('responder_confirmation');
    await adminDialog.getByLabel('Internal verification notes', { exact: true }).fill('A municipal responder independently checked this fictional incident.');
    await adminDialog.getByRole('checkbox', { name: 'I verified that this incident actually happened.' }).check();
    await adminDialog.getByRole('checkbox', { name: /I accept all remaining incident photos as supporting evidence/ }).check();
    await adminDialog.getByRole('button', { name: 'Verify photos and incident', exact: true }).click();
    await page.getByRole('dialog', { name: 'Accept this verified incident?' }).getByRole('button', { name: 'Accept incident', exact: true }).click();
    await expect(tracking).toContainText('Verified');
    await expect(adminDialog.getByRole('article', { name: 'Public preview · verified incident' })).toBeVisible();
    await adminDialog.getByRole('button', { name: 'Close dialog' }).click();
    await expect(post).toBeEnabled();
    await post.hover();
    await expect(page.getByRole('tooltip').filter({ hasText: /^Create post$/ })).toBeVisible();
    await ownerDialog.getByRole('button', { name: 'Close dialog' }).click();
  } finally {
    await owner.close();
  }
});
