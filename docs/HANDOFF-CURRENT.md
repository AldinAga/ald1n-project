# ALD1N PROJECT - CURRENT DEVELOPMENT HANDOFF

Updated: 2026-12-29 (state after the B1197 install)

Author: Ald1n (https://ald1n.com)

## Canonical project

- Repository: `AldinAga/ald1n-project`, public. Everything committed is world-readable.
- Branch: `main`. This file was last reconciled against `main` at `c1fddb31` (after the B1197 install, report 1171). Check the current HEAD with `git` before relying on it.
- Laravel CMS: `apps/cms/current`. Mobile: `apps/mobile/current`.
- Lasting files live on GitHub and Google Drive. A local `D:` copy is not authoritative.

## Open items (2026-12-29)

- WhatsApp catalog covers are not changed yet (needs a visible browser session). The owner asked to remove out-of-stock items there after confirming a list.
- CPU badges exist only for Intel Core i5 and i7 of the 11th to 13th generation.
- 12 SKUs keep their original banner photo (config `ig_slides.cover_skip_skus`) until clean photos exist.
- The mobile app still sends low-stock threshold 1, and its "Svi" filter chip now means in-stock only.
- Token rotation is planned after 2027-01-01.
- SSH key renewal is due 2027-01-12.

## Status 2026-12-28

- Operational e-mail is enabled. Delivery is not verified.
- PR 530 is merged: the flock check is skipped on Windows.
- The owner confirmed the mobile filters and the local time of payment and delivery.
- Local worktree folders of merged work are cleaned up.
- The Meta catalog waits for the owner to sign in.
- Reports 1167 (B1194) and 1168 (B1195) are archived (PR 528).

## Production (cms.ald1n.com)

- B1197 is installed on the host (2026-12-29 17:00): `B1197_FINAL=PASS_INSTALLED_B1197_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1171 (`docs/operations/1171-B1197-INSTALLER-20261229-170057.md`), EXIT=0. 126 files (11 new, 114 modified, 1 pinned CPU badge image deleted) for PR 534 (cover badges per CPU generation and Imagick fix), PR 536 (in-stock catalog, separate out-of-stock tab, low-stock threshold 0 for new products) and PR 538 (dependency update, `composer.lock` and vendor files written as pinned bytes, composer not run) through installer PR 535 (main `c1fddb31`, payload source `e9f371ae`); tree 8836 to 8846, routes 623 unchanged, 81 migrations and none new. Not verified: pages behind the login (the installer never logs in). Rollback: `bash $HOME/ald1n-project/incoming/b1197-installer.sh --rollback`. B1144 to B1197 are never rerun. The next installer is B1198 and the next report number is 1172.
- B1196 is installed on the host (2026-12-29 08:37): `B1196_FINAL=PASS_INSTALLED_B1196_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1170 (`docs/operations/1170-B1196-INSTALLER-20261229-083756.md`), EXIT=0. 24 files (5 new, 19 modified) for PR 532 (one product cover picture in the catalog, admin list, mobile API and Meta feed) through installer PR 533 (main `50f53286`, payload source `f304641e`); tree 8831 to 8836, routes 623 unchanged, 81 migrations and none new. The first run (report 1169, 01:11) was a preflight HOLD with no mutation (scheduled backup window and a failed old-state smoke check). The banner line of both reports still describes the B1195 content; the measured result is `B1196_OVERLAY_24_FILES`.
- B1195 is installed on the host (2026-12-27 11:48): `B1195_FINAL=PASS_INSTALLED_B1195_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1168 (`docs/operations/1168-B1195-INSTALLER-20261227-114834.md`), EXIT=0. 2 modified files for PR 524 (payment and delivery time stored in the application timezone); tree 8831, routes 623, 81 migrations and none new. Existing rows are not changed.
- B1194 is installed on the host (2026-12-27 11:43): `B1194_FINAL=PASS_INSTALLED_B1194_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1167 (`docs/operations/1167-B1194-INSTALLER-20261227-114320.md`), EXIT=0. 325 files (27 new, 298 modified): `composer.lock` and vendor files of PR 520, composer not run; tree 8804 to 8831, routes 623, 81 migrations and none new.
- B1193 is installed on the host (2026-12-26 20:38): `B1193_FINAL=PASS_INSTALLED_B1193_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1166 (`docs/operations/1166-B1193-INSTALLER-20261226-203836.md`; EXIT=0; 9 files (1 new, 8 modified, none deleted) for PR 516 (shipment summary API and overdue shipment reminder) through installer PR 519 (main `b1069e93`, payload source `622a794d`); tree 8803 to 8804, routes 622 to 623, 81 migrations and none new). Checked after the install: `/up` returns 200 and a guest gets 401 on the shipment summary API. The reminder command `app:shipment-overdue-reminders` is scheduled daily at 08:30 Europe/Belgrade. The refreshed `composer.lock` (PR 520) is merged but not on the host; its package B1194 is PR 522. Not verified: a run of the reminder on the host, pages behind the login (the installer never logs in) and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1193-installer.sh --rollback`. B1144 to B1193 are never rerun. The next installer is B1194 and the next report number is 1167.
- B1192 is installed on the host (2026-12-24 13:56): `B1192_FINAL=PASS_INSTALLED_B1192_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1165 (`docs/operations/1165-B1192-INSTALLER-20261224-135638.md`; EXIT=0; 28 files (6 new, 22 modified, none deleted) for PR 507 (settings on/off switches with auto-save), PR 508 (CMS side of the subagent filter), PR 509 (public Meta catalog feed with JPEG images) and PR 510 (sign-in screen with animated background) through installer PR 512 (main `4b2fd501`, payload source `5889e89d`); tree 8797 to 8803, routes 620 to 622, 81 migrations and none new). Checked by hand after the install: `/feed/meta-catalog.csv` returns 200 (31 rows), one feed image returns `image/jpeg` 1024x1536, the `facebookexternalhit` user agent gets 200, `meta-externalagent` gets 403 (expected, Cloudflare), the `robots.txt` content was checked, and the sign-in background was switched to the live one. The banner line of report 1165 still describes the B1191 content; the measured result is `B1192_OVERLAY_28_FILES`. The OTA for the mobile filters (PR 508 and 511) is not published. Not verified: pages behind the login (the installer never logs in) and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1192-installer.sh --rollback`. B1144 to B1192 are never rerun. The next installer is B1193 and the next report number is 1166.
- B1191 is installed on the host (2026-12-24 02:45): `B1191_FINAL=PASS_INSTALLED_B1191_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1164 (`docs/operations/1164-B1191-INSTALLER-20261224-024505.md`; EXIT=0; 5 replaced files for PR 500 (cart and shop motion) and PR 503 (sales by subagent report API) through installer PR 505 (main `181483b4`, payload source `b6fb3410`); tree 8797, routes 619 to 620, 81 migrations and none new). Checked by hand after the install: `/up` returns 200, a guest gets 401 on `/api/v1/admin/reports/subagents`, and the live `cart-ui.js` has the same bytes as `main`. Not verified: pages behind the login (the installer never logs in), the cart motion in a browser and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1191-installer.sh --rollback`. B1144 to B1191 are never rerun. The next installer is B1192 and the next report number is 1165.
- B1190 is installed on the host (2026-12-23 23:57): `B1190_FINAL=PASS_INSTALLED_B1190_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1163 (`docs/operations/1163-B1190-INSTALLER-20261223-235734.md`; EXIT=0; 3 replaced files for PR 499 through installer PR 501 (main `c4c075e1`, payload source `2cea8354`); tree 8797, routes 619, 81 migrations and none new). Public catalog images now revalidate by ETag; checked live after the install: 200 with `ETag` and `private, no-cache`, 304 with 0 bytes, no `Set-Cookie`. During the install the liveness check after the last file group saw 502 responses and passed on the retry after the 125 s hold. PR 500 (CSS animations) and PR 503 (sales by subagent) are merged but not on the host. Not verified: pages behind the login (the installer never logs in) and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1190-installer.sh --rollback`. B1144 to B1190 are never rerun. The next installer is B1191 and the next report number is 1164.
- B1189 is installed on the host (2026-12-23 12:49): `B1189_FINAL=PASS_INSTALLED_B1189_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1162 (`docs/operations/1162-B1189-INSTALLER-20261223-124955.md`; EXIT=0; 7 files (5 new, 2 modified) for PR 496 through installer PR 497 (main `d634437c`, payload source `5f8c1ae5`); tree 8792 to 8797, routes 619, 81 migrations and none new). `/up` is now a public status page with 30 days of history, fed by a sample command every five minutes; checked live on 2026-12-23: 200, all components green. Not verified: pages behind the login (the installer never logs in), the 30 day history over time and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1189-installer.sh --rollback`. B1144 to B1189 are never rerun. The next installer is B1190 and the next report number is 1163.
- B1188 is installed on the host (2026-12-23 02:44): `B1188_FINAL=PASS_INSTALLED_B1188_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1161 (`docs/operations/1161-B1188-INSTALLER-20261223-024402.md`; EXIT=0; 20 files (6 new, 14 modified) from PRs 488 to 493 through installer PR 494 (main `3076ece9`, payload source `1a71de60`); tree 8786 to 8792, routes 615 to 619, 81 migrations and none new). PRs 488 to 494 are merged. Live on the CMS: share preview and contact buttons on the public product page (488), public shop sitemap (489), Instagram slides on the product screen (490), staff scope after order reassignment (491), read-only MCP tools for after-sales, warranties and subagent sales (492), and the API for pending payments and commission statements (493). The first run (report 1160, 02:40) was a preflight HOLD with no mutation because it started inside the window reserved for the scheduled daily backup (`docs/operations/1160-B1188-INSTALLER-20261223-024013.md`). The banner line of both reports still describes the one-file B1187 content; the measured result is `B1188_OVERLAY_20_FILES`. Not verified: the new features live behind a login (the installer never logs in) and PDF generation. Rollback: `bash $HOME/ald1n-project/incoming/b1188-installer.sh --rollback`. B1144 to B1188 are never rerun. The next installer is B1189 and the next report number is 1162.
- B1187 is installed on the host (2026-12-22 15:41): `B1187_FINAL=PASS_INSTALLED_B1187_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1159 (`docs/operations/1159-B1187-INSTALLER-20261222-154146.md`; EXIT=0; installer PR 486 on main `145f772c`, payload source `311cdf00`; 1 modified file (`admin/dictionary/index.blade.php`), 0 new; tree 8786, routes 615, 81 migrations and none new; previous layer B1186). PR 485 is live: the specification field library search matches only the field name and the slug. Not verified: the search live in a browser; drag and save on the new pages; the light theme and mobile. Rollback: `bash $HOME/ald1n-project/incoming/b1187-installer.sh --rollback`. B1144 to B1187 are never rerun. The next installer is B1188 and the next report number is 1160.
- B1186 is installed on the host (2026-12-21 23:27): `B1186_FINAL=PASS_INSTALLED_B1186_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1158 (`docs/operations/1158-B1186-INSTALLER-20261221-232751.md`; EXIT=0; installer PR 483 on main `334a8d25`, payload source `743c95f4`; 7 files: 3 new, 4 modified; tree 8786, routes 615, 81 migrations and none new; no migration, vendor or config change). PR 481 (product type page) and PR 482 (specification field library) are live. Measured live as SuperAdministrator: the Laptop product type page is about 2200 px tall (was about 7570), the specification field library about 2145 px (was about 14015). Not verified: look in the light theme and on mobile; drag and save behavior on the new pages; the view as Administrator and as Subagent. Rollback: `bash $HOME/ald1n-project/incoming/b1186-installer.sh --rollback`. B1144 to B1186 are never rerun. The next installer is B1187 and the next report number is 1159.
- B1185 is installed on the host (2026-12-20 23:53): `B1185_FINAL=PASS_INSTALLED_B1185_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1157 (`docs/operations/1157-B1185-INSTALLER-20261220-235348.md`; PR 477 via installer PR 478; 2 files: `config/trustedproxy.php` new and `bootstrap/app.php` changed, so the client IP is trusted only from Cloudflare ranges; tree 8782 to 8783, verifiedFiles 8783, routes 615 unchanged, 81 migrations and none new; `.env`, composer and vendor unchanged; shop stayed ON). Acceptance probe on the live host: Cloudflare IPv4 and IPv6 sources are accepted, a forged direct `X-Forwarded-For` and `X-Forwarded-Host` are ignored. Not verified: the list of 22 Cloudflare ranges can go stale and needs a periodic check; the real client IP in the rate limiters and the audit log has not been measured on production; a short 502 (about 15 s) appeared right after the install, then 200. Rollback: `bash $HOME/ald1n-project/incoming/b1185-installer.sh --rollback`. B1144 to B1185 are never rerun. The next installer is B1186 and the next report number is 1158.
- B1184 is installed on the host (2026-12-18 19:34): `B1184_FINAL=PASS_INSTALLED_B1184_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1156 (`docs/operations/1156-B1184-INSTALLER-20261218-193449.md`; PR 474 via installer PR 475; 19 files: 5 new, 14 replaced; new MCP tools `product_update`, `product_specifications_set`, `product_images_manage` and `product_archive`, 20 tools in total, `notify` and `status` when creating a product, automatic downsizing of images, no `image_upload_url`; tree 8777 to 8782, routes 615 unchanged, 81 migrations and none new; no vendor, no composer run, `.env` and config unchanged, mail transport and shop state unchanged; `/mcp` without a token returns 401, public pages 200). Acceptance tests on production, 2026-12-19: `product_update` of a description on product 99 PASS, `product_specifications_set` (no-op detection, field write) PASS, `product_images_manage` order on product 98 PASS (restored to the old order), `audit_events_list` shows the source `mcp` and the tool name PASS. Not tested: `notify:false` and image deletion. Known gap: "Windows 11 Pro" without a version is not in the specification dictionary. Rollback: `bash $HOME/ald1n-project/incoming/b1184-installer.sh --rollback`. B1144 to B1184 are never rerun. The next report number is 1157.
- B1183 is installed on the host (2026-12-18 11:16): `B1183_FINAL=PASS_INSTALLED_B1183_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1155 (`docs/operations/1155-B1183-INSTALLER-20261218-111654.md`; PR 471 via installer PR 472; 9 files: 4 new, 5 modified; new MCP tools `product_create` and `product_images_add`, 16 tools in total; tree 8773 to 8777, routes 615 unchanged, 81 migrations and none new; mail transport and shop state unchanged; `/mcp` without a token returns 401, public pages 200). Rollback: `bash ~/ald1n-project/incoming/b1183-installer.sh --rollback`. B1144 to B1183 are never rerun. The next report number is 1156.
- B1182 is installed on the host (2026-12-17 11:47): `B1182_FINAL=PASS_INSTALLED_B1182_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1154 (`docs/operations/1154-B1182-INSTALLER-20261217-114717.md`; PR 467 via installer PR 468; 4 files, all replaced: the storefront stylesheet and three Blade views of the account deletion page `/brisanje-naloga`; tree 8773, routes 615 unchanged, 81 migrations and none new; no vendor, no composer run; mail transport and shop state unchanged). Rollback: `bash ~/ald1n-project/incoming/b1182-installer.sh --rollback`. B1144 to B1182 are never rerun. The next report number is 1155.
- B1181 is installed on the host (2026-12-16 20:55): `B1181_FINAL=PASS_INSTALLED`, report 1153 (`docs/operations/1153-B1181-INSTALLER-20261216-205511.md`; 8 files: 3 new, 5 modified; tree 8773, routes 610 to 615, 81 migrations and none new; no vendor, no composer run, `.env` and mail transport unchanged). New screen Integrations (`/admin/settings/integrations`, SuperAdministrator only) for the MCP tokens and the ad feed token; only the SHA-256 fingerprint of a token is stored. Not checked: pages behind the login, the Integrations screen with real tokens, e-mail. Rollback: `bash ~/ald1n-project/incoming/b1181-installer.sh --rollback`. B1144 to B1181 are never rerun. The next report number is 1154.
- B1180 is installed on the host (2026-12-16 17:20): `B1180_FINAL=PASS_INSTALLED_B1180_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1152 (`docs/operations/1152-B1180-INSTALLER-20261216-172017.md`; PR 461, MCP phase 3; 6 files: 1 new, 5 modified; tree 8770, routes 610 unchanged, 81 migrations and none new; no vendor, no composer run, `.env` unchanged). Rollback: `bash /home/icaffeco/ald1n-project/incoming/b1180-installer.sh --rollback`. B1144 to B1180 are never rerun. The next report number is 1153. The installer does not log in, so the owner checks authenticated pages.
- B1179 is installed on the host (2026-12-16 12:48): `B1179_FINAL=PASS_INSTALLED_B1179_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1151 (`docs/operations/1151-B1179-INSTALLER-20261216-124801.md`; PR 452, 453, 455 and 456; 16 files: 6 new, 10 modified; tree 8769, routes 610 unchanged, 81 migrations and none new; no vendor, no composer run). Contents: MCP hardening on the host; the ad feed has the new fields `serija`, `model` and `tip_artikla`; the Instagram slide route returns 404 with a reason and `ig:slides` prints that reason; the `ads:sync` scaffold is installed but switched off. Rollback: `bash /home/icaffeco/ald1n-project/incoming/b1179-installer.sh --rollback`. B1144 to B1179 are never rerun. The next report number is 1152. The installer does not log in, so the owner checks authenticated pages.
- B1178 is installed on the host (2026-12-16 08:09): `B1178_FINAL=PASS_INSTALLED_B1178_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`, report 1150 (vendor overlay from PR 447, 1302 files: 15 new, 1287 modified, none deleted; tree 8763, routes 610 unchanged, no migrations, 81 ran and 0 pending; no composer run). The installer does not log in, so the owner checks authenticated pages. The next report number is 1151.
- B1177 is installed on the host (2026-12-15): `B1177_FINAL=PASS_INSTALLED_B1177`, report 1149 (PR 436 to 439, 33 modified files, tree 8748, routes 609 to 610, no new migration). Open: mobile PR 440 (dictionary) waits for two lab checks, then OTA. The public ordering title stays Proizvodi (the storefront file is outside the package). Withdrawal reversal is done (PR 438).
- B1175 is installed on the host (2026-12-15): `B1175_FINAL=PASS_INSTALLED`, report 1147. The first attempt (report 1146) ended in HOLD because a cached configuration existed on the host; it was removed with `config:clear` and the installer was rerun. Payload source `3f908ccf`, 75 files (11 new, 64 modified), host tree 8745 files, routes 606 to 609 (`admin.products.inline-update`, `admin.payments.pending`, `admin.users.retired`), migrations 80 to 81 (`2026_12_14_000001_add_channel_to_audit_logs`, nullable `audit_logs.channel`). The database backup was verified before the migration. Reports 1146 and 1147 are archived in `docs/operations/`, like reports 1141 to 1145.
- B1172 (Instagram slides) and B1173 (account deletion, passkey `discouraged`, Instagram v2) were installed earlier. B1174 (MCP, report 1145) was installed on 2026-12-14.
- MCP: the owner turned it on (`MCP_ENABLED`), System Health shows "MCP: Uključen" and the Claude Code server `ald1n-cms` is Connected. Phase 1 is read-only. Owner decisions: customer personal data may go to the AI provider (not checked legally), write cap 200 per day, token lifetime 30 days. Phase 2 (writing) is not started in this file's last verified state; since then the owner has issued a write token (2026-12-16). Writing takes two steps (prepare, then confirm), with the cap of 200 writes per day. The old read-only token must be revoked; that revocation is NOT confirmed. Orders (B1180, PR 461): `orders_list` and `orders_get` are extended, and `order_set_status` changes an order status in two steps (prepare, then confirm), for SuperAdministrator only, within the same cap of 200 writes per day.
- Before B1175 (historical): B1169 is installed on the host: `INSTALLED_PASS`. Report 1138 (`docs/operations/1138-B1169-INSTALLER-20261211-111839.md`, SHA-256 `BD307F2990967D8B388A82204BA00D8CA26E7004C0B157BFE3775884107F2AE6`). Host tree: 8694 files, 602 routes, 80 migrations.
- The first B1169 attempt (report 1137, 2026-12-11 08:14) rolled back to the B1168 state. The log held one new passkey line, `User authentication required` (Webauthn), unrelated to the installer. That message appears almost every day since 2026-11-26. Open: investigate the passkey flow in the application.
- Chain under it: B1168 (report 1136), B1166 (report 1135), B1165 (report 1134), B1164 (reports 1132, 1133), B1163 (report 1131), B1161 (report 1128). B1162 rolled itself back (reports 1129, 1130) and is not rerun.
- trazimnudim partner feed (PR 374): `GET /feed/trazimnudim.json`, Bearer token, the token hash is read from `AD_FEED_TRAZIMNUDIM_TOKEN_SHA256`. The older "NOT on host" line is out of date. `AdFeedController.php` and `AdFeedService.php` are in the host manifests of report 1143 (B1172, before its install) and of report 1151 (B1179, which replaces `AdFeedService.php`), and the owner reported on 2026-12-16 that the endpoint exists on the host. Not confirmed from the repo: whether the hash is set and whether the colleague has a token.
- B1167 (host deletion): design in `tools/storefront/b1167/DESIGN-SR.md` (PR 345, FE-05 addendum PR 349). Outcome:
  - Report 1139 (2026-12-12 15:55): `B1167_FINAL=HOLD`, preflight blocked, no mutation (`CANDIDATE_LOCAL_SHA256_MISMATCH`, `ROUTE_COUNT_NOT_THE_B1169_COUNT`).
  - Report 1140 (2026-12-12 17:51): `B1167_FINAL=PASS_INSTALLED_B1167_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED`. Deleted on the host: `app/Console/Commands/ReleaseIntegrityCommand.php`, `public/assets/js/ald1n-liquid-glass-r3.js` and the three files in `public/assets/js/vendor/liquid-glass-web/` (`LICENSE`, `geometry.js`, `liquid-glass.js`), plus two empty folders. No new or modified files, no migration, routes 603 to 603, tree 8691 files. Rollback: `bash /home/icaffeco/ald1n-project/incoming/b1167-installer.sh --rollback`.
  - Owner decisions of 2026-12-11 that stayed in force: `MANIFEST-SHA256.txt` is not touched, the other orphans stay, `runtime-directories.json` is not changed. The installer does not log in, so the owner checks the authenticated pages.
  - Draft PR 376 held `PREP-STATUS-SR.md`; check its state in GitHub.
- The legacy database `icaffeco_cms` was dumped and dropped on 2026-12-01. The legacy code was removed in PR 297.
- `mobile-build.ald1n.com` is retired. Native builds run on the owner's PC with `eas-cli@27.11.0`.
- Visitor IPs: trusted proxies are configured since B1185 (PR 477). The client IP is read from the forwarded header only when the request comes from a Cloudflare range; a forged header from any other source is ignored. The range list is a fixed copy and needs a periodic check.
- Cloudflare edge (owner-reported 2026-12-21, set in the Cloudflare dashboard, not in this repo): HSTS is on (max-age 6 months, includeSubDomains, no preload), the minimum TLS version is 1.2, and one rate-limit rule covers `/login` and `/mcp`. SSL mode Full (strict) is NOT on, because two subdomains have an invalid origin certificate. Locking the origin to Cloudflare is only a plan. Not verified from the repo.
- Scheduler: `schedule:run` is active, confirmed on 2026-12-16 12:53 from the host user's process list. The cron runs `cd ~/ald1n-project/apps/cms/current && php artisan schedule:run` every minute, and `app:order-email-dispatch` was running. `crontab -l` was not printed.

## Mobile

- App version `1.0.0` (`apps/mobile/current/package.json`, `app.config.js`). The old `1.5.0` variant and its `isApprovedV15Build` gate were removed (MOB-07, PR 348).
- Expo `~58.1.1`, React Native `0.88.1`, React `19.3.0`, `expo-updates ~58.0.23`.
- The sales by subagent screen and its read-only API endpoint (PR 503) are merged. The API is on the host since B1191. The OTA for the screen is not published. The mobile filter bars and subagent filter (PR 508) and the animated background option (PR 511) are merged; the CMS side of PR 508 is on the host since B1192, and their OTA is not published.
- Play runtime `1.0.0-m17-sdk58-play4`. Google Play Build 33 is publicly released (confirmed by the owner on 2026-12-22). Builds 30 and 31 were still in use on about 11 devices with older Expo native patch versions (earlier measurement, not rechecked).
- OTA for the mobile screens of PR 493 (pending payments, commission statements) was published on 2026-12-23: group `8e563520-6e4f-42a1-8f8d-ffcdbb49c402`, runtime `1.0.0-m17-sdk58-play4`. The owner confirmed it on a phone.
- OTA for PR 369 (mobile 403 and 422 error handling) is published.
  - Production group: `9241b4a9-89e1-47d3-a762-1e4c7eb04fc8`.
  - Candidate: `fe5bfb19-056b-470c-a95d-9bc1e860fc5e`.
  - Source commit `b25c89a9`, runtime `1.0.0-m17-sdk58-play3`.
  - Rollback: republish group `8b5c57c3-21b5-4a2c-856c-471c074641a1` (the previous production group, source `b1ad307c`, includes PR 354, 359 and 360).
  - The check on a device (force-close and reopen) is not done.
- Camera and barcode scanner are parked. Treat the app as camera-free.
- The `X-Mobile-Client` header carries the real app version (PR 291).

## trazimnudim.com

- The site is not WordPress. `/api` returns 404, `/api/v1` returns 403, the listing form is at `/postavi-oglas`.
- Owner decision: the colleague gets a technical brief (the `briefs\` folder is not in the repo) and we ask for his specifications.
- Automatic publishing and a "sync all" option in the CMS settings wait until the colleague returns the API and format.

## Done since the last handoff (2026-08-20)

- v0.8.0 and the SDK 57 refresh are history. The app is 1.0.0 on SDK 58.
- 2026-11-28 code audit: 17 of 22 items done, 2 partial, 3 open. Details in `status/STATUS-20261208.md`.
- Security PRs 2026-12-01 to 2026-12-06: CSV formula injection (306), tenant scope in the customer portal (307), report schedules (308), user and group rules (309, 322), upload extension from content (305, 315), image EXIF and size limits (317), session revocation (320), money-affecting settings for SuperAdministrator only (321), write throttles on admin routes (316, 324), mobile hardening (323).
- CI: shards for admin visual QA (328), workflow hygiene (329), pinned action SHAs (314).
- PRs 364 to 370 (cleanup, 24-hour expiry of public reservations, rate limiters, commission without a rate rejected, mobile 403 and 422 handling, report 1136) and 371 to 375 are merged. B1169 carried #365, #366 and #367 to the host (7 files: 2 new, 5 modified; report 1138). #364 (cleanup) and #368 (test fix) are repository-only, #369 shipped through OTA, #370 and #371 to #375 are documentation.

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

Done, checked against `main` at `f9d2ee9d` (2026-12-21):

- Reversing a withdrawn account: done. The "Vrati nalog" button and the route `users.restore` exist (PR 438, `resources/views/admin/users/retired.blade.php`); the package of B1177 (report 1149) carried PR 436 to 439.
- Vocabulary "Artikal" and the withdrawal text: done in the CMS (PR 439, B1177) and merged in the app (PR 440, 2026-12-16). Not verified: whether the OTA for PR 440 is published, and the final wording of "Otkaži/Storniraj" (commission reversal still says "Storniraj").
- SUB-06 "Naruči odmah": the button on the catalog card and product detail is done (PR 437, `OrderNowFromCatalogTest`, B1177). Not verified: whether "fewer required fields" was part of it.
- System Health only for SuperAdministrator: done (PR 436, `system.health` in `User::SUPERADMIN_ONLY_ABILITIES`, `SuperadminOnlySystemPermissionsTest`, B1177).
- PR 389 (old passkey document): closed on 2026-12-15, not merged.

Notes of 2026-12-22:

- Offsite database copy: a local script on the owner's side copies it to the owner's NAS. It pulls only the daily database dump, not files, so uploaded and private files have no offsite copy from it. This replaces the item "Offsite copy of backup 227". Not verified from the repo.
- Brand and type changes: dropped by the owner.
- Animations: the analysis recommends CSS without GSAP; the first cart and shop polish (PR 500) is on the host since B1191.

Open (state 2026-12-26):

- External uptime monitoring: waits for an account from the owner.
- Offsite copy of the database dump to the NAS is scheduled daily (see the notes of 2026-12-22; files are not covered).

- Link `/brisanje-naloga` in Play Console (not done).
- Answer from the colleague at trazimnudim.com about the API and format.
- Checks behind the login (the installers do not log in): Administrator and SubAgent views, mobile layout, light theme. Inline edit of price and stock was not checked either.
- OTA for the account deletion screens and for PR 440: not verified. The deletion screen code is on `main` (PR 428), but no report in `docs/operations` shows an OTA for it.
- Cloudflare permission for `meta-externalagent` on `/ig/`: not verified.
- Old read-only MCP token: revocation not confirmed.
- Animations and UI improvements: PR 500 installed (B1191); the rest is not started.
- OTA for the sales by subagent screen (PR 503): not published.
- OTA for the mobile filters (PR 508 and 511): not published.
- PR 517 (mobile shipping shortcuts), PR 518 (SDK 58 patches, runtime play5) and PR 522 (B1194 package): open, not merged.

Older list (written 2026-12-12, partly done; items 9 to 11 and the UX packages below are now installed):

1. Check the OTA (PR 369) on a device: force-close and reopen the app.
2. trazimnudim feed (PR 374): the code is on the host (see Production). Open: the owner sets `AD_FEED_TRAZIMNUDIM_TOKEN_SHA256` over SSH if not done; the token goes to the colleague only through a secure channel.
3. B1167: done (report 1140, PASS).
4. trazimnudim.com: send the technical brief to the colleague and wait for his API and format.
5. Investigate the passkey line `User authentication required` (Webauthn) in the application.
6. `schedule:run` in cPanel Cron Jobs: confirmed active on 2026-12-16.
7. Offsite copy: database dump only, see the notes of 2026-12-22; files are not covered.

Housekeeping:

8. Keep `docs/operations/000-LATEST.md` and `AGENTS.md` in step with every install.

Planned (nothing deployed):

9. Instagram slide generator in the CMS (PHP, Imagick/GD): public route `GET /ig/{sku}/{n}.jpg` (1080x1350 JPEG, slides 1-10), cached in `storage/app/ig-slides`, throttled, only in-stock SKUs with a photo, field `ig_slajdovi` in `/feed/trazimnudim.json`, Artisan `ig:slides`. Plan: `docs/plans/ig-slides-plan-SR.md` (branch `feat/ig-slides`, worktree `wt-igslides`).
   Steps: 1 recon, 2 renderer core, 3 route + cache + guard, 4 tests, 5 review + draft PR, 6 host install via installer (the owner runs it), 7 local `instagram_publish.py` reads the feed.
   Open: Cloudflare vs Meta crawlers on cms.ald1n.com, Imagick version on the host, render time (<= 2 s), poster/rotation config vs DB field.

10. MCP server for the CMS (owner request 2026-12-13: manage the whole CMS through an AI assistant). Recommended: thin layer over the existing `/api/v1` with one scoped token per user (same permissions, audit tag `ai`), not direct database access. Plan and recon: `docs/plans/mcp-server-plan-SR.md`.
   Steps: F0 route list and response review, F1 read-only (10 tools, local stdio), F2 write products and stock with two-step confirm, F3 orders and payments (SuperAdministrator only), F4 optional `/mcp` endpoint in Laravel.
   Open: who uses it, stdio vs `/mcp`, whether AI may write payments, customer data sent to the AI provider, daily write cap.

11. Account deletion in the Android app (owner request 2026-12-13). Recon found that self-service deletion (API, public page, app screen, 14-day grace, anonymisation) and admin retirement already exist on `main`. Gaps: admin retirement does not anonymise personal data, final deletion needs `schedule:run` (active since the 2026-12-16 check), Play Console link and the store build are not verified. Plan: `docs/plans/account-deletion-plan-SR.md`.
   Steps: 1 confirm cron, table, Play link and store build, 2 owner decisions, 3 CMS admin anonymisation + tests + installer, 4 app admin screen + error messages as OTA (no native build), 5 update data-safety doc.
   Open: anonymise vs deactivate on admin delete, grace period (14 or 30 days), who may delete whom, cron status, languages beyond Serbian.

## UX paketi 2026-12-14 (A do F u produkciji od B1175, 2026-12-15)

Status 2026-12-15: all packages A to F are in production through B1175, except A4, which was skipped. The paragraphs below keep the original plan as history.

Checked in a real browser as SuperAdministrator: dashboard with "Fokus danas" and "Stanje sistema", catalog (filters on the right, 0 cropped images, 4 columns, buttons 36 and 44 px), "Uplate na čekanju", "Povučeni nalozi", audit with the "Kanal" filter, orders.

NOT checked: the Administrator and SubAgent views, the mobile layout, price and stock change by click (inline edit), the light theme.

Original plan (2026-12-14): the owner accepted all six packages from the read-only UX review (SubAgent, Administrator, SuperAdministrator, design consistency). The detailed review files stay local and are not in the repo. Effort is taken from the review summaries: S small, M medium, L large.

Order of execution (original plan): A and B first (visible to every user), C next for safety, then D, E, F. Every package that changes the CMS needs a new installer through the usual chain: PR, merge, dry-run, backup, owner GO, installer, numbered report. Package F item SUB-06 also needs a separate owner decision on a business rule before any code.

- Package A, catalog (effort L in total, SUB-02 is the large item). Goal: the SubAgent reaches the catalog in one click and filters without opening a drawer.
  - SUB-01 direct "Katalog" link in the main menu (S).
  - SUB-02 filters always visible on the right on desktop, applied automatically (L).
  - SUB-03 check the cropped product image first, then change the card image (S). Verify before editing.
  - DES-01 to DES-04 one button in the catalog card and a fixed card height, with aligned bottoms and a consistent quantity control (S each).
- Package B, design system (effort M in total). Goal: one button scale, one focus ring, readable fields and one pattern for confirmations.
  - DES-05, DES-06 button scale sm, md, lg instead of six heights, with a check against mixing sizes in one row (M, S).
  - DES-08 visible focus ring on every page (S).
  - DES-15 form field border contrast (S).
  - DES-16 one status colour map instead of local copies (M).
  - DES-17 one confirmation dialog instead of 52 `confirm()` calls (M).
  - One shared vocabulary for action names (no review ID, effort S to M, to be scoped when the package starts).
- Package C, security and safety (effort M in total). Goal: close the review findings on admin screens before the visible work in D to F.
  - SA-01 audit view protection (S).
  - SA-02 confirmation and error handling for the retention action (S).
  - SA-05 error card that does not read the whole log (S).
  - SA-07 stronger confirmation for account withdrawal (M).
  - Public repo: titles only. Details are discussed with the owner outside the repo.
- Package D, Administrator (effort L in total, ADM-06 is the large item). Goal: fewer clicks for the daily order and stock work.
  - ADM-01 dashboard counts link to a matching list (S).
  - ADM-02 confirm an order from the list (M).
  - ADM-03 "Uplate na čekanju" page (M).
  - ADM-04 cancel in a dialog (S).
  - ADM-05 stock with search (M).
  - ADM-06 inline edit of price and stock (L).
  - ADM-07 "Fokus danas" at the top of the dashboard (S).
- Package E, SuperAdministrator system (effort M in total). Goal: one place for system health and a cleaner menu.
  - SA-03 "Stanje sistema" page (M).
  - SA-04 "Sistem" group in the menu and removal of the duplicate "Grupe pristupa" (S).
  - SA-06 source tag in the audit: web, mobile, mcp (M).
- Package F, SubAgent ordering (effort M in total). Goal: fewer reloads and fewer required fields.
  - SUB-04 add to cart without a full page reload (M).
  - SUB-05 "Nazad na artikle" keeps filters and page (S).
  - SUB-06 "Naruči odmah" and fewer required fields (M). Blocked until the owner decides the business rule.
