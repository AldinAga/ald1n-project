<?php
declare(strict_types=1);
/**
 * CI unit tests of B1167OverlayProbe (no CMS, no web server): assess() over the OPcache state matrix (opcache.enable on/off x
 * extension loaded x status readable x running x restart pending / in progress), the B1162 production case (Report1129:
 * configured on, loaded, status readable, not running, restart pending), restartOnly() and the generated probe page itself.
 * Usage: php probe-test.php   (run once with and once without the OPcache extension; both must end in B1167_PROBE_TESTS=PASS)
 * @author Ald1n <https://ald1n.com>
 */
require __DIR__.'/../b1144/FreshnessProbe.php';
require __DIR__.'/OverlayProbe.php';

$failed=[];$count=0;
$check=static function(bool $ok,string $label)use(&$failed,&$count):void{$count++;if(!$ok)$failed[]=$label;};
$id=str_repeat('a',32);$path='/home/icaffeco/ald1n-project/apps/cms/current/app/Models/Order.php';$sha=str_repeat('b',64);

// A healthy response of the web worker: OPcache configured on, loaded, status readable, running, no restart.
$healthy=static fn(array $over=[]):array=>$over+['kind'=>B1167OverlayProbe::KIND,'id'=>$id,'php'=>'8.4.24','sapi'=>'litespeed','euid'=>1000,'docrootMatches'=>true,
    'opcacheLoaded'=>true,'opcacheIniEnabled'=>true,'opcacheEnabled'=>true,'statusAccess'=>true,'scriptsListed'=>true,'fileCacheOnly'=>false,'validateTimestamps'=>1,'revalidateFreq'=>2,
    'restartPending'=>false,'restartInProgress'=>false,'cacheFull'=>false,
    'realpathCacheTtl'=>'120','realpathCacheSize'=>'4096K','invalidationRequested'=>false,'invalidated'=>0,'compiledViewsInvalidated'=>0,'invalidationFailed'=>0,'vanishedCachedScripts'=>0,'globalReset'=>false,
    'files'=>[$path=>['sha256'=>$sha,'cached'=>true,'stale'=>false,'awaitingRecompile'=>false]]];
$assess=static fn(array $r):array=>B1167OverlayProbe::assess($r,$id,[$path=>$sha],['litespeed'],false,false,1000);
// The opcacheStatus gate (null = PASS); MISSING when the gate is absent.
$gate=static fn(array $a):?string=>array_key_exists('opcacheStatus',$a['gates'])?$a['gates']['opcacheStatus']:'MISSING';
// A missing restartOnly() is a failed check with its name, not a fatal error (so a RED run lists every reason).
$restartOnly=static function(array $f)use($check):bool{if(!method_exists(B1167OverlayProbe::class,'restartOnly')){$check(false,'RESTART_ONLY_METHOD_MISSING');return false;}return B1167OverlayProbe::restartOnly($f);};

