// Rules only: private cache cleanup, retry policy, https-only URLs, store link allowlist, logout hygiene.
import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';
import ts from 'typescript';

const read = (file) => readFileSync(new URL('../../src/' + file, import.meta.url), 'utf8');
function load(file, globals = {}) {
  const js = ts.transpileModule(read(file), { compilerOptions: { module: ts.ModuleKind.CommonJS, target: ts.ScriptTarget.ES2022 } }).outputText;
  const exports = {};
  runInNewContext(js, { exports, Error, ...globals });
  return exports;
}

test('private cache cleanup deletes only known private file prefixes', () => {
  class File { constructor(name) { this.name = name; this.deleted = false; } delete() { this.deleted = true; } }
  class Directory { constructor(name) { this.name = name; this.deleted = false; } delete() { this.deleted = true; } }
  const entries = [
    'admin-audit-1.csv', 'data-quality-1.json', 'order-private-x.pdf', 'warranty-7-W.pdf', 'after-sales-7-a.pdf',
    'field-work-7-a.pdf', 'admin-order-5.pdf', 'sku-original-slika-1.jpg', 'notadmin-1.csv', 'Admin-1.csv', 'ExpoUpdates',
  ].map((name) => new File(name));
  const folder = new Directory('admin-folder');
  entries.push(folder);
  entries.push({ name: 'admin-fake.csv', delete() { throw new Error('not a File'); } });
  const { clearPrivateFileCache } = load('lib/file-cache-cleanup.ts', {
    require: () => ({ File, Directory: class { list() { return entries; } }, Paths: { cache: 'file:///cache' } }),
  });
  clearPrivateFileCache();
  const deleted = entries.filter((e) => e.deleted).map((e) => e.name);
  assert.deepEqual(deleted, ['admin-audit-1.csv', 'data-quality-1.json', 'order-private-x.pdf', 'warranty-7-W.pdf',
    'after-sales-7-a.pdf', 'field-work-7-a.pdf', 'admin-order-5.pdf']);
  assert.equal(folder.deleted, false);
});

test('private cache cleanup swallows listing and delete errors', () => {
  class File { constructor(name, fail) { this.name = name; this.fail = fail; this.deleted = false; } delete() { if (this.fail) throw new Error('locked'); this.deleted = true; } }
  const files = [new File('admin-a.csv', true), new File('admin-b.csv', false)];
  const run = (list) => load('lib/file-cache-cleanup.ts', {
    require: () => ({ File, Directory: class { list() { return list(); } }, Paths: { cache: 'x' } }),
  }).clearPrivateFileCache();
  run(() => files);
  assert.equal(files[1].deleted, true);
  assert.doesNotThrow(() => run(() => { throw new Error('unreadable'); }));
});

test('query retry skips HTTP 4xx ApiError and keeps bounded retries otherwise', () => {
  const { shouldRetryQuery } = load('lib/api/query-retry.ts');
  const api = (status) => Object.assign(new Error('x'), { name: 'ApiError', status });
  for (const status of [400, 401, 404, 422, 499]) assert.equal(shouldRetryQuery(0, api(status)), false, String(status));
  for (const status of [0, 500, 503]) assert.equal(shouldRetryQuery(0, api(status)), true, String(status));
  assert.equal(shouldRetryQuery(1, api(500)), false);
  assert.equal(shouldRetryQuery(0, new Error('network')), true);
  assert.equal(shouldRetryQuery(2, api(500), 3), true);
  assert.equal(shouldRetryQuery(3, api(500), 3), false);
  assert.equal(shouldRetryQuery(0, null), true);
});

test('product image URL requires https outside development', async () => {
  const run = (dev) => {
    return load('features/catalog/product-image-download.ts', {
      require: (name) => name === 'expo-file-system' ? { Directory: class {}, File: class {}, Paths: {} }
        : name === 'react-native' ? { Platform: { OS: 'android' } }
          : name === './product-image-save-flow' ? { OFFLINE_MESSAGE: 'o', runProductImageSave: async () => ({}) }
            : {},
      URL, __DEV__: dev, fetch: async () => { throw new Error('network'); },
    });
  };
  const input = (originalUrl) => ({ originalUrl, productName: 'a', productSku: 'b', imageNumber: 1 });
  await assert.rejects(run(false).downloadAndShareProductImage(input('http://x.invalid/a.jpg')), /HTTPS/);
  // Development passes the scheme check and fails later, at the (faked) network call.
  await assert.rejects(run(true).downloadAndShareProductImage(input('http://x.invalid/a.jpg')), /^Error: o$/);
  await assert.rejects(run(false).downloadAndShareProductImage(input('https://x.invalid/a.jpg')), /^Error: o$/);
});

test('source contracts: session cleanup, store link allowlist, retry wiring, diagnostic log', () => {
  const auth = read('features/auth/auth-provider.tsx');
  const reauth = auth.slice(auth.indexOf('const requireReauthentication'), auth.indexOf('const finishTokenLogin'));
  assert.match(reauth, /await clearRestoreCredential\(\);\s*await clearSession\(\);/);
  const clear = auth.slice(auth.indexOf('const clearSession'), auth.indexOf('const refreshBootstrap'));
  assert.ok(clear.includes('clearPrivateFileCache()'));
  assert.ok(clear.includes('Notifications.dismissAllNotificationsAsync()'));
  assert.match(auth, /useEffect\(\(\) => \{\s*clearPrivateFileCache\(\);\s*\}, \[\]\);/);

  const shell = read('app/(app)/_layout.tsx');
  assert.ok(!shell.includes('Linking.openURL(platformConfig'));
  assert.ok(shell.includes("url.startsWith('https://play.google.com/') || url.startsWith('market://')"));

  const root = read('app/_layout.tsx');
  assert.ok(root.includes('retry: (failureCount, error) => shouldRetryQuery(failureCount, error)'));
  for (const file of ['app/(app)/order/[id].tsx', 'app/(app)/admin/orders/[id].tsx']) {
    assert.ok(read(file).includes('shouldRetryQuery(failureCount, error, 3)'), file);
  }

  const client = read('lib/api/client.ts');
  assert.ok(client.includes('!/^https:\\/\\//i.test(API_URL) && !(__DEV__ && /^http:\\/\\//i.test(API_URL))'));

  // The phone diagnostic line stays, but only on the failure path.
  const image = read('features/catalog/product-image-download.ts');
  assert.ok(image.indexOf("console.warn('[product-image-cache]'") > image.indexOf('} catch {'));
});
