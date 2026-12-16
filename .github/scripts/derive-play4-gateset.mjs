#!/usr/bin/env node
// Author: Ald1n <https://ald1n.com>
// Derives the play4 release gate set (B1241 build, B1242 post-build, play4 attest) from the frozen play3 set
// (B1141, B1142, b1142-m17-play3-aab-attest). Run by hand on the merged source:
//
//   node .github/scripts/derive-play4-gateset.mjs --sha <40 hex merged main commit> --tree <40 hex tree of that commit> \
//        --pr <merged PR> --ci-runs <id,id,...> --cutoff <that PR's merged_at> --remote-code <live versionCode> [--out <repo root>]
//   Run 16.12.2026: --sha fdaef22f989307474836c2285930b93b22a28805 --tree bbe0429e28516560b20377f7883f9827e13e3d20 --pr 440
//        --cutoff 2026-12-16T02:34:57Z --remote-code 32
//        --ci-runs 49696745879,49696745752,49696745873,49696745782,49696745757,49696745855 (PR 440 head runs of the 6 source/native gates)
//
// Every substitution must hit an exact number of times, otherwise the script aborts and writes nothing.
// The 16 KB / ELF / bundletool / certificate checks are copied unchanged. Only identity values move:
//   source SHA/tree, PR number and its CI run ids, runtime play3->play4, expo ~58.1.1->~58.1.3, react-native 0.88.1->0.88.2,
//   remote versionCode gate 29->32 (the new AAB must be 33), cutoff, and the CI guard.
// CI guard change (play3 stayed fail-closed forever): native gates run only on pull_request, so no run ever has head_sha == merge SHA.
//   B1241 now fetches each expected run by id and accepts it when it is completed/success, in this repository, and its head commit
//   has the SAME git tree as the pinned source (identical tree = identical source). The PR must still be merged with merge_commit_sha == SHA.
// The result is a proposal for review: nothing here builds, submits or publishes; B1241 stays manual (workflow_dispatch on main).
import fs from 'node:fs';
import path from 'node:path';

const arg = (n) => { const i = process.argv.indexOf('--' + n); return i > 0 ? process.argv[i + 1] : undefined; };
const sha = arg('sha'), tree = arg('tree'), pr = arg('pr'), runs = (arg('ci-runs') || '').split(',').filter(Boolean);
const cutoff = arg('cutoff'), remote = arg('remote-code');
const out = path.resolve(arg('out') || process.cwd());
const hex40 = /^[0-9a-f]{40}$/;
if (!hex40.test(sha || '') || !hex40.test(tree || '') || !/^[1-9][0-9]*$/.test(pr || '') || !runs.length || runs.some((r) => !/^[1-9][0-9]*$/.test(r)) ||
    !/^[1-9][0-9]*$/.test(remote || '') || Number(remote) <= 29 ||
    !/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\dZ$/.test(cutoff || '') || !Number.isFinite(Date.parse(cutoff)) || Date.parse(cutoff) > Date.now()) {
  console.error('Usage: --sha <40hex> --tree <40hex> --pr <number> --ci-runs <id,id,...> --cutoff <PR merged_at, YYYY-MM-DDTHH:MM:SSZ, not in the future> --remote-code <live versionCode> [--out <dir>]'); process.exit(2);
}
const next = Number(remote) + 1;
const OLD_SHA = '57e74e818b8483d3d3e70b2565f68e6b0153ae7e', OLD_TREE = '1eb17ac3432ac987da973b08bca08663d6e30eda';
const OLD_CUTOFF = '2026-11-24T15:47:18Z', OLD_REMOTE = 29;
const read = (f) => fs.readFileSync(path.join(out, f), 'utf8').replace(/\r\n/g, '\n');

// [from, to, exact count]
function sub(text, rules, label) {
  for (const [from, to, n] of rules) {
    const c = text.split(from).length - 1;
    if (c !== n) throw new Error(`${label}: expected ${n} x ${JSON.stringify(from)}, found ${c}`);
    text = text.split(from).join(to);
  }
  return text;
}
// The whole CI-evidence part of the guard (second curl + node check) is replaced by a by-id, tree-equality check.
function replaceBetween(text, startMarker, endMarker, replacement, label) {
  const s = text.indexOf(startMarker), e = text.indexOf(endMarker);
  if (s < 0 || e < 0 || text.indexOf(startMarker, s + 1) >= 0 || text.indexOf(endMarker, e + 1) >= 0 || e < s) throw new Error(`${label}: guard markers not unique`);
  return text.slice(0, s) + replacement + text.slice(e + endMarker.length);
}
const GUARD_START = `          curl -fsS --retry 2 --retry-delay 2 \\
            -H "Authorization: Bearer $GH_READ_TOKEN" \\
            -H 'Accept: application/vnd.github+json' \\
            "https://api.github.com/repos/AldinAga/ald1n-project/actions/runs?head_sha=`;
