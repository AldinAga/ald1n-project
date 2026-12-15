'use strict';

/*
 * Admin confirm-dialog browser test (Chromium or WebKit). Author: Ald1n <https://ald1n.com>
 *
 * Covers the ONE delegated submit handler in public/assets/js/ux-runtime.js (data-confirm-message, shared dialog
 * layouts/partials/confirm-dialog, DES-17) on the destructive admin buttons and on the two data-disable-on-submit
 * forms. Per action, on a real admin page:
 *   1. Cancel (button, Esc, backdrop): the shared alertdialog shows the expected text, focus is inside and returns
 *      to the clicked button, no native confirm() appears, no POST leaves the page, the page is not reloaded
 *      (a window marker survives), and every submit button of the form is still enabled.
 *   2. Accept (same page, same click target): exactly one POST goes out to the expected URL with the expected
 *      fields. Where the form has no disable-on-submit, a probe name/value set on the clicked button
 *      must arrive in the body (event.submitter is preserved).
 * POSTs are intercepted and answered with a stub page, so nothing is mutated and Chromium and WebKit can run
 * in parallel against the same disposable data. Needs seed-admin-confirm-qa.php to have run after the visual seed.
 *
 * Env: ADMIN_VISUAL_CI=1, ADMIN_VISUAL_BASE_URL, ADMIN_VISUAL_FIXTURES_PATH, ADMIN_VISUAL_ARTIFACT_DIR,
 *      PLAYWRIGHT_NODE_ROOT, ADMIN_VISUAL_BROWSER=chromium|webkit.
 */
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.ADMIN_VISUAL_BASE_URL;
const fixturesPath = process.env.ADMIN_VISUAL_FIXTURES_PATH;
const artifactDir = process.env.ADMIN_VISUAL_ARTIFACT_DIR;
const nodeRoot = process.env.PLAYWRIGHT_NODE_ROOT;
const browserName = process.env.ADMIN_VISUAL_BROWSER || 'chromium';
if (
  process.env.ADMIN_VISUAL_CI !== '1'
  || baseUrl !== 'http://127.0.0.1:8125'
  || !fixturesPath || !artifactDir || !nodeRoot
  || !['chromium', 'webkit'].includes(browserName)
) {
  console.error('HOLD: admin confirm test is restricted to loopback disposable CI.');
  process.exit(2);
}
const fixture = JSON.parse(fs.readFileSync(fixturesPath, 'utf8'));
if (fixture.sentinel !== 'ALD1N_ADMIN_VISUAL_CI_SYNTHETIC_ONLY' || !fixture.confirm) {
  console.error('HOLD: invalid disposable fixture (run seed-admin-confirm-qa.php first).');
  process.exit(3);
}
const playwright = require(path.resolve(nodeRoot, 'node_modules/playwright'));
const ids = fixture.ids;
const cf = fixture.confirm;
const PROBE = 'confirm_probe=1';

const failures = [];
const rows = [];

