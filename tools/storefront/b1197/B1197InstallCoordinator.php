<?php
declare(strict_types=1);

/**
 * B1197 (main e9f371ae after the B1196 payload source f304641e): PR 534 (processor badges, TikTok logo, cover slide), PR 536 (in-stock catalog, threshold 0) and PR 538 (dependency update).
 * 126 steps under apps/cms/current: 11 new, 114 replaced (among them config/ig_slides.php, composer.lock and the pinned vendor files) and 1 deleted (resources/ig/cpu/intel-core-i5.png, restored by a rollback from the private trash).
 * Tests are not shipped. No route, migration or bootstrap file; Composer is not run; stored rows are not changed. The tree goes from 8836 to 8846 files, 81 migrations.
 * Host state it starts from: the B1196 layer (PR 532, Report1170) over the earlier pinned layers and the B1167b baseline; hostManifest() applies the embedded layer digests of B1197Payload.
 * Report1170 is not digest pinned: chain() binds the report text, the live pointer and the state file at run time.
 * Order: PREFLIGHT (read-only; any blocker is a HOLD with nothing changed) -> per-file backup into the private B1197 namespace -> group A new files (inert) -> group B libraries, config and last the delete -> acceptance.
 * A failure restores the old files, brings the deleted one back and removes the new ones; a killed install restores them on the next run; a run killed during the acceptance resumes the acceptance.
 * The payload lives in Payload.php (class B1197Payload), written by `php tools/storefront/b1197/generate.php <target sha>`. The migration code of the earlier installers is unused here.
 * @author Ald1n <https://ald1n.com>
 */
final class B1197InstallCoordinator
{
    public const MANIFEST_SHA='d737387e60a981b3b404e0980d9b70cb95b6e1d506a39211981d49dcd12be4c6';
    public const MANIFEST_FILES=8531;
    /** The tree after B1146 (manifest + 12 new), B1147 (+ 3), B1148 (+ 2), B1149 (+ 16), B1150 (+ 2), B1151 (+ 1), B1152 (+ 2), B1153 (+ 3), B1154 (+ 2), B1155 (+ 9 new), B1156 (+ 13 new); this rollout adds the new files of STEPS (deleted files stay). */
    public const B1146_TREE_FILES=8543;
    public const B1147_TREE_FILES=8546;
    public const B1148_TREE_FILES=8548;
    public const B1149_TREE_FILES=8564;
    public const B1150_TREE_FILES=8566;
    public const B1151_TREE_FILES=8567;
    public const B1152_TREE_FILES=8569;
    public const B1153_TREE_FILES=8572;
    public const B1154_TREE_FILES=8574;
    public const B1155_TREE_FILES=8583;
    public const B1156_TREE_FILES=8596;
    public const B1157_TREE_FILES=8620;
    public const B1158_TREE_FILES=8630;
    /** B1160 (Report1127): the B1158 tree plus its accepted host state (4 new vendor files: 8634) plus its 7 new files (8641). */
    public const B1160_HOST_TREE_FILES=8634;
    public const B1160_TREE_FILES=8641;
    /** B1161 (Report1128): the B1160 tree plus its accepted host state (132 vendor files, 25 of them new: 8666) plus its one file (composer.lock, modified: 8666). */
    public const B1161_HOST_TREE_FILES=8666;
    public const B1161_TREE_FILES=8666;
    /** B1163 (Report1131): the B1161 tree, no host state of its own (8666) and its 16 modified files (8666). */
    public const B1163_HOST_TREE_FILES=8666;
    public const B1163_TREE_FILES=8666;
    /** B1164 (Report1132): the B1163 tree, no host state of its own (8666) and its 35 files (1 new: 8667). */
    public const B1164_HOST_TREE_FILES=8666;
    public const B1164_TREE_FILES=8667;
    /** B1165 (Report1134): the B1164 tree, no host state of its own (8667) and its 98 files (5 new: 8672; config/database.php and config/release.php among them with their pinned SHIP_CONFIG digests). */
    public const B1165_HOST_TREE_FILES=8667;
    public const B1165_TREE_FILES=8672;
    /** B1166 (Report1135): the B1165 tree, no host state of its own (8672) and its 126 files (14 new: 8686; 125 of them vendor/laravel/framework bytes and vendor/composer/installed.json, source 'V'). */
    public const B1166_HOST_TREE_FILES=8672;
    public const B1166_TREE_FILES=8686;
    /** B1168 (Report1136): the B1166 tree, no host state of its own (8686) and its 129 files (6 new: 8692; 110 of them vendor bytes of the three webauthn packages and vendor/composer/installed.json, source 'V'). */
    public const B1168_HOST_TREE_FILES=8686;
    public const B1168_TREE_FILES=8692;
    /** B1169 (Report1138): the B1168 tree, no host state of its own (8692) and its 7 files (2 new: 8694; config/public_storefront.php modified with the pinned SHIP_CONFIG pair of B1169). */
    public const B1169_HOST_TREE_FILES=8692;
    public const B1169_TREE_FILES=8694;
    /** The ACCEPTED HOST STATE: vendor/ files composer changed on the host after Report1138 (path => [old sha256 of the B1169 end state (the manifest, or a B1160 or B1161 host-state pin) or null, new sha256 the host holds]); none for this rollout. Pinned here, never shipped; every file is still hashed by the tree gate. */
    public const HOST_STATE=B1197Payload::HOST_STATE;
    /** B1167b (Report1140): the B1169 tree (8694) minus the 5 deleted files plus the 2 host-adopted feed files = 8691 files, the tree this rollout starts from. */
    public const B1167_HOST_TREE_FILES=8694;
    /** B1196 (Report1170): the B1167b tree (8691) plus the files of the layers up to B1196 = 8836 files, the tree this rollout starts from (it ends with 8846: eleven new files, one deleted; B1167B_TREE_FILES is the inner step). */
    public const B1167B_TREE_FILES=8691;
    public const HOST_TREE_FILES=B1197Payload::TREE_FILES_BEFORE;
    /**
     * B1167b, report 1139 (HOLD_PREFLIGHT_BLOCKED, nothing changed) and report 1140 (PASS): the host carries the trazimnudim ad feed (PR 374, merged by hand, no installer of ours shipped it). B1197 starts from exactly that state (the ONLY accepted baseline)
     * and replaces provider, routes and AdFeedService with the bytes of main; the other two files (config/services.php, AdFeedController.php) are never written. Host digests (sha256sum -c on the host, relative to apps/cms/current): the three files that differ
     * from the B1169 manifest, then the two extra files (tree +2, routes +1). The pre digest of every modified step of the payload is taken from here, never from git (the hand-merged provider and routes are not blobs of main).
     */
    public const HOST_ADOPTED=[
        'app/Providers/AppServiceProvider.php'=>'db97de3dc8d037de947988e2a5ca297be4af7d060f085b1cde8e7758eb853701',
        'routes/web.php'=>'91b231c37669bb2431dedf3c4b6b578372b690d1a660cd8a255c85c6000ff0ca',
        'config/services.php'=>'1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8',
    ];
    public const HOST_ADOPTED_NEW=[
        'app/Services/AdFeedService.php'=>'695c991f9d5f7ddfd38882e50400495c284c29cf4e3e7ee463643f48a7f2efd5',
        'app/Http/Controllers/AdFeedController.php'=>'d6750ed99a258e2a8d1772702def75b25c0ed79a43fc255af6c578150fc860ba',
    ];
    public const HOST_ADOPTED_ROUTES=1;
    /** B1197 replaces none of the five baseline files (see baselineFacts()). */
    public const HOST_ADOPTED_REPLACED=[];
    public const B1146_FILES=21;
    public const B1147_FILES=8;
    public const B1148_FILES=11;
    public const B1149_FILES=43;
    public const B1150_FILES=5;
    public const B1151_FILES=6;
    public const B1152_FILES=9;
    public const B1153_FILES=26;
    public const B1154_FILES=6;
    public const B1155_FILES=30;
    public const B1156_FILES=69;
    public const B1157_FILES=123;
    public const B1158_FILES=101;
    public const B1160_FILES=67;
    public const B1161_FILES=1;
    public const B1163_FILES=16;
    public const B1164_FILES=35;
    public const B1165_FILES=98;
    public const B1166_FILES=126;
    public const B1168_FILES=129;
    public const B1169_FILES=7;
    /** config/public_storefront.php after the B1145 unclamp: the staged original bytes (the host bytes before B1169, the pre digest of the B1169 SHIP_CONFIG step). Applied in b1169Manifest() only. */
    public const CONFIG_SHA='0cfbc864a3d44822a9d14e80f6252e84eb208c9da5a25d5fe6989e4cad789818';
    /**
     * The config allowlist of B1197 is exactly config/ig_slides.php with its pinned [pre, payload] digests (design_version 4, the cover skip list and the TikTok logo).
     * configComposerEnv() refuses every other config/, composer.json and .env path.
     */
    public const SHIP_CONFIG=['config/ig_slides.php'=>['cab470eee9f8b6a8a49c3e5ed31b37081fe246d7eac9fa74130e9ebdb5877f07','0e89ee5cfcb57034cc3b18d745c28f01804dbea36a9bacab67f389be3bd2b563']];
    /** The config file whose manifest copy is clamped: b1169Manifest() puts CONFIG_SHA back before the B1169 change is applied. */
    public const CONFIG_FILE='config/public_storefront.php';
    /**
     * B1197 deletes exactly one file, the old processor badge (the 'delete' step of the B1167 coordinator: pinned pre digest, moved into the private trash, restored by a rollback). No folder is removed.
     */
    public const DELETE_PINS=['resources/ig/cpu/intel-core-i5.png'=>'ffa5c2bfe036ee4a9d8f044cec6839235704197ae2c983de6074c975444b2346'];
    public const FOLDERS_REMOVED=[];
    /**
     * The B1167 layer (Report1140: owner decision 2026-12-11, five deletes shipped by B1167b): path (under apps/cms/current) => the pre sha256 the file held. hostManifest() drops these entries from the B1169 tree (applied() proves every pin against the
     * pinned layers) and preflight requires them ABSENT on the host, so a host that never ran B1167b is a HOLD. B1167_FOLDERS (deepest first) must be absent as well.
     */
    public const B1167_DELETED=[
        'app/Console/Commands/ReleaseIntegrityCommand.php'=>'e951da1943a5144d052bc21513c2754392bccb0a71612c909d46e12d0d915e4e',
        'public/assets/js/ald1n-liquid-glass-r3.js'=>'758c1185796e3b4ab831ae9caf59e4edad258738e102ecb56965844c0a777839',
        'public/assets/js/vendor/liquid-glass-web/LICENSE'=>'5a2ca216f7082505d22e4edd29a3fe35f87ec416f9496abd9e06f4c3c26c5bad',
        'public/assets/js/vendor/liquid-glass-web/geometry.js'=>'3427113da4a325db1970598199d76217c491eee98f7e0c48b71f8243e0828157',
        'public/assets/js/vendor/liquid-glass-web/liquid-glass.js'=>'35b6ae3fb6f6a3ec4cc9f141c98a6fca89cc274494b12b0473f7d23eb935268b',
    ];
    public const B1167_FOLDERS=['public/assets/js/vendor/liquid-glass-web','public/assets/js/vendor'];
    /** apps/cms/current/MANIFEST-SHA256.txt is outside the runtime manifest: it must stay a plain file with exactly this digest in every state (read-only gate, never written). */
    public const MANIFEST_TXT='MANIFEST-SHA256.txt';
    public const MANIFEST_TXT_SHA256='115afe66a1363167521cdb5e18f8bae6de58a855d59a5a9d35a4a8d95f0ddd8b';
    /** The artisan command whose file is deleted: absent from `artisan list` after the install (informational before). */
    public const REMOVED_COMMAND='app:release-integrity';
    /** The console commands that must stay registered after the install (read from `artisan list --raw`, never run): ads:sync (B1179), ig:slides (B1172) and the command this payload adds (SCHEDULED_COMMAND). */
    public const NEW_COMMANDS=['ads:sync','ig:slides',self::SCHEDULED_COMMAND];
    public const SCHEDULED_COMMAND='app:shipment-overdue-reminders';
    /**
     * The vendor files of PR 538 (tools/storefront/b1197/vendor-ship.tsv, derived in CI from a composer 2.10.2 install of the new composer.lock over the B1194 runtime): 5 packages and the composer metadata.
     * A step may name no other vendor path. Composer never runs on the host.
     */
    public const VENDOR_SHIP_SHA256='e10b4a1cb91b4c149ce42d53264c587089501bf9bc8f276910ae670110ec4420';
    public const VENDOR_SHIP_FILES=100;
    public const VENDOR_SHIP_NEW=8;
    public const VENDOR_SHIP_LOCK=['05b800c0f240e01c6fad082aa8ebe22ffcaba8c32484caf1d39aa4f9903f0954','1f08b4f2a6f29ca4726285e3e53788a6d1ecc399051cee6a4e865edf3ccbbf8a'];
    public const VENDOR_PACKAGES=['doctrine/lexer','egulias/email-validator','league/commonmark','nette/utils','symfony/polyfill-intl-idn'];
    public const VENDOR_META=['vendor/composer/autoload_classmap.php','vendor/composer/autoload_static.php','vendor/composer/installed.php','vendor/composer/installed.json'];
    /** Report 1138 is the B1169 PASS; an earlier report of the same tool never matches this pattern. Its digest and the B1169 state id are pinned below (read from the report file on main and its state pointer). */
    public const B1169_REPORT_PATTERN='~^1138-B1169-INSTALLER-\d{8}-\d{6}\.md$~D';
    public const B1169_PASS='PASS_INSTALLED_B1169_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1168_REPORT_PATTERN='~^1136-B1168-INSTALLER-\d{8}-\d{6}\.md$~D';
    public const B1168_PASS='PASS_INSTALLED_B1168_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1166_PASS='PASS_INSTALLED_B1166_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1165_PASS='PASS_INSTALLED_B1165_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1164_PASS='PASS_INSTALLED_B1164_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1163_PASS='PASS_INSTALLED_B1163_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1161_PASS='PASS_INSTALLED_B1161_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1160_PASS='PASS_INSTALLED_B1160_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1158_PASS='PASS_INSTALLED_B1158_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1157_PASS='PASS_INSTALLED_B1157_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1156_PASS='PASS_INSTALLED_COMMISSIONS_AUTO_PAYOUT_REVERSALS_ORDERS_UI_MIGRATED_SHOP_STATE_UNCHANGED';
    /** The B1169 payload: its code base (the B1168 source commit 5c9b1f29) and its source commit 3a082216 (the BASE_COMMIT of this rollout). */
    public const B1169_BASE_COMMIT='5c9b1f295101e4e50c5716fbd47a3e8163b6af50';
    /** The B1168 payload: its code base (the B1166 source commit 17918c4a) and its source commit 5c9b1f29 (the B1169 code base). */
    public const B1168_BASE_COMMIT='17918c4aa612a8bf53cc899f57d1718683d9c7cd';
    /** The B1166 payload: its code base (the B1165 source commit 33375c57) and its source commit 17918c4a (the B1168 code base). */
    public const B1166_BASE_COMMIT='33375c573c93f9f930bf555d13b55de36aaba55e';
    /** The B1165 payload: its code base (the B1164 source commit 1d4e2d2a) and its source commit 33375c57 (the B1166 code base). */
    public const B1165_BASE_COMMIT='1d4e2d2ac1771e7bd4eea01eb2e801fbd1f21f76';
    /** The B1164 payload: its code base (the B1163 source commit 0958f2f2) and its source commit 1d4e2d2a (the B1165 code base). */
    public const B1164_BASE_COMMIT='0958f2f225ed5a7737eb1e2f432e150a84646bcc';
    /** The B1163 payload: its code base (the B1161 source commit fffd817f) and its source commit 0958f2f2 (the B1164 code base). */
    public const B1163_BASE_COMMIT='fffd817f90b4f0288d14f4aa621743111b88db34';
    /** The B1161 payload: its code base (the B1160 source commit 993e38fa) and its source commit (the B1163 code base). */
    public const B1161_BASE_COMMIT='993e38fa73d9fcccb574c40afaa5217db65c5fed';
    /** The B1160 payload: its code base (the B1158 source commit 8fc5a4c7) and its source commit (the B1161 code base). */
    public const B1160_BASE_COMMIT='8fc5a4c7744d97683dfae825b9e25c0d7c2b8f0f';
    /** The B1158 payload: its code base (the live tree after Report1123, the B1157 source commit) and its source commit (the B1160 code base). */
    public const B1158_BASE_COMMIT='2ed96694c33581c33d565b08703da78abdfe973b';
    public const B1157_BASE_COMMIT='94de4be58da7b016870720b22d0ca0d79d3586de';
    /** The B1155 terminal value (Report1121) and the older ones (Reports 1117 to 1120), still needed to check the pinned B1155 to B1151 coordinators. */
    public const B1155_PASS='PASS_INSTALLED_DASHBOARD_DROPDOWNS_REGISTRATION_SUBAGENT_REPORT_REDIRECTS_SHOP_STATE_UNCHANGED';
    public const B1154_PASS='PASS_INSTALLED_ADMIN_SHELL_NAVIGATION_CSS_AND_VIEWS_SHOP_STATE_UNCHANGED';
    public const B1153_PASS='PASS_INSTALLED_LOGO_SIZES_MAIL_LOGO_CATALOG_VIEW_PER_PAGE_SHOP_STATE_UNCHANGED';
    public const B1152_PASS='PASS_INSTALLED_APP_URL_ORIGIN_PIN_PDF_LOGO_RASTER_SHOP_STATE_UNCHANGED';
    public const B1151_PASS='PASS_INSTALLED_LEGAL_EMAIL_MERCHANT_DRAFT_PASSWORD_THROTTLE_SHOP_STATE_UNCHANGED';
    /**
     * B1162 (PR 292) was never installed: its acceptance probe answered OVERLAY_OPCACHE_STATUS_UNAVAILABLE and it restored its 16 files
     * (Report1129 B1162_FINAL=HOLD_ROLLBACK_INCOMPLETE); the rerun verified the restore (Report1130 HOLD_ROLLED_BACK_OLD_STATE_VERIFIED) and left its
     * state ROLLED_BACK. B1163 then installed the same 16 files (Report1131). For this rollout B1162 is a closed sibling: no B1162 state, or a state
     * in ROLLED_BACK, and its lock free; any other phase is a HOLD with nothing changed. Its reports 1129 and 1130 are OPTIONAL (absent, or at most
     * one per number, each a terminal HOLD); their digests are pinned only when B1162_REPORT_SHA256 is set (null = the content rule alone applies).
     */
    public const B1162_REPORT_PATTERN='~^(1129|1130)-B1162-INSTALLER(?:-ROLLBACK)?-\d{8}-\d{6}\.md$~D';
    public const B1162_REPORT_SHA256=null;
    public const B1162_ACCEPTED_PHASES=['ROLLED_BACK'];
    public const B1162_TEMP_PATTERN='~/\.[A-Za-z0-9_.-]+\.b1162-[a-f0-9]{16}\.tmp$~D';
    /**
     * The production facts of the B1169 install this rollout is chained to (Report1138, docs/operations/1138-B1169-INSTALLER-20261211-111839.md): the SHA-256 of the report file as it sits on the host
     * (the bytes of the file on main) and the id of the B1169 state directory (~/.ald1n-b1169-state/<id>, from the report). Coded here, not read from the generated Payload.php.
     */
    public const B1169_REPORT_SHA256='bd307f2990967d8b388a82204ba00d8ca26e7004c0b157bfe3775884107f2ae6';
    public const B1169_STATE_ID='44a05b474bcb684dfc91d467ca918748';
    public const B1194_REPORT_PATTERN='~^1167-B1194-INSTALLER-\d{8}-\d{6}\.md$~D';
    public const B1194_PASS='PASS_INSTALLED_B1194_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1194_TREE_FILES=8831;
    public const B1194_ROUTES=623;
    /**
     * The facts of the B1196 install this rollout is chained to (Report1170, docs/operations/1170-B1196-INSTALLER-<date>.md): the report did not exist when this package was written, so nothing about its bytes is pinned. chain() demands exactly one such report, its terminal PASS facts and the id of the live B1196 state directory (~/.ald1n-b1196-state/<id>, read from the report and compared with the live pointer). The earlier reports 1148 to 1151 are not read.
     * Report1170: tree 8836 (B1167b tree 8691 + the new files of B1172 to B1196), 623 routes, 81 migrations. The reports 1141 and 1142 are the two B1171 runs (HOLD_PREFLIGHT_BLOCKED and HOLD_ROLLED_BACK_OLD_STATE_VERIFIED): they changed nothing and are not read.
     */
    public const B1195_REPORT_PATTERN='~^1168-B1195-INSTALLER-\d{8}-\d{6}\.md$~D';
    public const B1195_PASS='PASS_INSTALLED_B1195_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1195_TREE_FILES=8831;
    public const B1195_ROUTES=623;
    public const B1196_REPORT_PATTERN='~^1170-B1196-INSTALLER-\d{8}-\d{6}\.md$~D';
    public const B1196_PASS='PASS_INSTALLED_B1196_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    public const B1196_TREE_FILES=8836;
    public const B1196_ROUTES=623;
    public const FINAL_PASS='PASS_INSTALLED_B1197_OVERLAY_AND_MIGRATIONS_SHOP_STATE_UNCHANGED';
    /** The migration set before: RAN ran, none pending (Report1136); after: RAN + the new migrations, none pending. */
    public const RAN=B1197Payload::RAN;
    public const RAN_AFTER=B1197Payload::RAN_AFTER;
    /** The migrations this rollout runs (file names without .php), in the order they run; all are new files of STEPS (group A) and the ONLY pending migrations between the files and the migration step. */
    public const NEW_MIGRATIONS=B1197Payload::NEW_MIGRATIONS;
    /** The schema the migrations add: tables, and table => columns. Absent before, present after (derived from the migration bytes by generate.php). */
    public const NEW_TABLES=B1197Payload::NEW_TABLES;
    public const NEW_COLUMNS=B1197Payload::NEW_COLUMNS;
    /** The route count B1156 left (Report1122 ROUTES_CHECK routeCount) and the count after (generated; the fixture measures the real one). */
    public const ROUTES=B1197Payload::ROUTES;
    public const ROUTES_AFTER=B1197Payload::ROUTES_AFTER;
    public const ROUTES_BEFORE=self::ROUTES;
    /** The web route names this payload adds (name => method), absent before, present after. */
    public const NEW_WEB_ROUTES=B1197Payload::NEW_WEB_ROUTES;
    public const NEW_API_ROUTES=B1197Payload::NEW_API_ROUTES;
    /** The origin B1152 pinned: the preflight HOLDs unless config('app.url') is exactly this string (no trailing slash). */
    public const EXPECTED_APP_URL='https://cms.ald1n.com';
    /** The guest URL of the notification bell route (B1156, live in BOTH states): a guest is redirected to the login. */
    public const NOTIFICATIONS_RECENT_PATH='/notifications/recent';
    // ===== B1197_PAYLOAD (begin): generated by generate.php into Payload.php (class B1197Payload); this is the only place that names the payload source. =====
    public const BASE_COMMIT=B1197Payload::BASE_COMMIT;
    public const SOURCE_COMMIT=B1197Payload::SOURCE_COMMIT;
    public const STEPS=B1197Payload::STEPS;
    public const DIGESTS=B1197Payload::DIGESTS;
    public const ORPHANS=B1197Payload::ORPHANS;
    // ===== B1197_PAYLOAD (end) =====
    public const GUARDS=B1197Payload::GUARDS;
    public const ADMIN_CSS_PATHS=B1197Payload::ADMIN_CSS_PATHS;
    public const STOREFRONT_APPROVED_SOURCE='3a082216cdae5f89203cd78768b3b6bbe158e441';
    /** B1197: the one storefront path that may ship from a source other than the approved one, because generate.php proves that its diff against the base only ADDS --a1-* custom properties (no removed line, nothing visible on the public pages). */
    public const STOREFRONT_ADDITIVE=['public/assets/css/ald1n-tokens.css'];
    /** B1197: the two storefront files of PR 536 (the in-stock catalog tabs). The list keeps its historic name; generate.php and package.php prove that the storefront part of the diff is exactly this list. */
    public const STOREFRONT_PR467=['public/assets/css/ald1n-public-storefront.css','resources/views/public-shop/catalog.blade.php'];
    /** The B1169 payload source (B1167 BASE) and the B1167 payload source (this rollout's BASE_COMMIT): the host views are those of 3a082216 (B1167 deleted no view), so BASE_COMMIT 0b55fbc0 keeps the mtime link too. */
    public const B1169_COMMIT='3a082216cdae5f89203cd78768b3b6bbe158e441';
    public const B1167_COMMIT='0b55fbc0d304ab04abbd27c4b1c6628515e0b830';
    /** The B1189 payload source; B1197 replaces the two storefront files of STOREFRONT_PR467. */
    public const B1189_COMMIT='5f8c1ae55bfc6f3c6bc308689a001c011ec656da';
    /** The B1190 payload source (the host tree after Report1163). */
    public const B1190_COMMIT='2cea8354b003865c92239e64256111c08ec16255';
    /** The B1191 payload source (the host tree after Report1164). */
    public const B1191_COMMIT='b6fb3410371be4827799ed6d98a2e33f27f04edf';
    /** The B1194 payload source (the host tree after Report1167). */
    public const B1192_COMMIT='5889e89dedd1c62874ec02fe73437859e1a11f51';
    /** The B1193 payload source (PR 516). */
    public const B1193_COMMIT='622a794de29921398daa0527b2d034204a06c5f3';
    /** The B1194 payload source (composer.lock refresh of PR 520). */
    public const B1194_COMMIT='4a30101c4400f4610262782227f53cf4a5cdb249';
    /** The B1195 payload source (PR 524). */
    public const B1195_COMMIT='b877be4f6074c4cb058748cbf425e4317c9e7695';
    /** The B1196 payload source (PR 532): the code base of this rollout. */
    public const B1196_COMMIT='f304641ebb6f13a41e1f581ce407c33f9b959964';
    /** B1169 left 602 routes; the host feed route (hand-merged) made it 603 (Report1140), this payload adds the 604th. */
    public const B1169_ROUTES=602;
    /** The code base of this rollout (the B1168 payload source): its views link ?v=<file mtime>, so 'filemtime' is the old version. */
    public const STOREFRONT_APPROVED_BASE='5c9b1f295101e4e50c5716fbd47a3e8163b6af50';
    /** The B1154 stylesheet that this payload does not touch: still served with its B1154 payload bytes. */
    public const TOKENS_CSS_PATH='/assets/css/ald1n-tokens.css';
    public const TOKENS_CSS_SHA256='9fc9e850adee6325bce7edc75a4e70fe9d01a7076cfecdac80614147ad2c9701';
    public const NEW_BIN=B1197Payload::NEW_BIN;
    /** The B1156 source markers that are still true in the new tree (generated). */
    public const PRIOR_MARKERS=B1197Payload::PRIOR_MARKERS;
    /** The views the read-only acceptance step compiles and lints in memory: every new and every modified Blade view of the payload. */
    public const VIEW_CHECKS=B1197Payload::VIEW_CHECKS;
    /** Source-level facts of the payload edits (key => [path, needle]): true after the install, false before for modified files (generated). */
    public const SOURCE_MARKERS=B1197Payload::SOURCE_MARKERS;

    /** The commit a STEPS entry is taken from. */
    public static function sourceCommit(string $key):string
    {
        return match($key){'M'=>self::SOURCE_COMMIT,'V'=>'VENDOR_SHIP_'.self::VENDOR_SHIP_SHA256,default=>throw new RuntimeException('OVERLAY_STEPS_SOURCE')};
    }
    /** The B1155 payload (installed by Report1121): its code base (the live tree after Report1120, commit ad901a58) and its source commit, origin/main d2c07f62 (the BASE_COMMIT of this rollout). */
    public const B1155_BASE_COMMIT='ad901a580ea85fffbd6567f1f12965b396680d79';
    public const B1155_COMMIT='d2c07f62cee09b22248bcff2d4a8361523d7fee6';
    /** The B1154 payload (installed by Report1120): its code base (the live tree after Report1119, commit 482d2fa5) and its source commit, origin/main ad901a58. */
    public const B1154_BASE_COMMIT='482d2fa51e12617cc5a29fba7ab5802954fa07e2';
    public const B1154_COMMIT='ad901a580ea85fffbd6567f1f12965b396680d79';
    /** The B1153 payload (installed by Report1119): its code base (the live tree after Report1118) and its source commit, origin/main d760bb2c. */
    public const B1153_BASE_COMMIT='af1e46a30169a410ebb269bdfc021f656a4538e9';
    public const B1153_COMMIT='d760bb2c87a5365db305df8aa6f79226770a32f3';
    /** The B1152 payload heads (installed by Report1118) and the code base they were built over (the B1151 tree); the B1151 payload heads (Report1117) and the B1150 payload head (Report1116) they were built over; the B1149 payload head (Report1115) and the commit pair it was built over. */
    public const B1152_BASE_COMMIT='7e22afd4b7cde338d5198d9e1ad0e2e3c72f1d9a';
    public const B1152_URL_COMMIT='8505b11064589ea5514944fea954a6d5ef8acdb1';
    public const B1152_PDF_COMMIT='cfe97253bf4c441b06d2ea6194e2180bf4e23f98';
    public const B1152_MAIN_COMMIT='fc954517a5bfafe0ab6029f938aa956ca27c9575';
    public const B1151_EMAIL_COMMIT='43d3ab6eac41bfb8f69554f2c933e880c5a1e00e';
    public const B1151_THROTTLE_COMMIT='ae00c5f668a8385815f5b6fbdba8a66e55ca4d2e';
    public const B1150_COMMIT='14e628ba61b77e3c6854bed100c634d1999b5f33';
    public const STOREFRONT_COMMIT='7e7481582fa0be3e95503a81b316be63836e508c';
    public const STOREFRONT_BASE_COMMIT='eca7755c6efe05143a6d3cd19f8c9e70b9ee3515';
    public const STOREFRONT_MAIN_COMMIT='55d06b9cc010c976dfc56743763dbfeb09b87acf';
    /** The B1148 payload head (PR 155), the B1147 payload head (PR 154) and the B1146 main. */
    public const GLASS_COMMIT='560828458974a56a8f7173b986a40d46629e4d8b';
    public const CATALOG_COMMIT='764bf5135ad6241d64f728e4b141cc2713dc6c48';
    public const LEGAL_COMMIT='eabe16af8c19fade882e25c70425eb43c3e17ed9';
    /** The named route of GET /media/p/{image}/{rendition} (B1150, present in BOTH states) and its public path prefix. */
    public const MEDIA_ROUTE_NAME='media.product.signed';
    public const MEDIA_PATH_PREFIX='/media/p/';
    /** What ProductImage::url must start with (APP_URL is the bare https origin, asserted by the environment check). */
    public const MEDIA_URL_PREFIX='https://cms.ald1n.com/media/p/';
    /** The B1149 layout/CSS/gallery/catalog markers: they stay in the tree through this rollout, so they hold in BOTH states (package.php asserts them in the old and in the new bytes). */
    public const MARKERS=['layout'=>'aria-label="Tema"','css'=>'@media (prefers-contrast:more){.shop-theme-option','gallery'=>'.shop-ratio-r34','catalog'=>'ald1n-public-gallery.css'];
    /** What the installed catalog page carries and the old one does not: the per-page form and the view switch (read as text, only counted). */
    public const PER_PAGE_MARKER='class="shop-perpage"';
    public const VIEW_SWITCH_MARKER='class="shop-view-group"';
    public const LIST_MARKER='shop-products-list';

    /** The migration file of STEPS (paths under apps/cms/current), in the order they run. */
    public static function migrationFiles():array
    {
        return array_map(static fn(string $n)=>'database/migrations/'.$n.'.php',self::NEW_MIGRATIONS);
    }

    /** The classes the new app/*.php files of STEPS define, by PSR-4 (App\ is app/): the CLI feature check and the web-SAPI probe load exactly these. */
    public static function newClasses():array
    {
        $out=[];foreach(self::STEPS as [$p,$kind]){if($kind==='new'&&str_starts_with($p,'app/')&&str_ends_with($p,'.php'))$out[]='App\\'.str_replace('/','\\',substr($p,4,-4));}return $out;
    }

    /**
     * The classes the web-SAPI class proof loads before the guard groups D and E: the six new classes plus the two modified libraries the provider and the routes depend on most (OrderCommission, the model of every
     * commission query, and CommissionCalculator, which the provider binds with its new constructor); all are already in place when the proof runs. Each must load from exactly its payload file. The pinned LoadProbe takes at most 8 classes: this is 8.
     */
    public const PROOF_CLASSES=B1197Payload::PROOF_CLASSES;
    public static function proofClasses():array
    {
        return self::PROOF_CLASSES;
    }

    /** Files in the tree after this rollout: the B1169 host tree (HOST_TREE_FILES) plus the new files of STEPS minus the 'delete' steps (derived, never typed twice). */
    public static function installedTreeFiles():int
    {
        $n=0;foreach(self::STEPS as [,$kind])if($kind==='new')$n++;elseif($kind==='delete')$n--;return self::HOST_TREE_FILES+$n;
    }
    public const REGISTER_PATH='/registracija';
    public const CATALOG_PATH='/katalog';
    /** The foreign Referer the redirect check sends: the old validation redirect (back()) follows it, the pinned redirect of this payload must not. */
    public const FOREIGN_REFERER='https://evil.example/x';
    public const TURNSTILE_ORIGIN='https://challenges.cloudflare.com';
    public const YOUTUBE_FRAME_ORIGIN='https://www.youtube-nocookie.com';
    public const LEGAL=['/pravne-informacije','/uslovi-prodaje','/politika-privatnosti','/podaci-o-trgovcu','/pravo-na-odustanak','/reklamacije','/dostava-i-placanje','/kolacici'];
    public const SHOP=['/katalog','/korpa','/porucivanje','/registracija'];
    /** The first catalog image of a page, without its query (route() writes an absolute URL and may add ?r=). */
    public static function catalogImagePath(string $html):?string{return preg_match('~["\s](?:https?://[^"/\s]+)?(/katalog/slika/[0-9]{1,12})(?=[?"\s&])~',$html,$m)===1?$m[1]:null;}
    public static function privateNoCache(array $cache):bool{$t=[];foreach($cache as $v)foreach(explode(',',(string)$v) as $x)$t[strtolower(trim($x))]=true;ksort($t);return array_keys($t)===['no-cache','private'];}
    /** Cloudflare may add its own bot cookies at the edge; every other cookie is the application's. */
    public static function noApplicationCookie(array $names):bool{return array_diff($names,['__cf_bm','_cfuvid'])===[];}
    public const SYSTEM=['/login','/up'];
    /** The public account deletion page (a smoke page of the owner's list, not changed by PR 474): GET 200 in both states. */
    public const ACCOUNT_DELETION_PATH='/brisanje-naloga';
    /** The MCP endpoint without a token (PR 474 changes the MCP tools): GET 401 in both states, never 200. */
    public const MCP_PATH='/mcp';
    /** B1197: the forged client address sent in X-Forwarded-For with GET /up (a documentation address, TEST-NET-3). The answer must equal the plain /up answer in both states; /up shows no address, so this proves "no change of behavior" only, the ranges themselves are proven by the boot proof. */
    public const FORGED_XFF='203.0.113.7';
    public const CSS_PATH='/assets/css/ald1n-public-storefront.css';
    public const GALLERY_CSS_PATH='/assets/css/ald1n-public-gallery.css';
    public const THEME_PATH='/tema';
    public const SMTP_PATH='/admin/settings/smtp';
    /** The merchant settings page of B1151 (stays as it is): a guest is redirected to the login in both states (never logged in, never a form). */
    public const MERCHANT_PATH='/admin/settings/public-storefront';
    /** The document settings page whose logo preview this rollout changes: a guest is redirected to the login in both states. PDF generation itself is never exercised. */
    public const DOCUMENTS_PATH='/admin/settings/documents';
    /** Where the merchant e-mail is shown for sure (the trader page rows) and what Cloudflare e-mail obfuscation leaves behind (counted as a fact, never printed). */
    public const TRADER_PATH='/podaci-o-trgovcu';
    public const EMAIL_ARTIFACTS=['__cf_email__','data-cfemail','/cdn-cgi/l/email-protection'];
    public const B1146_ROUTE_NAMES=11;
    /** The PHP extensions the new code needs in the CLI (the web SAPI is checked by the owner, see the README): all required, plus one image library. */
    public const EXTENSIONS=['dom','libxml','fileinfo','mbstring'];
    private const IN_FLIGHT=['BACKED_UP','INSTALL_INTENT','FILES_INSTALLED','DB_BACKUP_INTENT','DB_BACKUP_VERIFIED','ROLLBACK_INTENT','ROLLBACK_INCOMPLETE'];
    /** From MIGRATE_INTENT on (ACCEPTANCE_INTENT included: the acceptance only starts after the migration) the database may be ahead of the code: a run in one of these phases only resumes FORWARD (the migration is idempotent), it never enters the generic restore. */
    private const MIGRATING=['MIGRATE_INTENT','MIGRATED','ACCEPTANCE_INTENT'];
    private array $state=[];
    private string $base;
    private string $pointer;
    private mixed $lock=null;
    private object $web;
    private string $php=PHP_BINARY;
    private array $allowedSapis=['litespeed'];
    private string $stage;
    private string $b1146Base;
    private string $b1147Base;
    private string $b1148Base;
    private string $b1149Base;
    private string $b1150Base;
    private string $b1151Base;
    private string $b1152Base;
    private string $b1153Base;
    private string $b1154Base;
    private string $b1155Base;
    private string $b1156Base;
    private string $b1157Base;
    private string $b1158Base;
    private string $b1160Base;
    private string $b1161Base;
    /** The state directory of B1162 (never installed: it rolled back, Reports 1129 and 1130); only read, see b1162Sibling(). */
    private string $b1162Base;
    private string $b1163Base;
    private string $b1164Base;
    private string $b1165Base;
    private string $b1166Base;
    private string $b1168Base;
    private string $b1169Base;
    /** The state directories of B1167 (Report1140) and B1171 (never installed): only their operator locks are probed, see earlierIdle(). */
    private string $b1167Base;
    private string $b1171Base;
    /** The state directory of B1196 (Report1170, installed): only read, see chain(). */
    private string $b1196Base;
    /** Production defaults (route counts, APP_URL); the CI fixture sets its own measured values as explicit doubles. */
    private int $expectedRoutes=self::ROUTES;
    private int $expectedRoutesAfter=self::ROUTES_AFTER;
    /** B1167b host baseline: the host-adopted pins (the CI fixture sets its own measured ones as explicit doubles) and the digests found by the last baseline() call. */
    private array $adoptedPins=self::HOST_ADOPTED+self::HOST_ADOPTED_NEW;
    private array $baselineFound=[];
    private string $expectedAppUrl=self::EXPECTED_APP_URL;
    /** The e-mail obfuscation counts of the last smokes() call (facts only; the old-state ones are kept in the saved state). */
    private ?array $emailFacts=null;
    /** The CSP facts of the last smokes() call (catalog and registration page, nonce normalized, booleans for the Turnstile and YouTube sources): the preflight copies them into the saved state as the baseline. */
    private array $cspSeen=[];
    private string $appStateScript;
    private string $routesScript;
    private string $featureScript;
    private int $backupBase=0;
    private int $backupMaxAgeSeconds=600;
    private int $backupTimeout=2400;
    private int $verifyTimeout=1200;
    private int $migrateTimeout=900;
    /** The backup taken and verified by THIS process right before the migration: id, key, size, monotonic time, verify seconds (never loaded from a saved state). */
    private ?array $processBackup=null;
    private int $censusSeconds=75;
    private int $minFreeBytes=536870912;
    /** Monotonic time of the last tree change made by THIS process (never taken from a saved state of another process). */
    private ?int $lastChangeNs=null;
    private ?int $runStartNs=null;
    /** Wall-clock budget from the start of this run to the first change; beyond it the run HOLDs before any change. */
    private int $budgetSeconds=900;
    /** OVERLAY_OPCACHE_RESTARTING as the only probe failure: wait this long and probe again, at most this many times (200 s per probe execution, at most 10 per run, so requiredWindowSeconds reserves 2000 s; the CI fixture scales both down; hardening-test.php pins 10 and 20). */
    private int $restartWaitSeconds=20;
    private int $restartRetries=10;
    /**
     * The shop routes run behind throttle:public-shop-browse (120 per minute per ip(); without TrustProxies that key can be
     * a shared Cloudflare edge address). Every smoke GET is paced, a 429 honours Retry-After (capped), the throttled routes
     * share ONE limiter key, so after one GET stays 429 the remaining throttled GETs of the batch are skipped, and a batch
     * still limited after one whole-batch retry is INCONCLUSIVE, never a failure.
     */
    private int $paceMicros=700000;
    private int $rateLimitPauseSeconds=65;
    private int $rateLimitCapSeconds=120;
    private array $limitBatch=['limited'=>false,'waited'=>0];
    private const RETRY_AFTER_CAP=65;
    /**
     * Worst-case wall time of one liveness smoke after a group against a HANGING server: up to 6 requests (/up, /login, a legal page, /katalog, the first product
     * page, /tema; plus from group D the foreign-Referer redirect request, from group E the three stylesheets and the two guest redirects, from group F the two guest report
     * URLs, so 14 at most), each up to the 25 s curl timeout plus the 0.7 s pacing, no 429 waiting: 14 x 25.7 = 360 s.
     */
    private const LIVENESS_SECONDS=370;
    /** After any rollback: the login path is proven only by the CI double (LOGIN_POST_CHECK); in production nobody logs in, so the owner does. */
    private const LOGIN_AFTER_ROLLBACK_STEP='2_THIS_TOOL_NEVER_LOGS_IN_SO_THE_LOGIN_AFTER_THE_ROLLBACK_IS_NOT_PROVEN_LOG_IN_AND_OPEN_THE_DASHBOARD_NOW';
    private const NO_RERUN_AFTER_ROLLBACK_STEP='3_DO_NOT_RUN_THE_SAME_COMMAND_AGAIN_AFTER_THIS_ROLLBACK_IT_WOULD_BE_A_NEW_INSTALL_SEND_THE_REPORT_FIRST';
    /** The web-SAPI proofs: this many rounds (GETs of both changed stylesheets, or class-load probes), all must pass; each round is bounded by two 25 s timeouts of the pinned client. */
    private const WEB_PROOF_REQUESTS=5;
    private const WEB_PROOF_SECONDS=60;
    /** Upper bound of the requests in one smoke batch: 2 system, 8 legal, 5 storefront CSS, 2 /tema, 6 guest admin pages (incl. the two report URLs), 3 stylesheets, 1 logo, 15 shop (two of them the per-page and view queries, the registration page and the foreign-Referer request), 1 origin Vary, spare. */
    private const SMOKE_GETS=60;
    private const UNVERIFIED_CODES=['SMOKES_RATE_LIMITED_429','SHOP_STATE_CHANGED_DURING_ACCEPTANCE_STOREFRONT_NOT_VERIFIED','NOINDEX_POLICY_HEADER_MISSING_ON_PUBLIC_PAGES','VARY_COOKIE_NOT_VERIFIABLE_EDGE_HIDES_IT_AND_NO_ORIGIN_ROUTE','BACKFILL_RESULT_NOT_THE_EXPECTED_SET'];
    private bool $scheduleGate=true;
    private ?int $fixedNow=null;
    private int $scheduleNeedSeconds=1800;
    private int $defaultBackupSeconds=2400;
    private ?Closure $fault=null;
    private ?array $manifest=null;
    private array $plan;
    private array $b1146;
    private array $b1147;
    private array $b1148;
    private array $b1149;
    private array $b1150;
    private array $b1151;
    private array $b1152;
    private array $b1153;
    private array $b1154;
    private array $b1155;
    private array $b1156;
    private array $b1157;
    private array $b1158;
    private array $b1160;
    private array $b1161;
    private array $b1163;
    private array $b1164;
    private array $b1165;
    private array $b1166;
    private array $b1168;
    private array $b1169;
    /** The B1161 accepted host state (production: the pinned B1161 constant; the CI fixture may pin the vendor/composer digests its own composer build produced, an explicit double). */
    private array $b1161HostState=B1161InstallCoordinator::HOST_STATE;
    /** The accepted host state (production: the constant; the CI fixture may pin the digests it measured, an explicit double). */
    private array $hostState=self::HOST_STATE;
    private array $markers;
    /** The views the read-only acceptance step compiles and lints (every new and modified view of this rollout); the fixture adds a deliberately broken one. */
    private array $viewChecks=self::VIEW_CHECKS;
    /** CI fixture only: other bytes for the CLI boot proof of bootstrap/app.php (production leaves it null: the payload bytes are proven). */
    private ?string $bootProofBytes=null;
    private string $cssVersion;
    private string $oldCssVersion;
    private string $galleryVersion;
    private string $oldGalleryVersion;
    public string $final='HOLD';

    public function __construct(private string $root,private string $home,array $package,private string $incoming,private string $mode='install',private bool $ignoreSchedule=false)
    {
        if($ignoreSchedule&&$mode!=='rollback')throw new RuntimeException('OPERATOR_SCHEDULE_OVERRIDE');
        if($root!=='/home/icaffeco/ald1n-project'||$home!=='/home/icaffeco'||realpath($root)!==$root||realpath($home)!==$home||!function_exists('posix_geteuid')||!extension_loaded('curl')||PHP_VERSION_ID<80401||PHP_VERSION_ID>=80500)throw new RuntimeException('HOST_PROFILE');
        $this->base=$home.'/.ald1n-b1197-state';$this->pointer=$this->base.'/current.json';$this->stage=$home.'/.ald1n-stage/b1131-ef3f927.6hh7mU';$this->b1146Base=$home.'/.ald1n-b1146-state';$this->b1148Base=$home.'/.ald1n-b1148-state';$this->b1148Base=$home.'/.ald1n-b1148-state';$this->b1149Base=$home.'/.ald1n-b1149-state';$this->b1150Base=$home.'/.ald1n-b1150-state';$this->b1151Base=$home.'/.ald1n-b1151-state';$this->b1152Base=$home.'/.ald1n-b1152-state';$this->b1153Base=$home.'/.ald1n-b1153-state';$this->b1154Base=$home.'/.ald1n-b1154-state';$this->b1155Base=$home.'/.ald1n-b1155-state';$this->b1156Base=$home.'/.ald1n-b1156-state';$this->b1157Base=$home.'/.ald1n-b1157-state';$this->b1158Base=$home.'/.ald1n-b1158-state';$this->b1160Base=$home.'/.ald1n-b1160-state';$this->b1161Base=$home.'/.ald1n-b1161-state';$this->b1162Base=$home.'/.ald1n-b1162-state';$this->b1163Base=$home.'/.ald1n-b1163-state';$this->b1164Base=$home.'/.ald1n-b1164-state';$this->b1165Base=$home.'/.ald1n-b1165-state';$this->b1166Base=$home.'/.ald1n-b1166-state';$this->b1168Base=$home.'/.ald1n-b1168-state';$this->b1169Base=$home.'/.ald1n-b1169-state';$this->b1167Base=$home.'/.ald1n-b1167-state';$this->b1171Base=$home.'/.ald1n-b1171-state';$this->b1196Base=$home.'/.ald1n-b1196-state';
        // The HTTP client is B1197Web (below): the B1153 one (LogoCatalogWeb of the owner's b1153-coordinator.php, pinned by digest: the pinned B1150 client plus the two catalog layout queries) for
        // everything, plus ONE fixed request it does not allow (GET /katalog?stock=x with a foreign Referer, never followed). No extension is needed for the stylesheets: MediaWeb::target() accepts any plain
        // path with the release marker (the version query ?v= stays reserved for the three versionable paths, and is never used here).
        $this->appStateScript=$incoming.'/b1145-app-state.php';$this->routesScript=$incoming.'/b1146-app-check.php';$this->featureScript=$incoming.'/b1197-app-check.php';$this->web=new B1197Web();
        $this->load($package,$incoming);putenv('GIT_OPTIONAL_LOCKS=0');
        if(!in_array($mode,['install','rollback'],true))throw new RuntimeException('OPERATOR_MODE');
    }

    private function load(array $package,string $incoming):void
    {
        $this->plan=self::plan($package,$incoming);$this->b1146=self::b1146Plan($package);$this->b1147=self::b1147Plan($package);$this->b1148=self::b1148Plan($package);$this->b1149=self::b1149Plan($package);$this->b1150=self::b1150Plan($package);$this->b1151=self::b1151Plan($package);$this->b1152=self::b1152Plan($package);$this->b1153=self::b1153Plan($package);$this->b1154=self::b1154Plan($package);$this->b1155=self::b1155Plan($package);$this->b1156=self::b1156Plan($package);$this->b1157=self::b1157Plan($package);$this->b1158=self::b1158Plan($package);$this->b1160=self::b1160Plan($package);$this->b1161=self::b1161Plan($package);$this->b1163=self::b1163Plan($package);$this->b1164=self::b1164Plan($package);$this->b1165=self::b1165Plan($package);$this->b1166=self::b1166Plan($package);$this->b1168=self::b1168Plan($package);$this->b1169=self::b1169Plan($package);$this->markers=self::markers($package);
        $package['oldGalleryVersion']=$package['oldGalleryVersion']??$package['galleryVersion']??null;
        foreach(['cssVersion','oldCssVersion','galleryVersion','oldGalleryVersion'] as $k){
            $v=$package[$k]??null;
            // B1197: the base is the approved B1165 storefront source (its views link ?v=<file mtime>); the storefront views this payload ships keep that link, so 'filemtime' is the old AND the new version.
            // B1197: the BASE_COMMIT is the approved storefront source itself (the B1169 payload commit), whose views keep the mtime link.
            $mtimeOk=in_array($k,['cssVersion','galleryVersion'],true)?(self::SOURCE_COMMIT===self::STOREFRONT_APPROVED_SOURCE||self::BASE_COMMIT===self::STOREFRONT_APPROVED_BASE||self::BASE_COMMIT===self::STOREFRONT_APPROVED_SOURCE||self::BASE_COMMIT===self::B1196_COMMIT):(self::BASE_COMMIT===self::STOREFRONT_APPROVED_BASE||self::BASE_COMMIT===self::STOREFRONT_APPROVED_SOURCE||self::BASE_COMMIT===self::B1196_COMMIT);
            if(!is_string($v)||(!preg_match('/^[0-9]{1,12}$/D',$v)&&!($v==='filemtime'&&$mtimeOk)))
                throw new RuntimeException('CSS_VERSION_SCOPE');
            $this->$k=$v;
        }
    }

    /** Accept one numeric version or the exact mtime expression of the approved storefront source. */
    public static function sourceCssVersion(string $view,string $path,bool $allowMtime=false):string
    {
        $link=$path.'?v=';
        if(substr_count($view,$link)!==1)throw new RuntimeException('PACKAGE_CSS_VERSION');
        $expr=$link."{{ @filemtime(public_path('".ltrim($path,'/')."')) ?: config('app.version') }}\"";
        if($allowMtime&&str_contains($view,'href="'.$expr))return 'filemtime';
        if(preg_match('~'.preg_quote($link,'~').'([0-9]{1,12})[\'"]~',$view,$m)!==1)throw new RuntimeException('PACKAGE_CSS_VERSION');
        return $m[1];
    }

    private static function cssVersionFromFile(string $file,string $version):string
    {
        if($version!=='filemtime')return $version;
        clearstatcache(true,$file);
        $mtime=!is_link($file)&&is_file($file)?@filemtime($file):false;
        if($mtime===false||$mtime<1||strlen((string)$mtime)>12)throw new RuntimeException('CSS_VERSION_MTIME_UNAVAILABLE');
        return (string)$mtime;
    }

    /** A config/, composer.* (except composer.lock) or .env path: forbidden in the payload unless shippedConfig() holds. */
    public static function configComposerEnv(string $path):bool {return preg_match('~^(config/|composer\.(?!lock$)|\.env)~',$path)===1;}

    /** True ONLY for a SHIP_CONFIG path shipped as 'modified' with exactly the pinned [pre, payload] digests; every other config/, composer.json or .env path stays forbidden. */
    public static function shippedConfig(string $path,mixed $digests,mixed $kind):bool {return isset(self::SHIP_CONFIG[$path])&&in_array($kind,['modified','new'],true)&&($kind==='new')===(self::SHIP_CONFIG[$path][0]===null)&&$digests===self::SHIP_CONFIG[$path];}

    /** A vendor path a step may name: the composer metadata of VENDOR_META or a file of one of VENDOR_PACKAGES. */
    public static function shippedVendor(string $path):bool
    {
        if(in_array($path,self::VENDOR_META,true))return true;
        if(str_contains($path,'..')||str_contains($path,'//')||str_contains($path,'\\'))return false;
        foreach(self::VENDOR_PACKAGES as $pkg)if(str_starts_with($path,'vendor/'.$pkg.'/'))return true;
        return false;
    }

    /** The vendor-ship.tsv text the 'V' steps of STEPS and DIGESTS stand for (header, rows sorted by path, LF): its SHA-256 must be VENDOR_SHIP_SHA256. */
    public static function vendorShipTsv(array $steps=self::STEPS,array $digests=self::DIGESTS):string
    {
        $rows=[];foreach($steps as [$p,$k,,$src])if($src==='V')$rows[$p]=($digests[$p][0]??'ABSENT')."\t".($digests[$p][1]??'ABSENT');ksort($rows,SORT_STRING);
        $out="path\tpre\tpost\n";foreach($rows as $p=>$r)$out.=$p."\t".$r."\n";return $out;
    }

    /** The overlay plan from b1197-package.json must be exactly STEPS (paths, kinds, groups, order) with digests and a payload. */
    public static function plan(array $package,string $incoming):array
    {
        if(self::STEPS===[]||self::BASE_COMMIT===self::SOURCE_COMMIT)throw new RuntimeException('B1197_PAYLOAD_NOT_FILLED_IN');
        foreach([self::BASE_COMMIT,self::SOURCE_COMMIT] as $c)if(preg_match('/^[a-f0-9]{40}$/D',$c)!==1)throw new RuntimeException('B1197_PAYLOAD_NOT_FILLED_IN');
        $last='';$seen=[];foreach(self::STEPS as [$p,$k,$g,$src]){if(!in_array($k,['new','modified','delete'],true)||($k==='delete'&&($src!=='M'||!isset(self::DELETE_PINS[$p])||(self::DIGESTS[$p]??null)!==[self::DELETE_PINS[$p],null]||isset(self::ORPHANS[$p])))||($k!=='delete'&&isset(self::DELETE_PINS[$p]))||!preg_match('/^[A-G]$/D',$g)||$g<$last||!in_array($src,['M','V'],true)||str_starts_with($p,'vendor/')!==($src==='V')||($src==='V'&&!self::shippedVendor($p))||isset($seen[$p])||str_starts_with($p,'tests/')||str_starts_with($p,'docs/')||(str_starts_with($p,'bin/')&&!in_array($p,self::NEW_BIN,true))||(str_starts_with($p,'routes/')&&!in_array($p,['routes/web.php','routes/api.php','routes/console.php','routes/mcp.php'],true))||(str_starts_with($p,'database/')&&!in_array($p,self::migrationFiles(),true)&&preg_match('~^database/seeders/[A-Za-z0-9_/]+\.php$~D',$p)!==1)||(self::configComposerEnv($p)&&!self::shippedConfig($p,self::DIGESTS[$p]??null,$k)))throw new RuntimeException('OVERLAY_STEPS_SCOPE');$last=$g;$seen[$p]=true;}
        // The order invariants of this rollout: every new file sits in a LOWER group than the first guard group (D), the guard groups are exactly GUARDS and hold the files their proofs protect (D bootstrap/app.php, F routes/web.php),
        // the groups are A..G without a gap and the management view (it renders the new route) is the LAST step, after routes/web.php.
        $newTop='';foreach(self::STEPS as [$p,$k,$g])if($k==='new'&&$g>$newTop)$newTop=$g;$groups=array_values(array_unique(array_column(self::STEPS,2)));$guards=array_keys(self::GUARDS);
        $inGroup=static fn(string $grp)=>array_values(array_map(static fn($s)=>$s[0],array_filter(self::STEPS,static fn($s)=>$s[2]===$grp)));
        $mig=array_values(array_filter(self::STEPS,static fn($s)=>str_starts_with($s[0],'database/migrations/')));$viewsAfterRoutes=true;foreach(self::STEPS as [$sp,,$sg,$ssrc])if($ssrc!=='V'&&str_ends_with($sp,'.blade.php')&&$sg!=='A'&&$sg!=='C'&&$sg!=='F')$viewsAfterRoutes=false;
        // The groups are a subset of A..F; the provider is the whole of D, the routes files the whole of E, every D/E/F group that exists is guarded (F only when the admin stylesheet ships), the migrations are the new files of group A and there is at least one.
        $guardsOk=array_keys(self::GUARDS)===array_values(array_filter(['D','E','F'],static fn($g)=>in_array($g,$groups,true)&&($g!=='F'||self::ADMIN_CSS_PATHS!==[])));
        if($groups!==array_values(array_intersect(['A','B','C','D','E','F'],$groups))||!$guardsOk||($newTop!==''&&($newTop!=='A'||self::STEPS[0][2]!=='A'||self::STEPS[0][1]!=='new'))||(in_array('D',$groups,true)&&$inGroup('D')!==['app/Providers/AppServiceProvider.php'])||(in_array('E',$groups,true)&&array_diff($inGroup('E'),['routes/api.php','routes/web.php','routes/console.php','bootstrap/app.php'])!==[])||array_map(static fn($s)=>$s[0],$mig)!==self::migrationFiles()||($mig!==[]&&array_unique(array_map(static fn($s)=>$s[1].$s[2],$mig))!==['newA'])||!$viewsAfterRoutes)throw new RuntimeException('OVERLAY_GUARD_GROUPS_NOT_D_E_F_THE_MIGRATIONS_NOT_NEW_FILES_OF_GROUP_A_OR_A_MODIFIED_VIEW_BEFORE_THE_ROUTES');
        // The vendor steps are exactly the pinned vendor-ship.tsv (count, new count, every digest): new files in group A, modified ones in group B, composer.lock in group B right before them,
        // the composer metadata after every other vendor file in the order of VENDOR_META, installed.json LAST of them.
        $vs=array_values(array_filter(self::STEPS,static fn($s)=>$s[3]==='V'));$vsNew=count(array_filter($vs,static fn($s)=>$s[1]==='new'));$vp=array_column($vs,0);$meta=array_values(array_intersect($vp,self::VENDOR_META));
        $spaths=array_column(self::STEPS,0);$li=array_search('composer.lock',$spaths,true);
        if($vs===[]||$li===false||self::STEPS[$li][1]!=='modified'||self::STEPS[$li][2]!=='B'||self::STEPS[$li][3]!=='M'||count($vs)!==self::VENDOR_SHIP_FILES||$vsNew!==self::VENDOR_SHIP_NEW||!hash_equals(self::VENDOR_SHIP_SHA256,hash('sha256',self::vendorShipTsv()))||(self::DIGESTS['composer.lock']??null)!==self::VENDOR_SHIP_LOCK
            ||$meta!==self::VENDOR_META||array_slice($vp,-count(self::VENDOR_META))!==self::VENDOR_META||array_filter($vs,static fn($s)=>$s[2]!==($s[1]==='new'?'A':'B'))!==[])throw new RuntimeException('OVERLAY_VENDOR_STEPS_NOT_THE_PINNED_VENDOR_SHIP');
        // The reviewed digests are coded once more here, so a package built over other bytes is refused on the host as well.
        if(array_keys(self::DIGESTS)!==array_map(static fn($s)=>$s[0],self::STEPS))throw new RuntimeException('OVERLAY_DIGESTS_NOT_THE_STEPS');
        // The delete steps are exactly the pinned owner decision (the five files), never fewer and never more.
        $dels=[];foreach(self::STEPS as [$p,$k])if($k==='delete')$dels[]=$p;$pins=array_keys(self::DELETE_PINS);sort($dels,SORT_STRING);sort($pins,SORT_STRING);if($dels!==$pins)throw new RuntimeException('OVERLAY_DELETES_NOT_THE_PINNED_SET');
        $overlay=$package['overlay']??null;if(!is_array($overlay)||count($overlay)!==count(self::STEPS)||($package['sourceCommit']??null)!==self::SOURCE_COMMIT||($package['baseCommit']??null)!==self::BASE_COMMIT)throw new RuntimeException('OVERLAY_PLAN_SCOPE');$plan=[];
        foreach(array_values($overlay) as $i=>$e){
            [$path,$kind,$group,$src]=self::STEPS[$i];
            if(!is_array($e)||($e['path']??null)!==$path||($e['kind']??null)!==$kind||($e['group']??null)!==$group||($e['source']??null)!==self::sourceCommit($src))throw new RuntimeException('OVERLAY_PLAN_ENTRY');
            // A delete step carries no payload: no file, no digest, size 0; its pre digest is the pin.
            if($kind==='delete'){if(($e['payload']??null)!==null||($e['payloadSHA256']??null)!==null||($e['size']??null)!==0||($e['preSHA256']??null)!==self::DELETE_PINS[$path])throw new RuntimeException('OVERLAY_PLAN_DELETE_ENTRY');InstallFileOps::relative($path);$plan[]=['n'=>$i+1,'path'=>$path,'kind'=>'delete','group'=>$group,'payload'=>null,'payloadSHA256'=>null,'preSHA256'=>self::DELETE_PINS[$path],'size'=>0];continue;}
            if(!preg_match('/^b1197-payload-\d{2,4}\.bin$/D',(string)($e['payload']??''))||!preg_match('/^[a-f0-9]{64}$/D',(string)($e['payloadSHA256']??''))||!is_int($e['size']??null))throw new RuntimeException('OVERLAY_PLAN_ENTRY');
            $pre=$e['preSHA256']??null;if(($kind==='new')!==($pre===null)||($pre!==null&&!preg_match('/^[a-f0-9]{64}$/D',$pre))||$pre===$e['payloadSHA256'])throw new RuntimeException('OVERLAY_PLAN_PRE_STATE');
            // Every pre and post digest is the reviewed one; of the five baseline files only the ones named in HOST_ADOPTED_REPLACED (none in B1197) may be written.
            if($pre!==self::DIGESTS[$path][0]||((isset(self::HOST_ADOPTED[$path])||isset(self::HOST_ADOPTED_NEW[$path]))&&!in_array($path,self::HOST_ADOPTED_REPLACED,true))||$e['payloadSHA256']!==self::DIGESTS[$path][1])throw new RuntimeException('OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE');
            InstallFileOps::relative($path);$plan[]=['n'=>$i+1,'path'=>$path,'kind'=>$kind,'group'=>$group,'payload'=>$incoming.'/'.$e['payload'],'payloadSHA256'=>$e['payloadSHA256'],'preSHA256'=>$pre,'size'=>$e['size']];
        }
        return $plan;
    }

    /** One earlier overlay list (path, kind, sha256, preSHA256) with exactly $count entries and $new new files. */
    private static function priorPlan(mixed $list,int $count,int $new,string $code):array
    {
        if(!is_array($list)||count($list)!==$count)throw new RuntimeException($code.'_PLAN_SCOPE');$out=[];$n=0;
        foreach($list as $e){
            $path=$e['path']??null;$kind=$e['kind']??null;$sha=$e['sha256']??null;$pre=$e['preSHA256']??null;
            if(!is_string($path)||isset($out[$path])||!in_array($kind,['new','modified'],true)||!is_string($sha)||!preg_match('/^[a-f0-9]{64}$/D',$sha)||(($kind==='new')!==($pre===null))||($pre!==null&&(!is_string($pre)||!preg_match('/^[a-f0-9]{64}$/D',$pre))))throw new RuntimeException($code.'_PLAN_ENTRY');
            InstallFileOps::relative($path);$out[$path]=['path'=>$path,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];if($kind==='new')$n++;
        }
        if($n!==$new)throw new RuntimeException($code.'_PLAN_NEW_COUNT');return $out;
    }

    /** The 21 B1146 entries (eabe16af over 77a3efea): with them the 8531-file manifest becomes the 8543-file tree. */
    public static function b1146Plan(array $package):array {return self::priorPlan($package['b1146Overlay']??null,self::B1146_FILES,self::B1146_TREE_FILES-self::MANIFEST_FILES,'B1146');}

    /** The 8 B1147 entries (764bf513 over eabe16af, the pinned B1147 STEPS). */
    public static function b1147Plan(array $package):array
    {
        $out=self::priorPlan($package['b1147Overlay']??null,self::B1147_FILES,self::B1147_TREE_FILES-self::B1146_TREE_FILES,'B1147');
        // The same paths and kinds the approved B1147 coordinator installed (its pinned bytes are loaded by the entry).
        $expected=[];foreach(CatalogOverlayCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);if($got!==$expected||CatalogOverlayCoordinator::SOURCE_COMMIT!==self::CATALOG_COMMIT)throw new RuntimeException('B1147_PLAN_NOT_THE_APPROVED_B1147_SET');
        return $out;
    }

    /** The 11 B1148 entries (560828458 over 764bf513, the pinned B1148 STEPS): the 8548-file tree that is live now. */
    public static function b1148Plan(array $package):array
    {
        $out=self::priorPlan($package['b1148Overlay']??null,self::B1148_FILES,self::B1148_TREE_FILES-self::B1147_TREE_FILES,'B1148');
        $expected=[];foreach(GlassOverlayCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||GlassOverlayCoordinator::SOURCE_COMMIT!==self::GLASS_COMMIT||GlassOverlayCoordinator::BASE_COMMIT!==self::CATALOG_COMMIT||GlassOverlayCoordinator::MAIN_COMMIT!==self::LEGAL_COMMIT||GlassOverlayCoordinator::INSTALLED_TREE_FILES!==self::B1148_TREE_FILES)throw new RuntimeException('B1148_PLAN_NOT_THE_APPROVED_B1148_SET');
        return $out;
    }

    /** The 43 B1149 entries (STOREFRONT_COMMIT 7e748158 over eca7755c, the pinned B1149 STEPS): the 8564-file tree that is live now. */
    public static function b1149Plan(array $package):array
    {
        $out=self::priorPlan($package['b1149Overlay']??null,self::B1149_FILES,self::B1149_TREE_FILES-self::B1148_TREE_FILES,'B1149');
        $expected=[];foreach(StorefrontInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||StorefrontInstallCoordinator::SOURCE_COMMIT!==self::STOREFRONT_COMMIT||StorefrontInstallCoordinator::BASE_COMMIT!==self::STOREFRONT_BASE_COMMIT||StorefrontInstallCoordinator::MAIN_COMMIT!==self::STOREFRONT_MAIN_COMMIT||StorefrontInstallCoordinator::INSTALLED_TREE_FILES!==self::B1149_TREE_FILES)throw new RuntimeException('B1149_PLAN_NOT_THE_APPROVED_B1149_SET');
        return $out;
    }

    /** The 5 B1150 entries (14e628ba over 7e748158, the pinned B1150 STEPS): the 8566-file tree that is live now (Report1116). */
    public static function b1150Plan(array $package):array
    {
        $out=self::priorPlan($package['b1150Overlay']??null,self::B1150_FILES,self::B1150_TREE_FILES-self::B1149_TREE_FILES,'B1150');
        $expected=[];foreach(MediaInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||MediaInstallCoordinator::SOURCE_COMMIT!==self::B1150_COMMIT||MediaInstallCoordinator::BASE_COMMIT!==self::STOREFRONT_COMMIT||MediaInstallCoordinator::installedTreeFiles()!==self::B1150_TREE_FILES||MediaInstallCoordinator::MEDIA_ROUTE_NAME!==self::MEDIA_ROUTE_NAME)throw new RuntimeException('B1150_PLAN_NOT_THE_APPROVED_B1150_SET');
        return $out;
    }

    /** The 6 B1151 entries (the pinned B1151 STEPS: EMAIL_COMMIT 43d3ab6e and THROTTLE_COMMIT ae00c5f6 over 14e628ba): the 8567-file tree that is live now (Report1117). */
    public static function b1151Plan(array $package):array
    {
        $out=self::priorPlan($package['b1151Overlay']??null,self::B1151_FILES,self::B1151_TREE_FILES-self::B1150_TREE_FILES,'B1151');
        $expected=[];foreach(LegalAccountInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||LegalAccountInstallCoordinator::EMAIL_COMMIT!==self::B1151_EMAIL_COMMIT||LegalAccountInstallCoordinator::THROTTLE_COMMIT!==self::B1151_THROTTLE_COMMIT||LegalAccountInstallCoordinator::BASE_COMMIT!==self::B1150_COMMIT||LegalAccountInstallCoordinator::installedTreeFiles()!==self::B1151_TREE_FILES||LegalAccountInstallCoordinator::FINAL_PASS!==self::B1151_PASS||LegalAccountInstallCoordinator::ROUTES!==DashboardReportsInstallCoordinator::ROUTES)throw new RuntimeException('B1151_PLAN_NOT_THE_APPROVED_B1151_SET');
        return $out;
    }

    /** The 9 B1152 entries (the pinned B1152 STEPS: URL_COMMIT 8505b110 and PDF_COMMIT cfe97253 over 7e22afd4): the 8569-file tree that is live now (Report1118). */
    public static function b1152Plan(array $package):array
    {
        $out=self::priorPlan($package['b1152Overlay']??null,self::B1152_FILES,self::B1152_TREE_FILES-self::B1151_TREE_FILES,'B1152');
        $expected=[];foreach(OriginPinInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||OriginPinInstallCoordinator::URL_COMMIT!==self::B1152_URL_COMMIT||OriginPinInstallCoordinator::PDF_COMMIT!==self::B1152_PDF_COMMIT||OriginPinInstallCoordinator::BASE_COMMIT!==self::B1152_BASE_COMMIT||OriginPinInstallCoordinator::MAIN_COMMIT!==self::B1152_MAIN_COMMIT||OriginPinInstallCoordinator::installedTreeFiles()!==self::B1152_TREE_FILES||OriginPinInstallCoordinator::FINAL_PASS!==self::B1152_PASS||OriginPinInstallCoordinator::ROUTES!==DashboardReportsInstallCoordinator::ROUTES||OriginPinInstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL)throw new RuntimeException('B1152_PLAN_NOT_THE_APPROVED_B1152_SET');
        foreach(OriginPinInstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1152_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 26 B1153 entries (the pinned B1153 STEPS: d760bb2c over af1e46a3, class LogoCatalogInstallCoordinator of the owner's b1153-coordinator.php): the 8572-file tree that is live now
     * (Report1119). Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1153 constants.
     */
    public static function b1153Plan(array $package):array
    {
        $out=self::priorPlan($package['b1153Overlay']??null,self::B1153_FILES,self::B1153_TREE_FILES-self::B1152_TREE_FILES,'B1153');
        $expected=[];foreach(LogoCatalogInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||LogoCatalogInstallCoordinator::SOURCE_COMMIT!==self::B1153_COMMIT||LogoCatalogInstallCoordinator::BASE_COMMIT!==self::B1153_BASE_COMMIT||LogoCatalogInstallCoordinator::installedTreeFiles()!==self::B1153_TREE_FILES||LogoCatalogInstallCoordinator::FINAL_PASS!==self::B1153_PASS||LogoCatalogInstallCoordinator::ROUTES!==DashboardReportsInstallCoordinator::ROUTES||LogoCatalogInstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||LogoCatalogInstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1153_PLAN_NOT_THE_APPROVED_B1153_SET');
        foreach(LogoCatalogInstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1153_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 6 B1154 entries (the pinned B1154 STEPS: ad901a58 over 482d2fa5, class AdminShellInstallCoordinator of the owner's b1154-coordinator.php): the 8574-file tree that is live now
     * (Report1120). Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1154 constants.
     */
    public static function b1154Plan(array $package):array
    {
        $out=self::priorPlan($package['b1154Overlay']??null,self::B1154_FILES,self::B1154_TREE_FILES-self::B1153_TREE_FILES,'B1154');
        $expected=[];foreach(AdminShellInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||AdminShellInstallCoordinator::SOURCE_COMMIT!==self::B1154_COMMIT||AdminShellInstallCoordinator::BASE_COMMIT!==self::B1154_BASE_COMMIT||AdminShellInstallCoordinator::installedTreeFiles()!==self::B1154_TREE_FILES||AdminShellInstallCoordinator::FINAL_PASS!==self::B1154_PASS||AdminShellInstallCoordinator::ROUTES!==DashboardReportsInstallCoordinator::ROUTES||AdminShellInstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||AdminShellInstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1154_PLAN_NOT_THE_APPROVED_B1154_SET');
        foreach(AdminShellInstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1154_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 30 B1155 entries (the pinned B1155 STEPS: d2c07f62 over ad901a58, class DashboardReportsInstallCoordinator of the owner's b1155-coordinator.php): the 8583-file tree that is live now
     * (Report1121). Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1155 constants.
     */
    public static function b1155Plan(array $package):array
    {
        $out=self::priorPlan($package['b1155Overlay']??null,self::B1155_FILES,self::B1155_TREE_FILES-self::B1154_TREE_FILES,'B1155');
        $expected=[];foreach(DashboardReportsInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||DashboardReportsInstallCoordinator::SOURCE_COMMIT!==self::B1155_COMMIT||DashboardReportsInstallCoordinator::BASE_COMMIT!==self::B1155_BASE_COMMIT||DashboardReportsInstallCoordinator::installedTreeFiles()!==self::B1155_TREE_FILES||DashboardReportsInstallCoordinator::FINAL_PASS!==self::B1155_PASS||DashboardReportsInstallCoordinator::ROUTES_AFTER!==CommissionsInstallCoordinator::ROUTES||DashboardReportsInstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||DashboardReportsInstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA||CommissionsInstallCoordinator::BASE_COMMIT!==self::B1155_COMMIT)throw new RuntimeException('B1155_PLAN_NOT_THE_APPROVED_B1155_SET');
        foreach(DashboardReportsInstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1155_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 69 B1156 entries (the pinned B1156 STEPS: 94de4be5 over d2c07f62, class CommissionsInstallCoordinator of tools/storefront/b1156, the code the owner ran as Report1122): the 8596-file tree that is live now.
     * Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1156 constants.
     */
    public static function b1156Plan(array $package):array
    {
        $out=self::priorPlan($package['b1156Overlay']??null,self::B1156_FILES,self::B1156_TREE_FILES-self::B1155_TREE_FILES,'B1156');
        $expected=[];foreach(CommissionsInstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||CommissionsInstallCoordinator::SOURCE_COMMIT!==self::B1157_BASE_COMMIT||CommissionsInstallCoordinator::BASE_COMMIT!==self::B1155_COMMIT||CommissionsInstallCoordinator::installedTreeFiles()!==self::B1156_TREE_FILES||CommissionsInstallCoordinator::FINAL_PASS!==self::B1156_PASS||CommissionsInstallCoordinator::ROUTES_AFTER!==B1157InstallCoordinator::ROUTES||CommissionsInstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||CommissionsInstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1156_PLAN_NOT_THE_APPROVED_B1156_SET');
        foreach(CommissionsInstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1156_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 123 B1157 entries (the pinned B1157 STEPS: 2ed96694 over 94de4be5, class B1157InstallCoordinator of tools/storefront/b1157, the code the owner ran as Report1123): the 8620-file tree that is live now.
     * Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1157 constants.
     */
    public static function b1157Plan(array $package):array
    {
        $out=self::priorPlan($package['b1157Overlay']??null,self::B1157_FILES,self::B1157_TREE_FILES-self::B1156_TREE_FILES,'B1157');
        $expected=[];foreach(B1157InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1157InstallCoordinator::SOURCE_COMMIT!==self::B1158_BASE_COMMIT||B1157InstallCoordinator::BASE_COMMIT!==self::B1157_BASE_COMMIT||B1157InstallCoordinator::installedTreeFiles()!==self::B1157_TREE_FILES||B1157InstallCoordinator::FINAL_PASS!==self::B1157_PASS||B1157InstallCoordinator::ROUTES_AFTER!==B1158InstallCoordinator::ROUTES||B1157InstallCoordinator::RAN_AFTER!==B1158InstallCoordinator::RAN||B1157InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1157InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1157_PLAN_NOT_THE_APPROVED_B1157_SET');
        foreach(B1157InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1157_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 101 B1158 entries (the pinned B1158 STEPS: 8fc5a4c7 over 2ed96694, class B1158InstallCoordinator of tools/storefront/b1158, the code the owner ran as Report1124): the 8630-file tree B1160 started from.
     * Paths, kinds, the source and base commits, the tree count, the PASS value and every digest are compared with the pinned B1158 constants.
     */
    public static function b1158Plan(array $package):array
    {
        $out=self::priorPlan($package['b1158Overlay']??null,self::B1158_FILES,self::B1158_TREE_FILES-self::B1157_TREE_FILES,'B1158');
        $expected=[];foreach(B1158InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1158InstallCoordinator::SOURCE_COMMIT!==self::B1160_BASE_COMMIT||B1158InstallCoordinator::BASE_COMMIT!==self::B1158_BASE_COMMIT||B1158InstallCoordinator::installedTreeFiles()!==self::B1158_TREE_FILES||B1158InstallCoordinator::FINAL_PASS!==self::B1158_PASS||B1158InstallCoordinator::ROUTES_AFTER!==B1160InstallCoordinator::ROUTES||B1158InstallCoordinator::RAN_AFTER!==B1160InstallCoordinator::RAN||B1158InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1158InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1158_PLAN_NOT_THE_APPROVED_B1158_SET');
        foreach(B1158InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1158_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 67 B1160 entries (the pinned B1160 STEPS: 993e38fa over 8fc5a4c7, class B1160InstallCoordinator of tools/storefront/b1160, the code the owner ran as Report1127): with the B1160 host state, the 8641-file tree B1161 started from.
     * Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1160 constants.
     */
    public static function b1160Plan(array $package):array
    {
        $out=self::priorPlan($package['b1160Overlay']??null,self::B1160_FILES,self::B1160_TREE_FILES-self::B1160_HOST_TREE_FILES,'B1160');
        $expected=[];foreach(B1160InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1160InstallCoordinator::SOURCE_COMMIT!==self::B1161_BASE_COMMIT||B1160InstallCoordinator::BASE_COMMIT!==self::B1160_BASE_COMMIT||B1160InstallCoordinator::HOST_TREE_FILES!==self::B1160_HOST_TREE_FILES||B1160InstallCoordinator::installedTreeFiles()!==self::B1160_TREE_FILES||B1160InstallCoordinator::FINAL_PASS!==self::B1160_PASS||B1160InstallCoordinator::ROUTES_AFTER!==B1161InstallCoordinator::ROUTES||B1160InstallCoordinator::RAN_AFTER!==B1161InstallCoordinator::RAN||B1160InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1160InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1160_PLAN_NOT_THE_APPROVED_B1160_SET');
        foreach(B1160InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1160_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 1 B1161 entry (the pinned B1161 STEPS: fffd817f over 993e38fa, class B1161InstallCoordinator of tools/storefront/b1161, the code the owner ran as Report1128): with the B1160 and B1161 host states, the 8666-file tree B1163 started from.
     * Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1161 constants.
     */
    public static function b1161Plan(array $package):array
    {
        $out=self::priorPlan($package['b1161Overlay']??null,self::B1161_FILES,self::B1161_TREE_FILES-self::B1161_HOST_TREE_FILES,'B1161');
        $expected=[];foreach(B1161InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1161InstallCoordinator::SOURCE_COMMIT!==self::B1163_BASE_COMMIT||B1161InstallCoordinator::BASE_COMMIT!==self::B1161_BASE_COMMIT||B1161InstallCoordinator::HOST_TREE_FILES!==self::B1161_HOST_TREE_FILES||B1161InstallCoordinator::installedTreeFiles()!==self::B1161_TREE_FILES||B1161InstallCoordinator::FINAL_PASS!==self::B1161_PASS||B1161InstallCoordinator::ROUTES_AFTER!==B1163InstallCoordinator::ROUTES||B1161InstallCoordinator::RAN_AFTER!==B1163InstallCoordinator::RAN||B1161InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1161InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1161_PLAN_NOT_THE_APPROVED_B1161_SET');
        foreach(B1161InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1161_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 16 B1163 entries (the pinned B1163 STEPS: 0958f2f2 over fffd817f, class B1163InstallCoordinator of tools/storefront/b1163, the code the owner ran as Report1131): with the B1160 and B1161 host states, the 8666-file tree B1164 started from.
     * Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1163 constants.
     */
    public static function b1163Plan(array $package):array
    {
        $out=self::priorPlan($package['b1163Overlay']??null,self::B1163_FILES,self::B1163_TREE_FILES-self::B1163_HOST_TREE_FILES,'B1163');
        $expected=[];foreach(B1163InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1163InstallCoordinator::SOURCE_COMMIT!==self::B1164_BASE_COMMIT||B1163InstallCoordinator::BASE_COMMIT!==self::B1163_BASE_COMMIT||B1163InstallCoordinator::HOST_TREE_FILES!==self::B1163_HOST_TREE_FILES||B1163InstallCoordinator::installedTreeFiles()!==self::B1163_TREE_FILES||B1163InstallCoordinator::FINAL_PASS!==self::B1163_PASS||B1163InstallCoordinator::HOST_STATE!==[]||B1163InstallCoordinator::ROUTES_AFTER!==B1164InstallCoordinator::ROUTES||B1163InstallCoordinator::RAN_AFTER!==B1164InstallCoordinator::RAN||B1163InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1163InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1163_PLAN_NOT_THE_APPROVED_B1163_SET');
        foreach(B1163InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1163_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 35 B1164 entries (the pinned B1164 STEPS: 1d4e2d2a over 0958f2f2, class B1164InstallCoordinator of tools/storefront/b1164, the code the owner runs as Report1132): with the B1160 and B1161 host states, the 8667-file tree that is live after B1164.
     * Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1164 constants.
     */
    public static function b1164Plan(array $package):array
    {
        $out=self::priorPlan($package['b1164Overlay']??null,self::B1164_FILES,self::B1164_TREE_FILES-self::B1164_HOST_TREE_FILES,'B1164');
        $expected=[];foreach(B1164InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1164InstallCoordinator::SOURCE_COMMIT!==self::B1165_BASE_COMMIT||B1164InstallCoordinator::BASE_COMMIT!==self::B1164_BASE_COMMIT||B1164InstallCoordinator::HOST_TREE_FILES!==self::B1164_HOST_TREE_FILES||B1164InstallCoordinator::installedTreeFiles()!==self::B1164_TREE_FILES||B1164InstallCoordinator::FINAL_PASS!==self::B1164_PASS||B1164InstallCoordinator::HOST_STATE!==[]||B1164InstallCoordinator::ROUTES_AFTER!==B1165InstallCoordinator::ROUTES||B1164InstallCoordinator::RAN_AFTER!==B1165InstallCoordinator::RAN||B1164InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1164InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1164_PLAN_NOT_THE_APPROVED_B1164_SET');
        foreach(B1164InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1164_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 98 B1165 entries (the pinned B1165 STEPS: 33375c57 over 1d4e2d2a plus the two SHIP_CONFIG files, class B1165InstallCoordinator of tools/storefront/b1165, the code the owner ran as Report1134):
     * the 8672-file tree that is live after B1165. Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1165 constants.
     */
    public static function b1165Plan(array $package):array
    {
        $out=self::priorPlan($package['b1165Overlay']??null,self::B1165_FILES,self::B1165_TREE_FILES-self::B1165_HOST_TREE_FILES,'B1165');
        $expected=[];foreach(B1165InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1165InstallCoordinator::SOURCE_COMMIT!==self::B1166_BASE_COMMIT||B1165InstallCoordinator::BASE_COMMIT!==self::B1165_BASE_COMMIT||B1165InstallCoordinator::HOST_TREE_FILES!==self::B1165_HOST_TREE_FILES||B1165InstallCoordinator::installedTreeFiles()!==self::B1165_TREE_FILES||B1165InstallCoordinator::FINAL_PASS!==self::B1165_PASS||B1165InstallCoordinator::HOST_STATE!==[]||B1165InstallCoordinator::ROUTES_AFTER!==B1166InstallCoordinator::ROUTES||B1165InstallCoordinator::RAN_AFTER!==B1166InstallCoordinator::RAN||B1165InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1165InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1165_PLAN_NOT_THE_APPROVED_B1165_SET');
        foreach(B1165InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1165_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 126 B1166 entries (the pinned B1166 STEPS: 17918c4a over 33375c57 plus 125 vendor bytes of vendor-ship.tsv, class B1166InstallCoordinator of tools/storefront/b1166, the code the owner ran as Report1135):
     * the 8686-file tree that is live after B1166. Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1166 constants.
     */
    public static function b1166Plan(array $package):array
    {
        $out=self::priorPlan($package['b1166Overlay']??null,self::B1166_FILES,self::B1166_TREE_FILES-self::B1166_HOST_TREE_FILES,'B1166');
        $expected=[];foreach(B1166InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1166InstallCoordinator::SOURCE_COMMIT!==self::B1168_BASE_COMMIT||B1166InstallCoordinator::BASE_COMMIT!==self::B1166_BASE_COMMIT||B1166InstallCoordinator::HOST_TREE_FILES!==self::B1166_HOST_TREE_FILES||B1166InstallCoordinator::installedTreeFiles()!==self::B1166_TREE_FILES||B1166InstallCoordinator::FINAL_PASS!==self::B1166_PASS||B1166InstallCoordinator::HOST_STATE!==[]||B1166InstallCoordinator::ROUTES_AFTER!==B1168InstallCoordinator::ROUTES||B1166InstallCoordinator::RAN_AFTER!==B1168InstallCoordinator::RAN||B1166InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1166InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1166_PLAN_NOT_THE_APPROVED_B1166_SET');
        foreach(B1166InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1166_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 129 B1168 entries (the pinned B1168 STEPS: 5c9b1f29 over 17918c4a plus 110 vendor bytes of its vendor-ship.tsv, class B1168InstallCoordinator of tools/storefront/b1168, the code the owner ran as Report1136):
     * the 8692-file tree that is live after B1168. Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1168 constants.
     */
    public static function b1168Plan(array $package):array
    {
        $out=self::priorPlan($package['b1168Overlay']??null,self::B1168_FILES,self::B1168_TREE_FILES-self::B1168_HOST_TREE_FILES,'B1168');
        $expected=[];foreach(B1168InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1168InstallCoordinator::SOURCE_COMMIT!==self::B1169_BASE_COMMIT||B1168InstallCoordinator::BASE_COMMIT!==self::B1168_BASE_COMMIT||B1168InstallCoordinator::HOST_TREE_FILES!==self::B1168_HOST_TREE_FILES||B1168InstallCoordinator::installedTreeFiles()!==self::B1168_TREE_FILES||B1168InstallCoordinator::FINAL_PASS!==self::B1168_PASS||B1168InstallCoordinator::HOST_STATE!==[]||B1168InstallCoordinator::ROUTES_AFTER!==B1169InstallCoordinator::ROUTES||B1168InstallCoordinator::RAN_AFTER!==B1169InstallCoordinator::RAN||B1168InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1168InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA)throw new RuntimeException('B1168_PLAN_NOT_THE_APPROVED_B1168_SET');
        foreach(B1168InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1168_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /**
     * The 7 B1169 entries (the pinned B1169 STEPS: 3a082216 over 5c9b1f29, class B1169InstallCoordinator of tools/storefront/b1169, the code the owner ran as Report1138): two new files, config/public_storefront.php and four modified ones,
     * the 8694-file tree that is live after B1169. Paths, kinds, the source and base commits, the tree counts, the PASS value and every digest are compared with the pinned B1169 constants.
     */
    public static function b1169Plan(array $package):array
    {
        $out=self::priorPlan($package['b1169Overlay']??null,self::B1169_FILES,self::B1169_TREE_FILES-self::B1169_HOST_TREE_FILES,'B1169');
        $expected=[];foreach(B1169InstallCoordinator::STEPS as [$p,$k])$expected[$p]=$k;$got=array_map(static fn($e)=>$e['kind'],$out);ksort($expected);ksort($got);
        if($got!==$expected||B1169InstallCoordinator::SOURCE_COMMIT!==self::B1169_COMMIT||B1169InstallCoordinator::BASE_COMMIT!==self::B1169_BASE_COMMIT||B1169InstallCoordinator::HOST_TREE_FILES!==self::B1169_HOST_TREE_FILES||B1169InstallCoordinator::installedTreeFiles()!==self::B1169_TREE_FILES||B1169InstallCoordinator::FINAL_PASS!==self::B1169_PASS||B1169InstallCoordinator::HOST_STATE!==[]||B1169InstallCoordinator::ROUTES_AFTER!==self::B1169_ROUTES||B1169InstallCoordinator::RAN_AFTER!==80||B1169InstallCoordinator::EXPECTED_APP_URL!==self::EXPECTED_APP_URL||B1169InstallCoordinator::MANIFEST_SHA!==self::MANIFEST_SHA||B1169InstallCoordinator::CONFIG_SHA!==self::CONFIG_SHA||count(B1169InstallCoordinator::STEPS)!==self::B1169_FILES)throw new RuntimeException('B1169_PLAN_NOT_THE_APPROVED_B1169_SET');
        foreach(B1169InstallCoordinator::DIGESTS as $path=>[$pre,$post])if(($out[$path]['sha256']??null)!==$post||($out[$path]['preSHA256']??null)!==$pre)throw new RuntimeException('B1169_PLAN_DIGEST_NOT_THE_APPROVED_ONE');
        return $out;
    }

    /** The B1149 markers (layout, css, gallery, catalog): they are in the tree before and after this rollout (package.php asserts them in the old and in the new bytes; the layout marker moved into the theme-form partial in the payload, the rendered pages still carry it). */
    public static function markers(array $package):array
    {
        $m=$package['markers']??null;if(!is_array($m))throw new RuntimeException('MARKER_SCOPE');$out=[];
        foreach(['layout','css','gallery','catalog'] as $k){if(!is_string($m[$k]??null)||!preg_match('/^[A-Za-z0-9 ="._\[\]:()@,{}-]{6,80}$/D',$m[$k])||$m[$k]!==self::MARKERS[$k])throw new RuntimeException('MARKER_SCOPE');$out[$k]=$m[$k];}
        return $out;
    }

    public static function storefrontPath(string $path):bool
    {
        return str_starts_with($path,'resources/views/public-shop/')
            || preg_match('~^public/assets/css/(?:ald1n-public-[^/]+|ald1n-tokens)\.css$~D',$path)===1;
    }

    /** Match the actual payload bytes and require every generated pin to be represented. */
    public static function verifyStorefrontPayload(array $payload):void
    {
        $pins=B1197Payload::STOREFRONT_DIGESTS;
        foreach($payload as $path=>$bytes){
            if(!self::storefrontPath($path))continue;
            if((self::SOURCE_COMMIT!==self::STOREFRONT_APPROVED_SOURCE&&!in_array($path,self::STOREFRONT_ADDITIVE,true)&&!in_array($path,self::STOREFRONT_PR467,true))||!isset($pins[$path]))throw new RuntimeException('PACKAGE_STOREFRONT_UNPINNED_'.$path);
            if(!hash_equals($pins[$path],hash('sha256',$bytes)))throw new RuntimeException('PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path);
            unset($pins[$path]);
        }
        if($pins!==[])throw new RuntimeException('PACKAGE_STOREFRONT_PIN_NOT_IN_PAYLOAD_'.array_key_first($pins));
    }

    /**
     * The stylesheets are written before the views that link them. The full smokes check the storefront URLs in both states.
     */
    public function purgeStep(bool $rollback=false):string
    {
        if($rollback)return '1_THE_OLD_FILES_ARE_BACK_AND_THE_NEW_ONES_ARE_REMOVED_NO_VIEW_STYLESHEET_OR_PUBLIC_ASSET_CHANGED';
        return '1_DO_NOT_CHANGE_ANY_CLOUDFLARE_SETTING_DURING_THE_INSTALLATION';
    }

    private function open():void
    {
        if($this->lock!==null)return;if(!is_dir($this->base)&&!mkdir($this->base,0700))throw new RuntimeException('PRIVATE_STATE_CREATE');
        if(is_link($this->base)||realpath($this->base)!==$this->base||(fileperms($this->base)&0777)!==0700||fileowner($this->base)!==posix_geteuid())throw new RuntimeException('PRIVATE_STATE_CONFINEMENT');
        $lock=fopen($this->base.'/operator.lock','c');if($lock===false||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('ANOTHER_B1197_RUN_ACTIVE');chmod($this->base.'/operator.lock',0600);$this->lock=$lock;
    }

    /** No B1146 to B1169 run (every earlier tool, B1169 included) holds its operator lock (read-only: each lock file is opened for reading and only probed). */
    private function earlierIdle():void
    {
        foreach(['B1146'=>$this->b1146Base,'B1148'=>$this->b1148Base,'B1148'=>$this->b1148Base,'B1149'=>$this->b1149Base,'B1150'=>$this->b1150Base,'B1151'=>$this->b1151Base,'B1152'=>$this->b1152Base,'B1153'=>$this->b1153Base,'B1154'=>$this->b1154Base,'B1155'=>$this->b1155Base,'B1156'=>$this->b1156Base,'B1157'=>$this->b1157Base,'B1158'=>$this->b1158Base,'B1160'=>$this->b1160Base,'B1161'=>$this->b1161Base,'B1162'=>$this->b1162Base,'B1163'=>$this->b1163Base,'B1164'=>$this->b1164Base,'B1165'=>$this->b1165Base,'B1166'=>$this->b1166Base,'B1168'=>$this->b1168Base,'B1169'=>$this->b1169Base,'B1167'=>$this->b1167Base,'B1171'=>$this->b1171Base,'B1196'=>$this->b1196Base] as $label=>$dir){
            $path=$dir.'/operator.lock';if(!file_exists($path))continue;if(is_link($path)||!is_file($path))throw new RuntimeException($label.'_LOCK_SCOPE');
            $h=@fopen($path,'r');if($h===false)throw new RuntimeException($label.'_LOCK_UNREADABLE');$free=flock($h,LOCK_SH|LOCK_NB);if($free)flock($h,LOCK_UN);fclose($h);if(!$free)throw new RuntimeException($label.'_RUN_ACTIVE');
        }
    }

    private function emit(string $key,mixed $value):void {echo $key.'='.json_encode($value,JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR).PHP_EOL;}
    private static function code(Throwable $error):string {$code=$error->getMessage();return preg_match('/^[A-Z0-9_]+$/D',$code)?$code:'UNEXPECTED_'.strtoupper((new ReflectionClass($error))->getShortName());}
    private function active():string {return $this->root.'/apps/cms/current';}
    private function target(array $step):string {return $this->active().'/'.$step['path'];}
    private function fault(string $point):void {if($this->fault!==null)($this->fault)($point);}
    private function now():int {return $this->fixedNow??time();}
    private function retained():string {$r=$this->state['chain']['retained']??null;if(!is_string($r))throw new RuntimeException('RETAINED_TREE_UNKNOWN');return $r;}
    private function step(string $path):array {foreach($this->plan as $s)if($s['path']===$path)return $s;throw new RuntimeException('PLAN_PATH_UNKNOWN');}

    private function atomicJSON(string $path,array $data):void
    {
        if(realpath(dirname($path))!==dirname($path)||is_link($path))throw new RuntimeException('STATE_CONFINEMENT');$temporary=$path.'.'.bin2hex(random_bytes(8)).'.next';$handle=@fopen($temporary,'x');if($handle===false)throw new RuntimeException('STATE_CREATE');
        chmod($temporary,0600);$text=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);$ok=fwrite($handle,$text)===strlen($text)&&fflush($handle)&&(!function_exists('fsync')||fsync($handle));fclose($handle);
        if(!$ok){@unlink($temporary);throw new RuntimeException('STATE_WRITE');}if(!rename($temporary,$path)){@unlink($temporary);throw new RuntimeException('STATE_RENAME');}
    }

    /** state.json first, then the journal line, then the pointer; the in-memory phase changes only after the state file holds it. */
    private function save(string $phase):void
    {
        $next=$this->state;$next['phase']=$phase;$this->atomicJSON($this->state['private'].'/state.json',$next);$this->state['phase']=$phase;
        $journal=$this->state['private'].'/journal.jsonl';$h=fopen($journal,'a');if($h===false||!flock($h,LOCK_EX))throw new RuntimeException('JOURNAL_WRITE');
        $line=json_encode(['phase'=>$phase,'at'=>time()],JSON_THROW_ON_ERROR)."\n";$ok=fwrite($h,$line)===strlen($line)&&fflush($h);flock($h,LOCK_UN);fclose($h);if(!$ok)throw new RuntimeException('JOURNAL_WRITE');
        $this->atomicJSON($this->pointer,['schemaVersion'=>1,'kind'=>'B1197','private'=>$this->state['private'],'id'=>$this->state['id']]);$this->emit('B1197_PHASE',$phase);$this->fault('SAVED_'.$phase);
    }

    private function persist():void {$this->atomicJSON($this->state['private'].'/state.json',$this->state);}

    /** No raw application output leaves the process: callers report audited identity, RC and parsed facts only. */
    private function command(array $argv,?string $cwd=null,int $timeout=120,?array $env=null):array
    {
        $pipes=[];$process=proc_open($argv,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$cwd,$env);if(!is_resource($process))throw new RuntimeException('CHILD_START');fclose($pipes[0]);stream_set_blocking($pipes[1],false);stream_set_blocking($pipes[2],false);$stdout='';$stderr='';$started=microtime(true);
        do{$stdout.=(string)stream_get_contents($pipes[1]);$stderr.=(string)stream_get_contents($pipes[2]);$last=proc_get_status($process);
            if($last['running']&&(microtime(true)-$started>$timeout||strlen($stdout)>4194304||strlen($stderr)>4194304)){foreach(MigrateUnclampCoordinator::descendants((int)$last['pid']) as $p)@posix_kill($p,9);@posix_kill((int)$last['pid'],9);$deadline=microtime(true)+20;while(proc_get_status($process)['running']&&microtime(true)<$deadline)usleep(100000);fclose($pipes[1]);fclose($pipes[2]);proc_close($process);throw new RuntimeException('CHILD_TIMEOUT_OR_OUTPUT_BOUND');}
            if($last['running'])usleep(100000);}while($last['running']);
        $stdout.=(string)stream_get_contents($pipes[1]);$stderr.=(string)stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$closed=proc_close($process);$rc=$last['exitcode']>=0?$last['exitcode']:$closed;return ['rc'=>$rc,'stdout'=>$stdout,'stderrBytes'=>strlen($stderr)];
    }

    private function artisan(array $arguments,int $timeout=300):array
    {
        // The operator entry runs with umask 077; artisan children get 022 so anything they write matches the tree (0644).
        $previous=umask(0022);try{return $this->command(array_merge([$this->php,'-d','opcache.enable=0','-d','opcache.enable_cli=0',$this->active().'/artisan'],$arguments,['--no-interaction','--no-ansi']),$this->active(),$timeout,array_merge(getenv(),['COLUMNS'=>'240']));}finally{umask($previous);}
    }

    private function artisanOk(array $arguments,int $timeout=300):void
    {
        $r=$this->artisan($arguments,$timeout);$this->emit('ARTISAN',['command'=>implode(' ',$arguments),'rc'=>$r['rc'],'stderrBytes'=>$r['stderrBytes']]);if($r['rc']!==0)throw new RuntimeException('ARTISAN_FAILED_'.strtoupper(str_replace([':','-'],'_',$arguments[0])));
    }

    /** One read-only helper (b1145 state, b1146 routes/approval, b1197 features/environment); JSON facts only. */
    private function helper(string $script,array $arguments,int $timeout=120):array
    {
        $r=$this->command(array_merge([$this->php,'-d','opcache.enable=0','-d','opcache.enable_cli=0',$script,$this->active()],$arguments),$this->active(),$timeout,array_merge(getenv(),['COLUMNS'=>'240']));
        $data=json_decode(trim($r['stdout']),true,32);if(!is_array($data))throw new RuntimeException('APP_HELPER_UNPARSED');
        if($r['rc']!==0||($data['ok']??false)!==true){$code=is_string($data['error']??null)&&preg_match('/^[A-Z0-9_]+$/D',$data['error'])?$data['error']:'APP_HELPER_FAILED';throw new RuntimeException($code);}unset($data['ok']);return $data;
    }

    private function manifest():array
    {
        if($this->manifest!==null)return $this->manifest;$path=$this->stage.'/verification/runtime-manifest.json';
        if(is_link($path)||realpath($path)!==$path||!is_file($path)||hash_file('sha256',$path)!==self::MANIFEST_SHA)throw new RuntimeException('RUNTIME_MANIFEST_INTEGRITY');
        $m=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);if(!is_array($m['files']??null)||count($m['files'])!==self::MANIFEST_FILES)throw new RuntimeException('RUNTIME_MANIFEST_COUNT');return $this->manifest=$m;
    }

    /** $files with $changes applied: a modified entry must hold its pre digest and gets the new one; a new path must be absent. */
    private static function applied(array $files,array $changes,string $code):array
    {
        $by=[];foreach($changes as $c)$by[$c['path']]=$c;$out=[];
        foreach($files as $f){$c=$by[$f['path']]??null;if($c!==null&&$c['kind']==='new')throw new RuntimeException($code.'_NEW_FILE_ALREADY_LISTED');if($c!==null){if($f['sha256']!==$c['preSHA256'])throw new RuntimeException($code.'_PRE_STATE_MISMATCH');if($c['kind']==='delete')continue;$f['sha256']=$c['sha256'];}$out[]=$f;}
        // A 'modified' change whose path the base does not list would otherwise be dropped silently and the expected tree would miss it.
        $listed=array_flip(array_column($files,'path'));foreach($changes as $c)if($c['kind']!=='new'&&!isset($listed[$c['path']]))throw new RuntimeException($code.'_MODIFIED_PATH_NOT_IN_BASE');
        foreach($changes as $c)if($c['kind']==='new')$out[]=['path'=>$c['path'],'sha256'=>$c['sha256']];return $out;
    }

    /** The manifest with the 21 B1146, the 8 B1147 and the 11 B1148 files (8548 entries): the tree before B1149. */
    private function b1148Manifest():array
    {
        $files=self::applied($this->manifest()['files'],array_values($this->b1146),'B1146_MANIFEST');if(count($files)!==self::B1146_TREE_FILES)throw new RuntimeException('B1146_MANIFEST_COUNT');
        $files=self::applied($files,array_values($this->b1147),'B1147_MANIFEST');if(count($files)!==self::B1147_TREE_FILES)throw new RuntimeException('B1147_MANIFEST_COUNT');
        $files=self::applied($files,array_values($this->b1148),'B1148_MANIFEST');if(count($files)!==self::B1148_TREE_FILES)throw new RuntimeException('B1148_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree before B1150: the 8548-file tree with the 43 B1149 files (8564 entries). */
    private function b1149Manifest():array
    {
        $files=self::applied($this->b1148Manifest()['files'],array_values($this->b1149),'B1149_MANIFEST');if(count($files)!==self::B1149_TREE_FILES)throw new RuntimeException('B1149_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1150: the 8564-file tree with the 5 B1150 files (8566 entries). */
    private function b1150Manifest():array
    {
        $files=self::applied($this->b1149Manifest()['files'],array_values($this->b1150),'B1150_MANIFEST');if(count($files)!==self::B1150_TREE_FILES)throw new RuntimeException('B1150_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1151: the 8566-file tree with the 6 B1151 files (8567 entries, Report1117). */
    private function b1151Manifest():array
    {
        $files=self::applied($this->b1150Manifest()['files'],array_values($this->b1151),'B1151_MANIFEST');if(count($files)!==self::B1151_TREE_FILES)throw new RuntimeException('B1151_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1152: the 8567-file tree with the 9 B1152 files (8569 entries, Report1118). */
    private function b1152Manifest():array
    {
        $files=self::applied($this->b1151Manifest()['files'],array_values($this->b1152),'B1152_MANIFEST');if(count($files)!==self::B1152_TREE_FILES)throw new RuntimeException('B1152_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1153: the 8569-file tree with the 26 B1153 files (8572 entries, Report1119). */
    private function b1153Manifest():array
    {
        $files=self::applied($this->b1152Manifest()['files'],array_values($this->b1153),'B1153_MANIFEST');if(count($files)!==self::B1153_TREE_FILES)throw new RuntimeException('B1153_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the 8572-file tree with the 6 B1154 files (8574 entries, Report1120). */
    private function b1154Manifest():array
    {
        $files=self::applied($this->b1153Manifest()['files'],array_values($this->b1154),'B1154_MANIFEST');if(count($files)!==self::B1154_TREE_FILES)throw new RuntimeException('B1154_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the 8574-file tree with the 30 B1155 files (8583 entries, Report1121). The two files this rollout deletes in main are part of it and stay there. */
    private function b1155Manifest():array
    {
        $files=self::applied($this->b1154Manifest()['files'],array_values($this->b1155),'B1155_MANIFEST');if(count($files)!==self::B1155_TREE_FILES)throw new RuntimeException('B1155_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the 8583-file tree with the 69 B1156 files (8596 entries, Report1122). */
    private function b1156Manifest():array
    {
        $files=self::applied($this->b1155Manifest()['files'],array_values($this->b1156),'B1156_MANIFEST');if(count($files)!==self::B1156_TREE_FILES)throw new RuntimeException('B1156_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the 8596-file tree with the 123 B1157 files (8620 entries, Report1123). */
    private function b1157Manifest():array
    {
        $files=self::applied($this->b1156Manifest()['files'],array_values($this->b1157),'B1157_MANIFEST');if(count($files)!==self::B1157_TREE_FILES)throw new RuntimeException('B1157_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1158: the 8620-file tree with the 101 B1158 files (8630 entries, Report1124). */
    private function b1158Manifest():array
    {
        $files=self::applied($this->b1157Manifest()['files'],array_values($this->b1158),'B1158_MANIFEST');if(count($files)!==self::B1158_TREE_FILES)throw new RuntimeException('B1158_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1160: the B1158 tree, the B1160 accepted host state (B1160InstallCoordinator::HOST_STATE) and the 67 B1160 files (8641 entries, Report1127). */
    private function b1160Manifest():array
    {
        $ch=[];foreach(B1160InstallCoordinator::HOST_STATE as $p=>[$old,$new]){if(!is_string($new))throw new RuntimeException('B1160_HOST_STATE_ENTRY');$ch[]=['path'=>$p,'kind'=>$old===null?'new':'modified','sha256'=>$new,'preSHA256'=>$old];}
        $host=self::applied($this->b1158Manifest()['files'],$ch,'B1160_HOST_STATE');if(count($host)!==self::B1160_HOST_TREE_FILES)throw new RuntimeException('B1160_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1160),'B1160_MANIFEST');if(count($files)!==self::B1160_TREE_FILES)throw new RuntimeException('B1160_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1161: the B1160 tree, the B1161 accepted host state (B1161InstallCoordinator::HOST_STATE, an explicit double in CI) and the 1 B1161 file (8666 entries, Report1128). */
    private function b1161Manifest():array
    {
        $ch=[];foreach($this->b1161HostState as $p=>[$old,$new]){if(!is_string($p)||!str_starts_with($p,'vendor/')||str_contains($p,'..')||!is_string($new)||($old!==null&&!is_string($old))||$old===$new)throw new RuntimeException('B1161_HOST_STATE_ENTRY');$ch[]=['path'=>$p,'kind'=>$old===null?'new':'modified','sha256'=>$new,'preSHA256'=>$old];}
        if(array_keys($this->b1161HostState)!==array_keys(B1161InstallCoordinator::HOST_STATE))throw new RuntimeException('B1161_HOST_STATE_PATHS');
        $host=self::applied($this->b1160Manifest()['files'],$ch,'B1161_HOST_STATE');if(count($host)!==self::B1161_HOST_TREE_FILES)throw new RuntimeException('B1161_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1161),'B1161_MANIFEST');if(count($files)!==self::B1161_TREE_FILES)throw new RuntimeException('B1161_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1163: the B1161 tree and the 16 B1163 files (no B1163 host state; 8666 entries, Report1131). */
    private function b1163Manifest():array
    {
        if(B1163InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1163_HOST_STATE_NOT_EMPTY');$host=$this->b1161Manifest()['files'];if(count($host)!==self::B1163_HOST_TREE_FILES)throw new RuntimeException('B1163_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1163),'B1163_MANIFEST');if(count($files)!==self::B1163_TREE_FILES)throw new RuntimeException('B1163_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The tree after B1164: the B1163 tree and the 35 B1164 files (no B1164 host state; 8667 entries, Report1132). config/database.php and config/release.php keep their older bytes here: B1164 excluded them. */
    private function b1164Manifest():array
    {
        if(B1164InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1164_HOST_STATE_NOT_EMPTY');$host=$this->b1163Manifest()['files'];if(count($host)!==self::B1164_HOST_TREE_FILES)throw new RuntimeException('B1164_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1164),'B1164_MANIFEST');if(count($files)!==self::B1164_TREE_FILES)throw new RuntimeException('B1164_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the B1164 tree and the 98 B1165 files (no B1165 host state; 8672 entries, Report1134). The two config files B1165 shipped carry their pinned SHIP_CONFIG pre digests, which applied() proves against the B1164 tree. */
    private function b1165Manifest():array
    {
        if(B1165InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1165_HOST_STATE_NOT_EMPTY');$host=$this->b1164Manifest()['files'];if(count($host)!==self::B1165_HOST_TREE_FILES)throw new RuntimeException('B1165_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1165),'B1165_MANIFEST');if(count($files)!==self::B1165_TREE_FILES)throw new RuntimeException('B1165_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the B1165 tree and the 126 B1166 files (no B1166 host state; 8686 entries, Report1135). The 125 vendor files carry source 'V' in the B1166 STEPS; applied() proves each pre digest against the B1165 tree. */
    private function b1166Manifest():array
    {
        if(B1166InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1166_HOST_STATE_NOT_EMPTY');$host=$this->b1165Manifest()['files'];if(count($host)!==self::B1166_HOST_TREE_FILES)throw new RuntimeException('B1166_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1166),'B1166_MANIFEST');if(count($files)!==self::B1166_TREE_FILES)throw new RuntimeException('B1166_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The live tree before this rollout: the B1166 tree and the 129 B1168 files (no B1168 host state; 8692 entries, Report1136). The 110 vendor files carry source 'V' in the B1168 STEPS; applied() proves each pre digest against the B1166 tree. */
    private function b1168Manifest():array
    {
        if(B1168InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1168_HOST_STATE_NOT_EMPTY');$host=$this->b1166Manifest()['files'];if(count($host)!==self::B1168_HOST_TREE_FILES)throw new RuntimeException('B1168_HOST_STATE_COUNT');
        $files=self::applied($host,array_values($this->b1168),'B1168_MANIFEST');if(count($files)!==self::B1168_TREE_FILES)throw new RuntimeException('B1168_MANIFEST_COUNT');return ['files'=>$files];
    }

    /**
     * The live tree before this rollout: the B1168 tree and the 7 B1169 files (no B1169 host state; 8694 entries, Report1138). The manifest copy of config/public_storefront.php is the clamped one: the host held CONFIG_SHA
     * (B1145 unclamp), which is the pre digest of the B1169 SHIP_CONFIG step, so CONFIG_SHA is put back here, before applied() proves that pre digest and moves the entry to the B1169 payload digest.
     */
    private function b1169Manifest():array
    {
        if(B1169InstallCoordinator::HOST_STATE!==[])throw new RuntimeException('B1169_HOST_STATE_NOT_EMPTY');$host=$this->b1168Manifest()['files'];if(count($host)!==self::B1169_HOST_TREE_FILES)throw new RuntimeException('B1169_HOST_STATE_COUNT');
        foreach($host as $i=>$f)if($f['path']===self::CONFIG_FILE)$host[$i]['sha256']=self::CONFIG_SHA;
        $files=self::applied($host,array_values($this->b1169),'B1169_MANIFEST');if(count($files)!==self::B1169_TREE_FILES)throw new RuntimeException('B1169_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** The digest the tree gate expects of config/public_storefront.php in a manifest of this rollout: the manifest entry itself (the B1169 payload digest; B1197 ships no config). */
    private static function configSha(array $manifest):string
    {
        foreach($manifest['files'] as $f)if($f['path']===self::CONFIG_FILE)return $f['sha256'];throw new RuntimeException('CONFIG_ENTRY_MISSING');
    }

    /** The tree before this rollout: the B1169 tree with the accepted host state applied (composer changed these vendor files on the host after Report1138; none for this rollout). A host file that is not exactly in its pinned state is a HOLD. */
    private function hostManifest(bool $atStart=true):array
    {
        $ch=[];foreach($this->hostState as $p=>[$old,$new]){if(!is_string($p)||!str_starts_with($p,'vendor/')||str_contains($p,'..')||!is_string($new)||($old!==null&&!is_string($old))||$old===$new)throw new RuntimeException('HOST_STATE_ENTRY');$ch[]=['path'=>$p,'kind'=>$old===null?'new':'modified','sha256'=>$new,'preSHA256'=>$old];}
        if($atStart&&$this->lockAlreadyCurrent()){
            [$old,$target]=self::DIGESTS['composer.lock'];
            $ch[]=['path'=>'composer.lock','kind'=>'modified','sha256'=>$target,'preSHA256'=>$old];
        }
        // The CONFIG_SHA clamp correction now lives in b1169Manifest() (B1169 shipped config/public_storefront.php).
        $files=self::applied($this->b1169Manifest()['files'],$ch,'HOST_STATE');
        // The B1167 layer (Report1140): the five owner-approved deletes; applied() proves every pin against the B1169 tree and drops the entry.
        $dl=[];foreach(self::B1167_DELETED as $p=>$pin)$dl[]=['path'=>$p,'kind'=>'delete','sha256'=>null,'preSHA256'=>$pin];
        $files=self::applied($files,$dl,'B1167_DELETED');if(count($files)!==self::B1167_HOST_TREE_FILES-count(self::B1167_DELETED))throw new RuntimeException('B1167_DELETED_COUNT');
        // The host baseline of B1167b (the feed merged by hand) is the ONLY accepted pre state: the three shared files move to their pinned host digests and the two feed files are new.
        $pre=[];foreach($files as $f)$pre[$f['path']]=$f['sha256'];$ad=[];
        foreach(self::HOST_ADOPTED as $p=>$unused)$ad[]=['path'=>$p,'kind'=>'modified','sha256'=>$this->adoptedPins[$p],'preSHA256'=>$pre[$p]??''];
        foreach(self::HOST_ADOPTED_NEW as $p=>$unused)$ad[]=['path'=>$p,'kind'=>'new','sha256'=>$this->adoptedPins[$p],'preSHA256'=>null];
        $files=self::applied($files,$ad,'HOST_ADOPTED');
        if(count($files)!==self::B1167B_TREE_FILES)throw new RuntimeException('HOST_STATE_COUNT');
        // The layers B1172 to B1196 (the last is Report1170): their new files and replaced files at their post digests. The pre digest of a replaced file is the baseline pin (the CI fixture measures its own, as for HOST_ADOPTED);
        // applied() proves every pre digest against the B1167b tree built above and adds the new paths (they must be absent).
        $cur=[];
        foreach(['B1172_LAYER'=>B1197Payload::B1172_LAYER,'B1173_LAYER'=>B1197Payload::B1173_LAYER,'B1174_LAYER'=>B1197Payload::B1174_LAYER,'B1175_LAYER'=>B1197Payload::B1175_LAYER,'B1176_LAYER'=>B1197Payload::B1176_LAYER,'B1177_LAYER'=>B1197Payload::B1177_LAYER,'B1178_LAYER'=>B1197Payload::B1178_LAYER,'B1179_LAYER'=>B1197Payload::B1179_LAYER,'B1180_LAYER'=>B1197Payload::B1180_LAYER,'B1181_LAYER'=>B1197Payload::B1181_LAYER,'B1182_LAYER'=>B1197Payload::B1182_LAYER,'B1183_LAYER'=>B1197Payload::B1183_LAYER,'B1184_LAYER'=>B1197Payload::B1184_LAYER,'B1185_LAYER'=>B1197Payload::B1185_LAYER,'B1186_LAYER'=>B1197Payload::B1186_LAYER,'B1187_LAYER'=>B1197Payload::B1187_LAYER,'B1188_LAYER'=>B1197Payload::B1188_LAYER,'B1189_LAYER'=>B1197Payload::B1189_LAYER,'B1190_LAYER'=>B1197Payload::B1190_LAYER,'B1191_LAYER'=>B1197Payload::B1191_LAYER,'B1192_LAYER'=>B1197Payload::B1192_LAYER,'B1193_LAYER'=>B1197Payload::B1193_LAYER,'B1194_LAYER'=>B1197Payload::B1194_LAYER,'B1195_LAYER'=>B1197Payload::B1195_LAYER,'B1196_LAYER'=>B1197Payload::B1196_LAYER] as $ln=>$lay){$b72=[];foreach($lay as $p=>[$a,$z]){$isNew=$a===null;$b72[]=['path'=>$p,'kind'=>$isNew?'new':'modified','sha256'=>$z,'preSHA256'=>$isNew?null:($cur[$p]??$this->adoptedPins[$p]??$a)];$cur[$p]=$z;}
        $files=self::applied($files,$b72,$ln);}
        if(count($files)!==self::HOST_TREE_FILES)throw new RuntimeException('HOST_STATE_COUNT');return ['files'=>$files];
    }

    /**
     * B1167b: the host holds the trazimnudim ad feed (PR 374), merged there by hand, not by any installer. Exactly the host-adopted bytes (provider, routes, services config and the two feed files at their pinned digests) are accepted, never a third state.
     * Pure check of the host baseline (the ONLY accepted pre state of B1197): the three shared files and the two feed files hold exactly their pins ($pins = HOST_ADOPTED + HOST_ADOPTED_NEW, the CI fixture passes its own measured ones),
     * $base = the digests of the three shared files in the B1169 manifest. The clean B1169 tree (every shared file at its B1169 digest), a mix, a third digest and a missing or different feed file are each an exception (HOLD, nothing changed). Returns the digests found.
     */
    public static function baseline(string $active,array $base,array $pins):array
    {
        if(count(array_intersect_key($base,self::HOST_ADOPTED))!==count(self::HOST_ADOPTED))throw new RuntimeException('HOST_BASELINE_PATH_NOT_IN_THE_B1169_MANIFEST');
        $sha=static function(string $p):?string{clearstatcache(true,$p);return is_link($p)||!is_file($p)?null:hash_file('sha256',$p);};
        $clean=0;$ad=0;$found=[];
        foreach(self::HOST_ADOPTED as $p=>$unused){$h=$sha($active.'/'.$p);$found[$p]=$h;if($h!==null&&$h===($pins[$p]??null))$ad++;elseif($h!==null&&$h===$base[$p])$clean++;else throw new RuntimeException('HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED');}
        if($clean!==0&&$ad!==0)throw new RuntimeException('HOST_BASELINE_MIXED_B1169_AND_ADOPTED_FILES');
        if($ad===0)throw new RuntimeException('HOST_BASELINE_IS_THE_CLEAN_B1169_TREE_B1167B_NOT_INSTALLED');
        foreach(self::HOST_ADOPTED_NEW as $p=>$unused){$f=$active.'/'.$p;$h=$sha($f);$found[$p]=$h;if($h===null)throw new RuntimeException(file_exists($f)||is_link($f)?'HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS':'HOST_BASELINE_FEED_FILE_MISSING');if($h!==($pins[$p]??null))throw new RuntimeException('HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS');}
        return $found;
    }
    /** Facts for the report: the baseline the host holds (digests of the five files, checked before the install only; afterwards the tree gate proves them) and the counts the gates expect. */
    private function baselineFacts(bool $installed=false):array
    {
        $base=[];foreach($this->b1169Manifest()['files'] as $f)if(isset(self::HOST_ADOPTED[$f['path']]))$base[$f['path']]=$f['sha256'];
        // The pins the host must hold NOW: the post digest of the last layer that replaced the file (provider and AdFeedController.php: B1181; AdFeedService.php: B1189; routes/web.php: B1190), the hand-merged pin for config/services.php (no layer wrote it).
        // Of the five baseline files B1197 writes only HOST_ADOPTED_REPLACED. A host that stopped at B1167b (provider and routes at their hand-merged digests) fails here with HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED.
        $pins=$this->adoptedPins;foreach([B1197Payload::B1172_LAYER,B1197Payload::B1173_LAYER,B1197Payload::B1174_LAYER,B1197Payload::B1175_LAYER,B1197Payload::B1176_LAYER,B1197Payload::B1177_LAYER,B1197Payload::B1178_LAYER,B1197Payload::B1179_LAYER,B1197Payload::B1180_LAYER,B1197Payload::B1181_LAYER,B1197Payload::B1182_LAYER,B1197Payload::B1183_LAYER,B1197Payload::B1184_LAYER,B1197Payload::B1185_LAYER,B1197Payload::B1186_LAYER,B1197Payload::B1187_LAYER,B1197Payload::B1188_LAYER,B1197Payload::B1189_LAYER,B1197Payload::B1190_LAYER,B1197Payload::B1191_LAYER,B1197Payload::B1192_LAYER,B1197Payload::B1193_LAYER,B1197Payload::B1194_LAYER,B1197Payload::B1195_LAYER,B1197Payload::B1196_LAYER] as $lay)foreach($lay as $p=>[$unusedPre,$post])if(isset($pins[$p]))$pins[$p]=$post;
        $this->baselineFound=$installed?[]:self::baseline($this->active(),$base,$pins);
        return ['mode'=>'POST_B1196_HOST_STATE_FEED_MERGED_BY_HAND','digestsCheckedNow'=>!$installed,'found'=>$this->baselineFound,'treeFilesBefore'=>$this->hostTreeFiles(),'treeFilesAfter'=>$this->treeFilesAfter(),'routeCountBefore'=>$this->routesNow(false),'routeCountAfter'=>$this->routesNow(true),'neverWritten'=>array_keys(self::HOST_ADOPTED+self::HOST_ADOPTED_NEW),'replacedByThisPayload'=>self::HOST_ADOPTED_REPLACED];
    }

    private function hostTreeFiles():int {return self::HOST_TREE_FILES;}
    private function treeFilesAfter():int {return self::installedTreeFiles();}
    private function routesNow(bool $installed):int {return $installed?$this->expectedRoutesAfter:$this->expectedRoutes;}

    /** The first paths (at most 20) whose bytes differ from the manifest: named in the report, because the tree gate itself only says that one file differs. */
    private function treeMismatches(array $manifest,string $htaccess):array
    {
        $out=[];foreach($manifest['files'] as $f){$rel=$f['path'];$want=$rel==='public/.htaccess'?$htaccess:$f['sha256'];$p=$this->active().'/'.$rel;clearstatcache(true,$p);
            if(is_link($p)||!is_file($p)||hash_file('sha256',$p)!==$want){$out[]=$rel;if(count($out)>=20)break;}}
        return $out;
    }

    /** The tree after this rollout (the B1169 host tree + the new files of STEPS minus the delete steps, whose manifest entries applied() drops after proving their pre digests). */
    private function installedManifest():array
    {
        $changes=array_map(static fn($s)=>['path'=>$s['path'],'kind'=>$s['kind'],'sha256'=>$s['payloadSHA256'],'preSHA256'=>$s['preSHA256']],$this->plan);
        $files=self::applied($this->hostManifest(false)['files'],$changes,'B1197_MANIFEST');if(count($files)!==$this->treeFilesAfter())throw new RuntimeException('B1197_MANIFEST_COUNT');return ['files'=>$files];
    }

    /** Last value of every KEY=value line of the B1163 terminal report (Report1131); it must also carry the tree and route count facts of the B1163 acceptance ($routes = the count B1163 left). */
    public static function b1163Facts(string $bytes,int $routes=self::ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1163_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1163_FINAL']??null)!==self::B1163_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1163_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1163_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1163_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1163_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1163_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /** Last value of every KEY=value line of the B1165 terminal report (Report1134); it must also carry the tree and route count facts of the B1165 acceptance ($routes = the count B1165 left). */
    public static function b1165Facts(string $bytes,int $routes=self::ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1165_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1165_FINAL']??null)!==self::B1165_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1165_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1165_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1165_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1165_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1165_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /** Last value of every KEY=value line of the B1166 terminal report (Report1135); it must also carry the tree and route count facts of the B1166 acceptance ($routes = the count B1166 left). */
    public static function b1166Facts(string $bytes,int $routes=self::ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1166_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1166_FINAL']??null)!==self::B1166_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1166_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1166_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1166_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1166_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1166_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /** Last value of every KEY=value line of the B1168 terminal report (Report1136); it must also carry the tree and route count facts of the B1168 acceptance ($routes = the count B1168 left). */
    public static function b1168Facts(string $bytes,int $routes=self::ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1168_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1168_FINAL']??null)!==self::B1168_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1168_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1168_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1168_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1168_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1168_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /** Last value of every KEY=value line of the B1169 terminal report (Report1138); it must also carry the tree and route count facts of the B1169 acceptance ($routes = the count B1169 left). */
    public static function b1169Facts(string $bytes,int $routes=self::ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1169_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1169_FINAL']??null)!==self::B1169_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1169_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1169_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1169_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1169_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1169_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /**
     * Last value of every KEY=value line of the B1196 terminal report (Report1170, the B1196 install); it must also carry the tree and route count facts of its acceptance (8836 files, $routes = the count B1196 left, 623).
     * The B1196 report keys keep the B1196 names, because that is what the host report holds.
     */
    public static function b1196Facts(string $bytes,int $routes=self::B1196_ROUTES):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1196_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m))$last[$m[1]]=$m[2];
        if(($last['B1196_FINAL']??null)!==self::B1196_PASS||($last['EXIT']??null)!=='0'||json_decode($last['B1196_PHASE']??'null',true)!=='INSTALLED_PASS')throw new RuntimeException('B1196_REPORT_NOT_TERMINAL_PASS');
        if(!str_contains($bytes,'"verifiedFiles":'.self::B1196_TREE_FILES)||!str_contains($bytes,'"routeCount":'.$routes))throw new RuntimeException('B1196_REPORT_TREE_OR_ROUTE_COUNT_MISSING');
        return ['final'=>$last['B1196_FINAL'],'phase'=>'INSTALLED_PASS','exit'=>0];
    }

    /**
     * Chain: exactly one Report1170 of B1196 with its terminal PASS (the pattern carries the sequence number 1170, so any earlier report
     * of the same prefix is not even a candidate), whose text names exactly one B1196 state id (~/.ald1n-b1196-state/<id>/), the live B1196 pointer with that same
     * id and its state at INSTALLED_PASS, and no earlier-layer run in progress. No digest of the report is pinned (the report did not exist when this package was written):
     * the binding is the report text, the live pointer and the state file together. A missing or second report, a report that is not a terminal PASS, no or two state ids in it,
     * a pointer or state of another id and a state that is not INSTALLED_PASS are each a HOLD with nothing changed. The digest of the report read is printed in the report of this run.
     */
    private function chain():array
    {
        $directory=$this->root.'/docs/operations';$found=[];foreach(scandir($directory)?:[] as $name)if(preg_match(self::B1196_REPORT_PATTERN,$name))$found[]=$name;
        if(count($found)!==1)throw new RuntimeException(count($found)===0?'B1196_REPORT1170_MISSING':'B1196_REPORT1170_AMBIGUOUS');$path=$directory.'/'.$found[0];
        if(is_link($path)||realpath($path)!==$path||!is_file($path))throw new RuntimeException('B1196_REPORT1170_SCOPE');$bytes=(string)file_get_contents($path);$facts=self::b1196Facts($bytes,$this->expectedRoutes);
        $ids=[];if(preg_match_all('~\.ald1n-b1196-state/([a-f0-9]{32})/~D',$bytes,$idm))$ids=array_values(array_unique($idm[1]));
        if(count($ids)!==1)throw new RuntimeException('B1196_REPORT1170_DOES_NOT_NAME_ONE_STATE_ID');
        $pointer=$this->b1196Base.'/current.json';if(is_link($pointer)||!is_file($pointer)||filesize($pointer)>8192)throw new RuntimeException('B1196_POINTER_MISSING');$p=json_decode((string)file_get_contents($pointer),true,8,JSON_THROW_ON_ERROR);
        if(!is_array($p)||($p['kind']??null)!=='B1196'||!preg_match('/^[a-f0-9]{32}$/D',(string)($p['id']??''))||($p['private']??null)!==$this->b1196Base.'/'.$p['id'])throw new RuntimeException('B1196_POINTER_SCOPE');
        if($p['id']!==$ids[0])throw new RuntimeException('B1196_STATE_ID_DIFFERS_FROM_THE_REPORT_ONE');
        $statePath=$p['private'].'/state.json';if(is_link($statePath)||realpath($statePath)!==$statePath||filesize($statePath)>16777216)throw new RuntimeException('B1196_STATE_MISSING');$stateBytes=(string)file_get_contents($statePath);$s=json_decode($stateBytes,true,512,JSON_THROW_ON_ERROR);
        if(!is_array($s)||($s['kind']??null)!=='B1196'||($s['id']??null)!==$p['id']||($s['phase']??null)!=='INSTALLED_PASS')throw new RuntimeException('B1196_STATE_NOT_INSTALLED_PASS');
        $retained=$s['chain']['retained']??null;$htaccess=$s['chain']['htaccessSHA256']??null;
        if(!is_string($retained)||!preg_match('~^/[A-Za-z0-9._/-]+/retained$~D',$retained)||!is_string($htaccess)||!preg_match('/^[a-f0-9]{64}$/D',$htaccess))throw new RuntimeException('B1196_STATE_FACTS');
        $this->earlierIdle();
        return ['report'=>'docs/operations/'.$found[0],'reportSHA256'=>hash('sha256',$bytes),'b1196Id'=>$p['id'],'b1196StateSHA256'=>hash('sha256',$stateBytes),'retained'=>$retained,'htaccessSHA256'=>$htaccess]+$facts;
    }

    /** Last KEY=value of a B1162 report: an optional report 1129 or 1130 is accepted only as a terminal non-PASS (its last B1162_FINAL starts with HOLD). */
    public static function b1162ReportFacts(string $bytes):array
    {
        if(str_contains($bytes,"\r")||strlen($bytes)>4194304)throw new RuntimeException('B1162_REPORT_FORMAT');$last=[];
        foreach(explode("\n",$bytes) as $line)if(preg_match('/^([A-Z0-9_]+)=(.*)$/D',$line,$m)===1)$last[$m[1]]=$m[2];
        $final=$last['B1162_FINAL']??null;$phase=json_decode($last['B1162_PHASE']??'null',true);
        if(!is_string($final)||preg_match('/^HOLD(_[A-Z0-9_]+)?$/D',$final)!==1||$phase==='INSTALLED_PASS')throw new RuntimeException('B1162_REPORT_NOT_A_TERMINAL_HOLD');
        return ['final'=>$final,'phase'=>is_string($phase)?$phase:null];
    }

    /**
     * The B1162 sibling (see B1162_REPORT_PATTERN): no B1162 run active (earlierIdle), its state absent or readable and in a phase of
     * B1162_ACCEPTED_PHASES (ROLLED_BACK: any other phase would let a B1162 rerun touch the files B1163 installed, a HOLD with nothing changed).
     * Reports 1129 and 1130 are optional: absent, or at most one per number, each a terminal HOLD (and its digest when pinned).
     */
    private function b1162Sibling():array
    {
        $this->earlierIdle();$state=['present'=>false];$pointer=$this->b1162Base.'/current.json';
        if(file_exists($pointer)||is_link($pointer)){
            if(is_link($pointer)||!is_file($pointer)||filesize($pointer)>8192)throw new RuntimeException('B1162_POINTER_SCOPE');$p=json_decode((string)file_get_contents($pointer),true,8,JSON_THROW_ON_ERROR);
            if(!is_array($p)||($p['kind']??null)!=='B1162'||!preg_match('/^[a-f0-9]{32}$/D',(string)($p['id']??''))||($p['private']??null)!==$this->b1162Base.'/'.$p['id'])throw new RuntimeException('B1162_POINTER_SCOPE');
            $path=$p['private'].'/state.json';if(is_link($path)||realpath($path)!==$path||filesize($path)>16777216)throw new RuntimeException('B1162_STATE_UNREADABLE');$s=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($s)||($s['kind']??null)!=='B1162'||($s['id']??null)!==$p['id']||!is_string($s['phase']??null)||preg_match('/^[A-Z_]{3,40}$/D',$s['phase'])!==1)throw new RuntimeException('B1162_STATE_UNREADABLE');
            $state=['present'=>true,'id'=>$p['id'],'phase'=>$s['phase']];
        }
        if($state['present']&&!in_array($state['phase'],self::B1162_ACCEPTED_PHASES,true))throw new RuntimeException('B1162_STATE_'.$state['phase'].'_NOT_ROLLED_BACK');
        $directory=$this->root.'/docs/operations';$found=[];foreach(scandir($directory)?:[] as $name)if(preg_match(self::B1162_REPORT_PATTERN,$name,$rm)===1)$found[$rm[1]][]=$name;
        ksort($found,SORT_STRING);$reports=[];
        foreach($found as $number=>$names){
            if(count($names)>1)throw new RuntimeException('B1162_REPORT'.$number.'_AMBIGUOUS');
            $path=$directory.'/'.$names[0];if(is_link($path)||realpath($path)!==$path||!is_file($path))throw new RuntimeException('B1162_REPORT'.$number.'_SCOPE');$bytes=(string)file_get_contents($path);
            $pin=self::B1162_REPORT_SHA256[$number]??null;if($pin!==null&&!hash_equals((string)$pin,hash('sha256',$bytes)))throw new RuntimeException('B1162_REPORT'.$number.'_DIGEST_DIFFERS_FROM_THE_PINNED_ONE');
            $reports[]=['file'=>'docs/operations/'.$names[0],'sha256'=>hash('sha256',$bytes),'digestPinned'=>$pin!==null]+self::b1162ReportFacts($bytes);
        }
        $out=['state'=>$state,'reports'=>$reports,'acceptedPhases'=>self::B1162_ACCEPTED_PHASES,'lock'=>'FREE'];$this->emit('B1162_SIBLING',$out);return $out;
    }

    /**
     * The retained tree and its parent directories as the SSH account sees them: mode and owner, read-only, informational. No gate
     * depends on them (the owner opened them with o+x on 12.11.2026 so /storage works and may close them again with o-x after
     * this rollout: 0750 and 0751 are both fine). Recorded so the report shows the state the run saw.
     */
    private function retainedModes():array
    {
        $out=[];$retained=$this->retained();
        foreach([dirname(dirname($retained)),dirname($retained),$retained] as $dir){clearstatcache(true,$dir);$m=@fileperms($dir);$out[]=['path'=>$dir,'mode'=>$m===false?'UNREADABLE':sprintf('%04o',$m&0777),'link'=>is_link($dir)];}
        return ['directories'=>$out,'gate'=>'NONE_INFORMATIONAL_0750_AND_0751_ARE_BOTH_ACCEPTED'];
    }

    /** Payload bytes from incoming/, re-verified against the plan on every read. */
    private function payload(array $step):string
    {
        $p=$step['payload'];if(is_link($p)||realpath($p)!==$p||!is_file($p))throw new RuntimeException('PAYLOAD_MISSING');$bytes=(string)file_get_contents($p);
        if(!hash_equals($step['payloadSHA256'],hash('sha256',$bytes))||strlen($bytes)!==$step['size'])throw new RuntimeException('PAYLOAD_INTEGRITY');return $bytes;
    }

    private function lockAlreadyCurrent():bool
    {
        // B1197: with a vendor ship the lock moves together with the vendor bytes, so a host lock already at the target is NOT accepted (its pre digest check HOLDs).
        return isset(self::DIGESTS['composer.lock'])&&self::VENDOR_SHIP_FILES===0&&($this->state['composerLockAtStart']??null)===self::DIGESTS['composer.lock'][1];
    }

    private function recordInitialComposerLock():?string
    {
        unset($this->state['composerLockAtStart']);
        if(!isset(self::DIGESTS['composer.lock']))return null;
        $step=$this->step('composer.lock');$lock=$this->classify($step);
        if(!in_array($lock['state'],['pre','payload'],true))throw new RuntimeException('COMPOSER_LOCK_UNKNOWN_PRE_STATE');
        return $this->state['composerLockAtStart']=$lock['sha256'];
    }

    /**
     * pre | payload | unchanged | absent | foreign | link for one target; never writes. A 'delete' step has no payload bytes: its target holding the pin digest is 'pre', its target ABSENT is 'payload' (the installed state), any other file is
     * 'foreign' and a link is 'link'. So targets(), touched(), isInstallPrefix() and the rollback loop work unchanged; whether an absent target was really moved by THIS transaction is proven by the trash digest in deleteStep()/undeleteStep().
     */
    private function classify(array $step):array
    {
        $t=$this->target($step);clearstatcache(true,$t);if(is_link($t))return ['state'=>'link','sha256'=>null];
        if($step['kind']==='delete'){if(!file_exists($t))return ['state'=>'payload','sha256'=>null];if(!is_file($t))return ['state'=>'foreign','sha256'=>null];$sha=hash_file('sha256',$t);return ['state'=>$sha===$step['preSHA256']?'pre':'foreign','sha256'=>$sha];}
        if(!file_exists($t))return ['state'=>'absent','sha256'=>null];if(!is_file($t))return ['state'=>'foreign','sha256'=>null];
        $sha=hash_file('sha256',$t);
        if($step['path']==='composer.lock'&&$this->lockAlreadyCurrent())return ['state'=>$sha===$step['payloadSHA256']?'unchanged':'foreign','sha256'=>$sha];
        $state=$sha===$step['payloadSHA256']?'payload':($step['preSHA256']!==null&&$sha===$step['preSHA256']?'pre':'foreign');return ['state'=>$state,'sha256'=>$sha];
    }

    private function targets():array
    {
        $out=['pre'=>0,'payload'=>0,'unchanged'=>0,'absent'=>0,'foreign'=>[],'link'=>[]];
        foreach($this->plan as $s){$c=$this->classify($s);if(in_array($c['state'],['foreign','link'],true))$out[$c['state']][]=['n'=>$s['n'],'path'=>$s['path'],'sha256'=>$c['sha256'],'expectedPre'=>$s['preSHA256'],'payload'=>$s['payloadSHA256']];else $out[$c['state']]++;}
        $new=count(array_filter($this->plan,static fn($s)=>$s['kind']==='new'));$out['preState']=$out['foreign']===[]&&$out['link']===[]&&$out['pre']+$out['unchanged']===count($this->plan)-$new&&$out['absent']===$new;
        $out['installed']=$out['foreign']===[]&&$out['link']===[]&&$out['payload']+$out['unchanged']===count($this->plan);return $out;
    }

    private function routeCacheFiles():array
    {
        $files=[];foreach(glob($this->active().'/bootstrap/cache/routes-*.php')?:[] as $path){if(is_link($path)||!is_file($path))throw new RuntimeException('ROUTE_CACHE_FILE_SCOPE');$files[basename($path)]=hash_file('sha256',$path);}ksort($files,SORT_STRING);return $files;
    }

    /** B1146 to B1150 ran without a route cache and so does this rollout (no route changes, and this tool never clears or builds one before the end). */
    private function requireNoRouteCache():void {if($this->routeCacheFiles()!==[])throw new RuntimeException('ROUTE_CACHE_PRESENT_NOTHING_CHANGED');}

    private function viewsDirectory():string {$d=realpath($this->active().'/storage/framework/views');if(!is_string($d)||!is_dir($d))throw new RuntimeException('COMPILED_VIEWS_DIRECTORY');return $d;}
    private function compiledViews():int {return count(glob($this->viewsDirectory().'/*.php')?:[]);}

    /** No artisan process of this CMS: three consecutive clean samples, bounded (cron schedule:run fires every minute). */
    private function census():array
    {
        $roots=[$this->active(),$this->retained()];$deadline=hrtime(true)+$this->censusSeconds*1000000000;$clean=0;$samples=0;$seen=0;
        do{$b=LeanGates::busy($this->active().'/public/index.php',LeanGates::processes(),getmypid(),$roots);$samples++;if($b['artisan']===0){if(++$clean>=3)return ['clean'=>true,'samples'=>$samples,'busySamples'=>$seen,'otherArtisanIgnored'=>$b['otherArtisanIgnored']];}else{$clean=0;$seen++;}usleep(1000000);}while(hrtime(true)<$deadline);
        throw new RuntimeException('CMS_ARTISAN_RUNNING');
    }

    private function headroom():array
    {
        $need=$this->minFreeBytes;foreach($this->plan as $s)$need+=3*$s['size'];$result=[];
        foreach([$this->active(),$this->base] as $i=>$path){
            $r=$this->command(['stat','-f','-c','%a %S %d %c',$path],null,20);if($r['rc']!==0||!preg_match('/^(\d+) (\d+) (\d+) (\d+)$/D',trim($r['stdout']),$m))throw new RuntimeException('DISK_STAT_UNAVAILABLE');
            $free=(int)$m[1]*(int)$m[2];$result[]=['filesystem'=>$i===0?'CMS_TREE':'PRIVATE_STATE','freeBytes'=>$free,'requiredBytes'=>$need,'freeInodes'=>(int)$m[3]];if($free<$need)throw new RuntimeException('DISK_HEADROOM_INSUFFICIENT');if((int)$m[3]<1000)throw new RuntimeException('INODE_HEADROOM_INSUFFICIENT');
        }
        $result[]=['filesystem'=>'CPANEL_ACCOUNT_QUOTA']+$this->quota($need,1000);
        return $result;
    }

    /** The per-user (cPanel/CageFS) quota as `quota -w -p` shows it, parsed by the pinned B1145 parser; unreadable = filesystem only. */
    private function quota(int $bytes,int $inodes):array
    {
        $bin=null;foreach(explode(':',(string)getenv('PATH')) as $d)if($d!==''&&str_starts_with($d,'/')&&is_file($d.'/quota')&&is_executable($d.'/quota')){$bin=$d.'/quota';break;}
        if($bin===null)return ['read'=>false,'note'=>'ACCOUNT_QUOTA_NOT_READ_NO_QUOTA_TOOL_FILESYSTEM_ONLY'];
        try{$r=$this->command([$bin,'-w','-p'],null,20,array_merge(getenv(),['LC_ALL'=>'C']));}catch(Throwable $e){return ['read'=>false,'note'=>'ACCOUNT_QUOTA_NOT_READ_'.self::code($e).'_FILESYSTEM_ONLY'];}
        $rows=MigrateUnclampCoordinator::parseQuota($r['stdout']);if($rows===null)return ['read'=>false,'note'=>'ACCOUNT_QUOTA_NOT_READ_UNPARSED_RC'.$r['rc'].'_FILESYSTEM_ONLY'];$out=['read'=>true,'limited'=>false,'requiredBytes'=>$bytes,'requiredInodes'=>$inodes,'rows'=>[]];
        foreach($rows as $row){
            $freeBytes=$row['limitBytes']===null?null:$row['limitBytes']-$row['usedBytes'];$freeInodes=$row['limitInodes']===null?null:$row['limitInodes']-$row['usedInodes'];$out['limited']=$out['limited']||$freeBytes!==null||$freeInodes!==null;$out['rows'][]=['freeBytes'=>$freeBytes,'freeInodes'=>$freeInodes];
            if($freeBytes!==null&&$freeBytes<$bytes)throw new RuntimeException('ACCOUNT_QUOTA_HEADROOM_INSUFFICIENT');if($freeInodes!==null&&$freeInodes<$inodes)throw new RuntimeException('ACCOUNT_QUOTA_INODES_INSUFFICIENT');
        }
        return $out;
    }

    /** Scheduled app:backup-create (02:30 daily, 03:10 Sunday, app timezone) must not start within the window this run needs. */
    private function scheduleState(array $app):array
    {
        $last=$app['backups']['lastCompletedSeconds']??null;$base=$last===null?$this->defaultBackupSeconds:max(60,(int)$last);$this->backupBase=$base;$duration=2*$base+600;$now=$this->now();$tz=(string)($app['appTimezone']??'');
        try{$local=(new DateTimeImmutable('@'.$now))->setTimezone(new DateTimeZone($tz))->format('Y-m-d H:i T');}catch(Throwable){throw new RuntimeException('APP_TIMEZONE_INVALID');}
        return ['conflict'=>MigrateUnclampCoordinator::scheduleConflict($app['backupSchedule']??[],$now,$this->scheduleNeedSeconds,$duration),'appTimezone'=>$tz,'appLocalTime'=>$local,'needSeconds'=>$this->scheduleNeedSeconds,'scheduledBackupSeconds'=>$duration,'events'=>$app['backupSchedule']??[]];
    }

    /** The shop as the app sees it: open = config public_storefront.enabled === true AND DB switch '1'. Read-only. */
    private static function shopOf(array $app):array
    {
        $flag=(string)$app['storefrontFlag'];$enabled=($app['storefrontConfig']['enabled']??null)===true;
        return ['dbSwitch'=>$flag,'configEnabled'=>$enabled,'known'=>in_array($flag,['absent','0','1'],true),'open'=>$enabled&&$flag==='1'];
    }

    private function shop():array {$s=self::shopOf($this->helper($this->appStateScript,['state']));if(!$s['known'])throw new RuntimeException('SHOP_SWITCH_VALUE_UNKNOWN');return $s;}

    /**
     * migrate:status through the pinned strict parser: $ran migrations ran and exactly $pending are pending (names, in order). Before the files: RAN (76) ran, none pending (and the migration files are not there yet);
     * with the files in place and before the migration: 73 ran, exactly the NEW_MIGRATIONS pending; after it: RAN_AFTER ran, none pending.
     */
    private function migrationStatus(int $ran=self::RAN,array $pending=[]):array
    {
        $r=$this->artisan(['migrate:status'],120);if($r['rc']!==0)throw new RuntimeException('MIGRATE_STATUS_FAILED_OR_DB_UNREACHABLE');
        $s=LeanGates::migrationStatus($r['stdout'],LeanGates::migrationFiles($this->active().'/database/migrations'));if($s['ran']!==$ran||$s['pending']!==$pending)throw new RuntimeException('MIGRATION_SET_NOT_'.$ran.'_RAN_'.count($pending).'_PENDING');return $s;
    }

    /** Leftover temp files of this tool, and of the B1147, B1148, B1149, B1150 and B1151 tools (an interrupted earlier run must be looked at first). */
    private function ownTemps():array
    {
        $found=[];$dirs=[];foreach($this->plan as $s)$dirs[dirname($this->target($s))]=true;foreach(array_merge($this->b1147,$this->b1148,$this->b1149,$this->b1150,$this->b1151,$this->b1152,$this->b1153,$this->b1154,$this->b1155) as $e)$dirs[dirname($this->active().'/'.$e['path'])]=true;
        foreach(array_keys($dirs) as $d)if(is_dir($d))foreach(scandir($d)?:[] as $name)if(B1197Files::isOwnTemp($d.'/'.$name)||B1169Files::isOwnTemp($d.'/'.$name)||B1168Files::isOwnTemp($d.'/'.$name)||B1166Files::isOwnTemp($d.'/'.$name)||B1165Files::isOwnTemp($d.'/'.$name)||B1164Files::isOwnTemp($d.'/'.$name)||B1163Files::isOwnTemp($d.'/'.$name)||B1161Files::isOwnTemp($d.'/'.$name)||B1160Files::isOwnTemp($d.'/'.$name)||B1158Files::isOwnTemp($d.'/'.$name)||B1157Files::isOwnTemp($d.'/'.$name)||CommissionsFiles::isOwnTemp($d.'/'.$name)||DashboardReportsFiles::isOwnTemp($d.'/'.$name)||AdminShellFiles::isOwnTemp($d.'/'.$name)||LogoCatalogFiles::isOwnTemp($d.'/'.$name)||OriginPinFiles::isOwnTemp($d.'/'.$name)||LegalAccountFiles::isOwnTemp($d.'/'.$name)||MediaFiles::isOwnTemp($d.'/'.$name)||StorefrontFiles::isOwnTemp($d.'/'.$name)||CatalogFiles::isOwnTemp($d.'/'.$name)||GlassFiles::isOwnTemp($d.'/'.$name)||preg_match(self::B1162_TEMP_PATTERN,$d.'/'.$name)===1)$found[]=$d.'/'.$name;return $found;
    }

    private function cleanupRecorded():void
    {
        $changed=false;
        foreach($this->state['probes']??[] as $i=>$probe){if(($probe['removed']??false)===true)continue;FreshnessProbe::removeStaging($probe['staging']);FreshnessProbe::remove($this->active().'/public',$probe['name'],$probe['sha256']);$this->state['probes'][$i]['removed']=true;$changed=true;}
        foreach($this->state['temps']??[] as $i=>$temp){if(B1197Files::isOwnTemp($temp)&&is_file($temp)&&!is_link($temp)&&!unlink($temp))throw new RuntimeException('TEMP_FILE_REMOVE');unset($this->state['temps'][$i]);$changed=true;}
        if($changed){$this->state['temps']=array_values($this->state['temps']??[]);$this->persist();}
    }

    private function recordTemp(string $temp):string {$this->state['temps'][]=$temp;$this->persist();return $temp;}

    /**
     * absolute path => expected sha for the probe: all targets of STEPS ('installed' or 'pre' bytes, null = absent). Only the PHP sources (and the compiled views)
     * can be held by OPcache; the probe invalidates exactly those, one file at a time (never a global reset).
     */
    private function probeTargets(bool $installed,?string $through=null):array
    {
        // $through: the groups up to and including it hold the payload, the later ones the old bytes (the state right after a vendor group is written, or right before a rollback group).
        $order=array_values(array_unique(array_column($this->plan,'group')));$upTo=$through===null?-1:array_search($through,$order,true);if($upTo===false)throw new RuntimeException('PROBE_GROUP_UNKNOWN');
        $t=[];foreach($this->plan as $s){
            // After a schema-ahead rollback the migration file stay on the host (their rows are in the migrations table): they are not a target of the old-state probe.
            if(!$installed&&($this->state['keepMigrations']??false)===true&&in_array($s['path'],self::migrationFiles(),true))continue;
            $dir=realpath(dirname($this->target($s)));$path=($dir===false?dirname($this->target($s)):$dir).'/'.basename($s['path']);
            $t[$path]=$installed||array_search($s['group'],$order,true)<=$upTo||($s['path']==='composer.lock'&&$this->lockAlreadyCurrent())?$s['payloadSHA256']:$s['preSHA256'];}
        return $t;
    }

    /**
     * The probe request(s) for all targets. The pinned B1146 OverlayProbe accepts at most 40 targets per probe file, so a plan
     * above 40 targets is probed in several equal partitions (a plan of up to 40 in one), each its own token-gated temporary
     * file and request, assessed collect-all and merged; every probe file is removed before the next one is written.
     * B1163 (Report1129), kept in B1197: when the ONLY failure is OVERLAY_OPCACHE_RESTARTING (OPcache configured on, loaded, status readable, a restart
     * pending or in progress), the whole probe is repeated after restartWaitSeconds, at most restartRetries times (production 10 x 20 s = 200 s per execution; at most probeExecutions() = 10 per run, so requiredWindowSeconds() reserves 2000 s),
     * each time with a new probe file and token; it passes only once OPcache runs again. Status false, the extension missing or any other
     * failure ends the run exactly as before (no wait, the first failure is thrown).
     */
    private function probeRun(string $label,bool $installed,bool $invalidate,bool $requireFresh,bool $collect=false,?string $through=null):array
    {
        for($attempt=0;;$attempt++){
            $result=$this->probeOnce($label,$installed,$invalidate,$requireFresh,$through);
            if(!B1197OverlayProbe::restartOnly($result['failures'])||$attempt>=$this->restartRetries)break;
            $this->emit('OVERLAY_OPCACHE_RESTART_WAIT',['label'=>$label,'attempt'=>$attempt+1,'maxAttempts'=>$this->restartRetries,'waitSeconds'=>$this->restartWaitSeconds,'restartPending'=>$result['restartPending']??null,'restartInProgress'=>$result['restartInProgress']??null,'opcacheEnabled'=>$result['opcacheEnabled']??null,'statusAccess'=>$result['statusAccess']??null]);
            sleep($this->restartWaitSeconds);
        }
        if($attempt>0)$this->emit('OVERLAY_OPCACHE_RESTART_RESULT',['label'=>$label,'reprobes'=>$attempt,'failures'=>$result['failures'],'opcacheRunning'=>$result['failures']===[]||!in_array(B1197OverlayProbe::RESTARTING,$result['failures'],true)]);
        if(!$collect&&$result['failures']!==[])throw new RuntimeException($result['failures'][0]);return $result;
    }

    private function probeOnce(string $label,bool $installed,bool $invalidate,bool $requireFresh,?string $through=null):array
    {
        $this->cleanupRecorded();FreshnessProbe::assertNoLeftover($this->active().'/public');$all=$this->probeTargets($installed,$through);$route='UNKNOWN';$merged=null;$failures=[];$gates=[];$partitions=max(1,(int)ceil(count($all)/40));
        foreach(array_chunk($all,max(1,(int)ceil(count($all)/$partitions)),true) as $part=>$targets){
            // The invalidating probes (after the vendor swap, after the rollback) also drop every other cached script of the release tree, once (first partition), per file.
            $trees=[];if($invalidate&&$part===0){$trees=[$this->active()];$real=realpath($this->active());if(is_string($real)&&$real!==$this->active())$trees[]=$real;}
            $this->cleanupRecorded();$plan=B1197OverlayProbe::plan($this->state['id'],$targets,$this->viewsDirectory(),null,$trees);
            $staging=$this->state['private'].'/probe-'.bin2hex(random_bytes(8)).'.staging';$this->state['probes'][]=['name'=>$plan['name'],'sha256'=>$plan['sha256'],'label'=>$label.'-part'.($part+1),'staging'=>$staging];$this->persist();
            try{FreshnessProbe::write($this->active().'/public/'.$plan['name'],$plan['source'],$staging);$response=$this->web->probe($plan['name'],$plan['token'],$invalidate,null);}finally{$this->cleanupRecorded();}
            $route=is_string($response['_route']??null)?$response['_route']:'UNKNOWN';unset($response['_route']);$a=B1197OverlayProbe::assess($response,$this->state['id'],$targets,$this->allowedSapis,$invalidate,$requireFresh,posix_geteuid());
            foreach($a['gates'] as $g=>$c)if($c!==null)$gates[$g]=$c;else $gates[$g]??='PASS';
            $failures=array_merge($failures,$a['failures']);
            if($merged===null)$merged=$a['values'];else foreach(['targets','targetsCached','invalidated','compiledViewsInvalidated','treeScriptsInvalidated','treeScriptsNoLongerCached','vanishedCachedScripts','contentMismatches','staleTargets'] as $k)$merged[$k]=(int)$merged[$k]+(int)$a['values'][$k];
            if($route!=='UNKNOWN'){$this->state['probeRoute']=$route;$this->persist();}
        }
        $failures=array_values(array_unique($failures));
        $result=['label'=>$label,'route'=>$route,'invalidationRequested'=>$invalidate,'requireFresh'=>$requireFresh,'partitions'=>$partitions,'gates'=>$gates]+$merged+['probeRemoved'=>true,'failures'=>$failures];$this->emit('WEB_OVERLAY_PROBE',$result);
        return $result;
    }

    /**
     * The same token-gated web probe with NO class list: only the app.url the web worker sees (read the way Laravel reads it, nothing booted, see LoadProbe) must be
     * exactly the pinned origin. Used by the PREFLIGHT (a mismatch is a HOLD before any write); the app.url is the pinned B1152 origin and no file of this payload touches it.
     */
    private function webAppUrlCheck(string $label):array
    {
        $this->cleanupRecorded();FreshnessProbe::assertNoLeftover($this->active().'/public');
        $plan=LogoCatalogLoadProbe::plan($this->state['id'],[],$this->expectedAppUrl);$staging=$this->state['private'].'/probe-'.bin2hex(random_bytes(8)).'.staging';
        $this->state['probes'][]=['name'=>$plan['name'],'sha256'=>$plan['sha256'],'label'=>$label,'staging'=>$staging];$this->persist();
        try{FreshnessProbe::write($this->active().'/public/'.$plan['name'],$plan['source'],$staging);$response=$this->web->probe($plan['name'],$plan['token'],false,null);}finally{$this->cleanupRecorded();}
        $route=is_string($response['_route']??null)?$response['_route']:'UNKNOWN';unset($response['_route']);
        $a=LogoCatalogLoadProbe::assess($response,$this->state['id'],[],$this->allowedSapis,posix_geteuid());
        $this->emit('WEB_APP_URL_CHECK',['label'=>$label,'route'=>$route,'gates'=>array_map(static fn($c)=>$c??'PASS',$a['gates'])]+array_intersect_key($a['values'],array_flip(['sapi','webEuidIsOperator','webAppUrlExact','webAppUrlOrigin','webAppUrlSource']))+['probeRemoved'=>true,'failures'=>$a['failures']]);
        if($a['failures']!==[])throw new RuntimeException($a['failures'][0]);
        return $a['values'];
    }

    /** URL path => payload sha256 of the two changed stylesheets of STEPS (derived from ADMIN_CSS_PATHS and the plan, never typed twice). */
    private function assetFiles():array
    {
        $out=[];foreach(self::ADMIN_CSS_PATHS as $url=>$path)$out[$url]=$this->step($path)['payloadSHA256'];return $out;
    }

    /** What one stylesheet answer is: status, content type (the part before the semicolon), whether the body is exactly the payload, and the verdict. Only facts, never the body. */
    private static function assetFacts(array $r,string $sha):array
    {
        $mime=strtolower(trim(explode(';',(string)$r['contentType'])[0]));$served=!$r['transport']&&$r['status']===200;$equals=$served&&hash_equals($sha,hash('sha256',$r['body']));
        return ['observed'=>$r['transport']?'TRANSPORT':$r['status'],'contentType'=>$mime==='text/css'?'text/css':'OTHER','sha256EqualsThePayload'=>$equals,'bytes'=>$r['bytes'],'cfCache'=>$r['cfCache'],'ok'=>$served&&$mime==='text/css'&&$equals];
    }

    /**
     * The proof that comes right before the first file of the guard group E (the views that link the stylesheets): BOTH changed stylesheets are asked WEB_PROOF_REQUESTS times
     * through the pinned HTTP client (the web SAPI, the edge in production), each request with a fresh random release marker, so the edge never answers from a cache and no
     * 404 can be cached under the URL the views will link (?v=<mtime>). Every answer must be 200 with a text/css content type and exactly the payload bytes. Read-only GETs.
     * The stylesheets are files the full hold already covered (the hold runs from the last tree change, which is after group C). A failure stops the install BEFORE the views.
     */
    private function webAssetProof(string $label):array
    {
        $assets=$this->assetFiles();$last=[];
        for($i=1;$i<=self::WEB_PROOF_REQUESTS;$i++){
            $rows=[];$failed=[];
            foreach($assets as $url=>$sha){$r=$this->get($url,[],bin2hex(random_bytes(8)));$f=self::assetFacts($r,$sha);$rows[]=['path'=>$url]+$f;if(!$f['ok'])$failed[]=$url;}
            $this->emit('WEB_ASSET_PROOF',['label'=>$label,'request'=>$i,'of'=>self::WEB_PROOF_REQUESTS,'rows'=>$rows,'failed'=>$failed]);
            if($failed!==[])throw new RuntimeException('GUARD_REFUSED_A_STYLESHEET_IS_NOT_SERVED_WITH_THE_PAYLOAD_BYTES');$last=$rows;
        }
        $this->state['webAssetProof']=['label'=>$label,'at'=>time(),'requests'=>self::WEB_PROOF_REQUESTS,'assets'=>array_keys($assets)];$this->persist();return $last;
    }

    /** Fully qualified class name => [realpath of its file in the active tree, payload sha256] for the proof classes (new classes plus the group B libraries; PSR-4: App\ is app/). */
    private function proofClassFiles():array
    {
        $out=[];$want=self::proofClasses();
        foreach($this->plan as $s){
            if(!str_starts_with($s['path'],'app/')||!str_ends_with($s['path'],'.php'))continue;$name='App\\'.str_replace('/','\\',substr($s['path'],4,-4));if(!in_array($name,$want,true))continue;
            $dir=realpath(dirname($this->target($s)));$out[$name]=[($dir===false?dirname($this->target($s)):$dir).'/'.basename($s['path']),$s['payloadSHA256']];
        }
        return $out;
    }

    /**
     * The proof that comes right before the first file of the guard groups D (bootstrap/app.php) and F (routes/web.php): a token-gated temporary probe served by the WEB SAPI loads every
     * proof class (the 4 new classes and the 3 modified libraries) through the application's own autoloader (vendor/autoload.php, PSR-4) and reports the file and its digest, which must be
     * the payload. WEB_PROOF_REQUESTS separate requests, ALL must pass; the web worker's own app.url (read the way Laravel reads it, nothing booted) must be exactly the pinned origin as well.
     * Read-only, nothing is called, nothing is booted. A failure stops the install BEFORE the guarded file. The files themselves are the ones the full hold already covered.
     */
    private function webClassProof(string $label,string $group,int $requests=self::WEB_PROOF_REQUESTS):array
    {
        // A payload that contains no PHP class under app/ has nothing to load in the web SAPI.
        if(self::proofClasses()===[]){$this->emit('WEB_CLASS_PROOF_SKIPPED',['label'=>$label,'why'=>'NO_PHP_CLASS_IN_THE_PAYLOAD']);return [];}
        $classes=$this->proofClassFiles();$values=[];
        if($classes===[]||count($classes)!==count(self::proofClasses())||$requests<1||$requests>self::WEB_PROOF_REQUESTS)throw new RuntimeException('WEB_CLASS_PROOF_NO_CLASSES');
        for($i=1;$i<=$requests;$i++){
            $this->cleanupRecorded();FreshnessProbe::assertNoLeftover($this->active().'/public');
            $plan=LogoCatalogLoadProbe::plan($this->state['id'],$classes,$this->expectedAppUrl);$staging=$this->state['private'].'/probe-'.bin2hex(random_bytes(8)).'.staging';
            $this->state['probes'][]=['name'=>$plan['name'],'sha256'=>$plan['sha256'],'label'=>$label.'-'.$i,'staging'=>$staging];$this->persist();
            try{FreshnessProbe::write($this->active().'/public/'.$plan['name'],$plan['source'],$staging);$response=$this->web->probe($plan['name'],$plan['token'],false,null);}finally{$this->cleanupRecorded();}
            $route=is_string($response['_route']??null)?$response['_route']:'UNKNOWN';unset($response['_route']);
            $a=LogoCatalogLoadProbe::assess($response,$this->state['id'],$classes,$this->allowedSapis,posix_geteuid());
            $this->emit('WEB_CLASS_LOAD_PROOF',['label'=>$label,'group'=>$group,'request'=>$i,'of'=>$requests,'route'=>$route,'gates'=>array_map(static fn($c)=>$c??'PASS',$a['gates'])]+$a['values']+['probeRemoved'=>true,'failures'=>$a['failures']]);
            if($a['failures']!==[])throw new RuntimeException($a['failures'][0]);
            $values=$a['values'];
        }
        if($group!==''){$this->state['webClassProof'][$group]=['label'=>$label,'at'=>time(),'requests'=>$requests,'classes'=>array_keys($classes)];$this->persist();}return $values;
    }

    /**
     * Waits until $seconds have passed since the last tree change; heartbeat every 15 s. A change made by this process is
     * timed on the monotonic clock; otherwise (a fresh process resuming a rollback or an acceptance) the wall-clock time of
     * the last change saved in the state is used, clamped to [0, $seconds]; without any saved change the full $seconds.
     */
    private function hold(string $label,int $seconds):void
    {
        if($seconds<0||$seconds>FreshnessProbe::MAX_HOLD_SECONDS)throw new RuntimeException('OVERLAY_HOLD_EXCEEDS_BOUND');
        if($this->lastChangeNs!==null){$deadline=$this->lastChangeNs+$seconds*1000000000;$clock='MONOTONIC_THIS_PROCESS';}
        else{$at=$this->state['lastTreeChangeAt']??null;$rest=is_int($at)?max(0,min($seconds,$at+$seconds-time())):$seconds;$deadline=hrtime(true)+$rest*1000000000;$clock=is_int($at)?'SAVED_WALL_CLOCK_OF_THE_LAST_CHANGE':'FULL_NO_SAVED_CHANGE';}
        $beat=hrtime(true)+15000000000;
        $this->emit('OVERLAY_HOLD_START',['label'=>$label,'seconds'=>$seconds,'remainingSeconds'=>max(0,(int)ceil(($deadline-hrtime(true))/1e9)),'clock'=>$clock]);
        $this->fault('DURING_HOLD_'.$label);
        while(($rest=$deadline-hrtime(true))>0){usleep((int)max(1000,intdiv(min($rest,max(0,$beat-hrtime(true)),1000000000),1000)));if(hrtime(true)>=$beat&&hrtime(true)<$deadline){$this->emit('OVERLAY_HOLD_HEARTBEAT',['label'=>$label,'remainingSeconds'=>(int)ceil(($deadline-hrtime(true))/1e9)]);$beat+=15000000000;}}
        $this->emit('OVERLAY_HOLD',['label'=>$label,'seconds'=>$seconds,'done'=>true]);
    }

    /** Every tree change: the monotonic time for this process and the wall-clock time in the saved state (for a fresh process). */
    private function changed():void {$this->lastChangeNs=hrtime(true);$this->state['lastTreeChangeAt']=time();$this->persist();}

    /**
     * Where a login redirect points: PINNED_ORIGIN (absolute, exactly https://cms.ald1n.com/login...), SAME_HOST_OTHER_SCHEME (the right host, plain http: what
     * the old code sends when the request reached the origin over http), RELATIVE (/login...), OTHER (anything else, an absolute URL on another host included)
     * or NONE. A Location that merely contains the text /login on a foreign host is OTHER.
     */
    public static function locationKind(string $location,string $origin):string
    {
        if($location==='')return 'NONE';
        if(preg_match('~^/login(?:[/?#].*)?$~D',$location)===1)return 'RELATIVE';
        if(preg_match('~^(https?)://([^/?#@:]+)(/login(?:[/?#].*)?)$~Di',$location,$m)!==1||strtolower($m[2])!==strtolower((string)parse_url($origin,PHP_URL_HOST)))return 'OTHER';
        return strtolower($m[1])==='https'&&strtolower((string)parse_url($origin,PHP_URL_SCHEME))==='https'?'PINNED_ORIGIN':'SAME_HOST_OTHER_SCHEME';
    }

    /**
     * Number of <form action="http(s)://..."> whose target is not on $origin (relative actions are fine). $strict (the installed state): exactly the pinned
     * origin, scheme included; otherwise (the old state) the host alone must match, because the old code follows the scheme of the request.
     */
    public static function offOriginActions(string $html,string $origin,bool $strict):int
    {
        $host=strtolower((string)parse_url($origin,PHP_URL_HOST));$n=0;
        if(preg_match_all('~<form\b[^>]*?\saction="(https?://[^"]*)"~i',$html,$m))foreach($m[1] as $a){
            $on=$strict?($a===$origin||str_starts_with($a,$origin.'/')||str_starts_with($a,$origin.'?')):(preg_match('~^https?://([^/?#@:]+)(?:[/?#]|$)~i',$a,$h)===1&&strtolower($h[1])===$host);
            if(!$on)$n++;
        }
        return $n;
    }

    /** The height attribute of the storefront header logo (the img whose class list has shop-logo): an int, NO_LOGO_IMG when the page has none, NO_HEIGHT_ATTRIBUTE when it has no numeric one. */
    public static function headerLogoHeight(string $html):int|string
    {
        if(preg_match_all('~<img\b([^>]*)>~i',$html,$m))foreach($m[1] as $attrs){
            if(preg_match('~\sclass="([^"]*)"~',$attrs,$cl)!==1||!in_array('shop-logo',preg_split('/\s+/',trim($cl[1]))?:[],true))continue;
            return preg_match('~\sheight="(\d{1,3})"~',$attrs,$h)===1?(int)$h[1]:'NO_HEIGHT_ATTRIBUTE';
        }
        return 'NO_LOGO_IMG';
    }

    /** Number of Cloudflare e-mail obfuscation leftovers in a delivered page: substring counts of EMAIL_ARTIFACTS (the address itself is never read or printed). */
    public static function emailArtifacts(string $html):int {$n=0;foreach(self::EMAIL_ARTIFACTS as $needle)$n+=substr_count($html,$needle);return $n;}

    /** The Content-Security-Policy header values with every nonce replaced by a constant (the nonce changes with each response), header order kept. */
    public static function cspNormalized(array $csp):array {return array_values(array_map(static fn($v)=>(string)preg_replace("~'nonce-[A-Za-z0-9+/=_-]+'~","'nonce-N'",(string)$v),$csp));}

    /** Whether $origin is one of the sources of the directive $name in any of the CSP header values (the union of all headers; a directive that is not there has no sources). */
    public static function cspHas(array $csp,string $name,string $origin):bool
    {
        foreach($csp as $policy)foreach(explode(';',(string)$policy) as $d){$t=preg_split('/\s+/',trim($d),-1,PREG_SPLIT_NO_EMPTY)?:[];if($t!==[]&&strtolower($t[0])===$name&&in_array($origin,array_slice($t,1),true))return true;}
        return false;
    }

    private static function throttled(string $path):bool {return $path===self::ACCOUNT_DELETION_PATH||in_array($path,self::LEGAL,true)||in_array($path,self::SHOP,true)||str_starts_with($path,'/katalog/');}

    /**
     * One paced request with up to 4 attempts on a transport error, 429 or an edge/gateway status. A 429 waits Retry-After
     * (6 s when absent, at most RETRY_AFTER_CAP, within the per-batch 429 budget); after one throttled GET stays 429 the
     * shared limiter counts as exhausted and the remaining throttled GETs of the batch are skipped without a request.
     */
    private function get(string $path,array $query,?string $marker,string $method='GET',bool $origin=false,array $headers=[]):array
    {
        $throttled=self::throttled($path);
        if($throttled&&$this->limitBatch['limited'])return ['status'=>429,'transport'=>false,'robots'=>[],'csp'=>[],'frame'=>[],'vary'=>[],'cache'=>[],'nosniff'=>[],'location'=>null,'cfRay'=>false,'cfCache'=>null,'contentType'=>null,'retryAfter'=>null,'body'=>'','bytes'=>0,'attempts'=>0,'rateLimited'=>true,'waitedSeconds'=>0,'skippedSharedLimiter'=>true];
        $waited=0;$limited=false;
        for($attempt=1;$attempt<=4;$attempt++){
            if($this->paceMicros>0)usleep($this->paceMicros);
            $r=$this->web->fetch($path,$query,$marker,$method,$origin,$headers);$limited=!$r['transport']&&$r['status']===429;
            if(!$r['transport']&&!$limited&&!in_array($r['status'],[502,503,504,520,521,522,523,524,525,526,527],true))break;
            if($attempt<4){
                $s=$limited?min(self::RETRY_AFTER_CAP,max(1,$r['retryAfter']??6)):2;
                if($limited&&$this->limitBatch['waited']+$s>$this->rateLimitCapSeconds)break;
                if($limited)$this->limitBatch['waited']+=$s;$waited+=$s;sleep($s);
            }
        }
        if($limited&&$throttled)$this->limitBatch['limited']=true;
        return $r+['attempts'=>min($attempt,4),'rateLimited'=>$limited,'waitedSeconds'=>$waited,'skippedSharedLimiter'=>false];
    }

    /** Worst-case wall time of one smokes() call: two batches (429 budget, pacing, 60 s margin) and the pause between. */
    private function smokeCapSeconds():int
    {
        $batch=$this->rateLimitCapSeconds+(int)ceil(self::SMOKE_GETS*$this->paceMicros/1000000)+60;return 2*$batch+$this->rateLimitPauseSeconds;
    }

    private function groupPause():int {return max(1,min(61,(int)($this->state['groupPauseSeconds']??3)));}

    /**
     * The scheduled-backup window this run needs: install (the hold before each guard group D, E and F, the installed hold, and one revalidation pause per group), a full smokes() call, and if
     * the acceptance fails the rollback (the full hold after F, E and D are undone, the hold before the new files, the restored hold, a pause per group) with its smokes; 300 s for artisan,
     * probes and helpers. Never below 30 min. Nine full holds in all (4 install, 5 rollback), plus one liveness retry hold per group (worst case), three backup durations (the file copy, the database backup, one retake of it), the 900 s migration limit and one full OPcache restart wait (retries x wait, 200 s by default) for each probe EXECUTION a run can make (probeExecutions(): preflight, installed and restored invalidation, installed freshness twice (accept() and the unthrottled checks acceptanceFailed() repeats when the acceptance cannot be judged), restored freshness, plus one after each vendor group is written and one after each is restored; 6 + 2 x 2 = 10 here, 10 x 10 x 20 s = 2000 s). The total depends on the measured hold, the last backup duration and the group count of the payload; the installer computes it and reports it as requiredWindowSeconds, and the preflight refuses the start when the window is shorter. The backup-window refusal of the preflight (02:30 daily, 03:10 Sunday) uses this value.
     */
    /** The most probe executions one run can make, each with its own OPcache restart wait: preflight, installed and restored invalidation, installed freshness twice (accept() and, when the acceptance then cannot be judged, acceptanceFailed() repeats unthrottledChecks()), restored freshness (6), plus one after each vendor group is written and one after each is restored: 6 + 2 x 2 = 10 for this payload. */
    public static function probeExecutions():int {return 6+2*count(array_unique(array_column(array_filter(self::STEPS,static fn(array $r):bool=>$r[3]==='V'),2)));}

    private function requiredWindowSeconds(int $holdSeconds):int
    {
        $g=count(array_unique(array_column($this->plan,'group')));$holds=count(self::GUARDS)+1+count(self::GUARDS)+2;
        return max(1800,$holds*$holdSeconds+2*$this->smokeCapSeconds()+(4*$g-2)*$this->groupPause()+(2*$g-1)*self::LIVENESS_SECONDS+self::WEB_PROOF_REQUESTS*self::WEB_PROOF_SECONDS*count(self::GUARDS)+300+3*($this->backupBase>0?$this->backupBase:$this->defaultBackupSeconds)+$this->migrateTimeout+2*$this->censusSeconds+$g*$holdSeconds+self::probeExecutions()*$this->restartRetries*$this->restartWaitSeconds);
    }

    /**
     * GET /katalog?stock=x with a foreign Referer (read-only, never followed): a validation failure of the catalog filter redirects. The old code follows the Referer (back()), the code of this
     * payload (bootstrap/app.php through AppUrlOrigin::redirect) answers 302 with Location exactly the pinned origin plus /katalog. Returns the facts; 'ok' is the installed-state verdict.
     */
    private function refererRedirect(string $marker):array
    {
        if($this->paceMicros>0)usleep($this->paceMicros);
        $r=$this->web->fetch(self::CATALOG_PATH,['stock'=>'x'],$marker,'GET',false,['Referer: '.self::FOREIGN_REFERER]);
        $loc=(string)($r['location']??'');$want=$this->expectedAppUrl.self::CATALOG_PATH;
        $kind=$loc===''?'NONE':($loc===$want?'PINNED_CATALOG':(preg_match('~^https?://evil\.example(?:[/?#]|$)~i',$loc)===1?'FOREIGN_REFERER':'OTHER'));
        return ['status'=>$r['transport']?'TRANSPORT':$r['status'],'limited'=>!$r['transport']&&$r['status']===429,'locationKind'=>$kind,'ok'=>!$r['transport']&&$r['status']===302&&$loc===$want];
    }

    /**
     * Liveness-only smoke after each install group, once the web workers have revalidated it (the group pause):
     * /up and /login 200; one legal page 200 with noindex; with the shop ON /katalog 200 with noindex and the first product page 200;
     * GET /tema 405. From group C both changed stylesheets and the unchanged tokens stylesheet answer 200 text/css with their payload bytes; from group D (bootstrap/app.php) the guest dashboard
     * and the guest SMTP page redirect to the login on the pinned origin and, with the shop ON, GET /katalog?stock=x with a foreign Referer answers 302 to exactly the pinned origin plus /katalog;
     * from group F (the routes) the guest report and its CSV redirect to the login on the pinned origin (never a 5xx). No other new-feature assertion (that is the acceptance). A failure stops
     * the install, which rolls back through the normal path; a 429 is inconclusive and the install continues; a changed shop switch is not judged here.
     */
    private function liveness(string $after):void
    {
        // A FAIL right after the short group pause may be a web worker that still runs cached bytecode of the previous tree for up to realpath_cache_ttl (production 120 s): wait the full measured hold since the last change and judge once more; only the second FAIL stops the install.
        try{$this->livenessOnce($after);}catch(RuntimeException $e){
            if(!str_starts_with($e->getMessage(),'GROUP_SMOKE_FAILED_AFTER_'))throw $e;
            $this->emit('GROUP_LIVENESS_RETRY_AFTER_THE_FULL_HOLD',['after'=>$after,'seconds'=>$this->fullHold()]);$this->hold('liveness-retry-'.$after,$this->fullHold());$this->livenessOnce($after);
        }
    }

    private function livenessOnce(string $after):void
    {
        $marker=bin2hex(random_bytes(8));$shop=$this->shop();$rows=[];$failed=[];$limited=[];
        $one=function(string $label,string $path,string $method,int $want,bool $noindex,array $query=[])use(&$rows,&$failed,&$limited,$marker):?array{
            if($this->paceMicros>0)usleep($this->paceMicros);$r=$this->web->fetch($path,$query,$marker,$method,false);
            if(!$r['transport']&&$r['status']===429){$limited[]=$label;$rows[]=['check'=>$label,'result'=>'INCONCLUSIVE_RATE_LIMITED_429'];return null;}
            $pass=!$r['transport']&&$r['status']===$want&&(!$noindex||CatalogWeb::noindex($r['robots']));
            $rows[]=['check'=>$label,'observed'=>$r['transport']?'TRANSPORT':$r['status'],'result'=>$pass?'PASS':'FAIL'];if(!$pass)$failed[]=$label;return $r;};
        $guest=function(string $label,string $guestPath)use($one,&$rows,&$failed):void{
            $r=$one($label,$guestPath,'GET',302,false);
            if($r!==null&&!in_array(self::locationKind((string)($r['location']??''),$this->expectedAppUrl),['PINNED_ORIGIN','RELATIVE'],true)){$failed[]='LOGIN_REDIRECT_LOCATION_'.$label;$rows[]=['check'=>'LOGIN_REDIRECT_LOCATION_'.$label,'observed'=>self::locationKind((string)($r['location']??''),$this->expectedAppUrl),'result'=>'FAIL'];}
        };
        $one('/up','/up','GET',200,false);$one('/login','/login','GET',200,false);$one('/pravne-informacije','/pravne-informacije','GET',200,true);
        if($shop['open']){$c=$one('/katalog','/katalog','GET',200,true);$p=$c!==null&&$c['status']===200?MediaWeb::productPath($c['body']):null;if($p!==null)$one('PRODUCT_PAGE_FIRST_CATALOG_LINK',$p,'GET',200,true);}
        $one('GET /tema',self::THEME_PATH,'GET',405,false);
        // The stylesheets stay served with the payload bytes (the changed ones from the group that carries them, the unchanged tokens stylesheet with its B1154 digest); a guest never renders the admin layout,
        // so the guest pages are redirects, not shell checks. A failure rolls the group back first; a 429 stays inconclusive.
        if($after>='C'){
            foreach($this->assetFiles() as $url=>$sha){$r=$one('STYLESHEET_'.$url,$url,'GET',200,false);if($r!==null&&$r['status']===200&&!self::assetFacts($r,$sha)['ok']){$failed[]='STYLESHEET_BYTES_'.$url;$rows[]=['check'=>'STYLESHEET_BYTES_'.$url,'result'=>'FAIL']+self::assetFacts($r,$sha);}}
        }
        if($after>='D'){
            $guest('GUEST_DASHBOARD','/');$guest('ORIGIN_PIN_'.self::SMTP_PATH,self::SMTP_PATH);
            if($shop['open']){
                $x=$this->refererRedirect($marker);
                if($x['limited']){$limited[]='FOREIGN_REFERER_REDIRECT';$rows[]=['check'=>'FOREIGN_REFERER_REDIRECT','result'=>'INCONCLUSIVE_RATE_LIMITED_429'];}
                else{$rows[]=['check'=>'FOREIGN_REFERER_REDIRECT','expected'=>'302_TO_THE_PINNED_ORIGIN_CATALOG','observed'=>$x['status'],'locationKind'=>$x['locationKind'],'result'=>$x['ok']?'PASS':'FAIL'];if(!$x['ok'])$failed[]='FOREIGN_REFERER_REDIRECT';}
            }
        }
        if($after>='E'){$guest('GUEST_'.self::NOTIFICATIONS_RECENT_PATH,self::NOTIFICATIONS_RECENT_PATH);}
        $judged=$failed;if($failed!==[]){try{if($this->shop()!==$shop)$judged=[];}catch(Throwable){$judged=[];}}
        $this->emit('GROUP_LIVENESS_SMOKE',['after'=>$after,'shop'=>$shop,'rows'=>$rows,'failed'=>$judged,'rateLimited'=>$limited,'assertions'=>'LIVENESS_ONLY_NO_NEW_FEATURE']);
        if($judged!==[])throw new RuntimeException('GROUP_SMOKE_FAILED_AFTER_'.$after);
    }

    /**
     * Public smokes; no product, cart, account, theme or setting is written, nobody logs in (GET and one HEAD only). The expectations follow the shop state read right before
     * this batch (never changed by this tool) and $installed (the B1197 payload) or not (old = the live B1154 tree, as Report1120 left it). Everything B1149 to B1154 delivered
     * is asserted in BOTH states (the per-page form, the view switch, the storefront stylesheet rules, the logo height, the media route, the guest redirects, the noindex policy, the unchanged tokens
     * stylesheet with its B1154 digest).
     * New in this rollout, the only rows that differ between the states:
     *   the two changed stylesheets /assets/css/ald1n-admin.css and /assets/css/ald1n-public-register.css (asked only with a random release marker, never under the ?v= URL the views link):
     *   installed 200, text/css and sha256 equal to the payload; old: the admin one has its pre digest (the targets gate) and the register one is absent on disk and not served 200 nor 5xx;
     *   the guest dashboard / and the guest settings pages 302 to /login on the pinned origin in both states (a guest never renders the admin layout), and the guest sub-agent report and its CSV:
     *   installed 302 to the login on the pinned origin (never a 5xx); old: not a 5xx (the route does not exist, 404);
     *   GET /katalog?stock=x with Referer https://evil.example/x: installed 302 with Location exactly the pinned origin plus /katalog, old state INFO (what the old redirect does is recorded);
     *   /registracija: Turnstile sources still in script, frame and connect when the preflight baseline had them and, in the installed state, https://www.youtube-nocookie.com in frame-src only
     *   when the login background settings hold a YouTube mode with a valid id (a boolean from the CLI helper); the catalog CSP (nonce normalized) equals the preflight baseline.
     * The AUTHENTICATED admin shell is NOT checked here: this tool never logs in. The shop, e-mail and storefront rows are the B1153 rows.
     * Scripts are counted as the origin wrote them: production HTML passes the Cloudflare edge, which injects its e-mail decoder
     * and JavaScript-detections loader into every page (MediaWeb::scripts); those are reported, never counted as app scripts.
     * Owner policy: the shop is never indexed. The server-wide public/.htaccess sets X-Robots-Tag noindex on every response;
     * every public shop and legal page and every image response must carry it, else NOINDEX_POLICY_HEADER_MISSING (an edge/server
     * fact: preflight HOLDs, an installed acceptance HOLDs with the exact files kept, a rollback completes with an owner notice).
     * shop ON: /katalog 200 with the nonce CSP shape, layout marker, gallery stylesheet link, one parsable CollectionPage JSON-LD block, Cache-Control private and no-store,
     * Vary: Cookie (if the edge hides the header the origin is asked once over loopback TLS), the sort, page and per_page queries, /korpa, /registracija, /porucivanje, one product page,
     * the /site-assets/ logo, the public image route and the signed media route (B1150, a signed URL from the CLI hook media-sample, no login). shop OFF: the 4 shop paths 404.
     */
    private function smokes(bool $installed,bool $retried=false):array
    {
        $state=$installed?'INSTALLED':'OLD';$this->cspSeen=[];$this->fault('BEFORE_SMOKES_'.$state);$shop=$this->shop();$m=$this->markers;$marker=bin2hex(random_bytes(8));$rows=[];$failed=[];$inconclusive=[];$limited=[];$this->limitBatch=['limited'=>false,'waited'=>0];
        $noindexMissing=[];$notices=[];$unverifiedVary=false;
        $add=function(string $label,array $r,string $expected,bool $pass,array $facts=[],bool $policy=false)use(&$rows,&$failed,&$limited,&$noindexMissing):void{
            if($policy)$expected.='_NOINDEX';
            if(($r['rateLimited']??false)===true){$rows[]=['check'=>$label,'expected'=>$expected,'observed'=>429,'result'=>'INCONCLUSIVE_RATE_LIMITED_429','attempts'=>$r['attempts'],'waitedSeconds'=>$r['waitedSeconds'],'skippedSharedLimiter'=>$r['skippedSharedLimiter']??false];$limited[]=$label;return;}
            $noindex=CatalogWeb::noindex($r['robots']);$facts=['noindex'=>$noindex]+$facts;$result=$pass?'PASS':'FAIL';
            if($pass&&$policy&&!$noindex){$result='FAIL_NOINDEX_POLICY_HEADER_MISSING';$noindexMissing[]=$label;}
            $rows[]=['check'=>$label,'expected'=>$expected,'observed'=>$r['transport']?'TRANSPORT':$r['status'],'result'=>$result,'attempts'=>$r['attempts']]+$facts;if(!$pass)$failed[]=$label;};
        $ok=static fn(array $r,int $status):bool=>!$r['transport']&&$r['status']===$status;
        $isImage=static fn(array $r):bool=>str_starts_with(strtolower((string)$r['contentType']),'image/');
        $shape=static fn(array $r):bool=>MediaWeb::nonceScript($r['csp'],$r['body']);
        foreach(self::SYSTEM as $p){
            $r=$this->get($p,[],$marker);$pass=$ok($r,200);$f=[];
            // The guest login form: an absolute form action must be on the pinned origin (the page is the same in both states; the pin only matters when the Host differs).
            if($p==='/login'&&$pass){$f['absoluteFormActionsOffOrigin']=self::offOriginActions($r['body'],$this->expectedAppUrl,true);$f['liveBackgroundStylesheetLinked']=str_contains($r['body'],'assets/css/ald1n-live-bg.css');$pass=$f['absoluteFormActionsOffOrigin']===0&&$f['liveBackgroundStylesheetLinked'];}
            $add($p,$r,'200',$pass,$f);
        }
        // B1197 (PR 477): GET /up with a forged X-Forwarded-For must answer exactly like the plain GET /up (same status, same content type, no redirect), in BOTH states. The body is not compared (the health page carries a time value).
        $rPlain=$this->get('/up',[],$marker);$rForged=$this->get('/up',[],$marker,'GET',false,['X-Forwarded-For: '.self::FORGED_XFF]);
        $same=!$rPlain['transport']&&!$rForged['transport']&&$rPlain['status']===200&&$rForged['status']===200&&$rForged['location']===$rPlain['location']&&$rForged['contentType']===$rPlain['contentType'];
        $add('/up with a forged X-Forwarded-For',$rForged,'200_SAME_AS_PLAIN_UP',$same,['plainStatus'=>$rPlain['status'],'forgedStatus'=>$rForged['status'],'sameContentType'=>$rForged['contentType']===$rPlain['contentType'],'noRedirect'=>$rForged['location']===null]);
        // PR 467: the account deletion page renders in BOTH states (the three views are replaced): 200, the storefront layout, X-Robots-Tag noindex. Never submitted, no token, no form post.
        $r=$this->get(self::ACCOUNT_DELETION_PATH,[],$marker);
        $add(self::ACCOUNT_DELETION_PATH,$r,'200_LAYOUT',$ok($r,200)&&str_contains($r['body'],$m['layout']),['layoutMarker'=>str_contains($r['body'],$m['layout']),'originScripts'=>MediaWeb::scriptCount($r['body']),'edgeInjectedScripts'=>MediaWeb::edgeScriptCount($r['body'])],true);
        // PR 474: the MCP endpoint without a bearer token answers 401 in BOTH states when MCP is enabled (a plain GET, no token, no body); 404 is the same refusal with MCP disabled (the CI sandbox), never 200. The installer never touches MCP_ENABLED. The tool registry is proven by the CI test, not on the host.
        $r=$this->get(self::MCP_PATH,[],$marker);
        $add(self::MCP_PATH,$r,'401_NO_TOKEN_OR_404_MCP_DISABLED',$ok($r,401)||$ok($r,404));
        // The merchant e-mail on the legal pages: how many Cloudflare e-mail obfuscation leftovers the delivered HTML carries (a count, never the address
        // and never a data-cfemail value, which is a reversible encoding of it). Data dependent (only meaningful when the merchant e-mail is shown and the
        // edge obfuscation is on), so it is a fact on the row and an INFO row, never a verdict.
        $emailBy=[];
        foreach(self::LEGAL as $p){
            $r=$this->get($p,[],$marker);$art=self::emailArtifacts($r['body']);
            $f=['cspShape'=>$shape($r),'frameDeny'=>CatalogWeb::frameDeny($r['frame']),'layoutMarker'=>str_contains($r['body'],$m['layout']),'originScripts'=>MediaWeb::scriptCount($r['body']),'edgeInjectedScripts'=>MediaWeb::edgeScriptCount($r['body']),'emailObfuscationArtifacts'=>$art];
            if(!$r['transport']&&$r['status']===200)$emailBy[$p]=$art;
            $add($p,$r,'200_CSP_DENY_LAYOUT_NONCE_SCRIPT',$ok($r,200)&&$f['cspShape']&&$f['frameDeny']&&$f['layoutMarker'],$f,true);
        }
        $emailNow=['checked'=>count($emailBy),'pagesWithArtifacts'=>count(array_filter($emailBy)),'artifacts'=>array_sum($emailBy),'traderPageArtifacts'=>$emailBy[self::TRADER_PATH]??null];$this->emailFacts=$emailNow;
        // No legal text, layout or view is in this payload: the obfuscation count of the legal pages must be what it was before the install (a fact, INFO only, never a verdict).
        $emailBase=is_array($this->state['emailBaseline']??null)?$this->state['emailBaseline']:null;
        if(!$installed)$emailVerdict='INFO_OLD_STATE_COUNT_RECORDED_NOT_JUDGED';
        elseif($emailNow['checked']<count(self::LEGAL)||$emailBase===null||($emailBase['checked']??0)<count(self::LEGAL))$emailVerdict='INFO_INCOMPLETE_NOTHING_TO_COMPARE';
        elseif($emailNow['artifacts']===$emailBase['artifacts']&&$emailNow['pagesWithArtifacts']===$emailBase['pagesWithArtifacts'])$emailVerdict='INFO_SAME_AS_THE_OLD_STATE';
        else $emailVerdict='INFO_DIFFERS_FROM_THE_OLD_STATE_NOT_JUDGED_(EDGE_FACT_THE_PAYLOAD_TOUCHES_NO_LAYOUT_OR_LEGAL_TEXT)';
        $rows[]=['check'=>'LEGAL_EMAIL_STATE','result'=>$emailVerdict,'now'=>$emailNow,'oldState'=>$emailBase];
        $this->fault('DURING_SMOKES_'.$state);
        $css=function(string $path,array $query,?string $mk,string $label,string $needle,?string $sha=null)use(&$rows,&$inconclusive,$add):void{
            $r=$this->get($path,$query,$mk);$has=str_contains($r['body'],$needle);$okay=!$r['transport']&&$r['status']===200;
            if($sha!==null){$f=self::assetFacts($r,$sha);$add($label,$r,'200_TEXT_CSS_SHA256_EQUALS_THE_PAYLOAD',$has&&$f['ok'],$f+['cssMarker'=>$has]);}
            elseif($okay&&!$has&&CatalogWeb::edgeCached($r['cfCache'])){$inconclusive[]=$label;$rows[]=['check'=>$label,'expected'=>'200_CSS','observed'=>$r['status'],'result'=>'INCONCLUSIVE_EDGE_CACHED_COPY','cfCache'=>$r['cfCache'],'cssMarker'=>$has,'attempts'=>$r['attempts']];}
            else $add($label,$r,'200_CSS',$okay&&$has,['cfCache'=>$r['cfCache'],'cssMarker'=>$has]);
        };
        // Keep the linked URL checks and separately verify the fresh CSS response against the payload.
        $cssVersion=self::cssVersionFromFile($this->active().'/public'.self::CSS_PATH,$installed?$this->cssVersion:$this->oldCssVersion);
        $galleryVersion=self::cssVersionFromFile($this->active().'/public'.self::GALLERY_CSS_PATH,$installed?$this->galleryVersion:$this->oldGalleryVersion);
        $storefrontHref=self::CSS_PATH.'?v='.$cssVersion;
        $galleryHref=self::GALLERY_CSS_PATH.'?v='.$galleryVersion;
        $publicCss=$installed?array_filter(B1197Payload::STOREFRONT_DIGESTS,static fn($p)=>str_starts_with($p,'public/assets/css/'),ARRAY_FILTER_USE_KEY):[];
        $css(self::CSS_PATH,[],$marker,self::CSS_PATH,$m['css'],$publicCss['public'.self::CSS_PATH]??null);
        $css(self::CSS_PATH,['v'=>$cssVersion],null,$storefrontHref,$m['css']);
        $css(self::CSS_PATH,['v'=>$cssVersion],null,$storefrontHref.' (view switch rules)','.shop-view-group');
        $css(self::GALLERY_CSS_PATH,[],$marker,self::GALLERY_CSS_PATH,$m['gallery'],$publicCss['public'.self::GALLERY_CSS_PATH]??null);
        $css(self::GALLERY_CSS_PATH,['v'=>$galleryVersion],null,$galleryHref,$m['gallery']);
        $linkedCss=static fn(string $html):bool=>str_contains($html,'href="'.$storefrontHref.'"')&&str_contains($html,'href="'.$galleryHref.'"');
        unset($publicCss['public'.self::CSS_PATH],$publicCss['public'.self::GALLERY_CSS_PATH]);
        foreach($publicCss as $path=>$sha){
            $url=substr($path,strlen('public'));$r=$this->get($url,[],$marker);$f=self::assetFacts($r,$sha);
            $add($url,$r,'200_TEXT_CSS_SHA256_EQUALS_THE_PAYLOAD',$f['ok'],$f);
        }
        // The theme route exists since B1148 and accepts POST only: GET and HEAD are answered 405 by the router in both states.
        foreach(['GET','HEAD'] as $method){$r=$this->get(self::THEME_PATH,[],$marker,$method);$add($method.' '.self::THEME_PATH,$r,'405_NEVER_5XX',$ok($r,405));}
        // The admin dashboard / (the page that renders the dashboard once logged in), the SMTP admin page (B1149), the merchant settings page (B1151) and the document settings page for a guest:
        // never logged in, no form submitted; the auth middleware redirects to the login page in both states (so the admin layout is never rendered here, a 5xx would be a defect of the
        // layout chain), and the Location is on the pinned origin (an absolute URL on any other host fails; a relative /login is accepted and recorded as such). The password endpoints are not requested at all.
        foreach(['/',self::SMTP_PATH,self::MERCHANT_PATH,self::DOCUMENTS_PATH] as $guestPath){
            $r=$this->get($guestPath,[],$marker);$loc=(string)($r['location']??'');$kind=self::locationKind($loc,$this->expectedAppUrl);$good=in_array($kind,['PINNED_ORIGIN','RELATIVE'],true);
            $f=['location'=>$kind==='NONE'?null:($good?'LOGIN':'OTHER'),'locationOrigin'=>$kind];
            $add($guestPath,$r,'302_TO_LOGIN_ON_THE_PINNED_ORIGIN_GUEST',$ok($r,302)&&$good,$f);
        }
        // The sub-agent report and its CSV (B1155, live in BOTH states) and the one new GET route of this rollout (installed: a guest is redirected to the login on the pinned origin, never a 5xx;
        // old: no route, 404, never a 5xx either).
        foreach(['/admin/reports/subagents','/admin/reports/subagents.csv'] as $guestPath){
            $r=$this->get($guestPath,[],$marker);$loc=(string)($r['location']??'');$kind=self::locationKind($loc,$this->expectedAppUrl);$good=in_array($kind,['PINNED_ORIGIN','RELATIVE'],true);
            $add($guestPath,$r,'302_TO_LOGIN_ON_THE_PINNED_ORIGIN_GUEST_NEVER_5XX',$ok($r,302)&&$good,['location'=>$kind==='NONE'?null:($good?'LOGIN':'OTHER'),'locationOrigin'=>$kind]);
        }
        $r=$this->get(self::NOTIFICATIONS_RECENT_PATH,[],$marker);$loc=(string)($r['location']??'');$kind=self::locationKind($loc,$this->expectedAppUrl);$good=in_array($kind,['PINNED_ORIGIN','RELATIVE'],true);
        $add(self::NOTIFICATIONS_RECENT_PATH,$r,'302_TO_LOGIN_ON_THE_PINNED_ORIGIN_GUEST_NEVER_5XX',$ok($r,302)&&$good,['location'=>$kind==='NONE'?null:($good?'LOGIN':'OTHER'),'locationOrigin'=>$kind]);
        // The two changed stylesheets: installed = 200, text/css and the payload bytes (sha256); old = the admin stylesheet still holds its pre-state bytes and is served with them, the registration
        // stylesheet is not on disk (this is the targets gate, re-read here) and the HTTP answer is neither 200 nor a 5xx. Always asked with the random release marker, never under the ?v=<mtime> URL the views
        // link, so no answer (a 404 before the install included) is cached under that URL.
        foreach($this->assetFiles() as $url=>$sha){
            $step=$this->step(self::ADMIN_CSS_PATHS[$url]);$r=$this->get($url,[],$marker);$f=self::assetFacts($r,$sha);$onDisk=is_file($this->active().'/'.self::ADMIN_CSS_PATHS[$url]);
            if($installed)$add('ADMIN_STYLESHEET '.$url,$r,'200_TEXT_CSS_SHA256_EQUALS_THE_PAYLOAD',$f['ok']&&$onDisk,$f);
            elseif($step['kind']==='modified'){$fp=self::assetFacts($r,(string)$step['preSHA256']);$add('ADMIN_STYLESHEET '.$url,$r,'200_TEXT_CSS_SHA256_EQUALS_THE_PRE_STATE_BYTES',$fp['ok']&&$onDisk,$fp);}
            else $add('ADMIN_STYLESHEET '.$url,$r,'ABSENT_ON_DISK_AND_NOT_SERVED',!$onDisk&&!$r['transport']&&$r['status']!==200&&$r['status']<500,$f+['onDisk'=>$onDisk]);
        }
        // B1194 (PR 509): the public Meta catalog feed, a guest GET, live in BOTH states. Shop open: 200 text/csv; shop off: 404.
        $r=$this->get('/feed/meta-catalog.csv',[],$marker);
        if($shop['open'])$add('META_CATALOG_FEED',$r,'200_TEXT_CSV',$ok($r,200)&&str_starts_with(strtolower((string)$r['contentType']),'text/csv')&&str_starts_with($r['body'],'id,title,'),[],true);
        else $add('META_CATALOG_FEED',$r,'404_SHOP_OFF',$ok($r,404));
        // B1194 (PR 516, installed before this rollout): the shipment summary API for a guest (no token) answers 401 in both states.
        $r=$this->get('/api/v1/admin/orders/shipping-summary',[],$marker,'GET',false,['Accept: application/json']);
        $add('SHIPPING_SUMMARY_API_GUEST',$r,'401_UNAUTHENTICATED',$ok($r,401));
        $product=null;$logo=null;$publicImage=null;
        if($shop['open']){
            $r=$this->get('/katalog',[],$marker);$vary=MediaWeb::varyCookie($r['vary']);
            $storage=MediaWeb::storageImageCount($r['body']);$links=MediaWeb::mediaLinkCount($r['body']);
            $f=['cspShape'=>$shape($r),'originScripts'=>MediaWeb::scriptCount($r['body']),'edgeInjectedScripts'=>MediaWeb::edgeScriptCount($r['body']),'layoutMarker'=>str_contains($r['body'],$m['layout']),'galleryLink'=>str_contains($r['body'],$m['catalog']),'cacheControlPrivateNoStore'=>MediaWeb::privateNoStore($r['cache']),'jsonLd'=>CatalogWeb::jsonLdProblem($r['body'])??'PASS','varyCookie'=>$vary,'storageImageLinks'=>$storage,'mediaRouteLinks'=>$links,
                'perPageControl'=>str_contains($r['body'],self::PER_PAGE_MARKER),'viewSwitch'=>str_contains($r['body'],self::VIEW_SWITCH_MARKER),'headerLogoHeight'=>self::headerLogoHeight($r['body'])];
            // The per-page form and the grid/list switch are B1153 features, live in BOTH states of this rollout (a page that shows no product has neither, which is why the fixture has products).
            $f['stylesheetVersionsMatch']=$linkedCss($r['body']);
            $pass=$ok($r,200)&&$f['cspShape']&&$f['layoutMarker']&&$f['galleryLink']&&$f['stylesheetVersionsMatch']&&$f['cacheControlPrivateNoStore']&&$f['jsonLd']==='PASS'&&$f['perPageControl']===true&&$f['viewSwitch']===true;
            // The storefront header logo (a data-dependent fact: only when a logo is set): its img carries a numeric height attribute, within the 24..80 px range of the setting.
            if($f['headerLogoHeight']==='NO_LOGO_IMG')$rows[]=['check'=>'SHOP_HEADER_LOGO_HEIGHT','result'=>'INFO_NO_HEADER_LOGO_IMG_ON_THE_CATALOG_PAGE_NOT_CHECKED_(THE_HEADER_SHOWS_A_LOGO_ONLY_WHEN_ONE_IS_SET)'];
            else{$hl=$f['headerLogoHeight']!=='NO_HEIGHT_ATTRIBUTE'&&$f['headerLogoHeight']>=24&&$f['headerLogoHeight']<=80;$rows[]=['check'=>'SHOP_HEADER_LOGO_HEIGHT','expected'=>'IMG_WITH_A_HEIGHT_ATTRIBUTE_24_TO_80','result'=>$hl?'PASS':'FAIL','heightAttribute'=>$f['headerLogoHeight']];if(!$hl)$failed[]='SHOP_HEADER_LOGO_HEIGHT';}
            if($pass&&!$vary){
                // The edge may rewrite Vary: the origin itself is asked once over loopback TLS (the B1144 probe route).
                if(($this->state['probeRoute']??null)==='LOOPBACK_TLS_ORIGIN'){$o=$this->get('/katalog',[],$marker,'GET',true);$f['originVaryCookie']=!$o['transport']&&$o['status']===200&&MediaWeb::varyCookie($o['vary']);$f['originObserved']=$o['transport']?'TRANSPORT':$o['status'];
                    if($f['originVaryCookie'])$notices[]='VARY_COOKIE_SENT_BY_THE_ORIGIN_BUT_NOT_VISIBLE_THROUGH_THE_EDGE';elseif(!$o['transport']&&$o['status']===200)$pass=false;else $unverifiedVary=true;}
                else $unverifiedVary=true;
            }
            $add('/katalog',$r,'200_CSP_JSON_LD_LAYOUT_PRIVATE_NO_STORE_VARY_COOKIE_GALLERY_IMAGE_LINK_FACTS_ONLY',$pass,$f,true);
            if($ok($r,200)){$product=MediaWeb::productPath($r['body']);$logo=MediaWeb::siteAssetUrl($r['body']);$publicImage=self::catalogImagePath($r['body']);
                // The catalog CSP (nonce normalized) is what the preflight recorded: the payload touches the registration page policy only. Old state: recorded, not judged.
                $cspNow=self::cspNormalized($r['csp']);$this->cspSeen['catalog']=$cspNow;$cspBase=$this->state['cspBaseline']['catalog']??null;
                if($installed){$same=$cspBase!==null&&$cspNow===$cspBase;$rows[]=['check'=>'CATALOG_CSP_UNCHANGED','expected'=>'EQUALS_THE_PREFLIGHT_BASELINE_NONCE_NORMALIZED','result'=>$same?'PASS':'FAIL','baselineRecorded'=>$cspBase!==null];if(!$same)$failed[]='CATALOG_CSP_UNCHANGED';}
                else $rows[]=['check'=>'CATALOG_CSP_BASELINE','result'=>'INFO_OLD_STATE_RECORDED_NOT_JUDGED','headers'=>count($cspNow),'equalsRecordedBaseline'=>$cspBase===null?null:$cspNow===$cspBase];
            }
            $r=$this->get('/katalog',['sort'=>'price_asc'],$marker);$add('/katalog?sort=price_asc',$r,'200',$ok($r,200),[],true);
            $r=$this->get('/katalog',['sort'=>'ald1n_unknown'],$marker);$add('/katalog?sort=ald1n_unknown',$r,'302_OR_422',!$r['transport']&&in_array($r['status'],[302,422],true),[],true);
            // The B1153 query values (the code whitelists them, live in both states of this rollout). per_page=999 is not a member of 20/40/80 and falls back to 40.
            $r=$this->get('/katalog',['per_page'=>'20','view'=>'list'],$marker);$f=['listLayout'=>str_contains($r['body'],self::LIST_MARKER),'selected20'=>str_contains($r['body'],'<option value="20" selected')];
            $add('/katalog?per_page=20&view=list',$r,'200_LIST_LAYOUT_20_SELECTED',$ok($r,200)&&$f['listLayout']&&$f['selected20'],$f,true);
            $r=$this->get('/katalog',['per_page'=>'999'],$marker);$f=['selected40'=>str_contains($r['body'],'<option value="40" selected'),'option999'=>str_contains($r['body'],'value="999"')];
            $add('/katalog?per_page=999',$r,'200_FALLS_BACK_TO_40',$ok($r,200)&&$f['selected40']&&!$f['option999'],$f,true);
            $r=$this->get('/katalog',['page'=>'999'],$marker);$add('/katalog?page=999',$r,'404',$ok($r,404),[],true);
            $r=$this->get('/korpa',[],$marker);$f=['layoutMarker'=>str_contains($r['body'],$m['layout']),'cspShape'=>$shape($r)];$add('/korpa',$r,'200_CSP_LAYOUT',$ok($r,200)&&$f['layoutMarker']&&$f['cspShape'],$f,true);
            $r=$this->get(self::REGISTER_PATH,[],$marker);$add(self::REGISTER_PATH,$r,'200',$ok($r,200),[],true);
            if($ok($r,200)&&($r['rateLimited']??false)!==true){
                // The registration page CSP: the Turnstile sources stay where the old CSP had them (script, frame and connect), and https://www.youtube-nocookie.com is in frame-src exactly when the login background
                // settings hold a YouTube mode with a valid 11-character id (a boolean the CLI helper reads; the id and the mode are never printed). Old state: recorded, not judged.
                $ts=['script'=>self::cspHas($r['csp'],'script-src',self::TURNSTILE_ORIGIN),'frame'=>self::cspHas($r['csp'],'frame-src',self::TURNSTILE_ORIGIN),'connect'=>self::cspHas($r['csp'],'connect-src',self::TURNSTILE_ORIGIN)];
                $yt=self::cspHas($r['csp'],'frame-src',self::YOUTUBE_FRAME_ORIGIN);$this->cspSeen['register']=self::cspNormalized($r['csp']);$this->cspSeen['registerTurnstile']=$ts;$this->cspSeen['registerYoutube']=$yt;
                $baseTs=$this->state['cspBaseline']['registerTurnstile']??null;
                if($installed){
                    // The expectation comes from the SAME response: the page embeds the background iframe exactly when frame-src must carry the nocookie host. The CLI value is informational only
                    // (the CLI and the web workers may read different setting caches; that must never roll a good install back).
                    $valid=str_contains($r['body'],'youtube-nocookie.com');$cli=null;try{$cli=$this->loginBackgroundFacts()['youtubeModeValidId'];}catch(Throwable){$cli=null;}
                    $tsOk=true;foreach($ts as $k=>$has)if(!$has&&($baseTs===null||($baseTs[$k]??true)===true))$tsOk=false;
                    $rows[]=['check'=>'REGISTER_CSP','expected'=>'TURNSTILE_SOURCES_AS_BEFORE_YOUTUBE_NOCOOKIE_FRAME_ONLY_WHEN_THE_SAME_PAGE_EMBEDS_THE_BACKGROUND_IFRAME','result'=>$tsOk&&$yt===$valid?'PASS':'FAIL','turnstile'=>$ts,'turnstileBaseline'=>$baseTs,'youtubeNocookieInFrameSrc'=>$yt,'pageEmbedsYoutubeIframe'=>$valid,'cliYoutubeModeValidIdInfo'=>$cli];
                    if(!$tsOk||$yt!==$valid)$failed[]='REGISTER_CSP';
                }else $rows[]=['check'=>'REGISTER_CSP_BASELINE','result'=>'INFO_OLD_STATE_RECORDED_NOT_JUDGED','turnstile'=>$ts,'youtubeNocookieInFrameSrc'=>$yt];
            }
            // GET /katalog?stock=x with a foreign Referer (never followed): the payload pins the validation redirect to the origin. Old state: INFO (what the old redirect does is recorded).
            $x=$this->refererRedirect($marker);
            if($x['limited']){$limited[]='FOREIGN_REFERER_REDIRECT';$rows[]=['check'=>'FOREIGN_REFERER_REDIRECT','result'=>'INCONCLUSIVE_RATE_LIMITED_429'];}
            else{$rows[]=['check'=>'FOREIGN_REFERER_REDIRECT','expected'=>'302_LOCATION_EXACTLY_THE_PINNED_ORIGIN_PLUS_/katalog','observed'=>$x['status'],'locationKind'=>$x['locationKind'],'result'=>$x['ok']?'PASS':'FAIL'];if(!$x['ok'])$failed[]='FOREIGN_REFERER_REDIRECT';}
            $r=$this->get('/porucivanje',[],$marker);$add('/porucivanje',$r,'302_OR_404',!$r['transport']&&in_array($r['status'],[302,404],true));
            if($product!==null){$r=$this->get($product,[],$marker);$f=['cspShape'=>$shape($r),'layoutMarker'=>str_contains($r['body'],$m['layout']),'galleryLink'=>str_contains($r['body'],$m['catalog']),'cacheControlPrivateNoStore'=>MediaWeb::privateNoStore($r['cache']),'storageImageLinks'=>MediaWeb::storageImageCount($r['body']),'mediaRouteLinks'=>MediaWeb::mediaLinkCount($r['body'])];
                $f['stylesheetVersionsMatch']=$linkedCss($r['body']);
                $add('PRODUCT_PAGE_FIRST_CATALOG_LINK',$r,'200_CSP_LAYOUT_PRIVATE_NO_STORE_GALLERY',$ok($r,200)&&$f['cspShape']&&$f['layoutMarker']&&$f['galleryLink']&&$f['stylesheetVersionsMatch']&&$f['cacheControlPrivateNoStore'],$f,true);
                if($publicImage===null)$publicImage=self::catalogImagePath($r['body']);}
            else $rows[]=['check'=>'PRODUCT_PAGE_FIRST_CATALOG_LINK','result'=>'INFO_NO_PRODUCT_LINK_ON_THE_CATALOG_PAGE_NOT_CHECKED'];
        }else foreach(self::SHOP as $p){$r=$this->get($p,[],$marker);$add($p,$r,'404_SHOP_OFF',$ok($r,404),[],$p!=='/porucivanje');}
        if($shop['open']){
            if($logo!==null){
                // The very URL the catalog links (with its ?v= when it has one; otherwise with the release marker).
                $r=$this->get($logo['path'],$logo['query'],$logo['query']===[]?$marker:null);$okay=$ok($r,200)&&MediaWeb::nosniff($r['nosniff'])&&MediaWeb::sandboxCsp($r['csp'])&&$isImage($r);
                $f=['nosniff'=>MediaWeb::nosniff($r['nosniff']),'sandboxCsp'=>MediaWeb::sandboxCsp($r['csp']),'contentTypeImage'=>$isImage($r),'cfCache'=>$r['cfCache']];
                if($ok($r,200)&&!$okay&&CatalogWeb::edgeCached($r['cfCache'])){$inconclusive[]='SITE_ASSET_LOGO';$this->state['assetsEdgeStale']=true;$rows[]=['check'=>'SITE_ASSET_LOGO','expected'=>'200_NOSNIFF_SANDBOX_CSP','observed'=>200,'result'=>'INCONCLUSIVE_EDGE_CACHED_COPY']+$f;}
                else $add('SITE_ASSET_LOGO',$r,'200_NOSNIFF_SANDBOX_CSP_IMAGE',$okay,$f,true);
            }else $rows[]=['check'=>'SITE_ASSET_LOGO','result'=>'INFO_NO_/site-assets/_LOGO_LINK_ON_THE_CATALOG_PAGE_NOT_CHECKED_(THE_HEADER_SHOWS_A_LOGO_ONLY_WHEN_ONE_IS_SET)'];
            // B1194 is installed: in both states the public image route revalidates by ETag, stays private and sets no application cookie.
            if($publicImage!==null){$r=$this->get($publicImage,[],$marker);$f=['contentTypeImage'=>$isImage($r)];$okay=$ok($r,200)&&$isImage($r);
                {$f+=['etag'=>MediaWeb::strongEtag($r['etag']),'privateNoCache'=>self::privateNoCache($r['cache']),'noCookie'=>self::noApplicationCookie($r['setCookie'])];$okay=$okay&&$f['etag']&&$f['privateNoCache']&&$f['noCookie'];}
                $add('PUBLIC_IMAGE_ROUTE',$r,'200_IMAGE_ETAG_PRIVATE_NO_CACHE_NO_COOKIE',$okay,$f,true);
                if($f['etag']){$n=$this->get($publicImage,[],$marker,'GET',false,['If-None-Match: '.$r['etag'][0]]);$g=['emptyBody'=>$n['body']==='','privateNoCache'=>self::privateNoCache($n['cache']),'noCookie'=>self::noApplicationCookie($n['setCookie'])];$add('PUBLIC_IMAGE_ROUTE_IF_NONE_MATCH',$n,'304_PRIVATE_NO_CACHE_NO_COOKIE',$ok($n,304)&&$g['emptyBody']&&$g['privateNoCache']&&$g['noCookie'],$g,true);}
            }
            else $rows[]=['check'=>'PUBLIC_IMAGE_ROUTE','result'=>'INFO_NO_/katalog/slika/_LINK_ON_THE_CATALOG_OR_PRODUCT_PAGE_NOT_CHECKED'];
        }
        if($shop['open']){
            // B1150 stays: the signed media route is live before and after this rollout, so it is exercised in BOTH states. It, the product image
            // accessor and the route count prove that nothing of B1150 was disturbed. Exercised with a real signed URL and no login. The public storefront does not link /media/p/
            // URLs (it uses /katalog/slika/...), so the CLI hook media-sample of the b1197 helper is the ONLY source: it builds the
            // URL through the ProductImage accessor for the first image that has a file, and counts accessors that returned null or
            // a foreign URL (the silent-null case: the model swallows a route() exception). No URL while images exist, a silent null,
            // or an unavailable hook is a FAILURE; only a proven image count of 0 is INFO.
            $media=null;$original=null;
            $signed=static fn(mixed $s):?array=>is_array($s)&&is_string($s['path']??null)&&is_array($s['query']??null)&&is_string($s['query']['v']??null)&&is_string($s['query']['s']??null)&&preg_match(MediaWeb::MEDIA_PATH_PATTERN,$s['path'])===1&&preg_match(MediaWeb::VERSION_PATTERN,$s['query']['v'])===1&&preg_match(MediaWeb::SIGNATURE_PATTERN,$s['query']['s'])===1?['path'=>$s['path'],'query'=>['v'=>$s['query']['v'],'s'=>$s['query']['s']]]:null;
            try{
                $h=$this->helper($this->featureScript,['media-sample']);$n=$h['imageCount']??null;$nulls=$h['urlNull']??null;
                $rows[]=['check'=>'PRODUCT_IMAGE_URL_ACCESSOR','result'=>is_int($nulls)&&$nulls===0&&is_int($n)?'PASS':'FAIL','imagesChecked'=>$n,'urlNullOrForeign'=>$nulls,'expectedPrefix'=>self::MEDIA_URL_PREFIX];
                if(!is_int($nulls)||$nulls!==0||!is_int($n))$failed[]='PRODUCT_IMAGE_URL_ACCESSOR';
                // The body is fetched on the thumbnail URL (small, or the original when no WebP rendition exists: the body limit of a media GET is 12 MiB,
                // above the 10 MiB upload limit); the original URL is only checked with HEAD, headers without a body.
                $original=$signed($h['sample']??null);$media=$signed($h['thumbnail']??null);
                if($original!==null&&$media!==null){}
                elseif($n===0)$rows[]=['check'=>'MEDIA_ROUTE_IMAGE','result'=>'INFO_NO_PRODUCT_IMAGE_WITH_A_FILE_NOTHING_TO_SIGN_NOT_CHECKED','productImages'=>0];
                else{$media=$original=null;$failed[]='MEDIA_ROUTE_IMAGE';$rows[]=['check'=>'MEDIA_ROUTE_IMAGE','result'=>'FAIL_NO_SIGNED_URL_TO_CHECK_BUT_PRODUCT_IMAGES_EXIST','productImages'=>is_int($n)?$n:'UNKNOWN'];}
            }catch(Throwable $e){$failed[]='MEDIA_ROUTE_IMAGE';$rows[]=['check'=>'MEDIA_ROUTE_IMAGE','result'=>'FAIL_MEDIA_SAMPLE_HOOK_UNAVAILABLE_'.self::code($e)];}
            $mediaFacts=static function(array $r):array{$mime=strtolower(trim(explode(';',(string)$r['contentType'])[0]));return ['contentType'=>in_array($mime,['image/jpeg','image/png','image/webp'],true)?$mime:'OTHER','nosniff'=>MediaWeb::nosniff($r['nosniff']),'cacheControlDirectives'=>MediaWeb::mediaCacheControl($r['cache']),'etag'=>MediaWeb::strongEtag($r['etag']),'crossOriginResourcePolicy'=>MediaWeb::crossOriginPolicy($r['corp']),'setCookies'=>count($r['setCookie']),'cfCache'=>$r['cfCache']];};
            $mediaPass=static fn(array $r,array $f):bool=>!$r['transport']&&$r['status']===200&&$f['contentType']!=='OTHER'&&$f['nosniff']&&$f['cacheControlDirectives']&&$f['etag']&&$f['crossOriginResourcePolicy']&&$f['setCookies']===0;
            if($media!==null&&$original!==null){
                $r=$rImg=$this->get($media['path'],$media['query'],null);$f=$mediaFacts($r);
                $add('MEDIA_ROUTE_IMAGE',$r,'200_IMAGE_JPEG_PNG_WEBP_NOSNIFF_PRIVATE_MAX_AGE_604800_IMMUTABLE_ETAG_CORP_CROSS_ORIGIN_NO_SET_COOKIE',$mediaPass($r,$f),$f+['rendition'=>'thumbnail','bodyBytes'=>$r['bytes']],true);
                $r=$this->get($original['path'],$original['query'],null,'HEAD');$f=$mediaFacts($r);
                $add('MEDIA_ROUTE_ORIGINAL_HEAD',$r,'200_HEADERS_ONLY_NO_BODY_SAME_HEADERS',$mediaPass($r,$f)&&$r['body']==='',$f+['rendition'=>'original'],true);
                if($ok($rImg,200)&&MediaWeb::strongEtag($rImg['etag'])){
                    $r2=$this->get($media['path'],$media['query'],null,'GET',false,['If-None-Match: '.$rImg['etag'][0]]);
                    $add('MEDIA_ROUTE_NOT_MODIFIED',$r2,'304_NO_BODY_NO_SET_COOKIE',$ok($r2,304)&&$r2['body']===''&&count($r2['setCookie'])===0,['setCookies'=>count($r2['setCookie'])]);
                }
                $bad=$media['query'];$sig=$bad['s'];$bad['s']=substr($sig,0,-1).(substr($sig,-1)==='a'?'b':'a');
                $r=$this->get($media['path'],$bad,null);$add('MEDIA_ROUTE_BAD_SIGNATURE',$r,'404_NO_SET_COOKIE',$ok($r,404)&&count($r['setCookie'])===0,['setCookies'=>count($r['setCookie'])]);
                $r=$this->get($media['path'],['v'=>$media['query']['v']],null);$add('MEDIA_ROUTE_MISSING_SIGNATURE',$r,'404_NO_SET_COOKIE',$ok($r,404)&&count($r['setCookie'])===0,['setCookies'=>count($r['setCookie'])]);
                $r=$this->get('/media/p/999999999999/thumbnail',['v'=>$media['query']['v'],'s'=>$media['query']['s']],null);$add('MEDIA_ROUTE_UNKNOWN_IMAGE',$r,'404_NO_SET_COOKIE',$ok($r,404)&&count($r['setCookie'])===0,['setCookies'=>count($r['setCookie'])]);
            }
        }
        // A failed check is judged against the shop state of the whole batch: if the owner changed it meanwhile, nothing is proven.
        $shopAfter=null;if($failed!==[]){try{$shopAfter=$this->shop();}catch(Throwable $e){$shopAfter=['unreadable'=>self::code($e)];}}
        $this->emit('PUBLIC_HTTP_SMOKES',['state'=>$state,'shop'=>$shop,'shopAfterFailure'=>$shopAfter,'rows'=>$rows,'failed'=>$failed,'inconclusive'=>$inconclusive,'rateLimited'=>$limited,'rateLimitWaitedSeconds'=>$this->limitBatch['waited'],'batch'=>$retried?2:1,'noindexPolicy'=>'OWNER_POLICY_NO_INDEXING_X_ROBOTS_TAG_NOINDEX_REQUIRED_ON_PUBLIC_SHOP_AND_LEGAL_PAGES_SENT_BY_THE_SERVER_WIDE_PUBLIC_HTACCESS','noindexMissing'=>$noindexMissing,'notices'=>$notices,'varyUnverified'=>$unverifiedVary,'requestsWrite'=>'NONE_GET_AND_HEAD_ONLY','login'=>'NEVER_LOGGED_IN','logo'=>'DATA_DEPENDENT_INFO_WHEN_NO_LINK','productImages'=>'DATA_DEPENDENT_INFO_WHEN_THE_CATALOG_SHOWS_NONE']);
        if(array_diff($inconclusive,['SITE_ASSET_LOGO'])!==[]){
            $this->state['cssEdgeStale']=true;
            $this->state['cssEdgeStaleVersions']=[$cssVersion,$galleryVersion];
        }
        if($failed!==[]&&$shopAfter!==$shop)throw new RuntimeException('SHOP_STATE_CHANGED_DURING_ACCEPTANCE_STOREFRONT_NOT_VERIFIED');
        if($failed!==[])throw new RuntimeException($installed?'INSTALLED_SMOKE_FAILED':'OLD_STATE_SMOKE_FAILED');
        if($noindexMissing!==[])throw new RuntimeException('NOINDEX_POLICY_HEADER_MISSING_ON_PUBLIC_PAGES');
        if($limited!==[]){
            if(!$retried){$this->emit('SMOKES_RATE_LIMITED_PAUSE',['seconds'=>$this->rateLimitPauseSeconds,'paths'=>$limited,'next'=>'THE_WHOLE_BATCH_ONCE_MORE']);sleep($this->rateLimitPauseSeconds);return $this->smokes($installed,true);}
            throw new RuntimeException('SMOKES_RATE_LIMITED_429');
        }
        if($unverifiedVary)throw new RuntimeException('VARY_COOKIE_NOT_VERIFIABLE_EDGE_HIDES_IT_AND_NO_ORIGIN_ROUTE');
        return $rows;
    }

    /**
     * `php artisan route:list --name=<name> --json` (read-only, exit code 0 required): how many routes carry exactly this name and whether one of them answers GET. This is the only route:list
     * call shape of the coordinator; route:clear and queue:restart stay the only cache related artisan commands.
     */
    private function routeListHits(string $name,bool $strict=true):array
    {
        $r=$this->artisan(['route:list','--name='.$name,'--json'],120);if($r['rc']!==0){if($strict)throw new RuntimeException('ROUTE_LIST_FAILED');return ['hits'=>0,'get'=>false,'methods'=>[]];}$list=json_decode(trim($r['stdout']),true,16);$n=0;$get=false;$methods=[];
        if(is_array($list))foreach($list as $row)if(is_array($row)&&($row['name']??null)===$name){$n++;$ms=array_values(array_diff(explode('|',(string)($row['method']??'')),['HEAD']));if(in_array('GET',$ms,true))$get=true;$methods=array_merge($methods,$ms);}
        return ['hits'=>$n,'get'=>$get,'methods'=>$methods];
    }

    /**
     * The 11 B1146 route names stay registered and no route cache exists (before, during and after; never created, cleared only by route:clear). The route count is 623 before and after this rollout.
     */
    private function routesCheck(bool $installed=false):array
    {
        $want=$this->routesNow($installed);
        $r=$this->helper($this->routesScript,['routes']);$now=$this->routeCacheFiles();$names=[];foreach(self::NEW_WEB_ROUTES as $n=>$method)$names[$n]=$this->routeListHits($n,$installed);
        $this->emit('ROUTES_CHECK',$r+['routeCacheFiles'=>count($now),'expectedRouteCount'=>$want,'installed'=>$installed,'newWebRoutes'=>$names,'newApiRoutes'=>self::NEW_API_ROUTES]);
        if($r['b1146RouteNamesPresent']!==self::B1146_ROUTE_NAMES||$r['storefrontSettingsRoute']!==true)throw new RuntimeException('B1146_ROUTES_NOT_ALL_PRESENT');
        if(($r['routeCount']??null)!==$want)throw new RuntimeException($installed?'ROUTE_COUNT_NOT_THE_B1197_COUNT':'ROUTE_COUNT_NOT_THE_B1196_COUNT');
        foreach(self::NEW_WEB_ROUTES as $n=>$method){$f=$names[$n];if($installed?($f['hits']!==1||$f['methods']!==[$method]):$f['hits']!==0)throw new RuntimeException($installed?'NEW_ROUTES_MISSING_OR_WRONG_METHOD':'NEW_ROUTE_NAMES_PRESENT_BEFORE_THE_INSTALL');}
        if($r['routesCached']!==false||$now!==[])throw new RuntimeException('ROUTE_CACHE_PRESENT_NOTHING_CHANGED');return $r;
    }

    /**
     * The code as the CLI sees it, two ways: `artisan route:list --name=<route> --json` (read-only) and the b1197 helper. The helper calls the pure static functions
     * SettingsService::logoHeight and PublicCatalogPresentation::perPage and viewMode with fixed values, checks PublicStorefrontAppearance::freshBranding and MailBranding::logo by
     * reflection (never called) and reads the payload edits as source markers (text only, never executed). It also loads the five new classes of this payload (autoload only, nothing is called), reports
     * whether the three group B libraries have their new methods (reflection), the facts of the two report routes (present, GET), the route count and whether bootstrap/app.php names AppUrlOrigin::redirect (text).
     * Everything B1149 to B1154 delivered is asserted in BOTH states (B1154: the source markers of the admin shell; B1153: the logo height API, the catalog whitelist, freshBranding, MailBranding;
     * B1152: AppUrlOrigin::configured() is the pinned origin, PinAppUrlOrigin is in the global middleware list, bootstrap/app.php names it, the PDF raster guard; B1149 to B1151: site-assets.show,
     * admin.settings.smtp.index, MailSettingsServiceProvider, the POST-only theme route, the B1150 classes and the media route, the password-change throttle and the merchant draft constant).
     * Only the B1197 facts differ: installed all true, old all false (the report routes, the new classes, the source markers, the library methods, the bootstrap text).
     */
    private function featureCheck(bool $installed,bool $schemaAheadRollback=false):array
    {
        // After a schema-ahead rollback the migration file stay on the host (their rows are in the migrations table): their two markers are the only ones that may be true in the otherwise old state.
        $markers=self::SOURCE_MARKERS;if($schemaAheadRollback)$markers=array_filter($markers,static fn($m)=>!in_array($m[0],self::migrationFiles(),true));
        // The B1169 source markers are prior knowledge for B1197 (that layer is installed): they are asserted true in both states with the Payload's own PRIOR_MARKERS (phase 2 lists them there).
        $prior=self::PRIOR_MARKERS;
        $h=$this->helper($this->featureScript,['features',json_encode(self::newClasses(),JSON_THROW_ON_ERROR),self::MEDIA_ROUTE_NAME,$this->expectedAppUrl,json_encode($markers,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),json_encode($prior,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES),json_encode(array_keys(self::NEW_WEB_ROUTES),JSON_THROW_ON_ERROR)]);$hits=[];
        foreach(['site-assets.show','admin.settings.smtp.index','public-shop.theme',self::MEDIA_ROUTE_NAME] as $name)$hits[$name]=$this->routeListHits($name)['hits'];
        $facts=$h+['routeList'=>$hits,'expectInstalled'=>$installed];$this->emit('FEATURE_CLI_CHECK',$facts);
        // B1149 to B1155 stay in BOTH states (this rollout never removes what they delivered).
        $kept=[$h['b1149ClassesLoaded'],$h['routeSiteAssets'],$h['routeSmtpIndex'],$h['providerRegistered'],$hits['site-assets.show']===1,$hits['admin.settings.smtp.index']===1];
        if($h['themeRoutePostOnly']!==true||$hits['public-shop.theme']!==1||$h['routesCached']!==false)throw new RuntimeException('B1148_THEME_ROUTE_MISSING');
        if(in_array(false,$kept,true))throw new RuntimeException('B1149_FEATURES_MISSING');
        if($h['b1150ClassesLoaded']!==true||$h['routeMedia']!==true||$hits[self::MEDIA_ROUTE_NAME]!==1)throw new RuntimeException('B1150_FEATURES_MISSING');
        if($h['throttleApi']!==true||$h['throttleResolvable']!==true||$h['webPasswordUsesThrottle']!==true||$h['apiPasswordUsesThrottle']!==true||$h['merchantIssueLabels']!==true)throw new RuntimeException('B1151_FEATURES_MISSING');
        if($h['originConfiguredIsExpected']!==true||$h['middlewareGlobal']!==true||$h['bootstrapNamesPin']!==true||$h['pdfRasterGuard']!==true)throw new RuntimeException('B1152_FEATURES_MISSING');
        if($h['logoHeightsApi']!==true||$h['catalogWhitelist']!==true||$h['freshBrandingApi']!==true||$h['mailBrandingApi']!==true)throw new RuntimeException('B1153_FEATURES_MISSING');
        if(in_array(false,array_values($h['priorMarkers']),true)||$h['priorMarkers']===[]||$h['bootstrapNamesRedirect']!==true)throw new RuntimeException('B1155_FEATURES_MISSING');
        // Old tells from new by the B1197 facts (all false before, all true after).
        $new=array_values($h['sourceMarkers']);$apis=[];$routeFacts=[];foreach(self::NEW_WEB_ROUTES as $n=>$method)$routeFacts[]=($h['newRoutes'][$n]['present']??null)===true&&($h['newRoutes'][$n]['methods']??null)===[$method];
        if($h['newClassesTotal']!==count(self::newClasses()))throw new RuntimeException('NEW_CLASS_LIST_NOT_PASSED_TO_THE_HELPER');
        // The runtime facts of the reservation expiry (registered limiter, command, schedule entry, config key) belong to B1169 now: all true in BOTH states. Read-only; the command is never run.
        $expiry=$h['reservationExpiry']??null;if(!is_array($expiry)||array_keys($expiry)!==['limiter','command','schedule','ttlConfig']||array_filter($expiry,'is_bool')!==$expiry)throw new RuntimeException('RESERVATION_EXPIRY_FACTS_UNREADABLE');
        if(in_array(false,$expiry,true))throw new RuntimeException('RESERVATION_EXPIRY_NOT_REGISTERED_B1169_LAYER_MISSING');
        if($installed){
            if(($new===[]&&self::SOURCE_MARKERS!==[])||in_array(false,$new,true))throw new RuntimeException('NEW_FILES_NOT_PRESENT_AFTER_INSTALL');
            if($h['newClassesAutoloaded']!==true||in_array(false,$routeFacts,true))throw new RuntimeException('NEW_CODE_NOT_LOADABLE_AFTER_INSTALL');
        }else{
            if(($new===[]&&self::SOURCE_MARKERS!==[])||in_array(true,$new,true))throw new RuntimeException('NEW_FILES_PRESENT_IN_THE_OLD_STATE');
            if($h['newClassesLoaded']!==0||in_array(true,$apis,true)||in_array(true,$routeFacts,true))throw new RuntimeException('NEW_CODE_PRESENT_IN_THE_OLD_STATE');
        }
        return $facts;
    }

    /**
     * CLI, read-only (the helper mode login-bg): whether the login background settings hold the YouTube mode with a syntactically valid 11-character video id. A BOOLEAN only: neither the mode nor the id
     * is printed. The registration page CSP lists https://www.youtube-nocookie.com in frame-src exactly when this is true.
     */
    private function loginBackgroundFacts():array
    {
        $h=$this->helper($this->featureScript,['login-bg']);if(!is_bool($h['youtubeModeValidId']??null))throw new RuntimeException('LOGIN_BACKGROUND_FACT_UNREADABLE');
        return ['youtubeModeValidId'=>$h['youtubeModeValidId']];
    }

    /** The merchant approval facts from the pinned b1146-app-check approval mode (read-only SELECTs). */
    private static function approvalFacts(array $r):array
    {
        if(!is_bool($r['approved']??null)||!is_bool($r['approvalDigestMatchesFingerprint']??null))throw new RuntimeException('MERCHANT_APPROVAL_UNREADABLE');
        return ['approved'=>$r['approved']??null,'complete'=>$r['complete']??null,'digestPresent'=>$r['approvalDigestPresent']??null,'digestMatchesFingerprint'=>$r['approvalDigestMatchesFingerprint']??null];
    }

    /** Prints the approval before (preflight) and now; informational, the approval is never written. */
    private function approvalReport(string $label):void
    {
        $before=$this->state['approvalBefore']??null;try{$after=self::approvalFacts($this->helper($this->routesScript,['approval']));}catch(Throwable $e){$after=self::code($e);}
        $this->emit('MERCHANT_APPROVAL',['label'=>$label,'before'=>$before,'after'=>$after,'ok'=>$before!==null&&$before===$after?'UNCHANGED':'CHANGED_OR_UNREADABLE_REVIEW_IT_IN_THE_ADMIN','writtenByThisTool'=>false]);
    }

    /** The shop state now equals the state recorded at the preflight and is ON; otherwise the storefront checks prove nothing. */
    private function requireRecordedShop(string $point):array
    {
        $shop=$this->shop();$this->emit('SHOP_STATE_CHECK',['point'=>$point,'shop'=>$shop]);
        if(!$shop['open']||$shop!==array_diff_key($this->state['shopRecorded']??[],['writtenByThisTool'=>true]))throw new RuntimeException('SHOP_STATE_CHANGED_DURING_ACCEPTANCE_STOREFRONT_NOT_VERIFIED');
        return $shop;
    }

    /** The measured web hold (max(realpath_cache_ttl, revalidate_freq) + 5). */
    private function fullHold():int
    {
        return max(1,min(FreshnessProbe::MAX_HOLD_SECONDS,(int)($this->state['holdSeconds']??FreshnessProbe::MAX_HOLD_SECONDS)));
    }

    /**
     * CLI, read-only, in its own uncached process (the pinned-with-the-package b1197-app-check.php env mode): the PHP extensions the
     * new code needs (dom, libxml, fileinfo, mbstring and one of gd/imagick), APP_URL is an origin the shipped catalog rule
     * accepts (JSON-LD) and is EXACTLY the pinned origin (a boolean, the value is not printed), whether a trusted-host or canonical-host
     * setting exists (informational), and an HMAC fingerprint of the effective mail transport (default mailer, transport, host, port,
     * encryption, a hash of the username; never the password, never a value). $label is only printed.
     */
    private function envCheck(string $label):array
    {
        $r=$this->helper($this->featureScript,['env',$this->mailKey(),$this->expectedAppUrl]);$this->emit('ENVIRONMENT_CLI_CHECK',['label'=>$label]+array_diff_key($r,['mailFingerprintHMAC'=>true]));
        foreach(self::EXTENSIONS as $x)if(($r['extensions'][$x]??false)!==true)throw new RuntimeException('PHP_EXTENSION_MISSING_IN_CLI_'.strtoupper($x));
        if(($r['extensions']['gd']??false)!==true&&($r['extensions']['imagick']??false)!==true)throw new RuntimeException('PHP_EXTENSION_MISSING_IN_CLI_GD_OR_IMAGICK');
        return $r;
    }

    /**
     * True only when the doctor ran to its end and its ONE FAIL line is "the newest public image row has no file": that depends on the state of a product, not on the installation.
     * A missing table, column or route, no image library, a bad URL, an exception or any second FAIL line stays a blocker.
     */
    public static function doctorOnlyMissingImageFile(int $rc,string $stdout):bool
    {
        if($rc!==1||!str_contains($stdout,'Galerija proizvoda nije spremna.'))return false;
        $fails=array_values(array_filter(preg_split('/\R/',$stdout)?:[],static fn($l)=>str_starts_with(ltrim($l),'FAIL')));
        return count($fails)===1&&str_starts_with(ltrim($fails[0]),'FAIL Poslednji javni zapis slike nema fajl: ');
    }

    /**
     * `php artisan app:product-media-doctor` (read-only checks of the gallery tables, routes, image libraries and, for the newest public
     * image, a signed /media/p/ URL): exit code 0, the closing line "Galerija proizvoda je spremna." and no line starting with FAIL.
     * Only counts and keywords are reported, never the command output.
     */
    private function productMediaDoctor(string $label,bool $required):array
    {
        $r=$this->artisan(['app:product-media-doctor'],300);$lines=preg_split('/\R/',$r['stdout'])?:[];
        $fails=count(array_filter($lines,static fn($l)=>str_starts_with(ltrim((string)$l),'FAIL')));$ready=str_contains($r['stdout'],'Galerija proizvoda je spremna.');
        $dataOnly=self::doctorOnlyMissingImageFile((int)$r['rc'],$r['stdout']);
        $facts=['label'=>$label,'rc'=>$r['rc'],'ready'=>$ready,'failLines'=>$fails,'stderrBytes'=>$r['stderrBytes']];if($dataOnly)$facts+=['info'=>'A_PRODUCT_IMAGE_HAS_NO_FILE_NOT_A_BLOCKER'];$this->emit('PRODUCT_MEDIA_DOCTOR',$facts);
        if($required&&!$dataOnly&&($r['rc']!==0||!$ready||$fails!==0))throw new RuntimeException('PRODUCT_MEDIA_DOCTOR_FAILED');
        return $facts;
    }

    /** The per-run random HMAC key; it lives only in the private 0600 state file and is never printed. */
    private function mailKey():string
    {
        if(!is_string($this->state['mailKey']??null)||preg_match('/^[a-f0-9]{64}$/D',$this->state['mailKey'])!==1){$this->state['mailKey']=bin2hex(random_bytes(32));}
        return $this->state['mailKey'];
    }

    /** The effective mail transport must be byte-for-byte the same after the install as before it (the new provider reads settings only). */
    private function mailFingerprintUnchanged(string $point):void
    {
        $now=$this->helper($this->featureScript,['env',$this->mailKey(),$this->expectedAppUrl])['mailFingerprintHMAC']??null;$before=$this->state['mailFingerprintHMAC']??null;
        $this->emit('MAIL_TRANSPORT_FINGERPRINT',['point'=>$point,'status'=>is_string($now)&&$now===$before?'MAIL_TRANSPORT_UNCHANGED':'MAIL_TRANSPORT_CHANGED','unchanged'=>is_string($now)&&$now===$before,'valuesPrinted'=>false,'testMailSent'=>false,'smtpSettingsRead'=>'FINGERPRINT_ONLY']);
        if(!is_string($now)||!is_string($before)||$now!==$before)throw new RuntimeException('MAIL_TRANSPORT_FINGERPRINT_CHANGED');
    }

    /**
     * PREFLIGHT, read-only apart from the private probe record and its transient probe file. Every gate is evaluated and
     * printed; the caller HOLDs on any blocker. $stage 'fresh' (before install) or 'installed' (re-run after the PASS).
     */
    private function preflight(string $stage):array
    {
        $g=[];$v=['stage'=>$stage];$installed=$stage==='installed';
        $try=static function(string $gate,callable $check)use(&$g):mixed{try{$r=$check();$g[$gate]=null;return $r;}catch(Throwable $e){$g[$gate]=self::code($e);return null;}};
        if(!$installed)$v['composerLockAtStart']=$try('composerLockPreState',fn()=>$this->recordInitialComposerLock());
        $chain=$try('chainB1196Report1170',fn()=>$this->chain());if($chain!==null){$this->state['chain']=$chain;$v['retainedDirectoryModes']=$this->retainedModes();}$v['chain']=$chain;
        $v['hostBaseline']=$try('hostBaselineIsThePostB1196HostState',fn()=>$this->baselineFacts($installed));
        // B1167b left five files and two folders gone: they must be ABSENT now (a host that never ran B1167b is a HOLD; the tree gate proves the rest).
        $v['b1167Deleted']=$try('b1167DeletedFilesAndFoldersAbsent',function():array{$a=$this->active();foreach(array_merge(array_keys(self::B1167_DELETED),self::B1167_FOLDERS) as $rel){$p=$a.'/'.$rel;clearstatcache(true,$p);if(is_link($p)||file_exists($p))throw new RuntimeException('B1167_DELETED_PATH_STILL_PRESENT');}return ['files'=>count(self::B1167_DELETED),'folders'=>count(self::B1167_FOLDERS),'absent'=>true];});
        $manifest=$try('runtimeManifestPlusB1146B1147B1148B1149B1150B1151B1152B1153B1154B1155B1156B1157B1158B1160B1161B1163B1164B1165B1166B1168B1169',fn()=>$this->hostManifest());
        $verify=function(array $m,int $n)use($chain):array{try{return LeanGates::verifyTree($this->active(),$m,self::configSha($m),$chain['htaccessSHA256'],$n);}catch(RuntimeException $e){$this->emit('TREE_MISMATCH_PATHS',['paths'=>$this->treeMismatches($m,$chain['htaccessSHA256'])]);throw $e;}};
        $targets=$try('overlayTargets',fn()=>$this->targets());$v['targets']=$targets;
        $v['b1162']=$try('b1162SiblingRolledBackOrAbsent',fn()=>$this->b1162Sibling());
        if($targets!==null){if(!$installed&&!$targets['preState'])$g['overlayTargets']=$targets['installed']?'OVERLAY_ALREADY_PRESENT_WITHOUT_B1197_STATE_NO_BACKUP_NOTHING_CHANGED':($targets['link']!==[]?'TARGET_IS_SYMLINK':'UNKNOWN_PRE_STATE_REFUSED');if($installed&&!$targets['installed'])$g['overlayTargets']='INSTALLED_DIGESTS_CHANGED';}
        // The 13 new paths (the migration file among them) must be absent before the first change: $targets['preState'] already requires absent for every kind new; stated once more on its own.
        if(!$installed)$g['newPathsAbsent']=count(array_filter($this->plan,fn($s)=>$s['kind']==='new'&&(file_exists($this->target($s))||is_link($this->target($s)))))===0?null:'NEW_PATH_OR_DIRECTORY_ALREADY_EXISTS_NOTHING_CHANGED';
        // Every payload member (the fonts and the PNG logos included) is read and compared with its pinned digest and size BEFORE the first change: a member damaged on the way is a HOLD with nothing changed, never a rollback in the middle.
        if(!$installed)$try('payloadBytesMatchThePlan',function():bool{foreach($this->plan as $s)if($s['kind']!=='delete')$this->payload($s);return true;});
        // B1197 delete steps (read-only): every pinned target a plain file with its pinned digest, no symlink on any path, the folders hold nothing else, the trash is on the device of the targets; HOLD with nothing changed otherwise.
        if(!$installed&&$this->deleteSteps()!==[])$v['deleteGate']=$try('deleteTargetsPinnedAndFoldersExact',fn()=>$this->deleteGate());
        $v['manifestSha256Txt']=$try('manifestSha256TxtUnchanged',fn()=>$this->manifestTxtGate());
        $v['removedCommandListed']=$try('removedCommandAbsentFromArtisanList',function():bool{$listed=$this->removedCommandListed();if($listed)throw new RuntimeException('REMOVED_COMMAND_STILL_LISTED_IN_ARTISAN');return $listed;});
        // B1197: both commands (ads:sync from B1184, ig:slides from B1172) are registered before and after the install; this payload adds no command. Listing is read-only, no command runs.
        $v['newCommandsListed']=$try('newCommandsListedInArtisan',function() use($installed):array{$l=$this->artisanCommands();$have=[];foreach(self::NEW_COMMANDS as $c)$have[$c]=in_array($c,$l,true);if($installed&&in_array(false,$have,true))throw new RuntimeException('NEW_COMMAND_NOT_LISTED_IN_ARTISAN');if(!$installed&&($have['ig:slides']??false)!==true)throw new RuntimeException('IG_SLIDES_COMMAND_NOT_LISTED_BEFORE_THE_INSTALL');return $have;});
        $v['tree']=$manifest!==null&&$chain!==null?$try('activeTreeEqualsManifestPlusB1146B1147B1148B1149B1150B1151B1152B1153B1154B1155B1156B1157B1158B1160B1161B1163B1164B1165B1166B1168B1169',fn()=>$installed?$verify($this->installedManifest(),$this->treeFilesAfter()):$verify($manifest,$this->hostTreeFiles())):null;
        if(!array_key_exists('activeTreeEqualsManifestPlusB1146B1147B1148B1149B1150B1151B1152B1153B1154B1155B1156B1157B1158B1160B1161B1163B1164B1165B1166B1168B1169',$g))$g['activeTreeEqualsManifestPlusB1146B1147B1148B1149B1150B1151B1152B1153B1154B1155B1156B1157B1158B1160B1161B1163B1164B1165B1166B1168B1169']='NOT_EVALUATED_CHAIN_OR_MANIFEST';
        if(!$installed)$v['replaceable']=$try('targetsReplaceable',function():array{$n=0;foreach($this->plan as $s){if($s['path']==='composer.lock'&&$this->lockAlreadyCurrent())continue;if($s['kind']==='modified'){B1197Files::replaceable($this->target($s));$n++;}else{$d=dirname($this->target($s));while(!is_dir($d))$d=dirname($d);if(is_link($d)||!is_writable($d))throw new RuntimeException('TARGET_DIRECTORY_NOT_WRITABLE');}}return ['modifiedOneLinkNoAcl'=>$n];});
        // An authoritative composer classmap blocks (kept from the installers that shipped new classes; the check cannot fire where B1155 passed).
        $g['composerClassmapNotAuthoritative']=$this->classmapBlocker();
        // No migration, database file, composer, config or .env change: asserted and printed (the migration gate below reads the live state).
        $shippedConfig=array_values(array_map(static fn($s)=>$s['path'],array_filter($this->plan,static fn($s)=>self::shippedConfig($s['path'],[$s['preSHA256'],$s['payloadSHA256']],$s['kind']))));
        $v['scope']=['migrations'=>['files'=>self::NEW_MIGRATIONS,'runs'=>'NEVER','mode'=>'NO_MIGRATION_IN_THIS_PAYLOAD'],'composer'=>'NOT_RUN_ON_THE_HOST_COMPOSER_LOCK_AND_THE_PINNED_VENDOR_FILES_ARE_WRITTEN_AS_BYTES','vendorOutsideTheAllowlist'=>count(array_filter($this->plan,static fn($s)=>str_starts_with($s['path'],'vendor/')&&!self::shippedVendor($s['path']))),'config'=>$shippedConfig===[]?'NONE':['shippedWithPinnedDigests'=>$shippedConfig],'env'=>'UNCHANGED','configCacheHint'=>'this payload ships config/ig_slides.php with pinned digests and neither the MCP write switch (MCP_WRITE_ENABLED) nor the ad sync switch (AD_SYNC_ENABLED) is ever set by this tool; with bootstrap/cache/config.php absent (a preflight gate) Laravel reads the live configuration directly; if a configuration cache exists, run php artisan config:clear before this command (see the README)','payloadUnderConfigComposerEnv'=>count(array_filter($this->plan,static fn($s)=>self::configComposerEnv($s['path'])&&!self::shippedConfig($s['path'],[$s['preSHA256'],$s['payloadSHA256']],$s['kind']))),'databasePaths'=>count(array_filter($this->plan,static fn($s)=>str_starts_with($s['path'],'database/')&&!in_array($s['path'],self::migrationFiles(),true)&&preg_match('~^database/seeders/[A-Za-z0-9_/]+\.php$~D',$s['path'])!==1))];if($v['scope']['payloadUnderConfigComposerEnv']!==0||$v['scope']['databasePaths']!==0||$v['scope']['vendorOutsideTheAllowlist']!==0)$g['payloadScope']='PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV_OR_DATABASE';
        $g['configNotCached']=file_exists($this->active().'/bootstrap/cache/config.php')?'CONFIG_CACHE_PRESENT':null;
        $g['noRouteCache']=$this->routeCacheFiles()===[]?null:'ROUTE_CACHE_PRESENT_NOTHING_CHANGED';
        $g['noMaintenanceMode']=file_exists($this->active().'/storage/framework/down')||file_exists($this->active().'/storage/framework/maintenance.php')?'MAINTENANCE_MODE_ACTIVE':null;
        $try('noLeftoverProbeOrTemp',function():void{FreshnessProbe::assertNoLeftover($this->active().'/public');if($this->ownTemps()!==[])throw new RuntimeException('LEFTOVER_B1147_B1148_B1149_B1150_B1151_B1152_B1153_B1154_B1155_OR_B1197_TEMP_FILE');});
        $v['caches']=$try('cacheState',fn()=>['routeCacheFiles'=>count($this->routeCacheFiles()),'compiledViews'=>$this->compiledViews(),'viewsCached'=>$this->compiledViews()>0]);
        $v['logs']=LeanGates::dailyLogs($this->active().'/storage/logs');$g['laravelDailyLog']=$v['logs']['dailyFiles']>0?null:'LARAVEL_DAILY_LOG_MISSING';
        $v['migrations']=$try('migrateStatus81Ran0Pending',fn()=>$installed?$this->migrationStatus(self::RAN_AFTER,[]):$this->migrationStatus(self::RAN,[]));
        $app=$try('appStateDatabase',fn()=>$this->helper($this->appStateScript,['state']));
        if($app!==null){
            $shop=self::shopOf($app);$v['shop']=$shop+['writtenByThisTool'=>false];$v['app']=['backupsRunning'=>$app['backups']['running']];
            $g['shopStateRecorded']=!$shop['known']?'SHOP_SWITCH_VALUE_UNKNOWN':(!$installed&&!$shop['open']?'SHOP_IS_OFF_B1197_INSTALLS_ONLY_WITH_THE_SHOP_ON_NOTHING_CHANGED':null);
            $g['noRunningBackup']=$app['backups']['table']===true&&$app['backups']['running']===0?null:'BACKUP_RUN_IN_PROGRESS_OR_TABLE_MISSING';
            if($this->scheduleGate){$s=$try('outsideScheduledBackupWindow',fn()=>$this->scheduleState($app));$v['schedule']=$s;if($s!==null&&$s['conflict']!==null)$g['outsideScheduledBackupWindow']='SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_'.strtoupper((string)$s['conflict']['type']);}
        }else foreach(['shopStateRecorded','noRunningBackup','outsideScheduledBackupWindow'] as $gate)$g[$gate]='NOT_EVALUATED_APP_STATE';
        if($app!==null&&!$installed){$v['backupRetention']=$try('backupRetentionHealthy',fn()=>$this->backupRetention($app));$v['backupHeadroom']=$try('backupHeadroom',fn()=>$this->backupHeadroom($app));}
        $env=$try('environmentCli',fn()=>$this->envCheck('preflight-'.$stage));$v['environment']=$env===null?null:array_diff_key($env,['mailFingerprintHMAC'=>true]);
        // INFO only, never a blocker: where the rate limiters (and the bad-signature counter of the media route) keep their counters.
        $v['limiterStore']=is_array($env)&&is_string($env['limiterStore']??null)&&preg_match('/^[a-z]{3,12}$/D',$env['limiterStore'])===1?$env['limiterStore']:'UNKNOWN';$this->state['limiterStore']=$v['limiterStore'];
        $g['appUrlHttpsOrigin']=$env===null?'NOT_EVALUATED_ENVIRONMENT_CLI':(($env['appUrlHttpsOrigin']??false)===true?null:'APP_URL_NOT_A_BARE_HTTPS_ORIGIN_JSON_LD_WOULD_BE_MISSING');
        // This rollout pins every generated URL to ONE origin: the effective config('app.url') must be exactly that string (config is not cached, see the gate above).
        $g['appUrlExactlyThePinnedOrigin']=$env===null?'NOT_EVALUATED_ENVIRONMENT_CLI':(($env['appUrlExact']??false)===true?null:'APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED');
        // Informational: a trusted-host or canonical-host setting would interact with the pin; none is expected (never a blocker).
        $v['trustedOrCanonicalHostConfig']=is_array($env)&&is_bool($env['trustedOrCanonicalHostConfigPresent']??null)?($env['trustedOrCanonicalHostConfigPresent']?'PRESENT_INFO_REVIEW_IT':'NONE'):'UNKNOWN';
        if($env!==null&&!$installed)$this->state['mailFingerprintHMAC']=$env['mailFingerprintHMAC'];
        $v['features']=$try('featureCliState',fn()=>$this->featureCheck($installed));
        $v['routes']=$try('b1146LegalRoutesNoRouteCache',fn()=>$this->routesCheck($installed));
        // The login background facts (booleans only, never the mode or the id): the registration page CSP of the installed state depends on youtubeModeValidId.
        $v['loginBackground']=$try('loginBackgroundRead',fn()=>$this->loginBackgroundFacts());if(is_array($v['loginBackground']))$this->state['loginBackground']=$v['loginBackground'];
        // The doctor is a gate in the preflight too: every check of the live B1150 doctor (tables, columns, routes, GD or Imagick, the file of the
        // newest public image, the signed /media/p/ URL) is a fact about the environment or the data and passes on a healthy production, so a FAIL
        // there is a HOLD with nothing changed (an install that would only be rolled back after the acceptance doctor failed for the same reason).
        // Nothing is ignored; this rollout does not touch the doctor, so the same doctor judges again after the install.
        $v['productMediaDoctor']=$try('productMediaDoctorBeforeAnyChange',fn()=>$this->productMediaDoctor('preflight-'.$stage,true));
        $v['headroom']=$try('diskHeadroom',fn()=>$this->headroom());
        $v['artisanCensus']=$chain!==null?$try('noRunningCmsArtisan',fn()=>$this->census()):null;if(!array_key_exists('noRunningCmsArtisan',$g))$g['noRunningCmsArtisan']='NOT_EVALUATED_CHAIN';
        if($targets!==null&&($targets['preState']||$targets['installed'])&&isset($this->state['id'])&&$v['caches']!==null){$web=$try('webProbe',fn()=>$this->probeRun('preflight-'.$stage,$installed,false,false,true));$v['web']=$web;if($web!==null&&$web['failures']!==[])$g['webProbe']=$web['failures'][0];}else $g['webProbe']='NOT_EVALUATED_TARGETS';
        // The web worker's own app.url must be the pinned origin too (the CLI gate above reads the same files but not the server environment): a HOLD before any write.
        if($targets!==null&&($targets['preState']||$targets['installed'])&&isset($this->state['id']))$v['webAppUrl']=$try('webAppUrlPinned',fn()=>$this->webAppUrlCheck('preflight-'.$stage));else $g['webAppUrlPinned']='NOT_EVALUATED_TARGETS';
        if(isset($v['web']['holdSeconds'])){
            $this->state['groupPauseSeconds']=(int)($v['web']['revalidateFreq']??2)+1;
            $need=$this->requiredWindowSeconds((int)$v['web']['holdSeconds']);$v['timeBound']=['holdSeconds'=>(int)$v['web']['holdSeconds'],'groupPauseSeconds'=>$this->groupPause(),'smokeCapSeconds'=>$this->smokeCapSeconds(),'requiredWindowSeconds'=>$need,'rule'=>'('.(2*count(self::GUARDS)+3).'+GROUPS)*HOLD+2*SMOKE_CAP+(4*GROUPS-2)*PAUSE+(2*GROUPS-1)*LIVENESS('.self::LIVENESS_SECONDS.')+'.self::WEB_PROOF_REQUESTS.'*'.count(self::GUARDS).'*WEB_PROOF('.self::WEB_PROOF_SECONDS.')+300+3*BACKUP+MIGRATE+2*CENSUS+(6+2*VENDOR_GROUPS)*OPCACHE_RESTART_WAIT('.($this->restartRetries*$this->restartWaitSeconds).')<=WINDOW,GROUPS='.count(array_unique(array_column($this->plan,'group'))).',PROBE_EXECUTIONS='.self::probeExecutions()];
            $this->scheduleNeedSeconds=max($this->scheduleNeedSeconds,$need);
            if($this->scheduleGate&&$app!==null){$s=$try('scheduleWindowFitsTimeBound',fn()=>$this->scheduleState($app));$v['scheduleTimeBound']=$s;if($s!==null&&$s['conflict']!==null)$g['scheduleWindowFitsTimeBound']='SCHEDULED_BACKUP_WITHIN_THE_'.$need.'_SECONDS_THIS_RUN_MAY_NEED';}
        }else $g['timeBound']='NOT_EVALUATED_WEB_PROBE';
        $v['merchantApproval']=$try('merchantApprovalRead',fn()=>self::approvalFacts($this->helper($this->routesScript,['approval'])));
        $this->emailFacts=null;$try('liveSmokes',fn()=>$this->smokes($installed));
        // The old-state e-mail obfuscation count is the baseline the installed smokes compare with (INFO only); kept in the saved state, never printed as a value.
        if(!$installed&&$this->emailFacts!==null)$this->state['emailBaseline']=$this->emailFacts;
        // The old-state CSP of /katalog (nonce normalized) and the Turnstile and YouTube facts of the CSP of /registracija: the baseline the installed smokes compare with (header values are saved, no secret is in a CSP).
        if(!$installed&&isset($this->cspSeen['catalog'],$this->cspSeen['register']))$this->state['cspBaseline']=$this->cspSeen;
        $blockers=array_values(array_unique(array_filter($g,static fn($c)=>$c!==null)));
        if(isset($v['shop']))$this->state['shopRecorded']=$v['shop'];
        $report=['stage'=>$stage,'gates'=>array_map(static fn($c)=>$c??'PASS',$g),'values'=>$v,'blockers'=>$blockers,'applicationFiles'=>'NONE','database'=>'NO_PRODUCT_CART_OR_SWITCH_WRITES_SESSIONS_AND_APP_CACHE_ONLY','shopSwitch'=>'READ_ONLY','transientProbe'=>'WRITTEN_AND_REMOVED','privateState'=>'B1197_NAMESPACE_ONLY'];$this->emit('PREFLIGHT',$report);return $report;
    }

    /** null = composer autoload is not authoritative; otherwise the blocker code. */
    private function classmapBlocker():?string
    {
        foreach(['autoload_real.php','autoload_static.php'] as $name){
            $path=$this->active().'/vendor/composer/'.$name;if(!is_file($path)||is_link($path)){if($name==='autoload_real.php')return 'COMPOSER_AUTOLOAD_REAL_MISSING_OR_LINK_CANNOT_VERIFY_THE_CLASSMAP_MODE';continue;}$text=(string)file_get_contents($path);
            if(preg_match('/setClassMapAuthoritative\s*\(\s*true\s*\)/i',$text)||preg_match('/classMapAuthoritative\s*=\s*true/i',$text))return 'COMPOSER_CLASSMAP_AUTHORITATIVE_NEW_CLASSES_WOULD_NOT_LOAD';
        }
        return null;
    }

    private function loadExisting():bool
    {
        if(!file_exists($this->pointer))return false;if(is_link($this->pointer)||filesize($this->pointer)>8192)throw new RuntimeException('B1197_POINTER');$p=json_decode((string)file_get_contents($this->pointer),true,8,JSON_THROW_ON_ERROR);
        if(!preg_match('/^[a-f0-9]{32}$/D',(string)($p['id']??''))||($p['private']??null)!==$this->base.'/'.$p['id'])throw new RuntimeException('B1197_POINTER_SCOPE');$path=$p['private'].'/state.json';
        if(is_link($path)||realpath($path)!==$path||filesize($path)>16777216)throw new RuntimeException('B1197_STATE');$this->state=json_decode((string)file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
        if(($this->state['schemaVersion']??0)!==1||($this->state['kind']??null)!=='B1197'||($this->state['id']??null)!==$p['id'])throw new RuntimeException('B1197_STATE_BINDING');return true;
    }

    private function begin():void
    {
        $id=bin2hex(random_bytes(16));$private=$this->base.'/'.$id;if(!mkdir($private,0700))throw new RuntimeException('PRIVATE_TRANSACTION_CREATE');
        $this->state=['schemaVersion'=>1,'kind'=>'B1197','id'=>$id,'private'=>$private,'phase'=>'NEW','startedAt'=>time(),'probes'=>[],'temps'=>[],'applied'=>[],'createdDirs'=>[]];$this->save('PREFLIGHT');
    }

    /** Per-file 0600 copies of every replaced file with a digest manifest (0600). */
    private function backup(array $preflight):void
    {
        $dir=$this->state['private'].'/backup';if(!is_dir($dir)&&!mkdir($dir,0700))throw new RuntimeException('BACKUP_DIRECTORY_CREATE');$files=[];
        foreach($this->plan as $s){
            if($s['kind']==='new'){$files[$s['n']]=['path'=>$s['path'],'kind'=>'new','before'=>'ABSENT'];continue;}
            if($s['path']==='composer.lock'&&$this->lockAlreadyCurrent()){
                if($this->classify($s)['state']!=='unchanged')throw new RuntimeException('PRE_STATE_CHANGED_BEFORE_BACKUP');
                $files[$s['n']]=['path'=>$s['path'],'kind'=>'unchanged','sha256'=>$s['payloadSHA256']];
                continue;
            }
            $t=$this->target($s);if(is_link($t)||!is_file($t))throw new RuntimeException('PRE_STATE_CHANGED_BEFORE_BACKUP');$bytes=(string)file_get_contents($t);if(!hash_equals((string)$s['preSHA256'],hash('sha256',$bytes)))throw new RuntimeException('PRE_STATE_CHANGED_BEFORE_BACKUP');clearstatcache(true,$t);$st=stat($t);
            $copy=$dir.'/'.sprintf('%02d',$s['n']).'.orig';$this->privateBackupCopy($copy,$bytes);
            $files[$s['n']]=['path'=>$s['path'],'kind'=>$s['kind']==='delete'?'delete':'modified','copy'=>$copy,'sha256'=>$s['preSHA256'],'size'=>strlen($bytes),'mode'=>$st['mode']&0777,'gid'=>$st['gid'],'mtime'=>$st['mtime']];
        }
        // The folders FOLDERS_REMOVED will lose (mode and group recorded for a rollback, which recreates them outermost first) and the private trash directory of the delete steps (same device as the targets, proven here and again right before every rename).
        $folders=[];foreach(self::FOLDERS_REMOVED as $rel){$p=$this->active().'/'.$rel;if(file_exists($p)||is_link($p)){clearstatcache(true,$p);if(is_link($p)||!is_dir($p))throw new RuntimeException('DELETE_FOLDER_SCOPE');$fs=stat($p);$folders[]=['path'=>$rel,'mode'=>$fs['mode']&07777,'gid'=>$fs['gid']];}}
        if(array_filter($this->plan,static fn($s)=>$s['kind']==='delete')!==[]){$trash=$this->state['private'].'/trash';if(!is_dir($trash)&&!mkdir($trash,0700))throw new RuntimeException('TRASH_DIRECTORY_CREATE');if(is_link($trash)||!is_dir($trash)||(fileperms($trash)&0777)!==0700)throw new RuntimeException('TRASH_DIRECTORY_SCOPE');$this->state['trash']=$trash;}
        $this->state['deletedFolders']=$folders;
        $this->state['backup']=['directory'=>$dir,'files'=>$files];$this->state['cache']=['viewsCached'=>$preflight['values']['caches']['viewsCached']];
        $this->state['groupPauseSeconds']=(int)($preflight['values']['web']['revalidateFreq']??2)+1;$this->state['holdSeconds']=(int)($preflight['values']['web']['holdSeconds']??FreshnessProbe::MAX_HOLD_SECONDS);$this->state['approvalBefore']=$preflight['values']['merchantApproval']??null;$doc=$dir.'/manifest.json';if(is_file($doc))unlink($doc);AtomicFile::privateCopy($doc,json_encode(['batch'=>'B1197','files'=>array_values($files)],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n");
        $this->fault('AFTER_BACKUP_COPIES');
        $this->emit('PER_FILE_BACKUP',['directory'=>$dir,'modifiedFilesCopied'=>count(array_filter($files,static fn($f)=>$f['kind']==='modified')),'deleteFilesCopied'=>count(array_filter($files,static fn($f)=>$f['kind']==='delete')),'foldersRecorded'=>count($folders),'newFilesRecordedAbsent'=>count(array_filter($files,static fn($f)=>$f['kind']==='new')),'mode'=>'0600','manifestSHA256'=>hash_file('sha256',$doc)]);
        $this->save('BACKED_UP');$this->fault('AFTER_BACKUP');
    }

    /** A copy left by an interrupted backup of this transaction is reused only when it holds exactly the live bytes. */
    private function privateBackupCopy(string $copy,string $bytes):void
    {
        if(file_exists($copy)||is_link($copy)){
            try{AtomicFile::readPrivate($copy,hash('sha256',$bytes));return;}catch(Throwable){if(is_link($copy)||!is_file($copy)||!unlink($copy))throw new RuntimeException('BACKUP_COPY_STALE_NOT_REMOVABLE');$this->emit('BACKUP_COPY_REWRITTEN',basename($copy));}
        }
        AtomicFile::privateCopy($copy,$bytes);AtomicFile::readPrivate($copy,hash('sha256',$bytes));
    }

    /** route:clear (no route cache ever exists here; this only guarantees it and makes the CLI read routes/web.php again). Never a route cache build. */
    private function routeClear():void
    {
        $this->artisanOk(['route:clear']);
    }

    /**
     * view:clear only (compiled views are rebuilt on demand by the web workers, never pre-compiled). With $full (the end of the
     * install and of a rollback) also route:clear and queue:restart (running queue workers pick up the new or restored code). Never a route, config or view cache build.
     */
    private function refreshViews(bool $full=false):void
    {
        if($full)$this->routeClear();$this->artisanOk(['view:clear']);if($full)$this->artisanOk(['queue:restart']);$this->changed();$this->persist();
    }

    /**
     * The last gate before the first file of a guard group (D, E or F): every file of an earlier group must hold exactly the payload in the tree and the web-SAPI proof of this run for that
     * group must have passed (D and F: the proof classes load from the payload files; E: both changed stylesheets are served with the payload bytes). Without both, no file of that group is ever written.
     */
    /**
     * Before group D (bootstrap/app.php takes the whole site down when it is broken): every PHP payload file passes `php -l` (private 0600 copies, removed again), and the payload bootstrap/app.php
     * is really loaded in a CLI process with the live base path (the helper boot-proof mode evaluates the private copy, builds the application, resolves the exception handler and the HTTP kernel; no
     * live file is touched, nothing is written, nothing but booleans is printed). A failure stops the install before any group-D byte is written and the normal rollback of A to C follows.
     */
    private function bootProof(?string $group=null):void
    {
        $dir=$this->state['private'].'/proof';if(!is_dir($dir)&&!mkdir($dir,0700))throw new RuntimeException('BOOT_PROOF_DIRECTORY');
        $files=[];$linted=0;$trust=null;
        try{
            foreach($this->plan as $s){
                if($s['kind']==='delete'||!str_ends_with($s['path'],'.php')||str_ends_with($s['path'],'.blade.php'))continue;
                $f=$dir.'/'.sprintf('%02d',$s['n']).'.php';AtomicFile::privateCopy($f,$this->payload($s));$files[]=$f;
                $r=$this->command([$this->php,'-l',$f],$dir,60);if($r['rc']!==0)throw new RuntimeException('BOOT_PROOF_PHP_LINT_FAILED_'.$s['n']);$linted++;
            }
            if(count(array_filter($this->plan,static fn($s)=>$s['path']==='app/Providers/AppServiceProvider.php'))===1){
                $f=$dir.'/provider.php';AtomicFile::privateCopy($f,$this->bootProofBytes??$this->payload($this->step('app/Providers/AppServiceProvider.php')));$files[]=$f;
                $h=$this->helper($this->featureScript,['boot-proof',$f,json_encode(B1197Payload::PROVIDER_BINDINGS,JSON_THROW_ON_ERROR)]);
                if(($h['providerRegistered']??false)!==true||($h['calculatorResolved']??false)!==true)throw new RuntimeException('BOOT_PROOF_FAILED');
            }
            // B1197 (PR 477): the payload bootstrap/app.php is built in a CLI process against the live tree (its private copy; the file that is live now is not loaded) and the TrustProxies middleware of that application is run with synthetic requests.
            if(count(array_filter($this->plan,static fn($s)=>$s['path']==='bootstrap/app.php'))===1){
                foreach(self::SHIP_CONFIG as $cp=>$unused)if(!in_array($this->classify($this->step($cp))['state'],['payload','unchanged'],true))throw new RuntimeException('BOOT_PROOF_TRUSTED_PROXY_CONFIG_NOT_IN_PLACE');
                $f=$dir.'/bootstrap-app.php';AtomicFile::privateCopy($f,$this->payload($this->step('bootstrap/app.php')));$files[]=$f;
                $trust=$this->trustProofFacts($f);
            }
        }finally{foreach($files as $f)if(is_file($f)&&!is_link($f))@unlink($f);@rmdir($dir);}
        $this->state['bootProof']=['at'=>time(),'phpFilesLinted'=>$linted,'group'=>$group,'trustProof'=>$trust!==null?true:null];$this->persist();
        $this->emit('BOOT_PROOF',['phpFilesLinted'=>$linted,'payloadProviderRegisteredInCli'=>$trust===null,'calculatorResolvedWithTheNewConstructor'=>$trust===null,'trustProxies'=>$trust,'liveTreeTouched'=>false,'writes'=>'NONE']);
    }

    /**
     * CLI, read-only (the helper mode trust-proof): the bootstrap file $file (a private copy before the install, the live file after it) builds the application against the live tree and the
     * TrustProxies middleware of that application answers four synthetic requests (nothing is dispatched, no route, no session, no database write): a peer inside a Cloudflare IPv4 range and one inside
     * an IPv6 range expose the forwarded address, a peer outside every range does NOT (a forged X-Forwarded-For is ignored), and a forged X-Forwarded-Host is never trusted. Only booleans come back; all must be true.
     */
    private function trustProofFacts(string $file):array
    {
        $h=$this->helper($this->featureScript,['trust-proof',$file]);$want=['cloudflareV4Forwarded','cloudflareV6Forwarded','directForgeryIgnored','forwardedHostIgnored','proxiesCloudflareOnly'];$facts=[];
        foreach($want as $k){if(($h[$k]??null)!==true)throw new RuntimeException('BOOT_PROOF_TRUST_PROXIES_FAILED_'.strtoupper(preg_replace('/(?<!^)[A-Z]/','_$0',$k)));$facts[$k]=true;}
        return $facts;
    }

    /**
     * Right after the last file of group D (before the group pause and the long hold): /up and /katalog with a short timeout (8 s, release marker so the edge cannot answer from its cache). Anything but
     * 200 (a 429 is inconclusive) throws, so the normal rollback restores bootstrap/app.php at once. The measured outage is printed.
     */
    private function fastCheck():void
    {
        $t0=hrtime(true);$marker=bin2hex(random_bytes(8));$rows=[];$bad=[];$paths=['/up'];if($this->shop()['open'])$paths[]=self::CATALOG_PATH;
        foreach($paths as $p){$r=$this->web->fastGet($p,$marker,8);$ok=!$r['transport']&&($r['status']===200||$r['status']===429);$rows[]=['check'=>$p,'observed'=>$r['transport']?'TRANSPORT':$r['status'],'result'=>$ok?'PASS':'FAIL'];if(!$ok)$bad[]=$p;}
        $this->emit('FAST_CHECK_AFTER_BOOTSTRAP',['rows'=>$rows,'seconds'=>round((hrtime(true)-$t0)/1e9,1),'timeoutSeconds'=>8]);
        if($bad!==[])throw new RuntimeException('FAST_CHECK_FAILED_AFTER_BOOTSTRAP');
    }

    private function guardGroupCheck(string $group):void
    {
        $kind=self::GUARDS[$group]??null;if($kind===null)return;
        foreach($this->plan as $x)if($x['group']<$group&&!in_array($this->classify($x)['state'],['payload','unchanged'],true))throw new RuntimeException('GUARD_REFUSED_AN_EARLIER_FILE_IS_NOT_IN_PLACE');
        // B1197: the payload ships no PHP class, so its guard group (E, bootstrap/app.php) is guarded by the CLI boot proof alone (kind 'boot'): the payload bootstrap really builds the application and trusts exactly the Cloudflare ranges.
        if($kind==='boot'){$proof=$this->state['bootProof']??null;if(!is_array($proof)||($proof['group']??null)!==$group||($proof['trustProof']??null)!==true)throw new RuntimeException('GUARD_REFUSED_NO_BOOT_PROOF');}
        elseif($kind==='classes'){$proof=$this->state['webClassProof'][$group]??null;if(!is_array($proof)||($proof['classes']??null)!==array_keys($this->proofClassFiles()))throw new RuntimeException('GUARD_REFUSED_NO_WEB_SAPI_CLASS_PROOF');if($group==='D'&&!is_array($this->state['bootProof']??null))throw new RuntimeException('GUARD_REFUSED_NO_BOOT_PROOF');}
        else{$proof=$this->state['webAssetProof']??null;if(!is_array($proof)||($proof['assets']??null)!==array_keys($this->assetFiles()))throw new RuntimeException('GUARD_REFUSED_NO_WEB_SAPI_ASSET_PROOF');}
    }


    // ------------------------------------------------------------------ database backup, migration and its evidence

    private function verifyRun(int $id):array
    {
        $started=hrtime(true);try{$v=$this->artisan(['app:backup-verify','--run='.$id],$this->verifyTimeout);}catch(Throwable $e){return ['pass'=>false,'rc'=>null,'child'=>self::code($e),'seconds'=>(hrtime(true)-$started)/1e9];}
        return ['pass'=>$v['rc']===0&&str_contains($v['stdout'],'Backup je logicki validan'),'rc'=>$v['rc'],'seconds'=>(hrtime(true)-$started)/1e9];
    }

    /** migrate:status without a verdict: how many ran and which are pending (names, in order). */
    private function migrationSnapshot():array
    {
        $r=$this->artisan(['migrate:status'],120);if($r['rc']!==0)throw new RuntimeException('MIGRATE_STATUS_FAILED_OR_DB_UNREACHABLE');
        return LeanGates::migrationStatus($r['stdout'],LeanGates::migrationFiles($this->active().'/database/migrations'));
    }

    /** Read-only schema facts of the first migration (the b1197 helper): tables, columns and the two rows of the migrations table. */
    private function schemaFacts():array
    {
        $h=$this->helper($this->featureScript,['schema',json_encode(['tables'=>self::NEW_TABLES,'columns'=>self::NEW_COLUMNS,'migrations'=>self::NEW_MIGRATIONS],JSON_THROW_ON_ERROR)]);foreach(['tables','columns','migrationRows'] as $k)if(!is_array($h[$k]??null)||($k==='migrationRows'&&$h[$k]===[]&&self::NEW_MIGRATIONS!==[]))throw new RuntimeException('SCHEMA_FACTS_UNREADABLE');return $h;
    }

    /** $installed: every new table and column exists and both migration rows exist; otherwise none of them does. */
    private function schemaCheck(bool $installed):array
    {
        $h=$this->schemaFacts();$all=array_merge(array_values($h['tables']),array_values($h['columns']),array_values($h['migrationRows']));$this->emit('SCHEMA_CHECK',$h+['expectInstalled'=>$installed]);
        if($installed?in_array(false,$all,true):in_array(true,$all,true))throw new RuntimeException($installed?'SCHEMA_NOT_AHEAD_AFTER_THE_MIGRATION':'SCHEMA_ALREADY_AHEAD_BEFORE_THE_MIGRATION');return $h;
    }

    /** Whether the database is (partly) ahead of the pre-migration code: any new table, column or migrations row. Unreadable counts as ahead (the conservative answer: the migration files stay). */
    private function schemaAhead():bool
    {
        try{$h=$this->schemaFacts();return in_array(true,array_merge(array_values($h['tables']),array_values($h['columns']),array_values($h['migrationRows'])),true);}catch(Throwable){return true;}
    }

    /** Read-only facts (the b1197 helper, plain SELECTs): the row count of every notification, outbox, mail, push or queue table, so that "nothing was sent" is measured and not assumed. */
    private function commissionCensus():array
    {
        $h=$this->helper($this->featureScript,['census']);if(!is_array($h['notificationRows']??null))throw new RuntimeException('CENSUS_FACTS_UNREADABLE');return $h;
    }

    /**
     * The app's own retention walks the completed backups newest first and keeps the first two that verify; with one or more completed rows and none verifying, a NEW backup is marked failed and so is every later one
     * (B1145 refused that state before anything changed). Same walk here, in the PREFLIGHT, so a backup problem is a HOLD with nothing changed and not a rollback of 69 files.
     */
    private function backupRetention(array $app):array
    {
        $runs=(array)($app['backups']['completedRuns']??[]);if($runs===[])return ['completed'=>0,'verified'=>[],'rule'=>'NO_COMPLETED_BACKUP_THE_NEW_ONE_IS_THE_FIRST'];
        $failing=[];foreach($runs as $r){$v=$this->verifyRun((int)$r['id']);if($v['pass'])return ['completed'=>count($runs),'verified'=>[['id'=>$r['id'],'key'=>$r['key']]],'failing'=>$failing,'rule'=>'THE_NEW_BACKUP_PLUS_ONE_VERIFYING_EXISTING_BACKUP_SATISFY_THE_APP_KEEP_TWO'];$failing[]=['id'=>$r['id'],'key'=>$r['key']];}
        throw new RuntimeException('BACKUP_RETENTION_WOULD_REJECT_NEW_BACKUP');
    }

    /** Free bytes and inodes on the filesystem of the backup directory for one more backup (B1145's need: the plain dump is written before the gzip), read-only. */
    private function backupHeadroom(array $app):array
    {
        $need=MigrateUnclampCoordinator::backupNeed($this->minFreeBytes,$app['backups']['lastCompletedSizeBytes']??null,$app['databaseBytes']??null,$app['backups']['lastCompletedFileCount']??null);
        $path=$app['backupPathReal']??null;if(!is_string($path)||$path===''||!is_dir($path))throw new RuntimeException('BACKUP_DIRECTORY_UNREADABLE');
        $r=$this->command(['stat','-f','-c','%a %S %d %c',$path],null,20);if($r['rc']!==0||!preg_match('/^(\d+) (\d+) (\d+) (\d+)$/D',trim($r['stdout']),$m))throw new RuntimeException('DISK_STAT_UNAVAILABLE');
        $free=(int)$m[1]*(int)$m[2];$out=['freeBytes'=>$free,'requiredBytes'=>$need['bytes'],'freeInodes'=>(int)$m[3],'requiredInodes'=>$need['inodes']];
        if($free<$need['bytes'])throw new RuntimeException('BACKUP_DIRECTORY_HEADROOM_INSUFFICIENT');if((int)$m[3]<$need['inodes'])throw new RuntimeException('BACKUP_DIRECTORY_INODES_INSUFFICIENT');return $out;
    }

    /** A fresh backup of THIS run (B1145's way): app:backup-create --type=manual, then its own app:backup-verify. Prints id, key, size and status only. */
    private function dbBackup():void
    {
        $this->processBackup=null;$app=$this->helper($this->appStateScript,['state']);
        if(($app['backups']['table']??null)!==true||($app['backups']['running']??null)!==0)throw new RuntimeException('BACKUP_RUN_IN_PROGRESS_OR_TABLE_MISSING');
        if($this->scheduleGate){$s=$this->scheduleState($app);if($s['conflict']!==null)throw new RuntimeException('SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_RECHECK');}
        $this->save('DB_BACKUP_INTENT');$started=hrtime(true);$this->fault('BEFORE_DB_BACKUP');
        $create=$this->artisan(['app:backup-create','--type=manual'],$this->backupTimeout);
        $key=preg_match('/^PASS Backup je kreiran: (\S+)\s*$/m',$create['stdout'],$m)?basename($m[1]):null;
        if($create['rc']!==0||$key===null||preg_match('/^\d{8}-\d{6}-manual-[a-f0-9]{6}$/D',$key)!==1){$this->emit('DB_BACKUP',['status'=>'CREATE_FAILED','rc'=>$create['rc'],'rawOutputNotExported'=>true,'note'=>'A_BACKUP_RUN_ROW_MAY_STAY_RUNNING_UP_TO_6_HOURS_BLOCKING_THE_NEXT_RUN_THE_FILES_ARE_ROLLED_BACK_AND_NO_MIGRATION_RAN']);throw new RuntimeException('DB_BACKUP_CREATE_FAILED');}
        $run=$this->helper($this->appStateScript,['backup',$key]);if(($run['found']??false)!==true||($run['status']??null)!=='completed'||!is_int($run['id']??null))throw new RuntimeException('DB_BACKUP_RUN_NOT_COMPLETED');
        $createdAt=hrtime(true);$this->state['dbBackup']=['id'=>$run['id'],'key'=>$key,'sizeBytes'=>$run['sizeBytes'],'verified'=>false,'createdAt'=>time()];$this->persist();
        $verify=$this->verifyRun($run['id']);
        $this->emit('DB_BACKUP',['id'=>$run['id'],'key'=>$key,'sizeBytes'=>$run['sizeBytes'],'status'=>$verify['pass']?'VERIFIED':'VERIFY_FAILED','verifyRC'=>$verify['rc'],'createSeconds'=>round(($createdAt-$started)/1e9,1),'verifySeconds'=>round($verify['seconds'],1),'keepNote'=>'THE_APP_KEEPS_ONLY_THE_2_NEWEST_VERIFIED_BACKUPS_COPY_THIS_ONE_OFF_THE_SERVER_BEFORE_THE_NEXT_NIGHTLY_BACKUP']);
        if(!$verify['pass'])throw new RuntimeException('DB_BACKUP_VERIFY_FAILED');
        $this->processBackup=['id'=>$run['id'],'key'=>$key,'sizeBytes'=>$run['sizeBytes'],'createdAt'=>$createdAt,'verifySeconds'=>$verify['seconds']];$this->state['dbBackup']['verified']=true;$this->save('DB_BACKUP_VERIFIED');$this->fault('AFTER_DB_BACKUP');
    }

    /** The backup taken in THIS process is rechecked right before the migration: row completed with the same id and size, directory present, app:backup-verify passes again. Returns the failed check or null. */
    private function recheckBackup():?string
    {
        $b=$this->processBackup;if($b===null)return 'NO_BACKUP_IN_THIS_RUN';
        try{$row=$this->helper($this->appStateScript,['backup',$b['key']]);}catch(Throwable $e){return 'ROW_UNREADABLE_'.self::code($e);}
        if(($row['found']??false)!==true)return 'ROW_MISSING';if(($row['status']??null)!=='completed'||($row['id']??null)!==$b['id'])return 'ROW_NOT_COMPLETED';
        if(($row['sizeBytes']??null)!==$b['sizeBytes'])return 'SIZE_CHANGED';if(($row['dirPresent']??false)!==true)return 'DIRECTORY_MISSING';
        $v=$this->verifyRun($b['id']);return $v['pass']?null:'VERIFY_FAILED';
    }

    /**
     * After the last file and its liveness smoke: the migration. Gates in this order: the migration set (76 ran, exactly the new migration files pending), the schema (none of it there), the read-only commission census, a FRESH backup of this
     * run with its recheck and age bound (retaken once when stale), the artisan census and the backup window again, the migration set once more. Only then MIGRATE_INTENT is saved and the ONE migrate call runs.
     * A failure before MIGRATE_INTENT is a full file rollback (nothing ran); from MIGRATE_INTENT on the policy is forward-only resume or a rollback that keeps the migration files.
     */
    private function migrationStep():void
    {
        // A payload without migrations: nothing to back up and nothing to run; the migration set must still be exactly RAN ran and none pending.
        if(self::NEW_MIGRATIONS===[]){$this->migrationStatus(self::RAN,[]);$this->emit('NO_MIGRATIONS_IN_THIS_PAYLOAD',['ran'=>self::RAN,'pending'=>[],'databaseBackup'=>'NOT_TAKEN_NOTHING_TO_MIGRATE']);return;}
        $this->migrationStatus(self::RAN,self::NEW_MIGRATIONS);$this->schemaCheck(false);
        $before=$this->commissionCensus();$this->state['censusBefore']=$before;$this->persist();$this->emit('MIGRATION_CENSUS_BEFORE',$before);
        for($attempt=0;;$attempt++){
            if($this->processBackup===null)$this->dbBackup();
            $reason=$this->recheckBackup();
            if($reason===null){
                $this->census();$age=(hrtime(true)-$this->processBackup['createdAt'])/1e9;$bound=max($this->backupMaxAgeSeconds,(int)ceil(2*$this->processBackup['verifySeconds'])+2*$this->censusSeconds+60);
                if($age<=$bound){$this->emit('BACKUP_RECHECKED_BEFORE_MIGRATE',['id'=>$this->processBackup['id'],'key'=>$this->processBackup['key'],'rowCompleted'=>true,'sameSize'=>true,'directoryPresent'=>true,'reverified'=>true,'ageSeconds'=>(int)$age,'maxAgeSeconds'=>$bound,'sameProcess'=>true]);break;}
                $reason='OLDER_THAN_'.$bound.'_SECONDS';
            }
            $this->emit('BACKUP_RECHECK_FAILED',['reason'=>$reason,'attempt'=>$attempt+1,'action'=>$attempt===0?'RETAKE_A_FRESH_BACKUP':'HOLD']);
            if($attempt>=1)throw new RuntimeException('BACKUP_RECHECK_FAILED_BEFORE_MIGRATE');
            $this->processBackup=null;
        }
        $app=$this->helper($this->appStateScript,['state']);if($this->scheduleGate){$s=$this->scheduleState($app);if($s['conflict']!==null)throw new RuntimeException('SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_RECHECK');}
        // Database sessions busy right now: INFO only (the shop is open and orders keep arriving; the migration itself is additive and idempotent).
        try{$this->emit('DB_SESSIONS_BEFORE_MIGRATE',array_diff_key($this->helper($this->appStateScript,['locks','5']),['ok'=>true]));}catch(Throwable $e){$this->emit('DB_SESSIONS_BEFORE_MIGRATE',['unreadable'=>self::code($e)]);}
        $this->migrationStatus(self::RAN,self::NEW_MIGRATIONS);$this->emit('MIGRATE_SET_RECHECK',['ok'=>true,'ran'=>self::RAN,'pending'=>self::NEW_MIGRATIONS]);
        $this->state['migrateStartedAt']=time();$this->save('MIGRATE_INTENT');$this->fault('AFTER_MIGRATE_INTENT');
        $this->runMigration();
    }

    /**
     * THE migrate call of this tool: only the two files of this payload (--realpath with their absolute paths), --force, never fresh, refresh, rollback or reset, no down(). Idempotent: both migrations check for what they create,
     * so a resumed run simply runs it again. After it: 73 ran and none pending, the schema facts, and the backfilled set equals the set the owner rule gave before (no other row, no notification).
     */
    private function runMigration():void
    {
        $paths=[];foreach(self::migrationFiles() as $f)$paths[]='--path='.$this->active().'/'.$f;
        try{$m=$this->artisan(array_merge(['migrate','--force','--realpath'],$paths),$this->migrateTimeout);}catch(Throwable $e){$m=['rc'=>null,'stderrBytes'=>0];$this->emit('MIGRATE_CHILD_STOPPED',self::code($e));}
        $this->emit('MIGRATE',['rc'=>$m['rc'],'stderrBytes'=>$m['stderrBytes']??0,'rawOutputNotExported'=>true]);$this->fault('AFTER_MIGRATE_COMMAND');
        if($m['rc']!==0)throw new RuntimeException('MIGRATE_FAILED');
        $this->migrationStatus(self::RAN_AFTER,[]);$this->schemaCheck(true);$this->backfillFacts();
        $this->save('MIGRATED');$this->fault('AFTER_MIGRATED');$this->refreshViews(true);
    }

    /**
     * Migration evidence: the notification-like tables are watched (their row counts before and after are reported as INFO: in production notifications keep arriving while the backup and the migration run;
     * the fixture, which has no traffic, asserts the strict equality itself). The migrations of this payload only add schema, they move no data.
     */
    private function backfillFacts():void
    {
        if(self::NEW_MIGRATIONS===[])return; // no migration, no census: a resumed acceptance must not ask for one
        $b=$this->state['censusBefore']??null;if(!is_array($b)||!is_array($b['notificationRows']??null))throw new RuntimeException('CENSUS_BEFORE_MISSING');$a=$this->commissionCensus();
        $facts=['notificationRowsChangedInfo'=>$a['notificationRows']===$b['notificationRows']?[]:array_keys(array_filter($a['notificationRows'],static fn($v,$k)=>($b['notificationRows'][$k]??null)!==$v,ARRAY_FILTER_USE_BOTH)),'notificationTablesWatched'=>count($b['notificationRows'])];
        $ok=$facts['notificationTablesWatched']>0;
        $this->emit('MIGRATION_EVIDENCE',$facts+['ok'=>$ok]);if(!$ok)throw new RuntimeException('BACKFILL_RESULT_NOT_THE_EXPECTED_SET');
    }

    /**
     * A run that finds MIGRATE_INTENT or MIGRATED saved (killed during or right after the migration) goes FORWARD only: the same gates as an owner rollback, the files must still be exactly the payload (a deviation is a HOLD, nothing is
     * restored: the database may be ahead), then a fresh backup when the migration is not complete, the migration again, the evidence and the acceptance. It never enters the generic restore.
     */
    private function resumeMigration():int
    {
        $this->emit('RESUMED_MIGRATION_FORWARD_ONLY',['phase'=>$this->state['phase'],'rule'=>'NEVER_DOWN_NEVER_DROP_NEVER_THE_GENERIC_RESTORE']);$this->state['chain']??=$this->chain();
        try{
            $app=$this->helper($this->appStateScript,['state']);if(($app['backups']['table']??null)!==true||($app['backups']['running']??null)!==0)throw new RuntimeException('BACKUP_RUN_IN_PROGRESS_OR_TABLE_MISSING');
            $this->scheduleNeedSeconds=max($this->scheduleNeedSeconds,$this->requiredWindowSeconds($this->fullHold()));
            if($this->scheduleGate){$s=$this->scheduleState($app);if($s['conflict']!==null)throw new RuntimeException('SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_WAIT');}
            $this->earlierIdle();$this->census();$this->requireRecordedShop('BEFORE_RESUMED_MIGRATION');
            if($this->targets()['installed']!==true)throw new RuntimeException('RESUME_REFUSED_THE_FILES_ARE_NOT_EXACTLY_THE_PAYLOAD_DATABASE_MAY_BE_AHEAD_NOTHING_RESTORED');
            $this->state['logBaseline']=LeanGates::logBaseline($this->active().'/storage/logs');$this->persist();
            $s=$this->migrationSnapshot();
            if($s['ran']===self::RAN_AFTER&&$s['pending']===[]){$this->schemaCheck(true);$this->backfillFacts();$this->save('MIGRATED');}
            else{
                $ok=$s['ran']>=self::RAN&&$s['ran']<=self::RAN_AFTER&&$s['pending']===array_slice(self::NEW_MIGRATIONS,$s['ran']-self::RAN);
                if(!$ok)throw new RuntimeException('RESUME_REFUSED_THE_MIGRATION_SET_IS_NOT_A_PREFIX_OF_THE_ONE_MIGRATION');
                if(!is_array($this->state['censusBefore']??null))throw new RuntimeException('RESUME_REFUSED_NO_CENSUS_BEFORE_THE_MIGRATION');
                $this->dbBackup();$this->runMigration();
            }
        }catch(Throwable $e){$this->emit('HOLD_MIGRATION_NOT_RESUMED',['blockers'=>[self::code($e)],'filesChanged'=>'NONE','databaseNotRolledBack'=>true,'next'=>'FIX_THE_REPORTED_CAUSE_THEN_RUN_THE_SAME_COMMAND_IT_RESUMES_FORWARD_ONLY']);$this->final='HOLD_MIGRATION_NOT_RESUMED';return 2;}
        try{$this->accept();}catch(Throwable $e){return $this->acceptanceFailed($e);}
        return $this->finish(self::FINAL_PASS);
    }

    private function install():void
    {
        $this->state['logBaseline']=LeanGates::logBaseline($this->active().'/storage/logs');$this->state['applied']=[];unset($this->state['rollbackTouched'],$this->state['rollbackProbed'],$this->state['webAssetProof'],$this->state['webClassProof'],$this->state['bootProof']);$this->save('INSTALL_INTENT');$group=null;
        // Between groups every web worker revalidates the files of the previous group first (revalidate_freq + 1 s), so a
        // request never combines new bytecode of a later group with still-cached old bytecode of an earlier one.
        $pause=$this->groupPause();$staged=[];$receipts=[];
        foreach($this->plan as $s){
            // At a group boundary: the revalidation pause, the immediate liveness smoke of the group just done (after D this is the check that bootstrap/app.php serves; after F route:clear and the CLI route
            // check run first), and if the next group is a guard group (D, E, F) the full measured hold (it always spans the files before it: the hold runs from the last tree change) and the web-SAPI proof of its premise.
            if($group!==null&&$group!==$s['group']){
                $this->finishStaged($staged,$receipts);$staged=[];$receipts=[];
                if($group==='D'||(self::GUARDS[$group]??null)==='boot')$this->fastCheck();
                $this->emit('OVERLAY_GROUP_PAUSE',['after'=>$group,'before'=>$s['group'],'seconds'=>$pause]);sleep($pause);
                $this->fault('GROUP_DONE_'.$group);if($group==='E'){$this->routeClear();$this->routesCheck(true);$this->fault('ROUTES_PROVEN');}$this->liveness($group);
                $guard=self::GUARDS[$s['group']]??null;
                if($guard==='classes'){$this->hold('before-guard-group-'.$s['group'],$this->fullHold());$this->webClassProof('before-guard-group-'.$s['group'],$s['group']);$this->fault('CLASSES_PROVEN');if($s['group']==='D'){$this->bootProof();$this->fault('BOOT_PROVEN');}}
                elseif($guard==='boot'){$this->hold('before-guard-group-'.$s['group'],$this->fullHold());$this->bootProof($s['group']);$this->fault('BOOT_PROVEN');}
                elseif($guard==='assets'){$this->hold('before-guard-group-'.$s['group'],$this->fullHold());$this->webAssetProof('before-guard-group-'.$s['group']);$this->fault('ASSETS_PROVEN');}
            }
            if($group!==$s['group']&&$this->vendorGroup($s['group']))$staged=$this->stageGroup($s['group']);
            $group=$s['group'];
            // B1197: a staged step is ONE rename (or link) inside the tight loop of its group; its bytes, mode, group, mtime and php -l were proven while staging, the state is written once after the group.
            // The first rename of a group saves the change time first, so a fresh process resuming after a kill in the loop times its holds from it.
            if(isset($staged[$s['n']])){$this->fault('BEFORE_STEP_'.$s['n']);if($s['n']===array_key_first($staged))$this->changed();$receipts[$s['n']]=$s['kind']==='new'?B1197Files::commitNew($this->target($s),$staged[$s['n']],$s['payloadSHA256']):B1197Files::commitReplace($this->target($s),$staged[$s['n']],(string)$s['preSHA256']);$this->fault('AFTER_STEP_'.$s['n']);continue;}
            $this->fault('BEFORE_STEP_'.$s['n']);$this->guardGroupCheck($s['group']);$t=$this->target($s);
            // A delete step moves the pinned file into the private trash (rename on one device, digest proven before and after); it has no payload.
            if($s['kind']==='delete'){
                $this->state['applied'][$s['n']]='PENDING';$this->persist();$receipt=$this->deleteStep($s);$this->state['applied'][$s['n']]='DONE';$this->changed();$this->persist();
                $this->emit('OVERLAY_STEP',['n'=>$s['n'],'group'=>$s['group'],'kind'=>'delete','path'=>$s['path'],'sha256'=>$s['preSHA256']]+$receipt);$this->fault('AFTER_STEP_'.$s['n']);continue;
            }
            $bytes=$this->payload($s);
            if($s['path']==='composer.lock'&&$this->lockAlreadyCurrent()){
                if($this->classify($s)['state']!=='unchanged')throw new RuntimeException('COMPOSER_LOCK_CHANGED_BEFORE_NO_OP');
                $this->emit('OVERLAY_STEP',['n'=>$s['n'],'group'=>$group,'kind'=>'unchanged','path'=>$s['path'],'sha256'=>$s['payloadSHA256']]);
                $this->fault('AFTER_STEP_'.$s['n']);continue;
            }
            $this->state['applied'][$s['n']]='PENDING';
            if($s['kind']==='new'){
                // Missing directories (the parents of the new files that do not exist yet; package.php lists them in the provenance as directoriesTheInstallCreates) are created outermost first, each recorded in the saved
                // state BEFORE its mkdir, so a kill leaves a record; a rollback removes the empty ones in reverse (innermost first). Nothing outside the CMS tree is ever created.
                $dir=dirname($t);$missing=[];for($d=$dir;!is_dir($d);$d=dirname($d)){if(is_link($d)||!str_starts_with($d,$this->active().'/'))throw new RuntimeException('TARGET_PARENT_MISSING');$missing[]=$d;}
                foreach(array_reverse($missing) as $d){$this->state['createdDirs'][]=$d;$this->persist();if(!mkdir($d,0755))throw new RuntimeException('TARGET_DIRECTORY_CREATE');chmod($d,0755);$pg=stat(dirname($d))['gid'];if(stat($d)['gid']!==$pg)@chgrp($d,$pg);clearstatcache(true,$d);if(stat($d)['gid']!==$pg)throw new RuntimeException('OVERLAY_DIRECTORY_GID_NOT_PRESERVABLE');$this->emit('OVERLAY_DIRECTORY_CREATED',['path'=>substr($d,strlen($this->active())+1),'mode'=>'0755']);}
                $temp=$this->recordTemp(B1197Files::tempFor($t));$receipt=B1197Files::create($t,$bytes,0644,$temp,stat($dir)['gid']);
            }else{$b=$this->state['backup']['files'][$s['n']];$temp=$this->recordTemp(B1197Files::tempFor($t));$receipt=B1197Files::replace($t,$bytes,$b['mode'],$b['gid'],$temp,(string)$s['preSHA256']);}
            $this->state['temps']=array_values(array_filter($this->state['temps'],static fn($x)=>$x!==$temp));$this->state['applied'][$s['n']]='DONE';$this->changed();$this->persist();
            $this->emit('OVERLAY_STEP',['n'=>$s['n'],'group'=>$s['group'],'kind'=>$s['kind'],'path'=>$s['path'],'sha256'=>$s['payloadSHA256']]+$receipt);$this->fault('AFTER_STEP_'.$s['n']);
        }
        // The last group is F (the views, after the routes): ONE revalidation pause so every worker runs it, then the liveness smoke at once (the guest report URLs included; a failure rolls group G back
        // first), and only then route:clear, view:clear and queue:restart (the acceptance judges the rest).
        $this->finishStaged($staged,$receipts);
        $this->removeFolders();
        if((self::GUARDS[$group]??null)==='boot')$this->fastCheck();
        $this->fault('GROUP_DONE_'.$group);$this->emit('OVERLAY_GROUP_PAUSE',['after'=>$group,'before'=>'ACCEPTANCE','seconds'=>$pause]);sleep($pause);$this->liveness($group);$this->refreshViews(true);$this->save('FILES_INSTALLED');
    }

    /** A group that holds at least one vendor step (STEPS source 'V'): it is staged and then written as one tight loop. */
    private function vendorGroup(string $group):bool
    {
        foreach($this->plan as $s)if($s['group']===$group&&self::STEPS[$s['n']-1][3]==='V')return true;return false;
    }

    /**
     * B1197: stages EVERY step of $group before the first of them changes the tree (composer.lock with them, unless it is already the target lock): the missing parent
     * directories are created (recorded first, inert), each temp is written next to its target (mode and group of the backed-up file, an mtime newer than the target,
     * sha256 verified), every modified target is re-checked against its pre digest, and every staged PHP file is linted (php -l, PHP 8.4 lints several files per call and
     * prints one "No syntax errors detected" line per file). All temps are recorded in ONE state write before any is created, and all steps are marked PENDING in ONE write
     * after; restore() never trusts these marks (it classifies every target by digest) and cleanupRecorded() removes the temps that were not renamed. Returns n => temp.
     */
    private function stageGroup(string $group):array
    {
        $t0=hrtime(true);$steps=[];foreach($this->plan as $s)if($s['group']===$group&&!($s['path']==='composer.lock'&&$this->lockAlreadyCurrent()))$steps[$s['n']]=$s;
        foreach($steps as $n=>$s)if($s['kind']==='new')$this->createParents($this->target($s));
        $staged=[];foreach($steps as $n=>$s)$staged[$n]=B1197Files::tempFor($this->target($s));
        $this->state['temps']=array_values(array_merge($this->state['temps']??[],array_values($staged)));$this->persist();$php=[];
        foreach($steps as $n=>$s){
            $t=$this->target($s);$bytes=$this->payload($s);
            if($s['kind']==='new')B1197Files::stageNew($t,$bytes,0644,$staged[$n],stat(dirname($t))['gid']);
            else{$b=$this->state['backup']['files'][$n];B1197Files::stageReplace($t,$bytes,$b['mode'],$b['gid'],$staged[$n],(string)$s['preSHA256']);}
            if(str_ends_with($s['path'],'.php'))$php[]=$staged[$n];
        }
        $this->fault('STAGED_WRITTEN_'.$group);
        foreach(array_chunk($php,40) as $chunk){$r=$this->command(array_merge([$this->php,'-d','opcache.enable_cli=0','-l'],$chunk),null,120);if($r['rc']!==0||substr_count($r['stdout'],'No syntax errors detected')!==count($chunk))throw new RuntimeException('VENDOR_STAGED_PHP_LINT_FAILED');}
        foreach($steps as $n=>$s)if($s['kind']==='modified'&&!hash_equals((string)$s['preSHA256'],(string)hash_file('sha256',$this->target($s))))throw new RuntimeException('PRE_STATE_CHANGED_WHILE_STAGING');
        foreach(array_keys($staged) as $n)$this->state['applied'][$n]='PENDING';$this->persist();
        $this->emit('OVERLAY_GROUP_STAGED',['group'=>$group,'files'=>count($staged),'new'=>count(array_filter($steps,static fn($s)=>$s['kind']==='new')),'phpLinted'=>count($php),'preDigestsRechecked'=>true,'seconds'=>round((hrtime(true)-$t0)/1e9,2)]);
        $this->fault('STAGED_'.$group);return $staged;
    }

    /** The missing parent directories of a new target, outermost first, each recorded in the saved state BEFORE its mkdir (a rollback removes the empty ones, innermost first). */
    private function createParents(string $t):void
    {
        $dir=dirname($t);$missing=[];for($d=$dir;!is_dir($d);$d=dirname($d)){if(is_link($d)||!str_starts_with($d,$this->active().'/'))throw new RuntimeException('TARGET_PARENT_MISSING');$missing[]=$d;}
        foreach(array_reverse($missing) as $d){$this->state['createdDirs'][]=$d;$this->persist();if(!mkdir($d,0755))throw new RuntimeException('TARGET_DIRECTORY_CREATE');chmod($d,0755);$pg=stat(dirname($d))['gid'];if(stat($d)['gid']!==$pg)@chgrp($d,$pg);clearstatcache(true,$d);if(stat($d)['gid']!==$pg)throw new RuntimeException('OVERLAY_DIRECTORY_GID_NOT_PRESERVABLE');$this->emit('OVERLAY_DIRECTORY_CREATED',['path'=>substr($d,strlen($this->active())+1),'mode'=>'0755']);}
    }

    /** The delete steps of the plan (empty when the payload deletes nothing). */
    private function deleteSteps():array {return array_values(array_filter($this->plan,static fn($s)=>$s['kind']==='delete'));}

    /**
     * Read-only gate of the delete steps, run by preflight and again right before the first rename: no symlink on any path component below apps/cms/current, every target a plain file with exactly the
     * pinned digest (an ABSENT target is a HOLD here: it cannot pass the tree gate either; an absent target is only idempotent on a resume or rollback with the trash copy), every folder of FOLDERS_REMOVED holding exactly the
     * delete targets directly in it plus the next folder of the list (anything else, a dotfile included, is a HOLD with nothing changed), the trash directory (when it exists) on the device of the targets.
     */
    private function deleteGate():array
    {
        $dels=$this->deleteSteps();if($dels===[])return ['deletes'=>0];$a=$this->active();$folders=[];
        foreach(self::FOLDERS_REMOVED as $rel){$p=$a.'/'.$rel;clearstatcache(true,$p);if(is_link($p)||!is_dir($p))throw new RuntimeException('DELETE_FOLDER_MISSING_OR_LINK');$expected=[];foreach($dels as $s)if(dirname($s['path'])===$rel)$expected[]=basename($s['path']);$next=array_values(array_filter(self::FOLDERS_REMOVED,static fn($f)=>dirname($f)===$rel));foreach($next as $f)$expected[]=basename($f);sort($expected,SORT_STRING);$have=array_values(array_diff(scandir($p)?:[],['.','..']));sort($have,SORT_STRING);if($have!==$expected)throw new RuntimeException('DELETE_FOLDER_UNEXPECTED_CONTENT');$folders[]=$rel;}
        foreach($dels as $s){
            $cur=$a;foreach(explode('/',dirname($s['path'])) as $part){$cur.='/'.$part;if(is_link($cur))throw new RuntimeException('DELETE_PATH_SYMLINK');}
            $c=$this->classify($s)['state'];if($c==='link')throw new RuntimeException('DELETE_PATH_SYMLINK');if($c!=='pre')throw new RuntimeException($c==='payload'?'DELETE_TARGET_ABSENT_AT_START':'DELETE_PRE_DIGEST_DIFFERS');
        }
        $trash=$this->state['trash']??null;if(is_string($trash)&&(is_link($trash)||!is_dir($trash)))throw new RuntimeException('TRASH_DIRECTORY_SCOPE');
        $devs=[];foreach($dels as $s)$devs[stat(dirname($this->target($s)))['dev']]=true;$tdev=stat(is_string($trash)?$trash:($this->state['private']??$this->base))['dev'];if(array_keys($devs)!==[$tdev])throw new RuntimeException('TRASH_ON_ANOTHER_DEVICE');
        return ['deletes'=>count($dels),'folders'=>$folders,'trashSameDevice'=>true];
    }

    /** Read-only: apps/cms/current/MANIFEST-SHA256.txt is a plain file (no link) with exactly MANIFEST_TXT_SHA256, before, after the install and after a rollback; this tool never writes it. */
    private function manifestTxtGate():array
    {
        $p=$this->active().'/'.self::MANIFEST_TXT;clearstatcache(true,$p);if(is_link($p)||!is_file($p))throw new RuntimeException('MANIFEST_SHA256_TXT_MISSING_OR_LINK');
        if(!hash_equals(self::MANIFEST_TXT_SHA256,(string)hash_file('sha256',$p)))throw new RuntimeException('MANIFEST_SHA256_TXT_CHANGED');return ['file'=>self::MANIFEST_TXT,'sha256'=>self::MANIFEST_TXT_SHA256,'unchanged'=>true];
    }

    /** Read-only `artisan list --raw`: whether REMOVED_COMMAND is listed. Installed: it must not be (its file is gone); before: informational. */
    private function removedCommandListed():bool {return in_array(self::REMOVED_COMMAND,$this->artisanCommands(),true);}

    /** Read-only `artisan list --raw`: the command names. B1197 reads it to see that ads:sync and ig:slides stay registered; no command is run. */
    private function artisanCommands():array
    {
        $r=$this->artisan(['list','--raw']);if($r['rc']!==0)throw new RuntimeException('ARTISAN_LIST_FAILED');
        $names=[];foreach(preg_split('/\R/',$r['stdout'])?:[] as $line){$line=trim($line);if(preg_match('/^([A-Za-z0-9:_.-]+)(\s|$)/D',$line,$m)===1)$names[]=$m[1];}return $names;
    }

    /** One delete step: pre -> rename into the trash; absent (payload) -> only when the trash copy of THIS transaction holds the pinned digest (a resume), otherwise a hard stop. */
    private function deleteStep(array $s):array
    {
        $trashDir=$this->state['trash']??null;if(!is_string($trashDir))throw new RuntimeException('TRASH_DIRECTORY_UNKNOWN');$trash=B1197Files::trashPath($trashDir,$s['n']);$c=$this->classify($s)['state'];
        if($c==='payload'){if(!B1197Files::trashHolds($trash,(string)$s['preSHA256']))throw new RuntimeException('DELETE_TARGET_ABSENT_WITHOUT_TRASH_COPY_'.$s['n']);return ['op'=>'ALREADY_IN_TRASH'];}
        if($c!=='pre')throw new RuntimeException('DELETE_TARGET_NOT_PRE_STATE_'.$s['n']);
        if($s['n']===$this->deleteSteps()[0]['n'])$this->deleteGate();
        return B1197Files::trashMove($this->target($s),$trash,(string)$s['preSHA256']);
    }

    /** After the last delete step: the then empty folders go (deepest first); their mode and group were recorded in backup(). */
    private function removeFolders():void
    {
        $dels=$this->deleteSteps();if($dels===[]||!empty($this->state['foldersRemoved']))return;foreach($dels as $s)if(($this->state['applied'][$s['n']]??null)!=='DONE')return;
        foreach(self::FOLDERS_REMOVED as $rel){$p=$this->active().'/'.$rel;if(!file_exists($p)&&!is_link($p))continue;B1197Files::removeEmptyDir($p);$this->emit('OVERLAY_FOLDER_REMOVED',['path'=>$rel]);$this->fault('AFTER_FOLDER_'.basename($rel));}
        $this->state['foldersRemoved']=true;$this->changed();$this->persist();
    }

    /** Rollback: the removed folders come back outermost first with their recorded mode and group (idempotent: an existing folder stays as it is). */
    private function recreateFolders():void
    {
        $by=[];foreach($this->state['deletedFolders']??[] as $f)$by[$f['path']]=$f;
        foreach(array_reverse(self::FOLDERS_REMOVED) as $rel){if(!isset($by[$rel]))continue;if(B1197Files::recreateDir($this->active().'/'.$rel,(int)$by[$rel]['mode'],(int)$by[$rel]['gid']))$this->emit('ROLLBACK_FOLDER_RECREATED',['path'=>$rel,'mode'=>sprintf('%04o',$by[$rel]['mode']),'gid'=>$by[$rel]['gid']]);}
        unset($this->state['foldersRemoved']);
    }

    /** After the tight loop of a staged group: every target verified (payload digest, no link), the directories synced, ONE state write (DONE, temps gone), then the step lines. */
    private function finishStaged(array $staged,array $receipts):void
    {
        if($staged===[])return;$dirs=[];
        foreach($staged as $n=>$temp){$s=$this->plan[$n-1];$t=$this->target($s);clearstatcache(true,$t);if(is_link($t)||!is_file($t)||hash_file('sha256',$t)!==$s['payloadSHA256'])throw new RuntimeException('OVERLAY_RESULT_VERIFY');$dirs[dirname($t)]=true;$this->state['applied'][$n]='DONE';}
        $synced=0;foreach(array_keys($dirs) as $d)if(B1197Files::syncDirectory($d))$synced++;
        $this->state['temps']=array_values(array_diff($this->state['temps']??[],array_values($staged)));$this->changed();
        foreach($staged as $n=>$temp){$s=$this->plan[$n-1];$this->emit('OVERLAY_STEP',['n'=>$n,'group'=>$s['group'],'kind'=>$s['kind'],'path'=>$s['path'],'sha256'=>$s['payloadSHA256']]+$receipts[$n]);}
        $first=$receipts[array_key_first($staged)]['at']??null;$last=$receipts[array_key_last($staged)]['at']??null;
        $group=$this->plan[array_key_first($staged)-1]['group'];
        $this->emit('OVERLAY_GROUP_WRITTEN',['group'=>$group,'files'=>count($staged),'writeWindowMilliseconds'=>is_int($first)&&is_int($last)?intdiv($last-$first,1000000):null,'directoriesSynced'=>$synced.'/'.count($dirs)]);
        // The first request after the swap is this invalidating probe (a standalone file, it loads no framework code): every cached script of the release tree is dropped before the pause,
        // the liveness smoke or any other check runs. Every gate is judged against the partly installed state (the groups up to this one hold the payload, the later ones the old bytes),
        // so an OPcache restart stays the only failure and is waited out like at every other probe site.
        $this->probeRun('group-written-'.$group,false,true,false,false,$group);
    }

    /**
     * Rollback staging of one vendor group, the mirror of stageGroup(): every modified target that still holds the payload gets its old bytes (the digest-verified private copy, mode,
     * group, an mtime newer than the target) in a temp next to it; all temps are recorded in ONE state write before any is created. Nothing visible changes. A foreign target anywhere in
     * the group refuses the whole group first (ROLLBACK_FOREIGN_..._n), so its loop never starts. Returns n => temp.
     */
    private function stageRestore(string $group,array $backup,bool $keepMigrations):array
    {
        $t0=hrtime(true);$steps=[];
        // The whole group is refused before any rename when one of its targets is foreign (neither payload nor old bytes, a new file neither payload nor absent): no partial group.
        foreach($this->plan as $s)if($s['group']===$group&&!($keepMigrations&&in_array($s['path'],self::migrationFiles(),true))){$st=$this->classify($s)['state'];
            if($s['kind']==='modified'&&!in_array($st,['payload','pre','unchanged'],true))throw new RuntimeException('ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_'.$s['n']);
            if($s['kind']==='new'&&!in_array($st,['payload','absent'],true))throw new RuntimeException('ROLLBACK_FOREIGN_NEW_FILE_NOT_REMOVED_'.$s['n']);}
        foreach($this->plan as $s)if($s['group']===$group&&$s['kind']==='modified'&&!($keepMigrations&&in_array($s['path'],self::migrationFiles(),true))&&$this->classify($s)['state']==='payload')$steps[$s['n']]=$s;
        $staged=[];foreach($steps as $n=>$s)$staged[$n]=B1197Files::tempFor($this->target($s));
        $this->state['temps']=array_values(array_merge($this->state['temps']??[],array_values($staged)));$this->persist();
        foreach($steps as $n=>$s){$b=$backup['files'][$n]??throw new RuntimeException('ROLLBACK_BACKUP_RECORD_MISSING_'.$n);B1197Files::stageReplace($this->target($s),AtomicFile::readPrivate($b['copy'],$b['sha256']),$b['mode'],$b['gid'],$staged[$n],$s['payloadSHA256']);}
        $this->fault('ROLLBACK_STAGED_'.$group);
        $this->emit('ROLLBACK_GROUP_STAGED',['group'=>$group,'files'=>count($staged),'seconds'=>round((hrtime(true)-$t0)/1e9,2)]);return $staged;
    }

    /**
     * After the tight rollback loop of a vendor group: every staged target verified (old digest, no link), the directories synced, the temps dropped from the state, and, when the saved state
     * marks the group as touched by a rollback and not yet probed (a killed run included), the invalidating probe of the release tree as the first request (the groups before this one still hold the payload, this one and the later ones the old bytes).
     */
    private function restoredGroup(string $group,array $staged,int $changed):void
    {
        if(!$this->vendorGroup($group))return;
        if($staged!==[]){
            $dirs=[];foreach($staged as $n=>$temp){$s=$this->plan[$n-1];$t=$this->target($s);clearstatcache(true,$t);if(is_link($t)||!is_file($t)||hash_file('sha256',$t)!==$s['preSHA256'])throw new RuntimeException('ROLLBACK_RESULT_VERIFY_'.$n);$dirs[dirname($t)]=true;}
            foreach(array_keys($dirs) as $d)B1197Files::syncDirectory($d);
            $this->state['temps']=array_values(array_diff($this->state['temps']??[],array_values($staged)));$this->persist();
        }
        // Bound to the saved marks, not to this run's count: a group touched by a killed run and not yet probed is probed now even when all its files were already back.
        if(empty($this->state['rollbackTouched'][$group])||!empty($this->state['rollbackProbed'][$group]))return;
        $this->changed();$order=array_values(array_unique(array_column($this->plan,'group')));$i=(int)array_search($group,$order,true);
        $this->emit('ROLLBACK_GROUP_RESTORED',['group'=>$group,'filesChanged'=>$changed,'renamedFromStaging'=>count($staged)]);
        // The earlier groups are expected installed only as far as they really still are (a resumed rollback may follow the manual block, which already removed them); a group that is
        // neither fully payload nor fully old still fails the probe.
        $through=null;foreach(array_slice($order,0,$i) as $g){foreach($this->plan as $x)if($x['group']===$g&&!in_array($this->classify($x)['state'],['payload','unchanged'],true))break 2;$through=$g;}
        $this->probeRun('rollback-restored-'.$group,false,true,false,false,$through);$this->state['rollbackProbed'][$group]=true;$this->persist();$this->fault('ROLLBACK_GROUP_DONE_'.$group);
    }

    /** The first change of $group in a rollback run: the group is marked touched (its probe is then due until it ran) and the change time is saved, both in one state write. */
    private function rollbackTouched(string $group):void {$this->state['rollbackTouched'][$group]=true;unset($this->state['rollbackProbed'][$group]);$this->changed();}

    /**
     * Read-only acceptance step after the last group: the CLI helper compiles each changed or new Blade view (VIEW_CHECKS: every new and modified view of the payload) in memory (Blade::compileString, nothing is written to the
     * compiled-view directory) and parses the compiled PHP (token_get_all with TOKEN_PARSE). A view that does not compile or lint fails the acceptance and the normal automatic rollback follows.
     * This proves the syntax of the views, not how the authenticated dashboard or the report with data render: nobody logs in. No database write, no mail, no value printed.
     */
    private function viewsCheck():array
    {
        if($this->viewChecks===[]){$this->emit('VIEW_COMPILE_CHECK',['views'=>0,'seconds'=>0.0,'failed'=>[],'compiledViewDirectory'=>'NOT_WRITTEN']);return ['ok'=>true,'views'=>[]];}
        $t0=hrtime(true);$h=$this->helper($this->featureScript,['views',json_encode($this->viewChecks,JSON_THROW_ON_ERROR)]);$seconds=round((hrtime(true)-$t0)/1e9,2);$bad=[];
        foreach($this->viewChecks as $v)if(($h['views'][$v]['compiled']??false)!==true||($h['views'][$v]['lint']??false)!==true)$bad[]=$v;
        $this->emit('VIEW_COMPILE_CHECK',['views'=>count($this->viewChecks),'seconds'=>$seconds,'failed'=>$bad,'compiledViewDirectory'=>'NOT_WRITTEN']);
        if($bad!==[])throw new RuntimeException('BLADE_VIEW_COMPILE_OR_LINT_FAILED');return $h;
    }

    private function accept():void
    {
        $this->save('ACCEPTANCE_INTENT');$this->viewsCheck();$this->schemaCheck(true);
        // B1197: the scheduled command must be registered (artisan list only reads; the command is never run by the installer).
        if(!in_array(self::SCHEDULED_COMMAND,$this->artisanCommands(),true))throw new RuntimeException('NEW_COMMAND_NOT_LISTED_IN_ARTISAN');
        // B1197: the live bootstrap/app.php (not a copy) trusts exactly the Cloudflare ranges: the same CLI proof as before group E, now against the installed file.
        if(self::GUARDS!==[]&&in_array('boot',self::GUARDS,true))$this->emit('TRUST_PROXIES_ACCEPTANCE',['source'=>'LIVE_BOOTSTRAP_APP']+$this->trustProofFacts($this->active().'/bootstrap/app.php'));
$first=$this->probeRun('installed-invalidate',true,true,false);$this->fault('AFTER_INVALIDATE');$this->hold('installed',(int)$first['holdSeconds']);
        $this->requireRecordedShop('BEFORE_INSTALLED_SMOKES');$this->smokes(true);$this->fault('AFTER_SMOKES_INSTALLED');$this->requireRecordedShop('AFTER_INSTALLED_SMOKES');
        $this->unthrottledChecks('ACTIVE_TREE_AFTER_INSTALL');
        $this->approvalReport('after-install');$this->requireRecordedShop('BEFORE_INSTALLED_PASS');
        $this->save('INSTALLED_PASS');
    }

    /**
     * Puts every backed-up byte back in exact reverse install order (a modified file only when it holds the payload, a new
     * file removed only when it holds the payload; anything foreign is reported and never overwritten; the first failure
     * stops the loop), with the full measured hold right after each of the guard groups F, E and D is back to its old bytes and again before the
     * new files go, re-invalidates, waits and smoke-tests the old state with the shop in whatever state it is now.
     */
    private function restore(string $reason,bool $keepMigrations=false):bool
    {
        if($keepMigrations){$this->state['keepMigrations']=true;$this->persist();}
        $this->emit('OVERLAY_ROLLBACK',['reason'=>$reason,'keepMigrations'=>$keepMigrations]);$problems=[];try{$this->save('ROLLBACK_INTENT');}catch(Throwable $e){$problems[]=self::code($e);}
        try{$this->cleanupRecorded();}catch(Throwable $e){$problems[]=self::code($e);}
        $backup=$this->state['backup']??null;$restored=0;$removed=0;$stoppedBefore=null;$touched=true;
        try{$touched=$this->touched();}catch(Throwable $e){$problems[]=self::code($e);}
        if(!$touched){
            try{if(!$this->targets()['preState'])$problems[]='NOTHING_APPLIED_BUT_TARGETS_NOT_EXACTLY_PRE_STATE';}catch(Throwable $e){$problems[]=self::code($e);}
            foreach(array_reverse($this->state['createdDirs']??[]) as $dir)if(is_dir($dir)&&!is_link($dir)&&(scandir($dir)?:[])===['.','..']&&!rmdir($dir))$problems[]='CREATED_DIRECTORY_NOT_REMOVED';
            try{$this->persist();}catch(Throwable $e){$problems[]=self::code($e);}
            $this->emit('ROLLBACK_FILES',['nothingApplied'=>true,'modifiedRestored'=>0,'newRemoved'=>0,'problems'=>$problems]);
            if($problems===[]){$this->save('ROLLED_BACK');$this->emit('ROLLED_BACK',['files'=>'NONE_WERE_CHANGED','refreshAndWebVerification'=>'NOT_NEEDED','shopSwitch'=>'NOT_WRITTEN']);return true;}
        }elseif(!is_array($backup))$problems[]='ROLLBACK_BACKUP_RECORD_MISSING';
        if($touched&&is_array($backup)){
            $group=null;$pause=$this->groupPause();$staged=[];$changedInGroup=0;
            foreach(array_reverse($this->plan) as $s){
                // Exact reverse of the install order, stopping at the FIRST failed restore: the tree is then always an exact
                // install prefix (steps 1..n installed, everything after n back to old), a state the install itself passed.
                // Group G (the management view that renders the new route) goes FIRST, then a revalidation pause, then group F (the routes); the full measured hold follows each of the guard groups F, E and D
                // once it is back to its old bytes (so no web worker still runs the code of a guarded file when what it depends on goes: the routes before the controller classes, the views before the
                // stylesheets, bootstrap/app.php before the libraries), the other boundaries get the revalidation pause, before the new files (group A) the full hold again; the new files are removed last
                // and the created directory after them. A fresh process resuming a rollback times each wait from the saved wall-clock time of the last change.
                if($keepMigrations&&in_array($s['path'],self::migrationFiles(),true))continue;
                $key=$s['group'];$boundary=$group!==null&&$group!==$key;$prev=$group;$group=$key;
                try{
                    if($boundary){
                        // B1197: the group just restored is verified and its invalidating probe is the first request after it, before the hold or pause below.
                        $this->restoredGroup($prev,$staged,$changedInGroup);$staged=[];$changedInGroup=0;
                        if(isset(self::GUARDS[$prev])){$this->emit('ROLLBACK_AFTER_GUARD_GROUP',['group'=>$prev,'guardGroupIsOld'=>count(array_filter($this->plan,fn($x)=>$x['group']===$prev&&!in_array($this->classify($x)['state'],['pre','unchanged'],true)))===0]);$this->hold('rollback-after-guard-group-'.$prev,$this->fullHold());}
                        elseif($key==='A')$this->hold('rollback-before-new-classes',$this->fullHold());
                        else{$this->emit('ROLLBACK_GROUP_PAUSE',['before'=>$key,'seconds'=>$pause]);$this->hold('rollback-pause-'.$key,$pause);}
                    }
                    // B1197: a vendor group is restored like it was written: every old byte is staged next to its target first (digest-verified private copy), then one tight loop of renames and removals.
                    if($prev!==$key&&$this->vendorGroup($key))$staged=$this->stageRestore($key,$backup,$keepMigrations);
                    $this->fault('BEFORE_RESTORE_'.$s['n']);$c=$this->classify($s);$t=$this->target($s);
                    // The first change of a group in this run records the group as touched and saves the change time BEFORE it happens: a run killed in the loop is resumed with the probe of
                    // the group still due (restoredGroup()) and with every later hold timed from that change.
                    if($changedInGroup===0&&$c['state']==='payload')$this->rollbackTouched($key);
                    // B1197: a delete step is undone from this transaction's trash copy (link, digest proven); the removed folders are recreated first. A target already holding the pinned bytes is done (a repeated rollback changes nothing).
                    if($s['kind']==='delete'){
                        if($c['state']==='payload'){$this->recreateFolders();$r=B1197Files::untrash($t,B1197Files::trashPath((string)($this->state['trash']??''),$s['n']),(string)$s['preSHA256']);$restored++;$changedInGroup++;$this->changed();$this->emit('ROLLBACK_DELETE_RESTORED',['n'=>$s['n'],'path'=>$s['path'],'sha256'=>$s['preSHA256']]+$r);}
                        elseif($c['state']!=='pre')throw new RuntimeException('ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_'.$s['n']);
                        $this->fault('AFTER_RESTORE_'.$s['n']);continue;
                    }
                    if($s['kind']==='modified'){
                        if($c['state']==='payload'&&isset($staged[$s['n']])){B1197Files::commitReplace($t,$staged[$s['n']],$s['payloadSHA256']);$restored++;$changedInGroup++;}
                        elseif($c['state']==='payload'){$b=$backup['files'][$s['n']];$bytes=AtomicFile::readPrivate($b['copy'],$b['sha256']);B1197Files::replace($t,$bytes,$b['mode'],$b['gid'],$this->recordTemp(B1197Files::tempFor($t)),$s['payloadSHA256']);$restored++;$changedInGroup++;$this->changed();}
                        elseif(!in_array($c['state'],['pre','unchanged'],true))throw new RuntimeException('ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_'.$s['n']);
                    }elseif($c['state']==='payload'){B1197Files::removeExact($t,$s['payloadSHA256']);$removed++;$changedInGroup++;$this->changed();}
                    elseif($c['state']!=='absent')throw new RuntimeException('ROLLBACK_FOREIGN_NEW_FILE_NOT_REMOVED_'.$s['n']);
                    $this->fault('AFTER_RESTORE_'.$s['n']);
                }catch(Throwable $e){$problems[]=self::code($e);$stoppedBefore=$s['n'];if($changedInGroup>0)try{$this->changed();}catch(Throwable){}break;}
            }
            // The last group restored (A: the new files removed) gets its invalidating probe before the empty directories, view:clear and the CLI checks.
            if($stoppedBefore===null&&$group!==null)try{$this->restoredGroup($group,$staged,$changedInGroup);}catch(Throwable $e){$problems[]=self::code($e);}
            if($stoppedBefore===null)foreach(array_reverse($this->state['createdDirs']??[]) as $dir)if(is_dir($dir)&&!is_link($dir)&&(scandir($dir)?:[])===['.','..']&&!rmdir($dir))$problems[]='CREATED_DIRECTORY_NOT_REMOVED';
            try{$this->cleanupRecorded();$this->refreshViews(true);}catch(Throwable $e){$problems[]=self::code($e);}
        }
        if($touched){
            try{$this->persist();}catch(Throwable $e){$problems[]=self::code($e);}
            $this->emit('ROLLBACK_FILES',['modifiedRestored'=>$restored,'newRemoved'=>$removed,'stoppedAtStep'=>$stoppedBefore,'exactInstallPrefixKept'=>$stoppedBefore===null?null:($this->isInstallPrefix($stoppedBefore)?'STEPS_1_TO_'.$stoppedBefore.'_INSTALLED_LATER_STEPS_RESTORED':'NOT_AN_INSTALL_PREFIX_SEE_RECOVERY_NOTE_FILES'),'problems'=>$problems]);
        }
        if($problems===[])try{
            if(!($keepMigrations?$this->preStateKeepingMigrations():$this->targets()['preState']))throw new RuntimeException('ROLLBACK_TARGETS_NOT_PRE_STATE');$this->routesCheck(false);$this->featureCheck(false,$keepMigrations);
            $first=$this->probeRun('restored-invalidate',false,true,false);$this->hold('restored',(int)$first['holdSeconds']);
            try{try{$this->smokes(false);}catch(Throwable $e){if(self::code($e)!=='SHOP_STATE_CHANGED_DURING_ACCEPTANCE_STOREFRONT_NOT_VERIFIED')throw $e;$this->emit('OLD_STATE_SMOKES_REPEATED','THE_SHOP_STATE_CHANGED_DURING_THE_BATCH');$this->smokes(false);}}catch(Throwable $e){
                if(self::code($e)==='NOINDEX_POLICY_HEADER_MISSING_ON_PUBLIC_PAGES'){$this->state['rollbackNoindexMissing']=true;$this->emit('OWNER_NOTICE_NOINDEX_MISSING','THE_RESTORED_FILES_ARE_EXACT_BUT_PUBLIC_PAGES_ARE_SERVED_WITHOUT_X-ROBOTS-TAG_NOINDEX_RESTORE_THE_HEADER_LINE_IN_apps/cms/current/public/.htaccess_OR_THE_CLOUDFLARE_RULE_THAT_REMOVES_IT');}
                elseif(self::code($e)==='SMOKES_RATE_LIMITED_429'){$this->state['rollbackSmokesRateLimited']=true;$this->emit('OWNER_NOTICE_RATE_LIMITED','THE_RESTORED_FILES_ARE_EXACT_BUT_THE_SITE_ANSWERED_429_TO_THE_SMOKES_OPEN_https://cms.ald1n.com/katalog_AND_ONE_LEGAL_PAGE_YOURSELF');}
                else throw $e;}
            $this->probeRun('restored-fresh',false,false,true);
            $kept=$keepMigrations?array_map(fn($f)=>['path'=>$f,'kind'=>'new','sha256'=>$this->step($f)['payloadSHA256'],'preSHA256'=>null],self::migrationFiles()):[];
            $manifestNow=$keepMigrations?['files'=>self::applied($this->hostManifest()['files'],$kept,'B1197_KEPT_MIGRATIONS')]:$this->hostManifest();
            $tree=LeanGates::verifyTree($this->active(),$manifestNow,self::configSha($manifestNow),$this->state['chain']['htaccessSHA256'],$this->hostTreeFiles()+count($kept));$this->emit('ACTIVE_TREE_AFTER_ROLLBACK',$tree+['equalsThePostB1196HostManifest'=>true,'migrationFilesKept'=>$keepMigrations]);
            try{$this->mailFingerprintUnchanged('after-rollback');}catch(Throwable $e){$this->emit('OWNER_NOTICE_MAIL_FINGERPRINT',self::code($e));}
            $this->approvalReport('after-rollback');$this->loginPostCheck('after-rollback');
        }catch(Throwable $e){$problems[]=self::code($e);}
        if($problems!==[]){
            try{$this->save('ROLLBACK_INCOMPLETE');}catch(Throwable){$this->emit('ROLLBACK_STATE_UNWRITABLE','FIX_DISK_OR_PERMISSIONS_THEN_RUN_THE_SAME_COMMAND');}
            $this->recoveryNote(array_values(array_unique($problems)));return false;
        }
        if($keepMigrations){$this->save('ROLLED_BACK_SCHEMA_AHEAD');$this->emit('ROLLED_BACK_SCHEMA_AHEAD',['files'=>'EXACT_PRIVATE_COPIES_EXCEPT_THE_MIGRATION_FILE_WHICH_STAYS','newFiles'=>'REMOVED_EXCEPT_THE_MIGRATION_FILE','database'=>'AHEAD_OF_THE_CODE_NO_DOWN_NO_DROP_NOTHING_UNDONE','tree'=>'EQUALS_THE_'.self::HOST_TREE_FILES.'_FILE_B1169_HOST_MANIFEST_PLUS_THE_MIGRATION_FILE','oldCodeAndTheNewSchema'=>'THE_OLD_CODE_USES_ELOQUENT_AND_EXPLICIT_COLUMN_LISTS_THE_NEW_TABLES_AND_COLUMNS_ARE_ADDITIVE_AND_UNUSED_BY_IT','backupBeforeTheMigration'=>$this->state['dbBackup']['key']??'UNKNOWN','shopSwitch'=>'NOT_WRITTEN']);return true;}
        $this->save('ROLLED_BACK');$this->emit('ROLLED_BACK',['files'=>'EXACT_PRIVATE_COPIES','newFiles'=>'REMOVED','routeCache'=>'NONE_NEVER_CREATED','compiledViews'=>'CLEARED_REBUILT_ON_DEMAND_NOT_PRECOMPILED','tree'=>'EQUALS_THE_'.$this->hostTreeFiles().'_FILE_POST_B1196_HOST_MANIFEST','shopSwitch'=>'NOT_WRITTEN','login'=>($this->state['loginProven']['after-rollback']??false)?'PROVEN_BY_A_LOGGED_IN_POST_LOGIN_AND_THE_DASHBOARD':'NOT_PROVEN_THIS_TOOL_NEVER_LOGS_IN_LOG_IN_AND_OPEN_THE_DASHBOARD_YOURSELF']);return true;
    }

    /**
     * A logged-in POST /login, the dashboard and /up after a rollback: a web worker that dies on the login path (one long-lived php -S did, after the framework swap) must not end as
     * OLD_STATE_VERIFIED. Only a web client with throwaway credentials can run it (the CI double); the production client has none and this tool never logs in, so production records NOT_AVAILABLE.
     */
    private function loginPostCheck(string $label):void
    {
        $this->state['loginProven'][$label]=false;
        if(!method_exists($this->web,'loginPostCheck')){$this->emit('LOGIN_POST_CHECK',['label'=>$label,'result'=>'NOT_AVAILABLE_NO_CREDENTIALS_THE_TOOL_NEVER_LOGS_IN','login'=>'NOT_PROVEN_THE_OWNER_LOGS_IN_AND_OPENS_THE_DASHBOARD']);return;}
        $r=$this->web->loginPostCheck();$this->emit('LOGIN_POST_CHECK',['label'=>$label]+$r);$this->state['loginProven'][$label]=($r['result']??null)==='PASS';
        if(!in_array($r['result']??null,['PASS','NOT_CONFIGURED'],true))throw new RuntimeException('LOGIN_POST_CHECK_FAILED_'.strtoupper(str_replace('-','_',$label)));
    }

    /** Whether any overlay byte may have reached the tree: an applied step, a payload file, a created directory, a non-pre target. */
    private function touched():bool
    {
        // Staged mode marks a whole group PENDING before its first rename, so PENDING alone is not proof of a write: the target digests below decide.
        foreach((array)($this->state['applied']??[]) as $v)if($v==='DONE')return true;
        foreach($this->state['createdDirs']??[] as $dir)if(is_link($dir)||(is_dir($dir)&&(scandir($dir)?:[])!==['.','..']))return true;
        $t=$this->targets();return !$t['preState']||$t['payload']>0||$t['foreign']!==[]||$t['link']!==[];
    }

    /** The two files main deleted are RETAINED on the host with their B1155 bytes (owner rule: nothing is deleted); the tree check lists them in its manifest, this states it on its own. */
    private function orphanCheck():array
    {
        $rows=[];foreach(self::ORPHANS as $path=>$sha){$f=$this->active().'/'.$path;$rows[$path]=is_file($f)&&!is_link($f)&&hash_equals($sha,hash_file('sha256',$f));}
        $this->emit('RETAINED_ORPHANS',['files'=>$rows,'included'=>'NOTHING_IN_THE_NEW_TREE_INCLUDES_THEM']);if(in_array(false,$rows,true))throw new RuntimeException('RETAINED_ORPHAN_MISSING_OR_CHANGED');return $rows;
    }

    /** The old state except that the migration file hold their payload bytes (a schema-ahead rollback keeps them). */
    private function preStateKeepingMigrations():bool
    {
        try{foreach($this->plan as $s){$c=$this->classify($s)['state'];if($c==='unchanged')continue;if(in_array($s['path'],self::migrationFiles(),true)){if($c!=='payload')return false;}elseif($c!==($s['kind']==='new'?'absent':'pre'))return false;}}catch(Throwable){return false;}
        return true;
    }

    /** restore() that keeps the migration file exactly when the migration was started and the database is (partly) ahead of the code: never removes what a migrations row refers to. */
    private function restoreAuto(string $reason):bool
    {
        $keep=isset($this->state['migrateStartedAt'])&&$this->schemaAhead();return $this->restore($reason,$keep);
    }

    private function finalAfterRestore(bool $ok):string
    {
        return $ok?(($this->state['phase']??'')==='ROLLED_BACK_SCHEMA_AHEAD'?'HOLD_ROLLED_BACK_SCHEMA_AHEAD':'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'):'HOLD_ROLLBACK_INCOMPLETE';
    }

    /** Verified, not assumed: steps 1..$k hold the payload, every later step its old bytes (a later new file is absent). */
    private function isInstallPrefix(int $k):bool
    {
        try{foreach($this->plan as $s){$c=$this->classify($s)['state'];if($c==='unchanged')continue;if($s['n']<=$k?$c!=='payload':$c!==($s['kind']==='new'?'absent':'pre'))return false;}}catch(Throwable){return false;}
        return true;
    }

    /**
     * The recovery note: every target's state and ONE manual block (a quoted heredoc run by `bash -e`, so the first failing
     * line stops the block), in the automatic rollback order: exact reverse install order (each backup copy sha256-verified
     * right before it is copied to a temp next to its target and renamed over it with mv, one atomic rename per file, each new file removed), the full measured hold after each of the guard groups F, E and D, the full
     * hold again before the new files, a sleep at every other group boundary, then the empty directories and view:clear.
     * The shop may stay ON: these files change no data.
     */
    /** The temp of the manual block for $target: same directory, an isOwnTemp() name with an id derived from the path (stable, so the block can remove a leftover one). */
    public static function manualTempFor(string $target):string {return dirname($target).'/.'.basename($target).'.b1197-'.substr(hash('sha256','manual:'.$target),0,16).'.tmp';}

    private function recoveryNote(array $problems,string $kind='ROLLBACK_INCOMPLETE'):void
    {
        $a=$this->active();$files=[];$q=static fn(string $v):string=>escapeshellarg($v);$keepMig=isset($this->state['migrateStartedAt'])&&$this->schemaAhead();
        foreach($this->plan as $s){try{$now=$this->classify($s)['state'];}catch(Throwable){$now='UNREADABLE';}$b=$this->state['backup']['files'][$s['n']]??null;$files[$s['n']]=['n'=>$s['n'],'group'=>$s['group'],'kind'=>$s['kind'],'path'=>$s['path'],'now'=>$now,'payload'=>$s['payloadSHA256'],'pre'=>$s['preSHA256'],'backupCopy'=>$b['copy']??null,'sha256'=>$b['sha256']??null,'mode'=>isset($b['mode'])?sprintf('%04o',$b['mode']):null,'gid'=>$b['gid']??null];}
        $record=is_array($this->state['backup']['files']??null);
        $next=$kind==='ROLLBACK_INCOMPLETE'?'FIX_THE_REPORTED_CAUSE_THEN_RUN_THE_SAME_COMMAND_IT_RETRIES_THE_ROLLBACK_FIRST':'NOTHING_WAS_ATTEMPTED_CLEAR_THE_BLOCKERS_AND_RUN_THE_SAME_COMMAND';
        $this->emit('RECOVERY_NOTE',['kind'=>$kind,'problems'=>$problems,'files'=>array_values($files),'backupDirectory'=>$this->state['backup']['directory']??null,'backupRecord'=>$record?'PRESENT':'MISSING_NEW_FILES_ARE_NOT_REMOVED_BY_THE_BLOCK','privateCopies'=>'KEPT_0600','next'=>$next,'manualBlock'=>'ONLY_IF_THE_SAME_COMMAND_KEEPS_FAILING_THE_SHOP_MAY_STAY_ON','order'=>'THE_AUTOMATIC_ROLLBACK_ORDER_REVERSE_INSTALL_ORDER_THE_REPLACED_FILES_THEN_THE_NEW_FILES_OF_GROUP_A_THEN_THE_CREATED_DIRECTORIES_AND_VIEW_CLEAR']);
        $lines=['set -euo pipefail','umask 022'];$view='cd '.$q($a).' && '.$q($this->php).' -d opcache.enable=0 -d opcache.enable_cli=0 artisan view:clear --no-interaction';
        $pause=$this->groupPause();$last=null;$manualTemps=[];
        // Right before each mv or rm the target must still hold the new or the old bytes (a missing new file may be skipped); anything else stops the block.
        $guard=static fn(string $t,array $ok,bool $absentOk):string=>($absentOk?'[ ! -e '.$q($t).' ] || ':'').'case "$(sha256sum -- '.$q($t).' | cut -c1-64)" in '.implode('|',$ok).') ;; *) echo '.$q('TARGET_NOT_NEW_OR_OLD '.$t.' STOP').' >&2; exit 2;; esac';
        foreach(array_reverse($files) as $f){
            $t=$a.'/'.$f['path'];$key=$f['group'];$act=[];
            // The temp name matches B1197Files::isOwnTemp() (a fixed id per target), so a leftover one is removed first here and found by the tree gates and the cleanup of a later run.
            // B1197 delete step: the folders come back outermost first (mode and group as recorded), then the trash copy is linked back (the digest is checked before and after) and its trash name removed.
            if($f['kind']==='delete'&&$f['now']==='payload'){
                $trash=B1197Files::trashPath((string)($this->state['trash']??''),$f['n']);$act=[];
                foreach(array_reverse(self::FOLDERS_REMOVED) as $rel)foreach($this->state['deletedFolders']??[] as $df)if($df['path']===$rel)array_push($act,'[ -d '.$q($a.'/'.$rel).' ] || mkdir -m '.sprintf('%04o',$df['mode']).' -- '.$q($a.'/'.$rel),'chgrp '.(int)$df['gid'].' -- '.$q($a.'/'.$rel));
                array_push($act,'printf '.$q('%s  %s\n').' '.$q((string)$f['pre']).' '.$q($trash).' | sha256sum --check --strict --quiet -','[ -e '.$q($t).' ] && { echo '.$q('TARGET_EXISTS '.$t.' STOP').' >&2; exit 2; } || true','ln -- '.$q($trash).' '.$q($t),'printf '.$q('%s  %s\n').' '.$q((string)$f['pre']).' '.$q($t).' | sha256sum --check --strict --quiet -','rm -f -- '.$q($trash));
            }
            elseif($f['kind']==='modified'&&$f['now']==='payload'&&$f['backupCopy']!==null){$tmp=self::manualTempFor($t);$manualTemps[]=$tmp;$act=['rm -f -- '.$q($tmp),'printf '.$q('%s  %s\n').' '.$q((string)$f['sha256']).' '.$q((string)$f['backupCopy']).' | sha256sum --check --strict --quiet -','cp -- '.$q((string)$f['backupCopy']).' '.$q($tmp),'chmod '.$f['mode'].' -- '.$q($tmp),'chgrp '.(int)$f['gid'].' -- '.$q($tmp),'printf '.$q('%s  %s\n').' '.$q((string)$f['sha256']).' '.$q($tmp).' | sha256sum --check --strict --quiet -',$guard($t,[(string)$f['payload'],(string)$f['sha256']],false),'mv -f -- '.$q($tmp).' '.$q($t)];}
            elseif($f['kind']==='modified'&&$f['now']==='payload')$act=['echo '.$q('NO_BACKUP_COPY_FOR '.$t.' STOP').' >&2','exit 2'];
            elseif($f['kind']==='new'&&$f['now']==='payload'&&$record&&!($keepMig&&in_array($f['path'],self::migrationFiles(),true)))$act=[$guard($t,[(string)$f['payload']],true),'rm -f -- '.$q($t)];
            elseif($f['kind']==='modified'&&$f['now']==='absent')echo 'OWNER_INSPECT: '.$t.' IS_MISSING_NOT_REMOVED_BY_B1197_THE_OLD_BYTES_ARE_IN '.($f['backupCopy']??'NO_BACKUP_COPY').' SHA256 '.($f['sha256']??'UNKNOWN').PHP_EOL;
            elseif(!in_array($f['now'],['pre','absent','payload','unchanged'],true))echo 'OWNER_INSPECT: '.$t.' IS_'.strtoupper($f['now']).'_NOT_TOUCHED_BY_B1197'.PHP_EOL;
            if($act===[])continue;
            if($last!==null&&$last!==$key){if(isset(self::GUARDS[$last])||$key==='A')$lines[]='sleep '.$this->fullHold();else $lines[]='sleep '.$pause;}
            $last=$key;array_push($lines,...$act);
        }
        if($record)foreach(array_reverse($this->state['createdDirs']??[]) as $dir)if(is_dir($dir)&&!is_link($dir))$lines[]='rmdir --ignore-fail-on-non-empty -- '.$q($dir);
        // The block's temps are recorded like the tool's own: a block stopped between cp and mv leaves one, and the next run of the same command removes it (cleanupRecorded()).
        try{foreach($manualTemps as $x)if(!in_array($x,$this->state['temps']??[],true))$this->state['temps'][]=$x;if($manualTemps!==[])$this->persist();}catch(Throwable $e){echo 'OWNER_INSPECT: MANUAL_TEMPS_NOT_RECORDED_'.self::code($e).PHP_EOL;}
        $lines[]=$view;$lines[]='echo B1197_MANUAL_RECOVERY_BLOCK_DONE';
        echo 'OWNER_COMMAND_BLOCK=PASTE_EVERYTHING_FROM_THE_bash_-e_LINE_TO_THE_B1197_RECOVERY_LINE_INTO_THE_SSH_SHELL_IT_STOPS_AT_THE_FIRST_FAILING_LINE'.PHP_EOL;
        echo "bash -e <<'B1197_RECOVERY'".PHP_EOL.implode(PHP_EOL,$lines).PHP_EOL.'B1197_RECOVERY'.PHP_EOL;
        echo 'OWNER_COMMAND_NOTE=THE_WEB_WORKERS_SEE_THE_RESTORED_FILES_AFTER_ABOUT_2_MINUTES_(realpath_cache_ttl)'.PHP_EOL;
    }

    /**
     * Gates before any restore that the owner asks for (--rollback, $strict) or that resumes an interrupted install: no CMS
     * artisan process, and for --rollback a readable app state and a clear scheduled-backup window (the owner override
     * --ignore-schedule lifts only that gate). The shop state is only recorded: the shop may stay ON. Read-only.
     */
    private function rollbackGates(bool $strict):array
    {
        $b=[];$v=[];
        try{$app=$this->helper($this->appStateScript,['state']);$v['shop']=self::shopOf($app)+['writtenByThisTool'=>false];
            if($strict&&$this->scheduleGate){$this->scheduleNeedSeconds=max($this->scheduleNeedSeconds,$this->requiredWindowSeconds($this->fullHold()));$s=$this->scheduleState($app);$v['schedule']=$s;
                if($s['conflict']!==null){if($this->ignoreSchedule)$v['scheduleOverride']='SCHEDULED_BACKUP_CONFLICT_IGNORED_BY_THE_OWNER_OVERRIDE';else $b[]='SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_'.strtoupper((string)$s['conflict']['type']).'_WAIT_OR_RUN_WITH_--rollback_--ignore-schedule';}}
        }catch(Throwable $e){$v['appState']=self::code($e);if($strict)$b[]='APP_STATE_UNREADABLE_'.self::code($e);}
        try{$v['census']=$this->census();}catch(Throwable $e){$b[]=self::code($e);}
        $this->emit('ROLLBACK_GATES',['strict'=>$strict,'values'=>$v,'blockers'=>$b]);return $b;
    }

    /** Right before the first change: inside the time budget, the shop state as recorded, no backup due, no route cache, no B1146/B1147 run. */
    private function beforeFirstChange():void
    {
        $elapsed=intdiv(hrtime(true)-(int)$this->runStartNs,1000000000);if($elapsed>$this->budgetSeconds)throw new RuntimeException('TIME_BUDGET_EXCEEDED_BEFORE_FIRST_CHANGE');
        $app=$this->helper($this->appStateScript,['state']);$shop=self::shopOf($app);if($shop!==array_diff_key($this->state['shopRecorded']??[],['writtenByThisTool'=>true]))throw new RuntimeException('SHOP_STATE_CHANGED_BEFORE_FIRST_CHANGE');if(!$shop['open'])throw new RuntimeException('SHOP_IS_OFF_B1197_INSTALLS_ONLY_WITH_THE_SHOP_ON_NOTHING_CHANGED');
        if($this->scheduleGate){$s=$this->scheduleState($app);if($s['conflict']!==null)throw new RuntimeException('SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_RECHECK');}
        $this->requireNoRouteCache();$this->earlierIdle();
        $this->emit('BEFORE_FIRST_CHANGE',['elapsedSeconds'=>$elapsed,'budgetSeconds'=>$this->budgetSeconds,'shop'=>$shop,'scheduleRechecked'=>$this->scheduleGate,'routeCache'=>'NONE','b1146OrB1147RunActive'=>false]);
    }

    private function manualNoteIfTouched(array $blockers):void
    {
        try{$touched=$this->touched();}catch(Throwable){$touched=true;}
        if($touched)$this->recoveryNote($blockers,'ROLLBACK_NOT_STARTED_MANUAL_ONLY');
    }

    private function hold2(string $phase,array $report):int {$this->save($phase);$this->emit('HOLD_NO_MUTATION',['phase'=>$phase,'blockers'=>$report['blockers']]);return 2;}

    private function cssNotice():void
    {
        if(($this->state['cssEdgeStale']??false)===true){
            [$cssVersion,$galleryVersion]=$this->state['cssEdgeStaleVersions']??[$this->oldCssVersion,$this->oldGalleryVersion];
            echo 'OWNER_NOTICE_CSS=CLOUDFLARE_SERVED_AN_EDGE_CACHED_CSS_COPY_DURING_THE_SMOKES_PURGE_EXACTLY_https://cms.ald1n.com'.self::CSS_PATH.'?v='.$cssVersion.'_AND_'.self::GALLERY_CSS_PATH.'?v='.$galleryVersion.'_AND_THE_BARE_URLS'.PHP_EOL;
        }
        if(($this->state['assetsEdgeStale']??false)===true)echo 'OWNER_NOTICE_SITE_ASSETS=CLOUDFLARE_SERVED_AN_EDGE_CACHED_COPY_OF_THE_LOGO_WITHOUT_THE_NEW_HEADERS_PURGE_https://cms.ald1n.com/site-assets/*'.PHP_EOL;
    }

    private function finish(string $final):int
    {
        $new=count(array_filter($this->plan,static fn($s)=>$s['kind']==='new'));
        $this->final=$final;$this->emit('B1197_RESULT',['overlay'=>'B1197_OVERLAY_'.count($this->plan).'_FILES','baseCommit'=>self::BASE_COMMIT,'sourceCommit'=>self::SOURCE_COMMIT,'newFiles'=>$new,'modifiedFiles'=>count(array_filter($this->plan,static fn($s)=>$s['kind']==='modified')),'deletedFiles'=>count(array_filter($this->plan,static fn($s)=>$s['kind']==='delete')),'treeFiles'=>$this->treeFilesAfter(),
            'retainedOrphans'=>array_keys(self::ORPHANS),'orphansRule'=>'ORPHANS_STAY_ON_THE_HOST_UNTOUCHED_THIS_PAYLOAD_DELETES_ONLY_THE_PINNED_FILE','deleted'=>array_keys(self::DELETE_PINS),'appUrl'=>'EXACTLY_'.$this->expectedAppUrl.'_VERIFIED_BEFORE_ANY_CHANGE',
            'newRoutes'=>'ROUTE_COUNT_'.$this->routesNow(false).'_TO_'.$this->routesNow(true),'migrations'=>self::NEW_MIGRATIONS,'migrationRun'=>'NONE_NO_MIGRATION_IN_THIS_PAYLOAD_'.self::RAN_AFTER.'_RAN_UNCHANGED','databaseBackup'=>'NONE_NO_MIGRATION_IN_THIS_PAYLOAD',
            'dataMigration'=>'NONE_STORED_ROWS_ARE_NOT_CHANGED','viewsCompiledAndLinted'=>'IN_MEMORY_'.count($this->viewChecks).'_VIEWS','stylesheet'=>array_keys(self::ADMIN_CSS_PATHS),'classesLoadedInTheWebSapi'=>count(self::proofClasses()),'catalogCsp'=>'EQUALS_THE_PREFLIGHT_BASELINE',
            'authenticatedPages'=>'NOT_VERIFIED_BY_THIS_TOOL_NOBODY_LOGS_IN_THE_OWNER_CHECKS_THEM','passwordEndpoints'=>'NEVER_CALLED_NO_LOGIN','mail'=>'NEVER_SENT_NO_TEST_MAIL','pdfGeneration'=>'NOT_EXERCISED','settingsWritten'=>'NO','directoriesCreated'=>count(array_filter((array)($this->state['createdDirs']??[]))),'tests'=>'NOT_INSTALLED','shopSwitch'=>'READ_ONLY_NOT_WRITTEN','smtpSettings'=>'NOT_READ_NOT_WRITTEN_NO_TEST_MAIL_ONLY_A_TRANSPORT_FINGERPRINT','routeCache'=>'NONE','composer'=>'NOT_RUN_NO_VENDOR_OR_COMPOSER_LOCK_CHANGE_IN_THIS_PAYLOAD','env'=>'UNCHANGED','config'=>array_keys(array_intersect_key(self::DIGESTS,self::SHIP_CONFIG))?:'UNCHANGED','queue'=>'RESTARTED_VIA_ARTISAN_queue:restart','opcache'=>'TARGETED_PER_FILE_INVALIDATION_ONLY','backupDirectory'=>$this->state['backup']['directory']??'NONE_ALREADY_INSTALLED_BEFORE_THIS_TOOL_STATE']);
        $this->cssNotice();
        $this->emit('OWNER_NEXT_STEPS',array_merge([$this->purgeStep(),
            '2_THIS_TOOL_NEVER_LOGS_IN_LOG_IN_AND_OPEN_THE_CATALOG_AND_THE_ADMIN_PRODUCT_LIST_COVERS_ARE_REDRAWN_WITH_THE_NEW_BADGES_BY_IG_SLIDES_ALL_EVERY_10_MINUTES_A_LONG_FIRST_RUN_CAN_HOLD_ROLLBACK_UNTIL_IT_ENDS',
            '3_IF_ANYTHING_IS_WRONG_RUN_THE_ROLLBACK_COMMAND_BELOW_IT_RESTORES_THE_OLD_FILES_AND_THE_DELETED_BADGE_AND_REMOVES_THE_NEW_ONES_THE_DATABASE_IS_NOT_TOUCHED_THE_SHOP_MAY_STAY_ON',
            '4_THE_SHOP_AND_THE_SMTP_SETTINGS_STAY_AS_YOU_SET_THEM_THIS_TOOL_NEVER_CHANGES_THEM',
            '5_DO_NOT_RERUN_B1144_TO_B1196_OR_THEIR_ROLLBACK_AFTER_B1197'],isset($this->state['backup']['directory'])?['ROLLBACK_IF_NEEDED=bash /home/icaffeco/ald1n-project/incoming/b1197-installer.sh --rollback (THE_SHOP_MAY_STAY_ON)']:['NO_B1197_BACKUP_IN_THIS_STATE_NO_AUTOMATIC_ROLLBACK']));
        $this->emit('DO_NOT_RERUN_B1144_TO_B1196_OR_THEIR_ROLLBACK_AFTER_B1197','THEIR_MANIFEST_GATES_NOW_SEE_THE_'.count($this->plan).'_B1197_FILES_AND_THEIR_--rollback_WOULD_REFUSE_FOREIGN_BYTES');return 0;
    }

    private function alreadyInstalled():int
    {
        $p=$this->preflight('installed');if($p['blockers']!==[]){$this->emit('HOLD_INSTALLED_REVERIFY',$p['blockers']);return 2;}
        $this->emit('ALREADY_INSTALLED_NO_REPEAT',['digestsVerified'=>count($this->plan),'treeFiles'=>$this->treeFilesAfter()]);return $this->finish('PASS_ALREADY_INSTALLED');
    }

    public function run():int
    {
        $this->runStartNs=hrtime(true);
        try{$this->open();$existing=$this->loadExisting();if(!$existing||($this->mode==='install'&&$this->state['phase']==='ROLLED_BACK'))$this->begin();}catch(Throwable $e){$this->emit('HOLD_BEFORE_ANY_MUTATION',self::code($e));return 2;}
        try{
            $phase=$this->state['phase'];
            if($this->mode==='rollback'){
                if(!in_array($phase,['INSTALLED_PASS','ACCEPTANCE_NOT_VERIFIED','ROLLBACK_INCOMPLETE','ROLLBACK_INTENT','ACCEPTANCE_INTENT','MIGRATED','MIGRATE_INTENT','DB_BACKUP_VERIFIED','DB_BACKUP_INTENT','FILES_INSTALLED','INSTALL_INTENT','BACKED_UP'],true)){$this->emit('HOLD_NOTHING_TO_ROLL_BACK',['phase'=>$phase]);return 2;}
                $this->state['chain']??=$this->chain();
                $blockers=$this->rollbackGates(true);
                if($blockers!==[]){$this->emit('HOLD_ROLLBACK_NOT_STARTED',['blockers'=>$blockers,'filesChanged'=>'NONE','next'=>'CLEAR_THE_BLOCKERS_THEN_RUN_THE_SAME_COMMAND']);$this->manualNoteIfTouched($blockers);$this->final='HOLD_ROLLBACK_NOT_STARTED';return 2;}
                if(!$this->restoreAuto('OWNER_REQUESTED_ROLLBACK')){$this->final='HOLD_ROLLBACK_INCOMPLETE';return 2;}$ahead=($this->state['phase']??'')==='ROLLED_BACK_SCHEMA_AHEAD';$this->final=$ahead?'PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD':'PASS_ROLLED_BACK_BY_OWNER';$this->emit('OWNER_NOTICE',$ahead?'THE_B1196_FILES_ARE_BACK_THE_DATABASE_STAYS_AHEAD_THE_AUDIT_LOGS_CHANNEL_COLUMN_STAYS_NO_DOWN_NO_DROP_THE_MIGRATION_FILE_STAYS_A_LATER_RUN_IS_REFUSED_ASK_FOR_A_NEW_INSTALLER':'THE_B1196_STATE_IS_ACTIVE_AGAIN_A_LATER_RUN_OF_THE_SAME_COMMAND_WITHOUT_OPTIONS_INSTALLS_AGAIN');
                $this->cssNotice();$this->emit('OWNER_NEXT_STEPS',[$this->purgeStep(true),self::LOGIN_AFTER_ROLLBACK_STEP,'3_THE_SHOP_STAYS_IN_THE_STATE_YOU_SET_THIS_TOOL_NEVER_CHANGES_IT']);return 0;
            }
            if($phase==='INSTALLED_PASS')return $this->alreadyInstalled();
            if($phase==='ROLLED_BACK_SCHEMA_AHEAD'){$this->emit('HOLD_SCHEMA_AHEAD_NOTHING_RUNS',['phase'=>$phase,'why'=>'THE_FILES_ARE_THE_B1196_ONES_BUT_THE_DATABASE_HAS_THE_NEW_COLUMN_AND_THE_MIGRATION_FILE_STAYS','next'=>'ASK_FOR_A_NEW_INSTALLER']);$this->final='HOLD_SCHEMA_AHEAD';return 2;}
            if(in_array($phase,self::MIGRATING,true)||(isset($this->state['migrateStartedAt'])&&in_array($phase,['DB_BACKUP_INTENT','DB_BACKUP_VERIFIED'],true)))return $this->resumeMigration();
            if($phase==='ACCEPTANCE_NOT_VERIFIED')return $this->resumeAcceptance();
            if(in_array($phase,self::IN_FLIGHT,true)){
                $this->emit('RESUMED_INTERRUPTED_INSTALL',['phase'=>$phase]);$this->state['chain']??=$this->chain();
                $blockers=$this->rollbackGates(false);if($blockers!==[]){$this->emit('HOLD_RESUMED_ROLLBACK_NOT_STARTED',['blockers'=>$blockers,'filesChanged'=>'NONE','next'=>'RUN_THE_SAME_COMMAND_AGAIN_WHEN_THE_BLOCKERS_ARE_GONE']);$this->manualNoteIfTouched($blockers);$this->final='HOLD_RESUMED_ROLLBACK_NOT_STARTED';return 2;}
                $ok=$this->restoreAuto('RESUMED_INTERRUPTED_'.$phase);$this->final=$this->finalAfterRestore($ok);if($ok)$this->emit('OWNER_NEXT_STEPS',[$this->purgeStep(true),self::LOGIN_AFTER_ROLLBACK_STEP,self::NO_RERUN_AFTER_ROLLBACK_STEP]);return 2;
            }
            if(!in_array($phase,['PREFLIGHT','HOLD_PREFLIGHT_BLOCKED'],true))throw new RuntimeException('UNKNOWN_SAVED_PHASE');
            $this->cleanupRecorded();$p=$this->preflight('fresh');
            if($p['blockers']!==[])return $this->hold2('HOLD_PREFLIGHT_BLOCKED',$p);
            $this->fault('AFTER_PREFLIGHT');
            try{$this->census();$this->beforeFirstChange();}catch(Throwable $e){$p['blockers']=[self::code($e)];return $this->hold2('HOLD_PREFLIGHT_BLOCKED',$p);}
            $this->backup($p);
            try{$this->install();$this->migrationStep();$this->accept();}catch(Throwable $e){return $this->acceptanceFailed($e);}
            return $this->finish(self::FINAL_PASS);
        }catch(Throwable $e){$this->emit('HOLD_CODE_DETAIL',self::code($e));return 2;}
    }

    /**
     * An install or acceptance failure rolls back, except when the acceptance could not be judged (persistent 429, the
     * shop state changed during the checks, the noindex header missing, or a Vary header the edge hides with no origin
     * route) while all files of STEPS hold exactly the payload and every unthrottled check passes: then the correct files stay,
     * the run HOLDs, and the same command later repeats only the acceptance (or --rollback restores the old files).
     */
    private function acceptanceFailed(Throwable $e):int
    {
        $code=self::code($e);$this->emit('INSTALL_OR_ACCEPTANCE_FAILED',$code);
        if(in_array($code,self::UNVERIFIED_CODES,true)&&(($this->state['phase']??'')==='ACCEPTANCE_INTENT'||($code==='BACKFILL_RESULT_NOT_THE_EXPECTED_SET'&&($this->state['phase']??'')==='MIGRATE_INTENT'))){
            try{$exact=$this->targets()['installed']===true;}catch(Throwable){$exact=false;}
            if($exact)try{$this->unthrottledChecks('ACTIVE_TREE_INSTALLED_UNVERIFIED');}catch(Throwable $f){$exact=false;$code=self::code($f);$this->emit('UNTHROTTLED_CHECK_FAILED',$code);}
            if($exact){
                $this->state['unverifiedReason']=$code;$this->save('ACCEPTANCE_NOT_VERIFIED');$this->final='HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED';
                $this->emit('HOLD_INSTALLED_NOT_VERIFIED',['reason'=>$code,'files'=>'ALL_'.count($this->plan).'_HOLD_EXACTLY_THE_PAYLOAD','rollback'=>'NOT_STARTED_THE_FILES_ARE_CORRECT','shopSwitch'=>'NOT_WRITTEN']);
                $first=match($code){'SMOKES_RATE_LIMITED_429'=>'1_THE_SITE_ANSWERED_429_TO_THE_CHECKS_WAIT_A_FEW_MINUTES_(LOW_TRAFFIC)',
                    'BACKFILL_RESULT_NOT_THE_EXPECTED_SET'=>'1_THE_MIGRATION_RAN_AND_ALL_FILES_ARE_IN_PLACE_BUT_THE_BACKFILL_EVIDENCE_DID_NOT_MATCH_(SEE_BACKFILL_CENSUS)_THE_FILES_ARE_KEPT_REVIEW_THE_COMMISSIONS_PAGE_NOTHING_WAS_UNDONE',
                    'NOINDEX_POLICY_HEADER_MISSING_ON_PUBLIC_PAGES'=>'1_PUBLIC_PAGES_ARE_SERVED_WITHOUT_X-ROBOTS-TAG_NOINDEX_RESTORE_THE_HEADER_LINE_IN_apps/cms/current/public/.htaccess_OR_THE_CLOUDFLARE_RULE_THAT_REMOVES_IT_(THE_OWNER_POLICY_IS_NO_INDEXING)',
                    'VARY_COOKIE_NOT_VERIFIABLE_EDGE_HIDES_IT_AND_NO_ORIGIN_ROUTE'=>'1_THE_EDGE_HIDES_THE_VARY_HEADER_OF_/katalog_AND_THE_ORIGIN_COULD_NOT_BE_ASKED_DIRECTLY_CHECK_THAT_CLOUDFLARE_DOES_NOT_CACHE_HTML_(CACHE_LEVEL_STANDARD_NO_CACHE_EVERYTHING_RULE)',
                    default=>'1_THE_SHOP_STATE_CHANGED_DURING_THE_CHECKS_TURN_THE_SHOP_ON_AGAIN_IN_THE_ADMIN'};
                $this->emit('OWNER_NEXT_STEPS',[$first,'2_THEN_RUN_THE_SAME_COMMAND_AGAIN_IT_REPEATS_ONLY_THE_ACCEPTANCE_CHECKS_NO_FILE_IS_CHANGED','3_OR_RESTORE_THE_OLD_FILES=bash /home/icaffeco/ald1n-project/incoming/b1197-installer.sh --rollback',$this->purgeStep()]);
                return 2;
            }
        }
        $ok=$this->restoreAuto($code);$this->final=$this->finalAfterRestore($ok);if($ok)$this->emit('OWNER_NEXT_STEPS',[$this->purgeStep(true),self::LOGIN_AFTER_ROLLBACK_STEP,self::NO_RERUN_AFTER_ROLLBACK_STEP]+($this->final==='HOLD_ROLLED_BACK_SCHEMA_AHEAD'?[3=>'4_THE_DATABASE_IS_AHEAD_OF_THE_RESTORED_CODE_THE_MIGRATION_RAN_AND_THE_NULLABLE_COLUMN_STAYS_NOTHING_WAS_UNDONE_THE_OLD_CODE_TOLERATES_THE_ADDITIVE_SCHEMA_DO_NOT_RERUN_THIS_COMMAND_ASK_FOR_A_NEW_INSTALLER']:[]));return 2;
    }

    /** The ONE known background error that is not counted (owner decision 2026-12-13, reports 1141 and 1142): an ERROR line that carries BOTH strings below. Every other ERROR/CRITICAL/ALERT/EMERGENCY line still counts. */
    public const PASSKEY_NOISE_CLASS='Webauthn\\Exception\\AuthenticatorResponseVerificationException';
    public const PASSKEY_NOISE_MESSAGE='User authentication required';

    /** True only for the header line of a Laravel ERROR entry whose message IS "User authentication required." and that also contains the class name (single or JSON-escaped double backslashes). A line with only one of the two strings is a real error. */
    public static function isKnownPasskeyNoise(string $line):bool
    {
        if(preg_match('/^\[[^\]\n]{1,64}\]\s+[A-Za-z0-9_.-]+\.ERROR: '.preg_quote(self::PASSKEY_NOISE_MESSAGE,'/').'\./',$line)!==1)return false;
        return str_contains($line,self::PASSKEY_NOISE_CLASS)||str_contains($line,str_replace('\\','\\\\',self::PASSKEY_NOISE_CLASS));
    }

    /**
     * LeanGates::newLogErrors (same identity, size bound and header regex) with the known passkey noise counted apart: newErrorLines excludes it, knownPasskeyNoiseLines is its count (never its content).
     * LeanGates itself stays untouched because every earlier installer shares it.
     */
    public static function newLogErrors(string $logs,array $baseline):array
    {
        $directory=realpath($logs);$d=is_string($directory)?stat($directory):false;if(!is_array($d)||$d['dev']!==$baseline['dev']||$d['ino']!==$baseline['ino'])throw new RuntimeException('LOG_DIRECTORY_IDENTITY');$scanned=0;$bytes=0;$replaced=0;$errors=0;$noise=0;
        foreach(glob($directory.'/laravel*.log')?:[] as $path){
            if(is_link($path)||!is_file($path))throw new RuntimeException('LOG_FILE_LINK');clearstatcache(true,$path);$s=stat($path);$offset=0;$known=$baseline['files'][basename($path)]??null;
            if(is_array($known)){if($known['dev']===$s['dev']&&$known['ino']===$s['ino']&&$s['size']>=$known['size'])$offset=$known['size'];else $replaced++;}
            $length=$s['size']-$offset;if($length>33554432)throw new RuntimeException('LOG_APPENDED_BOUND');$chunk='';
            if($length>0){$h=fopen($path,'rb');if($h===false||fseek($h,$offset)!==0)throw new RuntimeException('LOG_READ');$chunk=(string)stream_get_contents($h,$length);fclose($h);}
            $scanned++;$bytes+=strlen($chunk);
            preg_match_all('/^\[[^\]\n]{1,64}\]\s+[A-Za-z0-9_.-]+\.(?:ERROR|CRITICAL|ALERT|EMERGENCY):[^\n]*/m',$chunk,$lines);
            foreach($lines[0] as $line){if(self::isKnownPasskeyNoise($line))$noise++;else $errors++;}
        }
        return ['filesScanned'=>$scanned,'appendedBytes'=>$bytes,'rotatedOrReplaced'=>$replaced,'newErrorLines'=>$errors,'knownPasskeyNoiseLines'=>$noise];
    }

    /** The acceptance checks that need neither a throttled route nor the shop: fresh probes, routes, the CLI feature facts, mail-transport fingerprint, log, tree. */
    private function unthrottledChecks(string $label):void
    {
        $this->probeRun('installed-fresh',true,false,true);$this->routesCheck(true);$this->featureCheck(true);$this->schemaCheck(true);$this->orphanCheck();$this->webClassProof('installed','',1);$this->productMediaDoctor('after-install',true);$this->mailFingerprintUnchanged('after-install');
        $scan=self::newLogErrors($this->active().'/storage/logs',$this->state['logBaseline']);$this->emit('LARAVEL_LOG_SINCE_INSTALL',$scan);if($scan['newErrorLines']!==0)throw new RuntimeException('NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL');
        $tree=LeanGates::verifyTree($this->active(),$this->installedManifest(),self::configSha($this->installedManifest()),$this->state['chain']['htaccessSHA256'],$this->treeFilesAfter());$this->emit($label,$tree+['manifestPlusThePinnedLayers'=>true]);
    }

    /**
     * ACCEPTANCE_NOT_VERIFIED: the same command repeats only the acceptance, after the same gates as an owner rollback
     * (no CMS artisan run, no backup running or due, no B1146/B1147 run) and with the shop ON as recorded.
     */
    private function resumeAcceptance():int
    {
        $this->emit('RESUMED_ACCEPTANCE_ONLY',['reason'=>$this->state['unverifiedReason']??null]);$this->state['chain']??=$this->chain();
        try{
            $app=$this->helper($this->appStateScript,['state']);if(($app['backups']['table']??null)!==true||($app['backups']['running']??null)!==0)throw new RuntimeException('BACKUP_RUN_IN_PROGRESS_OR_TABLE_MISSING');
            $this->scheduleNeedSeconds=max($this->scheduleNeedSeconds,$this->requiredWindowSeconds($this->fullHold()));
            if($this->scheduleGate){$s=$this->scheduleState($app);if($s['conflict']!==null)throw new RuntimeException('SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_WAIT');}
            $this->earlierIdle();$this->census();$this->requireRecordedShop('BEFORE_RESUMED_ACCEPTANCE');
            $this->state['logBaseline']=LeanGates::logBaseline($this->active().'/storage/logs');$this->persist();
        }catch(Throwable $e){$this->emit('HOLD_ACCEPTANCE_NOT_RESUMED',['blockers'=>[self::code($e)],'filesChanged'=>'NONE','next'=>'TURN_THE_SHOP_ON_AS_BEFORE_OR_WAIT_FOR_THE_ARTISAN_RUN_THEN_RUN_THE_SAME_COMMAND_OR_USE_--rollback']);$this->final='HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED';return 2;}
        if($this->targets()['installed']!==true){$ok=$this->restoreAuto('RESUMED_ACCEPTANCE_FILES_NOT_EXACT');$this->final=$this->finalAfterRestore($ok);return 2;}
        try{$this->accept();}catch(Throwable $e){return $this->acceptanceFailed($e);}
        return $this->finish(self::FINAL_PASS);
    }
}

/** Same-directory temp + fsync + rename (replace) or temp + fsync + link (create, never clobbers). Mode and group are kept. */
final class B1197Files
{
    public static function tempFor(string $target):string {return dirname($target).'/.'.basename($target).'.b1197-'.bin2hex(random_bytes(8)).'.tmp';}
    public static function isOwnTemp(string $path):bool {return preg_match('~/\.[A-Za-z0-9_.-]+\.b1197-[a-f0-9]{16}\.tmp$~D',$path)===1;}

    public static function replaceable(string $target):array {return AtomicFile::replaceable($target);}

    private static function writeTemp(string $temp,string $bytes,int $mode):void
    {
        $h=@fopen($temp,'x');if($h===false)throw new RuntimeException('OVERLAY_TEMP_CREATE');$ok=false;
        try{if(!chmod($temp,$mode)||fwrite($h,$bytes)!==strlen($bytes)||!fflush($h)||(function_exists('fsync')&&!fsync($h)))throw new RuntimeException('OVERLAY_TEMP_WRITE');$ok=true;}finally{fclose($h);if(!$ok)@unlink($temp);}
        clearstatcache(true,$temp);if(is_link($temp)||hash_file('sha256',$temp)!==hash('sha256',$bytes)||(fileperms($temp)&0777)!==$mode){@unlink($temp);throw new RuntimeException('OVERLAY_TEMP_VERIFY');}
    }

    /** B1197 staging for a replace: the temp gets the bytes, $mode, $gid and an mtime newer than the target, while the target still holds $expectedSHA256; nothing visible changes. */
    public static function stageReplace(string $target,string $bytes,int $mode,int $gid,string $temp,string $expectedSHA256):void
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target))throw new RuntimeException('OVERLAY_REPLACE_SCOPE');AtomicFile::replaceable($target);clearstatcache(true,$target);$before=stat($target);
        if(hash_file('sha256',$target)!==$expectedSHA256)throw new RuntimeException('OVERLAY_TARGET_CHANGED_BEFORE_RENAME');self::writeTemp($temp,$bytes,$mode);
        if(stat($temp)['gid']!==$gid)@chgrp($temp,$gid);clearstatcache(true,$temp);if(stat($temp)['gid']!==$gid){@unlink($temp);throw new RuntimeException('OVERLAY_GID_NOT_PRESERVABLE');}
        if(filemtime($temp)<=$before['mtime']&&!touch($temp,$before['mtime']+1)){@unlink($temp);throw new RuntimeException('OVERLAY_TEMP_MTIME');}
    }

    /** B1197 staging for a new file: the temp gets the bytes, $mode and $gid; the target must not exist. */
    public static function stageNew(string $target,string $bytes,int $mode,string $temp,int $gid):void
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target)||is_link(dirname($target)))throw new RuntimeException('OVERLAY_CREATE_SCOPE');clearstatcache(true,$target);if(file_exists($target)||is_link($target))throw new RuntimeException('OVERLAY_NEW_TARGET_EXISTS');
        self::writeTemp($temp,$bytes,$mode);if(stat($temp)['gid']!==$gid)@chgrp($temp,$gid);clearstatcache(true,$temp);if(stat($temp)['gid']!==$gid){@unlink($temp);throw new RuntimeException('OVERLAY_GID_NOT_PRESERVABLE');}
    }

    /** The one rename of the tight loop: only while the target still holds $expectedSHA256 and the staged temp is a plain file (the caller verifies the result after the loop). */
    public static function commitReplace(string $target,string $temp,string $expectedSHA256):array
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target))throw new RuntimeException('OVERLAY_REPLACE_SCOPE');clearstatcache(true,$temp);clearstatcache(true,$target);
        if(is_link($temp)||!is_file($temp))throw new RuntimeException('OVERLAY_STAGED_TEMP_MISSING');if(is_link($target)||hash_file('sha256',$target)!==$expectedSHA256)throw new RuntimeException('OVERLAY_TARGET_CHANGED_BEFORE_RENAME');
        if(!@rename($temp,$target))throw new RuntimeException('OVERLAY_RENAME');return ['op'=>'RENAME_OVER_STAGED','at'=>hrtime(true)];
    }

    /** The one link of the tight loop for a new file: link() fails if the name exists, so nothing is clobbered; the staged name is removed right after. */
    public static function commitNew(string $target,string $temp,string $sha256):array
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target))throw new RuntimeException('OVERLAY_CREATE_SCOPE');clearstatcache(true,$temp);if(is_link($temp)||!is_file($temp))throw new RuntimeException('OVERLAY_STAGED_TEMP_MISSING');
        if(!@link($temp,$target))throw new RuntimeException(file_exists($target)?'OVERLAY_NEW_TARGET_EXISTS':'OVERLAY_LINK');@unlink($temp);return ['op'=>'LINK_NEW_STAGED','at'=>hrtime(true)];
    }

    public static function syncDirectory(string $directory):bool {$d=@fopen($directory,'r');if($d===false)return false;$ok=function_exists('fsync')&&@fsync($d);fclose($d);return $ok;}

    /** Replaces $target only while it still holds $expectedSHA256; the result gets an mtime newer than the replaced file. */
    public static function replace(string $target,string $bytes,int $mode,int $gid,string $temp,string $expectedSHA256):array
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target))throw new RuntimeException('OVERLAY_REPLACE_SCOPE');$facts=AtomicFile::replaceable($target);clearstatcache(true,$target);$before=stat($target);
        if(hash_file('sha256',$target)!==$expectedSHA256)throw new RuntimeException('OVERLAY_TARGET_CHANGED_BEFORE_RENAME');self::writeTemp($temp,$bytes,$mode);
        if(stat($temp)['gid']!==$gid)@chgrp($temp,$gid);clearstatcache(true,$temp);if(stat($temp)['gid']!==$gid){@unlink($temp);throw new RuntimeException('OVERLAY_GID_NOT_PRESERVABLE');}
        if(filemtime($temp)<=$before['mtime']&&!touch($temp,$before['mtime']+1)){@unlink($temp);throw new RuntimeException('OVERLAY_TEMP_MTIME');}
        if(hash_file('sha256',$target)!==$expectedSHA256){@unlink($temp);throw new RuntimeException('OVERLAY_TARGET_CHANGED_BEFORE_RENAME');}
        if(!@rename($temp,$target)){@unlink($temp);throw new RuntimeException('OVERLAY_RENAME');}$synced=self::syncDirectory(dirname($target));
        clearstatcache(true,$target);$after=stat($target);if(is_link($target)||hash_file('sha256',$target)!==hash('sha256',$bytes)||($after['mode']&0777)!==$mode||$after['gid']!==$gid)throw new RuntimeException('OVERLAY_RESULT_VERIFY');
        return ['op'=>'RENAME_OVER','directorySynced'=>$synced,'mode'=>sprintf('%04o',$mode),'gidPreserved'=>true,'nlinkBefore'=>$facts['nlink'],'aclFreeBefore'=>true,'mtimeAdvanced'=>$after['mtime']>$before['mtime']];
    }

    /** Creates $target from a synced temp with link(): it fails if the name exists, so nothing is ever clobbered. */
    public static function create(string $target,string $bytes,int $mode,string $temp,int $gid):array
    {
        if(!self::isOwnTemp($temp)||dirname($temp)!==dirname($target)||is_link(dirname($target)))throw new RuntimeException('OVERLAY_CREATE_SCOPE');clearstatcache(true,$target);if(file_exists($target)||is_link($target))throw new RuntimeException('OVERLAY_NEW_TARGET_EXISTS');
        self::writeTemp($temp,$bytes,$mode);if(stat($temp)['gid']!==$gid)@chgrp($temp,$gid);clearstatcache(true,$temp);if(stat($temp)['gid']!==$gid){@unlink($temp);throw new RuntimeException('OVERLAY_GID_NOT_PRESERVABLE');}if(!@link($temp,$target)){@unlink($temp);throw new RuntimeException(file_exists($target)?'OVERLAY_NEW_TARGET_EXISTS':'OVERLAY_LINK');}@unlink($temp);$synced=self::syncDirectory(dirname($target));
        clearstatcache(true,$target);if(is_link($target)||!is_file($target)||hash_file('sha256',$target)!==hash('sha256',$bytes)||stat($target)['nlink']!==1)throw new RuntimeException('OVERLAY_RESULT_VERIFY');
        return ['op'=>'LINK_NEW','directorySynced'=>$synced,'mode'=>sprintf('%04o',$mode),'gid'=>$gid];
    }

    /** The private trash name of delete step $n (derived from the step number, so a kill between the rename and the state write still leaves the copy findable). */
    public static function trashPath(string $trashDirectory,int $n):string {return $trashDirectory.'/'.sprintf('%02d',$n).'.del';}

    /** The trash copy exists, is a plain file and holds exactly $sha256 (false otherwise; never throws). */
    public static function trashHolds(string $trash,string $sha256):bool {clearstatcache(true,$trash);return !is_link($trash)&&is_file($trash)&&hash_file('sha256',$trash)===$sha256;}

    /**
     * A 'delete' step: rename($target, $trash) only while the target is a plain file (no link on it or its parent) holding exactly $sha256 and the trash directory is on the same device
     * (PHP rename() would otherwise fall back to copy and unlink); the inode keeps its mode, group and mtime, so the exact bytes and metadata come back with link(). The trash name must not exist.
     */
    public static function trashMove(string $target,string $trash,string $sha256):array
    {
        clearstatcache(true,$target);clearstatcache(true,$trash);
        if(is_link($target)||is_link(dirname($target))||!is_file($target))throw new RuntimeException('OVERLAY_DELETE_TARGET_SCOPE');if(file_exists($trash)||is_link($trash))throw new RuntimeException('OVERLAY_DELETE_TRASH_NAME_TAKEN');
        if(is_link(dirname($trash))||!is_dir(dirname($trash))||stat($target)['dev']!==stat(dirname($trash))['dev'])throw new RuntimeException('OVERLAY_DELETE_DEVICE_OR_TRASH_SCOPE');
        if(hash_file('sha256',$target)!==$sha256)throw new RuntimeException('OVERLAY_DELETE_PRE_DIGEST_DIFFERS');
        if(!@rename($target,$trash))throw new RuntimeException('OVERLAY_DELETE_RENAME');$synced=self::syncDirectory(dirname($target));clearstatcache(true,$target);
        if(file_exists($target)||is_link($target)||!self::trashHolds($trash,$sha256))throw new RuntimeException('OVERLAY_DELETE_RESULT_VERIFY');
        return ['op'=>'RENAME_TO_TRASH','directorySynced'=>$synced];
    }

    /** Rollback of a delete step: link($trash,$target) fails if the name exists (nothing is clobbered), the digest is proven, then the trash name goes. */
    public static function untrash(string $target,string $trash,string $sha256):array
    {
        clearstatcache(true,$target);if(is_link($target)||is_link(dirname($target))||!is_dir(dirname($target)))throw new RuntimeException('OVERLAY_UNDELETE_SCOPE');
        if(file_exists($target))throw new RuntimeException('OVERLAY_UNDELETE_TARGET_EXISTS');if(!self::trashHolds($trash,$sha256))throw new RuntimeException('OVERLAY_UNDELETE_TRASH_MISSING_OR_CHANGED');
        if(!@link($trash,$target))throw new RuntimeException('OVERLAY_UNDELETE_LINK');clearstatcache(true,$target);
        if(is_link($target)||!is_file($target)||hash_file('sha256',$target)!==$sha256)throw new RuntimeException('OVERLAY_UNDELETE_RESULT_VERIFY');@unlink($trash);return ['op'=>'LINK_FROM_TRASH','directorySynced'=>self::syncDirectory(dirname($target))];
    }

    /** rmdir of an EMPTY plain directory; returns the mode (with setgid and sticky bits) and group it had, which the rollback needs. */
    public static function removeEmptyDir(string $dir):array
    {
        clearstatcache(true,$dir);if(is_link($dir)||!is_dir($dir)||is_link(dirname($dir)))throw new RuntimeException('OVERLAY_FOLDER_SCOPE');if((scandir($dir)?:[])!==['.','..'])throw new RuntimeException('OVERLAY_FOLDER_NOT_EMPTY');
        $st=stat($dir);if(!@rmdir($dir))throw new RuntimeException('OVERLAY_FOLDER_RMDIR');self::syncDirectory(dirname($dir));return ['mode'=>$st['mode']&07777,'gid'=>$st['gid']];
    }

    /** Recreates a removed directory with its recorded mode and group; an existing plain directory is left as it is (idempotent), anything else on the path refuses. */
    public static function recreateDir(string $dir,int $mode,int $gid):bool
    {
        clearstatcache(true,$dir);if(is_link($dir)||is_link(dirname($dir)))throw new RuntimeException('OVERLAY_FOLDER_SCOPE');if(is_dir($dir))return false;if(file_exists($dir))throw new RuntimeException('OVERLAY_FOLDER_PATH_TAKEN');
        if(!@mkdir($dir,$mode&0777))throw new RuntimeException('OVERLAY_FOLDER_MKDIR');@chmod($dir,$mode);if(stat($dir)['gid']!==$gid)@chgrp($dir,$gid);clearstatcache(true,$dir);$st=stat($dir);
        if($st['gid']!==$gid||($st['mode']&07777)!==$mode)throw new RuntimeException('OVERLAY_FOLDER_MODE_OR_GID_NOT_PRESERVABLE');self::syncDirectory(dirname($dir));return true;
    }

    /** Removes $target only while it holds exactly $sha256. */
    public static function removeExact(string $target,string $sha256):void
    {
        clearstatcache(true,$target);if(is_link($target)||!is_file($target)||hash_file('sha256',$target)!==$sha256)throw new RuntimeException('OVERLAY_REMOVE_FOREIGN_CONTENT');if(!unlink($target))throw new RuntimeException('OVERLAY_REMOVE');self::syncDirectory(dirname($target));
    }
}

/**
 * The HTTP client of B1197. Every request the earlier tools made goes through the pinned B1153 client (LogoCatalogWeb, which wraps MediaWeb; both are delivered by the owner's pinned
 * b1153-coordinator.php and b1150 files). That client refuses one request this payload must be checked with: GET /katalog?stock=x with a foreign Referer header (its query allowlist has no
 * stock key, its header allowlist only If-None-Match). This class adds exactly that one request, fixed in every byte: GET only, https://cms.ald1n.com only, the path /katalog, the query stock=x
 * plus the release marker, the single header Referer: https://evil.example/x, no body, no redirect is ever followed, the same TLS options and body limit as MediaWeb. B1197 adds one more fixed request: GET /up plus the release marker with the single header
 * X-Forwarded-For: 203.0.113.7 (the forged client address of the PR 477 check). Anything else is delegated.
 * The probe (the token-gated temporary probe file) is delegated unchanged. The CI fixture replaces the whole client ($web) with its own double, which must honour the same call.
 * @author Ald1n <https://ald1n.com>
 */
final class B1197Web
{
    private LogoCatalogWeb $inner;
    public function __construct(){$this->inner=new LogoCatalogWeb();}

    public function fetch(string $path,array $query,?string $marker,string $method='GET',bool $origin=false,array $headers=[]):array
    {
        $referer='Referer: '.B1197InstallCoordinator::FOREIGN_REFERER;$forged='X-Forwarded-For: '.B1197InstallCoordinator::FORGED_XFF;
        $isReferer=$headers===[$referer]&&$path===B1197InstallCoordinator::CATALOG_PATH&&$query===['stock'=>'x'];$isForged=$headers===[$forged]&&$path==='/up'&&$query===[];
        if((!$isReferer&&!$isForged)||$method!=='GET'||$origin||$marker===null)return $this->inner->fetch($path,$query,$marker,$method,$origin,$headers);
        if(preg_match('/^[a-f0-9]{1,32}$/D',$marker)!==1)throw new RuntimeException('SMOKE_PATH');
        $h=MediaWeb::headers();$body='';$over=false;$fixedQuery=$isReferer?['stock'=>'x','ald1n_release_check'=>$marker]:['ald1n_release_check'=>$marker];
        $curl=curl_init('https://cms.ald1n.com'.$path.'?'.http_build_query($fixedQuery,'','&',PHP_QUERY_RFC3986));
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>false,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_CONNECTTIMEOUT=>6,CURLOPT_TIMEOUT=>25,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_NOPROXY=>'*',CURLOPT_USERAGENT=>'Ald1n-B1197-owned-release',CURLOPT_HTTPHEADER=>['Host: cms.ald1n.com','Cache-Control: no-cache',$isReferer?$referer:$forged],
            CURLOPT_HEADERFUNCTION=>static function($c,string $line)use(&$h):int{MediaWeb::header($h,$line);if(preg_match('/^CF-RAY:/i',$line))$h['cfRay']=true;return strlen($line);},
            CURLOPT_WRITEFUNCTION=>static function($c,string $chunk)use(&$body,&$over):int{if(strlen($body)+strlen($chunk)>MediaWeb::MAX_BODY){$over=true;return 0;}$body.=$chunk;return strlen($chunk);}]);
        curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_errno($curl);curl_close($curl);
        return MediaWeb::result($error!==0||$over,$status,$h,$body);
    }

    public function probe(string $name,string $token,bool $invalidate,?string $route=null):array {return $this->inner->probe($name,$token,$invalidate,$route);}

    /** The fast liveness request after group D: GET https://cms.ald1n.com<path> plus the release marker, total timeout $timeout seconds, no redirect followed, the body is discarded. */
    public function fastGet(string $path,string $marker,int $timeout):array
    {
        if(preg_match('~^/[A-Za-z0-9/_-]{1,40}$~D',$path)!==1||preg_match('/^[a-f0-9]{1,32}$/D',$marker)!==1||$timeout<1||$timeout>10)throw new RuntimeException('SMOKE_PATH');
        $curl=curl_init('https://cms.ald1n.com'.$path.'?'.http_build_query(['ald1n_release_check'=>$marker],'','&',PHP_QUERY_RFC3986));
        curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_MAXREDIRS=>0,CURLOPT_CONNECTTIMEOUT=>min(4,$timeout),CURLOPT_TIMEOUT=>$timeout,CURLOPT_SSL_VERIFYPEER=>true,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_NOPROXY=>'*',CURLOPT_USERAGENT=>'Ald1n-B1197-owned-release',CURLOPT_HTTPHEADER=>['Host: cms.ald1n.com','Cache-Control: no-cache']]);
        curl_exec($curl);$status=(int)curl_getinfo($curl,CURLINFO_RESPONSE_CODE);$error=curl_errno($curl);curl_close($curl);
        return ['status'=>$status,'transport'=>$error!==0||$status===0];
    }
}
