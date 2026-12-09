import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = (p) => readFileSync(new URL('../../src/' + p, import.meta.url), 'utf8');
const exchangeApi = read('features/admin/exchange-rate-admin-api.ts');
const exchangeScreen = read('app/(app)/admin/exchange-rate/index.tsx');
const settingsApi = read('features/admin/system-settings-admin-api.ts');
const screens = {
  'bank-accounts': read('app/(app)/admin/settings/bank-accounts.tsx'),
  documents: read('app/(app)/admin/settings/documents.tsx'),
  turnstile: read('app/(app)/admin/settings/turnstile.tsx'),
  'order-emails': read('app/(app)/admin/settings/order-emails.tsx'),
};
// The exact place where each write control is put behind canManage.
const guardedControls = {
  'bank-accounts': [
    "{canManage?<Card style={styles.card}><Text style={styles.title}>{editing===null?'Novi račun':'Izmena računa'}",
    '{canManage?<View style={styles.actions}><Button variant="secondary" onPress={()=>edit(account)}>Uredi</Button>',
  ],
  documents: ['{canManage?<Button loading={save.isPending} onPress={()=>save.mutate()}>Sačuvaj dokument podešavanja', '{canManage?<><Button variant="secondary" onPress={async()=>{'],
  turnstile: ['{canManage ? <Button loading={mutation.isPending} onPress={() => mutation.mutate()}>Sačuvaj Turnstile'],
  'order-emails': ['{canManage ? <Button loading={save.isPending} onPress={() => save.mutate()}>Sačuvaj e-mail podešavanja'],
};

test('settings screens lock the form unless the server says can_manage is true', () => {
  assert.equal((settingsApi.match(/can_manage\?: boolean/g) ?? []).length, 7, 'three state types and four bank account envelopes');
  for (const [name, source] of Object.entries(screens)) {
    assert.match(source, /can_manage\s?===\s?true/, name + ': strict check, a missing flag means read-only');
    assert.ok(source.includes('samo SuperAdministrator'), name + ': read-only note');
    for (const control of guardedControls[name]) {
      assert.ok(source.includes(control), name + ': write control is rendered only when canManage');
    }
  }
  assert.match(screens.documents, /<TextField key=\{key\} label=\{label\} disabled=\{!canManage\}/);
  assert.match(screens.turnstile, /Switch disabled=\{!canManage\}/);
  assert.match(screens.turnstile, /<TextField label="Site Key" disabled=\{!canManage\}/);
  assert.match(screens['order-emails'], /<TextField label="Dodatni primaoci \(razmak, zarez ili novi red\)" disabled=\{!canManage\}/);
  assert.match(screens['order-emails'], /SelectSheet key=\{key\} label=\{label\} disabled=\{!canManage\}/);
});

test('order e-mail screen, outbox and receivables scan/settings are SuperAdmin-only (PR 355)', () => {
  const helper = read('features/admin/superadmin-only.ts');
  assert.match(helper, /error\.status === 403\) return SUPERADMIN_ONLY_MESSAGE/);
  const isSuper = /role\?\.slug === 'superadmin'/;
  const emails = screens['order-emails'];
  assert.match(emails, /const allowed = can\('system\.manage_settings'\) && bootstrap\?\.user\.role\?\.slug === 'superadmin';/);
  assert.match(emails, /query\.error instanceof ApiError && query\.error\.status === 403/);
  assert.equal((emails.match(/superAdminAwareMessage\(error\)/g) ?? []).length, 2, 'save and outbox actions');
  const hub = read('app/(app)/admin/settings/index.tsx');
  assert.match(hub, isSuper);
  assert.match(hub, /route !== '\/admin\/settings\/order-emails' \|\| isSuperAdmin/);
  const receivables = read('app/(app)/admin/receivables/index.tsx');
  assert.match(receivables, /const isSuperAdmin = bootstrap\?\.user\.role\?\.slug === 'superadmin';/);
  assert.match(receivables, /option\.value !== 'settings' \|\| \(isSuperAdmin && response\.capabilities\.can_update_settings\)/);
  assert.match(receivables, /if \(!isSuperAdmin \|\| !response\.capabilities\.can_update_settings\) return;/);
  assert.match(receivables, /disabled=\{!isSuperAdmin \|\| !response\.capabilities\.can_run_scan\}/);
  assert.equal((receivables.match(/superAdminAwareMessage\(error, 'Poku/g) ?? []).length, 2, 'scan and settings errors');
});

test('exchange rate screen is read-only without the manage capability', () => {
  assert.match(exchangeScreen, /const canManage = data\.capabilities\?\.manage === true;/);
  assert.match(exchangeScreen, /\{canManage \? \(\s*<Button loading=\{mutation\.isPending && mutation\.variables\?\.key === 'manual'\} onPress=\{submitManual\}>/);
  assert.match(exchangeScreen, /\{canManage \? \(\s*<Button\s+variant="secondary"\s+loading=\{mutation\.isPending && mutation\.variables\?\.key === 'automatic'\}/);
  assert.match(exchangeScreen, /\{canManage \? \(\s*<Card style=\{styles\.card\}>\s*<Text style=\{styles\.sectionTitle\}>Refresh \/ Sync Now<\/Text>/);
  assert.equal((exchangeScreen.match(/disabled=\{!canManage\}/g) ?? []).length, 3, 'both text fields and the mode select');
});

test('cancelling the large-change dialog stops quietly without an error message', () => {
  assert.match(exchangeScreen, /onSuccess: \(response, command\) => \{\s*if \(!response\) return;/);
  assert.doesNotMatch(exchangeScreen, /if \(!confirmed\) throw/);
});

test('a rate change over the limit is confirmed by the user and then resent with the flag', () => {
  assert.match(exchangeApi, /EXCHANGE_RATE_CONFIRMATION_CODE = 'exchange_rate_change_requires_confirmation'/);
  assert.match(exchangeApi, /manual: \(rate: number, confirmLargeChange = false\)/);
  assert.match(exchangeApi, /confirmLargeChange \? \{ rate, confirm_large_change: 1 \} : \{ rate \}/);
  const first = exchangeScreen.indexOf('apiAdminExchangeRate.manual(rate)');
  const code = exchangeScreen.indexOf('error.code !== EXCHANGE_RATE_CONFIRMATION_CODE');
  const confirm = exchangeScreen.indexOf('await feedback.confirm(');
  const cancelled = exchangeScreen.indexOf('if (!confirmed) return null;');
  const resend = exchangeScreen.indexOf('apiAdminExchangeRate.manual(rate, true)');
  assert.ok(first > 0 && first < code && code < confirm && confirm < cancelled && cancelled < resend, 'first try without the flag, then code check, dialog, and only then the confirmed resend');
  assert.equal(exchangeScreen.split('apiAdminExchangeRate.manual(rate, true)').length, 2, 'the flag is sent from one place only');
});
