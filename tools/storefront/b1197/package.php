<?php
declare(strict_types=1);
use B1197InstallCoordinator as DR;
use CommissionsInstallCoordinator as DR56;
use B1157InstallCoordinator as DR57;
use B1158InstallCoordinator as DR58;
use B1160InstallCoordinator as DR60;
use B1161InstallCoordinator as DR61;
use B1163InstallCoordinator as DR63;
use B1164InstallCoordinator as DR64;
use B1165InstallCoordinator as DR65;
use B1166InstallCoordinator as DR66;
use B1168InstallCoordinator as DR68;
use B1169InstallCoordinator as DR69;
use DashboardReportsInstallCoordinator as DR55;
use AdminShellInstallCoordinator as AS54;
/**
 * Builds the B1197 operator ZIP with root-relative incoming/ members only. Everything is read from git at build time, never from a working tree: each payload file is git show <SOURCE_COMMIT>:<path> (origin/main 94de4be5, the merge
 * of PR 195, 200, 201, 202 and 209: commissions, orders and dashboard UI), the pre-state is git show BASE_COMMIT:<path> (d2c07f62, the B1155 payload commit: its apps/cms/current without tests is the live tree after Report1121), and the ten
 * earlier overlays (B1146: eabe16af over 77a3efea; B1147: 764bf513 over eabe16af; B1148: 56082845 over 764bf513; B1149: 7e748158 over eca7755c; B1150: 14e628ba over 7e748158; B1151: 43d3ab6e and ae00c5f6 over 14e628ba;
 * B1152: 8505b110 and cfe97253 over 7e22afd4; B1153: d760bb2c over af1e46a3; B1154: ad901a58 over 482d2fa5; B1155: d2c07f62 over ad901a58) turn the 8531-file runtime manifest into the live 8583-file tree. The payload is shipped as
 * flat incoming/b1197-payload-NN.bin members, so unzip never writes into the live CMS tree. The build fails unless:
 * - BASE is an ancestor of SOURCE, the B1155 payload commit IS BASE, and BASE and SOURCE are different commits;
 * - git diff --name-status BASE SOURCE restricted to apps/cms/current, minus apps/cms/current/tests/ and apps/cms/current/docs/, is exactly the coded STEPS set (69 files: 13 new, 56 modified) plus the two DELETED files, which are exactly
 *   the coded ORPHANS (they stay on the host: nothing is deleted; their bytes at BASE are their B1155 payload digests; nothing in the SOURCE tree includes them); nothing in that diff is under config/, composer.* or .env, under
 *   database/ only the two migration files (new), under routes/ only web.php and api.php, under bin/ only the three tools;
 * - every payload and pre-state digest equals the digest coded in B1197InstallCoordinator::DIGESTS (the reviewers' sha256 of the raw blobs);
 * - the B1146 to B1154 file sets equal the pinned coordinators' lists, each pre digest equals the live digest before it (manifest, or the earlier overlay's payload) and each new path is absent before; the B1155 file set, kinds and
 *   digests equal the pinned B1155 STEPS and DIGESTS (class DashboardReportsInstallCoordinator of the owner's b1155-coordinator.php, whose package checksums hash to the CHECKSUMS_SHA256 of Report1121);
 * - every B1197 pre digest equals the LIVE digest by the independent chain (B1155 payload, else B1154, ... else the runtime manifest; the source is printed per file), and each new path is absent everywhere;
 * - the backward compatibility facts hold in the shipped bytes: no public method of a modified class disappears, nothing at BASE names a new file or route, the routes files only gain the nine routes, and the order facts hold (routes after the
 *   controllers they name, every view that calls a new route after the routes, the provider after the calculator it binds, `use` and @include edges);
 * - the B1149 markers are in the bytes at BASE (the storefront is not in this payload), the B1155 markers are in the bytes at BASE and in the final bytes.
 * The B1134-B1155 helpers already on the host are verified by digest (package.json), not redelivered.
 * Besides the ZIP it writes b1197-digests.tsv (path, kind, group, source, pre digest, pre-state source, payload digest) next to it.
 * B1197: the B1160 payload (993e38fa over 8fc5a4c7, Report1127) and its accepted host state are a pinned prior layer; the pre-state of this rollout is the B1160 end state, the HOST_STATE old digests are the B1160 end state (the runtime manifest, or the B1160 host-state pin).
 * B1197: the B1161 payload (fffd817f over 993e38fa, Report1128: composer.lock) and its accepted host state are one more pinned prior layer; the pre-state of this rollout is the B1161 end state.
 * B1197: the B1163 payload (0958f2f2 over fffd817f, Report1131: the 16 files of PR 285 and 289, no host state) is one more pinned prior layer.
 * B1197: the B1164 payload (1d4e2d2a over 0958f2f2, Report1132: the 35 files of PR 297 to 299, no host state) is one more pinned prior layer; the pre-state of this rollout is the B1164 end state.
 * B1197: the B1165 payload (33375c57 over 1d4e2d2a, Report1134: 98 files, config/database.php and config/release.php with pinned host pre digests, no host state) is one more pinned prior layer.
 * B1197: the B1166 payload (17918c4a over 33375c57, Report1135: composer.lock and the Laravel 13.44.1 vendor bytes, no host state) is one more pinned prior layer; the pre-state of this rollout is the B1166 end state.
 * B1197: the B1168 payload (5c9b1f29 over 17918c4a, Report1136: 129 files, 110 of them vendor bytes of the three webauthn packages, no host state) is one more pinned prior layer; the pre-state of this rollout is the B1168 end state.
 * B1197: the B1169 payload (3a082216 over 5c9b1f29, Report1138: 7 files, config/public_storefront.php with a pinned host pre digest, no host state) is one more pinned prior layer; the pre-state of this rollout is the B1169 end state (8694 files).
 * B1197: the B1178 payload (fdaef22f over 238a533b, Report1150: composer.lock and the Laravel 13.47.0 vendor bytes, no host state) is a pinned prior layer.
 * B1197: the B1192 (Report1165), B1193 (PR 516, Report1166), B1194 (PR 520: composer.lock and vendor files, Report1167) and B1195 (PR 524, Report1168) payloads are pinned prior layers; the pre-state of this rollout is the B1195 end state.
 * B1197 itself ships PR 534, PR 536 and PR 538: application files from git, composer.lock and the 100 vendor files of vendor-ship.tsv from the two CI composer runtimes (last two arguments: the B1194 runtime and the runtime of the new lock). No migration.
 * The vendor steps (source 'V') of the pinned B1166, B1168 and B1178 layers are not in git: their post digests are the pinned ones (the CI builds those packages from their own runtimes and compares the members).
 * Usage: php package.php <repo root> <b1197 dir> <b1134 dir> <b1144 dir> <b1145 dir> <b1146 dir> <b1147 dir> <b1148 dir> <b1149 dir> <b1150 dir> <b1151 dir> <b1152 dir> <b1153 dir> <b1154 dir> <b1155 dir> <b1156 dir> <b1157 dir> <b1158 dir> <b1160 dir> <b1161 dir> <b1163 dir> <b1164 dir> <b1165 dir> <b1166 dir> <b1168 dir> <b1169 dir> <runtime-manifest.json (27th argument)> <output dir> <helper source commit> <source commit>
 * @author Ald1n <https://ald1n.com>
 */