const cases = [
  {
    key: 'order-archive', category: 'Porudžbina: arhiviranje',
    url: `/admin/orders/${ids.order_cancelled}`,
    async open(page) { await page.locator('details[data-order-archive-workspace] > summary').click(); await page.locator('#od-archive-reason').fill('Test razlog arhiviranja'); },
    button: 'details[data-order-archive-workspace] button[data-confirm-message]', message: /^Arhivirati porudžbinu APC-/,
    post: { path: /\/admin\/orders\/\d+\/archive$/, has: ['archive_reason=Test'] },
  },
  {
    key: 'product-archive', category: 'Artikal: arhiviranje',
    url: `/admin/catalog/${cf.product_live}/edit`,
    async open() {},
    button: 'button[form="archive-product"]', message: /^Arhivirati artikal CONFIRM-QA-LIVE\?$/,
    post: { path: new RegExp(`/admin/catalog/${cf.product_live}$`), has: ['_method=DELETE'] },
  },
  {
    key: 'product-purge', category: 'Artikal: trajno brisanje',
    url: `/admin/catalog/${cf.product_live}/edit`,
    async open(page) { await page.locator('details.a1-acc > summary', { hasText: /^Trajno obriši artikal$/ }).click(); await page.locator('input[name="confirmation"][form="purge-product"]').fill('CONFIRM-QA-LIVE'); },
    button: 'button[form="purge-product"]', message: /^Trajno obrisati artikal CONFIRM-QA-LIVE\?/,
    post: { path: new RegExp(`/admin/catalog/${cf.product_live}/purge$`), has: ['_method=DELETE', 'confirmation=CONFIRM-QA-LIVE'] },
  },
  {
    key: 'product-total-purge', category: 'Artikal: total purge',
    url: `/admin/catalog/${cf.product_archived}/edit`,
    async open(page) {
      await page.locator('details.a1-acc > summary', { hasText: /^Trajno obriši SVE tragove artikla$/ }).click();
      await page.locator('textarea[name="total_reason"]').fill('Test razlog');
      await page.locator('input[name="total_confirmation"]').fill('CONFIRM-QA-ARCHIVED');
      await page.locator('input[name="total_irreversible_confirmation"]').fill('TRAJNO OBRIŠI SVE TRAGOVE');
      // The real checkbox is visually hidden behind a styled box; a user clicks the label.
      await page.locator('label.a1-check', { has: page.locator('input[name="total_retention_acknowledged"]') }).click();
      if (!(await page.locator('input[name="total_retention_acknowledged"]').isChecked())) throw new Error('retention checkbox not checked');
    },
    button: 'button[form="total-purge-product"]', message: /^POZOR: Total Product Purge za CONFIRM-QA-ARCHIVED/,
    post: { path: new RegExp(`/admin/catalog/${cf.product_archived}/total-purge$`), has: ['_method=DELETE', 'total_reason=Test'] },
  },
  {
    key: 'bank-account-delete', category: 'Žiro račun: brisanje',
    url: '/admin/settings/bank-accounts',
    async open() {},
    button: `button[form="delete-account-${cf.bank_account}"]`, message: /^Obrisati račun\?$/,
    post: { path: new RegExp(`/admin/settings/bank-accounts/${cf.bank_account}$`), has: ['_method=delete'] },
  },
  {
    key: 'commission-payout', category: 'Provizija: isplata',
    url: '/admin/commissions',
    async open(page) { await page.locator(`[data-process-open="process-${cf.commission}"]`).click(); await page.locator(`#process-${cf.commission}`).waitFor({ state: 'visible' }); },
    button: `#process-${cf.commission} form:has(input[name="status"][value="paid"]) button[type="submit"]`, message: /^Isplatiti 12,50 EUR/,
    post: { path: new RegExp(`/admin/commissions/${cf.commission}/status$`), has: ['status=paid', '_method=PATCH', 'payment_method='] },
  },
  {
    key: 'commission-storno', category: 'Provizija: storno',
    url: '/admin/commissions',
    async open(page) {
      await page.locator(`[data-process-open="process-${cf.commission}"]`).click();
      await page.locator(`#process-${cf.commission} form:has(input[name="status"][value="cancelled"]) textarea[name="note"]`).fill('Test razlog storna');
    },
    button: `#process-${cf.commission} form:has(input[name="status"][value="cancelled"]) button[type="submit"]`, message: /^Stornirati proviziju\?$/,
    post: { path: new RegExp(`/admin/commissions/${cf.commission}/status$`), has: ['status=cancelled', '_method=PATCH', 'note=Test'] },
  },
  {
    key: 'commission-reverse-dialog', category: 'Provizija: storno dijalog (disable-on-submit)',
    url: '/admin/commissions', probe: false,
    async open(page) {
      await page.locator(`[data-process-open="process-${cf.commission}"]`).click();
      await page.locator(`#process-${cf.commission} [data-reverse-open]`).click();
      await page.locator(`#reverse-${cf.commission}`).waitFor({ state: 'visible' });
      await page.locator(`#reverse-${cf.commission} textarea[name="reason"]`).fill('Test razlog storna');
    },
    button: `#reverse-${cf.commission} button[type="submit"]`, message: /^Stornirati proviziju\? Radnja se ne poništava\.$/,
    post: { path: new RegExp(`/admin/commissions/${cf.commission}/reverse$`), has: ['reason=Test', 'idempotency_key='] },
  },
  {
    key: 'commission-default-percent', category: 'Provizija: podrazumevana stopa (disable-on-submit)',
    url: '/admin/commissions', probe: false,
    async open() {},
    button: 'form[action$="/admin/commissions/default-percent"] button[type="submit"]', message: /^Promeniti podrazumevanu stopu provizije/,
    post: { path: /\/admin\/commissions\/default-percent$/, has: ['percent='] },
  },
];

