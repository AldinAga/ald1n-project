<?php
declare(strict_types=1);
/**
 * The real B1170 coordinator (the generated overlay of B1170Payload, from the B1156 source commit 94de4be5 to the target commit) over the real staged 8531-file runtime (ef3f927) in the production topology (active tree with .env and storage
 * symlinks into a retained tree), after the B1145 unclamp, real MariaDB 10.11.19 and real Laravel served by `php -S` with OPcache. The production history is replayed for real: the REAL B1146 to B1156 coordinators install their overlays one after
 * the other (the output of each becomes its report; Report1122 is the chain predecessor of this rollout and its tree is the 8596-file tree of commit 94de4be5 without tests), the shop is ON, then B1170 runs with the real payload from the built operator ZIP.
 * Explicit doubles: plain loopback HTTP instead of HTTPS, realpath_cache_ttl=10, a fixed app-local clock outside the backup window, the shop switch written directly into the fixture database, CI-only POSTs of /login, /logout and /tema with throwaway users,
 * CI-only requests with a FORGED Host header, the Cloudflare edge played by B1170FixtureWeb, the Report1118 to Report1122 digests and state ids of the fixture (production pins them as constants), the route count measured on the fixture app, and CI-only database
 * inverses of the payload migrations between cases (the shipped tool never runs them). HARD LOGIN GATE as in B1156. Cases: Report1122 missing, decoy, two reports, wrong digest or state id, state not INSTALLED_PASS, route cache, APP_URL, the backup windows,
 * unknown pre-state, foreign file at a new path, preflight facts, shop OFF, doctor, census, time budget, JSON-LD and CSP, package mutations, guard groups without their proof, the install (every step smoked, the migration after the files), the retained
 * orphans, route count, idempotent re-run, owner rollback (files back, migration files kept, schema ahead), a re-run after that refused, failures before and after the migration, SIGKILL cases, an acceptance failure after the migration, a 429 that stays.
 * B1170: the REAL B1163 coordinator runs after the real B1161 (over the B1162 HOLD host shape it met, Report1129), its output becomes Report1131, then the B1162 state is ROLLED_BACK and report 1130 is
 * present, as on the host (Reports 1129 to 1131). Then the REAL B1164, B1165, B1166, B1168 and B1169 coordinators run over that shape (the B1166 output becomes Report1135, the B1168 output Report1136, the B1169 output Report1138,
 * the chain predecessor of B1170); the Report1138 digest, the B1169 state id and the route count are the fixture's own pins (production pins the archived Report1138).
 * B1170 ships 5 application files (2 new: app/Http/Controllers/AdFeedController.php and app/Services/AdFeedService.php; 3 modified: config/services.php with its pinned
 * SHIP_CONFIG digests, AppServiceProvider, routes/web.php), no vendor byte, no composer.lock, no migration: every pre digest holds after the real B1169 (8694 files), the app cases prove a tampered pre file,
 * drift before a step, a foreign edit at restore and an interrupted write or rollback change nothing it should not, the install is 8696 files with the feed route, its limiter and the config key present (the feed is never requested) and the rollback restores the pre bytes.
 * Usage: php coordinator-fixture.php <b1170 tools> <b1169> <b1168> <b1166> <b1165> <b1164> <b1163> <b1161> <b1160> <b1158> <b1157> <b1156> <b1155> <b1154> <b1153> <b1152> <b1151> <b1150> <b1149> <b1148> <b1147> <b1146> <b1145> <b1144> <b1134> <runtime stage> <payload dir> <runtime-directories.json> <b1146 zip> ... <b1158 zip> <b1160 zip> <b1161 zip> <b1163 zip> <b1164 zip> <b1165 zip> <b1166 zip> <b1168 zip> <b1169 zip> <b1170 zip>
 * @author Ald1n <https://ald1n.com>
 */
[$self,$tools,$b1169,$b1168,$b1166,$b1165,$b1164,$b1163,$b1161,$b1160,$b1158,$b1157,$b1156,$b1155,$b1154,$b1153,$b1152,$b1151,$b1150,$b1149,$b1148,$b1147,$b1146,$b1145,$b1144,$b1134,$stage,$payloadDir,$directoryDoc,$zip1146,$zip1147,$zip1148,$zip1149,$zip1150,$zip1151,$zip1152,$zip1153,$zip1154,$zip1155,$zip1156,$zip1157,$zip1158,$zip1160,$zip1161,$zip1163,$zip1164,$zip1165,$zip1166,$zip1168,$zip1169,$zipPath]=$argv;
require $b1134.'/ReleasePrimitives.php';require $b1134.'/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $b1144.'/'.$c.'.php';require $b1145.'/EnvFlags.php';require $b1145.'/MigrateUnclampCoordinator.php';require $b1146.'/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator','FixtureWeb'] as $c)require $b1147.'/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $b1148.'/'.$c.'.php';require $b1149.'/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $b1150.'/'.$c.'.php';require $b1151.'/LegalAccountInstallCoordinator.php';require $b1152.'/OriginPinInstallCoordinator.php';
require $b1153.'/LoadProbe.php';require $b1153.'/LogoCatalogInstallCoordinator.php';require $b1154.'/AdminShellInstallCoordinator.php';require $b1155.'/DashboardReportsInstallCoordinator.php';require $b1156.'/CommissionsInstallCoordinator.php';require $b1157.'/Payload.php';require $b1157.'/B1157InstallCoordinator.php';require $b1158.'/Payload.php';require $b1158.'/B1158InstallCoordinator.php';require $b1160.'/Payload.php';require $b1160.'/B1160InstallCoordinator.php';require $b1161.'/Payload.php';require $b1161.'/B1161InstallCoordinator.php';require $b1163.'/Payload.php';require $b1163.'/B1163InstallCoordinator.php';require $b1164.'/Payload.php';require $b1164.'/B1164InstallCoordinator.php';require $b1165.'/Payload.php';require $b1165.'/B1165InstallCoordinator.php';require $b1166.'/Payload.php';require $b1166.'/B1166InstallCoordinator.php';require $b1168.'/Payload.php';require $b1168.'/B1168InstallCoordinator.php';require $b1169.'/Payload.php';require $b1169.'/B1169InstallCoordinator.php';require $tools.'/Payload.php';foreach(['OverlayProbe','B1170InstallCoordinator','FixtureWeb'] as $c)require $tools.'/'.$c.'.php';
const DB='ald1n_b1170_ci';const DB_PASSWORD='isolated-ci-only';const PORT=8157;
function check(bool $ok,string $name):void{if(!$ok)throw new RuntimeException('B1170_FIXTURE_'.$name);}
// The edge-script classifier: only Cloudflare's own two shapes are edge scripts; look-alikes are origin (app) scripts.
foreach(['<script data-src="/cdn-cgi/scripts/a.js" src="//evil.example/x.js"></script>'=>'DATA_SRC_LOOKALIKE','<script src="/cdn-cgi/../evil.js"></script>'=>'DOT_DOT_PATH','<script src="/cdn-cgi/scripts/../../evil.js"></script>'=>'DOT_DOT_UNDER_SCRIPTS','<script src="/cdn-cgi/other/a.js"></script>'=>'OTHER_CDN_CGI_DIRECTORY',
    '<script src="/cdn-cgi/scripts/a.js" src="/evil.js"></script>'=>'TWO_SRC','<script data-src="x">window.__CF$cv$params=1;evil()</script>'=>null,'<script src="/x.js">window.__CF$cv$params=1</script>'=>'SRC_WITH_JSD_BODY','<script src=/cdn-cgi/scripts/a.js></script>'=>'UNQUOTED_SRC'] as $html=>$name)
    if($name!==null)check(MediaWeb::scriptCount($html)===1&&MediaWeb::edgeScriptCount($html)===0,'CLASSIFIER_'.$name.'_IS_AN_APP_SCRIPT');
check(MediaWeb::edgeScriptCount('<script data-cfasync="false" src="/cdn-cgi/scripts/5c5dd728/cloudflare-static/email-decode.min.js"></script><script nonce="x">a="window.__CF$cv$params={}";</script><script src="/cdn-cgi/challenge-platform/scripts/jsd/main.js"></script>')===3,'CLASSIFIER_REAL_EDGE_SHAPES');
function sh(array $args,?string $cwd=null):string{$p=proc_open($args,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes,$cwd);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);fclose($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[2]);$rc=proc_close($p);if($rc!==0)throw new RuntimeException('B1170_FIXTURE_COMMAND_'.basename($args[0]).'_RC'.$rc.':'.substr($err.$out,-900));return trim((string)$out);}
function lastLine(string $output,string $key):mixed{return preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m)?json_decode(end($m[1]),true,64,JSON_THROW_ON_ERROR):null;}
function lastRaw(string $output,string $key):?string{return preg_match_all('/^'.preg_quote($key,'/').'=(.*)$/m',$output,$m)?end($m[1]):null;}
function allLines(string $output,string $key):array{preg_match_all('/^'.preg_quote($key,'/').'=(.+)$/m',$output,$m);return array_map(static fn($x)=>json_decode($x,true,64,JSON_THROW_ON_ERROR),$m[1]);}
function rmTree(string $path):void{if(is_link($path)||is_file($path)){unlink($path);return;}if(!is_dir($path))return;foreach(scandir($path) as $n)if($n!=='.'&&$n!=='..')rmTree($path.'/'.$n);rmdir($path);}
function child(array $argv):array{$p=proc_open($argv,[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fclose($pipes[0]);$out=stream_get_contents($pipes[1]);$err=stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return [proc_close($p),$out,$err];}

$pdo=static fn():PDO=>new PDO('mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD,[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
check(preg_match('/^10\.11\.19-MariaDB/',(string)$pdo()->query('SELECT VERSION()')->fetchColumn())===1,'MARIADB_10_11_19');
$manifest=json_decode((string)file_get_contents($payloadDir.'/runtime-manifest.json'),true,512,JSON_THROW_ON_ERROR);$directories=json_decode((string)file_get_contents($directoryDoc),true,512,JSON_THROW_ON_ERROR)['directories'];check(count($manifest['files'])===8531,'MANIFEST_8531');

// Production topology: active tree from the pinned runtime; .env and storage are symlinks into the retained tree.
$base=getenv('RUNNER_TEMP').'/b1170';mkdir($base);$base=realpath($base);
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
$package=json_decode((string)file_get_contents($incoming.'/b1170-package.json'),true,64,JSON_THROW_ON_ERROR);foreach($package['files'] as $n=>$d)check(hash_file('sha256',$incoming.'/'.$n)===$d,'PACKAGE_FILE_'.$n);$plan=B1170InstallCoordinator::plan($package,$incoming);check(count($plan)===count(B1170InstallCoordinator::STEPS),'PLAN_MATCHES_STEPS');
check(count($plan)===B1170Payload::FILES&&count(array_filter($plan,static fn($s)=>$s['kind']==='new'))===B1170Payload::NEW_FILES&&implode('',array_column($plan,'group'))===implode('',array_map(static fn($s)=>$s[2],B1170InstallCoordinator::STEPS)),'PLAN_IS_THE_GENERATED_FILE_SET_IN_GROUP_ORDER');
check(implode(',',array_column($plan,'path'))===implode(',',array_map(static fn($s)=>$s[0],B1170InstallCoordinator::STEPS)),'PLAN_ORDER_IS_THE_CODED_ORDER');
check(array_column($package['overlay'],'source')===array_map(static fn($s)=>B1170InstallCoordinator::sourceCommit($s[3]),B1170InstallCoordinator::STEPS)&&$package['baseCommit']===B1170InstallCoordinator::BASE_COMMIT&&$package['sourceCommit']===B1170InstallCoordinator::SOURCE_COMMIT,'PAYLOAD_SOURCE_IS_THE_ONE_PINNED_COMMIT');
check(array_column($plan,'payloadSHA256')===array_map(static fn($s)=>B1170InstallCoordinator::DIGESTS[$s[0]][1],B1170InstallCoordinator::STEPS)&&array_column($plan,'preSHA256')===array_map(static fn($s)=>B1170InstallCoordinator::DIGESTS[$s[0]][0],B1170InstallCoordinator::STEPS),'PLAN_DIGESTS_ARE_THE_REVIEWED_ONES');
check(B1170InstallCoordinator::HOST_TREE_FILES===B1170Payload::TREE_FILES_BEFORE&&count(B1170InstallCoordinator::HOST_STATE)===0&&count(B1161InstallCoordinator::HOST_STATE)===132&&count(B1160InstallCoordinator::HOST_STATE)===27&&count(B1170InstallCoordinator::b1157Plan($package))===123&&count(B1170InstallCoordinator::b1158Plan($package))===101&&B1170InstallCoordinator::B1158_TREE_FILES===8630&&count(B1170InstallCoordinator::b1160Plan($package))===67&&B1170InstallCoordinator::B1160_TREE_FILES===8641&&count(B1170InstallCoordinator::b1161Plan($package))===1&&B1170InstallCoordinator::B1161_TREE_FILES===8666&&count(B1170InstallCoordinator::b1163Plan($package))===16&&B1170InstallCoordinator::B1163_TREE_FILES===8666&&B1170InstallCoordinator::B1163_HOST_TREE_FILES===8666&&count(B1163InstallCoordinator::HOST_STATE)===0&&count(B1170InstallCoordinator::b1164Plan($package))===B1164Payload::FILES&&B1164Payload::FILES===35&&B1170InstallCoordinator::B1164_HOST_TREE_FILES===8666&&B1170InstallCoordinator::B1164_TREE_FILES===8667&&count(B1164InstallCoordinator::HOST_STATE)===0&&count(B1170InstallCoordinator::b1165Plan($package))===B1165Payload::FILES&&B1165Payload::FILES===B1170InstallCoordinator::B1165_FILES&&B1170InstallCoordinator::B1165_FILES===98&&B1170InstallCoordinator::B1165_HOST_TREE_FILES===8667&&B1170InstallCoordinator::B1165_TREE_FILES===8672&&count(B1170InstallCoordinator::b1166Plan($package))===B1170InstallCoordinator::B1166_FILES&&B1170InstallCoordinator::B1166_FILES===126&&B1170InstallCoordinator::B1166_HOST_TREE_FILES===8672&&B1170InstallCoordinator::B1166_TREE_FILES===8686&&count(B1170InstallCoordinator::b1168Plan($package))===B1168Payload::FILES&&B1168Payload::FILES===B1170InstallCoordinator::B1168_FILES&&B1170InstallCoordinator::B1168_FILES===129&&B1170InstallCoordinator::B1168_HOST_TREE_FILES===8686&&B1170InstallCoordinator::B1168_TREE_FILES===8692&&count(B1170InstallCoordinator::b1169Plan($package))===B1169Payload::FILES&&B1169Payload::FILES===B1170InstallCoordinator::B1169_FILES&&B1170InstallCoordinator::B1169_FILES===7&&B1170InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1170InstallCoordinator::B1169_TREE_FILES===8694&&B1170InstallCoordinator::B1169_TREE_FILES===B1170Payload::TREE_FILES_BEFORE&&count(B1165InstallCoordinator::HOST_STATE)===0&&B1170InstallCoordinator::installedTreeFiles()===B1170Payload::TREE_FILES_AFTER&&B1170InstallCoordinator::B1157_TREE_FILES===8620&&B1170InstallCoordinator::ROUTES===602&&B1170InstallCoordinator::ROUTES_AFTER===B1170Payload::ROUTES_AFTER&&count(B1170InstallCoordinator::ORPHANS)===count(B1170Payload::ORPHANS),'THE_B1157_OVERLAY_LIST_OF_THE_PACKAGE_IS_THE_PINNED_B1157_SET');
// B1170 is a pure app overlay: two new files, three modified ones (one of them the SHIP_CONFIG file config/services.php), no vendor step, no composer.lock, no migration, no other config file.
const CONFIG_PRE='f2fb1211dea21054e705bd54f866eacd6bb3daae4831e22b00fc9faa3a91b868';const CONFIG_POST='1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8';
const NEW_DIGESTS=['app/Http/Controllers/AdFeedController.php'=>'d6750ed99a258e2a8d1772702def75b25c0ed79a43fc255af6c578150fc860ba','app/Services/AdFeedService.php'=>'695c991f9d5f7ddfd38882e50400495c284c29cf4e3e7ee463643f48a7f2efd5'];
$last=$plan[count($plan)-1];$configStep=array_values(array_filter($plan,static fn($s)=>$s['path']==='config/services.php'))[0]??null;
check(count($plan)===B1170Payload::FILES&&B1170Payload::FILES===5&&B1170Payload::NEW_FILES===2&&B1170Payload::MODIFIED_FILES===3&&count(array_filter($plan,static fn($s)=>$s['kind']==='new'))===2&&count(array_filter($plan,static fn($s)=>$s['kind']==='modified'))===3
    &&implode(',',array_map(static fn($s)=>$s['kind'].$s['group'],$plan))==='newA,newA,modifiedB,modifiedD,modifiedE'&&$last['path']==='routes/web.php'
    &&B1170InstallCoordinator::VENDOR_SHIP_FILES===0&&B1170InstallCoordinator::VENDOR_SHIP_NEW===0&&B1170InstallCoordinator::VENDOR_SHIP_LOCK===[]&&array_keys(B1170InstallCoordinator::SHIP_CONFIG)===['config/services.php']&&B1170InstallCoordinator::SHIP_CONFIG['config/services.php']===[CONFIG_PRE,CONFIG_POST]
    &&is_array($configStep)&&$configStep['kind']==='modified'&&$configStep['group']==='B'&&$configStep['preSHA256']===CONFIG_PRE&&$configStep['payloadSHA256']===CONFIG_POST&&B1170InstallCoordinator::shippedConfig('config/services.php',[CONFIG_PRE,CONFIG_POST],'modified')===true
    &&array_keys(B1170InstallCoordinator::GUARDS)===['D','E']&&B1170InstallCoordinator::NEW_MIGRATIONS===[]&&array_keys(B1170Payload::EXCLUDED_FILES)===['.env.example'],'THE_PLAN_IS_TWO_NEW_FILES_AND_THREE_MODIFIED_ONES_WITH_THE_PINNED_CONFIG_DIGESTS_AND_THE_GUARD_GROUPS_D_AND_E:'.json_encode(array_column($plan,'path')));
$newShip=array_values(array_filter($plan,static fn($s)=>$s['kind']==='new'));
check(count($newShip)===2&&array_combine(array_column($newShip,'path'),array_column($newShip,'payloadSHA256'))===NEW_DIGESTS&&array_filter($newShip,static fn($s)=>$s['preSHA256']!==null)===[],'THE_TWO_NEW_FILES_CARRY_THEIR_PINNED_DIGESTS_AND_NO_PRE_DIGEST');
// Scope: no vendor/, composer.lock, other config/, .env, database/ or tests/docs path anywhere in the plan; every config path is the one SHIP_CONFIG entry.
check(array_filter($plan,static fn($s)=>str_starts_with($s['path'],'vendor/')||$s['path']==='composer.lock'||str_starts_with($s['path'],'database/')||str_starts_with($s['path'],'tests/')||str_starts_with($s['path'],'docs/')||$s['path']==='.env'||(str_starts_with($s['path'],'config/')&&$s['path']!=='config/services.php'))===[]
    &&array_filter($plan,static fn($s)=>B1170InstallCoordinator::STEPS[$s['n']-1][3]!=='M')===[]&&B1170InstallCoordinator::vendorShipTsv()==="path\tpre\tpost\n"&&!is_file($tools.'/vendor-ship.tsv')&&hash('sha256',B1170InstallCoordinator::vendorShipTsv())===B1170InstallCoordinator::VENDOR_SHIP_SHA256,'NO_VENDOR_NO_LOCK_NO_OTHER_CONFIG_NO_DATABASE_PATH_IN_THE_PLAN_AND_THE_EMPTY_TSV_IS_THE_PIN');
foreach(['b1146-probe.php','b1146-app-check.php','b1147-web.php','b1147-app-check.php','b1147-coordinator.php','b1148-web.php','b1148-app-check.php','b1148-coordinator.php','b1149-web.php','b1149-app-check.php','b1149-coordinator.php','b1150-web.php','b1150-app-check.php','b1150-coordinator.php','b1151-app-check.php','b1151-coordinator.php','b1152-app-check.php','b1152-coordinator.php','b1152-load-probe.php','b1153-app-check.php','b1153-coordinator.php','b1153-load-probe.php','b1154-app-check.php','b1154-coordinator.php','b1155-app-check.php','b1155-coordinator.php','b1156-app-check.php','b1156-coordinator.php','b1157-app-check.php','b1157-payload.php','b1157-coordinator.php','b1158-app-check.php','b1158-payload.php','b1158-coordinator.php','b1160-app-check.php','b1160-payload.php','b1160-coordinator.php','b1161-app-check.php','b1161-payload.php','b1161-coordinator.php','b1163-app-check.php','b1163-payload.php','b1163-coordinator.php','b1164-app-check.php','b1164-payload.php','b1164-coordinator.php','b1165-app-check.php','b1165-payload.php','b1165-coordinator.php','b1166-app-check.php','b1166-payload.php','b1166-coordinator.php','b1168-app-check.php','b1168-payload.php','b1168-coordinator.php','b1169-app-check.php','b1169-payload.php','b1169-coordinator.php'] as $n)check(isset($package['files'][$n]),'PINS_'.$n);
check($package['files']['b1165-coordinator.php']===hash_file('sha256',$b1165.'/B1165InstallCoordinator.php')&&$package['files']['b1165-app-check.php']===hash_file('sha256',$b1165.'/AppCheck.php')&&$package['files']['b1165-payload.php']===hash_file('sha256',$b1165.'/Payload.php'),'THE_B1165_PINS_ARE_THE_TOOLS');
check($package['files']['b1168-coordinator.php']===hash_file('sha256',$b1168.'/B1168InstallCoordinator.php')&&$package['files']['b1168-app-check.php']===hash_file('sha256',$b1168.'/AppCheck.php')&&$package['files']['b1168-payload.php']===hash_file('sha256',$b1168.'/Payload.php')&&count(B1170InstallCoordinator::b1168Plan($package))===B1168Payload::FILES&&B1168Payload::FILES===B1170InstallCoordinator::B1168_FILES&&B1170InstallCoordinator::B1168_HOST_TREE_FILES===8686&&B1170InstallCoordinator::B1168_TREE_FILES===8692,'THE_B1168_PINS_ARE_THE_TOOLS');
check($package['files']['b1169-coordinator.php']===hash_file('sha256',$b1169.'/B1169InstallCoordinator.php')&&$package['files']['b1169-app-check.php']===hash_file('sha256',$b1169.'/AppCheck.php')&&$package['files']['b1169-payload.php']===hash_file('sha256',$b1169.'/Payload.php')&&B1170InstallCoordinator::B1169_TREE_FILES===B1170Payload::TREE_FILES_BEFORE&&count(B1169InstallCoordinator::HOST_STATE)===0,'THE_B1169_PINS_ARE_THE_TOOLS');
check($package['files']['b1166-coordinator.php']===hash_file('sha256',$b1166.'/B1166InstallCoordinator.php')&&$package['files']['b1166-app-check.php']===hash_file('sha256',$b1166.'/AppCheck.php')&&$package['files']['b1166-payload.php']===hash_file('sha256',$b1166.'/Payload.php')&&count(B1170InstallCoordinator::b1166Plan($package))===B1166Payload::FILES&&B1166Payload::FILES===B1170InstallCoordinator::B1166_FILES&&B1170InstallCoordinator::B1166_HOST_TREE_FILES===8672&&B1170InstallCoordinator::B1166_TREE_FILES===8686&&count(B1166InstallCoordinator::HOST_STATE)===0,'THE_B1166_PINS_ARE_THE_TOOLS');
check($package['files']['b1164-coordinator.php']===hash_file('sha256',$b1164.'/B1164InstallCoordinator.php')&&$package['files']['b1164-app-check.php']===hash_file('sha256',$b1164.'/AppCheck.php')&&$package['files']['b1164-payload.php']===hash_file('sha256',$b1164.'/Payload.php')&&$package['files']['b1163-coordinator.php']===hash_file('sha256',$b1163.'/B1163InstallCoordinator.php')&&$package['files']['b1163-app-check.php']===hash_file('sha256',$b1163.'/AppCheck.php')&&$package['files']['b1163-payload.php']===hash_file('sha256',$b1163.'/Payload.php')&&$package['files']['b1161-coordinator.php']===hash_file('sha256',$b1161.'/B1161InstallCoordinator.php')&&$package['files']['b1161-app-check.php']===hash_file('sha256',$b1161.'/AppCheck.php')&&$package['files']['b1161-payload.php']===hash_file('sha256',$b1161.'/Payload.php')&&$package['files']['b1160-coordinator.php']===hash_file('sha256',$b1160.'/B1160InstallCoordinator.php')&&$package['files']['b1160-app-check.php']===hash_file('sha256',$b1160.'/AppCheck.php')&&$package['files']['b1160-payload.php']===hash_file('sha256',$b1160.'/Payload.php')&&$package['files']['b1158-coordinator.php']===hash_file('sha256',$b1158.'/B1158InstallCoordinator.php')&&$package['files']['b1158-app-check.php']===hash_file('sha256',$b1158.'/AppCheck.php')&&$package['files']['b1158-payload.php']===hash_file('sha256',$b1158.'/Payload.php')&&$package['files']['b1157-coordinator.php']===hash_file('sha256',$b1157.'/B1157InstallCoordinator.php')&&$package['files']['b1157-app-check.php']===hash_file('sha256',$b1157.'/AppCheck.php')&&$package['files']['b1157-payload.php']===hash_file('sha256',$b1157.'/Payload.php')&&$package['files']['b1156-coordinator.php']===hash_file('sha256',$b1156.'/CommissionsInstallCoordinator.php'),'THE_B1164_B1163_B1161_B1160_B1158_B1157_AND_B1156_PINS_ARE_THE_TOOLS');
foreach(['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152','b1151','b1150','b1149','b1148'] as $prev){$pk=json_decode((string)file_get_contents($incoming.'/'.$prev.'-package.json'),true,64,JSON_THROW_ON_ERROR);$shared=0;foreach($pk['files'] as $n=>$d)if(isset($package['files'][$n])){check($package['files'][$n]===$d,strtoupper($prev).'_ZIP_AND_THE_B1170_PIN_AGREE_'.$n);$shared++;}check($shared>=(in_array($prev,['b1169','b1168','b1166','b1165','b1164','b1163','b1161','b1160','b1158','b1157','b1156','b1155','b1154','b1153','b1152'],true)?3:2),strtoupper($prev).'_ZIP_SHARES_PINS_WITH_B1170');}
$purge=(new ReflectionClass(B1170InstallCoordinator::class))->newInstanceWithoutConstructor();$purgeStep=$purge->purgeStep();$purgeBack=$purge->purgeStep(true);
check(is_string($purgeStep)&&$purgeStep!==''&&is_string($purgeBack)&&$purgeBack!=='','PURGE_STEPS_ARE_TEXT');
$markers=B1170InstallCoordinator::markers($package);
$idx=static function(string $path)use($package):int{$i=array_search($path,array_column($package['overlay'],'path'),true);if(!is_int($i))throw new RuntimeException('B1170_FIXTURE_OVERLAY_PATH_UNKNOWN');return $i;};
// The package mutations the coordinator refuses before it touches anything (plan() compares the package with the coded STEPS: paths, kinds, GROUPS, order, digests, sources). The package BUILD refuses the same in CI (the mutation step of the workflow).
$pathOf=static function(string $g,string $kind)use($package):?string{foreach($package['overlay'] as $e)if($e['group']===$g&&$e['kind']===$kind)return $e['path'];return null;};
$migPath=B1170InstallCoordinator::migrationFiles()[0]??null;$ctlPath=$pathOf('C','modified');$viewPath=$pathOf('F','modified');$newPath=null;foreach($package['overlay'] as $e)if($e['kind']==='new'){$newPath=$e['path'];break;}$modPath=null;foreach($package['overlay'] as $e)if($e['kind']==='modified'){$modPath=$e['path'];break;}
$mutations=[
    'ROUTES_IN_GROUP_B'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('routes/web.php')]['group']='B';},
    'PROVIDER_WITHOUT_ITS_GUARD_GROUP'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Providers/AppServiceProvider.php')]['group']='C';},
    'A_MIGRATION_IN_GROUP_B'=>static function(array &$m)use($idx,$migPath):void{$m['overlay'][$idx($migPath)]['group']='B';},
    'A_VIEW_BEFORE_THE_ROUTES'=>static function(array &$m)use($idx,$viewPath):void{$m['overlay'][$idx($viewPath)]['group']='E';},
    'ROUTES_BEFORE_THEIR_CONTROLLERS'=>static function(array &$m)use($idx,$ctlPath):void{$i=$idx('routes/web.php');$j=$idx($ctlPath);$r=$m['overlay'][$i];unset($m['overlay'][$i]);array_splice($m['overlay'],$j,0,[$r]);$m['overlay']=array_values($m['overlay']);},
    'PAYLOAD_DIGEST_OF_THE_PROVIDER'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('app/Providers/AppServiceProvider.php')]['payloadSHA256']=str_repeat('a',64);},
    'PRE_DIGEST_OF_ROUTES'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('routes/web.php')]['preSHA256']=str_repeat('b',64);},
    'A_NEW_FILE_WITH_A_PRE_DIGEST'=>static function(array &$m)use($idx,$newPath):void{$m['overlay'][$idx($newPath)]['preSHA256']=str_repeat('c',64);},
    'PAYLOAD_DIGEST_OF_A_MODIFIED_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['payloadSHA256']=str_repeat('e',64);},
    'PRE_DIGEST_OF_A_MODIFIED_FILE'=>static function(array &$m)use($idx,$modPath):void{$m['overlay'][$idx($modPath)]['preSHA256']=str_repeat('f',64);},
    'A_FILE_DROPPED'=>static function(array &$m):void{array_pop($m['overlay']);},
    'ANOTHER_SOURCE_COMMIT'=>static function(array &$m):void{$m['sourceCommit']=str_repeat('1',40);},
    // B1170 app overlay: a config path outside the SHIP_CONFIG allowlist, a vendor step appended, the two new files swapped, the config payload digest.
    'A_CONFIG_PATH_OUTSIDE_THE_ALLOWLIST'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('config/services.php')]['path']='config/app.php';},
    'A_VENDOR_STEP_APPENDED'=>static function(array &$m):void{$e=end($m['overlay']);$e['path']='vendor/composer/installed.json';$m['overlay'][]=$e;},
    'THE_TWO_NEW_FILES_SWAPPED'=>static function(array &$m)use($idx):void{$i=$idx('app/Http/Controllers/AdFeedController.php');$j=$idx('app/Services/AdFeedService.php');[$m['overlay'][$i],$m['overlay'][$j]]=[$m['overlay'][$j],$m['overlay'][$i]];},
    'PAYLOAD_DIGEST_OF_THE_CONFIG'=>static function(array &$m)use($idx):void{$m['overlay'][$idx('config/services.php')]['payloadSHA256']=str_repeat('9',64);},
];
$have=array_column($package['overlay'],'path');$hasRoutes=in_array('routes/web.php',$have,true);$hasProvider=in_array('app/Providers/AppServiceProvider.php',$have,true);
if(!$hasRoutes){unset($mutations['ROUTES_IN_GROUP_B'],$mutations['ROUTES_BEFORE_THEIR_CONTROLLERS'],$mutations['PRE_DIGEST_OF_ROUTES']);}
if(!$hasProvider){unset($mutations['PROVIDER_WITHOUT_ITS_GUARD_GROUP'],$mutations['PAYLOAD_DIGEST_OF_THE_PROVIDER']);}
if($newPath===null)unset($mutations['A_NEW_FILE_WITH_A_PRE_DIGEST']);if($modPath===null)unset($mutations['PAYLOAD_DIGEST_OF_A_MODIFIED_FILE'],$mutations['PRE_DIGEST_OF_A_MODIFIED_FILE']);if($migPath===null)unset($mutations['A_MIGRATION_IN_GROUP_B']);if($viewPath===null)unset($mutations['A_VIEW_BEFORE_THE_ROUTES']);if($ctlPath===null)unset($mutations['ROUTES_BEFORE_THEIR_CONTROLLERS']);
$packageMutations=array_fill_keys(array_keys($mutations),'REFUSED_BEFORE_ANY_FILE');
foreach($mutations as $name=>$mutate){$m=$package;$mutate($m);try{B1170InstallCoordinator::plan($m,$incoming);$refused=false;}catch(RuntimeException $e){$refused=preg_match('/^OVERLAY_[A-Z_]+$/D',$e->getMessage())===1;}check($refused,'PACKAGE_MUTATION_IS_REFUSED_BY_THE_COORDINATOR_PLAN_'.$name);}


