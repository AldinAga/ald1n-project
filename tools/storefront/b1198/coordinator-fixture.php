<?php
declare(strict_types=1);
/**
 * The real B1198 coordinator (126 steps: PR 534, PR 536 and PR 538; groups A, B, C and F, no guard)
 * after the B1145 unclamp, real MariaDB 10.11.19 and real Laravel served by `php -S` with OPcache. The production history is replayed for real: the REAL B1146 to B1169 coordinators install their overlays one after the other
 * (the 8694-file tree of the B1169 overlay), the shop is ON; then the host state after B1197 is put on by hand (Report1171: the five owner-approved deletes of B1167b, the ad feed of PR 374 merged by hand, the files of the B1172 to B1197 layers
 * written as git blobs of their source commits, never a whole later tree, the real audit_logs.channel migration run, and the vendor files of B1178, B1194 and B1197 from the CI vendor builds; 8846 files, 623 routes, 81 migrations) and B1198 runs with the real payload from the built ZIP.
 * Explicit doubles: plain loopback HTTP instead of HTTPS, realpath_cache_ttl=10, a fixed app-local clock outside the backup window, the shop switch written directly into the fixture database, CI-only POSTs of /login, /logout and /tema with throwaway users,
 * CI-only requests with a FORGED Host header, the Cloudflare edge played by B1198FixtureWeb, the state id of the hand-built report 1152 (the production report names the real one; no digest of it is pinned), the route count measured on the fixture app, and
 * apps/cms/current/MANIFEST-SHA256.txt (a host file outside the runtime manifest: the fixture writes the pinned bytes of git commit 8a776f8b, which needs a clone with full history).
 * The HOST STATE is built here, not by the real B1167 to B1197 coordinators (the host bytes of the hand merged files are not in git): the five B1167 files and the two folders are deleted as B1167b did, and every file of the application layers
 * is the git blob of its source commit (the digests ARE the layer post digests, so no double is needed); config/services.php and AdFeedController.php are the real git blobs (their host digests are the production pins). Report1171 and the B1197 state are written by hand.
 * B1198 ships PR 540 and 541: groups A (new files), B (cover slide services and config/ig_slides.php), C (the image controller and the admin stylesheet), E (routes/web.php) and F (the layout). The tree goes 8846 -> 8855, the routes 623 -> 624,
 * no migration, no delete, no vendor byte, no .env write, no database write, no backup. The MCP write (MCP_WRITE_ENABLED) and ad sync (AD_SYNC_ENABLED) switches are never set by this tool.
 * A rollback restores every replaced file byte for byte and removes the new files and their two new folders.
 * The install passes while the product that owns the lowest image id is archived and soft deleted: the signed media check picks an image of a served product only.
 * Cases: the chain gate on Report1171, route cache, config cache, APP_URL, the backup windows, package mutations, the host baseline, the install, the rerun, the owner rollback, SIGKILL at six points, failures after five points and the log gate.
 * Usage: php coordinator-fixture.php <b1198 tools> <b1167> <b1169> <b1168> <b1166> <b1165> <b1164> <b1163> <b1161> <b1160> <b1158> <b1157> <b1156> <b1155> <b1154> <b1153> <b1152> <b1151> <b1150> <b1149> <b1148> <b1147> <b1146> <b1145> <b1144> <b1134> <runtime stage> <payload dir> <runtime-directories.json> <b1146 zip> ... <b1158 zip> <b1160 zip> <b1161 zip> <b1163 zip> <b1164 zip> <b1165 zip> <b1166 zip> <b1168 zip> <b1169 zip> <b1198 zip> <work dir>
 * @author Ald1n <https://ald1n.com>
 */
[$self,$tools,$b1167,$b1169,$b1168,$b1166,$b1165,$b1164,$b1163,$b1161,$b1160,$b1158,$b1157,$b1156,$b1155,$b1154,$b1153,$b1152,$b1151,$b1150,$b1149,$b1148,$b1147,$b1146,$b1145,$b1144,$b1134,$stage,$payloadDir,$directoryDoc,$zip1146,$zip1147,$zip1148,$zip1149,$zip1150,$zip1151,$zip1152,$zip1153,$zip1154,$zip1155,$zip1156,$zip1157,$zip1158,$zip1160,$zip1161,$zip1163,$zip1164,$zip1165,$zip1166,$zip1168,$zip1169,$zip1167,$zipPath]=$argv;
require $b1134.'/ReleasePrimitives.php';require $b1134.'/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $b1144.'/'.$c.'.php';require $b1145.'/EnvFlags.php';require $b1145.'/MigrateUnclampCoordinator.php';require $b1146.'/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator','FixtureWeb'] as $c)require $b1147.'/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $b1148.'/'.$c.'.php';require $b1149.'/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $b1150.'/'.$c.'.php';require $b1151.'/LegalAccountInstallCoordinator.php';require $b1152.'/OriginPinInstallCoordinator.php';
require $b1153.'/LoadProbe.php';require $b1153.'/LogoCatalogInstallCoordinator.php';require $b1154.'/AdminShellInstallCoordinator.php';require $b1155.'/DashboardReportsInstallCoordinator.php';require $b1156.'/CommissionsInstallCoordinator.php';require $b1157.'/Payload.php';require $b1157.'/B1157InstallCoordinator.php';require $b1158.'/Payload.php';require $b1158.'/B1158InstallCoordinator.php';require $b1160.'/Payload.php';require $b1160.'/B1160InstallCoordinator.php';require $b1161.'/Payload.php';require $b1161.'/B1161InstallCoordinator.php';require $b1163.'/Payload.php';require $b1163.'/B1163InstallCoordinator.php';require $b1164.'/Payload.php';require $b1164.'/B1164InstallCoordinator.php';require $b1165.'/Payload.php';require $b1165.'/B1165InstallCoordinator.php';require $b1166.'/Payload.php';require $b1166.'/B1166InstallCoordinator.php';require $b1168.'/Payload.php';require $b1168.'/B1168InstallCoordinator.php';require $b1169.'/Payload.php';require $b1169.'/B1169InstallCoordinator.php';require $tools.'/Payload.php';foreach(['OverlayProbe','B1198InstallCoordinator','FixtureWeb'] as $c)require $tools.'/'.$c.'.php';
const DB='ald1n_b1198_ci';const DB_PASSWORD='isolated-ci-only';const PORT=8157;
function check(bool $ok,string $name):void{if(!$ok)throw new RuntimeException('B1198_FIXTURE_'.$name);}
// The edge-script classifier: only Cloudflare's own two shapes are edge scripts; look-alikes are origin (app) scripts.
foreach(['<script data-src="/cdn-cgi/scripts/a.js" src="//evil.example/x.js"></script>'=>'DATA_SRC_LOOKALIKE','<script src="/cdn-cgi/../evil.js"></script>'=>'DOT_DOT_PATH','<script src="/cdn-cgi/scripts/../../evil.js"></script>'=>'DOT_DOT_UNDER_SCRIPTS','<script src="/cdn-cgi/other/a.js"></script>'=>'OTHER_CDN_CGI_DIRECTORY',
    '<script src="/cdn-cgi/scripts/a.js" src="/evil.js"></script>'=>'TWO_SRC','<script data-src="x">window.__CF$cv$params=1;evil()</script>'=>null,'<script src="/x.js">window.__CF$cv$params=1</script>'=>'SRC_WITH_JSD_BODY','<script src=/cdn-cgi/scripts/a.js></script>'=>'UNQUOTED_SRC'] as $html=>$name)
    if($name!==null)check(MediaWeb::scriptCount($html)===1&&MediaWeb::edgeScriptCount($html)===0,'CLASSIFIER_'.$name.'_IS_AN_APP_SCRIPT');
check(MediaWeb::edgeScriptCount('<script data-cfasync="false" src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script><script nonce="x">a="window.__CF$cv$params={}";</script><script src="/cdn-cgi/challenge-platform/scripts/jsd/main.js"></script>')===3,'CLASSIFIER_REAL_EDGE_SHAPES');
function sh(array $args,?string $cwd=null):string{$p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$cwd);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);$rc=proc_close($p);if($rc!==0)throw new RuntimeException('B1198_FIXTURE_COMMAND_'.basename($args[0]).'_RC'.$rc.':'.substr($err.$out,-900));return trim((string)$out);}
function lastLine(string $output,string $key):mixed{return preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m)?json_decode(end($m[1]),true,64,JSON_THROW_ON_ERROR):null;}
function lastRaw(string $output,string $key):?string{return preg_match_all('/^'.preg_quote($key,'/').'=(.*)$/m',$output,$m)?end($m[1]):null;}
function allLines(string $output,string $key):array{preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m);return array_map(static fn($x)=>json_decode($x,true,64,JSON_THROW_ON_ERROR),$m[1]);}
function rmTree(string $path):void{if(is_link($path)||is_file($path)){unlink($path);return;}if(!is_dir($path))return;foreach(scandir($path) as $n)if($n!=='.'&&$n!=='..')rmTree($path.'/'.$n);rmdir($path);}
function child(array $argv):array{$p=proc_open($argv,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];}

$pdo=static fn():PDO=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
check(preg_match('/^10\.11\.19-MariaDB/',(string)$pdo()->query('SELECT VERSION()')->fetchColumn())===1,'MARIADB_10_11_19');
$manifest=json_decode((string)file_get_contents($payloadDir.'/runtime-manifest.json'),true,512,JSON_THROW_ON_ERROR);$directories=json_decode((string)file_get_contents($directoryDoc),true,512,JSON_THROW_ON_ERROR)['directories'];check(count($manifest['files'])===8531,'MANIFEST_8531');

// Production topology: active tree from the pinned runtime; .env and storage are symlinks into the retained tree.
$base=getenv('RUNNER_TEMP').'/b1198';mkdir($base);$base=realpath($base);
// On a fixture failure: the web server's own messages (fatals, time limits; access lines dropped) and the request it was serving last.
register_shutdown_function(static function()use($base):void{if((error_get_last()['type']??0)!==E_ERROR)return;$lines=explode("\n",(string)@file_get_contents($base.'/server.log'));
    $msg=array_values(array_filter($lines,static fn($l)=>$l!==''&&preg_match('/ (Accepted|Closing)$|\] URI: |\]: (GET|HEAD|POST) /',$l)!==1));
    echo 'SERVER_LOG_MESSAGES='.json_encode(array_slice($msg,-60),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)."\nSERVER_LOG_LAST_LINES=".json_encode(array_slice($lines,-25),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)."\n";
    $ld=$GLOBALS['logDir']??null;if(is_string($ld))echo 'LARAVEL_LOG_TAIL='.json_encode(substr(implode('',array_map(static fn($f)=>(string)file_get_contents($f),glob($ld.'/laravel*.log')?:[])),-4000),JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)."\n";});$home=$base.'/home';$root=$home.'/ald1n-project';foreach([$root.'/incoming',$root.'/apps/cms',$root.'/docs/operations',$home.'/cms-backups'] as $d)mkdir($d,0755,true);
$runtime=$home.'/.ald1n-b1134-retained/'.str_repeat('d',32);mkdir($runtime,0755,true);$retained=$runtime.'/retained';$active=$root.'/apps/cms/current';$candidate=$runtime.'/candidate';$old=$runtime.'/old';
InstallFileOps::candidate($stage,$candidate,$manifest,$directories);if(!is_dir($candidate.'/bootstrap/cache'))mkdir($candidate.'/bootstrap/cache',0755,true);
foreach(['storage/app/public','storage/logs','storage/framework/sessions','storage/framework/cache/data','storage/framework/views'] as $p)mkdir($old.'/'.$p,0755,true);
file_put_contents($base."/dump-wrapper.sh","#!/bin/sh\nif command -v mariadb-dump >/dev/null 2>&1; then exec mariadb-dump \"\$@\"; fi\nexec mysqldump --column-statistics=0 \"\$@\"\n");chmod($base."/dump-wrapper.sh",0755);
$envBytes=implode("\n",['APP_NAME=Ald1n','APP_ENV=production','APP_DEBUG=false','APP_KEY=base64:'.base64_encode(random_bytes(32)),'APP_URL=https://cms.ald1n.com','APP_TIMEZONE=Europe/Belgrade','APP_MAINTENANCE_DRIVER=file','DB_CONNECTION=mysql','DB_HOST=127.0.0.1','DB_PORT=3306','DB_DATABASE='.DB,'DB_USERNAME=root','DB_PASSWORD='.DB_PASSWORD,
    'SESSION_DRIVER=file','SESSION_SECURE_COOKIE=false','CACHE_STORE=file','QUEUE_CONNECTION=sync','MAIL_MAILER=array','LOG_CHANNEL=daily','LOG_LEVEL=debug','TURNSTILE_ENABLED=false','PULSE_ENABLED=false','TELESCOPE_ENABLED=false','MOBILE_PUSH_ENABLED=false','OPERATIONAL_EMAIL_NOTIFICATIONS=false',
    'LEGACY_DB_DATABASE=disabled','LEGACY_DB_USERNAME=disabled_qa_legacy','BACKUP_PATH='.$home.'/cms-backups','BACKUP_MYSQLDUMP_BINARY='.$base.'/dump-wrapper.sh','PUBLIC_STOREFRONT_ENABLED=true','PUBLIC_CHECKOUT_ENABLED=true','']);
file_put_contents($old.'/.env',$envBytes);chmod($old.'/.env',0640);
if(!is_dir($old.'/public'))mkdir($old.'/public',0755,true);check(copy($candidate.'/public/.htaccess',$old.'/public/.htaccess')&&chmod($old.'/public/.htaccess',0644),'OLD_TREE_HTACCESS');
ReleasePrimitives::preservePrivate($old,$candidate,$retained);rename($old,$retained);rename($candidate,$active);
check(is_link($active.'/.env')&&is_link($active.'/storage/logs'),'TOPOLOGY_SYMLINKS');check(hash_file('sha256',$active.'/config/public_storefront.php')===AdminShellInstallCoordinator::CONFIG_SHA,'CONFIG_IS_STAGED_ORIGINAL_AFTER_B1145');
$stageDir=$home.'/.ald1n-stage/b1131-ef3f927.6hh7mU';mkdir($stageDir.'/verification',0755,true);copy($payloadDir.'/runtime-manifest.json',$stageDir.'/verification/runtime-manifest.json');
$htaccess=hash_file('sha256',$active.'/public/.htaccess');
check($htaccess===hash_file('sha256',dirname($tools,3).'/apps/cms/current/public/.htaccess')&&str_contains(strtolower((string)(CatalogFixtureWeb::htaccessHeaders($active.'/public/.htaccess')['x-robots-tag']??'')),'noindex'),'ACTIVE_HTACCESS_IS_THE_REAL_ONE_WITH_X_ROBOTS_TAG_NOINDEX');
check(!isset(CatalogFixtureWeb::htaccessHeaders($active.'/public/.htaccess')['content-security-policy']),'HTACCESS_DOES_NOT_OVERRIDE_THE_APP_CSP');
// The real .htaccess forces no Content-Type (the web double must not clobber the text/css of a served stylesheet): its Header lines are exactly the three below.
check(array_keys(CatalogFixtureWeb::htaccessHeaders($active.'/public/.htaccess'))===['x-robots-tag','x-content-type-options','referrer-policy'],'HTACCESS_HEADER_LINES_ARE_ROBOTS_NOSNIFF_REFERRER_AND_NO_CONTENT_TYPE');

// The B1145 terminal state and a Report1108-shaped terminal report (the predecessor of B1146).
$b1145Base=$home.'/.ald1n-b1145-state';mkdir($b1145Base,0700);$b1145Id=bin2hex(random_bytes(16));mkdir($b1145Base.'/'.$b1145Id,0700);
file_put_contents($b1145Base.'/'.$b1145Id.'/state.json',json_encode(['schemaVersion'=>1,'kind'=>'B1145','id'=>$b1145Id,'private'=>$b1145Base.'/'.$b1145Id,'phase'=>'CLOSED_UNCLAMPED','b1144'=>['retained'=>$retained,'htaccessSHA256'=>$htaccess]],JSON_UNESCAPED_SLASHES));
file_put_contents($b1145Base.'/current.json',json_encode(['schemaVersion'=>1,'kind'=>'B1145','private'=>$b1145Base.'/'.$b1145Id,'id'=>$b1145Id],JSON_UNESCAPED_SLASHES));
file_put_contents($root.'/docs/operations/1108-B1145-CONTROLLED-MIGRATE-UNCLAMP-20261108-150000.md',implode("\n",['B1145 fixture report','B1145_PHASE="CLOSED_UNCLAMPED"','B1145_FINAL=PASS_MIGRATED_UNCLAMPED_STOREFRONT_CLOSED','EXIT=0','']));
sh(['git','init','--quiet','-b','main'],$root);sh(['git','-c','user.name=Fixture','-c','user.email=fixture@example.invalid','commit','--allow-empty','-m','fixture','--quiet'],$root);

// All ten operator packages exactly as the owner unzips them (B1146 to B1154 first, then this one), plus the pinned helpers already on the host under their host names.
foreach([$zip1146,$zip1147,$zip1148,$zip1149,$zip1150,$zip1151,$zip1152,$zip1153,$zip1154,$zip1155,$zip1156,$zip1157,$zip1158,$zip1160,$zip1161,$zip1163,$zip1164,$zip1165,$zip1166,$zip1168,$zip1169,$zipPath] as $z)sh(['unzip','-q','-n',$z,'-d',$root]);$incoming=$root.'/incoming';
foreach(['b1134/InstallFileOps.php'=>'b1134-files.php','b1144/LeanGates.php'=>'b1144-gates.php','b1144/FreshnessProbe.php'=>'b1144-probe.php','b1144/LeanWeb.php'=>'b1144-web.php','b1145/EnvFlags.php'=>'b1145-env.php','b1145/AppState.php'=>'b1145-app-state.php','b1145/MigrateUnclampCoordinator.php'=>'b1145-coordinator.php'] as $from=>$to)copy(dirname($tools).'/'.$from,$incoming.'/'.$to);
$package=json_decode((string)file_get_contents($incoming.'/b1198-package.json'),true,64,JSON_THROW_ON_ERROR);foreach($package['files'] as $n=>$d)check(hash_file('sha256',$incoming.'/'.$n)===$d,'PACKAGE_FILE_'.$n);$plan=B1198InstallCoordinator::plan($package,$incoming);check(count($plan)===count(B1198InstallCoordinator::STEPS),'PLAN_MATCHES_STEPS');
// B1198 ships 17 steps (9 new and 8 replaced application files). No bootstrap, vendor, composer or migration file, no delete; one web route is added.
check(is_dir($b1167)&&is_file($zip1167),'THE_B1167_TOOLS_AND_ZIP_ARE_ARGUMENTS_OF_THE_WORKFLOW');
check(count($plan)===B1198Payload::FILES&&B1198Payload::FILES===17&&B1198Payload::NEW_FILES===9&&B1198Payload::MODIFIED_FILES===8&&B1198Payload::DELETED_FILES===0&&count(glob($incoming.'/b1198-payload-*.bin')?:[])===B1198Payload::FILES
    &&array_column($plan,'path')===array_map(static fn($s)=>$s[0],B1198InstallCoordinator::STEPS)&&array_column($plan,'kind')===array_map(static fn($s)=>$s[1],B1198InstallCoordinator::STEPS)&&array_column($plan,'group')===array_map(static fn($s)=>$s[2],B1198InstallCoordinator::STEPS),'THE_PLAN_IS_THE_GENERATED_STEPS_AND_THE_PACKAGE_HAS_ONE_PAYLOAD_MEMBER_PER_STEP');
check(array_column($package['overlay'],'source')===array_map(static fn($s)=>B1198InstallCoordinator::sourceCommit($s[3]),B1198InstallCoordinator::STEPS)&&$package['baseCommit']===B1198InstallCoordinator::BASE_COMMIT&&$package['sourceCommit']===B1198InstallCoordinator::SOURCE_COMMIT,'PLAN_ORDER_AND_SOURCES_ARE_THE_CODED_ONES');
check(array_column($plan,'preSHA256')===array_map(static fn($s)=>B1198InstallCoordinator::DIGESTS[$s[0]][0],B1198InstallCoordinator::STEPS)&&array_column($plan,'payloadSHA256')===array_map(static fn($s)=>B1198InstallCoordinator::DIGESTS[$s[0]][1],B1198InstallCoordinator::STEPS),'PLAN_DIGESTS_ARE_THE_REVIEWED_ONES');
check(B1198InstallCoordinator::HOST_TREE_FILES===B1198Payload::TREE_FILES_BEFORE&&B1198Payload::TREE_FILES_BEFORE===8846&&B1198InstallCoordinator::installedTreeFiles()===B1198Payload::TREE_FILES_AFTER&&B1198Payload::TREE_FILES_AFTER===8855&&B1198InstallCoordinator::B1197_TREE_FILES===8846&&B1198InstallCoordinator::B1196_TREE_FILES===8836&&B1198InstallCoordinator::B1194_TREE_FILES===8831&&B1198InstallCoordinator::B1167_HOST_TREE_FILES===8694&&B1198InstallCoordinator::B1169_TREE_FILES===8694&&B1198InstallCoordinator::B1169_HOST_TREE_FILES===8692&&count(B1198InstallCoordinator::HOST_STATE)===0
    &&B1198InstallCoordinator::ROUTES===623&&B1198InstallCoordinator::ROUTES_AFTER===624&&B1198Payload::ROUTES===623&&B1198Payload::ROUTES_AFTER===624&&B1198InstallCoordinator::NEW_API_ROUTES===0&&B1198InstallCoordinator::NEW_WEB_ROUTES===['admin.products.photo-check'=>'GET']&&B1198InstallCoordinator::RAN===81&&B1198InstallCoordinator::RAN_AFTER===81&&B1198InstallCoordinator::NEW_MIGRATIONS===[]&&B1198InstallCoordinator::NEW_COLUMNS===[]&&B1198InstallCoordinator::NEW_TABLES===[]&&B1198InstallCoordinator::GUARDS===['E'=>'classes','F'=>'assets']
    &&B1198InstallCoordinator::DELETE_PINS===[]&&B1198InstallCoordinator::FOLDERS_REMOVED===[]&&array_keys(B1198InstallCoordinator::SHIP_CONFIG)===['config/ig_slides.php']&&B1198InstallCoordinator::HOST_ADOPTED_REPLACED===['routes/web.php']&&B1198InstallCoordinator::NEW_COMMANDS===['ads:sync','ig:slides','app:shipment-overdue-reminders']&&B1198InstallCoordinator::MANIFEST_TXT==='MANIFEST-SHA256.txt'&&B1198InstallCoordinator::MANIFEST_TXT_SHA256==='115afe66a1363167521cdb5e18f8bae6de58a855d59a5a9d35a4a8d95f0ddd8b','THE_PRODUCTION_CONSTANTS_ARE_17_FILES_8846_TO_8855_623_TO_624_ROUTES_81_RAN_NO_MIGRATION_NO_DELETE_GUARDS_E_F');