function newContext(browser, storageState) {
  return browser.newContext({
    viewport: { width: 1280, height: 800 }, colorScheme: 'light', reducedMotion: 'reduce',
    locale: 'sr-RS', timezoneId: 'Europe/Belgrade', bypassCSP: true, ...(storageState ? { storageState } : {}),
  });
}

async function login(browser) {
  const ctx = await newContext(browser);
  const page = await ctx.newPage();
  const resp = await page.goto(baseUrl + '/login', { waitUntil: 'load', timeout: 30000 });
  if (!resp || resp.status() !== 200) throw new Error('LOGIN_PAGE HTTP ' + (resp && resp.status()));
  const cred = fixture[browserName === 'webkit' ? 'admin_webkit' : 'admin'];
  await page.locator('input[name="login"]').fill(cred.login);
  await page.locator('input[name="password"]').fill(cred.password);
  await page.locator('.auth-login-submit').click();
  await page.waitForURL((url) => url.origin === baseUrl && url.pathname === '/', { timeout: 15000 });
  const state = await ctx.storageState();
  await ctx.close();
  return state;
}

// Submit buttons that could be left disabled: the clicked one plus every submit button of its form (form= included).
const buttonStates = (page, selector) => page.locator(selector).evaluate((b) => {
  const scope = b.form ? [...b.form.querySelectorAll('button[type="submit"], input[type="submit"]'), ...document.querySelectorAll(`button[form="${b.form.id}"]`)] : [];
  return [b, ...scope].map((el) => el.disabled);
});