[$self,$repo,$tools,$b1134,$b1144,$b1145,$b1146,$b1147,$b1148,$b1149,$b1150,$b1151,$b1152,$b1153,$b1154,$b1155,$b1156,$b1157,$b1158,$b1160,$b1161,$b1163,$b1164,$b1165,$b1166,$b1168,$b1169,$manifestPath,$out,$helper,$srcArg,$vendorOld,$vendorNew]=$argv+array_fill(0,33,null);
if(!is_dir((string)$repo.'/.git')&&!is_file((string)$repo.'/.git'))throw new RuntimeException('PACKAGE_REPO');if(!is_dir((string)$tools)||!is_dir((string)$b1152)||!is_dir((string)$b1153)||!is_dir((string)$b1154)||!is_dir((string)$b1155)||!is_dir((string)$b1156)||!is_dir((string)$b1157)||!is_dir((string)$b1158)||!is_dir((string)$b1160)||!is_dir((string)$b1161)||!is_dir((string)$b1163)||!is_dir((string)$b1164)||!is_dir((string)$b1165)||!is_dir((string)$b1166)||!is_dir((string)$b1168)||!is_dir((string)$b1169)||!is_file((string)$manifestPath)||!is_dir((string)$vendorOld.'/vendor')||!is_dir((string)$vendorNew.'/vendor')||!preg_match('/^[a-f0-9]{40}$/D',(string)$helper)||!preg_match('/^[a-f0-9]{40}$/D',(string)$srcArg))throw new RuntimeException('PACKAGE_ARGUMENTS');if(!is_dir($out)&&!mkdir($out,0755,true))throw new RuntimeException('PACKAGE_OUTPUT');
require $b1134.'/InstallFileOps.php';require $b1144.'/FreshnessProbe.php';require $b1144.'/LeanGates.php';require $b1144.'/LeanWeb.php';require $b1145.'/EnvFlags.php';require $b1145.'/MigrateUnclampCoordinator.php';require $b1146.'/OverlayProbe.php';require $b1146.'/OverlayWeb.php';require $b1146.'/OverlayCoordinator.php';require $b1147.'/CatalogWeb.php';require $b1147.'/CatalogOverlayCoordinator.php';require $b1148.'/GlassWeb.php';require $b1148.'/GlassOverlayCoordinator.php';require $b1149.'/StorefrontInstallCoordinator.php';require $b1150.'/MediaWeb.php';require $b1150.'/MediaInstallCoordinator.php';require $b1151.'/LegalAccountInstallCoordinator.php';require $b1152.'/OriginPinInstallCoordinator.php';require $b1153.'/LoadProbe.php';require $b1153.'/LogoCatalogInstallCoordinator.php';require $b1154.'/AdminShellInstallCoordinator.php';require $b1155.'/DashboardReportsInstallCoordinator.php';require $b1156.'/CommissionsInstallCoordinator.php';require $b1157.'/Payload.php';require $b1157.'/B1157InstallCoordinator.php';require $b1158.'/Payload.php';require $b1158.'/B1158InstallCoordinator.php';require $b1160.'/Payload.php';require $b1160.'/B1160InstallCoordinator.php';require $b1161.'/Payload.php';require $b1161.'/B1161InstallCoordinator.php';require $b1163.'/Payload.php';require $b1163.'/B1163InstallCoordinator.php';require $b1164.'/Payload.php';require $b1164.'/B1164InstallCoordinator.php';require $b1165.'/Payload.php';require $b1165.'/B1165InstallCoordinator.php';require $b1166.'/Payload.php';require $b1166.'/B1166InstallCoordinator.php';require $b1168.'/Payload.php';require $b1168.'/B1168InstallCoordinator.php';require $b1169.'/Payload.php';require $b1169.'/B1169InstallCoordinator.php';require dirname((string)$tools).'/b1167/Payload.php';require dirname((string)$tools).'/b1173/Payload.php';require dirname((string)$tools).'/b1174/Payload.php';require dirname((string)$tools).'/b1175/Payload.php';require dirname((string)$tools).'/b1176/Payload.php';require dirname((string)$tools).'/b1177/Payload.php';require dirname((string)$tools).'/b1178/Payload.php';require dirname((string)$tools).'/b1179/Payload.php';require dirname((string)$tools).'/b1180/Payload.php';require dirname((string)$tools).'/b1181/Payload.php';require dirname((string)$tools).'/b1182/Payload.php';require dirname((string)$tools).'/b1183/Payload.php';require dirname((string)$tools).'/b1184/Payload.php';require dirname((string)$tools).'/b1185/Payload.php';require dirname((string)$tools).'/b1186/Payload.php';require dirname((string)$tools).'/b1187/Payload.php';require dirname((string)$tools).'/b1188/Payload.php';require dirname((string)$tools).'/b1189/Payload.php';require dirname((string)$tools).'/b1190/Payload.php';require dirname((string)$tools).'/b1191/Payload.php';require dirname((string)$tools).'/b1192/Payload.php';require dirname((string)$tools).'/b1193/Payload.php';require dirname((string)$tools).'/b1194/Payload.php';require dirname((string)$tools).'/b1195/Payload.php';require dirname((string)$tools).'/b1196/Payload.php';require $tools.'/Payload.php';require $tools.'/B1197InstallCoordinator.php';
if(DR::STEPS===[])throw new RuntimeException('B1197_PAYLOAD_NOT_FILLED_IN');
const CMS='apps/cms/current/';const B1146_BASE='77a3efea';const INSTALLED='ef3f927b77ba573881c2b6dba341732c417e6725';
const MARKERS=DR::MARKERS;
$base=DR::B1169_COMMIT;$b1167Commit=DR::B1167_COMMIT;$b1174Commit=B1174Payload::SOURCE_COMMIT;$b1175Commit=B1175Payload::SOURCE_COMMIT;$b1176Commit=B1176Payload::SOURCE_COMMIT;$b1177Commit=B1177Payload::SOURCE_COMMIT;$b1178Commit=B1178Payload::SOURCE_COMMIT;$b1179Commit=B1179Payload::SOURCE_COMMIT;$b1180Commit=B1180Payload::SOURCE_COMMIT;$b1181Commit=B1181Payload::SOURCE_COMMIT;$b1182Commit=B1182Payload::SOURCE_COMMIT;$b1183Commit=B1183Payload::SOURCE_COMMIT;$b1184Commit=B1184Payload::SOURCE_COMMIT;$b1185Commit=B1185Payload::SOURCE_COMMIT;$b1186Commit=B1186Payload::SOURCE_COMMIT;$b1187Commit=B1187Payload::SOURCE_COMMIT;$b1188Commit=B1188Payload::SOURCE_COMMIT;$b1189Commit=DR::B1189_COMMIT;$b1190Commit=DR::B1190_COMMIT;$b1191Commit=DR::B1191_COMMIT;$b1192Commit=DR::B1192_COMMIT;$b1193Commit=DR::B1193_COMMIT;$b1194Commit=DR::B1194_COMMIT;$b1195Commit=DR::B1195_COMMIT;$b1196Commit=DR::B1196_COMMIT;$mcpBase=DR::BASE_COMMIT;$b1173Commit=B1173Payload::SOURCE_COMMIT;$b1169Base=DR::B1169_BASE_COMMIT;$b1168Base=DR::B1168_BASE_COMMIT;$b1166Base=DR::B1166_BASE_COMMIT;$b1165Base=DR::B1165_BASE_COMMIT;$b1164Base=DR::B1164_BASE_COMMIT;$b1163Base=DR::B1163_BASE_COMMIT;$b1161Base=DR::B1161_BASE_COMMIT;$b1160Base=DR::B1160_BASE_COMMIT;$b1158Base=DR::B1158_BASE_COMMIT;$b1157Base=DR::B1157_BASE_COMMIT;$b1156Commit=DR56::SOURCE_COMMIT;$b1156Base=DR::B1155_COMMIT;$payloadCommit=DR::SOURCE_COMMIT;$b1155Base=DR::B1155_BASE_COMMIT;$b1155Commit=DR::B1155_COMMIT;$b1154Base=DR::B1154_BASE_COMMIT;$b1154Commit=DR::B1154_COMMIT;$b1153Base=DR::B1153_BASE_COMMIT;$b1153Commit=DR::B1153_COMMIT;$b1152Base=DR::B1152_BASE_COMMIT;$b1152Url=DR::B1152_URL_COMMIT;$b1152Pdf=DR::B1152_PDF_COMMIT;$b1152Main=DR::B1152_MAIN_COMMIT;$b1151Email=DR::B1151_EMAIL_COMMIT;$b1151Throttle=DR::B1151_THROTTLE_COMMIT;$b1150Source=DR::B1150_COMMIT;$store=DR::STOREFRONT_COMMIT;$storeBase=DR::STOREFRONT_BASE_COMMIT;$storeMain=DR::STOREFRONT_MAIN_COMMIT;$glass=DR::GLASS_COMMIT;$catalog=DR::CATALOG_COMMIT;$legal=DR::LEGAL_COMMIT;
// The workflow passes the source it reviewed; it must be the commit the coordinator is pinned to.
if($srcArg!==$payloadCommit)throw new RuntimeException('PACKAGE_SOURCE_ARGUMENT_DIFFERS_FROM_THE_PINNED_SOURCE');
$git=static function(array $args,bool $allowFail=false)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$args),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);$rc=proc_close($p);if($rc!==0){if($allowFail)return null;throw new RuntimeException('PACKAGE_GIT_'.$args[0]);}return (string)$o;};
$blob=static fn(string $commit,string $path):string=>(string)$git(['show',$commit.':'.CMS.$path]);
foreach([$payloadCommit,$base,$b1167Commit,$b1174Commit,$b1175Commit,$b1176Commit,$b1177Commit,$b1178Commit,$b1179Commit,$b1180Commit,$b1181Commit,$b1182Commit,$b1183Commit,$b1184Commit,$b1185Commit,$b1186Commit,$b1187Commit,$b1188Commit,$b1189Commit,$b1190Commit,$b1191Commit,$b1192Commit,$b1193Commit,$b1194Commit,$b1195Commit,$b1196Commit,$mcpBase,$b1169Base,$b1168Base,$b1166Base,$b1165Base,$b1164Base,$b1163Base,$b1161Base,$b1160Base,$b1158Base,$b1156Commit,$b1154Commit,$b1154Base,$b1153Commit,$b1153Base,$b1152Url,$b1152Pdf,$b1152Base,$b1152Main,$b1151Email,$b1151Throttle,$b1150Source,$store,$storeBase,$storeMain,$glass,$catalog,$legal,INSTALLED,$b1155Commit,$b1155Base] as $c)if(trim((string)$git(['rev-parse','--verify',$c.'^{commit}']))!==$c)throw new RuntimeException('PACKAGE_COMMIT_'.substr($c,0,8));
if($legal!==OverlayCoordinator::SOURCE_COMMIT||$catalog!==CatalogOverlayCoordinator::SOURCE_COMMIT||$legal!==CatalogOverlayCoordinator::BASE_COMMIT||$glass!==GlassOverlayCoordinator::SOURCE_COMMIT||$catalog!==GlassOverlayCoordinator::BASE_COMMIT||$legal!==GlassOverlayCoordinator::MAIN_COMMIT)throw new RuntimeException('PACKAGE_CHAIN_COMMITS_DIFFER_FROM_THE_PINNED_COORDINATORS');
if($store!==StorefrontInstallCoordinator::SOURCE_COMMIT||$storeBase!==StorefrontInstallCoordinator::BASE_COMMIT||$storeMain!==StorefrontInstallCoordinator::MAIN_COMMIT||$glass!==StorefrontInstallCoordinator::GLASS_COMMIT||$catalog!==StorefrontInstallCoordinator::CATALOG_COMMIT||$legal!==StorefrontInstallCoordinator::LEGAL_COMMIT)throw new RuntimeException('PACKAGE_B1149_COMMITS_DIFFER_FROM_THE_PINNED_B1149_COORDINATOR');
if($b1150Source!==MediaInstallCoordinator::SOURCE_COMMIT||$store!==MediaInstallCoordinator::BASE_COMMIT||MediaInstallCoordinator::MEDIA_ROUTE_NAME!==DR::MEDIA_ROUTE_NAME)throw new RuntimeException('PACKAGE_B1150_COMMITS_DIFFER_FROM_THE_PINNED_B1150_COORDINATOR');
if($b1151Email!==LegalAccountInstallCoordinator::EMAIL_COMMIT||$b1151Throttle!==LegalAccountInstallCoordinator::THROTTLE_COMMIT||$b1150Source!==LegalAccountInstallCoordinator::BASE_COMMIT)throw new RuntimeException('PACKAGE_B1151_COMMITS_DIFFER_FROM_THE_PINNED_B1151_COORDINATOR');
if($b1152Url!==OriginPinInstallCoordinator::URL_COMMIT||$b1152Pdf!==OriginPinInstallCoordinator::PDF_COMMIT||$b1152Base!==OriginPinInstallCoordinator::BASE_COMMIT||$b1152Main!==OriginPinInstallCoordinator::MAIN_COMMIT||$b1151Email!==OriginPinInstallCoordinator::B1151_EMAIL_COMMIT||$b1151Throttle!==OriginPinInstallCoordinator::B1151_THROTTLE_COMMIT||$b1150Source!==OriginPinInstallCoordinator::B1150_COMMIT||DR::B1152_PASS!==OriginPinInstallCoordinator::FINAL_PASS||DR55::ROUTES!==OriginPinInstallCoordinator::ROUTES||DR::EXPECTED_APP_URL!==OriginPinInstallCoordinator::EXPECTED_APP_URL)throw new RuntimeException('PACKAGE_B1152_COMMITS_DIFFER_FROM_THE_PINNED_B1152_COORDINATOR');
if($b1153Commit!==LogoCatalogInstallCoordinator::SOURCE_COMMIT||$b1153Base!==LogoCatalogInstallCoordinator::BASE_COMMIT||DR::B1153_PASS!==LogoCatalogInstallCoordinator::FINAL_PASS||DR55::ROUTES!==LogoCatalogInstallCoordinator::ROUTES||DR::EXPECTED_APP_URL!==LogoCatalogInstallCoordinator::EXPECTED_APP_URL||DR::MANIFEST_SHA!==LogoCatalogInstallCoordinator::MANIFEST_SHA||DR::B1153_TREE_FILES!==LogoCatalogInstallCoordinator::installedTreeFiles()||$b1152Url!==LogoCatalogInstallCoordinator::B1152_URL_COMMIT||$b1152Pdf!==LogoCatalogInstallCoordinator::B1152_PDF_COMMIT||$b1152Base!==LogoCatalogInstallCoordinator::B1152_BASE_COMMIT)throw new RuntimeException('PACKAGE_B1153_COMMITS_DIFFER_FROM_THE_PINNED_B1153_COORDINATOR');
if($b1154Commit!==AS54::SOURCE_COMMIT||$b1154Base!==AS54::BASE_COMMIT||$b1153Commit!==AS54::B1153_COMMIT||$b1153Base!==AS54::B1153_BASE_COMMIT||DR::B1154_PASS!==AS54::FINAL_PASS||DR55::ROUTES!==AS54::ROUTES||DR::EXPECTED_APP_URL!==AS54::EXPECTED_APP_URL||DR::MANIFEST_SHA!==AS54::MANIFEST_SHA||DR::B1154_TREE_FILES!==AS54::installedTreeFiles()||DR::B1154_FILES!==count(AS54::STEPS)||$b1155Base!==$b1154Commit)throw new RuntimeException('PACKAGE_B1154_COMMITS_DIFFER_FROM_THE_PINNED_B1154_COORDINATOR');
if($b1155Commit!==DR55::SOURCE_COMMIT||$b1155Base!==DR55::BASE_COMMIT||DR::B1155_PASS!==DR55::FINAL_PASS||DR55::ROUTES_AFTER!==DR56::ROUTES||DR::B1155_TREE_FILES!==DR55::installedTreeFiles()||DR::B1155_FILES!==count(DR55::STEPS)||DR56::BASE_COMMIT!==$b1155Commit||DR::EXPECTED_APP_URL!==DR55::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR55::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1155_COMMITS_DIFFER_FROM_THE_PINNED_B1155_COORDINATOR');
if($b1157Base!==DR56::SOURCE_COMMIT||DR::B1156_PASS!==DR56::FINAL_PASS||DR57::ROUTES!==DR56::ROUTES_AFTER||DR::B1156_TREE_FILES!==DR56::installedTreeFiles()||DR::B1156_FILES!==count(DR56::STEPS)||DR::EXPECTED_APP_URL!==DR56::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR56::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1156_COMMITS_DIFFER_FROM_THE_PINNED_B1156_COORDINATOR');
if($b1158Base!==DR57::SOURCE_COMMIT||$b1157Base!==DR57::BASE_COMMIT||DR::B1157_PASS!==DR57::FINAL_PASS||DR58::ROUTES!==DR57::ROUTES_AFTER||DR58::RAN!==DR57::RAN_AFTER||DR::B1157_TREE_FILES!==DR57::installedTreeFiles()||DR::B1157_FILES!==count(DR57::STEPS)||DR::EXPECTED_APP_URL!==DR57::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR57::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1157_COMMITS_DIFFER_FROM_THE_PINNED_B1157_COORDINATOR');
if($b1160Base!==DR58::SOURCE_COMMIT||$b1158Base!==DR58::BASE_COMMIT||DR::B1158_PASS!==DR58::FINAL_PASS||DR60::ROUTES!==DR58::ROUTES_AFTER||DR60::RAN!==DR58::RAN_AFTER||DR::B1158_TREE_FILES!==DR58::installedTreeFiles()||DR::B1158_FILES!==count(DR58::STEPS)||DR::EXPECTED_APP_URL!==DR58::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR58::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1158_COMMITS_DIFFER_FROM_THE_PINNED_B1158_COORDINATOR');
if($b1161Base!==DR60::SOURCE_COMMIT||$b1160Base!==DR60::BASE_COMMIT||DR::B1160_PASS!==DR60::FINAL_PASS||DR61::ROUTES!==DR60::ROUTES_AFTER||DR61::RAN!==DR60::RAN_AFTER||DR::B1160_TREE_FILES!==DR60::installedTreeFiles()||DR::B1160_HOST_TREE_FILES!==DR60::HOST_TREE_FILES||DR::B1160_FILES!==count(DR60::STEPS)||DR::EXPECTED_APP_URL!==DR60::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR60::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1160_COMMITS_DIFFER_FROM_THE_PINNED_B1160_COORDINATOR');
if($b1163Base!==DR61::SOURCE_COMMIT||$b1161Base!==DR61::BASE_COMMIT||DR::B1161_PASS!==DR61::FINAL_PASS||DR63::ROUTES!==DR61::ROUTES_AFTER||DR63::RAN!==DR61::RAN_AFTER||DR::B1161_TREE_FILES!==DR61::installedTreeFiles()||DR::B1161_HOST_TREE_FILES!==DR61::HOST_TREE_FILES||DR::B1161_FILES!==count(DR61::STEPS)||DR::EXPECTED_APP_URL!==DR61::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR61::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1161_COMMITS_DIFFER_FROM_THE_PINNED_B1161_COORDINATOR');
if($b1164Base!==DR63::SOURCE_COMMIT||$b1163Base!==DR63::BASE_COMMIT||DR::B1163_PASS!==DR63::FINAL_PASS||DR64::ROUTES!==DR63::ROUTES_AFTER||DR64::RAN!==DR63::RAN_AFTER||DR::B1163_TREE_FILES!==DR63::installedTreeFiles()||DR::B1163_HOST_TREE_FILES!==DR63::HOST_TREE_FILES||DR::B1163_FILES!==count(DR63::STEPS)||DR63::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR63::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR63::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1163_COMMITS_DIFFER_FROM_THE_PINNED_B1163_COORDINATOR');
if($b1165Base!==DR64::SOURCE_COMMIT||$b1164Base!==DR64::BASE_COMMIT||DR::B1164_PASS!==DR64::FINAL_PASS||DR65::ROUTES!==DR64::ROUTES_AFTER||DR65::RAN!==DR64::RAN_AFTER||DR::B1164_TREE_FILES!==DR64::installedTreeFiles()||DR::B1164_HOST_TREE_FILES!==DR64::HOST_TREE_FILES||DR::B1164_FILES!==count(DR64::STEPS)||DR64::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR64::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR64::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1164_COMMITS_DIFFER_FROM_THE_PINNED_B1164_COORDINATOR');
if($b1166Base!==DR65::SOURCE_COMMIT||$b1165Base!==DR65::BASE_COMMIT||DR::B1165_PASS!==DR65::FINAL_PASS||DR66::ROUTES!==DR65::ROUTES_AFTER||DR66::RAN!==DR65::RAN_AFTER||DR::B1165_TREE_FILES!==DR65::installedTreeFiles()||DR::B1165_HOST_TREE_FILES!==DR65::HOST_TREE_FILES||DR::B1165_FILES!==count(DR65::STEPS)||DR65::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR65::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR65::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1165_COMMITS_DIFFER_FROM_THE_PINNED_B1165_COORDINATOR');
if($b1168Base!==DR66::SOURCE_COMMIT||$b1166Base!==DR66::BASE_COMMIT||DR::B1166_PASS!==DR66::FINAL_PASS||DR68::ROUTES!==DR66::ROUTES_AFTER||DR68::RAN!==DR66::RAN_AFTER||DR::B1166_TREE_FILES!==DR66::installedTreeFiles()||DR::B1166_HOST_TREE_FILES!==DR66::HOST_TREE_FILES||DR::B1166_FILES!==count(DR66::STEPS)||DR66::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR66::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR66::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1166_COMMITS_DIFFER_FROM_THE_PINNED_B1166_COORDINATOR');
if($b1169Base!==DR68::SOURCE_COMMIT||$b1168Base!==DR68::BASE_COMMIT||DR::B1168_PASS!==DR68::FINAL_PASS||DR69::ROUTES!==DR68::ROUTES_AFTER||DR69::RAN!==DR68::RAN_AFTER||DR::B1168_TREE_FILES!==DR68::installedTreeFiles()||DR::B1168_HOST_TREE_FILES!==DR68::HOST_TREE_FILES||DR::B1168_FILES!==count(DR68::STEPS)||DR68::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR68::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR68::MANIFEST_SHA)throw new RuntimeException('PACKAGE_B1168_COMMITS_DIFFER_FROM_THE_PINNED_B1168_COORDINATOR');
if($base!==DR69::SOURCE_COMMIT||$b1169Base!==DR69::BASE_COMMIT||DR::B1169_PASS!==DR69::FINAL_PASS||DR::B1169_ROUTES!==DR69::ROUTES_AFTER||B1175Payload::RAN!==DR69::RAN_AFTER||DR::B1169_TREE_FILES!==DR69::installedTreeFiles()||DR::B1169_HOST_TREE_FILES!==DR69::HOST_TREE_FILES||DR::B1169_FILES!==count(DR69::STEPS)||DR69::HOST_STATE!==[]||DR::EXPECTED_APP_URL!==DR69::EXPECTED_APP_URL||DR::MANIFEST_SHA!==DR69::MANIFEST_SHA||DR::CONFIG_SHA!==DR69::CONFIG_SHA)throw new RuntimeException('PACKAGE_B1169_COMMITS_DIFFER_FROM_THE_PINNED_B1169_COORDINATOR');
// The config allowlist: every config/, composer.* (except composer.lock) or .env step must be a SHIP_CONFIG path with exactly its pinned [pre, payload] digests; a third config path or other digests stop the build.
foreach(DR::STEPS as [$cp,$ck])if(DR::configComposerEnv($cp)&&!DR::shippedConfig($cp,DR::DIGESTS[$cp]??null,$ck))throw new RuntimeException('PACKAGE_CONFIG_COMPOSER_ENV_CHANGE_STOP_AND_REPORT_'.$cp);
if($payloadCommit===$base||$b1154Base===$base||$b1154Base===$b1153Commit||$b1153Commit===$b1153Base||$b1152Url===$b1152Pdf||$b1152Url===$b1152Base||$b1152Pdf===$b1152Base)throw new RuntimeException('PACKAGE_HEADS_NOT_DISTINCT');
foreach([[$legal,$catalog],[$catalog,$glass],[$storeBase,$store],[$store,$b1150Source],[$b1150Source,$b1151Email],[$b1150Source,$b1151Throttle],[$b1152Base,$b1152Url],[$b1152Base,$b1152Pdf],[$b1152Url,$b1153Base],[$b1152Pdf,$b1153Base],[$b1152Base,$b1153Base],[$b1153Base,$b1153Commit],[$b1153Commit,$b1154Base],[$b1154Base,$b1154Commit],[$b1154Commit,$b1155Base],[$b1155Base,$b1155Commit],[$b1155Commit,$b1156Commit],[$b1156Commit,$b1160Base],[$b1160Base,$b1161Base],[$b1161Base,$b1163Base],[$b1163Base,$b1164Base],[$b1164Base,$b1165Base],[$b1165Base,$b1166Base],[$b1166Base,$b1168Base],[$b1168Base,$b1169Base],[$b1169Base,$base],[$base,$b1167Commit],[$b1167Commit,$b1174Commit],[$b1174Commit,$b1175Commit],[$b1175Commit,$b1176Commit],[$b1176Commit,$b1177Commit],[$b1177Commit,$b1178Commit],[$b1178Commit,$b1179Commit],[$b1179Commit,$b1180Commit],[$b1180Commit,$b1181Commit],[$b1181Commit,$b1182Commit],[$b1182Commit,$b1183Commit],[$b1183Commit,$b1184Commit],[$b1184Commit,$b1185Commit],[$b1185Commit,$b1186Commit],[$b1186Commit,$b1187Commit],[$b1187Commit,$b1188Commit],[$b1188Commit,$b1189Commit],[$b1189Commit,$b1190Commit],[$b1190Commit,$b1191Commit],[$b1191Commit,$b1192Commit],[$b1192Commit,$b1193Commit],[$b1193Commit,$b1194Commit],[$b1194Commit,$b1195Commit],[$b1195Commit,$b1196Commit],[$b1196Commit,$payloadCommit],[$mcpBase,$payloadCommit]] as [$a,$b])if($git(['merge-base','--is-ancestor',$a,$b],true)===null)throw new RuntimeException('PACKAGE_NOT_AN_ANCESTOR_'.substr($a,0,8).'_'.substr($b,0,8));
if($git(['diff','--quiet',$glass,$storeBase,'--','apps/cms/current'],true)===null)throw new RuntimeException('PACKAGE_B1149_BASE_TREE_DIFFERS_FROM_THE_B1148_PAYLOAD_HEAD');
$b1146Base=trim((string)$git(['rev-parse','--verify',B1146_BASE.'^{commit}']));if(!preg_match('/^77a3efea[a-f0-9]{32}$/D',$b1146Base))throw new RuntimeException('PACKAGE_B1146_BASE');
if($git(['diff','--quiet',INSTALLED,$b1146Base,'--','apps/cms/current'],true)===null)throw new RuntimeException('PACKAGE_INSTALLED_TREE_DIFFERS_FROM_B1146_BASE');
$diff=static function(string $from,string $to,?string $scope='apps/cms/current')use($git):array{$d=[];$args=['diff','--no-renames','--name-status',$from,$to];if($scope!==null)array_push($args,'--',$scope);foreach(explode("\n",trim((string)$git($args))) as $line){if($line==='')continue;if(!preg_match('~^([AMD])\t(\S+)$~D',$line,$m))throw new RuntimeException('PACKAGE_DIFF_LINE');$d[$m[2]]=$m[1];}ksort($d,SORT_STRING);return $d;};
$cms=static function(array $d):array{$o=[];foreach($d as $p=>$k){if(!str_starts_with($p,CMS)||$k==='D')throw new RuntimeException('PACKAGE_DIFF_OUTSIDE_CMS_OR_DELETE_'.$p);$o[substr($p,strlen(CMS))]=$k;}return $o;};
$manifest=json_decode((string)file_get_contents($manifestPath),true,512,JSON_THROW_ON_ERROR);if(hash_file('sha256',$manifestPath)!==DR::MANIFEST_SHA||count($manifest['files'])!==DR::MANIFEST_FILES)throw new RuntimeException('PACKAGE_RUNTIME_MANIFEST');$byPath=[];foreach($manifest['files'] as $f)$byPath[$f['path']]=$f['sha256'];

// B1146 (PR #152 = main eabe16af over 77a3efea), as the B1147 and B1148 builds compute it.
$d1146=$cms($diff($b1146Base,$legal));foreach(['tests/Feature/PublicLegalPagesB1146Test.php'=>'A','tests/Feature/PublicMerchantSettingsB801Test.php'=>'M'] as $p=>$k){if(($d1146[$p]??null)!==$k)throw new RuntimeException('PACKAGE_B1146_EXCLUDED_TEST_SET');unset($d1146[$p]);}
$e=[];foreach(OverlayCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);if($d1146!==$e)throw new RuntimeException('PACKAGE_B1146_FILE_SET');
$b1146Overlay=[];$b1146Sha=[];
foreach(OverlayCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($legal,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1146Base,$p)):null;
    if($kind==='modified'&&($byPath[$p]??null)!==$pre)throw new RuntimeException('PACKAGE_B1146_PRE_NOT_MANIFEST');if($kind==='new'&&isset($byPath[$p]))throw new RuntimeException('PACKAGE_B1146_NEW_IN_MANIFEST');
    $b1146Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1146Sha[$p]=$sha;
}
// B1147 (PR #154 head 764bf513 over eabe16af, tests excluded).
$d1147=$cms($diff($legal,$catalog));foreach(array_keys($d1147) as $p)if(str_starts_with($p,'tests/'))unset($d1147[$p]);
$e=[];foreach(CatalogOverlayCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);if($d1147!==$e)throw new RuntimeException('PACKAGE_B1147_FILE_SET');
$b1147Overlay=[];$b1147Sha=[];
foreach(CatalogOverlayCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($catalog,$p));$pre=$kind==='modified'?hash('sha256',$blob($legal,$p)):null;
    if($kind==='modified'&&($b1146Sha[$p]??($byPath[$p]??null))!==$pre)throw new RuntimeException('PACKAGE_B1147_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])))throw new RuntimeException('PACKAGE_B1147_NEW_ALREADY_LIVE');
    $b1147Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1147Sha[$p]=$sha;
}
// B1148 (PR #155 head 56082845 over 764bf513, tests and workflows excluded), as the approved B1148 build computes it.
$all=$diff($catalog,$glass,null);foreach(array_keys($all) as $p)if(str_starts_with($p,CMS.'tests/')||str_starts_with($p,'.github/workflows/'))unset($all[$p]);
$d1148=$cms($all);$e=[];foreach(GlassOverlayCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);if($d1148!==$e)throw new RuntimeException('PACKAGE_B1148_FILE_SET');
$b1148Overlay=[];$b1148Sha=[];
foreach(GlassOverlayCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($glass,$p));$pre=$kind==='modified'?hash('sha256',$blob($catalog,$p)):null;
    if($kind==='modified'&&($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))!==$pre)throw new RuntimeException('PACKAGE_B1148_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])))throw new RuntimeException('PACKAGE_B1148_NEW_ALREADY_LIVE');
    $b1148Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1148Sha[$p]=$sha;
}
// B1149 (7e748158 over eca7755c = the B1148 payload head tree; tests, workflows and docs excluded), as the approved B1149 build computes it.
$whole=$diff($storeBase,$store,null);foreach(array_keys($whole) as $p)if(str_starts_with($p,CMS.'tests/')||str_starts_with($p,'.github/workflows/')||str_starts_with($p,'docs/'))unset($whole[$p]);
$d1149=$cms($whole);$e=[];foreach(StorefrontInstallCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);if($d1149!==$e)throw new RuntimeException('PACKAGE_B1149_FILE_SET');
$b1149Overlay=[];$b1149Sha=[];
foreach(StorefrontInstallCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($store,$p));$pre=$kind==='modified'?hash('sha256',$blob($storeBase,$p)):null;
    if($kind==='modified'&&($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))!==$pre)throw new RuntimeException('PACKAGE_B1149_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])))throw new RuntimeException('PACKAGE_B1149_NEW_ALREADY_LIVE');
    $b1149Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1149Sha[$p]=$sha;
}
// B1150 (14e628ba over 7e748158; tests, bin, workflows and docs excluded), as the approved B1150 build computes it.
$whole=$diff($store,$b1150Source,null);foreach(array_keys($whole) as $p)if(str_starts_with($p,CMS.'tests/')||str_starts_with($p,CMS.'bin/')||str_starts_with($p,'.github/workflows/')||str_starts_with($p,'docs/'))unset($whole[$p]);
$d1150=$cms($whole);$e=[];foreach(MediaInstallCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);if($d1150!==$e)throw new RuntimeException('PACKAGE_B1150_FILE_SET');
$b1150Overlay=[];$b1150Sha=[];
foreach(MediaInstallCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1150Source,$p));$pre=$kind==='modified'?hash('sha256',$blob($store,$p)):null;
    if($kind==='modified'&&($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))))!==$pre)throw new RuntimeException('PACKAGE_B1150_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])))throw new RuntimeException('PACKAGE_B1150_NEW_ALREADY_LIVE');
    $b1150Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1150Sha[$p]=$sha;
}

// B1151 (the pinned B1151 STEPS: 43d3ab6e and ae00c5f6 over 14e628ba; tests, bin, workflows and docs excluded), as the approved B1151 build computes it.
$expected1151=['E'=>[],'T'=>[]];foreach(LegalAccountInstallCoordinator::STEPS as [$p,$kind,,$src])$expected1151[$src][$p]=$kind==='new'?'A':'M';foreach($expected1151 as &$x)ksort($x,SORT_STRING);unset($x);
$perHead1151=[];foreach(['E'=>$b1151Email,'T'=>$b1151Throttle] as $key=>$head){$whole=$diff($b1150Source,$head,null);foreach(array_keys($whole) as $p)if(str_starts_with($p,CMS.'tests/')||str_starts_with($p,CMS.'bin/')||str_starts_with($p,'.github/workflows/')||str_starts_with($p,'docs/'))unset($whole[$p]);$perHead1151[$key]=$cms($whole);}
if($perHead1151!==$expected1151)throw new RuntimeException('PACKAGE_B1151_FILE_SET');
$b1151Overlay=[];$b1151Sha=[];
foreach(LegalAccountInstallCoordinator::STEPS as [$p,$kind,,$src]){
    $sha=hash('sha256',$blob(LegalAccountInstallCoordinator::sourceCommit($src),$p));$pre=$kind==='modified'?hash('sha256',$blob($b1150Source,$p)):null;
    if($kind==='modified'&&($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))))!==$pre)throw new RuntimeException('PACKAGE_B1151_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])))throw new RuntimeException('PACKAGE_B1151_NEW_ALREADY_LIVE');
    // The code base is the live tree: its blob of every B1151 file is the B1151 payload.
    if(hash('sha256',$blob($b1152Base,$p))!==$sha)throw new RuntimeException('PACKAGE_B1151_PAYLOAD_NOT_IN_THE_CODE_BASE_'.$p);
    $b1151Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1151Sha[$p]=$sha;
}

// B1152 (the pinned B1152 STEPS: 8505b110 and cfe97253 over 7e22afd4; tests, bin, workflows and docs excluded), as the approved B1152 build computes it.
$drop=static fn(string $p):bool=>str_starts_with($p,CMS.'tests/')||str_starts_with($p,CMS.'bin/')||str_starts_with($p,'.github/workflows/')||str_starts_with($p,'docs/');
$expected1152=['U'=>[],'P'=>[]];foreach(OriginPinInstallCoordinator::STEPS as [$p,$kind,,$s1])$expected1152[$s1][$p]=$kind==='new'?'A':'M';foreach($expected1152 as &$x)ksort($x,SORT_STRING);unset($x);
$perHead1152=[];foreach(['U'=>$b1152Url,'P'=>$b1152Pdf] as $key=>$head){$whole=$diff($b1152Base,$head,null);foreach(array_keys($whole) as $p)if($drop($p))unset($whole[$p]);$perHead1152[$key]=$cms($whole);}
if($perHead1152!==$expected1152)throw new RuntimeException('PACKAGE_B1152_FILE_SET');
$b1152Overlay=[];$b1152Sha=[];
foreach(OriginPinInstallCoordinator::STEPS as [$p,$kind,,$s1]){
    $sha=hash('sha256',$blob(OriginPinInstallCoordinator::sourceCommit($s1),$p));$pre=$kind==='modified'?hash('sha256',$blob($b1152Base,$p)):null;
    if($kind==='modified'&&($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))))))!==$pre)throw new RuntimeException('PACKAGE_B1152_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])))throw new RuntimeException('PACKAGE_B1152_NEW_ALREADY_LIVE');
    // The digests the B1152 coordinator that the owner ran has coded, and the B1153 code base (af1e46a3, the live tree after Report1118): its blob of every B1152 file is the B1152 payload.
    if(OriginPinInstallCoordinator::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1152_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    if(hash('sha256',$blob($b1153Base,$p))!==$sha)throw new RuntimeException('PACKAGE_B1152_PAYLOAD_NOT_IN_PRODUCTION_'.$p);
    $b1152Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1152Sha[$p]=$sha;
}
// Production after B1152 is the B1153 code base af1e46a3: the diff from the B1152 code base to it (apps/cms/current, minus tests and bin) is exactly the nine B1152 files and nothing else.
$prod=$diff($b1152Base,$b1153Base);foreach(array_keys($prod) as $p)if($drop($p))unset($prod[$p]);$prod=$cms($prod);$want=$expected1152['U']+$expected1152['P'];ksort($want,SORT_STRING);
if($prod!==$want)throw new RuntimeException('PACKAGE_B1153_BASE_IS_NOT_THE_B1151_TREE_PLUS_THE_B1152_FILES');

// B1153 (the pinned B1153 STEPS: d760bb2c over af1e46a3, the owner's package of Report1119): the file set is the CMS diff minus tests and bin, as the B1153 build computed it; kinds and digests equal the pinned
// B1153 coordinator (its STEPS and DIGESTS, read from the class the owner ran), each pre digest equals the live digest before it and each new path is absent before.
$whole=$diff($b1153Base,$b1153Commit);foreach(array_keys($whole) as $p)if($drop($p))unset($whole[$p]);$d1153=$cms($whole);$e=[];foreach(LogoCatalogInstallCoordinator::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1153!==$e)throw new RuntimeException('PACKAGE_B1153_FILE_SET');
$b1153Overlay=[];$b1153Sha=[];
foreach(LogoCatalogInstallCoordinator::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1153Commit,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1153Base,$p)):null;
    if($kind==='modified'&&($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))))))!==$pre)throw new RuntimeException('PACKAGE_B1153_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])))throw new RuntimeException('PACKAGE_B1153_NEW_ALREADY_LIVE');
    // The digests the B1153 coordinator that the owner ran has coded.
    if(LogoCatalogInstallCoordinator::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1153_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1153Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1153Sha[$p]=$sha;
}
// B1154 (the pinned B1154 STEPS: ad901a58 over 482d2fa5, the owner's package of Report1120): the file set is the CMS diff minus the CMS tests (bin/static-check.php included: it is a file of the runtime manifest); kinds and digests equal the pinned
// B1154 coordinator (its STEPS and DIGESTS, read from the class the owner ran), each pre digest equals the live digest before it and each new path is absent before.
$whole=$diff($b1154Base,$b1154Commit);foreach(array_keys($whole) as $p)if(str_starts_with($p,CMS.'tests/'))unset($whole[$p]);$d1154=$cms($whole);$e=[];foreach(AS54::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1154!==$e)throw new RuntimeException('PACKAGE_B1154_FILE_SET');
$b1154Overlay=[];$b1154Sha=[];
foreach(AS54::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1154Commit,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1154Base,$p)):null;
    if($kind==='modified'&&($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))))))))!==$pre)throw new RuntimeException('PACKAGE_B1154_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])))throw new RuntimeException('PACKAGE_B1154_NEW_ALREADY_LIVE');
    // The digests the B1154 coordinator that the owner ran has coded, and the code base of this rollout (the B1154 payload commit, the live tree after Report1120): its blob of every B1154 file is the B1154 payload.
    if(AS54::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1154_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    if(hash('sha256',$blob($b1155Base,$p))!==$sha)throw new RuntimeException('PACKAGE_B1154_PAYLOAD_NOT_IN_THE_CODE_BASE_'.$p);
    $b1154Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1154Sha[$p]=$sha;
}
// Production equals the B1155 code base chain: the B1153 payload commit d760bb2c and the B1154 code base 482d2fa5 have the SAME apps/cms/current (tests and bin included).
if($git(['diff','--quiet',$b1153Commit,$b1154Base,'--','apps/cms/current'],true)===null)throw new RuntimeException('PACKAGE_B1154_CODE_BASE_DIFFERS_FROM_THE_B1153_PAYLOAD_COMMIT');
// B1155 (the pinned B1155 STEPS: d2c07f62 over ad901a58, the owner's package of Report1121): the file set is the CMS diff minus the CMS tests and docs; kinds and digests equal the pinned B1155 coordinator (its STEPS and DIGESTS, read from the class the owner ran),
// each pre digest equals the live digest before it, each new path is absent before, and the code base of this rollout (d2c07f62) holds every B1155 payload file byte for byte (BASE is the B1155 payload commit itself).
$whole=$diff($b1155Base,$b1155Commit);foreach(array_keys($whole) as $p)if(str_starts_with($p,CMS.'tests/')||str_starts_with($p,CMS.'docs/'))unset($whole[$p]);$d1155=$cms($whole);$e=[];foreach(DR55::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1155!==$e)throw new RuntimeException('PACKAGE_B1155_FILE_SET');
$b1155Overlay=[];$b1155Sha=[];
foreach(DR55::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1155Commit,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1155Base,$p)):null;
    if($kind==='modified'&&($b1154Sha[$p]??($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))))))))!==$pre)throw new RuntimeException('PACKAGE_B1155_PRE_NOT_LIVE');if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])||isset($b1154Sha[$p])))throw new RuntimeException('PACKAGE_B1155_NEW_ALREADY_LIVE');
    if(DR55::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1155_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1155Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1155Sha[$p]=$sha;
}

