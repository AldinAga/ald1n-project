<?php
declare(strict_types=1);
/**
 * The real B1171 coordinator (a pure DELETE overlay: five pinned files, then two empty folders) over the real staged 8531-file runtime (ef3f927) in the production topology (active tree with .env and storage symlinks into a retained tree),
 * after the B1145 unclamp, real MariaDB 10.11.19 and real Laravel served by `php -S` with OPcache. The production history is replayed for real: the REAL B1146 to B1169 coordinators install their overlays one after the other (the output of each
 * becomes its report; Report1138 is the chain predecessor of this rollout: the 8694-file tree of the B1169 overlay), the shop is ON, then B1171 runs with the real payload from the built operator ZIP.
 * Explicit doubles: plain loopback HTTP instead of HTTPS, realpath_cache_ttl=10, a fixed app-local clock outside the backup window, the shop switch written directly into the fixture database, CI-only POSTs of /login, /logout and /tema with throwaway users,
 * CI-only requests with a FORGED Host header, the Cloudflare edge played by B1171FixtureWeb, the report digests and state ids of the fixture (production pins them as constants), the route count measured on the fixture app, and
 * apps/cms/current/MANIFEST-SHA256.txt (a host file outside the runtime manifest: the fixture writes the pinned bytes of git commit 8a776f8b, which needs a clone with full history).
 * B1171 ships NO application byte: 5 delete steps (app/Console/Commands/ReleaseIntegrityCommand.php and the four FE-05 files public/assets/js/ald1n-liquid-glass-r3.js and public/assets/js/vendor/liquid-glass-web/{LICENSE,geometry.js,liquid-glass.js}),
 * every one group B, source M. Each file is renamed into a private trash directory (same device, digest proven before and after); after the fifth the two now empty folders vendor/liquid-glass-web and vendor are removed with rmdir (mode and group recorded).
 * The tree goes 8694 -> 8689 files, MANIFEST-SHA256.txt stays byte for byte, `artisan list` loses app:release-integrity, the route count stays 602, no migration, no composer change. The rollback links the files back from the trash (same inode) and recreates the folders.
 * Cases: the chain gate on Report1138 (missing, decoy, two reports, digest, state id, zero pins, production pins, state not INSTALLED_PASS), route cache, APP_URL, the backup windows, package mutations, the delete HOLDs with nothing changed (an unexpected file or
 * directory in either folder, a wrong pre digest of each of the five files, a symlink on a file and on a folder, a file already absent, everything already deleted, MANIFEST-SHA256.txt changed or missing), shop OFF, the install (every step smoked), the rerun, the owner
 * rollback with exact bytes, inode, mode, group and folder mode and group, a repeated rollback that changes nothing, SIGKILL between the trash rename and the state write, after the last file and after the first folder (the rerun restores everything), failures
 * before and after the folders, a rollback that finds a foreign file.
 * Usage: php coordinator-fixture.php <b1171 tools> <b1169> <b1168> <b1166> <b1165> <b1164> <b1163> <b1161> <b1160> <b1158> <b1157> <b1156> <b1155> <b1154> <b1153> <b1152> <b1151> <b1150> <b1149> <b1148> <b1147> <b1146> <b1145> <b1144> <b1134> <runtime stage> <payload dir> <runtime-directories.json> <b1146 zip> ... <b1158 zip> <b1160 zip> <b1161 zip> <b1163 zip> <b1164 zip> <b1165 zip> <b1166 zip> <b1168 zip> <b1169 zip> <b1171 zip>
 * @author Ald1n <https://ald1n.com>
 */
[$self,$tools,$b1169,$b1168,$b1166,$b1165,$b1164,$b1163,$b1161,$b1160,$b1158,$b1157,$b1156,$b1155,$b1154,$b1153,$b1152,$b1151,$b1150,$b1149,$b1148,$b1147,$b1146,$b1145,$b1144,$b1134,$stage,$payloadDir,$directoryDoc,$zip1146,$zip1147,$zip1148,$zip1149,$zip1150,$zip1151,$zip1152,$zip1153,$zip1154,$zip1155,$zip1156,$zip1157,$zip1158,$zip1160,$zip1161,$zip1163,$zip1164,$zip1165,$zip1166,$zip1168,$zip1169,$zipPath]=$argv;
require $b1134.'/ReleasePrimitives.php';require $b1134.'/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $b1144.'/'.$c.'.php';require $b1145.'/EnvFlags.php';require $b1145.'/MigrateUnclampCoordinator.php';require $b1146.'/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator','FixtureWeb'] as $c)require $b1147.'/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $b1148.'/'.$c.'.php';require $b1149.'/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $b1150.'/'.$c.'.php';require $b1151.'/LegalAccountInstallCoordinator.php';require $b1152.'/OriginPinInstallCoordinator.php';
require $b1153.'/LoadProbe.php';require $b1153.'/LogoCatalogInstallCoordinator.php';require $b1154.'/AdminShellInstallCoordinator.php';require $b1155.'/DashboardReportsInstallCoordinator.php';require $b1156.'/CommissionsInstallCoordinator.php';require $b1157.'/Payload.php';require $b1157.'/B1157InstallCoordinator.php';require $b1158.'/Payload.php';require $b1158.'/B1158InstallCoordinator.php';require $b1160.'/Payload.php';require $b1160.'/B1160InstallCoordinator.php';require $b1161.'/Payload.php';require $b1161.'/B1161InstallCoordinator.php';require $b1163.'/Payload.php';require $b1163.'/B1163InstallCoordinator.php';require $b1164.'/Payload.php';require $b1164.'/B1164InstallCoordinator.php';require $b1165.'/Payload.php';require $b1165.'/B1165InstallCoordinator.php';require $b1166.'/Payload.php';require $b1166.'/B1166InstallCoordinator.php';require $b1168.'/Payload.php';require $b1168.'/B1168InstallCoordinator.php';require $b1169.'/Payload.php';require $b1169.'/B1169InstallCoordinator.php';require $tools.'/Payload.php';foreach(['OverlayProbe','B1171InstallCoordinator','FixtureWeb'] as $c)require $tools.'/'.$c.'.php';
const DB='ald1n_b1171_ci';const DB_PASSWORD='isolated-ci-only';const PORT=8157;
function check(bool $ok,string $name):void{if(!$ok)throw new RuntimeException('B1171_FIXTURE_'.$name);}
// The edge-script classifier: only Cloudflare's own two shapes are edge scripts; look-alikes are origin (app) scripts.
foreach(['<script data-src="/cdn-cgi/scripts/a.js" src="//evil.example/x.js"></script>'=>'DATA_SRC_LOOKALIKE','<script src="/cdn-cgi/../evil.js"></script>'=>'DOT_DOT_PATH','<script src="/cdn-cgi/scripts/../../evil.js"></script>'=>'DOT_DOT_UNDER_SCRIPTS','<script src="/cdn-cgi/other/a.js"></script>'=>'OTHER_CDN_CGI_DIRECTORY',
    '<script src="/cdn-cgi/scripts/a.js" src="/evil.js"></script>'=>'TWO_SRC','<script data-src="x">window.__CF$cv$params=1;evil()</script>'=>null,'<script src="/x.js">window.__CF$cv$params=1</script>'=>'SRC_WITH_JSD_BODY','<script src=/cdn-cgi/scripts/a.js></script>'=>'UNQUOTED_SRC'] as $html=>$name)
    if($name!==null)check(MediaWeb::scriptCount($html)===1&&MediaWeb::edgeScriptCount($html)===0,'CLASSIFIER_'.$name.'_IS_AN_APP_SCRIPT');
check(MediaWeb::edgeScriptCount('<script data-cfasync="false" src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script><script nonce="x">a="window.__CF$cv$params={}";</script><script src="/cdn-cgi/challenge-platform/scripts/jsd/main.js"></script>')===3,'CLASSIFIER_REAL_EDGE_SHAPES');
function sh(array $args,?string $cwd=null):string{$p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$cwd);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);$rc=proc_close($p);if($rc!==0)throw new RuntimeException('B1171_FIXTURE_COMMAND_'.basename($args[0]).'_RC'.$rc.':'.substr($err.$out,-900));return trim((string)$out);}
function lastLine(string $output,string $key):mixed{return preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m)?json_decode(end($m[1]),true,64,JSON_THROW_ON_ERROR):null;}
function lastRaw(string $output,string $key):?string{return preg_match_all('/^'.preg_quote($key,'/').'=(.*)$/m',$output,$m)?end($m[1]):null;}
function allLines(string $output,string $key):array{preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m);return array_map(static fn($x)=>json_decode($x,true,64,JSON_THROW_ON_ERROR),$m[1]);}
function rmTree(string $path):void{if(is_link($path)||is_file($path)){unlink($path);return;}if(!is_dir($path))return;foreach(scandir($path) as $n)if($n!=='.'&&$n!=='..')rmTree($path.'/'.$n);rmdir($path);}
function child(array $argv):array{$p=proc_open($argv,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];}

$pdo=static fn():PDO=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
check(preg_match('/^10\.11\.19-MariaDB/',(string)$pdo()->query('SELECT VERSION()')->fetchColumn())===1,'MARIADB_10_11_19');
$manifest=json_decode((string)file_get_contents($payloadDir.'/runtime-manifest.json'),true,512,JSON_THROW_ON_ERROR);$directories=json_decode((string)file_get_contents($directoryDoc),true,512,JSON_THROW_ON_ERROR)['directories'];check(count($manifest['files'])===8531,'MANIFEST_8531');

// Production topology: active tree from the pinned runtime; .env and storage are symlinks into the retained tree.
$base=getenv('RUNNER_TEMP').'/b1171';mkdir($base);$base=realpath($base);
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
$package=json_decode((string)file_get_contents($incoming.'/b1171-package.json'),true,64,JSON_THROW_ON_ERROR);foreach($package['files'] as $n=>$d)check(hash_file('sha256',$incoming.'/'.$n)===$d,'PACKAGE_FILE_'.$n);$plan=B1171InstallCoordinator::plan($package,$incoming);check(count($plan)===count(B1171InstallCoordinator::STEPS),'PLAN_MATCHES_STEPS');
// B1171 is a pure delete overlay: five delete steps, all group B and source M, no new file, no modified file, no payload byte, no config, no guard group, no migration, no vendor step.
const DELETE_PREFIXES=['app/Console/Commands/ReleaseIntegrityCommand.php'=>'e951da19','public/assets/js/ald1n-liquid-glass-r3.js'=>'758c1185','public/assets/js/vendor/liquid-glass-web/LICENSE'=>'5a2ca216','public/assets/js/vendor/liquid-glass-web/geometry.js'=>'3427113d','public/assets/js/vendor/liquid-glass-web/liquid-glass.js'=>'35b6ae3f'];
check(count($plan)===B1171Payload::FILES&&B1171Payload::FILES===5&&B1171Payload::DELETED_FILES===5&&B1171Payload::NEW_FILES===0&&B1171Payload::MODIFIED_FILES===0&&array_column($plan,'kind')===array_fill(0,5,'delete')&&array_column($plan,'group')===array_fill(0,5,'B')
    &&array_column($plan,'payload')===array_fill(0,5,null)&&array_column($plan,'payloadSHA256')===array_fill(0,5,null)&&array_column($plan,'size')===array_fill(0,5,0)&&array_keys(DELETE_PREFIXES)===array_column($plan,'path')&&array_keys(B1171InstallCoordinator::DELETE_PINS)===array_column($plan,'path')
    &&array_column($plan,'preSHA256')===array_values(B1171InstallCoordinator::DELETE_PINS)&&array_map(static fn($h)=>substr($h,0,8),array_column($plan,'preSHA256'))===array_values(DELETE_PREFIXES)&&glob($incoming.'/b1171-payload-*.bin')===[],'THE_PLAN_IS_THE_FIVE_PINNED_DELETES_WITHOUT_ANY_PAYLOAD:'.json_encode(array_column($plan,'path')));
