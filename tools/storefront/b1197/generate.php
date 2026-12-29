<?php
declare(strict_types=1);
/**
 * B1197 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1197/generate.php <target sha> [--repo <dir>] [--check]
 * B1197 ships every runtime file merged into main after the B1196 payload source (f304641e, the host tree after Report1170): git diff base..target inside apps/cms/current, without tests/, docs/, phpunit*.xml and .gitignore (none of them ships).
 * That is PR 534 (cover assets: 3 new PNG images, 1 deleted badge, the delete step is pinned by B1197InstallCoordinator::DELETE_PINS), PR 536 (in-stock catalog, threshold 0) and PR 538 (dependency update):
 * the application files are read from git, composer.lock moves between the two pinned digests of VENDOR_SHIP_LOCK and the vendor files are the rows of vendor-ship.tsv (derive-vendor-ship.php, CI only). No migration, bootstrap file, route or .env.
 * The generator REFUSES a diff that touches database/, bootstrap/, composer.json, any config/ file but config/ig_slides.php, any routes/ file, or a storefront path the coordinator does not name.
 * Proofs, all from git and from the pinned layers (nothing is read from a working tree or from the host):
 *  - the diff base..target is classified: A = new (absent at the base and in every pinned layer), M = modified, D = only the pinned delete;
 *  - the PRE digest of every modified or deleted step is the post digest of the LAST pinned layer that ships it (it must equal the base blob), else a digest literal of the B1146 to B1156 coordinators, else the host pin of a hand-merged baseline file that equals the base blob, else the manifest digest of the runtime bundle;
 *  - routes/ is not in the diff, so the route count stays 623.
 * The chain report (Report1170 of B1196) is written on the host and not committed; the coordinator binds it at run time (chain()).
 * * Writes Payload.php (class B1197Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
const RUNTIME_MANIFEST_COMMIT='ef3f927b77ba573881c2b6dba341732c417e6725';
// The pinned installed layers in chain order (their Payload.php digests are what the host holds); B1171 never installed and is not a layer.
const LAYERS=['b1157','b1158','b1160','b1161','b1163','b1164','b1165','b1166','b1168','b1169','b1167','b1172','b1173','b1174','b1175','b1176','b1177','b1178','b1179','b1180','b1181','b1182','b1183','b1184','b1185','b1186','b1187','b1188','b1189','b1190','b1191','b1192','b1193','b1194','b1195','b1196'];
const OLD_COORDINATORS=['b1146','b1147','b1148','b1149','b1150','b1151','b1152','b1153','b1154','b1155','b1156'];
const B1149_WRITTEN='app/Http/Middleware/SecurityHeaders.php';
const B1149_REPORT='docs/operations/1115-B1149-INSTALLER-20261111-002309.md';
const EXPECTED_NEW=3;
const EXPECTED_MODIFIED_SHIPPED=21;
const EXPECTED_DELETED=1;
const EXPECTED_EXCLUDED=0;
// No route is added and no route file is in the diff; there is no changed stylesheet.
const NEW_ROUTES=[];
const NEW_API_ROUTE_COUNT=0;
const ADDED_ROUTE_LINES=[];
const REMOVED_ROUTE_LINES=[];
const ADMIN_CSS=[];
const SHIP_CONFIG_PATHS=['config/ig_slides.php'];
const SHIP_BOOTSTRAP_PATHS=[];
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
require __DIR__.'/B1197InstallCoordinator.php';
require __DIR__.'/../b1196/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=B1196Payload::SOURCE_COMMIT;
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if(trim((string)$git(['rev-parse','--verify',$base.'^{commit}']))!==$base)throw new RuntimeException('GENERATE_THE_B1196_PAYLOAD_SOURCE_IS_NOT_IN_THE_CHECKOUT');
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_B1196_PAYLOAD_SOURCE');
if($src===$base)throw new RuntimeException('GENERATE_TARGET_IS_THE_BASE');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
// ---- the diff -------------------------------------------------------------------------------------------------------------------------------------------------------------
$diff=[];foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',$base,$src,'--',rtrim(CMS,'/')]))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');$diff[$m[2]]=$m[1];}
ksort($diff,SORT_STRING);
// ---- the pinned layers: every post digest the host holds ----------------------------------------------------------------------------------------------------------------
$layerPost=[];
foreach(LAYERS as $l){$f=__DIR__.'/../'.$l.'/Payload.php';$t=(string)file_get_contents($f);if(preg_match('/final class (\w+)/',$t,$m)!==1)throw new RuntimeException('GENERATE_LAYER_CLASS_'.$l);if(!class_exists($m[1],false))require $f;foreach($m[1]::DIGESTS as $p=>$d)if($d[1]!==null)$layerPost[$p]=[$l,$d[1]];}
$oldSources=[];foreach(OLD_COORDINATORS as $d)foreach(glob(__DIR__.'/../'.$d.'/*.php')?:[] as $f)$oldSources[$d.'/'.basename($f)]=(string)file_get_contents($f);
$hex=static fn(string $c,string $p):?string=>($b=$tryBlob($c,$p))===null?null:hash('sha256',$b);
$new=[];$mod=[];$deleted=[];$excluded=[];$pre=[];$provenance=[];
foreach($diff as $p=>$k){
    if(str_starts_with($p,'tests/')||str_starts_with($p,'docs/')||$p==='CHANGELOG.md'||$p==='.gitignore'||preg_match('~^phpunit[^/]*\.xml$~D',$p)===1)continue;
    // composer.lock is its own step (group B, before the vendor files): only between the two pinned digests of the vendor ship.
    if($p==='composer.lock'){
        if($k!=='M'||[hash('sha256',$blob($base,$p)),hash('sha256',$blob($src,$p))]!==B1197InstallCoordinator::VENDOR_SHIP_LOCK||($layerPost[$p][1]??null)!==B1197InstallCoordinator::VENDOR_SHIP_LOCK[0])throw new RuntimeException('GENERATE_COMPOSER_LOCK_IS_NOT_THE_PINNED_PAIR');
        $pre[$p]=B1197InstallCoordinator::VENDOR_SHIP_LOCK[0];$provenance[$p]=$layerPost[$p][0];$lock=true;continue;}
    if($k==='D'&&!isset(B1197InstallCoordinator::DELETE_PINS[$p]))throw new RuntimeException('GENERATE_THE_DIFF_DELETES_'.$p);
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..'))throw new RuntimeException('GENERATE_PATH_'.$p);
    if(preg_match('~^(app|bootstrap|config|database/migrations|resources|routes|public|bin)/~D',$p)!==1)throw new RuntimeException('GENERATE_PATH_OUTSIDE_THE_RUNTIME_ROOTS_'.$p);
    if(str_starts_with($p,'database/'))throw new RuntimeException('GENERATE_UNEXPECTED_DATABASE_PATH_'.$p);
    if(str_starts_with($p,'config/')&&!in_array($p,SHIP_CONFIG_PATHS,true))throw new RuntimeException('GENERATE_CONFIG_PATH_NOT_ALLOWED_'.$p);
    if(str_starts_with($p,'bootstrap/')&&(!in_array($p,SHIP_BOOTSTRAP_PATHS,true)||$k!=='M'))throw new RuntimeException('GENERATE_BOOTSTRAP_PATH_NOT_ALLOWED_'.$p);
    if($p==='composer.json'||(str_starts_with($p,'routes/')&&!isset(ADDED_ROUTE_LINES[$p])))throw new RuntimeException('GENERATE_FORBIDDEN_PATH_'.$p);
    // A storefront path ships only when the coordinator names it in STOREFRONT_PR467 (none ship here: B1182 shipped the four files of PR 467); any other one in the diff stops the generator.
    if(B1197InstallCoordinator::storefrontPath($p)&&!in_array($p,B1197InstallCoordinator::STOREFRONT_PR467,true))throw new RuntimeException('GENERATE_STOREFRONT_PATH_NEEDS_THE_OWNER_APPROVED_SOURCE_'.$p);
    if($k==='A'){
        if($tryBlob($base,$p)!==null||isset($layerPost[$p]))throw new RuntimeException('GENERATE_NEW_PATH_EXISTS_BEFORE_'.$p);
        $new[]=$p;continue;}
    $bs=hash('sha256',$blob($base,$p));
    if($k==='D'){if(B1197InstallCoordinator::DELETE_PINS[$p]!==$bs||($layerPost[$p][1]??null)!==$bs||$tryBlob($src,$p)!==null)throw new RuntimeException('GENERATE_DELETE_PIN_IS_NOT_THE_INSTALLED_BLOB_'.$p);$pre[$p]=$bs;$provenance[$p]=$layerPost[$p][0];$deleted[]=$p;continue;}
    if(isset($layerPost[$p])){if($layerPost[$p][1]!==$bs)throw new RuntimeException('GENERATE_LAST_LAYER_DIGEST_IS_NOT_THE_BASE_BLOB_'.$p.'_'.$layerPost[$p][0]);$pre[$p]=$bs;$provenance[$p]=$layerPost[$p][0];$mod[$p]=true;continue;}
    $hit=null;foreach($oldSources as $n=>$t)if(str_contains($t,"'".$bs."'")){$hit=$n;break;}
    if($hit!==null){$pre[$p]=$bs;$provenance[$p]=$hit;$mod[$p]=true;continue;}
    if($hex(RUNTIME_MANIFEST_COMMIT,$p)===$bs){$pre[$p]=$bs;$provenance[$p]='runtime-manifest';$mod[$p]=true;continue;}
    // Last written by B1149, whose payload is built from git (no digest literal): the committed PASS report of that install must list the base blob digest.
    if($p===B1149_WRITTEN){$report=(string)$git(['show',$base.':'.B1149_REPORT]);if(str_contains($report,'PASS')&&str_contains($report,$bs)){$pre[$p]=$bs;$provenance[$p]='b1149-report';$mod[$p]=true;continue;}}
    // A hand-merged host baseline file that no layer wrote (AdFeedController.php): its host pin must be the base blob.
    $hostPin=B1197InstallCoordinator::HOST_ADOPTED[$p]??B1197InstallCoordinator::HOST_ADOPTED_NEW[$p]??null;
    if($hostPin!==null&&$hostPin===$bs){$pre[$p]=$bs;$provenance[$p]='host-adopted-pin';$mod[$p]=true;continue;}
    throw new RuntimeException('GENERATE_NO_PROVENANCE_FOR_'.$p);}
sort($new,SORT_STRING);ksort($excluded,SORT_STRING);
if(count($deleted)!==EXPECTED_DELETED||array_keys(B1197InstallCoordinator::DELETE_PINS)!==$deleted)throw new RuntimeException('GENERATE_DELETES_ARE_NOT_THE_PINNED_ONES_'.implode(',',$deleted));
if(count($new)!==EXPECTED_NEW||count($mod)!==EXPECTED_MODIFIED_SHIPPED||count($excluded)!==EXPECTED_EXCLUDED)throw new RuntimeException('GENERATE_EXPECTED_'.EXPECTED_NEW.'_NEW_'.EXPECTED_MODIFIED_SHIPPED.'_MODIFIED_'.EXPECTED_EXCLUDED.'_EXCLUDED_FOUND_'.count($new).'_'.count($mod).'_'.count($excluded));
// A host-adopted file (the five baseline files) may be shipped only when the coordinator names it in HOST_ADOPTED_REPLACED.
foreach(array_merge(array_keys($mod),$new) as $p)if((isset(B1197InstallCoordinator::HOST_ADOPTED[$p])||isset(B1197InstallCoordinator::HOST_ADOPTED_NEW[$p]))&&!in_array($p,B1197InstallCoordinator::HOST_ADOPTED_REPLACED,true))throw new RuntimeException('GENERATE_HOST_ADOPTED_FILE_NOT_DECLARED_REPLACED_'.$p);
foreach(B1197InstallCoordinator::HOST_ADOPTED_REPLACED as $p)if(!isset($mod[$p]))throw new RuntimeException('GENERATE_DECLARED_REPLACED_FILE_IS_NOT_IN_THE_PAYLOAD_'.$p);
// ---- the vendor rows of PR 538: every pre digest of a modified file is the post digest of the last layer that ships it (the CI derive step proves the manifest ones) -------------
if(empty($lock))throw new RuntimeException('GENERATE_COMPOSER_LOCK_IS_NOT_IN_THE_DIFF');
$tsv=(string)file_get_contents(__DIR__.'/vendor-ship.tsv');if(hash('sha256',$tsv)!==B1197InstallCoordinator::VENDOR_SHIP_SHA256)throw new RuntimeException('GENERATE_VENDOR_SHIP_TSV_IS_NOT_THE_PIN');
$vendor=[];foreach(array_slice(explode("\n",rtrim($tsv,"\n")),1) as $l){[$p,$a,$b]=explode("\t",$l);$a=$a==='ABSENT'?null:$a;
    if(!str_starts_with($p,'vendor/')||!B1197InstallCoordinator::shippedVendor($p)||preg_match('/^[a-f0-9]{64}$/D',$b)!==1||$a===$b)throw new RuntimeException('GENERATE_VENDOR_ROW_'.$p);
    if(isset($layerPost[$p])&&$layerPost[$p][1]!==$a)throw new RuntimeException('GENERATE_VENDOR_PRE_IS_NOT_THE_LAST_LAYER_'.$p.'_'.$layerPost[$p][0]);
    $vendor[$p]=[$a,$b];}
if(count($vendor)!==B1197InstallCoordinator::VENDOR_SHIP_FILES)throw new RuntimeException('GENERATE_VENDOR_ROW_COUNT');
// ---- groups: A new (inert), B libraries, C controllers + bin + public assets, D the provider (guard: classes), E routes/web.php, routes/console.php and bootstrap/app.php (guard: classes, or boot for bootstrap/app.php alone), F modified views ----
$groupOf=static function(string $p):string{
    if($p==='app/Providers/AppServiceProvider.php')return 'D';
    if($p==='routes/api.php'||$p==='routes/web.php'||$p==='routes/console.php'||$p==='bootstrap/app.php')return 'E';
    if(str_ends_with($p,'.blade.php'))return 'F';
    if($p==='app/Http/Middleware/SecurityHeaders.php'||str_starts_with($p,'app/Http/Controllers/')||str_starts_with($p,'bin/')||str_starts_with($p,'public/'))return 'C';
    return 'B';};
$viewRank=static fn(string $p):int=>str_contains($p,'/layouts/partials/')?1:(str_contains($p,'/layouts/')?0:(str_contains($p,'/partials/')?2:3));
$deps=static function(string $p)use($blob,$src):array{$t=$blob($src,$p);$d=[];
    if(str_ends_with($p,'.blade.php')){if(preg_match_all("~@(?:include|extends|includeIf|includeWhen|includeFirst)\\(\\s*(?:[a-z0-9_.-]+\\s*,\\s*)?'([a-z0-9._-]+)'~",$t,$m))foreach($m[1] as $v)$d[]='resources/views/'.str_replace('.','/',$v).'.blade.php';}
    elseif(str_ends_with($p,'.php')&&preg_match_all('~^use (App\\\\[A-Za-z0-9_\\\\]+);~m',$t,$m))foreach($m[1] as $fq)$d[]='app/'.str_replace('\\','/',substr($fq,4)).'.php';
    // Same-namespace references carry no `use`: the renderer draws with these classes and reads the config keys first.
    if($p==='app/Services/IgSlides/IgSlideRenderer.php')array_push($d,'config/ig_slides.php','app/Services/IgSlides/IgCoverData.php','app/Services/IgSlides/IgCoverSlide.php','app/Services/IgSlides/ImagickSlideCanvas.php');
    return $d;};
// A modified service or model that loses a public method would break its old callers between the groups: the generator refuses it instead of guessing an order.
$re='/\\bpublic\\s+(?:static\\s+)?function\\s+(\\w+)\\s*\\(/';
foreach(array_keys($mod) as $p)if(str_starts_with($p,'app/')&&str_ends_with($p,'.php')){preg_match_all($re,$blob($base,$p),$o1);preg_match_all($re,$blob($src,$p),$o2);if(array_diff($o1[1],$o2[1])!==[])throw new RuntimeException('GENERATE_A_MODIFIED_CLASS_LOSES_A_PUBLIC_METHOD_ORDER_IT_BY_HAND_'.$p.'_'.implode(',',array_diff($o1[1],$o2[1])));}
$isMig=static fn(string $p):bool=>str_starts_with($p,'database/migrations/');
$newOrdered=array_merge(array_values(array_filter($new,static fn($p)=>!$isMig($p))),array_values(array_filter($new,$isMig)));
$steps=[];foreach($newOrdered as $p)$steps[]=[$p,'new','A','M'];
foreach($vendor as $p=>[$a])if($a===null)$steps[]=[$p,'new','A','V'];
// Group B starts with composer.lock, then the modified vendor files, the composer metadata last (installed.json last of all).
$meta=B1197InstallCoordinator::VENDOR_META;$steps[]=['composer.lock','modified','B','M'];
foreach($vendor as $p=>[$a])if($a!==null&&!in_array($p,$meta,true))$steps[]=[$p,'modified','B','V'];
foreach($meta as $p){if(($vendor[$p][0]??null)===null)throw new RuntimeException('GENERATE_VENDOR_METADATA_ROW_'.$p);$steps[]=[$p,'modified','B','V'];}
$byGroup=[];foreach(array_keys($mod) as $p)$byGroup[$groupOf($p)][]=$p;
foreach(['B','C','D','E','F'] as $g){$list=$byGroup[$g]??[];if($g==='F')usort($list,static fn($a,$b)=>[$viewRank($a),$a]<=>[$viewRank($b),$b]);else sort($list,SORT_STRING);
    $set=array_flip($list);$done=[];$order=[];$visit=static function(string $p)use(&$visit,&$done,&$order,$set,$deps):void{if(isset($done[$p]))return;$done[$p]=false;foreach($deps($p) as $q)if(isset($set[$q])&&!array_key_exists($q,$done))$visit($q);$done[$p]=true;$order[]=$p;};
    foreach($list as $p)$visit($p);foreach($order as $p)$steps[]=[$p,'modified',$g,'M'];
    // The delete runs last in group C, after the code that named the file (group B) is replaced; group B is staged as one vendor loop and takes no delete.
    if($g==='C')foreach($deleted as $p)$steps[]=[$p,'delete','C','M'];}
if(count($steps)!==EXPECTED_NEW+EXPECTED_MODIFIED_SHIPPED+EXPECTED_DELETED+1+count($vendor))throw new RuntimeException('GENERATE_STEP_COUNT');
$digests=[];foreach($steps as [$p,$k,,$source]){if($source==='V'){$digests[$p]=$vendor[$p];continue;}$digests[$p]=[$k==='new'?null:$pre[$p],$k==='delete'?null:hash('sha256',$blob($src,$p))];if($k==='modified'&&$digests[$p][0]===$digests[$p][1])throw new RuntimeException('GENERATE_UNCHANGED_'.$p);}
// No config file ships (SHIP_CONFIG and SHIP_CONFIG_PATHS are empty); config/trustedproxy.php is part of the pinned B1185 layer.
foreach(SHIP_CONFIG_PATHS as $p)if(($digests[$p]??null)!==(B1197InstallCoordinator::SHIP_CONFIG[$p]??'none'))throw new RuntimeException('GENERATE_SHIP_CONFIG_DIGESTS_OF_THE_COORDINATOR_ARE_NOT_THE_GENERATED_ONES_'.$p);
if(array_keys(B1197InstallCoordinator::SHIP_CONFIG)!==SHIP_CONFIG_PATHS)throw new RuntimeException('GENERATE_SHIP_CONFIG_PATHS');
$groups=array_values(array_unique(array_column($steps,2)));
// No provider, route file or bootstrap file and no new application class: no web class proof and no guard.
$guards=[];
if($groups!==['A','B','C','F'])throw new RuntimeException('GENERATE_GROUPS_'.implode('',$groups).'_'.json_encode(array_column($steps,0)));
// ---- no migration in this payload
$migNames=[];$tables=[];$cols=[];
// ---- routes: nothing under routes/ is in the diff (refused above)
$routes=B1197InstallCoordinator::B1196_ROUTES;$routesAfter=$routes+count(NEW_ROUTES)+NEW_API_ROUTE_COUNT;
// ---- source markers, proof classes, prior markers --------------------------------------------------------------------------------------------------------------------------------
$markers=[];$mi=0;
foreach($steps as [$p,$k,,$source]){if($source==='V'||(!str_ends_with($p,'.php')&&!str_ends_with($p,'.css')))continue;if($isMig($p)||$k==='delete')continue;$after=$blob($src,$p);$before=$k==='modified'?$blob($base,$p):'';$needle=null;
    if($k==='new'&&str_ends_with($p,'.php')&&preg_match('~^((?:final |abstract )?(?:class|trait|interface|enum) \w+)~m',$after,$m))$needle=$m[1];
    else foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||str_contains($before,$t)||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'/*')||preg_match('~->(update|insert|upsert|delete|set|put)\(|mail\(|Mail::|uapi|migrate:|opcache_reset|php_flag|--seed|:cache|CURLOPT_|HostProcessGuard|DomainInfo|public_storefront_open|/usr/local/cpanel~i',$t)===1)continue;$needle=$t;break;}
    // A changed line longer than 120 characters (a markup attribute line, a long script line) gives no whole-line marker: its last 120, 100 or 80 characters are the marker, when they are unique in the new file and absent from the old one.
    $forbidden='~->(update|insert|upsert|delete|set|put)\(|mail\(|Mail::|uapi|migrate:|opcache_reset|php_flag|--seed|:cache|CURLOPT_|HostProcessGuard|DomainInfo|public_storefront_open|/usr/local/cpanel~i';
    if($needle===null&&$k==='modified')foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<=120||str_contains($before,$t)||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'/*'))continue;foreach([120,100,80] as $len){$s=ltrim(substr($t,-$len));if(strlen($s)>=14&&!str_contains($before,$s)&&substr_count($after,$s)===1&&preg_match($forbidden,$s)!==1){$needle=$s;break 2;}}}
    if($needle===null)continue;
    $markers['m'.sprintf('%02d',++$mi)]=[$p,$needle];}
if(count($markers)>40){$keep=[];$n=count($markers);$j=0;$stp=$n/40;foreach($markers as $k=>$v){if(floor($j/$stp)!==floor(($j-1)/$stp)||$j===0)$keep[$k]=$v;$j++;}$markers=array_slice($keep,0,40,true);}
if($markers===[])throw new RuntimeException('GENERATE_NO_SOURCE_MARKER');
$prior=[];$seen=[];
foreach([B1196Payload::SOURCE_MARKERS,B1196Payload::PRIOR_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if(count($prior)<40&&$a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[])throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
// No new class ships: the web class proof is empty.
$proof=[];
$viewChecks=array_values(array_filter(array_column($steps,0),static fn($p)=>str_ends_with($p,'.blade.php')));
$newBin=array_values(array_filter(array_column($steps,0),static fn($p)=>str_starts_with($p,'bin/')));
// The storefront part of the payload is pinned: every storefront step is named by STOREFRONT_PR467 and the list is exactly the storefront steps; the pin is the sha256 of the git blob at the source commit.
$storefrontPins=[];foreach(array_column($steps,0) as $p)if(B1197InstallCoordinator::storefrontPath($p))$storefrontPins[$p]=hash('sha256',$blob($src,$p));ksort($storefrontPins,SORT_STRING);
$ship=B1197InstallCoordinator::STOREFRONT_PR467;sort($ship,SORT_STRING);if(array_keys($storefrontPins)!==$ship)throw new RuntimeException('GENERATE_STOREFRONT_STEPS_ARE_NOT_STOREFRONT_PR467');
// ---- chain report ----------------------------------------------------------------------------------------------------------------------------------------------------------------
$treeBefore=B1197InstallCoordinator::B1196_TREE_FILES;$newAll=count(array_filter($steps,static fn($st)=>$st[1]==='new'));$modAll=count(array_filter($steps,static fn($st)=>$st[1]==='modified'));$treeAfter=$treeBefore+$newAll-count($deleted);
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$b1196Layer=[];foreach(B1196Payload::STEPS as [$p])$b1196Layer[$p]=[B1196Payload::DIGESTS[$p][0],B1196Payload::DIGESTS[$p][1]];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1197/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1197Payload\n{\n";
$out.="    // ===== B1197_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1197_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=".$v($guards).";\n    public const NEW_MIGRATIONS=".$v($migNames).";\n    public const NEW_TABLES=".$v($tables).";\n    public const NEW_COLUMNS=".$v($cols).";\n";
$out.="    public const RAN=".B1196Payload::RAN_AFTER.";\n    public const RAN_AFTER=".(B1196Payload::RAN_AFTER+count($migNames)).";\n    public const ORPHANS_ALL=".$v(B1196Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routesAfter.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=".$v(NEW_ROUTES).";\n    public const NEW_API_ROUTES=".NEW_API_ROUTE_COUNT.";\n";
$out.="    public const NEW_BIN=".$v($newBin).";\n    public const VIEW_CHECKS=".$v($viewChecks).";\n    public const SOURCE_MARKERS=".$v($markers).";\n    public const PROOF_CLASSES=".$v($proof).";\n    public const PROVIDER_BINDINGS=".$v(B1196Payload::PROVIDER_BINDINGS).";\n";
$out.="    public const ADMIN_CSS_PATHS=".$v(ADMIN_CSS).";\n    public const TIGHT_ORDER=array (\n);\n";
$out.="    public const EXCLUDED_FILES=".$v($excluded).";\n";
$out.="    public const STOREFRONT_DIGESTS=[\n";foreach($storefrontPins as $p=>$sha)$out.="        ".$v($p)."=>".$v($sha).",\n";$out.="    ];\n";
$out.="    public const B1172_LAYER=".$v(B1196Payload::B1172_LAYER).";\n    public const B1173_LAYER=".$v(B1196Payload::B1173_LAYER).";\n    public const B1174_LAYER=".$v(B1196Payload::B1174_LAYER).";\n    public const B1175_LAYER=".$v(B1196Payload::B1175_LAYER).";\n    public const B1176_LAYER=".$v(B1196Payload::B1176_LAYER).";\n    public const B1177_LAYER=".$v(B1196Payload::B1177_LAYER).";\n    public const B1178_LAYER=".$v(B1196Payload::B1178_LAYER).";\n    public const B1179_LAYER=".$v(B1196Payload::B1179_LAYER).";\n    public const B1180_LAYER=".$v(B1196Payload::B1180_LAYER).";\n    public const B1181_LAYER=".$v(B1196Payload::B1181_LAYER).";\n    public const B1182_LAYER=".$v(B1196Payload::B1182_LAYER).";\n    public const B1183_LAYER=".$v(B1196Payload::B1183_LAYER).";\n    public const B1184_LAYER=".$v(B1196Payload::B1184_LAYER).";\n    public const B1185_LAYER=".$v(B1196Payload::B1185_LAYER).";\n    public const B1186_LAYER=".$v(B1196Payload::B1186_LAYER).";\n    public const B1187_LAYER=".$v(B1196Payload::B1187_LAYER).";\n    public const B1188_LAYER=".$v(B1196Payload::B1188_LAYER).";\n    public const B1189_LAYER=".$v(B1196Payload::B1189_LAYER).";\n    public const B1190_LAYER=".$v(B1196Payload::B1190_LAYER).";\n    public const B1191_LAYER=".$v(B1196Payload::B1191_LAYER).";\n    public const B1192_LAYER=".$v(B1196Payload::B1192_LAYER).";\n    public const B1193_LAYER=".$v(B1196Payload::B1193_LAYER).";\n    public const B1194_LAYER=".$v(B1196Payload::B1194_LAYER).";\n    public const B1195_LAYER=".$v(B1196Payload::B1195_LAYER).";\n    public const B1196_LAYER=".$v($b1196Layer).";\n    public const PRE_PROVENANCE=".$v($provenance).";\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".$newAll.";\n    public const MODIFIED_FILES=".$modAll.";\n    public const DELETED_FILES=".count($deleted).";\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$chainReport=1170;$nextReport=$chainReport;
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
$gc=array_count_values(array_column($steps,2));ksort($gc);
if(is_file($tpl)){
    $list=implode("\n",array_map(static fn($s)=>'- `'.$s[0].'` ('.($s[1]==='new'?'novi':($s[1]==='delete'?'obrisan':'izmijenjen')).', grupa '.$s[2].')',array_filter($steps,static fn($s)=>$s[3]==='M')))."\n- `vendor/` (".count($vendor).' fajlova iz `vendor-ship.tsv`, '.count(array_filter($vendor,static fn($v)=>$v[0]===null)).' novih, grupe A i B)';
    $gl=implode(', ',array_map(static fn($g,$n)=>$g.' '.$n,array_keys($gc),$gc));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)$newAll,'{{MOD}}'=>(string)$modAll,'{{DEL}}'=>(string)count($deleted),'{{FILE_LIST}}'=>$list,'{{GROUPS}}'=>$gl,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{ROUTES_AFTER}}'=>(string)$routesAfter,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport,'{{RAN}}'=>(string)B1196Payload::RAN_AFTER];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>count($steps),'new'=>$newAll,'modified'=>$modAll,'vendor'=>count($vendor),'deleted'=>$deleted,'excluded'=>array_keys($excluded),'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'routesAfter'=>$routesAfter,'priorMarkers'=>count($prior),'markers'=>count($markers),'groups'=>$gc,'guards'=>$guards,'proof'=>$proof,'newBin'=>$newBin,'provenance'=>array_count_values($provenance),'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
