<?php
declare(strict_types=1);
/**
 * B1170 hardening tests, no CMS needed: php tools/storefront/b1170/hardening-test.php (prints B1170_HARDENING_TESTS=PASS, exit 0).
 *  1. applied() fails closed when a 'modified' change names a path the base layer does not list (it used to be dropped silently).
 *  2. requiredWindowSeconds() reserves one OPcache restart wait per probe EXECUTION a run can make: probeExecutions() = 6 + 2 x vendor groups (6 here: B1170 ships no vendor group), x restartRetries x restartWaitSeconds.
 *  3. The production restart bound is pinned: restartRetries=10, restartWaitSeconds=20 (1200 s over the six executions). 3b: probeTargets() expects the partly installed tree
 *     (the groups up to the given one hold the payload, the later ones the old bytes); the rollback restores each vendor group staged and probes it before any hold or CLI check. 3c: one foreign target refuses
 *     the whole group in stageRestore() before any temp. 3d: the rollback probe follows the saved marks; the first change of a group saves its time first. 3e: the manual temp is an own temp.
 *  4. Report1138 of B1169 is the pinned chain predecessor (committed blob digest, state id, terminal PASS facts); the wrapper numbers the next report after 1138.
 *  5. Exactly one config file ships (SHIP_CONFIG: config/public_storefront.php with its pinned digests). 5b: the vendor allowlist is empty (no vendor path, no composer.lock, header-only tsv pin), plan() refuses a vendor step
 *     or other config bytes, the counts 8692 to 8694 and 7 files. 5c: the staged tight-loop primitives (drift after staging, no clobber), Linux only.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164','b1165'=>'B1165','b1166'=>'B1166','b1168'=>'B1168','b1169'=>'B1169'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1170InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1170_HARDENING_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$rc=new ReflectionClass(B1170InstallCoordinator::class);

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
$need=$rc->getMethod('requiredWindowSeconds');$need->setAccessible(true);$plan=$rc->getProperty('plan');$plan->setAccessible(true);$plan->setValue($probe,array_map(static fn(string $g):array=>['group'=>$g],array_values(array_unique(array_column(B1170Payload::STEPS,2)))));
$retries->setValue($probe,10);$wait->setValue($probe,0);$without=$need->invoke($probe,600);$wait->setValue($probe,20);$with=$need->invoke($probe,600);
$ok($without>1800,'WINDOW_ABOVE_THE_FLOOR:'.$without);
$ok(B1170InstallCoordinator::probeExecutions()===6,'SIX_PROBE_EXECUTIONS_6_PLUS_2x0_VENDOR_GROUPS:'.B1170InstallCoordinator::probeExecutions());
$ok($with-$without===1200,'WINDOW_COUNTS_SIX_RESTART_WAITS_6x10x20=1200:'.($with-$without));
$retries->setValue($probe,3);$wait->setValue($probe,7);$ok($need->invoke($probe,600)-$without===6*3*7,'WINDOW_FORMULA_FOLLOWS_THE_PROPERTIES');
$src=(string)file_get_contents(__DIR__.'/B1170InstallCoordinator.php');
$ok(substr_count($src,'$this->probeRun(')===7,'SEVEN_PROBE_CALL_SITES:'.substr_count($src,'$this->probeRun('));
// The invalidating probes pass the release-tree roots; a rollback ends with the login POST check before ROLLED_BACK; no OPcache reset anywhere.
$ok(str_contains($src,'B1170OverlayProbe::plan($this->state[\'id\'],$targets,$this->viewsDirectory(),null,$trees)')&&str_contains($src,'if($invalidate&&$part===0)'),'INVALIDATING_PROBES_NAME_THE_RELEASE_TREE');
$ok(str_contains($src,'$this->approvalReport(\'after-rollback\');$this->loginPostCheck(\'after-rollback\');')&&!str_contains($src,'opcache_reset'),'ROLLBACK_ENDS_WITH_THE_LOGIN_POST_CHECK_AND_NO_RESET');
$ok(str_contains($src,"(6+2*VENDOR_GROUPS)*OPCACHE_RESTART_WAIT(")&&preg_match('/[0-9]\*OPCACHE_RESTART_WAIT\(/',$src)===0,'THE_REPORTED_RULE_NAMES_THE_EXECUTION_COUNT');
// Every staged vendor group ends with the invalidating probe of the release tree (judged against the partly installed tree), before the pause, the liveness smoke or any other request.
$gw=strpos($src,'$this->probeRun(\'group-written-\'.$group,false,true,false,false,$group);');
$ok($gw!==false&&$gw>strpos($src,'private function finishStaged(')&&$gw<strpos($src,'private function stageRestore('),'EACH_VENDOR_GROUP_WRITE_ENDS_WITH_THE_TREE_INVALIDATION');
// The rollback mirrors it: each vendor group is staged (stageRestore) and, at the next group boundary, verified and probed (restoredGroup) BEFORE the hold or pause; the last group before the CLI checks.
$restoreSrc=substr($src,(int)strpos($src,'private function restore('),(int)strpos($src,'private function loginPostCheck(')-(int)strpos($src,'private function restore('));
$ok(str_contains($restoreSrc,'$staged=$this->stageRestore($key,$backup,$keepMigrations);')&&str_contains($restoreSrc,'B1170Files::commitReplace($t,$staged[$s[\'n\']],$s[\'payloadSHA256\'])')
    &&strpos($restoreSrc,'$this->restoredGroup($prev,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->hold(\'rollback-before-new-classes\'')
    &&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->refreshViews(true)')&&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->routesCheck(false)'),'THE_ROLLBACK_STAGES_EACH_VENDOR_GROUP_AND_PROBES_IT_BEFORE_ANY_HOLD_OR_CLI_CHECK');
$ok(str_contains($src,'$this->probeRun(\'rollback-restored-\'.$group,false,true,false,false,$through);')&&str_contains($src,'foreach(array_slice($order,0,$i) as $g){foreach($this->plan as $x)if($x[\'group\']===$g&&!in_array($this->classify($x)[\'state\'],[\'payload\',\'unchanged\'],true))break 2;$through=$g;}'),'THE_ROLLBACK_PROBE_EXPECTS_THE_EARLIER_GROUPS_INSTALLED_AS_FAR_AS_THEY_REALLY_ARE');
// 3b. probeTargets(): a synthetic three-step plan (A new, B two modified) under a temporary root; the expectation per group follows $through exactly.
$tmpRoot=sys_get_temp_dir().'/b1170-hardening-'.bin2hex(random_bytes(4));@mkdir($tmpRoot.'/apps/cms/current/v',0700,true);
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
    &&strpos($restoreSrc,'if($changedInGroup===0&&$c[\'state\']===\'payload\')$this->rollbackTouched($key);')<strpos($restoreSrc,'B1170Files::commitReplace(')&&str_contains($src,'unset($this->state[\'rollbackTouched\'],$this->state[\'rollbackProbed\']'),'THE_ROLLBACK_PROBE_FOLLOWS_THE_SAVED_MARKS');
$ins=strpos($src,'if($s[\'n\']===array_key_first($staged))$this->changed();');$ok($ins!==false&&$ins<strpos($src,'B1170Files::commitNew($this->target($s)'),'THE_INSTALL_SAVES_THE_CHANGE_TIME_BEFORE_THE_FIRST_RENAME_OF_A_GROUP');
// 3f. Every rollback HOLD carries its own code in B1170_FINAL (the operator text keys on it); a group touched again needs its probe again; the manual block guards each mv and rm.
$ok(str_contains($src,'$this->final=\'HOLD_ROLLBACK_NOT_STARTED\';return 2;}')&&str_contains($src,'if(!$this->restoreAuto(\'OWNER_REQUESTED_ROLLBACK\')){$this->final=\'HOLD_ROLLBACK_INCOMPLETE\';return 2;}')&&str_contains($src,'$this->final=\'HOLD_RESUMED_ROLLBACK_NOT_STARTED\';return 2;}'),'EVERY_ROLLBACK_HOLD_SETS_ITS_FINAL_CODE');
$ok(str_contains($src,'$this->state[\'rollbackTouched\'][$group]=true;unset($this->state[\'rollbackProbed\'][$group]);'),'A_GROUP_TOUCHED_AGAIN_IS_PROBED_AGAIN');
$ok(str_contains($src,'$guard($t,[(string)$f[\'payload\'],(string)$f[\'sha256\']],false),\'mv -f -- \'')&&str_contains($src,'$act=[$guard($t,[(string)$f[\'payload\']],true),\'rm -f -- \''),'THE_MANUAL_BLOCK_GUARDS_EACH_MV_AND_RM');
// 3e. The manual block's temp is an own temp (removed first by the block, found by the gates and the cleanup), stable per target.
$mt=B1170InstallCoordinator::manualTempFor('/x/vendor/a/B.php');$ok(B1170Files::isOwnTemp($mt)&&dirname($mt)==='/x/vendor/a'&&$mt===B1170InstallCoordinator::manualTempFor('/x/vendor/a/B.php')&&$mt!==B1170InstallCoordinator::manualTempFor('/x/vendor/a/C.php'),'THE_MANUAL_TEMP_IS_AN_OWN_TEMP:'.$mt);
@rmdir($tmpRoot.'/apps/cms/current/v');@rmdir($tmpRoot.'/apps/cms/current');@rmdir($tmpRoot.'/apps/cms');@rmdir($tmpRoot.'/apps');@rmdir($tmpRoot);

// 2b. The class proof runs right before each guard group (CI run 46640228052): a proof class shipped in that group or later would always be the old file there.
$groupOf=[];foreach(B1170Payload::STEPS as $st)$groupOf[$st[0]]=$st[2];$firstGuard=B1170Payload::GUARDS===[]?'Z':min(array_keys(B1170Payload::GUARDS));
$late=array_filter(B1170Payload::PROOF_CLASSES,static fn(string $c):bool=>($groupOf['app/'.str_replace('\\','/',substr($c,4)).'.php']??'Z')>=$firstGuard);
// B1170 has two guard groups (D provider, E routes): the proof classes are installed in earlier groups, before the first guard.
$ok((B1170Payload::PROOF_CLASSES!==[]||B1170Payload::GUARDS===[])&&$late===[],'PROOF_CLASSES_ARE_INSTALLED_BEFORE_THE_FIRST_GUARD_GROUP:'.json_encode(array_values($late)));

// 3. The production defaults.
$ok($rc->getProperty('restartRetries')->getDefaultValue()===10,'DEFAULT_RESTART_RETRIES_10');
$ok($rc->getProperty('restartWaitSeconds')->getDefaultValue()===20,'DEFAULT_RESTART_WAIT_20');

// 4. The chain predecessor and the report number. Report1138 of B1169 is committed with this rollout: the pins must be its committed blob digest and its state id, and it must be a terminal PASS.
$reports=glob(dirname(__DIR__,3).'/docs/operations/1138-B1169-INSTALLER-*.md')?:[];$ok(count($reports)===1,'REPORT1138_EXACTLY_ONCE');
$bytes=(string)file_get_contents($reports[0]);
$ok(B1170Payload::CHAIN_PINS_FILLED===true&&!str_contains($bytes,"\r")&&B1170InstallCoordinator::B1169_REPORT_SHA256===hash('sha256',$bytes)&&B1170InstallCoordinator::B1169_REPORT_SHA256==='bd307f2990967d8b388a82204ba00d8ca26e7004c0b157bfe3775884107f2ae6','REPORT1138_DIGEST_IS_THE_PIN');
$ok(B1170InstallCoordinator::B1169_STATE_ID==='44a05b474bcb684dfc91d467ca918748'&&str_contains($bytes,'.ald1n-b1169-state/'.B1170InstallCoordinator::B1169_STATE_ID.'/'),'REPORT1138_STATE_ID_IS_THE_PIN');
$ok(B1170InstallCoordinator::b1169Facts($bytes)===['final'=>B1170InstallCoordinator::B1169_PASS,'phase'=>'INSTALLED_PASS','exit'=>0],'REPORT1138_IS_A_TERMINAL_PASS');
$ok(preg_match(B1170InstallCoordinator::B1169_REPORT_PATTERN,basename($reports[0]))===1&&preg_match(B1170InstallCoordinator::B1169_REPORT_PATTERN,'1136-B1168-INSTALLER-20261210-091809.md')===0,'REPORT_PATTERN_IS_1138_B1169_ONLY');
$ok(B1170InstallCoordinator::B1162_ACCEPTED_PHASES===['ROLLED_BACK'],'B1162_ONLY_ROLLED_BACK');
$ok(str_contains((string)file_get_contents(__DIR__.'/operator-wrapper.sh'),'if($highest<1138)exit(2);'),'WRAPPER_NEEDS_REPORT_1138');
// The report of the previous layer is not accepted as the chain predecessor, and a changed byte breaks the pin.
$ok(B1170InstallCoordinator::B1169_REPORT_SHA256!==hash('sha256',$bytes."\n"),'ONE_EXTRA_BYTE_BREAKS_THE_REPORT_PIN');
try{B1170InstallCoordinator::b1169Facts(str_replace('B1169_PHASE="INSTALLED_PASS"','B1169_PHASE="HOLD"',$bytes));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1169_REPORT_NOT_TERMINAL_PASS','A_REPORT_WITHOUT_THE_TERMINAL_PASS_IS_REFUSED');
// 5. B1170 ships exactly ONE config file, config/services.php, with its pinned pre and post digests (the B1165 ones are in its layer now): every other config/, composer.json or .env path stays refused.
$sc=B1170InstallCoordinator::SHIP_CONFIG;$one='config/services.php';
$ok(array_keys($sc)===[$one],'SHIP_CONFIG_IS_EXACTLY_THE_ONE_FILE');
$ok($sc[$one]===['f2fb1211dea21054e705bd54f866eacd6bb3daae4831e22b00fc9faa3a91b868','1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8']&&$sc[$one][0]!==B1170InstallCoordinator::CONFIG_SHA,'SHIP_CONFIG_DIGESTS_ARE_THE_PINNED_ONES');
$ok(B1170InstallCoordinator::configComposerEnv($one)&&B1170InstallCoordinator::shippedConfig($one,$sc[$one],'modified')&&B1170Payload::DIGESTS[$one]===$sc[$one],'THE_ONE_CONFIG_IS_SHIPPABLE_WITH_ITS_PINNED_DIGESTS');
$ok(!B1170InstallCoordinator::shippedConfig($one,[$sc[$one][0],str_repeat('e',64)],'modified')&&!B1170InstallCoordinator::shippedConfig($one,[str_repeat('e',64),$sc[$one][1]],'modified')&&!B1170InstallCoordinator::shippedConfig($one,$sc[$one],'new')&&!B1170InstallCoordinator::shippedConfig($one,null,'modified'),'THE_ONE_CONFIG_IS_REFUSED_WITH_OTHER_DIGESTS_OR_KIND');
foreach(['config/app.php','config/database.php','config/release.php','composer.json','.env','.env.example'] as $bad){$ok(B1170InstallCoordinator::configComposerEnv($bad),'CONFIG_PATH_RECOGNISED:'.$bad);$ok(!B1170InstallCoordinator::shippedConfig($bad,$sc[$one],'modified')&&!B1170InstallCoordinator::shippedConfig($bad,B1165InstallCoordinator::SHIP_CONFIG['config/database.php'],'modified')&&!B1170InstallCoordinator::shippedConfig($bad,B1165InstallCoordinator::SHIP_CONFIG['config/release.php'],'modified'),'CONFIG_PATH_NOT_SHIPPABLE:'.$bad);}
$ok(!B1170InstallCoordinator::configComposerEnv('composer.lock')&&!B1170InstallCoordinator::configComposerEnv('app/config/X.php'),'CONFIG_PATTERN_NOT_TOO_WIDE');
$cfgSteps=array_values(array_filter(B1170Payload::STEPS,static fn($st)=>B1170InstallCoordinator::configComposerEnv($st[0])));
$ok(count($cfgSteps)===1&&$cfgSteps[0][0]===$one&&$cfgSteps[0][1]==='modified','PAYLOAD_HAS_EXACTLY_ONE_CONFIG_STEP');
$ok(B1170InstallCoordinator::DIGESTS===B1170Payload::DIGESTS&&B1170InstallCoordinator::STEPS===B1170Payload::STEPS,'COORDINATOR_READS_THE_PAYLOAD');

// 5b. The vendor allowlist is EMPTY: no vendor path (also none of the B1168 ones) and no composer.lock ships; the vendor ship tsv of B1168 does not exist here, VENDOR_SHIP_SHA256 is the digest of the header-only tsv.
foreach(['vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php','vendor/spomky-labs/cbor-php/src/Diagnostic/Type.php','vendor/spomky-labs/pki-framework/composer.json','vendor/composer/installed.json','vendor/symfony/console/Application.php','vendor/laravel/framework/composer.json','vendor/composer/installed.php','vendor/autoload.php','vendor/web-auth/webauthn-lib/../../symfony/x.php','/vendor/web-auth/webauthn-lib/a.php','app/Models/User.php','composer.lock'] as $bad)$ok(!B1170InstallCoordinator::shippedVendor($bad),'VENDOR_PATH_REFUSED:'.json_encode($bad));
$tsv=B1170InstallCoordinator::vendorShipTsv();
$ok(hash('sha256',$tsv)===B1170InstallCoordinator::VENDOR_SHIP_SHA256&&substr_count($tsv,"\n")===1&&!is_file(__DIR__.'/vendor-ship.tsv'),'VENDOR_SHIP_TSV_IS_THE_HEADER_ONLY_PIN');
$ok(B1170InstallCoordinator::VENDOR_SHIP_FILES===0&&B1170InstallCoordinator::VENDOR_SHIP_NEW===0&&B1170InstallCoordinator::VENDOR_SHIP_LOCK===[],'VENDOR_SHIP_COUNTS_ARE_ZERO');
$ok(array_values(array_filter(B1170Payload::STEPS,static fn($st)=>$st[3]==='V'||str_starts_with($st[0],'vendor/')||$st[0]==='composer.lock'))===[]&&!isset(B1170Payload::DIGESTS['composer.lock']),'NO_VENDOR_STEP_AND_NO_COMPOSER_LOCK');
$ok(B1170Payload::TREE_FILES_BEFORE===8694&&B1170Payload::TREE_FILES_AFTER===8696&&B1170Payload::FILES===5&&B1170Payload::NEW_FILES===2&&B1170Payload::MODIFIED_FILES===3&&array_keys(B1170Payload::GUARDS)===['D','E']&&B1170Payload::NEW_MIGRATIONS===[]&&B1170Payload::HOST_STATE===[],'TREE_8694_TO_8696_5_FILES_PROVIDER_AND_ROUTES_GUARDS_NO_MIGRATION');
$ok(B1170InstallCoordinator::B1169_TREE_FILES===8694&&B1170InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1170InstallCoordinator::B1169_FILES===7&&B1169InstallCoordinator::installedTreeFiles()===8694&&B1169InstallCoordinator::SOURCE_COMMIT===B1170InstallCoordinator::BASE_COMMIT&&B1170InstallCoordinator::B1168_TREE_FILES===8692&&B1170InstallCoordinator::B1168_HOST_TREE_FILES===8686&&B1170InstallCoordinator::B1168_FILES===129&&B1168InstallCoordinator::installedTreeFiles()===8692&&B1168InstallCoordinator::SOURCE_COMMIT===B1170InstallCoordinator::B1169_BASE_COMMIT,'THE_B1169_AND_B1168_LAYERS_ARE_THE_PINNED_ONES');
// An extra vendor row (a 'V' step) changes the tsv the steps stand for, so it can never equal the pin.
$tSteps=B1170Payload::STEPS;$tSteps[]=['vendor/web-auth/webauthn-lib/src/Extra.php','new','A','V'];
$ok(hash('sha256',B1170InstallCoordinator::vendorShipTsv($tSteps,B1170Payload::DIGESTS+['vendor/web-auth/webauthn-lib/src/Extra.php'=>[null,str_repeat('e',64)]]))!==B1170InstallCoordinator::VENDOR_SHIP_SHA256,'EXTRA_VENDOR_ROW_CHANGES_THE_TSV');
// plan(): the static checks pass (the first refusal is the empty package), the right package is accepted, other digests, a vendor step and a config step with other bytes are refused.
$planOf=static function(array $pkg):string{try{return 'OK:'.count(B1170InstallCoordinator::plan($pkg,'/incoming'));}catch(RuntimeException $e){return $e->getMessage();}};
$ok(($pe=$planOf([]))==='OVERLAY_PLAN_SCOPE','PLAN_STATIC_CHECKS_PASS:'.$pe);
$pkg=['sourceCommit'=>B1170Payload::SOURCE_COMMIT,'baseCommit'=>B1170Payload::BASE_COMMIT,'overlay'=>[]];
foreach(B1170Payload::STEPS as $i=>[$p,$k,$g,$sk])$pkg['overlay'][]=['path'=>$p,'kind'=>$k,'group'=>$g,'source'=>B1170Payload::SOURCE_COMMIT,'payload'=>sprintf('b1170-payload-%03d.bin',$i+1),'payloadSHA256'=>B1170Payload::DIGESTS[$p][1],'preSHA256'=>B1170Payload::DIGESTS[$p][0],'size'=>1];
$ok($planOf($pkg)==='OK:5','PLAN_ACCEPTS_THE_GENERATED_PACKAGE');
$ci=array_search($one,array_column(B1170Payload::STEPS,0),true);
$bad=$pkg;$bad['overlay'][$ci]['payloadSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE','PLAN_REFUSES_OTHER_CONFIG_BYTES');
$bad=$pkg;$bad['overlay'][$ci]['preSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE','PLAN_REFUSES_OTHER_CONFIG_PRE');
$bad=$pkg;$bad['overlay'][$ci]['kind']='new';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_THE_CONFIG_AS_A_NEW_FILE:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][2]['path']='vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_VENDOR_PATH:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][2]['source']='VENDOR_SHIP_'.B1170InstallCoordinator::VENDOR_SHIP_SHA256;$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_VENDOR_SOURCE:'.$planOf($bad));

// 5c. The staged tight-loop primitives: stage writes nothing visible, commit refuses a target that drifted after staging and a name that appeared, and never clobbers.
// POSIX modes and hard links: CI (Linux) runs this part; a Windows checkout skips it and says so.
if(PHP_OS_FAMILY==='Windows')fwrite(STDERR,'NOTE 5c skipped on Windows (POSIX file modes)'.PHP_EOL);else{
$tmpd=sys_get_temp_dir().'/b1170-hardening-'.bin2hex(random_bytes(6));mkdir($tmpd,0700);$tf=$tmpd.'/A.php';file_put_contents($tf,'old');$gid=(int)stat($tf)['gid'];
$temp=B1170Files::tempFor($tf);B1170Files::stageReplace($tf,'new',0644,$gid,$temp,hash('sha256','old'));
$ok(file_get_contents($tf)==='old'&&file_get_contents($temp)==='new','STAGE_REPLACE_CHANGES_NOTHING_VISIBLE');
file_put_contents($tf,'drift');try{B1170Files::commitReplace($tf,$temp,hash('sha256','old'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_TARGET_CHANGED_BEFORE_RENAME'&&file_get_contents($tf)==='drift','COMMIT_REPLACE_REFUSES_DRIFT_AFTER_STAGING');
file_put_contents($tf,'old');$r=B1170Files::commitReplace($tf,$temp,hash('sha256','old'));$ok(($r['op']??null)==='RENAME_OVER_STAGED'&&file_get_contents($tf)==='new'&&!file_exists($temp),'COMMIT_REPLACE_POSITIVE_CONTROL');
$nf=$tmpd.'/N.php';$temp=B1170Files::tempFor($nf);B1170Files::stageNew($nf,'fresh',0644,$temp,$gid);$ok(!file_exists($nf),'STAGE_NEW_CREATES_NOTHING_VISIBLE');
file_put_contents($nf,'someone');try{B1170Files::commitNew($nf,$temp,hash('sha256','fresh'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_NEW_TARGET_EXISTS'&&file_get_contents($nf)==='someone','COMMIT_NEW_NEVER_CLOBBERS');
unlink($nf);$r=B1170Files::commitNew($nf,$temp,hash('sha256','fresh'));$ok(($r['op']??null)==='LINK_NEW_STAGED'&&file_get_contents($nf)==='fresh'&&!file_exists($temp),'COMMIT_NEW_POSITIVE_CONTROL');
try{B1170Files::stageNew($nf,'x',0644,B1170Files::tempFor($nf),$gid);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_NEW_TARGET_EXISTS','STAGE_NEW_REFUSES_AN_EXISTING_TARGET');
try{B1170Files::commitReplace($tf,$tmpd.'/not-own.tmp',hash('sha256','new'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_REPLACE_SCOPE','COMMIT_REPLACE_ONLY_OWN_TEMPS');
foreach(scandir($tmpd) as $x)if($x!=='.'&&$x!=='..')unlink($tmpd.'/'.$x);rmdir($tmpd);}

// 6. The packer accepts the exact mtime link, and the smoke resolves it to a numeric version from the active file.
$cssPath=B1170InstallCoordinator::CSS_PATH;
$staticLink='<link rel="stylesheet" href="{{ \''.$cssPath.'?v=202611141\' }}">';
$mtimeLink='<link rel="stylesheet" href="'.$cssPath.'?v={{ @filemtime(public_path(\''.ltrim($cssPath,'/').'\')) ?: config(\'app.version\') }}">';
$ok(method_exists(B1170InstallCoordinator::class,'sourceCssVersion'),'PR332_CSS_VERSION_CONTRACT_MISSING');
$ok(B1170InstallCoordinator::sourceCssVersion($staticLink,$cssPath)==='202611141','PREDECESSOR_CSS_VERSION_IS_STATIC');
$ok(B1170InstallCoordinator::sourceCssVersion($mtimeLink,$cssPath,true)==='filemtime','APPROVED_CSS_VERSION_USES_FILE_MTIME');
foreach([['',true],[$mtimeLink,false],[$mtimeLink.$staticLink,true],[str_replace('public_path','base_path',$mtimeLink),true],[str_replace('app.version','app.name',$mtimeLink),true]] as [$link,$allowMtime]){
    try{B1170InstallCoordinator::sourceCssVersion($link,$cssPath,$allowMtime);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_CSS_VERSION','UNSUPPORTED_CSS_LINK_IS_REFUSED');
}
$version=$rc->getMethod('cssVersionFromFile');
$ok($version->invoke(null,__FILE__,'filemtime')===(string)filemtime(__FILE__),'CSS_SMOKE_VERSION_USES_ACTIVE_MTIME');
$ok($version->invoke(null,__FILE__.'.absent','202611141')==='202611141','CSS_ROLLBACK_VERSION_USES_PREDECESSOR_PIN');
try{$version->invoke(null,__FILE__.'.absent','filemtime');$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='CSS_VERSION_MTIME_UNAVAILABLE','CSS_SMOKE_REFUSES_MISSING_MTIME');
if(B1170Payload::STOREFRONT_DIGESTS!==[]){
    $path=array_key_first(B1170Payload::STOREFRONT_DIGESTS);
    try{B1170InstallCoordinator::verifyStorefrontPayload([$path=>'tampered']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path,'APPROVED_STOREFRONT_STILL_REFUSES_TAMPERED_BYTES');
}
echo 'B1170_HARDENING_TESTS_RUN=',$n,PHP_EOL,'B1170_HARDENING_TESTS=PASS',PHP_EOL;
