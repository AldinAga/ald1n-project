# ALD1N PROJECT - CURRENT DEVELOPMENT HANDOFF

Updated: 2026-12-08

Author: Ald1n (https://ald1n.com)

## Canonical project

- Repository: `AldinAga/ald1n-project`, public. Everything committed is world-readable.
- Branch: `main`, tip `746708ee` (PR 340) when this file was last verified. No open PRs at that time.
- Laravel CMS: `apps/cms/current`. Mobile: `apps/mobile/current`.
- Lasting files live on GitHub and Google Drive. A local `D:` copy is not authoritative.

## Production (cms.ald1n.com)

- B1165 is installed. Report 1134 (`docs/operations/1134-B1165-INSTALLER-20261206-231728.md`): `B1165_FINAL=PASS_INSTALLED_B1165_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`. Overlay of 98 files (5 new, 93 modified), tree 8672 files.
- Report 1134 numbers: 602 routes. The repo holds 80 migrations. Shop switch stayed on.
- Chain under it: B1161 (report 1128), B1163 (report 1131), B1164 (report 1132, 1133). B1162 rolled itself back (reports 1129, 1130) and is not rerun.
- B1166 (Laravel 13.40.0 to 13.44.1 overlay, `tools/storefront/b1166`, PR 344) is installed on the host (2026-12-09, report 1135, written by the installer). The `commissions:fix-norate` dry-run found no orders to fix (CMS-02 closed). Old batch backups were pruned on the owner's order.
- B1167 design: `tools/storefront/b1167/DESIGN-SR.md` (PR 345, FE-05 addendum PR 349). It removes the leftover `ReleaseIntegrityCommand.php` and the FE-05 files. Open questions for the owner are in section 9 of that file. Not implemented, not installed.
- The legacy database `icaffeco_cms` was dumped and dropped on 2026-12-01. The legacy code was removed in PR 297.
- `mobile-build.ald1n.com` is retired. Native builds run on the owner's PC with `eas-cli@27.11.0`.

## Mobile

- App version `1.0.0` (`apps/mobile/current/package.json`, `app.config.js`). The old `1.5.0` variant and its `isApprovedV15Build` gate were removed (MOB-07, PR 348).
- Expo `~58.1.1`, React Native `0.88.1`, React `19.3.0`, `expo-updates ~58.0.23`.
- Play runtime `1.0.0-m17-sdk58-play3`. Google Play Build 32 is the latest build (builds 30 and 31 are still in use on about 11 devices with older Expo native patch versions).
- OTA 2026-12-09: production group `84450405` (update `01a25a5c-571b-7053-a5e8-d6d1eede5ddf`, commit `d45ef2e2`, Android, runtime play3), republished from candidate group `05ac30dd` on branch `ota-d45ef2e2`. Download counter was 0 right after publish; check it again. Rollback target: group `7bb0622b`.
- OTA group `7bb0622b-f4dd-4498-bee8-f29a089e4ce6` carries the `expo-file-system` `File.write` fix (commit `97bfb635`). In SDK 58 `write` is async. Every `.write(` must be awaited, and a static test enforces it.
- Camera and barcode scanner are parked. Treat the app as camera-free.
- The `X-Mobile-Client` header carries the real app version (PR 291).

## Done since the last handoff (2026-08-20)

- v0.8.0 and the SDK 57 refresh are history. The app is 1.0.0 on SDK 58.
- 2026-11-28 code audit: 17 of 22 items done, 2 partial, 3 open. Details in `status/STATUS-20261208.md`. Merged on 2026-12-08: MOB-04 leftovers (3 tests into CI, PR 340) and MOB-08 leftovers (4 local `formatDateTime` copies, PR 343).
- Security PRs 2026-12-01 to 2026-12-06: CSV formula injection (306), tenant scope in the customer portal (307), report schedules (308), user and group rules (309, 322), upload extension from content (305, 315), image EXIF and size limits (317), session revocation (320), money-affecting settings for SuperAdministrator only (321), write throttles on admin routes (316, 324), mobile hardening (323).
- CI: shards for admin visual QA (328), workflow hygiene (329), pinned action SHAs (314).

## Permanent rules

- The host changes only after an explicit owner GO. Dry-run first. Never delete `~/.ald1n-stage`.
- Composer is never run on the host. Vendor changes arrive as a pinned package (`composer.lock` digest) inside an installer.
- The repo stays public. Never propose making it private. Never commit secrets, SQL dumps, archives, keystores or credentials.
- Every mutating batch needs a backup, a rollback and passing quality gates. Installers never rerun an older batch.
- Release worktrees use LF line endings (`autocrlf=false`).
- Product Variants stay decommissioned. No global one-shot busy or pending tap guards.
- The owner approves Play releases, OTA publishing and host installs separately. A native EAS build may start when ready.
- Shell scripts: no process substitution, no descriptor-backed pseudo-file paths. Use Node 22 and npm 10 where a CLI is needed.
- Standing host rules are in `AGENTS.md`, section "Host operations rules".

## Remaining plan

Owner decisions pending:

1. B1166 install GO (package is merged, nothing installed).
2. Mobile: OTA or a new native build. `main` bumped native-code Expo packages above Build 31 (PR 337); see chapter B of `status/OWNER-HOST-CHECKS-20261208.md`.
3. Host checks in `status/OWNER-HOST-CHECKS-20261208.md` (includes the CMS-02 dry-run), plus the next steps in report 1134.

Work open in the repo:

4. Audit leftovers: FE-05, MOB-07 and the rest of CMS-01 (44 files in `apps/cms/current/bin`) are being worked by other agents; no PRs yet. MOB-02 (5 screens with local error helpers) stays because replacing them changes the shown text. CMS-02 waits for the owner's dry-run.
5. B1167 design.
4. Keep `docs/operations/000-LATEST.md` and `AGENTS.md` in step with every install.