async function runCase(ctx, c) {
  const problems = [];
  const bad = (m) => problems.push(m);
  const page = await ctx.newPage();
  page.setDefaultTimeout(15000);
  const posts = [];
  const messages = [];
  let nativeConfirms = 0;
  // DES-17: the shared <dialog id="a1-confirm"> replaced confirm(); a native confirm is a failure. A beforeunload prompt
  // (unsaved-changes guards) must not eat the POST.
  page.on('dialog', (d) => { if (d.type() === 'confirm') nativeConfirms++; (d.type() === 'confirm' ? d.dismiss() : d.accept()).catch(() => {}); });
  const dlg = page.locator('dialog#a1-confirm');
  // Click the button, wait for the shared dialog, record its text, check the a11y contract, then act: 'ok' | 'cancel' | 'esc' | 'backdrop'.
  const ask = async (btn, action) => {
    await btn.click();
    await dlg.waitFor({ state: 'visible' });
    const info = await dlg.evaluate((d) => ({
      modal: d.matches(':modal'), role: d.getAttribute('role'),
      named: !!document.getElementById(d.getAttribute('aria-labelledby'))?.textContent.trim(),
      described: !!document.getElementById(d.getAttribute('aria-describedby'))?.textContent.trim(),
      focusIn: d.contains(document.activeElement), message: document.getElementById(d.getAttribute('aria-describedby')).textContent,
      okLabel: d.querySelector('[data-a1-confirm-ok]').textContent.trim(), cancelLabel: d.querySelector('[data-a1-confirm-cancel]').textContent.trim(),
    }));
    messages.push(info.message);
    if (!info.modal || info.role !== 'alertdialog' || !info.named || !info.described) bad(`${action}: dialog is not a named modal alertdialog ${JSON.stringify(info)}`);
    if (!info.focusIn) bad(`${action}: focus did not move into the dialog`);
    if (info.okLabel !== 'Potvrdi' || info.cancelLabel !== 'Odustani') bad(`${action}: unexpected button labels ${info.okLabel}/${info.cancelLabel}`);
    if (action === 'esc') await page.keyboard.press('Escape');
    else if (action === 'backdrop') await page.mouse.click(2, 2);
    else await dlg.locator(action === 'ok' ? '[data-a1-confirm-ok]' : '[data-a1-confirm-cancel]').click();
    if (action !== 'ok' && (await dlg.evaluate((d) => d.open))) bad(`${action}: dialog still open`);
    if (action !== 'ok' && !(await btn.evaluate((b) => b === document.activeElement))) bad(`${action}: focus did not return to the clicked button`);
  };
  await page.route(`${baseUrl}/**`, (route) => {
    if (route.request().method() === 'POST') {
      posts.push({ url: route.request().url(), body: route.request().postData() || '' });
      return route.fulfill({ status: 200, contentType: 'text/html', body: '<!doctype html><title>stub</title><p>intercepted</p>' });
    }
    return route.continue();
  });
  try {
    const resp = await page.goto(baseUrl + c.url, { waitUntil: 'load', timeout: 30000 });
    if (!resp || resp.status() !== 200) throw new Error(`GET ${c.url} HTTP ${resp && resp.status()}`);
    await page.evaluate(() => { window.__confirmMarker = 'alive'; });
    await c.open(page);
    const btn = page.locator(c.button);
    if ((await btn.count()) !== 1) throw new Error(`expected exactly one button for ${c.button}, found ${await btn.count()}`);
    await btn.scrollIntoViewIfNeeded();
    const withProbe = c.probe !== false;
    if (withProbe) await btn.evaluate((b) => { b.name = 'confirm_probe'; b.value = '1'; });
    const urlBefore = page.url();

    // 1. Cancel (button), then Esc and a backdrop click: all three leave the page untouched and hand focus back.
    await ask(btn, 'cancel');
    await ask(btn, 'esc');
    await ask(btn, 'backdrop');
    if (messages.length !== 3) bad(`cancel: expected 3 dialog openings, got ${messages.length}`);
    else if (!c.message.test(messages[0])) bad(`cancel: unexpected dialog text "${messages[0]}"`);
    if (posts.length !== 0) bad(`cancel: ${posts.length} POST(s) left the page`);
    if (page.url() !== urlBefore) bad(`cancel: URL changed to ${page.url()}`);
    if ((await page.evaluate(() => window.__confirmMarker)) !== 'alive') bad('cancel: the page was reloaded');
    const afterCancel = await buttonStates(page, c.button);
    if (afterCancel.some(Boolean)) bad(`cancel: submit buttons left disabled ${JSON.stringify(afterCancel)}`);

    // 2. Accept on the same page and the same button.
    const [req] = await Promise.all([page.waitForRequest((r) => r.method() === 'POST'), ask(btn, 'ok')]);
    const body = req.postData() || '';
    if (messages.length !== 4) bad(`accept: expected 4 dialog openings in total, got ${messages.length}`);
    if (nativeConfirms !== 0) bad(`${nativeConfirms} native confirm() dialog(s) appeared`);
    if (!c.post.path.test(new URL(req.url()).pathname)) bad(`accept: POST went to ${new URL(req.url()).pathname}`);
    for (const part of c.post.has) if (!body.includes(part)) bad(`accept: body lacks "${part}" (${body.replace(/_token=[^&]*/, '_token=…').slice(0, 200)})`);
    if (withProbe && !body.includes(PROBE)) bad(`accept: clicked button name/value lost (${PROBE} missing)`);
    if (!body.includes('_token=')) bad('accept: CSRF token missing from the body');
    // WebKit reports the request event before the route handler has recorded it; wait for the record, not for time.
    for (let i = 0; i < 40 && posts.length === 0; i++) await new Promise((r) => setTimeout(r, 50));
    if (posts.length !== 1) bad(`accept: expected exactly 1 POST, got ${posts.length}`);
  } catch (e) {
    bad('ERROR ' + e.message.split('\n')[0]);
  } finally {
    await page.close().catch(() => {});
  }
  rows.push({ key: c.key, category: c.category, ok: problems.length === 0, problems });
  for (const p of problems) { failures.push(`${c.key}: ${p}`); console.error(`FAIL ${browserName} ${c.key}: ${p}`); }
  console.log(`${problems.length ? 'FAIL' : 'ok  '} ${browserName} ${c.key}`);
}

