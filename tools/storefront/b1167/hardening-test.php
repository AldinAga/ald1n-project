<?php
declare(strict_types=1);
/**
 * B1167 hardening tests, no CMS needed: php tools/storefront/b1167/hardening-test.php (prints B1167_HARDENING_TESTS=PASS, exit 0).
 *  1. applied() fails closed when a 'modified' change names a path the base layer does not list (it used to be dropped silently).
 *  2. requiredWindowSeconds() reserves one OPcache restart wait per probe EXECUTION a run can make: probeExecutions() = 6 + 2 x vendor groups (6 here: B1167 ships no vendor group), x restartRetries x restartWaitSeconds.
 *  3. The production restart bound is pinned: restartRetries=10, restartWaitSeconds=20 (1200 s over the six executions). 3b: probeTargets() expects the partly installed tree
 *     (the groups up to the given one hold the payload, the later ones the old bytes); the rollback restores each vendor group staged and probes it before any hold or CLI check. 3c: one foreign target refuses
 *     the whole group in stageRestore() before any temp. 3d: the rollback probe follows the saved marks; the first change of a group saves its time first. 3e: the manual temp is an own temp.
 *  4. Report1138 of B1169 is the pinned chain predecessor (committed blob digest, state id, terminal PASS facts); the wrapper numbers the next report after 1138.
 *  5. No config file ships (SHIP_CONFIG is empty). 5b: the vendor allowlist is empty (no vendor path, no composer.lock, header-only tsv pin), the five delete steps are exactly DELETE_PINS (pre digest only),
 *     plan() refuses a payload, other pin, vendor step or a missing delete, the counts 8694 to 8689 and 5 files. 5c: the staged tight-loop primitives (drift after staging, no clobber), Linux only.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164','b1165'=>'B1165','b1166'=>'B1166','b1168'=>'B1168','b1169'=>'B1169'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1167InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1167_HARDENING_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$rc=new ReflectionClass(B1167InstallCoordinator::class);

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
$need=$rc->getMethod('requiredWindowSeconds');$need->setAccessible(true);$plan=$rc->getProperty('plan');$plan->setAccessible(true);$plan->setValue($probe,array_map(static fn(string $g):array=>['group'=>$g],array_values(array_unique(array_column(B1167Payload::STEPS,2)))));
$retries->setValue($probe,10);$wait->setValue($probe,0);$without=$need->invoke($probe,600);$wait->setValue($probe,20);$with=$need->invoke($probe,600);
$ok($without>1800,'WINDOW_ABOVE_THE_FLOOR:'.$without);
$ok(B1167InstallCoordinator::probeExecutions()===6,'SIX_PROBE_EXECUTIONS_6_PLUS_2x0_VENDOR_GROUPS:'.B1167InstallCoordinator::probeExecutions());
$ok($with-$without===1200,'WINDOW_COUNTS_SIX_RESTART_WAITS_6x10x20=1200:'.($with-$without));
$retries->setValue($probe,3);$wait->setValue($probe,7);$ok($need->invoke($probe,600)-$without===6*3*7,'WINDOW_FORMULA_FOLLOWS_THE_PROPERTIES');
$src=(string)file_get_contents(__DIR__.'/B1167InstallCoordinator.php');
$ok(substr_count($src,'$this->probeRun(')===7,'SEVEN_PROBE_CALL_SITES:'.substr_count($src,'$this->probeRun('));
// The invalidating probes pass the release-tree roots; a rollback ends with the login POST check before ROLLED_BACK; no OPcache reset anywhere.
$ok(str_contains($src,'B1167OverlayProbe::plan($this->state[\'id\'],$targets,$this->viewsDirectory(),null,$trees)')&&str_contains($src,'if($invalidate&&$part===0)'),'INVALIDATING_PROBES_NAME_THE_RELEASE_TREE');
$ok(str_contains($src,'$this->approvalReport(\'after-rollback\');$this->loginPostCheck(\'after-rollback\');')&&!str_contains($src,'opcache_reset'),'ROLLBACK_ENDS_WITH_THE_LOGIN_POST_CHECK_AND_NO_RESET');
$ok(str_contains($src,"(6+2*VENDOR_GROUPS)*OPCACHE_RESTART_WAIT(")&&preg_match('/[0-9]\*OPCACHE_RESTART_WAIT\(/',$src)===0,'THE_REPORTED_RULE_NAMES_THE_EXECUTION_COUNT');
// Every staged vendor group ends with the invalidating probe of the release tree (judged against the partly installed tree), before the pause, the liveness smoke or any other request.
$gw=strpos($src,'$this->probeRun(\'group-written-\'.$group,false,true,false,false,$group);');
$ok($gw!==false&&$gw>strpos($src,'private function finishStaged(')&&$gw<strpos($src,'private function stageRestore('),'EACH_VENDOR_GROUP_WRITE_ENDS_WITH_THE_TREE_INVALIDATION');
// The rollback mirrors it: each vendor group is staged (stageRestore) and, at the next group boundary, verified and probed (restoredGroup) BEFORE the hold or pause; the last group before the CLI checks.
$restoreSrc=substr($src,(int)strpos($src,'private function restore('),(int)strpos($src,'private function loginPostCheck(')-(int)strpos($src,'private function restore('));
$ok(str_contains($restoreSrc,'$staged=$this->stageRestore($key,$backup,$keepMigrations);')&&str_contains($restoreSrc,'B1167Files::commitReplace($t,$staged[$s[\'n\']],$s[\'payloadSHA256\'])')
    &&strpos($restoreSrc,'$this->restoredGroup($prev,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->hold(\'rollback-before-new-classes\'')
    &&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->refreshViews(true)')&&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->routesCheck(false)'),'THE_ROLLBACK_STAGES_EACH_VENDOR_GROUP_AND_PROBES_IT_BEFORE_ANY_HOLD_OR_CLI_CHECK');
$ok(str_contains($src,'$this->probeRun(\'rollback-restored-\'.$group,false,true,false,false,$through);')&&str_contains($src,'foreach(array_slice($order,0,$i) as $g){foreach($this->plan as $x)if($x[\'group\']===$g&&!in_array($this->classify($x)[\'state\'],[\'payload\',\'unchanged\'],true))break 2;$through=$g;}'),'THE_ROLLBACK_PROBE_EXPECTS_THE_EARLIER_GROUPS_INSTALLED_AS_FAR_AS_THEY_REALLY_ARE');
// 3b. probeTargets(): a synthetic three-step plan (A new, B two modified) under a temporary root; the expectation per group follows $through exactly.
$tmpRoot=sys_get_temp_dir().'/b1167-hardening-'.bin2hex(random_bytes(4));@mkdir($tmpRoot.'/apps/cms/current/v',0700,true);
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
    &&strpos($restoreSrc,'if($changedInGroup===0&&$c[\'state\']===\'payload\')$this->rollbackTouched($key);')<strpos($restoreSrc,'B1167Files::commitReplace(')&&str_contains($src,'unset($this->state[\'rollbackTouched\'],$this->state[\'rollbackProbed\']'),'THE_ROLLBACK_PROBE_FOLLOWS_THE_SAVED_MARKS');
$ins=strpos($src,'if($s[\'n\']===array_key_first($staged))$this->changed();');$ok($ins!==false&&$ins<strpos($src,'B1167Files::commitNew($this->target($s)'),'THE_INSTALL_SAVES_THE_CHANGE_TIME_BEFORE_THE_FIRST_RENAME_OF_A_GROUP');
// 3f. Every rollback HOLD carries its own code in B1167_FINAL (the operator text keys on it); a group touched again needs its probe again; the manual block guards each mv and rm.
$ok(str_contains($src,'$this->final=\'HOLD_ROLLBACK_NOT_STARTED\';return 2;}')&&str_contains($src,'if(!$this->restoreAuto(\'OWNER_REQUESTED_ROLLBACK\')){$this->final=\'HOLD_ROLLBACK_INCOMPLETE\';return 2;}')&&str_contains($src,'$this->final=\'HOLD_RESUMED_ROLLBACK_NOT_STARTED\';return 2;}'),'EVERY_ROLLBACK_HOLD_SETS_ITS_FINAL_CODE');
$ok(str_contains($src,'$this->state[\'rollbackTouched\'][$group]=true;unset($this->state[\'rollbackProbed\'][$group]);'),'A_GROUP_TOUCHED_AGAIN_IS_PROBED_AGAIN');
$ok(str_contains($src,'$guard($t,[(string)$f[\'payload\'],(string)$f[\'sha256\']],false),\'mv -f -- \'')&&str_contains($src,'$act=[$guard($t,[(string)$f[\'payload\']],true),\'rm -f -- \''),'THE_MANUAL_BLOCK_GUARDS_EACH_MV_AND_RM');
// 3e. The manual block's temp is an own temp (removed first by the block, found by the gates and the cleanup), stable per target.
$mt=B1167InstallCoordinator::manualTempFor('/x/vendor/a/B.php');$ok(B1167Files::isOwnTemp($mt)&&dirname($mt)==='/x/vendor/a'&&$mt===B1167InstallCoordinator::manualTempFor('/x/vendor/a/B.php')&&$mt!==B1167InstallCoordinator::manualTempFor('/x/vendor/a/C.php'),'THE_MANUAL_TEMP_IS_AN_OWN_TEMP:'.$mt);
@rmdir($tmpRoot.'/apps/cms/current/v');@rmdir($tmpRoot.'/apps/cms/current');@rmdir($tmpRoot.'/apps/cms');@rmdir($tmpRoot.'/apps');@rmdir($tmpRoot);

// 2b. The class proof runs right before each guard group (CI run 46640228052): a proof class shipped in that group or later would always be the old file there.
$groupOf=[];foreach(B1167Payload::STEPS as $st)$groupOf[$st[0]]=$st[2];$firstGuard=B1167Payload::GUARDS===[]?'Z':min(array_keys(B1167Payload::GUARDS));
$late=array_filter(B1167Payload::PROOF_CLASSES,static fn(string $c):bool=>($groupOf['app/'.str_replace('\\','/',substr($c,4)).'.php']??'Z')>=$firstGuard);
// B1167 has two guard groups (D provider, E routes): the proof classes are installed in earlier groups, before the first guard.
$ok((B1167Payload::PROOF_CLASSES!==[]||B1167Payload::GUARDS===[])&&$late===[],'PROOF_CLASSES_ARE_INSTALLED_BEFORE_THE_FIRST_GUARD_GROUP:'.json_encode(array_values($late)));

// 3. The production defaults.
$ok($rc->getProperty('restartRetries')->getDefaultValue()===10,'DEFAULT_RESTART_RETRIES_10');
$ok($rc->getProperty('restartWaitSeconds')->getDefaultValue()===20,'DEFAULT_RESTART_WAIT_20');

// 4. The chain predecessor and the report number. Report1138 of B1169 is committed (PR 375): the pins must be its committed blob digest and its state id, and it must be a terminal PASS.
$reports=glob(dirname(__DIR__,3).'/docs/operations/1138-B1169-INSTALLER-*.md')?:[];$ok(count($reports)===1,'REPORT1138_EXACTLY_ONCE');
$bytes=(string)file_get_contents($reports[0]);
$ok(B1167Payload::CHAIN_PINS_FILLED===true&&!str_contains($bytes,"\r")&&B1167InstallCoordinator::B1169_REPORT_SHA256===hash('sha256',$bytes)&&B1167InstallCoordinator::B1169_REPORT_SHA256==='bd307f2990967d8b388a82204ba00d8ca26e7004c0b157bfe3775884107f2ae6','REPORT1138_DIGEST_IS_THE_PIN');
$ok(B1167InstallCoordinator::B1169_STATE_ID==='44a05b474bcb684dfc91d467ca918748'&&str_contains($bytes,'.ald1n-b1169-state/'.B1167InstallCoordinator::B1169_STATE_ID.'/'),'REPORT1138_STATE_ID_IS_THE_PIN');
$ok(B1167InstallCoordinator::b1169Facts($bytes)===['final'=>B1167InstallCoordinator::B1169_PASS,'phase'=>'INSTALLED_PASS','exit'=>0],'REPORT1138_IS_A_TERMINAL_PASS');
$ok(preg_match(B1167InstallCoordinator::B1169_REPORT_PATTERN,basename($reports[0]))===1&&preg_match(B1167InstallCoordinator::B1169_REPORT_PATTERN,'1136-B1168-INSTALLER-20261210-091809.md')===0,'REPORT_PATTERN_IS_1138_B1169_ONLY');
$ok(B1167InstallCoordinator::B1162_ACCEPTED_PHASES===['ROLLED_BACK'],'B1162_ONLY_ROLLED_BACK');
$ok(str_contains((string)file_get_contents(__DIR__.'/operator-wrapper.sh'),'if($highest<1138)exit(2);'),'WRAPPER_NEEDS_REPORT_1138');
// The report of the previous layer is not accepted as the chain predecessor, and a changed byte breaks the pin.
$ok(B1167InstallCoordinator::B1169_REPORT_SHA256!==hash('sha256',$bytes."\n"),'ONE_EXTRA_BYTE_BREAKS_THE_REPORT_PIN');
try{B1167InstallCoordinator::b1169Facts(str_replace('B1169_PHASE="INSTALLED_PASS"','B1169_PHASE="HOLD"',$bytes));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1169_REPORT_NOT_TERMINAL_PASS','A_REPORT_WITHOUT_THE_TERMINAL_PASS_IS_REFUSED');
// 5. B1167 ships NO config file: SHIP_CONFIG is empty, so every config/, composer.json or .env path stays refused (also the one B1169 shipped).
$one='config/public_storefront.php';$sc169=B1169InstallCoordinator::SHIP_CONFIG;
$ok(B1167InstallCoordinator::SHIP_CONFIG===[]&&array_keys($sc169)===[$one],'SHIP_CONFIG_IS_EMPTY_HERE_AND_THE_ONE_FILE_IN_B1169');
$ok(B1167InstallCoordinator::configComposerEnv($one)&&!B1167InstallCoordinator::shippedConfig($one,$sc169[$one],'modified'),'THE_B1169_CONFIG_IS_NOT_SHIPPABLE_HERE');
foreach(['config/app.php','config/database.php','config/release.php','composer.json','.env','.env.example'] as $bad){$ok(B1167InstallCoordinator::configComposerEnv($bad),'CONFIG_PATH_RECOGNISED:'.$bad);$ok(!B1167InstallCoordinator::shippedConfig($bad,$sc169[$one],'modified')&&!B1167InstallCoordinator::shippedConfig($bad,B1165InstallCoordinator::SHIP_CONFIG['config/database.php'],'modified'),'CONFIG_PATH_NOT_SHIPPABLE:'.$bad);}
$ok(!B1167InstallCoordinator::configComposerEnv('composer.lock')&&!B1167InstallCoordinator::configComposerEnv('app/config/X.php'),'CONFIG_PATTERN_NOT_TOO_WIDE');
$ok(array_values(array_filter(B1167Payload::STEPS,static fn($st)=>B1167InstallCoordinator::configComposerEnv($st[0])))===[],'PAYLOAD_HAS_NO_CONFIG_STEP');
$ok(B1167InstallCoordinator::DIGESTS===B1167Payload::DIGESTS&&B1167InstallCoordinator::STEPS===B1167Payload::STEPS,'COORDINATOR_READS_THE_PAYLOAD');

// 5b. The vendor allowlist is EMPTY: no vendor path (also none of the B1168 ones) and no composer.lock ships; VENDOR_SHIP_SHA256 is the digest of the header-only tsv.
foreach(['vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php','vendor/spomky-labs/cbor-php/src/Diagnostic/Type.php','vendor/spomky-labs/pki-framework/composer.json','vendor/composer/installed.json','vendor/symfony/console/Application.php','vendor/laravel/framework/composer.json','vendor/composer/installed.php','vendor/autoload.php','vendor/web-auth/webauthn-lib/../../symfony/x.php','/vendor/web-auth/webauthn-lib/a.php','app/Models/User.php','composer.lock'] as $bad)$ok(!B1167InstallCoordinator::shippedVendor($bad),'VENDOR_PATH_REFUSED:'.json_encode($bad));
$tsv=B1167InstallCoordinator::vendorShipTsv();
$ok(hash('sha256',$tsv)===B1167InstallCoordinator::VENDOR_SHIP_SHA256&&substr_count($tsv,"\n")===1&&!is_file(__DIR__.'/vendor-ship.tsv'),'VENDOR_SHIP_TSV_IS_THE_HEADER_ONLY_PIN');
$ok(B1167InstallCoordinator::VENDOR_SHIP_FILES===0&&B1167InstallCoordinator::VENDOR_SHIP_NEW===0&&B1167InstallCoordinator::VENDOR_SHIP_LOCK===[],'VENDOR_SHIP_COUNTS_ARE_ZERO');
$ok(array_values(array_filter(B1167Payload::STEPS,static fn($st)=>$st[3]==='V'||str_starts_with($st[0],'vendor/')||$st[0]==='composer.lock'))===[]&&!isset(B1167Payload::DIGESTS['composer.lock']),'NO_VENDOR_STEP_AND_NO_COMPOSER_LOCK');
// The counts: 8694 before, five deletions, 8689 after, no guard group, no migration, nothing new and nothing modified.
$ok(B1167Payload::TREE_FILES_BEFORE===8694&&B1167Payload::TREE_FILES_AFTER===8689&&B1167Payload::FILES===5&&B1167Payload::NEW_FILES===0&&B1167Payload::MODIFIED_FILES===0&&B1167Payload::DELETED_FILES===5&&B1167Payload::GUARDS===[]&&B1167Payload::NEW_MIGRATIONS===[]&&B1167Payload::HOST_STATE===[]&&B1167Payload::ORPHANS===[],'TREE_8694_TO_8689_FIVE_DELETES_NO_GUARD_NO_MIGRATION');
$ok(B1167InstallCoordinator::installedTreeFiles()===8689&&B1167InstallCoordinator::HOST_TREE_FILES===8694&&B1167InstallCoordinator::B1169_TREE_FILES===8694&&B1167InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1167InstallCoordinator::B1169_FILES===7&&B1169InstallCoordinator::installedTreeFiles()===8694&&B1169InstallCoordinator::SOURCE_COMMIT===B1167InstallCoordinator::BASE_COMMIT,'THE_B1169_LAYER_IS_THE_PINNED_ONE');
// The deletions are the owner's five files, each a delete step in group B with its pre digest as the only digest, and nothing else.
$dp=B1167InstallCoordinator::DELETE_PINS;$ok(count($dp)===5&&array_keys($dp)===array_column(B1167Payload::STEPS,0)&&array_column(B1167Payload::STEPS,1)===array_fill(0,5,'delete'),'DELETE_STEPS_ARE_THE_FIVE_PINS_IN_ORDER');
foreach($dp as $p=>$pin)$ok(preg_match('/^[a-f0-9]{64}$/D',$pin)===1&&B1167Payload::DIGESTS[$p]===[$pin,null],'DELETE_DIGEST_IS_THE_PIN_ONLY:'.$p);
$ok(B1167InstallCoordinator::FOLDERS_REMOVED===['public/assets/js/vendor/liquid-glass-web','public/assets/js/vendor']&&B1167InstallCoordinator::MANIFEST_TXT==='MANIFEST-SHA256.txt'&&!isset($dp['MANIFEST-SHA256.txt'])&&!isset($dp['public/MANIFEST-SHA256.txt']),'THE_MANIFEST_TXT_IS_NOT_A_DELETE_STEP');
$ok(count(B1167Payload::ORPHANS_ALL)===25&&!isset(B1167Payload::ORPHANS_ALL['app/Console/Commands/ReleaseIntegrityCommand.php'])&&isset(B1169Payload::ORPHANS_ALL['app/Console/Commands/ReleaseIntegrityCommand.php']),'ORPHANS_25_LEFT_AFTER_THE_COMMAND_IS_DELETED');
// plan(): the static checks pass (the first refusal is the empty package), the right package is accepted, other pins, a payload on a delete entry and a vendor step are refused.
$planOf=static function(array $pkg):string{try{return 'OK:'.count(B1167InstallCoordinator::plan($pkg,'/incoming'));}catch(RuntimeException $e){return $e->getMessage();}};
$ok(($pe=$planOf([]))==='OVERLAY_PLAN_SCOPE','PLAN_STATIC_CHECKS_PASS:'.$pe);
$pkg=['sourceCommit'=>B1167Payload::SOURCE_COMMIT,'baseCommit'=>B1167Payload::BASE_COMMIT,'overlay'=>[]];
foreach(B1167Payload::STEPS as $i=>[$p,$k,$g,$sk])$pkg['overlay'][]=['path'=>$p,'kind'=>$k,'group'=>$g,'source'=>B1167Payload::SOURCE_COMMIT,'payload'=>null,'payloadSHA256'=>null,'preSHA256'=>B1167Payload::DIGESTS[$p][0],'size'=>0];
$ok($planOf($pkg)==='OK:5','PLAN_ACCEPTS_THE_GENERATED_PACKAGE');
$bad=$pkg;$bad['overlay'][1]['preSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DELETE_ENTRY','PLAN_REFUSES_A_DELETE_WITH_OTHER_PRE_DIGEST');
$bad=$pkg;$bad['overlay'][1]['payload']='b1167-payload-02.bin';$bad['overlay'][1]['payloadSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DELETE_ENTRY','PLAN_REFUSES_A_PAYLOAD_ON_A_DELETE');
$bad=$pkg;$bad['overlay'][1]['size']=3;$ok($planOf($bad)==='OVERLAY_PLAN_DELETE_ENTRY','PLAN_REFUSES_A_SIZE_ON_A_DELETE');
$bad=$pkg;$bad['overlay'][1]['kind']='modified';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_DELETE_TURNED_INTO_A_MODIFIED_FILE:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][2]['path']='vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_VENDOR_PATH:'.$planOf($bad));
$bad=$pkg;array_pop($bad['overlay']);$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_FOUR_OF_FIVE_DELETES');


// 5c. The staged tight-loop primitives: stage writes nothing visible, commit refuses a target that drifted after staging and a name that appeared, and never clobbers.
// POSIX modes and hard links: CI (Linux) runs this part; a Windows checkout skips it and says so.
if(PHP_OS_FAMILY==='Windows')fwrite(STDERR,'NOTE 5c skipped on Windows (POSIX file modes)'.PHP_EOL);else{
$tmpd=sys_get_temp_dir().'/b1167-hardening-'.bin2hex(random_bytes(6));mkdir($tmpd,0700);$tf=$tmpd.'/A.php';file_put_contents($tf,'old');$gid=(int)stat($tf)['gid'];
$temp=B1167Files::tempFor($tf);B1167Files::stageReplace($tf,'new',0644,$gid,$temp,hash('sha256','old'));
$ok(file_get_contents($tf)==='old'&&file_get_contents($temp)==='new','STAGE_REPLACE_CHANGES_NOTHING_VISIBLE');
file_put_contents($tf,'drift');try{B1167Files::commitReplace($tf,$temp,hash('sha256','old'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_TARGET_CHANGED_BEFORE_RENAME'&&file_get_contents($tf)==='drift','COMMIT_REPLACE_REFUSES_DRIFT_AFTER_STAGING');
file_put_contents($tf,'old');$r=B1167Files::commitReplace($tf,$temp,hash('sha256','old'));$ok(($r['op']??null)==='RENAME_OVER_STAGED'&&file_get_contents($tf)==='new'&&!file_exists($temp),'COMMIT_REPLACE_POSITIVE_CONTROL');
$nf=$tmpd.'/N.php';$temp=B1167Files::tempFor($nf);B1167Files::stageNew($nf,'fresh',0644,$temp,$gid);$ok(!file_exists($nf),'STAGE_NEW_CREATES_NOTHING_VISIBLE');
file_put_contents($nf,'someone');try{B1167Files::commitNew($nf,$temp,hash('sha256','fresh'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_NEW_TARGET_EXISTS'&&file_get_contents($nf)==='someone','COMMIT_NEW_NEVER_CLOBBERS');
unlink($nf);$r=B1167Files::commitNew($nf,$temp,hash('sha256','fresh'));$ok(($r['op']??null)==='LINK_NEW_STAGED'&&file_get_contents($nf)==='fresh'&&!file_exists($temp),'COMMIT_NEW_POSITIVE_CONTROL');
try{B1167Files::stageNew($nf,'x',0644,B1167Files::tempFor($nf),$gid);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_NEW_TARGET_EXISTS','STAGE_NEW_REFUSES_AN_EXISTING_TARGET');
try{B1167Files::commitReplace($tf,$tmpd.'/not-own.tmp',hash('sha256','new'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_REPLACE_SCOPE','COMMIT_REPLACE_ONLY_OWN_TEMPS');
foreach(scandir($tmpd) as $x)if($x!=='.'&&$x!=='..')unlink($tmpd.'/'.$x);rmdir($tmpd);}

// 6. The packer accepts the exact mtime link, and the smoke resolves it to a numeric version from the active file.
$cssPath=B1167InstallCoordinator::CSS_PATH;
$staticLink='<link rel="stylesheet" href="{{ \''.$cssPath.'?v=202611141\' }}">';
$mtimeLink='<link rel="stylesheet" href="'.$cssPath.'?v={{ @filemtime(public_path(\''.ltrim($cssPath,'/').'\')) ?: config(\'app.version\') }}">';
$ok(method_exists(B1167InstallCoordinator::class,'sourceCssVersion'),'PR332_CSS_VERSION_CONTRACT_MISSING');
$ok(B1167InstallCoordinator::sourceCssVersion($staticLink,$cssPath)==='202611141','PREDECESSOR_CSS_VERSION_IS_STATIC');
$ok(B1167InstallCoordinator::sourceCssVersion($mtimeLink,$cssPath,true)==='filemtime','APPROVED_CSS_VERSION_USES_FILE_MTIME');
foreach([['',true],[$mtimeLink,false],[$mtimeLink.$staticLink,true],[str_replace('public_path','base_path',$mtimeLink),true],[str_replace('app.version','app.name',$mtimeLink),true]] as [$link,$allowMtime]){
    try{B1167InstallCoordinator::sourceCssVersion($link,$cssPath,$allowMtime);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_CSS_VERSION','UNSUPPORTED_CSS_LINK_IS_REFUSED');
}
$version=$rc->getMethod('cssVersionFromFile');
$ok($version->invoke(null,__FILE__,'filemtime')===(string)filemtime(__FILE__),'CSS_SMOKE_VERSION_USES_ACTIVE_MTIME');
$ok($version->invoke(null,__FILE__.'.absent','202611141')==='202611141','CSS_ROLLBACK_VERSION_USES_PREDECESSOR_PIN');
try{$version->invoke(null,__FILE__.'.absent','filemtime');$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='CSS_VERSION_MTIME_UNAVAILABLE','CSS_SMOKE_REFUSES_MISSING_MTIME');
if(B1167Payload::STOREFRONT_DIGESTS!==[]){
    $path=array_key_first(B1167Payload::STOREFRONT_DIGESTS);
    try{B1167InstallCoordinator::verifyStorefrontPayload([$path=>'tampered']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path,'APPROVED_STOREFRONT_STILL_REFUSES_TAMPERED_BYTES');
}
// 6. B1167b: the host baseline. The feed (PR 374) was merged on the host by hand; two baselines are accepted (B1169 clean, or exactly the pinned host-adopted bytes), a third digest or any mix is a HOLD.
$ok(B1167InstallCoordinator::HOST_ADOPTED===['app/Providers/AppServiceProvider.php'=>'db97de3dc8d037de947988e2a5ca297be4af7d060f085b1cde8e7758eb853701','routes/web.php'=>'91b231c37669bb2431dedf3c4b6b578372b690d1a660cd8a255c85c6000ff0ca','config/services.php'=>'1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8']
    &&B1167InstallCoordinator::HOST_ADOPTED_NEW===['app/Services/AdFeedService.php'=>'695c991f9d5f7ddfd38882e50400495c284c29cf4e3e7ee463643f48a7f2efd5','app/Http/Controllers/AdFeedController.php'=>'d6750ed99a258e2a8d1772702def75b25c0ed79a43fc255af6c578150fc860ba'],'HOST_ADOPTED_PINS_ARE_THE_REPORT_1139_HOST_DIGESTS');
$ok(B1167InstallCoordinator::NEW_WEB_ROUTES===[]&&B1167InstallCoordinator::NEW_API_ROUTES===0&&!str_contains(json_encode(B1167InstallCoordinator::NEW_WEB_ROUTES),'ad-feed'),'THE_FEED_ROUTE_IS_NOT_A_NEW_ROUTE_OF_B1167');
$cn=$rc->newInstanceWithoutConstructor();$pa=$rc->getProperty('adopted');$pa->setAccessible(true);
foreach([[false,8694,8689,602,602],[true,8696,8691,603,603]] as [$mode,$before,$after,$r0,$r1]){
    $pa->setValue($cn,$mode);foreach([['hostTreeFiles',[],$before],['treeFilesAfter',[],$after],['routesNow',[false],$r0],['routesNow',[true],$r1]] as [$m,$args,$want]){$mm=$rc->getMethod($m);$mm->setAccessible(true);$got=$mm->invoke($cn,...$args);$ok($got===$want,'BASELINE_NUMBERS_'.($mode?'ADOPTED_':'CLEAN_').$m.':'.$got);}
}
$tmpB=sys_get_temp_dir().'/b1167-baseline-'.bin2hex(random_bytes(4));
$put=static function(string $rel,string $bytes)use($tmpB):void{$p=$tmpB.'/'.$rel;if(!is_dir(dirname($p)))mkdir(dirname($p),0700,true);file_put_contents($p,$bytes);};
$all=array_merge(array_keys(B1167InstallCoordinator::HOST_ADOPTED),array_keys(B1167InstallCoordinator::HOST_ADOPTED_NEW));
$pinsT=[];$baseT=[];foreach($all as $p){$pinsT[$p]=hash('sha256','adopted:'.$p);}foreach(array_keys(B1167InstallCoordinator::HOST_ADOPTED) as $p)$baseT[$p]=hash('sha256','clean:'.$p);
$lay=static function(string $mode,array $over=[])use($put,$all,$tmpB):void{
    foreach($all as $p)@unlink($tmpB.'/'.$p);
    foreach(array_keys(B1167InstallCoordinator::HOST_ADOPTED) as $p)$put($p,($mode==='clean'?'clean:':'adopted:').$p);
    if($mode==='adopted')foreach(array_keys(B1167InstallCoordinator::HOST_ADOPTED_NEW) as $p)$put($p,'adopted:'.$p);
    foreach($over as $p=>$bytes){if($bytes===null)@unlink($tmpB.'/'.$p);else $put($p,$bytes);}
};
$bl=static function()use($tmpB,$baseT,$pinsT):string{try{[$a]=B1167InstallCoordinator::baseline($tmpB,$baseT,$pinsT);return $a?'ADOPTED':'CLEAN';}catch(RuntimeException $e){return $e->getMessage();}};
$lay('clean');$ok($bl()==='CLEAN','BASELINE_B1169_CLEAN_IS_ACCEPTED:'.$bl());
$lay('adopted');$ok($bl()==='ADOPTED','BASELINE_HOST_ADOPTED_IS_ACCEPTED:'.$bl());
foreach(array_keys(B1167InstallCoordinator::HOST_ADOPTED) as $p){
    $lay('clean',[$p=>'third']);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_THIRD_DIGEST_ON_A_CLEAN_TREE_HOLDS:'.$p);
    $lay('adopted',[$p=>'third']);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_THIRD_DIGEST_ON_AN_ADOPTED_TREE_HOLDS:'.$p);
    $lay('adopted',[$p=>null]);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_MISSING_SHARED_FILE_HOLDS:'.$p);
    $lay('adopted',[$p=>'clean:'.$p]);$ok($bl()==='HOST_BASELINE_MIXED_B1169_AND_ADOPTED_FILES','BASELINE_MIX_HOLDS:'.$p);
}
foreach(array_keys(B1167InstallCoordinator::HOST_ADOPTED_NEW) as $p){
    $lay('adopted',[$p=>null]);$ok($bl()==='HOST_BASELINE_FEED_FILE_MISSING','BASELINE_ADOPTED_WITHOUT_A_FEED_FILE_HOLDS:'.$p);
    $lay('adopted',[$p=>'third']);$ok($bl()==='HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS','BASELINE_FEED_FILE_OTHER_DIGEST_HOLDS:'.$p);
    $lay('clean',[$p=>'adopted:'.$p]);$ok($bl()==='HOST_BASELINE_FEED_FILES_WITHOUT_ADOPTED_STATE','BASELINE_FEED_FILE_ON_A_CLEAN_TREE_HOLDS:'.$p);
}
try{B1167InstallCoordinator::baseline($tmpB,[],$pinsT);$e6=null;}catch(RuntimeException $e){$e6=$e->getMessage();}$ok($e6==='HOST_BASELINE_PATH_NOT_IN_THE_B1169_MANIFEST','BASELINE_NEEDS_THE_THREE_MANIFEST_DIGESTS');
foreach($all as $p)@unlink($tmpB.'/'.$p);
echo 'B1167_HARDENING_TESTS_RUN=',$n,PHP_EOL,'B1167_HARDENING_TESTS=PASS',PHP_EOL;