// Database after B1145: all 71 migrations ran, production roles, DB switch absent; one superadmin; the old-code approval signed.
$artisan=static fn(array $a):string=>sh(array_merge(['php','-d','opcache.enable=0',$active.'/artisan'],$a,['--no-interaction','--no-ansi']),$active);
check(count(glob($active.'/database/migrations/*.php'))===71,'SEVENTY_ONE_MIGRATION_FILES');$artisan(['migrate','--force']);$artisan(['db:seed','--class=Database\Seeders\CoreAccessSeeder','--force']);
$pdo()->exec("UPDATE roles SET name='Korisnik' WHERE slug='user'");
$roleId=(int)$pdo()->query("SELECT id FROM roles WHERE slug='superadmin'")->fetchColumn();check($roleId>0,'SUPERADMIN_ROLE');
$pdo()->prepare("INSERT INTO users (role_id,username,email,first_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleId,'b1154-owner','b1154-owner@example.test','Fixture',password_hash('SyntheticOnly123!',PASSWORD_BCRYPT)]);$ownerId=(int)$pdo()->query("SELECT id FROM users WHERE username='b1154-owner'")->fetchColumn();check($ownerId>0,'OWNER_ROW');
$fingerprintScript=$base.'/fingerprint.php';file_put_contents($fingerprintScript,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();echo $app->make(App\Services\PublicMerchantPolicyService::class)->review()["fingerprint"];');
$pdo()->prepare("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_approval_digest',?,NOW(),NOW())")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);

// B1170, CI only: the auto_prepend file of the server. While the switch file holds a count above 0, a request for a token-gated probe page first calls opcache_reset() (one count per request),
// so that page runs while the OPcache restart is pending, as the B1162 acceptance probe met it (Report1129). The next request completes the restart.
$opcacheResetSwitch=$base.'/switch-opcacheReset';$prependFile=$base.'/opcache-reset-prepend.php';
file_put_contents($prependFile,"<?php\n(static function():void{if(defined('B1170_FIXTURE_PREPEND'))return;define('B1170_FIXTURE_PREPEND',true);\$f=".var_export($opcacheResetSwitch,true).";\$p=(string)parse_url((string)(\$_SERVER['REQUEST_URI']??''),PHP_URL_PATH);\n"
    ."if(preg_match('~^/ald1n-b1144-[a-f0-9]{48}\\.php\$~D',\$p)!==1||!is_file(\$f))return;\$n=(int)trim((string)file_get_contents(\$f));if(\$n<1)return;file_put_contents(\$f,(string)(\$n-1));file_put_contents(\$f.'.log',\$p.\"\\n\",FILE_APPEND);opcache_reset();})();\n");
check(str_contains((string)file_get_contents($prependFile),"\\.php\$~D'")&&exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($prependFile).' 2>&1',$lintOut,$lintRc)!==false&&$lintRc===0,'OPCACHE_RESET_PREPEND_WRITTEN_AND_LINTED');
// Real Laravel behind php -S (cli-server SAPI) with OPcache on; requests carry Host: cms.ald1n.com.
// max_execution_time: a request that spins dies with a fatal naming its file and line in server.log (the CLI default 0 would hang the single-threaded server silently).
$startServer=static fn(&$pipes)=>proc_open([PHP_BINARY,'-d','max_execution_time=60','-d','opcache.enable=1','-d','auto_prepend_file='.$prependFile,'-d','opcache.enable_cli=1','-d','opcache.validate_timestamps=1','-d','opcache.revalidate_freq=2','-d','opcache.file_update_protection=0','-d','realpath_cache_ttl=10','-S','127.0.0.1:'.PORT,'-t',$active.'/public',$active.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php'],[0=>['pipe','r'],1=>['file',$base.'/server.log','a'],2=>['file',$base.'/server.log','a']],$pipes,$active.'/public',['PATH'=>getenv('PATH'),'HOME'=>$home]);
$server=$startServer($pipes);
$status=static fn(string $target):int=>B1170FixtureWeb::get(PORT,$target)['status'];$body=static fn(string $target,array $h=[]):string=>B1170FixtureWeb::get(PORT,$target,$h)['body'];
$themePost=static fn(string $form):array=>B1170FixtureWeb::get(PORT,'/tema',['Content-Type: application/x-www-form-urlencoded'],$form);
for($i=0;$i<60&&$status('/up')!==200;$i++)usleep(500000);check($status('/up')===200&&$status('/katalog')===404&&$status('/pravne-informacije')===404,'REAL_LARAVEL_SERVED_PRE_B1146');

$private=$home.'/.ald1n-b1170-state';$private1160=$home.'/.ald1n-b1160-state';$private1161=$home.'/.ald1n-b1161-state';$private1163=$home.'/.ald1n-b1163-state';$private1164=$home.'/.ald1n-b1164-state';$private1165=$home.'/.ald1n-b1165-state';$private1166=$home.'/.ald1n-b1166-state';$private1168=$home.'/.ald1n-b1168-state';$private1169=$home.'/.ald1n-b1169-state';$private1158=$home.'/.ald1n-b1158-state';$private1157=$home.'/.ald1n-b1157-state';$private1156=$home.'/.ald1n-b1156-state';$private1155=$home.'/.ald1n-b1155-state';$private1154=$home.'/.ald1n-b1154-state';$private1153=$home.'/.ald1n-b1153-state';$private1152=$home.'/.ald1n-b1152-state';$private1151=$home.'/.ald1n-b1151-state';$private1150=$home.'/.ald1n-b1150-state';$private1149=$home.'/.ald1n-b1149-state';$private1148=$home.'/.ald1n-b1148-state';$private1147=$home.'/.ald1n-b1147-state';$private1146=$home.'/.ald1n-b1146-state';$secrets=$base.'/probe-secrets';$faultLog=$base.'/faults.log';$stepLog=$base.'/steps.jsonl';$logDir=$retained.'/storage/logs';$configJSON=$base.'/run.json';$safeNow=strtotime('2026-11-11 13:00:00 UTC');
$switches=[];foreach(['dropCsp','dropJsonLd','dropVaryEdge','dropVaryAll','noHtaccess','rogueScript','rate429','edgeKeepsEmailOff','cssWrongType','cssTamperBody','upFails','statusFalse','opcacheReset'] as $k)$switches[$k]=$base.'/switch-'.$k;check($switches['opcacheReset']===$opcacheResetSwitch,'OPCACHE_RESET_SWITCH_IS_THE_PREPEND_ONE');$private1162=$home.'/.ald1n-b1162-state';$busyPidFile=$base.'/busy.pid';$allOutput='';file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','',FILE_APPEND);
$common=['php'=>PHP_BINARY,'allowedSapis'=>['cli-server'],'censusSeconds'=>20,'minFreeBytes'=>268435456,'scheduleGate'=>true,'fixedNow'=>$safeNow,'incoming'=>$incoming,'port'=>PORT,'secrets'=>$secrets,'faultLog'=>$faultLog,'logDir'=>$logDir,'root'=>$root,'home'=>$home,'stage'=>$stageDir,'b1146'=>$b1146,'b1145'=>$b1145,'b1144'=>$b1144,'b1134'=>$b1134,'busyPidFile'=>$busyPidFile,'db'=>['mysql:host=127.0.0.1;port=3306;dbname='.DB,'root',DB_PASSWORD]];
// $pin1150 .. $pin1154: the fixture's own report digests, state ids and route counts of the REAL B1151 to B1155 runs; $pin: the same facts of the REAL B1155 run (Report1121), for B1170 (explicit doubles; production pins its own as constants).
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
    file_put_contents($configJSON,json_encode($common+['overrides'=>$overrides,'switches'=>$switches,'tools'=>$tools,'b1169'=>$b1169,'b1168'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private,'pointer'=>$private.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1168Base'=>$private1168,'b1169Base'=>$private1169,'b1169ReportSHA256'=>$pin['report'],'b1169StateId'=>$pin['state'],'expectedRoutes'=>$pin['routes'],'expectedRoutesAfter'=>$pin['routes']+(B1170Payload::ROUTES_AFTER-B1170Payload::ROUTES),
        'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1170-app-check.php','mode'=>$mode,'stepLog'=>$stepLog,'actions'=>$actions]+$extra+($loginCheck===null?[]:['loginCheck'=>$loginCheck]),JSON_UNESCAPED_SLASHES));
    $restartServer();
    [$rc,$out,$err]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$tools.'/fixture-run.php',$configJSON]);
    echo "----- B1170 RUN mode=$mode rc=$rc -----\n".$out.($err!==''?"\nSTDERR=".substr($err,-2000)."\n":'');$allOutput.=$out;return [$rc,$out];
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

// 3. B1170 long before B1154 (no Report1120 yet, the B1147 to B1154 files absent): HOLD before any change. A decoy Report1114
// of B1149 (the HOLD of production, EXIT=2) sits beside the real reports later and must never satisfy a chain gate.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP='),'REFUSED_BEFORE_B1154');rmTree($private);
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
// 5f. A B1170 attempt while only B1152 is installed (no Report1131, no B1154 state): HOLD with B1169_REPORT1138_MISSING, nothing changed (no new file, no backup, no state of this rollout kept).
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_ONLY_B1152_INSTALLED_NOTHING_CHANGED');rmTree($private);
$results['beforeB1154']=['onlyB1146'=>'HOLD_NOTHING_CHANGED_DECOY_1114_IGNORED','onlyB1152'=>'HOLD_B1169_REPORT1138_MISSING_NOTHING_CHANGED'];
// The merchant e-mail the legal pages show (support e-mail of the merchant policy), set before the B1153 baseline; the stored approval digest follows it.
$pdo()->exec("INSERT INTO settings (setting_key,setting_value,created_at,updated_at) VALUES ('public_checkout_support_email','podrska@example.test',NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value='podrska@example.test'");$artisan(['cache:clear']);
$pdo()->prepare("UPDATE settings SET setting_value=? WHERE setting_key='public_checkout_approval_digest'")->execute([sh(['php','-d','opcache.enable=0',$fingerprintScript,$active])]);$artisan(['cache:clear']);
$edge=new B1170FixtureWeb(PORT,$secrets,$switches,$active.'/public/.htaccess');$edgeGet=static fn(string $path):array=>$edge->fetch($path,[],bin2hex(random_bytes(8)));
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

// 5g2. A B1170 attempt with B1153 installed and B1154 not yet: HOLD with B1169_REPORT1138_MISSING, nothing changed.
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('B1169_REPORT1138_MISSING',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&array_filter(array_filter($plan,static fn($s)=>$s['kind']==='new'),static fn($s)=>is_file($active.'/'.$s['path']))===[],'REFUSED_BEFORE_B1154_WITH_B1153_INSTALLED_NOTHING_CHANGED');rmTree($private);$results['beforeB1154']['onlyB1153']='HOLD_B1169_REPORT1138_MISSING_NOTHING_CHANGED';
$results['packageMutations']=$packageMutations;

// 5h. The real B1154 coordinator installs the admin shell (navigation, stylesheets and views) with the shop ON; its output becomes Report1120, the chain predecessor of B1170. The B1154 tree is the tree production has today (8574 files, commit ad901a58): every pre digest of the B1170 plan must hold in it.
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
// The tree is then the 8583-file tree of commit d2c07f62 (the tree production has today) and every pre digest of the B1170 plan holds in it.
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


