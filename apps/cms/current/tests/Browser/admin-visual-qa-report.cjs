'use strict';

/*
 * Merges admin-visual-baseline-<browser>.json shards into admin-visual-baseline.json,
 * writes admin-visual-summary.md (also appended to GITHUB_STEP_SUMMARY) and decides the exit code.
 * Author: Ald1n <https://ald1n.com>
 *
 *   node admin-visual-qa-report.cjs <dir-with-shards>
 *
 * Exit 2 when ADMIN_VISUAL_STRICT_MODULES names an unknown module.
 * Exit 1 when a shard reported infrastructure failures, a shard is missing, the cell count differs from
 * pages x widths x themes (or the selection is empty), the overflow self-test is missing, or strict mode applies:
 *   ADMIN_VISUAL_STRICT=1                      every module must have zero recorded violations
 *   ADMIN_VISUAL_STRICT_MODULES=orders,reports only these modules must have zero (a redesigned module is added here)
 */
const fs = require('node:fs');
const path = require('node:path');

const dir = process.argv[2];
if (!dir) { console.error('usage: admin-visual-qa-report.cjs <dir>'); process.exit(2); }
// A browser is one file (admin-visual-baseline-<b>.json) or n shard files (admin-visual-baseline-<b>-<i>of<n>.json).
// Shards of one browser are merged into one object of the old shape, so every check below sees the full browser matrix.
const BROWSERS = ['chromium', 'webkit'];
const dirFiles = fs.readdirSync(dir);
const missing = [];
const shardProblems = [];
const present = [];
for (const b of BROWSERS) {
  const re = new RegExp(`^admin-visual-baseline-${b}(?:-(\\d+)of(\\d+))?\\.json$`);
  const parts = dirFiles.filter((f) => re.test(f)).sort().map((f) => JSON.parse(fs.readFileSync(path.join(dir, f), 'utf8')));
  if (!parts.length) { missing.push(b); continue; }
  const count = parts[0].shard?.count || 1;
  const seen = new Set(parts.map((p) => p.shard?.index || 1));
  if (parts.some((p) => (p.shard?.count || 1) !== count) || seen.size !== parts.length) shardProblems.push(`${b}: shard files disagree on the shard count or repeat an index`);
  for (let i = 1; i <= count; i++) if (!seen.has(i)) missing.push(count > 1 ? `${b} shard ${i}/${count}` : b);
  const pages = parts.flatMap((p) => p.pages || []);
  // The shards together must render exactly the page table of the harness (no page dropped or doubled by the split).
  const all = parts[0].allPages;
  if (all) {
    const got = pages.map((p) => p.key).sort().join(',');
    if (got !== [...all].sort().join(',')) shardProblems.push(`${b}: shards cover ${pages.length} pages, the harness table has ${all.length}`);
  }
  if (count > 1 && !parts.some((p) => p.menuMatrix)) shardProblems.push(`${b}: no shard recorded the dropdown menu matrix`);
  present.push({
    ...parts[0], pages,
    infra_failures: parts.flatMap((p) => p.infra_failures || []),
    determinism: parts.flatMap((p) => p.determinism || []),
    cells: parts.flatMap((p) => p.cells || []), findings: parts.flatMap((p) => p.findings || []),
    selfTests: parts.flatMap((p) => p.selfTests || []),
    menuMatrix: parts.find((p) => p.menuMatrix)?.menuMatrix || null,
  });
}
const MODULES = ['shell', 'dashboard', 'orders', 'products', 'warranties', 'customers', 'reports', 'subagent-sales', 'settings', 'auth', 'error'];
const strictAll = process.env.ADMIN_VISUAL_STRICT === '1';
const strictList = (process.env.ADMIN_VISUAL_STRICT_MODULES || '').split(',').map((s) => s.trim()).filter(Boolean);
const unknownStrict = strictList.filter((m) => !MODULES.includes(m));
if (unknownStrict.length) {
  console.error(`HOLD: ADMIN_VISUAL_STRICT_MODULES has unknown module(s): ${unknownStrict.join(', ')}. Known: ${MODULES.join(', ')}.`);
  process.exit(2);
}
const isStrict = (m) => strictAll || strictList.includes(m);
// Only the desktop cells (1200px and up) of shell-mobile-menu skip by design: the menu toggle is hidden on desktop navigation.
const isExpectedSkip = (c) => c.page === 'shell-mobile-menu' && c.width >= 1200;