// 1. Named cases with literal expectations (the oracle is this table, not the code under test).
$cases=[
    'HEALTHY_RUNNING'=>[[],null],
    'B1162_PRODUCTION_CASE_RESTART_PENDING_NOT_RUNNING'=>[['opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>true],'OVERLAY_OPCACHE_RESTARTING'],
    'RESTART_IN_PROGRESS_NOT_RUNNING'=>[['opcacheEnabled'=>false,'scriptsListed'=>false,'restartInProgress'=>true],'OVERLAY_OPCACHE_RESTARTING'],
    'RESTART_PENDING_WHILE_STILL_RUNNING'=>[['restartPending'=>true],'OVERLAY_OPCACHE_RESTARTING'],
    'NOT_RUNNING_NO_RESTART_FLAG'=>[['opcacheEnabled'=>false,'scriptsListed'=>false],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'NOT_RUNNING_RESTART_FLAGS_ABSENT'=>[['opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>null,'restartInProgress'=>null],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'NOT_RUNNING_RESTART_FLAG_NOT_A_BOOLEAN'=>[['opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>1,'restartInProgress'=>'yes'],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'STATUS_FALSE'=>[['statusAccess'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>null,'restartInProgress'=>null,'cacheFull'=>null],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'STATUS_FALSE_WITH_A_RESTART_FLAG_IS_STILL_UNAVAILABLE'=>[['statusAccess'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>true],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'EXTENSION_NOT_LOADED'=>[['opcacheLoaded'=>false,'statusAccess'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>null,'restartInProgress'=>null],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'NOT_LOADED_WITH_A_RESTART_FLAG_IS_STILL_UNAVAILABLE'=>[['opcacheLoaded'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartInProgress'=>true],'OVERLAY_OPCACHE_STATUS_UNAVAILABLE'],
    'INI_OFF_NOT_RUNNING'=>[['opcacheIniEnabled'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false],null],
    'INI_OFF_RESTART_FLAG_IS_NOT_A_RESTART'=>[['opcacheIniEnabled'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>true],null],
    'INI_OFF_BUT_RUNNING'=>[['opcacheIniEnabled'=>false],'OVERLAY_OPCACHE_STATE_AMBIGUOUS'],
    'CACHE_FULL_ALONE_IS_REPORTED_NOT_A_FAILURE'=>[['cacheFull'=>true],null],
];
foreach($cases as $label=>[$over,$want]){
    $a=$assess($healthy($over));
    $check($gate($a)===$want,'CASE_'.$label.'_GOT_'.json_encode($gate($a)));
}

// 2. Today's case: the restart is the ONLY failure, so the coordinator may wait and re-probe; the values tell "status false" from "enabled false".
$today=$assess($healthy(['opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>true]));
$check($today['failures']===['OVERLAY_OPCACHE_RESTARTING'],'TODAY_ONLY_FAILURE_IS_RESTARTING_'.json_encode($today['failures']));
$check($restartOnly($today['failures']),'TODAY_RESTART_ONLY_TRUE');
foreach(['statusAccess'=>true,'opcacheLoaded'=>true,'opcacheIniEnabled'=>true,'opcacheEnabled'=>false,'restartPending'=>true,'restartInProgress'=>false,'cacheFull'=>false] as $k=>$v)
    $check(array_key_exists($k,$today['values'])&&$today['values'][$k]===$v,'TODAY_VALUE_'.$k.'_'.json_encode($today['values'][$k]??'MISSING'));
$false=$assess($healthy(['statusAccess'=>false,'opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>null,'restartInProgress'=>null,'cacheFull'=>null]));
$check(($false['values']['statusAccess']??'MISSING')===false&&array_key_exists('restartPending',$false['values'])&&$false['values']['restartPending']===null&&$false['failures']===['OVERLAY_OPCACHE_STATUS_UNAVAILABLE']&&!$restartOnly($false['failures']),'STATUS_FALSE_IS_NOT_RETRIED');

// 3. restartOnly(): exactly the one code, nothing else alongside it, never an empty list.
$check(!$restartOnly([]),'RESTART_ONLY_EMPTY_FALSE');
$check(!$restartOnly(['OVERLAY_OPCACHE_RESTARTING','OVERLAY_WEB_TREE_CONTENT']),'RESTART_ONLY_WITH_ANOTHER_FAILURE_FALSE');
$check(!$restartOnly(['OVERLAY_OPCACHE_STATUS_UNAVAILABLE']),'RESTART_ONLY_UNAVAILABLE_FALSE');
$check($restartOnly(['OVERLAY_OPCACHE_RESTARTING','OVERLAY_OPCACHE_RESTARTING']),'RESTART_ONLY_DUPLICATES_OF_THE_ONE_CODE_TRUE');
$withContent=$assess($healthy(['opcacheEnabled'=>false,'scriptsListed'=>false,'restartPending'=>true,'files'=>[$path=>['sha256'=>str_repeat('c',64),'cached'=>false,'stale'=>false,'awaitingRecompile'=>false]]]));
$check(!$restartOnly($withContent['failures'])&&in_array('OVERLAY_WEB_TREE_CONTENT',$withContent['failures'],true),'RESTART_WITH_WRONG_CONTENT_IS_NOT_RETRIED');

// 4. The full matrix ini x loaded x status x running x pending x inProgress (64 combinations) against the rule stated here.
$n=0;
foreach([true,false] as $ini)foreach([true,false] as $loaded)foreach([true,false] as $status)foreach([true,false] as $running)foreach([true,false] as $pending)foreach([true,false] as $progress){
    $n++;$a=$assess($healthy(['opcacheIniEnabled'=>$ini,'opcacheLoaded'=>$loaded,'statusAccess'=>$status,'opcacheEnabled'=>$running,'scriptsListed'=>$running,'restartPending'=>$pending,'restartInProgress'=>$progress]));
    $want=$ini?(($loaded&&$status&&($pending||$progress))?'OVERLAY_OPCACHE_RESTARTING':((!$loaded||!$status||!$running)?'OVERLAY_OPCACHE_STATUS_UNAVAILABLE':null)):($running?'OVERLAY_OPCACHE_STATE_AMBIGUOUS':null);
    $check($gate($a)===$want,'MATRIX_'.json_encode([$ini,$loaded,$status,$running,$pending,$progress]).'_GOT_'.json_encode($gate($a)));
}
$check($n===64,'MATRIX_HAS_64_COMBINATIONS');

// 5. The generated probe page, executed in a child PHP with the request it expects: it reports the three new status fields (booleans when the status is readable, null when not).
$token=bin2hex(random_bytes(32));$plan=B1167OverlayProbe::plan($id,[$path=>$sha],'/home/icaffeco/ald1n-project/apps/cms/current/storage/framework/views');
$check(str_contains($plan['source'],"'restart_pending'")&&str_contains($plan['source'],"'restart_in_progress'")&&str_contains($plan['source'],"'cache_full'"),'SOURCE_READS_THE_RESTART_FIELDS');
$dir=sys_get_temp_dir().'/b1167-probe-test-'.bin2hex(random_bytes(6));mkdir($dir,0700);$page=$dir.'/probe.php';
file_put_contents($page,B1167OverlayProbe::source($id,hash('sha256',$token),time()+600,[$path],'/x/storage/framework/views'));
$runner=$dir.'/run.php';file_put_contents($runner,'<?php $_SERVER["REQUEST_METHOD"]="GET";$_SERVER["HTTP_HOST"]="cms.ald1n.com";$_SERVER["HTTP_X_ALD1N_RELEASE_PROBE"]=$argv[2];$_SERVER["DOCUMENT_ROOT"]=dirname($argv[1]);require $argv[1];');
// The child gets this process's OPcache CLI switch, so the workflow's two runs (enable_cli=1 and =0) reach both branches of the page.
$opcacheOn=extension_loaded('Zend OPcache')&&in_array(strtolower((string)ini_get('opcache.enable_cli')),['1','on','yes','true'],true)?'1':'0';
$out=(string)shell_exec(escapeshellarg(PHP_BINARY).' -d opcache.enable_cli='.$opcacheOn.' '.escapeshellarg($runner).' '.escapeshellarg($page).' '.escapeshellarg($token));
$j=json_decode($out,true);
$check(is_array($j)&&($j['kind']??null)===B1167OverlayProbe::KIND,'PAGE_ANSWERS_WITH_ITS_KIND_'.substr($out,0,200));
if(is_array($j)){
    foreach(['restartPending','restartInProgress','cacheFull'] as $k)$check(array_key_exists($k,$j)&&(($j['statusAccess']??null)===true?is_bool($j[$k]):$j[$k]===null),'PAGE_FIELD_'.$k.'_'.json_encode($j[$k]??'MISSING').'_STATUS_'.json_encode($j['statusAccess']??null));
    echo 'PAGE_OPCACHE='.json_encode(array_intersect_key($j,array_flip(['opcacheLoaded','opcacheIniEnabled','opcacheEnabled','statusAccess','restartPending','restartInProgress','cacheFull']))).PHP_EOL;
}
@unlink($page);@unlink($runner);@rmdir($dir);

// 6. Release-tree invalidation (B1167, after the vendor swap and after the rollback): the roots are scoped, only an invalidating request touches them, and a cached
// script under a root is invalidated per file while a script outside every root and the listed targets are not counted as tree scripts.
foreach(['relative/tree','/','/a/b/','/a/../b/c','/a/./b/c',"/a/b/c\n",'/ab'] as $bad){$thrown=false;try{B1167OverlayProbe::plan($id,[$path=>$sha],'/home/icaffeco/ald1n-project/apps/cms/current/storage/framework/views',null,[$bad]);}catch(RuntimeException $e){$thrown=$e->getMessage()==='OVERLAY_PROBE_TREE_SCOPE';}$check($thrown,'TREE_SCOPE_REFUSED_'.json_encode($bad));}
$plan=B1167OverlayProbe::plan($id,[$path=>$sha],'/home/icaffeco/ald1n-project/apps/cms/current/storage/framework/views',null,['/home/icaffeco/ald1n-project/apps/cms/current']);
$check(str_contains($plan['source'],"'/home/icaffeco/ald1n-project/apps/cms/current'")&&!str_contains($plan['source'],'opcache_reset'),'TREE_ROOT_IN_SOURCE_AND_NO_RESET');
$check(str_contains(B1167OverlayProbe::source($id,hash('sha256',$token),time()+600,[$path],'/x/storage/framework/views'),'$trees='.var_export([],true).';'),'NO_TREE_ROOT_WITHOUT_A_PLAN_ROOT');
if($opcacheOn==='1'&&function_exists('opcache_compile_file')){
    $dir=sys_get_temp_dir().'/b1167-tree-test-'.bin2hex(random_bytes(6));mkdir($dir.'/tree/vendor',0700,true);mkdir($dir.'/other',0700);mkdir($dir.'/tree/storage/framework/views',0700,true);
    file_put_contents($dir.'/tree/vendor/A.php',"<?php\nreturn 1;\n");file_put_contents($dir.'/other/B.php',"<?php\nreturn 2;\n");
    $page=$dir.'/tree/probe.php';file_put_contents($page,B1167OverlayProbe::source($id,hash('sha256',$token),time()+600,[$dir.'/tree/vendor/A.php'],$dir.'/tree/storage/framework/views',[$dir.'/tree']));
    // One child process: compile a tree script outside the target list and one outside the tree, then run the page with the invalidation header.
    file_put_contents($dir.'/tree/C.php',"<?php\nreturn 3;\n");
    $runner=$dir.'/run.php';file_put_contents($runner,'<?php opcache_compile_file($argv[3]."/tree/C.php");opcache_compile_file($argv[3]."/other/B.php");$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["HTTP_HOST"]="cms.ald1n.com";$_SERVER["HTTP_X_ALD1N_RELEASE_PROBE"]=$argv[2];$_SERVER["HTTP_X_ALD1N_RELEASE_INVALIDATE"]="YES";$_SERVER["DOCUMENT_ROOT"]=dirname($argv[1]);require $argv[1];');
    $out=(string)shell_exec(escapeshellarg(PHP_BINARY).' -d opcache.enable_cli=1 -d opcache.file_update_protection=0 '.escapeshellarg($runner).' '.escapeshellarg($page).' '.escapeshellarg($token).' '.escapeshellarg($dir));
    $j=json_decode($out,true);
    $check(is_array($j)&&($j['trees']??null)===1&&($j['treeScriptsInvalidated']??null)===1&&($j['invalidationFailed']??null)===0&&($j['globalReset']??null)===false,'TREE_SCRIPT_INVALIDATED_PER_FILE_'.json_encode(is_array($j)?array_intersect_key($j,array_flip(['trees','treeScriptsInvalidated','treeScriptsNoLongerCached','invalidated','invalidationFailed','vanishedCachedScripts'])):substr($out,0,300)));
    foreach([$dir.'/tree/vendor/A.php',$dir.'/tree/C.php',$dir.'/other/B.php',$page,$runner] as $f)@unlink($f);foreach([$dir.'/tree/storage/framework/views',$dir.'/tree/storage/framework',$dir.'/tree/storage',$dir.'/tree/vendor',$dir.'/tree',$dir.'/other',$dir] as $d)@rmdir($d);
}else echo 'NOTE tree invalidation run needs OPcache CLI (the workflow runs this file with opcache.enable_cli=1 too)'.PHP_EOL;

echo 'B1167_PROBE_TESTS_RUN='.$count.PHP_EOL;
if($failed!==[]){echo 'B1167_PROBE_TESTS=FAIL'.PHP_EOL;foreach($failed as $f)echo 'FAILED '.$f.PHP_EOL;exit(1);}
echo 'B1167_PROBE_TESTS=PASS'.PHP_EOL;