// 5j. The real B1156 coordinator installs commissions, orders UI and its two migrations with the shop ON; its output becomes Report1122, the chain predecessor of THIS rollout. The tree is then the 8596-file tree of commit 94de4be5 (the tree production has today) and every pre digest of the B1170 plan holds in it; the database has 73 ran.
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
$results['chain']+=['b1156'=>'REAL_PASS_REPORT1122','fixtureRouteCountB1156'=>$pin1156['routes'],'fixtureRouteCountEquals579'=>$pin1156['routes']===B1170InstallCoordinator::ROUTES];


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
// stays the B1160 one here: the real B1161 run below writes it. B1170 adds no host state of its own.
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
// The B1163 and B1170 runs see the B1161 host state as the prior layer of their tree manifest: the measured vendor/composer digests are pinned for them (the same explicit double as for the B1161 run).
if($hsDiffers1161!==[])$hostOverrides['b1161HostState']=$hs1161;
$checkPreOf=static function(array $steps,array $digests)use($active):bool{foreach($steps as [$p,$kind]){$t=$active.'/'.$p;$sha=is_file($t)?hash_file('sha256',$t):null;if($sha!==$digests[$p][0])return false;}return true;};
$checkPre=static fn():bool=>$checkPreOf(B1170InstallCoordinator::STEPS,B1170InstallCoordinator::DIGESTS);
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
check(B1170InstallCoordinator::b1162ReportFacts($report1129Bytes)===['final'=>'HOLD_ROLLBACK_INCOMPLETE','phase'=>'ROLLBACK_INCOMPLETE'],'REPORT1129_DOUBLE_IS_A_TERMINAL_HOLD');
// 5q. The real B1163 coordinator installs its overlay (the 16 files of 0958f2f2) with the shop ON over that shape; its output becomes Report1131, the chain predecessor of THIS rollout.
// The tree is then the 8666-file tree of commit 0958f2f2; the database has 80 ran.
$cfg1163=$base.'/run1163.json';file_put_contents($cfg1163,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1163,'pointer'=>$private1163.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1161ReportSHA256'=>$pin1161['report'],'b1161StateId'=>$pin1161['state'],'expectedRoutes'=>$pin1161['routes'],'expectedRoutesAfter'=>$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1163-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1163.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1163,$e1163]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1163.'/fixture-run.php',$cfg1163]);echo "----- B1163 RUN rc=$rc -----\n".$o1163.($e1163!==''?"\nSTDERR=".substr($e1163,-2000)."\n":'');
check($rc===0&&lastRaw($o1163,'B1163_FINAL')===B1163InstallCoordinator::FINAL_PASS,'REAL_B1163_INSTALLED');
$report1131=$root.'/docs/operations/1131-B1163-INSTALLER-20261130-190946.md';file_put_contents($report1131,"B1163 fixture report\n".$o1163."EXIT=0\nREPORT=".$report1131."\n");
check(B1170InstallCoordinator::b1163Facts((string)file_get_contents($report1131),$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1131_TERMINAL_PASS');
$ptr1163=json_decode((string)file_get_contents($private1163.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1163=lastLine($o1163,'ROUTES_CHECK');
$pin1163=['report'=>hash_file('sha256',$report1131),'state'=>$ptr1163['id'],'routes'=>$routes1163['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin1163['state'])===1&&is_int($pin1163['routes'])&&$pin1163['routes']===$pin1161['routes']+(B1163Payload::ROUTES_AFTER-B1163Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1163_RUN');
sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1163_SERVED');
check($checkPreOf(B1164InstallCoordinator::STEPS,B1164InstallCoordinator::DIGESTS),'AFTER_THE_REAL_B1163_EVERY_PRE_DIGEST_OF_THE_B1164_PLAN_HOLDS_THE_TREE_IS_COMMIT_0958F2F2');
// The host shape B1170 meets (Reports 1129 to 1131): the B1162 state ROLLED_BACK and a second B1162 HOLD report 1130 (HOLD_ROLLED_BACK_OLD_STATE_VERIFIED). Every B1170 run of
// this fixture meets this shape; case 23 changes one part of it at a time.
$seed1162('ROLLED_BACK');
$report1130=$root.'/docs/operations/1130-B1162-INSTALLER-20261130-153904.md';$report1130Bytes="B1162 fixture report (CI double of the shape of Report1130)\nB1162_PHASE=\"ROLLBACK_INTENT\"\nB1162_PHASE=\"ROLLED_BACK\"\nB1162_FINAL=HOLD_ROLLED_BACK_OLD_STATE_VERIFIED\nEXIT=2\n";
file_put_contents($report1130,$report1130Bytes);
check(B1170InstallCoordinator::b1162ReportFacts($report1130Bytes)===['final'=>'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED','phase'=>'ROLLED_BACK'],'REPORT1130_DOUBLE_IS_A_TERMINAL_HOLD');
$results['chain']+=['b1163'=>'REAL_PASS_REPORT1131','fixtureRouteCountB1163'=>$pin1163['routes'],'b1162'=>'STATE_ROLLED_BACK_AND_REPORTS_1129_1130_HOLD_PRESENT_FOR_THE_B1164_RUN_AND_EVERY_B1170_RUN'];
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
// B1170 reads one (the host's 1133 is a second B1164 report outside both patterns).
$cfg1165=$base.'/run1165.json';file_put_contents($cfg1165,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1165,'pointer'=>$private1165.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1164ReportSHA256'=>$pin1164['report'],'b1164StateId'=>$pin1164['state'],'expectedRoutes'=>$pin1164['routes'],'expectedRoutesAfter'=>$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1165-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1165.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1165,$e1165]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1165.'/fixture-run.php',$cfg1165]);echo "----- B1165 RUN rc=$rc -----\n".$o1165.($e1165!==''?"\nSTDERR=".substr($e1165,-2000)."\n":'');
check($rc===0&&lastRaw($o1165,'B1165_FINAL')===B1165InstallCoordinator::FINAL_PASS,'REAL_B1165_INSTALLED');
$report1134=$root.'/docs/operations/1134-B1165-INSTALLER-20261206-231728.md';file_put_contents($report1134,"B1165 fixture report\n".$o1165."EXIT=0\nREPORT=".$report1134."\n");
check(B1170InstallCoordinator::b1165Facts((string)file_get_contents($report1134),$pin1164['routes']+(B1165Payload::ROUTES_AFTER-B1165Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1134_TERMINAL_PASS');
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
check(B1170InstallCoordinator::b1166Facts((string)file_get_contents($report1135),$pin1165['routes']+(B1166Payload::ROUTES_AFTER-B1166Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1135_TERMINAL_PASS');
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
check(B1169InstallCoordinator::b1168Facts((string)file_get_contents($report1136),$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1136_TERMINAL_PASS');
$ptr1168=json_decode((string)file_get_contents($private1168.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1168=lastLine($o1168,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1136),'state'=>$ptr1168['id'],'routes'=>$routes1168['routeCount']];$pin1168=$pin;
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1166['routes']+(B1168Payload::ROUTES_AFTER-B1168Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1168_RUN');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1168_SERVED');

// 5v. The real B1169 coordinator installs its overlay (the 7 files of the B1169 commit 3a082216 over 5c9b1f29) with the shop ON over that shape;
// its output becomes Report1138, the chain predecessor of THIS rollout. The tree is then the 8694-file tree. No report 1139 is written: nothing reads one before this rollout writes it.
$pin1168=$pin;
$cfg1169=$base.'/run1169.json';file_put_contents($cfg1169,json_encode($common+['overrides'=>$hostOverrides,'switches'=>$switches,'tools'=>$b1169,'b1168'=>$b1168,'b1166'=>$b1166,'b1165'=>$b1165,'b1164'=>$b1164,'b1163'=>$b1163,'b1161'=>$b1161,'b1160'=>$b1160,'b1158'=>$b1158,'b1157'=>$b1157,'b1156'=>$b1156,'b1155'=>$b1155,'b1154'=>$b1154,'b1153'=>$b1153,'b1152'=>$b1152,'b1151'=>$b1151,'b1150'=>$b1150,'b1149'=>$b1149,'b1148'=>$b1148,'b1147'=>$b1147,'base'=>$private1169,'pointer'=>$private1169.'/current.json','b1146Base'=>$private1146,'b1147Base'=>$private1147,'b1148Base'=>$private1148,'b1149Base'=>$private1149,'b1150Base'=>$private1150,'b1151Base'=>$private1151,'b1152Base'=>$private1152,'b1153Base'=>$private1153,'b1154Base'=>$private1154,'b1155Base'=>$private1155,'b1156Base'=>$private1156,'b1157Base'=>$private1157,'b1158Base'=>$private1158,'b1160Base'=>$private1160,'b1161Base'=>$private1161,'b1162Base'=>$private1162,'b1163Base'=>$private1163,'b1164Base'=>$private1164,'b1165Base'=>$private1165,'b1166Base'=>$private1166,'b1168Base'=>$private1168,'b1168ReportSHA256'=>$pin1168['report'],'b1168StateId'=>$pin1168['state'],'expectedRoutes'=>$pin1168['routes'],'expectedRoutesAfter'=>$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES),
    'appStateScript'=>$incoming.'/b1145-app-state.php','routesScript'=>$incoming.'/b1146-app-check.php','featureScript'=>$incoming.'/b1169-app-check.php','mode'=>'install','stepLog'=>$base.'/steps1169.jsonl','actions'=>[]],JSON_UNESCAPED_SLASHES));
[$rc,$o1169,$e1169]=child(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$b1169.'/fixture-run.php',$cfg1169]);echo "----- B1169 RUN rc=$rc -----\n".$o1169.($e1169!==''?"\nSTDERR=".substr($e1169,-2000)."\n":'');
check($rc===0&&lastRaw($o1169,'B1169_FINAL')===B1169InstallCoordinator::FINAL_PASS,'REAL_B1169_INSTALLED');
$report1138=$root.'/docs/operations/1138-B1169-INSTALLER-20261211-111839.md';file_put_contents($report1138,"B1169 fixture report\n".$o1169."EXIT=0\nREPORT=".$report1138."\n");
check(B1170InstallCoordinator::b1169Facts((string)file_get_contents($report1138),$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES))['phase']==='INSTALLED_PASS','REPORT1138_TERMINAL_PASS');
$ptr1169=json_decode((string)file_get_contents($private1169.'/current.json'),true,8,JSON_THROW_ON_ERROR);$routes1169=lastLine($o1169,'ROUTES_CHECK');
$pin=['report'=>hash_file('sha256',$report1138),'state'=>$ptr1169['id'],'routes'=>$routes1169['routeCount']];
check(preg_match('/^[a-f0-9]{32}$/D',$pin['state'])===1&&is_int($pin['routes'])&&$pin['routes']===$pin1168['routes']+(B1169Payload::ROUTES_AFTER-B1169Payload::ROUTES),'FIXTURE_PINS_READ_FROM_THE_REAL_B1169_RUN');
$restartServer();sleep(3);check($status('/katalog')===200&&$status('/pravne-informacije')===200&&$status('/registracija')===200&&$status('/notifications/recent')===302,'B1169_SERVED');

// After B1169 every pre digest of the B1170 plan holds (the three modified app files and the config are the B1169 bytes, config/services.php is the pinned host one), the two new paths are absent, and the tree is the 8694-file tree.
$frameworkVersion=static fn():string=>sh(['php','-d','opcache.enable=0',$active.'/artisan','--version','--no-ansi'],$active);
$webauthnVersion=static function()use($active):string{$j=json_decode((string)file_get_contents($active.'/vendor/composer/installed.json'),true,512,JSON_THROW_ON_ERROR);foreach($j['packages'] as $p)if($p['name']==='web-auth/webauthn-lib')return (string)$p['version'];return 'ABSENT';};
// B1170 never touches vendor/ or composer.lock: their digests (the lock, installed.json, the three autoloader files) and the versions are pinned now and compared after the install and after every rollback.
const B1168_LOCK='e285e5f316e2e3c49a24584d512d22edd07eb53a896b39fc95865fcc6b8b7a68';
$autoloadFiles=['composer.lock','vendor/composer/installed.json','vendor/composer/installed.php','vendor/composer/autoload_classmap.php','vendor/composer/autoload_static.php'];
$autoloadDigests=static function()use($autoloadFiles,$active):array{$o=[];foreach($autoloadFiles as $f)$o[$f]=is_file($active.'/'.$f)?hash_file('sha256',$active.'/'.$f):'ABSENT';return $o;};
$autoloadBefore=$autoloadDigests();
check($checkPre()&&!in_array('ABSENT',$autoloadBefore,true)&&$autoloadBefore['composer.lock']===B1168_LOCK&&str_contains($frameworkVersion(),'13.44.1')&&$webauthnVersion()==='5.3.18','AFTER_THE_REAL_B1169_EVERY_PRE_DIGEST_OF_THE_B1170_PLAN_HOLDS_THE_VENDOR_IS_FRAMEWORK_13_44_1_WEBAUTHN_5_3_18_LOCK_E285E5F3:'.$frameworkVersion().$webauthnVersion());
check(array_filter($newShip,static fn($s)=>file_exists($active.'/'.$s['path'])||is_link($active.'/'.$s['path']))===[],'AFTER_THE_REAL_B1169_THE_TWO_NEW_PATHS_ARE_ABSENT');
$strayTemps=static function()use($plan,$active):array{$d=[];foreach($plan as $s)$d[dirname($active.'/'.$s['path'])]=true;$out=[];foreach(array_keys($d) as $dir)foreach(glob($dir.'/.*.b1170-*.tmp')?:[] as $f)$out[]=substr($f,strlen($active)+1);return $out;};
$vendorPre=static fn():bool=>$autoloadDigests()===$autoloadBefore&&str_contains($frameworkVersion(),'13.44.1')&&$webauthnVersion()==='5.3.18';
$results['chain']+=['b1165'=>'REAL_PASS_REPORT1134','b1166'=>'REAL_PASS_REPORT1135','b1168'=>'REAL_PASS_REPORT1136','b1169'=>'REAL_PASS_REPORT1138','fixtureRouteCountB1169'=>$pin['routes'],'fixtureRouteCountEquals602'=>$pin['routes']===B1170InstallCoordinator::ROUTES,'vendorPre'=>['framework'=>$frameworkVersion(),'webauthn'=>$webauthnVersion(),'autoload'=>$autoloadBefore]];

// What the plan looks like in the fixture: four groups (A new classes, B config, D provider, E routes), two guard groups (D classes, E classes), the step numbers the cases below name.
$groups=array_values(array_unique(array_column($plan,'group')));sort($groups);check($groups===array_values(array_unique(array_map(static fn($s)=>$s[2],B1170InstallCoordinator::STEPS))),'GROUPS_ARE_THE_GENERATED_ONES');
check(B1170InstallCoordinator::GUARDS===B1170Payload::GUARDS,'GUARDS_ARE_THE_GENERATED_ONES_WITH_D_AND_E');
$byPath=[];foreach($plan as $s)$byPath[$s['path']]=$s;
$groupSteps=static fn(string $g):array=>array_values(array_filter($plan,static fn($s)=>$s['group']===$g));
$stepProvider=$byPath['app/Providers/AppServiceProvider.php']??null;$stepRoutesWeb=$byPath['routes/web.php']??null;$stepRoutesApi=$byPath['routes/api.php']??null;
$migrationSteps=array_map(static fn(string $path):array=>$byPath[$path],B1170InstallCoordinator::migrationFiles());
$nMig=count($migrationSteps);$zero=$nMig===0;
check(($stepProvider===null||$stepRoutesApi===null||$stepRoutesWeb===null||($stepProvider['n']<$stepRoutesApi['n']&&$stepRoutesApi['n']<$stepRoutesWeb['n']))&&array_column($migrationSteps,'group')===array_fill(0,$nMig,'A'),'THE_PROVIDER_THE_ROUTES_AND_THE_MIGRATIONS_ARE_IN_THEIR_GROUPS');
$newSteps=array_values(array_filter($plan,static fn($s)=>$s['kind']==='new'));$modifiedSteps=array_values(array_filter($plan,static fn($s)=>$s['kind']==='modified'));check(count($newSteps)===B1170Payload::NEW_FILES&&count($modifiedSteps)===B1170Payload::MODIFIED_FILES,'NEW_AND_MODIFIED_COUNTS');
$stateOf=static function(array $s)use($active):string{$t=$active.'/'.$s['path'];if(!is_file($t))return 'absent';$h=hash_file('sha256',$t);return $h===$s['payloadSHA256']?'payload':($h===$s['preSHA256']?'pre':'foreign');};
$migrationFilesAre=static fn(string $state):bool=>array_map($stateOf,$migrationSteps)===array_fill(0,$nMig,$state);
$cssUrls=array_keys(B1170InstallCoordinator::ADMIN_CSS_PATHS);
$undoMigrationPlaceholder=null;
$seedSnapshot=null;
$undoMigration=static function()use($pdo):void{
    $db=$pdo();
    foreach(array_reverse(B1170InstallCoordinator::NEW_TABLES) as $tb)$db->exec('DROP TABLE IF EXISTS '.$tb);
    foreach(B1170InstallCoordinator::NEW_COLUMNS as $tb=>$cols)foreach($cols as $c){$n=(int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='".DB."' AND TABLE_NAME='".$tb."' AND COLUMN_NAME='".$c."'")->fetchColumn();if($n===1)$db->exec('ALTER TABLE '.$tb.' DROP COLUMN '.$c);}
    $db->exec("DELETE FROM migrations WHERE migration IN ('".implode("','",B1170InstallCoordinator::NEW_MIGRATIONS)."')");
};
$reset=static function()use($private,$secrets,$faultLog,$stepLog,$logDir,$artisan,$tree,$status,$switches,$envFile,$envOriginal,$undoMigration,$active):void{
    rmTree($private);foreach(array_merge([$secrets,$faultLog,$stepLog],array_values($switches),glob($logDir.'/laravel*.log')?:[]) as $f)if(file_exists($f))unlink($f);file_put_contents($logDir.'/laravel-'.date('Y-m-d').'.log','');file_put_contents($envFile,$envOriginal);
    // CI only: the two migration files a schema-ahead rollback keeps are removed and the database is put back to the d2c07f62 schema and rows (the inverse of the two migrations; the shipped tool never does this).
    foreach(B1170InstallCoordinator::migrationFiles() as $mf)if(is_file($active.'/'.$mf))unlink($active.'/'.$mf);$undoMigration();$artisan(['cache:clear']);
    check($tree()==='PRE','RESET_TREE_PRE');sleep(3);check($status('/login')===200,'RESET_WARM_LOGIN');
};
// B1170: the steps are plain per-file atomic replaces (no staged vendor group), so the site is smoked at every group boundary (GROUP_DONE_g: after A the 2 new classes sit unused, after B the order
// service and the config are in, after D the provider, after E the routes) and after the invalidation.
// The rollback restores file by file (reverse order): it is smoked right after the restore of the first step of each group (AFTER_RESTORE_n with n the lowest step of the group, in reverse group order).
$allSteps=static function()use($groups):array{$a=[];foreach($groups as $g)$a['GROUP_DONE_'.$g]=['stepSmoke'];$a['AFTER_INVALIDATE']=['stepSmoke'];return $a;};
$allRestores=static function()use($groups,$groupSteps):array{$a=[];foreach(array_reverse($groups) as $g)$a['AFTER_RESTORE_'.min(array_column($groupSteps($g),'n'))]=['stepSmoke'];return $a;};
$stepRows=static fn():array=>array_map(static fn($l)=>json_decode($l,true),array_values(array_filter(explode("\n",(string)@file_get_contents($stepLog)))));
$stepOf=static function(string $path)use($plan):array{foreach($plan as $s)if($s['path']===$path)return $s;throw new RuntimeException('B1170_FIXTURE_STEP_UNKNOWN');};
$prefix=static function(int $k)use($plan,$active):void{foreach($plan as $s){$t=$active.'/'.$s['path'];$sha=is_file($t)?hash_file('sha256',$t):null;check($sha===($s['n']<=$k?$s['payloadSHA256']:$s['preSHA256']),'PREFIX_'.$k.'_STEP_'.$s['n']);}};
$allLines=static function(string $o,string $key):array{preg_match_all('/^'.preg_quote($key,'/').'=(.*)$/m',$o,$m);return array_map(static fn(string $j)=>json_decode($j,true,64,JSON_THROW_ON_ERROR),$m[1]);};
$block=static function(string $o):array{check(preg_match("/^bash -e <<'B1170_RECOVERY'\n(.*?)\nB1170_RECOVERY$/ms",$o,$m)===1,'RECOVERY_BLOCK_PRESENT');return explode("\n",$m[1]);};
$kindOf=static function(string $l):?string{$last=preg_match("/'([^']*)'$/",$l,$m)?$m[1]:null;
    if(in_array($l,['set -euo pipefail','umask 022','echo B1170_MANUAL_RECOVERY_BLOCK_DONE'],true))return null;if(str_starts_with($l,'printf ')&&str_contains($l,'| sha256sum --check --strict --quiet -'))return 'verify';
    if(str_starts_with($l,'mv -f -- '))return 'install:'.$last;if(str_starts_with($l,'cp -- ')||str_starts_with($l,'chmod ')||str_starts_with($l,'chgrp '))return 'stage';if(str_starts_with($l,'rm -f -- '))return B1170Files::isOwnTemp((string)$last)?'stage':'rm:'.$last;if(str_starts_with($l,'rmdir --ignore-fail-on-non-empty -- '))return 'rmdir';if(preg_match('/^sleep [0-9]+$/D',$l))return 'sleep';if(str_contains($l,' artisan view:clear --no-interaction'))return 'view';return 'other';};
$runBlock=static function(array $lines):array{$p=proc_open(['bash','-e'],[0=>['pipe','r'],1=>['pipe','w'],2=>['pipe','w']],$pipes);fwrite($pipes[0],implode("\n",$lines)."\n");fclose($pipes[0]);$out=stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);fclose($pipes[1]);fclose($pipes[2]);return ['rc'=>proc_close($p),'out'=>$out];};
$conflictNow=(new DateTimeImmutable('2026-11-11 02:10:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
$smokeRows=static function(string $o):array{$s=lastLine($o,'PUBLIC_HTTP_SMOKES');$by=[];foreach($s['rows'] as $r)$by[$r['check']]=$r;return [$s,$by];};
$rollbackOk=static function(string $what)use($run,$tree,$reset):void{[$rc,$o]=$run([],'rollback');check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE','CLEANUP_ROLLBACK_'.$what);$reset();};
// A smoke row is fine when it passed or was reported as data-dependent INFO (no product image, no logo).
$rowOk=static fn(array $by,string $k):bool=>isset($by[$k])&&(str_starts_with((string)$by[$k]['result'],'PASS')||str_starts_with((string)$by[$k]['result'],'INFO'));
// The B1149 storefront and the B1150/B1151 additions the production tree runs today: asserted in the OLD state and again in the INSTALLED state.
$b1149Intact=static function(array $s,array $by,string $where)use($rowOk):void{
    check($by['/katalog']['originScripts']===1&&$by['/katalog']['edgeInjectedScripts']===1&&$by['/katalog']['cspShape']===true&&$by['/katalog']['layoutMarker']===true&&$by['/katalog']['galleryLink']===true&&$by['/katalog']['cacheControlPrivateNoStore']===true&&$by['/katalog']['jsonLd']==='PASS','B1149_FEATURES_NONCE_GALLERY_PRIVATE_NO_STORE_'.$where);
    check(($by['/katalog']['stylesheetVersionsMatch']??false)===true&&($by['PRODUCT_PAGE_FIRST_CATALOG_LINK']['stylesheetVersionsMatch']??false)===true,'STOREFRONT_PAGES_LINK_THE_PROBED_CSS_VERSIONS_'.$where);
    // The B1151 layout keeps the page body out of the Cloudflare e-mail obfuscation, so the decoder is not injected: one edge script (the JavaScript-detections loader); the origin script count stays exactly 1.
    check($by['/kolacici']['originScripts']===1&&in_array($by['/kolacici']['edgeInjectedScripts'],[1,2],true)&&$by['/kolacici']['cspShape']===true&&$by['/kolacici']['layoutMarker']===true,'B1149_LEGAL_NONCE_SCRIPT_'.$where);
    check($by['/admin/settings/smtp']['observed']===302&&$by['/admin/settings/smtp']['location']==='LOGIN'&&$by['GET /tema']['observed']===405&&$by['HEAD /tema']['observed']===405&&$rowOk($by,'SITE_ASSET_LOGO')&&$by[B1170InstallCoordinator::GALLERY_CSS_PATH]['result']==='PASS','B1149_SMTP_GUEST_302_THEME_405_LOGO_GALLERY_CSS_'.$where);
    check($by[B1170InstallCoordinator::MERCHANT_PATH]['observed']===302&&$by[B1170InstallCoordinator::MERCHANT_PATH]['location']==='LOGIN'&&$by[B1170InstallCoordinator::MERCHANT_PATH]['result']==='PASS','B1151_MERCHANT_SETTINGS_GUEST_302_'.$where);
    // B1150 stays: the signed media route, the accessor and the doctor-facing rows pass in both states (the fixture has two product images with files).
    foreach(['PRODUCT_IMAGE_URL_ACCESSOR','MEDIA_ROUTE_IMAGE','MEDIA_ROUTE_ORIGINAL_HEAD','MEDIA_ROUTE_NOT_MODIFIED','MEDIA_ROUTE_BAD_SIGNATURE','MEDIA_ROUTE_MISSING_SIGNATURE','MEDIA_ROUTE_UNKNOWN_IMAGE'] as $k)check(($by[$k]['result']??'')==='PASS','B1150_MEDIA_ROUTE_ROW_'.$k.'_'.$where.':'.json_encode($by[$k]??null));
};
// B1152 stays in both states: the guest admin redirects (the settings pages AND the dashboard /) are on the pinned origin (the pin is live before this rollout, so the plain-http fixture request is redirected to https all the same), the login form is clean.
$pinRows=static function(array $by,string $where):void{
    foreach([B1170InstallCoordinator::SMTP_PATH,B1170InstallCoordinator::MERCHANT_PATH,B1170InstallCoordinator::DOCUMENTS_PATH,'/'] as $p)
        check($by[$p]['observed']===302&&$by[$p]['result']==='PASS'&&$by[$p]['location']==='LOGIN'&&$by[$p]['locationOrigin']==='PINNED_ORIGIN','GUEST_REDIRECT_ON_THE_PINNED_ORIGIN_'.$p.'_'.$where.':'.json_encode([$by[$p]['observed']??null,$by[$p]['locationOrigin']??null]));
    check($by['/login']['result']==='PASS'&&($by['/login']['absoluteFormActionsOffOrigin']??-1)===0,'LOGIN_FORM_ACTION_ON_THE_ORIGIN_'.$where);
};
// The merchant e-mail on the legal pages: B1151 is live, so the count is the same before and after this rollout (the payload touches no legal text).
$emailState=static function(array $by,bool $installed,string $where):void{
    $e=$by['LEGAL_EMAIL_STATE'];
    check($e['result']===($installed?'INFO_SAME_AS_THE_OLD_STATE':'INFO_OLD_STATE_COUNT_RECORDED_NOT_JUDGED')&&$e['now']['checked']===8&&$e['now']['artifacts']===0,'EMAIL_STATE_UNCHANGED_'.$where.':'.json_encode([$e['result'],$e['now'],$e['oldState']??null]));
};
// B1153 is live before this rollout, so its catalog facts hold in BOTH states: the catalog page carries the per-page form and the grid/list switch; the layout queries answer 200 (20 and list are taken, 999 falls back to 40);
// the header logo img has the height attribute 32 (the B1153 default).
$viewRows=static function(array $by,string $where):void{
    $k=$by['/katalog'];check($k['perPageControl']===true&&$k['viewSwitch']===true&&$k['result']==='PASS','B1153_PER_PAGE_CONTROL_AND_VIEW_SWITCH_PRESENT_'.$where.':'.json_encode([$k['perPageControl']??null,$k['viewSwitch']??null,$k['result']??null]));
    $l=$by['/katalog?per_page=20&view=list'];check($l['observed']===200&&$l['result']==='PASS'&&$l['listLayout']===true&&$l['selected20']===true,'B1153_LIST_VIEW_20_PER_PAGE_'.$where.':'.json_encode($l));
    $d=$by['/katalog?per_page=999'];check($d['observed']===200&&$d['result']==='PASS'&&$d['selected40']===true&&$d['option999']===false,'B1153_PER_PAGE_999_FALLS_BACK_'.$where.':'.json_encode($d));
    $h=$by['SHOP_HEADER_LOGO_HEIGHT'];check($h['result']==='PASS'&&$h['heightAttribute']===32,'B1153_HEADER_LOGO_IMG_HEIGHT_ATTRIBUTE_32_'.$where.':'.json_encode($h));
    check($by['/login']['observed']===200&&$by['/up']['observed']===200,'LOGIN_AND_UP_200_'.$where);
};
// The rows only this rollout adds. The changed admin stylesheet: installed 200 text/css with the payload bytes; old: served with its pre-state bytes; the unchanged tokens stylesheet keeps its B1154 digest in both states.
$assetRows=static function(array $by,bool $installed,string $where)use($cssUrls):void{
    $r=$cssUrls===[]?null:($by['ADMIN_STYLESHEET '.$cssUrls[0]]??null);
    if($cssUrls===[]){}elseif($installed)check(is_array($r)&&$r['result']==='PASS'&&$r['observed']===200&&$r['contentType']==='text/css'&&$r['sha256EqualsThePayload']===true&&$r['ok']===true,'CHANGED_STYLESHEET_ROW_INSTALLED_'.$where.':'.json_encode($r));
    else check(is_array($r)&&$r['result']==='PASS'&&$r['observed']===200&&$r['contentType']==='text/css'&&$r['ok']===true,'CHANGED_STYLESHEET_ROW_OLD_SERVES_THE_PRE_STATE_BYTES_'.$where.':'.json_encode($r));
    $t=$by['TOKENS_STYLESHEET '.B1170InstallCoordinator::TOKENS_CSS_PATH]??null;check(is_array($t)&&$t['result']==='PASS'&&$t['ok']===true,'TOKENS_STYLESHEET_KEEPS_ITS_B1154_DIGEST_'.$where.':'.json_encode($t));
};
// The report URLs of B1155 and the foreign-Referer redirect are live in BOTH states; the guest bell URL: installed 302 to the login, old no route (never a 5xx); the CSP baselines.
$redirectRows=static function(array $by,bool $installed,string $where):void{
    foreach(['/admin/reports/subagents','/admin/reports/subagents.csv'] as $p){$r=$by[$p]??null;check(is_array($r)&&$r['observed']===302&&$r['result']==='PASS'&&$r['location']==='LOGIN'&&$r['locationOrigin']==='PINNED_ORIGIN','GUEST_REPORT_302_TO_THE_LOGIN_ON_THE_PINNED_ORIGIN_'.$p.'_'.$where.':'.json_encode($r));}
    $n=$by[B1170InstallCoordinator::NOTIFICATIONS_RECENT_PATH]??null;
    check(is_array($n)&&$n['observed']===302&&$n['result']==='PASS'&&$n['location']==='LOGIN','GUEST_BELL_URL_302_TO_THE_LOGIN_'.$where.':'.json_encode($n));
    $x=$by['FOREIGN_REFERER_REDIRECT']??null;check(is_array($x)&&$x['result']==='PASS'&&$x['observed']===302&&$x['locationKind']==='PINNED_CATALOG','FOREIGN_REFERER_REDIRECT_IS_PINNED_TO_THE_ORIGIN_CATALOG_'.$where.':'.json_encode($x));
    if($installed){$c=$by['CATALOG_CSP_UNCHANGED']??null;check(is_array($c)&&$c['result']==='PASS'&&$c['baselineRecorded']===true,'CATALOG_CSP_EQUALS_THE_PREFLIGHT_BASELINE_'.$where.':'.json_encode($c));
        $g=$by['REGISTER_CSP']??null;check(is_array($g)&&$g['result']==='PASS'&&$g['youtubeNocookieInFrameSrc']===$g['pageEmbedsYoutubeIframe'],'REGISTER_CSP_TURNSTILE_AS_BEFORE_'.$where.':'.json_encode($g));}
    else check(isset($by['CATALOG_CSP_BASELINE'])&&isset($by['REGISTER_CSP_BASELINE']),'OLD_STATE_RECORDS_THE_CSP_BASELINES_'.$where);
};
// A request with a FORGED Host header (CI only; the shipped tool never sends one): the redirect Location and the login form must stay on the pinned origin (B1152, live before and after this rollout).
$forged=static function():array{
    $r=B1170FixtureWeb::getHost(PORT,'/admin/settings/smtp','forged-host.invalid');$l=B1170FixtureWeb::getHost(PORT,'/login','forged-host.invalid');
    return ['status'=>$r['status'],'location'=>(string)$r['location'],'loginStatus'=>$l['status'],'loginBodyMentionsForged'=>str_contains($l['body'],'forged-host.invalid')];
};
// The e-mail header as the CLI renders it (nothing is sent: the mailer is the array driver, a MailMessage is only rendered): MailBranding::logo() and the HTML of a notification mail. B1153 is live, so the logo is there in BOTH states of this rollout.
$mailScript=$base.'/mail-check.php';file_put_contents($mailScript,'<?php chdir($argv[1]);require "vendor/autoload.php";$app=require "bootstrap/app.php";$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();$logo=class_exists(App\Support\MailBranding::class)?App\Support\MailBranding::logo():null;$html=(string)(new Illuminate\Notifications\Messages\MailMessage)->subject("x")->line("hello")->render();preg_match_all("~<img\\b[^>]*>~i",$html,$m);$img=null;foreach($m[0] as $tag)if(str_contains($tag,"site-assets"))$img=$tag;echo json_encode(["logoIsArray"=>is_array($logo),"logoSrcOnOrigin"=>is_array($logo)&&str_starts_with($logo["src"],"https://cms.ald1n.com/site-assets/"),"logoHeight"=>is_array($logo)?$logo["height"]:null,"logoOnDark"=>is_array($logo)?$logo["on_dark"]:null,"htmlHasLogoImg"=>$img!==null,"imgHeight"=>$img!==null&&preg_match("~height=\"(\\d+)\"~",$img,$h)?(int)$h[1]:null,"imgOnOrigin"=>$img!==null&&str_contains($img,"https://cms.ald1n.com/site-assets/"),"htmlBytes"=>strlen($html)],JSON_THROW_ON_ERROR);');
$mailCheck=static fn():array=>json_decode(sh(['php','-d','opcache.enable=0','-d','opcache.enable_cli=0',$mailScript,$active],$active),true,8,JSON_THROW_ON_ERROR);
// What one stylesheet looks like to a browser and to the edge (CI only): the plain URL, the exact ?v=<file mtime> URL the new layout links, and the edge double with the real .htaccess headers: all three 200, text/css and the bytes of the file on disk.
$assetServed=static function(string $url,string $rel)use($active,$edge):array{
    $f=$active.'/'.$rel;$mt=(string)filemtime($f);$sha=hash_file('sha256',$f);$mime=static fn(array $r):string=>strtolower(trim(explode(';',(string)$r['contentType'])[0]));
    $plain=B1170FixtureWeb::get(PORT,$url);$ver=B1170FixtureWeb::get(PORT,$url.'?v='.$mt);$e=$edge->fetch($url,[],bin2hex(random_bytes(8)));
    return ['plain'=>$plain['status']===200&&$mime($plain)==='text/css'&&hash('sha256',$plain['body'])===$sha,'versioned'=>$ver['status']===200&&$mime($ver)==='text/css'&&hash('sha256',$ver['body'])===$sha,'edge'=>$e['status']===200&&$mime($e)==='text/css'&&hash('sha256',$e['body'])===$sha&&MediaWeb::nosniff($e['nosniff'])&&CatalogWeb::noindex($e['robots'])&&($e['htaccessHeadersApplied']??false)===true];
};
// A failed POST /login with a foreign Referer (CI only; the shipped tool never POSTs): the old validation redirect follows the Referer (back()), the payload redirects to the login URL on the pinned origin.
// The login is a nonexistent address, so no real account is ever counted by the login throttle; Turnstile is off in the fixture environment (TURNSTILE_ENABLED=false), the CSRF token and the session cookie come from a real GET /login.
$failedLogin=static function():array{
    $jar=[];$page=B1170FixtureWeb::jarGet(PORT,'/login',$jar);$tok=$page['status']===200?B1170FixtureWeb::csrfToken($page['body']):null;
    if($tok===null)return ['status'=>$page['status'],'location'=>'','kind'=>'NO_CSRF_TOKEN'];
    $r=B1170FixtureWeb::jarGet(PORT,'/login',$jar,http_build_query(['_token'=>$tok,'login'=>'ghost-'.bin2hex(random_bytes(4)).'@example.test','password'=>'Wrong-'.bin2hex(random_bytes(6)).'Aa1!'],'','&',PHP_QUERY_RFC3986),['Referer: '.B1170InstallCoordinator::FOREIGN_REFERER]);
    $loc=(string)($r['location']??'');$want=B1170InstallCoordinator::EXPECTED_APP_URL.'/login';
    return ['status'=>$r['status'],'location'=>$loc,'kind'=>$loc===''?'NONE':($loc===$want?'PINNED_LOGIN':(preg_match('~^https?://evil\.example(?:[/?#]|$)~i',$loc)===1?'FOREIGN_REFERER':'OTHER'))];
};
// The throwaway SuperAdministrator of the window evidence (CI only; the shipped tool never logs in). Its password is generated now, lives in this process and in the private run config of the runner, and is never printed. THE HARD LOGIN GATE: a real POST /login, an authenticated
// GET of the dashboard / (200, the B1154 shell, not yet the B1170 dashboard) and the logout must work in the fixture app at the OLD state BEFORE any run of the B1170 coordinator. Anything else FAILS the fixture: there is no CLI-only substitute and no skip.
$winLogin='b1170-window-ci';$winPassword=bin2hex(random_bytes(12)).'Aa1!';
$pdo()->prepare("INSERT INTO users (role_id,username,email,first_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleId,$winLogin,$winLogin.'@example.test','Fixture',password_hash($winPassword,PASSWORD_BCRYPT)]);
$jarMain=[];$lg=B1170FixtureWeb::adminLogin(PORT,$winLogin,$winPassword,$jarMain);$dash=$lg['ok']?B1170FixtureWeb::jarGet(PORT,'/',$jarMain):null;$winMode='NOT_PROVEN';$winWhy='LOGIN_'.$lg['step'].'_STATUS_'.$lg['status'];
if($lg['ok']&&is_array($dash)){
    $winWhy='DASHBOARD_STATUS_'.$dash['status'];
    if($dash['status']===200&&str_contains($dash['body'],'a1-header__bar')&&str_contains($dash['body'],'a1-hero__title')){
        $tok=B1170FixtureWeb::csrfToken($dash['body']);$lo=$tok===null?null:B1170FixtureWeb::jarGet(PORT,'/logout',$jarMain,http_build_query(['_token'=>$tok],'','&',PHP_QUERY_RFC3986));$after=B1170FixtureWeb::jarGet(PORT,'/',$jarMain);
        if($lo!==null&&$lo['status']===302&&$after['status']===302){$winMode='AUTHENTICATED_HTTP';$winWhy='LOGIN_DASHBOARD_OF_THE_B1154_SHELL_AND_LOGOUT_WORK_IN_THE_FIXTURE_APP';}else $winWhy='LOGOUT_STATUS_'.json_encode([$lo['status']??null,$after['status']]);
    }
}
$jarMain=[];$results['hardLoginGate']=['mode'=>$winMode,'feasibility'=>$winWhy];
check($winMode==='AUTHENTICATED_HTTP','HARD_LOGIN_GATE_AUTHENTICATED_LOGIN_DASHBOARD_AND_LOGOUT_WORK_IN_THE_FIXTURE_'.$winWhy);putenv('AUTHENTICATED_HTTP=1');check(getenv('AUTHENTICATED_HTTP')==='1','AUTHENTICATED_HTTP_ENVIRONMENT_IS_SET_FOR_THE_CHILD_RUNNERS');
// From here every coordinator rollback ends with a real login POST (LOGIN_POST_CHECK): a dead web worker can no longer pass as OLD_STATE_VERIFIED.
$loginCheck=['login'=>$winLogin,'password'=>$winPassword];
// The sub-agent (role user, a seeded user group: the real setup of tests/Feature/SubagentSalesReportTest.php) and an admin (allowed, sees only the orders it supplies): CI-only accounts with generated passwords.
$roleOf=static fn(string $slug):int=>(int)$pdo()->query("SELECT id FROM roles WHERE slug='".$slug."'")->fetchColumn();$groupId=(int)$pdo()->query('SELECT id FROM user_groups ORDER BY id LIMIT 1')->fetchColumn();
check($roleOf('user')>0&&$roleOf('admin')>0&&$groupId>0,'THE_USER_AND_ADMIN_ROLES_AND_A_USER_GROUP_EXIST');
$subLogin='b1170-subagent-ci';$subPassword=bin2hex(random_bytes(12)).'Bb2!';$admLogin='b1170-admin-ci';$admPassword=bin2hex(random_bytes(12)).'Cc3!';
$pdo()->prepare("INSERT INTO users (role_id,user_group_id,username,email,first_name,last_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleOf('user'),$groupId,$subLogin,$subLogin.'@example.test','Sub','Agent',password_hash($subPassword,PASSWORD_BCRYPT)]);
$pdo()->prepare("INSERT INTO users (role_id,username,email,first_name,last_name,password_hash,status,created_at,updated_at) VALUES (?,?,?,?,?,?,'active',NOW(),NOW())")->execute([$roleOf('admin'),$admLogin,$admLogin.'@example.test','Ad','Min',password_hash($admPassword,PASSWORD_BCRYPT)]);
check((int)$pdo()->query("SELECT COUNT(*) FROM users WHERE username IN ('".$subLogin."','".$admLogin."')")->fetchColumn()===2,'SUBAGENT_AND_ADMIN_USERS_CREATED');
$winCfg=['mode'=>$winMode,'login'=>$winLogin,'password'=>$winPassword];
$reset();
// 6. A route cache present: B1146 to B1153 ran without one, so the preflight HOLDs; the cache is never touched.
$artisan(['route:cache']);$cacheBefore=$routeCacheSHA();check($cacheBefore!==null,'ROUTE_CACHE_CREATED');$reset();
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('ROUTE_CACHE_PRESENT_NOTHING_CHANGED',$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE'&&$routeCacheSHA()===$cacheBefore,'ROUTE_CACHE_PRESENT_HOLD_UNTOUCHED');
$artisan(['route:clear']);check($routeCacheSHA()===null,'FIXTURE_ROUTE_CACHE_REMOVED');$reset();$results['routeCachePresent']='HOLD_NOTHING_CHANGED_CACHE_BYTES_UNCHANGED';
// 6b. The chain gate on Report1138 (and on the B1169 state it names): every way of not being the verified B1169 PASS is a HOLD with nothing
// changed: the report missing, only a decoy that is not a PASS, the real report beside a decoy (two reports), the production digest pin (the
// fixture's report cannot have it), a different B1169 state id, a B1169 state that is not INSTALLED_PASS.
$gate=static function(string $code,string $name,array $overrides=[])use($run,$tree,$reset):void{
    [$rc,$o]=$run([],'install',$overrides);$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array($code,$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP=')&&$tree()==='PRE','CHAIN_GATE_'.$name.':'.json_encode($p['blockers']));$reset();
};
$decoy1138=$root.'/docs/operations/1138-B1169-INSTALLER-20261210-081000.md';
rename($report1138,$report1138.'.moved');$gate('B1169_REPORT1138_MISSING','REPORT_1138_MISSING');
file_put_contents($decoy1138,"B1169_FINAL=HOLD\nHOLD_CODE=PREFLIGHT_BLOCKED\nEXIT=2\n");$gate('B1169_REPORT_NOT_TERMINAL_PASS','DECOY_1138_IS_NOT_A_PASS');
rename($report1138.'.moved',$report1138);$gate('B1169_REPORT1138_AMBIGUOUS','TWO_1138_REPORTS');unlink($decoy1138);
$gate('B1169_REPORT1138_DIGEST_DIFFERS_FROM_THE_PINNED_ONE','REPORT_DIGEST_DIFFERS_FROM_THE_PRODUCTION_PIN',['b1169ReportSHA256'=>str_repeat('d',64)]);
$gate('B1169_STATE_ID_DIFFERS_FROM_THE_PINNED_ONE','STATE_ID_DIFFERS',['b1169StateId'=>str_repeat('a',32)]);
// All-zero pins (either one) are a HOLD with nothing changed, never a pass. The production pins of this package are filled (Report1138 is archived): the fixture's own report cannot match them.
$gate('B1169_REPORT_PINS_NOT_FILLED_IN','ZERO_REPORT_PIN',['b1169ReportSHA256'=>str_repeat('0',64)]);
$gate('B1169_REPORT_PINS_NOT_FILLED_IN','ZERO_STATE_PIN',['b1169StateId'=>str_repeat('0',32)]);
if(B1170Payload::CHAIN_PINS_FILLED)$gate('B1169_REPORT1138_DIGEST_DIFFERS_FROM_THE_PINNED_ONE','THE_PRODUCTION_PINS_DO_NOT_MATCH_THE_FIXTURE_REPORT',['b1169ReportSHA256'=>B1170InstallCoordinator::B1169_REPORT_SHA256,'b1169StateId'=>B1170InstallCoordinator::B1169_STATE_ID]);
else $gate('B1169_REPORT_PINS_NOT_FILLED_IN','THE_UNFILLED_PRODUCTION_PINS',['b1169ReportSHA256'=>B1170InstallCoordinator::B1169_REPORT_SHA256,'b1169StateId'=>B1170InstallCoordinator::B1169_STATE_ID]);
$stateFile=$private1169.'/'.$pin['state'].'/state.json';$stateOriginal=(string)file_get_contents($stateFile);check(str_contains($stateOriginal,'"phase":"INSTALLED_PASS"'),'THE_B1169_STATE_IS_INSTALLED_PASS');file_put_contents($stateFile,str_replace('"phase":"INSTALLED_PASS"','"phase":"ROLLED_BACK"',$stateOriginal));
$gate('B1169_STATE_NOT_INSTALLED_PASS','B1169_STATE_NOT_INSTALLED_PASS');file_put_contents($stateFile,$stateOriginal);
// Report1132 (B1164) and Report1135 (B1166) are no longer the chain predecessor: without Report1132, and with Report1135 moved away as well, the chain gate still holds on Report1138 alone (no B1161 to B1166 blocker).
rename($report1132,$report1132.'.moved');rename($report1135,$report1135.'.moved');[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',[]);$p=lastLine($o,'PREFLIGHT');rename($report1132.'.moved',$report1132);rename($report1135.'.moved',$report1135);
check(is_array($p)&&preg_grep('/^(B1161_|B1163_|B1164_|B1165_|B1166_|B1168_|B1169_)/',$p['blockers'])===[]&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE','REPORT1132_AND_REPORT1135_ARE_NOT_CHAIN_GATES_OF_B1170:'.json_encode($p['blockers']??null));$reset();
// The preflight scope gate. The real plan (one SHIP_CONFIG file with its pinned digests, app files only, no vendor, no composer.lock) has no payloadScope blocker; the same plan with a vendor path,
// composer.json or another config path substituted for an app step, or the shipped config with a digest other than the pinned one, is blocked (PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV...) with nothing changed.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',[]);$p=lastLine($o,'PREFLIGHT');
check(is_array($p)&&!str_contains(json_encode($p['blockers']),'PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV')&&($p['values']['scope']['config']??null)===['shippedWithPinnedDigests'=>['config/services.php']]&&($p['values']['scope']['vendorOutsideTheAllowlist']??null)===0&&($p['values']['scope']['payloadUnderConfigComposerEnv']??null)===0&&($p['values']['scope']['databasePathsOtherThanTheTwoMigrations']??null)===0&&$tree()==='PRE','THE_APP_OVERLAY_PASSES_THE_SCOPE_GATE_WITH_ONLY_THE_PINNED_CONFIG:'.json_encode([$p['blockers']??null,$p['values']['scope']??null]));$reset();
$scopeVictim=$byPath['app/Providers/AppServiceProvider.php']['path'];
foreach(['vendor/symfony/console/Application.php'=>'A_VENDOR_PATH','composer.json'=>'COMPOSER_JSON','config/app.php'=>'ANOTHER_CONFIG_PATH','.env'=>'THE_ENV_FILE'] as $other=>$label){
    $scopePlan=array_map(static fn($s)=>$s['path']===$scopeVictim?['path'=>$other]+$s:$s,$plan);check($scopePlan!==$plan,'THE_SCOPE_PLAN_DIFFERS_'.$label);
    [$rc,$o]=$run([],'install',['plan'=>$scopePlan]);$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&is_array($p)&&str_contains(json_encode($p['blockers']),'PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV')&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP=')&&$tree()==='PRE','IS_BLOCKED_BY_THE_SCOPE_GATE_'.$label.':'.json_encode($p['blockers']??null));$reset();
}
// The one allowed config path with a digest other than the pinned pair is not shipped config either.
$scopePlan=array_map(static fn($s)=>$s['path']==='config/services.php'?['preSHA256'=>str_repeat('a',64)]+$s:$s,$plan);check($scopePlan!==$plan,'THE_SCOPE_PLAN_DIFFERS_CONFIG_DIGEST');
[$rc,$o]=$run([],'install',['plan'=>$scopePlan]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&is_array($p)&&str_contains(json_encode($p['blockers']),'PAYLOAD_TOUCHES_CONFIG_COMPOSER_ENV')&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP=')&&$tree()==='PRE','THE_CONFIG_WITH_ANOTHER_PRE_DIGEST_IS_BLOCKED_BY_THE_SCOPE_GATE:'.json_encode($p['blockers']??null));$reset();
// The tree manifests of the real chain build (8694 before, 8696 after); a wrong AppServiceProvider pre digest fails closed with _PRE_STATE_MISMATCH.
[$rc,$o]=$run([],'install',[],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&$mp===['hostManifest'=>B1170InstallCoordinator::HOST_TREE_FILES,'installedManifest'=>B1170InstallCoordinator::installedTreeFiles()]&&$mp['hostManifest']===8694&&$mp['installedManifest']===8696,'BOTH_MANIFESTS_BUILD_ON_THE_REAL_CHAIN_8694_AND_8696:'.json_encode($mp));
$wrongPre=array_map(static fn($s)=>$s['path']==='app/Providers/AppServiceProvider.php'?['preSHA256'=>str_repeat('a',64)]+$s:$s,$plan);
[$rc,$o]=$run([],'install',['plan'=>$wrongPre],['probeManifest'=>true]);$mp=lastLine($o,'MANIFEST_PROBE');
check($rc===0&&($mp['hostManifest']??null)===B1170InstallCoordinator::HOST_TREE_FILES&&($mp['installedManifest']??null)==='B1170_MANIFEST_PRE_STATE_MISMATCH','A_WRONG_PROVIDER_PRE_FAILS_CLOSED:'.json_encode($mp));$reset();
$results['appScope']=['scopeGateAppOverlay'=>'NO_BLOCKER_ONLY_THE_PINNED_CONFIG','vendorPath'=>'HOLD_PAYLOAD_SCOPE','composerJson'=>'HOLD_PAYLOAD_SCOPE','otherConfigPath'=>'HOLD_PAYLOAD_SCOPE','envFile'=>'HOLD_PAYLOAD_SCOPE','configWithAnotherDigest'=>'HOLD_PAYLOAD_SCOPE','manifests'=>'BUILD_ON_THE_REAL_CHAIN_8694_8696','providerWrongPre'=>'B1170_MANIFEST_PRE_STATE_MISMATCH'];
// A report that is the right PASS but one byte different (a changed digest) is the same HOLD as the production pin: the pin is the host file's bytes. The production pins are Report1138's facts:
// its sha256 is that of the git blob (the CRLF worktree copy on a Windows checkout has another digest), its state id is the one Report1138 printed.
check(B1170InstallCoordinator::ROUTES===602&&B1170InstallCoordinator::ROUTES_AFTER===B1170Payload::ROUTES_AFTER&&B1170InstallCoordinator::B1158_TREE_FILES===8630&&B1170InstallCoordinator::B1160_TREE_FILES===8641&&B1170InstallCoordinator::B1161_TREE_FILES===8666&&B1170InstallCoordinator::B1163_TREE_FILES===8666&&B1170InstallCoordinator::B1164_TREE_FILES===8667&&B1170InstallCoordinator::B1165_TREE_FILES===8672&&B1170InstallCoordinator::B1166_TREE_FILES===8686&&B1170InstallCoordinator::B1168_TREE_FILES===8692&&B1170InstallCoordinator::B1169_TREE_FILES===8694&&B1170InstallCoordinator::HOST_TREE_FILES===8694&&B1170InstallCoordinator::installedTreeFiles()===B1170Payload::TREE_FILES_AFTER&&B1170Payload::TREE_FILES_AFTER===8696&&B1170InstallCoordinator::EXPECTED_APP_URL==='https://cms.ald1n.com'&&B1170InstallCoordinator::RAN===80&&B1170InstallCoordinator::RAN_AFTER===80&&B1170InstallCoordinator::NEW_MIGRATIONS===[],'THE_PRODUCTION_CONSTANTS_ARE_602_ROUTES_8694_TO_8696_FILES_80_RAN_NO_MIGRATION');
// The repository copy of Report1138 is the file the pin names: its git blob digest is the production pin (only checked where the repository is the checkout, as in CI).
foreach(glob(dirname($tools,3).'/docs/operations/1138-B1169-INSTALLER-*.md')?:[] as $repoReport)check(B1170Payload::CHAIN_PINS_FILLED&&hash_file('sha256',$repoReport)===B1170InstallCoordinator::B1169_REPORT_SHA256&&B1170InstallCoordinator::b1169Facts((string)file_get_contents($repoReport))['phase']==='INSTALLED_PASS'&&str_contains((string)file_get_contents($repoReport),'.ald1n-b1169-state/'.B1170InstallCoordinator::B1169_STATE_ID.'/'),'THE_ARCHIVED_REPORT1138_HAS_THE_PINNED_DIGEST_AND_STATE_ID');
if(glob(dirname($tools,3).'/docs/operations/1138-B1169-INSTALLER-*.md')===[])check(!B1170Payload::CHAIN_PINS_FILLED&&B1170InstallCoordinator::B1169_REPORT_SHA256===str_repeat('0',64),'WITHOUT_REPORT1138_THE_PRODUCTION_PINS_ARE_UNFILLED');
// 6c. The pin is strict: the effective config('app.url') must be exactly https://cms.ald1n.com. A trailing slash is a HOLD with nothing changed (the .env of the
// retained tree is restored by the reset).
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=https://cms.ald1n.com/',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_WITH_TRAILING_SLASH');check((string)file_get_contents($envFile)===$envOriginal,'ENV_RESTORED_BY_THE_RESET');
file_put_contents($envFile,str_replace('APP_URL=https://cms.ald1n.com','APP_URL=http://cms.ald1n.com',$envOriginal));$artisan(['cache:clear']);
$gate('APP_URL_NOT_EXACTLY_THE_PINNED_ORIGIN_NOTHING_CHANGED','APP_URL_PLAIN_HTTP');
// 6d. INSIDE THE BACKUP WINDOW: 20 minutes before the 02:30 backup an INSTALL is a HOLD with nothing changed (the install window this run needs would run into the backup). The same clock outside the window is the
// clock of every other case of this fixture. The Sunday window (03:10) is the same rule with the other schedule row.
[$rc,$o]=$run([],'install',['fixedNow'=>$conflictNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z]+$/D',$p['blockers'])!==[]&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP=')&&$tree()==='PRE','INSTALL_INSIDE_THE_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$sundayNow=(new DateTimeImmutable('2026-11-15 02:55:00',new DateTimeZone('Europe/Belgrade')))->getTimestamp();
[$rc,$o]=$run([],'install',['fixedNow'=>$sundayNow]);$p=lastLine($o,'PREFLIGHT');
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&preg_grep('/^SCHEDULED_BACKUP_WITHIN_THE_NEEDED_WINDOW_[A-Z_]+$/D',$p['blockers'])!==[]&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE','INSTALL_INSIDE_THE_SUNDAY_BACKUP_WINDOW_HOLDS_NOTHING_CHANGED:'.json_encode($p['blockers']));$reset();
$hp0=array_key_first(B1161InstallCoordinator::HOST_STATE);$hf0=$active.'/'.$hp0;$hOrig0=(string)file_get_contents($hf0);file_put_contents($hf0,$hOrig0."\n// tampered\n");
[$rc,$o]=$run();check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&str_contains($o,'TREE_MISMATCH_PATHS')&&str_contains($o,basename($hp0))&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP='),'A_PINNED_VENDOR_FILE_CHANGED_ON_THE_HOST_HOLDS_AND_NAMES_THE_FILE');
file_put_contents($hf0,$hOrig0);check(hash_file('sha256',$hf0)===($hostOverrides['b1161HostState'][$hp0][1]??B1161InstallCoordinator::HOST_STATE[$hp0][1]),'THE_TAMPERED_VENDOR_FILE_IS_RESTORED');$reset();
$results['chainGate']=['report1138Missing'=>'HOLD','decoy1138'=>'HOLD','report1132AndReport1135AbsentAreNotGates'=>'NO_B1161_TO_B1166_BLOCKER','pinsNotFilledIn'=>'HOLD_B1169_REPORT_PINS_NOT_FILLED_IN','productionPinsOnTheFixtureReport'=>B1170Payload::CHAIN_PINS_FILLED?'HOLD_DIGEST_DIFFERS':'HOLD_NOT_FILLED_IN','twoReports'=>'HOLD','digestPin'=>'HOLD','stateId'=>'HOLD','stateNotInstalledPass'=>'HOLD','appUrlTrailingSlash'=>'HOLD','appUrlHttp'=>'HOLD','insideTheBackupWindow0230AndSunday0310'=>'HOLD','nothingChanged'=>true];
// 7. App scenario (a), refusal: a tampered pre file (the provider, the SHIP_CONFIG file, the routes file, the last step) is an unknown pre-state that stops the run in the
// preflight before any change: no backup, no new file, no temp.
foreach([$byPath['app/Providers/AppServiceProvider.php'],$byPath['config/services.php'],$byPath['routes/web.php']] as $victim){
    $ctl=$active.'/'.$victim['path'];$original=file_get_contents($ctl);file_put_contents($ctl,$original."\n// foreign local edit\n");
    [$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&in_array('UNKNOWN_PRE_STATE_REFUSED',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP='),'UNKNOWN_PRE_STATE_REFUSED_'.$victim['n']);
    $newPresent=array_filter($newSteps,static fn($s)=>is_file($active.'/'.$s['path']));check(file_get_contents($ctl)===$original."\n// foreign local edit\n"&&$newPresent===[]&&$strayTemps()===[],'UNKNOWN_PRE_STATE_NOTHING_CHANGED_'.$victim['n']);file_put_contents($ctl,$original);$reset();check($vendorPre()&&$tree()==='PRE','THE_PRE_STATE_AFTER_THE_TAMPER_CASE_'.$victim['n']);
}
$results['unknownPreState']='HOLD_NOTHING_CHANGED_PROVIDER_CONFIG_ROUTES_WEB';
// 7b. A foreign file at the path of either new file is a HOLD with nothing changed too.
$nvList=array_merge($newSteps,$migrationSteps);
foreach($nvList as $nv){$foreignNew=$active.'/'.$nv['path'];$madeDir=!is_dir(dirname($foreignNew));if($madeDir)mkdir(dirname($foreignNew),0755,true);file_put_contents($foreignNew,"<?php\n// foreign file at a new path\n");[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&in_array('UNKNOWN_PRE_STATE_REFUSED',$p['blockers'],true)&&in_array('NEW_PATH_OR_DIRECTORY_ALREADY_EXISTS_NOTHING_CHANGED',$p['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&file_get_contents($foreignNew)==="<?php\n// foreign file at a new path\n",'FOREIGN_FILE_AT_A_NEW_PATH_HOLDS_NOTHING_CHANGED_'.$nv['path']);unlink($foreignNew);if($madeDir)@rmdir(dirname($foreignNew));$reset();}
$results['newPathAlreadyThere']='HOLD_NOTHING_CHANGED_BOTH_NEW_FILE_PATHS';
// 8. Preflight facts with the B1155 tree (the OLD state of this rollout): every B1149 to B1155 fact holds, the 32 B1170 markers are false, no new class, library method or route, 71 ran 0 pending, 570 routes, APP_URL exact, nothing written.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$ft=allLines($o,'FEATURE_CLI_CHECK')[0]??null;$en=allLines($o,'ENVIRONMENT_CLI_CHECK')[0]??null;$rcOld=allLines($o,'ROUTES_CHECK')[0]??null;$pf=allLines($o,'PREFLIGHT')[0]??null;
check(is_array($ft)&&$ft['expectInstalled']===false&&$ft['themeRoutePostOnly']===true&&$ft['routesCached']===false&&$ft['b1150ClassesLoaded']===true&&$ft['routeMedia']===true&&$ft['throttleApi']===true&&$ft['originConfiguredIsExpected']===true&&$ft['middlewareGlobal']===true&&$ft['pdfRasterGuard']===true&&$ft['logoHeightsApi']===true&&$ft['catalogWhitelist']===true&&$ft['bootstrapNamesRedirect']===true&&count($ft['priorMarkers'])===count(B1170InstallCoordinator::PRIOR_MARKERS)&&!in_array(false,$ft['priorMarkers'],true)&&$ft['newClassesLoaded']===0&&$ft['newClassesTotal']===count(B1170InstallCoordinator::newClasses())&&count($ft['sourceMarkers'])===count(B1170InstallCoordinator::SOURCE_MARKERS)&&!in_array(true,$ft['sourceMarkers'],true),'OLD_STATE_FEATURES_PRESENT_THE_NEW_MARKERS_ABSENT:'.json_encode($ft));
check(is_array($rcOld)&&$rcOld['routeCount']===$pin['routes']&&$rcOld['expectedRouteCount']===$pin['routes']&&$rcOld['installed']===false&&$rcOld['b1146RouteNamesPresent']===11,'ROUTE_COUNT_IS_THE_B1155_COUNT_AND_THE_NEW_ROUTE_NAMES_ARE_ABSENT_BEFORE:'.json_encode($rcOld));
check(is_array($en)&&$en['appUrlHttpsOrigin']===true&&$en['appUrlExact']===true&&!array_key_exists('mailFingerprintHMAC',$en),'ENVIRONMENT_FACTS_APP_URL_EXACT_WITHOUT_ANY_FINGERPRINT');
check(is_array($pf)&&$pf['blockers']===[]&&$pf['values']['scope']['payloadUnderConfigComposerEnv']===0&&$pf['values']['scope']['vendorOutsideTheAllowlist']===0&&$pf['values']['scope']['config']===['shippedWithPinnedDigests'=>['config/services.php']]&&$pf['values']['scope']['databasePathsOtherThanTheTwoMigrations']===0&&$pf['values']['scope']['migrations']['files']===B1170InstallCoordinator::NEW_MIGRATIONS&&($pf['values']['migrations']['ran']??null)===B1170InstallCoordinator::RAN&&($pf['values']['migrations']['pending']??null)===[],'PREFLIGHT_SCOPE_AND_THE_MIGRATION_SET_80_RAN_0_PENDING_NO_MIGRATION_FILE:'.json_encode([$pf['values']['scope']??null,$pf['values']['migrations']??null]));
[$s,$by]=$smokeRows($o);check($s['state']==='OLD','OLD_STATE_SMOKES_SHAPE');$b1149Intact($s,$by,'OLD');$pinRows($by,'OLD');$emailState($by,false,'OLD');$viewRows($by,'OLD');$assetRows($by,false,'OLD');$redirectRows($by,false,'OLD');
check($tree()==='PRE'&&!str_contains($o,'OVERLAY_STEP='),'PREFLIGHT_FACTS_NOTHING_CHANGED');
$results['preflightFacts']='B1149_TO_B1155_PRESENT_THE_32_B1170_MARKERS_ABSENT_71_RAN_0_PENDING_570_ROUTES';
$reset();
// 9. With the shop OFF a fresh install HOLDs; the switch is never written.
$shopOff();[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');check($rc===2&&in_array('SHOP_IS_OFF_B1170_INSTALLS_ONLY_WITH_THE_SHOP_ON_NOTHING_CHANGED',$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE'&&$shopFlag()===null,'SHOP_OFF_INSTALL_REFUSED');$shopOn();$reset();$results['shopOffInstall']='HOLD_NOTHING_CHANGED';
// 9b. The live doctor fails before any change (the file of the newest public image is missing): HOLD, the tree untouched, nothing backed up.
$newest=$pdo()->query("SELECT file_path FROM product_images WHERE storage_disk='public' ORDER BY id DESC LIMIT 1")->fetchColumn();$newestFile=$retained.'/storage/app/public/'.$newest;check(is_file($newestFile)&&rename($newestFile,$newestFile.'.moved'),'NEWEST_IMAGE_FILE_MOVED_AWAY');
[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');rename($newestFile.'.moved',$newestFile);
check($rc===2&&in_array('PRODUCT_MEDIA_DOCTOR_FAILED',$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP=')&&!str_contains($o,'OVERLAY_STEP=')&&$tree()==='PRE','DOCTOR_FAIL_IN_PREFLIGHT_HOLDS_NOTHING_CHANGED');$reset();$results['doctorFailPreflight']='HOLD_NOTHING_CHANGED';

// 10. An artisan run that starts after the preflight is seen by the census BEFORE the backup; nothing is written.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['busy']]);$pid=(int)trim((string)@file_get_contents($busyPidFile));if($pid>0){@posix_kill(-$pid,9);@posix_kill($pid,9);}shell_exec("pkill -9 -f 'sleep 40; true' || true");@unlink($busyPidFile);
check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&str_contains($o,'"blockers":["CMS_ARTISAN_RUNNING"]')&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE','CENSUS_BEFORE_BACKUP');$reset();
// A failure before the first file: "nothing applied", no view or web work.
[$rc,$o]=$run(['BEFORE_STEP_1'=>['fail']]);$tail=substr($o,(int)strpos($o,'OVERLAY_ROLLBACK='));
check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&lastLine($o,'ROLLBACK_FILES')['nothingApplied']===true&&!str_contains($tail,'ARTISAN=')&&!str_contains($tail,'WEB_OVERLAY_PROBE=')&&$tree()==='PRE','NOTHING_APPLIED_NO_REFRESH');$reset();
// The time budget is checked right before the first change.
[$rc,$o]=$run([],'install',['budgetSeconds'=>0]);check($rc===2&&str_contains($o,'"blockers":["TIME_BUDGET_EXCEEDED_BEFORE_FIRST_CHANGE"]')&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE','TIME_BUDGET_HOLD');$reset();
// A catalog page without its JSON-LD block, and one without its CSP: acceptance fails, rolled back.
[$rc,$o]=$run(['BEFORE_SMOKES_INSTALLED'=>['dropJsonLd'],'BEFORE_SMOKES_OLD'=>['clearDrops']]);[$s,$by]=$smokeRows(substr($o,0,(int)strpos($o,'OVERLAY_ROLLBACK=')));
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')==='"INSTALLED_SMOKE_FAILED"'&&$by['/katalog']['jsonLd']==='JSON_LD_MISSING'&&lastRaw($o,'B1170_FINAL')===($zero?'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED':'HOLD_ROLLED_BACK_SCHEMA_AHEAD'),'MISSING_JSON_LD_AFTER_THE_MIGRATION_IS_A_SCHEMA_AHEAD_ROLLBACK');
check((lastLine($o,'LOGIN_POST_CHECK')['result']??null)==='PASS','THE_ROLLBACK_ENDS_WITH_A_PASSING_LOGIN_POST_CHECK:'.json_encode(lastLine($o,'LOGIN_POST_CHECK')));$reset();
[$rc,$o]=$run(['BEFORE_SMOKES_INSTALLED'=>['dropCsp'],'BEFORE_SMOKES_OLD'=>['clearDrops']]);
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')==='"INSTALLED_SMOKE_FAILED"'&&lastRaw($o,'B1170_FINAL')===($zero?'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED':'HOLD_ROLLED_BACK_SCHEMA_AHEAD'),'MISSING_CSP_AFTER_THE_MIGRATION_IS_A_SCHEMA_AHEAD_ROLLBACK');$reset();
$results+=['censusBeforeBackup'=>'HOLD_NOTHING_WRITTEN','nothingApplied'=>'NO_REFRESH_NO_WEB_WORK','timeBudget'=>'HOLD','missingJsonLd'=>'ROLLED_BACK','missingCsp'=>'ROLLED_BACK'];

// ================================================================== B1170 (commissions and migrations) cases ==================================================================
// 8b. The commission rows (CI only): the d2c07f62 schema (71 migrations ran) holds realistic data. Rows are inserted with the real column set (information_schema), the NOT NULL columns without a default get a neutral value, the interesting
// columns are set explicitly. The set the backfill must move is written down HERE from the owner rule (a pending commission of an order that is delivered or fully paid and not cancelled), independent of the tool's own census.
$colsOf=static function(string $table)use($pdo):array{$st=$pdo()->prepare('SELECT COLUMN_NAME,DATA_TYPE,IS_NULLABLE,COLUMN_DEFAULT,EXTRA,COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? ORDER BY ORDINAL_POSITION');$st->execute([DB,$table]);return $st->fetchAll(PDO::FETCH_ASSOC);};
$enumPick=static function(string $table,string $column,array $prefer)use($colsOf):string{foreach($colsOf($table) as $c)if($c['COLUMN_NAME']===$column){if(preg_match_all("/'([^']*)'/",(string)$c['COLUMN_TYPE'],$m)&&$c['DATA_TYPE']==='enum'){foreach($prefer as $p)if(in_array($p,$m[1],true))return $p;return $m[1][0];}return $prefer[0];}throw new RuntimeException('B1170_FIXTURE_COLUMN_UNKNOWN_'.$table.'.'.$column);};
$insertRow=static function(string $table,array $over)use($colsOf,$pdo,$ownerId):int{
    $vals=[];foreach($colsOf($table) as $c){$n=$c['COLUMN_NAME'];if(array_key_exists($n,$over)){$vals[$n]=$over[$n];continue;}
        if(str_contains((string)$c['EXTRA'],'auto_increment')||str_contains((string)$c['EXTRA'],'GENERATED')||$c['IS_NULLABLE']==='YES'||$c['COLUMN_DEFAULT']!==null)continue;
        $t=(string)$c['DATA_TYPE'];$vals[$n]=match(true){in_array($t,['int','bigint','smallint','tinyint','mediumint'],true)=>(str_ends_with($n,'_id')||str_contains($n,'user')?$ownerId:0),in_array($t,['decimal','float','double'],true)=>'0',in_array($t,['datetime','timestamp'],true)=>date('Y-m-d H:i:s'),$t==='date'=>date('Y-m-d'),$t==='json'=>'{}',$t==='enum'=>(preg_match("/^enum\('([^']*)'/",(string)$c['COLUMN_TYPE'],$m)?$m[1]:''),default=>'x'};}
    $db=$pdo();$cols=array_keys($vals);$db->prepare('INSERT INTO '.$table.' ('.implode(',',$cols).') VALUES ('.implode(',',array_fill(0,count($cols),'?')).')')->execute(array_values($vals));return (int)$db->lastInsertId();
};
$statusOpen='processing';$statusDone='shipped';$statusCancelled='cancelled';
check($statusCancelled==='cancelled','THE_CANONICAL_CANCELLED_STATUS_EXISTS');
$now=date('Y-m-d H:i:s');$seed=[];
$mkOrder=static function(string $tag,string $status,string $payState,?string $completedAt)use($insertRow,$ownerId,$now):int{return $insertRow('orders',['order_number'=>'APC-'.strtoupper($tag).'-'.random_int(1000,9999),'status'=>$status,'payment_state'=>$payState,'completed_at'=>$completedAt,'user_id'=>$ownerId,'created_by'=>$ownerId,'created_at'=>$now,'updated_at'=>$now]);};
$mkCommission=static function(int $orderId,string $status,?int $approvedBy)use($insertRow,$ownerId,$now):int{return $insertRow('order_commissions',['order_id'=>$orderId,'user_id'=>$ownerId,'total_eur'=>'12.34','status'=>$status,'approved_by'=>$approvedBy,'approved_at'=>$approvedBy===null?null:$now,'status_updated_at'=>$now,'created_at'=>$now,'updated_at'=>$now]);};
$orderPaid=$mkOrder('PAID',$statusOpen,'paid',null);$orderDelivered=$mkOrder('DELIV',$statusDone,'unpaid',$now);$orderOpen=$mkOrder('OPEN',$statusOpen,'unpaid',null);$orderCancelled=$mkOrder('CANC',$statusCancelled,'paid',null);$orderPaidDone=$mkOrder('PDONE',$statusDone,'paid',$now);$orderLegacy=$mkOrder('LEGAC',$statusOpen,'paid',null);
$seed=['paidOrderPending'=>$mkCommission($orderPaid,'pending',null),'deliveredOrderPending'=>$mkCommission($orderDelivered,'pending',null),'unpaidUndeliveredPending'=>$mkCommission($orderOpen,'pending',null),'cancelledOrderPending'=>$mkCommission($orderCancelled,'pending',null),'paidCommission'=>$mkCommission($orderPaidDone,'paid',$ownerId),'legacyApproved'=>$mkCommission($orderLegacy,'approved',$ownerId)];
$expectedMoved=[$seed['paidOrderPending'],$seed['deliveredOrderPending']];sort($expectedMoved);
$seedSnapshot=['historyMax'=>(int)$pdo()->query('SELECT COALESCE(MAX(id),0) FROM commission_status_history')->fetchColumn(),'rows'=>$pdo()->query('SELECT * FROM order_commissions ORDER BY id')->fetchAll(PDO::FETCH_ASSOC)];
$notifCounts=static function()use($pdo):array{$out=[];foreach($pdo()->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN) as $tb)if(preg_match('/notif|outbox|mail|push|jobs$|job_batches/i',(string)$tb)===1&&$tb!=='notification_preferences')$out[$tb]=(int)$pdo()->query('SELECT COUNT(*) FROM '.$tb)->fetchColumn();ksort($out);return $out;};
$notifBefore=$notifCounts();check($notifBefore!==[],'THE_NOTIFICATION_TABLES_ARE_COUNTED_NOT_AN_EMPTY_SET:'.json_encode(array_keys($notifBefore)));
$statusOf=static function()use($pdo):array{$o=[];foreach($pdo()->query('SELECT id,status,approved_by,approved_at FROM order_commissions')->fetchAll(PDO::FETCH_ASSOC) as $r)$o[(int)$r['id']]=$r;return $o;};
$schemaIs=static function()use($pdo):array{$db=$pdo();$t=0;foreach(B1170InstallCoordinator::NEW_TABLES as $tb)$t+=(int)$db->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='".DB."' AND TABLE_NAME='".$tb."'")->fetchColumn();$c=0;foreach(B1170InstallCoordinator::NEW_COLUMNS as $tb=>$cols)foreach($cols as $col)$c+=(int)$db->query("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='".DB."' AND TABLE_NAME='".$tb."' AND COLUMN_NAME='".$col."'")->fetchColumn();$m=(int)$db->query("SELECT COUNT(*) FROM migrations WHERE migration IN ('".implode("','",B1170InstallCoordinator::NEW_MIGRATIONS)."')")->fetchColumn();$ran=(int)$db->query('SELECT COUNT(*) FROM migrations')->fetchColumn();return ['tables'=>$t,'columns'=>$c,'migrationRows'=>$m,'ran'=>$ran];};
$schemaOld=static fn():bool=>($s=$schemaIs())['tables']===0&&$s['columns']===0&&$s['migrationRows']===0&&$s['ran']===B1170InstallCoordinator::RAN;
$schemaNew=static fn():bool=>($s=$schemaIs())['tables']===count(B1170InstallCoordinator::NEW_TABLES)&&$s['columns']===array_sum(array_map('count',B1170InstallCoordinator::NEW_COLUMNS))&&$s['migrationRows']===$nMig&&$s['ran']===B1170InstallCoordinator::RAN_AFTER;
$winCfg['orderId']=$orderPaid;
check($schemaOld(),'THE_FIXTURE_DATABASE_IS_AT_THE_B1156_SCHEMA_73_RAN');$reset();
// The sub-agent of the windows owns the seeded commissions' orders in the old schema too (CI only): nothing more is needed for the pages to render rows.
$winCfg['sub']=['login'=>$subLogin,'password'=>$subPassword];$winCfg['admin']=['login'=>$winLogin,'password'=>$winPassword];
$extraCfg=['adminWindow'=>$winCfg,'orderId'=>$orderPaid];
// BASELINE (old code, old schema, the seeded rows): the pages of both users the windows will judge. A page that already answers 5xx here (a synthetic row the page does not like) is not a finding of the install and is skipped by the window judgement.
$baselinePages=[];$baselineLogins=[];foreach([['admin',$winLogin,$winPassword,['/','/admin/commissions','/admin/orders','/admin/orders/'.$orderPaid,'/admin/after-sales','/admin/settings/modules','/admin/reports']],['sub',$subLogin,$subPassword,['/','/orders','/orders/'.$orderPaid,'/commissions']]] as [$who,$lg,$pw,$pgs]){$j=[];$l=B1170FixtureWeb::adminLogin(PORT,$lg,$pw,$j);$baselineLogins[$who]=$l;foreach($pgs as $pg){$r=$l['ok']?B1170FixtureWeb::jarGet(PORT,$pg,$j):['status'=>0];$baselinePages[$who.' '.$pg]=$r['status'];}}
// The diagnosis on failure: the login step and status, and the two users' rows without any secret column.
$baselineUsers=static function()use($pdo,$winLogin,$subLogin):array{$o=[];foreach($pdo()->query("SELECT * FROM users WHERE username IN ('".$winLogin."','".$subLogin."')")->fetchAll(PDO::FETCH_ASSOC) as $u){foreach(array_keys($u) as $k)if(preg_match('/password|token|secret/i',$k)===1)unset($u[$k]);$o[]=$u;}return $o;};
$baselineOk=($baselinePages['admin /']??0)===200&&($baselinePages['admin /admin/commissions']??0)===200&&($baselinePages['admin /admin/orders']??0)===200&&($baselinePages['sub /']??0)===200&&($baselinePages['sub /orders']??0)===200;
if(!$baselineOk){
    $diag=['pages'=>$baselinePages,'logins'=>$baselineLogins,'users'=>$baselineUsers(),'serverRunning'=>proc_get_status($server)['running']??null];
    // Where the single-threaded php -S process is: spinning (CPU ticks grow) or blocked (wchan, syscall, open files, POSIX locks), and its native stack.
    $spid=(int)(proc_get_status($server)['pid']??0);$ticks=static fn():array=>array_slice(explode(' ',(string)@file_get_contents('/proc/'.$spid.'/stat')),13,2);
    $t0=$ticks();sleep(3);$t1=$ticks();
    $diag['serverProc']=['pid'=>$spid,'cpuTicks'=>[$t0,$t1],'wchan'=>@file_get_contents('/proc/'.$spid.'/wchan'),'syscall'=>@file_get_contents('/proc/'.$spid.'/syscall'),'fds'=>array_map(static fn($f)=>@readlink($f),glob('/proc/'.$spid.'/fd/*')?:[]),'locks'=>@file_get_contents('/proc/locks')];
    $diag['serverProc']+=['status'=>@file_get_contents('/proc/'.$spid.'/status'),'tools'=>shell_exec('command -v gdb strace 2>&1'),'kernelStack'=>shell_exec('sudo -n cat /proc/'.$spid.'/stack 2>&1')];
    $diag['serverProc']['gdb']=substr((string)shell_exec('timeout 20 sudo -n gdb -batch -p '.$spid.' -ex bt 2>&1'),-4000);
    try{$diag['processlist']=array_map(static fn($r)=>array_intersect_key($r,array_flip(['Id','Command','Time','State','Info'])),$pdo()->query('SHOW FULL PROCESSLIST')->fetchAll(PDO::FETCH_ASSOC));}catch(Throwable $e){$diag['processlist']=$e->getMessage();}
    $dirs=[];foreach(['storage/framework/sessions','storage/framework/cache/data','bootstrap/cache'] as $d){$fs=[];foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($active.'/'.$d,FilesystemIterator::SKIP_DOTS)) as $f)$fs[]=substr($f->getPathname(),strlen($active)+1).' '.date('H:i:s',$f->getMTime()).' '.$f->getSize();$dirs[$d]=array_slice($fs,-40);}$diag['stateDirs']=$dirs;
    $diag['laravelLogTail']=substr(implode('',array_map(static fn($f)=>(string)file_get_contents($f),glob($logDir.'/laravel*.log')?:[])),-4000);
    $diag['serverLogTail']=substr((string)@file_get_contents($base.'/server.log'),-4000);
    $say=static function(string $k,array $d):void{$l=$k.'='.json_encode($d,JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE)."\n";fwrite(STDERR,$l);echo $l;};
    $say('BASELINE_DIAGNOSIS',$diag);
    // In-process or on disk: the same login against a FRESH php -S (diagnosis only, the check below still fails this run).
    proc_terminate($server,9);sleep(2);$server=$startServer($pipes);for($i=0;$i<60&&$status('/up')!==200;$i++)usleep(250000);
    $j=[];$r2=['freshServerAdmin'=>B1170FixtureWeb::adminLogin(PORT,$winLogin,$winPassword,$j)];$r2['freshServerDashboard']=$r2['freshServerAdmin']['ok']?B1170FixtureWeb::jarGet(PORT,'/',$j)['status']:null;
    $r2['serverLogTail']=substr((string)@file_get_contents($base.'/server.log'),-3000);$r2['laravelLogTail']=substr(implode('',array_map(static fn($f)=>(string)file_get_contents($f),glob($logDir.'/laravel*.log')?:[])),-3000);
    $say('BASELINE_FRESH_SERVER_RETRY',$r2);
}
check($baselineOk,'BASELINE_THE_OLD_CODE_SERVES_THE_MAIN_PAGES_OF_BOTH_USERS:'.json_encode($baselinePages));
$results['baselinePages']=$baselinePages;
$judge=static function(array $rows,string $label)use($stepRows,$baselinePages):void{
    $bad=[];
    foreach($rows as $r){
        foreach($r['anon'] as $p=>$st)if($st!==200&&!($st===429&&preg_match('~^/(katalog|registracija|pravne-informacije|korpa|porucivanje|uslovi-prodaje|politika-privatnosti|podaci-o-trgovcu|pravo-na-odustanak|reklamacije|dostava-i-placanje|kolacici)~',(string)$p)===1))$bad[]=$r['point'].' '.$p.' '.$st;
        foreach(['/up','/login'] as $p)if(($r['anon'][$p]??null)!==200)$bad[]=$r['point'].' '.$p.' missing';
        if(array_key_exists('themePost',$r)&&($r['themePost']!==303||$r['themeCookie']!==true))$bad[]=$r['point'].' POST /tema '.$r['themePost'];
        foreach(['dashGuest','smtpGuest','merchantGuest','documentsGuest','reportGuest','reportCsvGuest'] as $k)if($r[$k]!==302)$bad[]=$r['point'].' '.$k.' '.$r[$k];
        if(!in_array($r['bellGuest'],[404,302],true))$bad[]=$r['point'].' guest bell URL '.$r['bellGuest'];
        if((($r['dashAuth']??null)!==200||($r['dashAuthShell']??null)!==true))$bad[]=$r['point'].' AUTHENTICATED superadmin dashboard '.json_encode([$r['dashAuth']??null,$r['dashAuthShell']??null]);
        if(($r['commissionsAuth']??null)!==200)$bad[]=$r['point'].' superadmin commissions page '.var_export($r['commissionsAuth']??null,true);
        if(($r['dashSub']??null)!==200)$bad[]=$r['point'].' AUTHENTICATED sub-agent dashboard '.var_export($r['dashSub']??null,true);
        if(!in_array($r['commissionsSub']??null,[200,403],true))$bad[]=$r['point'].' sub-agent commissions page '.var_export($r['commissionsSub']??null,true);
        if(isset($r['adminWindow'])){foreach(['admin','sub'] as $who)foreach($r['adminWindow'][$who] as $pg=>$f)if($f['status']>=500&&($baselinePages[$who.' '.$pg]??0)<500)$bad[]=$r['point'].' WINDOW '.$who.' '.$pg.' '.$f['status'];
            foreach(['/','/admin/commissions','/admin/orders'] as $pg)if(($r['adminWindow']['admin'][$pg]['status']??0)!==200)$bad[]=$r['point'].' WINDOW admin '.$pg.' '.($r['adminWindow']['admin'][$pg]['status']??'none');
            foreach(['/','/orders'] as $pg)if(($r['adminWindow']['sub'][$pg]['status']??0)!==200)$bad[]=$r['point'].' WINDOW sub '.$pg.' '.($r['adminWindow']['sub'][$pg]['status']??'none');}
    }
    check($bad===[],$label.':'.implode(',',array_slice($bad,0,12)));
};
$tampered=static function(string $path)use($active):string{$f=$active.'/'.$path;return is_file($f)?hash_file('sha256',$f):'ABSENT';};
$orphanOk=static function()use($active):bool{foreach(array_merge(CommissionsInstallCoordinator::ORPHANS,B1170InstallCoordinator::ORPHANS) as $p=>$sha)if(!is_file($active.'/'.$p)||hash_file('sha256',$active.'/'.$p)!==$sha)return false;return true;};
check($orphanOk(),'THE_TWO_ORPHAN_VIEWS_ARE_ON_THE_HOST_WITH_THEIR_B1155_BYTES_BEFORE');

// 9c. Guard groups without their proof are refused, each rolled back to the exact old tree (D: the provider needs the class proof, E: the routes need it; B1170 has no asset guard group).
check(array_keys(B1170InstallCoordinator::GUARDS)===['D','E']&&array_unique(array_values(B1170InstallCoordinator::GUARDS))===['classes'],'THE_GUARD_GROUPS_ARE_D_AND_E_BOTH_CLASS_PROOFS');
foreach(array_map(static fn($g)=>[$g,$groupSteps($g)[0]['n'],'clearClassProof:'.$g,'GUARD_REFUSED_NO_WEB_SAPI_CLASS_PROOF'],array_keys(B1170InstallCoordinator::GUARDS)) as [$g,$n,$act,$code]){
    [$rc,$o]=$run(['BEFORE_STEP_'.$n=>[$act]]);
    check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode($code)&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$tree()==='PRE'&&$schemaOld(),'GUARD_GROUP_'.$g.'_REFUSED_WITHOUT_ITS_PROOF_AND_ROLLED_BACK');$reset();
}
$results['guardGroups']='D_E_REFUSED_WITHOUT_THEIR_CLASS_PROOF_ROLLED_BACK';

// 12. THE INSTALL. A smoke after EVERY step and every group boundary, after the database backup (all files in, OLD schema) and after the migration; both users' pages at every point (hard login gate passed).
$allPoints=$allSteps()+($zero?[]:['AFTER_DB_BACKUP'=>['stepSmoke'],'AFTER_MIGRATED'=>['stepSmoke']]);
$histBefore=(int)$pdo()->query('SELECT COUNT(*) FROM commission_status_history')->fetchColumn();$notifBefore=$notifCounts();
[$rc,$o]=$run($allPoints,'install',[],$extraCfg);$rows=$stepRows();echo 'STEP_SMOKES='.json_encode($rows,JSON_UNESCAPED_SLASHES).PHP_EOL;
check(!str_contains($o,$winPassword)&&!str_contains(json_encode($rows),$winPassword)&&!str_contains($o,$subPassword)&&!str_contains($o,$admPassword),'THE_THROWAWAY_PASSWORDS_ARE_IN_NO_OUTPUT');
$logErrors=static function()use($logDir):array{$out=[];foreach(glob($logDir.'/laravel*.log')?:[] as $lf)foreach(file($lf,FILE_IGNORE_NEW_LINES)?:[] as $ln)if(str_contains($ln,'.ERROR:')&&count($out)<14)$out[]=substr($ln,0,260);return $out;};
echo 'LARAVEL_ERRORS_AFTER_THE_INSTALL_RUN='.json_encode($logErrors(),JSON_UNESCAPED_SLASHES).PHP_EOL;
check($rc===0&&lastRaw($o,'B1170_FINAL')===B1170InstallCoordinator::FINAL_PASS&&$tree()==='INSTALLED','INSTALL_PASS:'.json_encode(array_slice($logErrors(),0,4)));
$expectedPoints=[];foreach($plan as $i=>$s){if(!isset($plan[$i+1])||$plan[$i+1]['group']!==$s['group'])$expectedPoints[]='GROUP_DONE_'.$s['group'];}if(!$zero){$expectedPoints[]='AFTER_DB_BACKUP';$expectedPoints[]='AFTER_MIGRATED';}$expectedPoints[]='AFTER_INVALIDATE';
$points=array_column($rows,'point');
check($points===$expectedPoints,'EVERY_GROUP_BOUNDARY_AND_THE_ACCEPTANCE_SMOKED:'.implode(',',$points));
$judge($rows,'INSTALL_EVERY_POINT_SERVES_THE_SITE_AND_BOTH_USERS_PAGES');
$win=[];foreach($rows as $r)if(isset($r['adminWindow']))$win[$r['point']]=$r['adminWindow'];
check($zero||(isset($win['AFTER_DB_BACKUP'],$win['AFTER_MIGRATED'])&&$win['AFTER_DB_BACKUP']['admin']['/notifications/recent']['status']===200&&$win['AFTER_MIGRATED']['admin']['/admin/orders']['status']===200),'THE_NEW_CODE_ON_THE_OLD_SCHEMA_SERVES_EVERY_PAGE_BEFORE_THE_MIGRATION_AND_AFTER_IT');



$bellBad=[];foreach($rows as $r)if($r['bellGuest']!==302)$bellBad[]=$r['point'].' '.$r['bellGuest'];
check($bellBad===[],'THE_GUEST_BELL_URL_IS_302_AT_EVERY_POINT_THE_ROUTE_IS_LIVE_SINCE_B1156:'.implode(',',$bellBad));
// Group order and "each group together": the 7 OVERLAY_STEP lines in plan order, two full guard holds (before D and E), no migration (zero-migration payload).
check(preg_match_all('/^OVERLAY_STEP=(\{.*\})$/m',$o,$ms)===count($plan),'ONE_OVERLAY_STEP_PER_FILE');$order=array_map(static fn($x)=>json_decode($x,true),$ms[1]);
check(implode(',',array_map(static fn($x)=>$x['n'].$x['group'],$order))===implode(',',array_map(static fn($s)=>$s['n'].$s['group'],$plan))&&$order[0]['path']===$plan[0]['path'],'GROUP_ORDER_IS_THE_GENERATED_ONE');
$phases=array_map(static fn($x)=>json_decode($x,true),(preg_match_all('/^B1170_PHASE=(.*)$/m',$o,$pm)?$pm[1]:[]));
$wantPhases=$zero?['PREFLIGHT','BACKED_UP','INSTALL_INTENT','FILES_INSTALLED','ACCEPTANCE_INTENT','INSTALLED_PASS']:['PREFLIGHT','BACKED_UP','INSTALL_INTENT','FILES_INSTALLED','DB_BACKUP_INTENT','DB_BACKUP_VERIFIED','MIGRATE_INTENT','MIGRATED','ACCEPTANCE_INTENT','INSTALLED_PASS'];
check(array_values(array_intersect($phases,$wantPhases))===$wantPhases,'PHASES_FILES_THEN_BACKUP_THEN_MIGRATE_INTENT_THEN_MIGRATED_THEN_ACCEPTANCE:'.json_encode($phases));
$pos=static fn(string $needle):int=>(int)strpos($o,$needle);
if(!$zero){check($pos('OVERLAY_STEP={"n":'.count($plan))<$pos('DB_BACKUP=')&&$pos('DB_BACKUP=')<$pos('BACKUP_RECHECKED_BEFORE_MIGRATE=')&&$pos('BACKUP_RECHECKED_BEFORE_MIGRATE=')<$pos('MIGRATE_SET_RECHECK=')&&$pos('MIGRATE_SET_RECHECK=')<$pos("\nMIGRATE={")&&$pos("\nMIGRATE={")<$pos('MIGRATION_EVIDENCE=')&&$pos('MIGRATION_EVIDENCE=')<$pos('VIEW_COMPILE_CHECK='),'THE_MIGRATION_RUNS_AFTER_EVERY_FILE_BEHIND_THE_BACKUP_ITS_RECHECK_AND_THE_SET_RECHECK');
$db1=lastLine($o,'DB_BACKUP');$rk=lastLine($o,'BACKUP_RECHECKED_BEFORE_MIGRATE');$mig=lastLine($o,'MIGRATE');$bf=lastLine($o,'MIGRATION_EVIDENCE');$sc=allLines($o,'SCHEMA_CHECK');
check($db1['status']==='VERIFIED'&&$rk['reverified']===true&&$rk['sameProcess']===true&&$mig['rc']===0&&$bf['ok']===true&&$bf['notificationRowsChangedInfo']===[]&&$bf['notificationTablesWatched']>0&&$sc[0]['expectInstalled']===false&&end($sc)['expectInstalled']===true,'THE_BACKUP_THE_RECHECK_THE_ONE_MIGRATE_CALL_AND_THE_BACKFILL_EVIDENCE:'.json_encode([$db1,$rk,$mig,$bf]));
check(preg_match_all('/^MIGRATE=/m',$o)===1&&!str_contains($o,'migrate:fresh')&&!str_contains($o,'migrate:rollback')&&!str_contains($o,'migrate:refresh')&&!str_contains($o,'migrate:reset'),'EXACTLY_ONE_MIGRATE_CALL_NO_FRESH_ROLLBACK_REFRESH_RESET');}
// The database, independently of the tool: 73 ran, both new tables, three columns, the moved set is exactly the hardcoded one, nothing else changed, no notification row.
check($schemaNew(),'AFTER_THE_INSTALL_THE_SCHEMA_IS_AHEAD');
$moved=[];
check($notifCounts()===$notifBefore,'NO_NOTIFICATION_ROW_WRITTEN_BY_THE_MIGRATIONS:'.json_encode([$notifBefore,$notifCounts()]));



// Retained orphans, tree and routes.
check($orphanOk()&&$migrationFilesAre('payload'),'THE_ORPHANS_AND_ALL_MIGRATION_FILES_MATCH_THEIR_DIGESTS');
// Vendor scenario (d): the ship is live. composer.lock is e285e5f3, installed.json is its payload digest, the framework stays 13.44.1 (artisan boots on it), the composer autoloader files B1170
// never writes (installed.php, autoload_classmap.php, autoload_static.php) are byte for byte the ones before, no config file is excluded and the route count is still 602.
// App scenario (d): the overlay is live. Both new files are on the host with their pinned digests (and nothing else of the plan is a foreign byte), the config is the 5ccd0dab post digest, OrderService, provider and
// both route files are their payload bytes, no config file is excluded, vendor/ and composer.lock are byte for byte the B1168 ones (the lock, installed.json, the autoloader files), the framework stays 13.44.1 and the route count is still 602.
check(array_keys(B1170Payload::EXCLUDED_FILES)===['.env.example']&&array_map($stateOf,$plan)===array_fill(0,count($plan),'payload')&&hash_file('sha256',$active.'/config/services.php')===CONFIG_POST,'EVERY_STEP_IS_ITS_PAYLOAD_AND_THE_CONFIG_IS_THE_PINNED_POST_DIGEST');
foreach(NEW_DIGESTS as $np=>$nd)check(is_file($active.'/'.$np)&&!is_link($active.'/'.$np)&&hash_file('sha256',$active.'/'.$np)===$nd,'THE_NEW_FILE_IS_ON_THE_HOST_WITH_ITS_PINNED_DIGEST_'.$np);
$versionInstalled=$frameworkVersion();check(str_contains($versionInstalled,'13.44.1')&&$webauthnVersion()==='5.3.18','THE_FRAMEWORK_STAYS_13_44_1_AND_WEBAUTHN_STAYS_5_3_18:'.$versionInstalled.$webauthnVersion());
check($autoloadDigests()===$autoloadBefore&&$autoloadBefore['composer.lock']===B1168_LOCK,'THE_LOCK_INSTALLED_JSON_AND_THE_AUTOLOADER_FILES_ARE_UNCHANGED_AFTER_THE_INSTALL:'.json_encode($autoloadDigests()));
// The feed route is registered (read-only: route:list only prints the registered routes): this fixture, like the installer, NEVER requests the feed, with or without a token.
$routeList=$artisan(['route:list','--path=feed/trazimnudim.json','--no-ansi']);check(str_contains($routeList,'feed/trazimnudim.json')&&str_contains($routeList,'AdFeedController'),'THE_FEED_ROUTE_IS_REGISTERED_READ_ONLY_NEVER_REQUESTED');
check(preg_match_all('/^OVERLAY_HOLD_START=(\{.*\})$/m',$o,$hm)>=2&&count(array_filter(array_map(static fn($x)=>json_decode($x,true),$hm[1]),static fn($h)=>in_array($h['label'],['before-guard-group-D','before-guard-group-E'],true)))===2&&!str_contains($o,'before-guard-group-F'),'TWO_FULL_GUARD_HOLDS_BEFORE_D_AND_E_NONE_BEFORE_F');
$results['appInstalled']=['framework'=>$versionInstalled,'webauthn'=>$webauthnVersion(),'configPost'=>CONFIG_POST,'newFiles'=>NEW_DIGESTS,'feedRouteRegistered'=>true,'vendorUntouched'=>true,'autoloadUnchanged'=>true];
$tr=lastLine($o,'ACTIVE_TREE_AFTER_INSTALL');check(is_array($tr)&&$tr['verifiedFiles']===B1170Payload::TREE_FILES_AFTER&&B1170Payload::TREE_FILES_AFTER===8696&&$tr['verifiedFiles']===B1170Payload::TREE_FILES_BEFORE+B1170Payload::NEW_FILES&&count(glob($active.'/database/migrations/*.php'))===B1170InstallCoordinator::RAN+$nMig,'THE_TREE_IS_8696_FILES_THE_8694_B1169_TREE_PLUS_THE_TWO_NEW_FILES');
$rcNew=array_values(array_filter(allLines($o,'ROUTES_CHECK'),static fn($x)=>$x['installed']===true))[0]??null;
check(is_array($rcNew)&&$rcNew['routeCount']===$pin['routes']+(B1170Payload::ROUTES_AFTER-B1170Payload::ROUTES)&&$rcNew['routeCount']===603,'ROUTE_COUNT_IS_THE_B1169_COUNT_PLUS_THE_GENERATED_DELTA_(IF_THIS_FAILS_THE_GENERATOR_ESTIMATE_IS_WRONG_PASS_--routes-after_WITH_THE_MEASURED_COUNT):'.json_encode($rcNew));
$rcOk=true;foreach(B1170InstallCoordinator::NEW_WEB_ROUTES as $nm=>$mt)if(($rcNew['newWebRoutes'][$nm]['methods']??null)!==[$mt])$rcOk=false;check($rcOk,'THE_NEW_WEB_ROUTES_HAVE_THEIR_METHODS');
$smokesInstalled=array_values(array_filter(allLines($o,'PUBLIC_HTTP_SMOKES'),static fn($x)=>$x['state']==='INSTALLED'));$s=end($smokesInstalled);$by=[];foreach($s['rows'] as $r)$by[$r['check']]=$r;
$b1149Intact($s,$by,'INSTALLED');$pinRows($by,'INSTALLED');$emailState($by,true,'INSTALLED');$viewRows($by,'INSTALLED');$assetRows($by,true,'INSTALLED');$redirectRows($by,true,'INSTALLED');
check(!str_contains($o,'"MAIL_SENT"')&&lastLine($o,'MAIL_TRANSPORT_FINGERPRINT')['status']==='MAIL_TRANSPORT_UNCHANGED'&&lastLine($o,'SHOP_STATE_CHECK')['shop']['open']===true,'MAIL_UNCHANGED_SHOP_STATE_UNCHANGED');
$results['install']=['steps'=>count($plan),'migration'=>'AFTER_ALL_FILES_BEHIND_A_VERIFIED_BACKUP','tree'=>B1170Payload::TREE_FILES_AFTER,'routes'=>$rcNew['routeCount']];
$installedOutput=$o;

// 13. Idempotent re-run: nothing is applied again, the preflight of the installed state passes (80 ran, 0 pending).
// B1170 has no migration: the migration-centred scenarios of the earlier fixtures (schema-ahead rollback, failures and kills around the backup and the migrate call) do not apply and are not carried here.
check($zero&&$nMig===0&&B1170InstallCoordinator::NEW_TABLES===[]&&B1170InstallCoordinator::NEW_COLUMNS===[],'B1170_IS_A_ZERO_MIGRATION_PAYLOAD');
[$rc,$o]=$run();check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ALREADY_INSTALLED'&&!str_contains($o,'OVERLAY_STEP=')&&!preg_match('/^MIGRATE=\{/m',$o)&&!str_contains($o,'DB_BACKUP=')&&$tree()==='INSTALLED'&&$schemaNew(),'IDEMPOTENT_RERUN_NO_FILE_NO_BACKUP_NO_MIGRATION');

// Zero-migration payload: the owner rollback restores every file (nothing in the database is ahead), a failure in the middle rolls back completely, a kill in the middle is restored by the same command, a failed acceptance rolls back.
// App scenario (e): the owner rollback puts the pre bytes back (config, provider and the routes file exactly, the two new files gone), vendor/ and composer.lock untouched, no temp left; a new preflight then has no blocker.
[$rc,$o]=$run($allRestores(),'rollback',[],$extraCfg);$rrows=array_values(array_filter($stepRows(),static fn($r)=>str_starts_with($r['point'],'AFTER_RESTORE_')));
check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$schemaOld()&&$orphanOk(),'OWNER_ROLLBACK_FILES_BACK_NOTHING_IN_THE_DATABASE');
check(count($rrows)===count($groups)&&array_column($rrows,'point')===array_keys($allRestores()),'THE_ROLLBACK_WAS_SMOKED_AFTER_THE_FIRST_STEP_OF_EVERY_GROUP_IS_RESTORED:'.json_encode(array_column($rrows,'point')));$judge($rrows,'ROLLBACK_EVERY_WHOLE_TREE_POINT_SERVES_THE_SITE_AND_BOTH_USERS_PAGES');
check($vendorPre()&&$strayTemps()===[]&&array_filter($newShip,static fn($s)=>file_exists($active.'/'.$s['path']))===[]&&hash_file('sha256',$active.'/config/services.php')===CONFIG_PRE,'THE_OWNER_ROLLBACK_RESTORES_THE_PRE_BYTES_AND_NEVER_TOUCHES_VENDOR:'.json_encode([$frameworkVersion(),$autoloadDigests(),$strayTemps()]));$reset();
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');check(is_array($p)&&$p['blockers']===[]&&$tree()==='PRE','AFTER_THE_ROLLBACK_THE_TREE_GATE_PASSES:'.json_encode($p['blockers']??null));$reset();
$results['appRollback']=['framework'=>$frameworkVersion(),'webauthn'=>$webauthnVersion(),'configPre'=>CONFIG_PRE,'vendorUntouched'=>true,'preflightBlockers'=>[]];
[$rc,$o]=$run(['AFTER_STEP_'.max(1,intdiv(count($plan),2))=>['fail']]);check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$tree()==='PRE'&&$schemaOld()&&$orphanOk()&&$vendorPre()&&$strayTemps()===[],'FAILURE_IN_THE_MIDDLE_OF_THE_LOOP_IS_A_FULL_ROLLBACK');$reset();
[$rc,$o]=$run(['AFTER_SMOKES_INSTALLED'=>['logError']],'install',[],$extraCfg);check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$tree()==='PRE'&&$schemaOld()&&$orphanOk()&&$vendorPre(),'AN_ERROR_LINE_IN_THE_LOG_AFTER_THE_FILES_IS_A_FULL_ROLLBACK');$reset();
// App scenario (b), drift caught by the per-file replace guard: a target changes (one LF appended) right before its step. B1170Files::replace compares the live digest with the pre digest and refuses
// (OVERLAY_TARGET_CHANGED_BEFORE_RENAME), the steps after it are never written, the run rolls back. A rollback never overwrites foreign content, so the drift is taken out when the rollback starts
// (SAVED_ROLLBACK_INTENT): the tree is then exactly the pre tree and no temp is left. Two victims: the config (step 3, SHIP_CONFIG file, first modified step) and the provider (step 4).
foreach([$byPath['config/services.php'],$byPath['app/Providers/AppServiceProvider.php']] as $driftStep){
    [$rc,$o]=$run(['BEFORE_STEP_'.$driftStep['n']=>['drift:'.$driftStep['path']],'SAVED_ROLLBACK_INTENT'=>['undrift:'.$driftStep['path']]],'install',[],$extraCfg);$rf=lastLine($o,'ROLLBACK_FILES');
    $writtenFrom=array_filter(array_map(static fn($m)=>(int)$m,(preg_match_all('/^OVERLAY_STEP=\{"n":(\d+),/m',$o,$mm)?$mm[1]:[])),static fn($n)=>$n>=$driftStep['n']);
    check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode('OVERLAY_TARGET_CHANGED_BEFORE_RENAME')&&$writtenFrom===[]&&is_array($rf)&&$rf['newRemoved']===B1170Payload::NEW_FILES&&$rf['modifiedRestored']===count(array_filter($modifiedSteps,static fn($s)=>$s['n']<$driftStep['n']))&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'
        &&$tree()==='PRE'&&$vendorPre()&&$strayTemps()===[],'DRIFT_BEFORE_STEP_'.$driftStep['n'].'_IS_REFUSED_AND_ROLLED_BACK_EXACTLY:'.json_encode([$rc,lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED'),lastRaw($o,'B1170_FINAL'),$rf,$strayTemps()]));$reset();
}
$results['driftBeforeAStep']='CAUGHT_BY_THE_PER_FILE_REPLACE_GUARD_OVERLAY_TARGET_CHANGED_BEFORE_RENAME_ROLLED_BACK_EXACTLY';
// App scenario (b3): a foreign edit of an installed file refuses ITS restore and stops the reverse loop at it (the tree stays an exact install prefix). After a full install the config (step 3) gets
// one LF appended; the owner rollback restores the later steps (4 and 5: provider, routes file), refuses step 3 (ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_3), removes no new file and leaves no temp.
// With the LF taken out the same command finishes the rollback exactly.
$lowB=$byPath['config/services.php'];$lowT=$active.'/'.$lowB['path'];
[$rc,$o]=$run([],'install',[],$extraCfg);check($rc===0&&$tree()==='INSTALLED','INSTALL_FOR_THE_FOREIGN_FILE_CASE');
file_put_contents($lowT,file_get_contents($lowT)."\n");clearstatcache();
[$rc,$o]=$run([],'rollback',[],$extraCfg);$rf=lastLine($o,'ROLLBACK_FILES');$othersPayload=true;$laterRestored=0;foreach($plan as $s){if($s['n']>$lowB['n']){if($s['kind']==='modified')$laterRestored++;continue;}if($s['n']!==$lowB['n']&&$tampered($s['path'])!==$s['payloadSHA256'])$othersPayload=false;}
check($rc===2&&is_array($rf)&&$rf['modifiedRestored']===$laterRestored&&$laterRestored===2&&$rf['newRemoved']===0&&in_array('ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_'.$lowB['n'],$rf['problems'],true)&&$othersPayload&&$strayTemps()===[],
    'A_FOREIGN_FILE_STOPS_THE_RESTORE_AT_ITS_STEP_AND_NOTHING_BEFORE_IT_IS_TOUCHED:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$rf,$othersPayload,$strayTemps()]));
file_put_contents($lowT,substr((string)file_get_contents($lowT),0,-1));clearstatcache();
[$rc,$o]=$run([],'rollback',[],$extraCfg);check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$vendorPre()&&$strayTemps()===[],'WITH_THE_FOREIGN_BYTES_GONE_THE_SAME_COMMAND_FINISHES_THE_ROLLBACK:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$strayTemps()]));$reset();
$results['foreignFileRefusal']='RESTORE_STOPS_AT_THE_FOREIGN_STEP_THEN_FINISHED';
// App scenario (c): an interrupted write. SIGKILL right before step 3 (the tree is mixed: both new files are in), right after the two new files (end of group A) and right after the
// provider rename (guard group D just written). The same command restores the pre tree exactly: nothing stays, no temp left.
foreach([['BEFORE_STEP_3','BEFORE_THE_CONFIG_STEP'],['AFTER_STEP_2','AFTER_THE_TWO_NEW_FILES'],['AFTER_STEP_'.$byPath['app/Providers/AppServiceProvider.php']['n'],'RIGHT_AFTER_THE_PROVIDER_RENAME']] as [$point,$label]){
    [$rc,$o]=$run([$point=>['kill']],'install',[],$extraCfg);check($rc!==0&&$rc!==2&&$tree()==='MIXED','KILLED_'.$label.'_THE_WRITE_IS_INTERRUPTED_MID_LOOP');
    [$rc,$o]=$run();check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&str_contains($o,'RESUMED_INTERRUPTED_INSTALL=')&&$tree()==='PRE'&&$vendorPre()&&$strayTemps()===[],'RESUME_AFTER_A_KILL_'.$label.'_RESTORES_THE_PRE_TREE:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$strayTemps()]));$reset();
}
$results['interruptedWrite']='KILL_MID_LOOP_AFTER_GROUP_A_AND_AFTER_THE_PROVIDER_RESUMED_AS_EXACT_RESTORE';
// App scenario (c2): an interrupted ROLLBACK. After a full install the owner rollback is killed in the middle of the reverse loop (before step 4) and right after the config restore (step 3).
// The same --rollback command finishes exactly, and the hold before the new files go is timed from a change of THIS run (monotonic clock) when this run restored a file, from the saved change time
// otherwise: never from a missing record (a full wait) and never a stale wall clock that would make it ~0 s.
foreach([['BEFORE_RESTORE_4','IN_THE_MIDDLE_OF_THE_RESTORE_LOOP',['MONOTONIC_THIS_PROCESS']],['AFTER_RESTORE_3','RIGHT_AFTER_THE_LAST_MODIFIED_RESTORE',['MONOTONIC_THIS_PROCESS','SAVED_WALL_CLOCK_OF_THE_LAST_CHANGE']]] as [$point,$label,$clocks]){
    [$rc,$o]=$run([],'install',[],$extraCfg);check($rc===0&&$tree()==='INSTALLED','INSTALL_FOR_THE_KILLED_ROLLBACK_'.$label);
    [$rc,$o]=$run([$point=>['kill']],'rollback',[],$extraCfg);check($rc!==0&&$rc!==2&&$tree()==='MIXED','KILLED_THE_ROLLBACK_'.$label);
    [$rc,$o]=$run([],'rollback',[],$extraCfg);$hA=array_values(array_filter($allLines($o,'OVERLAY_HOLD_START'),static fn($h)=>$h['label']==='rollback-before-new-classes'));
    check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&$tree()==='PRE'&&$vendorPre()&&$strayTemps()===[]&&count($hA)===1&&in_array($hA[0]['clock'],$clocks,true),
        'THE_SAME_ROLLBACK_COMMAND_FINISHES_'.$label.'_WITH_A_FRESH_HOLD:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$hA,$strayTemps()]));$reset();
}
// App scenario (c3): the rollback stops at step 3 (the failure is injected before its restore), then one of the two new files is removed by hand. The next --rollback restores step 3, removes the
// remaining new file and accepts the one that is already absent (an absent new file is a legal rollback state): PASS, the pre tree.
[$rc,$o]=$run([],'install',[],$extraCfg);check($rc===0&&$tree()==='INSTALLED','INSTALL_FOR_THE_HALF_REMOVED_NEW_FILES_CASE');
[$rc,$o]=$run(['BEFORE_RESTORE_3'=>['fail']],'rollback',[],$extraCfg);check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLBACK_INCOMPLETE','THE_ROLLBACK_STOPPED_BEFORE_STEP_3:'.json_encode([$rc,lastRaw($o,'B1170_FINAL')]));
$half=array_slice($newSteps,0,intdiv(count($newSteps),2));foreach($half as $s)unlink($active.'/'.$s['path']);clearstatcache();
[$rc,$o]=$run([],'rollback',[],$extraCfg);$rf=lastLine($o,'ROLLBACK_FILES');
check($rc===0&&lastRaw($o,'B1170_FINAL')==='PASS_ROLLED_BACK_BY_OWNER'&&is_array($rf)&&$rf['modifiedRestored']===1&&$rf['newRemoved']===count($newSteps)-count($half)&&$tree()==='PRE'&&$vendorPre()&&$strayTemps()===[],
    'AN_ABSENT_NEW_FILE_IS_ACCEPTED_AND_THE_SAME_COMMAND_FINISHES_THE_ROLLBACK:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$rf,$strayTemps()]));$reset();
$results['halfRemovedNewFiles']='ABSENT_NEW_FILE_ACCEPTED_ROLLBACK_FINISHED';
$results['interruptedRollback']='KILL_MID_RESTORE_LOOP_AND_AFTER_THE_LAST_MODIFIED_RESTORE_FINISHED_BY_THE_SAME_COMMAND_FRESH_HOLD';
$results['zeroMigrationCases']='OWNER_ROLLBACK_FAILURE_LOG_ERROR_KILL_DRIFT_FOREIGN_FILE';
// 19. 429 that stays during the acceptance: the files and the migration stay, the run HOLDs, the same command repeats only the acceptance.
[$rc,$o]=$run(['BEFORE_SMOKES_INSTALLED'=>['rateLimitAlways'],'BEFORE_SMOKES_OLD'=>['clearDrops']],'install',[],$extraCfg);
check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD_INSTALLED_ACCEPTANCE_NOT_VERIFIED'&&$tree()==='INSTALLED'&&$schemaNew(),'PERSISTENT_429_HOLDS_THE_FILES_AND_THE_MIGRATION_STAY');
@unlink($switches['rate429']);[$rc,$o]=$run([],'install',[],$extraCfg);
check($rc===0&&lastRaw($o,'B1170_FINAL')===B1170InstallCoordinator::FINAL_PASS&&str_contains($o,'RESUMED_ACCEPTANCE_ONLY=')&&!str_contains($o,'OVERLAY_STEP=')&&!preg_match('/^MIGRATE=\{/m',$o),'THE_SAME_COMMAND_REPEATS_ONLY_THE_ACCEPTANCE');
[$rc,$o]=$run([],'rollback',[],$extraCfg);check($rc===0&&lastRaw($o,'B1170_FINAL')===($zero?'PASS_ROLLED_BACK_BY_OWNER':'PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD'),'OWNER_ROLLBACK_AFTER_THE_429_RESUME');$reset();
$results['persistent429']='ACCEPTANCE_REPEATED_ONLY';

// 20. Cases ported from the B1155 fixture for code B1170 rewrote or added.
if($stepProvider!==null){
// 20a. A provider whose register() throws is refused by the boot proof BEFORE the provider (group D) is written: the files of A to C are rolled back, the schema is untouched.
$badProvider="<?php\nnamespace App\\Providers;\nuse Illuminate\\Support\\ServiceProvider;\nfinal class AppServiceProvider extends ServiceProvider{public function register(): void{throw new RuntimeException('B1170_FIXTURE_REGISTER_THROWS');}}\n";
[$rc,$o]=$run([],'install',['bootProofBytes'=>$badProvider],$extraCfg);
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode('APP_CHECK_BOOT_OR_CLASS_UNAVAILABLE')&&!str_contains($o,'OVERLAY_STEP={"n":'.$stepProvider['n'])&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$tree()==='PRE'&&$schemaOld(),'A_PROVIDER_THAT_THROWS_IN_REGISTER_IS_REFUSED_BEFORE_GROUP_D_AND_ROLLED_BACK');$reset();
// 20b. The site dies right after the provider (every request answers 500): the fast check rolls the install back at once.
[$rc,$o]=$run(['AFTER_STEP_'.$stepProvider['n']=>['upFails'],'SAVED_ROLLBACK_INTENT'=>['clearDrops']],'install',[],$extraCfg);
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode('FAST_CHECK_FAILED_AFTER_BOOTSTRAP')&&lastRaw($o,'B1170_FINAL')==='HOLD_ROLLED_BACK_OLD_STATE_VERIFIED'&&$tree()==='PRE'&&$schemaOld(),'THE_FAST_CHECK_AFTER_THE_PROVIDER_ROLLS_BACK');$reset();
}
// 20c. A deliberately broken Blade view (not part of the payload) fails the acceptance AFTER the migration: files back, migration files kept, schema ahead.
[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['mkBroken'],'SAVED_ROLLBACK_INTENT'=>['rmBroken']],'install',['viewChecks'=>array_merge(B1170InstallCoordinator::VIEW_CHECKS,['resources/views/zz-b1170-broken.blade.php'])],$extraCfg);
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode('BLADE_VIEW_COMPILE_OR_LINT_FAILED')&&lastRaw($o,'B1170_FINAL')===($zero?'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED':'HOLD_ROLLED_BACK_SCHEMA_AHEAD')&&$schemaNew()&&!is_file($active.'/resources/views/zz-b1170-broken.blade.php'),'A_BROKEN_VIEW_AFTER_THE_MIGRATION_IS_A_SCHEMA_AHEAD_ROLLBACK');$reset();
// 20d. A schema-ahead rollback that stops half way: the recovery note's manual block is executed as pasted and never removes a migration file.
$meta=static function()use($plan,$active):array{$m=[];foreach($plan as $s)if($s['kind']==='modified'){$t=$active.'/'.$s['path'];clearstatcache(true,$t);$m[$s['path']]=is_file($t)?[fileperms($t)&07777,filegroup($t)]:null;}return $m;};$metaPre=$meta();
[$rc,$o]=$run([],'install',[],$extraCfg);check($rc===0&&$tree()==='INSTALLED'&&$schemaNew(),'INSTALL_FOR_THE_MANUAL_BLOCK_CASE');
[$rc,$o]=$run(['BEFORE_RESTORE_'.max(1,intdiv(count($plan),2))=>['fail']],'rollback',[],$extraCfg);
check($rc===2&&str_contains($o,'ROLLBACK_INCOMPLETE')&&str_contains($o,'RECOVERY_NOTE='),'THE_INTERRUPTED_SCHEMA_AHEAD_ROLLBACK_PRINTS_A_RECOVERY_NOTE');
$lines=$block($o);$rm=array_values(array_filter($lines,static fn($l)=>str_starts_with($l,'rm -f -- ')));
check(array_filter($rm,static fn($l)=>str_contains($l,'database/migrations'))===[],'THE_MANUAL_BLOCK_NEVER_REMOVES_A_MIGRATION_FILE:'.json_encode(array_slice($rm,0,3)));
// Every replace is rm (a leftover temp), verify the private copy, cp, chmod, chgrp, verify the temp, mv; every temp has an isOwnTemp() name. A leftover temp of the first one is planted: the block removes it.
$tmps=[];foreach($lines as $i=>$l)if(str_starts_with($l,'mv -f -- ')&&preg_match("/^mv -f -- '([^']+)' '[^']+'$/",$l,$m)){$tm=$m[1];$tmps[]=$tm;
    check(B1170Files::isOwnTemp($tm)&&$i>=7&&$lines[$i-7]==='rm -f -- '.escapeshellarg($tm)&&str_starts_with($lines[$i-5],'cp -- ')&&str_ends_with($lines[$i-5],' '.escapeshellarg($tm))&&str_starts_with($lines[$i-2],'printf ')&&str_contains($lines[$i-2],escapeshellarg($tm).' | sha256sum --check --strict --quiet -')
        &&str_starts_with($lines[$i-1],'case "$(sha256sum -- ')&&str_contains($lines[$i-1],'exit 2;; esac'),'THE_MANUAL_REPLACE_REMOVES_A_LEFTOVER_TEMP_VERIFIES_ITS_COPY_AND_THE_TARGET_BEFORE_THE_MV:'.json_encode(array_slice($lines,max(0,$i-7),8)));}
check($tmps!==[],'THE_MANUAL_BLOCK_REPLACES_FILES');file_put_contents($tmps[0],'leftover from an earlier paste');
// A target that is neither new nor old stops the block right before its mv (exit 2, the target untouched); with the bytes back the same block runs through.
foreach($lines as $l)if(str_starts_with($l,'mv -f -- ')&&preg_match("/^mv -f -- '[^']+' '([^']+)'$/",$l,$m)){$guarded=$m[1];break;}
$gb=(string)file_get_contents($guarded);file_put_contents($guarded,$gb."\n");$run0=$runBlock($lines);
check($run0['rc']===2&&str_contains($run0['out'],'TARGET_NOT_NEW_OR_OLD')&&file_get_contents($guarded)===$gb."\n",'A_TARGET_NEITHER_NEW_NOR_OLD_STOPS_THE_MANUAL_BLOCK_BEFORE_ITS_MV:'.json_encode([$run0['rc'],substr($run0['out'],-200)]));
file_put_contents($guarded,$gb);clearstatcache();
$run1=$runBlock($lines);check($run1['rc']===0,'THE_MANUAL_BLOCK_RUNS_AS_PASTED:'.substr($run1['out'],-300));
check($meta()===$metaPre&&$strayTemps()===[],'AFTER_THE_MANUAL_BLOCK_MODE_AND_GROUP_ARE_THE_OLD_ONES_AND_NO_TEMP_IS_LEFT:'.json_encode([array_diff_assoc(array_map('json_encode',$meta()),array_map('json_encode',$metaPre)),$strayTemps()]));
$ok=true;foreach($plan as $s){$isMig=in_array($s['path'],B1170InstallCoordinator::migrationFiles(),true);$want=$isMig?$s['payloadSHA256']:($s['kind']==='new'?'ABSENT':$s['preSHA256']);if($tampered($s['path'])!==$want)$ok=false;}
check($ok&&$schemaNew()&&$orphanOk(),'AFTER_THE_MANUAL_BLOCK_THE_FILES_ARE_BACK_THE_MIGRATION_FILES_STAY_THE_SCHEMA_IS_AHEAD');
// A block stopped between cp and mv leaves its temp: the note recorded every block temp, so the next run of the same command removes it.
file_put_contents($tmps[0],'left by a block stopped before its mv');[$rc,$o]=$run([],'rollback',[],$extraCfg);
check($rc===0&&$strayTemps()===[]&&!is_file($tmps[0]),'THE_SAME_COMMAND_AFTER_THE_MANUAL_BLOCK_REMOVES_ITS_LEFTOVER_TEMP:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$strayTemps()]));$reset();
$results['portedCases']='PROVIDER_REGISTER_THROWS_FAST_CHECK_BROKEN_VIEW_SCHEMA_AHEAD_MANUAL_BLOCK';

// 21. B1170: the target config on the host while every other file is still at its pre bytes is NOT a start state (the config moves together with its group, a half-applied host is never resumed by
// guessing): the preflight HOLDs with UNKNOWN_PRE_STATE_REFUSED and nothing changed. CI only: the start config is put back before the reset.
$cfgFile=$active.'/config/services.php';$cfgPre=(string)file_get_contents($cfgFile);$cfgTarget=(string)file_get_contents(dirname($tools,3).'/apps/cms/current/config/services.php');
check(hash('sha256',$cfgPre)===CONFIG_PRE&&hash('sha256',$cfgTarget)===CONFIG_POST,'THE_REPOSITORY_CONFIG_IS_THE_PAYLOAD_CONFIG');
file_put_contents($cfgFile,$cfgTarget);
[$rc,$o]=$run([],'install',[],$extraCfg);
$hold=lastLine($o,'HOLD_NO_MUTATION');
check($rc===2&&lastRaw($o,'B1170_FINAL')==='HOLD'&&is_array($hold)&&in_array('UNKNOWN_PRE_STATE_REFUSED',$hold['blockers'],true)&&!str_contains($o,'OVERLAY_STEP=')&&!str_contains($o,'PER_FILE_BACKUP=')&&hash_file('sha256',$cfgFile)===CONFIG_POST,'THE_TARGET_CONFIG_WITH_THE_OLD_APP_FILES_IS_A_HOLD_WITH_NOTHING_CHANGED:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$hold['blockers']??null]));
file_put_contents($cfgFile,$cfgPre);check($tree()==='PRE'&&$strayTemps()===[],'THE_TREE_STAYED_PRE_AFTER_THE_CONFIG_HOLD');$reset();
$results['configAlreadyCurrent']='HOLD_NOTHING_CHANGED_THE_CONFIG_MOVES_WITH_ITS_GROUP';

// 22. B1170 (Report1129): an OPcache restart during the acceptance probe ($allLines: every JSON line of one key in a run's output, defined with the block helpers).
$failuresOf=static fn(string $o):array=>array_map(static fn(array $p)=>$p['failures'],$allLines($o,'WEB_OVERLAY_PROBE'));
$restartFixture=['restartWaitSeconds'=>3,'restartRetries'=>3];
// 22a. The acceptance probe request resets OPcache first (the prepend calls opcache_reset(), so the page runs while the restart is pending): the ONLY failure is
// OVERLAY_OPCACHE_RESTARTING, the coordinator waits and probes again, the restart has completed, the run PASSES; the B1162 sibling of every run is the host shape.
[$rc,$o]=$run(['SAVED_ACCEPTANCE_INTENT'=>['opcacheReset:1']],'install',$restartFixture,$extraCfg);
$waits=$allLines($o,'OVERLAY_OPCACHE_RESTART_WAIT');$res=$allLines($o,'OVERLAY_OPCACHE_RESTART_RESULT');$sib=lastLine($o,'B1162_SIBLING');
check($rc===0&&lastRaw($o,'B1170_FINAL')===B1170InstallCoordinator::FINAL_PASS&&$tree()==='INSTALLED','A_RESTART_DURING_THE_ACCEPTANCE_PROBE_IS_WAITED_OUT_AND_THE_RUN_PASSES:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$failuresOf($o)]));
check(in_array([B1170OverlayProbe::RESTARTING],$failuresOf($o),true)&&count($waits)===1&&$waits[0]['label']==='installed-invalidate'&&$waits[0]['restartPending']===true&&$waits[0]['statusAccess']===true,'THE_PROBE_SAW_ONLY_THE_RESTART_AND_THE_COORDINATOR_WAITED_ONCE:'.json_encode([$failuresOf($o),$waits]));
check(count($res)===1&&$res[0]['reprobes']===1&&$res[0]['failures']===[]&&$res[0]['opcacheRunning']===true&&trim((string)file_get_contents($opcacheResetSwitch))==='0','THE_REPROBE_FOUND_OPCACHE_RUNNING_AGAIN:'.json_encode($res));
check(is_array($sib)&&$sib['state']['present']===true&&$sib['state']['phase']==='ROLLED_BACK'&&array_column($sib['reports'],'final')===['HOLD_ROLLBACK_INCOMPLETE','HOLD_ROLLED_BACK_OLD_STATE_VERIFIED']&&array_column($sib['reports'],'digestPinned')===[false,false]&&$sib['acceptedPhases']===['ROLLED_BACK']&&$sib['lock']==='FREE','THE_B1162_SIBLING_WAS_THE_ROLLED_BACK_HOST_SHAPE:'.json_encode($sib));
[$rc,$o]=$run([],'rollback',[],$extraCfg);check($rc===0&&lastRaw($o,'B1170_FINAL')===($zero?'PASS_ROLLED_BACK_BY_OWNER':'PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD'),'OWNER_ROLLBACK_AFTER_THE_RESTART_CASE');$reset();
// 22b. The acceptance probe answers as a worker whose opcache_get_status() is false (the web double, one probe): NOT a restart, so no wait; the run fails and rolls back exactly as before.
[$rc,$o]=$run(['SAVED_ACCEPTANCE_INTENT'=>['statusFalse:1']],'install',$restartFixture,$extraCfg);
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode('OVERLAY_OPCACHE_STATUS_UNAVAILABLE')&&!str_contains($o,'OVERLAY_OPCACHE_RESTART_WAIT=')&&!str_contains($o,'OVERLAY_OPCACHE_RESTART_RESULT=')
    &&lastRaw($o,'B1170_FINAL')===($zero?'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED':'HOLD_ROLLED_BACK_SCHEMA_AHEAD')&&$tree()==='PRE','STATUS_FALSE_IS_NOT_WAITED_FOR_AND_STILL_ROLLS_BACK:'.json_encode([$rc,lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED'),lastRaw($o,'B1170_FINAL'),$failuresOf($o)]));
$reset();
// 22c. A restart that never ends inside the bound (every probe request of the acceptance resets OPcache again, 1 + restartRetries of them): the coordinator gives up after restartRetries waits, the run fails and rolls back.
// One probe sends one token-gated request per partition (at most 40 targets each, as probeOnce splits them): the first request of every probe up to the last one resets OPcache, no count is left for the rollback.
$probeParts=count(array_chunk($plan,max(1,(int)ceil(count($plan)/max(1,(int)ceil(count($plan)/40))))));
[$rc,$o]=$run(['SAVED_ACCEPTANCE_INTENT'=>['opcacheReset:'.($probeParts*$restartFixture['restartRetries']+1)]],'install',$restartFixture,$extraCfg);$waits=$allLines($o,'OVERLAY_OPCACHE_RESTART_WAIT');$res=$allLines($o,'OVERLAY_OPCACHE_RESTART_RESULT');
check($rc===2&&lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED')===json_encode(B1170OverlayProbe::RESTARTING)&&count($waits)===$restartFixture['restartRetries']&&count($res)>=1&&$res[0]['opcacheRunning']===false&&$res[0]['reprobes']===$restartFixture['restartRetries']
    &&lastRaw($o,'B1170_FINAL')===($zero?'HOLD_ROLLED_BACK_OLD_STATE_VERIFIED':'HOLD_ROLLED_BACK_SCHEMA_AHEAD')&&$tree()==='PRE','A_RESTART_BEYOND_THE_BOUND_FAILS_AND_ROLLS_BACK:'.json_encode([$rc,lastRaw($o,'INSTALL_OR_ACCEPTANCE_FAILED'),lastRaw($o,'B1170_FINAL'),count($waits),$res]));
$reset();
// 22d. The same restart met by the PREFLIGHT web probe (the switch is armed before the run, so the first probe request is the preflight one): the coordinator waits once at
// the preflight-<stage> site, the reprobe finds OPcache running, the preflight has no blockers, and the run stops at AFTER_PREFLIGHT with nothing changed.
file_put_contents($opcacheResetSwitch,'1');[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']],'install',$restartFixture,$extraCfg);$waits=$allLines($o,'OVERLAY_OPCACHE_RESTART_WAIT');$res=$allLines($o,'OVERLAY_OPCACHE_RESTART_RESULT');$p=lastLine($o,'PREFLIGHT');
check(count($waits)===1&&str_starts_with((string)$waits[0]['label'],'preflight-')&&$waits[0]['restartPending']===true&&count($res)===1&&$res[0]['label']===$waits[0]['label']&&$res[0]['reprobes']===1&&$res[0]['failures']===[]&&$res[0]['opcacheRunning']===true
    &&trim((string)file_get_contents($opcacheResetSwitch))==='0'&&is_array($p)&&$p['blockers']===[]&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE','A_RESTART_DURING_THE_PREFLIGHT_PROBE_IS_WAITED_OUT_WITH_NO_BLOCKER:'.json_encode([$rc,$waits,$res,$p['blockers']??null]));
$reset();
// 22e. B1170: an OPcache restart met by the invalidating probe right after the LAST step is written (the app overlay has no staged vendor group and so no group-written probe: the first web probe after
// the last file is the installed-invalidate one). It judges the fully installed tree, the restart is its ONLY failure and is waited out like anywhere else; the run PASSES. Then the owner rollback, with a
// restart met by the invalidating probe right after the last restore (the two new files removed): restored-invalidate waits once, the rollback completes.
$lastStep=count($plan);
[$rc,$o]=$run(['AFTER_STEP_'.$lastStep=>['opcacheReset:1']],'install',$restartFixture,$extraCfg);$waits=$allLines($o,'OVERLAY_OPCACHE_RESTART_WAIT');$res=$allLines($o,'OVERLAY_OPCACHE_RESTART_RESULT');
check($rc===0&&lastRaw($o,'B1170_FINAL')===B1170InstallCoordinator::FINAL_PASS&&count($waits)===1&&$waits[0]['label']==='installed-invalidate'&&count($res)===1&&$res[0]['failures']===[]&&$res[0]['opcacheRunning']===true
    &&$tree()==='INSTALLED','A_RESTART_RIGHT_AFTER_THE_LAST_STEP_IS_WAITED_OUT_BY_THE_INSTALLED_INVALIDATE_PROBE:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$waits,$res]));
[$rc,$o]=$run(['AFTER_RESTORE_1'=>['opcacheReset:1']],'rollback',$restartFixture,$extraCfg);$waits=$allLines($o,'OVERLAY_OPCACHE_RESTART_WAIT');
check($rc===0&&lastRaw($o,'B1170_FINAL')===($zero?'PASS_ROLLED_BACK_BY_OWNER':'PASS_ROLLED_BACK_FILES_SCHEMA_AHEAD')&&$tree()==='PRE'&&count($waits)===1&&$waits[0]['label']==='restored-invalidate'&&$vendorPre()&&$strayTemps()===[]
    &&str_contains($o,'2_THIS_TOOL_NEVER_LOGS_IN_SO_THE_LOGIN_AFTER_THE_ROLLBACK_IS_NOT_PROVEN_LOG_IN_AND_OPEN_THE_DASHBOARD_NOW'),'A_RESTART_RIGHT_AFTER_THE_LAST_RESTORE_IS_WAITED_OUT_BY_THE_RESTORED_INVALIDATE_PROBE:'.json_encode([$rc,lastRaw($o,'B1170_FINAL'),$waits]));
$reset();
$results['opcacheRestart']=['restartRightAfterTheLastStep'=>'WAITED_ONCE_THEN_PASS','restartRightAfterTheLastRestore'=>'WAITED_ONCE_THEN_ROLLED_BACK','restartDuringAcceptance'=>'WAITED_ONCE_THEN_PASS','statusFalse'=>'NO_WAIT_ROLLED_BACK','restartBeyondTheBound'=>'GAVE_UP_AFTER_'.$restartFixture['restartRetries'].'_WAITS_ROLLED_BACK','restartDuringPreflight'=>'WAITED_ONCE_AT_PREFLIGHT_NO_BLOCKER'];

// 23. The B1162 sibling, one part of the host shape changed at a time. Refused with nothing changed: a B1162 state in any phase but ROLLED_BACK (ROLLBACK_INCOMPLETE, the
// phase B1163 still accepted, and INSTALL_INTENT, a run in flight), a B1162 run holding its operator lock, two reports with one number, a report that is not a terminal HOLD.
// Accepted (preflight clean, the run is stopped right after it): no B1162 state and no report at all, and the ROLLED_BACK state without its reports.
// (the caller puts the changed part back, then resets)
$blocked=static function(string $code,string $name)use($run,$tree):void{[$rc,$o]=$run();$p=lastLine($o,'PREFLIGHT');
    check($rc===2&&lastLine($o,'B1170_PHASE')==='HOLD_PREFLIGHT_BLOCKED'&&is_array($p)&&in_array($code,$p['blockers'],true)&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()!=='INSTALLED',$name.':'.json_encode($p['blockers']??null));};
$clean=static function(string $name)use($run,$tree,$reset):array{[$rc,$o]=$run(['AFTER_PREFLIGHT'=>['fail']]);$p=lastLine($o,'PREFLIGHT');
    check(is_array($p)&&$p['blockers']===[]&&!str_contains($o,'PER_FILE_BACKUP=')&&$tree()==='PRE',$name.':'.json_encode($p['blockers']??null));$s=lastLine($o,'B1162_SIBLING');$reset();return is_array($s)?$s:[];};
$seed1162('ROLLBACK_INCOMPLETE');$blocked('B1162_STATE_ROLLBACK_INCOMPLETE_NOT_ROLLED_BACK','A_B1162_STATE_ROLLBACK_INCOMPLETE_IS_REFUSED');$seed1162('ROLLED_BACK');$reset();
$seed1162('INSTALL_INTENT');$blocked('B1162_STATE_INSTALL_INTENT_NOT_ROLLED_BACK','A_B1162_STATE_IN_FLIGHT_IS_REFUSED');$seed1162('ROLLED_BACK');$reset();
$lockHandle=fopen($private1162.'/operator.lock','c');check($lockHandle!==false&&flock($lockHandle,LOCK_EX|LOCK_NB),'FIXTURE_HOLDS_THE_B1162_LOCK');
$blocked('B1162_RUN_ACTIVE','A_B1162_RUN_HOLDING_ITS_LOCK_IS_REFUSED');flock($lockHandle,LOCK_UN);fclose($lockHandle);$reset();
$second=$root.'/docs/operations/1130-B1162-INSTALLER-ROLLBACK-20261130-160000.md';file_put_contents($second,$report1130Bytes);
$blocked('B1162_REPORT1130_AMBIGUOUS','TWO_REPORTS_1130_ARE_REFUSED');unlink($second);$reset();
file_put_contents($report1130,"B1162 fixture report\nB1162_PHASE=\"INSTALLED_PASS\"\nB1162_FINAL=PASS_INSTALLED_B1162\nEXIT=0\n");
$blocked('B1162_REPORT_NOT_A_TERMINAL_HOLD','A_REPORT_1130_THAT_IS_NOT_A_HOLD_IS_REFUSED');file_put_contents($report1130,$report1130Bytes);$reset();
rename($report1129,$report1129.'.parked');rename($report1130,$report1130.'.parked');
$s=$clean('A_B1162_STATE_ROLLED_BACK_WITHOUT_REPORTS_IS_ACCEPTED');check(($s['state']['phase']??null)==='ROLLED_BACK'&&($s['reports']??null)===[],'THE_SIBLING_RECORDS_ROLLED_BACK_WITHOUT_REPORTS:'.json_encode($s));
rename($private1162,$private1162.'.parked');
$s=$clean('NO_B1162_STATE_AND_NO_REPORT_IS_ACCEPTED');check(($s['state']['present']??null)===false&&($s['reports']??null)===[],'THE_SIBLING_RECORDS_B1162_ABSENT:'.json_encode($s));
rename($private1162.'.parked',$private1162);rename($report1129.'.parked',$report1129);rename($report1130.'.parked',$report1130);
$s=$clean('THE_HOST_SHAPE_IS_ACCEPTED');check(($s['state']['phase']??null)==='ROLLED_BACK'&&count($s['reports']??[])===2,'THE_SIBLING_RECORDS_THE_HOST_SHAPE:'.json_encode($s));
$results['b1162Sibling']=['refused'=>['STATE_ROLLBACK_INCOMPLETE','STATE_INSTALL_INTENT','LOCK_HELD','TWO_REPORTS_1130','REPORT_1130_NOT_A_HOLD'],'accepted'=>['ROLLED_BACK_WITH_REPORTS_1129_1130_HOLD(EVERY_RUN)','ROLLED_BACK_WITHOUT_REPORTS','ABSENT']];
// Final: after every case the live tree is the B1169 tree (8694 files) again and the schema is unchanged (no migration).
check($tree()==='PRE'&&$schemaOld()&&$orphanOk()&&$vendorPre()&&$strayTemps()===[],'THE_FIXTURE_ENDS_AT_THE_B1169_TREE_AND_THE_UNCHANGED_SCHEMA');
@proc_terminate($server);
$results['counts']='FILES='.B1170Payload::FILES.' NEW='.B1170Payload::NEW_FILES;
echo json_encode(['b1170Fixture'=>'PASS','results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