check(implode(',',array_column($plan,'path'))===implode(',',array_map(static fn($s)=>$s[0],B1171InstallCoordinator::STEPS))&&array_column($package['overlay'],'source')===array_map(static fn($s)=>B1171InstallCoordinator::sourceCommit($s[3]),B1171InstallCoordinator::STEPS)&&$package['baseCommit']===B1171InstallCoordinator::BASE_COMMIT&&$package['sourceCommit']===B1171InstallCoordinator::SOURCE_COMMIT,'PLAN_ORDER_AND_SOURCES_ARE_THE_CODED_ONES');
check(array_column($plan,'preSHA256')===array_map(static fn($s)=>B1171InstallCoordinator::DIGESTS[$s[0]][0],B1171InstallCoordinator::STEPS)&&array_unique(array_map(static fn($s)=>B1171InstallCoordinator::DIGESTS[$s[0]][1],B1171InstallCoordinator::STEPS))===[null],'PLAN_DIGESTS_ARE_THE_REVIEWED_ONES_AND_NO_POST_DIGEST');
check(B1171InstallCoordinator::HOST_TREE_FILES===B1171Payload::TREE_FILES_BEFORE&&B1171Payload::TREE_FILES_BEFORE===8694&&B1171InstallCoordinator::installedTreeFiles()===B1171Payload::TREE_FILES_AFTER&&B1171Payload::TREE_FILES_AFTER===8689&&B1171InstallCoordinator::B1169_TREE_FILES===8694&&B1171InstallCoordinator::B1169_HOST_TREE_FILES===8692&&count(B1171InstallCoordinator::HOST_STATE)===0&&count(B1161InstallCoordinator::HOST_STATE)===132&&count(B1160InstallCoordinator::HOST_STATE)===27
    &&B1171InstallCoordinator::ROUTES===602&&B1171InstallCoordinator::ROUTES_AFTER===602&&B1171Payload::ROUTES===602&&B1171Payload::ROUTES_AFTER===602&&B1171InstallCoordinator::RAN===80&&B1171InstallCoordinator::RAN_AFTER===80&&B1171InstallCoordinator::NEW_MIGRATIONS===[]&&B1171InstallCoordinator::GUARDS===[]&&B1171Payload::GUARDS===[]&&B1171InstallCoordinator::SHIP_CONFIG===[]&&B1171InstallCoordinator::VENDOR_SHIP_FILES===0&&B1171InstallCoordinator::VENDOR_SHIP_NEW===0&&B1171InstallCoordinator::VENDOR_SHIP_LOCK===[]
    &&B1171InstallCoordinator::FOLDERS_REMOVED===['public/assets/js/vendor/liquid-glass-web','public/assets/js/vendor']&&B1171InstallCoordinator::MANIFEST_TXT==='MANIFEST-SHA256.txt'&&B1171InstallCoordinator::MANIFEST_TXT_SHA256==='115afe66a1363167521cdb5e18f8bae6de58a855d59a5a9d35a4a8d95f0ddd8b'&&B1171InstallCoordinator::REMOVED_COMMAND==='app:release-integrity'&&count(B1171InstallCoordinator::ORPHANS)===count(B1171Payload::ORPHANS),'THE_PRODUCTION_CONSTANTS_ARE_5_DELETES_8694_TO_8689_FILES_602_ROUTES_80_RAN_NO_MIGRATION_NO_GUARD_GROUP');
// Scope: a delete plan never touches vendor/, composer.lock, database/, tests/, docs/, .env or a config path; the empty vendor-ship.tsv is the pin.
check(array_filter($plan,static fn($s)=>str_starts_with($s['path'],'vendor/')||$s['path']==='composer.lock'||str_starts_with($s['path'],'database/')||str_starts_with($s['path'],'tests/')||str_starts_with($s['path'],'docs/')||str_starts_with($s['path'],'config/')||$s['path']==='.env'||$s['path']===B1171InstallCoordinator::MANIFEST_TXT)===[]
    &&array_filter($plan,static fn($s)=>B1171InstallCoordinator::STEPS[$s['n']-1][3]!=='M')===[]&&B1171InstallCoordinator::vendorShipTsv()==="path\tpre\tpost\n"&&!is_file($tools.'/vendor-ship.tsv')&&hash('sha256',B1171InstallCoordinator::vendorShipTsv())===B1171InstallCoordinator::VENDOR_SHIP_SHA256,'NO_VENDOR_NO_LOCK_NO_CONFIG_NO_DATABASE_NO_MANIFEST_TXT_PATH_IN_THE_PLAN');
foreach(['b1146-probe.php','b1146-app-check.php','b1147-web.php','b1147-app-check.php','b1147-coordinator.php','b1148-web.php','b1148-app-check.php','b1148-coordinator.php','b1149-web.php','b1149-app-check.php','b1149-coordinator.php','b1150-web.php','b1150-app-check.php','b1150-coordinator.php','b1151-app-check.php','b1151-coordinator.php','b1152-app-check.php','b1152-coordinator.php','b1152-load-probe.php','b1153-app-check.php','b1153-coordinator.php','b1153-load-probe.php','b1154-app-check.php','b1154-coordinator.php','b1155-app-check.php','b1155-coordinator.php','b1156-app-check.php','b1156-coordinator.php','b1157-app-check.php','b1157-payload.php','b1157-coordinator.php','b1158-app-check.php','b1158-payload.php','b1158-coordinator.php','b1160-app-check.php','b1160-payload.php','b1160-coordinator.php','b1161-app-check.php','b1161-payload.php','b1161-coordinator.php','b1163-app-check.php','b1163-payload.php','b1163-coordinator.php','b1164-app-check.php','b1164-payload.php','b1164-coordinator.php','b1165-app-check.php','b1165-payload.php','b1165-coordinator.php','b1166-app-check.php','b1166-payload.php','b1166-coordinator.php','b1168-app-check.php','b1168-payload.php','b1168-coordinator.php','b1169-app-check.php','b1169-payload.php','b1169-coordinator.php'] as $n)check(isset($package['files'][$n]),'PINS_'.$n);
check($package['files']['b1165-coordinator.php']===hash_file('sha256',$b1165.'/B1165InstallCoordinator.php')&&$package['files']['b1165-app-check.php']===hash_file('sha256',$b1165.'/AppCheck.php')&&$package['files']['b1165-payload.php']===hash_file('sha256',$b1165.'/Payload.php'),'THE_B1165_PINS_ARE_THE_TOOLS');
check($package['files']['b1168-coordinator.php']===hash_file('sha256',$b1168.'/B1168InstallCoordinator.php')&&$package['files']['b1168-app-check.php']===hash_file('sha256',$b1168.'/AppCheck.php')&&$package['files']['b1168-payload.php']===hash_file('sha256',$b1168.'/Payload.php')&&count(B1171InstallCoordinator::b1168Plan($package))===B1168Payload::FILES&&B1168Payload::FILES===B1171InstallCoordinator::B1168_FILES&&B1171InstallCoordinator::B1168_HOST_TREE_FILES===8686&&B1171InstallCoordinator::B1168_TREE_FILES===8692&&B1171InstallCoordinator::B1169_TREE_FILES===B1171Payload::TREE_FILES_BEFORE,'THE_B1168_PINS_ARE_THE_TOOLS');
check($package['files']['b1166-coordinator.php']===hash_file('sha256',$b1166.'/B1166InstallCoordinator.php')&&$package['files']['b1166-app-check.php']===hash_file('sha256',$b1166.'/AppCheck.php')&&$package['files']['b1166-payload.php']===hash_file('sha256',$b1166.'/Payload.php')&&count(B1171InstallCoordinator::b1166Plan($package))===B1166Payload::FILES&&B1166Payload::FILES===B1171InstallCoordinator::B1166_FILES&&B1171InstallCoordinator::B1166_HOST_TREE_FILES===8672&&B1171InstallCoordinator::B1166_TREE_FILES===8686&&B1171InstallCoordinator::B1169_TREE_FILES===B1171Payload::TREE_FILES_BEFORE&&count(B1166InstallCoordinator::HOST_STATE)===0,'THE_B1166_PINS_ARE_THE_TOOLS');
check($package['files']['b1164-coordinator.php']===hash_file('sha256',$b1164.'/B1164InstallCoordinator.php')&&$package['files']['b1164-app-check.php']===hash_file('sha256',$b1164.'/AppCheck.php')&&$package['files']['b1164-payload.php']===hash_file('sha256',$b1164.'/Payload.php')&&$package['files']['b1163-coordinator.php']===hash_file('sha256',$b1163.'/B1163InstallCoordinator.php')&&$package['files']['b1163-app-check.php']===hash_file('sha256',$b1163.'/AppCheck.php')&&$package['files']['b1163-payload.php']===hash_file('sha256',$b1163.'/Payload.php')&&$package['files']['b1161-coordinator.php']===hash_file('sha256',$b1161.'/B1161InstallCoordinator.php')&&$package['files']['b1161-app-check.php']===hash_file('sha256',$b1161.'/AppCheck.php')&&$package['files']['b1161-payload.php']===hash_file('sha256',$b1161.'/Payload.php')&&$package['files']['b1160-coordinator.php']===hash_file('sha256',$b1160.'/B1160InstallCoordinator.php')&&$package['files']['b1160-app-check.php']===hash_file('sha256',$b1160.'/AppCheck.php')&&$package['files']['b1160-payload.php']===hash_file('sha256',$b1160.'/Payload.php')&&$package['files']['b1158-coordinator.php']===hash_file('sha256',$b1158.'/B1158InstallCoordinator.php')&&$package['files']['b1158-app-check.php']===hash_file('sha256',$b1158.'/AppCheck.php')&&$package['files']['b1158-payload.php']===hash_file('sha256',$b1158.'/Payload.php')&&$package['files']['b1157-coordinator.php']===hash_file('sha256',$b1157.'/B1157InstallCoordinator.php')&&$package['files']['b1157-app-check.php']===hash_file('sha256',$b1157.'/AppCheck.php')&&$package['files']['b1157-payload.php']===hash_file('sha256',$b1157.'/Payload.php')&&$package['files']['b1156-coordinator.php']===hash_file('sha256',$b1156.'/CommissionsInstallCoordinator.php'),'THE_B1164_B1163_B1161_B1160_B1158_B1157_AND_B1156_PINS_ARE_THE_TOOLS');
check($package['files']['b1169-coordinator.php']===hash_file('sha256',$b1169.'/B1169InstallCoordinator.php')&&$package['files']['b1169-app-check.php']===hash_file('sha256',$b1169.'/AppCheck.php')&&$package['files']['b1169-payload.php']===hash_file('sha256',$b1169.'/Payload.php')&&count(B1171InstallCoordinator::b1169Plan($package))===B1169Payload::FILES&&B1169Payload::FILES===B1171InstallCoordinator::B1169_FILES&&B1171InstallCoordinator::B1169_FILES===7&&B1171InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1171InstallCoordinator::B1169_TREE_FILES===8694&&B1171InstallCoordinator::B1169_TREE_FILES===B1171Payload::TREE_FILES_BEFORE&&B1169Payload::TREE_FILES_AFTER===8694,'THE_B1169_PINS_ARE_THE_TOOLS');
foreach(['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152','b1151','b1150','b1149','b1148'] as $prev){$pk=json_decode((string)file_get_contents($incoming.'/'.$prev.'-package.json'),true,64,JSON_THROW_ON_ERROR);$shared=0;foreach($pk['files'] as $n=>$d)if(isset($package['files'][$n])){check($package['files'][$n]===$d,strtoupper($prev).'_ZIP_AND_THE_B1171_PIN_AGREE_'.$n);$shared++;}check($shared>=(in_array($prev,['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152'],true)?3:2),strtoupper($prev).'_ZIP_SHARES_PINS_WITH_B1171');}
$purge=(new ReflectionClass(B1171InstallCoordinator::class))->newInstanceWithoutConstructor();$purgeStep=$purge->purgeStep();$purgeBack=$purge->purgeStep(true);
check(is_string($purgeStep)&&$purgeStep!==''&&is_string($purgeBack)&&$purgeBack!=='','PURGE_STEPS_ARE_TEXT');
$markers=B1171InstallCoordinator::markers($package);
$idx=static function(string $path)use($package):int{$i=array_search($path,array_column($package['overlay'],'path'),true);if(!is_int($i))throw new RuntimeException('B1171_FIXTURE_OVERLAY_PATH_UNKNOWN');return $i;};
// The package mutations the coordinator refuses before it touches anything (plan() compares the package with the coded STEPS: paths, kinds, GROUPS, order, digests, sources). The package BUILD refuses the same in CI (the mutation step of the workflow).
// The package mutations the coordinator refuses before it touches anything (plan() compares the package with the coded STEPS: paths, kinds, groups, order, pins, sources, the absence of any payload). The package BUILD refuses the same in CI (the mutation step of the workflow).
$mutations=[
    'A_DELETE_STEP_BECOMES_MODIFIED'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Console/Commands/ReleaseIntegrityCommand.php')]['kind']='modified';},
    'A_DELETE_STEP_BECOMES_NEW'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/ald1n-liquid-glass-r3.js')]['kind']='new';},
    'A_DELETE_STEP_WITH_A_PAYLOAD_FILE'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/ald1n-liquid-glass-r3.js')]['payload']='b1171-payload-02.bin';},
    'A_DELETE_STEP_WITH_A_PAYLOAD_DIGEST'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/vendor/liquid-glass-web/LICENSE')]['payloadSHA256']=str_repeat('a',64);},
    'A_DELETE_STEP_WITH_A_SIZE'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/vendor/liquid-glass-web/geometry.js')]['size']=1;},
    'PRE_DIGEST_OF_A_DELETE_STEP'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Console/Commands/ReleaseIntegrityCommand.php')]['preSHA256']=str_repeat('b',64);},
    'PRE_DIGEST_OF_THE_LAST_DELETE_STEP'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/vendor/liquid-glass-web/liquid-glass.js')]['preSHA256']=str_repeat('c',64);},
    'A_DELETE_STEP_IN_ANOTHER_GROUP'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('public/assets/js/vendor/liquid-glass-web/LICENSE')]['group']='C';},
    'A_DELETE_STEP_PATH_CHANGED'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Console/Commands/ReleaseIntegrityCommand.php')]['path']='app/Console/Commands/MailDoctorCommand.php';},
    'TWO_DELETE_STEPS_SWAPPED'=>static function(array &$m):void{[$m['overlay'][0],$m['overlay'][1]]=[$m['overlay'][1],$m['overlay'][0]];},
    'A_DELETE_STEP_DROPPED'=>static function(array &$m):void{array_pop($m['overlay']);},
    'A_SIXTH_STEP_APPENDED'=>static function(array &$m):void{$e=end($m['overlay']);$e['path']='app/Models/User.php';$m['overlay'][]=$e;},
    'ANOTHER_SOURCE_COMMIT'=>static function(array &$m):void{$m['sourceCommit']=str_repeat('1',40);},
    'ANOTHER_BASE_COMMIT'=>static function(array &$m):void{$m['baseCommit']=str_repeat('2',40);},
    'ANOTHER_SOURCE_OF_A_STEP'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Console/Commands/ReleaseIntegrityCommand.php')]['source']=str_repeat('3',40);},
];
$packageMutations=array_fill_keys(array_keys($mutations),'REFUSED_BEFORE_ANY_FILE');
foreach($mutations as $name=>$mutate){$m=$package;$mutate($m);try{B1171InstallCoordinator::plan($m,$incoming);$refused=false;}catch(RuntimeException $e){$refused=preg_match('/^OVERLAY_[A-Z_]+$/D',$e->getMessage())===1;}check($refused,'PACKAGE_MUTATION_IS_REFUSED_BY_THE_COORDINATOR_PLAN_'.$name);}

