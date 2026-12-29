# AGENTS.md — Ald1n CMS & Mobile execution guardrails

This file is the canonical working contract for automated/agent-assisted changes in the **Ald1n CMS & Mobile** repository.

Its purpose is practical: prevent repeated recovery batches caused by known CloudLinux, Expo/EAS, Git, shell, validator, and release-environment edge cases.

**Read this file before preparing or executing any batch.** If a historical operation report conflicts with this file, first determine whether the report documents a newer intentional change. Do not silently override a newer approved rule.

Last consolidated: **2026-12-15** (current state refreshed to B1175, cached-configuration rule added; dated batch logs B809 to B1139 retired from this file; every standing rule kept; full history stays in Git and in `docs/operations/`).

## Current state (verify against `main` and `docs/operations/000-LATEST.md` before relying on it)

- Production CMS: **B1197 installed** (2026-12-29 17:00, Report 1171 PASS; PR 534, 536 and 538 through installer PR 535; tree 8846, routes 623, 81 migrations; next installer B1198, next report 1172; rollback `bash $HOME/ald1n-project/incoming/b1197-installer.sh --rollback`). **B1196 installed** (2026-12-29 08:37, Report 1170 PASS; PR 532; first attempt 1169 HOLD). **B1195** (Report 1168) and **B1194** (Report 1167) installed 2026-12-27. **B1193 installed** (2026-12-26 20:38, Report 1166 PASS, EXIT=0; 9 files (1 new, 8 modified, none deleted) for PR 516 (shipment summary API and overdue shipment reminder) through installer PR 519 (main `b1069e93`, payload source `622a794d`); tree 8803 to 8804, routes 622 to 623, 81 migrations and none new; previous layer B1192; next installer B1194, next report 1167; rollback `bash $HOME/ald1n-project/incoming/b1193-installer.sh --rollback`). **B1192 installed** (2026-12-24 13:56, Report 1165 PASS, EXIT=0; 28 files (6 new, 22 modified, none deleted) for PR 507 (settings on/off switches with auto-save), PR 508 (CMS side of the subagent filter), PR 509 (public Meta catalog feed with JPEG images) and PR 510 (sign-in screen with animated background) through installer PR 512 (main `4b2fd501`, payload source `5889e89d`); tree 8797 to 8803, routes 620 to 622, 81 migrations and none new; previous layer B1191; next installer B1193, next report 1166; rollback `bash $HOME/ald1n-project/incoming/b1192-installer.sh --rollback`). **B1191 installed** (2026-12-24 02:45, Report 1164 PASS, EXIT=0; 5 replaced files for PR 500 (cart and shop motion) and PR 503 (sales by subagent report API) through installer PR 505 (main `181483b4`, payload source `b6fb3410`); tree 8797, routes 619 to 620, 81 migrations and none new; previous layer B1190; next installer B1192, next report 1165; rollback `bash $HOME/ald1n-project/incoming/b1191-installer.sh --rollback`). **B1190 installed** (2026-12-23 23:57, Report 1163 PASS, EXIT=0; 3 replaced files for PR 499 (public catalog images revalidate by ETag without cookies) through installer PR 501 (main `c4c075e1`, payload source `2cea8354`); tree 8797, 619 routes, 81 migrations and none new; previous layer B1189; next installer B1191, next report 1164; rollback `bash $HOME/ald1n-project/incoming/b1190-installer.sh --rollback`). **B1189 installed** (2026-12-23 12:49, Report 1162 PASS, EXIT=0; 7 files (5 new, 2 modified) for PR 496 (`/up` is a public status page with 30 day history) through installer PR 497 (main `d634437c`, payload source `5f8c1ae5`); tree 8792 to 8797, 619 routes, 81 migrations and none new; previous layer B1188; next installer B1190, next report 1163; rollback `bash $HOME/ald1n-project/incoming/b1189-installer.sh --rollback`). **B1188 installed** (2026-12-23 02:44, Report 1161 PASS, EXIT=0; 20 files (6 new, 14 modified) from PRs 488 to 493 through installer PR 494 (main `3076ece9`, payload source `1a71de60`); tree 8786 to 8792, routes 615 to 619, 81 migrations and none new; previous layer B1187; The first run (report 1160, 02:40) was a preflight HOLD with no mutation because it started inside the window reserved for the scheduled daily backup; next installer B1189, next report 1162; rollback `bash $HOME/ald1n-project/incoming/b1188-installer.sh --rollback`). **B1187 installed** (2026-12-22 15:41, Report 1159 PASS, EXIT=0, main `145f772c`, payload source `311cdf00`, tree 8786, 615 routes, 81 migrations and none new; 1 modified file (`admin/dictionary/index.blade.php`), 0 new, for PR 485 (field library search matches only name and slug); previous layer B1186; next installer B1188, next report 1160; rollback `bash $HOME/ald1n-project/incoming/b1187-installer.sh --rollback`). **B1186 installed** (2026-12-21 23:27, Report 1158 PASS, EXIT=0, main `334a8d25`, payload source `743c95f4`, tree 8786, 615 routes, 81 migrations and none new; 7 files, 3 new and 4 modified, for PR 481 (product type page) and PR 482 (specification field library); no migration, vendor or config change; next installer B1187, next report 1159; rollback `bash $HOME/ald1n-project/incoming/b1186-installer.sh --rollback`). **B1185 installed** (2026-12-20 23:53, Report 1157 PASS, tree 8782 to 8783, 615 routes, 81 migrations and none new; 2 files for PR 477: new `config/trustedproxy.php` and changed `bootstrap/app.php`, so the client IP is trusted only from Cloudflare ranges; no `.env`, composer or vendor change, shop state unchanged; next report 1158; rollback `bash $HOME/ald1n-project/incoming/b1185-installer.sh --rollback`). **B1184 installed** (2026-12-18 19:34, Report 1156 PASS, tree 8777 to 8782, 615 routes, 81 migrations and none new; 19 files, 5 new and 14 replaced, for PR 474: MCP product tools `product_update`, `product_specifications_set`, `product_images_manage` and `product_archive`, 20 tools in total, `notify` and `status` when creating a product, automatic downsizing of images; next report 1157; rollback `bash $HOME/ald1n-project/incoming/b1184-installer.sh --rollback`). **B1183 installed** (2026-12-18, Report 1155 PASS, tree 8777, 615 routes, 81 migrations and none new; 9 files for PR 471: new MCP tools `product_create` and `product_images_add`, 16 tools in total; next report 1156). **B1182 installed** (2026-12-17, Report 1154 PASS, tree 8773, 615 routes, 81 migrations and none new; 4 files for the account deletion page, PR 467). **B1181 installed** (2026-12-16, Report 1153 PASS, tree 8773, 615 routes, 81 migrations; Integrations screen). **B1180 installed** (2026-12-16, Report 1152 PASS, tree 8770, 610 routes, 81 migrations; MCP phase 3, PR 461). **B1179 installed** (2026-12-16, Report 1151 PASS, tree 8769, 610 routes, 81 migrations; later than the B1175 detail below; B1176 to B1178 are in `docs/operations/000-LATEST-ARCHIVE.md`). **B1175 installed** (2026-12-15, Report 1147 PASS; first attempt Report 1146 was a preflight HOLD because a cached configuration existed, fixed with `config:clear` and one rerun; payload source main `3f908ccf`, host tree 8745, 609 routes, 81 migrations incl. the nullable `audit_logs.channel` column). Chain under it: B1174 MCP phase 1 (Report 1145, tree 8734, 606 routes; MCP switched on by the owner, read-only, phase 2 writing not started), B1173 (1144), B1172 (1143), B1167 (1140), B1169 (1138), B1168 (1136), B1166 (1135), B1165 (1134), B1164 (1132, 1133), B1163 (1131), B1161 (1128). B1162 rolled itself back (Report 1129 `HOLD_ROLLBACK_INCOMPLETE`, rerun 1130 `HOLD_ROLLED_BACK_OLD_STATE_VERIFIED`) because its web probe returned `OVERLAY_OPCACHE_STATUS_UNAVAILABLE` on the shared account OPcache; B1163 added a bounded wait (about 200 s) for `OVERLAY_OPCACHE_RESTARTING`. Do not rerun B1144 to B1175. Reports 1146 and 1147 are not archived in the repository yet (SHA-256: awaiting archive). The legacy database `icaffeco_cms` was dumped and dropped on 2026-12-01 and the legacy cluster code is gone (PR 297); `MANIFEST-SHA256.txt` and `app:release-integrity` are removed (PR 289).
- Public Storefront is **ON** (live since 2026-11-10). It is controlled by the SuperAdministrator switch at `/admin/settings/public-storefront`; reuse that control, never build a duplicate switch.
- Mobile: Expo SDK 58, React Native 0.88, runtime `1.0.0-m17-sdk58-play4`, Android package `com.ald1n.mobile`, EAS CLI `eas-cli@27.11.0`, Google Play Build 33 publicly released (owner-confirmed 2026-12-22). Latest OTA group `8e563520-6e4f-42a1-8f8d-ffcdbb49c402` (2026-12-23, mobile screens of PR 493, confirmed by the owner on a phone). The OTA for the new sales by subagent screen (PR 503) is not published. The OTA for the mobile filters (PR 508 and 511) is not published. The earlier group `7bb0622b-f4dd-4498-bee8-f29a089e4ce6` (commit `97bfb635`) fixed `expo-file-system` `File.write`: SDK 58 `write` is async, so every `.write(` must be awaited (a static test enforces it). Product image save keeps the folder picker: no `expo-media-library`, no media permissions (a test forbids `MediaLibrary`). Exact versions live in `apps/mobile/current/package.json`, `app.config.js` and `eas.json`.
- The repository is **public** on GitHub: everything committed is world-readable, and the owner does not want it made private (free CI). A PR for a vulnerability that is not yet patched in production must not describe attack steps; keep the title and body to the defensive change.
- **Mobile builds (owner decision 2026-12-03):** `mobile-build.ald1n.com` (the CloudLinux Node app and its `nodevenv`) is retired and will be deleted from cPanel (Setup Node.js App, Delete first; then Domains; then the folder with Skip trash). Native builds run on the owner's PC with `eas-cli@27.11.0`, not on the host.
- **Security work merged 2026-12-02/03** (PRs 305, 306, 307, 308, 309, 315, 316, 317, 320, 322, 323, 324). Standing rules from it:
  - Tenant scoping goes through `OrderAccessService` / `applyManagedScope`; never hand-roll a scope filter.
  - A non-SuperAdmin cannot grant groups or users more permissions than they hold (permission ceiling).
  - Global money settings (bank accounts, exchange rate, order e-mail recipients, Turnstile, document settings) are SuperAdmin-only.
  - Every `fputcsv` call uses `';', '"', ''` and `CsvSafe`.
  - Upload extensions come from the detected MIME (`UploadExtension`), never the client name or MIME.
  - Mutating admin web routes need `throttle:admin-write` (`AdminWebWriteThrottleContractTest`).
  - Restore credentials are deleted wherever API tokens are revoked (`RESTORE_CREDENTIALS_ENABLED=true` on production).

