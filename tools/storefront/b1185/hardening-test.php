<?php
declare(strict_types=1);
/**
 * B1185 hardening tests, no CMS needed: php tools/storefront/b1185/hardening-test.php (prints B1185_HARDENING_TESTS=PASS, exit 0).
 *  1. applied() fails closed when a 'modified' change names a path the base layer does not list (it used to be dropped silently).
 *  2. requiredWindowSeconds() reserves one OPcache restart wait per probe EXECUTION a run can make: probeExecutions() = 6 + 2 x vendor groups (6 here: B1185 ships no vendor group), x restartRetries x restartWaitSeconds.
 *  3. The production restart bound is pinned: restartRetries=10, restartWaitSeconds=20 (1200 s over the six executions). 3b: probeTargets() expects the partly installed tree
 *     (the groups up to the given one hold the payload, the later ones the old bytes); the rollback restores each group staged and probes it before any hold or CLI check. 3c: one foreign target refuses
 *     the whole group in stageRestore() before any temp. 3d: the rollback probe follows the saved marks; the first change of a group saves its time first. 3e: the manual temp is an own temp.
 *  4. Report1156 of B1184 is the chain predecessor (terminal PASS facts: 8782 files, 615 routes); it is committed in docs/operations but no digest of it is pinned (chain() binds the report text, the live pointer and the state file at run time); the earlier reports are known and not accepted; the wrapper numbers the next report after 1156.
 *  5. One config file ships (SHIP_CONFIG holds config/trustedproxy.php, new, at its pinned post digest): every other config, composer (except composer.lock) and .env path stays refused, config/mcp.php included; MCP_WRITE_ENABLED, AD_SYNC_ENABLED and TRUSTED_PROXIES_EXTRA are never set by the installer.
 *     5b: no vendor path and no composer.lock ship (the header-only tsv pin), the steps are exactly the generated payload (one new file in group A, bootstrap/app.php replaced in group E, nothing deleted), the counts 8782 before and 8783 after, 615 routes before and after, no migration,
 *     the embedded B1184 layer equals the frozen B1184 payload, none of the five baseline files is written, no storefront file ships (STOREFRONT_DIGESTS is empty), plan() refuses a changed digest, kind, pre state, path, payload name or a missing step.
 *     5d: the guard of group E is the boot kind (no PROOF_CLASSES): guardGroupCheck() refuses group E without the recorded boot proof and the forged X-Forwarded-For request of the smokes is the one fixed request of B1185Web.
 *     5c: the staged tight-loop primitives (drift after staging, no clobber), Linux only.
 *  6. The host baseline (the feed merged by hand, now at the post digests of the embedded layers): exactly the pinned bytes are accepted, the clean B1169 tree, a third digest, a mix and a missing or different feed file are each an exception.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164','b1165'=>'B1165','b1166'=>'B1166','b1168'=>'B1168','b1167'=>'B1167','b1169'=>'B1169','b1175'=>'B1175','b1176'=>'B1176','b1177'=>'B1177','b1180'=>'B1180','b1181'=>'B1181','b1182'=>'B1182','b1183'=>'B1183','b1184'=>'B1184'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1185InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1185_HARDENING_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$rc=new ReflectionClass(B1185InstallCoordinator::class);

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
$need=$rc->getMethod('requiredWindowSeconds');$need->setAccessible(true);$plan=$rc->getProperty('plan');$plan->setAccessible(true);$plan->setValue($probe,array_map(static fn(string $g):array=>['group'=>$g],array_values(array_unique(array_column(B1185Payload::STEPS,2)))));
$retries->setValue($probe,10);$wait->setValue($probe,0);$without=$need->invoke($probe,600);$wait->setValue($probe,20);$with=$need->invoke($probe,600);
$ok($without>1800,'WINDOW_ABOVE_THE_FLOOR:'.$without);
$ok(B1185InstallCoordinator::probeExecutions()===6,'SIX_PROBE_EXECUTIONS_6_PLUS_2x0_VENDOR_GROUPS:'.B1185InstallCoordinator::probeExecutions());
$ok($with-$without===1200,'WINDOW_COUNTS_SIX_RESTART_WAITS_6x10x20=1200:'.($with-$without));
$retries->setValue($probe,3);$wait->setValue($probe,7);$ok($need->invoke($probe,600)-$without===6*3*7,'WINDOW_FORMULA_FOLLOWS_THE_PROPERTIES');
$src=(string)file_get_contents(__DIR__.'/B1185InstallCoordinator.php');
$ok(substr_count($src,'$this->probeRun(')===7,'SEVEN_PROBE_CALL_SITES:'.substr_count($src,'$this->probeRun('));
// The invalidating probes pass the release-tree roots; a rollback ends with the login POST check before ROLLED_BACK; no OPcache reset anywhere.
$ok(str_contains($src,'B1185OverlayProbe::plan($this->state[\'id\'],$targets,$this->viewsDirectory(),null,$trees)')&&str_contains($src,'if($invalidate&&$part===0)'),'INVALIDATING_PROBES_NAME_THE_RELEASE_TREE');
$ok(str_contains($src,'$this->approvalReport(\'after-rollback\');$this->loginPostCheck(\'after-rollback\');')&&!str_contains($src,'opcache_reset'),'ROLLBACK_ENDS_WITH_THE_LOGIN_POST_CHECK_AND_NO_RESET');
$ok(str_contains($src,"(6+2*VENDOR_GROUPS)*OPCACHE_RESTART_WAIT(")&&preg_match('/[0-9]\*OPCACHE_RESTART_WAIT\(/',$src)===0,'THE_REPORTED_RULE_NAMES_THE_EXECUTION_COUNT');
// Every staged vendor group ends with the invalidating probe of the release tree (judged against the partly installed tree), before the pause, the liveness smoke or any other request.
$gw=strpos($src,'$this->probeRun(\'group-written-\'.$group,false,true,false,false,$group);');
$ok($gw!==false&&$gw>strpos($src,'private function finishStaged(')&&$gw<strpos($src,'private function stageRestore('),'EACH_VENDOR_GROUP_WRITE_ENDS_WITH_THE_TREE_INVALIDATION');
// The rollback mirrors it: each vendor group is staged (stageRestore) and, at the next group boundary, verified and probed (restoredGroup) BEFORE the hold or pause; the last group before the CLI checks.
$restoreSrc=substr($src,(int)strpos($src,'private function restore('),(int)strpos($src,'private function loginPostCheck(')-(int)strpos($src,'private function restore('));
$ok(str_contains($restoreSrc,'$staged=$this->stageRestore($key,$backup,$keepMigrations);')&&str_contains($restoreSrc,'B1185Files::commitReplace($t,$staged[$s[\'n\']],$s[\'payloadSHA256\'])')
    &&strpos($restoreSrc,'$this->restoredGroup($prev,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->hold(\'rollback-before-new-classes\'')
    &&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->refreshViews(true)')&&strpos($restoreSrc,'$this->restoredGroup($group,$staged,$changedInGroup);')<strpos($restoreSrc,'$this->routesCheck(false)'),'THE_ROLLBACK_STAGES_EACH_VENDOR_GROUP_AND_PROBES_IT_BEFORE_ANY_HOLD_OR_CLI_CHECK');
$ok(str_contains($src,'$this->probeRun(\'rollback-restored-\'.$group,false,true,false,false,$through);')&&str_contains($src,'foreach(array_slice($order,0,$i) as $g){foreach($this->plan as $x)if($x[\'group\']===$g&&!in_array($this->classify($x)[\'state\'],[\'payload\',\'unchanged\'],true))break 2;$through=$g;}'),'THE_ROLLBACK_PROBE_EXPECTS_THE_EARLIER_GROUPS_INSTALLED_AS_FAR_AS_THEY_REALLY_ARE');
// 3b. probeTargets(): a synthetic three-step plan (A new, B two modified) under a temporary root; the expectation per group follows $through exactly.
$tmpRoot=sys_get_temp_dir().'/b1185-hardening-'.bin2hex(random_bytes(4));@mkdir($tmpRoot.'/apps/cms/current/v',0700,true);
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
    &&strpos($restoreSrc,'if($changedInGroup===0&&$c[\'state\']===\'payload\')$this->rollbackTouched($key);')<strpos($restoreSrc,'B1185Files::commitReplace(')&&str_contains($src,'unset($this->state[\'rollbackTouched\'],$this->state[\'rollbackProbed\']'),'THE_ROLLBACK_PROBE_FOLLOWS_THE_SAVED_MARKS');
$ins=strpos($src,'if($s[\'n\']===array_key_first($staged))$this->changed();');$ok($ins!==false&&$ins<strpos($src,'B1185Files::commitNew($this->target($s)'),'THE_INSTALL_SAVES_THE_CHANGE_TIME_BEFORE_THE_FIRST_RENAME_OF_A_GROUP');
// 3f. Every rollback HOLD carries its own code in B1185_FINAL (the operator text keys on it); a group touched again needs its probe again; the manual block guards each mv and rm.
$ok(str_contains($src,'$this->final=\'HOLD_ROLLBACK_NOT_STARTED\';return 2;}')&&str_contains($src,'if(!$this->restoreAuto(\'OWNER_REQUESTED_ROLLBACK\')){$this->final=\'HOLD_ROLLBACK_INCOMPLETE\';return 2;}')&&str_contains($src,'$this->final=\'HOLD_RESUMED_ROLLBACK_NOT_STARTED\';return 2;}'),'EVERY_ROLLBACK_HOLD_SETS_ITS_FINAL_CODE');
$ok(str_contains($src,'$this->state[\'rollbackTouched\'][$group]=true;unset($this->state[\'rollbackProbed\'][$group]);'),'A_GROUP_TOUCHED_AGAIN_IS_PROBED_AGAIN');
$ok(str_contains($src,'$guard($t,[(string)$f[\'payload\'],(string)$f[\'sha256\']],false),\'mv -f -- \'')&&str_contains($src,'$act=[$guard($t,[(string)$f[\'payload\']],true),\'rm -f -- \''),'THE_MANUAL_BLOCK_GUARDS_EACH_MV_AND_RM');
// 3e. The manual block's temp is an own temp (removed first by the block, found by the gates and the cleanup), stable per target.
$mt=B1185InstallCoordinator::manualTempFor('/x/vendor/a/B.php');$ok(B1185Files::isOwnTemp($mt)&&dirname($mt)==='/x/vendor/a'&&$mt===B1185InstallCoordinator::manualTempFor('/x/vendor/a/B.php')&&$mt!==B1185InstallCoordinator::manualTempFor('/x/vendor/a/C.php'),'THE_MANUAL_TEMP_IS_AN_OWN_TEMP:'.$mt);
@rmdir($tmpRoot.'/apps/cms/current/v');@rmdir($tmpRoot.'/apps/cms/current');@rmdir($tmpRoot.'/apps/cms');@rmdir($tmpRoot.'/apps');@rmdir($tmpRoot);

// 2b. The class proof runs right before each guard group (CI run 46640228052): a proof class shipped in that group or later would always be the old file there.
$groupOf=[];foreach(B1185Payload::STEPS as $st)$groupOf[$st[0]]=$st[2];$firstGuard=B1185Payload::GUARDS===[]?'Z':min(array_keys(B1185Payload::GUARDS));
$late=array_filter(B1185Payload::PROOF_CLASSES,static fn(string $c):bool=>($groupOf['app/'.str_replace('\\','/',substr($c,4)).'.php']??'Z')>=$firstGuard);
// B1185 has one guard group (E, bootstrap/app.php) of the kind boot: the payload ships no PHP class under app/, so there is no web class proof and no proof class.
$ok(B1185Payload::PROOF_CLASSES===[]&&B1185Payload::GUARDS===['E'=>'boot']&&$late===[]&&$groupOf['bootstrap/app.php']==='E'&&$groupOf['config/trustedproxy.php']==='A','THE_ONLY_GUARD_IS_THE_BOOT_PROOF_OF_GROUP_E_AND_THE_CONFIG_COMES_FIRST:'.json_encode(array_values($late)));

// 3. The production defaults.
$ok($rc->getProperty('restartRetries')->getDefaultValue()===10,'DEFAULT_RESTART_RETRIES_10');
$ok($rc->getProperty('restartWaitSeconds')->getDefaultValue()===20,'DEFAULT_RESTART_WAIT_20');

// 4. The chain predecessor and the report number. Report1156 of B1184 is committed in docs/operations, but no digest of it is pinned: the host binds the report text, the live pointer and the state file at run time.
// The pure fact checker is tested against a synthetic report built from the pinned facts; the run-time binding (one report, one state id, the live pointer, the state file) is tested by the fixture.
$sid=str_repeat('a',32);
$bytes="B1184_FINAL=".B1185InstallCoordinator::B1184_PASS."\nEXIT=0\nB1184_PHASE=\"INSTALLED_PASS\"\n{\"verifiedFiles\":8782,\"routeCount\":615}\nstate=/home/x/.ald1n-b1184-state/".$sid."/state.json\n";
$ok(B1185InstallCoordinator::b1184Facts($bytes)===['final'=>B1185InstallCoordinator::B1184_PASS,'phase'=>'INSTALLED_PASS','exit'=>0],'REPORT1156_IS_A_TERMINAL_PASS');
$ok(B1185InstallCoordinator::B1184_TREE_FILES===8782&&B1185InstallCoordinator::B1184_ROUTES===615&&B1185InstallCoordinator::B1184_TREE_FILES===B1185Payload::TREE_FILES_BEFORE&&B1185InstallCoordinator::B1184_ROUTES===B1185Payload::ROUTES&&B1185Payload::ROUTES_AFTER===615,'REPORT1156_FACTS_ARE_THE_STARTING_POINT_8782_FILES_615_ROUTES');
$ok(!defined('B1185InstallCoordinator::B1184_REPORT_SHA256')&&!defined('B1185InstallCoordinator::B1184_STATE_ID')&&!defined('B1185Payload::CHAIN_REPORT_SHA256')&&!defined('B1185Payload::CHAIN_STATE_ID')&&!defined('B1185Payload::CHAIN_PINS_FILLED'),'NO_DIGEST_OF_THE_REPORT_IS_PINNED');
$ok(preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1156-B1184-INSTALLER-20261218-111654.md')===1&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1154-B1182-INSTALLER-20261217-114717.md')===0&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1153-B1181-INSTALLER-20261216-205511.md')===0&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1142-B1171-INSTALLER-20261213-200917.md')===0&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1147-B1175-INSTALLER-20261215-045611.md')===0&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1146-B1175-INSTALLER-20261215-045434.md')===0&&preg_match(B1185InstallCoordinator::B1184_REPORT_PATTERN,'1156-B1184-INSTALLER-ROLLBACK-20261218-111654.md')===0,'REPORT_PATTERN_IS_1156_B1184_ONLY');
$ok(B1185InstallCoordinator::B1162_ACCEPTED_PHASES===['ROLLED_BACK'],'B1162_ONLY_ROLLED_BACK');
$ok(str_contains((string)file_get_contents(__DIR__.'/operator-wrapper.sh'),'if($highest<1156)exit(2);'),'WRAPPER_NEEDS_REPORT_1156');
$ok(str_contains((string)file_get_contents(__DIR__.'/make-operator-package.php'),'max($nextReport+1,1157)'),'THE_PACKER_EXPECTS_REPORT_1157_NEXT');
// A changed report is refused by the fact checker: not a terminal PASS, the report of the previous layer, another tree size, another route count.
try{B1185InstallCoordinator::b1184Facts(str_replace('B1184_PHASE="INSTALLED_PASS"','B1184_PHASE="HOLD"',$bytes));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1184_REPORT_NOT_TERMINAL_PASS','A_REPORT_WITHOUT_THE_TERMINAL_PASS_IS_REFUSED');
try{B1185InstallCoordinator::b1184Facts(str_replace('B1184','B1182',$bytes));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1184_REPORT_NOT_TERMINAL_PASS','THE_REPORT_OF_THE_PREVIOUS_LAYER_IS_NOT_THE_PREDECESSOR');
try{B1185InstallCoordinator::b1184Facts(str_replace('"verifiedFiles":8782','"verifiedFiles":8770',$bytes));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1184_REPORT_TREE_OR_ROUTE_COUNT_MISSING','A_REPORT_WITH_ANOTHER_TREE_SIZE_IS_REFUSED');
try{B1185InstallCoordinator::b1184Facts($bytes,610);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='B1184_REPORT_TREE_OR_ROUTE_COUNT_MISSING','A_REPORT_WITH_ANOTHER_ROUTE_COUNT_IS_REFUSED');
// 5. One config file ships (config/trustedproxy.php, new, pinned post digest): every other config, composer and .env path stays refused, config/mcp.php included.
$cfgAv='config/action_vocabulary.php';$pairAv=[null,str_repeat('a',64)];
$cfgNew='config/ad_sync.php';$cfgMod='config/mcp.php';$cfgTp='config/trustedproxy.php';$tpDigest=B1185Payload::DIGESTS[$cfgTp]??null;
$ok(array_keys(B1185InstallCoordinator::SHIP_CONFIG)===[$cfgTp]&&$tpDigest!==null&&$tpDigest[0]===null&&B1185InstallCoordinator::SHIP_CONFIG[$cfgTp]===$tpDigest&&!isset(B1185Payload::DIGESTS[$cfgAv])&&!isset(B1185Payload::DIGESTS[$cfgNew])&&!isset(B1185Payload::DIGESTS[$cfgMod]),'ONLY_CONFIG_TRUSTEDPROXY_SHIPS');
$ok(B1185InstallCoordinator::configComposerEnv($cfgTp)&&B1185InstallCoordinator::shippedConfig($cfgTp,$tpDigest,'new')&&!B1185InstallCoordinator::shippedConfig($cfgTp,$tpDigest,'modified')&&!B1185InstallCoordinator::shippedConfig($cfgTp,[null,str_repeat('a',64)],'new')&&!B1185InstallCoordinator::shippedConfig($cfgTp,[str_repeat('a',64),$tpDigest[1]],'new'),'CONFIG_TRUSTEDPROXY_ONLY_AS_A_NEW_FILE_WITH_THE_PINNED_DIGEST');
$ok(B1185InstallCoordinator::configComposerEnv($cfgAv)&&!B1185InstallCoordinator::shippedConfig($cfgAv,$pairAv,'new')&&!B1185InstallCoordinator::shippedConfig($cfgAv,$pairAv,'modified')&&B1185InstallCoordinator::configComposerEnv($cfgNew)&&!B1185InstallCoordinator::shippedConfig($cfgNew,[null,str_repeat('a',64)],'new')&&B1185InstallCoordinator::configComposerEnv($cfgMod)&&!B1185InstallCoordinator::shippedConfig($cfgMod,[str_repeat('a',64),str_repeat('b',64)],'modified')&&!B1185InstallCoordinator::shippedConfig($cfgMod,[str_repeat('a',64),str_repeat('b',64)],'new'),'NO_OTHER_CONFIG_PATH_IS_SHIPPABLE_CONFIG_MCP_INCLUDED');
foreach(['config/public_storefront.php','config/services.php','config/app.php','config/database.php','config/ig_slides.php','config/account_deletion.php','config/release.php','composer.json','.env','.env.example'] as $bad){$ok(B1185InstallCoordinator::configComposerEnv($bad),'CONFIG_PATH_RECOGNISED:'.$bad);$ok(!B1185InstallCoordinator::shippedConfig($bad,$pairAv,'new'),'CONFIG_PATH_NOT_SHIPPABLE:'.$bad);}
$ok(!B1185InstallCoordinator::configComposerEnv('composer.lock')&&!B1185InstallCoordinator::configComposerEnv('app/config/X.php'),'CONFIG_PATTERN_NOT_TOO_WIDE');
$ok(array_column(array_filter(B1185Payload::STEPS,static fn($st)=>B1185InstallCoordinator::configComposerEnv($st[0])),0)===[$cfgTp],'THE_ONLY_CONFIG_STEP_IS_CONFIG_TRUSTEDPROXY');
$ok(B1185InstallCoordinator::DIGESTS===B1185Payload::DIGESTS&&B1185InstallCoordinator::STEPS===B1185Payload::STEPS,'COORDINATOR_READS_THE_PAYLOAD');

// 5b. The vendor allowlist is EMPTY: no vendor path and no composer.lock ships; VENDOR_SHIP_SHA256 is the digest of the header-only tsv.
foreach(['vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php','vendor/composer/installed.json','vendor/symfony/console/Application.php','vendor/laravel/framework/composer.json','vendor/autoload.php','/vendor/web-auth/webauthn-lib/a.php','app/Models/User.php','composer.lock'] as $bad)$ok(!B1185InstallCoordinator::shippedVendor($bad),'VENDOR_PATH_REFUSED:'.json_encode($bad));
$tsv=B1185InstallCoordinator::vendorShipTsv();
$ok(hash('sha256',$tsv)===B1185InstallCoordinator::VENDOR_SHIP_SHA256&&substr_count($tsv,"\n")===1&&!is_file(__DIR__.'/vendor-ship.tsv'),'VENDOR_SHIP_TSV_IS_THE_HEADER_ONLY_PIN');
$ok(B1185InstallCoordinator::VENDOR_SHIP_FILES===0&&B1185InstallCoordinator::VENDOR_SHIP_NEW===0&&B1185InstallCoordinator::VENDOR_SHIP_LOCK===[],'VENDOR_SHIP_COUNTS_ARE_ZERO');
$ok(array_values(array_filter(B1185Payload::STEPS,static fn($st)=>$st[3]==='V'||str_starts_with($st[0],'vendor/')||$st[0]==='composer.lock'))===[]&&!isset(B1185Payload::DIGESTS['composer.lock']),'NO_VENDOR_STEP_AND_NO_COMPOSER_LOCK');
// The counts: 8782 before and 8783 after (one replaced file, one new), group A (the new config file) and E (bootstrap/app.php, guard kind boot), no migration, no route, nothing deleted.
$ok(B1185Payload::TREE_FILES_BEFORE===8782&&B1185Payload::TREE_FILES_AFTER===8783&&B1185Payload::FILES===2&&count(B1185Payload::STEPS)===2&&B1185Payload::NEW_FILES===1&&B1185Payload::MODIFIED_FILES===1&&B1185Payload::DELETED_FILES===0&&B1185Payload::GUARDS===['E'=>'boot']&&B1185Payload::NEW_MIGRATIONS===[]&&B1185Payload::NEW_TABLES===[]&&B1185Payload::NEW_COLUMNS===[]&&B1185Payload::HOST_STATE===[]&&B1185Payload::ORPHANS===[]&&B1185Payload::EXCLUDED_FILES===[]&&B1185Payload::PROOF_CLASSES===[],'TREE_8782_TO_8783_1_NEW_1_REPLACED_NOTHING_DELETED_NO_MIGRATION');
$ok(array_count_values(array_column(B1185Payload::STEPS,1))===['new'=>1,'modified'=>1]&&array_count_values(array_column(B1185Payload::STEPS,2))===['A'=>1,'E'=>1]&&array_values(array_column(B1185Payload::STEPS,0))===array_values(array_unique(array_column(B1185Payload::STEPS,0)))&&array_column(array_filter(B1185Payload::STEPS,static fn($st)=>$st[2]==='A'),0)===['config/trustedproxy.php']&&array_column(array_filter(B1185Payload::STEPS,static fn($st)=>$st[2]==='E'),0)===['bootstrap/app.php'],'GROUPS_ARE_A_THE_TRUSTEDPROXY_CONFIG_AND_E_THE_BOOTSTRAP');
$ok(B1185InstallCoordinator::installedTreeFiles()===8783&&B1185InstallCoordinator::HOST_TREE_FILES===8782&&B1185InstallCoordinator::B1167B_TREE_FILES===8691&&B1185InstallCoordinator::B1167_HOST_TREE_FILES===8694&&B1185InstallCoordinator::B1169_TREE_FILES===8694&&B1185InstallCoordinator::B1169_HOST_TREE_FILES===8692&&B1185InstallCoordinator::B1169_FILES===7&&B1169InstallCoordinator::installedTreeFiles()===8694&&B1185InstallCoordinator::B1184_COMMIT===B1184Payload::SOURCE_COMMIT&&B1185Payload::BASE_COMMIT===B1184Payload::SOURCE_COMMIT&&B1185Payload::SOURCE_COMMIT!==B1184Payload::SOURCE_COMMIT&&B1184InstallCoordinator::installedTreeFiles()===8782&&B1184Payload::TREE_FILES_AFTER===B1185Payload::TREE_FILES_BEFORE&&B1183Payload::SOURCE_COMMIT===B1184Payload::BASE_COMMIT&&B1183Payload::TREE_FILES_AFTER===B1184Payload::TREE_FILES_BEFORE,'THE_B1167B_B1169_B1177_AND_B1179_B1184_LAYERS_ARE_THE_PINNED_ONES');
$ok(B1185InstallCoordinator::ROUTES===615&&B1185InstallCoordinator::ROUTES_AFTER===615&&B1185Payload::ROUTES_AFTER_IS_ESTIMATE===false&&B1185InstallCoordinator::NEW_WEB_ROUTES===[]&&B1185InstallCoordinator::NEW_API_ROUTES===0&&B1185InstallCoordinator::RAN===81&&B1185InstallCoordinator::RAN_AFTER===81,'ROUTES_615_UNCHANGED_81_MIGRATIONS_UNCHANGED');
// The installer never writes .env: no write primitive of the coordinator names it.
$cs=(string)file_get_contents(__DIR__.'/B1185InstallCoordinator.php');
$ok(preg_match('~(file_put_contents|fopen|rename|copy)\([^;]{0,80}\.env~',$cs)!==1,'THE_INSTALLER_NEVER_WRITES_ENV');
// No migration ships, the coordinator never runs a bare migrate and its source never calls a down().
$ok(B1185InstallCoordinator::migrationFiles()===[]&&!preg_match('~artisan\(\[\'migrate\'(?!,)~',$cs)&&!preg_match('~migrate:(rollback|reset|fresh|refresh)~',$cs),'NO_MIGRATION_AND_NEVER_A_BARE_MIGRATE_OR_ROLLBACK');
// B1185 deletes nothing itself; the five deletes of B1167b are the pinned predecessor layer and equal the frozen B1167 tool, as do the host-adopted pins.
$ok(B1185InstallCoordinator::DELETE_PINS===[]&&B1185InstallCoordinator::FOLDERS_REMOVED===[]&&array_filter(B1185Payload::STEPS,static fn($st)=>$st[1]==='delete')===[],'B1185_DELETES_NOTHING');
$ok(B1185InstallCoordinator::B1167_DELETED===B1167InstallCoordinator::DELETE_PINS&&count(B1185InstallCoordinator::B1167_DELETED)===5&&B1185InstallCoordinator::B1167_FOLDERS===B1167InstallCoordinator::FOLDERS_REMOVED&&B1185InstallCoordinator::MANIFEST_TXT_SHA256===B1167InstallCoordinator::MANIFEST_TXT_SHA256&&B1185InstallCoordinator::REMOVED_COMMAND===B1167InstallCoordinator::REMOVED_COMMAND,'THE_B1167_DELETE_LAYER_EQUALS_THE_FROZEN_B1167_TOOL');
$ok(B1185InstallCoordinator::HOST_ADOPTED===B1167InstallCoordinator::HOST_ADOPTED&&B1185InstallCoordinator::HOST_ADOPTED_NEW===B1167InstallCoordinator::HOST_ADOPTED_NEW&&B1185InstallCoordinator::HOST_ADOPTED_ROUTES===1&&B1185InstallCoordinator::HOST_ADOPTED_REPLACED===[],'THE_HOST_ADOPTED_PINS_EQUAL_THE_FROZEN_B1167_TOOL_AND_NONE_IS_REPLACED');
// The embedded layers are exactly the frozen B1184 payload and the B1172 to B1183 layers that B1184 itself embedded.
$l84=[];foreach(B1184Payload::STEPS as [$p84])$l84[$p84]=B1184Payload::DIGESTS[$p84];
$ok(B1185Payload::B1184_LAYER===$l84&&count(B1185Payload::B1184_LAYER)===count(B1184Payload::STEPS)&&B1185Payload::B1183_LAYER===B1184Payload::B1183_LAYER&&B1185Payload::B1182_LAYER===B1184Payload::B1182_LAYER&&B1185Payload::B1181_LAYER===B1184Payload::B1181_LAYER&&B1185Payload::B1180_LAYER===B1184Payload::B1180_LAYER&&B1185Payload::B1179_LAYER===B1184Payload::B1179_LAYER&&B1185Payload::B1178_LAYER===B1184Payload::B1178_LAYER&&B1185Payload::B1177_LAYER===B1184Payload::B1177_LAYER&&B1185Payload::B1176_LAYER===B1184Payload::B1176_LAYER&&B1185Payload::B1175_LAYER===B1184Payload::B1175_LAYER&&B1185Payload::B1174_LAYER===B1184Payload::B1174_LAYER&&B1185Payload::B1173_LAYER===B1184Payload::B1173_LAYER&&B1185Payload::B1172_LAYER===B1184Payload::B1172_LAYER,'THE_EMBEDDED_LAYERS_ARE_THE_FROZEN_B1184_B1183_B1182_B1181_B1180_B1179_B1178_B1177_B1176_B1175_B1174_B1173_AND_B1172_PAYLOADS');
// The pre digest of every replaced step is the post digest of the newest layer that wrote the path: an embedded B1172 to B1184 layer, else the newest frozen payload of the B1157 to B1169 layers.
$lastPost=[];foreach(['B1172_LAYER','B1173_LAYER','B1174_LAYER','B1175_LAYER','B1176_LAYER','B1177_LAYER','B1178_LAYER','B1179_LAYER','B1180_LAYER','B1181_LAYER','B1182_LAYER','B1183_LAYER','B1184_LAYER'] as $ln)foreach(constant('B1185Payload::'.$ln) as $lp=>[$lu,$lz])$lastPost[$lp]=$lz;
// No path of this payload is a file only the runtime manifest knows: bootstrap/app.php was last written by the B1179 layer (generate.php --check proves the same from git).
$manifestOnly=[];
$bad=[];foreach(B1185Payload::STEPS as [$sp,$sk])if($sk==='modified'){$pre=B1185Payload::DIGESTS[$sp][0];$want=$lastPost[$sp]??null;if($want===null)foreach(['B1169','B1168','B1166','B1165','B1164','B1163','B1161','B1160','B1158','B1157'] as $pl){$dg=constant($pl.'Payload::DIGESTS');if(isset($dg[$sp])){$want=$dg[$sp][1];break;}}if($want===null)$want=$manifestOnly[$sp]??null;if($pre!==$want)$bad[]=$sp;}
$ok($bad===[],'EVERY_REPLACED_FILE_HAS_THE_LAST_LAYER_POST_DIGEST_AS_ITS_PRE:'.json_encode($bad));
// None of the five baseline files (provider, routes, feed files, config/services.php) is written by this payload.
$ok(array_values(array_intersect(array_merge(array_keys(B1185InstallCoordinator::HOST_ADOPTED),array_keys(B1185InstallCoordinator::HOST_ADOPTED_NEW)),array_keys(B1185Payload::DIGESTS)))===[],'THE_FIVE_BASELINE_FILES_ARE_NEVER_WRITTEN');
$ok(B1185InstallCoordinator::HOST_ADOPTED_REPLACED===[],'NO_BASELINE_FILE_IS_REPLACED');
// Only the two runtime files of PR 477 ship: the new config/trustedproxy.php and the replaced bootstrap/app.php; no test, doc, changelog, vendor, bin, database or route file, no proof class.
$ok(array_column(B1185Payload::STEPS,0)===['config/trustedproxy.php','bootstrap/app.php']&&count(B1185Payload::STEPS)===2&&B1185Payload::PROOF_CLASSES===[]&&B1185Payload::VIEW_CHECKS===[]&&B1185Payload::NEW_BIN===[],'ONLY_THE_TWO_PR477_FILES_SHIP');
// The storefront gate: no storefront file ships (STOREFRONT_PR467 and STOREFRONT_DIGESTS are empty); every storefront path is refused.
$sfSteps=array_values(array_filter(array_column(B1185Payload::STEPS,0),static fn($x)=>B1185InstallCoordinator::storefrontPath($x)));$ok(B1185Payload::STOREFRONT_DIGESTS===[]&&B1185InstallCoordinator::STOREFRONT_PR467===[]&&$sfSteps===[],'NO_STOREFRONT_FILE_SHIPS');
foreach(B1185Payload::STOREFRONT_DIGESTS as $sp=>$sd)$ok($sd===B1185Payload::DIGESTS[$sp][1],'STOREFRONT_PIN_IS_THE_POST_DIGEST:'.$sp);
foreach(['resources/views/public-shop/catalog.blade.php','public/assets/css/ald1n-tokens.css','public/assets/css/ald1n-public-gallery.css','resources/views/public-shop/layout.blade.php'] as $other){try{B1185InstallCoordinator::verifyStorefrontPayload([$other=>'x']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='PACKAGE_STOREFRONT_UNPINNED_'.$other,'ANOTHER_STOREFRONT_PATH_IS_REFUSED:'.$other);}
$ok(true,'NO_PINNED_STOREFRONT_FILE_TO_TAMPER');
// plan(): the static checks pass (the first refusal is the empty package), the generated package is accepted, a changed digest, kind, pre state, path, payload name and a missing step are refused.
$planOf=static function(array $pkg):string{try{return 'OK:'.count(B1185InstallCoordinator::plan($pkg,'/incoming'));}catch(RuntimeException $e){return $e->getMessage();}};
$ok(($pe=$planOf([]))==='OVERLAY_PLAN_SCOPE','PLAN_STATIC_CHECKS_PASS:'.$pe);
$pkg=['sourceCommit'=>B1185Payload::SOURCE_COMMIT,'baseCommit'=>B1185Payload::BASE_COMMIT,'overlay'=>[]];
foreach(B1185Payload::STEPS as $i=>[$p,$k,$g,$sk])$pkg['overlay'][]=['path'=>$p,'kind'=>$k,'group'=>$g,'source'=>B1185InstallCoordinator::sourceCommit($sk),'payload'=>sprintf('b1185-payload-%02d.bin',$i+1),'payloadSHA256'=>B1185Payload::DIGESTS[$p][1],'preSHA256'=>B1185Payload::DIGESTS[$p][0],'size'=>1];
$last=count($pkg['overlay'])-1;
$ok($planOf($pkg)==='OK:'.count(B1185Payload::STEPS),'PLAN_ACCEPTS_THE_GENERATED_PACKAGE');
$bad=$pkg;$bad['overlay'][1]['payloadSHA256']=str_repeat('e',64);$ok($planOf($bad)==='OVERLAY_PLAN_DIGEST_NOT_THE_REVIEWED_ONE','PLAN_REFUSES_A_CHANGED_DIGEST');
$bad=$pkg;$bad['overlay'][$last]['preSHA256']=str_repeat('e',64);$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_ANOTHER_PRE_DIGEST_OF_A_MODIFIED_FILE');
$bad=$pkg;$bad['overlay'][0]['preSHA256']=str_repeat('e',64);$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_ANOTHER_PRE_DIGEST_ON_THE_FIRST_STEP:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][$last]['kind']='new';$bad['overlay'][$last]['preSHA256']=null;$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_REPLACE_TURNED_INTO_A_NEW_FILE');
$bad=$pkg;$bad['overlay'][$last]['kind']='delete';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_REPLACE_TURNED_INTO_A_DELETE');
$bad=$pkg;$bad['overlay'][0]['path']='vendor/web-auth/webauthn-lib/src/TrustPath/CertificateTrustPath.php';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_VENDOR_PATH');
$bad=$pkg;$bad['overlay'][0]['payload']='../b1185-payload-01.bin';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_PAYLOAD_NAME_OUTSIDE_THE_PATTERN');
$bad=$pkg;[$bad['overlay'][0],$bad['overlay'][1]]=[$bad['overlay'][1],$bad['overlay'][0]];$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_SWAPPED_STEPS');
// B1185: a step on bootstrap/app.php or config/trustedproxy.php in another group, another config path or another bootstrap file is refused as well.
$bad=$pkg;$bad['overlay'][1]['group']='B';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_THE_BOOTSTRAP_IN_ANOTHER_GROUP:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][0]['path']='config/trustedproxy2.php';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_ANOTHER_CONFIG_PATH:'.$planOf($bad));
$bad=$pkg;$bad['overlay'][1]['path']='bootstrap/providers.php';$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_ANOTHER_BOOTSTRAP_FILE:'.$planOf($bad));
$bad=$pkg;array_pop($bad['overlay']);$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_ONE_STEP_LESS');
$bad=$pkg;$bad['sourceCommit']=str_repeat('1',40);$ok($planOf($bad)==='OVERLAY_PLAN_SCOPE','PLAN_REFUSES_ANOTHER_SOURCE_COMMIT');
// A step on a baseline file is refused.
foreach(['app/Services/AdFeedService.php'=>'695c991f9d5f7ddfd38882e50400495c284c29cf4e3e7ee463643f48a7f2efd5','config/services.php'=>'1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8'] as $adopted=>$pin){$bad=$pkg;$bad['overlay'][$last]=['path'=>$adopted,'kind'=>'modified','group'=>'B','source'=>B1185Payload::SOURCE_COMMIT,'payload'=>'b1185-payload-04.bin','payloadSHA256'=>str_repeat('f',64),'preSHA256'=>$pin,'size'=>1];$ok(str_starts_with($planOf($bad),'OVERLAY_PLAN_'),'PLAN_REFUSES_A_STEP_ON_A_HOST_ADOPTED_FILE:'.$adopted);}
// 5d. The guard of group E is the boot proof: guardGroupCheck() refuses it without the recorded proof (a proof of another group, a proof without the trust facts and none at all), and accepts the recorded one.
$guard=$rc->getMethod('guardGroupCheck');$guard->setAccessible(true);$stP=$rc->getProperty('state');$stP->setAccessible(true);
$gc=static function(array $state)use($rc,$guard,$stP):string{$o=$rc->newInstanceWithoutConstructor();$stP->setValue($o,$state);$pl=$rc->getProperty('plan');$pl->setAccessible(true);$pl->setValue($o,[]);try{$guard->invoke($o,'E');return 'OK';}catch(RuntimeException $e){return $e->getMessage();}};
$ok($gc([])==='GUARD_REFUSED_NO_BOOT_PROOF','GROUP_E_WITHOUT_ANY_PROOF_IS_REFUSED:'.$gc([]));
$ok($gc(['bootProof'=>['group'=>'D','trustProof'=>true]])==='GUARD_REFUSED_NO_BOOT_PROOF','GROUP_E_WITH_THE_PROOF_OF_ANOTHER_GROUP_IS_REFUSED');
$ok($gc(['bootProof'=>['group'=>'E','trustProof'=>null]])==='GUARD_REFUSED_NO_BOOT_PROOF','GROUP_E_WITH_A_PROOF_WITHOUT_THE_TRUST_FACTS_IS_REFUSED');
$ok($gc(['bootProof'=>['group'=>'E','trustProof'=>true]])==='OK','GROUP_E_WITH_THE_RECORDED_BOOT_PROOF_PASSES');
// 5e. The forged X-Forwarded-For request of the smokes is the ONE extra fixed request of B1185Web: GET /up with exactly that header; the constant is a documentation address.
$ok(B1185InstallCoordinator::FORGED_XFF==='203.0.113.7'&&preg_match('/^203\.0\.113\.\d{1,3}$/D',B1185InstallCoordinator::FORGED_XFF)===1,'THE_FORGED_ADDRESS_IS_A_DOCUMENTATION_ADDRESS');
$ok(substr_count($cs,"'X-Forwarded-For: '.B1185InstallCoordinator::FORGED_XFF")===1&&substr_count($cs,"'X-Forwarded-For: '.self::FORGED_XFF")===1,'THE_FORGED_REQUEST_IS_BUILT_IN_ONE_PLACE_PER_SIDE');


// 5c. The staged tight-loop primitives: stage writes nothing visible, commit refuses a target that drifted after staging and a name that appeared, and never clobbers.
// POSIX modes and hard links: CI (Linux) runs this part; a Windows checkout skips it and says so.
if(PHP_OS_FAMILY==='Windows')fwrite(STDERR,'NOTE 5c skipped on Windows (POSIX file modes)'.PHP_EOL);else{
$tmpd=sys_get_temp_dir().'/b1185-hardening-'.bin2hex(random_bytes(6));mkdir($tmpd,0700);$tf=$tmpd.'/A.php';file_put_contents($tf,'old');$gid=(int)stat($tf)['gid'];
$temp=B1185Files::tempFor($tf);B1185Files::stageReplace($tf,'new',0644,$gid,$temp,hash('sha256','old'));
$ok(file_get_contents($tf)==='old'&&file_get_contents($temp)==='new','STAGE_REPLACE_CHANGES_NOTHING_VISIBLE');
file_put_contents($tf,'drift');try{B1185Files::commitReplace($tf,$temp,hash('sha256','old'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_TARGET_CHANGED_BEFORE_RENAME'&&file_get_contents($tf)==='drift','COMMIT_REPLACE_REFUSES_DRIFT_AFTER_STAGING');
file_put_contents($tf,'old');$r=B1185Files::commitReplace($tf,$temp,hash('sha256','old'));$ok(($r['op']??null)==='RENAME_OVER_STAGED'&&file_get_contents($tf)==='new'&&!file_exists($temp),'COMMIT_REPLACE_POSITIVE_CONTROL');
$nf=$tmpd.'/N.php';$temp=B1185Files::tempFor($nf);B1185Files::stageNew($nf,'fresh',0644,$temp,$gid);$ok(!file_exists($nf),'STAGE_NEW_CREATES_NOTHING_VISIBLE');
file_put_contents($nf,'someone');try{B1185Files::commitNew($nf,$temp,hash('sha256','fresh'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='OVERLAY_NEW_TARGET_EXISTS'&&file_get_contents($nf)==='someone','COMMIT_NEW_NEVER_CLOBBERS');
unlink($nf);$r=B1185Files::commitNew($nf,$temp,hash('sha256','fresh'));$ok(($r['op']??null)==='LINK_NEW_STAGED'&&file_get_contents($nf)==='fresh'&&!file_exists($temp),'COMMIT_NEW_POSITIVE_CONTROL');
try{B1185Files::stageNew($nf,'x',0644,B1185Files::tempFor($nf),$gid);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_NEW_TARGET_EXISTS','STAGE_NEW_REFUSES_AN_EXISTING_TARGET');
try{B1185Files::commitReplace($tf,$tmpd.'/not-own.tmp',hash('sha256','new'));$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}$ok($error==='OVERLAY_REPLACE_SCOPE','COMMIT_REPLACE_ONLY_OWN_TEMPS');
foreach(scandir($tmpd) as $x)if($x!=='.'&&$x!=='..')unlink($tmpd.'/'.$x);rmdir($tmpd);}

// 6. The packer accepts the exact mtime link, and the smoke resolves it to a numeric version from the active file.
$cssPath=B1185InstallCoordinator::CSS_PATH;
$staticLink='<link rel="stylesheet" href="{{ \''.$cssPath.'?v=202611141\' }}">';
$mtimeLink='<link rel="stylesheet" href="'.$cssPath.'?v={{ @filemtime(public_path(\''.ltrim($cssPath,'/').'\')) ?: config(\'app.version\') }}">';
$ok(method_exists(B1185InstallCoordinator::class,'sourceCssVersion'),'PR332_CSS_VERSION_CONTRACT_MISSING');
$ok(B1185InstallCoordinator::sourceCssVersion($staticLink,$cssPath)==='202611141','PREDECESSOR_CSS_VERSION_IS_STATIC');
$ok(B1185InstallCoordinator::sourceCssVersion($mtimeLink,$cssPath,true)==='filemtime','APPROVED_CSS_VERSION_USES_FILE_MTIME');
foreach([['',true],[$mtimeLink,false],[$mtimeLink.$staticLink,true],[str_replace('public_path','base_path',$mtimeLink),true],[str_replace('app.version','app.name',$mtimeLink),true]] as [$link,$allowMtime]){
    try{B1185InstallCoordinator::sourceCssVersion($link,$cssPath,$allowMtime);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_CSS_VERSION','UNSUPPORTED_CSS_LINK_IS_REFUSED');
}
$version=$rc->getMethod('cssVersionFromFile');
$ok($version->invoke(null,__FILE__,'filemtime')===(string)filemtime(__FILE__),'CSS_SMOKE_VERSION_USES_ACTIVE_MTIME');
$ok($version->invoke(null,__FILE__.'.absent','202611141')==='202611141','CSS_ROLLBACK_VERSION_USES_PREDECESSOR_PIN');
try{$version->invoke(null,__FILE__.'.absent','filemtime');$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
$ok($error==='CSS_VERSION_MTIME_UNAVAILABLE','CSS_SMOKE_REFUSES_MISSING_MTIME');
if(B1185Payload::STOREFRONT_DIGESTS!==[]){
    $path=array_key_first(B1185Payload::STOREFRONT_DIGESTS);
    try{B1185InstallCoordinator::verifyStorefrontPayload([$path=>'tampered']);$error=null;}catch(RuntimeException $e){$error=$e->getMessage();}
    $ok($error==='PACKAGE_STOREFRONT_DIGEST_MISMATCH_'.$path,'APPROVED_STOREFRONT_STILL_REFUSES_TAMPERED_BYTES');
}
// 6. The host baseline of B1167b. The feed (PR 374) was merged on the host by hand (report 1139: three files differ from the B1169 manifest, two files more, one route more). B1185 starts from exactly that state and nothing else:
// the clean B1169 tree (B1167b never installed), a third digest, any mix and a missing or different feed file are each a HOLD (an exception here, nothing is written by baseline()).
$ok(array_keys(B1185InstallCoordinator::HOST_ADOPTED)===['app/Providers/AppServiceProvider.php','routes/web.php','config/services.php']&&B1185InstallCoordinator::HOST_ADOPTED['app/Providers/AppServiceProvider.php']==='db97de3dc8d037de947988e2a5ca297be4af7d060f085b1cde8e7758eb853701'&&B1185InstallCoordinator::HOST_ADOPTED['config/services.php']==='1f94ead06e5f90da84e8d9a51cebb0b8906a330ec178fd4443a095290dfa90b8'
    &&B1185InstallCoordinator::HOST_ADOPTED_NEW===['app/Services/AdFeedService.php'=>'695c991f9d5f7ddfd38882e50400495c284c29cf4e3e7ee463643f48a7f2efd5','app/Http/Controllers/AdFeedController.php'=>'d6750ed99a258e2a8d1772702def75b25c0ed79a43fc255af6c578150fc860ba'],'HOST_ADOPTED_PINS_ARE_THE_REPORT_1139_HOST_DIGESTS');
$ok(B1185InstallCoordinator::NEW_WEB_ROUTES===[]&&B1185InstallCoordinator::ROUTES_AFTER===B1185InstallCoordinator::ROUTES,'B1185_ADDS_NO_ROUTE');
$tmpB=sys_get_temp_dir().'/b1185-baseline-'.bin2hex(random_bytes(4));
$put=static function(string $rel,string $bytes)use($tmpB):void{$p=$tmpB.'/'.$rel;if(!is_dir(dirname($p)))mkdir(dirname($p),0700,true);file_put_contents($p,$bytes);};
$shared=array_keys(B1185InstallCoordinator::HOST_ADOPTED);$feed=array_keys(B1185InstallCoordinator::HOST_ADOPTED_NEW);$all=array_merge($shared,$feed);
$pinsT=[];$baseT=[];foreach($all as $p)$pinsT[$p]=hash('sha256','adopted:'.$p);foreach($shared as $p)$baseT[$p]=hash('sha256','clean:'.$p);
$lay=static function(string $mode,array $over=[])use($put,$all,$shared,$feed,$tmpB):void{
    foreach($all as $p)@unlink($tmpB.'/'.$p);
    foreach($shared as $p)$put($p,($mode==='clean'?'clean:':'adopted:').$p);
    if($mode==='adopted')foreach($feed as $p)$put($p,'adopted:'.$p);
    foreach($over as $p=>$bytes){if($bytes===null)@unlink($tmpB.'/'.$p);else $put($p,$bytes);}
};
$bl=static function()use($tmpB,$baseT,$pinsT):string{try{$found=B1185InstallCoordinator::baseline($tmpB,$baseT,$pinsT);return $found===$pinsT?'ADOPTED':'FOUND_OTHER:'.json_encode($found);}catch(RuntimeException $e){return $e->getMessage();}};
$lay('adopted');$ok($bl()==='ADOPTED','BASELINE_HOST_ADOPTED_IS_THE_ONLY_ACCEPTED_STATE:'.$bl());
$lay('clean');$ok($bl()==='HOST_BASELINE_IS_THE_CLEAN_B1169_TREE_B1167B_NOT_INSTALLED','BASELINE_CLEAN_B1169_IS_A_HOLD:'.$bl());
foreach($shared as $p){
    $lay('adopted',[$p=>'third']);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_THIRD_DIGEST_ON_AN_ADOPTED_TREE_HOLDS:'.$p);
    $lay('clean',[$p=>'third']);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_THIRD_DIGEST_ON_A_CLEAN_TREE_HOLDS:'.$p);
    $lay('adopted',[$p=>null]);$ok($bl()==='HOST_BASELINE_DIGEST_NEITHER_B1169_NOR_ADOPTED','BASELINE_MISSING_SHARED_FILE_HOLDS:'.$p);
    $lay('adopted',[$p=>'clean:'.$p]);$ok($bl()==='HOST_BASELINE_MIXED_B1169_AND_ADOPTED_FILES','BASELINE_MIX_HOLDS:'.$p);
}
foreach($feed as $p){
    $lay('adopted',[$p=>null]);$ok($bl()==='HOST_BASELINE_FEED_FILE_MISSING','BASELINE_WITHOUT_A_FEED_FILE_HOLDS:'.$p);
    $lay('adopted',[$p=>'third']);$ok($bl()==='HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS','BASELINE_FEED_FILE_OTHER_DIGEST_HOLDS:'.$p);
}
if(PHP_OS_FAMILY!=='Windows'){$lay('adopted');$o0=$tmpB.'/'.$feed[0];unlink($o0);symlink($tmpB.'/'.$shared[0],$o0);$ok($bl()==='HOST_BASELINE_FEED_FILE_DIGEST_DIFFERS','BASELINE_A_SYMLINK_AS_A_FEED_FILE_HOLDS');}
try{B1185InstallCoordinator::baseline($tmpB,[],$pinsT);$e6=null;}catch(RuntimeException $e){$e6=$e->getMessage();}$ok($e6==='HOST_BASELINE_PATH_NOT_IN_THE_B1169_MANIFEST','BASELINE_NEEDS_THE_THREE_MANIFEST_DIGESTS');
foreach($all as $p)@unlink($tmpB.'/'.$p);
// 7. The log gate (owner decision 2026-12-13): ONLY the known passkey line (ERROR "User authentication required." carrying the Webauthn exception class) is counted apart; every other error line still fails the gate.
$cls=B1185InstallCoordinator::PASSKEY_NOISE_CLASS;$clsJson=str_replace('\\','\\\\',$cls);
$noiseJson='[2026-12-13 03:12:44] production.ERROR: User authentication required. {"request_id":"r1","userId":2,"exception":"[object] ('.$clsJson.'(code: 0): User authentication required. at /vendor/x.php:10)'."\n[stacktrace]\n#0 /vendor/y.php(5): z()\n#1 {main}\n".'"} '."\n";
$noiseSingle='[2026-12-13 03:13:44] production.ERROR: User authentication required. {"userId":2,"exception":"[object] ('.$cls.'(code: 0): User authentication required."} '."\n";
$otherError='[2026-12-13 03:14:00] production.ERROR: SQLSTATE[HY000] boom {"exception":"[object] (PDOException(code: 0): boom)"} '."\n";
$scanDir=sys_get_temp_dir().'/b1185-logscan-'.bin2hex(random_bytes(4));mkdir($scanDir,0700);file_put_contents($scanDir.'/laravel-2026-12-13.log',"[2026-12-13 01:00:00] production.INFO: old {}\n[2026-12-13 01:00:01] production.ERROR: old error before the baseline {}\n");
$baseLog=LeanGates::logBaseline($scanDir);
$scanWith=static function(string $append)use($scanDir,$baseLog):array{file_put_contents($scanDir.'/laravel-2026-12-13.log',$append,FILE_APPEND);return B1185InstallCoordinator::newLogErrors($scanDir,$baseLog);};
$reset7=static function()use($scanDir):void{file_put_contents($scanDir.'/laravel-2026-12-13.log',"[2026-12-13 01:00:00] production.INFO: old {}\n[2026-12-13 01:00:01] production.ERROR: old error before the baseline {}\n");};
$s0=B1185InstallCoordinator::newLogErrors($scanDir,$baseLog);$ok($s0['newErrorLines']===0&&$s0['knownPasskeyNoiseLines']===0&&$s0['filesScanned']===1,'LOGSCAN_NOTHING_APPENDED_IS_CLEAN');
// (a) exactly the known line, JSON-escaped and single-backslash forms, plus its stack trace lines: no error, counted as noise.
$sa=$scanWith($noiseJson.$noiseSingle.$noiseJson);$ok($sa['newErrorLines']===0&&$sa['knownPasskeyNoiseLines']===3,'LOGSCAN_A_ONLY_THE_KNOWN_PASSKEY_LINES_PASS_AND_ARE_COUNTED:'.json_encode($sa));$reset7();
$ok(!str_contains(json_encode($sa),'request_id')&&array_keys($sa)===['filesScanned','appendedBytes','rotatedOrReplaced','newErrorLines','knownPasskeyNoiseLines'],'LOGSCAN_THE_REPORT_HOLDS_COUNTS_ONLY');
// (b) the known line plus one other ERROR line: the other one is an error (noise before or after, the order does not matter).
$sb=$scanWith($noiseJson.$otherError);$ok($sb['newErrorLines']===1&&$sb['knownPasskeyNoiseLines']===1,'LOGSCAN_B_KNOWN_LINE_PLUS_ANOTHER_ERROR_FAILS:'.json_encode($sb));$reset7();
$sb=$scanWith($otherError.$noiseJson);$ok($sb['newErrorLines']===1&&$sb['knownPasskeyNoiseLines']===1,'LOGSCAN_B_ANOTHER_ERROR_PLUS_KNOWN_LINE_FAILS:'.json_encode($sb));$reset7();
// (c) the message alone, the class alone, another level, another message with the class inside, and a stack line that carries both strings under a different error are all errors.
$msgOnly='[2026-12-13 03:15:00] production.ERROR: User authentication required. {"userId":2}'."\n";
$classOnly='[2026-12-13 03:15:01] production.ERROR: Something else {"exception":"[object] ('.$clsJson.'(code: 0): other)"}'."\n";
$critical='[2026-12-13 03:15:02] production.CRITICAL: User authentication required. {"exception":"[object] ('.$clsJson.'(code: 0): User authentication required.)"}'."\n";
$hidden='[2026-12-13 03:15:03] production.ERROR: DB is down, User authentication required. {"exception":"[object] ('.$clsJson.'(code: 0))"}'."\n";
$underErr=$otherError."#0 ".$clsJson." User authentication required.\n";
foreach(['MESSAGE_ONLY'=>$msgOnly,'CLASS_ONLY'=>$classOnly,'SAME_TEXT_AT_CRITICAL'=>$critical,'MESSAGE_NOT_FIRST'=>$hidden,'CONTINUATION_UNDER_ANOTHER_ERROR'=>$underErr] as $name=>$text){$sc=$scanWith($text);$ok($sc['newErrorLines']===1&&$sc['knownPasskeyNoiseLines']===0,'LOGSCAN_C_IS_AN_ERROR_'.$name.':'.json_encode($sc));$reset7();}
$ok(B1185InstallCoordinator::isKnownPasskeyNoise(rtrim($noiseJson,"\n"))===true&&B1185InstallCoordinator::isKnownPasskeyNoise(rtrim($msgOnly,"\n"))===false&&B1185InstallCoordinator::isKnownPasskeyNoise('')===false,'LOGSCAN_THE_PREDICATE_IS_THE_EXACT_SIGNATURE');
// Parity: without the known line the count is exactly what the shared LeanGates scan counts (nothing weakened), with it the two counts add up to the shared total.
$mixed="[2026-12-13 04:00:00] production.WARNING: w {}\n[2026-12-13 04:00:01] production.ERROR: e1 {}\n[2026-12-13 04:00:02] local.CRITICAL: c {}\n[2026-12-13 04:00:03] production.ALERT: a {}\n[2026-12-13 04:00:04] production.EMERGENCY: m {}\n  [2026-12-13 04:00:05] production.ERROR: indented {}\n#0 stack ERROR: not a header\n";
$sp=$scanWith($mixed);$shared=LeanGates::newLogErrors($scanDir,$baseLog);$ok($sp['newErrorLines']===4&&$sp['newErrorLines']===$shared['newErrorLines']&&$sp['knownPasskeyNoiseLines']===0,'LOGSCAN_PARITY_WITH_LEANGATES_WITHOUT_THE_KNOWN_LINE:'.json_encode([$sp,$shared]));
$sp=$scanWith($noiseJson.$noiseSingle);$shared=LeanGates::newLogErrors($scanDir,$baseLog);$ok($sp['newErrorLines']+$sp['knownPasskeyNoiseLines']===$shared['newErrorLines']&&$sp['knownPasskeyNoiseLines']===2,'LOGSCAN_PARITY_TOTAL_WITH_THE_KNOWN_LINES:'.json_encode([$sp,$shared]));$reset7();
try{B1185InstallCoordinator::newLogErrors($scanDir,['dev'=>-1,'ino'=>-1,'files'=>[]]);$e7=null;}catch(RuntimeException $e){$e7=$e->getMessage();}$ok($e7==='LOG_DIRECTORY_IDENTITY','LOGSCAN_REFUSES_A_FOREIGN_LOG_DIRECTORY');
@unlink($scanDir.'/laravel-2026-12-13.log');@rmdir($scanDir);
echo 'B1185_HARDENING_TESTS_RUN=',$n,PHP_EOL,'B1185_HARDENING_TESTS=PASS',PHP_EOL;