const GUARD_END = `B1141_EXACT_PR257_SOURCE_AND_6_OF_6_CI=PASS');
          NODE
`;
const guardNew = `          node - "$RUNNER_TEMP/b1241-pr${pr}.json" <<'NODE'
          const fs=require('node:fs');
          const pr=JSON.parse(fs.readFileSync(process.argv[2],'utf8'));
          const sha=process.env.M17_SOURCE_SHA, tree=process.env.M17_SOURCE_TREE, repo='AldinAga/ald1n-project';
          if(pr.merge_commit_sha!==sha || pr.base?.repo?.full_name!==repo ||
             pr.state!=='closed' || pr.merged_at===null)
            throw Error('HOLD_PR${pr}_SOURCE_CHANGED_NO_BUILD');
          const get=async(p)=>{
            const r=await fetch('https://api.github.com/repos/'+repo+p,{headers:{Authorization:'Bearer '+process.env.GH_READ_TOKEN,Accept:'application/vnd.github+json'}});
            if(!r.ok)throw Error('HOLD_GITHUB_API_'+r.status+'_NO_BUILD');
            return r.json();
          };
          // The native gates run on pull_request only, so the evidence is the PR head runs. They count only when the
          // head commit has exactly the pinned git tree (identical tree = identical source).
          const expected=[${runs.join(',')}];
          const paths=new Set();
          (async()=>{
          for(const id of expected){
            const run=await get('/actions/runs/'+id);
            const commit=await get('/commits/'+run.head_sha);
            if(run.id!==id || run.repository?.full_name!==repo || run.status!=='completed' || run.conclusion!=='success' ||
               commit.commit?.tree?.sha!==tree)
              throw Error('HOLD_EXACT_SOURCE_CI_NOT_SUCCESS_'+id);
            paths.add(run.path);
          }
          if(paths.size!==expected.length)throw Error('HOLD_CI_WORKFLOWS_NOT_DISTINCT');
          console.log('B1241_EXACT_PR${pr}_SOURCE_AND_${runs.length}_OF_${runs.length}_CI_TREE=PASS');
          })().catch((e)=>{console.error(e.message);process.exit(1)});
          NODE
`;
const rename = [['b1142-m17-play3-aab-attest', 'b1242-m17-play4-aab-attest'], ['b1141-m17-sdk58-play3', 'b1241-m17-sdk58-play4'], ['b1142-m17-play3', 'b1242-m17-play4'],
  ['b1141', 'b1241'], ['B1141', 'B1241'], ['b1142', 'b1242'], ['B1142', 'B1242']];
const renameAll = (t) => rename.reduce((a, [f, g]) => a.split(f).join(g), t);

