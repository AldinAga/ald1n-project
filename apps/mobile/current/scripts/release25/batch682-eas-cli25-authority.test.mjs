// Batch682: exact EAS CLI25 tooling authority; never infer native or production state from a CLI-only update.
import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const mobile = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const root = path.resolve(mobile, '../../..');
const read = (p) => fs.readFileSync(p, 'utf8');
const eas = JSON.parse(read(path.join(mobile, 'eas.json')));
const pkg = JSON.parse(read(path.join(mobile, 'package.json')));
const agents = read(path.join(root, 'AGENTS.md'));
const index = read(path.join(root, 'docs/operations/000-LATEST.md'));
const helper = read(path.join(mobile, 'scripts/submit-android-production.mjs'));
const validator = read(path.join(mobile, 'scripts/validate-project.mjs'));
const app = read(path.join(mobile, 'app.config.js'));

test('EAS27 project authority preserves historical EAS25 source and safe guards without global EAS installs', () => {
  assert.equal(eas.cli.version, '27.11.0');
  assert.equal(eas.cli.appVersionSource, 'remote');
  assert.ok(agents.includes('eas-cli@27.11.0'));
  assert.ok(agents.includes('CI 38862601089'));
  assert.ok(agents.includes('Authenticated production exact-group read on hosting'));
  assert.ok(!agents.includes('EAS_SPEC="eas-cli@24.8.0"'));
  assert.ok(/^# CURRENT(?: B\d+| \d{4}-\d{2}-\d{2} — B\d+)/.test(index));
  assert.ok(index.includes('Android M16') || index.includes('Android 16KB'));
  assert.ok(eas.cli.version === '27.11.0' && agents.includes('eas-cli@27.11.0'));
});

test('SDK58 build wrappers are fail-closed while legacy Build25 submit remains disabled', () => {
  for (const name of ['build:android:preview','build:ios:preview','build:ios:production','build:android:development','build:ios:development','build:ios:simulator']) {
    assert.ok(pkg.scripts[name].includes('node scripts/release27/hold-unaudited-native-build.mjs --platform '), name);
    assert.ok(!pkg.scripts[name].includes('-- eas build '), name);
  }
  assert.equal(pkg.scripts['build:android:production'], 'node scripts/build25-release-controller.mjs');
  assert.equal(pkg.scripts['submit:android:production'], 'node scripts/submit-android-production.mjs');
  assert.ok(!JSON.stringify(pkg.scripts).includes('eas-cli@24.8.0'));
  assert.ok(!JSON.stringify(pkg.scripts).includes('eas-cli@25.0.0'));
  assert.ok(!JSON.stringify(pkg.scripts).includes('eas-cli@latest'));
  assert.ok(helper.includes("const EAS_CLI_VERSION = '27.11.0'"));
  assert.ok(validator.includes("productionSubmitHelper505R.includes(\"const EAS_CLI_VERSION = '27.11.0'\")"));
});

test('Build25 identity and EAS remote app version are untouched', () => {
  assert.equal(pkg.version, '1.0.0');
  assert.equal(eas.build.production.channel, 'production');
  assert.equal(eas.build.production.autoIncrement, true);
  assert.equal(eas.submit.production.android.track, 'production');
  assert.ok(app.includes("'1.0.0-m17-sdk58-play3'") && !app.includes('1.0.0-build17'));
  assert.ok(!app.includes('ALD1N_V15_RELEASE_GATE') && !app.includes('1.5.0-native2'));
  assert.ok(app.includes('com.ald1n.mobile'));
  assert.ok(!JSON.stringify(pkg.scripts).includes('--auto-submit'));
});

test('Report682 production source and old Workspace V2/Build25 forensic pointers remain separate', () => {
  assert.ok(index.includes('B962'));
  assert.ok(index.includes('PR116'));
  assert.ok(index.includes('1.0.0-build17'));
  assert.ok(index.includes('physical') || index.includes('Play'));
  assert.ok(index.includes('Storefront') || index.includes('StoreFront'));
  assert.ok(index.includes('B832'));
});