## Standing owner rules (retained from retired dated sections 0ZG to 0)

- **Subagent-driven work (0ZE, permanent).** The coordinator gives each subagent a bounded task, acceptance criteria and an explicit file/branch scope. Keep one active product-source writer; independent investigation and review are read-only. Freeze the exact candidate before a separate subagent reviews its behavior, diff, evidence and security boundaries; the coordinator resolves findings and verifies the final package. Scale delegation to the task, no overlapping writers, no duplicated completed work.
- **ECC skills.** Read only the ECC skills relevant to the change (Laravel TDD/security/verification for CMS; debugging, change-impact, API, database, frontend/accessibility or Mobile guidance when touched). Investigate the observed failure and existing callers before editing. For behavioral fixes keep an expected-reason RED regression, apply the smallest fix, record GREEN and broader checks. Never weaken assertions or release gates to get a pass. Skill examples do not authorize local PHP/Composer/npm/DB/Expo runtimes beyond the pinned environments, new scanners, autonomous loops, paid services, external data uploads or production/provider actions. Report unrun checks honestly. Subagent or ECC approval is not production approval.
- **Do the work, do not narrate it (0).** Read fresh GitHub `main`, this file, `docs/operations/000-LATEST.md`, current evidence and the canonical Drive runbook; then do the available edits, PRs, CI, review and archiving without asking for routine approval. Deliver the verified result or one precise blocker. Involve the owner only when an action genuinely needs their SSH execution on CloudLinux: one tested, self-verifying script under `incoming/`, one copy/paste invocation, then request the numbered `docs/operations` report. Never route around a tool safety block. Autonomy does not waive release gates; fail closed on unresolved evidence.
- **Never stop at conclusions (0C).** When the owner accepts a result or asks for development, finish the task and immediately take the next safe authorized batch in priority order in the same turn. When privileged authorization is genuinely needed, finish all GitHub/CI/isolated preparation, deliver one self-verifying script plus one command, state the exact HOLD, and keep working. Never fake PASS; never bypass production native build, OTA, Play, DDL, destructive or financial gates.
- **One-command noninteractive safe batches (0A).** For read-only audits, isolated QA and narrow source-only repairs already approved as non-production and non-destructive, the operator running the exact reviewed one-line command is the only go-ahead. No typed `APPLY_`/`YES`/digest phrases, no extra `sha256sum`/syntax/preflight commands, no stdin prompts in normal safe batches. The script must verify its own SHA-256, basename and canonical path, syntax, host/source identity, target types/ownership/symlinks, Git hashes, dependencies, rollback feasibility and gates inside itself, tested against tamper, drift and rollback fixtures. On mismatch or insufficient authority: HOLD immediately with an exact blocker and a numbered report. Production and high-risk operations (EAS native production builds, OTA, Play submit, destructive deletion, production DDL/migrations, financial or customer data) keep their separate per-operation gates; an SSH launch is never blanket consent. Never rerun completed historical batches just to remove old interactive confirmations.
- **Android 16 KiB mandate (0E, permanent).** Every native Android APK/AAB build (previews, device-install tests, production) must pass post-build verification of its ACTUAL binary: all packaged 64-bit ELF `PT_LOAD` `p_align >= 16384` with `p_offset`/`p_vaddr` congruence, `zipalign -c -P 16`, verified signatures and SHA-256, and EAS source/profile/version/versionCode/runtime provenance. A signed production AAB additionally needs `bundletool dump config` showing `PAGE_ALIGNMENT_16K` and every generated split/standalone APK verified, plus the correct Play upload signer. Real-device acceptance needs `adb shell getconf PAGE_SIZE` = 16384 and a native Google Credential Manager success/cancel/error/restart/logout matrix. Source/Gradle tests, npm tags or older receipts cannot substitute. Without a signed 16 KiB binary the state is HOLD: no PASS claim, no OTA/Play, no auto-submit, no 4 KiB fallback, no skipped ELF/ZIP test, no simulator-only waiver. The SDK58 gate is `apps/mobile/current/scripts/release27/signed-16kb-sdk58-aab-gate.mjs` (`PASS_SIGNED_AAB_BINARY_GATE_ONLY`); the older `release25/signed-16kb-aab-release-gate.mjs` is pinned to v1.5 and must not be reused. Obtain the next `versionCode` from authenticated production EAS/Google Play, never assume it. Each billable production native build and each Play submission needs its own approval; no unconditional trigger, duplicate dispatch or retry on unknown outcome.
- **Accepted-milestone and Play-vs-preview boundary (0D).** Owner-accepted milestones are never reset to SKIP by a stale summary; accepted functional milestones are not code completion, and newly written code still needs its own source/host/owner acceptance. A working preview APK is a device smoke test, not 16 KiB kernel, Google OAuth or Play evidence; the preview package `com.ald1n.mobile.preview` is distinct from production `com.ald1n.mobile`. Never submit a preview APK, reuse the v1.5 AAB gate for SDK58, or call source-only green CI an accepted release.
- **Owner-run host work.** The owner uploads by manual upload/SSH; never control FileZilla. Provide exact files and canonical destination paths, or one tested integrity-checking SSH command under the incoming/report rules. Manual-upload ZIPs (0T) contain only explicitly approved payload files with entry paths relative to `/home/icaffeco/ald1n-project`, preserving subdirectories, with no enclosing delivery folder, no flattening, no absolute/drive paths, traversal, backslashes or duplicates, each entry verified against its approved SHA-256, and no secrets, `.env`, DB dumps or caches; sidecar manifests must not create unintended files in the extraction tree. A ready ZIP is not evidence of hosting application; record application only after owner confirmation. Packaging is not permission to deploy, flip flags or run migrations.
- **Numbering and checkpoints (0Z).** Finish publishing a numbered delivery checkpoint BEFORE exposing its executable ZIP/link to the operator, and do not allocate another numbered coordinator checkpoint while that operator batch runs. After receipt, resolve fresh `main` plus every known local/owner report. Never rename or delete old evidence as a silent fix; document duplicate-prefix errata instead.
- **Retained private data and backups.** The retained original release is a permanent private-data dependency: no delete, move or prune, and future backups must include the real private targets, not only current symlinks (0ZC). Preserve dirty host Git, private `.env`/storage/uploads and custom `.htaccess`. The owner-attested working backup `backup174-offsite-main807f4bc8.tar.gpg` (saved locally and on Drive) is credited: do not reopen historical backup audits, Drive searches or restore replays, and do not create, prune or delete backups incidentally (0W). A skipped owner-attested fact stays `NOT_ATTESTED`, never an invented PASS (0ZB).
- **Usage budget.** Read actual account usage through the read-only limit tool, not token estimates. Never purchase credits or consume a reset without explicit separate approval, and never mistake budget permission for release authorization. Older percentage ceilings (20/50/70/80/90) are retired; follow the owner's current instruction.
- **Merchant settings and registration (0U, 0N).** The existing CMS terms of sale, privacy, shipping price/conditions and contact email are final approved content: do not re-ask and do not silently replace them with environment defaults. This is not permission to forge a policy approval digest, approve a sender, flip flags or skip security/backup/UAT gates. NEW public purchases require a registered, authenticated Kupac with the existing active/non-retired/verified-email/activation/tracked-session guards. Mandatory signup fields are `first_name`, `last_name`, address, city, phone and email; keep privacy acceptance, Turnstile, approved sender and one-time activation; do not add postal code or another mandatory field. There are no old orders without accounts: no legacy anonymous-order or receipt compatibility path and no new anonymous capabilities. Public browsing and cart may stay anonymous; checkout and private order access stay bound to the registered owner. Never ask for passwords to verify a decision.
- **Commission (0M).** Automatic commission is 10% of the product price converted to EUR only when no manual amount is entered (omitted/null/blank). A valid positive manual EUR amount overrides it and may be lower or higher than 10%; there is no 10% floor and no fixed 50 EUR ceiling. A manual 0 or negative amount is rejected as input, never read as a request for automatic 10%. Keep the SuperAdministrator-only override, public-retail zero-commission isolation, currencies/rates, identifiers and already-issued order snapshots; never retroactively rewrite money or order data or reintroduce variants.
- **Testing and evidence lessons (0F to 0L, retained).**
  - `git apply` creates untracked files: for an exact-source path census combine `git diff --name-only HEAD -- <scope>` with `git ls-files --others --exclude-standard -- <scope>`. Never weaken a path census to pass CI.
  - `php artisan route:list --json` may show a throttle alias as `Illuminate\Routing\Middleware\ThrottleRequests:<name>`; verify the same exact limiter under either form.
  - Real-browser image acceptance needs a standards-valid PNG and `img.complete` plus `naturalWidth`/`naturalHeight` in both Chromium and Firefox; HTTP 200 alone proves nothing.
  - A workflow must pre-validate the repository paths and SHA-256 of every external patch it references before pushing CI; do not report a pre-PHPUnit path failure as a failed Laravel test.
  - `UserRetirementMySqlIntegrationTest` has a hard gate `DB::getDatabaseName() === 'ald1n_retirement_ci'`. Never alter or bypass it, and never point retirement tests at a production or non-disposable schema.
  - QA GRANT validation requires the literal escaped-underscore scope, rejecting wildcards, global privileges, other databases, roles and grant option; never strip scope escapes before comparing. A source fingerprint over an empty or zero-file allowlist is never PASS: demand a non-empty exact census of staged, unstaged and untracked entries.
  - Operations that complete write exactly one final atomic report; a failure before the trusted report path ends in an explicit terminal HOLD. Never infer QA schema emptiness from an absent process or a `RUNNING` placeholder. No new hosting script merely to rerun known probes: write independent negative tests first (scope wildcard, zero-source fingerprint, interrupted process, bad paths, missing extensions, reporting failure, hostile roles). Do not rerun completed B1057 to B1064 or B1068 audits, and never rerun B1065 against a possibly nonempty QA schema; never run `REVOKED-DO-NOT-RUN-*` scripts.
  - Never waive, disable, filter or edit safety-denied B805/B809/B815 tests to turn CI green, and do not report a scoped PASS as global approval. A subset of failing identities is never added to a superset (56 historical B803 identities are part of the larger failing set).
  - Always verify the real refs of any Draft PR before a batch and never treat a Draft head as merged or deployed.
- **Host operations rules (2026-11-28 to 2026-12-01).**
  - Never delete `~/.ald1n-stage`: `~/.ald1n-stage/b1131-ef3f927.6hh7mU` and `~/.ald1n-stage/report-sequence.lock` are required by every installer.
  - Never delete `~/ald1n-project/incoming` or any `docs/operations` file pinned by an installer. The operator report number is the highest existing number plus 1 (the host had 1128 to 1131). Host scratch output in `docs/operations` must not start with a number.
  - Host inode cleanup and every new host script run only through reviewed, dry-run-first scripts (2026-11-30: 162,845 inodes freed). WordPress sites on the account are never touched.
  - The web CAGEFS shell has no `/dev/fd` (no process substitution). The cPanel terminal in the in-app browser accepts keys but not typed text.
  - Installer rollback or HOLD state: rerun the same command once to retry verification, never a second time.
  - No cached configuration before an installer (2026-12-15): `bootstrap/cache/config.php` must not exist on the host when an installer starts, otherwise the preflight returns HOLD (Report 1146, B1175). If it exists, run `config:clear` first, then the installer. Do not rerun B1144 to B1197.