// B1156 (the pinned B1156 STEPS: 94de4be5 over d2c07f62, the owner's package of Report1122): the file set is the CMS diff minus the CMS tests and docs; the deleted files are exactly the pinned orphans; kinds and digests equal the pinned
// B1156 coordinator (class CommissionsInstallCoordinator of tools/storefront/b1156), each pre digest equals the live digest before it and each new path is absent before.
$whole=$diff($b1156Base,$b1156Commit);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR56::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1156_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1156=$cms($whole);$e=[];foreach(DR56::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1156!==$e)throw new RuntimeException('PACKAGE_B1156_FILE_SET');
$b1156Overlay=[];$b1156Sha=[];
foreach(DR56::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1156Commit,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1156Base,$p)):null;
    if($kind==='modified'&&($b1155Sha[$p]??($b1154Sha[$p]??($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))))))))))!==$pre)throw new RuntimeException('PACKAGE_B1156_PRE_NOT_LIVE');
    if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])||isset($b1154Sha[$p])||isset($b1155Sha[$p])))throw new RuntimeException('PACKAGE_B1156_NEW_ALREADY_LIVE');
    if(DR56::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1156_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1156Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1156Sha[$p]=$sha;
}
foreach(DR56::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1156Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1156_ORPHAN_DIGEST_'.$p);

// B1157 (the pinned B1157 STEPS: 2ed96694 over 94de4be5, the owner's package of Report1123): the file set is the CMS diff minus the CMS tests and docs; the deleted files are exactly the pinned orphans; kinds and digests equal the pinned
// B1157 coordinator (class B1157InstallCoordinator of tools/storefront/b1157), each pre digest equals the live digest before it and each new path is absent before.
$whole=$diff($b1157Base,$b1158Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR57::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1157_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1157=$cms($whole);$e=[];foreach(DR57::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1157!==$e)throw new RuntimeException('PACKAGE_B1157_FILE_SET');
$b1157Overlay=[];$b1157Sha=[];
foreach(DR57::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1158Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1157Base,$p)):null;
    if($kind==='modified'&&($b1156Sha[$p]??($b1155Sha[$p]??($b1154Sha[$p]??($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))))))))))!==$pre)throw new RuntimeException('PACKAGE_B1157_PRE_NOT_LIVE');
    if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])||isset($b1154Sha[$p])||isset($b1155Sha[$p])||isset($b1156Sha[$p])))throw new RuntimeException('PACKAGE_B1157_NEW_ALREADY_LIVE');
    if(DR57::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1157_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1157Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1157Sha[$p]=$sha;
}
foreach(DR57::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1157Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1157_ORPHAN_DIGEST_'.$p);

// B1158 (the pinned B1158 STEPS: 8fc5a4c7 over 2ed96694, the owner's package of Report1124): the file set is the CMS diff minus the CMS tests and docs; the deleted files are exactly the pinned orphans; kinds and digests equal the pinned
// B1158 coordinator (class B1158InstallCoordinator of tools/storefront/b1158), each pre digest equals the live digest before it and each new path is absent before.
$whole=$diff($b1158Base,$b1160Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1158Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR58::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1158_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1158=$cms($whole);$e=[];foreach(DR58::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1158!==$e)throw new RuntimeException('PACKAGE_B1158_FILE_SET');
$b1158Overlay=[];$b1158Sha=[];
foreach(DR58::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1160Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1158Base,$p)):null;
    if($kind==='modified'&&($b1157Sha[$p]??($b1156Sha[$p]??($b1155Sha[$p]??($b1154Sha[$p]??($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null)))))))))))))!==$pre)throw new RuntimeException('PACKAGE_B1158_PRE_NOT_LIVE');
    if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])||isset($b1154Sha[$p])||isset($b1155Sha[$p])||isset($b1156Sha[$p])||isset($b1157Sha[$p])))throw new RuntimeException('PACKAGE_B1158_NEW_ALREADY_LIVE');
    if(DR58::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1158_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1158Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1158Sha[$p]=$sha;
}
foreach(DR58::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1158Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1158_ORPHAN_DIGEST_'.$p);

// B1160 (the pinned B1160 STEPS: 993e38fa over 8fc5a4c7, the owner's package of Report1127): the file set is the CMS diff minus the CMS tests, docs and the B1160 EXCLUDED_FILES, plus composer.lock (B1160 shipped it although
// 8fc5a4c7..993e38fa has no diff of it: the host held the manifest copy, the bytes of INSTALLED); kinds and digests equal the pinned B1160 coordinator, each pre digest equals the live digest before it, each new path is absent before.
$whole=$diff($b1160Base,$b1161Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1160Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
if(isset(DR60::DIGESTS['composer.lock'])&&!isset($whole[CMS.'composer.lock'])){$whole[CMS.'composer.lock']='M';ksort($whole,SORT_STRING);}
sort($del,SORT_STRING);$op=array_keys(DR60::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1160_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1160=$cms($whole);$e=[];foreach(DR60::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1160!==$e)throw new RuntimeException('PACKAGE_B1160_FILE_SET');
$b1160Overlay=[];$b1160Sha=[];
foreach(DR60::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1161Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($p==='composer.lock'?INSTALLED:$b1160Base,$p)):null;
    if($kind==='modified'&&($b1158Sha[$p]??($b1157Sha[$p]??($b1156Sha[$p]??($b1155Sha[$p]??($b1154Sha[$p]??($b1153Sha[$p]??($b1152Sha[$p]??($b1151Sha[$p]??($b1150Sha[$p]??($b1149Sha[$p]??($b1148Sha[$p]??($b1147Sha[$p]??($b1146Sha[$p]??($byPath[$p]??null))))))))))))))!==$pre)throw new RuntimeException('PACKAGE_B1160_PRE_NOT_LIVE');
    if($kind==='new'&&(isset($byPath[$p])||isset($b1146Sha[$p])||isset($b1147Sha[$p])||isset($b1148Sha[$p])||isset($b1149Sha[$p])||isset($b1150Sha[$p])||isset($b1151Sha[$p])||isset($b1152Sha[$p])||isset($b1153Sha[$p])||isset($b1154Sha[$p])||isset($b1155Sha[$p])||isset($b1156Sha[$p])||isset($b1157Sha[$p])||isset($b1158Sha[$p])))throw new RuntimeException('PACKAGE_B1160_NEW_ALREADY_LIVE');
    if(DR60::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1160_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1160Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1160Sha[$p]=$sha;
}
foreach(DR60::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1160Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1160_ORPHAN_DIGEST_'.$p);
// The B1160 accepted host state: vendor/ only, its old digests are the manifest ones (or absent).
foreach(DR60::HOST_STATE as $hp=>[$hOld,$hNew])if(!str_starts_with($hp,'vendor/')||($byPath[$hp]??null)!==$hOld||$hNew===null)throw new RuntimeException('PACKAGE_B1160_HOST_STATE_NOT_THE_MANIFEST_'.$hp);
// B1161 (the pinned B1161 STEPS: fffd817f over 993e38fa, the owner's package of Report1128): the file set is the CMS diff minus the CMS tests, docs and the B1161 EXCLUDED_FILES (composer.lock only); kinds and digests equal the
// pinned B1161 coordinator, each pre digest equals the live digest before it (the B1160 payload, else an earlier layer) and each new path is absent before.
$whole=$diff($b1161Base,$b1163Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1161Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR61::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1161_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1161=$cms($whole);$e=[];foreach(DR61::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1161!==$e)throw new RuntimeException('PACKAGE_B1161_FILE_SET');
$b1161Overlay=[];$b1161Sha=[];
foreach(DR61::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1163Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1161Base,$p)):null;$live=$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1161_PRE_NOT_LIVE');
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1161_NEW_ALREADY_LIVE');
    if(DR61::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1161_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1161Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1161Sha[$p]=$sha;
}
foreach(DR61::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1161Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1161_ORPHAN_DIGEST_'.$p);
// The B1161 accepted host state: vendor/ only, its old digests are the B1160 end state (the B1160 host-state pin, else the manifest).
foreach(DR61::HOST_STATE as $hp=>[$hOld,$hNew])if(!str_starts_with($hp,'vendor/')||(array_key_exists($hp,DR60::HOST_STATE)?DR60::HOST_STATE[$hp][1]:($byPath[$hp]??null))!==$hOld||$hNew===null)throw new RuntimeException('PACKAGE_B1161_HOST_STATE_NOT_THE_B1160_END_STATE_'.$hp);
// B1163 (the pinned B1163 STEPS: 0958f2f2 over fffd817f, the owner's package of Report1131): the file set is the CMS diff minus the CMS tests, docs and the B1163 EXCLUDED_FILES; kinds and digests equal the pinned B1163
// coordinator, each pre digest equals the live digest before it (the B1161 payload, else an earlier layer) and each new path is absent before. B1163 has no host state.
$whole=$diff($b1163Base,$b1164Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1163Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR63::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1163_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1163=$cms($whole);$e=[];foreach(DR63::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1163!==$e)throw new RuntimeException('PACKAGE_B1163_FILE_SET');
$b1163Overlay=[];$b1163Sha=[];
foreach(DR63::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1164Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1163Base,$p)):null;$live=$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1163_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1163_NEW_ALREADY_LIVE');
    if(DR63::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1163_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1163Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1163Sha[$p]=$sha;
}
foreach(DR63::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1163Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1163_ORPHAN_DIGEST_'.$p);
// B1164 (the pinned B1164 STEPS: 1d4e2d2a over 0958f2f2, the owner's package of Report1132): the file set is the CMS diff minus the CMS tests, docs and the B1164 EXCLUDED_FILES (config/database.php and config/release.php
// among them); kinds and digests equal the pinned B1164 coordinator, each pre digest equals the live digest before it (the B1163 payload, else an earlier layer) and each new path is absent before. B1164 has no host state.
$whole=$diff($b1164Base,$b1165Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1164Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR64::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1164_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1164=$cms($whole);$e=[];foreach(DR64::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1164!==$e)throw new RuntimeException('PACKAGE_B1164_FILE_SET');
$b1164Overlay=[];$b1164Sha=[];
foreach(DR64::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1165Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1164Base,$p)):null;$live=$b1163Sha[$p]??$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1164_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1164_NEW_ALREADY_LIVE');
    if(DR64::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1164_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1164Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1164Sha[$p]=$sha;
}
foreach(DR64::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1164Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1164_ORPHAN_DIGEST_'.$p);
// B1165 (the pinned B1165 STEPS: 33375c57 over 1d4e2d2a, the owner's package of Report1134): the file set is the CMS diff minus the CMS tests, docs and the B1165 EXCLUDED_FILES, plus the two shipped config
// files (B1164 excluded them, so the diff does not list them); kinds and digests equal the pinned B1165 coordinator, each pre digest equals the live digest before it (a config file: its pinned host
// pre digest, which is the runtime manifest digest) and each new path is absent before. B1165 has no host state.
$whole=$diff($b1165Base,$b1166Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1165Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
foreach(DR65::SHIP_CONFIG as $cp=>$cpin)if(!isset($whole[CMS.$cp]))$whole[CMS.$cp]='M';ksort($whole,SORT_STRING);
sort($del,SORT_STRING);$op=array_keys(DR65::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1165_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1165=$cms($whole);$e=[];foreach(DR65::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1165!==$e)throw new RuntimeException('PACKAGE_B1165_FILE_SET');
$b1165Overlay=[];$b1165Sha=[];
foreach(DR65::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($b1166Base,$p));$pre=$kind==='modified'?(DR65::shippedConfig($p,DR65::DIGESTS[$p]??null,$kind)?DR65::SHIP_CONFIG[$p][0]:hash('sha256',$blob($b1165Base,$p))):null;$live=$b1164Sha[$p]??$b1163Sha[$p]??$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1165_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1165_NEW_ALREADY_LIVE');
    if(DR65::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1165_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1165Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];$b1165Sha[$p]=$sha;
}
foreach(DR65::ORPHANS as $p=>$orphanSha)if(hash('sha256',$blob($b1165Base,$p))!==$orphanSha)throw new RuntimeException('PACKAGE_B1165_ORPHAN_DIGEST_'.$p);
// B1166 (the pinned B1166 STEPS: 17918c4a over 33375c57, the owner's package of Report1135): the git part is the CMS diff minus the CMS tests, docs and the B1166 EXCLUDED_FILES (composer.lock); its vendor steps ('V') are not in git,
// their post digests are the pinned ones (the CI builds the b1166 package from its own runtimes and compares the members). Each pre digest of a git step equals the live digest before it. B1166 has no host state.
$whole=$diff($b1166Base,$b1168Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1166Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR66::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1166_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1166=$cms($whole);$e=[];foreach(DR66::STEPS as [$p,$kind,,$sk])if($sk!=='V')$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1166!==$e)throw new RuntimeException('PACKAGE_B1166_FILE_SET');
$b1166Sha=[];$b1166Overlay=[];
foreach(DR66::STEPS as [$p,$kind,,$sk]){
    if($sk==='V'){$b1166Sha[$p]=DR66::DIGESTS[$p][1];$b1166Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>DR66::DIGESTS[$p][1],'preSHA256'=>DR66::DIGESTS[$p][0]];continue;}
    $sha=hash('sha256',$blob($b1168Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1166Base,$p)):null;$live=$b1165Sha[$p]??$b1164Sha[$p]??$b1163Sha[$p]??$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1166_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1166_NEW_ALREADY_LIVE');
    if(DR66::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1166_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1166Sha[$p]=$sha;$b1166Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];
}

// B1168 (the pinned B1168 STEPS: 5c9b1f29 over 17918c4a, the owner's package of Report1136): the git part is the CMS diff minus the CMS tests, docs and the B1168 EXCLUDED_FILES (none); its vendor steps ('V') are not in git,
// their post digests are the pinned ones (the CI builds the b1168 package from its own runtimes and compares the members). Each pre digest of a git step equals the live digest before it. B1168 has no host state.
$whole=$diff($b1168Base,$b1169Base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1168Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR68::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1168_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
$d1168=$cms($whole);$e=[];foreach(DR68::STEPS as [$p,$kind,,$sk])if($sk!=='V')$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1168!==$e)throw new RuntimeException('PACKAGE_B1168_FILE_SET');
$b1168Sha=[];$b1168Overlay=[];
foreach(DR68::STEPS as [$p,$kind,,$sk]){
    if($sk==='V'){$b1168Sha[$p]=DR68::DIGESTS[$p][1];$b1168Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>DR68::DIGESTS[$p][1],'preSHA256'=>DR68::DIGESTS[$p][0]];continue;}
    $sha=hash('sha256',$blob($b1169Base,$p));$pre=$kind==='modified'?hash('sha256',$blob($b1168Base,$p)):null;$live=$b1166Sha[$p]??$b1165Sha[$p]??$b1164Sha[$p]??$b1163Sha[$p]??$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1168_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1168_NEW_ALREADY_LIVE');
    if(DR68::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1168_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1168Sha[$p]=$sha;$b1168Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];
}

// B1169 (the pinned B1169 STEPS: 3a082216 over 5c9b1f29, the owner's package of Report1138): the CMS diff minus the CMS tests, docs and the B1169 EXCLUDED_FILES. The two deleted files are its retained orphans (nothing was deleted on the host by B1169),
// config/public_storefront.php is forced in like the generator does (B1164 excluded it, so base..source does not list it). Each pre digest equals the live digest before it; B1169 has no host state.
$whole=$diff($b1169Base,$base);$del=[];foreach(array_keys($whole) as $p){$r=substr($p,strlen(CMS));if(str_starts_with($r,'tests/')||str_starts_with($r,'docs/')||isset(B1169Payload::EXCLUDED_FILES[$r])){unset($whole[$p]);continue;}if($whole[$p]==='D'){$del[]=$r;unset($whole[$p]);}}
sort($del,SORT_STRING);$op=array_keys(DR69::ORPHANS);sort($op,SORT_STRING);if($del!==$op)throw new RuntimeException('PACKAGE_B1169_DELETED_FILES_ARE_NOT_THE_PINNED_ORPHANS');
foreach(DR69::SHIP_CONFIG as $cp=>[,$cPost])if(!isset($whole[CMS.$cp])){if(hash('sha256',$blob($base,$cp))!==$cPost)throw new RuntimeException('PACKAGE_B1169_SHIPPED_CONFIG_TARGET_BYTES_ARE_NOT_THE_PINNED_ONES_'.$cp);$whole[CMS.$cp]='M';ksort($whole,SORT_STRING);}
$d1169=$cms($whole);$e=[];foreach(DR69::STEPS as [$p,$kind])$e[$p]=$kind==='new'?'A':'M';ksort($e,SORT_STRING);
if($d1169!==$e)throw new RuntimeException('PACKAGE_B1169_FILE_SET');
$b1169Sha=[];$b1169Overlay=[];
foreach(DR69::STEPS as [$p,$kind]){
    $sha=hash('sha256',$blob($base,$p));$pre=$kind==='modified'?(DR69::shippedConfig($p,DR69::DIGESTS[$p]??null,$kind)?DR69::SHIP_CONFIG[$p][0]:hash('sha256',$blob($b1169Base,$p))):null;$live=$b1168Sha[$p]??$b1166Sha[$p]??$b1165Sha[$p]??$b1164Sha[$p]??$b1163Sha[$p]??$b1161Sha[$p]??$b1160Sha[$p]??$b1158Sha[$p]??$b1157Sha[$p]??$b1156Sha[$p]??$b1155Sha[$p]??$b1154Sha[$p]??$b1153Sha[$p]??$b1152Sha[$p]??$b1151Sha[$p]??$b1150Sha[$p]??$b1149Sha[$p]??$b1148Sha[$p]??$b1147Sha[$p]??$b1146Sha[$p]??$byPath[$p]??null;
    if($kind==='modified'&&$live!==$pre)throw new RuntimeException('PACKAGE_B1169_PRE_NOT_LIVE_'.$p);
    if($kind==='new'&&$live!==null)throw new RuntimeException('PACKAGE_B1169_NEW_ALREADY_LIVE');
    if(DR69::DIGESTS[$p]!==[$pre,$sha])throw new RuntimeException('PACKAGE_B1169_DIGEST_NOT_THE_PINNED_ONE_'.$p);
    $b1169Sha[$p]=$sha;$b1169Overlay[]=['path'=>$p,'kind'=>$kind,'sha256'=>$sha,'preSHA256'=>$pre];
}

// The B1197 file set: exactly the runtime files merged to main after the B1196 payload source, minus their tests, docs, phpunit*.xml and CHANGELOG.md (PR 534): 3 new PNG images, 6 replaced and 1 deleted badge.
// No route, migration or bootstrap file; composer.lock and the vendor files are the pinned pair and list; the one config file is SHIP_CONFIG; composer.json and .env are untouched; the only delete is DELETE_PINS.
// Everything else (the per-step live digest, absence at the base and in every layer) is asserted in the step loop below.
$expected=[];foreach(DR::STEPS as [$p,$kind,$g,$sk]){if($sk==='V'){if(!in_array($kind,['new','modified'],true)||!str_starts_with($p,'vendor/')||!DR::shippedVendor($p))throw new RuntimeException('PACKAGE_B1197_STEP_NOT_ALLOWED_'.$p);continue;}if(!in_array($kind,['new','modified','delete'],true)||$sk!=='M'||($kind==='delete')!==isset(DR::DELETE_PINS[$p]))throw new RuntimeException('PACKAGE_B1197_STEP_NOT_ALLOWED_'.$p);$expected[$p]=['new'=>'A','modified'=>'M','delete'=>'D'][$kind];}ksort($expected,SORT_STRING);
$excluded=B1197Payload::EXCLUDED_FILES;
$dAll=[];foreach($diff($mcpBase,$payloadCommit) as $p=>$k){if(!str_starts_with($p,CMS))throw new RuntimeException('PACKAGE_DIFF_OUTSIDE_CMS_'.$p);$dAll[substr($p,strlen(CMS))]=$k;}foreach(array_keys($dAll) as $p)if(str_starts_with($p,'tests/')||str_starts_with($p,'docs/')||$p==='CHANGELOG.md'||$p==='.gitignore'||preg_match('~^phpunit[^/]*\.xml$~D',$p)===1)unset($dAll[$p]);
ksort($dAll,SORT_STRING);
if($dAll!==$expected)throw new RuntimeException('PACKAGE_RUNTIME_FILE_SET_DIFFERS_FROM_THE_STEPS');
if(count(DR::STEPS)!==B1197Payload::FILES||B1197Payload::FILES!==126||B1197Payload::NEW_FILES!==11||B1197Payload::MODIFIED_FILES!==114||B1197Payload::DELETED_FILES!==1||count(DR::DELETE_PINS)!==1||DR::FOLDERS_REMOVED!==[]||DR::ORPHANS!==[]||DR::NEW_BIN!==[]||DR::migrationFiles()!==[]||DR::NEW_WEB_ROUTES!==B1197Payload::NEW_WEB_ROUTES||DR::NEW_WEB_ROUTES!==[]||DR::NEW_API_ROUTES!==0||DR::ROUTES!==DR::B1196_ROUTES||DR::ROUTES_AFTER!==DR::ROUTES||DR::RAN!==81||DR::RAN_AFTER!==81||DR::NEW_TABLES!==[]||DR::NEW_COLUMNS!==[]||B1197Payload::TREE_FILES_BEFORE!==DR::B1196_TREE_FILES||B1197Payload::TREE_FILES_AFTER!==DR::B1196_TREE_FILES+10||array_keys(DR::SHIP_CONFIG)!==['config/ig_slides.php']||DR::GUARDS!==[]||DR::PROOF_CLASSES!==[]||DR::VENDOR_SHIP_FILES!==100||DR::VENDOR_SHIP_NEW!==8||array_keys(B1197Payload::STOREFRONT_DIGESTS)!==DR::STOREFRONT_PR467||B1197Payload::ORPHANS_ALL!==B1196Payload::ORPHANS_ALL||DR::HOST_STATE!==[]||$excluded!==[]||DR::HOST_ADOPTED_REPLACED!==[])throw new RuntimeException('PACKAGE_STEPS_NOT_THE_GENERATED_COUNTS');
// The vendor files: the two CI composer runtimes differ in exactly the rows of the pinned vendor-ship.tsv, and each row carries their digests.
if(hash_file('sha256',$tools.'/vendor-ship.tsv')!==DR::VENDOR_SHIP_SHA256||hash('sha256',DR::vendorShipTsv())!==DR::VENDOR_SHIP_SHA256)throw new RuntimeException('PACKAGE_VENDOR_SHIP_TSV_IS_NOT_THE_PIN');
if((DR::DIGESTS['composer.lock']??null)!==DR::VENDOR_SHIP_LOCK||hash_file('sha256',$vendorOld.'/composer.lock')!==DR::VENDOR_SHIP_LOCK[0]||hash_file('sha256',$vendorNew.'/composer.lock')!==DR::VENDOR_SHIP_LOCK[1]||hash('sha256',$blob($payloadCommit,'composer.lock'))!==DR::VENDOR_SHIP_LOCK[1]||hash('sha256',$blob($mcpBase,'composer.lock'))!==DR::VENDOR_SHIP_LOCK[0])throw new RuntimeException('PACKAGE_VENDOR_RUNTIMES_NOT_BUILT_FROM_THE_PINNED_LOCKS');
$vendorTree=static function(string $root):array{$m=[];$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/vendor',FilesystemIterator::SKIP_DOTS));foreach($it as $fi){if($fi->isLink())throw new RuntimeException('PACKAGE_VENDOR_RUNTIME_HAS_A_LINK');if($fi->isFile())$m[str_replace('\\','/',substr($fi->getPathname(),strlen($root)+1))]=hash_file('sha256',$fi->getPathname());}ksort($m,SORT_STRING);return $m;};
$vOld=$vendorTree($vendorOld);$vNew=$vendorTree($vendorNew);$vRows=[];foreach(DR::STEPS as [$vp,,,$sk])if($sk==='V')$vRows[$vp]=DR::DIGESTS[$vp];ksort($vRows,SORT_STRING);$vBad=[];
foreach($vRows as $vp=>[$vpre,$vpost]){if(($vNew[$vp]??null)!==$vpost)$vBad[]='POST '.$vp;if(!in_array($vp,DR::VENDOR_META,true)&&($vOld[$vp]??null)!==$vpre)$vBad[]='PRE '.$vp;}
foreach(array_unique(array_merge(array_keys($vOld),array_keys($vNew))) as $vp)if(($vOld[$vp]??null)!==($vNew[$vp]??null)&&!isset($vRows[$vp]))$vBad[]='NOT_IN_THE_TSV '.$vp;
if($vBad!==[]){fwrite(STDERR,implode("\n",array_slice($vBad,0,100)).PHP_EOL);throw new RuntimeException('PACKAGE_VENDOR_RUNTIMES_DIFFER_FROM_THE_PINNED_SHIP');}
// The B1167 layer (Report1140) is a pinned predecessor kept as constants: its five deletes equal the pins of its own payload and its folders are the ones it removed.
foreach(B1167Payload::DIGESTS as $dp=>[$dpre,$dpost])if($dpost!==null||(DR::B1167_DELETED[$dp]??null)!==$dpre)throw new RuntimeException('PACKAGE_B1167_DELETE_PINS_DIFFER_FROM_ITS_PAYLOAD_'.$dp);
if(count(DR::B1167_DELETED)!==count(B1167Payload::DIGESTS)||B1167Payload::SOURCE_COMMIT!==$b1167Commit||B1167Payload::BASE_COMMIT!==$base||B1167Payload::CHAIN_REPORT_SHA256!==DR::B1169_REPORT_SHA256||B1167Payload::TREE_FILES_AFTER!==8689||DR::B1167B_TREE_FILES!==8691)throw new RuntimeException('PACKAGE_B1167_LAYER_CONSTANTS');
// The B1172 layer (Report1143), the B1173 layer (Report1144), the B1174 layer (Report1145) and the B1175 layer (Report1147): the pinned payloads are the code the owner ran; their post digests are the git blobs of their sources and all four are embedded in B1197Payload.
$b1172Commit=B1173Payload::BASE_COMMIT;
if(B1197Payload::B1172_LAYER!==B1175Payload::B1172_LAYER||B1175Payload::B1172_LAYER!==B1174Payload::B1172_LAYER||B1174Payload::B1172_LAYER!==B1173Payload::B1172_LAYER||$b1172Commit!=='367114449aec29bf720119c8cce9556e3e63a61e'||B1173Payload::SOURCE_COMMIT!==$b1173Commit||B1173Payload::FILES!==19||B1173Payload::TREE_FILES_AFTER!==8708||B1173Payload::ROUTES_AFTER!==604||B1173Payload::CHAIN_REPORT_SHA256!=='04027715f98dabf93dbe4b72fdcc5f58f0f0e31e5dcfb8b4969e81c8b98b5389')throw new RuntimeException('PACKAGE_B1173_LAYER_CONSTANTS');
$b1173Sha=[];$b1173Layer=[];
foreach(B1173Payload::B1172_LAYER as $p=>[,$post1172])$b1173Sha[$p]=$post1172;
foreach(B1173Payload::STEPS as [$p,$kind]){[$pre1173,$post1173]=B1173Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1173Commit,$p))!==$post1173)throw new RuntimeException('PACKAGE_B1173_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset(B1173Payload::B1172_LAYER[$p])?B1173Payload::B1172_LAYER[$p][1]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob($b1167Commit,$p))));
    if(($kind==='new')!==($pre1173===null)||$pre1173!==$expectPre)throw new RuntimeException('PACKAGE_B1173_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1173Sha[$p]=$post1173;$b1173Layer[$p]=[$pre1173,$post1173];}
if($b1173Layer!==B1174Payload::B1173_LAYER||$b1173Layer!==B1175Payload::B1173_LAYER||$b1173Layer!==B1197Payload::B1173_LAYER)throw new RuntimeException('PACKAGE_B1173_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1174 layer (MCP phase 1, Report1145): its post digests are the git blobs of its source; the pre digest of a replaced file is the digest the earlier layers left.
if(B1174Payload::SOURCE_COMMIT!==$b1174Commit||B1174Payload::TREE_FILES_AFTER!==8734||B1174Payload::ROUTES_AFTER!==606||B1175Payload::B1174_LAYER===[]||B1174Payload::ROUTES_AFTER+3!==B1175Payload::ROUTES_AFTER)throw new RuntimeException('PACKAGE_B1174_LAYER_CONSTANTS');
$b1174Sha=$b1173Sha;$b1174Layer=[];
foreach(B1174Payload::STEPS as [$p,$kind]){[$pre1174,$post1174]=B1174Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1174Commit,$p))!==$post1174)throw new RuntimeException('PACKAGE_B1174_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1173Sha[$p])?$b1173Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1174Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1174===null)||$pre1174!==$expectPre)throw new RuntimeException('PACKAGE_B1174_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1174Sha[$p]=$post1174;$b1174Layer[$p]=[$pre1174,$post1174];}
if($b1174Layer!==B1175Payload::B1174_LAYER||$b1174Layer!==B1197Payload::B1174_LAYER)throw new RuntimeException('PACKAGE_B1174_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1175 layer (the UX packages and the audit_logs.channel migration, Report1147): its post digests are the git blobs of its source (the base of this payload); the pre digest of a replaced file is the digest the earlier layers left.
if(B1175Payload::SOURCE_COMMIT!==$b1175Commit||B1175Payload::TREE_FILES_AFTER!==B1176Payload::TREE_FILES_BEFORE||B1175Payload::ROUTES_AFTER!==B1176Payload::ROUTES)throw new RuntimeException('PACKAGE_B1175_LAYER_CONSTANTS');
$b1175Sha=$b1174Sha;$b1175Layer=[];
foreach(B1175Payload::STEPS as [$p,$kind]){[$pre1175,$post1175]=B1175Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1175Commit,$p))!==$post1175)throw new RuntimeException('PACKAGE_B1175_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1174Sha[$p])?$b1174Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1175Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1175===null)||$pre1175!==$expectPre)throw new RuntimeException('PACKAGE_B1175_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1175Sha[$p]=$post1175;$b1175Layer[$p]=[$pre1175,$post1175];}
if($b1175Layer!==B1176Payload::B1175_LAYER||$b1175Layer!==B1177Payload::B1175_LAYER||$b1175Layer!==B1197Payload::B1175_LAYER)throw new RuntimeException('PACKAGE_B1175_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1176 layer (the shared confirm dialog, the API user retirement password and the MCP product write tools, Report1148): its post digests are the git blobs of its source (the base of the B1177 payload); the pre digest of a replaced file is the digest the earlier layers left.
if(B1176Payload::SOURCE_COMMIT!==$b1176Commit||B1176Payload::TREE_FILES_AFTER!==B1177Payload::TREE_FILES_BEFORE||B1176Payload::ROUTES_AFTER!==B1177Payload::ROUTES||B1177Payload::BASE_COMMIT!==$b1176Commit)throw new RuntimeException('PACKAGE_B1176_LAYER_CONSTANTS');
$b1176Sha=$b1175Sha;$b1176Layer=[];
foreach(B1176Payload::STEPS as [$p,$kind]){[$pre1176,$post1176]=B1176Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1176Commit,$p))!==$post1176)throw new RuntimeException('PACKAGE_B1176_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1175Sha[$p])?$b1175Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1176Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1176===null)||$pre1176!==$expectPre)throw new RuntimeException('PACKAGE_B1176_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1176Sha[$p]=$post1176;$b1176Layer[$p]=[$pre1176,$post1176];}
if($b1176Layer!==B1177Payload::B1176_LAYER||$b1176Layer!==B1197Payload::B1176_LAYER)throw new RuntimeException('PACKAGE_B1176_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1177 layer (PR 436 to 439, Report1149): its post digests are the git blobs of its source (the base of the B1178 payload); the pre digest of a replaced file is the digest the earlier layers left.
if(B1177Payload::SOURCE_COMMIT!==$b1177Commit||B1177Payload::TREE_FILES_AFTER!==B1178Payload::TREE_FILES_BEFORE||B1177Payload::ROUTES_AFTER!==B1178Payload::ROUTES||B1178Payload::BASE_COMMIT!==$b1177Commit)throw new RuntimeException('PACKAGE_B1177_LAYER_CONSTANTS');
$b1177Sha=$b1176Sha;$b1177Layer=[];
foreach(B1177Payload::STEPS as [$p,$kind]){[$pre1177,$post1177]=B1177Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1177Commit,$p))!==$post1177)throw new RuntimeException('PACKAGE_B1177_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1176Sha[$p])?$b1176Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1177Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1177===null)||$pre1177!==$expectPre)throw new RuntimeException('PACKAGE_B1177_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1177Sha[$p]=$post1177;$b1177Layer[$p]=[$pre1177,$post1177];}
if($b1177Layer!==B1178Payload::B1177_LAYER||$b1177Layer!==B1179Payload::B1177_LAYER||$b1177Layer!==B1180Payload::B1177_LAYER||$b1177Layer!==B1197Payload::B1177_LAYER)throw new RuntimeException('PACKAGE_B1177_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1178 layer (PR 447, Report1150): composer.lock and the Laravel 13.47.0 vendor bytes, not a file of this payload. Its vendor post digests are not in git, so only the pinned constants and the lock blob are proven here, and only composer.lock and vendor files may also be a step of this payload; the CI builds the B1178 package from its own runtime.
if(B1178Payload::SOURCE_COMMIT!==$b1178Commit||B1178Payload::TREE_FILES_AFTER!==B1179Payload::TREE_FILES_BEFORE||B1178Payload::ROUTES_AFTER!==B1179Payload::ROUTES||B1179Payload::BASE_COMMIT!==$b1178Commit)throw new RuntimeException('PACKAGE_B1178_LAYER_CONSTANTS');
$b1178Layer=[];foreach(B1178Payload::STEPS as [$p]){$b1178Layer[$p]=B1178Payload::DIGESTS[$p];if(isset(DR::DIGESTS[$p])&&$p!=='composer.lock'&&!str_starts_with($p,'vendor/'))throw new RuntimeException('PACKAGE_B1178_PATH_IS_ALSO_A_STEP_'.$p);}
if($b1178Layer!==B1179Payload::B1178_LAYER||$b1178Layer!==B1180Payload::B1178_LAYER||$b1178Layer!==B1197Payload::B1178_LAYER||hash('sha256',$blob($b1178Commit,'composer.lock'))!==B1178Payload::DIGESTS['composer.lock'][1])throw new RuntimeException('PACKAGE_B1178_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1179 layer (PR 452, 453, 455 and 456, Report1151): its post digests are the git blobs of its source (the base of the B1180 payload); the pre digest of a replaced file is the digest the earlier layers left (the B1178 layer ships no application file).
if(B1179Payload::SOURCE_COMMIT!==$b1179Commit||B1179Payload::TREE_FILES_AFTER!==B1180Payload::TREE_FILES_BEFORE||B1179Payload::ROUTES_AFTER!==B1180Payload::ROUTES||B1180Payload::BASE_COMMIT!==$b1179Commit)throw new RuntimeException('PACKAGE_B1179_LAYER_CONSTANTS');
$b1179Sha=$b1177Sha;$b1179Layer=[];
foreach(B1179Payload::STEPS as [$p,$kind]){[$pre1179,$post1179]=B1179Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1179Commit,$p))!==$post1179)throw new RuntimeException('PACKAGE_B1179_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1177Sha[$p])?$b1177Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1179Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1179===null)||$pre1179!==$expectPre)throw new RuntimeException('PACKAGE_B1179_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1179Sha[$p]=$post1179;$b1179Layer[$p]=[$pre1179,$post1179];}
if($b1179Layer!==B1180Payload::B1179_LAYER||$b1179Layer!==B1197Payload::B1179_LAYER)throw new RuntimeException('PACKAGE_B1179_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1180 layer (PR 461, Report1152): its post digests are the git blobs of its source (the base of the B1181 payload); the pre digest of a replaced file is the digest the earlier layers left.
if(B1180Payload::SOURCE_COMMIT!==$b1180Commit||B1180Payload::TREE_FILES_AFTER!==B1181Payload::TREE_FILES_BEFORE||B1180Payload::ROUTES_AFTER!==B1181Payload::ROUTES||B1181Payload::BASE_COMMIT!==$b1180Commit)throw new RuntimeException('PACKAGE_B1180_LAYER_CONSTANTS');
$b1180Sha=$b1179Sha;$b1180Layer=[];
foreach(B1180Payload::STEPS as [$p,$kind]){[$pre1180,$post1180]=B1180Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1180Commit,$p))!==$post1180)throw new RuntimeException('PACKAGE_B1180_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1179Sha[$p])?$b1179Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1180Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1180===null)||$pre1180!==$expectPre)throw new RuntimeException('PACKAGE_B1180_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1180Sha[$p]=$post1180;$b1180Layer[$p]=[$pre1180,$post1180];}
if($b1180Layer!==B1197Payload::B1180_LAYER||$b1180Layer!==B1181Payload::B1180_LAYER)throw new RuntimeException('PACKAGE_B1180_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1181 layer (PR 462, Report1153): its post digests are the git blobs of its source (the base of the B1182 payload); the pre digest of a replaced file is the digest the earlier layers left (a baseline file no layer wrote keeps its host pin).
if(B1181Payload::SOURCE_COMMIT!==$b1181Commit||B1181Payload::TREE_FILES_AFTER!==B1182Payload::TREE_FILES_BEFORE||B1181Payload::ROUTES_AFTER!==B1182Payload::ROUTES||B1182Payload::BASE_COMMIT!==$b1181Commit)throw new RuntimeException('PACKAGE_B1181_LAYER_CONSTANTS');
$b1181Sha=$b1180Sha;$b1181Layer=[];
foreach(B1181Payload::STEPS as [$p,$kind]){[$pre1181,$post1181]=B1181Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1181Commit,$p))!==$post1181)throw new RuntimeException('PACKAGE_B1181_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1180Sha[$p])?$b1180Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1181Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1181===null)||$pre1181!==$expectPre)throw new RuntimeException('PACKAGE_B1181_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1181Sha[$p]=$post1181;$b1181Layer[$p]=[$pre1181,$post1181];}
if($b1181Layer!==B1197Payload::B1181_LAYER||$b1181Layer!==B1182Payload::B1181_LAYER)throw new RuntimeException('PACKAGE_B1181_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1182 layer (PR 467, Report1154): its post digests are the git blobs of its source (the base of this payload); the pre digest of a replaced file is the digest the earlier layers left (a baseline file no layer wrote keeps its host pin). The report 1154 digest is NOT pinned here: the host binds the report text, the live pointer and the state file at run time.
if(B1182Payload::SOURCE_COMMIT!==$b1182Commit||B1182Payload::TREE_FILES_AFTER!==B1183Payload::TREE_FILES_BEFORE||B1182Payload::ROUTES_AFTER!==B1183Payload::ROUTES||B1183Payload::BASE_COMMIT!==$b1182Commit)throw new RuntimeException('PACKAGE_B1182_LAYER_CONSTANTS');
$b1182Sha=$b1181Sha;$b1182Layer=[];
foreach(B1182Payload::STEPS as [$p,$kind]){[$pre1182,$post1182]=B1182Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1182Commit,$p))!==$post1182)throw new RuntimeException('PACKAGE_B1182_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1181Sha[$p])?$b1181Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1182Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1182===null)||$pre1182!==$expectPre)throw new RuntimeException('PACKAGE_B1182_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1182Sha[$p]=$post1182;$b1182Layer[$p]=[$pre1182,$post1182];}
if($b1182Layer!==B1197Payload::B1182_LAYER||$b1182Layer!==B1183Payload::B1182_LAYER)throw new RuntimeException('PACKAGE_B1182_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1183 layer (PR 471, Report1155): its post digests are the git blobs of its source; the pre digest of a replaced file is the digest the earlier layers left (config/mcp.php: the B1179 post digest). The report 1155 digest is NOT pinned here: the host binds the report text, the live pointer and the state file at run time.
if(B1183Payload::SOURCE_COMMIT!==$b1183Commit||B1183Payload::TREE_FILES_AFTER!==B1184Payload::TREE_FILES_BEFORE||B1183Payload::ROUTES_AFTER!==B1184Payload::ROUTES||B1184Payload::BASE_COMMIT!==$b1183Commit)throw new RuntimeException('PACKAGE_B1183_LAYER_CONSTANTS');
$b1183Sha=$b1182Sha;$b1183Layer=[];
foreach(B1183Payload::STEPS as [$p,$kind]){[$pre1183,$post1183]=B1183Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1183Commit,$p))!==$post1183)throw new RuntimeException('PACKAGE_B1183_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1182Sha[$p])?$b1182Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1183Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1183===null)||$pre1183!==$expectPre)throw new RuntimeException('PACKAGE_B1183_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1183Sha[$p]=$post1183;$b1183Layer[$p]=[$pre1183,$post1183];}
if($b1183Layer!==B1197Payload::B1183_LAYER||$b1183Layer!==B1184Payload::B1183_LAYER||$b1183Layer!==B1185Payload::B1183_LAYER||$b1183Layer!==B1186Payload::B1183_LAYER||$b1183Layer!==B1192Payload::B1183_LAYER)throw new RuntimeException('PACKAGE_B1183_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1184 layer (PR 474, Report1156): the same proof; the base of this payload is its source. The report 1156 digest is NOT pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1184Payload::SOURCE_COMMIT!==$b1184Commit||B1184Payload::TREE_FILES_AFTER!==B1185Payload::TREE_FILES_BEFORE||B1184Payload::ROUTES_AFTER!==B1185Payload::ROUTES||B1185Payload::BASE_COMMIT!==$b1184Commit)throw new RuntimeException('PACKAGE_B1184_LAYER_CONSTANTS');
$b1184Sha=$b1183Sha;$b1184Layer=[];
foreach(B1184Payload::STEPS as [$p,$kind]){[$pre1184,$post1184]=B1184Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1184Commit,$p))!==$post1184)throw new RuntimeException('PACKAGE_B1184_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1183Sha[$p])?$b1183Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1184Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1184===null)||$pre1184!==$expectPre)throw new RuntimeException('PACKAGE_B1184_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1184Sha[$p]=$post1184;$b1184Layer[$p]=[$pre1184,$post1184];}
if($b1184Layer!==B1197Payload::B1184_LAYER||$b1184Layer!==B1185Payload::B1184_LAYER||$b1184Layer!==B1186Payload::B1184_LAYER||$b1184Layer!==B1192Payload::B1184_LAYER)throw new RuntimeException('PACKAGE_B1184_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1185 layer (PR 477, Report1157): the same proof. The report 1157 digest is NOT pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1185Payload::SOURCE_COMMIT!==$b1185Commit||B1185Payload::TREE_FILES_AFTER!==B1186Payload::TREE_FILES_BEFORE||B1185Payload::ROUTES_AFTER!==B1186Payload::ROUTES||B1186Payload::BASE_COMMIT!==$b1185Commit)throw new RuntimeException('PACKAGE_B1185_LAYER_CONSTANTS');
$b1185Sha=$b1184Sha;$b1185Layer=[];
foreach(B1185Payload::STEPS as [$p,$kind]){[$pre1185,$post1185]=B1185Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1185Commit,$p))!==$post1185)throw new RuntimeException('PACKAGE_B1185_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1184Sha[$p])?$b1184Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1185Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1185===null)||$pre1185!==$expectPre)throw new RuntimeException('PACKAGE_B1185_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1185Sha[$p]=$post1185;$b1185Layer[$p]=[$pre1185,$post1185];}
if($b1185Layer!==B1197Payload::B1185_LAYER||$b1185Layer!==B1186Payload::B1185_LAYER||$b1185Layer!==B1192Payload::B1185_LAYER)throw new RuntimeException('PACKAGE_B1185_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1186 layer (PR 481 and PR 482, Report1158): the same proof.
if(B1186Payload::SOURCE_COMMIT!==$b1186Commit||B1186Payload::TREE_FILES_AFTER!==B1187Payload::TREE_FILES_BEFORE||B1186Payload::ROUTES_AFTER!==B1187Payload::ROUTES||B1187Payload::BASE_COMMIT!==$b1186Commit)throw new RuntimeException('PACKAGE_B1186_LAYER_CONSTANTS');
$b1186Sha=$b1185Sha;$b1186Layer=[];
foreach(B1186Payload::STEPS as [$p,$kind]){[$pre1186,$post1186]=B1186Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1186Commit,$p))!==$post1186)throw new RuntimeException('PACKAGE_B1186_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1185Sha[$p])?$b1185Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1186Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1186===null)||$pre1186!==$expectPre)throw new RuntimeException('PACKAGE_B1186_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1186Sha[$p]=$post1186;$b1186Layer[$p]=[$pre1186,$post1186];}
if($b1186Layer!==B1197Payload::B1186_LAYER||$b1186Layer!==B1192Payload::B1186_LAYER)throw new RuntimeException('PACKAGE_B1186_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1187 layer (PR 485, Report1159): the same proof.
if(B1187Payload::SOURCE_COMMIT!==$b1187Commit||B1187Payload::TREE_FILES_AFTER!==B1188Payload::TREE_FILES_BEFORE||B1187Payload::ROUTES_AFTER!==B1188Payload::ROUTES||B1188Payload::BASE_COMMIT!==$b1187Commit)throw new RuntimeException('PACKAGE_B1187_LAYER_CONSTANTS');
$b1187Sha=$b1186Sha;$b1187Layer=[];
foreach(B1187Payload::STEPS as [$p,$kind]){[$pre1187,$post1187]=B1187Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1187Commit,$p))!==$post1187)throw new RuntimeException('PACKAGE_B1187_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1186Sha[$p])?$b1186Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1187Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1187===null)||$pre1187!==$expectPre)throw new RuntimeException('PACKAGE_B1187_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1187Sha[$p]=$post1187;$b1187Layer[$p]=[$pre1187,$post1187];}
if($b1187Layer!==B1188Payload::B1187_LAYER||$b1187Layer!==B1189Payload::B1187_LAYER||$b1187Layer!==B1197Payload::B1187_LAYER)throw new RuntimeException('PACKAGE_B1187_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1188 layer (PR 488 to 493, Report1161): the same proof.
if(B1188Payload::SOURCE_COMMIT!==$b1188Commit||B1188Payload::TREE_FILES_AFTER!==B1189Payload::TREE_FILES_BEFORE||B1188Payload::ROUTES_AFTER!==B1189Payload::ROUTES||B1189Payload::BASE_COMMIT!==$b1188Commit)throw new RuntimeException('PACKAGE_B1188_LAYER_CONSTANTS');
$b1188Sha=$b1187Sha;$b1188Layer=[];
foreach(B1188Payload::STEPS as [$p,$kind]){[$pre1188,$post1188]=B1188Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1188Commit,$p))!==$post1188)throw new RuntimeException('PACKAGE_B1188_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1187Sha[$p])?$b1187Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1188Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1188===null)||$pre1188!==$expectPre)throw new RuntimeException('PACKAGE_B1188_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1188Sha[$p]=$post1188;$b1188Layer[$p]=[$pre1188,$post1188];}
if($b1188Layer!==B1189Payload::B1188_LAYER||$b1188Layer!==B1197Payload::B1188_LAYER)throw new RuntimeException('PACKAGE_B1188_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1189 layer (PR 496, Report1162): the same proof; the base of the B1190 payload is its source.
if(B1189Payload::SOURCE_COMMIT!==$b1189Commit||B1189Payload::TREE_FILES_AFTER!==B1190Payload::TREE_FILES_BEFORE||B1189Payload::ROUTES_AFTER!==B1190Payload::ROUTES||B1190Payload::BASE_COMMIT!==$b1189Commit)throw new RuntimeException('PACKAGE_B1189_LAYER_CONSTANTS');
$b1189Sha=$b1188Sha;$b1189Layer=[];
foreach(B1189Payload::STEPS as [$p,$kind]){[$pre1189,$post1189]=B1189Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1189Commit,$p))!==$post1189)throw new RuntimeException('PACKAGE_B1189_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1188Sha[$p])?$b1188Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1189Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1189===null)||$pre1189!==$expectPre)throw new RuntimeException('PACKAGE_B1189_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1189Sha[$p]=$post1189;$b1189Layer[$p]=[$pre1189,$post1189];}
if($b1189Layer!==B1190Payload::B1189_LAYER||$b1189Layer!==B1197Payload::B1189_LAYER)throw new RuntimeException('PACKAGE_B1189_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1190 layer (PR 499, Report1163): the same proof; the base of this payload is its source. The report 1163 digest is NOT pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1190Payload::SOURCE_COMMIT!==$b1190Commit||B1190Payload::TREE_FILES_AFTER!==B1191Payload::TREE_FILES_BEFORE||B1190Payload::ROUTES_AFTER!==B1191Payload::ROUTES||B1191Payload::BASE_COMMIT!==$b1190Commit)throw new RuntimeException('PACKAGE_B1190_LAYER_CONSTANTS');
$b1190Sha=$b1189Sha;$b1190Layer=[];
foreach(B1190Payload::STEPS as [$p,$kind]){[$pre1190,$post1190]=B1190Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1190Commit,$p))!==$post1190)throw new RuntimeException('PACKAGE_B1190_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1189Sha[$p])?$b1189Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1190Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1190===null)||$pre1190!==$expectPre)throw new RuntimeException('PACKAGE_B1190_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1190Sha[$p]=$post1190;$b1190Layer[$p]=[$pre1190,$post1190];}
if($b1190Layer!==B1191Payload::B1190_LAYER||$b1190Layer!==B1192Payload::B1190_LAYER||$b1190Layer!==B1197Payload::B1190_LAYER)throw new RuntimeException('PACKAGE_B1190_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1191 layer (PR 500 and PR 503, Report1164): the same proof; the base of the B1192 payload is its source. The report 1164 digest is NOT pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1191Payload::SOURCE_COMMIT!==$b1191Commit||B1191Payload::TREE_FILES_AFTER!==B1192Payload::TREE_FILES_BEFORE||B1191Payload::ROUTES_AFTER!==B1192Payload::ROUTES||B1192Payload::BASE_COMMIT!==$b1191Commit)throw new RuntimeException('PACKAGE_B1191_LAYER_CONSTANTS');
$b1191Sha=$b1190Sha;$b1191Layer=[];
foreach(B1191Payload::STEPS as [$p,$kind]){[$pre1191,$post1191]=B1191Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1191Commit,$p))!==$post1191)throw new RuntimeException('PACKAGE_B1191_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1190Sha[$p])?$b1190Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1191Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1191===null)||$pre1191!==$expectPre)throw new RuntimeException('PACKAGE_B1191_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1191Sha[$p]=$post1191;$b1191Layer[$p]=[$pre1191,$post1191];}
if($b1191Layer!==B1192Payload::B1191_LAYER||$b1191Layer!==B1197Payload::B1191_LAYER)throw new RuntimeException('PACKAGE_B1191_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1192 layer (PR 507 to 510, Report1165): the same proof; the base of this payload is its source. The report 1165 digest is NOT pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1192Payload::SOURCE_COMMIT!==$b1192Commit||B1192Payload::TREE_FILES_AFTER!==B1193Payload::TREE_FILES_BEFORE||B1192Payload::ROUTES_AFTER!==B1193Payload::ROUTES||B1193Payload::BASE_COMMIT!==$b1192Commit)throw new RuntimeException('PACKAGE_B1192_LAYER_CONSTANTS');
$b1192Sha=$b1191Sha;$b1192Layer=[];
foreach(B1192Payload::STEPS as [$p,$kind]){[$pre1192,$post1192]=B1192Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1192Commit,$p))!==$post1192)throw new RuntimeException('PACKAGE_B1192_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1191Sha[$p])?$b1191Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1192Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1192===null)||$pre1192!==$expectPre)throw new RuntimeException('PACKAGE_B1192_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1192Sha[$p]=$post1192;$b1192Layer[$p]=[$pre1192,$post1192];}
if($b1192Layer!==B1197Payload::B1192_LAYER)throw new RuntimeException('PACKAGE_B1192_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1193 layer (PR 516, Report1166): the same proof. No report digest is pinned here (chain() binds the report text, the live pointer and the state file at run time).
if(B1193Payload::SOURCE_COMMIT!==$b1193Commit||B1193Payload::TREE_FILES_AFTER!==B1194Payload::TREE_FILES_BEFORE||B1193Payload::ROUTES_AFTER!==B1194Payload::ROUTES||B1194Payload::BASE_COMMIT!==$b1193Commit)throw new RuntimeException('PACKAGE_B1193_LAYER_CONSTANTS');
$b1193Sha=$b1192Sha;$b1193Layer=[];
foreach(B1193Payload::STEPS as [$p,$kind]){[$pre1193,$post1193]=B1193Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1193Commit,$p))!==$post1193)throw new RuntimeException('PACKAGE_B1193_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=isset($b1192Sha[$p])?$b1192Sha[$p]:((isset(DR::HOST_ADOPTED[$p])||isset(DR::HOST_ADOPTED_NEW[$p]))?(DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$p]:($kind==='new'?null:hash('sha256',$blob(B1193Payload::BASE_COMMIT,$p))));
    if(($kind==='new')!==($pre1193===null)||$pre1193!==$expectPre)throw new RuntimeException('PACKAGE_B1193_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1193Sha[$p]=$post1193;$b1193Layer[$p]=[$pre1193,$post1193];}
if($b1193Layer!==B1194Payload::B1193_LAYER||$b1193Layer!==B1197Payload::B1193_LAYER)throw new RuntimeException('PACKAGE_B1193_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1194 layer (PR 520, Report1167): composer.lock and vendor files, the base of this payload. Its vendor post digests are not in git, so only the pinned constants and the lock blob are proven here, and only composer.lock and vendor files may also be a step of this payload (their pre digests are checked against the live chain below); the CI builds the B1194 package from its own runtimes.
if(B1194Payload::SOURCE_COMMIT!==$b1194Commit||B1194Payload::TREE_FILES_AFTER!==DR::B1194_TREE_FILES||B1194Payload::ROUTES_AFTER!==DR::B1194_ROUTES)throw new RuntimeException('PACKAGE_B1194_LAYER_CONSTANTS');
$b1194Sha=$b1193Sha;$b1194Layer=[];
foreach(B1194Payload::STEPS as [$p]){$b1194Layer[$p]=B1194Payload::DIGESTS[$p];if(isset(DR::DIGESTS[$p])&&$p!=='composer.lock'&&!str_starts_with($p,'vendor/'))throw new RuntimeException('PACKAGE_B1194_PATH_IS_ALSO_A_STEP_'.$p);$b1194Sha[$p]=B1194Payload::DIGESTS[$p][1];}
if($b1194Layer!==B1197Payload::B1194_LAYER||hash('sha256',$blob($b1194Commit,'composer.lock'))!==B1194Payload::DIGESTS['composer.lock'][1])throw new RuntimeException('PACKAGE_B1194_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1195 layer (PR 524, Report1168): two replaced services, the base of this payload; post digests are its source blobs, pre digests the host state before it.
if(B1195Payload::SOURCE_COMMIT!==$b1195Commit||B1195Payload::BASE_COMMIT!==$b1194Commit||B1195Payload::TREE_FILES_AFTER!==DR::B1195_TREE_FILES||B1195Payload::ROUTES_AFTER!==DR::B1195_ROUTES)throw new RuntimeException('PACKAGE_B1195_LAYER_CONSTANTS');
$b1195Sha=$b1194Sha;$b1195Layer=[];
foreach(B1195Payload::STEPS as [$p,$kind]){[$pre1195,$post1195]=B1195Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1195Commit,$p))!==$post1195)throw new RuntimeException('PACKAGE_B1195_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    $expectPre=$b1194Sha[$p]??hash('sha256',$blob(B1195Payload::BASE_COMMIT,$p));
    if($kind!=='modified'||$pre1195!==$expectPre)throw new RuntimeException('PACKAGE_B1195_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1195Sha[$p]=$post1195;$b1195Layer[$p]=[$pre1195,$post1195];}
if($b1195Layer!==B1197Payload::B1195_LAYER)throw new RuntimeException('PACKAGE_B1195_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The B1196 layer (PR 532, Report1170): the base of this payload; 5 new and 19 replaced files at their source blobs, pre digests the host state before it.
if(B1196Payload::SOURCE_COMMIT!==$b1196Commit||$mcpBase!==$b1196Commit||B1197Payload::BASE_COMMIT!==$b1196Commit||B1196Payload::BASE_COMMIT!==$b1195Commit||B1196Payload::TREE_FILES_AFTER!==DR::B1196_TREE_FILES||B1196Payload::ROUTES_AFTER!==DR::B1196_ROUTES)throw new RuntimeException('PACKAGE_B1196_LAYER_CONSTANTS');
$b1196Sha=$b1195Sha;$b1196Layer=[];
foreach(B1196Payload::STEPS as [$p,$kind]){[$pre1196,$post1196]=B1196Payload::DIGESTS[$p];
    if(hash('sha256',$blob($b1196Commit,$p))!==$post1196)throw new RuntimeException('PACKAGE_B1196_POST_IS_NOT_THE_SOURCE_BLOB_'.$p);
    if(($kind==='new')!==($pre1196===null)||(isset($b1195Sha[$p])&&$pre1196!==$b1195Sha[$p]))throw new RuntimeException('PACKAGE_B1196_PRE_IS_NOT_THE_HOST_STATE_'.$p);
    $b1196Sha[$p]=$post1196;$b1196Layer[$p]=[$pre1196,$post1196];}
if($b1196Layer!==B1197Payload::B1196_LAYER)throw new RuntimeException('PACKAGE_B1196_LAYER_DIFFERS_FROM_THE_EMBEDDED_ONE');
// The only binary members are the three new PNG images (group A, inert); any other font or image payload is refused (the deleted badge has no payload).
foreach(DR::STEPS as [$bp,$bk,$bg])if(preg_match('~\.(ttf|png|jpg|gif|woff2?)$~Di',$bp)===1&&$bk!=='delete'&&!(in_array($bp,['resources/ig/cpu/intel-core-i5-gen11-13.png','resources/ig/cpu/intel-core-i7-gen11-13.png','resources/ig/tiktok.png'],true)&&$bk==='new'&&$bg==='A'))throw new RuntimeException('PACKAGE_BINARY_MEMBER_NOT_ALLOWED_'.$bp);
// docs/openapi.yaml is documentation, not a file of the runtime manifest.
if(isset($byPath['docs/openapi.yaml']))throw new RuntimeException('PACKAGE_OPENAPI_YAML_MUST_NOT_BE_IN_THE_RUNTIME_MANIFEST');


foreach(DR::HOST_STATE as $hp=>[$hOld,$hNew]){if(!str_starts_with($hp,'vendor/')||(array_key_exists($hp,DR61::HOST_STATE)?DR61::HOST_STATE[$hp][1]:(array_key_exists($hp,DR60::HOST_STATE)?DR60::HOST_STATE[$hp][1]:($byPath[$hp]??null)))!==$hOld||$hNew===null||$hOld===$hNew)throw new RuntimeException('PACKAGE_HOST_STATE_OLD_IS_NOT_THE_MANIFEST_DIGEST_'.$hp);
    foreach([$b1146Sha,$b1147Sha,$b1148Sha,$b1149Sha,$b1150Sha,$b1151Sha,$b1152Sha,$b1153Sha,$b1154Sha,$b1155Sha,$b1156Sha,$b1157Sha,$b1158Sha,$b1160Sha,$b1161Sha,$b1163Sha,$b1164Sha,$b1165Sha,$b1166Sha,$b1168Sha,$b1169Sha,DR::DIGESTS] as $layer)if(isset($layer[$hp]))throw new RuntimeException('PACKAGE_HOST_STATE_PATH_IS_ALSO_AN_OVERLAY_'.$hp);}
$hostNewCount=count(array_filter(DR::HOST_STATE,static fn($r)=>$r[0]===null));
$pins=['b1134-files.php'=>[$b1134.'/InstallFileOps.php','9dce8324bd4464a1689918775736bcd3a850f2b1c2b1b0ca7e130a9e486da12b'],'b1144-gates.php'=>[$b1144.'/LeanGates.php','7e62150fcad0884255ddb3c18063f5e2a23852a3eb0fdecb978c2955392ccf6e'],'b1144-probe.php'=>[$b1144.'/FreshnessProbe.php','3dbf4762e419d8df053fa7e642bd1b85df07d66dbffdb94fe0d8d5cdc1b50616'],'b1144-web.php'=>[$b1144.'/LeanWeb.php','54a04bc4dea81d56ad5fe0e6b25a141d4a86acf803f6df95f1c5d2b7adff6a73'],
    'b1145-env.php'=>[$b1145.'/EnvFlags.php','04a4bbd13b8aef346247d8641445ccb9f0a2d7fd3f26f7a03723724fc0132f69'],'b1145-app-state.php'=>[$b1145.'/AppState.php','642ddede76db8f1ea66bfc6a8d1ad74c894a70b665204cac4c96de17e97113a5'],'b1145-coordinator.php'=>[$b1145.'/MigrateUnclampCoordinator.php','46b159fbeab6c4f849dbb1a9291bbf13245b511ea58fd51646f26f28caa53fb9'],
    'b1146-probe.php'=>[$b1146.'/OverlayProbe.php','abcc9c64c6b9918d180afd387ec917a4924e1ce28c0099c0bbdae500e811c01f'],'b1146-app-check.php'=>[$b1146.'/AppCheck.php','68b4b2af5ad5a6399991adf474cfc753abf77a483fb12d2c1669a4b307ce2c2b'],
    'b1147-web.php'=>[$b1147.'/CatalogWeb.php','c4e4c0935b4c14e7fbee1089243f5be4784c5b25c5c0a62d11551d5dfa1461ce'],'b1147-app-check.php'=>[$b1147.'/AppCheck.php','278b03d1914580063a71f4f12c99e741376fbedb268e4570614dc3ccf3213b73'],'b1147-coordinator.php'=>[$b1147.'/CatalogOverlayCoordinator.php','d52bf4d475d3b3b1e6bd33fb6e766d24414b19b0fb3ee4dc0e9cdce59ed9cde9'],
    'b1148-web.php'=>[$b1148.'/GlassWeb.php','69bbdca104bfcbc62948e06a464fcaff55b5bf100a7ab513299fb19d00600c7c'],'b1148-app-check.php'=>[$b1148.'/AppCheck.php','0951b1ca3e9fcf6b7a2c722ce412903b593a9aa0b63dca5200f810a54c39e16a'],'b1148-coordinator.php'=>[$b1148.'/GlassOverlayCoordinator.php','332a13a5014845051aea3ffa68591b6075d798e94be5428e3cb288d222d3641b'],
    // The approved B1149 package members (head bf5ac045, Report1115 PASS): sha256 of the git blobs of tools/storefront/b1149 at bf5ac045. Assumption: the ZIP the owner ran was built from exactly these bytes.
    'b1149-web.php'=>[$b1149.'/StorefrontWeb.php','c090e207891fe0e70efaaa6c09ffb6eb00b44c475ccf4acc5790ac672a07c2ca'],'b1149-app-check.php'=>[$b1149.'/AppCheck.php','da100fde8e75fd0885e81366bc95d695f01bbedf31842dccec5fa5b2baa7aed3'],'b1149-coordinator.php'=>[$b1149.'/StorefrontInstallCoordinator.php','3742a8c1100f9d7bab9c4c489cc2e22d789a4d954fb47e01eeb112c52067e1d3'],
    // The B1150 package members the owner ran (Report1116 PASS): sha256 of the members of the owner's b1150-operator.zip, equal to the git blobs of tools/storefront/b1150 at 2c74fd7b (checked byte for byte when that package was written).
    'b1150-web.php'=>[$b1150.'/MediaWeb.php','6c570b0c89be1e11d35a3155972c661d6af4b504d0ba6c68a9d8f397415227a8'],'b1150-app-check.php'=>[$b1150.'/AppCheck.php','d438f04becd62f226902d0cb66f9cb7cf2cb12a11d1b0dd624f44344c982f196'],'b1150-coordinator.php'=>[$b1150.'/MediaInstallCoordinator.php','cf85b7822a0acba558c4c8a1b52a2dbdd24ee3c168be297cd1c663126e1402cb'],
    // The B1151 package members (Report1117 PASS): sha256 of the git blobs of tools/storefront/b1151 on origin/main fc954517. ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes. The operator entry verifies the host copies against this pin before anything runs, so a difference is a HOLD with nothing changed.
    'b1151-app-check.php'=>[$b1151.'/AppCheck.php','6842828a326e0397022479c6cd6a46ebf6da04a40326b7c03be5facffe8182ec'],'b1151-coordinator.php'=>[$b1151.'/LegalAccountInstallCoordinator.php','becac22c0582f69338a27bf5acd82aa3e6583d846f939c9b4bb079300fee8872'],
    // The B1152 package members (Report1118 PASS), PROVEN: the members of the owner's b1152-operator.zip (CI run 43469605280, artifact b1152-operator-package) carry these sha256 values in its b1152-package.sha256, and
    // the sha256 of that file is b9287ffc90fd2878e3835f94e7e78046ad2b5455807d9c96d1e73a3fcc01dda8, the CHECKSUMS_SHA256 line of Report1118. They equal the git blobs of tools/storefront/b1152 on origin/main.
    'b1152-app-check.php'=>[$b1152.'/AppCheck.php','96cb4550a6e2f0d5158788cdb62eff4fd4bf8d217ab0955d138bbe826f548262'],'b1152-coordinator.php'=>[$b1152.'/OriginPinInstallCoordinator.php','721ffe3f7387ef0326c798d50217bcdefee4b0a2aaebed190b75debb9c0ae97f'],'b1152-load-probe.php'=>[$b1152.'/LoadProbe.php','457f3da1776654bf69930075e5c1851062e597a7e136217eae57a07ee6388a4b'],
    // The B1153 package members (Report1119 PASS), PROVEN: the members of the owner's b1153-operator.zip (CI run 43637960668, artifact b1153-operator-package, head ab967b45) carry these sha256 values in its b1153-package.sha256,
    // and the sha256 of that file is 6a1169580386dd8d818d25f74d693ae1bd4f4d58b9905d045469e5670f8749f3, the CHECKSUMS_SHA256 of Report1119 (verified when that package was written). They equal the git blobs of tools/storefront/b1153 on origin/main.
    'b1153-app-check.php'=>[$b1153.'/AppCheck.php','3049f0a741bc47f4f32a3f0314d4509a9f61b0a047a995f2a5ae1ac7e044ca19'],'b1153-coordinator.php'=>[$b1153.'/LogoCatalogInstallCoordinator.php','c040b3b2afe9f5401d3a93b3e73edc3894174d250db49cdd362ead8185584cdd'],'b1153-load-probe.php'=>[$b1153.'/LoadProbe.php','4b110fa05ba8f18e192a3332525c56dc0e5a8217daef21d2299ef1494e8ace97'],
    // The B1154 package members (Report1120 PASS): sha256 of the git blobs of tools/storefront/b1154 on origin/main (they are the files the owner's b1154 package was built from; the CI of this rollout builds the b1154 ZIP again and
    // compares these two members with the pin). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes. The operator entry verifies the host copies against this pin before anything runs, so a difference is a HOLD with nothing changed.
    'b1154-app-check.php'=>[$b1154.'/AppCheck.php','6da48e7998be940c4cca83f5afbe82c59c79121c036ac4efaf2e02cb08037385'],'b1154-coordinator.php'=>[$b1154.'/AdminShellInstallCoordinator.php','51dd96f6798bbebc74def1d1ddaed9f85a632ea93abcbe22b2ffd8866a05d016'],
    // The B1155 package members (Report1121 PASS), PROVEN: the members of the owner's b1155-operator.zip (CI run 43764935044, artifact b1155-operator-package) carry these sha256 values in its b1155-package.sha256, and the sha256 of that file is
    // 40916a069bbef1deeb8ff7b3f9cc5783b608fd4682d6eaaa7b1254a23c75f0fa, the CHECKSUMS_SHA256 line of Report1121. They equal the git blobs of tools/storefront/b1155 on origin/main.
    'b1155-app-check.php'=>[$b1155.'/AppCheck.php','ada769856ff6d7c498bb952cb2f1df12e11f8079cccae7f7740e79a27c96613e'],'b1155-coordinator.php'=>[$b1155.'/DashboardReportsInstallCoordinator.php','bff6b32639318b7b1f174c675aa7aa336c8e9efdae10b6fdd4dfd167f95c8e34'],
    // The B1156 package members (Report1122 PASS): sha256 of the git blobs of tools/storefront/b1156 on origin/main (merged PR 204). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1156 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    // The B1157 package members (Report1123 PASS): sha256 of the git blobs of tools/storefront/b1157 (the files the owner's b1157 package was built from; the CI of this rollout builds the b1157 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1157-app-check.php'=>[$b1157.'/AppCheck.php','a04c4b8ff245973f6d14a777407d13dab1ec3a8c26d7836a92f77a9bff0f3c71'],'b1157-payload.php'=>[$b1157.'/Payload.php','eea52df61d18ae5abea455d957bcc844402c6e5400cba5d2cd541e2450d8d108'],'b1157-coordinator.php'=>[$b1157.'/B1157InstallCoordinator.php','04664649bc263fbf38493b04f75b9a87952ccab05043ffc71ad124721b8e5eb4'],
    // The B1158 package members (Report1124 PASS), PROVEN: the members of the owner's b1158-operator.zip (sha256 of the ZIP 9d0dd4c5fcf52e6b7deaab367050833469f92c3973285fe8e8cdf0d578794a0d) equal the git blobs of tools/storefront/b1158 on the B1158 branch (ce4a904f, fa597102).
    'b1158-app-check.php'=>[$b1158.'/AppCheck.php','06eb94195e2740218e728b00751be069b7700df501fadec48d219b0a86f4184e'],'b1158-payload.php'=>[$b1158.'/Payload.php','9224b947decdd01669a45f1722d90c807967082da66d87973fb33f9ce25a51fd'],'b1158-coordinator.php'=>[$b1158.'/B1158InstallCoordinator.php','ea036df77a9df784cd3cb30126610a199486e09464d30f646ccb45ae0e0c55e6'],
    // The B1160 package members (Report1127 PASS): sha256 of the git blobs of tools/storefront/b1160 on origin/main (04a0d289, the last B1160 tooling commit). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (CHECKSUMS_SHA256 f2e92cd9... of Report1127 covers b1160-provenance.json, which names the CI run, so it is not recomputed locally). The operator entry verifies the host copies against this pin before anything runs.
    'b1160-app-check.php'=>[$b1160.'/AppCheck.php','2637418f86f1a72022190a7fff1491bbb3202ef9ed1f1b6f9c83be5e71402973'],'b1160-payload.php'=>[$b1160.'/Payload.php','ce5fd944949217444bca85e12f931b504841286d2ac275e1062efef60c68c8eb'],'b1160-coordinator.php'=>[$b1160.'/B1160InstallCoordinator.php','c4074e044c756733c259e024119239270699904f07d45610c99ac79c9b4e04fe'],
    // The B1161 package members (Report1128 PASS): sha256 of the git blobs of tools/storefront/b1161 on origin/main (b75f0d45, the last B1161 tooling commit). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1161 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1161-app-check.php'=>[$b1161.'/AppCheck.php','2e203a64dd3e0b8f9b3c3d701d63a5f404c539aa0be0404e6440a863d8334338'],'b1161-payload.php'=>[$b1161.'/Payload.php','47067a0417cab4009b8dac7b6b707c30263913248e4bfc17e149b318485522a3'],'b1161-coordinator.php'=>[$b1161.'/B1161InstallCoordinator.php','82976f6ef5037d0b04231af925c91555be96ced39ab58a629c193abf5fbd76d9'],
    // The B1163 package members (Report1131 PASS): sha256 of the git blobs of tools/storefront/b1163 on origin/main (29b3f440, PR 296, the only B1163 tooling commit). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1163 ZIP again and compares them; CHECKSUMS_SHA256 e218be6c... of Report1131 covers b1163-provenance.json, which names the CI run, so it is not recomputed locally). The operator entry verifies the host copies against this pin before anything runs.
    'b1163-app-check.php'=>[$b1163.'/AppCheck.php','73de2c35dc624a14fa1592e9baeeb1040559019f69dbaa2770fabd3ef3b8bf9f'],'b1163-payload.php'=>[$b1163.'/Payload.php','3f96c9511ff0bc92a708ab868d53a0f0c3525359c6a1941636c4642a7bb639e9'],'b1163-coordinator.php'=>[$b1163.'/B1163InstallCoordinator.php','b9611e627c33f5e8cf3609ded744d6d868fe8bb6f3007a5d3bc516f3f6fdba8d'],
    // The B1164 package members (Report1132, to be run by the owner): sha256 of the git blobs of tools/storefront/b1164 on origin/main (f6ad2c93, PR 300, the only B1164 tooling commit). ASSUMPTION, not proven here: the ZIP the owner runs carries exactly these bytes (the CI of this rollout builds the b1164 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1164-app-check.php'=>[$b1164.'/AppCheck.php','3424d65fce12be2b387344da3f5dccd69d9477831d5dc90ebcc114180e1843c2'],'b1164-payload.php'=>[$b1164.'/Payload.php','6e38550fe75e066a43e8c21cbc9ed358e48ecc62ff4aec7ce6932ec232dec98a'],'b1164-coordinator.php'=>[$b1164.'/B1164InstallCoordinator.php','39f46e9984bc9aeac024378775507b7ee83f16e51163a6696de91cdf173424fe'],
    // The B1166 package members (Report1135 PASS): sha256 of the git blobs of tools/storefront/b1166 on origin/main (PR 344). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1166 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1166-app-check.php'=>[$b1166.'/AppCheck.php','3b9958cdb2530d6304230f34884f8f666007b9b615fa912848e21a8fe81dc907'],'b1166-payload.php'=>[$b1166.'/Payload.php','26990bb589c4d6d71fb331a0d3cd683f455f549777c2744cfd0729579c1570ec'],'b1166-coordinator.php'=>[$b1166.'/B1166InstallCoordinator.php','51da359a3593c9a5606563eed6646deaae3ccacb7fb057d1595d2931151c6b2e'],
    // The B1168 package members (Report1136 PASS): sha256 of the git blobs of tools/storefront/b1168 on origin/main (b1ad307c, PR 363, the only B1168 tooling commit). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1168 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1168-app-check.php'=>[$b1168.'/AppCheck.php','d84d4375454088f0e47727b539d037f0aaaef77d3ffcb83d0ea3ec547a173669'],'b1168-payload.php'=>[$b1168.'/Payload.php','82c3dc74b35626e0052a9c1792190f23d325f40eab590e3745401c583e7e33b9'],'b1168-coordinator.php'=>[$b1168.'/B1168InstallCoordinator.php','3fc7a8c478badef76506fe9900ea29c9672e7df0b9616a26530fa3d031d76ef9'],
    // The B1165 package members (Report1134 PASS): sha256 of the git blobs of tools/storefront/b1165 on origin/main (c128156b, PR 319, the only B1165 tooling commit). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1165 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    // The B1169 package members (Report1138 PASS): sha256 of the git blobs of tools/storefront/b1169 on origin/main (the only B1169 tooling commits, merged before 0b55fbc0). ASSUMPTION, not proven here: the ZIP the owner ran carried exactly these bytes (the CI of this rollout builds the b1169 ZIP again and compares them). The operator entry verifies the host copies against this pin before anything runs.
    'b1169-app-check.php'=>[$b1169.'/AppCheck.php','90d2360fa196b504fe50b42880137df0add761292eb01a6551dc3dfaa88736f0'],'b1169-payload.php'=>[$b1169.'/Payload.php','85ed3291f201d5390cf90c665303e8efceccd51dbc41f068405ad28b5abdf443'],'b1169-coordinator.php'=>[$b1169.'/B1169InstallCoordinator.php','7072a9726f458096c69bcb63acc177913805e8ebc209f76c682f04d030f14121'],
    'b1165-app-check.php'=>[$b1165.'/AppCheck.php','7919b33522ec64293e288c8d2463cd10297266bad1885d91d24550bea7a7464b'],'b1165-payload.php'=>[$b1165.'/Payload.php','308c4ecc9c8559811981b3535baa9156e8d920632f953bc949794eddf0c10153'],'b1165-coordinator.php'=>[$b1165.'/B1165InstallCoordinator.php','1d573d1eca0d7044d91a567848cda72e2f9ffe8312a394b2439ad25c0118fc31'],
    'b1156-app-check.php'=>[$b1156.'/AppCheck.php','4076dca6f60f5229fc5b6866d9e69846eece0128a6372a398bdd08061ae9cc96'],'b1156-coordinator.php'=>[$b1156.'/CommissionsInstallCoordinator.php','436abbe5b274186a185e29fe3c9fee39abd5cea497da6bbf3d321b78ec84009c']];
foreach($pins as $name=>[$file,$digest])if(hash_file('sha256',$file)!==$digest)throw new RuntimeException('PINNED_DEPENDENCY_DRIFT_'.$name);
$members=['b1197-installer.php'=>'operator-entry.php','b1197-coordinator.php'=>'B1197InstallCoordinator.php','b1197-payload.php'=>'Payload.php','b1197-probe.php'=>'OverlayProbe.php','b1197-app-check.php'=>'AppCheck.php','b1197-README-SR.md'=>'README-SR.md'];
$bytes=[];foreach($members as $name=>$file){$data=file_get_contents($tools.'/'.$file);if(!is_string($data)||str_contains($data,"\r"))throw new RuntimeException('PACKAGE_SOURCE_BYTES_'.$name);$bytes[$name]=$data;}
// The shipped tool code must not reach cPanel, reset OPcache globally, overlay PHP flags, migrate, seed, build any cache, POST or
// send a custom method, send mail, or write the DB switch or any row. route:clear and queue:restart are the only allowed artisan
// cache commands (coded once each, in refreshViews); view:clear is coded once more in the recovery block only.
foreach($bytes as $name=>$data)if(str_ends_with($name,'.php')&&preg_match('~/usr/local/cpanel|uapi|DomainInfo|opcache_reset|php_flag|HostProcessGuard|--seed|migrate:fresh|migrate:rollback|migrate:refresh|migrate:reset|db:wipe|config:cache|view:cache|route:cache|public_storefront_open|->update\(|->insert\(|->upsert\(|->delete\(|->set\(|->put\(|Mail::|mail\(|CURLOPT_POST|CURLOPT_CUSTOMREQUEST|mail:test|app:send-test-mail~i',$data))throw new RuntimeException('PACKAGE_FORBIDDEN_MECHANISM_'.$name);
if(substr_count($bytes['b1197-coordinator.php'],"artisanOk(['route:clear'])")!==1||substr_count($bytes['b1197-coordinator.php'],"artisanOk(['queue:restart'])")!==1)throw new RuntimeException('PACKAGE_ARTISAN_CACHE_COMMANDS');
// The ONE migrate call of the tool: exactly this guarded call, nowhere else any 'migrate' command (a --pretend, a status-less run or a second call is refused).
if(substr_count($bytes['b1197-coordinator.php'],"['migrate','--force','--realpath']")!==1||substr_count($bytes['b1197-coordinator.php'],"'migrate'")!==1||substr_count($bytes['b1197-coordinator.php'],"'migrate:status'")!==2)throw new RuntimeException('PACKAGE_MIGRATE_CALL_NOT_THE_ONE_GUARDED_CALL');
foreach(['b1197-installer.php','b1197-app-check.php'] as $n)if(preg_match("~'migrate'|migrate --~",$bytes[$n])===1)throw new RuntimeException('PACKAGE_MIGRATE_IN_'.$n);
// The password endpoints are never requested by the shipped tool (no login, no PUT, no POST): none of their paths may appear in the shipped code.
foreach($bytes as $name=>$data)if(str_ends_with($name,'.php')&&preg_match('~/account/password|/me/password|/auth/password|password/email|forgot-password(?!\.blade\.php)~',$data))throw new RuntimeException('PACKAGE_PASSWORD_ENDPOINT_IN_THE_TOOL_'.$name);

$overlay=[];$new=[];$old=[];$digests="n\tgroup\tkind\tpath\tsource\tpre_sha256_host_".substr($b1167Commit,0,8)."\tpre_state_source\tpayload_sha256_git_source\n";
$earlier=static function(string $path)use($byPath,$b1146Sha,$b1147Sha,$b1148Sha,$b1149Sha,$b1150Sha,$b1151Sha,$b1152Sha,$b1153Sha,$b1154Sha,$b1155Sha,$b1156Sha,$b1157Sha,$b1158Sha,$b1160Sha,$b1161Sha,$b1163Sha,$b1164Sha,$b1165Sha,$b1166Sha,$b1168Sha,$b1169Sha,$b1195Sha,$b1196Sha):array{
    // The B1192 layer (Report1165) is the newest layer with application files (its map $b1195Sha is built on the B1172 to B1177 and B1179 to B1182 ones; the B1178 layer holds only composer.lock and vendor files); the five B1167b host-adopted files and the five B1167 deletes are not in any payload map (the steps of this payload touch none of them).
    if(isset($b1196Sha[$path])&&isset(B1196Payload::DIGESTS[$path]))return [$b1196Sha[$path],'B1196_PAYLOAD'];
    if(isset($b1195Sha[$path]))return [$b1195Sha[$path],isset(B1195Payload::DIGESTS[$path])?'B1195_PAYLOAD':(isset(B1194Payload::DIGESTS[$path])?'B1194_PAYLOAD':(isset(B1193Payload::DIGESTS[$path])?'B1193_PAYLOAD':(isset(B1192Payload::DIGESTS[$path])?'B1192_PAYLOAD':(isset(B1191Payload::DIGESTS[$path])?'B1191_PAYLOAD':(isset(B1190Payload::DIGESTS[$path])?'B1190_PAYLOAD':(isset(B1189Payload::DIGESTS[$path])?'B1189_PAYLOAD':(isset(B1187Payload::DIGESTS[$path])?'B1187_PAYLOAD':(isset(B1186Payload::DIGESTS[$path])?'B1186_PAYLOAD':(isset(B1185Payload::DIGESTS[$path])?'B1185_PAYLOAD':(isset(B1184Payload::DIGESTS[$path])?'B1184_PAYLOAD':(isset(B1183Payload::DIGESTS[$path])?'B1183_PAYLOAD':(isset(B1182Payload::DIGESTS[$path])?'B1182_PAYLOAD':(isset(B1181Payload::DIGESTS[$path])?'B1181_PAYLOAD':(isset(B1180Payload::DIGESTS[$path])?'B1180_PAYLOAD':(isset(B1179Payload::DIGESTS[$path])?'B1179_PAYLOAD':'B1177_PAYLOAD')))))))))))))))];
    // composer.lock and vendor/: the newest layers that wrote them are B1194 (Report1167), then B1178.
    if($path==='composer.lock'||str_starts_with($path,'vendor/'))foreach([['B1194_PAYLOAD',B1194Payload::DIGESTS],['B1178_PAYLOAD',B1178Payload::DIGESTS]] as [$label,$d])if(isset($d[$path]))return [$d[$path][1],$label];
    // vendor/ paths, older layers: the B1161 host state, else the B1160 host state, else the runtime manifest.
    if(str_starts_with($path,'vendor/')){if(isset($b1169Sha[$path]))return [$b1169Sha[$path],'B1169_PAYLOAD'];if(isset($b1168Sha[$path]))return [$b1168Sha[$path],'B1168_PAYLOAD'];if(isset($b1166Sha[$path]))return [$b1166Sha[$path],'B1166_PAYLOAD'];foreach([['B1161_HOST_STATE',DR61::HOST_STATE],['B1160_HOST_STATE',DR60::HOST_STATE]] as [$label,$hs])if(array_key_exists($path,$hs))return [$hs[$path][1],$label];return [$byPath[$path]??null,'RUNTIME_MANIFEST'];}
    foreach([['B1169_PAYLOAD',$b1169Sha],['B1168_PAYLOAD',$b1168Sha],['B1166_PAYLOAD',$b1166Sha],['B1165_PAYLOAD',$b1165Sha],['B1164_PAYLOAD',$b1164Sha],['B1163_PAYLOAD',$b1163Sha],['B1161_PAYLOAD',$b1161Sha],['B1160_PAYLOAD',$b1160Sha],['B1158_PAYLOAD',$b1158Sha],['B1157_PAYLOAD',$b1157Sha],['B1156_PAYLOAD',$b1156Sha],['B1155_PAYLOAD',$b1155Sha],['B1154_PAYLOAD',$b1154Sha],['B1153_PAYLOAD',$b1153Sha],['B1152_PAYLOAD',$b1152Sha],['B1151_PAYLOAD',$b1151Sha],['B1150_PAYLOAD',$b1150Sha],['B1149_PAYLOAD',$b1149Sha],['B1148_PAYLOAD',$b1148Sha],['B1147_PAYLOAD',$b1147Sha],['B1146_PAYLOAD',$b1146Sha]] as [$label,$map])if(isset($map[$path]))return [$map[$path],$label];
    return [$byPath[$path]??null,'RUNTIME_MANIFEST'];
};
foreach(DR::STEPS as $i=>[$path,$kind,$group,$s1]){
    // A vendor step: the payload is the new runtime file, the pre bytes are the old runtime file (or absent), both equal to the tsv digests (checked above for the whole set); the pre digest must be the LIVE digest by the independent chain.
    if($s1==='V'){$n=$i+1;$commit=DR::sourceCommit('V');$vf=$vendorNew.'/'.$path;if(is_link($vf)||!is_file($vf))throw new RuntimeException('PACKAGE_VENDOR_PAYLOAD_MISSING_'.$n);$payload=(string)file_get_contents($vf);$preSha=DR::DIGESTS[$path][0];$liveBefore='ABSENT';
        if(hash('sha256',$payload)!==DR::DIGESTS[$path][1]||($kind==='new')!==($preSha===null)||($kind==='new'&&file_exists($vendorOld.'/'.$path)))throw new RuntimeException('PACKAGE_VENDOR_DIGEST_DIFFERS_FROM_THE_RUNTIMES_'.$n.'_'.$path);
        if(str_contains($payload,"\0"))throw new RuntimeException('PACKAGE_VENDOR_PAYLOAD_HAS_A_NUL_BYTE_'.$n);
        if($kind==='new'&&$earlier($path)[0]!==null)throw new RuntimeException('PACKAGE_NEW_PATH_EXISTS_'.$n);
        if($kind==='modified'){[$live,$liveBefore]=$earlier($path);if($live!==$preSha)throw new RuntimeException('PACKAGE_PRE_STATE_NOT_LIVE_'.$n.'_'.$path.'_'.$liveBefore);}
        $member=sprintf('b1197-payload-%02d.bin',$n);$bytes[$member]=$payload;$overlay[]=['n'=>$n,'path'=>$path,'kind'=>$kind,'group'=>$group,'source'=>$commit,'payload'=>$member,'payloadSHA256'=>hash('sha256',$payload),'preSHA256'=>$preSha,'size'=>strlen($payload),'liveBefore'=>$liveBefore];
        $digests.=$n."\t".$group."\t".$kind."\t".$path."\tvendor\t".($preSha??'ABSENT')."\t".$liveBefore."\t".hash('sha256',$payload)."\n";continue;}
    $n=$i+1;$commit=DR::sourceCommit($s1);
    // A 'delete' step has no payload member: its pre digest is the owner's pin, which must be the LIVE digest by the independent chain (the runtime manifest for the three vendor files, B1158 for r3.js, the manifest for the retained orphan), the file must be gone
    // from the SOURCE tree and, where git knows it at BASE, its blob must hash to the pin (the retained orphan of PR 289 is not in git at BASE: it is in the B1169 ORPHANS_ALL instead).
    if($kind==='delete'){
        $pin=DR::DELETE_PINS[$path];[$live,$liveBefore]=$earlier($path);if($live!==$pin)throw new RuntimeException('PACKAGE_DELETE_PRE_IS_NOT_THE_LIVE_DIGEST_'.$n.'_'.$path.'_'.$liveBefore);
        if($git(['cat-file','-e',$payloadCommit.':'.CMS.$path],true)!==null)throw new RuntimeException('PACKAGE_DELETE_PATH_STILL_EXISTS_IN_THE_SOURCE_'.$path);
        $atBase=$git(['show',$mcpBase.':'.CMS.$path],true);
        if(isset(B1169Payload::ORPHANS_ALL[$path])){if($atBase!==null||B1169Payload::ORPHANS_ALL[$path]!==$pin)throw new RuntimeException('PACKAGE_DELETE_ORPHAN_NOT_THE_PREDECESSOR_ORPHAN_'.$path);}
        elseif($atBase===null||!hash_equals($pin,hash('sha256',$atBase)))throw new RuntimeException('PACKAGE_DELETE_PIN_IS_NOT_THE_BLOB_AT_THE_BASE_'.$path);
        $old[$path]=null;$overlay[]=['n'=>$n,'path'=>$path,'kind'=>'delete','group'=>$group,'source'=>$commit,'payload'=>null,'payloadSHA256'=>null,'preSHA256'=>$pin,'size'=>0,'liveBefore'=>$liveBefore];
        $digests.=$n."\t".$group."\tdelete\t".$path."\t".substr($commit,0,8)."\t".$pin."\t".$liveBefore."\tDELETED\n";continue;
    }
    $payload=$blob($commit,$path);$pre=$kind==='modified'?$blob($mcpBase,$path):null;$new[$path]=$payload;$old[$path]=$pre;$liveBefore='ABSENT';
    // The pre digest of a modified step is the digest of the git blob at the B1196 payload source (the post digest of the last layer that touched the file), and it must equal the LIVE digest by the independent chain (the layer maps, else the older layers, else the runtime manifest).
    // None of the five B1167b host-adopted files is a step of this payload: they are checked by the host baseline gate, never written.
    $preSha=$pre===null?null:hash('sha256',$pre);
    // A baseline file no layer wrote (the feed controller): its host bytes are the hand merged B1167b ones, which are not in git, so the pre digest is the host pin, never the git blob.
    $adoptedPin=$kind==='modified'&&!isset($b1196Sha[$path])?((DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW)[$path]??null):null;if($adoptedPin!==null)$preSha=$adoptedPin;
    if((isset(DR::HOST_ADOPTED[$path])||isset(DR::HOST_ADOPTED_NEW[$path]))&&!in_array($path,DR::HOST_ADOPTED_REPLACED,true))throw new RuntimeException('PACKAGE_STEP_IS_A_HOST_ADOPTED_FILE_'.$n.'_'.$path);
    if($kind==='new'&&($git(['cat-file','-e',$mcpBase.':'.CMS.$path],true)!==null||$earlier($path)[0]!==null))throw new RuntimeException('PACKAGE_NEW_PATH_EXISTS_'.$n);
    if($kind==='modified'){
        [$live,$liveBefore]=$adoptedPin!==null?[$adoptedPin,'HOST_ADOPTED_PIN']:$earlier($path);
        // PublicLegalPagesService.php: shipped as a new file by B1146 (eabe16af), whose bytes no later layer changed, so its live digest is the B1146 payload digest.
        if($live!==$preSha)throw new RuntimeException('PACKAGE_PRE_STATE_NOT_LIVE_'.$n.'_'.$path);
    }
    // CR is refused in the PHP and text members; the fonts and the PNG logos are binary and travel byte for byte.
    if(preg_match('~\.(php|txt)$~D',$path)===1&&str_contains($payload,"\r"))throw new RuntimeException('PACKAGE_PAYLOAD_CR_'.$n);
    // The reviewers' digests (raw git blob bytes), coded in the coordinator's payload block: any other bytes are refused here and on the host.
    $dig=DR::DIGESTS[$path]??null;if($dig===null||$dig[1]!==hash('sha256',$payload)||$dig[0]!==$preSha)throw new RuntimeException('PACKAGE_DIGEST_DIFFERS_FROM_THE_REVIEWED_ONE_'.$n.'_'.$path);
    $member=sprintf('b1197-payload-%02d.bin',$n);$bytes[$member]=$payload;$overlay[]=['n'=>$n,'path'=>$path,'kind'=>$kind,'group'=>$group,'source'=>$commit,'payload'=>$member,'payloadSHA256'=>hash('sha256',$payload),'preSHA256'=>$preSha,'size'=>strlen($payload),'liveBefore'=>$liveBefore];
    $digests.=$n."\t".$group."\t".$kind."\t".$path."\t".substr($commit,0,8)."\t".($preSha??'ABSENT')."\t".$liveBefore."\t".hash('sha256',$payload)."\n";
}
if(count(DR::DIGESTS)!==count(DR::STEPS))throw new RuntimeException('PACKAGE_DIGESTS_NOT_ONE_PER_STEP');
// Groups A to F (new files, libraries and config, controllers and stylesheet, provider, routes, views).
$idx=[];$grp=[];foreach(DR::STEPS as $i=>[$p,,$g]){$idx[$p]=$i;$grp[$p]=$g;}
$counts=array_count_values(array_values($grp));ksort($counts);if(array_diff(array_keys($counts),['A','B','C','D','E','F'])!==[])throw new RuntimeException('PACKAGE_GROUP_LAYOUT_UNKNOWN_GROUP');
$prev='';foreach($grp as $g){if($g<$prev)throw new RuntimeException('PACKAGE_GROUPS_NOT_NON_DECREASING');$prev=$g;}
// The guard groups are validated by DR::plan() below (provider alone in D, the routes files and bootstrap/app.php in E, guard F only with the admin stylesheet).
// BACKWARD COMPATIBILITY and ORDER, proven on the shipped bytes (the OLD callers and the OLD views must keep working between the groups).
$hazards=[];$removalOnly=[];$later=static fn(string $c,string $e):bool=>isset($grp[$c],$grp[$e])&&($grp[$c]>$grp[$e]||($grp[$c]===$grp[$e]&&$idx[$c]>$idx[$e]));
// 1. A public method of a modified PHP class may disappear only after every step that still calls it (the new code only adds methods and optional parameters; constructor dependencies are classes of group A).
foreach($new as $p=>$text)if($old[$p]!==null&&str_starts_with($p,'app/')&&str_ends_with($p,'.php')){
    preg_match_all('/\bpublic\s+(?:static\s+)?function\s+(\w+)\s*\(/',(string)$old[$p],$o);preg_match_all('/\bpublic\s+(?:static\s+)?function\s+(\w+)\s*\(/',$text,$nm);
    $gone=array_diff($o[1],$nm[1]);if($gone!==[])$removalOnly[$p]=true;
    foreach($gone as $m){foreach($new as $q=>$qt){if($q!==$p&&!str_ends_with($q,'.blade.php')&&str_contains($qt,'->'.$m.'(')&&!str_contains((string)$old[$q],'->'.$m.'('))throw new RuntimeException('PACKAGE_A_REMOVED_PUBLIC_METHOD_IS_CALLED_BY_NEW_CODE_'.strtoupper(preg_replace('/[^A-Za-z0-9]+/','_',$p.'_'.$m.'_'.$q)));
        if($q!==$p&&is_string($old[$q]??null)&&str_contains($old[$q],'->'.$m.'(')&&!$later($p,$q))$hazards[]=$p.' removes '.$m.'() but '.$q.' still calls it until its own step (a call in that window ends in an error, not in data loss)';}}
}
// 2. The new files are inert until linked: nothing in the tree at BASE (app, bootstrap, resources, public, routes, config) names the new classes or views.
$needles=[];foreach(DR::STEPS as [$p,$kind,,$sk]){if($kind!=='new'||$sk==='V'||str_starts_with($p,'database/'))continue;
    // A class whose short name another class of the old tree already has (Api\V1\Admin\ next to Admin\PendingPaymentsController) is searched by its full name, plus the short name in its own namespace.
    if(str_starts_with($p,'app/')&&preg_grep('~/'.preg_quote(basename($p),'~').'$~',explode("\n",trim((string)$git(['ls-tree','-r','--name-only',$mcpBase,'--','apps/cms/current/app'],true))))!==[]){
        if(trim((string)$git(['grep','-l','-E','\\b'.basename($p,'.php').'\\b',$mcpBase,'--','apps/cms/current/'.dirname($p)],true))!=='')throw new RuntimeException('PACKAGE_OLD_TREE_ALREADY_NAMES_THE_NEW_FILES');
        $needles[]=preg_quote(str_replace('/','\\',substr($p,4,-4)),'~');continue;}
    // A view in the root of resources/views has a plain word as its name (status), so it is searched only as a view reference.
    if(str_ends_with($p,'.blade.php')&&!str_contains(substr($p,16),'/')){$needles[]="(view|make|include|extends)\\(\\s*['\"]".preg_quote(substr($p,16,-10),'~')."['\"]";continue;}
    $needles[]=str_ends_with($p,'.blade.php')?preg_quote(str_replace('/','.',substr($p,16,-10)),'~'):(str_starts_with($p,'config/')?"config\\(\\s*['\"]".preg_quote(basename($p,'.php'),'~'):'\\b'.preg_quote(basename($p,'.php'),'~').'\\b');}
if($needles!==[]&&trim((string)$git(['grep','-l','-E',implode('|',$needles),$mcpBase,'--','apps/cms/current/app','apps/cms/current/bootstrap','apps/cms/current/resources','apps/cms/current/public','apps/cms/current/routes','apps/cms/current/config'],true))!=='')throw new RuntimeException('PACKAGE_OLD_TREE_ALREADY_NAMES_THE_NEW_FILES');
// 3. The routes: the count after equals the count before plus the added Route:: declarations (an estimate unless the generator was given --routes-after; the CI fixture measures the real count). Informational: the shape of the changes to the two route files.
$pure=static function(string $o,string $n):bool{$o=explode("\n",$o);$n=explode("\n",$n);$j=0;$m=count($n);foreach($o as $line){while($j<$m&&$n[$j]!==$line)$j++;if($j>=$m)return false;$j++;}return true;};
$routesPure=[];foreach(['routes/api.php','routes/console.php'] as $p)if(isset($new[$p]))$routesPure[$p]=$pure((string)$old[$p],$new[$p]);
if(DR::ROUTES_BEFORE!==623||DR::ROUTES_AFTER!==623)throw new RuntimeException('PACKAGE_ROUTE_COUNTS');
// 3b. A route name the payload removes must not be called by a view that is replaced AFTER the routes file (between the two the page ends in an error), nor by any view of the final tree. Names are matched by suffix (group prefixes).
$rnames=static function(string $b):array{preg_match_all("~->name\\(\\s*'([^']+)'~",$b,$m);return array_values(array_unique($m[1]));};
$removedNames=[];foreach(['routes/web.php','routes/console.php'] as $rf)if(isset($new[$rf]))$removedNames=array_merge($removedNames,array_diff($rnames((string)$old[$rf]),$rnames($new[$rf])));
$removedNames=array_values(array_unique($removedNames));
$callsRemoved=static function(string $b)use($removedNames):array{$hit=[];if(preg_match_all("~route\\(\\s*'([^']+)'~",$b,$m))foreach($m[1] as $c)foreach($removedNames as $n)if($c===$n||(str_contains($n,'.')&&str_ends_with($c,'.'.$n)))$hit[$c]=true;return array_keys($hit);};
foreach($new as $q=>$qt)if(str_ends_with($q,'.blade.php')){
    foreach($callsRemoved($qt) as $c)throw new RuntimeException('PACKAGE_A_NEW_VIEW_CALLS_A_REMOVED_ROUTE_'.strtoupper(preg_replace('/[^A-Za-z0-9]+/','_',$q.'_'.$c)));
    if(is_string($old[$q]??null)&&isset($grp['routes/web.php'],$grp[$q])&&$grp[$q]>=$grp['routes/web.php'])foreach($callsRemoved($old[$q]) as $c)$hazards[]=$q.' still calls the removed route '.$c.' until its own step, which comes after the routes file';}
$targetViews=trim((string)$git(['grep','-l','-E','route\\(',$payloadCommit,'--','apps/cms/current/resources/views'],true));
foreach(array_filter(explode("\n",$targetViews)) as $tv){$tp=preg_replace('~^[0-9a-f]{40}:'.preg_quote(CMS,'~').'~','',$tv);if(isset($new[$tp]))continue;foreach($callsRemoved($blob($payloadCommit,$tp)) as $c)throw new RuntimeException('PACKAGE_AN_UNCHANGED_VIEW_CALLS_A_REMOVED_ROUTE_'.strtoupper(preg_replace('/[^A-Za-z0-9]+/','_',$tp.'_'.$c)));}
// 4. The order edges (caller group above callee group, or later in the same group): every modified view after the routes, every `use` and @include edge below.
$code=static fn(string $c,string $e):string=>'PACKAGE_ORDER_EDGE_'.strtoupper(preg_replace('/[^A-Za-z0-9]+/','_',$c.'_AFTER_'.$e));
$later=static fn(string $c,string $e):bool=>isset($grp[$c],$grp[$e])&&($grp[$c]>$grp[$e]||($grp[$c]===$grp[$e]&&$idx[$c]>$idx[$e]));
// The `use App\...;` edges of every modified or new file outside group A, and the @include edges of the views: the callee is in a lower group or earlier in the same group (the model pair OrderCommission/CommissionPaymentBatch refers to each other by class name only, lazily, no `use`).
foreach($new as $p=>$text){
    if($grp[$p]==='A'&&!str_ends_with($p,'.blade.php'))continue;
    if(str_ends_with($p,'.php')&&!str_ends_with($p,'.blade.php')&&preg_match_all('~^use (App\\\\[A-Za-z0-9_\\\\]+);~m',$text,$u))foreach($u[1] as $fq){$callee='app/'.str_replace('\\','/',substr($fq,4)).'.php';if(isset($grp[$callee])&&!isset($removalOnly[$callee])&&!$later($p,$callee)&&!($p==='routes/web.php'&&str_starts_with($callee,'app/Http/Controllers/')))throw new RuntimeException($code($p,$callee));}
    if(str_ends_with($p,'.blade.php')&&preg_match_all("~@include\\('([a-z0-9._-]+)'~",$text,$u))foreach($u[1] as $view){$callee='resources/views/'.str_replace('.','/',$view).'.blade.php';if(isset($grp[$callee])&&!$later($p,$callee))throw new RuntimeException($code($p,$callee));}
}
// The classes of the new app files and the views the read-only acceptance step compiles; the new directories the install would create (none: every parent exists at BASE).
if(count(DR::proofClasses())>8)throw new RuntimeException('PACKAGE_PROOF_CLASSES_MORE_THAN_EIGHT');foreach(DR::proofClasses() as $c)if(!isset($new['app/'.str_replace('\\','/',substr($c,4)).'.php']))throw new RuntimeException('PACKAGE_PROOF_CLASS_NOT_A_STEP_'.$c);
$wantViews=[];foreach(array_keys($new) as $p)if(str_ends_with($p,'.blade.php'))$wantViews[]=$p;$haveViews=DR::VIEW_CHECKS;sort($wantViews);sort($haveViews);if($haveViews!==$wantViews)throw new RuntimeException('PACKAGE_VIEW_CHECKS_NOT_THE_VIEWS_OF_THE_PAYLOAD');
if(DR::B1158_TREE_FILES!==8630||DR::B1160_HOST_TREE_FILES!==8634||DR::B1160_TREE_FILES!==8641||DR::B1161_HOST_TREE_FILES!==8666||DR::B1161_TREE_FILES!==8666||DR::B1163_HOST_TREE_FILES!==8666||DR::B1163_TREE_FILES!==8666||DR::B1164_HOST_TREE_FILES!==8666||DR::B1164_TREE_FILES!==8667||DR::B1165_HOST_TREE_FILES!==8667||DR::B1165_TREE_FILES!==8672||DR::B1166_HOST_TREE_FILES!==8672||DR::B1166_TREE_FILES!==8686||DR::B1168_HOST_TREE_FILES!==8686||DR::B1168_TREE_FILES!==8692||DR::B1169_HOST_TREE_FILES!==8692||DR::B1169_TREE_FILES!==8694||DR::HOST_TREE_FILES!==8836||B1197Payload::TREE_FILES_AFTER!==DR::installedTreeFiles()||DR::installedTreeFiles()!==8836+B1197Payload::NEW_FILES-B1197Payload::DELETED_FILES||DR::installedTreeFiles()!==8846)throw new RuntimeException('PACKAGE_TREE_FILE_COUNTS');
$dirs=[];foreach(DR::STEPS as [$p,$kind,,$sk])if($kind==='new'){$d=dirname($p);while($d!=='.'&&($sk==='V'?!is_dir($vendorOld.'/'.$d):$git(['cat-file','-e',$mcpBase.':'.CMS.$d],true)===null)){$dirs[$d]=true;$d=dirname($d);}}
$dirList=array_keys($dirs);usort($dirList,static fn($a,$b)=>strlen($a)<=>strlen($b));// New directories are created by the coordinator (mode 0755, group of the parent, removed again on rollback when empty) and listed in the provenance.
// Public storefront overlay bytes must match their additional pins from the approved source.
DR::verifyStorefrontPayload($new);
foreach(array_keys(DR::ORPHANS) as $p)if(DR::storefrontPath($p))throw new RuntimeException('PACKAGE_STOREFRONT_UNPINNED_'.$p);
$storeLayout='resources/views/public-shop/layout.blade.php';$themeForm='resources/views/public-shop/partials/theme-form.blade.php';$css='public/assets/css/ald1n-public-storefront.css';$gallery='public/assets/css/ald1n-public-gallery.css';$catalogView='resources/views/public-shop/catalog.blade.php';$show='resources/views/public-shop/show.blade.php';
foreach([$base,$payloadCommit] as $stateCommit){
    foreach([['css',$css],['gallery',$gallery],['catalog',$catalogView],['catalog',$show]] as [$k,$p])if(!str_contains($blob($stateCommit,$p),MARKERS[$k]))throw new RuntimeException('PACKAGE_MARKER_'.strtoupper($k).'_'.$p);
    if(!str_contains($blob($stateCommit,$storeLayout).$blob($stateCommit,$themeForm),MARKERS['layout']))throw new RuntimeException('PACKAGE_MARKER_LAYOUT');
}
$approvedStorefront=$payloadCommit===DR::STOREFRONT_APPROVED_SOURCE;
$approvedBase=$base===DR::STOREFRONT_APPROVED_BASE||$base===DR::STOREFRONT_APPROVED_SOURCE;$approvedStorefront=$approvedStorefront||$approvedBase;
$oldCssVersion=DR::sourceCssVersion($blob($base,$storeLayout),DR::CSS_PATH,$approvedBase);
$cssVersion=DR::sourceCssVersion($blob($payloadCommit,$storeLayout),DR::CSS_PATH,$approvedStorefront);
if($oldCssVersion!=='filemtime'||$cssVersion!==$oldCssVersion)throw new RuntimeException('PACKAGE_STOREFRONT_CSS_VERSION_NOT_THE_B1165_MTIME_LINK_'.$oldCssVersion);
$oldGalleryVersion=DR::sourceCssVersion($blob($base,$catalogView),DR::GALLERY_CSS_PATH,$approvedBase);
$galleryVersion=DR::sourceCssVersion($blob($payloadCommit,$catalogView),DR::GALLERY_CSS_PATH,$approvedStorefront);
if($oldGalleryVersion!==DR::sourceCssVersion($blob($base,$show),DR::GALLERY_CSS_PATH,$approvedBase)
    ||$galleryVersion!==DR::sourceCssVersion($blob($payloadCommit,$show),DR::GALLERY_CSS_PATH,$approvedStorefront)
    ||($galleryVersion!=='filemtime'&&$galleryVersion!==$oldGalleryVersion))throw new RuntimeException('PACKAGE_GALLERY_VERSION_DIFFERS');
// The source markers the CLI helper reads from the live files: in every payload file, absent from the pre-state bytes of a modified file (a new file has none).
foreach(DR::SOURCE_MARKERS as $k=>[$p,$needle])if(!isset($new[$p])||!str_contains($new[$p],$needle)||(is_string($old[$p]??null)&&str_contains($old[$p],$needle)))throw new RuntimeException('PACKAGE_SOURCE_MARKER_'.strtoupper($k));
if(count(DR::SOURCE_MARKERS)>40)throw new RuntimeException('PACKAGE_MORE_THAN_40_SOURCE_MARKERS');
// The B1156 markers the helper asserts in BOTH states (generated: only those still in the new tree): present in the bytes at BASE and in the final bytes.
foreach(DR::PRIOR_MARKERS as $k=>[$p,$needle]){$final=isset($new[$p])?$new[$p]:$blob($payloadCommit,$p);if(!str_contains($blob($mcpBase,$p),$needle)||!str_contains($final,$needle))throw new RuntimeException('PACKAGE_B1156_SOURCE_MARKER_'.strtoupper($k));}
if(count(DR::PRIOR_MARKERS)<1||count(DR::PRIOR_MARKERS)>40)throw new RuntimeException('PACKAGE_PRIOR_MARKER_COUNT');
$files=[];foreach($pins as $name=>[,$digest])$files[$name]=$digest;foreach($bytes as $name=>$data)$files[$name]=hash('sha256',$data);ksort($files,SORT_STRING);
$common=['schemaVersion'=>1,'batch'=>'B1197','baseCommit'=>$mcpBase,'b1173Commit'=>$b1173Commit,'sourceCommit'=>$payloadCommit,'b1167Commit'=>$b1167Commit,'b1175Commit'=>$b1175Commit,'b1177Commit'=>$b1177Commit,'b1178Commit'=>$b1178Commit,'b1180Commit'=>$b1180Commit,'b1181Commit'=>$b1181Commit,'b1182Commit'=>$b1182Commit,'b1183Commit'=>$b1183Commit,'b1184Commit'=>$b1184Commit,'b1185Commit'=>$b1185Commit,'b1186Commit'=>$b1186Commit,'b1187Commit'=>$b1187Commit,'b1188Commit'=>$b1188Commit,'b1189Commit'=>$b1189Commit,'b1190Commit'=>$b1190Commit,'b1169Commit'=>$base,'b1169BaseCommit'=>$b1169Base,'b1168Commit'=>$b1169Base,'b1168BaseCommit'=>$b1168Base,'b1166Commit'=>$b1168Base,'b1166BaseCommit'=>$b1166Base,'b1165Commit'=>$b1166Base,'b1165BaseCommit'=>$b1165Base,'b1164Commit'=>$b1165Base,'b1164BaseCommit'=>$b1164Base,'b1163Commit'=>$b1164Base,'b1163BaseCommit'=>$b1163Base,'b1161Commit'=>$b1163Base,'b1161BaseCommit'=>$b1161Base,'b1160Commit'=>$b1161Base,'b1160BaseCommit'=>$b1160Base,'b1158Commit'=>$b1160Base,'b1158BaseCommit'=>$b1158Base,'b1157Commit'=>$b1158Base,'b1157BaseCommit'=>$b1157Base,'b1156Commit'=>$b1156Commit,'b1156BaseCommit'=>$b1156Base,'b1155Commit'=>$b1155Commit,'b1155BaseCommit'=>$b1155Base,'b1154Commit'=>$b1154Commit,'b1154BaseCommit'=>$b1154Base,'b1153Commit'=>$b1153Commit,'b1153BaseCommit'=>$b1153Base,'b1152BaseCommit'=>$b1152Base,'b1152UrlCommit'=>$b1152Url,'b1152PdfCommit'=>$b1152Pdf,'b1152MainCommit'=>$b1152Main,'b1151EmailCommit'=>$b1151Email,'b1151ThrottleCommit'=>$b1151Throttle,'b1150Commit'=>$b1150Source,'storefrontCommit'=>$store,'storefrontBaseCommit'=>$storeBase,'storefrontMainCommit'=>$storeMain,'glassCommit'=>$glass,'catalogCommit'=>$catalog,'legalCommit'=>$legal,'b1146BaseCommit'=>$b1146Base,'installedSourceCommit'=>INSTALLED,'helperSource'=>$helper];
$bytes['b1197-package.json']=json_encode($common+['overlay'=>$overlay,'b1146Overlay'=>$b1146Overlay,'b1147Overlay'=>$b1147Overlay,'b1148Overlay'=>$b1148Overlay,'b1149Overlay'=>$b1149Overlay,'b1150Overlay'=>$b1150Overlay,'b1151Overlay'=>$b1151Overlay,'b1152Overlay'=>$b1152Overlay,'b1153Overlay'=>$b1153Overlay,'b1154Overlay'=>$b1154Overlay,'b1155Overlay'=>$b1155Overlay,'b1156Overlay'=>$b1156Overlay,'b1157Overlay'=>$b1157Overlay,'b1158Overlay'=>$b1158Overlay,'b1160Overlay'=>$b1160Overlay,'b1161Overlay'=>$b1161Overlay,'b1163Overlay'=>$b1163Overlay,'b1164Overlay'=>$b1164Overlay,'b1165Overlay'=>$b1165Overlay,'b1166Overlay'=>$b1166Overlay,'b1168Overlay'=>$b1168Overlay,'b1169Overlay'=>$b1169Overlay,'markers'=>MARKERS,'cssVersion'=>$cssVersion,'oldCssVersion'=>$oldCssVersion,'galleryVersion'=>$galleryVersion,'oldGalleryVersion'=>$oldGalleryVersion,'files'=>$files],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
$check2=json_decode($bytes['b1197-package.json'],true,64,JSON_THROW_ON_ERROR);DR::plan($check2,'/home/icaffeco/ald1n-project/incoming');DR::b1146Plan($check2);DR::b1147Plan($check2);DR::b1148Plan($check2);DR::b1149Plan($check2);DR::b1150Plan($check2);DR::b1151Plan($check2);DR::b1152Plan($check2);DR::b1153Plan($check2);DR::b1154Plan($check2);DR::b1155Plan($check2);DR::b1156Plan($check2);DR::b1157Plan($check2);DR::b1158Plan($check2);DR::b1160Plan($check2);DR::b1161Plan($check2);DR::b1163Plan($check2);DR::b1164Plan($check2);DR::b1165Plan($check2);DR::b1166Plan($check2);DR::b1168Plan($check2);DR::b1169Plan($check2);DR::markers($check2);
$bytes['b1197-provenance.json']=json_encode($common+['author'=>'Ald1n <https://ald1n.com>','workflowRun'=>getenv('GITHUB_RUN_ID')?:null,'workflowRepository'=>getenv('GITHUB_REPOSITORY')?:null,
    'sourceNote'=>'Merged into main after the B1196 payload source '.$mcpBase.': PR 534 (cover assets: processor badges per CPU generation, TikTok logo, Imagick fix, one deleted badge), PR 536 (in-stock catalog with a separate sold-out tab, threshold 0) and PR 538 (dependency update). Application files from git, composer.lock and the pinned vendor files of vendor-ship.tsv written as bytes (composer never runs on the host). No migration, no new route, no bootstrap file, .env untouched. Tests are not shipped.',
    'hostBaselinePins'=>DR::HOST_ADOPTED+DR::HOST_ADOPTED_NEW,'b1167Deleted'=>DR::B1167_DELETED,'manifestTxtUnchanged'=>['file'=>DR::MANIFEST_TXT,'sha256'=>DR::MANIFEST_TXT_SHA256],'removedCommandAbsent'=>DR::REMOVED_COMMAND,
    'vendorShip'=>['tsv'=>'tools/storefront/b1197/vendor-ship.tsv','tsvSHA256'=>DR::VENDOR_SHIP_SHA256,'packages'=>DR::VENDOR_PACKAGES,'metadata'=>DR::VENDOR_META,'files'=>DR::VENDOR_SHIP_FILES,'newFiles'=>DR::VENDOR_SHIP_NEW,'composerLock'=>DR::VENDOR_SHIP_LOCK],
    'predecessor'=>['reportPattern'=>'docs/operations/1170-B1196-INSTALLER-*.md','reportSHA256Pinned'=>null,'boundAtRunTime'=>'exactly one report 1170 with the terminal PASS facts, the one state id it names, the live pointer id and the state file at INSTALLED_PASS','required'=>['B1196_FINAL'=>DR::B1196_PASS,'EXIT'=>'0','B1196_PHASE'=>'INSTALLED_PASS','b1196State'=>'INSTALLED_PASS'],'ignored'=>'any other report, including the B1196 HOLD report 1169'],'b1162Sibling'=>['acceptedPhases'=>DR::B1162_ACCEPTED_PHASES,'reports'=>'optional 1129 and 1130, each a terminal HOLD'],
    'runtimeManifestSHA256'=>DR::MANIFEST_SHA,'treeFilesBefore'=>DR::HOST_TREE_FILES,'hostState'=>DR::HOST_STATE,'b1160HostState'=>DR60::HOST_STATE,'b1161HostState'=>DR61::HOST_STATE,'treeFilesAfter'=>DR::installedTreeFiles(),'configAfterB1145SHA256'=>DR::CONFIG_SHA,'pinnedAppUrl'=>DR::EXPECTED_APP_URL,'excludedFromTheSourceDiff'=>$excluded,'retainedOrphans'=>B1197Payload::ORPHANS_ALL,'directoriesTheInstallCreates'=>$dirList,'orderHazards'=>$hazards,'installOrder'=>array_map(static fn($s)=>$s[2].' '.$s[1].' '.$s[0].' '.$s[3],DR::STEPS),'preStateSource'=>array_map(static fn($o)=>$o['path'].' '.$o['liveBefore'],$overlay),'pinnedNotRedelivered'=>array_map(fn($p)=>$p[1],$pins),
    'migrations'=>['files'=>DR::NEW_MIGRATIONS,'command'=>'NONE_NO_MIGRATION_IN_THIS_PAYLOAD','ranBefore'=>DR::RAN,'ranAfter'=>DR::RAN_AFTER,'neverDone'=>['migrate','migrate:fresh','migrate:refresh','migrate:rollback','migrate:reset','down()','dropping a table']],
    'rollbackPolicy'=>['errorDuringInstallOrAcceptance'=>'FULL_REVERSE_ORDER_FILE_ROLLBACK_OLD_FILES_RESTORED_NEW_FILES_REMOVED','database'=>'NOT_TOUCHED'],
    'newRoutes'=>DR::NEW_WEB_ROUTES,'newApiRoutes'=>DR::NEW_API_ROUTES,'routeCountBefore'=>DR::ROUTES_BEFORE,'routeCountAfter'=>DR::ROUTES_AFTER,'routeCount'=>DR::ROUTES_BEFORE,
    'neverDone'=>['storefrontDbSwitchWrite','merchantApprovalWrite','smtpSettingsReadOrWrite','testMail','passwordResetRequest','composer','routeCacheBuild','envEdit','configChange','opcacheGlobalReset','viewCache','login','passwordEndpointCall','productOrCartWrite','themePost','registrationPost','pdfGeneration','forgedHostRequest','retainedDirectoryModeChange','authenticatedAdminRequest','deletionOfAnythingButThePinnedBadge','manifestSha256TxtWrite','imageRenderOnTheHost','storageDirectoryCreatedByTheTool','changelogWrite','bareMigrateOrAnyMigrationOtherThanTheOneFile','downMigration','databaseDrop','envEdit'],'operatorCommand'=>'bash /home/icaffeco/ald1n-project/incoming/b1197-installer.sh','rollbackCommand'=>'bash /home/icaffeco/ald1n-project/incoming/b1197-installer.sh --rollback'],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR)."\n";
ksort($bytes,SORT_STRING);$checksums='';foreach($bytes as $name=>$data)$checksums.=hash('sha256',$data).'  '.$name."\n";
$wrapper=file_get_contents($tools.'/operator-wrapper.sh');if(!is_string($wrapper)||str_contains($wrapper,"\r")||substr_count($wrapper,"\nSELF_SHA=__SELF_SHA__\n")!==1||substr_count($wrapper,"\nCHECKSUMS_SHA=__CHECKSUMS_SHA__\n")!==1)throw new RuntimeException('WRAPPER_TEMPLATE');
$wrapper=str_replace("\nCHECKSUMS_SHA=__CHECKSUMS_SHA__\n","\nCHECKSUMS_SHA=".hash('sha256',$checksums)."\n",$wrapper);$wrapper=str_replace("\nSELF_SHA=__SELF_SHA__\n","\nSELF_SHA=".hash('sha256',$wrapper)."\n",$wrapper);
$bytes['b1197-package.sha256']=$checksums;$bytes['b1197-installer.sh']=$wrapper;ksort($bytes,SORT_STRING);
file_put_contents($out.'/b1197-digests.tsv',$digests);
$zipPath=$out.'/b1197-operator.zip';if(file_exists($zipPath))unlink($zipPath);$zip=new ZipArchive();if($zip->open($zipPath,ZipArchive::CREATE|ZipArchive::EXCL)!==true)throw new RuntimeException('ZIP_CREATE');
foreach($bytes as $name=>$data){$member='incoming/'.$name;$zip->addFromString($member,$data);$zip->setExternalAttributesName($member,ZipArchive::OPSYS_UNIX,(str_ends_with($name,'.sh')?0100755:0100644)<<16);$zip->setMtimeName($member,1763683200);}
if(!$zip->close())throw new RuntimeException('ZIP_CLOSE');
$zipSHA=hash_file('sha256',$zipPath);file_put_contents($zipPath.'.sha256',$zipSHA.'  b1197-operator.zip'."\n");
echo json_encode(['zip'=>basename($zipPath),'zipSHA256'=>$zipSHA,'zipBytes'=>filesize($zipPath),'members'=>array_map(fn($n)=>'incoming/'.$n,array_keys($bytes)),'checksumsSHA256'=>hash('sha256',$checksums),'wrapperSHA256'=>hash('sha256',$wrapper),'cssVersion'=>$cssVersion,'galleryVersion'=>$galleryVersion,'treeFilesAfter'=>DR::installedTreeFiles(),'orderHazards'=>$hazards,'excluded'=>$excluded,'deletes'=>array_keys(DR::DELETE_PINS),'retainedOrphans'=>count(B1197Payload::ORPHANS_ALL),'directoriesTheInstallCreates'=>$dirList,'overlay'=>$overlay,'files'=>$files],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