const merged = {
  merged_from: present.map((s) => s.browser), missing_shards: missing,
  widths: present[0]?.widths, themes: present[0]?.themes, rules: present[0]?.rules,
  infra_failures: present.flatMap((s) => s.infra_failures),
  determinism: present.flatMap((s) => s.determinism),
  cells: present.flatMap((s) => s.cells), findings: present.flatMap((s) => s.findings),
  selfTests: present.flatMap((s) => (s.selfTests || []).map((t) => ({ browser: s.browser, ...t }))),
};

// Gate problems that are not infrastructure failures: coverage, self-test, unexpected skips.
// Expected cells = pages x widths x themes of the selected set, taken from the harness tables the shard echoes (not from the cells).
const problems = [...shardProblems];
for (const s of present) {
  // Pages may carry their own width list (the shell pages add 360 and 1200); older shards fall back to the global widths.
  const expected = (s.pages || []).reduce((n, p) => n + (p.widths || s.widths || []).length, 0) * (s.themes || []).length;
  const got = s.cells.length;
  if (expected === 0) problems.push(`${s.browser}: empty selection (0 pages, ${(s.widths || []).length} widths, ${(s.themes || []).length} themes), nothing was checked`);
  else if (got !== expected) problems.push(`${s.browser}: ${got} cells recorded, expected ${expected} (pages x widths x themes)`);
  if (!merged.selfTests.some((t) => t.browser === s.browser && t.overflowDetector === true)) problems.push(`${s.browser}: overflow detector self-test missing or failed`);
  if (!merged.selfTests.some((t) => t.browser === s.browser && t.wordDetector === true)) problems.push(`${s.browser}: word gate positive-control self-test missing or failed`);
  if (strictAll || strictList.length) {
    const unexpected = s.cells.filter((c) => c.status.startsWith('skip') && !isExpectedSkip(c));
    if (unexpected.length) problems.push(`${s.browser}: ${unexpected.length} unexpected skipped cell(s), e.g. ${unexpected[0].page} at ${unexpected[0].width}px`);
  }
}
fs.writeFileSync(path.join(dir, 'admin-visual-baseline.json'), JSON.stringify(merged, null, 1));

const sum = (arr, f = (x) => x.count) => arr.reduce((a, x) => a + f(x), 0);
const isContrast = (f) => f.rule === 'color-contrast';
const isOverflow = (f) => f.rule === 'horizontal-overflow';
const isRuntime = (f) => f.rule === 'console-error' || f.rule === 'failed-request';
const isStructural = (f) => !isContrast(f) && !isOverflow(f) && !isRuntime(f);

const L = [];
L.push('## Admin visual QA baseline (NO DEPLOY)');
L.push('');
L.push(`Shards: ${present.map((s) => s.browser).join(', ') || 'none'}${missing.length ? ' (MISSING: ' + missing.join(', ') + ')' : ''}. `
  + `Cells rendered: ${merged.cells.filter((c) => c.screenshot).length} of ${merged.cells.length}. `
  + `Infrastructure failures: ${merged.infra_failures.length}. Recorded violations (nodes/cells): ${sum(merged.findings)}.`);
