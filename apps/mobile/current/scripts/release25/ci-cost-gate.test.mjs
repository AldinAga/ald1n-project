import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import {fileURLToPath} from 'node:url';
const dir=path.dirname(fileURLToPath(import.meta.url));
const mobile=path.resolve(dir,'../..');
const repo=path.resolve(mobile,'../../..');
// The push-only ald1n-native-528 workflow was retired; it is archived in tag archive/ald1n-native-528-20261203.
const retiredWorkflow=path.join(repo,'.github/workflows/ald1n-native-528.yml');
const source=fs.readFileSync(path.join(mobile,'scripts/batch528-ci.sh'),'utf8');
test('retired branch-only native CI workflow stays removed, no accidental execution',()=>{
  assert.ok(!fs.existsSync(retiredWorkflow));
});
test('native real compiler R8 and lint commands stay in the CI script',()=>{
  assert.ok(source.includes('run lint-release ./gradlew :app:lintRelease'));
  assert.ok(source.includes('run release ./gradlew :ald1n-restore-credentials:compileReleaseKotlin :app:assembleRelease :app:bundleRelease'));
});
test('direct production release stays blocked',()=>{
  const controller=fs.readFileSync(path.join(mobile,'scripts/build25-release-controller.mjs'),'utf8');
  assert.ok(controller.includes('BUILD25_BLOCKED: Direct production CLI not enabled'));
});
