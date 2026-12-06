import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const read = (p) => readFileSync(new URL('../../src/' + p, import.meta.url), 'utf8');
const screen = read('app/(app)/admin/user-groups/index.tsx');
const api = read('features/admin/user-groups-admin-api.ts');

test('group record carries can_manage next to can_delete', () => {
  assert.match(api, /can_manage: boolean;/);
  assert.match(api, /can_delete: boolean;/);
});

test('the editor opens only for a group the actor may manage', () => {
  assert.match(screen, /response\.capabilities\.update && group\.can_manage \? <Button[^>]*onPress=\{\(\) => openEdit\(group\)\}/);
});

test('a group the actor may not manage is not labelled as having users', () => {
  assert.match(screen, /!group\.can_manage \? 'Samo SuperAdministrator' : group\.can_delete \? /);
  assert.match(screen, /disabled=\{!group\.can_delete\}/);
});