L.push('');
L.push('### Violations by module (today\'s design)');
L.push('');
L.push('| Module | Pages | Cells | Contrast nodes | Overflow cells | Structural nodes | Console / request | Strict |');
L.push('|---|---:|---:|---:|---:|---:|---:|:-:|');
let strictViolations = 0;
for (const m of MODULES) {
  const cells = merged.cells.filter((c) => c.module === m);
  const f = merged.findings.filter((x) => x.module === m);
  const total = sum(f);
  if (isStrict(m)) strictViolations += total;
  L.push(`| ${m} | ${new Set(cells.map((c) => c.page)).size} | ${cells.length} | ${sum(f.filter(isContrast))} | ${f.filter(isOverflow).length} | ${sum(f.filter(isStructural))} | ${sum(f.filter(isRuntime))} | ${isStrict(m) ? 'yes' : 'no'} |`);
}
// Columns = every width any page uses (shell 360/1200, orders 1440 ...), not only the global four, so no finding falls outside the grid.
const gridWidths = [...new Set([...(merged.widths || []), ...present.flatMap((s) => (s.pages || []).flatMap((p) => p.widths || []))])].sort((a, b) => a - b);
const grid = (title, pred, count) => {
  L.push('', `### ${title}`, '', `| Theme | ${gridWidths.join(' | ')} |`, `|---|${gridWidths.map(() => '---:').join('|')}|`);
  for (const t of merged.themes || []) {
    L.push(`| ${t} | ${gridWidths.map((w) => count(merged.findings.filter((x) => pred(x) && x.theme === t && x.width === w))).join(' | ')} |`);
  }
};
grid('Contrast nodes by theme and width (all pages, both browsers)', isContrast, (a) => sum(a));
grid('Pages with horizontal overflow by theme and width', isOverflow, (a) => a.length);
L.push('', '### Worst rules', '', '| Rule | Nodes / cells |', '|---|---:|');
const byRule = {};
for (const f of merged.findings) byRule[f.rule] = (byRule[f.rule] || 0) + f.count;
for (const [r, n] of Object.entries(byRule).sort((a, b) => b[1] - a[1])) L.push(`| ${r} | ${n} |`);
const menuFindings = merged.findings.filter((f) => f.page === 'shell-menus-open');
if (menuFindings.length) L.push('', '### Open dropdown menus (shell-menus-open)', '', ...menuFindings.slice(0, 12).map((f) => `- ${f.browser} ${f.theme} ${f.rule}: ${f.detail || f.selectors?.[0] || ''}`), ...(menuFindings.length > 12 ? [`- ... and ${menuFindings.length - 12} more in admin-visual-baseline.json`] : []));
if (merged.determinism.length) {
  L.push('', `Determinism self-check (same page rendered twice in one run): ${merged.determinism.map((d) => `${d.page}/${d.browser}=${d.identicalInRun ? 'identical' : 'DIFFERENT'}`).join(', ')}.`);
}
const skipped = merged.cells.filter((c) => c.status.startsWith('skip'));
if (skipped.length) L.push('', `Skipped cells (not applicable): ${skipped.length}, e.g. ${skipped[0].page} at ${skipped[0].width}px.`);
if (merged.infra_failures.length) L.push('', '### Infrastructure failures', '', ...merged.infra_failures.slice(0, 40).map((x) => '- ' + x));
if (problems.length) L.push('', '### Gate problems', '', ...problems.map((x) => '- ' + x));
// Word-integrity gate (owner rule 2026-11-24): a word is never broken mid-word and short-text components never overflow.
// Fails in EVERY module, strict or not, on every page, width and theme; no page is excluded.
const WORD_RULES = ['word-broken', 'short-text-overflow', 'word-gate-control-missing'];
const wordFindings = merged.findings.filter((f) => WORD_RULES.includes(f.rule));
const wordViolations = sum(wordFindings);
L.push('', '### Word integrity gate (all modules, fails the job)', '', `Violations: ${wordViolations} in ${new Set(wordFindings.map((f) => `${f.browser}/${f.page}/${f.width}/${f.theme}`)).size} cells.`);
if (wordFindings.length) {
  L.push('', '| Page (url) | Viewport | Theme | Browser | Rule | Selector and text |', '|---|---:|---|---|---|---|');
  for (const f of wordFindings.slice(0, 120)) L.push(`| ${f.page} (${(f.detail || '').split(' :: ')[0]}) | ${f.width} | ${f.theme} | ${f.browser} | ${f.rule} | ${(f.detail || f.selectors?.[0] || '').split(' :: ').slice(1).join(' :: ').replace(/\|/g, '/')} |`);
  if (wordFindings.length > 120) L.push('', `... and ${wordFindings.length - 120} more in admin-visual-baseline.json`);
}
L.push('', strictAll || strictList.length
  ? `Strict mode: ${strictAll ? 'ALL modules' : strictList.join(', ')}; violations in strict modules: ${strictViolations}.`
  : 'Strict mode: off (baseline run, violations are recorded, not failed).');
const md = L.join('\n') + '\n';
fs.writeFileSync(path.join(dir, 'admin-visual-summary.md'), md);
console.log(md);
if (process.env.GITHUB_STEP_SUMMARY) fs.appendFileSync(process.env.GITHUB_STEP_SUMMARY, md);

const bad = missing.length > 0 || merged.infra_failures.length > 0 || problems.length > 0 || strictViolations > 0 || wordViolations > 0;
process.exit(bad ? 1 : 0);