// Scope: every step is an application file of the payload source (source M), none is vendor, composer.lock, a test or a doc; the one config file is the pinned config/ig_slides.php; five proof classes and the guard groups E and F.
check(array_filter($plan,static fn($s)=>str_starts_with($s['path'],'vendor/')||$s['path']==='composer.lock'||str_starts_with($s['path'],'tests/')||str_starts_with($s['path'],'docs/')||str_starts_with($s['path'],'phpunit'))===[]&&array_filter($plan,static fn($s)=>B1198InstallCoordinator::STEPS[$s['n']-1][3]!=='M')===[]&&array_values(array_filter(array_column($plan,'path'),static fn($p)=>B1198InstallCoordinator::configComposerEnv($p)))===['config/ig_slides.php']&&B1198InstallCoordinator::migrationFiles()===[]&&count(B1198InstallCoordinator::PROOF_CLASSES)===5,'THE_SCOPE_IS_APPLICATION_FILES_AND_THE_PINNED_IG_CONFIG');
check(array_count_values(array_column($plan,'kind'))===['new'=>9,'modified'=>8]&&array_count_values(array_column($plan,'group'))===['A'=>9,'B'=>4,'C'=>2,'E'=>1,'F'=>1],'THE_PLAN_SHAPE_IS_A9_B4_C2_E1_F1');
$binaryPaths=array_values(array_filter(array_column($plan,'path'),static fn($p)=>preg_match('~\.(ttf|png)$~D',$p)===1));
check($binaryPaths===['resources/ig/brands/acer.png','resources/ig/brands/dell.png','resources/ig/brands/hp.png','resources/ig/brands/lenovo.png','resources/ig/brands/samsung.png','resources/ig/gpu/amd-rx-500.png'],'THE_SIX_PNG_STEPS:'.json_encode($binaryPaths));
foreach(['b1146-probe.php','b1146-app-check.php','b1147-web.php','b1147-app-check.php','b1147-coordinator.php','b1148-web.php','b1148-app-check.php','b1148-coordinator.php','b1149-web.php','b1149-app-check.php','b1149-coordinator.php','b1150-web.php','b1150-app-check.php','b1150-coordinator.php','b1151-app-check.php','b1151-coordinator.php','b1152-app-check.php','b1152-coordinator.php','b1152-load-probe.php','b1153-app-check.php','b1153-coordinator.php','b1153-load-probe.php','b1154-app-check.php','b1154-coordinator.php','b1155-app-check.php','b1155-coordinator.php','b1156-app-check.php','b1156-coordinator.php','b1157-app-check.php','b1157-payload.php','b1157-coordinator.php','b1158-app-check.php','b1158-payload.php','b1158-coordinator.php','b1160-app-check.php','b1160-payload.php','b1160-coordinator.php','b1161-app-check.php','b1161-payload.php','b1161-coordinator.php','b1163-app-check.php','b1163-payload.php','b1163-coordinator.php','b1164-app-check.php','b1164-payload.php','b1164-coordinator.php','b1165-app-check.php','b1165-payload.php','b1165-coordinator.php','b1166-app-check.php','b1166-payload.php','b1166-coordinator.php','b1168-app-check.php','b1168-payload.php','b1168-coordinator.php','b1169-app-check.php','b1169-payload.php','b1169-coordinator.php'] as $n)check(isset($package['files'][$n]),'PINS_'.$n);
check($package['files']['b1165-coordinator.php']===hash_file('sha256',$b1165.'/B1165InstallCoordinator.php')&&$package['files']['b1165-app-check.php']===hash_file('sha256',$b1165.'/AppCheck.php')&&$package['files']['b1165-payload.php']===hash_file('sha256',$b1165.'/Payload.php'),'THE_B1165_PINS_ARE_THE_TOOLS');
check($package['files']['b1168-coordinator.php']===hash_file('sha256',$b1168.'/B1168InstallCoordinator.php')&&$package['files']['b1168-app-check.php']===hash_file('sha256',$b1168.'/AppCheck.php')&&$package['files']['b1168-payload.php']===hash_file('sha256',$b1168.'/Payload.php')&&count(B1198InstallCoordinator::b1168Plan($package))===B1168Payload::FILES&&B1168Payload::FILES===B1198InstallCoordinator::B1168_FILES&&B1198InstallCoordinator::B1168_HOST_TREE_FILES===8686&&B1198InstallCoordinator::B1168_TREE_FILES===8692&&B1198InstallCoordinator::B1169_TREE_FILES===8694,'THE_B1168_PINS_ARE_THE_TOOLS');
check($package['files']['b1166-coordinator.php']===hash_file('sha256',$b1166.'/B1166InstallCoordinator.php')&&$package['files']['b1166-app-check.php']===hash_file('sha256',$b1166.'/AppCheck.php')&&$package['files']['b1166-payload.php']===hash_file('sha256',$b1166.'/Payload.php')&&count(B1198InstallCoordinator::b1166Plan($package))===B1166Payload::FILES&&B1166Payload::FILES===B1198InstallCoordinator::B1166_FILES&&B1198InstallCoordinator::B1166_HOST_TREE_FILES===8672&&B1198InstallCoordinator::B1166_TREE_FILES===8686&&B1198InstallCoordinator::B1169_TREE_FILES===8694&&count(B1166InstallCoordinator::HOST_STATE)===0,'THE_B1166_PINS_ARE_THE_TOOLS');
check($package['files']['b1164-coordinator.php']===hash_file('sha256',$b1164.'/B1164InstallCoordinator.php')&&$package['files']['b1164-app-check.php']===hash_file('sha256',$b1164.'/AppCheck.php')&&$package['files']['b1164-payload.php']===hash_file('sha256',$b1164.'/Payload.php')&&$package['files']['b1163-coordinator.php']===hash_file('sha256',$b1163.'/B1163InstallCoordinator.php')&&$package['files']['b1163-app-check.php']===hash_file('sha256',$b1163.'/AppCheck.php')&&$package['files']['b1163-payload.php']===hash_file('sha256',$b1163.'/Payload.php')&&$package['files']['b1161-coordinator.php']===hash_file('sha256',$b1161.'/B1161InstallCoordinator.php')&&$package['files']['b1161-app-check.php']===hash_file('sha256',$b1161.'/AppCheck.php')&&$package['files']['b1161-payload.php']===hash_file('sha256',$b1161.'/Payload.php')&&$package['files']['b1160-coordinator.php']===hash_file('sha256',$b1160.'/B1160InstallCoordinator.php')&&$package['files']['b1160-app-check.php']===hash_file('sha256',$b1160.'/AppCheck.php')&&$package['files']['b1160-payload.php']===hash_file('sha256',$b1160.'/Payload.php')&&$package['files']['b1158-coordinator.php']===hash_file('sha256',$b1158.'/B1158InstallCoordinator.php')&&$package['files']['b1158-app-check.php']===hash_file('sha256',$b1158.'/AppCheck.php')&&$package['files']['b1158-payload.php']===hash_file('sha256',$b1158.'/Payload.php')&&$package['files']['b1157-coordinator.php']===hash_file('sha256',$b1157.'/B1157InstallCoordinator.php')&&$package['files']['b1157-app-check.php']===hash_file('sha256',$b1157.'/AppCheck.php')&&$package['files']['b1157-payload.php']===hash_file('sha256',$b1157.'/Payload.php')&&$package['files']['b1156-coordinator.php']===hash_file('sha256',$b1156.'/CommissionsInstallCoordinator.php'),'THE_B1164_B1163_B1161_B1160_B1158_B1157_AND_B1156_PINS_ARE_THE_TOOLS');
check($package['files']['b1169-coordinator.php']===hash_file('sha256',$b1169.'/B1169InstallCoordinator.php')&&$package['files']['b1169-app-check.php']===hash_file('sha256',$b1169.'/AppCheck.php')&&$package['files']['b1169-payload.php']===hash_file('sha256',$b1169.'/Payload.php')&&count(B1198InstallCoordinator::b1169Plan($package))===B1169Payload::FILES&&B1169Payload::FILES===B1198InstallCoordinator::B1169_FILES&&B1198InstallCoordinator::B1169_FILES===7&&B1198InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1198InstallCoordinator::B1169_TREE_FILES===8694&&B1198InstallCoordinator::B1169_TREE_FILES===8694&&B1169Payload::TREE_FILES_AFTER===8694,'THE_B1169_PINS_ARE_THE_TOOLS');
foreach(['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152','b1151','b1150','b1149','b1148'] as $prev){$pk=json_decode((string)file_get_contents($incoming.'/'.$prev.'-package.json'),true,64,JSON_THROW_ON_ERROR);$shared=0;foreach($pk['files'] as $n=>$d)if(isset($package['files'][$n])){check($package['files'][$n]===$d,strtoupper($prev).'_ZIP_AND_THE_B1198_PIN_AGREE_'.$n);$shared++;}check($shared>=(in_array($prev,['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152'],true)?3:2),strtoupper($prev).'_ZIP_SHARES_PINS_WITH_B1198');}
$purge=(new ReflectionClass(B1198InstallCoordinator::class))->newInstanceWithoutConstructor();$purgeStep=$purge->purgeStep();$purgeBack=$purge->purgeStep(true);
check(is_string($purgeStep)&&$purgeStep!==''&&is_string($purgeBack)&&$purgeBack!=='','PURGE_STEPS_ARE_TEXT');
$markers=B1198InstallCoordinator::markers($package);
$idx=static function(string $path)use($package):int{$i=array_search($path,array_column($package['overlay'],'path'),true);if(!is_int($i))throw new RuntimeException('B1198_FIXTURE_OVERLAY_PATH_UNKNOWN');return $i;};
// The package mutations the coordinator refuses before it touches anything (plan() compares the package with the coded STEPS: paths, kinds, groups, order, digests, sources, payload names). The package BUILD refuses the same in CI (the mutation step of the workflow).
$modPath='app/Services/IgSlides/IgSlideRenderer.php';$modAt=array_search($modPath,array_column($plan,'path'),true);check(is_int($modAt)&&$modAt>0&&count($plan)===17,'THE_RENDERER_IS_A_MODIFIED_STEP_OF_17');
$mutations=[
    'A_MODIFIED_STEP_BECOMES_A_DELETE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['kind']='delete';},
    'A_MODIFIED_STEP_BECOMES_NEW'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['kind']='new';},
    'A_STEP_WITH_ANOTHER_PRE_DIGEST'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['preSHA256']=str_repeat('b',64);},
    'PAYLOAD_DIGEST_OF_AN_APPLICATION_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['payloadSHA256']=str_repeat('a',64);},
    'A_STEP_ON_A_BOOTSTRAP_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='bootstrap/providers.php';},
    'THE_FIRST_STEP_ON_ANOTHER_PATH'=>static function(array &$m):void{$m['overlay'][0]['path']='app/Support/Other.php';},
    'THE_FIRST_STEP_BECOMES_MODIFIED'=>static function(array &$m):void{$m['overlay'][0]['kind']='modified';},
    'THE_FIRST_STEP_GETS_ANOTHER_PRE_DIGEST'=>static function(array &$m):void{$m['overlay'][0]['preSHA256']=str_repeat('c',64);},
    'TWO_STEPS_SWAPPED'=>static function(array &$m):void{[$m['overlay'][0],$m['overlay'][1]]=[$m['overlay'][1],$m['overlay'][0]];},
    'A_STEP_IN_ANOTHER_GROUP'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['group']='A';},
    'A_STEP_PATH_CHANGED'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='app/Services/Other.php';},
    'A_PAYLOAD_NAME_OUTSIDE_THE_PATTERN'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['payload']='../b1198-payload-01.bin';},
    'A_STEP_ON_A_NEVER_WRITTEN_BASELINE_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='config/services.php';},
    'A_STEP_ON_THE_FEED_CONTROLLER'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='app/Http/Controllers/AdFeedController.php';},
    'A_STEP_ON_A_CONFIG_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='config/app.php';},
    'A_STEP_ON_COMPOSER_LOCK'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='composer.lock';},
    'A_STEP_UNDER_VENDOR'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['path']='vendor/symfony/console/Application.php';},
    'ANOTHER_SOURCE_OF_A_STEP'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['source']=str_repeat('3',40);},
    'A_VENDOR_SHIP_SOURCE_ON_A_STEP'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['source']='VENDOR_SHIP_'.str_repeat('0',64);},
    'THE_STEP_IS_DUPLICATED'=>static function(array &$m):void{$m['overlay'][]=$m['overlay'][0];},
    'A_STEP_DROPPED'=>static function(array &$m):void{array_pop($m['overlay']);},
    'A_STEP_APPENDED'=>static function(array &$m):void{$e=end($m['overlay']);$e['path']='config/app.php';$m['overlay'][]=$e;},
    'ANOTHER_SOURCE_COMMIT'=>static function(array &$m):void{$m['sourceCommit']=str_repeat('1',40);},
    'ANOTHER_BASE_COMMIT'=>static function(array &$m):void{$m['baseCommit']=str_repeat('2',40);},
];
$packageMutations=array_fill_keys(array_keys($mutations),'REFUSED_BEFORE_ANY_FILE');
foreach($mutations as $name=>$mutate){$m=$package;$mutate($m);try{B1198InstallCoordinator::plan($m,$incoming);$refused=false;}catch(RuntimeException $e){$refused=preg_match('/^OVERLAY_[A-Z_]+$/D',$e->getMessage())===1;}check($refused,'PACKAGE_MUTATION_IS_REFUSED_BY_THE_COORDINATOR_PLAN_'.$name);}

// Database after B1145: all 71 migrations ran, production roles, DB switch absent; one superadmin; the old-code approval signed.
$artisan=static fn(array $a):string=>sh(array_merge(['php','-d','opcache.enable=0',$active.'/artisan'],$a,['--no-interaction','--no-ansi']),$active);
check(count(glob($active.'/database/migrations/*.php'))===71,'SEVENTY_ONE_MIGRATION_FILES');$artisan(['migrate','--force']);$artisan(['db:seed','--class=Database\Seeders\CoreAccessSeeder','--force']);
$pdo()->exec("UPDATE roles SET name='Korisnik' WHERE slug='user'");
$roleId=(int)$pdo()->query("SELECT id FROM roles WHERE slug='superadmin'")->fetchColumn();check($roleId>0,'SUPERADMIN_ROLE');
$pdo()->prepare("INSERT INTO users (role_id,username,email,first_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleId,'b1154-owner','b1154-owner@example.test','Fixture',password_hash('SyntheticOnly123!',PASSWORD_BCRYPT)]);$ownerId=(int)$pdo()->query("SELECT id FROM users WHERE username='b1154-owner'")->fetchColumn();check($ownerId>0,'OWNER_ROW');
$fingerprintScript=$base.'/fingerprint.php';file_put_contents($fingerprintScript,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make(App\Services\PublicMerchantPolicyService::class)->review()["fingerprint"];');
$pdo()->prepare("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_approval_digest',?,NOW(),NOW())")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);

// B1198, CI only: the auto_prepend file of the server. While the switch file holds a count above 0, a request for a token-gated probe page first calls opcache_reset() (one count per request),
// so that page runs while the OPcache restart is pending, as the B1162 acceptance probe met it (Report1129). The next request completes the restart.
$opcacheResetSwitch=$base.'/switch-opcacheReset';$prependFile=$base.'/opcache-reset-prepend.php';
file_put_contents($prependFile,"<?php\n(static function():void{if(defined('B1198_FIXTURE_PREPEND'))return;define('B1198_FIXTURE_PREPEND',true);\$f=".var_export($opcacheResetSwitch,true).";\$p=(string)parse_url((string)(\$_SERVER['REQUEST_URI']??''),PHP_URL_PATH);\n"
    ."if(preg_match('~^/ald1n-b1144-[a-f0-9]{48}\\.php\$~D',\$p)!==1||!is_file(\$f))return;\$n=(int)trim((string)file_get_contents(\$f));if(\$n<1)return;file_put_contents(\$f,(string)(\$n-1));file_put_contents(\$f.'.log',\$p.\"\\n\",FILE_APPEND);opcache_reset();})();\n");
check(str_contains((string)file_get_contents($prependFile),"\\.php\$~D'")&&exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($prependFile).' 2>&1',$lintOut,$lintRc)!==false&&$lintRc===0,'OPCACHE_RESET_PREPEND_WRITTEN_AND_LINTED');
// Real Laravel behind php -S (cli-server SAPI) with OPcache on; requests carry Host: cms.ald1n.com.
// max_execution_time: a request that spins dies with a fatal naming its file and line in server.log (the CLI default 0 would hang the single-threaded server silently).
$startServer=static fn(&$pipes)=>proc_open([PHP_BINARY,'-d','max_execution_time=60','-d','opcache.enable=1','-d','auto_prepend_file='.$prependFile,'-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=2','-d','opcache.file_update_protection=0','-d','realpath_cache_ttl=10','-S','127.0.0.1:'.PORT,'-t',$active.'/public',$active.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],[0=>['pipe','r'],1=>['file',$base.'/server.log','a'],2=>['file',$base.'/server.log','a']],$pipes,$active.'/public',['PATH'=>getenv('PATH'),'HOME'=>$home]);
$server=$startServer($pipes);
$status=static fn(string $target):int=>B1198FixtureWeb::get(PORT,$target)['status'];$body=static fn(string $target,array $h=[]):string=>B1198FixtureWeb::get(PORT,$target,$h)['body'];
$themePost=static fn(string $form):array=>B1198FixtureWeb::get(PORT,'/tema',['Content-Type: application/x-www-form-urlencoded'],$form);
for($i=0;$i<60&&$status('/up')!==200;$i++)usleep(500000);check($status('/up')===200&&$status('/katalog')===404&&$status('/pravne-informacije')===404,'REAL_LARAVEL_SERVED_PRE_B1146');

$private=$home.'/.ald1n-b1198-state';$private1160=$home.'/.ald1n-b1160-state';$private1161=$home.'/.ald1n-b1161-state';$private1163=$home.'/.ald1n-b1163-state';$private1164=$home.'/.ald1n-b1164-state';$private1165=$home.'/.ald1n-b1165-state';$private1166=$home.'/.ald1n-b1166-state';$private1168=$home.'/.ald1n-b1168-state';$private1169=$home.'/.ald1n-b1169-state';$private1167=$home.'/.ald1n-b1167-state';$private1171=$home.'/.ald1n-b1171-state';$private1172=$home.'/.ald1n-b1197-state';$private1158=$home.'/.ald1n-b1158-state';$private1157=$home.'/.ald1n-b1157-state';$private1156=$home.'/.ald1n-b1156-state';$private1155=$home.'/.ald1n-b1155-state';$private1154=$home.'/.ald1n-b1154-state';$private1153=$home.'/.ald1n-b1153-state';$private1152=$home.'/.ald1n-b1152-state';$private1151=$home.'/.ald1n-b1151-state';$private1150=$home.'/.ald1n-b1150-state';$private1149=$home.'/.ald1n-b1149-state';$private1148=$home.'/.ald1n-b1148-state';$private1147=$home.'/.ald1n-b1147-state';$private1146=$home.'/.ald1n-b1146-state';$secrets=$base.'/probe-secrets';$faultLog=$base.'/faults.log';$stepLog=$base.'/steps.jsonl';$logDir=$retained.'/storage/logs';$configJSON=$base.'/run.json';$safeNow=strtotime('2026-11-11 13:00:00 UTC');
$switches=[];foreach(['dropCsp','dropJsonLd','dropVaryEdge','dropVaryAll','noHtaccess','rogueScript','rate429','edgeKeepsEmailOff','cssWrongType','cssTamperBody','upFails','statusFalse','opcacheReset','xffChangesUp'] as $k)$switches[$k]=$base.'/switch-'.$k;check($switches['opcacheReset']===$opcacheResetSwitch,'OPCACHE_RESET_SWITCH_IS_THE_PREPEND_ONE');$private1162=$home.'/.ald1n-b1162-state';$busyPidFile=$base.'/busy.pid';$allOutput='';file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','',FILE_APPEND);
$common=['php'=>PHP_BINARY,'allowedSapis'=>['cli-server'],'censusSeconds'=>20,'minFreeBytes'=>268435456,'scheduleGate'=>true,'fixedNow'=>$safeNow,'incoming'=>$incoming,'port'=>PORT,'secrets'=>$secrets,'faultLog'=>$faultLog,'logDir'=>$logDir,'root'=>$root,'home'=>$home,'stage'=>$stageDir,'b1146'=>$b1146,'b1145'=>$b1145,'b1144'=>$b1144,'b1134'=>$b1134,'busyPidFile'=>$busyPidFile,'db'=>['mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD]];
// $pin1150 .. $pin1154: the fixture's own report digests, state ids and route counts of the REAL B1151 to B1155 runs; $pin: the same facts of the REAL B1155 run (Report1121), for B1198 (explicit doubles; production pins its own as constants).
$pin1150=['report'=>str_repeat('0',64),'state'=>str_repeat('0',32),'routes'=>0];$pin1151=$pin1150;$pin1152=$pin1150;$pin1153=$pin1150;$pin1154=$pin1150;$pin=$pin1150;
$hostOverrides=[];
// Test harness only (CI run 47842950876): the long-lived php -S process died after many vendor swaps under one OPcache. Every scenario run gets a fresh server, so no run
// inherits a dead one; each restart is logged with whether the previous server was still running (false = it had died, the diagnosis keeps that fact).
$serverRestarts=0;$restartServer=static function()use(&$server,&$pipes,&$serverRestarts,$startServer,$status,$base):void{
    $was=proc_get_status($server);proc_terminate($server,9);for($i=0;$i<50&&(proc_get_status($server)['running']??false);$i++)usleep(100000);proc_close($server);
    for($try=1;;$try++){$server=$startServer($pipes);for($i=0;$i<60&&(proc_get_status($server)['running']??false)&&$status('/up')!==200;$i++)usleep(250000);if($status('/up')===200||$try>=3)break;proc_terminate($server,9);usleep(500000);proc_close($server);}
    $serverRestarts++;$line='FIXTURE_SERVER_RESTART='.json_encode(['n'=>$serverRestarts,'previousPid'=>$was['pid']??null,'previousRunning'=>$was['running']??null,'previousExitCode'=>$was['exitcode']??null,'previousTermSignal'=>$was['termsig']??null,'pid'=>proc_get_status($server)['pid']??null,'up'=>$status('/up'),'attempts'=>$try]).PHP_EOL;
    echo $line;file_put_contents($base.'/server-restarts.log',$line,FILE_APPEND);
    check($status('/up')===200,'FIXTURE_SERVER_RESTARTED_AND_SERVES_UP:'.trim($line));
};
$loginCheck=null;$run=static function(array $actions=[],string $mode='install',array $overrides=[],array $extra=[])use($restartServer,&$loginCheck,&$hostOverrides,$configJSON,$tools,$b1169,$b1168,$b1166,$b1165,$b1164,$b1163,$b1161,$b1160,$b1158,$b1157,$b1156,$b1155,$b1154,$b1153,$b1152,$b1151,$b1150,$b1149,$b1148,$b1147,$private,$private1168,$private1169,$private1167,$private1171,$private1172,$private1146,$private1147,$private1148,$private1149,$private1150,$private1151,$private1152,$private1153,$private1154,$private1155,$private1156,$private1157,$private1158,$private1160,$private1161,$private1162,$private1163,$private1164,$private1165,$private1166,$incoming,$stepLog,$switches,$common,&$allOutput,&$pin):array{
    $overrides=$overrides+$hostOverrides;
    file_put_contents($configJSON,json_encode($common+['overrides'=>$overrides,'switches'=>$switches,'tools'=>$tools,'b1169'=>$b1169,'b1168'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private,'pointer'=>$private.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1168Base'=>$private1168,'b1169Base'=>$private1169,'b1167Base'=>$private1167,'b1171Base'=>$private1171,'b1197Base'=>$private1172,'b1196Base'=>$home.'/.ald1n-b1196-state','expectedRoutes'=>$pin['routes'],'expectedRoutesAfter'=>$pin['routes']+(B1198Payload::ROUTES_AFTER-B1198Payload::ROUTES),
        'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1198-app-check.php','mode'=>$mode,'stepLog'=>$stepLog,'actions'=>$actions]+$extra+($loginCheck===null?[]:['loginCheck'=>$loginCheck]),JSON_UNESCAPED_SLASHES));
    $restartServer();
    [$rc,$out,$err]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$tools.'/fixture-run.php',$configJSON]);
    echo "----- B1198 RUN mode=$mode rc=$rc -----\n".$out.($err!==''?"\nSTDERR=".substr($err,-2000)."\n":'');$allOutput.=$out;return [$rc,$out];
};
$tree=static function()use($plan,$active):string{$pre=true;$inst=true;foreach($plan as $s){$t=$active.'/'.$s['path'];$sha=is_file($t)?hash_file('sha256',$t):null;$pre=$pre&&$sha===$s['preSHA256'];$inst=$inst&&$sha===$s['payloadSHA256'];}return $pre?'PRE':($inst?'INSTALLED':'MIXED');};
$routeCacheSHA=static function()use($active):?string{$files=glob($active.'/bootstrap/cache/routes-*.php')?:[];sort($files);if($files===[])return null;$h=[];foreach($files as $f)$h[]=basename($f).':'.hash_file('sha256',$f);return hash('sha256',implode("\n",$h));};
$results=[];

