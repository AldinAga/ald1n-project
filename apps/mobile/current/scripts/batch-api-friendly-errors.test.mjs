import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { createRequire } from 'node:module';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const require = createRequire(import.meta.url);
const ts = require('typescript');
const root = path.resolve(import.meta.dirname, '..');
const read = (file) => readFileSync(path.join(root, file), 'utf8');

class StubApiError extends Error {
  constructor(status, message = 'Server message', errors = {}) {
    super(message);
    this.status = status;
    this.errors = errors;
  }
  firstFieldError() {
    for (const values of Object.values(this.errors)) if (values[0]) return values[0];
    return null;
  }
}

const module = { exports: {} };
runInNewContext(ts.transpileModule(read('src/lib/api/error-message.ts'), {
  compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
}).outputText, {
  module,
  exports: module.exports,
  Error, // same realm, so instanceof Error works for errors created here
  require(id) {
    if (id === '@/lib/api/client') return { ApiError: StubApiError };
    throw new Error('Unexpected imported module: ' + id);
  },
});
const { friendlyApiErrorMessage, retirementErrorMessage } = module.exports;

test('account retirement: 403 names SuperAdministrator, 422 shows the server validation message', () => {
  assert.equal(
    retirementErrorMessage(new StubApiError(403, 'This action is unauthorized.'), 'x'),
    'Samo SuperAdministrator može povući nalog.',
  );
  assert.equal(
    retirementErrorMessage(new StubApiError(422, 'm', { confirmation: ['Potvrda mora biti OBRISI.'] }), 'x'),
    'Potvrda mora biti OBRISI.',
  );
  assert.equal(retirementErrorMessage('boom', 'fallback'), 'fallback');
  const screen = read('src/app/(app)/admin/users/[id].tsx');
  assert.ok(screen.includes("retirementErrorMessage(error, 'Proveri stanje naloga"));
  assert.ok(screen.includes('personal_data_erased_after_days'));
});

test('account retirement: 422 wrong password and 429 throttle show the server message', () => {
  assert.equal(
    retirementErrorMessage(new StubApiError(422, 'm', { current_password: ['Lozinka nije ispravna.'] }), 'x'),
    'Lozinka nije ispravna.',
  );
  assert.equal(
    retirementErrorMessage(new StubApiError(429, 'Previše pokušaja. Pokušaj ponovo za 60 sekundi.'), 'x'),
    'Previše pokušaja. Pokušaj ponovo za 60 sekundi.',
  );
});

test('account retirement: retire sends confirmation, reason and password; the screen gates and clears them', () => {
  const apiModule = { exports: {} };
  const calls = [];
  runInNewContext(ts.transpileModule(read('src/features/admin/users-admin-api.ts'), {
    compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 },
  }).outputText, {
    module: apiModule,
    exports: apiModule.exports,
    require(id) {
      if (id === '@/lib/api/client') return { apiRequest: (url, init) => { calls.push({ url, init }); return Promise.resolve({}); } };
      return {};
    },
  });
  apiModule.exports.apiAdminUsers.retire(7, { reason: 'Odlazak iz firme', current_password: 'tajna-lozinka' });
  assert.equal(calls.length, 1);
  assert.equal(calls[0].url, 'admin/users/7/retirement');
  assert.equal(calls[0].init.method, 'POST');
  assert.deepEqual({ ...calls[0].init.body }, {
    confirmation: 'OBRISI',
    reason: 'Odlazak iz firme',
    current_password: 'tajna-lozinka',
  });

  const screen = read('src/app/(app)/admin/users/[id].tsx');
  assert.ok(screen.includes('secureTextEntry'));
  assert.ok(screen.includes('maxLength={500}'));
  assert.ok(screen.includes('retirementReason.trim().length < 5'));
  assert.ok(screen.includes("retirementPassword === ''"));
  assert.ok(screen.includes("onSettled: () => setRetirementPassword('')"));
  // the password never reaches a log or the toast
  assert.ok(!/console\.\w+\([^)]*retirementPassword/.test(screen));
  assert.ok(!/message:[^\n]*retirementPassword/.test(screen));
});

test('self-service deletion screen has no hard-coded 14 days', () => {
  const screen = read('src/app/(app)/account/delete.tsx');
  assert.ok(!screen.includes('14 dana'));
  assert.ok(screen.includes('posle {DELETION_GRACE_DAYS} dana'));
});

test('422 on delivered_at explains the not-in-the-future rule in Serbian', () => {
  const error = new StubApiError(422, 'The given data was invalid.', {
    delivered_at: ['The delivered at field must be a date before or equal to now.'],
  });
  assert.equal(friendlyApiErrorMessage(error, 'x'), 'Datum isporuke ne može biti u budućnosti. Izaberi trenutak do sada.');
});

test('403 explains missing access in Serbian instead of the raw server text', () => {
  assert.equal(
    friendlyApiErrorMessage(new StubApiError(403, 'This action is unauthorized.'), 'x'),
    'Nemate pristup ovom zapisu. Moguće je da pripada drugom području rada.',
  );
});

test('other errors keep the previous behaviour', () => {
  assert.equal(friendlyApiErrorMessage(new StubApiError(422, 'm', { qty: ['Količina je obavezna.'] }), 'x'), 'Količina je obavezna.');
  assert.equal(friendlyApiErrorMessage(new StubApiError(500, 'Greška servera'), 'x'), 'Greška servera');
  assert.equal(friendlyApiErrorMessage(new Error('Offline'), 'x'), 'Offline');
  assert.equal(friendlyApiErrorMessage('boom', 'fallback'), 'fallback');
});

test('order action toast and the shared ErrorState use the friendly mapping', () => {
  const actions = read('src/features/admin/orders-admin-actions.tsx');
  assert.ok(/title: 'Akcija nije uspela',\s*message: friendlyApiErrorMessage\(error,/.test(actions));
  assert.ok(read('src/components/ui/states.tsx').includes('friendlyApiErrorMessage(error, '));
});
