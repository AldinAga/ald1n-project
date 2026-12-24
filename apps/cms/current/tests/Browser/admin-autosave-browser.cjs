'use strict';

/*
 * Settings switches with auto-save (public/assets/js/ux-runtime.js, data-autosave). Author: Ald1n <https://ald1n.com>
 *
 * On the real modules and automation pages of the disposable CI server:
 *   - one click stores the value (checked after a reload) and says "Sačuvano";
 *   - clicks made while a request is running never overlap and the last state wins;
 *   - a failed request puts the switch back and says so;
 *   - half-typed input and switches without data-autosave are not saved along.
 * Every change is put back. Env is the same as admin-confirm-browser.cjs.
 */
const fs = require('node:fs');
const path = require('node:path');

const baseUrl = process.env.ADMIN_VISUAL_BASE_URL;
const fixturesPath = process.env.ADMIN_VISUAL_FIXTURES_PATH;
const nodeRoot = process.env.PLAYWRIGHT_NODE_ROOT;
const browserName = process.env.ADMIN_VISUAL_BROWSER || 'chromium';
if (
  process.env.ADMIN_VISUAL_CI !== '1'
  || baseUrl !== 'http://127.0.0.1:8125'
  || !fixturesPath || !nodeRoot
  || !['chromium', 'webkit'].includes(browserName)
) {
  console.error('HOLD: auto-save test is restricted to loopback disposable CI.');
  process.exit(2);
}
const fixture = JSON.parse(fs.readFileSync(fixturesPath, 'utf8'));
if (fixture.sentinel !== 'ALD1N_ADMIN_VISUAL_CI_SYNTHETIC_ONLY') {
  console.error('HOLD: invalid disposable fixture.');
  process.exit(3);
}
const playwright = require(path.resolve(nodeRoot, 'node_modules/playwright'));

const check = (ok, message) => { if (!ok) throw new Error(message); };
const status = (page, text) => page.locator('[data-a1-autosave]', { hasText: text }).waitFor({ state: 'attached' });

(async () => {
  const browser = await playwright[browserName].launch();
  try {
    const ctx = await browser.newContext({ viewport: { width: 1280, height: 800 }, reducedMotion: 'reduce', bypassCSP: true });
    const page = await ctx.newPage();
    page.setDefaultTimeout(15000);
    await page.goto(baseUrl + '/login');
    const cred = fixture[browserName === 'webkit' ? 'admin_webkit' : 'admin'];
    await page.locator('input[name="login"]').fill(cred.login);
    await page.locator('input[name="password"]').fill(cred.password);
    await page.locator('.auth-login-submit').click();
    await page.waitForURL((url) => url.pathname === '/');

    let running = 0;
    let overlapped = false;
    let posts = 0;
    page.on('request', (r) => { if (r.method() === 'POST') { posts++; if (++running > 1) overlapped = true; } });
    page.on('requestfinished', (r) => { if (r.method() === 'POST') running--; });

    await page.goto(baseUrl + '/admin/settings/modules');
    const toggle = page.locator('input[role="switch"][data-autosave]').first();
    const before = await toggle.isChecked();

    await toggle.click();
    await status(page, 'Sačuvano');
    await page.reload();
    check((await toggle.isChecked()) === !before, 'one click was not stored');

    // The first save is held until all three clicks are made, so the outcome does not depend on server speed.
    let release;
    const held = new Promise((resolve) => { release = resolve; });
    await page.route(`${baseUrl}/admin/settings/modules`, async (route) => {
      if (route.request().method() === 'POST') await held;
      await route.continue();
    });
    posts = 0;
    for (let i = 0; i < 3; i++) await toggle.click();
    const followUp = page.waitForResponse((r) => r.request().method() === 'GET' && posts === 2 && r.url().endsWith('/admin/settings/modules'));
    release();
    await followUp;
    await status(page, 'Sačuvano');
    check(!overlapped, 'two saves of one form overlapped');
    check(posts === 2, `expected the clicks made during a save to go out together, got ${posts} requests`);
    await page.unroute(`${baseUrl}/admin/settings/modules`);
    await page.reload();
    check((await toggle.isChecked()) === before, 'the last state of rapid clicks did not win');

    await page.route(`${baseUrl}/admin/settings/modules`, (route) => (route.request().method() === 'POST'
      ? route.fulfill({ status: 500, contentType: 'application/json', body: '{}' })
      : route.continue()));
    await toggle.click();
    await status(page, 'Izmena nije sačuvana.');
    check((await toggle.isChecked()) === before, 'a failed save left the switch flipped');

    await page.goto(baseUrl + '/admin/settings/automation');
    const hours = page.locator('input[name="automation_unaccepted_order_hours"]');
    const manual = page.locator('input[name="automation_enabled"]');
    const auto = page.locator('input[name="automation_low_stock_enabled"]');
    const saved = { hours: await hours.inputValue(), manual: await manual.isChecked(), auto: await auto.isChecked() };
    await hours.fill(saved.hours === '7' ? '8' : '7');
    await manual.click();
    await auto.click();
    await status(page, 'Sačuvano');
    await page.reload();
    check((await auto.isChecked()) === !saved.auto, 'automation switch was not stored');
    check((await hours.inputValue()) === saved.hours, 'half-typed number was stored');
    check((await manual.isChecked()) === saved.manual, 'a switch without data-autosave was stored');
    await auto.click();
    await status(page, 'Sačuvano');

    console.log(`ok   ${browserName} settings auto-save`);
  } finally {
    await browser.close();
  }
})().catch((error) => {
  console.error(`FAIL ${browserName} settings auto-save: ${error.message.split('\n')[0]}`);
  process.exit(1);
});
