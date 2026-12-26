// ALD1N_SHIPMENT_QUICK_ACTIONS_CONTRACT
import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';

const root = path.resolve(import.meta.dirname, '..');
const read = (rel) => fs.readFileSync(path.join(root, rel), 'utf8');

test('quick actions lock double taps and respect the order version', () => {
  const s = read('src/features/admin/order-quick-actions.tsx');
  assert.match(s, /if \(!current \|\| blocked \|\| locked\.current\.has\(orderId\)\) return;/);
  assert.match(s, /locked\.current\.delete\(input\.target\.orderId\)/);
  assert.match(s, /openId\.current === input\.target\.orderId/);
  assert.match(s, /status === 0 && input\.sent \? 'Ishod nije poznat/);
  assert.match(s, /!ship && current\.hasDelivery \?/);
  assert.equal(s.split('feedback.notify(').length - 1, 1, 'only the no-sheet-open path uses a toast');
  assert.match(s, /order_version_token: input\.shown\.version/);
  assert.match(s, /view\(latest\)\.version !== input\.shown\.version/);
  assert.match(s, /status === 409 \?/);
  assert.match(s, /invalidateQueries\(\{ queryKey: adminQueryKeys\.adminOrdersRoot\(\) \}\)/);
});

test('delivery needs its permission and home cards hide without the server route', () => {
  assert.match(read('src/app/(app)/admin/orders/index.tsx'), /canDeliver=\{can\('orders\.confirm_delivery'\)\}/);
  const home = read('src/app/(app)/(tabs)/home.tsx');
  assert.match(home, /can\('orders\.manage'\) \? <ShippingCards \/> : null/);
  assert.match(home, /if \(!summary \|\| query\.isError\) return null;/);
});

test('detail forms take the delivery recipient and the time of opening', () => {
  const s = read('src/features/admin/orders-admin-actions.tsx');
  assert.doesNotMatch(s, /recordText\(customer, 'name'/);
  assert.match(s, /function openShipment\(\)[\s\S]*?setShippedAt\(localDateTimeNow\(\)\)/);
  assert.match(s, /function openCompletion\(\)[\s\S]*?setDeliveredAt\(localDateTimeNow\(\)\)/);
});

test('a push in the foreground refreshes orders and counters', () => {
  assert.match(read('src/features/notifications/push-notification-bridge.tsx'), /\['admin', 'orders'\]/);
});