// Database after B1145: all 71 migrations ran, production roles, DB switch absent; one superadmin; the old-code approval signed.
$artisan=static fn(array $a):string=>sh(array_merge(['php','-d','opcache.enable=0',$active.'/artisan'],$a,['--no-interaction','--no-ansi']),$active);
check(count(glob($active.'/database/migrations/*.php'))===71,'SEVENTY_ONE_MIGRATION_FILES');$artisan(['migrate','--force']);$artisan(['db:seed','--class=Database\Seeders\CoreAccessSeeder','--force']);
$pdo()->exec("UPDATE roles SET name='Korisnik' WHERE slug='user'");
$roleId=(int)$pdo()->query("SELECT id FROM roles WHERE slug='superadmin'")->fetchColumn();check($roleId>0,'SUPERADMIN_ROLE');
$pdo()->prepare("INSERT INTO users (role_id,username,email,first_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleId,'b1154-owner','b1154-owner@example.test','Fixture',password_hash('SyntheticOnly123!',PASSWORD_BCRYPT)]);$ownerId=(int)$pdo()->query("SELECT id FROM users WHERE username='b1154-owner'")->fetchColumn();check($ownerId>0,'OWNER_ROW');
$fingerprintScript=$base.'/fingerprint.php';file_put_contents($fingerprintScript,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make(App\Services\PublicMerchantPolicyService::class)->review()["fingerprint"];');
$pdo()->prepare("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_approval_digest',?,NOW(),NOW())")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);

// B1171, CI only: the auto_prepend file of the server. While the switch file holds a count above 0, a request for a token-gated probe page first calls opcache_reset() (one count per request),
// so that page runs while the OPcache restart is pending, as the B1162 acceptance probe met it (Report1129). The next request completes the restart.
$opcacheResetSwitch=$base.'/switch-opcacheReset';$prependFile=$base.'/opcache-reset-prepend.php';
file_put_contents($prependFile,"<?php\n(static function():void{if(defined('B1171_FIXTURE_PREPEND'))return;define('B1171_FIXTURE_PREPEND',true);\$f=".var_export($opcacheResetSwitch,true).";\$p=(string)parse_url((string)(\$_SERVER['REQUEST_URI']??''),PHP_URL_PATH);\n"
    ."if(preg_match('~^/ald1n-b1144-[a-f0-9]{48}\\.php\$~D',\$p)!==1||!is_file(\$f))return;\$n=(int)trim((string)file_get_contents(\$f));if(\$n<1)return;file_put_contents(\$f,(string)(\$n-1));file_put_contents(\$f.'.log',\$p.\"\\n\",FILE_APPEND);opcache_reset();})();\n");
check(str_contains((string)file_get_contents($prependFile),"\\.php\$~D'")&&exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($prependFile).' 2>&1',$lintOut,$lintRc)!==false&&$lintRc===0,'OPCACHE_RESET_PREPEND_WRITTEN_AND_LINTED');
// Real Laravel behind php -S (cli-server SAPI) with OPcache on; requests carry Host: cms.ald1n.com.
// max_execution_time: a request that spins dies with a fatal naming its file and line in server.log (the CLI default 0 would hang the single-threaded server silently).
$startServer=static fn(&$pipes)=>proc_open([PHP_BINARY,'-d','max_execution_time=60','-d','opcache.enable=1','-d','auto_prepend_file='.$prependFile,'-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=2','-d','opcache.file_update_protection=0','-d','realpath_cache_ttl=10','-S','127.0.0.1:'.PORT,'-t',$active.'/public',$active.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],[0=>['pipe','r'],1=>['file',$base.'/server.log','a'],2=>['file',$base.'/server.log','a']],$pipes,$active.'/public',['PATH'=>getenv('PATH'),'HOME'=>$home]);
$server=$startServer($pipes);
$status=static fn(string $target):int=>B1171FixtureWeb::get(PORT,$target)['status'];$body=static fn(string $target,array $h=[]):string=>B1171FixtureWeb::get(PORT,$target,$h)['body'];
$themePost=static fn(string $form):array=>B1171FixtureWeb::get(PORT,'/tema',['Content-Type: application/x-www-form-urlencoded'],$form);
for($i=0;$i<60&&$status('/up')!==200;$i++)usleep(500000);check($status('/up')===200&&$status('/katalog')===404&&$status('/pravne-informacije')===404,'REAL_LARAVEL_SERVED_PRE_B1146');

