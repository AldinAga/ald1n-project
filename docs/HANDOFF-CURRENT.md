# ALD1N PROJECT - CURRENT DEVELOPMENT HANDOFF

Updated: 2026-12-10

Author: Ald1n (https://ald1n.com)

## Canonical project

- Repository: `AldinAga/ald1n-project`, public. Everything committed is world-readable.
- Branch: `main`, HEAD `3a082216` (PR 367) when this file was written.
- Laravel CMS: `apps/cms/current`. Mobile: `apps/mobile/current`.
- Lasting files live on GitHub and Google Drive. A local `D:` copy is not authoritative.

## Production (cms.ald1n.com)

- B1168 is installed on the host: `INSTALLED_PASS`. Report 1136 (`docs/operations/1136-B1168-INSTALLER-20261210-091809.md`, SHA-256 `29126c91db2aec6e9eefbbcdb3dd5c6406e3a7b841eb6f93fba37d4cb169bb98a`). Host tree: 8692 files.
- Chain under it: B1166 (report 1135), B1165 (report 1134), B1164 (reports 1132, 1133), B1163 (report 1131), B1161 (report 1128). B1162 rolled itself back (reports 1129, 1130) and is not rerun.
- Merged into `main` but NOT on the host (they arrive with the next installer):
  - PR 364: cleanup. Three `bin` scripts deleted, workflows b1158 and b1160 to b1166 moved to `.github/workflows-archive`, b1042 runs only through `workflow_dispatch`.
  - PR 365: public reservations expire after 24 hours. Command `app:expire-public-reservations` runs hourly. Config key `reservation_ttl_hours`.
  - PR 366: rate limiters, 10 per minute per IP and 5 per minute per identifier.
  - PR 367: a commission without a rate is rejected.
  - PR 368: test fix.
  - PR 369: mobile 403 and 422 error handling. JS only, waits for the owner's OTA GO.
  - PR 370: report 1136.
- B1169 installer is in preparation on branch `b1169-prep`. It is not merged. It goes to the host only after the owner's step.
- B1167 design: `tools/storefront/b1167/DESIGN-SR.md` (PR 345, FE-05 addendum PR 349). Not implemented, not installed. Six questions wait for the owner (see Remaining plan).
- The legacy database `icaffeco_cms` was dumped and dropped on 2026-12-01. The legacy code was removed in PR 297.
- `mobile-build.ald1n.com` is retired. Native builds run on the owner's PC with `eas-cli@27.11.0`.
- Visitor IPs: the host log shows the real visitor addresses, so `trustProxies` is not needed today. Check again if Cloudflare proxying is turned on for `cms.ald1n.com`.

## Mobile

- App version `1.0.0` (`apps/mobile/current/package.json`, `app.config.js`). The old `1.5.0` variant and its `isApprovedV15Build` gate were removed (MOB-07, PR 348).
- Expo `~58.1.1`, React Native `0.88.1`, React `19.3.0`, `expo-updates ~58.0.23`.
- Play runtime `1.0.0-m17-sdk58-play3`. Google Play Build 32 is the latest build (builds 30 and 31 are still in use on about 11 devices with older Expo native patch versions).
- OTA production group: `8b5c57c3-21b5-4a2c-856c-471c074641a1`, source commit `b1ad307c`, includes PR 354, 359 and 360.
- OTA rollback group: `84450405-b082-4112-a4fd-7508c884ccd2`.
- PR 369 is not published over OTA yet.
- Camera and barcode scanner are parked. Treat the app as camera-free.
- The `X-Mobile-Client` header carries the real app version (PR 291).

## Done since the last handoff (2026-08-20)

- v0.8.0 and the SDK 57 refresh are history. The app is 1.0.0 on SDK 58.
- 2026-11-28 code audit: 17 of 22 items done, 2 partial, 3 open. Details in `status/STATUS-20261208.md`.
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

Open with the owner:

1. B1167: six questions wait for the owner. Recommendations: 1a, 2a, 3a, 4a, 5 (confirm B1166 first, then a window outside the backup), 6a.
2. Offsite copy of backup 227.
3. Check the OTA on a device: force-close and reopen the app.
4. OTA GO for PR 369.
5. Owner step for the B1169 installer.

Housekeeping:

6. Keep `docs/operations/000-LATEST.md` and `AGENTS.md` in step with every install.
