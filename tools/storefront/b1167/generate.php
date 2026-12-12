<?php
declare(strict_types=1);
/**
 * B1167 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1167/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1138-B1169-INSTALLER-*.md>] [--base <sha>] [--prev-payload <Payload.php>] [--check]
 * B1167 ships NO file: it only deletes. The delete steps are the EXPLICIT owner decision of 2026-12-11 (B1167InstallCoordinator::DELETE_PINS), never derived from a diff.
 * --ship-vendor and --ship-config are REFUSED (nothing is shipped: no vendor bytes, no config, no composer.lock). The predecessor Payload.php defaults to ../b1169 (its SOURCE_COMMIT is this payload's BASE_COMMIT).
 * --chain-report is the byte copy of the report of the installed predecessor (default: the 1138 report of the target tree under docs/operations): it must be the 1138-B1169 report, carry
 * B1169_FINAL=<B1169_PASS>, B1169_PHASE="INSTALLED_PASS", EXIT=0 and the tree/route counts of the predecessor, and its sha256 and state id must be the ones pinned in the coordinator.
 * Reads git only (never a working tree). At the target none of the five paths may exist and nothing may reference them; where the path exists at the base its blob must hash to the pin.
 * Writes Payload.php (class B1167Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$baseArg=null;$prevPayload=__DIR__.'/../b1169/Payload.php';$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--report'||$a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--ship-vendor'||$a==='--ship-config')throw new RuntimeException('GENERATE_'.strtoupper(ltrim(str_replace('-','_',$a),'_')).'_IS_NOT_AVAILABLE_IN_B1167');
    elseif($a==='--base')$baseArg=$args[++$i];elseif($a==='--prev-payload')$prevPayload=$args[++$i];elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
const CMS='apps/cms/current/';
require __DIR__.'/B1167InstallCoordinator.php';
$prevText=(string)file_get_contents($prevPayload);if(!preg_match('/final class (\w+)/',$prevText,$pm))throw new RuntimeException('GENERATE_PREV_PAYLOAD');if(!class_exists($pm[1],false))require $prevPayload;$P=$pm[1];
$B_TREE=$P::TREE_FILES_AFTER;$B_ROUTES=$P::ROUTES_AFTER;$B_RAN=$P::RAN_AFTER;
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=$baseArg===null?$P::SOURCE_COMMIT:trim((string)$git(['rev-parse','--verify',$baseArg.'^{commit}']));
if($base!==$P::SOURCE_COMMIT)throw new RuntimeException('GENERATE_BASE_IS_NOT_THE_PREVIOUS_PAYLOAD_SOURCE_PASS_THE_RIGHT_--prev-payload');
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_PREVIOUS_PAYLOAD_SOURCE');
if($src===$base)throw new RuntimeException('GENERATE_TARGET_IS_THE_PREVIOUS_PAYLOAD_SOURCE');
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
// The explicit delete list. ReleaseIntegrityCommand.php is a retained orphan of the predecessor chain (absent from git since PR 289); the other four are plain files that exist at the base.
$pins=B1167InstallCoordinator::DELETE_PINS;$prevOrphans=defined($P.'::ORPHANS_ALL')?constant($P.'::ORPHANS_ALL'):[];
if(count($pins)!==5)throw new RuntimeException('GENERATE_DELETE_PINS_ARE_NOT_THE_FIVE_OF_THE_OWNER_DECISION');
$steps=[];$digests=[];$orphansAfter=$prevOrphans;
foreach($pins as $p=>$pre){
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..')||preg_match('/^[a-f0-9]{64}$/D',$pre)!==1)throw new RuntimeException('GENERATE_DELETE_PIN_'.$p);
    $atBase=$tryBlob($base,$p);$orph=isset($prevOrphans[$p]);
    if($orph){if($atBase!==null||$prevOrphans[$p]!==$pre)throw new RuntimeException('GENERATE_DELETE_ORPHAN_PIN_IS_NOT_THE_PREDECESSOR_ORPHAN_'.$p);unset($orphansAfter[$p]);}
    elseif($atBase===null||!hash_equals($pre,hash('sha256',$atBase)))throw new RuntimeException('GENERATE_DELETE_PIN_IS_NOT_THE_BLOB_AT_THE_BASE_'.$p);
    if($tryBlob($src,$p)!==null)throw new RuntimeException('GENERATE_DELETE_PATH_STILL_EXISTS_AT_THE_TARGET_'.$p);
    $steps[]=[$p,'delete','B','M'];$digests[$p]=[$pre,null];
}
// Nothing at the target may name a deleted file or the removed artisan command (the five files are dead code; tests/ and docs/ are not part of the runtime and are not searched).
$pat='ald1n-liquid-glass-r3|liquid-glass-web/|ReleaseIntegrityCommand|release-integrity';
$scope=array_map(static fn($d)=>'apps/cms/current/'.$d,['app','bootstrap','resources','public','routes','config','database','bin']);
$hit=trim((string)$git(array_merge(['grep','-l','-E',$pat,$src,'--'],$scope),false));if($hit!=='')throw new RuntimeException('GENERATE_THE_TARGET_STILL_NAMES_A_DELETED_FILE_'.str_replace("\n",',',$hit));
// Source markers of the predecessor chain: the B1169 markers are prior knowledge now; both lists are kept while the needle is still in the base and the target bytes (renumbered, at most 40).
$prior=[];$seen=[];
foreach([$P::PRIOR_MARKERS,$P::SOURCE_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if($a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[]||count($prior)>40)throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$deleted=count($steps);$treeBefore=$B_TREE;$treeAfter=$treeBefore-$deleted;
if($reportFile===null){$reportFile=$repo.'/docs/operations/1138-B1169-INSTALLER-20261211-111839.md';if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_PASS_--chain-report');}
if(preg_match(B1167InstallCoordinator::B1169_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1138_B1169_'.basename($reportFile));
$rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
if(!preg_match('~\.ald1n-b1169-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$B_TREE.'[,}]~','~"routeCount":'.$B_ROUTES.'[,}]~','~^B1169_FINAL='.preg_quote(B1167InstallCoordinator::B1169_PASS,'~').'$~m','~^B1169_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1169_TERMINAL_PASS_'.$rx);
if(!hash_equals(B1167InstallCoordinator::B1169_REPORT_SHA256,$reportSha)||$stateId!==B1167InstallCoordinator::B1169_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1138');
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1167/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1167Payload\n{\n";
$out.="    // ===== B1167_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1167_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=array (\n);\n    public const NEW_MIGRATIONS=array (\n);\n    public const NEW_TABLES=array (\n);\n    public const NEW_COLUMNS=array (\n);\n";
$out.="    public const RAN=".$B_RAN.";\n    public const RAN_AFTER=".$B_RAN.";\n    public const ORPHANS_ALL=".$v($orphansAfter).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$B_ROUTES.";\n    public const ROUTES_AFTER=".$B_ROUTES.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=array (\n);\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=array (\n);\n    public const VIEW_CHECKS=array (\n);\n    public const SOURCE_MARKERS=array (\n);\n    public const PROOF_CLASSES=array (\n);\n    public const PROVIDER_BINDINGS=array (\n);\n    public const ADMIN_CSS_PATHS=array (\n);\n    public const TIGHT_ORDER=array (\n);\n    public const EXCLUDED_FILES=array (\n);\n    public const STOREFRONT_DIGESTS=[\n    ];\n";
$out.="    public const FILES=".$deleted.";\n    public const NEW_FILES=0;\n    public const MODIFIED_FILES=0;\n    public const DELETED_FILES=".$deleted.";\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha).";\n    public const CHAIN_STATE_ID=".$v($stateId).";\n    public const CHAIN_PINS_FILLED=true;\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
// The report number the owner's wrapper reserves: one above the highest number of the chain report and of the reports under docs/operations of the target (the wrapper counts the host directory itself).
$chainReport=(int)substr(basename($reportFile),0,4);$nextReport=$chainReport;
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]); // B1167b: reports archived after the source commit (1139 = the HOLD of the first attempt) count too
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $list=implode("\n",array_map(static fn($p)=>'- `'.$p.'`',array_keys($pins)));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{DELETED}}'=>(string)$deleted,'{{DELETE_LIST}}'=>$list,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$B_ROUTES,'{{RAN}}'=>(string)$B_RAN,'{{ORPHANS_LEFT}}'=>(string)count($orphansAfter),'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'deleted'=>$deleted,'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'orphansLeft'=>count($orphansAfter),'priorMarkers'=>count($prior),'routes'=>$B_ROUTES,'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
