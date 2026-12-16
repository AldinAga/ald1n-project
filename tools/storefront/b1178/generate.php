<?php
declare(strict_types=1);
/**
 * B1178 payload generator: the ONE command from a target commit and the CI vendor list to Payload.php and README-SR.md.
 *   php tools/storefront/b1178/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1149-B1177-INSTALLER-*.md>] [--vendor-tsv <file>] [--check]
 * B1178 ships the vendor update of PR 447: composer.lock (the ONLY git file of the payload) plus the vendor/ files that differ between two composer installs of the old and the new lock, built in CI
 * (composer install --no-dev --optimize-autoloader, never on the host). The vendor list is tools/storefront/b1178/vendor-ship.tsv (path, pre, post; pre ABSENT for a new file), derived by the CI job
 * from the two runtimes; this generator checks its shape, that every path is an allowed one (the twelve packages and the composer metadata, B1178InstallCoordinator::shippedVendor) and that no row deletes a file.
 * Proofs, all from git and from the pinned layers (nothing is read from a working tree or from the host):
 *  - the diff base..target inside apps/cms/current is exactly composer.lock (modified), its pre digest is the post digest of the last pinned layer that shipped it (B1168) and it equals the base blob;
 *  - the vendor rows are sorted, unique and stay inside the allowlist; the steps are: new vendor files (group A), modified vendor files (group B), composer.lock (B), the composer metadata (B), installed.json last;
 *  - the coordinator constants VENDOR_SHIP_SHA256, VENDOR_SHIP_FILES, VENDOR_SHIP_NEW and VENDOR_SHIP_LOCK equal what this run computes (a difference prints the values and writes nothing).
 * Writes Payload.php (class B1178Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$check=false;$tsvFile=__DIR__.'/vendor-ship.tsv';
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--vendor-tsv')$tsvFile=$args[++$i];
    elseif($a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
require __DIR__.'/B1178InstallCoordinator.php';
require __DIR__.'/../b1177/Payload.php';
require __DIR__.'/../b1168/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=B1177Payload::SOURCE_COMMIT;
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if(trim((string)$git(['rev-parse','--verify',$base.'^{commit}']))!==$base)throw new RuntimeException('GENERATE_THE_B1177_PAYLOAD_SOURCE_IS_NOT_IN_THE_CHECKOUT');
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_B1177_PAYLOAD_SOURCE');
if($src===$base)throw new RuntimeException('GENERATE_TARGET_IS_THE_BASE');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
// ---- the git diff is exactly composer.lock --------------------------------------------------------------------------------------------------------------------------------
$diff=[];foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',$base,$src,'--',rtrim(CMS,'/')]))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');$diff[$m[2]]=$m[1];}
if($diff!==['composer.lock'=>'M'])throw new RuntimeException('GENERATE_THE_DIFF_IS_NOT_EXACTLY_COMPOSER_LOCK_'.implode(',',array_keys($diff)));
$lockPre=hash('sha256',$blob($base,'composer.lock'));$lockPost=hash('sha256',$blob($src,'composer.lock'));
if(B1168Payload::DIGESTS['composer.lock'][1]!==$lockPre)throw new RuntimeException('GENERATE_THE_BASE_LOCK_IS_NOT_THE_LAST_PINNED_LAYER_ONE');
if($lockPre===$lockPost)throw new RuntimeException('GENERATE_UNCHANGED_composer.lock');
// ---- the CI vendor list -----------------------------------------------------------------------------------------------------------------------------------------------------------
if(!is_file($tsvFile))throw new RuntimeException('GENERATE_VENDOR_TSV_MISSING_'.$tsvFile);
$tsv=(string)file_get_contents($tsvFile);if(str_contains($tsv,"\r")||!str_ends_with($tsv,"\n"))throw new RuntimeException('GENERATE_VENDOR_TSV_FORMAT');
$lines=explode("\n",rtrim($tsv,"\n"));if(array_shift($lines)!=="path\tpre\tpost")throw new RuntimeException('GENERATE_VENDOR_TSV_HEADER');
$rows=[];$prev='';foreach($lines as $l){$c=explode("\t",$l);if(count($c)!==3)throw new RuntimeException('GENERATE_VENDOR_TSV_ROW');[$p,$a,$b]=$c;
    if(!B1178InstallCoordinator::shippedVendor($p)||preg_match('~^[A-Za-z0-9_./@+-]+$~D',$p)!==1)throw new RuntimeException('GENERATE_VENDOR_PATH_NOT_ALLOWED_'.$p);
    if($p<=$prev||isset($rows[$p]))throw new RuntimeException('GENERATE_VENDOR_TSV_NOT_SORTED_OR_DUPLICATE_'.$p);$prev=$p;
    if(($a!=='ABSENT'&&preg_match('/^[a-f0-9]{64}$/D',$a)!==1)||preg_match('/^[a-f0-9]{64}$/D',$b)!==1)throw new RuntimeException('GENERATE_VENDOR_TSV_DIGEST_'.$p.($b==='ABSENT'?'_A_DELETE_IS_NOT_SHIPPED':''));
    if($a===$b)throw new RuntimeException('GENERATE_VENDOR_UNCHANGED_'.$p);
    $rows[$p]=[$a==='ABSENT'?null:$a,$b];}
if($rows===[])throw new RuntimeException('GENERATE_VENDOR_TSV_EMPTY');
foreach(B1178InstallCoordinator::VENDOR_META as $m)if(isset($rows[$m])&&$rows[$m][0]===null)throw new RuntimeException('GENERATE_VENDOR_META_CANNOT_BE_NEW_'.$m);
if(!isset($rows['vendor/composer/installed.json']))throw new RuntimeException('GENERATE_VENDOR_INSTALLED_JSON_MISSING');
// ---- the steps ----------------------------------------------------------------------------------------------------------------------------------------------------------------------
$meta=B1178InstallCoordinator::VENDOR_META;$steps=[];$digests=[];
foreach($rows as $p=>[$a,$b])if($a===null)$steps[]=[$p,'new','A','V'];
foreach($rows as $p=>[$a,$b])if($a!==null&&!in_array($p,$meta,true))$steps[]=[$p,'modified','B','V'];
$steps[]=['composer.lock','modified','B','M'];
foreach($meta as $m)if(isset($rows[$m]))$steps[]=[$m,'modified','B','V'];
foreach($steps as [$p,,,$sk])$digests[$p]=$p==='composer.lock'?[$lockPre,$lockPost]:$rows[$p];
$new=array_values(array_filter($steps,static fn($s)=>$s[1]==='new'));$vendorFiles=count($rows);$vendorNew=count($new);
$tsvNow=B1178InstallCoordinator::vendorShipTsv($steps,$digests);if($tsvNow!==$tsv)throw new RuntimeException('GENERATE_VENDOR_TSV_IS_NOT_WHAT_THE_STEPS_STAND_FOR');
$tsvSha=hash('sha256',$tsv);
$want=['VENDOR_SHIP_SHA256'=>$tsvSha,'VENDOR_SHIP_FILES'=>$vendorFiles,'VENDOR_SHIP_NEW'=>$vendorNew,'VENDOR_SHIP_LOCK'=>[$lockPre,$lockPost]];
$have=['VENDOR_SHIP_SHA256'=>B1178InstallCoordinator::VENDOR_SHIP_SHA256,'VENDOR_SHIP_FILES'=>B1178InstallCoordinator::VENDOR_SHIP_FILES,'VENDOR_SHIP_NEW'=>B1178InstallCoordinator::VENDOR_SHIP_NEW,'VENDOR_SHIP_LOCK'=>B1178InstallCoordinator::VENDOR_SHIP_LOCK];
if($want!==$have){fwrite(STDERR,"COORDINATOR_VENDOR_CONSTANTS_DIFFER the coordinator must carry:\n".json_encode($want,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES)."\n");throw new RuntimeException('GENERATE_COORDINATOR_VENDOR_CONSTANTS_DIFFER');}
// ---- everything else is the pinned B1177 state ----------------------------------------------------------------------------------------------------------------------------
$routes=B1178InstallCoordinator::B1177_ROUTES;$routesAfter=$routes;$treeBefore=B1178InstallCoordinator::B1177_TREE_FILES;$treeAfter=$treeBefore+$vendorNew;
if(B1177Payload::TREE_FILES_AFTER!==$treeBefore||B1177Payload::ROUTES_AFTER!==$routes)throw new RuntimeException('GENERATE_B1177_COUNTS_DIFFER_FROM_REPORT_1149');
$prior=[];$seen=[];
foreach([B1177Payload::SOURCE_MARKERS,B1177Payload::PRIOR_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if(count($prior)<40&&$a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[])throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$reportSha=null;$stateId=null;
if($reportFile===null){$d=$repo.'/docs/operations';foreach(glob($d.'/1149-B1177-INSTALLER-*.md')?:[] as $f)$reportFile=$f;}
if($reportFile!==null){
    if(preg_match(B1178InstallCoordinator::B1177_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1149_B1177_'.basename($reportFile));
    $rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
    if(!preg_match('~\.ald1n-b1177-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
    foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$treeBefore.'[,}]~','~"routeCount":'.$routes.'[,}]~','~^B1177_FINAL='.preg_quote(B1178InstallCoordinator::B1177_PASS,'~').'$~m','~^B1177_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1177_TERMINAL_PASS_'.$rx);
    if(!hash_equals(B1178InstallCoordinator::B1177_REPORT_SHA256,$reportSha)||$stateId!==B1178InstallCoordinator::B1177_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1149');}
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$b1177Layer=[];foreach(B1177Payload::STEPS as [$p])$b1177Layer[$p]=[B1177Payload::DIGESTS[$p][0],B1177Payload::DIGESTS[$p][1]];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1178/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1178Payload\n{\n";
$out.="    // ===== B1178_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1178_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=array (\n);\n    public const NEW_MIGRATIONS=array (\n);\n    public const NEW_TABLES=array (\n);\n    public const NEW_COLUMNS=array (\n);\n";
$out.="    public const RAN=".B1177Payload::RAN_AFTER.";\n    public const RAN_AFTER=".B1177Payload::RAN_AFTER.";\n    public const ORPHANS_ALL=".$v(B1177Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routesAfter.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=array (\n);\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=array (\n);\n    public const VIEW_CHECKS=array (\n);\n    public const SOURCE_MARKERS=array (\n);\n    public const PROOF_CLASSES=array (\n);\n    public const PROVIDER_BINDINGS=".$v(B1177Payload::PROVIDER_BINDINGS).";\n";
$out.="    public const ADMIN_CSS_PATHS=array (\n);\n    public const TIGHT_ORDER=array (\n);\n";
$out.="    public const EXCLUDED_FILES=array (\n);\n";
$out.="    public const STOREFRONT_DIGESTS=[\n    ];\n";
$out.="    public const B1172_LAYER=".$v(B1177Payload::B1172_LAYER).";\n    public const B1173_LAYER=".$v(B1177Payload::B1173_LAYER).";\n    public const B1174_LAYER=".$v(B1177Payload::B1174_LAYER).";\n    public const B1175_LAYER=".$v(B1177Payload::B1175_LAYER).";\n    public const B1176_LAYER=".$v(B1177Payload::B1176_LAYER).";\n    public const B1177_LAYER=".$v($b1177Layer).";\n    public const PRE_PROVENANCE=array (\n);\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".$vendorNew.";\n    public const MODIFIED_FILES=".(count($steps)-$vendorNew).";\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha??str_repeat('0',64)).";\n    public const CHAIN_STATE_ID=".$v($stateId??str_repeat('0',32)).";\n    public const CHAIN_PINS_FILLED=".($reportSha===null?'false':'true').";\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$chainReport=1149;$nextReport=$chainReport;
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $pk=[];foreach($rows as $p=>$unused)if(preg_match('~^vendor/([^/]+/[^/]+)/~',$p,$mm)===1)$pk[$mm[1]]=($pk[$mm[1]]??0)+1;ksort($pk);
    $pkList=implode("\n",array_map(static fn($n,$c)=>'- `'.$n.'` ('.$c.' fajlova)',array_keys($pk),$pk));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)$vendorNew,'{{MOD}}'=>(string)(count($steps)-$vendorNew),'{{VENDOR_FILES}}'=>(string)$vendorFiles,'{{PACKAGES}}'=>(string)count($pk),'{{PACKAGE_LIST}}'=>$pkList,'{{TSV_SHA}}'=>$tsvSha,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport,'{{RAN}}'=>(string)B1177Payload::RAN_AFTER];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>count($steps),'vendorFiles'=>$vendorFiles,'new'=>$vendorNew,'packages'=>count($pk??[]),'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'priorMarkers'=>count($prior),'tsvSha256'=>$tsvSha,'lock'=>[$lockPre,$lockPost],'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