const files = {};
{
  let t = read('.github/workflows/b1141-m17-sdk58-play3-eas27-signed-aab-manual.yml');
  t = replaceBetween(t, GUARD_START, GUARD_END, guardNew, 'b1141');
  files['.github/workflows/b1241-m17-sdk58-play4-eas27-signed-aab-manual.yml'] = renameAll(sub(t, [
    [OLD_SHA, sha, 2], [OLD_SHA.slice(0, 12), sha.slice(0, 12), 1], [OLD_TREE, tree, 1],
    ["'1.0.0-m17-sdk58-play3'", "'1.0.0-m17-sdk58-play4'", 1],
    ["pkg.dependencies?.expo==='~58.1.1'", "pkg.dependencies?.expo==='~58.1.3'", 1],
    ["pkg.dependencies?.['react-native']==='0.88.1'", "pkg.dependencies?.['react-native']==='0.88.2'", 1],
    ['Guard exact PR257 source and 6 successful source/native workflows', `Guard exact PR${pr} source and ${runs.length} successful source/native workflows (same git tree)`, 1],
    ['pulls/257', 'pulls/' + pr, 1], ['pr257', 'pr' + pr, 1],
    [`remote versionCode ${OLD_REMOTE} gate`, `remote versionCode ${remote} gate`, 1], [`REMOTE_CODE_${OLD_REMOTE}`, `REMOTE_CODE_${remote}`, 1],
    [`Number(code)!==${OLD_REMOTE} || !/^(${OLD_REMOTE})$/`, `Number(code)!==${remote} || !/^(${remote})$/`, 1],
    [`HOLD_REMOTE_VERSION_NOT_${OLD_REMOTE}_NO_BUILD`, `HOLD_REMOTE_VERSION_NOT_${remote}_NO_BUILD`, 1],
    [`Date.parse('${OLD_CUTOFF}')`, `Date.parse('${cutoff}')`, 1],
  ], 'b1141'));
}
files['.github/workflows/b1242-m17-play4-aab-postbuild-readonly.yml'] = renameAll(sub(read('.github/workflows/b1142-m17-play3-aab-postbuild-readonly.yml'), [
  [OLD_SHA, sha, 2], [OLD_TREE, tree, 1], ["'1.0.0-m17-sdk58-play3'", "'1.0.0-m17-sdk58-play4'", 1],
  ["pkg.dependencies?.expo!=='~58.1.1'", "pkg.dependencies?.expo!=='~58.1.3'", 1],
  ["pkg.dependencies?.['react-native']!=='0.88.1'", "pkg.dependencies?.['react-native']!=='0.88.2'", 1],
  ['after the play3 AAB build finished', 'after the play4 AAB build finished', 1],
], 'b1142'));
files['.github/scripts/b1242-m17-play4-aab-attest.mjs'] = renameAll(sub(read('.github/scripts/b1142-m17-play3-aab-attest.mjs'), [
  [OLD_SHA, sha, 1], ["'1.0.0-m17-sdk58-play3'", "'1.0.0-m17-sdk58-play4'", 1],
  [`<= ${OLD_REMOTE}`, `<= ${remote}`, 1], [`VERSION_CODE_NOT_GREATER_THAN_${OLD_REMOTE}`, `VERSION_CODE_NOT_GREATER_THAN_${remote}`, 1],
], 'attest'));
files['.github/scripts/b1242-m17-play4-aab-attest.test.mjs'] = renameAll(sub(read('.github/scripts/b1142-m17-play3-aab-attest.test.mjs'), [
  ['./b1142-m17-play3-aab-attest.mjs', './b1242-m17-play4-aab-attest.mjs', 1],
  [`appBuildVersion:'${OLD_REMOTE + 1}'`, `appBuildVersion:'${next}'`, 1], [`receipt.versionCode,${OLD_REMOTE + 1}`, `receipt.versionCode,${next}`, 1],
  [`versionCode:${OLD_REMOTE + 1},`, `versionCode:${next},`, 1],
  [`appBuildVersion:'${OLD_REMOTE}'`, `appBuildVersion:'${remote}'`, 1], [`VERSION_CODE_NOT_GREATER_THAN_${OLD_REMOTE}`, `VERSION_CODE_NOT_GREATER_THAN_${remote}`, 1],
], 'attest test'));
// The B1242 workflow must read exactly the env names the attest writes.
for (const v of ['B1242_BUILD_ID', 'B1242_VERSION_CODE']) {
  if (!files['.github/scripts/b1242-m17-play4-aab-attest.mjs'].includes(v + '=') || !files['.github/workflows/b1242-m17-play4-aab-postbuild-readonly.yml'].includes('$' + v))
    throw new Error('attest/workflow env name mismatch: ' + v);
}
for (const [f, t] of Object.entries(files)) {
  if (/57e74e81|1eb17ac3|play3|PR257|pr257|2026-11-24|~58\.1\.1'|0\.88\.1'/.test(t)) throw new Error(`${f}: a play3 literal survived`);
  if (/b1141|b1142|B1141|B1142/.test(t)) throw new Error(`${f}: an old gate name survived`);
}
for (const [f, t] of Object.entries(files)) {
  fs.mkdirSync(path.dirname(path.join(out, f)), { recursive: true });
  fs.writeFileSync(path.join(out, f), t);
  console.log('WROTE ' + f);
}
console.log('PLAY4_GATESET_DERIVED. Review the diff against b1141/b1142, then run: node --test .github/scripts/b1242-m17-play4-aab-attest.test.mjs');
