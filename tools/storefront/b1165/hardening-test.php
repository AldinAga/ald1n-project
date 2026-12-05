<?php
declare(strict_types=1);
/**
 * B1165 hardening tests, no CMS needed: php tools/storefront/b1165/hardening-test.php (prints B1165_HARDENING_TESTS=PASS, exit 0).
 *  1. applied() fails closed when a 'modified' change names a path the base layer does not list (it used to be dropped silently).
 *  2. requiredWindowSeconds() reserves the OPcache restart wait at all five probe sites: 5 x restartRetries x restartWaitSeconds.
 *  3. The production restart bound is pinned: restartRetries=10, restartWaitSeconds=20 (1000 s over the five sites).
 *  4. Report1132 of B1164: when archived it is the pinned chain predecessor (digest, state id, terminal PASS facts), while absent the pins are all zeros; the wrapper numbers the next report after 1132.
 *  5. The config allowlist: exactly config/database.php and config/release.php with the pinned pre/post digests (release.php pre is the host 39ff, not 4d14); any other config/, composer.* or .env path is refused.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1165InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1165_HARDENING_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$rc=new ReflectionClass(B1165InstallCoordinator::class);

// 1. applied(): the positive controls first (a listed modified path with the right pre digest is replaced, a new path is appended), then the two refusals.
$applied=$rc->getMethod('applied');$applied->setAccessible(true);
$base=[['path'=>'app/A.php','sha256'=>str_repeat('a',64)],['path'=>'app/B.php','sha256'=>str_repeat('b',64)]];
$out=$applied->invoke(null,$base,[['path'=>'app/A.php','kind'=>'modified','preSHA256'=>str_repeat('a',64),'sha256'=>str_repeat('c',64)],['path'=>'app/N.php','kind'=>'new','preSHA256'=>null,'sha256'=>str_repeat('d',64)]],'T');
$ok($out===[['path'=>'app/A.php','sha256'=>str_repeat('c',64)],['path'=>'app/B.php','sha256'=>str_repeat('b',64)],['path'=>'app/N.php','sha256'=>str_repeat('d',64)]],'APPLIED_CONTROL:'.json_encode($out));
$throws=static function(array $changes)use($applied,$base):?string{try{$applied->invoke(null,$base,$changes,'T');return null;}catch(RuntimeException $e){return $e->getMessage();}};
$ok($throws([['path'=>'app/A.php','kind'=>'modified','preSHA256'=>str_repeat('f',64),'sha256'=>str_repeat('c',64)]])==='T_PRE_STATE_MISMATCH','APPLIED_PRE_MISMATCH_STILL_REFUSED');
$ok($throws([['path'=>'app/Missing.php','kind'=>'modified','preSHA256'=>str_repeat('a',64),'sha256'=>str_repeat('c',64)]])==='T_MODIFIED_PATH_NOT_IN_BASE','APPLIED_MODIFIED_PATH_NOT_IN_BASE_FAILS_CLOSED');

// 2. requiredWindowSeconds(): the restart wait term, measured as the difference between restartWaitSeconds=20 and =0 (holdSeconds 600 keeps the result above the 1800 s floor).
$probe=$rc->newInstanceWithoutConstructor();$wait=$rc->getProperty('restartWaitSeconds');$wait->setAccessible(true);$retries=$rc->getProperty('restartRetries');$retries->setAccessible(true);
$need=$rc->getMethod('requiredWindowSeconds');$need->setAccessible(true);$plan=$rc->getProperty('plan');$plan->setAccessible(true);$plan->setValue($probe,array_map(static fn(string $g):array=>['group'=>$g],array_values(array_unique(array_column(B1165Payload::STEPS,2)))));
$retries->setValue($probe,10);$wait->setValue($probe,0);$without=$need->invoke($probe,600);$wait->setValue($probe,20);$with=$need->invoke($probe,600);
$ok($without>1800,'WINDOW_ABOVE_THE_FLOOR:'.$without);
$ok($with-$without===1000,'WINDOW_COUNTS_FIVE_RESTART_WAITS_5x10x20=1000:'.($with-$without));
$retries->setValue($probe,3);$wait->setValue($probe,7);$ok($need->invoke($probe,600)-$without===5*3*7,'WINDOW_FORMULA_FOLLOWS_THE_PROPERTIES');
$src=(string)file_get_contents(__DIR__.'/B1165InstallCoordinator.php');
$ok(substr_count($src,'$this->probeRun(')===5,'FIVE_PROBE_SITES:'.substr_count($src,'$this->probeRun('));
$ok(str_contains($src,"5*OPCACHE_RESTART_WAIT(")&&!str_contains($src,"3*OPCACHE_RESTART_WAIT("),'THE_REPORTED_RULE_NAMES_FIVE_WAITS');

// 2b. The class proof runs right before each guard group (CI run 46640228052): a proof class shipped in that group or later would always be the old file there.
$groupOf=[];foreach(B1165Payload::STEPS as $st)$groupOf[$st[0]]=$st[2];$firstGuard=B1165Payload::GUARDS===[]?'Z':min(array_keys(B1165Payload::GUARDS));
$late=array_filter(B1165Payload::PROOF_CLASSES,static fn(string $c):bool=>($groupOf['app/'.str_replace('\\','/',substr($c,4)).'.php']??'Z')>=$firstGuard);
$ok(B1165Payload::PROOF_CLASSES!==[]&&$late===[],'PROOF_CLASSES_ARE_INSTALLED_BEFORE_THE_FIRST_GUARD_GROUP:'.json_encode(array_values($late)));

// 3. The production defaults.
$ok($rc->getProperty('restartRetries')->getDefaultValue()===10,'DEFAULT_RESTART_RETRIES_10');
$ok($rc->getProperty('restartWaitSeconds')->getDefaultValue()===20,'DEFAULT_RESTART_WAIT_20');

// 4. The chain predecessor and the report number. Report1132 of B1164 is archived (then the pins must be its digest and state id) or not yet (then the pins are all zeros and the host run HOLDs with B1164_REPORT_PINS_NOT_FILLED_IN).
$reports=glob(dirname(__DIR__,3).'/docs/operations/1132-B1164-INSTALLER-*.md')?:[];$ok(count($reports)<=1,'REPORT1132_AT_MOST_ONCE');
if($reports===[]){
    $ok(B1165Payload::CHAIN_PINS_FILLED===false&&B1165InstallCoordinator::B1164_REPORT_SHA256===str_repeat('0',64)&&B1165InstallCoordinator::B1164_STATE_ID===str_repeat('0',32),'REPORT1132_ABSENT_SO_THE_PINS_ARE_NOT_FILLED');
}else{
    $bytes=(string)file_get_contents($reports[0]);
    $ok(B1165Payload::CHAIN_PINS_FILLED===true&&!str_contains($bytes,"\r")&&B1165InstallCoordinator::B1164_REPORT_SHA256===hash('sha256',$bytes),'REPORT1132_DIGEST_IS_THE_PIN');
    $ok(str_contains($bytes,'.ald1n-b1164-state/'.B1165InstallCoordinator::B1164_STATE_ID.'/'),'REPORT1132_STATE_ID_IS_THE_PIN');
    $ok(B1165InstallCoordinator::b1164Facts($bytes)===['final'=>B1165InstallCoordinator::B1164_PASS,'phase'=>'INSTALLED_PASS','exit'=>0],'REPORT1132_IS_A_TERMINAL_PASS');
}
$ok(B1165InstallCoordinator::B1162_ACCEPTED_PHASES===['ROLLED_BACK'],'B1162_ONLY_ROLLED_BACK');
$ok(str_contains((string)file_get_contents(__DIR__.'/operator-wrapper.sh'),'if($highest<1132)exit(2);'),'WRAPPER_NEEDS_REPORT_1132');

// 5. The two config files of PR 297: the allowlist is exactly two paths with the digests read from the git blobs (pre = the HOST bytes, never the 4d14 of B1163's target), nothing else under config/, composer.* or .env passes.
$sc=B1165InstallCoordinator::SHIP_CONFIG;
$ok($sc===['config/database.php'=>['8e84717dc4f0990b96b1da58d278c1ef136f5aa4890b102024ac019557cc58eb','df6c89838206f7ef9582afe8e0b59113cfca4c5584018b4da06fa891d215d823'],'config/release.php'=>['39ff8e0323ae3132845e65e3f7432ed10c65de9d498cfd4f8e75f35cab6f111b','9a5fb91bc19e501e39b4ee7faf63b651af06d16bc2393317b98d970def42a49c']],'SHIP_CONFIG_IS_EXACTLY_THE_TWO_PINNED_FILES');
$ok(!str_starts_with($sc['config/release.php'][0],'4d147695'),'RELEASE_PHP_PRE_IS_THE_HOST_39FF_NOT_THE_B1163_TARGET_4D14');
foreach(['config/app.php','config/database.php.bak','composer.json','.env','.env.example'] as $bad){$ok(B1165InstallCoordinator::configComposerEnv($bad),'CONFIG_PATH_RECOGNISED:'.$bad);$ok(!B1165InstallCoordinator::shippedConfig($bad,$sc['config/database.php'],'modified'),'CONFIG_PATH_NOT_SHIPPABLE:'.$bad);}
$ok(!B1165InstallCoordinator::configComposerEnv('composer.lock')&&!B1165InstallCoordinator::configComposerEnv('app/config/X.php'),'CONFIG_PATTERN_NOT_TOO_WIDE');
$ok(B1165InstallCoordinator::shippedConfig('config/release.php',$sc['config/release.php'],'modified'),'SHIPPED_CONFIG_POSITIVE_CONTROL');
$ok(!B1165InstallCoordinator::shippedConfig('config/release.php',$sc['config/release.php'],'new'),'SHIPPED_CONFIG_ONLY_MODIFIED');
$ok(!B1165InstallCoordinator::shippedConfig('config/release.php',['4d147695f3f3c91d18c438072e292795f9383d0c25ce22813a81685e9714e349',$sc['config/release.php'][1]],'modified'),'SHIPPED_CONFIG_REFUSES_ANOTHER_PRE');
$ok(!B1165InstallCoordinator::shippedConfig('config/database.php',$sc['config/release.php'],'modified'),'SHIPPED_CONFIG_DIGESTS_ARE_PER_PATH');
// The generated payload: with --ship-config both paths are modified steps of group B with exactly the pinned digests; every other config path is absent.
$cfgSteps=array_values(array_filter(B1165Payload::STEPS,static fn($st)=>B1165InstallCoordinator::configComposerEnv($st[0])));
$ok($cfgSteps===[['config/database.php','modified','B','M'],['config/release.php','modified','B','M']],'PAYLOAD_CONFIG_STEPS_ARE_THE_TWO_IN_GROUP_B:'.json_encode($cfgSteps));
$ok(array_intersect_key(B1165Payload::DIGESTS,$sc)===$sc,'PAYLOAD_DIGESTS_HOLD_THE_PINNED_PRE_AND_POST');
$ok(B1165InstallCoordinator::DIGESTS===B1165Payload::DIGESTS&&B1165InstallCoordinator::STEPS===B1165Payload::STEPS,'COORDINATOR_READS_THE_PAYLOAD');

// 6. The packer accepts the exact mtime link, and the smoke resolves it to a numeric version from the active file.
$cssPath=B1165InstallCoordinator::CSS_PATH;
$staticLink='<link rel="stylesheet" href="{{ \''.$cssPath.'?v=202611141\' }}">';
$mtimeLink='<link rel="stylesheet" href="'.$cssPath.'?v={{ @filemtime(public_path(\''.ltrim($cssPath,'/').'\')) ?: config(\'app.version\') }}">';
$ok(method_exists(B1165InstallCoordinator::class,'sourceCssVersion'),'PR332_CSS_VERSION_CONTRACT_MISSING');
$ok(B1165InstallCoordinator::sourceCssVersion($staticLink,$cssPath)==='202611141','PREDECESSOR_CSS_VERSION_IS_STATIC');
$ok(B1165InstallCoordinator::sourceCssVersion($mtimeLink,$cssPath,true)==='filemtime','APPROVED_CSS_VERSION_USES_FILE_MTIME');
foreach([['',true],[$mtimeLink,false],[$mtimeLink.$staticLink,true],[str_replace('public_path','base_path',$mtimeLink),true],[str_replace('app.version','app.name',$mtimeLink),true]] as [$link,$allowMtime]){
    try{B1165InstallCoordinator::sourceCssVersion($link,$cssPath,$allowMtime);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_CSS_VERSION','UNSUPPORTED_CSS_LINK_IS_REFUSED');
}
$version=$rc->getMethod('cssVersionFromFile');
$ok($version->invoke(null,__FILE__,'filemtime')===(string)filemtime(__FILE__),'CSS_SMOKE_VERSION_USES_ACTIVE_MTIME');
$ok($version->invoke(null,__FILE__.'.absent','202611141')==='202611141','CSS_ROLLBACK_VERSION_USES_PREDECESSOR_PIN');
try{$version->invoke(null,__FILE__.'.absent','filemtime');$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='CSS_VERSION_MTIME_UNAVAILABLE','CSS_SMOKE_REFUSES_MISSING_MTIME');
if(B1165Payload::STOREFRONT_DIGESTS!==[]){
    $path=array_key_first(B1165Payload::STOREFRONT_DIGESTS);
    try{B1165InstallCoordinator::verifyStorefrontPayload([$path=>'tampered']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path,'APPROVED_STOREFRONT_STILL_REFUSES_TAMPERED_BYTES');
}
echo 'B1165_HARDENING_TESTS_RUN=',$n,PHP_EOL,'B1165_HARDENING_TESTS=PASS',PHP_EOL;
