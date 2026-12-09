import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import path from 'node:path';
import { test } from 'node:test';

const root = path.resolve(import.meta.dirname, '..');
const read = (file) => readFileSync(path.join(root, file), 'utf8');

function between(source, start, end) {
  const from = source.indexOf(start);
  assert.notEqual(from, -1, `missing marker: ${start}`);
  const to = source.indexOf(end, from);
  assert.notEqual(to, -1, `missing marker: ${end}`);
  return source.slice(from, to);
}

test('auth hydration falls back to anonymous when storage or restore throws', () => {
  const block = between(read('src/features/auth/auth-provider.tsx'), 'let active = true;', 'active = false;');
  assert.match(block, /\}\s*catch\s*\{\s*if \(active\) setStatus\('anonymous'\);\s*\}\s*finally/);
});

test('signOut survives a failing server logout and reports it', () => {
  const auth = read('src/features/auth/auth-provider.tsx');
  const block = between(auth, 'const signOut = useCallback', '[clearSession]');
  assert.match(block, /catch/);
  assert.match(block, /clearSession\(\)/);
  assert.match(auth, /signOut: \(\) => Promise<boolean>/);
  assert.match(read('src/app/(app)/(tabs)/account.tsx'), /await signOut\(\)[\s\S]{0,200}feedback\.notify\(/);
});

test('Linking.openURL calls are wrapped in try/catch', () => {
  for (const file of ['src/app/(app)/admin/orders/[id].tsx', 'src/app/(app)/order/[id].tsx', 'src/app/(app)/_layout.tsx']) {
    const source = read(file);
    const calls = source.match(/Linking\.openURL\(/g) ?? [];
    const guarded = source.match(/try\s*\{\s*await Linking\.openURL\([^)]*\);?\s*\}\s*catch/g) ?? [];
    assert.equal(calls.length, 1, file);
    assert.equal(guarded.length, 1, file);
  }
});

test('fire-and-forget refreshBootstrap calls have a catch', () => {
  for (const file of ['src/features/notifications/push-notification-bridge.tsx', 'src/app/(app)/(tabs)/home.tsx']) {
    const source = read(file);
    assert.doesNotMatch(source, /void refreshBootstrap\(\);/, file);
    assert.match(source, /refreshBootstrap\(\)\.catch\(/, file);
  }
});