$private=$home.'/.ald1n-b1171-state';$private1160=$home.'/.ald1n-b1160-state';$private1161=$home.'/.ald1n-b1161-state';$private1163=$home.'/.ald1n-b1163-state';$private1164=$home.'/.ald1n-b1164-state';$private1165=$home.'/.ald1n-b1165-state';$private1166=$home.'/.ald1n-b1166-state';$private1168=$home.'/.ald1n-b1168-state';$private1169=$home.'/.ald1n-b1169-state';$private1158=$home.'/.ald1n-b1158-state';$private1157=$home.'/.ald1n-b1157-state';$private1156=$home.'/.ald1n-b1156-state';$private1155=$home.'/.ald1n-b1155-state';$private1154=$home.'/.ald1n-b1154-state';$private1153=$home.'/.ald1n-b1153-state';$private1152=$home.'/.ald1n-b1152-state';$private1151=$home.'/.ald1n-b1151-state';$private1150=$home.'/.ald1n-b1150-state';$private1149=$home.'/.ald1n-b1149-state';$private1148=$home.'/.ald1n-b1148-state';$private1147=$home.'/.ald1n-b1147-state';$private1146=$home.'/.ald1n-b1146-state';$secrets=$base.'/probe-secrets';$faultLog=$base.'/faults.log';$stepLog=$base.'/steps.jsonl';$logDir=$retained.'/storage/logs';$configJSON=$base.'/run.json';$safeNow=strtotime('2026-11-11 13:00:00 UTC');
$switches=[];foreach(['dropCsp','dropJsonLd','dropVaryEdge','dropVaryAll','noHtaccess','rogueScript','rate429','edgeKeepsEmailOff','cssWrongType','cssTamperBody','upFails','statusFalse','opcacheReset'] as $k)$switches[$k]=$base.'/switch-'.$k;check($switches['opcacheReset']===$opcacheResetSwitch,'OPCACHE_RESET_SWITCH_IS_THE_PREPEND_ONE');$private1162=$home.'/.ald1n-b1162-state';$busyPidFile=$base.'/busy.pid';$allOutput='';file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','',FILE_APPEND);
$common=['php'=>PHP_BINARY,'allowedSapis'=>['cli-server'],'censusSeconds'=>20,'minFreeBytes'=>268435456,'scheduleGate'=>true,'fixedNow'=>$safeNow,'incoming'=>$incoming,'port'=>PORT,'secrets'=>$secrets,'faultLog'=>$faultLog,'logDir'=>$logDir,'root'=>$root,'home'=>$home,'stage'=>$stageDir,'b1146'=>$b1146,'b1145'=>$b1145,'b1144'=>$b1144,'b1134'=>$b1134,'busyPidFile'=>$busyPidFile,'db'=>['mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD]];
// $pin1150 .. $pin1154: the fixture's own report digests, state ids and route counts of the REAL B1151 to B1155 runs; $pin: the same facts of the REAL B1155 run (Report1121), for B1171 (explicit doubles; production pins its own as constants).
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
$loginCheck=null;$run=static function(array $actions=[],string $mode='install',array $overrides=[],array $extra=[])use($restartServer,&$loginCheck,&$hostOverrides,$configJSON,$tools,$b1169,$b1168,$b1166,$b1165,$b1164,$b1163,$b1161,$b1160,$b1158,$b1157,$b1156,$b1155,$b1154,$b1153,$b1152,$b1151,$b1150,$b1149,$b1148,$b1147,$private,$private1168,$private1169,$private1146,$private1147,$private1148,$private1149,$private1150,$private1151,$private1152,$private1153,$private1154,$private1155,$private1156,$private1157,$private1158,$private1160,$private1161,$private1162,$private1163,$private1164,$private1165,$private1166,$incoming,$stepLog,$switches,$common,&$allOutput,&$pin):array{
    $overrides=$overrides+$hostOverrides;
    file_put_contents($configJSON,json_encode($common+['overrides'=>$overrides,'switches'=>$switches,'tools'=>$tools,'b1169'=>$b1169,'b1168'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private,'pointer'=>$private.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1168Base'=>$private1168,'b1169Base'=>$private1169,'b1169ReportSHA256'=>$pin['report'],'b1169StateId'=>$pin['state'],'expectedRoutes'=>$pin['routes'],'expectedRoutesAfter'=>$pin['routes']+(B1171Payload::ROUTES_AFTER-B1171Payload::ROUTES),
        'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1171-app-check.php','mode'=>$mode,'stepLog'=>$stepLog,'actions'=>$actions]+$extra+($loginCheck===null?[]:['loginCheck'=>$loginCheck]),JSON_UNESCAPED_SLASHES));
    $restartServer();
    [$rc,$out,$err]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$tools.'/fixture-run.php',$configJSON]);
    echo "----- B1171 RUN mode=$mode rc=$rc -----\n".$out.($err!==''?"\nSTDERR=".substr($err,-2000)."\n":'');$allOutput.=$out;return [$rc,$out];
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

// 3. B1171 long before B1154 (no Report1120 yet, the B1147 to B1154 files absent): HOLD before any change. A decoy Report1114
// of B1149 (the HOLD of production, EXIT=2) sits beside the real reports later and must never satisfy a chain gate.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP='),'REFUSED_BEFORE_B1154');rmTree($private);
$decoy=$root.'/docs/operations/1114-B1149-INSTALLER-20261110-235500.md';file_put_contents($decoy,"B1149_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP='),'DECOY_1114_HOLD_REPORT_DOES_NOT_SATISFY_THE_CHAIN');rmTree($private);$results['beforeB1154']='HOLD_NOTHING_CHANGED_DECOY_1114_IGNORED';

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
// 5f. A B1171 attempt while only B1152 is installed (no Report1131, no B1154 state): HOLD with B1169_REPORT1138_MISSING, nothing changed (no new file, no backup, no state of this rollout kept).
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_ONLY_B1152_INSTALLED_NOTHING_CHANGED');rmTree($private);
$results['beforeB1154']=['onlyB1146'=>'HOLD_NOTHING_CHANGED_DECOY_1114_IGNORED','onlyB1152'=>'HOLD_B1169_REPORT1138_MISSING_NOTHING_CHANGED'];
// The merchant e-mail the legal pages show (support e-mail of the merchant policy), set before the B1153 baseline; the stored approval digest follows it.
$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_support_email','podrska@example.test',NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value='podrska@example.test'");$artisan(['cache:clear']);
$pdo()->prepare("UPDATE settings SET setting_value=? WHERE setting_key='public_checkout_approval_digest'")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);
$edge=new B1171FixtureWeb(PORT,$secrets,$switches,$active.'/public/.htaccess');$edgeGet=static fn(string $path):array=>$edge->fetch($path,[],bin2hex(random_bytes(8)));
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

// 5g2. A B1171 attempt with B1153 installed and B1154 not yet: HOLD with B1169_REPORT1138_MISSING, nothing changed.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_B1153_INSTALLED_NOTHING_CHANGED');rmTree($private);$results['beforeB1154']['onlyB1153']='HOLD_B1169_REPORT1138_MISSING_NOTHING_CHANGED';
$results['packageMutations']=$packageMutations;

// 5h. The real B1154 coordinator installs the admin shell (navigation, stylesheets and views) with the shop ON; its output becomes Report1120, the chain predecessor of B1171. The B1154 tree is the tree production has today (8574 files, commit ad901a58): every pre digest of the B1171 plan must hold in it.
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
// The tree is then the 8583-file tree of commit d2c07f62 (the tree production has today) and every pre digest of the B1171 plan holds in it.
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


// 5j. The real B1156 coordinator installs commissions, orders UI and its two migrations with the shop ON; its output becomes Report1122, the chain predecessor of THIS rollout. The tree is then the 8596-file tree of commit 94de4be5 (the tree production has today) and every pre digest of the B1171 plan holds in it; the database has 73 ran.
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
$results['chain']+=['b1156'=>'REAL_PASS_REPORT1122','fixtureRouteCountB1156'=>$pin1156['routes'],'fixtureRouteCountEquals579'=>$pin1156['routes']===B1171InstallCoordinator::ROUTES];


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
// stays the B1160 one here: the real B1161 run below writes it. B1171 adds no host state of its own.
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
// The B1163 and B1171 runs see the B1161 host state as the prior layer of their tree manifest: the measured vendor/composer digests are pinned for them (the same explicit double as for the B1161 run).
if($hsDiffers1161!==[])$hostOverrides['b1161HostState']=$hs1161;
$checkPreOf=static function(array $steps,array $digests)use($active):bool{foreach($steps as [$p,$kind]){$t=$active.'/'.$p;$sha=is_file($t)?hash_file('sha256',$t):null;if($sha!==$digests[$p][0])return false;}return true;};
$checkPre=static fn():bool=>$checkPreOf(B1171InstallCoordinator::STEPS,B1171InstallCoordinator::DIGESTS);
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
check(B1171InstallCoordinator::b1162ReportFacts($report1129Bytes)===['final'=>'HOLD_ROLLBACK_INCOMPLETE','phase'=>'ROLLBACK_INCOMPLETE'],'REPORT1129_DOUBLE_IS_A_TERMINAL_HOLD');
// 5q. The real B1163 coordinator installs its overlay (the 16 files of 0958f2f2) with the shop ON over that shape; its output becomes Report1131, the chain predecessor of THIS rollout.
// The tree is then the 8666-file tree of commit 0958f2f2; the database has 80 ran.
$cfg1163=$base.'/run1163.json';file_put_contents($cfg1163,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1163,'pointer'=>$private1163.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1161ReportSHA256'=>$pin1161['report'],'b1161StateId'=>$pin1161['state'],'expectedRoutes'=>$pin1161['routes'],'expectedRoutesAfter'=>$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1163-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1163.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1163,$e1163]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1163.'/fixture-run.php',$cfg1163]);echo "----- B1163 RUN rc=$rc -----\n".$o1163.($e1163!==''?"\nSTDERR=".substr($e1163,-2000)."\n":'');
check($rc===0&&lastRaw($o1163,'B1163_FINAL')===B1163InstallCoordinator::FINAL_PASS,'REAL_B1163_INSTALLED');
$report1131=$root.'/docs/operations/1131-B1163-INSTALLER-20261130-190946.md';file_put_contents($report1131,"B1163 fixture report\n".$o1163."EXIT=0\nREPORT=".$report1131."\n");
check(B1171InstallCoordinator::b1163Facts((string)file_get_contents($report1131),$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1131_TERMINAL_PASS');
$ptr1163=json_decode((string)file_get_contents($private1163.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1163=lastLine($o1163,'ROUTES_CHECK');
$pin1163=['report'=>hash_file('sha256',$report1131),'state'=>$ptr1163['id'],'routes'=>$routes1163['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1163['state'])===1&&is_int($pin1163['routes'])&&$pin1163['routes']===$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1163_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1163_SERVED');
check($checkPreOf(B1164InstallCoordinator::STEPS,B1164InstallCoordinator::DIGESTS),'AFTER_THE_REAL_B1163_EVERY_PRE_DIGEST_OF_THE_B1164_PLAN_HOLDS_THE_TREE_IS_COMMIT_0958F2F2');
// The host shape B1171 meets (Reports 1129 to 1131): the B1162 state ROLLED_BACK and a second B1162 HOLD report 1130 (HOLD_ROLLED_BACK_OLD_STATE_VERIFIED). Every B1171 run of
// this fixture meets this shape; case 23 changes one part of it at a time.
$seed1162('ROLLED_BACK');
$report1130=$root.'/docs/operations/1130-B1162-INSTALLER-20261130-153904.md';$report1130Bytes="B1162 fixture report (CI double of the shape of Report1130)\nB1162_PHASE=\"ROLLBACK_INTENT\"\nB1162_PHASE=\"ROLLED_BACK\"\nB1162_FINAL=HOLD_ROLLED_BACK_OLD_STATE_VERIFIED\nEXIT=2\n";
file_put_contents($report1130,$report1130Bytes);
check(B1171InstallCoordinator::b1162ReportFacts($report1130Bytes)===['final'=>'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED','phase'=>'ROLLED_BACK'],'REPORT1130_DOUBLE_IS_A_TERMINAL_HOLD');
$results['chain']+=['b1163'=>'REAL_PASS_REPORT1131','fixtureRouteCountB1163'=>$pin1163['routes'],'b1162'=>'STATE_ROLLED_BACK_AND_REPORTS_1129_1130_HOLD_PRESENT_FOR_THE_B1164_RUN_AND_EVERY_B1171_RUN'];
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
// B1171 reads one (the host's 1133 is a second B1164 report outside both patterns).
$cfg1165=$base.'/run1165.json';file_put_contents($cfg1165,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1165,'pointer'=>$private1165.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1164ReportSHA256'=>$pin1164['report'],'b1164StateId'=>$pin1164['state'],'expectedRoutes'=>$pin1164['routes'],'expectedRoutesAfter'=>$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1165-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1165.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1165,$e1165]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1165.'/fixture-run.php',$cfg1165]);echo "----- B1165 RUN rc=$rc -----\n".$o1165.($e1165!==''?"\nSTDERR=".substr($e1165,-2000)."\n":'');
check($rc===0&&lastRaw($o1165,'B1165_FINAL')===B1165InstallCoordinator::FINAL_PASS,'REAL_B1165_INSTALLED');
$report1134=$root.'/docs/operations/1134-B1165-INSTALLER-20261206-231728.md';file_put_contents($report1134,"B1165 fixture report\n".$o1165."EXIT=0\nREPORT=".$report1134."\n");
check(B1171InstallCoordinator::b1165Facts((string)file_get_contents($report1134),$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1134_TERMINAL_PASS');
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
check(B1171InstallCoordinator::b1166Facts((string)file_get_contents($report1135),$pin1165['routes']+(B1166Payload::ROUTES_AFTER-B1166Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1135_TERMINAL_PASS');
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
check(B1171InstallCoordinator::b1168Facts((string)file_get_contents($report1136),$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1136_TERMINAL_PASS');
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
check(B1171InstallCoordinator::b1169Facts((string)file_get_contents($report1138),$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1138_TERMINAL_PASS');
$ptr1169=json_decode((string)file_get_contents($private1169.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1169=lastLine($o1169,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1138),'state'=>$ptr1169['id'],'routes'=>$routes1169['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1169_RUN');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1169_SERVED');


// After B1168 every pre digest of the B1171 plan holds (the five modified app files and the config are the B1168 bytes, the config is the unclamped CONFIG_SHA one), the two new paths are absent, and the tree is the 8692-file tree.
$frameworkVersion=static fn():string=>sh(['php','-d','opcache.enable=0',$active.'/artisan','--version','--no-ansi'],$active);
$webauthnVersion=static function()use($active):string{$j=json_decode((string)file_get_contents($active.'/vendor/composer/installed.json'),true,512,JSON_THROW_ON_ERROR);foreach($j['packages'] as $p)if($p['name']==='web-auth/webauthn-lib')return (string)$p['version'];return 'ABSENT';};
// B1171 never touches vendor/ or composer.lock: their digests (the lock, installed.json, the three autoloader files) and the versions are pinned now and compared after the install and after every rollback.
const B1168_LOCK='e285e5f316e2e3c49a24584d512d22edd07eb53a896b39fc95865fcc6b8b7a68';
$autoloadFiles=['composer.lock','vendor/composer/installed.json','vendor/composer/installed.php','vendor/composer/autoload_classmap.php','vendor/composer/autoload_static.php'];
$autoloadDigests=static function()use($autoloadFiles,$active):array{$o=[];foreach($autoloadFiles as $f)$o[$f]=is_file($active.'/'.$f)?hash_file('sha256',$active.'/'.$f):'ABSENT';return $o;};
$autoloadBefore=$autoloadDigests();
check($checkPre()&&!in_array('ABSENT',$autoloadBefore,true)&&$autoloadBefore['composer.lock']===B1168_LOCK&&str_contains($frameworkVersion(),'13.44.1')&&$webauthnVersion()==='5.3.18','AFTER_THE_REAL_B1169_EVERY_PRE_DIGEST_OF_THE_B1171_PLAN_HOLDS_THE_VENDOR_IS_FRAMEWORK_13_44_1_WEBAUTHN_5_3_18_LOCK_E285E5F3:'.$frameworkVersion().$webauthnVersion());
$strayTemps=static function()use($plan,$active):array{$d=[];foreach($plan as $s)$d[dirname($active.'/'.$s['path'])]=true;$out=[];foreach(array_keys($d) as $dir)foreach(glob($dir.'/.*.b1171-*.tmp')?:[] as $f)$out[]=substr($f,strlen($active)+1);return $out;};
$vendorPre=static fn():bool=>$autoloadDigests()===$autoloadBefore&&str_contains($frameworkVersion(),'13.44.1')&&$webauthnVersion()==='5.3.18';
$results['chain']+=['b1165'=>'REAL_PASS_REPORT1134','b1166'=>'REAL_PASS_REPORT1135','b1168'=>'REAL_PASS_REPORT1136','b1169'=>'REAL_PASS_REPORT1138','fixtureRouteCountB1169'=>$pin['routes'],'fixtureRouteCountEquals602'=>$pin['routes']===B1171InstallCoordinator::ROUTES,'vendorPre'=>['framework'=>$frameworkVersion(),'webauthn'=>$webauthnVersion(),'autoload'=>$autoloadBefore]];

// ================================================================================================================================================================================
// B1171 proper: the five deletes and the two folders. The tree is now the 8694-file tree of the real B1169 (Report1138) and the shop is ON.
// ================================================================================================================================================================================
$folderRels=B1171InstallCoordinator::FOLDERS_REMOVED;$lgwDir=$active.'/'.$folderRels[0];$vendorDir=$active.'/'.$folderRels[1];
check(array_values(array_diff(scandir($vendorDir)?:[],['.','..']))===['liquid-glass-web']&&array_values(array_diff(scandir($lgwDir)?:[],['.','..']))===['LICENSE','geometry.js','liquid-glass.js']&&!is_link($vendorDir)&&!is_link($lgwDir),'THE_TWO_FOLDERS_HOLD_EXACTLY_THE_PINNED_FILES_AFTER_THE_REAL_B1169');
// MANIFEST-SHA256.txt is a host file outside the runtime manifest: the fixture writes the pinned bytes (git commit 8a776f8b, the pre-Build23 integrity manifest) as a plain file; the tool never writes it.
$gitBlob=static function(string $repo,string $rev,string $path):?string{$h=@proc_open(['git','-C',$repo,'show',$rev.':'.$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);if(!is_resource($h))return null;$out=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return proc_close($h)===0?$out:null;};
$manifestBytes=$gitBlob(dirname($tools,3),'8a776f8b8820f51791d990ae436c782944525eac','apps/cms/current/MANIFEST-SHA256.txt');
check(is_string($manifestBytes)&&hash('sha256',$manifestBytes)===B1171InstallCoordinator::MANIFEST_TXT_SHA256,'MANIFEST_SHA256_TXT_BYTES_FROM_GIT_HISTORY_THE_CHECKOUT_NEEDS_FULL_HISTORY');
$manifestTxt=$active.'/'.B1171InstallCoordinator::MANIFEST_TXT;check(!file_exists($manifestTxt)&&file_put_contents($manifestTxt,$manifestBytes)===strlen($manifestBytes)&&chmod($manifestTxt,0644),'MANIFEST_SHA256_TXT_PLACED_AS_A_PLAIN_FILE');
$listed=static fn():bool=>preg_match('/^app:release-integrity(\s|$)/m',$artisan(['list','--raw']))===1;
check($listed(),'THE_REMOVED_COMMAND_IS_LISTED_BEFORE');
// A full picture of what the delete touches: per file digest, mode, mtime, group and inode (or ABSENT or LINK); per folder mode, group and exact content; the manifest file. Equal pictures = nothing changed.
$snap=static function()use($plan,$folderRels,$active,$manifestTxt):array{
    $o=['files'=>[],'folders'=>[]];
    foreach($plan as $s){$t=$active.'/'.$s['path'];clearstatcache(true,$t);$o['files'][$s['path']]=is_link($t)?'LINK':(is_file($t)?hash_file('sha256',$t).':'.sprintf('%04o',fileperms($t)&07777).':'.filemtime($t).':'.filegroup($t).':'.fileinode($t):'ABSENT');}
    foreach($folderRels as $r){$d=$active.'/'.$r;clearstatcache(true,$d);$o['folders'][$r]=is_link($d)?'LINK':(is_dir($d)?sprintf('%04o',fileperms($d)&07777).':'.filegroup($d).':'.implode(',',array_values(array_diff(scandir($d)?:[],['.','..']))):'ABSENT');}
    clearstatcache(true,$manifestTxt);$o['manifestTxt']=is_link($manifestTxt)?'LINK':(is_file($manifestTxt)?hash_file('sha256',$manifestTxt).':'.filemtime($manifestTxt).':'.fileinode($manifestTxt):'ABSENT');return $o;};
$before=$snap();
check(count(array_filter($before['files'],static fn($v)=>$v==='ABSENT'||$v==='LINK'))===0&&!in_array('ABSENT',$before['folders'],true)&&$before['manifestTxt']!=='ABSENT','THE_PICTURE_BEFORE_HAS_ALL_FIVE_FILES_BOTH_FOLDERS_AND_THE_MANIFEST_FILE');
$fileMeta=static function(string $path)use($active):array{$t=$active.'/'.$path;clearstatcache(true,$t);return ['mode'=>fileperms($t)&07777,'gid'=>filegroup($t),'ino'=>fileinode($t),'sha'=>hash_file('sha256',$t)];};
$metaBefore=[];foreach($plan as $s)$metaBefore[$s['path']]=$fileMeta($s['path']);
$folderModes=[];foreach($folderRels as $r){clearstatcache(true,$active.'/'.$r);$folderModes[$r]=['mode'=>fileperms($active.'/'.$r)&07777,'gid'=>filegroup($active.'/'.$r)];}
// The picture of the state files of the coordinator: the transaction directory it created last (id from the pointer).
$stateNow=static function()use($private):array{$p=json_decode((string)file_get_contents($private.'/current.json'),true,8,JSON_THROW_ON_ERROR);return json_decode((string)file_get_contents($p['private'].'/state.json'),true,512,JSON_THROW_ON_ERROR);};
$reset=static function()use($private,$secrets,$faultLog,$stepLog,$logDir,$artisan,$tree,$status,$switches,$envFile,$envOriginal):void{
    rmTree($private);foreach(array_merge([$secrets,$faultLog,$stepLog],array_values($switches),glob($logDir.'/laravel*.log')?:[]) as $f)if(file_exists($f))unlink($f);file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','');file_put_contents($envFile,$envOriginal);$artisan(['cache:clear']);
    check($tree()==='PRE','RESET_TREE_PRE');sleep(3);check($status('/login')===200,'RESET_WARM_LOGIN');
};
$allSteps=static fn():array=>['GROUP_DONE_B'=>['stepSmoke'],'AFTER_INVALIDATE'=>['stepSmoke']];
$allRestores=static fn():array=>['AFTER_RESTORE_1'=>['stepSmoke']];
$stepRows=static fn():array=>array_map(static fn($l)=>json_decode($l,true),array_values(array_filter(explode("\n",(string)@file_get_contents($stepLog)))));
$block=static function(string $o):array{check(preg_match("/^bash -e <<'B1171_RECOVERY'\n(.*?)\nB1171_RECOVERY$/ms",$o,$m)===1,'RECOVERY_BLOCK_PRESENT');return explode("\n",$m[1]);};
$runBlock=static function(array $lines):array{$p=proc_open(['bash','-e'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fwrite($pipes[0],implode("\n",$lines)."\n");fclose($pipes[0]);$out=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return ['rc'=>proc_close($p),'out'=>$out];};
$conflictNow=(new DateTimeImmutable('2026-11-11 02:10:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
$nothingChanged=static fn(string $o):bool=>!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_FOLDER_REMOVED=')&&!str_contains($o,'OVERLAY_ROLLBACK=');

// 6. A route cache present: the preflight HOLDs; the cache is never touched.
$artisan(['route:cache']);$cacheBefore=$routeCacheSHA();check($cacheBefore!==null,'ROUTE_CACHE_CREATED');$reset();
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('ROUTE_CACHE_PRESENT_NOTHING_CHANGED',$p['blockers'],true)&&$nothingChanged($o)&&$snap()===$before&&$routeCacheSHA()===$cacheBefore,'ROUTE_CACHE_PRESENT_HOLD_UNTOUCHED');
$artisan(['route:clear']);check($routeCacheSHA()===null,'FIXTURE_ROUTE_CACHE_REMOVED');$reset();$results['routeCachePresent']='HOLD_NOTHING_CHANGED_CACHE_BYTES_UNCHANGED';
// 6b. The chain gate on Report1138 (and on the B1169 state it names): every way of not being the verified B1169 PASS is a HOLD with nothing changed.
$gate=static function(string $code,string $name,array $overrides=[])use($run,$tree,$reset,$snap,$before,$nothingChanged):void{
    [$rc,$o]=$run([],'install',$overrides);$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array($code,$p['blockers'],true)&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'CHAIN_GATE_'.$name.':'.json_encode($p['blockers']));$reset();
};
$decoy1138=$root.'/docs/operations/1138-B1169-INSTALLER-20261211-101000.md';
rename($report1138,$report1138.'.moved');$gate('B1169_REPORT1138_MISSING','REPORT_1138_MISSING');
file_put_contents($decoy1138,"B1169_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");$gate('B1169_REPORT_NOT_TERMINAL_PASS','DECOY_1138_IS_NOT_A_PASS');
rename($report1138.'.moved',$report1138);$gate('B1169_REPORT1138_AMBIGUOUS','TWO_1138_REPORTS');unlink($decoy1138);
// The earlier B1169 report of the host (1137, a HOLD run) is another number: it never makes the chain gate ambiguous and never satisfies it.
$decoy1137=$root.'/docs/operations/1137-B1169-INSTALLER-20261211-081414.md';file_put_contents($decoy1137,"B1169_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',[]);$p=lastLine($o,'PREFLIGHT');check(is_array($p)&&preg_grep('/^B1169_/',$p['blockers'])===[]&&$nothingChanged($o),'REPORT1137_IS_NOT_A_CHAIN_GATE_AND_NOT_AMBIGUOUS:'.json_encode($p['blockers']??null));unlink($decoy1137);$reset();
$gate('B1169_REPORT1138_DIGEST_DIFFERS_FROM_THE_PINNED_ONE','REPORT_DIGEST_DIFFERS_FROM_THE_PRODUCTION_PIN',['b1169ReportSHA256'=>str_repeat('d',64)]);
$gate('B1169_STATE_ID_DIFFERS_FROM_THE_PINNED_ONE','STATE_ID_DIFFERS',['b1169StateId'=>str_repeat('a',32)]);
$gate('B1169_REPORT_PINS_NOT_FILLED_IN','ZERO_REPORT_PIN',['b1169ReportSHA256'=>str_repeat('0',64)]);
$gate('B1169_REPORT_PINS_NOT_FILLED_IN','ZERO_STATE_PIN',['b1169StateId'=>str_repeat('0',32)]);
if(B1171Payload::CHAIN_PINS_FILLED)$gate('B1169_REPORT1138_DIGEST_DIFFERS_FROM_THE_PINNED_ONE','THE_PRODUCTION_PINS_DO_NOT_MATCH_THE_FIXTURE_REPORT',['b1169ReportSHA256'=>B1171InstallCoordinator::B1169_REPORT_SHA256,'b1169StateId'=>B1171InstallCoordinator::B1169_STATE_ID]);
else $gate('B1169_REPORT_PINS_NOT_FILLED_IN','THE_UNFILLED_PRODUCTION_PINS',['b1169ReportSHA256'=>B1171InstallCoordinator::B1169_REPORT_SHA256,'b1169StateId'=>B1171InstallCoordinator::B1169_STATE_ID]);
$stateFile=$private1169.'/'.$pin['state'].'/state.json';$stateOriginal=(string)file_get_contents($stateFile);check(str_contains($stateOriginal,'"phase":"INSTALLED_PASS"'),'THE_B1169_STATE_IS_INSTALLED_PASS');file_put_contents($stateFile,str_replace('"phase":"INSTALLED_PASS"','"phase":"ROLLED_BACK"',$stateOriginal));
$gate('B1169_STATE_NOT_INSTALLED_PASS','B1169_STATE_NOT_INSTALLED_PASS');file_put_contents($stateFile,$stateOriginal);
// Reports 1132 (B1164), 1135 (B1166) and 1136 (B1168) are no longer the chain predecessor: moved away, the chain gate still holds on Report1138 alone (no B1161 to B1168 blocker).
rename($report1132,$report1132.'.moved');rename($report1135,$report1135.'.moved');rename($report1136,$report1136.'.moved');[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',[]);$p=lastLine($o,'PREFLIGHT');rename($report1132.'.moved',$report1132);rename($report1135.'.moved',$report1135);rename($report1136.'.moved',$report1136);
check(is_array($p)&&preg_grep('/^(B1161_|B1163_|B1164_|B1165_|B1166_|B1168_|B1169_)/',$p['blockers'])===[]&&$nothingChanged($o)&&$tree()==='PRE','REPORT1132_1135_AND_1136_ARE_NOT_CHAIN_GATES_OF_B1171:'.json_encode($p['blockers']??null));$reset();
// The production pins are the archived Report1138 (its sha256 is that of the git blob, its state id the one it printed), checked where the repository is the checkout (CI).
foreach(glob(dirname($tools,3).'/docs/operations/1138-B1169-INSTALLER-*.md')?:[] as $repoReport)check(B1171Payload::CHAIN_PINS_FILLED&&hash_file('sha256',$repoReport)===B1171InstallCoordinator::B1169_REPORT_SHA256&&B1171InstallCoordinator::b1169Facts((string)file_get_contents($repoReport))['phase']==='INSTALLED_PASS'&&str_contains((string)file_get_contents($repoReport),'.ald1n-b1169-state/'.B1171InstallCoordinator::B1169_STATE_ID.'/'),'THE_ARCHIVED_REPORT1138_HAS_THE_PINNED_DIGEST_AND_STATE_ID');
if(glob(dirname($tools,3).'/docs/operations/1138-B1169-INSTALLER-*.md')===[])check(!B1171Payload::CHAIN_PINS_FILLED&&B1171InstallCoordinator::B1169_REPORT_SHA256===str_repeat('0',64),'WITHOUT_REPORT1138_THE_PRODUCTION_PINS_ARE_UNFILLED');
$results['chainGate']=['report1138Missing'=>'HOLD','decoy1138'=>'HOLD','report1137IsNotAGate'=>'NO_B1169_BLOCKER','report1132_1135_1136AbsentAreNotGates'=>'NO_B1161_TO_B1169_BLOCKER','pinsNotFilledIn'=>'HOLD_B1169_REPORT_PINS_NOT_FILLED_IN','productionPinsOnTheFixtureReport'=>B1171Payload::CHAIN_PINS_FILLED?'HOLD_DIGEST_DIFFERS':'HOLD_NOT_FILLED_IN','twoReports'=>'HOLD','digestPin'=>'HOLD','stateId'=>'HOLD','stateNotInstalledPass'=>'HOLD','nothingChanged'=>true];
// 6c. APP_URL exactly the pinned origin; the backup windows (02:30 and Sunday 03:10): HOLD with nothing changed.
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=https://cms.ald1n.com/',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_WITH_TRAILING_SLASH');check((string)file_get_contents($envFile)===$envOriginal,'ENV_RESTORED_BY_THE_RESET');
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=http://cms.ald1n.com',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_PLAIN_HTTP');
[$rc,$o]=$run([],'install',['fixedNow'=>$conflictNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z]+$/D',$p['blockers'])!==[]&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'INSTALL_INSIDE_THE_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$sundayNow=(new DateTimeImmutable('2026-11-15 02:55:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
[$rc,$o]=$run([],'install',['fixedNow'=>$sundayNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z_]+$/D',$p['blockers'])!==[]&&$nothingChanged($o)&&$snap()===$before,'INSTALL_INSIDE_THE_SUNDAY_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$hp0=array_key_first(B1161InstallCoordinator::HOST_STATE);$hf0=$active.'/'.$hp0;$hOrig0=(string)file_get_contents($hf0);file_put_contents($hf0,$hOrig0."\n// tampered\n");
[$rc,$o]=$run();check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&str_contains($o,'TREE_MISMATCH_PATHS')&&str_contains($o,basename($hp0))&&$nothingChanged($o),'A_PINNED_VENDOR_FILE_CHANGED_ON_THE_HOST_HOLDS_AND_NAMES_THE_FILE');
file_put_contents($hf0,$hOrig0);check(hash_file('sha256',$hf0)===($hostOverrides['b1161HostState'][$hp0][1]??B1161InstallCoordinator::HOST_STATE[$hp0][1]),'THE_TAMPERED_VENDOR_FILE_IS_RESTORED');$reset();
$results['windowsAndOrigin']='HOLD_NOTHING_CHANGED_APP_URL_SLASH_HTTP_BACKUP_WINDOWS_TAMPERED_VENDOR_FILE';

// 7. The manifests of the real chain build: 8694 before, 8689 after; a wrong pre digest of a delete step fails closed.
[$rc,$o]=$run([],'install',[],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&$mp===['hostManifest'=>B1171InstallCoordinator::HOST_TREE_FILES,'installedManifest'=>B1171InstallCoordinator::installedTreeFiles()]&&$mp['hostManifest']===8694&&$mp['installedManifest']===8689,'BOTH_MANIFESTS_BUILD_ON_THE_REAL_CHAIN_8694_AND_8689:'.json_encode($mp));
$wrongPre=array_map(static fn($s)=>$s['path']==='public/assets/js/ald1n-liquid-glass-r3.js'?['preSHA256'=>str_repeat('a',64)]+$s:$s,$plan);
[$rc,$o]=$run([],'install',['plan'=>$wrongPre],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&($mp['hostManifest']??null)===B1171InstallCoordinator::HOST_TREE_FILES&&is_string($mp['installedManifest']??null)&&str_starts_with($mp['installedManifest'],'B1171_MANIFEST'),'A_WRONG_DELETE_PRE_DIGEST_FAILS_CLOSED_IN_THE_INSTALLED_MANIFEST:'.json_encode($mp));$reset();
$results['manifests']='BUILD_ON_THE_REAL_CHAIN_8694_8689_WRONG_DELETE_PRE_FAILS_CLOSED';

// 8. The delete HOLDs at coordinator level (the real preflight, plan and state): each leaves the tree, the folders, the manifest file and the private area exactly as they were.
$holdCase=static function(string $name,string $gateCode,array $alsoBlockers,callable $arm,callable $disarm,string $gateKey='deleteTargetsPinnedAndFoldersExact')use($run,$snap,$before,$tree,$reset,$strayTemps,$private,$nothingChanged):void{
    $arm();$armed=$snap();check($armed!==$before,'DELETE_HOLD_ARM_CHANGED_NOTHING_'.$name);
    [$rc,$o]=$run([],'install');$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&is_array($p)&&($p['gates'][$gateKey]??null)===$gateCode&&array_diff($alsoBlockers,$p['blockers'])===[]&&$nothingChanged($o)&&$snap()===$armed&&$strayTemps()===[]&&glob($private.'/*/trash/*')===[]&&!str_contains($o,'RESUMED_INTERRUPTED_INSTALL='),'DELETE_HOLD_'.$name.':'.json_encode([$rc,$p['gates'][$gateKey]??null,$p['blockers']??null]));
    $disarm();check($snap()===$before,'DELETE_HOLD_DISARMED_'.$name);$reset();
};
$f=static fn(string $rel):string=>$active.'/'.$rel;
$lg='public/assets/js/vendor/liquid-glass-web/';$r3='public/assets/js/ald1n-liquid-glass-r3.js';$ric='app/Console/Commands/ReleaseIntegrityCommand.php';
// 8a. An unexpected file, a dotfile or a directory in the folders the install is about to remove: HOLD, zero changes.
$holdCase('UNEXPECTED_FILE_IN_LIQUID_GLASS_WEB','DELETE_FOLDER_UNEXPECTED_CONTENT',[],static function()use($f,$lg):void{file_put_contents($f($lg.'extra.txt'),"not pinned\n");},static function()use($f,$lg):void{unlink($f($lg.'extra.txt'));});
$holdCase('DOTFILE_IN_LIQUID_GLASS_WEB','DELETE_FOLDER_UNEXPECTED_CONTENT',[],static function()use($f,$lg):void{file_put_contents($f($lg.'.keep'),'');},static function()use($f,$lg):void{unlink($f($lg.'.keep'));});
$holdCase('UNEXPECTED_FILE_IN_VENDOR','DELETE_FOLDER_UNEXPECTED_CONTENT',[],static function()use($f):void{file_put_contents($f('public/assets/js/vendor/other.js'),"x\n");},static function()use($f):void{unlink($f('public/assets/js/vendor/other.js'));});
$holdCase('UNEXPECTED_DIRECTORY_IN_VENDOR','DELETE_FOLDER_UNEXPECTED_CONTENT',[],static function()use($f):void{mkdir($f('public/assets/js/vendor/other'),0755);},static function()use($f):void{rmdir($f('public/assets/js/vendor/other'));});
// 8b. A wrong pre digest of ANY of the five files (the bytes changed in place, same inode; restored with the old mtime): HOLD, UNKNOWN_PRE_STATE_REFUSED, zero changes.
foreach($plan as $s){
    $path=$s['path'];$orig=(string)file_get_contents($f($path));$mtime=filemtime($f($path));
    $holdCase('WRONG_PRE_DIGEST_OF_STEP_'.$s['n'],'DELETE_PRE_DIGEST_DIFFERS',['UNKNOWN_PRE_STATE_REFUSED'],static function()use($f,$path,$orig):void{file_put_contents($f($path),$orig."\n// foreign local edit\n");},static function()use($f,$path,$orig,$mtime):void{file_put_contents($f($path),$orig);touch($f($path),$mtime);clearstatcache(true,$f($path));});
}
// 8c. A symlink on a pinned file, and on either folder: HOLD, zero changes. The real file waits in $base meanwhile.
foreach([[$r3,'DELETE_PATH_SYMLINK','LINK_ON_THE_JS_FILE'],[$lg.'geometry.js','DELETE_PATH_SYMLINK','LINK_ON_A_FILE_IN_THE_FOLDER'],[$ric,'DELETE_PATH_SYMLINK','LINK_ON_THE_COMMAND_FILE']] as [$path,$code,$name]){
    $saved=$base.'/saved-'.md5($path);
    $holdCase($name,$code,['TARGET_IS_SYMLINK'],static function()use($f,$path,$saved):void{rename($f($path),$saved);symlink($saved,$f($path));},static function()use($f,$path,$saved):void{unlink($f($path));rename($saved,$f($path));});
}
foreach([['public/assets/js/vendor/liquid-glass-web','LINK_ON_THE_INNER_FOLDER'],['public/assets/js/vendor','LINK_ON_THE_OUTER_FOLDER']] as [$dir,$name]){
    $saved=$base.'/saved-dir-'.md5($dir);
    $holdCase($name,'DELETE_FOLDER_MISSING_OR_LINK',[],static function()use($f,$dir,$saved):void{rename($f($dir),$saved);symlink($saved,$f($dir));},static function()use($f,$dir,$saved):void{unlink($f($dir));rename($saved,$f($dir));});
}
// 8d. A file already absent at the start: a HOLD (the tree gate cannot pass either); and everything already deleted without a state of this tool: a HOLD with its own blocker, not a pass.
foreach([[$ric,'DELETE_TARGET_ABSENT_AT_START','ABSENT_COMMAND_FILE'],[$r3,'DELETE_TARGET_ABSENT_AT_START','ABSENT_JS_FILE'],[$lg.'geometry.js','DELETE_FOLDER_UNEXPECTED_CONTENT','ABSENT_FILE_IN_THE_FOLDER']] as [$path,$code,$name]){
    $saved=$base.'/absent-'.md5($path);
    $holdCase($name,$code,['UNKNOWN_PRE_STATE_REFUSED'],static function()use($f,$path,$saved):void{rename($f($path),$saved);},static function()use($f,$path,$saved):void{rename($saved,$f($path));});
}
$savedVendor=$base.'/absent-vendor';$savedRic=$base.'/absent-ric';$savedR3=$base.'/absent-r3';
$holdCase('EVERYTHING_ALREADY_DELETED_WITHOUT_A_STATE','DELETE_FOLDER_MISSING_OR_LINK',['OVERLAY_ALREADY_PRESENT_WITHOUT_B1171_STATE_NO_BACKUP_NOTHING_CHANGED'],
    static function()use($f,$savedVendor,$savedRic,$savedR3,$ric,$r3):void{rename($f('public/assets/js/vendor'),$savedVendor);rename($f($ric),$savedRic);rename($f($r3),$savedR3);},
    static function()use($f,$savedVendor,$savedRic,$savedR3,$ric,$r3):void{rename($savedVendor,$f('public/assets/js/vendor'));rename($savedRic,$f($ric));rename($savedR3,$f($r3));});
// 8e. MANIFEST-SHA256.txt changed, missing or a symlink: HOLD (the tool never writes it, and never installs over a changed one).
$mOrig=(string)file_get_contents($manifestTxt);$mMtime=filemtime($manifestTxt);$mSaved=$base.'/manifest-saved';
$holdCase('MANIFEST_TXT_CHANGED','MANIFEST_SHA256_TXT_CHANGED',[],static function()use($manifestTxt,$mOrig):void{file_put_contents($manifestTxt,$mOrig."\n");},static function()use($manifestTxt,$mOrig,$mMtime):void{file_put_contents($manifestTxt,$mOrig);touch($manifestTxt,$mMtime);clearstatcache(true,$manifestTxt);},'manifestSha256TxtUnchanged');
$holdCase('MANIFEST_TXT_MISSING','MANIFEST_SHA256_TXT_MISSING_OR_LINK',[],static function()use($manifestTxt,$mSaved):void{rename($manifestTxt,$mSaved);},static function()use($manifestTxt,$mSaved):void{rename($mSaved,$manifestTxt);},'manifestSha256TxtUnchanged');
$holdCase('MANIFEST_TXT_IS_A_SYMLINK','MANIFEST_SHA256_TXT_MISSING_OR_LINK',[],static function()use($manifestTxt,$mSaved):void{rename($manifestTxt,$mSaved);symlink($mSaved,$manifestTxt);},static function()use($manifestTxt,$mSaved):void{unlink($manifestTxt);rename($mSaved,$manifestTxt);},'manifestSha256TxtUnchanged');
$results['deleteHolds']=['unexpectedFileDotfileDirectoryInEitherFolder'=>'HOLD_NOTHING_CHANGED','wrongPreDigestOfEachOfTheFiveFiles'=>'HOLD_NOTHING_CHANGED','symlinkOnAFileOrOnEitherFolder'=>'HOLD_NOTHING_CHANGED','oneFileAlreadyAbsent'=>'HOLD_NOTHING_CHANGED','everythingAlreadyDeletedWithoutState'=>'HOLD_NOTHING_CHANGED','manifestTxtChangedMissingOrLink'=>'HOLD_NOTHING_CHANGED'];

// 9. Preflight facts of the OLD state (the B1169 tree): no blocker, the delete gate counts, the manifest file, the command still listed, the 8694-file tree, 80 ran 0 pending, nothing written.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$pf=allLines($o,'PREFLIGHT')[0]??null;
check(is_array($pf)&&$pf['blockers']===[]&&$pf['gates']['deleteTargetsPinnedAndFoldersExact']==='PASS'&&$pf['gates']['manifestSha256TxtUnchanged']==='PASS'&&$pf['gates']['removedCommandAbsentFromArtisanList']==='PASS'&&$pf['gates']['chainB1169Report1138']==='PASS'
    &&$pf['values']['deleteGate']['deletes']===5&&$pf['values']['deleteGate']['folders']===$folderRels&&$pf['values']['deleteGate']['trashSameDevice']===true&&$pf['values']['manifestSha256Txt']['unchanged']===true&&$pf['values']['manifestSha256Txt']['sha256']===B1171InstallCoordinator::MANIFEST_TXT_SHA256&&$pf['values']['removedCommandListed']===true
    &&($pf['values']['tree']['verifiedFiles']??null)===8694&&($pf['values']['migrations']['ran']??null)===80&&($pf['values']['migrations']['pending']??null)===[]&&$pf['values']['scope']['payloadUnderConfigComposerEnv']===0&&$pf['values']['scope']['config']==='NONE','PREFLIGHT_FACTS_OF_THE_OLD_STATE:'.json_encode(array_intersect_key($pf['values']??[],array_flip(['deleteGate','manifestSha256Txt','removedCommandListed','tree','scope']))+['gates'=>$pf['gates']??null,'blockers'=>$pf['blockers']??null]));
$rcOld=allLines($o,'ROUTES_CHECK')[0]??null;check(is_array($rcOld)&&$rcOld['routeCount']===$pin['routes']&&$rcOld['installed']===false,'ROUTE_COUNT_IS_THE_B1169_COUNT_BEFORE:'.json_encode($rcOld));
check($tree()==='PRE'&&$nothingChanged($o)&&$snap()===$before,'PREFLIGHT_FACTS_NOTHING_CHANGED');$reset();
// 9b. With the shop OFF a fresh install HOLDs; the switch is never written. A failure before the first delete changes nothing.
$shopOff();sleep(3);[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&in_array('SHOP_IS_OFF_B1171_INSTALLS_ONLY_WITH_THE_SHOP_ON_NOTHING_CHANGED',$p['blockers'],true)&&$nothingChanged($o)&&$shopFlag()===null&&$snap()===$before,'SHOP_OFF_HOLDS_NOTHING_CHANGED');$shopOn();sleep(3);$reset();
[$rc,$o]=$run(['BEFORE_STEP_1'=>['fail']]);check($rc===2&&$tree()==='PRE'&&$snap()===$before&&!str_contains($o,'OVERLAY_STEP=')&&$strayTemps()===[],'A_FAILURE_BEFORE_THE_FIRST_DELETE_CHANGES_NOTHING:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));$reset();
$results['preflightFacts']='DELETE_GATE_5_FILES_2_FOLDERS_MANIFEST_TXT_UNCHANGED_COMMAND_LISTED_8694_FILES_80_RAN_0_PENDING';

// 9c. B1171b: the host baseline. On the host the ad feed (PR 374) was merged by hand (report 1139: three files differ from the B1169 manifest, two files more, one route more). Here the fixture does the same with
// its own bytes (the production digests cannot be reproduced) and passes its own digests as the explicit double 'adoptedPins'. The production pins must HOLD on these bytes; a third digest, a mix, a missing or
// altered feed file must HOLD; a HOLD leaves a state the next run accepts; the install, the rerun and the owner rollback work on the adopted tree (8696 -> 8691 files, one route more) and never write the five files.
$adoptAdd=['app/Providers/AppServiceProvider.php'=>"\n// fixture: ad feed provider line merged by hand\n",'routes/web.php'=>"\n\\Illuminate\\Support\\Facades\\Route::get('/ad-feed-fixture-probe',static fn()=>response('ok'))->name('ad-feed.trazimnudim');\n",'config/services.php'=>"\n// fixture: ad feed config merged by hand\n"];
$feedBytes=['app/Services/AdFeedService.php'=>"<?php\n// fixture ad feed service\n",'app/Http/Controllers/AdFeedController.php'=>"<?php\n// fixture ad feed controller\n"];
check(array_keys($adoptAdd)===array_keys(B1171InstallCoordinator::HOST_ADOPTED)&&array_keys($feedBytes)===array_keys(B1171InstallCoordinator::HOST_ADOPTED_NEW),'ADOPTED_FIXTURE_FILES_ARE_THE_PINNED_PATHS');
$origBytes=[];foreach($adoptAdd as $p=>$add){$origBytes[$p]=(string)file_get_contents($active.'/'.$p);check($origBytes[$p]!==''&&!str_contains($origBytes[$p],'?>')&&!file_exists($active.'/app/Services/AdFeedService.php')&&!file_exists($active.'/app/Http/Controllers/AdFeedController.php'),'ADOPTED_FIXTURE_START_IS_THE_CLEAN_B1169_TREE:'.$p);}
$adopt=static function(array $skip=[])use($adoptAdd,$feedBytes,$origBytes,$active):void{
    foreach($adoptAdd as $p=>$add)if(!in_array($p,$skip,true))file_put_contents($active.'/'.$p,$origBytes[$p].$add);
    foreach($feedBytes as $p=>$b)if(!in_array($p,$skip,true)){file_put_contents($active.'/'.$p,$b);chmod($active.'/'.$p,0644);}
};
$unadopt=static function()use($adoptAdd,$feedBytes,$origBytes,$active):void{
    foreach($adoptAdd as $p=>$add)file_put_contents($active.'/'.$p,$origBytes[$p]);foreach($feedBytes as $p=>$b)if(file_exists($active.'/'.$p))unlink($active.'/'.$p);
    foreach($origBytes as $p=>$b)check(hash_file('sha256',$active.'/'.$p)===hash('sha256',$b),'ADOPTED_FIXTURE_CLEAN_BYTES_BACK:'.$p);
};
$adopt();$adoptedPins=[];foreach(array_merge(array_keys($adoptAdd),array_keys($feedBytes)) as $p)$adoptedPins[$p]=hash_file('sha256',$active.'/'.$p);
$ovAd=['adoptedPins'=>$adoptedPins];$blockersOf=static fn(string $o):array=>(lastLine($o,'PREFLIGHT')['blockers']??['NO_PREFLIGHT_LINE']);
// A. The production pins are not these bytes: HOLD, nothing changed. The state this HOLD leaves is accepted by the next run (B, no reset in between).
[$rc,$o]=$run();check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED',$blockersOf($o),true)&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'ADOPTED_BYTES_WITH_THE_PRODUCTION_PINS_HOLD:'.json_encode($blockersOf($o)));
// B. Same private state, the matching pins: the preflight is clean and prints the baseline, the 8696-file tree and the one extra route; nothing is written.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',$ovAd);$pf=allLines($o,'PREFLIGHT')[0]??null;$rtsA=allLines($o,'ROUTES_CHECK')[0]??null;
check(is_array($pf)&&$pf['blockers']===[]&&$pf['gates']['hostBaselineB1169CleanOrHostAdopted']==='PASS'&&$pf['values']['hostBaseline']['mode']==='HOST_ADOPTED_FEED_MERGED_BY_HAND'&&$pf['values']['hostBaseline']['found']===$adoptedPins
    &&$pf['values']['hostBaseline']['treeFilesBefore']===8696&&$pf['values']['hostBaseline']['treeFilesAfter']===8691&&($pf['values']['tree']['verifiedFiles']??null)===8696&&is_array($rtsA)&&$rtsA['routeCount']===$pin['routes']+1&&$rtsA['expectedRouteCount']===$pin['routes']+1&&!str_contains(json_encode($rtsA['newWebRoutes']??[]),'ad-feed'),'ADOPTED_BASELINE_PREFLIGHT_IS_CLEAN_8696_FILES_ONE_ROUTE_MORE:'.json_encode([$pf['blockers']??null,$pf['values']['hostBaseline']??null,$rtsA]));
check($tree()==='PRE'&&$nothingChanged($o)&&$snap()===$before,'ADOPTED_BASELINE_PREFLIGHT_CHANGED_NOTHING');$reset();
// C. Every other state is a HOLD with nothing changed: a mix, a third digest on each shared file, a missing and an altered feed file, a feed file without the adopted state, a clean tree with the adopted route count.
$holdAd=static function(string $code,string $name)use($run,$ovAd,$blockersOf,$nothingChanged,$tree,$snap,$before,$reset):void{
    [$rc,$o]=$run([],'install',$ovAd);check($rc===2&&lastLine($o,'B1171_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array($code,$blockersOf($o),true)&&$nothingChanged($o)&&$tree()==='PRE'&&$snap()===$before,'ADOPTED_HOLD_'.$name.':'.json_encode($blockersOf($o)));$reset();
};
$unadopt();$adopt(['routes/web.php']);$holdAd('HOST_BASELINE_MIXED_B1169_AND_ADOPTED_FILES','MIX_ROUTES_CLEAN_THE_REST_ADOPTED');
foreach(array_keys($adoptAdd) as $p){$unadopt();$adopt();file_put_contents($active.'/'.$p,"\n// a third state\n",FILE_APPEND);$holdAd('HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','THIRD_DIGEST_'.$p);}
foreach(array_keys($feedBytes) as $p){
    $unadopt();$adopt([$p]);$holdAd('HOST_BASELINE_FEED_FILE_MISSING','FEED_FILE_MISSING_'.$p);
    $unadopt();$adopt();file_put_contents($active.'/'.$p,"// altered\n",FILE_APPEND);$holdAd('HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS','FEED_FILE_ALTERED_'.$p);
    $unadopt();file_put_contents($active.'/'.$p,$feedBytes[$p]);chmod($active.'/'.$p,0644);$holdAd('HOST_BASELINE_FEED_FILES_WITHOUT_ADOPTED_STATE','FEED_FILE_ON_A_CLEAN_TREE_'.$p);
}
$unadopt();
// D. The install on the adopted tree: five files and two folders deleted, 8696 -> 8691, route count one more and unchanged by the install, the five adopted files byte for byte untouched; rerun; owner rollback.
$adopt();[$rc,$o]=$run($allSteps(),'install',$ovAd);$resA=lastLine($o,'B1171_RESULT');$rtsA=allLines($o,'ROUTES_CHECK');$rtsA=end($rtsA);
check($rc===0&&lastRaw($o,'B1171_FINAL')===B1171InstallCoordinator::FINAL_PASS&&is_array($resA)&&$resA['treeFiles']===8691&&$resA['deletedFiles']===5&&$resA['newFiles']===0&&$resA['modifiedFiles']===0&&is_array($rtsA)&&$rtsA['routeCount']===$pin['routes']+1&&$rtsA['expectedRouteCount']===$pin['routes']+1&&$tree()==='INSTALLED','ADOPTED_INSTALL_PASSES_8696_TO_8691_ONE_ROUTE_MORE:'.json_encode([$rc,lastRaw($o,'B1171_FINAL'),lastLine($o,'HOLD_CODE_DETAIL'),$resA['treeFiles']??null,$rtsA]));
foreach($adoptedPins as $p=>$h)check(hash_file('sha256',$active.'/'.$p)===$h,'ADOPTED_INSTALL_NEVER_WRITES_'.$p);
[$rc,$o]=$run([],'install',$ovAd);check($rc===0&&lastRaw($o,'B1171_FINAL')==='PASS_ALREADY_INSTALLED'&&!str_contains($o,'OVERLAY_STEP='),'ADOPTED_RERUN_IS_PASS_ALREADY_INSTALLED');
[$rc,$o]=$run($allRestores(),'rollback',$ovAd);check($rc===0&&lastRaw($o,'B1171_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$snap()===$before,'ADOPTED_OWNER_ROLLBACK_RESTORES_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1171_FINAL'),lastLine($o,'HOLD_CODE_DETAIL')]));
foreach($adoptedPins as $p=>$h)check(hash_file('sha256',$active.'/'.$p)===$h,'ADOPTED_ROLLBACK_NEVER_WRITES_'.$p);
$unadopt();$reset();
$results['hostBaseline']=['b1169Clean'=>'8694_TO_8689_ROUTES_602','hostAdopted'=>'8696_TO_8691_ROUTES_ONE_MORE','productionPinsOnOtherBytes'=>'HOLD','mixThirdDigestFeedFileMissingAlteredOrWithoutState'=>'HOLD_NOTHING_CHANGED','afterAHoldTheNextRunIsAccepted'=>true,'installRerunRollbackOnTheAdoptedTree'=>'PASS_EXACT','feedRouteIsNotANewRoute'=>true];

// 10. THE INSTALL: five renames into the private trash, then the two folders; every step smoked.
[$rc,$o]=$run($allSteps());$steps=allLines($o,'OVERLAY_STEP');$res=lastLine($o,'B1171_RESULT');$backupRow=lastLine($o,'PER_FILE_BACKUP');$rts=allLines($o,'ROUTES_CHECK');$routesNow=end($rts);
check($rc===0&&lastRaw($o,'B1171_FINAL')===B1171InstallCoordinator::FINAL_PASS,'B1171_INSTALL_PASSES:'.json_encode([$rc,lastRaw($o,'B1171_FINAL'),lastLine($o,'HOLD_CODE_DETAIL')]));
check(count($steps)===5&&array_column($steps,'kind')===array_fill(0,5,'delete')&&array_column($steps,'n')===[1,2,3,4,5]&&array_column($steps,'path')===array_column($plan,'path')&&array_column($steps,'op')===array_fill(0,5,'RENAME_TO_TRASH')&&array_column($steps,'sha256')===array_column($plan,'preSHA256'),'FIVE_DELETE_STEPS_RAN_IN_PLAN_ORDER_EACH_A_RENAME_TO_THE_TRASH:'.json_encode($steps));
check(allLines($o,'OVERLAY_FOLDER_REMOVED')===[['path'=>$folderRels[0]],['path'=>$folderRels[1]]],'THE_TWO_FOLDERS_WERE_REMOVED_DEEPEST_FIRST');
check(is_array($backupRow)&&$backupRow['deleteFilesCopied']===5&&$backupRow['foldersRecorded']===2&&$backupRow['modifiedFilesCopied']===0&&$backupRow['newFilesRecordedAbsent']===0,'THE_BACKUP_RECORDED_FIVE_DELETES_AND_TWO_FOLDERS_AND_COPIED_NO_FILE:'.json_encode($backupRow));
check(array_filter($plan,static fn($s)=>file_exists($f($s['path']))||is_link($f($s['path'])))===[]&&!file_exists($lgwDir)&&!file_exists($vendorDir)&&is_dir($active.'/public/assets/js')&&is_dir($active.'/app/Console/Commands')&&$tree()==='INSTALLED','FIVE_FILES_AND_BOTH_FOLDERS_ARE_GONE_THE_PARENTS_STAY');
$after=$snap();check($after['manifestTxt']===$before['manifestTxt']&&hash_file('sha256',$manifestTxt)==='115afe66a1363167521cdb5e18f8bae6de58a855d59a5a9d35a4a8d95f0ddd8b','MANIFEST_SHA256_TXT_IS_UNCHANGED_BYTES_MTIME_AND_INODE');
check(!$listed(),'THE_REMOVED_COMMAND_IS_NOT_IN_ARTISAN_LIST_ANY_MORE');
check(is_array($res)&&$res['treeFiles']===8689&&$res['deleted']===array_keys(B1171InstallCoordinator::DELETE_PINS)&&$res['newFiles']===0&&$res['modifiedFiles']===0&&$res['deletedFiles']===5&&is_array($routesNow)&&$routesNow['routeCount']===$pin['routes']&&$routesNow['expectedRouteCount']===$pin['routes'],'THE_RESULT_IS_8689_FILES_FIVE_DELETES_AND_THE_ROUTE_COUNT_UNCHANGED:'.json_encode([$res['treeFiles']??null,$routesNow]));
$results['install']=['files'=>'FIVE_DELETED','folders'=>'TWO_REMOVED','tree'=>'8694_TO_8689','manifestTxt'=>'UNCHANGED','artisanList'=>'WITHOUT_app:release-integrity','routeCount'=>$routesNow['routeCount'],'routeCountEquals602'=>$routesNow['routeCount']===602];
$st=$stateNow();$trashDir=(string)$st['trash'];
check(($st['phase']??null)==='INSTALLED_PASS'&&array_values($st['applied'])===array_fill(0,5,'DONE')&&($st['foldersRemoved']??null)===true&&is_dir($trashDir)&&(fileperms($trashDir)&0777)===0700&&count($st['deletedFolders']??[])===2,'THE_STATE_IS_INSTALLED_PASS_WITH_FIVE_DONE_AND_THE_FOLDERS_RECORDED');
foreach($plan as $s){$tp=B1171Files::trashPath($trashDir,$s['n']);check(B1171Files::trashHolds($tp,$s['preSHA256'])&&fileinode($tp)===$metaBefore[$s['path']]['ino']&&(fileperms($tp)&07777)===$metaBefore[$s['path']]['mode'],'THE_TRASH_HOLDS_THE_SAME_INODE_WITH_THE_SAME_BYTES_AND_MODE_'.$s['n']);}
foreach($st['deletedFolders'] as $df)check(($df['mode']??null)===$folderModes[$df['path']]['mode']&&($df['gid']??null)===$folderModes[$df['path']]['gid'],'THE_FOLDER_MODE_AND_GROUP_ARE_RECORDED_'.$df['path']);
$rows=$stepRows();check(count(array_filter($rows,static fn($r)=>($r['point']??null)==='GROUP_DONE_B'))===1&&count(array_filter($rows,static fn($r)=>($r['point']??null)==='AFTER_INVALIDATE'))===1,'THE_SITE_WAS_SMOKED_AFTER_THE_GROUP_AND_AFTER_THE_INVALIDATION');
$report1139=$root.'/docs/operations/1139-B1171-INSTALLER-20261212-090000.md';file_put_contents($report1139,"B1171 fixture report\n".$o."EXIT=0\nREPORT=".$report1139."\n");
check(preg_match('/^1139-B1171-INSTALLER-\d{8}-\d{6}\.md$/D',basename($report1139))===1&&str_contains((string)file_get_contents($report1139),'B1171_FINAL='.B1171InstallCoordinator::FINAL_PASS),'THE_B1171_REPORT_IS_NUMBER_1139');
// 10b. The same command again: PASS_ALREADY_INSTALLED, nothing repeated. The tree gate of the installed state (8689 files) passes.
[$rc,$o]=$run();check($rc===0&&lastRaw($o,'B1171_FINAL')==='PASS_ALREADY_INSTALLED'&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&$snap()===$after,'THE_RERUN_IS_PASS_ALREADY_INSTALLED_AND_CHANGES_NOTHING');
// 10c. The command file put back by hand makes the installed re-verification a HOLD (digests changed, command listed again); it is removed again afterwards.
copy(B1171Files::trashPath($trashDir,1),$f($ric));[$rc,$o]=$run();check($rc===2&&str_contains($o,'HOLD_INSTALLED_REVERIFY=')&&str_contains($o,'REMOVED_COMMAND_STILL_LISTED_IN_ARTISAN')&&str_contains($o,'INSTALLED_DIGESTS_CHANGED'),'THE_COMMAND_FILE_PUT_BACK_IS_A_HOLD_ON_THE_RERUN');unlink($f($ric));
check($snap()===$after&&B1171Files::trashHolds(B1171Files::trashPath($trashDir,1),$plan[0]['preSHA256']),'THE_PLANTED_COMMAND_FILE_IS_REMOVED_AND_THE_TRASH_COPY_STAYS');
// 11. THE OWNER ROLLBACK: every file comes back as the same inode (bytes, mode, group, mtime), both folders come back with their recorded mode and group, the command is listed again, the manifest file never changed.
[$rc,$o]=$run($allRestores(),'rollback');
check($rc===0&&lastRaw($o,'B1171_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE','OWNER_ROLLBACK_PASSES:'.json_encode([$rc,lastRaw($o,'B1171_FINAL'),lastLine($o,'HOLD_CODE_DETAIL')]));
check($snap()===$before,'THE_ROLLBACK_RESTORES_EXACT_BYTES_MODE_GROUP_MTIME_INODE_FOLDER_MODE_AND_GROUP_AND_THE_MANIFEST_FILE');
$restored=allLines($o,'ROLLBACK_DELETE_RESTORED');$recreated=allLines($o,'ROLLBACK_FOLDER_RECREATED');
check(array_column($restored,'n')===[5,4,3,2,1]&&array_column($restored,'path')===array_reverse(array_column($plan,'path'))&&array_column($recreated,'path')===array_reverse($folderRels)&&array_map(static fn($r)=>$r['mode'],$recreated)===array_map(static fn($r)=>sprintf('%04o',$folderModes[$r]['mode']),array_reverse($folderRels))&&array_map(static fn($r)=>$r['gid'],$recreated)===array_map(static fn($r)=>$folderModes[$r]['gid'],array_reverse($folderRels)),'FILES_RESTORED_IN_REVERSE_ORDER_AND_THE_FOLDERS_RECREATED_OUTERMOST_FIRST_WITH_THEIR_MODE_AND_GROUP:'.json_encode([$restored,$recreated]));
foreach($plan as $s)check($fileMeta($s['path'])===$metaBefore[$s['path']],'ROLLBACK_META_EQUALS_BEFORE_'.$s['n']);
check($listed()&&glob($trashDir.'/*')===[]&&$strayTemps()===[]&&$vendorPre(),'THE_COMMAND_IS_LISTED_AGAIN_THE_TRASH_IS_EMPTY_AND_THE_VENDOR_IS_UNTOUCHED');
// 11b. A repeated rollback changes nothing.
[$rc,$o]=$run([],'rollback');check($rc===2&&str_contains($o,'HOLD_NOTHING_TO_ROLL_BACK=')&&!str_contains($o,'ROLLBACK_DELETE_RESTORED=')&&!str_contains($o,'ROLLBACK_FOLDER_RECREATED=')&&$snap()===$before&&$tree()==='PRE','A_REPEATED_ROLLBACK_CHANGES_NOTHING');$reset();
$results['rollback']=['bytesModeGroupMtimeInode'=>'EXACT','foldersModeAndGroup'=>'EXACT','repeatedRollback'=>'HOLD_NOTHING_TO_ROLL_BACK_NOTHING_CHANGED','commandListedAgain'=>true];

// 12. SIGKILL in the middle of the deletes; the same command then restores the pre tree exactly (this tool resumes an interrupted install by rolling it back, from the trash copies).
// BEFORE_STEP_3 plain kill (two files moved), the trash rename of step 3 done and the state not told (trashKill:3), after the fifth file (both folders still there), after the first folder, after the second folder (state not yet written).
foreach([['BEFORE_STEP_3',['kill'],'KILL_BEFORE_THE_THIRD_RENAME'],['BEFORE_STEP_3',['trashKill:3'],'KILL_BETWEEN_THE_TRASH_RENAME_AND_THE_STATE_WRITE'],['AFTER_STEP_5',['kill'],'KILL_AFTER_THE_FIFTH_FILE'],['AFTER_FOLDER_liquid-glass-web',['kill'],'KILL_AFTER_THE_FIRST_FOLDER'],['AFTER_FOLDER_vendor',['kill'],'KILL_AFTER_THE_SECOND_FOLDER']] as [$point,$act,$label]){
    [$rc,$o]=$run([$point=>$act],'install');check($rc!==0&&$rc!==2&&$snap()!==$before,$label.'_THE_DELETE_IS_INTERRUPTED:'.$rc);
    if($label==='KILL_BETWEEN_THE_TRASH_RENAME_AND_THE_STATE_WRITE'){$sk=$stateNow();check(($sk['applied'][3]??null)==='PENDING'&&!file_exists($f($lg.'LICENSE'))&&B1171Files::trashHolds(B1171Files::trashPath((string)$sk['trash'],3),$plan[2]['preSHA256']),'THE_TRASH_COPY_OF_STEP_3_EXISTS_WHILE_THE_STATE_SAYS_PENDING');}
    [$rc,$o]=$run([],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'RESUMED_INTERRUPTED_INSTALL=')&&$snap()===$before&&$tree()==='PRE'&&$strayTemps()===[]&&$listed(),'RESUME_AFTER_'.$label.'_RESTORES_THE_PRE_TREE_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1171_FINAL'),$strayTemps()]));
    foreach($plan as $s)check($fileMeta($s['path'])===$metaBefore[$s['path']],'RESUME_META_EQUALS_BEFORE_'.$label.'_'.$s['n']);$reset();
}
$results['killResume']='FIVE_KILL_POINTS_THE_SAME_COMMAND_RESTORES_EXACT_BYTES_INODES_AND_FOLDERS';

// 13. A failure after the deletes rolls back by itself (after the fifth file, after the first folder, after the invalidation, the folders gone): everything comes back exactly.
foreach([['AFTER_STEP_5','THE_FIFTH_FILE'],['AFTER_FOLDER_liquid-glass-web','THE_FIRST_FOLDER'],['AFTER_INVALIDATE','THE_INVALIDATION']] as [$point,$label]){
    [$rc,$o]=$run([$point=>['fail']],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'INSTALL_OR_ACCEPTANCE_FAILED=')&&$snap()===$before&&$tree()==='PRE'&&$strayTemps()===[]&&$listed(),'A_FAILURE_AFTER_'.$label.'_ROLLS_BACK_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));$reset();
}
// 13b. The folder removal itself fails (a file appears in vendor/ after the five deletes): the install rolls back, the folders stay.
[$rc,$o]=$run(['AFTER_STEP_5'=>['plant:public/assets/js/vendor/late.txt']],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'OVERLAY_FOLDER_NOT_EMPTY')&&is_file($f('public/assets/js/vendor/late.txt'))&&$tree()==='PRE','A_FILE_APPEARING_IN_THE_FOLDER_STOPS_THE_FOLDER_REMOVAL_AND_ROLLS_THE_FILES_BACK:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));
unlink($f('public/assets/js/vendor/late.txt'));check($snap()===$before,'THE_FIXTURE_PLANT_IS_REMOVED_AND_EVERYTHING_ELSE_IS_EXACT');$reset();
$results['failureRollback']='AFTER_FIFTH_FILE_FIRST_FOLDER_INVALIDATION_AND_A_BLOCKED_FOLDER_REMOVAL_ALL_ROLLED_BACK_EXACTLY';

// 14. A rollback that finds a foreign file at a deleted path never overwrites it (ROLLBACK_INCOMPLETE, the other four files come back); after the owner removes it the same command finishes.
[$rc,$o]=$run(['AFTER_STEP_5'=>['kill']],'install');check($rc!==0&&$rc!==2,'KILL_AFTER_THE_FIFTH_FILE_FOR_THE_FOREIGN_FILE_CASE');
file_put_contents($f($ric),"<?php\n// a foreign file at the deleted path\n");
[$rc,$o]=$run([],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLBACK_INCOMPLETE'&&str_contains($o,'ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_1')&&str_contains($o,'RECOVERY_NOTE=')&&file_get_contents($f($ric))==="<?php\n// a foreign file at the deleted path\n"&&hash_file('sha256',$f($r3))===$plan[1]['preSHA256']&&is_dir($lgwDir)&&is_dir($vendorDir),'A_FOREIGN_FILE_AT_A_DELETED_PATH_IS_NOT_OVERWRITTEN_THE_OTHER_FOUR_COME_BACK:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));
unlink($f($ric));[$rc,$o]=$run([],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$snap()===$before&&$tree()==='PRE','AFTER_THE_FOREIGN_FILE_IS_REMOVED_THE_SAME_COMMAND_FINISHES_THE_ROLLBACK_EXACTLY:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));$reset();
// 14b. The manual recovery block (the one the tool prints when its own rollback stops): run by bash -e it restores every file from the trash (same inode) and recreates the folders.
[$rc,$o]=$run(['AFTER_FOLDER_vendor'=>['kill']],'install');check($rc!==0&&$rc!==2&&!file_exists($vendorDir)&&!file_exists($lgwDir),'KILL_AFTER_BOTH_FOLDERS_FOR_THE_MANUAL_BLOCK_CASE');
[$rc,$o]=$run(['BEFORE_RESTORE_3'=>['fail']],'install');check($rc===2&&lastRaw($o,'B1171_FINAL')==='HOLD_ROLLBACK_INCOMPLETE'&&str_contains($o,'OWNER_COMMAND_BLOCK='),'THE_ROLLBACK_STOPS_MIDWAY_AND_PRINTS_THE_MANUAL_BLOCK:'.json_encode([$rc,lastRaw($o,'B1171_FINAL')]));
$lines=$block($o);$rb=$runBlock($lines);check($rb['rc']===0&&str_contains($rb['out'],'B1171_MANUAL_RECOVERY_BLOCK_DONE')&&$snap()===$before&&$tree()==='PRE','THE_MANUAL_BLOCK_RESTORES_THE_FIVE_FILES_AND_THE_FOLDERS_EXACTLY:'.json_encode([$rb['rc'],substr($rb['out'],-600)]));
foreach($plan as $s)check($fileMeta($s['path'])===$metaBefore[$s['path']],'MANUAL_BLOCK_META_EQUALS_BEFORE_'.$s['n']);$reset();
$results['foreignFileAndManualBlock']='FOREIGN_FILE_NOT_OVERWRITTEN_THEN_FINISHED_AND_THE_MANUAL_BLOCK_RESTORES_EXACTLY';

check($tree()==='PRE'&&$snap()===$before&&$vendorPre()&&$strayTemps()===[]&&$listed(),'THE_FIXTURE_ENDS_AT_THE_B1169_TREE_WITH_ALL_FIVE_FILES_BOTH_FOLDERS_AND_THE_MANIFEST_FILE');
@proc_terminate($server);
$results['counts']='FILES='.B1171Payload::FILES.' DELETED='.B1171Payload::DELETED_FILES.' TREE='.B1171Payload::TREE_FILES_BEFORE.'_TO_'.B1171Payload::TREE_FILES_AFTER;
echo json_encode(['b1171Fixture'=>'PASS','results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