// Otkazivanje porudžbine je native <dialog> (ne confirm()): fokus, aria, Esc, obavezan razlog, tačno jedan POST.
async function runOrderCancelDialog(ctx) {
  const problems = [];
  const bad = (m) => problems.push(m);
  const page = await ctx.newPage();
  page.setDefaultTimeout(15000);
  const posts = [];
  let confirms = 0;
  page.on('dialog', (d) => { if (d.type() === 'confirm') confirms++; d.dismiss().catch(() => {}); });
  await page.route(`${baseUrl}/**`, (route) => {
    if (route.request().method() === 'POST') {
      posts.push({ url: route.request().url(), body: route.request().postData() || '' });
      return route.fulfill({ status: 200, contentType: 'text/html', body: '<!doctype html><title>stub</title><p>intercepted</p>' });
    }
    return route.continue();
  });
  try {
    const resp = await page.goto(baseUrl + `/admin/orders/${ids.order}`, { waitUntil: 'load', timeout: 30000 });
    if (!resp || resp.status() !== 200) throw new Error(`GET order HTTP ${resp && resp.status()}`);
    const opener = page.locator('[data-order-cancel-open]');
    const dialog = page.locator('dialog#order-cancel');
    if ((await opener.count()) !== 1) throw new Error(`expected one opener, found ${await opener.count()}`);
    if (await dialog.evaluate((d) => d.open)) bad('dialog is open before the click');
    await opener.click();
    if (!(await dialog.evaluate((d) => d.open && d.matches(':modal')))) bad('dialog is not modal after the click');
    if (!(await dialog.evaluate((d) => !!d.getAttribute('aria-labelledby') && !!document.getElementById(d.getAttribute('aria-labelledby'))))) bad('dialog lacks an accessible name');
    if (!(await dialog.evaluate((d) => d.contains(document.activeElement)))) bad('focus did not move into the dialog');
    // Esc closes and hands focus back to the opener.
    await page.keyboard.press('Escape');
    if (await dialog.evaluate((d) => d.open)) bad('Esc did not close the dialog');
    if (!(await opener.evaluate((b) => b === document.activeElement))) bad('focus did not return to the opener');
    // Reason is required: an empty submit sends nothing.
    await opener.click();
    await dialog.locator('button[type="submit"]').click();
    if (posts.length !== 0) bad('empty reason produced a POST');
    if (!(await dialog.evaluate((d) => d.open))) bad('dialog closed on an empty reason');
    await dialog.locator('[data-order-cancel-close]').first().click();
    if (await dialog.evaluate((d) => d.open)) bad('close button did not close the dialog');
    // Reason entered: exactly one POST and no confirm().
    await opener.click();
    await page.locator('#od-cancel-reason').fill('Test razlog otkazivanja');
    const [req] = await Promise.all([page.waitForRequest((r) => r.method() === 'POST'), dialog.locator('button[type="submit"]').click()]);
    const body = req.postData() || '';
    if (!/\/admin\/orders\/\d+\/cancel$/.test(new URL(req.url()).pathname)) bad(`POST went to ${new URL(req.url()).pathname}`);
    if (!body.includes('reason=Test')) bad('POST body lacks the reason');
    if (!body.includes('_token=')) bad('CSRF token missing from the body');
    if (confirms !== 0) bad(`unexpected confirm() dialogs: ${confirms}`);
    for (let i = 0; i < 40 && posts.length === 0; i++) await new Promise((r) => setTimeout(r, 50));
    if (posts.length !== 1) bad(`expected exactly 1 POST, got ${posts.length}`);
  } catch (e) {
    bad('ERROR ' + e.message.split('\n')[0]);
  } finally {
    await page.close().catch(() => {});
  }
  rows.push({ key: 'order-cancel-dialog', category: 'Porudžbina: otkazivanje (dijalog)', ok: problems.length === 0, problems });
  for (const p of problems) { failures.push(`order-cancel-dialog: ${p}`); console.error(`FAIL ${browserName} order-cancel-dialog: ${p}`); }
  console.log(`${problems.length ? 'FAIL' : 'ok  '} ${browserName} order-cancel-dialog`);
}

(async () => {
  const started = Date.now();
  const browser = await playwright[browserName].launch();
  try {
    const ctx = await newContext(browser, await login(browser));
    for (const c of cases) await runCase(ctx, c);
    await runOrderCancelDialog(ctx);
    await ctx.close();
  } catch (e) {
    failures.push('FATAL ' + e.message.split('\n')[0]);
    console.error('FATAL ' + e.stack);
  }
  await browser.close();
  fs.writeFileSync(path.join(artifactDir, `admin-confirm-${browserName}.json`), JSON.stringify({ browser: browserName, rows, failures }, null, 1));
  console.log(`ADMIN_CONFIRM ${browserName}: cases=${rows.length}/${cases.length + 1}failures=${failures.length} seconds=${Math.round((Date.now() - started) / 1000)}`);
  process.exit(failures.length || rows.length !== cases.length + 1 ? 1 : 0);
})().catch((e) => { console.error('FATAL ' + e.stack); process.exit(1); });
