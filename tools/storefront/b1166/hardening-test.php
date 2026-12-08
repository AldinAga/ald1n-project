<?php
declare(strict_types=1);
/**
 * B1166 hardening tests, no CMS needed: php tools/storefront/b1166/hardening-test.php (prints B1166_HARDENING_TESTS=PASS, exit 0).
 *  1. applied() fails closed when a 'modified' change names a path the base layer does not list (it used to be dropped silently).
 *  2. requiredWindowSeconds() reserves one OPcache restart wait per probe EXECUTION a run can make: probeExecutions() = 6 + 2 x vendor groups (10 here), x restartRetries x restartWaitSeconds.
 *  3. The production restart bound is pinned: restartRetries=10, restartWaitSeconds=20 (2000 s over the ten executions). 3b: probeTargets() expects the partly installed tree
 *     (the groups up to the given one hold the payload, the later ones the old bytes); the rollback restores each vendor group staged and probes it before any hold or CLI check. 3c: one foreign target refuses
 *     the whole group in stageRestore() before any temp. 3d: the rollback probe follows the saved marks; the first change of a group saves its time first. 3e: the manual temp is an own temp.
 *  4. Report1134 of B1165 is the pinned chain predecessor (committed blob digest, state id, terminal PASS facts); the wrapper numbers the next report after 1134.
 *  5. No config file ships (SHIP_CONFIG empty). 5b: the vendor allowlist, vendor-ship.tsv = the 'V' steps, the lock pair, the order (new vendor files open A; composer.lock then
 *     installed.json close B), plan() refusing another vendor digest, pre or source. 5c: the staged tight-loop primitives (drift after staging, no clobber), Linux only.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164','b1165'=>'B1165'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1166InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1166_HARDENING_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$rc=new ReflectionClass(B1166InstallCoordinator::class);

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
$need=$rc->getMethod('requiredWindowSeconds');$need->setAccessible(true);$plan=$rc->getProperty('plan');$plan->setAccessible(true);$plan->setValue($probe,array_map(static fn(string $g):array=>['group'=>$g],array_values(array_unique(array_column(B1166Payload::STEPS,2)))));
$retries->setValue($probe,10);$wait->setValue($probe,0);$without=$need->invoke($probe,600);$wait->setValue($probe,20);$with=$need->invoke($probe,600);
$ok($without>1800,'WINDOW_ABOVE_THE_FLOOR:'.$without);
$ok(B1166InstallCoordinator::probeExecutions()===10,'TEN_PROBE_EXECUTIONS_6_PLUS_2x2_VENDOR_GROUPS:'.B1166InstallCoordinator::probeExecutions());
$ok($with-$without===2000,'WINDOW_COUNTS_TEN_RESTART_WAITS_10x10x20=2000:'.($with-$without));
$retries->setValue($probe,3);$wait->setValue($probe,7);$ok($need->invoke($probe,600)-$without===10*3*7,'WINDOW_FORMULA_FOLLOWS_THE_PROPERTIES');
$src=(string)file_get_contents(__DIR__.'/B1166InstallCoordinator.php');
$ok(substr_count($src,'$this->probeRun(')===7,'SEVEN_PROBE_CALL_SITES:'.substr_count($src,'$this->probeRun('));
// The invalidating probes pass the release-tree roots; a rollback ends with the login POST check before ROLLED_BACK; no OPcache reset anywhere.
$ok(str_contains($src,'B1166OverlayProbe::plan($this->state[\'id\'],$targets,$this->viewsDirectory(),null,$trees)')&&str_contains($src,'if($invalidate&&$part===0)'),'INVALIDATING_PROBES_NAME_THE_RELEASE_TREE');
$ok(str_contains($src,'$this->approvalReport(\'after-rollback\');$this->loginPostCheck(\'after-rollback\');')&&!str_contains($src,'opcache_reset'),'ROLLBACK_ENDS_WITH_THE_LOGIN_POST_CHECK_AND_NO_RESET');
$ok(str_contains($src,"(6+2*VENDOR_GROUPS)*OPCACHE_RESTART_WAIT(")&&preg_match('/[0-9]\*OPCACHE_RESTART_WAIT\(/',$src)===0,'THE_REPORTED_RULE_NAMES_THE_EXECUTION_COUNT');
// Every staged vendor group ends with the invalidating probe of the release tree (judged against the partly installed tree), before the pause, the liveness smoke or any other request.
$gw=strpos($src,'$this->probeRun(\'group-written-\'.$group,false,true,false,false,$group);');
$ok($gw!==false&&$gw>strpos($src,'private function finishStaged(')&&$gw<strpos($src,'private function stageRestore('),'EACH_VENDOR_GROUP_WRITE_ENDS_WITH_THE_TREE_INVALIDATION');
// The rollback mirrors it: each vendor group is staged (stageRestore) and, at the next group boundary, verified and probed (restoredGroup) BEFORE the hold or pause; the last group before the CLI checks.
$restoreSrc=substr($src,(int)strpos($src,'private function restore('),(int)strpos($src,'private function loginPostCheck(')-(int)strpos($src,'private function restore('));
$ok(str_contains($restoreSrc,'$staged=$this->stageRestore($key,$backup,$keepMigrations);')&&str_contains($restoreSrc,'B1166Files::commitReplace($t,$staged[$s[\'n\']],$s[\'payloadSHA256\'])')
    &&strpos($restoreSrc,'$this->restoredGroup($prev,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->hold(\'rollback-before-new-classes\'')
    &&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->refreshViews(true)')&&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->routesCheck(false)'),'THE_ROLLBACK_STAGES_EACH_VENDOR_GROUP_AND_PROBES_IT_BEFORE_ANY_HOLD_OR_CLI_CHECK');
$ok(str_contains($src,'$this->probeRun(\'rollback-restored-\'.$group,false,true,false,false,$through);')&&str_contains($src,'foreach(array_slice($order,0,$i) as $g){foreach($this->plan as $x)if($x[\'group\']===$g&&!in_array($this->classify($x)[\'state\'],[\'payload\',\'unchanged\'],true))break 2;$through=$g;}'),'THE_ROLLBACK_PROBE_EXPECTS_THE_EARLIER_GROUPS_INSTALLED_AS_FAR_AS_THEY_REALLY_ARE');
// 3b. probeTargets(): a synthetic three-step plan (A new, B two modified) under a temporary root; the expectation per group follows $through exactly.
$tmpRoot=sys_get_temp_dir().'/b1166-hardening-'.bin2hex(random_bytes(4));@mkdir($tmpRoot.'/apps/cms/current/v',0700,true);
$pt=$rc->newInstanceWithoutConstructor();foreach(['root'=>$tmpRoot,'state'=>[]] as $k=>$v){$pp=$rc->getProperty($k);$pp->setAccessible(true);$pp->setValue($pt,$v);}
$syn=[['n'=>1,'group'=>'A','kind'=>'new','path'=>'v/a.php','preSHA256'=>null,'payloadSHA256'=>'pa'],['n'=>2,'group'=>'B','kind'=>'modified','path'=>'v/b.php','preSHA256'=>'ob','payloadSHA256'=>'pb'],['n'=>3,'group'=>'B','kind'=>'modified','path'=>'v/c.php','preSHA256'=>'oc','payloadSHA256'=>'pc']];
$plan->setValue($pt,$syn);$targetsOf=$rc->getMethod('probeTargets');$targetsOf->setAccessible(true);
$exp=static fn(array $v):array=>array_values($v);
$ok($exp($targetsOf->invoke($pt,false,'A'))===['pa','ob','oc'],'PARTLY_INSTALLED_AFTER_A:'.json_encode($exp($targetsOf->invoke($pt,false,'A'))));
$ok($exp($targetsOf->invoke($pt,false,'B'))===['pa','pb','pc']&&$exp($targetsOf->invoke($pt,true))===['pa','pb','pc']&&$exp($targetsOf->invoke($pt,false))===[null,'ob','oc'],'THROUGH_THE_LAST_GROUP_IS_INSTALLED_NONE_IS_PRE');
try{$targetsOf->invoke($pt,false,'Z');$unknown=null;}catch(RuntimeException $e){$unknown=$e->getMessage();}$ok($unknown==='PROBE_GROUP_UNKNOWN','AN_UNKNOWN_GROUP_IS_REFUSED');
// 3c. stageRestore(): one foreign target refuses the WHOLE group before any temp is recorded (real digests: b holds the payload, c its old bytes; the control gets past the check and
// stops later at the missing backup record, which the synthetic run does not have).
$d=$tmpRoot.'/apps/cms/current/v';file_put_contents($d.'/b.php','new-b');file_put_contents($d.'/c.php','old-c');
$plan->setValue($pt,[['n'=>1,'group'=>'A','kind'=>'new','path'=>'v/a.php','preSHA256'=>null,'payloadSHA256'=>hash('sha256','new-a')],['n'=>2,'group'=>'B','kind'=>'modified','path'=>'v/b.php','preSHA256'=>hash('sha256','old-b'),'payloadSHA256'=>hash('sha256','new-b')],['n'=>3,'group'=>'B','kind'=>'modified','path'=>'v/c.php','preSHA256'=>hash('sha256','old-c'),'payloadSHA256'=>hash('sha256','new-c')]]);
$stageR=$rc->getMethod('stageRestore');$stageR->setAccessible(true);$stateP=$rc->getProperty('state');$stateP->setAccessible(true);
$err=static function(callable $f):string{try{$f();return 'NONE';}catch(Throwable $e){return $e->getMessage();}};
// The control's state write goes to a directory that does not exist (refused, nothing written anywhere).
$stateP->setValue($pt,['private'=>$tmpRoot.'/no-such-private']);$ctl=$err(static fn()=>$stageR->invoke($pt,'B',['files'=>[]],false));
$ok(!str_starts_with($ctl,'ROLLBACK_FOREIGN_')&&!is_dir($tmpRoot.'/no-such-private'),'STAGE_RESTORE_CONTROL_PASSES_THE_FOREIGN_CHECK:'.$ctl);
$stateP->setValue($pt,[]);file_put_contents($d.'/c.php','someone else');
$ok($err(static fn()=>$stageR->invoke($pt,'B',['files'=>[]],false))==='ROLLBACK_FOREIGN_CONTENT_NOT_OVERWRITTEN_3'&&!isset($stateP->getValue($pt)['temps']),'STAGE_RESTORE_REFUSES_THE_WHOLE_GROUP_FOR_ONE_FOREIGN_FILE_BEFORE_ANY_TEMP');
file_put_contents($d.'/a.php','someone else');$ok($err(static fn()=>$stageR->invoke($pt,'A',['files'=>[]],false))==='ROLLBACK_FOREIGN_NEW_FILE_NOT_REMOVED_1','STAGE_RESTORE_REFUSES_A_FOREIGN_NEW_FILE');
foreach(['a','b','c'] as $f)@unlink($d.'/'.$f.'.php');foreach(glob($d.'/.*')?:[] as $f)if(is_file($f))@unlink($f);
// 3d. A resumed rollback: the group probe is bound to the saved marks (touched, not yet probed), the first change of a group saves the change time before it happens, in both directions.
$ok(str_contains($src,'if(empty($this->state[\'rollbackTouched\'][$group])||!empty($this->state[\'rollbackProbed\'][$group]))return;')&&str_contains($src,'$this->state[\'rollbackProbed\'][$group]=true;$this->persist();$this->fault(\'ROLLBACK_GROUP_DONE_\'.$group);')
    &&strpos($restoreSrc,'if($changedInGroup===0&&$c[\'state\']===\'payload\')$this->rollbackTouched($key);')<strpos($restoreSrc,'B1166Files::commitReplace(')&&str_contains($src,'unset($this->state[\'rollbackTouched\'],$this->state[\'rollbackProbed\']'),'THE_ROLLBACK_PROBE_FOLLOWS_THE_SAVED_MARKS');
$ins=strpos($src,'if($s[\'n\']===array_key_first($staged))$this->changed();');$ok($ins!==false&&$ins<strpos($src,'B1166Files::commitNew($this->target($s)'),'THE_INSTALL_SAVES_THE_CHANGE_TIME_BEFORE_THE_FIRST_RENAME_OF_A_GROUP');
// 3f. Every rollback HOLD carries its own code in B1166_FINAL (the operator text keys on it); a group touched again needs its probe again; the manual block guards each mv and rm.
$ok(str_contains($src,'$this->final=\'HOLD_ROLLBACK_NOT_STARTED\';return 2;}')&&str_contains($src,'if(!$this->restoreAuto(\'OWNER_REQUESTED_ROLLBACK\')){$this->final=\'HOLD_ROLLBACK_INCOMPLETE\';return 2;}')&&str_contains($src,'$this->final=\'HOLD_RESUMED_ROLLBACK_NOT_STARTED\';return 2;}'),'EVERY_ROLLBACK_HOLD_SETS_ITS_FINAL_CODE');
$ok(str_contains($src,'$this->state[\'rollbackTouched\'][$group]=true;unset($this->state[\'rollbackProbed\'][$group]);'),'A_GROUP_TOUCHED_AGAIN_IS_PROBED_AGAIN');
$ok(str_contains($src,'$guard($t,[(string)$f[\'payload\'],(string)$f[\'sha256\']],false),\'mv -f -- \'')&&str_contains($src,'$act=[$guard($t,[(string)$f[\'payload\']],true),\'rm -f -- \''),'THE_MANUAL_BLOCK_GUARDS_EACH_MV_AND_RM');
// 3e. The manual block's temp is an own temp (removed first by the block, found by the gates and the cleanup), stable per target.
$mt=B1166InstallCoordinator::manualTempFor('/x/vendor/a/B.php');$ok(B1166Files::isOwnTemp($mt)&&dirname($mt)==='/x/vendor/a'&&$mt===B1166InstallCoordinator::manualTempFor('/x/vendor/a/B.php')&&$mt!==B1166InstallCoordinator::manualTempFor('/x/vendor/a/C.php'),'THE_MANUAL_TEMP_IS_AN_OWN_TEMP:'.$mt);
@rmdir($tmpRoot.'/apps/cms/current/v');@rmdir($tmpRoot.'/apps/cms/current');@rmdir($tmpRoot.'/apps/cms');@rmdir($tmpRoot.'/apps');@rmdir($tmpRoot);

// 2b. The class proof runs right before each guard group (CI run 46640228052): a proof class shipped in that group or later would always be the old file there.
$groupOf=[];foreach(B1166Payload::STEPS as $st)$groupOf[$st[0]]=$st[2];$firstGuard=B1166Payload::GUARDS===[]?'Z':min(array_keys(B1166Payload::GUARDS));
$late=array_filter(B1166Payload::PROOF_CLASSES,static fn(string $c):bool=>($groupOf['app/'.str_replace('\\','/',substr($c,4)).'.php']??'Z')>=$firstGuard);
// B1166 ships vendor bytes and composer.lock only: no guard group, so no proof class either.
$ok((B1166Payload::PROOF_CLASSES!==[]||B1166Payload::GUARDS===[])&&$late===[],'PROOF_CLASSES_ARE_INSTALLED_BEFORE_THE_FIRST_GUARD_GROUP:'.json_encode(array_values($late)));

// 3. The production defaults.
$ok($rc->getProperty('restartRetries')->getDefaultValue()===10,'DEFAULT_RESTART_RETRIES_10');
$ok($rc->getProperty('restartWaitSeconds')->getDefaultValue()===20,'DEFAULT_RESTART_WAIT_20');

// 4. The chain predecessor and the report number. Report1134 of B1165 is on main (17918c4a): the pins must be its committed blob digest and its state id, and it must be a terminal PASS.
$reports=glob(dirname(__DIR__,3).'/docs/operations/1134-B1165-INSTALLER-*.md')?:[];$ok(count($reports)===1,'REPORT1134_EXACTLY_ONCE');
$bytes=(string)file_get_contents($reports[0]);
$ok(B1166Payload::CHAIN_PINS_FILLED===true&&!str_contains($bytes,"\r")&&B1166InstallCoordinator::B1165_REPORT_SHA256===hash('sha256',$bytes)&&B1166InstallCoordinator::B1165_REPORT_SHA256==='4cddc5a1e556677e60846c3c5c90792373096ca84a9109aeb592072df8e3a635','REPORT1134_DIGEST_IS_THE_PIN');
$ok(B1166InstallCoordinator::B1165_STATE_ID==='99395a53992ef963c894909bb0b8c15d'&&str_contains($bytes,'.ald1n-b1165-state/'.B1166InstallCoordinator::B1165_STATE_ID.'/'),'REPORT1134_STATE_ID_IS_THE_PIN');
$ok(B1166InstallCoordinator::b1165Facts($bytes)===['final'=>B1166InstallCoordinator::B1165_PASS,'phase'=>'INSTALLED_PASS','exit'=>0],'REPORT1134_IS_A_TERMINAL_PASS');
$ok(preg_match(B1166InstallCoordinator::B1165_REPORT_PATTERN,basename($reports[0]))===1&&preg_match(B1166InstallCoordinator::B1165_REPORT_PATTERN,'1132-B1164-INSTALLER-20261205-120000.md')===0,'REPORT_PATTERN_IS_1134_B1165_ONLY');
$ok(B1166InstallCoordinator::B1162_ACCEPTED_PHASES===['ROLLED_BACK'],'B1162_ONLY_ROLLED_BACK');
$ok(str_contains((string)file_get_contents(__DIR__.'/operator-wrapper.sh'),'if($highest<1134)exit(2);'),'WRAPPER_NEEDS_REPORT_1134');

// 5. No config file ships in B1166 (the two of B1165 are in its layer now): the allowlist is empty and every config/, composer.json or .env path is refused, also the two B1165 ones with their old pins.
$sc=B1166InstallCoordinator::SHIP_CONFIG;
$ok($sc===[],'SHIP_CONFIG_IS_EMPTY');
foreach(['config/app.php','config/database.php','config/release.php','composer.json','.env','.env.example'] as $bad){$ok(B1166InstallCoordinator::configComposerEnv($bad),'CONFIG_PATH_RECOGNISED:'.$bad);$ok(!B1166InstallCoordinator::shippedConfig($bad,B1165InstallCoordinator::SHIP_CONFIG['config/database.php'],'modified')&&!B1166InstallCoordinator::shippedConfig($bad,B1165InstallCoordinator::SHIP_CONFIG['config/release.php'],'modified'),'CONFIG_PATH_NOT_SHIPPABLE:'.$bad);}
$ok(!B1166InstallCoordinator::configComposerEnv('composer.lock')&&!B1166InstallCoordinator::configComposerEnv('app/config/X.php'),'CONFIG_PATTERN_NOT_TOO_WIDE');
$ok(array_values(array_filter(B1166Payload::STEPS,static fn($st)=>B1166InstallCoordinator::configComposerEnv($st[0])))===[],'PAYLOAD_HAS_NO_CONFIG_STEP');
$ok(B1166InstallCoordinator::DIGESTS===B1166Payload::DIGESTS&&B1166InstallCoordinator::STEPS===B1166Payload::STEPS,'COORDINATOR_READS_THE_PAYLOAD');

// 5b. SHIP_VENDOR: the allowlist (vendor/laravel/framework/** and exactly vendor/composer/installed.json), the committed tsv and the generated steps are one and the same set.
foreach(['vendor/laravel/framework/src/Illuminate/Support/Str.php','vendor/laravel/framework/composer.json','vendor/laravel/framework/.agents/setup','vendor/composer/installed.json'] as $good)$ok(B1166InstallCoordinator::shippedVendor($good),'VENDOR_PATH_ALLOWED:'.$good);
foreach(['vendor/symfony/console/Application.php','vendor/composer/installed.php','vendor/composer/autoload_static.php','vendor/composer/autoload_classmap.php','vendor/autoload.php','vendor/laravel/framework/../../symfony/x.php','vendor/laravel/framework//src/x.php','vendor/laravel/frameworkx/a.php','vendor/laravel/framework/','vendor/laravel/framework/src/a b.php','vendor/laravel/framework/src/a.php'."\n",'/vendor/laravel/framework/a.php','app/Models/User.php'] as $bad)$ok(!B1166InstallCoordinator::shippedVendor($bad),'VENDOR_PATH_REFUSED:'.json_encode($bad));
$tsv=(string)file_get_contents(__DIR__.'/vendor-ship.tsv');
$ok(hash('sha256',$tsv)===B1166InstallCoordinator::VENDOR_SHIP_SHA256&&B1166InstallCoordinator::vendorShipTsv()===$tsv,'VENDOR_SHIP_TSV_IS_THE_PIN_AND_THE_STEPS');
$vs=array_values(array_filter(B1166Payload::STEPS,static fn($st)=>$st[3]==='V'));$vsNew=array_values(array_filter($vs,static fn($st)=>$st[1]==='new'));
$ok(count($vs)===125&&count($vsNew)===14&&B1166InstallCoordinator::VENDOR_SHIP_FILES===125&&B1166InstallCoordinator::VENDOR_SHIP_NEW===14,'VENDOR_SHIP_COUNTS_125_14');
$ok(array_unique(array_map(static fn($st)=>$st[2],$vsNew))===['A']&&array_slice(B1166Payload::STEPS,0,14)===$vsNew,'VENDOR_NEW_FILES_OPEN_GROUP_A');
$last2=array_slice(B1166Payload::STEPS,-2);
$ok($last2===[['composer.lock','modified','B','M'],['vendor/composer/installed.json','modified','B','V']],'COMPOSER_LOCK_THEN_INSTALLED_JSON_ARE_LAST:'.json_encode($last2));
$ok(B1166Payload::DIGESTS['composer.lock']===B1166InstallCoordinator::VENDOR_SHIP_LOCK&&B1166InstallCoordinator::VENDOR_SHIP_LOCK===['24591d62d0b669f1521fc435b5fb3cb3e9136d87882a61a552449f045a97ef5f','aa29a0979a0e4f3d1859080fb4f44511e9c5c8385dcd7cbe4fcf60a5a1007414'],'COMPOSER_LOCK_IS_THE_PINNED_PAIR');
$ok(B1166Payload::DIGESTS['vendor/composer/installed.json'][0]===B1161InstallCoordinator::HOST_STATE['vendor/composer/installed.json'][1],'INSTALLED_JSON_PRE_IS_THE_B1161_HOST_PIN');
$ok(!isset(B1166Payload::DIGESTS['vendor/composer/installed.php'])&&!isset(B1166Payload::DIGESTS['vendor/composer/autoload_classmap.php'])&&!isset(B1166Payload::DIGESTS['vendor/composer/autoload_static.php']),'STALE_COMPOSER_FILES_ARE_NOT_SHIPPED');
$ok(B1166Payload::TREE_FILES_BEFORE===8672&&B1166Payload::TREE_FILES_AFTER===8686&&B1166Payload::FILES===126&&B1166Payload::NEW_FILES===14&&B1166Payload::GUARDS===[]&&B1166Payload::NEW_MIGRATIONS===[],'TREE_8672_TO_8686_126_FILES_NO_GUARD_NO_MIGRATION');
// A tampered digest or an extra vendor row changes the tsv the steps stand for, so plan() refuses it.
$tStepsDig=B1166Payload::DIGESTS;$tStepsDig['vendor/laravel/framework/composer.json'][1]=str_repeat('e',64);
$ok(hash('sha256',B1166InstallCoordinator::vendorShipTsv(B1166Payload::STEPS,$tStepsDig))!==B1166InstallCoordinator::VENDOR_SHIP_SHA256,'TAMPERED_VENDOR_DIGEST_CHANGES_THE_TSV');
$tSteps=B1166Payload::STEPS;$tSteps[]=['vendor/laravel/framework/src/Extra.php','new','A','V'];$tStepsDig['vendor/laravel/framework/src/Extra.php']=[null,str_repeat('e',64)];
$ok(hash('sha256',B1166InstallCoordinator::vendorShipTsv($tSteps,B1166Payload::DIGESTS+['vendor/laravel/framework/src/Extra.php'=>[null,str_repeat('e',64)]]))!==B1166InstallCoordinator::VENDOR_SHIP_SHA256,'EXTRA_VENDOR_ROW_CHANGES_THE_TSV');
// plan(): the static checks pass (the first refusal is the empty package), the right package is accepted, a package with one other vendor digest or pre is refused.
$planOf=static function(array $pkg):string{try{return 'OK:'.count(B1166InstallCoordinator::plan($pkg,'/incoming'));}catch(RuntimeException $e){return $e->getMessage();}};
$ok(($pe=$planOf([]))==='OVERLAY_PLAN_SCOPE','PLAN_STATIC_CHECKS_PASS:'.$pe);
$pkg=['sourceCommit'=>B1166Payload::SOURCE_COMMIT,'baseCommit'=>B1166Payload::BASE_COMMIT,'overlay'=>[]];
foreach(B1166Payload::STEPS as $i=>[$p,$k,$g,$sk])$pkg['overlay'][]=['path'=>$p,'kind'=>$k,'group'=>$g,'source'=>$sk==='V'?'VENDOR_SHIP_'.B1166InstallCoordinator::VENDOR_SHIP_SHA256:B1166Payload::SOURCE_COMMIT,'payload'=>sprintf('b1166-payload-%03d.bin',$i+1),'payloadSHA256'=>B1166Payload::DIGESTS[$p][1],'preSHA256'=>B1166Payload::DIGESTS[$p][0],'size'=>1];
$ok($planOf($pkg)==='OK:126','PLAN_ACCEPTS_THE_GENERATED_PACKAGE');
$vi=array_search('vendor/laravel/framework/composer.json',array_column(B1166Payload::STEPS,0),true);
$bad=$pkg;$bad['overlay'][$vi]['payloadSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE','PLAN_REFUSES_ANOTHER_VENDOR_PAYLOAD');
$bad=$pkg;$bad['overlay'][$vi]['preSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE','PLAN_REFUSES_ANOTHER_VENDOR_PRE');
$bad=$pkg;$bad['overlay'][$vi]['source']=B1166Payload::SOURCE_COMMIT;$ok($planOf($bad)==='OVERLAY_PLAN_ENTRY','PLAN_REFUSES_A_VENDOR_STEP_WITH_THE_GIT_SOURCE');

// 5c. The staged tight-loop primitives: stage writes nothing visible, commit refuses a target that drifted after staging and a name that appeared, and never clobbers.
// POSIX modes and hard links: CI (Linux) runs this part; a Windows checkout skips it and says so.
if(PHP_OS_FAMILY==='Windows')fwrite(STDERR,'NOTE 5c skipped on Windows (POSIX file modes)'.PHP_EOL);else{
$tmpd=sys_get_temp_dir().'/b1166-hardening-'.bin2hex(random_bytes(6));mkdir($tmpd,0700);$tf=$tmpd.'/A.php';file_put_contents($tf,'old');$gid=(int)stat($tf)['gid'];
$temp=B1166Files::tempFor($tf);B1166Files::stageReplace($tf,'new',0644,$gid,$temp,hash('sha256','old'));
$ok(file_get_contents($tf)==='old'&&file_get_contents($temp)==='new','STAGE_REPLACE_CHANGES_NOTHING_VISIBLE');
file_put_contents($tf,'drift');try{B1166Files::commitReplace($tf,$temp,hash('sha256','old'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_TARGET_CHANGED_BEFORE_RENAME'&&file_get_contents($tf)==='drift','COMMIT_REPLACE_REFUSES_DRIFT_AFTER_STAGING');
file_put_contents($tf,'old');$r=B1166Files::commitReplace($tf,$temp,hash('sha256','old'));$ok(($r['op']??null)==='RENAME_OVER_STAGED'&&file_get_contents($tf)==='new'&&!file_exists($temp),'COMMIT_REPLACE_POSITIVE_CONTROL');
$nf=$tmpd.'/N.php';$temp=B1166Files::tempFor($nf);B1166Files::stageNew($nf,'fresh',0644,$temp,$gid);$ok(!file_exists($nf),'STAGE_NEW_CREATES_NOTHING_VISIBLE');
file_put_contents($nf,'someone');try{B1166Files::commitNew($nf,$temp,hash('sha256','fresh'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_NEW_TARGET_EXISTS'&&file_get_contents($nf)==='someone','COMMIT_NEW_NEVER_CLOBBERS');
unlink($nf);$r=B1166Files::commitNew($nf,$temp,hash('sha256','fresh'));$ok(($r['op']??null)==='LINK_NEW_STAGED'&&file_get_contents($nf)==='fresh'&&!file_exists($temp),'COMMIT_NEW_POSITIVE_CONTROL');
try{B1166Files::stageNew($nf,'x',0644,B1166Files::tempFor($nf),$gid);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_NEW_TARGET_EXISTS','STAGE_NEW_REFUSES_AN_EXISTING_TARGET');
try{B1166Files::commitReplace($tf,$tmpd.'/not-own.tmp',hash('sha256','new'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_REPLACE_SCOPE','COMMIT_REPLACE_ONLY_OWN_TEMPS');
foreach(scandir($tmpd) as $x)if($x!=='.'&&$x!=='..')unlink($tmpd.'/'.$x);rmdir($tmpd);}

// 6. The packer accepts the exact mtime link, and the smoke resolves it to a numeric version from the active file.
$cssPath=B1166InstallCoordinator::CSS_PATH;
$staticLink='<link rel="stylesheet" href="{{ \''.$cssPath.'?v=202611141\' }}">';
$mtimeLink='<link rel="stylesheet" href="'.$cssPath.'?v={{ @filemtime(public_path(\''.ltrim($cssPath,'/').'\')) ?: config(\'app.version\') }}">';
$ok(method_exists(B1166InstallCoordinator::class,'sourceCssVersion'),'PR332_CSS_VERSION_CONTRACT_MISSING');
$ok(B1166InstallCoordinator::sourceCssVersion($staticLink,$cssPath)==='202611141','PREDECESSOR_CSS_VERSION_IS_STATIC');
$ok(B1166InstallCoordinator::sourceCssVersion($mtimeLink,$cssPath,true)==='filemtime','APPROVED_CSS_VERSION_USES_FILE_MTIME');
foreach([['',true],[$mtimeLink,false],[$mtimeLink.$staticLink,true],[str_replace('public_path','base_path',$mtimeLink),true],[str_replace('app.version','app.name',$mtimeLink),true]] as [$link,$allowMtime]){
    try{B1166InstallCoordinator::sourceCssVersion($link,$cssPath,$allowMtime);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_CSS_VERSION','UNSUPPORTED_CSS_LINK_IS_REFUSED');
}
$version=$rc->getMethod('cssVersionFromFile');
$ok($version->invoke(null,__FILE__,'filemtime')===(string)filemtime(__FILE__),'CSS_SMOKE_VERSION_USES_ACTIVE_MTIME');
$ok($version->invoke(null,__FILE__.'.absent','202611141')==='202611141','CSS_ROLLBACK_VERSION_USES_PREDECESSOR_PIN');
try{$version->invoke(null,__FILE__.'.absent','filemtime');$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='CSS_VERSION_MTIME_UNAVAILABLE','CSS_SMOKE_REFUSES_MISSING_MTIME');
if(B1166Payload::STOREFRONT_DIGESTS!==[]){
    $path=array_key_first(B1166Payload::STOREFRONT_DIGESTS);
    try{B1166InstallCoordinator::verifyStorefrontPayload([$path=>'tampered']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path,'APPROVED_STOREFRONT_STILL_REFUSES_TAMPERED_BYTES');
}
echo 'B1166_HARDENING_TESTS_RUN=',$n,PHP_EOL,'B1166_HARDENING_TESTS=PASS',PHP_EOL;
