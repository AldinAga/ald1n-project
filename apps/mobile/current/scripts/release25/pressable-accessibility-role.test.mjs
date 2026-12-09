import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const files = [
  'admin/customer-portal/[userId].tsx',
  'admin/customer-portal/conversations/[id].tsx',
  'admin/customer-portal/index.tsx',
  'admin/inventory/index.tsx',
  'after-sales/[id].tsx',
  'after-sales/create/[orderId].tsx',
  'devices.tsx',
  'notification-settings.tsx',
  'portal/messages/[id].tsx',
];

// Returns the opening tag of every <Pressable ...> (braces tracked so "=>" does not end the tag).
function openingTags(source) {
  const tags = [];
  for (let at = source.indexOf('<Pressable'); at !== -1; at = source.indexOf('<Pressable', at + 1)) {
    let depth = 0;
    let end = at;
    for (; end < source.length; end += 1) {
      const ch = source[end];
      if (ch === '{') depth += 1;
      else if (ch === '}') depth -= 1;
      else if (ch === '>' && depth === 0) break;
    }
    tags.push(source.slice(at, end + 1));
  }
  return tags;
}

for (const file of files) {
  test(`${file}: every Pressable declares an accessibilityRole`, () => {
    const source = readFileSync(new URL(`../../src/app/(app)/${file}`, import.meta.url), 'utf8');
    const tags = openingTags(source);
    assert.ok(tags.length > 0, 'no Pressable found');
    for (const tag of tags) assert.match(tag, /accessibilityRole=/, tag.slice(0, 120));
  });
}

test('list rows that wrap a Card announce a label', () => {
  const read = (f) => readFileSync(new URL(`../../src/app/(app)/${f}`, import.meta.url), 'utf8');
  for (const f of ['admin/customer-portal/index.tsx', 'admin/customer-portal/[userId].tsx', 'admin/inventory/index.tsx']) {
    for (const tag of openingTags(read(f))) {
      if (/key=\{(user|conversation)\.id\}|onPress=\{onPress\}/.test(tag)) assert.match(tag, /accessibilityLabel=/, f);
    }
  }
});
