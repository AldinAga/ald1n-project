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
const wfDir=path.join(repo,'.github/workflows');
const workflows=fs.readdirSync(wfDir).filter(f=>/\.ya?ml$/.test(f)).map(f=>[f,fs.readFileSync(path.join(wfDir,f),'utf8')]);
const source=fs.readFileSync(path.join(mobile,'scripts/batch528-ci.sh'),'utf8');
test('retired branch-only native CI workflow stays removed, no accidental execution',()=>{
  assert.ok(!fs.existsSync(retiredWorkflow));
  // Retired assertion: trigger limited to audit/build25-native-ci-explicit-trigger-20261009. Replaced by: nothing can start the native script or that trigger branch.
  for(const [f,t] of workflows){
    assert.ok(!t.includes('batch528-ci.sh'),f+' must not run the native audit script');
    assert.ok(!/^\s+- audit\/build25-/m.test(t),f+' must not trigger on audit/build25-* branches');
  }
});
test('retired native workflow artifact upload stays gone, script writes nothing to Play or EAS',()=>{
  // Retired assertion: upload step hard-disabled with if: ${{ false }}. No workflow carries the old evidence artifact now.
  for(const [f,t] of workflows) assert.ok(!t.includes('build25-combined-native-evidence'),f);
  assert.ok(!/eas build|eas submit|google-play-upload/i.test(source));
});
test('cheap offline regressions still run in PR CI before any native work (mobile-source-qa)',()=>{
  // Retired assertion: ordering inside the deleted workflow. Moved: the whole release25 suite runs on every mobile PR, after JDK 17, with no Android SDK step.
  const pkg=JSON.parse(fs.readFileSync(path.join(mobile,'package.json'),'utf8'));
  assert.equal(pkg.scripts['test:release25'],'node --test scripts/release25/*.test.mjs');
  const qa=fs.readFileSync(path.join(wfDir,'mobile-source-qa.yml'),'utf8');
  assert.ok(qa.includes('npm run test:release25'));
  assert.ok(qa.indexOf('actions/setup-java@')>=0&&qa.indexOf('actions/setup-java@')<qa.indexOf('npm run test:release25'));
  assert.ok(!/sdkmanager|batch528-ci/.test(qa));
});
test('native real compiler R8 and lint commands stay in the CI script',()=>{
  assert.ok(source.includes('run lint-release ./gradlew :app:lintRelease'));
  assert.ok(source.includes('run release ./gradlew :ald1n-restore-credentials:compileReleaseKotlin :app:assembleRelease :app:bundleRelease'));
  // Retired workflow pinned Node 22.16.0 and NDK 27.1.12297006; the script keeps the NDK pin and prints the node version.
  assert.ok(source.includes('27.1.12297006'));
  assert.ok(source.includes('run node-version node --version'));
  assert.ok(source.includes('sha256sum "$AAB" > "$OUT/aab-sha256.txt"'));
});
test('direct production release stays blocked',()=>{
  const controller=fs.readFileSync(path.join(mobile,'scripts/build25-release-controller.mjs'),'utf8');
  assert.ok(controller.includes('BUILD25_BLOCKED: Direct production CLI not enabled'));
});