- **Documentation rule (0Q).** Every `000-LATEST.md` update keeps its first line in the existing format `# CURRENT YYYY-MM-DD — B<batch-number> ...` (or `# CURRENT B<batch-number> ...`); three Release25 tests check it. Preflight that line before publishing; never weaken a test or change EAS/release settings to fix a heading.
- **Pending audit.** The final Cloudflare security-audit-skill pass (reviewed upstream `c1c8a8c1471069fb0e188eeaff69b8e8db6564a8`, SKILL blob `92178dad304d3f63e37582a297026a7874e12c62`) has not yet run; keep GitHub-only execution rules and enforce the skill's isolation requirements when it starts.

---

## 1. Repository and runtime authority

Repository:

```text
/home/icaffeco/ald1n-project
```

Primary locations:

```text
CMS:    /home/icaffeco/ald1n-project/apps/cms/current
Mobile: /home/icaffeco/ald1n-project/apps/mobile/current
Docs:   /home/icaffeco/ald1n-project/docs/operations
Incoming executable batches:
        /home/icaffeco/ald1n-project/incoming
```

Production mobile identity:

```text
Display name:    Ald1n CMS
Expo owner:      ald1n
Expo slug:       ald1n-mobile
Expo project ID: d43b3866-6838-4217-a23e-3dc7f2cc76cc
Android package: com.ald1n.mobile
Production API:  https://cms.ald1n.com/api/v1
App version:     1.0.0
Current runtime: 1.0.0-m17-sdk58-play3 (EAS profile m17-sdk58-play-rc, Expo SDK 58, live Play versionCode 31 since 2026-12-01; the earlier play2 runtime was versionCode 29)
No default runtime exists: app.config.js throws HOLD_RUNTIME_IDENTITY_NOT_APPROVED without an approved identity.
```

Current platform baseline:

```text
CMS:    Laravel 13 / PHP 8.4
Mobile: Expo SDK 58 / React Native 0.88 / TypeScript
```

Do not change these identities incidentally inside maintenance, bugfix, documentation, or OTA batches.

---

## 1A. Mandatory operator batch artifacts (project-owner policy, 2026-10-12)

**Permanent rule for EVERY Ald1n CMS/Mobile chat, batch, sub-batch, recovery, QA, CLI/version audit, and agent/operator handoff. Read and enforce it before providing, uploading, generating or running ANY batch execution commands. No implicit exceptions.**

### Operator-delivered and executable scripts — one location ONLY

```text
/home/icaffeco/ald1n-project/incoming
```

- All new or revised operator-facing scripts delivered for manual execution on this hosting (e.g. `.sh`, `.php`, `.mjs`, `.js`, or helper files that are part of that operator batch) must be uploaded/placed in **this exact directory** before execution.
- Every copy/paste execution command MUST refer to `/home/icaffeco/ald1n-project/incoming/<script-name>`, never `$HOME/<script-name>`, a root-level stray script, or an ad-hoc script in the CMS/Mobile source.
- Inspect and verify the script's content, expected SHA-256 and canonical location before running. If it is missing, report HOLD; do not silently fall back to a legacy copy at another path.
- The root `/incoming/` is intentionally Git-ignored: do NOT change `.gitignore`, force-add runtime scripts or perform a broad git sync as a workaround. Tracked application source/test scripts within their actual packages are a different category and must **not** be moved out of their source locations; this policy governs delivered operator-execution artifacts.

### Batch-generated reports and terminal logs — one location ONLY

```text
/home/icaffeco/ald1n-project/docs/operations
```

- Every newly generated post-execution batch report, smoke/QA receipt, full terminal log, failure report, and compatibility-lab result MUST be **created at this exact directory**. Do not save batch reports/logs to `$HOME`, `/tmp`, `incoming`, or unrelated app directories.
- Preserve the existing sequential numeric report prefix rule in section 26: first resolve the highest report number from current GitHub `main` AND any local `docs/operations` reports, then assign the next unused number, without overwriting or reusing old reports. Distinguish **Batch number** from **Report sequence number**.
- A report must capture the exact source SHA/branch, script name and SHA-256, controls executed, real return codes, PASS/FAIL/HOLD gates, mutation status, and any limitations. Terminal output must be visible LIVE and recorded in that report (`tee`; preserve the audited command's RC, not `tee`'s RC).
- For read-only QA, only write the designated operation report into the project working tree. Temporary extraction, npm cache, lock and scratch artifacts go outside the repository as required by section 9 and must not be used as a report destination.
- The GitHub historical report/archive and local current/predecessor retention rules of section 26 remain in force: checkpoint report evidence to GitHub before pruning archived local copies. Never delete uncheckpointed reports.
- If canonical `incoming` or `docs/operations` is unavailable, or the report sequence cannot be established safely, fail CLOSED and explain the blocker; do not invent a different destination.

### Canonical operator invocation (current prospective policy, 2026-10-31)

The owner runs **one** exact command, after the completed script has been placed under canonical `incoming/`:

```bash
bash /home/icaffeco/ald1n-project/incoming/<exact-batch-script>.sh --run
```

The script itself must validate the expected filename/path, embedded integrity/SHA256, host/source state and scoped authorization, and must generate its numbered `docs/operations/` report. **No separate `sha256sum`, `bash -n`, manual setup or typed approval phrase for approved safe batches.** The earlier multi-line/manual-check sample is superseded. For separately gated production/destructive tasks, missing explicit authority remains HOLD; see the "One-command noninteractive safe batches (0A)" rule in the standing owner rules above.


---

## 1B. Immutable CloudLinux/Unlimited.rs execution profile (owner re-confirmed 2026-10-16)

This is an entrypoint rule for EVERY NEW Ald1n chat and operator batch, not an optional reminder.