// 1. The real B1146 coordinator installs the legal overlay with the shop closed; its output becomes Report1109.
$cfg1146=$base.'/run1146.json';file_put_contents($cfg1146,json_encode(['overrides'=>[],'dropCsp'=>$base.'/drop-csp-1146','busyPidFile'=>$base.'/busy1146.pid','hiddenWeb'=>$base.'/web.hidden','tools'=>$b1146,'b1145'=>$b1145,'b1144'=>$b1144,'b1134'=>$b1134,'root'=>$root,'home'=>$home,'base'=>$private1146,'pointer'=>$private1146.'/current.json','stage'=>$stageDir,'b1145Base'=>$b1145Base,
    'appStateScript'=>$incoming.'/b1145-app-state.php','appCheckScript'=>$incoming.'/b1146-app-check.php','php'=>PHP_BINARY,'allowedSapis'=>['cli-server'],'censusSeconds'=>20,'minFreeBytes'=>268435456,'scheduleGate'=>true,'fixedNow'=>$safeNow,'incoming'=>$incoming,'mode'=>'install','port'=>PORT,'secrets'=>$secrets,'faultLog'=>$faultLog,'stepLog'=>$base.'/steps1146.jsonl','logDir'=>$logDir,'adminCookie'=>'','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1146,$e1146]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1146.'/fixture-run.php',$cfg1146]);echo "----- B1146 RUN rc=$rc -----\n".$o1146.($e1146!==''?"\nSTDERR=".substr($e1146,-2000)."\n":'');
check($rc===0&&lastRaw($o1146,'B1146_FINAL')===CatalogOverlayCoordinator::B1146_PASS,'REAL_B1146_INSTALLED');
file_put_contents($root.'/docs/operations/1109-B1146-LEGAL-OVERLAY-20261108-160000.md',"B1146 fixture report\n".$o1146."EXIT=0\nREPORT=".$root."/docs/operations/1109-B1146-LEGAL-OVERLAY-20261108-160000.md\n");

// 2. The owner turns the shop ON (fixture: the switch row written directly); 30 synthetic products; one synthetic PNG logo.
$pdo()->exec("INSERT INTO brands (name,slug,status,created_at,updated_at) VALUES ('Lenovo','lenovo-b1154-ci','active',NOW(),NOW())");$brandId=(int)$pdo()->query("SELECT id FROM brands WHERE slug='lenovo-b1154-ci'")->fetchColumn();check($brandId>0,'BRAND_ROW');
$insert=$pdo()->prepare("INSERT INTO products (sku,slug,name,description,price_amount,price_currency,stock_quantity,status,brand_id,created_by,created_at,updated_at) VALUES (?,?,?,?,?,?,?,'active',?,?,NOW(),NOW())");
for($i=1;$i<=30;$i++)$insert->execute(['B1154-CI-'.$i,'b1154-ci-'.$i,'ThinkPad Synthetic '.$i,'Synthetic B1154 row',1000+97*$i,$i%3===0?'EUR':'RSD',$i%4,$i%2?$brandId:null,$ownerId]);
$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('eur_rsd_rate','117.2',NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value='117.2'");
$logoName='a1b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0.png';mkdir($retained.'/storage/app/public/site-assets',0755,true);$img=imagecreatetruecolor(96,96);imagefill($img,0,0,imagecolorallocate($img,18,90,200));imagepng($img,$retained.'/storage/app/public/site-assets/'.$logoName);
$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('site_logo_light_path','site-assets/".$logoName."',NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value='site-assets/".$logoName."'");
$shopOn=static function()use($pdo,$artisan):void{$pdo()->exec("DELETE FROM settings WHERE setting_key='public_storefront_open'");$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_storefront_open','1',NOW(),NOW())");$artisan(['cache:clear']);};
$shopOff=static function()use($pdo,$artisan):void{$pdo()->exec("DELETE FROM settings WHERE setting_key='public_storefront_open'");$artisan(['cache:clear']);};
$shopFlag=static fn():?string=>(($v=$pdo()->query("SELECT setting_value FROM settings WHERE setting_key='public_storefront_open'")->fetchColumn())===false?null:(string)$v);
$shopOn();sleep(3);check($status('/katalog')===200,'SHOP_ON_B1146_CATALOG_SERVED');

// 3. B1198 long before B1154 (no Report1120 yet, the B1147 to B1154 files absent): HOLD before any change. A decoy Report1114
// of B1149 (the HOLD of production, EXIT=2) sits beside the real reports later and must never satisfy a chain gate.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1197_REPORT1171_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP='),'REFUSED_BEFORE_B1154');rmTree($private);
$decoy=$root.'/docs/operations/1114-B1149-INSTALLER-20261110-235500.md';file_put_contents($decoy,"B1149_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&in_array('B1197_REPORT1171_MISSING',$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP='),'DECOY_1114_HOLD_REPORT_DOES_NOT_SATISFY_THE_CHAIN');rmTree($private);$results['beforeB1154']='HOLD_NOTHING_CHANGED_DECOY_1114_IGNORED';

// 4. The real B1147 coordinator installs the catalog overlay with the shop ON; its output becomes Report1112.
$cfg1147=$base.'/run1147.json';file_put_contents($cfg1147,json_encode($common+['overrides'=>[],'dropCsp'=>$base.'/drop-csp-1147','dropJsonLd'=>$base.'/drop-json-ld-1147','rate429'=>$base.'/rate-429-1147','noHtaccess'=>$base.'/no-htaccess-1147','tools'=>$b1147,'base'=>$private1147,'pointer'=>$private1147.'/current.json','b1146Base'=>$private1146,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','catalogScript'=>$incoming.'/b1147-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1147.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1147,$e1147]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1147.'/fixture-run.php',$cfg1147]);echo "----- B1147 RUN rc=$rc -----\n".$o1147.($e1147!==''?"\nSTDERR=".substr($e1147,-2000)."\n":'');
check($rc===0&&lastRaw($o1147,'B1147_FINAL')===GlassOverlayCoordinator::B1147_PASS,'REAL_B1147_INSTALLED');
file_put_contents($root.'/docs/operations/1112-B1147-CATALOG-OVERLAY-20261109-120000.md',"B1147 fixture report\n".$o1147."EXIT=0\n");
sleep(3);check($status('/katalog')===200&&$status('/tema')===404,'B1147_CATALOG_SERVED_WITHOUT_THE_THEME_ROUTE');

// 5. The real B1148 coordinator installs the glass overlay with the shop ON; its output becomes Report1113.
$cfg1148=$base.'/run1148.json';file_put_contents($cfg1148,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1148,'b1147'=>$b1147,'base'=>$private1148,'pointer'=>$private1148.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','catalogScript'=>$incoming.'/b1147-app-check.php','glassScript'=>$incoming.'/b1148-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1148.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1148,$e1148]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1148.'/fixture-run.php',$cfg1148]);echo "----- B1148 RUN rc=$rc -----\n".$o1148.($e1148!==''?"\nSTDERR=".substr($e1148,-2000)."\n":'');
check($rc===0&&lastRaw($o1148,'B1148_FINAL')==='PASS_INSTALLED_GLASS_OVERLAY_SHOP_STATE_UNCHANGED','REAL_B1148_INSTALLED');
$report1113=$root.'/docs/operations/1113-B1148-GLASS-OVERLAY-20261110-000906.md';file_put_contents($report1113,"B1148 fixture report\n".$o1148."EXIT=0\nREPORT=".$report1113."\n");
sleep(3);check($status('/katalog')===200&&str_contains($body('/katalog'),'class="shop-theme" method="post"')&&$status('/site-assets/'.$logoName)===404&&$status('/admin/settings/smtp')===404,'B1148_GLASS_SERVED_WITHOUT_THE_B1149_ROUTES');

// 5b. The real B1149 coordinator installs the storefront rollout (SVG logo, SMTP page, gallery) with the shop ON; its output
// becomes Report1115. The decoy 1114 HOLD report written above stays beside it.
$cfg1149=$base.'/run1149.json';file_put_contents($cfg1149,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1149,'pointer'=>$private1149.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1149-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1149.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1149,$e1149]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1149.'/fixture-run.php',$cfg1149]);echo "----- B1149 RUN rc=$rc -----\n".$o1149.($e1149!==''?"\nSTDERR=".substr($e1149,-2000)."\n":'');
check($rc===0&&lastRaw($o1149,'B1149_FINAL')===MediaInstallCoordinator::B1149_PASS,'REAL_B1149_INSTALLED');
$report1115=$root.'/docs/operations/1115-B1149-INSTALLER-20261111-002309.md';file_put_contents($report1115,"B1149 fixture report\n".$o1149."EXIT=0\nREPORT=".$report1115."\n");
check(MediaInstallCoordinator::b1149Facts((string)file_get_contents($report1115))['phase']==='INSTALLED_PASS','REPORT1115_TERMINAL_PASS');
try{MediaInstallCoordinator::b1149Facts((string)file_get_contents($decoy));$decoyAccepted=true;}catch(RuntimeException){$decoyAccepted=false;}check(!$decoyAccepted,'DECOY_1114_FACTS_REFUSED');
sleep(3);check($status('/katalog')===200&&$status('/admin/settings/smtp')===302&&in_array($status('/site-assets/'.$logoName),[200,301],true),'B1149_STOREFRONT_SERVED');
$results['chain']=['b1146'=>'REAL_PASS_REPORT1109','b1147'=>'REAL_PASS_REPORT1112','b1148'=>'REAL_PASS_REPORT1113','b1149'=>'REAL_PASS_REPORT1115','decoy1114'=>'IGNORED','shop'=>'ON'];
$envFile=$retained.'/.env';$envOriginal=(string)file_get_contents($envFile);

// Synthetic product images: two product_images rows per the catalog migrations (product_id, file_path,
// original_filename, mime_type, file_size, sort_order, is_primary, storage_disk, file_hash) and two PNG files under the retained
// public disk. The storage_disk value 'public' and the path layout products/<name>.png are ASSUMPTIONS that were not verified
// against PublicProductImageFiles; if the catalog does not show them the media smokes record INFO_NO_PRODUCT_IMAGES and the
// media route stays unexercised until this block is corrected. Nothing below fails the run by itself.
try{
    $productIds=$pdo()->query("SELECT id FROM products WHERE slug IN ('b1154-ci-1','b1154-ci-2') ORDER BY id")->fetchAll(PDO::FETCH_COLUMN);$dir=$retained.'/storage/app/public/products';if(!is_dir($dir))mkdir($dir,0755,true);
    // PublicProductImageFiles::original(): a public file must live under products/<product id>/ (checked with realpath).
    $ins=$pdo()->prepare("INSERT INTO product_images (product_id,file_path,original_filename,mime_type,file_size,sort_order,is_primary,storage_disk,file_hash,created_at) VALUES (?,?,?,'image/png',?,0,1,'public',?,NOW())");
    foreach($productIds as $i=>$pid){$img=$i===0?imagecreatetruecolor(1400,1400):imagecreatetruecolor(320,240);imagefill($img,0,0,imagecolorallocate($img,40+60*$i,120,200-60*$i));ob_start();if($i===0)imagepng($img,null,0);else imagepng($img);$png=(string)ob_get_clean();$name='b1154-ci-'.($i+1).'.png';$pdir=$dir.'/'.(int)$pid;if(!is_dir($pdir))mkdir($pdir,0755,true);file_put_contents($pdir.'/'.$name,$png);$ins->execute([(int)$pid,'products/'.(int)$pid.'/'.$name,$name,strlen($png),hash('sha256',$png)]);}
    $artisan(['cache:clear']);$imagesInserted=count($productIds);
}catch(Throwable $e){$imagesInserted=0;$results['productImages']='NOT_INSERTED_'.get_class($e);}
sleep(3);$oldCatalog=$body('/katalog');$imagesVisible=$imagesInserted>0;
$results['productImages']=($results['productImages']??'')!==''?$results['productImages']:($imagesVisible?'VISIBLE_ON_THE_CATALOG':'INSERTED_BUT_NOT_COUNTED');

check($plan!==[],'THE_B1154_PLAN_IS_EMPTY');check($imagesInserted===2,'TWO_SYNTHETIC_PRODUCT_IMAGES_INSERTED');

// 5c. The real B1150 coordinator installs the signed media route (needs the two product images above) with the shop ON; its output
// becomes Report1116.
$cfg1150=$base.'/run1150.json';file_put_contents($cfg1150,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1150,'pointer'=>$private1150.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1150-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1150.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1150,$e1150]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1150.'/fixture-run.php',$cfg1150]);echo "----- B1150 RUN rc=$rc -----\n".$o1150.($e1150!==''?"\nSTDERR=".substr($e1150,-2000)."\n":'');
check($rc===0&&lastRaw($o1150,'B1150_FINAL')===LegalAccountInstallCoordinator::B1150_PASS,'REAL_B1150_INSTALLED');
$report1116=$root.'/docs/operations/1116-B1150-INSTALLER-20261112-194512.md';file_put_contents($report1116,"B1150 fixture report\n".$o1150."EXIT=0\nREPORT=".$report1116."\n");
check(LegalAccountInstallCoordinator::b1150Facts((string)file_get_contents($report1116))['phase']==='INSTALLED_PASS','REPORT1116_TERMINAL_PASS');
$ptr1150=json_decode((string)file_get_contents($private1150.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1150=lastLine($o1150,'ROUTES_CHECK');
$pin1150=['report'=>hash_file('sha256',$report1116),'state'=>$ptr1150['id'],'routes'=>$routes1150['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1150['state'])===1&&is_int($pin1150['routes'])&&$pin1150['routes']>500,'FIXTURE_PINS_READ_FROM_THE_REAL_B1150_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200,'B1150_MEDIA_ROUTE_SERVED');
$results['chain']+=['b1150'=>'REAL_PASS_REPORT1116'];

// 5d. The real B1151 coordinator installs the legal e-mail, merchant draft and password-throttle rollout with the shop ON; its output becomes Report1117.
$cfg1151=$base.'/run1151.json';file_put_contents($cfg1151,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1151,'pointer'=>$private1151.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1150ReportSHA256'=>$pin1150['report'],'b1150StateId'=>$pin1150['state'],'expectedRoutes'=>$pin1150['routes'],
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1151-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1151.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1151,$e1151]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1151.'/fixture-run.php',$cfg1151]);echo "----- B1151 RUN rc=$rc -----\n".$o1151.($e1151!==''?"\nSTDERR=".substr($e1151,-2000)."\n":'');
check($rc===0&&lastRaw($o1151,'B1151_FINAL')===LegalAccountInstallCoordinator::FINAL_PASS,'REAL_B1151_INSTALLED');
$report1117=$root.'/docs/operations/1117-B1151-INSTALLER-20261112-222807.md';file_put_contents($report1117,"B1151 fixture report\n".$o1151."EXIT=0\nREPORT=".$report1117."\n");
check(OriginPinInstallCoordinator::b1151Facts((string)file_get_contents($report1117))['phase']==='INSTALLED_PASS','REPORT1117_TERMINAL_PASS');
$ptr1151=json_decode((string)file_get_contents($private1151.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1151=lastLine($o1151,'ROUTES_CHECK');
$pin1151=['report'=>hash_file('sha256',$report1117),'state'=>$ptr1151['id'],'routes'=>$routes1151['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1151['state'])===1&&is_int($pin1151['routes'])&&$pin1151['routes']>500&&$pin1151['routes']===$pin1150['routes'],'FIXTURE_PINS_READ_FROM_THE_REAL_B1151_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200,'B1151_SERVED');
$results['chain']+=['b1151'=>'REAL_PASS_REPORT1117'];

// 5e. The real B1152 coordinator installs the APP_URL origin pin and the PDF logo raster guard with the shop ON; its output becomes Report1118, the chain predecessor of B1153.
$cfg1152=$base.'/run1152.json';file_put_contents($cfg1152,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1152,'pointer'=>$private1152.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1151ReportSHA256'=>$pin1151['report'],'b1151StateId'=>$pin1151['state'],'expectedRoutes'=>$pin1151['routes'],
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1152-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1152.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1152,$e1152]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1152.'/fixture-run.php',$cfg1152]);echo "----- B1152 RUN rc=$rc -----\n".$o1152.($e1152!==''?"\nSTDERR=".substr($e1152,-2000)."\n":'');
check($rc===0&&lastRaw($o1152,'B1152_FINAL')===AdminShellInstallCoordinator::B1152_PASS,'REAL_B1152_INSTALLED');
$report1118=$root.'/docs/operations/1118-B1152-INSTALLER-20261113-193458.md';file_put_contents($report1118,"B1152 fixture report\n".$o1152."EXIT=0\nREPORT=".$report1118."\n");
check(LogoCatalogInstallCoordinator::b1152Facts((string)file_get_contents($report1118))['phase']==='INSTALLED_PASS','REPORT1118_TERMINAL_PASS');
$ptr1152=json_decode((string)file_get_contents($private1152.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1152=lastLine($o1152,'ROUTES_CHECK');
$pin1152=['report'=>hash_file('sha256',$report1118),'state'=>$ptr1152['id'],'routes'=>$routes1152['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1152['state'])===1&&is_int($pin1152['routes'])&&$pin1152['routes']>500&&$pin1152['routes']===$pin1151['routes'],'FIXTURE_PINS_READ_FROM_THE_REAL_B1152_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/admin/settings/documents')===302,'B1152_SERVED');
$results['chain']+=['b1152'=>'REAL_PASS_REPORT1118'];
// 5f. A B1198 attempt while only B1152 is installed (no Report1131, no B1154 state): HOLD with B1197_REPORT1171_MISSING, nothing changed (no new file, no backup, no state of this rollout kept).
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1197_REPORT1171_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_ONLY_B1152_INSTALLED_NOTHING_CHANGED');rmTree($private);
$results['beforeB1154']=['onlyB1146'=>'HOLD_NOTHING_CHANGED_DECOY_1114_IGNORED','onlyB1152'=>'HOLD_B1197_REPORT1171_MISSING_NOTHING_CHANGED'];
// The merchant e-mail the legal pages show (support e-mail of the merchant policy), set before the B1153 baseline; the stored approval digest follows it.
$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_support_email','podrska@example.test',NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value='podrska@example.test'");$artisan(['cache:clear']);
$pdo()->prepare("UPDATE settings SET setting_value=? WHERE setting_key='public_checkout_approval_digest'")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);
$edge=new B1198FixtureWeb(PORT,$secrets,$switches,$active.'/public/.htaccess');$edgeGet=static fn(string $path):array=>$edge->fetch($path,[],bin2hex(random_bytes(8)));
sleep(3);$trader=$edgeGet(AdminShellInstallCoordinator::TRADER_PATH);
check($trader['status']===200&&AdminShellInstallCoordinator::emailArtifacts($trader['body'])===0&&MediaWeb::edgeScriptCount($trader['body'])===1,'FIXTURE_PREMISE_THE_B1151_LAYOUT_KEEPS_THE_E_MAIL_OUT_OF_THE_OBFUSCATION:'.json_encode([$trader['status'],AdminShellInstallCoordinator::emailArtifacts($trader['body']),MediaWeb::edgeScriptCount($trader['body'])]));

// 5g. The real B1153 coordinator installs the logo sizes, the e-mail logo and the catalog view switch with the shop ON; its output becomes Report1119, the chain predecessor of B1154. The B1153 tree is the tree production has today (8572 files).
$cfg1153=$base.'/run1153.json';file_put_contents($cfg1153,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1153,'pointer'=>$private1153.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1152ReportSHA256'=>$pin1152['report'],'b1152StateId'=>$pin1152['state'],'expectedRoutes'=>$pin1152['routes'],
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1153-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1153.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1153,$e1153]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1153.'/fixture-run.php',$cfg1153]);echo "----- B1153 RUN rc=$rc -----\n".$o1153.($e1153!==''?"\nSTDERR=".substr($e1153,-2000)."\n":'');
check($rc===0&&lastRaw($o1153,'B1153_FINAL')===LogoCatalogInstallCoordinator::FINAL_PASS,'REAL_B1153_INSTALLED');
$report1119=$root.'/docs/operations/1119-B1153-INSTALLER-20261114-230705.md';file_put_contents($report1119,"B1153 fixture report\n".$o1153."EXIT=0\nREPORT=".$report1119."\n");
check(AdminShellInstallCoordinator::b1153Facts((string)file_get_contents($report1119))['phase']==='INSTALLED_PASS','REPORT1119_TERMINAL_PASS');
$ptr1153=json_decode((string)file_get_contents($private1153.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1153=lastLine($o1153,'ROUTES_CHECK');
$pin1153=['report'=>hash_file('sha256',$report1119),'state'=>$ptr1153['id'],'routes'=>$routes1153['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1153['state'])===1&&is_int($pin1153['routes'])&&$pin1153['routes']>500&&$pin1153['routes']===$pin1152['routes'],'FIXTURE_PINS_READ_FROM_THE_REAL_B1153_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/admin/settings/documents')===302&&str_contains($body('/katalog'),AdminShellInstallCoordinator::PER_PAGE_MARKER),'B1153_SERVED_WITH_THE_PER_PAGE_FORM');
$results['chain']+=['b1153'=>'REAL_PASS_REPORT1119','fixtureRouteCount'=>$pin1153['routes'],'fixtureRouteCountEquals568'=>$pin1153['routes']===AdminShellInstallCoordinator::ROUTES];
$trader=$edgeGet(AdminShellInstallCoordinator::TRADER_PATH);
check($trader['status']===200&&AdminShellInstallCoordinator::emailArtifacts($trader['body'])===0&&MediaWeb::edgeScriptCount($trader['body'])===1,'FIXTURE_PREMISE_STILL_HOLDS_AFTER_B1153:'.json_encode([$trader['status'],AdminShellInstallCoordinator::emailArtifacts($trader['body']),MediaWeb::edgeScriptCount($trader['body'])]));

// 5g2. A B1198 attempt with B1153 installed and B1154 not yet: HOLD with B1197_REPORT1171_MISSING, nothing changed.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1197_REPORT1171_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_B1153_INSTALLED_NOTHING_CHANGED');rmTree($private);$results['beforeB1154']['onlyB1153']='HOLD_B1197_REPORT1171_MISSING_NOTHING_CHANGED';
$results['packageMutations']=$packageMutations;

// 5h. The real B1154 coordinator installs the admin shell (navigation, stylesheets and views) with the shop ON; its output becomes Report1120, the chain predecessor of B1198. The B1154 tree is the tree production has today (8574 files, commit ad901a58): every pre digest of the B1198 plan must hold in it.
$cfg1154=$base.'/run1154.json';file_put_contents($cfg1154,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1154,'pointer'=>$private1154.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1153ReportSHA256'=>$pin1153['report'],'b1153StateId'=>$pin1153['state'],'expectedRoutes'=>$pin1153['routes'],
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1154-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1154.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1154,$e1154]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1154.'/fixture-run.php',$cfg1154]);echo "----- B1154 RUN rc=$rc -----\n".$o1154.($e1154!==''?"\nSTDERR=".substr($e1154,-2000)."\n":'');
check($rc===0&&lastRaw($o1154,'B1154_FINAL')===AdminShellInstallCoordinator::FINAL_PASS,'REAL_B1154_INSTALLED');
$report1120=$root.'/docs/operations/1120-B1154-INSTALLER-20261115-105942.md';file_put_contents($report1120,"B1154 fixture report\n".$o1154."EXIT=0\nREPORT=".$report1120."\n");
check(DashboardReportsInstallCoordinator::b1154Facts((string)file_get_contents($report1120),$pin1153['routes'])['phase']==='INSTALLED_PASS','REPORT1120_TERMINAL_PASS');
$ptr1154=json_decode((string)file_get_contents($private1154.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1154=lastLine($o1154,'ROUTES_CHECK');
$pin1154=['report'=>hash_file('sha256',$report1120),'state'=>$ptr1154['id'],'routes'=>$routes1154['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1154['state'])===1&&is_int($pin1154['routes'])&&$pin1154['routes']>500&&$pin1154['routes']===$pin1153['routes'],'FIXTURE_PINS_READ_FROM_THE_REAL_B1154_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/admin/reports/subagents')===404,'B1154_SERVED_WITH_THE_NEW_SHELL_AND_NO_REPORT_ROUTE');
$results['chain']+=['b1154'=>'REAL_PASS_REPORT1120','fixtureRouteCountB1154'=>$pin1154['routes']];

// 5i. The real B1155 coordinator installs the dashboard, the dropdown menus, the registration page, the sub-agent report and the pinned redirects with the shop ON; its output becomes Report1121, the chain predecessor of THIS rollout.
// The tree is then the 8583-file tree of commit d2c07f62 (the tree production has today) and every pre digest of the B1198 plan holds in it.
$cfg1155=$base.'/run1155.json';file_put_contents($cfg1155,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1155,'pointer'=>$private1155.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1154ReportSHA256'=>$pin1154['report'],'b1154StateId'=>$pin1154['state'],'expectedRoutes'=>$pin1154['routes'],'expectedRoutesAfter'=>$pin1154['routes']+2,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1155-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1155.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1155,$e1155]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1155.'/fixture-run.php',$cfg1155]);echo "----- B1155 RUN rc=$rc -----\n".$o1155.($e1155!==''?"\nSTDERR=".substr($e1155,-2000)."\n":'');
check($rc===0&&lastRaw($o1155,'B1155_FINAL')===DashboardReportsInstallCoordinator::FINAL_PASS,'REAL_B1155_INSTALLED');
$report1121=$root.'/docs/operations/1121-B1155-INSTALLER-20261116-052404.md';file_put_contents($report1121,"B1155 fixture report\n".$o1155."EXIT=0\nREPORT=".$report1121."\n");
check(CommissionsInstallCoordinator::b1155Facts((string)file_get_contents($report1121),$pin1154['routes']+2)['phase']==='INSTALLED_PASS','REPORT1121_TERMINAL_PASS');
$ptr1155=json_decode((string)file_get_contents($private1155.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1155=lastLine($o1155,'ROUTES_CHECK');
$pin1155=['report'=>hash_file('sha256',$report1121),'state'=>$ptr1155['id'],'routes'=>$routes1155['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1155['state'])===1&&is_int($pin1155['routes'])&&$pin1155['routes']>500&&$pin1155['routes']===$pin1154['routes']+2,'FIXTURE_PINS_READ_FROM_THE_REAL_B1155_RUN');


sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/admin/reports/subagents')===302,'B1155_SERVED_WITH_THE_REPORT_ROUTES');
$results['chain']+=['b1155'=>'REAL_PASS_REPORT1121','fixtureRouteCountB1155'=>$pin1155['routes']];


// 5j. The real B1156 coordinator installs commissions, orders UI and its two migrations with the shop ON; its output becomes Report1122, the chain predecessor of THIS rollout. The tree is then the 8596-file tree of commit 94de4be5 (the tree production has today) and every pre digest of the B1198 plan holds in it; the database has 73 ran.
$cfg1156=$base.'/run1156.json';file_put_contents($cfg1156,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1156,'pointer'=>$private1156.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1155ReportSHA256'=>$pin1155['report'],'b1155StateId'=>$pin1155['state'],'expectedRoutes'=>$pin1155['routes'],'expectedRoutesAfter'=>$pin1155['routes']+9,
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1156-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1156.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1156,$e1156]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1156.'/fixture-run.php',$cfg1156]);echo "----- B1156 RUN rc=$rc -----\n".$o1156.($e1156!==''?"\nSTDERR=".substr($e1156,-2000)."\n":'');
check($rc===0&&lastRaw($o1156,'B1156_FINAL')===CommissionsInstallCoordinator::FINAL_PASS,'REAL_B1156_INSTALLED');
$report1122=$root.'/docs/operations/1122-B1156-INSTALLER-20261121-031500.md';file_put_contents($report1122,"B1156 fixture report\n".$o1156."EXIT=0\nREPORT=".$report1122."\n");
check(B1157InstallCoordinator::b1156Facts((string)file_get_contents($report1122),$pin1155['routes']+9)['phase']==='INSTALLED_PASS','REPORT1122_TERMINAL_PASS');
$ptr1156=json_decode((string)file_get_contents($private1156.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1156=lastLine($o1156,'ROUTES_CHECK');
$pin1156=['report'=>hash_file('sha256',$report1122),'state'=>$ptr1156['id'],'routes'=>$routes1156['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1156['state'])===1&&is_int($pin1156['routes'])&&$pin1156['routes']===$pin1155['routes']+9,'FIXTURE_PINS_READ_FROM_THE_REAL_B1156_RUN');


sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1156_SERVED_WITH_THE_BELL_ROUTE');
$results['chain']+=['b1156'=>'REAL_PASS_REPORT1122','fixtureRouteCountB1156'=>$pin1156['routes'],'fixtureRouteCountEquals579'=>$pin1156['routes']===B1198InstallCoordinator::ROUTES];


// 5k. The real B1157 coordinator installs its overlay and three migrations with the shop ON; its output becomes Report1123, the chain predecessor of B1158. The tree is then the 8620-file tree of commit 2ed96694; the database has 76 ran.
$cfg1157=$base.'/run1157.json';file_put_contents($cfg1157,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1157,'pointer'=>$private1157.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1156ReportSHA256'=>$pin1156['report'],'b1156StateId'=>$pin1156['state'],'expectedRoutes'=>$pin1156['routes'],'expectedRoutesAfter'=>$pin1156['routes']+(B1157Payload::ROUTES_AFTER-B1157Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1157-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1157.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1157,$e1157]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1157.'/fixture-run.php',$cfg1157]);echo "----- B1157 RUN rc=$rc -----\n".$o1157.($e1157!==''?"\nSTDERR=".substr($e1157,-2000)."\n":'');
check($rc===0&&lastRaw($o1157,'B1157_FINAL')===B1157InstallCoordinator::FINAL_PASS,'REAL_B1157_INSTALLED');
$report1123=$root.'/docs/operations/1123-B1157-INSTALLER-20261123-233512.md';file_put_contents($report1123,"B1157 fixture report\n".$o1157."EXIT=0\nREPORT=".$report1123."\n");
check(B1158InstallCoordinator::b1157Facts((string)file_get_contents($report1123),$pin1156['routes']+(B1157Payload::ROUTES_AFTER-B1157Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1123_TERMINAL_PASS');
$ptr1157=json_decode((string)file_get_contents($private1157.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1157=lastLine($o1157,'ROUTES_CHECK');
$pin1157=['report'=>hash_file('sha256',$report1123),'state'=>$ptr1157['id'],'routes'=>$routes1157['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1157['state'])===1&&is_int($pin1157['routes'])&&$pin1157['routes']===$pin1156['routes']+(B1157Payload::ROUTES_AFTER-B1157Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1157_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1157_SERVED');
$results['chain']+=['b1157'=>'REAL_PASS_REPORT1123','fixtureRouteCountB1157'=>$pin1157['routes']];


// 5l. The real B1158 coordinator installs its overlay and its migration with the shop ON; its output becomes Report1124, the chain predecessor of B1160. The tree is then the 8630-file tree of commit 8fc5a4c7; the database has 77 ran.
$cfg1158=$base.'/run1158.json';file_put_contents($cfg1158,json_encode($common+['overrides'=>[],'switches'=>$switches,'tools'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1158,'pointer'=>$private1158.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1157ReportSHA256'=>$pin1157['report'],'b1157StateId'=>$pin1157['state'],'expectedRoutes'=>$pin1157['routes'],'expectedRoutesAfter'=>$pin1157['routes']+(B1158Payload::ROUTES_AFTER-B1158Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1158-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1158.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1158,$e1158]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1158.'/fixture-run.php',$cfg1158]);echo "----- B1158 RUN rc=$rc -----\n".$o1158.($e1158!==''?"\nSTDERR=".substr($e1158,-2000)."\n":'');
check($rc===0&&lastRaw($o1158,'B1158_FINAL')===B1158InstallCoordinator::FINAL_PASS,'REAL_B1158_INSTALLED');
$report1124=$root.'/docs/operations/1124-B1158-INSTALLER-20261125-100235.md';file_put_contents($report1124,"B1158 fixture report\n".$o1158."EXIT=0\nREPORT=".$report1124."\n");
check(B1160InstallCoordinator::b1158Facts((string)file_get_contents($report1124),$pin1157['routes']+(B1158Payload::ROUTES_AFTER-B1158Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1124_TERMINAL_PASS');
$ptr1158=json_decode((string)file_get_contents($private1158.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1158=lastLine($o1158,'ROUTES_CHECK');
$pin1158=['report'=>hash_file('sha256',$report1124),'state'=>$ptr1158['id'],'routes'=>$routes1158['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1158['state'])===1&&is_int($pin1158['routes'])&&$pin1158['routes']===$pin1157['routes']+(B1158Payload::ROUTES_AFTER-B1158Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1158_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1158_SERVED');
$results['chain']+=['b1158'=>'REAL_PASS_REPORT1124','fixtureRouteCountB1158'=>$pin1158['routes']];

// Puts a pinned host state on the fixture host from the composer build of the workflow ($env names its directory). Dist files must equal the pins; vendor/composer autoload files depend on the
// composer build, so when they differ the measured digests are pinned for the run (an explicit double, listed in the results). $liveBefore: the measured digests of the layer before (same reason).
$putHostState=static function(string $env,array $pins,array $liveBefore,string $code)use($active):array{
    $dir=getenv($env);check(is_string($dir)&&$dir!==''&&is_dir($dir),$code.'_HOST_STATE_DIR_FROM_THE_WORKFLOW');$measured=[];$differs=[];
    foreach($pins as $hp=>[$hOld,$hNew]){
        $srcF=$dir.'/'.$hp;check(is_file($srcF),$code.'_HOST_STATE_BUILD_HAS_'.$hp);$dstF=$active.'/'.$hp;
        check((is_file($dstF)?hash_file('sha256',$dstF):null)===($liveBefore[$hp][1]??$hOld),$code.'_HOST_STATE_OLD_DIGEST_IS_LIVE_BEFORE_'.$hp);
        if(!is_dir(dirname($dstF)))mkdir(dirname($dstF),0755,true);copy($srcF,$dstF);$got=hash_file('sha256',$dstF);$measured[$hp]=[$hOld,$got];
        if($got!==$hNew){check(str_starts_with($hp,'vendor/composer/'),$code.'_HOST_STATE_DIST_FILE_EQUALS_THE_PINNED_DIGEST_'.$hp);$differs[]=$hp;}
    }
    return [$measured,$differs];
};
// 5m. The B1160 ACCEPTED HOST STATE: composer changed 27 vendor files on the production host after Report1124 (pinned by B1160); the workflow built them with the 993e38fa composer.lock.
[$hs1160,$hsDiffers1160]=$putHostState('B1160_HOST_STATE_DIR',B1160InstallCoordinator::HOST_STATE,[],'B1160');
$results['hostStateB1160']=['files'=>count($hs1160),'composerFilesDifferingFromTheHostPins'=>$hsDiffers1160,'pinnedAsMeasured'=>$hsDiffers1160!==[]];
sleep(12);check($status('/katalog')===200&&$status('/login')===200,'THE_SHOP_SERVES_ON_THE_B1160_HOST_STATE_VENDOR');

// 5n. The real B1160 coordinator installs its overlay with the shop ON; its output becomes Report1127, the chain predecessor of B1161. The tree is then the 8641-file tree of commit 993e38fa; the database has 80 ran.
$cfg1160=$base.'/run1160.json';file_put_contents($cfg1160,json_encode($common+['overrides'=>$hsDiffers1160!==[]?['hostState'=>$hs1160]:[],'switches'=>$switches,'tools'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1160,'pointer'=>$private1160.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1158ReportSHA256'=>$pin1158['report'],'b1158StateId'=>$pin1158['state'],'expectedRoutes'=>$pin1158['routes'],'expectedRoutesAfter'=>$pin1158['routes']+(B1160Payload::ROUTES_AFTER-B1160Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1160-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1160.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1160,$e1160]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1160.'/fixture-run.php',$cfg1160]);echo "----- B1160 RUN rc=$rc -----\n".$o1160.($e1160!==''?"\nSTDERR=".substr($e1160,-2000)."\n":'');
check($rc===0&&lastRaw($o1160,'B1160_FINAL')===B1160InstallCoordinator::FINAL_PASS,'REAL_B1160_INSTALLED');
$report1127=$root.'/docs/operations/1127-B1160-INSTALLER-20261128-100122.md';file_put_contents($report1127,"B1160 fixture report\n".$o1160."EXIT=0\nREPORT=".$report1127."\n");
check(B1161InstallCoordinator::b1160Facts((string)file_get_contents($report1127),$pin1158['routes']+(B1160Payload::ROUTES_AFTER-B1160Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1127_TERMINAL_PASS');
$ptr1160=json_decode((string)file_get_contents($private1160.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1160=lastLine($o1160,'ROUTES_CHECK');
$pin1160=['report'=>hash_file('sha256',$report1127),'state'=>$ptr1160['id'],'routes'=>$routes1160['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1160['state'])===1&&is_int($pin1160['routes'])&&$pin1160['routes']===$pin1158['routes']+(B1160Payload::ROUTES_AFTER-B1160Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1160_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1160_SERVED');
$results['chain']+=['b1160'=>'REAL_PASS_REPORT1127','fixtureRouteCountB1160'=>$pin1160['routes']];

// 5o. The B1161 ACCEPTED HOST STATE: the Symfony upgrade composer made on the host after Report1127 (132 vendor files, pinned by B1161), built by the workflow with the fffd817f composer.lock. composer.lock itself
// stays the B1160 one here: the real B1161 run below writes it. B1198 adds no host state of its own.
[$hs1161,$hsDiffers1161]=$putHostState('B1161_HOST_STATE_DIR',B1161InstallCoordinator::HOST_STATE,$hs1160,'B1161');
check(array_diff($hsDiffers1160,array_keys(B1161InstallCoordinator::HOST_STATE))===[],'EVERY_B1160_FILE_PINNED_AS_MEASURED_IS_REWRITTEN_BY_THE_B1161_HOST_STATE');
$results['hostStateB1161']=['files'=>count($hs1161),'composerFilesDifferingFromTheHostPins'=>$hsDiffers1161,'pinnedAsMeasured'=>$hsDiffers1161!==[]];
sleep(12);check($status('/katalog')===200&&$status('/login')===200,'THE_SHOP_SERVES_ON_THE_B1161_HOST_STATE_VENDOR');

// 5p. The real B1161 coordinator installs its overlay (composer.lock) with the shop ON; its output becomes Report1128, the chain predecessor of THIS rollout. The tree is then the 8666-file tree of commit fffd817f; the database has 80 ran.
$cfg1161=$base.'/run1161.json';file_put_contents($cfg1161,json_encode($common+['overrides'=>$hsDiffers1161!==[]?['hostState'=>$hs1161]:[],'switches'=>$switches,'tools'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1161,'pointer'=>$private1161.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1160ReportSHA256'=>$pin1160['report'],'b1160StateId'=>$pin1160['state'],'expectedRoutes'=>$pin1160['routes'],'expectedRoutesAfter'=>$pin1160['routes']+(B1161Payload::ROUTES_AFTER-B1161Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1161-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1161.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1161,$e1161]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1161.'/fixture-run.php',$cfg1161]);echo "----- B1161 RUN rc=$rc -----\n".$o1161.($e1161!==''?"\nSTDERR=".substr($e1161,-2000)."\n":'');
check($rc===0&&lastRaw($o1161,'B1161_FINAL')===B1161InstallCoordinator::FINAL_PASS,'REAL_B1161_INSTALLED');
$report1128=$root.'/docs/operations/1128-B1161-INSTALLER-20261129-004052.md';file_put_contents($report1128,"B1161 fixture report\n".$o1161."EXIT=0\nREPORT=".$report1128."\n");
check(B1163InstallCoordinator::b1161Facts((string)file_get_contents($report1128),$pin1160['routes']+(B1161Payload::ROUTES_AFTER-B1161Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1128_TERMINAL_PASS');
$ptr1161=json_decode((string)file_get_contents($private1161.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1161=lastLine($o1161,'ROUTES_CHECK');
$pin1161=['report'=>hash_file('sha256',$report1128),'state'=>$ptr1161['id'],'routes'=>$routes1161['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1161['state'])===1&&is_int($pin1161['routes'])&&$pin1161['routes']===$pin1160['routes']+(B1161Payload::ROUTES_AFTER-B1161Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1161_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1161_SERVED');
$results['chain']+=['b1161'=>'REAL_PASS_REPORT1128','fixtureRouteCountB1161'=>$pin1161['routes']];
// The B1163 and B1198 runs see the B1161 host state as the prior layer of their tree manifest: the measured vendor/composer digests are pinned for them (the same explicit double as for the B1161 run).
if($hsDiffers1161!==[])$hostOverrides['b1161HostState']=$hs1161;
$checkPreOf=static function(array $steps,array $digests)use($active):bool{foreach($steps as [$p,$kind]){$t=$active.'/'.$p;$sha=is_file($t)?hash_file('sha256',$t):null;if($sha!==$digests[$p][0])return false;}return true;};
$checkPre=static fn():bool=>$checkPreOf(B1198InstallCoordinator::STEPS,B1198InstallCoordinator::DIGESTS);
check($checkPreOf(B1163InstallCoordinator::STEPS,B1163InstallCoordinator::DIGESTS),'AFTER_THE_REAL_B1161_EVERY_PRE_DIGEST_OF_THE_B1163_PLAN_HOLDS_THE_TREE_IS_COMMIT_FFFD817F');
// The host shape B1163 met (Report1131): the B1162 HOLD of Report1129, as an explicit CI double: ~/.ald1n-b1162-state with its pointer, a state in ROLLBACK_INCOMPLETE, a free
// operator.lock, and ONE report 1129-B1162-INSTALLER-*.md whose last B1162_FINAL is HOLD_ROLLBACK_INCOMPLETE. The files are the B1161 bytes (checked just above).
$id1162=bin2hex(random_bytes(16));
$seed1162=static function(string $phase)use($private1162,$id1162):void{
    if(!is_dir($private1162.'/'.$id1162))mkdir($private1162.'/'.$id1162,0700,true);chmod($private1162,0700);
    file_put_contents($private1162.'/current.json',json_encode(['schemaVersion'=>1,'kind'=>'B1162','private'=>$private1162.'/'.$id1162,'id'=>$id1162],JSON_UNESCAPED_SLASHES));
    file_put_contents($private1162.'/'.$id1162.'/state.json',json_encode(['schemaVersion'=>1,'kind'=>'B1162','id'=>$id1162,'phase'=>$phase],JSON_UNESCAPED_SLASHES));
    if(!is_file($private1162.'/operator.lock'))touch($private1162.'/operator.lock');
};
$seed1162('ROLLBACK_INCOMPLETE');
$report1129=$root.'/docs/operations/1129-B1162-INSTALLER-20261129-213000.md';$report1129Bytes="B1162 fixture report (CI double of the shape of Report1129)\nB1162_PHASE=\"ACCEPTANCE_INTENT\"\nINSTALL_OR_ACCEPTANCE_FAILED=\"OVERLAY_OPCACHE_STATUS_UNAVAILABLE\"\nB1162_PHASE=\"ROLLBACK_INCOMPLETE\"\nB1162_FINAL=HOLD_ROLLBACK_INCOMPLETE\nEXIT=2\n";
file_put_contents($report1129,$report1129Bytes);
check(B1198InstallCoordinator::b1162ReportFacts($report1129Bytes)===['final'=>'HOLD_ROLLBACK_INCOMPLETE','phase'=>'ROLLBACK_INCOMPLETE'],'REPORT1129_DOUBLE_IS_A_TERMINAL_HOLD');
// 5q. The real B1163 coordinator installs its overlay (the 16 files of 0958f2f2) with the shop ON over that shape; its output becomes Report1131, the chain predecessor of THIS rollout.
// The tree is then the 8666-file tree of commit 0958f2f2; the database has 80 ran.
$cfg1163=$base.'/run1163.json';file_put_contents($cfg1163,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1163,'pointer'=>$private1163.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1161ReportSHA256'=>$pin1161['report'],'b1161StateId'=>$pin1161['state'],'expectedRoutes'=>$pin1161['routes'],'expectedRoutesAfter'=>$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1163-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1163.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1163,$e1163]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1163.'/fixture-run.php',$cfg1163]);echo "----- B1163 RUN rc=$rc -----\n".$o1163.($e1163!==''?"\nSTDERR=".substr($e1163,-2000)."\n":'');
check($rc===0&&lastRaw($o1163,'B1163_FINAL')===B1163InstallCoordinator::FINAL_PASS,'REAL_B1163_INSTALLED');
$report1131=$root.'/docs/operations/1131-B1163-INSTALLER-20261130-190946.md';file_put_contents($report1131,"B1163 fixture report\n".$o1163."EXIT=0\nREPORT=".$report1131."\n");
check(B1198InstallCoordinator::b1163Facts((string)file_get_contents($report1131),$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1131_TERMINAL_PASS');
$ptr1163=json_decode((string)file_get_contents($private1163.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1163=lastLine($o1163,'ROUTES_CHECK');
$pin1163=['report'=>hash_file('sha256',$report1131),'state'=>$ptr1163['id'],'routes'=>$routes1163['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1163['state'])===1&&is_int($pin1163['routes'])&&$pin1163['routes']===$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1163_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1163_SERVED');
check($checkPreOf(B1164InstallCoordinator::STEPS,B1164InstallCoordinator::DIGESTS),'AFTER_THE_REAL_B1163_EVERY_PRE_DIGEST_OF_THE_B1164_PLAN_HOLDS_THE_TREE_IS_COMMIT_0958F2F2');
// The host shape B1198 meets (Reports 1129 to 1131): the B1162 state ROLLED_BACK and a second B1162 HOLD report 1130 (HOLD_ROLLED_BACK_OLD_STATE_VERIFIED). Every B1198 run of
// this fixture meets this shape; case 23 changes one part of it at a time.
$seed1162('ROLLED_BACK');
$report1130=$root.'/docs/operations/1130-B1162-INSTALLER-20261130-153904.md';$report1130Bytes="B1162 fixture report (CI double of the shape of Report1130)\nB1162_PHASE=\"ROLLBACK_INTENT\"\nB1162_PHASE=\"ROLLED_BACK\"\nB1162_FINAL=HOLD_ROLLED_BACK_OLD_STATE_VERIFIED\nEXIT=2\n";
file_put_contents($report1130,$report1130Bytes);
check(B1198InstallCoordinator::b1162ReportFacts($report1130Bytes)===['final'=>'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED','phase'=>'ROLLED_BACK'],'REPORT1130_DOUBLE_IS_A_TERMINAL_HOLD');
$results['chain']+=['b1163'=>'REAL_PASS_REPORT1131','fixtureRouteCountB1163'=>$pin1163['routes'],'b1162'=>'STATE_ROLLED_BACK_AND_REPORTS_1129_1130_HOLD_PRESENT_FOR_THE_B1164_RUN_AND_EVERY_B1198_RUN'];
// 5r. The real B1164 coordinator installs its overlay (the 35 files of 1d4e2d2a, the two config files excluded) with the shop ON over that shape; its output becomes Report1132,
// the chain predecessor of B1165. The tree is then the 8667-file tree of 1d4e2d2a except config/database.php (8e84) and config/release.php (39ff).
$cfg1164=$base.'/run1164.json';file_put_contents($cfg1164,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1164,'pointer'=>$private1164.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1163ReportSHA256'=>$pin1163['report'],'b1163StateId'=>$pin1163['state'],'expectedRoutes'=>$pin1163['routes'],'expectedRoutesAfter'=>$pin1163['routes']+(B1164Payload::ROUTES_AFTER-B1164Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1164-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1164.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1164,$e1164]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1164.'/fixture-run.php',$cfg1164]);echo "----- B1164 RUN rc=$rc -----\n".$o1164.($e1164!==''?"\nSTDERR=".substr($e1164,-2000)."\n":'');
check($rc===0&&lastRaw($o1164,'B1164_FINAL')===B1164InstallCoordinator::FINAL_PASS,'REAL_B1164_INSTALLED');
$report1132=$root.'/docs/operations/1132-B1164-INSTALLER-20261201-120000.md';file_put_contents($report1132,"B1164 fixture report\n".$o1164."EXIT=0\nREPORT=".$report1132."\n");
check(B1165InstallCoordinator::b1164Facts((string)file_get_contents($report1132),$pin1163['routes']+(B1164Payload::ROUTES_AFTER-B1164Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1132_TERMINAL_PASS');
$ptr1164=json_decode((string)file_get_contents($private1164.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1164=lastLine($o1164,'ROUTES_CHECK');
$pin1164=['report'=>hash_file('sha256',$report1132),'state'=>$ptr1164['id'],'routes'=>$routes1164['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1164['state'])===1&&is_int($pin1164['routes'])&&$pin1164['routes']===$pin1163['routes']+(B1164Payload::ROUTES_AFTER-B1164Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1164_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1164_SERVED');
check($checkPreOf(B1165InstallCoordinator::STEPS,B1165InstallCoordinator::DIGESTS),'AFTER_THE_REAL_B1164_EVERY_PRE_DIGEST_OF_THE_B1165_PLAN_HOLDS_THE_TREE_IS_COMMIT_1D4E2D2A_WITH_THE_OLD_CONFIG');
$results['chain']+=['b1164'=>'REAL_PASS_REPORT1132','fixtureRouteCountB1164'=>$pin1164['routes']];
// 5s. The real B1165 coordinator installs its overlay (the 98 files of 33375c57 over 1d4e2d2a, the two config files with their pinned digests, its migrations) with the shop ON over that
// shape; its output becomes Report1134 (the predecessor of B1166). The tree is then the 8672-file tree of commit 33375c57. No report 1133 is written: no gate of B1165 or
// B1198 reads one (the host's 1133 is a second B1164 report outside both patterns).
$cfg1165=$base.'/run1165.json';file_put_contents($cfg1165,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1165,'pointer'=>$private1165.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1164ReportSHA256'=>$pin1164['report'],'b1164StateId'=>$pin1164['state'],'expectedRoutes'=>$pin1164['routes'],'expectedRoutesAfter'=>$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1165-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1165.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1165,$e1165]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1165.'/fixture-run.php',$cfg1165]);echo "----- B1165 RUN rc=$rc -----\n".$o1165.($e1165!==''?"\nSTDERR=".substr($e1165,-2000)."\n":'');
check($rc===0&&lastRaw($o1165,'B1165_FINAL')===B1165InstallCoordinator::FINAL_PASS,'REAL_B1165_INSTALLED');
$report1134=$root.'/docs/operations/1134-B1165-INSTALLER-20261206-231728.md';file_put_contents($report1134,"B1165 fixture report\n".$o1165."EXIT=0\nREPORT=".$report1134."\n");
check(B1198InstallCoordinator::b1165Facts((string)file_get_contents($report1134),$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1134_TERMINAL_PASS');
$ptr1165=json_decode((string)file_get_contents($private1165.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1165=lastLine($o1165,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1134),'state'=>$ptr1165['id'],'routes'=>$routes1165['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1165_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1165_SERVED');
$pin1165=$pin;
// 5t. The real B1166 coordinator installs its overlay (the 126 files of 17918c4a over 33375c57: composer.lock and the 125 Laravel 13.44.1 vendor bytes) with the shop ON over that shape; its output becomes Report1135,
// the chain predecessor of THIS rollout. The tree is then the 8686-file tree of commit 17918c4a. No report 1136 is written: nothing reads one before this rollout writes it.
$cfg1166=$base.'/run1166.json';file_put_contents($cfg1166,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1166,'pointer'=>$private1166.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1165ReportSHA256'=>$pin1165['report'],'b1165StateId'=>$pin1165['state'],'expectedRoutes'=>$pin1165['routes'],'expectedRoutesAfter'=>$pin1165['routes']+(B1166Payload::ROUTES_AFTER-B1166Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1166-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1166.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1166,$e1166]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1166.'/fixture-run.php',$cfg1166]);echo "----- B1166 RUN rc=$rc -----\n".$o1166.($e1166!==''?"\nSTDERR=".substr($e1166,-2000)."\n":'');
check($rc===0&&lastRaw($o1166,'B1166_FINAL')===B1166InstallCoordinator::FINAL_PASS,'REAL_B1166_INSTALLED');
$report1135=$root.'/docs/operations/1135-B1166-INSTALLER-20261209-082927.md';file_put_contents($report1135,"B1166 fixture report\n".$o1166."EXIT=0\nREPORT=".$report1135."\n");
check(B1198InstallCoordinator::b1166Facts((string)file_get_contents($report1135),$pin1165['routes']+(B1166Payload::ROUTES_AFTER-B1166Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1135_TERMINAL_PASS');
$ptr1166=json_decode((string)file_get_contents($private1166.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1166=lastLine($o1166,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1135),'state'=>$ptr1166['id'],'routes'=>$routes1166['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1165['routes']+(B1166Payload::ROUTES_AFTER-B1166Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1166_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1166_SERVED');

// 5u. The real B1168 coordinator installs its overlay (the 129 files of the B1168 commit over 17918c4a: composer.lock and the 128 vendor/app bytes, 110 of them the webauthn-lib 5.3.18 vendor ship) with the shop ON over that shape;
// its output becomes Report1136, the chain predecessor of THIS rollout. The tree is then the 8692-file tree. No report 1137 is written: nothing reads one before this rollout writes it.
$pin1166=$pin;
$cfg1168=$base.'/run1168.json';file_put_contents($cfg1168,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1168,'pointer'=>$private1168.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1166ReportSHA256'=>$pin1166['report'],'b1166StateId'=>$pin1166['state'],'expectedRoutes'=>$pin1166['routes'],'expectedRoutesAfter'=>$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1168-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1168.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1168,$e1168]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1168.'/fixture-run.php',$cfg1168]);echo "----- B1168 RUN rc=$rc -----\n".$o1168.($e1168!==''?"\nSTDERR=".substr($e1168,-2000)."\n":'');
check($rc===0&&lastRaw($o1168,'B1168_FINAL')===B1168InstallCoordinator::FINAL_PASS,'REAL_B1168_INSTALLED');
$report1136=$root.'/docs/operations/1136-B1168-INSTALLER-20261210-091809.md';file_put_contents($report1136,"B1168 fixture report\n".$o1168."EXIT=0\nREPORT=".$report1136."\n");
check(B1198InstallCoordinator::b1168Facts((string)file_get_contents($report1136),$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1136_TERMINAL_PASS');
$ptr1168=json_decode((string)file_get_contents($private1168.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1168=lastLine($o1168,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1136),'state'=>$ptr1168['id'],'routes'=>$routes1168['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1168_RUN');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1168_SERVED');

// 5v. The real B1169 coordinator installs its overlay (the 7 files of the B1169 commit over the B1168 tree: 2 new and 5 modified application files, no vendor byte) with the shop ON over that shape; its output becomes Report1138,
// the chain predecessor of THIS rollout. The tree is then the 8694-file tree. No report 1139 is written before this rollout writes it.
$pin1168=$pin;
$cfg1169=$base.'/run1169.json';file_put_contents($cfg1169,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1169,'b1168'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1169,'pointer'=>$private1169.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1168Base'=>$private1168,'b1168ReportSHA256'=>$pin1168['report'],'b1168StateId'=>$pin1168['state'],'expectedRoutes'=>$pin1168['routes'],'expectedRoutesAfter'=>$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1169-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1169.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1169,$e1169]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1169.'/fixture-run.php',$cfg1169]);echo "----- B1169 RUN rc=$rc -----\n".$o1169.($e1169!==''?"\nSTDERR=".substr($e1169,-2000)."\n":'');
check($rc===0&&lastRaw($o1169,'B1169_FINAL')===B1169InstallCoordinator::FINAL_PASS,'REAL_B1169_INSTALLED');
$report1138=$root.'/docs/operations/1138-B1169-INSTALLER-20261211-111839.md';file_put_contents($report1138,"B1169 fixture report\n".$o1169."EXIT=0\nREPORT=".$report1138."\n");
check(B1198InstallCoordinator::b1169Facts((string)file_get_contents($report1138),$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1138_TERMINAL_PASS');
$ptr1169=json_decode((string)file_get_contents($private1169.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1169=lastLine($o1169,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1138),'state'=>$ptr1169['id'],'routes'=>$routes1169['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1169_RUN');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1169_SERVED');

// ================================================================================================================================================================================
// 5w. The host state after B1175 (Report1153), put on by hand the way the host got it: the B1169 tree, the five owner-approved deletes and two folders of B1167b, the ad feed of PR 374 merged by hand, then the files of the B1172 (18), B1173 (19), B1174, B1175 and B1177 layers
// as git blobs of their source commits (never a whole later tree: that would carry the MCP files). Their digests ARE the layer post digests and the host pins of services.php and AdFeedController.php.
// No double and no override are needed. Report1153 and the B1175 state are written by hand (the real B1167 and B1175 coordinators are not run here).
// ================================================================================================================================================================================
$gitBlob=static function(string $repo,string $rev,string $path):?string{$h=@proc_open(['git','-C',$repo,'show',$rev.':'.$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($h))return null;$out=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return proc_close($h)===0?$out:null;};
$repoRoot=dirname($tools,3);
$C1173=B1198InstallCoordinator::B1192_COMMIT;$C1172='367114449aec29bf720119c8cce9556e3e63a61e';// every later layer is read at the B1177 source commit d4f79859 (its blob is the final one; the digest check below proves it)
$blobOf=static function(string $rel,string $rev)use($gitBlob,$repoRoot):string{$b=$gitBlob($repoRoot,$rev,'apps/cms/current/'.$rel);check(is_string($b)&&$b!=='','GIT_BLOB_THE_CHECKOUT_NEEDS_FULL_HISTORY:'.$rel);return $b;};
$hostPins=B1198InstallCoordinator::HOST_ADOPTED+B1198InstallCoordinator::HOST_ADOPTED_NEW;
$provRel='app/Providers/AppServiceProvider.php';$routesRel='routes/web.php';$servicesRel='config/services.php';$feedServiceRel='app/Services/AdFeedService.php';$feedControllerRel='app/Http/Controllers/AdFeedController.php';
check(array_keys($hostPins)===[$provRel,$routesRel,$servicesRel,$feedServiceRel,$feedControllerRel],'THE_FIVE_BASELINE_PATHS');
$final=[];foreach(B1198Payload::B1172_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1172];foreach(B1198Payload::B1173_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1174_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1175_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1176_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1177_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1179_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1180_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1181_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1182_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1183_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1184_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1185_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1186_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1187_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1188_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1189_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1190_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1191_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];foreach(B1198Payload::B1192_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1173];
foreach($hostPins as $rel=>$pinDigest)if(!isset($final[$rel]))$final[$rel]=[$pinDigest,$C1173];
// The B1193 layer (PR 516, Report1166), the B1195 (PR 524, Report1168), B1196 (PR 532, Report1170) and B1197 (PR 534, 536, 538, Report1171) layers: git blobs of their source commits; a later layer overrides an older one of the same path.
$C1193=B1198InstallCoordinator::B1193_COMMIT;foreach(B1198Payload::B1193_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1193];
$C1195=B1198InstallCoordinator::B1195_COMMIT;foreach(B1198Payload::B1195_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1195];
$C1196=B1198InstallCoordinator::B1196_COMMIT;foreach(B1198Payload::B1196_LAYER as $p=>[$unusedPre,$z])$final[$p]=[$z,$C1196];
// B1197 wrote the lock and vendor bytes (put on below from the CI build) and deleted the old badge, which therefore is never written.
$C1197=B1198InstallCoordinator::B1197_COMMIT;foreach(B1198Payload::B1197_LAYER as $p=>[$unusedPre,$z]){if($p==='composer.lock'||str_starts_with($p,'vendor/'))continue;if($z===null)unset($final[$p]);else $final[$p]=[$z,$C1197];}
check(count(B1198Payload::B1172_LAYER)===18&&count(B1198Payload::B1173_LAYER)===19&&count(B1198Payload::B1174_LAYER)===27&&count(B1198Payload::B1175_LAYER)===75&&count(B1198Payload::B1176_LAYER)===16&&count(B1198Payload::B1177_LAYER)===33&&count(B1198Payload::B1179_LAYER)===16&&count(B1198Payload::B1180_LAYER)===6&&count(B1198Payload::B1181_LAYER)===8&&count(B1198Payload::B1182_LAYER)===4&&count(B1198Payload::B1183_LAYER)===9&&count(B1198Payload::B1184_LAYER)===19&&count(B1198Payload::B1185_LAYER)===2&&count(B1198Payload::B1186_LAYER)===7&&count(B1198Payload::B1187_LAYER)===1&&count(B1198Payload::B1188_LAYER)===20&&count(B1198Payload::B1189_LAYER)===7&&count(B1198Payload::B1190_LAYER)===3&&count(B1198Payload::B1191_LAYER)===5&&count(B1198Payload::B1192_LAYER)===28&&count(B1198Payload::B1193_LAYER)===9&&count(B1198Payload::B1195_LAYER)===2&&count(B1198Payload::B1196_LAYER)===24&&count(B1198Payload::B1197_LAYER)===126,'THE_LAYERS_ARE_THE_PINNED_FILE_SETS');
// The written set is every path of the earlier layers plus the B1197 application files, without what B1197 deleted (compared by name, both ways).
$written=[];$gone=[];foreach(B1198Payload::B1197_LAYER as $p=>[$unusedPre,$z]){if($p==='composer.lock'||str_starts_with($p,'vendor/'))continue;if($z===null)$gone[]=$p;else $written[]=$p;}
$expected=array_values(array_diff(array_unique(array_merge(array_keys(B1198Payload::B1172_LAYER),array_keys(B1198Payload::B1173_LAYER),array_keys(B1198Payload::B1174_LAYER),array_keys(B1198Payload::B1175_LAYER),array_keys(B1198Payload::B1176_LAYER),array_keys(B1198Payload::B1177_LAYER),array_keys(B1198Payload::B1179_LAYER),array_keys(B1198Payload::B1180_LAYER),array_keys(B1198Payload::B1181_LAYER),array_keys(B1198Payload::B1182_LAYER),array_keys(B1198Payload::B1183_LAYER),array_keys(B1198Payload::B1184_LAYER),array_keys(B1198Payload::B1185_LAYER),array_keys(B1198Payload::B1186_LAYER),array_keys(B1198Payload::B1187_LAYER),array_keys(B1198Payload::B1188_LAYER),array_keys(B1198Payload::B1189_LAYER),array_keys(B1198Payload::B1190_LAYER),array_keys(B1198Payload::B1191_LAYER),array_keys(B1198Payload::B1192_LAYER),array_keys(B1198Payload::B1193_LAYER),array_keys(B1198Payload::B1195_LAYER),array_keys(B1198Payload::B1196_LAYER),array_keys($hostPins),$written)),$gone));$actual=array_keys($final);sort($expected);sort($actual);
check($actual===$expected,'THE_WRITTEN_SET_IS_THE_UNION_OF_THE_LAYERS');
// MANIFEST-SHA256.txt is a host file outside the runtime manifest that the coordinator reads (never writes): the fixture writes the pinned bytes (git commit 8a776f8b, the pre-Build23 integrity manifest) as a plain file.
$manifestBytes=$gitBlob($repoRoot,'8a776f8b8820f51791d990ae436c782944525eac','apps/cms/current/MANIFEST-SHA256.txt');
check(is_string($manifestBytes)&&hash('sha256',$manifestBytes)===B1198InstallCoordinator::MANIFEST_TXT_SHA256,'MANIFEST_SHA256_TXT_BYTES_FROM_GIT_HISTORY_THE_CHECKOUT_NEEDS_FULL_HISTORY');
$manifestTxt=$active.'/'.B1198InstallCoordinator::MANIFEST_TXT;check(!file_exists($manifestTxt)&&file_put_contents($manifestTxt,$manifestBytes)===strlen($manifestBytes)&&chmod($manifestTxt,0644),'MANIFEST_SHA256_TXT_PLACED_AS_A_PLAIN_FILE');
// The clean B1169 bytes of the three shared files and the premise of the fixture: services.php of the runtime is not the host pin, no feed file exists, the five B1167 files are there with their pins.
$cleanBytes=[];foreach([$provRel,$routesRel,$servicesRel] as $rel){$cleanBytes[$rel]=(string)file_get_contents($active.'/'.$rel);check($cleanBytes[$rel]!==''&&!str_contains($cleanBytes[$rel],'?>')&&hash('sha256',$cleanBytes[$rel])!==$hostPins[$rel],'THE_B1169_BYTES_ARE_NOT_THE_HOST_PIN_'.$rel);}
check(!file_exists($active.'/'.$feedServiceRel)&&!file_exists($active.'/'.$feedControllerRel),'NO_FEED_FILE_ON_THE_CLEAN_B1169_TREE');
foreach(B1198InstallCoordinator::B1167_DELETED as $rel=>$pinDelete)check(is_file($active.'/'.$rel)&&hash_file('sha256',$active.'/'.$rel)===$pinDelete,'THE_B1167_DELETE_PIN_HOLDS_ON_THE_REAL_B1169_TREE_'.$rel);
$adoptedBytes=[];foreach($final as $rel=>[$z,$rev]){$adoptedBytes[$rel]=$blobOf($rel,$rev);check(hash('sha256',$adoptedBytes[$rel])===$z,'THE_GIT_BLOB_IS_THE_LAYER_POST_DIGEST_OR_THE_HOST_PIN_'.$rel);}
$adopt=static function(array $skip=[])use($adoptedBytes,$active):void{foreach($adoptedBytes as $p=>$b)if(!in_array($p,$skip,true)){$d=dirname($active.'/'.$p);if(!is_dir($d))mkdir($d,0755,true);file_put_contents($active.'/'.$p,$b);chmod($active.'/'.$p,0644);}};
// Report1153 and the B1175 state, written by hand (the shapes the chain gate reads); the route count is the one of the post-B1197 host state (623), measured below on the fixture app after the files are in place and the audit_logs.channel migration has run.
$routes1172=B1198InstallCoordinator::B1197_ROUTES;check($routes1172===623&&B1198InstallCoordinator::B1197_TREE_FILES===8846,'B1197_ROUTES_ARE_623_AND_THE_TREE_8846');$id1172=bin2hex(random_bytes(16));
$report1144=$root.'/docs/operations/1171-B1197-INSTALLER-20261221-232751.md';
$writeChainState=static function()use($private1172,$id1172,$retained,$htaccess,$report1144,$routes1172):void{
    if(!is_dir($private1172))mkdir($private1172,0700);if(!is_dir($private1172.'/'.$id1172))mkdir($private1172.'/'.$id1172,0700);
    file_put_contents($private1172.'/'.$id1172.'/state.json',json_encode(['schemaVersion'=>1,'kind'=>'B1197','id'=>$id1172,'private'=>$private1172.'/'.$id1172,'phase'=>'INSTALLED_PASS','chain'=>['retained'=>$retained,'htaccessSHA256'=>$htaccess]],JSON_UNESCAPED_SLASHES));
    file_put_contents($private1172.'/current.json',json_encode(['schemaVersion'=>1,'kind'=>'B1197','private'=>$private1172.'/'.$id1172,'id'=>$id1172],JSON_UNESCAPED_SLASHES));
    file_put_contents($report1144,"B1197 fixture report (the host state after B1196, built by the fixture)\nB1197_FINAL=".B1198InstallCoordinator::B1197_PASS."\nB1197_STATE_DIRECTORY=".$private1172.'/'.$id1172."/state.json\nB1197_PHASE=\"INSTALLED_PASS\"\nB1197_VERIFIED=".json_encode(['verifiedFiles'=>B1198InstallCoordinator::B1197_TREE_FILES,'routeCount'=>$routes1172])."\nEXIT=0\nREPORT=".$report1144."\n");
};
$report1140=$report1144;// the chain report of this rollout (the name is kept for the gate cases below)
$pin1169=$pin;
$nothingChanged=static fn(string $o):bool=>!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_ROLLBACK=');
$blockersOf=static fn(string $o):array=>(lastLine($o,'PREFLIGHT')['blockers']??['NO_PREFLIGHT_LINE']);
// 5w0. THE CLEAN B1169 TREE (B1167b never installed on this host: the five files are still there, the three shared files are the B1169 bytes, no feed file): a HOLD, nothing changed.
[$rc,$o]=$run();
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('HOST_BASELINE_IS_THE_CLEAN_B1169_TREE_B1167B_NOT_INSTALLED',$blockersOf($o),true)&&in_array('B1167_DELETED_PATH_STILL_PRESENT',$blockersOf($o),true)&&$nothingChanged($o)&&array_filter(array_column($plan,'path'),static fn($p)=>is_file($active.'/'.$p)&&B1198InstallCoordinator::DIGESTS[$p][0]===null)===[],'THE_CLEAN_B1169_TREE_IS_A_HOLD_NOTHING_CHANGED:'.json_encode($blockersOf($o)));rmTree($private);
$results['cleanB1169Tree']='HOLD_HOST_BASELINE_IS_THE_CLEAN_B1169_TREE_NOTHING_CHANGED';
// 5w1. The deletes of B1167 and the feed merged by hand.
foreach(array_keys(B1198InstallCoordinator::B1167_DELETED) as $rel)check(unlink($active.'/'.$rel),'B1167_DELETE_'.$rel);
$folders1167=B1198InstallCoordinator::B1167_FOLDERS;usort($folders1167,static fn(string $a,string $b):int=>strlen($b)<=>strlen($a));foreach($folders1167 as $rel)check(array_values(array_diff(scandir($active.'/'.$rel)?:['x'],['.','..']))===[]&&rmdir($active.'/'.$rel),'B1167_FOLDER_REMOVED_'.$rel);
$adopt();
$measured=[];foreach(array_keys($hostPins) as $rel)$measured[$rel]=hash_file('sha256',$active.'/'.$rel);
check(array_filter(array_keys($hostPins),static fn($r)=>$measured[$r]!==$final[$r][0])===[],'THE_FIVE_BASELINE_FILES_ARE_THE_REAL_BLOBS_NO_DOUBLE');
// The B1178 layer (Report1150): composer.lock and the vendor files of the CI vendor build, put on by hand the way the host got them from B1178. Their digests ARE the layer post digests (no double on the bytes). The pre digest of a replaced composer metadata file is
// the production pin, which the CI composer build may not reproduce: such a file keeps the digest measured here and is handed to the coordinator as the pre digest of the layer (an explicit double, listed in the results).
$vendorBuild=(string)getenv('B1178_VENDOR_NEW');check($vendorBuild!==''&&is_file($vendorBuild.'/composer.lock')&&is_dir($vendorBuild.'/vendor'),'B1178_VENDOR_NEW_COMES_FROM_THE_WORKFLOW');
$measuredPre=[];$vendorNew=0;
foreach(B1198Payload::B1178_LAYER as $vp=>[$vPre,$vPost]){
    $vSrc=$vendorBuild.'/'.$vp;$vDst=$active.'/'.$vp;check(is_file($vSrc)&&hash_file('sha256',$vSrc)===$vPost,'THE_CI_VENDOR_BUILD_HOLDS_THE_B1178_POST_DIGEST_'.$vp);
    if($vPre===null){check(!file_exists($vDst)&&!is_link($vDst),'THE_NEW_B1178_PATH_IS_ABSENT_'.$vp);$vendorNew++;}
    else{$have=is_file($vDst)?hash_file('sha256',$vDst):null;check($have!==null,'THE_REPLACED_B1178_FILE_EXISTS_'.$vp);if($have!==$vPre)$measuredPre[$vp]=$have;}
    if(!is_dir(dirname($vDst)))mkdir(dirname($vDst),0755,true);check(copy($vSrc,$vDst)&&chmod($vDst,0644)&&hash_file('sha256',$vDst)===$vPost,'THE_B1178_FILE_IS_PUT_ON_'.$vp);
}
check($vendorNew===15,'THE_B1178_LAYER_ADDS_15_NEW_VENDOR_FILES:'.$vendorNew);
check(array_diff(array_keys($measuredPre),['vendor/composer/autoload_classmap.php','vendor/composer/autoload_psr4.php','vendor/composer/autoload_static.php','vendor/composer/installed.php','vendor/composer/installed.json'])===[],'ONLY_THE_COMPOSER_METADATA_MAY_DIFFER_FROM_THE_PRODUCTION_PRE_DIGESTS_OF_THE_B1178_LAYER:'.json_encode(array_keys($measuredPre)));
if($measuredPre!==[])$hostOverrides['adoptedPins']=$hostPins+$measuredPre;
// The real channel migration of the B1175 layer runs now (the host did it): 81 ran. The route count of the fixture app with the B1197 host state routes in place is the production one (623): measured with the application's own route list.
$artisan(['migrate','--force']);
$routesMeasured=count(json_decode($artisan(['route:list','--json']),true,512,JSON_THROW_ON_ERROR));check($routesMeasured===$routes1172,'THE_FIXTURE_APP_HAS_THE_623_ROUTES_OF_THE_B1197_HOST_STATE:'.$routesMeasured);
// The B1194 layer (PR 520, Report1167): composer.lock and the vendor files of the CI vendor build, put on the B1178 tree the way the host got them from B1194. Their digests ARE the layer post digests; every replaced file must start at the layer pre digest, else only composer metadata may differ (B1178 measured it above).
$vendorBuild94=(string)getenv('B1194_VENDOR_NEW');check($vendorBuild94!==''&&is_file($vendorBuild94.'/composer.lock')&&is_dir($vendorBuild94.'/vendor'),'B1194_VENDOR_NEW_COMES_FROM_THE_WORKFLOW');
$vendorNew94=0;$differs94=[];
foreach(B1198Payload::B1194_LAYER as $vp=>[$vPre,$vPost]){
    $vSrc=$vendorBuild94.'/'.$vp;$vDst=$active.'/'.$vp;check(is_file($vSrc)&&hash_file('sha256',$vSrc)===$vPost,'THE_CI_VENDOR_BUILD_HOLDS_THE_B1194_POST_DIGEST_'.$vp);
    if($vPre===null){check(!file_exists($vDst)&&!is_link($vDst),'THE_NEW_B1194_PATH_IS_ABSENT_'.$vp);$vendorNew94++;}
    else{$have=is_file($vDst)?hash_file('sha256',$vDst):null;check($have!==null,'THE_REPLACED_B1194_FILE_EXISTS_'.$vp);if($have!==$vPre)$differs94[]=$vp;}
    if(!is_dir(dirname($vDst)))mkdir(dirname($vDst),0755,true);check(copy($vSrc,$vDst)&&chmod($vDst,0644)&&hash_file('sha256',$vDst)===$vPost,'THE_B1194_FILE_IS_PUT_ON_'.$vp);
}
check($vendorNew94===27,'THE_B1194_LAYER_ADDS_27_NEW_VENDOR_FILES:'.$vendorNew94);
check(array_diff($differs94,['composer.lock','vendor/composer/autoload_classmap.php','vendor/composer/autoload_psr4.php','vendor/composer/autoload_static.php','vendor/composer/installed.php','vendor/composer/installed.json'])===[],'ONLY_COMPOSER_METADATA_MAY_DIFFER_FROM_THE_B1194_PRE_DIGESTS:'.json_encode($differs94));
// The B1197 vendor layer: composer.lock and the vendor files of the CI build of the new lock, put on the B1194 tree the way the host got them from B1197.
$vendorBuild97=(string)getenv('B1197_VENDOR_NEW');check($vendorBuild97!==''&&is_file($vendorBuild97.'/composer.lock')&&is_dir($vendorBuild97.'/vendor'),'B1197_VENDOR_NEW_COMES_FROM_THE_WORKFLOW');
$vendorNew97=0;$differs97=[];
foreach(B1198Payload::B1197_LAYER as $vp=>[$vPre,$vPost]){
    if($vp!=='composer.lock'&&!str_starts_with($vp,'vendor/'))continue;
    $vSrc=$vendorBuild97.'/'.$vp;$vDst=$active.'/'.$vp;check(is_file($vSrc)&&hash_file('sha256',$vSrc)===$vPost,'THE_CI_VENDOR_BUILD_HOLDS_THE_B1197_POST_DIGEST_'.$vp);
    if($vPre===null){check(!file_exists($vDst)&&!is_link($vDst),'THE_NEW_B1197_PATH_IS_ABSENT_'.$vp);$vendorNew97++;}
    else{$have=is_file($vDst)?hash_file('sha256',$vDst):null;check($have!==null,'THE_REPLACED_B1197_FILE_EXISTS_'.$vp);if($have!==$vPre)$differs97[]=$vp;}
    if(!is_dir(dirname($vDst)))mkdir(dirname($vDst),0755,true);check(copy($vSrc,$vDst)&&chmod($vDst,0644)&&hash_file('sha256',$vDst)===$vPost,'THE_B1197_FILE_IS_PUT_ON_'.$vp);
}
check($vendorNew97===8,'THE_B1197_LAYER_ADDS_8_NEW_VENDOR_FILES:'.$vendorNew97);
check(array_diff($differs97,['composer.lock','vendor/composer/autoload_classmap.php','vendor/composer/autoload_static.php','vendor/composer/installed.php','vendor/composer/installed.json'])===[],'ONLY_COMPOSER_METADATA_MAY_DIFFER_FROM_THE_B1197_PRE_DIGESTS:'.json_encode($differs97));
check(!file_exists($active.'/resources/ig/cpu/intel-core-i5.png'),'THE_BADGE_B1197_DELETED_IS_ABSENT');
$writeChainState();$pin=['report'=>hash_file('sha256',$report1144),'state'=>$id1172,'routes'=>$routes1172];
check(B1198InstallCoordinator::b1197Facts((string)file_get_contents($report1144),$routes1172)['phase']==='INSTALLED_PASS','REPORT1149_TERMINAL_PASS');
$tree=static function()use($plan,$active):string{$pre=true;$inst=true;foreach($plan as $s){$t=$active.'/'.$s['path'];$sha=is_file($t)?hash_file('sha256',$t):null;$pre=$pre&&$sha===$s['preSHA256'];$inst=$inst&&$sha===$s['payloadSHA256'];}return $pre?'PRE':($inst?'INSTALLED':'MIXED');};
$checkPre=static function()use($plan,$active):bool{foreach($plan as $s){$t=$active.'/'.$s['path'];if((is_file($t)?hash_file('sha256',$t):null)!==$s['preSHA256'])return false;}return true;};
check($checkPre()&&$tree()==='PRE','THE_FIXTURE_TREE_IS_THE_POST_B1197_HOST_STATE');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302&&$status('/ig/NEPOSTOJECI/1.jpg')===404,'POST_B1175_BASELINE_SERVED');
$results['hostBaselineBuilt']=['deletes'=>count(B1198InstallCoordinator::B1167_DELETED),'folders'=>count($folders1167),'realBlobs'=>array_keys($adoptedBytes),'doubles'=>'NONE','fixtureRouteCount'=>$routes1172,'report'=>'1171_WRITTEN_BY_HAND'];

// On the post-B1197 baseline every pre digest of the B1198 plan holds (both replaced services at their layer digests), Laravel 13.47.0, webauthn-lib 5.3.18, symfony/polyfill-time 1.42.0, the packages and composer.lock of B1194.
$frameworkVersion=static fn():string=>sh(['php','-d','opcache.enable=0',$active.'/artisan','--version','--no-ansi'],$active);
$pkgVersion=static function(string $name)use($active):string{$j=json_decode((string)file_get_contents($active.'/vendor/composer/installed.json'),true,512,JSON_THROW_ON_ERROR);foreach($j['packages'] as $p)if($p['name']===$name)return ltrim((string)$p['version'],'v');return 'ABSENT';};
$autoloadFiles=['composer.lock','vendor/composer/installed.json','vendor/composer/installed.php','vendor/composer/autoload_classmap.php','vendor/composer/autoload_static.php','vendor/composer/autoload_psr4.php'];
$autoloadDigestsOf=static function(array $files)use($active):array{$o=[];foreach($files as $x)$o[$x]=is_file($active.'/'.$x)?hash_file('sha256',$active.'/'.$x):'ABSENT';return $o;};
$autoloadDigests=static fn():array=>$autoloadDigestsOf($autoloadFiles);
$autoloadBefore=$autoloadDigests();
check($checkPre()&&!in_array('ABSENT',$autoloadBefore,true)&&$autoloadBefore['composer.lock']===B1198Payload::B1197_LAYER['composer.lock'][1]&&str_contains($frameworkVersion(),'13.47.0')&&$pkgVersion('laravel/framework')==='13.47.0'&&$pkgVersion('symfony/polyfill-time')==='1.42.0'&&$pkgVersion('web-auth/webauthn-lib')==='5.3.18'&&$pkgVersion('guzzlehttp/guzzle')==='7.19.2'&&$pkgVersion('nesbot/carbon')==='3.17.0'&&$pkgVersion('league/commonmark')==='2.12.1'&&$pkgVersion('nette/utils')==='4.1.7'&&$pkgVersion('symfony/http-foundation')==='8.2.2','ON_THE_B1197_BASELINE_EVERY_PRE_DIGEST_OF_THE_B1198_PLAN_HOLDS_THE_VENDOR_IS_FRAMEWORK_13_47_0:'.$frameworkVersion());
$strayTemps=static function()use($plan,$active):array{$d=[];foreach($plan as $s)$d[dirname($active.'/'.$s['path'])]=true;$out=[];foreach(array_keys($d) as $dir)foreach(glob($dir.'/.*.b1198-*.tmp')?:[] as $x)$out[]=substr($x,strlen($active)+1);return $out;};
$vendorPre=static fn():bool=>$autoloadDigests()===$autoloadBefore&&str_contains($frameworkVersion(),'13.47.0')&&$pkgVersion('symfony/polyfill-time')==='1.42.0';
$results['chain']+=['b1165'=>'REAL_PASS_REPORT1134','b1166'=>'REAL_PASS_REPORT1135','b1168'=>'REAL_PASS_REPORT1136','b1169'=>'REAL_PASS_REPORT1138','b1194'=>'VENDOR_AND_APPLICATION_LAYERS','b1195'=>'LAYER','b1196'=>'LAYER','b1197'=>'HAND_BUILT_REPORT1171_AND_STATE','fixtureRouteCountB1197'=>$pin['routes'],'vendorPre'=>['framework'=>$frameworkVersion(),'webauthn'=>$pkgVersion('web-auth/webauthn-lib'),'autoload'=>$autoloadBefore,'measuredPreOfTheB1178Layer'=>array_keys($measuredPre),'metadataDifferingBeforeB1194'=>$differs94]];

// ================================================================================================================================================================================
// B1198 proper: 17 steps (PR 540 and 541), no migration.
// The tree is the 8846-file host state after B1197 (Report1171), 623 routes, 81 migrations, the shop is ON; the install makes 8855 files and 624 routes.
// ================================================================================================================================================================================
$f=static fn(string $rel):string=>$active.'/'.$rel;
$newList=array_column(array_values(array_filter($plan,static fn($s)=>$s['kind']==='new')),'path');
$loaderFiles=['vendor/autoload.php','vendor/composer/autoload_real.php','vendor/composer/ClassLoader.php','vendor/composer/InstalledVersions.php','vendor/composer/autoload_files.php','vendor/composer/LICENSE'];
$bootstrapCache=['bootstrap/cache/services.php','bootstrap/cache/packages.php'];
$watch=array_values(array_unique(array_merge(array_column($plan,'path'),[$servicesRel,$feedControllerRel,$routesRel,$provRel,B1198InstallCoordinator::MANIFEST_TXT],$loaderFiles,$bootstrapCache,$autoloadFiles)));
// A picture of everything the install could touch: per path the sha256, ABSENT or LINK. Equal pictures = nothing changed.
$snap=static function()use($watch,$active):array{$o=[];foreach($watch as $p){$t=$active.'/'.$p;clearstatcache(true,$t);$o[$p]=is_link($t)?'LINK':(is_file($t)?hash_file('sha256',$t):'ABSENT');}return $o;};
$before=$snap();
check(array_values(array_intersect(array_keys(array_filter($before,static fn($v)=>$v==='ABSENT')),$newList))===$newList&&count($newList)===B1198Payload::NEW_FILES&&!in_array('LINK',$before,true),'THE_PICTURE_BEFORE_HAS_EVERY_NEW_PATH_ABSENT_AND_NO_LINK');
$preBytes=[];foreach(array_merge([$provRel,$routesRel,$feedServiceRel,$servicesRel,$feedControllerRel],array_column(array_values(array_filter($plan,static fn($s)=>$s['kind']!=='new')),'path')) as $rel)$preBytes[$rel]=(string)file_get_contents($active.'/'.$rel);
$bytesBack=static function()use($preBytes,$active):bool{foreach($preBytes as $rel=>$b)if((string)@file_get_contents($active.'/'.$rel)!==$b)return false;return true;};
// The directories the install has to create (parents of new files that do not exist yet): a rollback must remove them again.
$newDirs=[];foreach($newList as $p){for($d=dirname($p);$d!=='.'&&$d!==''&&!is_dir($active.'/'.$d);$d=dirname($d))$newDirs[$d]=true;}$newDirs=array_keys($newDirs);
$dirsGone=static fn():bool=>array_filter($newDirs,static fn($d)=>file_exists($active.'/'.$d)||is_link($active.'/'.$d))===[];
// The database facts this payload must never change: the migrations table (81 rows, the channel migration among them) and the nullable audit_logs.channel column of the B1175 layer.
$dbFacts=static function()use($pdo):array{$db=$pdo();return ['ran'=>(int)$db->query('SELECT COUNT(*) FROM migrations')->fetchColumn(),'channelColumn'=>(int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='".DB."' AND TABLE_NAME='audit_logs' AND COLUMN_NAME='channel'")->fetchColumn(),'migrationRows'=>(int)$db->query("SELECT COUNT(*) FROM migrations WHERE migration='2026_12_14_000001_add_channel_to_audit_logs'")->fetchColumn()];};
$dbBefore=$dbFacts();check($dbBefore===['ran'=>81,'channelColumn'=>1,'migrationRows'=>1]&&B1198InstallCoordinator::RAN===81&&B1198InstallCoordinator::RAN_AFTER===81,'THE_FIXTURE_DATABASE_IS_THE_POST_B1175_SCHEMA_81_RAN_WITH_THE_CHANNEL_COLUMN:'.json_encode($dbBefore));
$reset=static function()use($private,$secrets,$faultLog,$stepLog,$logDir,$artisan,$tree,$status,$switches,$envFile,$envOriginal):void{
    rmTree($private);foreach(array_merge([$secrets,$faultLog,$stepLog],array_values($switches),glob($logDir.'/laravel*.log')?:[]) as $x)if(file_exists($x))unlink($x);file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','');file_put_contents($envFile,$envOriginal);$artisan(['cache:clear']);
    check($tree()==='PRE','RESET_TREE_PRE');sleep(3);check($status('/login')===200,'RESET_WARM_LOGIN');
};
$allSteps=static fn():array=>['GROUP_DONE_A'=>['stepSmoke'],'GROUP_DONE_B'=>['stepSmoke'],'GROUP_DONE_C'=>['stepSmoke'],'GROUP_DONE_E'=>['stepSmoke'],'GROUP_DONE_F'=>['stepSmoke'],'AFTER_INVALIDATE'=>['stepSmoke']];
$stateNow=static function()use($private):array{$p=json_decode((string)file_get_contents($private.'/current.json'),true,8,JSON_THROW_ON_ERROR);return json_decode((string)file_get_contents($p['private'].'/state.json'),true,512,JSON_THROW_ON_ERROR);};
$stepRows=static fn():array=>array_map(static fn($l)=>json_decode($l,true),array_values(array_filter(explode("\n",(string)@file_get_contents($stepLog)))));
$igListed=static fn():bool=>preg_match('/^ig:slides(\s|$)/m',$artisan(['list','--raw']))===1;
$adsListed=static fn():bool=>preg_match('/^ads:sync(\s|$)/m',$artisan(['list','--raw']))===1;
$conflictNow=(new DateTimeImmutable('2026-11-11 02:10:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
check($igListed()&&$adsListed(),'THE_IG_AND_ADS_COMMANDS_ARE_LISTED_ON_THE_B1197_BASELINE');check($status('/brisanje-naloga')===200,'BEFORE_THE_INSTALL_THE_ACCOUNT_DELETION_PAGE_SERVES_200');
$mcpListed=static fn(string $c):bool=>preg_match('/^'.preg_quote($c,'/').'(\s|$)/m',$artisan(['list','--raw']))===1;
$mcpPost=static fn(array $h=[]):int=>B1198FixtureWeb::get(PORT,'/mcp',array_merge(['Content-Type: application/json'],$h),'{"jsonrpc":"2.0","id":1,"method":"ping"}')['status'];
$envSha=static fn():string=>hash_file('sha256',$envFile);$envShaBefore=$envSha();
check($mcpListed('mcp:token')&&$mcpListed('mcp:revoke')&&$status('/mcp')===404&&$mcpPost()!==200,'BEFORE_THE_INSTALL_THE_MCP_COMMANDS_ARE_THE_BASELINE_AND_MCP_ANSWERS_404');
check($mcpListed('app:shipment-overdue-reminders')&&$status('/api/v1/admin/orders/shipping-summary')===401,'THE_REMINDER_COMMAND_AND_THE_SUMMARY_ROUTE_OF_B1193_ARE_ON_THE_BASELINE');
$payloadOf=static fn(string $rel):string=>$plan[$idx($rel)]['payload'];
$flip=static function(string $file):void{$b=(string)file_get_contents($file);$k=intdiv(strlen($b),2);$b[$k]=chr(ord($b[$k])^1);file_put_contents($file,$b);};
$payloadsIntact=static function()use($plan):bool{foreach($plan as $s)if($s['payload']!==null&&hash_file('sha256',$s['payload'])!==$s['payloadSHA256'])return false;return true;};
check($payloadsIntact(),'THE_PAYLOAD_MEMBERS_ARE_INTACT_BEFORE_THE_CASES');
$loaderBeforeInstall=$autoloadDigestsOf($loaderFiles);

// 6. A route cache present: the preflight HOLDs; the cache is never touched.
$artisan(['route:cache']);$cacheBefore=$routeCacheSHA();check($cacheBefore!==null,'ROUTE_CACHE_CREATED');$reset();
[$rc,$o]=$run();
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('ROUTE_CACHE_PRESENT_NOTHING_CHANGED',$blockersOf($o),true)&&$nothingChanged($o)&&$snap()===$before&&$routeCacheSHA()===$cacheBefore,'ROUTE_CACHE_PRESENT_HOLD_UNTOUCHED');
$artisan(['route:clear']);check($routeCacheSHA()===null,'FIXTURE_ROUTE_CACHE_REMOVED');$reset();$results['routeCachePresent']='HOLD_NOTHING_CHANGED_CACHE_BYTES_UNCHANGED';
// 6a. A configuration cache present: the preflight HOLDs (the operator runs php artisan config:clear first, see the README); the cache is created and removed with the application's own commands.
$configCacheFile=$active.'/bootstrap/cache/config.php';$artisan(['config:cache']);check(is_file($configCacheFile),'CONFIG_CACHE_CREATED');$reset();
[$rc,$o]=$run();
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('CONFIG_CACHE_PRESENT',$blockersOf($o),true)&&$nothingChanged($o)&&$snap()===$before&&is_file($configCacheFile),'CONFIG_CACHE_PRESENT_HOLD_UNTOUCHED:'.json_encode($blockersOf($o)));
$artisan(['config:clear']);check(!is_file($configCacheFile),'FIXTURE_CONFIG_CACHE_REMOVED');$reset();$results['configCachePresent']='HOLD_NOTHING_CHANGED_RUN_CONFIG_CLEAR_FIRST';

// 6b. The chain gate on Report1153 (and on the B1175 state it names): every way of not being the verified B1175 PASS is a HOLD with nothing changed.
$gate=static function(string $code,string $name,array $overrides=[])use($run,$tree,$reset,$snap,$before,$nothingChanged,$blockersOf):void{
    [$rc,$o]=$run([],'install',$overrides);
    check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array($code,$blockersOf($o),true)&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'CHAIN_GATE_'.$name.':'.json_encode($blockersOf($o)));$reset();
};
$decoy1140=$root.'/docs/operations/1171-B1197-INSTALLER-20261213-230000.md';
rename($report1140,$report1140.'.moved');$gate('B1197_REPORT1171_MISSING','REPORT_1147_MISSING');
file_put_contents($decoy1140,"B1197_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");$gate('B1197_REPORT_NOT_TERMINAL_PASS','DECOY_1147_IS_NOT_A_PASS');
rename($report1140.'.moved',$report1140);$gate('B1197_REPORT1171_AMBIGUOUS','TWO_1147_REPORTS');unlink($decoy1140);
// 6b1. Report 1146 of B1175 is the known earlier HOLD (nothing changed): another number, it never satisfies the chain gate and never makes it ambiguous. The reports of the earlier layers are no gates either.
$decoy1146=$root.'/docs/operations/1146-B1175-INSTALLER-20261215-045434.md';file_put_contents($decoy1146,"B1175_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nB1175_PHASE=\"HOLD_PREFLIGHT_BLOCKED\"\nEXIT=2\n");
$decoy1147=$root.'/docs/operations/1147-B1175-INSTALLER-20261215-045611.md';file_put_contents($decoy1147,"B1175_FINAL=PASS_INSTALLED_B1175\nB1175_PHASE=\"INSTALLED_PASS\"\nEXIT=0\n");
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');
check(is_array($p)&&$p['blockers']===[]&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'REPORT_1146_THE_KNOWN_HOLD_IS_NOT_A_GATE_AND_NOT_AMBIGUOUS:'.json_encode($p['blockers']??null));$reset();
rename($report1140,$report1140.'.moved');$gate('B1197_REPORT1171_MISSING','REPORT_1147_MISSING_WITH_THE_1146_HOLD_PRESENT');rename($report1140.'.moved',$report1140);unlink($decoy1146);unlink($decoy1147);
// The HOLD report of the earlier B1167 run (1139) is another number: it never makes the chain gate ambiguous and never satisfies it. Reports 1132 to 1138 are no gates of B1198 either.
$decoy1139=$root.'/docs/operations/1139-B1167-INSTALLER-20261212-120000.md';file_put_contents($decoy1139,"B1167_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");
foreach([$report1132,$report1134,$report1135,$report1136,$report1138] as $r)rename($r,$r.'.moved');
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');
foreach([$report1132,$report1134,$report1135,$report1136,$report1138] as $r)rename($r.'.moved',$r);unlink($decoy1139);
check(is_array($p)&&preg_grep('/^(B1161_|B1163_|B1164_|B1165_|B1166_|B1167_|B1168_|B1169_)/',$p['blockers'])===[]&&$nothingChanged($o)&&$tree()==='PRE','REPORT1139_AND_THE_EARLIER_REPORTS_ARE_NOT_CHAIN_GATES_OF_B1198:'.json_encode($p['blockers']??null));$reset();
// 6b2. The two earlier B1171 runs of the same payload (the owner ran B1171 twice): report 1141 (HOLD_PREFLIGHT_BLOCKED, nothing changed) and report 1142 (HOLD_ROLLED_BACK_OLD_STATE_VERIFIED), and the private B1171 state they left (ROLLED_BACK).
// None of them is a chain gate of B1198 (its chain is Report1153 of B1175 only) and none makes the 1147 gate ambiguous; B1198 keeps its own private space and is not blocked by the closed B1171 state.
$decoy1141=$root.'/docs/operations/1141-B1171-INSTALLER-20261213-005200.md';file_put_contents($decoy1141,"B1171_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nB1171_PHASE=\"HOLD_PREFLIGHT_BLOCKED\"\nEXIT=2\n");
$decoy1142=$root.'/docs/operations/1142-B1171-INSTALLER-20261213-200900.md';file_put_contents($decoy1142,"B1171_FINAL=HOLD_ROLLED_BACK_OLD_STATE_VERIFIED\nB1171_PHASE=\"ROLLED_BACK\"\nEXIT=2\n");
$private1171=$home.'/.ald1n-b1171-state';$id1171=bin2hex(random_bytes(16));mkdir($private1171.'/'.$id1171,0700,true);
file_put_contents($private1171.'/'.$id1171.'/state.json',json_encode(['schemaVersion'=>1,'kind'=>'B1171','id'=>$id1171,'private'=>$private1171.'/'.$id1171,'phase'=>'ROLLED_BACK'],JSON_UNESCAPED_SLASHES));
file_put_contents($private1171.'/current.json',json_encode(['schemaVersion'=>1,'kind'=>'B1171','private'=>$private1171.'/'.$id1171,'id'=>$id1171],JSON_UNESCAPED_SLASHES));
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');
check(is_array($p)&&$p['blockers']===[]&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'REPORTS_1141_AND_1142_AND_THE_ROLLED_BACK_B1171_STATE_BLOCK_NOTHING:'.json_encode($p['blockers']??null));$reset();
$ptrFile=$private1171.'/current.json';$ptrOriginal=(string)file_get_contents($ptrFile);
// Not-a-gate does not mean not-an-error: the 1147 gate still works with the two decoys present (the real report moved away is missing).
rename($report1140,$report1140.'.moved');$gate('B1197_REPORT1171_MISSING','REPORT_1147_MISSING_WITH_THE_B1171_REPORTS_PRESENT');rename($report1140.'.moved',$report1140);
rmTree($private1171);unlink($decoy1141);unlink($decoy1142);
$results['b1171ReportsAndState']='1141_AND_1142_AND_THE_ROLLED_BACK_B1171_STATE_ARE_NOT_GATES_NOTHING_BLOCKED';
// No digest of Report1168 and no state id is pinned (the report did not exist when this package was written): the gate binds the report text, the live pointer and the state file. Each of these is a HOLD with nothing changed.
check(!defined('B1198InstallCoordinator::B1197_REPORT_SHA256')&&!defined('B1198InstallCoordinator::B1197_STATE_ID')&&!defined('B1198Payload::CHAIN_REPORT_SHA256')&&!defined('B1198Payload::CHAIN_STATE_ID'),'NO_DIGEST_OF_THE_REPORT_AND_NO_STATE_ID_IS_PINNED');
$reportOriginal=(string)file_get_contents($report1140);$idPath='.ald1n-b1197-state/'.$id1172.'/';check(substr_count($reportOriginal,$idPath)===1,'THE_FIXTURE_REPORT_NAMES_ITS_ONE_STATE_ID');
file_put_contents($report1140,str_replace($idPath,'.ald1n-b1197-state/',$reportOriginal));$gate('B1197_REPORT1171_DOES_NOT_NAME_ONE_STATE_ID','REPORT_NAMES_NO_STATE_ID');
file_put_contents($report1140,$reportOriginal."B1197_STATE_DIRECTORY_OTHER=".$private1172.'/'.bin2hex(random_bytes(16))."/state.json\n");$gate('B1197_REPORT1171_DOES_NOT_NAME_ONE_STATE_ID','REPORT_NAMES_TWO_STATE_IDS');
file_put_contents($report1140,str_replace($id1172,bin2hex(random_bytes(16)),$reportOriginal));$gate('B1197_STATE_ID_DIFFERS_FROM_THE_REPORT_ONE','POINTER_ID_DIFFERS_FROM_THE_REPORT_ONE');
file_put_contents($report1140,$reportOriginal);check(hash_file('sha256',$report1140)===hash('sha256',$reportOriginal),'THE_FIXTURE_REPORT_IS_RESTORED');
$stateFile=$private1172.'/'.$id1172.'/state.json';$stateOriginal=(string)file_get_contents($stateFile);check(str_contains($stateOriginal,'"phase":"INSTALLED_PASS"'),'THE_B1177_STATE_IS_INSTALLED_PASS');file_put_contents($stateFile,str_replace('"phase":"INSTALLED_PASS"','"phase":"ROLLED_BACK"',$stateOriginal));
$gate('B1197_STATE_NOT_INSTALLED_PASS','B1197_STATE_NOT_INSTALLED_PASS');file_put_contents($stateFile,$stateOriginal);
$results['chainGate']=['report1168Missing'=>'HOLD','decoy1147'=>'HOLD','report1146TheKnownHoldIsNotAGate'=>'NO_BLOCKER','report1139AndEarlierAreNotGates'=>'NO_B1161_TO_B1169_BLOCKER','noDigestPinned'=>'NO_PIN_IN_THE_CODE','twoReports'=>'HOLD','reportNamesNoStateId'=>'HOLD','reportNamesTwoStateIds'=>'HOLD','pointerIdDiffers'=>'HOLD','stateNotInstalledPass'=>'HOLD','nothingChanged'=>true];

// 6c. APP_URL exactly the pinned origin; the backup windows (02:30 and Sunday 03:10): HOLD with nothing changed. A pinned vendor file changed on the host is a HOLD that names the file.
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=https://cms.ald1n.com/',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_WITH_TRAILING_SLASH');check((string)file_get_contents($envFile)===$envOriginal,'ENV_RESTORED_BY_THE_RESET');
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=http://cms.ald1n.com',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_PLAIN_HTTP');
[$rc,$o]=$run([],'install',['fixedNow'=>$conflictNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z]+$/D',$p['blockers'])!==[]&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'INSTALL_INSIDE_THE_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$sundayNow=(new DateTimeImmutable('2026-11-15 02:55:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
[$rc,$o]=$run([],'install',['fixedNow'=>$sundayNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z_]+$/D',$p['blockers'])!==[]&&$nothingChanged($o)&&$snap()===$before,'INSTALL_INSIDE_THE_SUNDAY_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$hp0='vendor/composer/installed.json';$hf0=$active.'/'.$hp0;$hOrig0=(string)file_get_contents($hf0);file_put_contents($hf0,$hOrig0."\n");
[$rc,$o]=$run();check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&str_contains($o,'TREE_MISMATCH_PATHS')&&str_contains($o,basename($hp0))&&$nothingChanged($o),'A_PINNED_VENDOR_FILE_CHANGED_ON_THE_HOST_HOLDS_AND_NAMES_THE_FILE');
file_put_contents($hf0,$hOrig0);check(hash_file('sha256',$hf0)===hash('sha256',$hOrig0),'THE_TAMPERED_VENDOR_FILE_IS_RESTORED');$reset();
$results['windowsAndOrigin']='HOLD_NOTHING_CHANGED_APP_URL_SLASH_HTTP_BACKUP_WINDOWS_TAMPERED_VENDOR_FILE';

// 6d. The preflight scope gate. The real plan (no config file, no vendor, no composer, no database path) has no payloadScope blocker; the same plan with a vendor path outside the allowlist, or with a config path, is blocked with nothing changed.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');
check(is_array($p)&&!str_contains(json_encode($p['blockers']),'PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV')&&($p['values']['scope']['config']??null)===['shippedWithPinnedDigests'=>['config/ig_slides.php']]&&($p['values']['scope']['vendorOutsideTheAllowlist']??null)===0&&($p['values']['scope']['payloadUnderConfigComposerEnv']??null)===0&&$nothingChanged($o)&&$tree()==='PRE','THE_PAYLOAD_PASSES_THE_SCOPE_GATE:'.json_encode([$p['blockers']??null,$p['values']['scope']??null]));$reset();
$vendorVictim=$plan[intdiv(count($plan),2)]['path'];
foreach(['vendor/symfony/console/Application.php'=>'A_VENDOR_PATH_OUTSIDE_THE_ALLOWLIST','config/app.php'=>'A_CONFIG_PATH'] as $other=>$label){
    $scopePlan=array_map(static fn($s)=>$s['path']===$vendorVictim?['path'=>$other]+$s:$s,$plan);check($scopePlan!==$plan,'THE_SCOPE_PLAN_DIFFERS_'.$label);
    [$rc,$o]=$run([],'install',['plan'=>$scopePlan]);$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&is_array($p)&&str_contains(json_encode($p['blockers']),'PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV')&&$nothingChanged($o)&&$tree()==='PRE','IS_BLOCKED_BY_THE_SCOPE_GATE_'.$label.':'.json_encode($p['blockers']??null));$reset();
}
$results['payloadScope']=['scopeGate'=>'NO_BLOCKER_PINNED_IG_SLIDES_CONFIG_NO_VENDOR','vendorPathOutsideTheAllowlist'=>'HOLD_PAYLOAD_SCOPE','configPath'=>'HOLD_PAYLOAD_SCOPE'];

// 7. The manifests of the real chain build: 8846 before (the post-B1197 host state), 8855 after (9 new files); a wrong pre digest of a modified step fails closed.
[$rc,$o]=$run([],'install',[],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&$mp===['hostManifest'=>B1198InstallCoordinator::HOST_TREE_FILES,'installedManifest'=>B1198InstallCoordinator::installedTreeFiles()]&&$mp['hostManifest']===8846&&$mp['installedManifest']===B1198Payload::TREE_FILES_AFTER&&$mp['installedManifest']===8855,'BOTH_MANIFESTS_BUILD_ON_THE_BASELINE_8846_AND_'.B1198Payload::TREE_FILES_AFTER.':'.json_encode($mp));
$wrongPre=array_map(static fn($s)=>$s['path']===$modPath?['preSHA256'=>str_repeat('a',64)]+$s:$s,$plan);
[$rc,$o]=$run([],'install',['plan'=>$wrongPre],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&($mp['hostManifest']??null)===B1198InstallCoordinator::HOST_TREE_FILES&&is_string($mp['installedManifest']??null)&&str_contains($mp['installedManifest'],'PRE_STATE_MISMATCH'),'A_WRONG_PRE_FAILS_CLOSED_IN_THE_INSTALLED_MANIFEST:'.json_encode($mp));$reset();
$results['manifests']='BUILD_ON_THE_BASELINE_8846_AND_'.B1198Payload::TREE_FILES_AFTER.'_WRONG_PRE_FAILS_CLOSED';

// 8. The host baseline HOLDs at coordinator level (the real preflight, plan and state): each leaves the tree, the files and the private area exactly as they were, and the same run passes again once the file is back.
$holdCase=static function(string $name,array $codes,callable $arm,callable $disarm)use($run,$snap,$before,$tree,$reset,$nothingChanged,$blockersOf,$strayTemps,$bytesBack):void{
    $arm();$armed=$snap();
    [$rc,$o]=$run();
    check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&array_diff($codes,$blockersOf($o))===[]&&$nothingChanged($o)&&$snap()===$armed&&$strayTemps()===[],'HOLD_'.$name.':'.json_encode([$rc,$blockersOf($o)]));
    $disarm();check($snap()===$before&&$bytesBack(),'HOLD_DISARMED_'.$name);$reset();
};
$tamper=static function(string $rel,string $add)use($active,$preBytes):array{return [static function()use($active,$rel,$add,$preBytes):void{file_put_contents($active.'/'.$rel,$preBytes[$rel].$add);},static function()use($active,$rel,$preBytes):void{file_put_contents($active.'/'.$rel,$preBytes[$rel]);}];};
$moveAway=static function(string $rel)use($active):array{$m=$active.'/'.$rel.'.fixture-moved';return [static function()use($active,$rel,$m):void{rename($active.'/'.$rel,$m);},static function()use($active,$rel,$m):void{rename($m,$active.'/'.$rel);}];};
// 8a. A third digest on each baseline file (a comment line appended: the app still runs): the baseline refuses it.
foreach([$provRel,$servicesRel] as $rel){[$a,$d]=$tamper($rel,"\n// a third state\n");$holdCase('THIRD_DIGEST_'.$rel,['HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED'],$a,$d);}
[$a,$d]=$tamper($routesRel,"\n// a third state\n");$holdCase('THIRD_DIGEST_'.$routesRel,[],$a,$d);
// 8a2. A third digest on a replaced file of the payload: an unknown pre state, in the first and in the last modified file. The appended comment keeps the PHP valid.
$vModified=array_values(array_filter($plan,static fn($s)=>$s['kind']==='modified'));
foreach([[$vModified[0]['path'],"\n// a third state\n"],[$vModified[count($vModified)-1]['path'],"\n// a third state\n"]] as [$rel,$add]){[$a,$d]=$tamper($rel,$add);$holdCase('THIRD_DIGEST_'.$rel,['UNKNOWN_PRE_STATE_REFUSED'],$a,$d);}
// 8b. A mix: the routes are the clean B1169 bytes while the other baseline files are adopted.
$holdCase('MIX_ROUTES_CLEAN_THE_REST_ADOPTED',[],static function()use($active,$routesRel,$cleanBytes):void{file_put_contents($active.'/'.$routesRel,$cleanBytes[$routesRel]);},static function()use($active,$routesRel,$preBytes):void{file_put_contents($active.'/'.$routesRel,$preBytes[$routesRel]);});
// 8c. A missing feed file, and a feed file with other bytes.
foreach([$feedServiceRel,$feedControllerRel] as $rel){[$a,$d]=$moveAway($rel);$holdCase('FILE_MISSING_'.$rel,['HOST_BASELINE_FEED_FILE_MISSING'],$a,$d);[$a,$d]=$tamper($rel,"\n// altered\n");$holdCase('FILE_ALTERED_'.$rel,['HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS'],$a,$d);}
// 8d. A missing payload member (the package damaged on the way) and a byte flipped in a member: HOLD before the first change; the member comes back and the tree is untouched.
$vModRel=$vModified[0]['path'];$vModMember=$payloadOf($vModRel);$vModSaved=$vModMember.'.fixture-moved';
$holdCase('PAYLOAD_MEMBER_MISSING',['PAYLOAD_MISSING'],static function()use($vModMember,$vModSaved):void{rename($vModMember,$vModSaved);},static function()use($vModMember,$vModSaved):void{rename($vModSaved,$vModMember);});
$holdCase('PAYLOAD_MEMBER_BYTE_FLIPPED_MODIFIED',['PAYLOAD_INTEGRITY'],static function()use($flip,$vModMember):void{$flip($vModMember);},static function()use($flip,$vModMember):void{$flip($vModMember);});
check($payloadsIntact(),'THE_PAYLOAD_MEMBERS_ARE_BACK_AFTER_THE_PAYLOAD_HOLDS');
// 8e. A foreign file at the path of a new file (one in an existing directory, one in a directory that does not exist yet): HOLD, nothing changed, the foreign bytes stay.
foreach([$newList[0],'resources/ig/gpu/amd-rx-500.png'] as $nvRel){
    $nvFile=$active.'/'.$nvRel;$nvMade=[];
    $holdCase('FOREIGN_FILE_AT_A_NEW_PATH_'.$nvRel,['NEW_PATH_OR_DIRECTORY_ALREADY_EXISTS_NOTHING_CHANGED'],static function()use($nvFile,&$nvMade):void{for($d=dirname($nvFile);!is_dir($d);$d=dirname($d))$nvMade[]=$d;foreach(array_reverse($nvMade) as $d)mkdir($d,0755);file_put_contents($nvFile,"<?php\n// foreign file at a new path\n");},static function()use($nvFile,&$nvMade):void{unlink($nvFile);foreach($nvMade as $d)rmdir($d);});
    check(!file_exists($nvFile),'THE_FOREIGN_FILE_IS_GONE_'.$nvRel);
}
// 8f. The database is not the post-B1175 one (the migrations table with another count): HOLD, nothing changed, no backup, no migrate call.
$holdCase('A_MIGRATIONS_ROW_MISSING_80_RAN',['MIGRATION_SET_NOT_81_RAN_0_PENDING'],static function()use($pdo):void{$pdo()->exec("DELETE FROM migrations WHERE migration='2026_12_14_000001_add_channel_to_audit_logs'");},static function()use($pdo):void{$pdo()->exec("INSERT INTO migrations (migration,batch) VALUES ('2026_12_14_000001_add_channel_to_audit_logs',999)");});
check($dbFacts()===$dbBefore,'THE_DATABASE_FACTS_ARE_BACK_AFTER_THE_MIGRATION_SET_HOLD');
$results['baselineHolds']=['thirdDigestOnBaselineAndVendorFiles'=>'HOLD_NOTHING_CHANGED','mixOfCleanAndAdopted'=>'HOLD_NOTHING_CHANGED','feedFileMissingOrAltered'=>'HOLD_NOTHING_CHANGED','payloadMemberMissingOrByteFlipped'=>'HOLD_NOTHING_CHANGED','foreignFileAtANewPath'=>'HOLD_NOTHING_CHANGED','migrationSetNot81'=>'HOLD_NOTHING_CHANGED'];

// 9. Preflight facts of the OLD state (the post-B1197 host state): no blocker, chain, baseline, B1167 deletes, payload, manifest and listed-command gates PASS, the 8846-file tree, 81 ran 0 pending, the route count, nothing written.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$pf=allLines($o,'PREFLIGHT')[0]??null;
check(is_array($pf)&&$pf['blockers']===[]&&$pf['gates']['chainB1197Report1171']==='PASS'&&$pf['gates']['hostBaselineIsThePostB1197HostState']==='PASS'&&$pf['gates']['b1167DeletedFilesAndFoldersAbsent']==='PASS'&&$pf['gates']['payloadBytesMatchThePlan']==='PASS'&&$pf['gates']['manifestSha256TxtUnchanged']==='PASS'&&$pf['gates']['newCommandsListedInArtisan']==='PASS'&&($pf['values']['newCommandsListed']??null)===['ads:sync'=>true,'ig:slides'=>true,'app:shipment-overdue-reminders'=>true]
    &&($pf['values']['hostBaseline']['found']??null)===$measured&&($pf['values']['tree']['verifiedFiles']??null)===8846&&($pf['values']['migrations']['ran']??null)===81&&($pf['values']['migrations']['pending']??null)===[],'PREFLIGHT_FACTS_OF_THE_OLD_STATE:'.json_encode(['gates'=>$pf['gates']??null,'blockers'=>$pf['blockers']??null,'baseline'=>$pf['values']['hostBaseline']??null]));
$rcOld=allLines($o,'ROUTES_CHECK')[0]??null;check(is_array($rcOld)&&$rcOld['routeCount']===$pin['routes']&&$rcOld['installed']===false,'ROUTE_COUNT_IS_THE_BASELINE_COUNT_BEFORE:'.json_encode($rcOld));
check($tree()==='PRE'&&$nothingChanged($o)&&$snap()===$before,'PREFLIGHT_FACTS_NOTHING_CHANGED');$reset();
// 9a. The newest public image row has no file: the gallery doctor says FAIL, the preflight reports it as information and has no blocker.
$newestPath=(string)$pdo()->query("SELECT file_path FROM product_images WHERE storage_disk='public' ORDER BY id DESC LIMIT 1")->fetchColumn();$newestFile=$retained.'/storage/app/public/'.$newestPath;check($newestPath!==''&&is_file($newestFile),'THE_NEWEST_PUBLIC_IMAGE_HAS_A_FILE');
rename($newestFile,$newestFile.'.moved');$artisan(['cache:clear']);
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');$doc=lastLine($o,'PRODUCT_MEDIA_DOCTOR');
check(is_array($p)&&$p['blockers']===[]&&is_array($doc)&&$doc['rc']===1&&$doc['failLines']===1&&($doc['info']??null)==='A_PRODUCT_IMAGE_HAS_NO_FILE_NOT_A_BLOCKER'&&$nothingChanged($o)&&$tree()==='PRE','A_PRODUCT_IMAGE_WITHOUT_A_FILE_IS_INFORMATION_NOT_A_BLOCKER:'.json_encode([$p['blockers']??null,$doc]));
rename($newestFile.'.moved',$newestFile);$artisan(['cache:clear']);$reset();$results['productImageWithoutFile']='INFORMATION_NO_BLOCKER';
// 9b. With the shop OFF a fresh install HOLDs; the switch is never written. A failure before the first step changes nothing.
$shopOff();sleep(3);[$rc,$o]=$run();check($rc===2&&in_array('SHOP_IS_OFF_B1198_INSTALLS_ONLY_WITH_THE_SHOP_ON_NOTHING_CHANGED',$blockersOf($o),true)&&$nothingChanged($o)&&$shopFlag()===null&&$snap()===$before,'SHOP_OFF_HOLDS_NOTHING_CHANGED');$shopOn();sleep(3);$reset();
[$rc,$o]=$run(['BEFORE_STEP_1'=>['fail']]);check($rc===2&&$tree()==='PRE'&&$snap()===$before&&!str_contains($o,'OVERLAY_STEP=')&&$strayTemps()===[]&&$dirsGone(),'A_FAILURE_BEFORE_THE_FIRST_STEP_CHANGES_NOTHING:'.json_encode([$rc,lastRaw($o,'B1198_FINAL')]));$reset();
$results['preflightFacts']='CHAIN_BASELINE_DELETES_PAYLOAD_MANIFEST_GATES_PASS_8846_FILES_81_RAN_0_PENDING';
// 9b2. Negative case of the forged-header smoke row: the web double answers /up with an X-Forwarded-For header differently from the plain /up (500 against 200). The row must FAIL in the OLD state and the preflight must HOLD with nothing changed.
touch($switches['xffChangesUp']);[$rc,$o]=$run();$xffOld=null;foreach(allLines($o,'PUBLIC_HTTP_SMOKES') as $sm)foreach($sm['rows']??[] as $row)if(($row['check']??null)==='/up with a forged X-Forwarded-For')$xffOld=$row['result']??null;
check($rc===2&&$xffOld==='FAIL'&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'A_FORGED_XFF_UP_THAT_DIFFERS_FROM_THE_PLAIN_UP_HOLDS_THE_PREFLIGHT_NOTHING_CHANGED:'.json_encode([$rc,$xffOld,$blockersOf($o)]));$reset();
check(!is_file($switches['xffChangesUp']),'THE_XFF_SWITCH_IS_CLEARED_BY_THE_RESET');
$results['forgedXffNegative']='HOLD_NOTHING_CHANGED_WHEN_THE_FORGED_UP_DIFFERS_FROM_THE_PLAIN_UP';

// 9c. A byte flipped in a payload member: HOLD before the first change. NO reset: the next run is the rerun after this HOLD and it must pass (the install below).
$flip($vModMember);check(!$payloadsIntact(),'THE_MEMBER_IS_DAMAGED');
[$rc,$o]=$run();check($rc===2&&lastLine($o,'B1198_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('PAYLOAD_INTEGRITY',$blockersOf($o),true)&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before&&$bytesBack()&&$dirsGone()&&$strayTemps()===[],'A_FLIPPED_MEMBER_BYTE_IS_A_HOLD_NOTHING_CHANGED:'.json_encode([$rc,$blockersOf($o)]));
$flip($vModMember);check($payloadsIntact(),'THE_MEMBER_IS_BACK');
$results['flippedMemberByte']='HOLD_PAYLOAD_INTEGRITY_NOTHING_CHANGED';

// 10. THE INSTALL (the rerun after the HOLD above, no reset in between): every group smoked, 9 new and 8 replaced, 8855 files, 624 routes, 81 migrations unchanged, no backup, no migrate call.
// Owner requirement: the install must not depend on the state of any product. The product that owns the LOWEST image id is archived and soft deleted before the install.
$oldest=(int)$pdo()->query('SELECT product_id FROM product_images ORDER BY id LIMIT 1')->fetchColumn();$oldestStatus=(string)$pdo()->query('SELECT status FROM products WHERE id='.$oldest)->fetchColumn();check($oldest>0&&$oldestStatus!=='','THE_LOWEST_IMAGE_ID_HAS_A_PRODUCT');
$pdo()->exec("UPDATE products SET status='archived',deleted_at=NOW() WHERE id=".$oldest);$artisan(['cache:clear']);
[$rc,$o]=$run($allSteps());$steps=allLines($o,'OVERLAY_STEP');$res=lastLine($o,'B1198_RESULT');$rts=allLines($o,'ROUTES_CHECK');$routesNow=end($rts);
check($rc===0&&lastRaw($o,'B1198_FINAL')===B1198InstallCoordinator::FINAL_PASS,'B1198_INSTALL_PASSES_AFTER_A_HOLD:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),lastLine($o,'HOLD_CODE_DETAIL')]));
check(count($steps)===count($plan)&&array_column($steps,'n')===range(1,count($plan))&&array_column($steps,'path')===array_column($plan,'path')&&array_column($steps,'kind')===array_column($plan,'kind')&&array_column($steps,'sha256')===array_map(static fn($s)=>$s['kind']==='delete'?$s['preSHA256']:$s['payloadSHA256'],$plan),'EVERY_STEP_RAN_IN_PLAN_ORDER:'.count($steps));
check($tree()==='INSTALLED'&&array_filter($plan,static fn($s)=>(is_file($f($s['path']))?hash_file('sha256',$f($s['path'])):null)!==B1198InstallCoordinator::DIGESTS[$s['path']][1])===[],'EVERY_TARGET_IS_THE_REVIEWED_PAYLOAD');
// The two baseline files this payload does not replace, the manifest, the loader files and the bootstrap caches are never written.
foreach([$servicesRel,$feedControllerRel] as $p)check(hash_file('sha256',$f($p))===hash('sha256',$adoptedBytes[$p]),'NEVER_WRITTEN_'.$p);
foreach(array_merge([B1198InstallCoordinator::MANIFEST_TXT],$loaderFiles,$bootstrapCache) as $p)check($snap()[$p]===$before[$p],'NEVER_WRITTEN_'.$p);
check($autoloadDigestsOf($loaderFiles)===$loaderBeforeInstall,'THE_LOADER_FILES_ARE_BYTE_IDENTICAL_AFTER_THE_INSTALL');
check($autoloadDigests()===$autoloadBefore&&hash_file('sha256',$f('composer.lock'))===B1198Payload::B1197_LAYER['composer.lock'][1],'THE_LOCK_AND_THE_VENDOR_METADATA_ARE_UNTOUCHED_BY_THE_INSTALL');
$versionInstalled=$frameworkVersion();
$newVersions=['laravel/framework'=>'13.47.0','doctrine/lexer'=>'3.0.3','egulias/email-validator'=>'4.0.7','league/commonmark'=>'2.12.1','nette/utils'=>'4.1.7','symfony/polyfill-intl-idn'=>'1.43.0','web-auth/webauthn-lib'=>'5.3.18'];
check(str_contains($versionInstalled,'13.47.0')&&array_filter(array_keys($newVersions),static fn($n)=>$pkgVersion($n)!==$newVersions[$n])===[],'THE_VENDOR_VERSIONS_ARE_STILL_THE_B1197_ONES_AFTER_THE_INSTALL:'.$versionInstalled);
$classProbe=$base.'/class-probe.php';file_put_contents($classProbe,'<?php chdir($argv[1]);require "vendor/autoload.php";echo class_exists("App\\Support\\ProductPhotoWarnings")?"LOADS":"MISSING";');
check(sh(['php','-d','opcache.enable=0',$classProbe,$active])==='LOADS'&&$status('/admin/catalog/photo-check')===302,'THE_NEW_CLASS_AUTOLOADS_AND_THE_PHOTO_CHECK_ROUTE_SENDS_A_GUEST_TO_LOGIN');
$bootProbe=$base.'/boot-probe.php';file_put_contents($bootProbe,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";echo get_class($app);');
check(sh(['php','-d','opcache.enable=0',$bootProbe,$active])==='Illuminate\Foundation\Application','BOOTSTRAP_APP_LOADS_AFTER_THE_INSTALL');
$cfgProbe=$base.'/cfg-probe.php';file_put_contents($cfgProbe,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo json_encode([count(config("trustedproxy.cloudflare")),in_array("*",config("trustedproxy.proxies"),true),config("trustedproxy.extra")]);');
check(sh(['php','-d','opcache.enable=0',$cfgProbe,$active])==='[22,false,[]]','THE_TRUSTED_PROXY_CONFIG_OF_THE_B1186_LAYER_STAYS_22_CLOUDFLARE_RANGES_NO_WILDCARD_AND_NO_EXTRA');
$igCfg=$base.'/ig-probe.php';file_put_contents($igCfg,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo json_encode([config("ig_slides.design_version"),config("ig_slides.cover"),class_exists(App\Support\ProductCover::class)]);');
check(sh(['php','-d','opcache.enable=0',$igCfg,$active])==='["5",true,true]'&&str_contains($artisan(['schedule:list']),'ig:slides --all'),'THE_COVER_CONFIG_CLASS_AND_THE_TEN_MINUTE_SCHEDULE_ARE_LIVE');
check($igListed()&&$adsListed(),'THE_IG_AND_ADS_COMMANDS_ARE_LISTED_AFTER');
check($mcpListed('app:shipment-overdue-reminders')&&str_contains($artisan(['schedule:list']),'app:shipment-overdue-reminders'),'THE_REMINDER_COMMAND_IS_LISTED_AND_SCHEDULED_AFTER_THE_INSTALL');
check($status('/ig/NEPOSTOJECI/1.jpg')===404&&$status('/ig/x/99.jpg')===404&&$status('/ig/NEPOSTOJECI/kvadrat.jpg')===404,'THE_IG_ROUTE_ANSWERS_404_FOR_AN_UNKNOWN_SKU_AND_AN_OUT_OF_RANGE_SLIDE');
$apiAnon=B1198FixtureWeb::get(PORT,'/api/v1/bootstrap',['Accept: application/json'])['status'];$apiBearer=B1198FixtureWeb::get(PORT,'/api/v1/bootstrap',['Accept: application/json','Authorization: Bearer 0000000000000000000000000000000000000000'])['status'];
check(in_array($apiAnon,[401,403],true)&&in_array($apiBearer,[401,403],true),'AFTER_THE_INSTALL_THE_API_GROUP_ANSWERS_AN_UNAUTHENTICATED_REQUEST_WITH_401_NOT_500:'.json_encode([$apiAnon,$apiBearer]));
$routeListNow=json_decode($artisan(['route:list','--json']),true,512,JSON_THROW_ON_ERROR);
check(is_array($res)&&$res['treeFiles']===B1198Payload::TREE_FILES_AFTER&&$res['newFiles']===B1198Payload::NEW_FILES&&$res['modifiedFiles']===B1198Payload::MODIFIED_FILES&&$res['deletedFiles']===0&&is_array($routesNow)&&$routesNow['routeCount']===$pin['routes']+1&&$routesNow['expectedRouteCount']===$pin['routes']+1&&$routesNow['installed']===true&&count($routeListNow)===624,'THE_RESULT_IS_THE_TREE_WITH_624_ROUTES_9_NEW_8_REPLACED:'.json_encode([$res['treeFiles']??null,$routesNow,count($routeListNow)]));
$summary=B1198FixtureWeb::get(PORT,'/api/v1/admin/orders/shipping-summary',['Accept: application/json'])['status'];check($summary===401,'THE_SUMMARY_ROUTE_STILL_ANSWERS_401_TO_A_GUEST:'.$summary);
// The public image route of B1194 stays: ETag, private no-cache, 304 on If-None-Match, no cookie.
$imagePath=B1198InstallCoordinator::catalogImagePath(B1198FixtureWeb::get(PORT,'/katalog')['body']);check($imagePath!==null,'THE_CATALOG_LINKS_A_PRODUCT_IMAGE');
$img=B1198FixtureWeb::get(PORT,$imagePath);
check($img['status']===200&&MediaWeb::strongEtag($img['etag'])&&B1198InstallCoordinator::privateNoCache($img['cache'])&&$img['setCookie']===[],'THE_IMAGE_HAS_AN_ETAG_PRIVATE_NO_CACHE_AND_NO_COOKIE:'.json_encode([$img['status'],$img['etag'],$img['cache'],$img['setCookie']]));
$notModified=B1198FixtureWeb::get(PORT,$imagePath,['If-None-Match: '.$img['etag'][0]]);
check($notModified['status']===304&&$notModified['body']===''&&B1198InstallCoordinator::privateNoCache($notModified['cache'])&&$notModified['setCookie']===[],'IF_NONE_MATCH_ANSWERS_304_WITHOUT_A_COOKIE:'.json_encode([$notModified['status'],$notModified['cache'],$notModified['setCookie']]));
$imageRows=[];foreach(allLines($o,'PUBLIC_HTTP_SMOKES') as $sm)foreach($sm['rows']??[] as $row)if(str_starts_with((string)($row['check']??''),'PUBLIC_IMAGE_ROUTE'))$imageRows[($sm['state']??'?').' '.$row['check']]=$row['result']??null;
check(($imageRows['INSTALLED PUBLIC_IMAGE_ROUTE']??null)==='PASS'&&($imageRows['INSTALLED PUBLIC_IMAGE_ROUTE_IF_NONE_MATCH']??null)==='PASS'&&($imageRows['OLD PUBLIC_IMAGE_ROUTE']??null)==='PASS','THE_LIVE_IMAGE_SMOKES_RAN_AND_PASSED:'.json_encode($imageRows));
check(array_filter($newDirs,static fn($d)=>!is_dir($f($d)))===[]&&array_filter($plan,static fn($s)=>$s['kind']==='new'&&!is_file($f($s['path'])))===[],'THE_NEW_DIRECTORIES_AND_FILES_EXIST');
check($dbFacts()===$dbBefore&&str_contains($o,'NO_MIGRATIONS_IN_THIS_PAYLOAD=')&&!str_contains($o,'DB_BACKUP=')&&preg_match('/^MIGRATE=\{/m',$o)!==1,'NO_MIGRATION_NO_DB_BACKUP_NO_MIGRATE_CALL_THE_DATABASE_IS_UNCHANGED:'.json_encode($dbFacts()));
// A sample of the installed PHP files parses (the coordinator linted every staged file before its rename).
$phpPlan=array_values(array_filter(array_column($plan,'path'),static fn($p)=>str_ends_with($p,'.php')));foreach($phpPlan as $k=>$np)if($k%40===0)check(exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($f($np)).' 2>&1',$lintOut3,$lintRc3)!==false&&$lintRc3===0,'THE_INSTALLED_FILE_PARSES_'.$np);
// The MCP switches: the installer never sets MCP_ENABLED or MCP_WRITE_ENABLED and never writes .env.
$restartServer();
check($status('/mcp')===404&&$mcpPost()===404&&$mcpPost(['Authorization: Bearer 0000000000000000000000000000000000000000'])===404,'AFTER_THE_INSTALL_MCP_IS_404_WHILE_MCP_ENABLED_IS_NOT_TRUE');
check($envSha()===$envShaBefore&&(string)file_get_contents($envFile)===$envOriginal&&!str_contains((string)file_get_contents($envFile),'MCP_ENABLED')&&!str_contains((string)file_get_contents($envFile),'MCP_WRITE_ENABLED'),'THE_INSTALLER_DID_NOT_TOUCH_ENV_AND_NEVER_SET_THE_MCP_SWITCHES');
check($mcpListed('mcp:token')&&$mcpListed('mcp:revoke'),'THE_MCP_COMMANDS_ARE_LISTED_AFTER_THE_INSTALL');
check($status('/up')===200&&$status('/login')===200&&$status('/pravne-informacije')===200&&$status('/katalog')===200,'UP_LOGIN_LEGAL_AND_CATALOG_SERVE_AFTER_THE_INSTALL');
$newRows=[];foreach(allLines($o,'PUBLIC_HTTP_SMOKES') as $sm)foreach($sm['rows']??[] as $row)if(in_array($row['check']??null,['META_CATALOG_FEED','SHIPPING_SUMMARY_API_GUEST'],true))$newRows[($sm['state']??'?').' '.$row['check']]=$row['result']??null;
check(count($newRows)===4&&array_values(array_unique($newRows))===['PASS'],'THE_NEW_SMOKES_RAN_AND_PASSED_BEFORE_AND_AFTER:'.json_encode($newRows));
$classRows=allLines($o,'WEB_CLASS_LOAD_PROOF');$classGroups=array_values(array_unique(array_column($classRows,'group')));$assetRows=allLines($o,'WEB_ASSET_PROOF');
check($classGroups===['E','']&&($classRows[count($classRows)-1]['label']??null)==='installed'&&array_filter($classRows,static fn($r)=>($r['failures']??null)!==[])===[]&&!str_contains($o,'BOOT_PROOF=')&&$assetRows!==[]&&array_filter($assetRows,static fn($r)=>($r['failed']??null)!==[])===[]&&!str_contains($o,'TRUST_PROXIES_ACCEPTANCE='),'THE_CLASS_PROOF_RAN_BEFORE_E_AND_THE_STYLESHEET_PROOF_PASSED:'.json_encode($classGroups));
$xffRows=[];foreach(allLines($o,'PUBLIC_HTTP_SMOKES') as $sm)foreach($sm['rows']??[] as $row)if(($row['check']??null)==='/up with a forged X-Forwarded-For')$xffRows[$sm['state']??'?']=$row['result']??null;
check(($xffRows['OLD']??null)==='PASS'&&($xffRows['INSTALLED']??null)==='PASS','THE_FORGED_XFF_UP_ANSWERS_LIKE_THE_PLAIN_UP_BEFORE_AND_AFTER_THE_INSTALL:'.json_encode($xffRows));
// A direct call with a forged X-Forwarded-For (loopback, no Cloudflare in front) is answered like the plain call on the installed tree.
$xffPlain=B1198FixtureWeb::get(PORT,'/up');$xffForged=B1198FixtureWeb::get(PORT,'/up',['X-Forwarded-For: '.B1198InstallCoordinator::FORGED_XFF]);
check($xffPlain['status']===200&&$xffForged['status']===200&&$xffForged['location']===$xffPlain['location'],'A_DIRECT_UP_WITH_A_FORGED_X_FORWARDED_FOR_IS_ANSWERED_LIKE_THE_PLAIN_UP:'.json_encode([$xffPlain['status'],$xffForged['status']]));
check($status('/brisanje-naloga')===200,'THE_ACCOUNT_DELETION_PAGE_SERVES_200_AFTER_THE_INSTALL');
$mediaRows=[];foreach(allLines($o,'PUBLIC_HTTP_SMOKES') as $sm)foreach($sm['rows']??[] as $row)if(($row['check']??null)==='MEDIA_ROUTE_IMAGE')$mediaRows[$sm['state']??'?']=$row['result']??null;
check(($mediaRows['OLD']??null)==='PASS'&&($mediaRows['INSTALLED']??null)==='PASS'&&!file_exists($f('resources/ig/cpu/intel-core-i5.png')),'WITH_THE_OLDEST_IMAGE_ON_AN_ARCHIVED_PRODUCT_THE_SIGNED_MEDIA_CHECK_PASSES_AND_THE_DELETED_BADGE_STAYS_ABSENT:'.json_encode($mediaRows));
$pdo()->prepare('UPDATE products SET status=?,deleted_at=NULL WHERE id=?')->execute([$oldestStatus,$oldest]);$artisan(['cache:clear']);
check(array_filter($plan,static fn($s)=>(is_file($f($s['path']))?hash_file('sha256',$f($s['path'])):null)!==B1198InstallCoordinator::DIGESTS[$s['path']][1])===[],'EVERY_INSTALLED_FILE_HAS_THE_PINNED_BYTES_AFTER_THE_INSTALL');
$results['install']=['steps'=>count($plan),'new'=>count($newList),'replaced'=>B1198Payload::MODIFIED_FILES,'deleted'=>B1198Payload::DELETED_FILES,'archivedOldestImageProduct'=>'PASS','tree'=>'8846_TO_'.B1198Payload::TREE_FILES_AFTER,'newRoutes'=>['admin.products.photo-check'],'framework'=>$versionInstalled,'commands'=>['ads:sync'=>'LISTED','ig:slides'=>'LISTED'],'bootstrapApp'=>'LOADS','forgedXffUp'=>'SAME_AS_PLAIN_UP_OLD_AND_INSTALLED','guards'=>'E_CLASS_PROOF_F_STYLESHEET_PROOF','apiGroupUnauthenticated'=>$apiAnon,'routeCount'=>$routesNow['routeCount'],'migrations'=>'NONE_81_RAN_UNCHANGED_NO_BACKUP_NO_MIGRATE_CALL','loaderFilesAndBaselineFiles'=>'NEVER_WRITTEN','mcp'=>['flagUnset'=>'404','envUntouched'=>true,'writeSwitchNeverSet'=>true]];
$st=$stateNow();check(($st['phase']??null)==='INSTALLED_PASS'&&count(array_filter($st['applied'],static fn($v)=>$v==='DONE'))===count($plan),'THE_STATE_IS_INSTALLED_PASS_WITH_EVERY_STEP_DONE');
$rows=$stepRows();foreach(['GROUP_DONE_A','GROUP_DONE_B','GROUP_DONE_C','GROUP_DONE_E','GROUP_DONE_F','AFTER_INVALIDATE'] as $pt)check(count(array_filter($rows,static fn($r)=>($r['point']??null)===$pt))===1,'THE_SITE_WAS_SMOKED_AT_'.$pt);
check(array_filter($rows,static fn($r)=>($r['anon']['/up']??0)!==200||($r['anon']['/login']??0)!==200)===[],'EVERY_SMOKED_POINT_SERVES_UP_AND_LOGIN');
$report1152=$root.'/docs/operations/1172-B1198-INSTALLER-20261230-100000.md';file_put_contents($report1152,"B1198 fixture report\n".$o."EXIT=0\nREPORT=".$report1152."\n");
check(preg_match('/^1172-B1198-INSTALLER-\d{8}-\d{6}\.md$/D',basename($report1152))===1&&str_contains((string)file_get_contents($report1152),'B1198_FINAL='.B1198InstallCoordinator::FINAL_PASS),'THE_B1198_REPORT_IS_NUMBER_1172');
// 10a. The application writes its own status history into storage: the installed tree gate and the rollback both leave it alone.
$history=$active.'/storage/app/private/status-history.json';$artisan(['app:status-sample']);check(is_file($history),'THE_STATUS_SAMPLE_WRITES_THE_HISTORY_FILE');$historySha=hash_file('sha256',$history);
// 10b. The same command again: PASS_ALREADY_INSTALLED, nothing repeated; the installed tree gate passes.
$after=$snap();[$rc,$o]=$run();check($rc===0&&lastRaw($o,'B1198_FINAL')==='PASS_ALREADY_INSTALLED'&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'DB_BACKUP=')&&$snap()===$after&&$dbFacts()===$dbBefore,'THE_RERUN_IS_PASS_ALREADY_INSTALLED_AND_CHANGES_NOTHING');

// 11. THE OWNER ROLLBACK: the new files are removed, every replaced file comes back byte for byte (ads:sync and ig:slides stay listed), the loader and baseline files are never touched, the database is as it was.
[$rc,$o]=$run([],'rollback');
check($rc===0&&lastRaw($o,'B1198_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE','OWNER_ROLLBACK_PASSES:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),lastLine($o,'HOLD_CODE_DETAIL')]));
check($snap()===$before&&$bytesBack()&&$dirsGone()&&$igListed()&&$adsListed()&&$strayTemps()===[]&&$vendorPre()&&$dbFacts()===$dbBefore&&$mcpListed('app:shipment-overdue-reminders'),'THE_ROLLBACK_RESTORES_EXACT_BYTES_AND_THE_DATABASE_IS_UNCHANGED');
foreach($newList as $p)check(!file_exists($f($p))&&!is_link($f($p)),'THE_NEW_FILE_IS_GONE_AFTER_THE_ROLLBACK_'.$p);
check(is_file($history)&&hash_file('sha256',$history)===$historySha,'THE_ROLLBACK_LEAVES_THE_STATUS_HISTORY_FILE');
$old=B1198FixtureWeb::get(PORT,$imagePath);check($old['status']===200&&B1198InstallCoordinator::privateNoCache($old['cache']),'THE_IMAGE_ROUTE_OF_B1194_STAYS_AFTER_THE_ROLLBACK:'.json_encode([$old['status'],$old['cache']]));
// 11b. A repeated rollback changes nothing.
[$rc,$o]=$run([],'rollback');check($rc===2&&str_contains($o,'HOLD_NOTHING_TO_ROLL_BACK=')&&$snap()===$before&&$tree()==='PRE'&&$bytesBack(),'A_REPEATED_ROLLBACK_CHANGES_NOTHING');$reset();
$restartServer();check($status('/api/v1/admin/orders/shipping-summary')===401&&$status('/feed/meta-catalog.csv')===200&&$status('/mcp')===404&&$mcpPost()!==200&&$mcpListed('mcp:token')&&$mcpListed('mcp:revoke')&&$envSha()===$envShaBefore&&count(json_decode($artisan(['route:list','--json']),true,512,JSON_THROW_ON_ERROR))===623&&$status('/up')===200&&$status('/katalog')===200&&$status('/brisanje-naloga')===200,'AFTER_THE_ROLLBACK_THE_B1197_BASELINE_IS_BACK_ENV_IS_UNCHANGED_623_ROUTES');
$results['rollback']=['replacedFiles'=>'EXACT_BYTES','commands'=>'ADS_SYNC_AND_IG_SLIDES_STAY_LISTED','newFilesAndDirectories'=>'REMOVED','repeatedRollback'=>'HOLD_NOTHING_TO_ROLL_BACK_NOTHING_CHANGED','database'=>'UNCHANGED','framework'=>$frameworkVersion()];

// 12. SIGKILL inside and at the end of the groups, before the route file and before the view: a mixed set stays until the same command runs again and restores the pre tree exactly.
$nAll=count($plan);$pos=static fn(string $path):int=>$idx($path)+1;$cfgN=$pos('config/ig_slides.php');$appN=$pos('app/Services/IgSlides/IgSlideRenderer.php');$routeN=$pos('routes/web.php');
check(count($newList)===9&&$nAll===17&&$routeN===16,'THE_KILL_AND_FAILURE_STEPS_POINT_AT_THE_PLAN');
foreach([['AFTER_STEP_1','KILL_INSIDE_GROUP_A'],['GROUP_DONE_A','KILL_AT_THE_END_OF_GROUP_A'],['AFTER_STEP_'.$cfgN,'KILL_AFTER_THE_CONFIG'],['GROUP_DONE_B','KILL_AT_THE_END_OF_GROUP_B'],['GROUP_DONE_C','KILL_AT_THE_END_OF_GROUP_C'],['BEFORE_STEP_'.$routeN,'KILL_BEFORE_THE_ROUTE_FILE'],['AFTER_STEP_'.$routeN,'KILL_AFTER_THE_ROUTE_FILE'],['GROUP_DONE_F','KILL_AT_THE_END_OF_GROUP_F']] as [$point,$label]){
    [$rc,$o]=$run([$point=>['kill']],'install');check($rc!==0&&$rc!==2&&$snap()!==$before,$label.'_THE_INSTALL_IS_INTERRUPTED:'.$rc);
    [$rc,$o]=$run([],'install');check($rc===2&&lastRaw($o,'B1198_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'RESUMED_INTERRUPTED_INSTALL=')&&$snap()===$before&&$tree()==='PRE'&&$bytesBack()&&$dirsGone()&&$strayTemps()===[]&&$igListed()&&$adsListed()&&$vendorPre()&&$dbFacts()===$dbBefore,'RESUME_AFTER_'.$label.'_RESTORES_THE_PRE_TREE_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),$strayTemps()]));$reset();
}
$results['killResume']='EIGHT_KILL_POINTS_THE_SAME_COMMAND_RESTORES_EXACT_BYTES_DATABASE_UNCHANGED';

// 12b. SIGKILL inside the acceptance (ACCEPTANCE_INTENT saved, every file in place): the same command resumes forward and passes although there is no migration and so no census; the owner rollback then restores the pre tree.
foreach([['AFTER_INVALIDATE','THE_INVALIDATION'],['AFTER_SMOKES_INSTALLED','THE_INSTALLED_SMOKES']] as [$point,$label]){
    [$rc,$o]=$run([$point=>['kill']],'install');check($rc!==0&&$rc!==2&&$tree()==='INSTALLED'&&($stateNow()['phase']??null)==='ACCEPTANCE_INTENT','KILL_IN_THE_ACCEPTANCE_AFTER_'.$label.':'.$rc);
    [$rc,$o]=$run([],'install');check($rc===0&&lastRaw($o,'B1198_FINAL')===B1198InstallCoordinator::FINAL_PASS&&str_contains($o,'RESUMED_MIGRATION_FORWARD_ONLY=')&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'CENSUS_BEFORE_MISSING')&&$tree()==='INSTALLED'&&($stateNow()['phase']??null)==='INSTALLED_PASS'&&$dbFacts()===$dbBefore,'THE_ACCEPTANCE_RESUMES_AFTER_'.$label.':'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),lastLine($o,'HOLD_MIGRATION_NOT_RESUMED'),lastLine($o,'INSTALL_OR_ACCEPTANCE_FAILED')]));
    [$rc,$o]=$run([],'rollback');check($rc===0&&lastRaw($o,'B1198_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$snap()===$before&&$bytesBack()&&$dirsGone(),'THE_OWNER_ROLLBACK_AFTER_THE_RESUMED_'.$label);$reset();
}
$results['killInAcceptance']='TWO_KILL_POINTS_THE_SAME_COMMAND_FINISHES_THE_ACCEPTANCE';

// 13. A failure after a step or after the invalidation rolls back by itself: everything comes back exactly.
foreach([['AFTER_STEP_1','THE_FIRST_NEW_FILE'],['AFTER_STEP_'.$appN,'A_SERVICE'],['AFTER_STEP_'.$cfgN,'THE_CONFIG'],['AFTER_STEP_'.($routeN-1),'THE_ASSETS'],['AFTER_STEP_'.$routeN,'THE_ROUTE_FILE'],['AFTER_STEP_'.$nAll,'THE_VIEW'],['AFTER_INVALIDATE','THE_INVALIDATION']] as [$point,$label]){
    [$rc,$o]=$run([$point=>['fail']],'install');check($rc===2&&lastRaw($o,'B1198_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'INSTALL_OR_ACCEPTANCE_FAILED=')&&$snap()===$before&&$tree()==='PRE'&&$bytesBack()&&$dirsGone()&&$strayTemps()===[]&&$igListed()&&$adsListed()&&$vendorPre()&&$dbFacts()===$dbBefore,'A_FAILURE_AFTER_'.$label.'_ROLLS_BACK_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1198_FINAL')]));$reset();
}
$results['failureRollback']='AFTER_A_NEW_FILE_A_SERVICE_THE_CONFIG_THE_ASSETS_THE_ROUTE_FILE_THE_VIEW_AND_THE_INVALIDATION_ALL_ROLLED_BACK_EXACTLY';
// 13b. THE LOG GATE (owner decision 2026-12-13). The acceptance counts the new ERROR/CRITICAL lines of the Laravel log since the baseline; ONLY the known background passkey line (ERROR "User authentication required." carrying the
// Webauthn AuthenticatorResponseVerificationException) is counted apart as knownPasskeyNoiseLines. Every other line still ends in the automatic rollback. The lines are appended at AFTER_INVALIDATE, before the acceptance reads the log.
$logFailures=['LARAVEL_LOG_SINCE_INSTALL','NEW_LARAVEL_LOG_ERRORS_SINCE_INSTALL'];
// (b) the known line plus one other ERROR line: rolled back exactly, the scan says one error and one noise line.
[$rc,$o]=$run(['AFTER_INVALIDATE'=>['logPasskeyNoise','logError']],'install');$scanB=lastLine($o,'LARAVEL_LOG_SINCE_INSTALL');
check($rc===2&&lastRaw($o,'B1198_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,$logFailures[1])&&is_array($scanB)&&$scanB['newErrorLines']===1&&$scanB['knownPasskeyNoiseLines']===1&&$snap()===$before&&$tree()==='PRE'&&$bytesBack()&&$dirsGone()&&$strayTemps()===[]&&$igListed(),'LOG_B_THE_KNOWN_LINE_PLUS_ANOTHER_ERROR_ROLLS_BACK:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),$scanB]));$reset();
// (c) the same message WITHOUT the Webauthn exception is an error: rolled back exactly.
[$rc,$o]=$run(['AFTER_INVALIDATE'=>['logUserAuthOnly']],'install');$scanC=lastLine($o,'LARAVEL_LOG_SINCE_INSTALL');
check($rc===2&&lastRaw($o,'B1198_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,$logFailures[1])&&is_array($scanC)&&$scanC['newErrorLines']===1&&$scanC['knownPasskeyNoiseLines']===0&&$snap()===$before&&$tree()==='PRE'&&$bytesBack()&&$dirsGone()&&$strayTemps()===[]&&$igListed(),'LOG_C_THE_MESSAGE_WITHOUT_THE_WEBAUTHN_EXCEPTION_ROLLS_BACK:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),$scanC]));$reset();
// the old fixture error still fails alone (nothing weakened).
[$rc,$o]=$run(['AFTER_INVALIDATE'=>['logError']],'install');$scanE=lastLine($o,'LARAVEL_LOG_SINCE_INSTALL');
check($rc===2&&lastRaw($o,'B1198_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,$logFailures[1])&&is_array($scanE)&&$scanE['newErrorLines']===1&&$scanE['knownPasskeyNoiseLines']===0&&$tree()==='PRE'&&$snap()===$before,'LOG_ANY_OTHER_ERROR_ROLLS_BACK_ALONE:'.json_encode([$rc,$scanE]));$reset();
// (a) exactly the known line: the install PASSES, the report shows newErrorLines 0 and knownPasskeyNoiseLines 1 (a count, no content), then the owner rollback brings the tree back.
[$rc,$o]=$run(['AFTER_INVALIDATE'=>['logPasskeyNoise']],'install');$scanA=lastLine($o,'LARAVEL_LOG_SINCE_INSTALL');
check($rc===0&&lastRaw($o,'B1198_FINAL')===B1198InstallCoordinator::FINAL_PASS&&is_array($scanA)&&$scanA['newErrorLines']===0&&$scanA['knownPasskeyNoiseLines']===1&&$tree()==='INSTALLED'&&!str_contains(implode("\n",preg_grep('/^LARAVEL_LOG_SINCE_INSTALL=/',explode("\n",$o))),'request_id'),'LOG_A_ONLY_THE_KNOWN_PASSKEY_LINE_PASSES_AND_IS_COUNTED:'.json_encode([$rc,lastRaw($o,'B1198_FINAL'),$scanA]));
[$rc,$o]=$run([],'rollback');check($rc===0&&lastRaw($o,'B1198_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$snap()===$before&&$bytesBack()&&$dirsGone(),'LOG_A_THE_OWNER_ROLLBACK_AFTER_THE_PASS_RESTORES_EXACTLY');$reset();
$results['logGate']=['knownPasskeyLineOnly'=>'PASS_COUNTED_AS_knownPasskeyNoiseLines_1','knownLinePlusAnotherError'=>'ROLLED_BACK','messageWithoutWebauthnException'=>'ROLLED_BACK','anyOtherError'=>'ROLLED_BACK'];

check($tree()==='PRE'&&$snap()===$before&&$bytesBack()&&$dirsGone()&&$vendorPre()&&$strayTemps()===[]&&$payloadsIntact()&&$dbFacts()===$dbBefore,'THE_FIXTURE_ENDS_AT_THE_POST_B1197_BASELINE_WITH_EVERY_FILE_AS_IT_WAS');
@proc_terminate($server);
$results['counts']='FILES='.B1198Payload::FILES.' NEW='.B1198Payload::NEW_FILES.' MODIFIED='.B1198Payload::MODIFIED_FILES.' DELETED='.B1198Payload::DELETED_FILES.' TREE='.B1198Payload::TREE_FILES_BEFORE.'_TO_'.B1198Payload::TREE_FILES_AFTER;
echo json_encode(['b1198Fixture'=>'PASS','results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
