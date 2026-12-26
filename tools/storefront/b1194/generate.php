<?php
declare(strict_types=1);
/**
 * B1194 payload generator: the ONE command from a target commit and the CI vendor list to Payload.php and README-SR.md.
 *   php tools/storefront/b1194/generate.php <target sha> [--repo <dir>] [--check]
 * B1194 ships the composer.lock refresh of PR 520: composer.lock (the ONLY git file of the payload) plus the vendor/ rows of vendor-ship.tsv, derived in CI (derive-vendor-ship.php), never on the host.
 * Proofs, all from git and from the pinned layers:
 *  - the diff B1193 payload source..target inside apps/cms/current (without tests/ and docs/) is exactly composer.lock, and its pre digest is the post digest of the B1178 layer;
 *  - the vendor rows are sorted, unique, inside the allowlist and delete nothing; order: new files (group A), modified files (group B), composer.lock, the composer metadata, installed.json last;
 *  - the coordinator constants VENDOR_SHIP_* equal what this run computes.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
require __DIR__.'/B1194InstallCoordinator.php';
require __DIR__.'/../b1178/Payload.php';
require __DIR__.'/../b1193/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0]);return null;}return $o;};
$base=B1193Payload::SOURCE_COMMIT;
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if($src===$base||$git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_B1193_PAYLOAD_SOURCE');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
$diff=[];foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',$base,$src,'--',rtrim(CMS,'/')]))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');if(str_starts_with($m[2],'tests/')||str_starts_with($m[2],'docs/')||$m[2]==='CHANGELOG.md'||$m[2]==='.gitignore')continue;$diff[$m[2]]=$m[1];}
if($diff!==['composer.lock'=>'M'])throw new RuntimeException('GENERATE_THE_DIFF_IS_NOT_EXACTLY_COMPOSER_LOCK_'.implode(',',array_keys($diff)));
$lockPre=hash('sha256',$blob($base,'composer.lock'));$lockPost=hash('sha256',$blob($src,'composer.lock'));
if(B1178Payload::DIGESTS['composer.lock'][1]!==$lockPre||$lockPre===$lockPost)throw new RuntimeException('GENERATE_THE_BASE_LOCK_IS_NOT_THE_B1178_ONE');
$tsv=(string)file_get_contents(__DIR__.'/vendor-ship.tsv');if(str_contains($tsv,"\r")||!str_ends_with($tsv,"\n"))throw new RuntimeException('GENERATE_VENDOR_TSV_FORMAT');
$lines=explode("\n",rtrim($tsv,"\n"));if(array_shift($lines)!=="path\tpre\tpost")throw new RuntimeException('GENERATE_VENDOR_TSV_HEADER');
$rows=[];$prev='';foreach($lines as $l){$c=explode("\t",$l);if(count($c)!==3)throw new RuntimeException('GENERATE_VENDOR_TSV_ROW');[$p,$a,$b]=$c;
    if(!B1194InstallCoordinator::shippedVendor($p)||preg_match('~^[A-Za-z0-9_./@+-]+$~D',$p)!==1)throw new RuntimeException('GENERATE_VENDOR_PATH_NOT_ALLOWED_'.$p);
    if(strcmp($p,$prev)<=0)throw new RuntimeException('GENERATE_VENDOR_TSV_NOT_SORTED_OR_DUPLICATE_'.$p);$prev=$p;
    if(($a!=='ABSENT'&&preg_match('/^[a-f0-9]{64}$/D',$a)!==1)||preg_match('/^[a-f0-9]{64}$/D',$b)!==1||$a===$b)throw new RuntimeException('GENERATE_VENDOR_TSV_DIGEST_'.$p);
    $rows[$p]=[$a==='ABSENT'?null:$a,$b];}
$meta=B1194InstallCoordinator::VENDOR_META;
foreach($meta as $m)if(isset($rows[$m])&&$rows[$m][0]===null)throw new RuntimeException('GENERATE_VENDOR_META_CANNOT_BE_NEW_'.$m);
if(!isset($rows['vendor/composer/installed.json']))throw new RuntimeException('GENERATE_VENDOR_INSTALLED_JSON_MISSING');
$steps=[];$digests=[];
foreach($rows as $p=>[$a])if($a===null)$steps[]=[$p,'new','A','V'];
foreach($rows as $p=>[$a])if($a!==null&&!in_array($p,$meta,true))$steps[]=[$p,'modified','B','V'];
$steps[]=['composer.lock','modified','B','M'];
foreach($meta as $m)if(isset($rows[$m]))$steps[]=[$m,'modified','B','V'];
foreach($steps as [$p])$digests[$p]=$p==='composer.lock'?[$lockPre,$lockPost]:$rows[$p];
$vendorNew=count(array_filter($steps,static fn($s)=>$s[1]==='new'));$tsvSha=hash('sha256',$tsv);
if(B1194InstallCoordinator::vendorShipTsv($steps,$digests)!==$tsv)throw new RuntimeException('GENERATE_VENDOR_TSV_IS_NOT_WHAT_THE_STEPS_STAND_FOR');
if([B1194InstallCoordinator::VENDOR_SHIP_SHA256,B1194InstallCoordinator::VENDOR_SHIP_FILES,B1194InstallCoordinator::VENDOR_SHIP_NEW,B1194InstallCoordinator::VENDOR_SHIP_LOCK]!==[$tsvSha,count($rows),$vendorNew,[$lockPre,$lockPost]])throw new RuntimeException('GENERATE_COORDINATOR_VENDOR_CONSTANTS_DIFFER');
$routes=B1194InstallCoordinator::B1193_ROUTES;$treeBefore=B1194InstallCoordinator::B1193_TREE_FILES;$treeAfter=$treeBefore+$vendorNew;
if(B1193Payload::TREE_FILES_AFTER!==$treeBefore||B1193Payload::ROUTES_AFTER!==$routes)throw new RuntimeException('GENERATE_B1193_COUNTS_DIFFER');
$prior=[];$seen=[];
foreach([B1193Payload::SOURCE_MARKERS,B1193Payload::PRIOR_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if(count($prior)<40&&$a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[])throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$b1193Layer=[];foreach(B1193Payload::STEPS as [$p])$b1193Layer[$p]=B1193Payload::DIGESTS[$p];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1194/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1194Payload\n{\n";
$out.="    // ===== B1194_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1194_PAYLOAD (end) =====\n";
$empty="array (\n)";
foreach(['GUARDS','NEW_MIGRATIONS','NEW_TABLES','NEW_COLUMNS'] as $n)$out.="    public const $n=$empty;\n";
$out.="    public const RAN=".B1193Payload::RAN_AFTER.";\n    public const RAN_AFTER=".B1193Payload::RAN_AFTER.";\n    public const ORPHANS_ALL=".$v(B1193Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routes.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=$empty;\n    public const NEW_API_ROUTES=0;\n";
foreach(['NEW_BIN','VIEW_CHECKS','SOURCE_MARKERS','PROOF_CLASSES'] as $n)$out.="    public const $n=$empty;\n";
$out.="    public const PROVIDER_BINDINGS=".$v(B1193Payload::PROVIDER_BINDINGS).";\n";
foreach(['ADMIN_CSS_PATHS','TIGHT_ORDER','EXCLUDED_FILES'] as $n)$out.="    public const $n=$empty;\n";
$out.="    public const STOREFRONT_DIGESTS=[\n    ];\n";
foreach([1172,1173,1174,1175,1176,1177,1178,1179,1180,1181,1182,1183,1184,1185,1186,1187,1188,1189,1190,1191,1192] as $n)$out.="    public const B{$n}_LAYER=".$v(constant("B1193Payload::B{$n}_LAYER")).";\n";
$out.="    public const B1193_LAYER=".$v($b1193Layer).";\n    public const PRE_PROVENANCE=$empty;\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".$vendorNew.";\n    public const MODIFIED_FILES=".(count($steps)-$vendorNew).";\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=$empty;\n}\n";
if($check){if(!is_file(__DIR__.'/Payload.php')||file_get_contents(__DIR__.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents(__DIR__.'/Payload.php',$out);
$chainReport=1166;$nextReport=$chainReport+1;
foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]+1);
$pk=[];foreach($rows as $p=>$unused)if(preg_match('~^vendor/([^/]+/[^/]+)/~',$p,$mm)===1)$pk[$mm[1]]=($pk[$mm[1]]??0)+1;ksort($pk);
$map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)$vendorNew,'{{MOD}}'=>(string)(count($steps)-$vendorNew),'{{VENDOR_FILES}}'=>(string)count($rows),'{{PACKAGES}}'=>(string)count($pk),
    '{{PACKAGE_LIST}}'=>implode("\n",array_map(static fn($n,$c)=>'- `'.$n.'` ('.$c.' fajlova)',array_keys($pk),$pk)),'{{TSV_SHA}}'=>$tsvSha,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport,'{{RAN}}'=>(string)B1193Payload::RAN_AFTER];
file_put_contents(__DIR__.'/README-SR.md',strtr((string)file_get_contents(__DIR__.'/README-SR.tpl.md'),$map));
echo json_encode(['target'=>$src,'files'=>count($steps),'vendorFiles'=>count($rows),'new'=>$vendorNew,'packages'=>count($pk),'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'priorMarkers'=>count($prior),'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