- Hosting: **Unlimited.rs CloudLinux/cPanel**, restricted shared hosting. Canonical project: `/home/icaffeco/ald1n-project`, Laravel `apps/cms/current`, Expo mobile `apps/mobile/current`.
- Production DB is MariaDB `10.11.19-MariaDB-cll-lve` (owner Report702, 2026-10-17), although Laravel PDO reports `mysql`. Before schema/ENUM DDL, test the exact MariaDB major/minor/patch family separately; MySQL 8.4 CI alone is insufficient. MariaDB quotes literal `COLUMN_DEFAULT` but returns nullable SQL `NULL` as unquoted text `NULL`. On shared hosting, lack of permission to see metadata locks is HOLD, not proof that locks are absent; do not enable global probes or change DB privileges automatically.
- **2026-10-21 PR78 bounded online DDL lesson (source-only CI [39639301065](https://github.com/AldinAga/ald1n-project/actions/runs/39639301065)):** for proposed online ALTERs of existing populated **MariaDB/InnoDB** production tables, do not rely on an unrestricted `Schema::table` that could use a table copy or wait indefinitely. First verify real storage engine and the exact MariaDB version family, then require explicitly supported `ALGORITHM=INSTANT, LOCK=NONE` for the proposed operation and a bounded *session* `lock_wait_timeout` (verified at 5 seconds for the warranty preference column), restoring the previous value after either success or failure. If INSTANT/LOCK=NONE cannot be proven for the target table/operation, **HOLD** rather than silently selecting slower/locking DDL. Before approving a production migration, test a *populated* disposable MariaDB instance and a second connection holding a metadata lock; verify failure within the bound without schema mutation, safe retry, idempotency and preservation of existing rows. For user opt-in/consent columns, default to **OFF** for existing and new users and do not automatically drop a column containing enabled consents on rollback. Passing disposable CI does not attest the CloudLinux-modified MariaDB binary, fresh production backup/restore, or authorize production schema change.
- **2026-10-21 MySQL 8.4 SQL 1221 cross-family rule (PR78 recovery):** Laravel's PDO driver name is `mysql` for **both** MySQL and MariaDB, but their INSTANT DDL lock syntax differs. **MariaDB 10.11** accepts `ALGORITHM=INSTANT, LOCK=NONE`; **MySQL 8.4** rejects this combination with SQL 1221 and requires `ALGORITHM=INSTANT` with its default lock strategy (do not set `LOCK=NONE`). Use the real `SELECT VERSION()` to choose the *exact* separately tested SQL, and fail closed on unknown versions; retain InnoDB preflight and bounded/restored metadata-lock timeout. This is not permission for a slower `COPY`/`INPLACE` fallback. Real MySQL8.4 negative evidence [CI 39639308774](https://github.com/AldinAga/ald1n-project/actions/runs/39639308774), corrected MySQL8.4 **and** MariaDB10.11.19 success [CI 39640326290](https://github.com/AldinAga/ald1n-project/actions/runs/39640326290). No production DDL was run.

- Node: **RETIRED 2026-12-03:** the host Node22 path below (`mobile-build.ald1n.com` nodevenv) is no longer the EAS path; builds run on the owner's PC. Historical value: CloudLinux **Node.js 22** environment `/home/icaffeco/nodevenv/mobile-build.ald1n.com/22/bin/node`; npm CLI `/opt/alt/alt-nodejs22/root/usr/lib/node_modules/npm/bin/npm-cli.js`. Always check these exact executables before use. Do not assume shell `node`/`npm` are resolved. No global npm upgrade (`npm install -g`) and no generic `expo install --fix`; never upgrade npm solely because it prints a notice.
- EAS CLI: pinned `eas-cli@27.11.0` (matches eas.json) invoked through npm exec on the owner's PC (the former host Node22/npm path is retired), subject to the separately approved authenticated production release gates. A CI PASS is not permission to publish OTA, build, or Play submission.
- JDK: JDK **17** is mandatory for native/signature regression tests; on this host `java`, `jar`, `jarsigner`, and `keytool` may be absent from PATH entirely. Check executable availability and real smoke functionality. If unavailable, a verified portable Temurin JDK17 may be installed in private `$HOME/.ald1n-toolchains` with SHA-256 verification, non-root, no global environment edits. Never bypass failed signature tests.
- **Owner UX rule (2026-10-21): do not require or suggest a separate manual `sha256sum` command for ordinary operator batch execution.** File integrity checks, when needed, must be done automatically inside the script and reported without a second operator command. This changes the user-facing workflow, NOT the requirement to protect executable source integrity or release provenance. Give the owner one straightforward invocation from the canonical `incoming/` path.
- **Mandatory CloudLinux delivery review (2026-10-21):** before giving any operator script, statically reject the patterns `<(`, `>(`, `/dev/fd`, `exec > >(`, `done < <(` and any shell process substitution, and run `bash -n` or `sh -n` matching its interpreter. Prior Batch687 and the 2026-10-21 v1.5 batch both failed with `/dev/fd/63`; never repeat this failure. Use `tee` by ordinary pipe with explicit `PIPESTATUS` or a regular report file, not process substitution.
- **Hard banned shell features** on this host: process substitution `<( ... )` / `>( ... )`, reliance on `/dev/fd`, `python3`, and bash fd relay tricks. The 2026-10-16 Batch687 V3 failed at `/dev/fd/63` because its author used `done < <(find ...)` and `exec > >(tee ...)` despite the existing section 10 ban. All future executable scripts MUST pass a static scan for these constructs before delivery, plus `bash -n`.
- Reporting: scripts exclusively under `incoming/`; logs/reports exclusively under `docs/operations/`, sequential prefix determined from GitHub `main` **and** local reports. For terminal logs, use a real named FIFO or normal files with explicit exit-code capture; no fd substitution.
- Preserve dirty/stale host Git trees; source of truth is latest remote `main` and current operations. No blind `git pull`/`reset`/`clean`, automatic overwrite or production rollout. Remote docs-only advancement after an approved application commit must be distinguished from application drift, never silently ignored.
- For CloudLinux-related failures, prefer **one consolidated host audit/recovery batch**, record actual observed versions, paths, RCs and blockers. Do not chain speculative workaround batches.
- **2026-10-21 Report784 recovery — isolated Expo checkout:** `eas whoami` may PASS before app dependencies exist, while `eas project:info` FAILS loading `expo-router` in `app.config.js`. In a **fresh isolated clone** requiring later TypeScript/validator/Android export, run the approved exact Node22/npm10 **lockfile install `npm ci` before any project-scoped EAS command that loads Expo config plugins**. First perform static source/ref/config checks, then install already-required QA dependencies, then run EAS `project:info` and remote-version reads from the isolated app root. Do not run `eas project:info` on the pristine checkout before dependency install and do not re-clone/re-fetch on a recovery that can safely reuse an exact-SHA clean isolate. Do not install packages merely for an unrelated read-only compatibility query. Keep the isolated checkout under `$HOME` **outside** `/home/icaffeco/ald1n-project`; never create `.ald1n-v15-isolated-*` inside the production repo. Report784 already proved EAS account login and exact source SHA; preserve that evidence and resume at the failed stage.

- Production Android baseline until re-attested: app 1.0.0, versionCode 31 (live on Google Play, Expo SDK 58, EAS profile m17-sdk58-play-rc, 16 KB alignment done), runtime 1.0.0-m17-sdk58-play3, production channel, com.ald1n.mobile. The latest OTA group and deployed source must always be reverified before mutation. iOS stays deferred by owner.
- The user expects these rules to be retrieved from GitHub `AGENTS.md` at the **start** of every new Ald1n project chat/batch, together with `docs/operations/000-LATEST.md` and recent reports.

---

## 2. Permanent product rules

These are not optional cleanup targets or legacy TODOs.

- **Product Variants are permanently decommissioned** from active UI, routes, API contracts, services, Mobile types, and operational workflows. Do not restore variant editor/workflows unless explicitly requested by the project owner.
- Mobile cart/order creation remains **product-only**.
- Multiple taps are allowed generally; only active network mutations may use deliberate single-flight/idempotency protection.
- Direct Sale remains available from product detail for authorized users.
- Deferred Direct Sale supports installments and final due date according to the existing server contract.
- Commission remains visible in catalog/product detail where already implemented.
- `Uredi artikal` remains the final admin action on product detail after Direct Sale.
- **Warranty expiry opt-in:** `warranty_expiry_alerts` defaults OFF and is independent of ordinary `warranty_updates`. Preserve strict immutable order-item/order ownership. The owner clarified the future expiry recipient policy on 2026-10-22: originating selling user plus active, individually opted-in SuperAdministrator, with no unrelated recipient or broadcast; see section 29. This narrowly scoped administrator exception is a pending implementation, not evidence that deployed owner-only code already supports it. Historical preference RED/GREEN: [39643629087](https://github.com/AldinAga/ald1n-project/actions/runs/39643629087), [39643826340](https://github.com/AldinAga/ald1n-project/actions/runs/39643826340). Do not activate global/bulk expiry delivery as part of preference wiring.

A batch that unexpectedly reintroduces Product Variants must fail.

---

## 3. CloudLinux Node/npm authority

Do not assume the shell's default `node`, `npm`, or `eas` binaries are the project authority.

**RETIRED 2026-12-03:** `mobile-build.ald1n.com` and its `nodevenv` are being removed; the paths below are historical and builds run on the owner's PC.

Former canonical Node binary:

```bash
NODE_BIN=/home/icaffeco/nodevenv/mobile-build.ald1n.com/22/bin/node
```

Canonical npm CLI:

```bash
NPM_CLI=/opt/alt/alt-nodejs22/root/usr/lib/node_modules/npm/bin/npm-cli.js
```

Use them explicitly:

```bash
"$NODE_BIN" "$NPM_CLI" run typecheck
```

Do not depend on an interactive shell profile, `nvm`, user aliases, or a globally installed `eas` command.

---

## 4. Expo dependency rule on this hosting

### Never use this for dependency repair/install

```bash
expo install --fix
```

On this CloudLinux/NodeJS Selector environment, Expo's internal npm child process can fail when a physical `node_modules` directory is involved.

Approved pattern:

1. Expo may be used for **compatibility checking** such as `expo install --check`.
2. Actual dependency installation/update is performed through the canonical Node/npm CLI path above.
3. Do not create/install `node_modules` merely to perform a release compatibility check.
4. Do not run broad dependency repair commands during unrelated bugfix batches.

---

## 5. EAS CLI authority — critical

Do **not** require or probe for a physical/global `eas` binary as a hard prerequisite.

Canonical pinned EAS CLI version for new repository operations (matches eas.json; the SDK 58 line uses 27.11.0):

```text
eas-cli@27.11.0
```

Upgrade from 24.8.0 to **25.0.0**: exact-source Node 22.16 read-only compatibility [CI 38862601089](https://github.com/AldinAga/ald1n-project/actions/runs/38862601089) PASS (CLI version and Update, republish, channel, project, build and submit help/flag contracts). Upstream [v25.0.0 release notes](https://github.com/expo/eas-cli/releases/tag/v25.0.0) list simulator-preview link sharing as the published breaking change. **Authenticated production exact-group read on hosting with CLI 25: PASS** (owner-executed Report683, 2026-10-16; source `6a02eec0d2a800de7db1996adfdc2fd0e69d0cac`, exact production group `37ae8af0-b950-4549-8476-c960e1350866`, no mutation). The production channel/latest GraphQL mapping was **not** rechecked by Report683 and remains a separate gate for every future EAS publish. Do not install globally, run builds/OTA or modify production as part of this upgrade. Future versions require their own isolated compatibility and fail-closed tests.

Approved invocation (RETIRED 2026-12-03 for the host `$NODE_BIN` path; on the owner's PC use the same pinned spec with the local Node 22 and npm):

```bash
EAS_SPEC="eas-cli@27.11.0"
"$NODE_BIN" "$NPM_CLI" exec --yes --package "$EAS_SPEC" -- eas --version
```

All EAS operations must use this pinned npm-exec path unless the project owner explicitly changes the authority.

### Project-scoped EAS commands must run from the Mobile app root

This is mandatory:

```bash
cd /home/icaffeco/ald1n-project/apps/mobile/current
```

Then run project-scoped commands such as:

```bash
"$NODE_BIN" "$NPM_CLI" exec --yes --package "$EAS_SPEC" -- eas update:list ...
"$NODE_BIN" "$NPM_CLI" exec --yes --package "$EAS_SPEC" -- eas update:view ...
"$NODE_BIN" "$NPM_CLI" exec --yes --package "$EAS_SPEC" -- eas update ...
"$NODE_BIN" "$NPM_CLI" exec --yes --package "$EAS_SPEC" -- eas update:republish ...
```

Do not execute project-scoped EAS commands from the monorepo root.

Known historical failure prevented by this rule: `eas update:list` failed when launched from the monorepo root even though authentication worked.

### Command-specific flag policy for eas-cli@27.11.0

The flags are not uniform across EAS subcommands. Use the behavior proven on this hosting, not a blanket flag template.

- `eas update:view GROUP_ID --json` is the canonical exact-group read. **Do not add `--non-interactive`**: eas-cli 24.7.0 rejects that flag for `update:view`.
- CLI25 help confirms Update/list/channel flag availability, but collection queries are **not** standalone release authority: earlier collection reads failed even under CLI24.8.0. Use exact-group `update:view` and authenticated basic channel/latest GraphQL, and fail closed on ambiguity.
- `eas update ... --environment production --json --non-interactive` and `eas update:republish ... --json --non-interactive` were production-proven under **CLI24.8.0** in Report682. **CLI25 has only read-only compatibility PASS so far**; its first production mutation requires separate release gates and exact-group verification. Expo export warnings about `CI=1` do not prove success/failure; judge real RC and returned update JSON.
- Do not globally install a newer EAS CLI merely because the CLI prints an upgrade notice. Test a new major version through the same pinned npm-exec mechanism in a dedicated read-only compatibility audit first; only then change the canonical pin in this file.

---

### iOS profile credential safety (Batch684, 2026-10-16)

- Before any `npm run build:ios:preview` or `npm run build:ios:production`, execute the project-pinned **read-only** preflight `node scripts/ios-release-readiness.mjs --profile PROFILE` (now in the checked-in iOS build wrappers). No iOS build is authorized merely by a config-only PASS.
- **Batch685 profile split:** the tracked `GoogleService-Info.plist` is used **only** by iOS preview (`com.ald1n.mobile.preview`). iOS production (`com.ald1n.mobile`) and development (`com.ald1n.mobile.development`) must each supply a distinct real Firebase iOS plist through EAS File environment variable `ALD1N_IOS_GOOGLE_SERVICES_FILE` in that profile environment. Use secret/file visibility; never commit a production plist or repurpose preview. Local preflight requires an absolute file path outside the repository. `PASS_CONFIG_ONLY` does not prove remote EAS secret registration, Firebase Console identity or Apple signing. See `apps/mobile/current/docs/IOS-FIRST-BUILD-READINESS.md`.
- `PASS_CONFIG_ONLY` is not evidence of Apple Developer credentials, provisioning, TestFlight delivery, real device login, or notification entitlement. Keep Apple signing and device UAT as separately attested gates. Do not change Build25 Android runtime, native dependencies or production OTA to fix iOS credentials.
- **OWNER-DEFERRED (2026-10-16, until expressly resumed):** do NOT attempt or repeatedly request either (1) Firebase Console registration/download of original production iOS `GoogleService-Info.plist` for `com.ald1n.mobile` in `ald1nmobileapk`, or (2) Expo production EAS File/Secret upload as `ALD1N_IOS_GOOGLE_SERVICES_FILE`. These are intentionally postponed; when the owner later asks what to do, present these exact two instructions. Production iOS remains HOLD and no signing/TestFlight/submission bypass is permitted.
- **Batch686 independent next step:** a separate `ios-simulator` profile inherits **only** preview identity and tracked preview plist (`com.ald1n.mobile.preview`), EAS channel `preview`, `ios.simulator=true`, and `autoIncrement=false`. A simulator .app build needs no Apple Developer account. Validate exact GitHub source, Expo CLI25 identity, TypeScript/Release25/JDK17, immutable Android baseline, config-only iOS preflight and canonical operator receipt **before submitting one EAS cloud simulator build**. Simulator builds are not physical iPhone UAT or TestFlight.
- Liquid Glass remains the final project phase, after functional UAT and the first iOS build.

---

## 6. OTA / Build policy

Before deciding that a native build is required, compare native/runtime-critical files against the active native build source authority.

For JS/TS-only changes compatible with the current runtime:

```text
runtimeVersion = 1.0.0-m17-sdk58-play3
```

(The older runtime 1.0.0-build17 is no longer defined in app.config.js; the live AAB of the previous play2 runtime cannot receive OTA targeting play3.) prefer **EAS Update OTA** instead of a new native build.

Do not create Build18 merely because source code changed.

A new native build is justified only when native/config/dependency/runtime compatibility requires it.

Do not submit to Google Play unless the requested task explicitly requires Play action.

### OTA release pattern

For SDK 58, use the production environment explicitly:

```bash
eas update ... --environment production --non-interactive
```

Recommended safe sequence:

1. Verify source/runtime/config authority.
2. Publish an isolated candidate update.
3. Capture the **candidate group ID directly from `eas update --json`** when possible.
4. Verify that exact group with `eas update:view GROUP_ID --json`.
5. Re-check production authority before promotion.
6. Promote the exact verified candidate with `eas update:republish --group ... --destination-channel production --platform android ...`.
7. Capture the production group from republish JSON.
8. Verify the exact production group with `eas update:view`.
9. Do not use collection/list queries as the only source of truth when an exact-group query is available.

If an EAS collection query is temporarily unavailable but exact-group authority works, do not destroy a valid candidate or republish blindly.

---

### Workspace V2 Build25 OTA release authority (2026-10-12, historical Build25 pointer, not the current runtime)

- Android Build25: versionName 1.0.0, versionCode 25, runtimeVersion 1.0.0-build17, production channel, package com.ald1n.mobile.
- Workspace V2 source SHA: 52850d185d2c26d0a72a26d64520528714fe2f01. Candidate group: 8f27e122-317b-4db1-93a6-9bb95653de26 on workspace-v2-uat-20261012.
- Verified production republish group: 27dd4b5d-63b3-4902-9b0b-5f289076f0e6; Android update 01a12d9b-a56a-75e0-bd8d-be25ed4acb4a. Exact group re-read matched source SHA/runtime/production branch.
- Prior production group / rollback candidate: 3488c7cc-ac63-472d-bd7c-27e5abc677bd (Google Sign-In fix). Re-attest state before any rollback. No automatic rollback.
- Owner confirmed physical Android UAT in conversation; exact device matrix/telemetry not independently documented. Release technically closed, no new build, versionCode increase, or Play submit.
- Operations report: docs/operations/632-WORKSPACE-V2-BUILD25-PRODUCTION-OTA-CLOSURE-20261012.md.

## 7. State-aware recovery — never repeat successful work

Every recovery batch must determine what already succeeded before taking action.

At minimum inspect and record:

```text
SOURCE_MUTATION
COMMIT_CREATED
PUSH_COMPLETED
CANDIDATE_PUBLISHED
CANDIDATE_GROUP_ID
PRODUCTION_PROMOTED
PRODUCTION_GROUP_ID
FAILED_STAGE
```

Rules:

- If source was already committed and pushed, **do not patch/commit the same fix again**.
- If a candidate was already published and verified, reuse its exact group when safe.
- If production was already promoted and only post-validation failed, do not blindly republish or rollback.
- If a preflight failed before mutation, recovery starts from the unchanged source state.
- Bind the exact previous report SHA-256 before recovery so the recovery script proves which state it is continuing from.

Recovery must continue from the last verified state, not restart the whole batch by default.

---

## 8. Git preflight and direct-GitHub-write recovery

Before any source mutation:

```bash
git fetch origin main
```

Record:

```text
BRANCH
LOCAL_HEAD
REMOTE_HEAD
```

Do not immediately mutate when local and remote differ.

### Safe fast-forward policy

If local is behind remote:

1. Confirm local is an ancestor of remote.
2. Confirm local has no unpushed commits.
3. Inspect the exact remote-only commits/files.
4. Confirm the remote delta is expected and safe.
5. Then use:

```bash
git merge --ff-only origin/main
```

Never use a blind `git pull` in a batch.

This is especially important because documentation may be pushed directly through GitHub while the server checkout remains one commit behind.

### Known runtime drift

The following production `.htaccess` runtime drift is historically allowed only when both hashes match exactly:

```text
apps/cms/current/public/.htaccess
file SHA-256: d10ecf0d63f9a8e1bd978a440afcbadb34faf1d24eb899bf2582d1e5c0033cef
diff SHA-256: 8ce9fa55a71768bf711203fcc50be8eec6de26886bbf4852ceb30a97b36958fe
```

If either hash changes, treat it as new drift and stop for review.

Do not stage this known runtime drift unless explicitly requested.

---

## 9. Batch temporary files must stay outside the Git worktree

Do not place runtime scratch directories such as:

```text
.batch123-...
.batch159-...
```

inside `/home/icaffeco/ald1n-project`.

A previous checkpoint batch created its own temp directory inside the repo and then detected its own files as unexpected untracked contamination.

Use an external location, for example:

```bash
TMP_DIR="$HOME/.ald1n-batch${BATCH_NO}-$(date +%Y%m%d-%H%M%S)"
mkdir -p "$TMP_DIR"
```

Locks used only by the batch should also live outside the repository unless they are intentionally tracked project files.

---

## 10. Shell portability rules for this hosting

Batch scripts must be executable through:

```bash
bash /home/icaffeco/ald1n-project/incoming/<script>.sh
```

Permanent restrictions:

- Do not use `python3` in operational batch scripts.
- Do not use `/dev/fd`.
- Do not use process substitution:

```bash
<(command)
>(command)
```

- Use plain ASCII shell command flags.
- Prefer portable temporary files/FIFOs over shell-specific descriptor tricks.

### `set -e`, `ERR`, and expected non-zero return codes

Do not design a batch where an expected `RC=1` can be converted into a fatal error by global `set -e` or an `ERR` trap.

Examples of commands where `1` can be expected/meaningful:

```text
grep    -> no matches
git grep -> no matches
git diff --quiet -> differences exist
```

Capture and classify the return code explicitly.

Recommended pattern:

```bash
set +e
command_here
rc=$?
set -e   # only if this batch intentionally uses errexit

case "$rc" in
  0) ... ;;
  1) ... expected semantic ... ;;
  *) fail ... ;;
esac
```

A simpler and often safer policy for these operational scripts is to avoid global `set -e` entirely and use explicit RC checks for critical commands.

### `set -u` and literal dollar signs

If `set -u` is active, escape literal `$` characters inside double-quoted fingerprints.

Wrong:

```bash
grep -Fq "'automation.'.$type" file.php
```

This expands shell variable `$type` and may abort the script.

Correct:

```bash
grep -Fq "'automation.'.\$type" file.php
```

Or use single quotes where practical.

---

## 11. Terminal logging contract

All operational batches must show detailed progress **live in the terminal** and save the same audit output to the report.

Do not hide important command output only inside temporary files.

Preferred logging helper:

```bash
log() {
  printf '%s\n' "$*" | tee -a "$REPORT"
}
```

For normal commands:

```bash
command 2>&1 | tee -a "$REPORT"
rc=${PIPESTATUS[0]}
```

Always preserve the real command return code rather than `tee`'s return code.

### JSON-producing commands

When stdout must remain valid JSON while also being visible live, do not corrupt stdout by adding prefixes or mixed stderr.

Use separate stdout/stderr capture and, where needed, named FIFOs + `tee` so:

- raw stdout JSON remains parseable,
- stderr remains separate,
- both streams are visible live,
- both are persisted in the report.

No process substitution and no `/dev/fd`.

---

## 12. Validator parsing rules

Never classify a batch as failed simply because the text `FAIL` appears somewhere in validator output.

The valid success summary contains:

```text
Ukupno FAIL: 0
```

Therefore this is forbidden as a success/failure parser:

```bash
grep -Fq 'FAIL' validator.log
```

Use explicit parser rules:

1. Require the exact zero-failure summary.
2. Detect only actual failure lines/structured markers.
3. Treat informational historical text containing `FAIL` as non-fatal.

Do the same for other tools whose success output can contain words such as `error`, `fail`, or `warning` in explanatory text.

---

## 13. Canonical quality gates

### CMS

Canonical full CMS static gate:

```bash
cd /home/icaffeco/ald1n-project/apps/cms/current
php bin/static-check.php
```

Current expected result:

```text
Ukupno: 977, neuspešno: 0   (977 checks verified on main b75f0d45, 2026-11-29; the count grows with new checks, the failure count must stay 0)
```

Do **not** replace this gate with:

```bash
php bin/php-lint.php
```

`php-lint.php` is not equivalent to the canonical static gate.

### Mobile TypeScript

```bash
cd /home/icaffeco/ald1n-project/apps/mobile/current
"$NODE_BIN" "$NPM_CLI" run typecheck
```

Expected: RC 0.

### Mobile validator

```bash
"$NODE_BIN" scripts/validate-project.mjs
```

Expected summary:

```text
Ukupno FAIL: 0
```

### OpenAPI parity

There are exactly three active tracked OpenAPI copies:

```text
apps/cms/current/docs/openapi.yaml
apps/mobile/current/docs/openapi.yaml
packages/api-contract/openapi.yaml
```

They must remain byte-identical unless an approved batch is intentionally changing the API contract and updates all three together.

---

## 14. TDD for bugfixes and behavior changes

For a behavioral bugfix:

1. Add/create the smallest behavioral regression test first.
2. Run it against the existing source.
3. Confirm it fails for the expected reason (**RED**).
4. Apply the minimal production fix.
5. Run the same test and confirm it passes (**GREEN**).
6. Run broader TypeScript/validator/CMS/OpenAPI/project guards.
7. Only then commit/push.

Do not call a test “TDD” if the test was first run only after the production change.

If the project has no convenient test runner for the isolated behavior, a dependency-free Node/PHP behavioral runner is acceptable when it directly imports/exercises real production code.

---

## 15. Source-diff scope before commit

Before commit, print and review:

```bash
git status --short
git diff -- <expected paths>
git diff --check
```

Then verify the changed-file set exactly matches the approved scope.

A batch that intended to change 3 Mobile files must not silently include:

- operation reports,
- `.htaccess`,
- backup files,
- credentials,
- unrelated formatting,
- generated caches,
- temporary scripts.

Stage explicit paths, not `git add -A`, unless the approved task is specifically a controlled checkpoint of known reports.

---

## 16. Commit/push policy

Before push:

1. Re-fetch remote.
2. Ensure remote did not move unexpectedly.
3. Ensure staged scope is exact.
4. Run `git diff --cached --check`.
5. Commit with a task-specific message.
6. Push `main`.
7. Fetch again.
8. Require `LOCAL_HEAD == REMOTE_HEAD` for the new commit.

If push succeeds but a later OTA/release step fails, recovery must preserve that commit and continue release work. Do not create a duplicate source commit.

---

## 17. Operation reports are state authority

Every executable batch must produce an operation report under:

```text
docs/operations/
```

Important state markers should be machine-readable, one per line where practical:

```text
BATCH_RESULT=
FAILED_STAGE=
SOURCE_MUTATION=
COMMIT_CREATED=
PUSH_COMPLETED=
SOURCE_COMMIT=
OTA_REQUIRED=
CANDIDATE_PUBLISHED=
CANDIDATE_GROUP_ID=
PRODUCTION_PROMOTED=
PRODUCTION_GROUP_ID=
BUILD_CREATED=
GOOGLE_PLAY_ACTION=
NEXT_ACTION=
```

For recovery batches, bind the exact previous report SHA-256 before doing work.

A report must be detailed enough that the next batch can safely determine the exact system state without guessing.

---

## 18. Default PASS / FAIL continuation rule

Project-owner preference:

- **FAIL report** -> diagnose exact root cause and create the targeted recovery batch immediately.
- **PASS report** -> certify it and create the next planned batch immediately.
- If the next step is manual/physical acceptance -> create an executable preflight/checklist batch rather than only prose.

Do not ask the project owner to restate this rule on every batch.

Do not create unnecessary recovery generations for known hosting behaviors that this file already documents.

---

## 19. Pre-flight checklist before every mutation batch

A new batch should answer these **before touching source**:

```text
[ ] Am I on branch main?
[ ] Did I fetch origin/main?
[ ] Are local/remote heads equal?
[ ] If not equal, did I prove a safe fast-forward rather than blindly pull?
[ ] Are there staged changes? If yes, stop unless they are explicitly expected.
[ ] Is the known .htaccess drift still exactly the known hash/diff?
[ ] Is my temp directory outside the Git worktree?
[ ] Am I using canonical Node/npm paths?
[ ] If EAS is needed, am I using npm exec eas-cli@27.11.0?
[ ] Will every project-scoped EAS command run from apps/mobile/current?
[ ] Does the script avoid python3, /dev/fd, and process substitution?
[ ] Can any expected RC=1 be accidentally trapped by set -e/ERR?
[ ] Can set -u expand any literal $ text in grep/regex fingerprints?
[ ] Does validator parsing explicitly accept "Ukupno FAIL: 0"?
[ ] Is the previous report SHA bound for recovery work?
[ ] Do I know whether source/commit/candidate/production actions already happened?
[ ] Is a new native build actually required, or is Build17 OTA compatible?
[ ] Is Google Play action explicitly requested? If not, do not perform it.
```

A batch should fail in preflight **before mutation** when one of these cannot be proven safely.

---

## 20. Pre-release checklist for Mobile OTA

Before candidate publish:

```text
[ ] TypeScript RC=0
[ ] Mobile validator: Ukupno FAIL: 0
[ ] CMS static: 0 failed (977 checks on main b75f0d45)
[ ] Product Variants guard PASS
[ ] OpenAPI parity PASS when API surface is relevant
[ ] app name = Ald1n CMS
[ ] slug = ald1n-mobile
[ ] owner = ald1n
[ ] project ID = d43b3866-6838-4217-a23e-3dc7f2cc76cc
[ ] Android package = com.ald1n.mobile
[ ] runtime = 1.0.0-m17-sdk58-play3 for compatible OTA (no default runtime exists)
[ ] production API = https://cms.ald1n.com/api/v1
[ ] source commit pushed and local/remote synchronized
[ ] EAS whoami succeeds through pinned npm-exec authority
```

After publish:

```text
[ ] Candidate group ID captured
[ ] Exact candidate update:view matches expected commit/runtime/platform
[ ] Production authority rechecked before promotion
[ ] Exact candidate promoted, not a guessed/latest group
[ ] Production group ID captured
[ ] Exact production update:view matches expected commit/runtime/platform
[ ] No unexpected native build
[ ] No unexpected Google Play action
```

---

## 21. Physical-device acceptance

For user-visible Mobile changes, use physical-device acceptance when the behavior cannot be fully certified by static/automated checks alone.

Typical OTA boot sequence:

1. Force-close app.
2. Open and allow OTA retrieval.
3. Wait for update/application initialization.
4. Force-close again.
5. Reopen.
6. Exercise the exact original failure scenario.

Acceptance should test the actual reported problem first, then a small regression smoke set.

Do not perform destructive production business mutations merely to prove UI controls exist. If no safe test record exists, record the limitation explicitly rather than modifying arbitrary live business data.

---

## 22. Backup rules

Before data-destructive or high-risk production operations, use the existing first-party backup flow where appropriate.

Canonical CMS manual backup:

```bash
cd /home/icaffeco/ald1n-project/apps/cms/current
php artisan app:backup-create --type=manual
```

Verify it:

```bash
php artisan app:backup-verify
```

Do not report a backup as restore-ready until verification passes.

Do not expose `.env`, Google credentials, tokens, passwords, private keys, or backup secrets in terminal/report output.

---

## 23. Cleanup safety

Never use an unrestricted destructive command such as:

```bash
git clean -fdx
```

for routine cleanup.

Inventory first. Delete only explicitly classified temporary/runtime junk.

Do not delete:

- `.env`,
- Google/Firebase credentials,
- uploads/product images,
- private business documents,
- active Laravel storage data,
- the current uncheckpointed operation report or an immediate predecessor report still required by an active recovery,
- valid verified backups,
- EAS credentials,
- unknown files merely because they are untracked.

Use quarantine/backup before deleting uncertain runtime artifacts.

---

## 24. Lessons already learned — do not rediscover via failed batches

These failures have already happened and are now encoded as permanent guards:

1. **Project EAS command from monorepo root** -> collection query failed. Run from Mobile root.
2. **Physical/global `eas` binary assumption** -> `EAS_CLI_MISSING`. Use pinned npm-exec `eas-cli@27.11.0`.
3. **Local repo one documentation commit behind GitHub** -> preflight mismatch. Verify ancestry/delta and `git merge --ff-only` when safe.
4. **Temp directory created inside repo** -> checkpoint detected its own temp files as contamination. Temp/lock outside worktree.
5. **Broad grep for `FAIL`** -> false failure on `Ukupno FAIL: 0`. Parse exact failure semantics.
6. **`git grep` no-match RC=1 under ERR/errexit** -> false fatal failure. Capture expected RC explicitly.
7. **`set -u` + literal `$type` inside double-quoted grep fingerprint** -> unbound shell variable abort. Escape literal dollars/use single quotes.
8. **Assuming a single OpenAPI location** -> topology failure. Active topology is exactly three tracked copies.
9. **Using `php bin/php-lint.php` as full CMS authority** -> wrong gate. Canonical full gate is `php bin/static-check.php`.
10. **Restarting recovery from scratch** -> risks duplicate commits/candidates/promotions. Recover from recorded state markers.
11. **`eas update:view ... --non-interactive` on eas-cli 24.7.0** -> hard CLI failure. Use exact-group `update:view GROUP_ID --json` without `--non-interactive`.
12. **Historical operations pointer mistaken for CURRENT authority** (Report636) -> Release regression tests must distinguish the leading live `000-LATEST.md` authority from explicitly marked old Build25 pre-OTA snapshots. Preserve historical evidence separately; never revert the current index to satisfy a stale old-header test.
13. **No JDK17 signing tools on the CloudLinux shell PATH** (Report636) -> Real `jar`/`keytool`/`jarsigner` regression stays HOLD until actual supported Java 17 tools are present, locally or in an approved isolated JDK17 CI runner. Do not silently mock, skip, globally install tools or label cryptographic verification PASS. Re-probe before assuming this environment finding remains true.
14. **Report641 process-substitution portability regression** -> A Bash loop reading from `<(git ls-files -z ...)` failed on CloudLinux as `/dev/fd/63: No such file or directory` BEFORE any backup verification. Despite the existing section 10 prohibition, the delivered script had not been checked for the forbidden construct. In all future `incoming/` scripts, write NUL-delimited command output to a private temporary file outside the repo, then `while IFS= read -r -d '' item; do ...; done < "$TMP/paths.bin"`. Run an automated pre-delivery forbidden-syntax scan and at least one isolated successful loop fixture. On failure, preserve original numbered report, archive it byte-exact to GitHub and advance to the next report number. Never classify unexecuted backup verification as PASS.

Any new repeated infrastructure failure should be added to this section after its root cause is proven.

---

## 25. Batch design principle

A good Ald1n batch is:

- bounded,
- state-aware,
- verbose,
- reversible before mutation,
- explicit about authority,
- conservative with production data,
- strict about changed-file scope,
- idempotent or recovery-safe,
- aware of this CloudLinux hosting environment,
- able to explain exactly what succeeded if a later stage fails.

The goal is not merely “eventually PASS.” The goal is that known environment constraints are checked **before** execution so a normal change does not require V2/V3/V4/V5 recoveries for already-understood reasons.

---

## 26. Owner-approved hosting hygiene and report numbering

These rules are permanent from **2026-09-19** and supersede older operation-report/backup retention behavior where they conflict.

### Terminal clear at the beginning of every Bash batch

Every executable operational Bash batch must clear the terminal before logging, preflight, or mutations. Immediately after the shebang/comments, use:

```bash
clear 2>/dev/null || printf '\033c'
```

A failed `clear` in a non-interactive shell must not abort the batch.

### Sequential operation-report number prefix

Every newly generated operation report must begin with a monotonically increasing numeric prefix followed by `-`.

Sequence authority when this rule was adopted:

```text
Last historical report number: 444
First report under this rule: 445
```

After 445, increment by exactly one for every new report (`446-...`, `447-...`, etc.). Recovery attempts consume their own next number; never reuse a previous report number. After Report447 the next report is Report448.

### Stable backup retention = exactly two

Hosting must retain exactly the two newest restore-ready stable backups after cleanup. Before deleting older backups:

1. Inventory the canonical Laravel `backup_runs` authority and canonical backup directory.
2. Verify candidate backups with `php artisan app:backup-verify`.
3. If fewer than two restore-ready backups exist, create and verify replacement manual backup(s) first.
4. Only after two verified backups are proven may older canonical backup rows/directories and known legacy release snapshots be removed.
5. Never delete either selected stable backup during the same cleanup.
6. Backup cleanup may mutate backup metadata only; it must not modify business records.

Do not retain 7 daily + 4 weekly backups merely because older default configuration allowed it. Owner policy is two stable backups total unless explicitly changed later. Every future housekeeping/release batch must verify the retention state and remove only newly accumulated superseded backups after proving the two keepers.

### Minimal active-production-only footprint under /home/icaffeco/ (owner-approved 2026-10-30, standing rule)

The owner requires all Ald1n project-associated files, directories and environments under `/home/icaffeco/` to be removed once proven neither needed for actively served production nor required for safe operation, incident recovery or an ongoing verifiable release gate. This is a scope directive, not proof that any particular path is disposable. Off-host GitHub and Google Drive are the preferred historical homes. Individually verified nonproduction items need no repeated blanket permission once exact-path manifests pass the gates below. The dated B994 to B1013 cleanup log is retired; history stays in Git.

- Audit the entire account home, not just `ald1n-project`. Identify candidates by observed dependency, use, recency and canonical manifest, and count reclaimable inode entries (a large archive can be one inode).
- Verify the actual current vhost document root, symlink chain, FPM/cron/workers, production CMS/runtime, real media/private files, EAS release state, credentials, cPanel/mail paths and off-host recovery needs. No path is disposable by name or age alone.
- Never touch other website roots or shared services (`public_html`, `mail`, unrelated `erp`, `lscache`, `.cagefs`, `.cpanel`, unowned `.trash`, global `.npm`) unless independently attributed to an exact Ald1n-only path. `mobile-build.ald1n.com` and its `nodevenv` are retired (owner decision 2026-12-03) and may be removed through cPanel only (Setup Node.js App, Delete first). Protect B990 one-shot state, `.ald1n-release-evidence`, `.ald1n-toolchains` and encrypted off-host recovery archives until a closed release and independent remote proof exist. Never remove a CloudLinux Node app root with `rm -rf` before removing its Selector entry.
- Before deleting original operator files or old checkout trees, preserve all unique human-authored batch scripts and reports in a private encrypted off-host Drive artifact and independently verify the remote bytes; a local ciphertext is not proof of upload.
- Classify an exact non-overlapping path manifest (`DELETE_VERIFIED_NONPRODUCTION`, `WAIT_FOR_OFFSITE_OR_ACTIVE_DEPENDENCY`, `KEEP_PRODUCTION_OR_UNKNOWN`) with no symlink or mount traversal, project/runtime cross-references and precise before/after counts. Unscanned paths are not "empty" or "safe". No unrestricted `rm -rf /home/icaffeco`, `git clean -fdx`, blanket cache reset or mass glob.
- Do high-inode cleanup in separate bounded batches only after precise host evidence: immutable target list, expected reclamation, no live process/vhost/cron use, fail-closed exact-path verification, pre/post metrics, app/API smoke and an immutable GitHub plus Drive report. If not demonstrably safe, HOLD. Never report planned deletions as executed.
- Health gates for cleanup are `https://cms.ald1n.com/` and a live `https://cms.ald1n.com/api/v1/` route (no-credential 401/403), not the retired `mobile-build.ald1n.com` hostname. A missing DNS record does not prove the old folder is unused.
- Zero redundant local backups is the owner's end goal and conditionally supersedes the two-stable-backups rule only after an independently verified, encrypted, access-controlled off-host backup of the actual current SQL, private files and rollback/config exists with checksum and feasible restore verification. Until then keep the two verified stable local backups; the old GPG archive and any sole restore-capable backup stay protected.
- GitHub `main` stays the source of truth even when an isolated local checkout can be deleted after its build is closed. Before deleting release evidence, prove the GitHub archive and Drive copy and that no recovery references the local copy. Retain the production CMS, DB/private media, current secrets, necessary runtime binaries and host control files.

### Operation reports: GitHub is the historical archive, hosting is an active workspace

The production hosting checkout must not accumulate historical operation reports.

- Keep locally only the current report and, when required for state binding/recovery, the immediate predecessor report.
- Before removing a report not otherwise present on GitHub, checkpoint it to GitHub first.
- Historical reports may be removed from the hosting working tree after GitHub authority is proven.
- Large report-history cleanup must create a dedicated Git archive tag/commit before deletion so evidence remains recoverable.
- Never delete the current uncheckpointed report or a predecessor that an active recovery still binds by SHA-256.

### Contract smokes must not depend on disposable historical fixtures

Read-only contract and health smokes must validate current contracts and immutability, not require a historical test record to exist forever. Total Product Purge contract validation must not fail merely because historical Product ID 19 was legitimately removed later. A fixture may be inspected when present, but its absence is not itself a contract failure.

### Laravel -> Mobile feature parity is mandatory

This is a permanent project-owner rule from **2026-09-19**.

Every functional Laravel/CMS feature change must be carried through to the Mobile application where that capability is user-facing or consumed by Mobile. A backend feature is not considered fully closed merely because the Laravel implementation passes.

For every applicable Laravel feature change, the implementation/release chain must explicitly account for:

1. Laravel route/service/model/database behavior and permissions.
2. Canonical OpenAPI changes across exactly the three active copies when the API surface changes.
3. Mobile API client/types/query-key/validator parity in the same backend/API batch whenever Mobile consumes the contract.
4. Mobile UX/workspace parity in the same batch or in an explicitly named immediately-following batch that remains part of the same feature acceptance chain.
5. Regression guards proving that Product Variants remain decommissioned and existing permission/business authorities are reused instead of duplicated.

Do not create a parallel Mobile business rule to compensate for missing Laravel authority. Do not create a parallel Laravel endpoint tree when an existing canonical feature namespace can be extended safely. Infrastructure-only backend work that has no Mobile-visible or Mobile-consumed behavior may be documented as not applicable, but that exception must be explicit in the operation report.

A feature that intentionally splits backend/API work and Mobile UI work across consecutive batches remains **in progress** until the Mobile parity batch passes.

### Git scope authority uses machine-stable manifests

This is a permanent operational rule from **2026-09-19**, adopted after Reports451-454 demonstrated that human-readable Git status rendering is not a safe machine authority for exact scope decisions.

Do not parse `git status --short` to decide whether an allowlist passes. It may apply rename detection or collapse untracked directories and therefore render a valid file set differently from the semantic file set.

For automated scope authority use these exact sources:

1. Staged paths: `git diff --cached --name-only --no-renames` and, when status letters are required, `git diff --cached --name-status --no-renames`.
2. Tracked unstaged paths: `git diff --name-only --no-renames`.
3. Untracked paths: `git ls-files --others --exclude-standard`.
4. Normalize each list with stable sorting and compare it against an explicit expected manifest.
5. `git status --short` may still be printed for human diagnostics, but it must never be the pass/fail authority for exact path scope.

Do not broaden cleanup to compensate for a manifest mismatch. Fail before mutation unless every unexpected path is classified explicitly.

### Immutable operation-report whitespace evidence

Operation reports archive raw terminal evidence and must preserve their bytes. Do not rewrite or trim historical report lines merely to satisfy whitespace style checks.

Before every commit, still execute `git diff --cached --check`. The normal rule remains RC=0 for source, configuration, specifications, `AGENTS.md`, and ordinary documentation.

A non-zero result is permitted only for a dedicated evidence-only archival commit when all of the following are true:

1. The staged manifest is exact and every staged addition/modification is under `docs/operations/`; a deliberate rotation deletion under the same directory is also allowed.
2. The full `git diff --cached --check` output is captured in the current operation report.
3. `git diff --cached --check -- . ':(exclude)docs/operations/**'` returns RC=0.
4. No product source, configuration, spec, `AGENTS.md`, generated contract, or other non-report path is staged in that commit.
5. The report files are committed byte-for-byte; do not normalize historical terminal whitespace.

This exception is for immutable operation-report evidence only and must never be used to waive whitespace errors in product/source or authority documentation commits.

---

## 27. Updating this file

Update `AGENTS.md` whenever a newly proven hosting/release rule becomes permanent.

When updating:

1. Base the rule on verified evidence from an operation report or reproducible environment behavior.
2. State the failure pattern and the approved replacement pattern.
3. Avoid hardcoding transient OTA group IDs or one-time report filenames as permanent rules.
4. Keep stable runtime/tool/path authorities explicit.
5. Commit the documentation change separately when practical.

This file is intended to remain the first operational reference for future Ald1n CMS & Mobile work.

## 28. Android signed-artifact and Play submission hazards (retained from the retired AAB27 gate and SDK58 sequencing sections)

- Play rejected Android v1.5.0 versionCode 27 (AAB27) for a 4 KB `libnativegauss.so` (transitively `com.github.QWEA0:liquidglass`, pinned newer via `rootProject.ext.liquidGlassVersion` in the root Android Gradle through the Expo config plugin). Do not advise bypass ("Ipak nastavi") or re-upload of an unchanged AAB, and never read `EAS Build FINISHED` as Play eligibility.
- Native replacement needs a different Expo `runtimeVersion`, fresh authenticated EAS remote code attestation, a strictly higher `versionCode`, preserved signing, post-build bundle verification and an independently authorized one-time build. No automatic Play upload, rollout or OTA. Never export private signing keys; owner statements about signing keys are testimony, not signer proof.
- Android release-identity flags such as `ALD1N_V15_RELEASE_GATE=approved` are build-configuration switches, never release authorization. The normal `production` EAS profile is historical Build25 and must never be used for a different release line. Before any expensive EAS dispatch require a verified immutable isolated exact-SHA checkout, authenticated EAS account/remote code, the owner-asserted highest Play versionCode across all tracks, a strictly new code, one-time typed owner authorization, persistent dispatch intent, `--freeze-credentials` and no `--auto-submit`.
- Never run a new `eas build --auto-submit` to attach a submission to a build that has already started (it can dispatch a second paid build). A Play submit uses `eas submit --platform android --profile production --id <verified-EAS-build-UUID> --non-interactive --wait` from the verified isolated source, only after 16 KiB ELF, bundle config, zipalign, signer continuity, unique versionCode and device UAT pass. The current `submit.production.android` profile (`track=production`, `releaseStatus=completed`) can publish to users immediately; for upload without rollout use a separately reviewed draft profile or manual upload.
- Do not check out or run stale historical release branches (for example `release/android-v15-production-aab-one-20261021`, diverged from `main`) as a substitute for verified `main` source.
- The Play Console upload-key certificate SHA-256 (not the app-signing certificate), the highest occupied versionCode across tracks and actual EAS signer continuity are external facts; avoid repeated SSH source/EAS metadata batches while they are missing.

## 29. Product, warranty and storefront invariants (retained from retired sections 29 to 37 and B809 to B901)

- Reproduce whole-document horizontal overflow with real scrollbar/`clientWidth` geometry before changing CSS; do not hide document overflow as a substitute for the root-cause fix. Test delivered operator bytes under the exact advertised basename plus wrong-name and tamper negatives. UI refactors keep permission/confirmation/no-submit tests and add geometry checks rather than removing coverage.
- SuperAdministrator has an operational customer/user order context, never a personal shopping or "My orders" flow; keep real users' scoped orders and direct sales with the real buyer and recording administrator. Gate administrator bypass or wildcard permission projection must not resurrect personal purchasing. Never expose internal prices or commissions publicly or grant a guest administrator identity.
- Liquid Glass motion is shared, subtle and readable: no moving or dimmed text, no perpetual whole-page shimmer or pointer interception, honor keyboard focus, touch, reduced motion/transparency and high contrast. A generic CSS child rule must exclude vendor `.lg-layer`/`.lg-sheen` from `position:relative`; test initialized optical layers.
- Shipment number, courier and safe tracking action appear in the first buyer/contact/delivery panel using canonical shipment data and truthful empty states. Validate tracking URLs with `TrackingUrl::safe()` and HTTPS only, rejecting short/octal/hex local IP forms, localhost, userinfo and control characters; never guess a carrier URL.
- Warranty issuance (R4): the FIRST verified positive incoming payment (deposit, first installment, SuperAdministrator direct sale; full settlement not required) issues one numbered warranty per eligible order-item, without waiting for delivery. An undelivered item is `issued_pending_delivery` with frozen conditions and no start/end date; verified delivery activates the same number in `product_warranties` with the actual delivered start. Never fabricate dates, mass-backfill history, restart a clock or issue from unverified evidence, refund or zero payment. In `OrderWorkflowService::complete()` an administrator's verified COD receipt calls `WarrantyIssuanceService::issueForVerifiedPaymentLocked()` inside the same transaction before commit; repeats never duplicate receipt, issuance or warranty. Bank transfer stays unpaid until independently verified in the financial ledger. The additive `warranty_issuances` ledger is migrated only with two verified current backups, a bounded MariaDB metadata lock, maintenance and worker quiescence.
- Warranty expiry notices default OFF per recipient and are independent of ordinary `warranty_updates`. Recipients are only the originating selling user (proven through order-item/order/user lineage) plus an active SuperAdministrator with their OWN opt-in; direct sales without a selling user notify only eligible opted-in SuperAdministrators. Never notify unrelated users, assignees or broadcast. Re-validate lineage, role URLs, channels and per-recipient dedupe at queued dispatch; one user's toggle never enables another's. Preserve existing explicit opt-ins.
- Default warranty conditions apply to new blank rule/form/certificate snapshots only; keep existing custom/issued terms, blank historic snapshots and dates, and never mass-backfill legal restrictions. A ten-day commercial field cannot curtail statutory consumer rights; physical-damage exclusions must not defeat unrelated defects or complaint intake. Never promise liability immunity.
- PDFs: never draw user/product/SKU/serial/terms strings without measured width and a vertical page budget; preserve paragraphs, split unbroken tokens, support page breaks with repeated headers, never truncate legal terms, notes, line items or management segments, keep logo aspect and QR clear area. Test every PDF family with normal, extreme, empty and multi-page synthetic data, inspect every rendered page, and use no real customer data or redistributed fonts in fixtures.
- Record full-suite baseline debt alongside scoped green evidence; do not report a wholly green suite, delete tests to obtain PASS, or treat an author review as independent review.
- Registered-only public purchase (B809, supersedes every earlier guest-ordering line): anonymous visitors may browse and keep a tentative cart; checkout GET redirects to login and POST creates no attempt, order, payment, document, commission or stock movement (JSON gets HTTP 401). Signed-in internal operators get HTTP 403 while the storefront is ON and use internal ordering flows; storefront OFF returns 404 for everybody. Self-service Kupac registration creates a `pending` account with no internal permissions or group, never accepts a client-supplied role or status, requires one-time email activation, does not disclose whether an email exists and never builds activation URLs from an untrusted Host header. A new order persists the authenticated `user_id` and uses that customer's confirmed email for the receipt; enforce identity in both controller and transactional domain service, including nonce replay. Historical receipt links stay read-only; never issue a NEW anonymous capability.
- Merchant policy (B801): requires explicitly edited real merchant identity, HTTPS terms/privacy URLs, shipping description, an explicitly approved ZERO shipping fee only while the order ledger cannot charge delivery separately, real COD/active-bank-transfer selections and a verified support mailbox. Do not guess or author legal text, infer free delivery or enable flags from old PDF identity. The SuperAdmin saves a DRAFT and separately affirms the exact snapshot; an old signature cannot authorize a changed policy. Same-term consent: checkout GET embeds the current SHA-256 approved fingerprint, POST re-checks it server-side before any order/stock commit, and each order's immutable `public_checkout_attempts` evidence snapshots its policy digest; a stale checkout returns 422 with no partial writes.
- Transaction cache rule: `SettingsService::putMany()` invalidates the shared settings cache inside a (possibly nested) transaction, so wrap the outer `DB::transaction(...)` in `try/finally` and call `SettingsService::forgetCache()` after it resolves, on commit AND rollback.
- Registration sender (B810): only a SuperAdministrator may choose and attest the outbound `From` email and display name, in Admin > Settings > Javna prodavnica > "Email za potvrdu registracije Kupca" (separate from merchant terms and the storefront switch; it must not silently revoke merchant acceptance or flip flags). New registrations require a valid attested sender whose exact email/name SHA-256 fingerprint still matches settings and whose attesting SuperAdmin remains active and non-retired. Absent, corrupt, unsafe, inactive or non-deliverable (`log`/`array` in production) transport refuses new registrations BEFORE creating pending accounts or tokens; never fall back to an unapproved sender. Only public self-registration activation mail uses that From header; admin invitations, order confirmations and SMTP settings are unchanged. Block CRLF/control injection, use the trusted `app.url`, store no SMTP secrets on that screen, send no real mail from CI. A From header is not evidence that the provider accepts the mailbox: check provider identity, SPF/DKIM/DMARC and an actual received email before production ON.
- Tracked sessions (B815): `PortalSessionService::validateAndTouch` refreshes the current password hash and status, rejects expired or rotated hashes, fails closed when the session registry is missing and grants nothing after tracking exceptions. Public checkout applies the session gate only after the storefront OFF/404 check. Registered Kupac checkout is bound to a tracked login row; losing it must not auto-bootstrap a new session from a cached Auth principal (Laravel remember-cookie semantics excepted). The earlier denial of edits to `BuyerCheckoutSessionBoundaryB815Test.php` was lifted ONLY for the narrowly approved fixture corrections (0R below); do not generalize it.
- Security headers and CSP: `base-uri 'none'` (ASVS 3.4.3 is not PASS until enforced `script-src`/`default-src` and nonce/hash migration exist; Issue #101). `PublicNoScriptCsp` (`default-src 'none'; script-src 'none'`, local CSS, `X-Frame-Options DENY`) applies only to `GET 200 text/html` on catalog, detail, cart, checkout and registered receipt; do not apply it globally to Turnstile registration, login, auth, Admin, errors, PDFs or API. Never claim a per-item ASVS assessment from chapter headings; verbatim requirement text, chapter metadata and the 115 WSTG items live under pinned official blob hashes, and all 368 OWASP items stay `UNASSESSED/NOT_RUN` until independently reviewed.
- Composer policy: run `composer audit --locked` FIRST. A clean lock uses only `composer install` with zero lock diff and no push; only genuine advisories may trigger a narrowly gated update. Bad JSON, network or tool codes are HOLD. Do not weaken the lock-only source-diff allowlist.
- JUnit identities may be dot-delimited (`Tests.Feature...`) or backslash-namespaced: validators fail closed on 100% case identities and counts but normalize either delimiter without dropping, reclassifying or skipping tests. When a scoped workflow adds or removes a PHPUnit test, update BOTH `len(cases)==N` and the unique-case `len(set((classname,name)))==N`; derive totals from exact expected class counts plus a hard checkpoint.
- `roles.id` and `users.role_id` are UNSIGNED TINYINT (max 255). Seeders must not use `updateOrInsert` without a primary key for `customer` (it consumes AUTO_INCREMENT even when a transaction rolls back): preserve the existing customer role PK/user FKs and insert a missing role with the first unused explicit ID 4..255, failing if none remains. Never change existing production roles, applied migrations or user IDs.
- Dynamic gated public media (owner decision 2026-12-23): a served image (200/304) uses `Cache-Control: private, no-cache` with a content ETag, checked only after every visibility gate; 404 and 429 stay `private,no-store,max-age=0` with `Pragma: no-cache`; all of them keep `X-Robots-Tag: noindex` and the image route sends no cookie. Never restore a public 1 hour cache without a reviewed OFF/CDN revalidation, and code does not purge already-cached edge entries (separate scoped CDN invalidation/readback is required).
- Redirects and links: never use `back()` on sensitive login, password reset/forgot or activation POSTs, and never build an absolute `Location` from client Host/Forwarded authority; use a native `RedirectResponse(route(..., false))`. Error redirects that call `onlyInput()` must `setRequest($request)` first. For strict relative HTML validation errors use the audited `LocalAuthFormRequest::failedValidation()` (validate the local `/path`, whitelist safe old-input fields, keep JSON 422, never flash a token or password). Include logout in the sensitive `no-referrer`/`private,no-store` headers. Reset/activation tokens are exactly 80 ASCII alphanumerics. Public storefront Blade links use `route('name', parameters, false)` or root-relative paths and the paginator `withPath(route('public-shop.catalog', [], false))`; do not rewrite intentionally external approved merchant, privacy or courier URLs, canonical buyer emails or internal CMS URLs. Do not disable CSRF, session or capability guards to green old guest tests.
- Laravel feature tests do not emulate a persistent browser: replaying a real encrypted `Set-Cookie` needs `withUnencryptedCookie(name, value)`, and `postJson()` needs `withCredentials()`; otherwise the guard principal and session ID diverge and tests give misleading 302/401/409. Assert real session registry rows and never loosen authorization to green a cookie mistake.

## 30. Phone menu, ECC and protected-fixture approvals (retained from 0O and 0R)

- The Laravel phone menu has TWO columns: navigation left, directly visible Theme and Currency panels right, on an opaque reading surface; never replace the right panels with a "Brza podešavanja" disclosure.
- Positive test buyers need verified/activated accounts and a real tracked login. Keep every original security, money and stock assertion and the protected B805/B809/B815 denials; never relax authentication to satisfy obsolete guest-success fixtures.
- 0R: the owner approved (`Odobravam navedene izmene testova`) edits ONLY to `tests/Feature/StorefrontRegistrationOnlyB809Test.php` and `tests/Feature/BuyerCheckoutSessionBoundaryB815Test.php`: complete valid required registration data, a verified/activated synthetic buyer with REAL login, and `SettingsService::putMany` instead of the nonexistent `put`. Preserve every guest, authentication, foreign-email, role-escalation, one-time-activation, OFF 404 and no money/stock write assertion and every testcase identity. No B805 or `PortalSessionCredentialBoundaryB815` changes, no skips, no waiver, and no broader protected-file or production authorization.
