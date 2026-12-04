import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const dir = path.dirname(fileURLToPath(import.meta.url));
const repo = path.resolve(dir, '../../../../..');
// The push-only ald1n-native-528 workflow was retired; it is archived in tag archive/ald1n-native-528-20261203.
const retiredWorkflow = path.join(repo, '.github/workflows/ald1n-native-528.yml');
const pointer = fs.readFileSync(path.join(repo, 'docs/operations/000-LATEST.md'), 'utf8');
const signatureTest = path.join(dir, 'verify-signature.test.mjs');

test('P1: real signature crypto regressions run in CI after JDK17 with the signing tools checked', () => {
  assert.ok(fs.statSync(signatureTest).isFile());
  // Moved from the retired workflow: the release25 glob (includes verify-signature) now runs in mobile-source-qa.
  const pkg = JSON.parse(fs.readFileSync(path.join(repo, 'apps/mobile/current/package.json'), 'utf8'));
  assert.equal(pkg.scripts['test:release25'], 'node --test scripts/release25/*.test.mjs');
  const qa = fs.readFileSync(path.join(repo, '.github/workflows/mobile-source-qa.yml'), 'utf8');
  const jdk = qa.indexOf('actions/setup-java@');
  const tools = qa.indexOf('for tool in jar keytool jarsigner zip unzip; do');
  const run = qa.indexOf('npm run test:release25');
  assert.ok(jdk >= 0 && tools > jdk && run > tools, 'JDK -> tool check -> release25 suite order');
  assert.ok(qa.includes("java-version: '17'"));
});

test('P2: current B963/B962 operations index supersedes historical Build25 release authority', () => {
  assert.ok(/^# CURRENT(?: B\d+| \d{4}-\d{2}-\d{2} — B\d+)/.test(pointer), 'newest verified status stays first');
  assert.ok(pointer.includes('B962'), 'actual Laravel release evidence remains linked');
  assert.ok(pointer.includes('PR116'), 'reconciled 16KiB branch/CI status remains linked');
  assert.ok(pointer.includes('1.0.0-build17'), 'existing OTA baseline remains explicit');
  assert.ok(pointer.includes('1.5.0-native2'), 'gated native candidate is explicit');
  assert.ok(pointer.includes('SDK58') || pointer.includes('SDK 58'), 'SDK58 HOLD is documented');
  assert.ok(!pointer.startsWith('# Ald1n Operations - CURRENT Build25 Authority (2026-10-09)'));
});

test('P2: historical Build23 instructions must not be presented as current release instructions', () => {
  assert.ok(/^# CURRENT(?: B\d+| \d{4}-\d{2}-\d{2} — B\d+)/.test(pointer));
  assert.ok(pointer.includes('B962'));
  assert.ok(!pointer.slice(0, pointer.indexOf('---')).includes('BUILD25_AUTHORIZED=YES'));
});

test('P1: retired branch-only native CI workflow stays removed (no uploads, no direct production writes)', () => {
  assert.ok(!fs.existsSync(retiredWorkflow));
});
