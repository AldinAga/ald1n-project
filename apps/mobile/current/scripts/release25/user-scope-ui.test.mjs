import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = (p) => readFileSync(new URL('../../src/' + p, import.meta.url), 'utf8');
const screen = read('app/(app)/admin/users/[id].tsx');
const form = read('features/admin/users-admin-form.tsx');

test('lock message matches the target role', () => {
  assert.match(screen, /user\.role\?\.slug === 'superadmin'/);
  assert.ok(screen.includes('Nalog drugog administratora može da menja samo SuperAdministrator.'));
  assert.ok(screen.includes('Nalog SuperAdministratora može da menja samo SuperAdministrator'));
});

test('self-edit shows role and status read-only and keeps the current role', () => {
  assert.match(screen, /isSelf=\{bootstrap\?\.user\.id === user\.id\}/);
  assert.match(form, /const lockAccess = mode === 'edit' && isSelf;/);
  assert.match(form, /\{lockAccess \? \(/);
  assert.match(form, /initial\?\.role\?\.id/);
});
