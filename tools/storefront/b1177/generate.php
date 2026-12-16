<?php
declare(strict_types=1);
/**
 * B1177 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1177/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1148-B1176-INSTALLER-*.md>] [--check]
 * B1177 ships every runtime file merged into main after the B1176 payload source (d4f79859, the host tree after Report1148): git diff base..target inside apps/cms/current, without tests/ and docs/ (CHANGELOG.md is a doc and does not ship).
 * It carries no migration, no vendor bytes, no composer.lock, no .env and deletes nothing. It ships ONE config file (config/release.php, a label text; SHIP_CONFIG pins its pre and post digest) and routes/web.php with exactly the declared route lines added and none removed: the generator REFUSES a diff that touches database/, any other config/ or routes/ file, bootstrap/ or composer.*. A storefront path (resources/views/public-shop/) needs the owner approved source: the one such file in the diff is EXCLUDED (the host keeps its copy) and reported.
 * Proofs, all from git and from the pinned layers (nothing is read from a working tree or from the host):
 *  - the diff base..target is classified: A = new (absent at the base and in every pinned layer), M = modified, D = refused;
 *  - the PRE digest of every modified step is the post digest of the LAST pinned layer that ships it (it must equal the base blob), else a digest literal of the B1146 to B1156 coordinators, else the manifest digest of the runtime bundle;
 *    a bin/ tool that no rollout ever shipped is NOT shipped: it goes to EXCLUDED_FILES (the host keeps its manifest copy);
 *  - the diff of routes/web.php adds exactly the declared route lines and removes none, so the route count is what Report1148 recorded plus the declared routes.
 * Writes Payload.php (class B1177Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
const RUNTIME_MANIFEST_COMMIT='ef3f927b77ba573881c2b6dba341732c417e6725';
// The pinned installed layers in chain order (their Payload.php digests are what the host holds); B1171 never installed and is not a layer.
const LAYERS=['b1157','b1158','b1160','b1161','b1163','b1164','b1165','b1166','b1168','b1169','b1167','b1172','b1173','b1174','b1175','b1176'];
const OLD_COORDINATORS=['b1146','b1147','b1148','b1149','b1150','b1151','b1152','b1153','b1154','b1155','b1156'];
const EXPECTED_NEW=0;
const EXPECTED_MODIFIED_SHIPPED=33;
const EXPECTED_EXCLUDED=1;
// The route names (inside Route::prefix('admin')->name('admin.')) the payload adds, and the one config file it ships.
const NEW_ROUTES=['admin.users.restore'=>'POST'];
const SHIP_CONFIG_PATHS=['config/release.php'];
const EXCLUDED_STOREFRONT='resources/views/public-shop/order.blade.php';
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
require __DIR__.'/B1177InstallCoordinator.php';
require __DIR__.'/../b1176/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=B1176Payload::SOURCE_COMMIT;
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if(trim((string)$git(['rev-parse','--verify',$base.'^{commit}']))!==$base)throw new RuntimeException('GENERATE_THE_B1176_PAYLOAD_SOURCE_IS_NOT_IN_THE_CHECKOUT');
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_B1176_PAYLOAD_SOURCE');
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
$new=[];$mod=[];$excluded=[];$pre=[];$provenance=[];
foreach($diff as $p=>$k){
    if(str_starts_with($p,'tests/')||str_starts_with($p,'docs/')||$p==='CHANGELOG.md')continue;
    if($k==='D')throw new RuntimeException('GENERATE_THE_DIFF_DELETES_'.$p);
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..'))throw new RuntimeException('GENERATE_PATH_'.$p);
    if(preg_match('~^(app|bootstrap|config|database/migrations|resources|routes|public|bin)/~D',$p)!==1)throw new RuntimeException('GENERATE_PATH_OUTSIDE_THE_RUNTIME_ROOTS_'.$p);
    if(str_starts_with($p,'database/'))throw new RuntimeException('GENERATE_UNEXPECTED_DATABASE_PATH_'.$p);
    if(str_starts_with($p,'config/')&&!in_array($p,SHIP_CONFIG_PATHS,true))throw new RuntimeException('GENERATE_CONFIG_PATH_NOT_ALLOWED_'.$p);
    if(in_array($p,['bootstrap/app.php','composer.json','composer.lock'],true)||str_starts_with($p,'routes/')&&$p!=='routes/web.php')throw new RuntimeException('GENERATE_FORBIDDEN_PATH_'.$p);
    // A storefront view is never shipped here (it needs the owner approved source): the one declared file is excluded and reported, any other one stops the generator.
    if(B1177InstallCoordinator::storefrontPath($p)){if($p!==EXCLUDED_STOREFRONT||$k!=='M')throw new RuntimeException('GENERATE_STOREFRONT_PATH_NEEDS_THE_OWNER_APPROVED_SOURCE_'.$p);$excluded[$p]=[hash('sha256',$blob($base,$p)),hash('sha256',$blob($src,$p))];continue;}
    if($k==='A'){
        if($tryBlob($base,$p)!==null||isset($layerPost[$p]))throw new RuntimeException('GENERATE_NEW_PATH_EXISTS_BEFORE_'.$p);
        $new[]=$p;continue;}
    $bs=hash('sha256',$blob($base,$p));
    if(isset($layerPost[$p])){if($layerPost[$p][1]!==$bs)throw new RuntimeException('GENERATE_LAST_LAYER_DIGEST_IS_NOT_THE_BASE_BLOB_'.$p.'_'.$layerPost[$p][0]);$pre[$p]=$bs;$provenance[$p]=$layerPost[$p][0];$mod[$p]=true;continue;}
    $hit=null;foreach($oldSources as $n=>$t)if(str_contains($t,"'".$bs."'")){$hit=$n;break;}
    if($hit!==null){$pre[$p]=$bs;$provenance[$p]=$hit;$mod[$p]=true;continue;}
    if($hex(RUNTIME_MANIFEST_COMMIT,$p)===$bs){$pre[$p]=$bs;$provenance[$p]='runtime-manifest';$mod[$p]=true;continue;}
    // A bin/ tool no rollout ever shipped: the host keeps its manifest copy (pre digest unknown here), so it is not shipped (B1166 rule).
    if(str_starts_with($p,'bin/')&&preg_match('~^bin/[A-Za-z0-9._-]+\.php$~D',$p)===1){$excluded[$p]=[$bs,hash('sha256',$blob($src,$p))];continue;}
    throw new RuntimeException('GENERATE_NO_PROVENANCE_FOR_'.$p);}
sort($new,SORT_STRING);ksort($excluded,SORT_STRING);
if(count($new)!==EXPECTED_NEW||count($mod)!==EXPECTED_MODIFIED_SHIPPED||count($excluded)!==EXPECTED_EXCLUDED)throw new RuntimeException('GENERATE_EXPECTED_'.EXPECTED_NEW.'_NEW_'.EXPECTED_MODIFIED_SHIPPED.'_MODIFIED_'.EXPECTED_EXCLUDED.'_EXCLUDED_FOUND_'.count($new).'_'.count($mod).'_'.count($excluded));
foreach(array_keys($excluded) as $x)if(preg_match('~^bin/cms-v2\.1\.4-smoke\.php$|^bin/cms-v2\.1\.5-smoke\.php$|^bin/stable-maintenance-smoke\.php$|^resources/views/public-shop/order\.blade\.php$~D',$x)!==1)throw new RuntimeException('GENERATE_UNEXPECTED_EXCLUDED_'.$x);
// ---- no storefront path at all (the public pages are not part of this payload)
foreach(array_keys($mod)as $p)if(B1177InstallCoordinator::storefrontPath($p))throw new RuntimeException('GENERATE_STOREFRONT_PATH_NEEDS_THE_OWNER_APPROVED_SOURCE_'.$p);
foreach($new as $p)if(B1177InstallCoordinator::storefrontPath($p))throw new RuntimeException('GENERATE_STOREFRONT_PATH_NEEDS_THE_OWNER_APPROVED_SOURCE_'.$p);
// ---- groups: A new (inert, the migration last), B libraries, C controllers + bin + public assets, E routes (guard: classes), F views (guard: assets because the admin stylesheet ships) ----
$groupOf=static function(string $p):string{
    if($p==='routes/web.php')return 'E';
    if(str_ends_with($p,'.blade.php'))return 'F';
    if(str_starts_with($p,'app/Http/Controllers/')||str_starts_with($p,'bin/')||str_starts_with($p,'public/'))return 'C';
    return 'B';};
$viewRank=static fn(string $p):int=>str_contains($p,'/layouts/partials/')?1:(str_contains($p,'/layouts/')?0:(str_contains($p,'/partials/')?2:3));
$deps=static function(string $p)use($blob,$src):array{$t=$blob($src,$p);$d=[];
    if(str_ends_with($p,'.blade.php')){if(preg_match_all("~@(?:include|extends|includeIf|includeWhen|includeFirst)\\(\\s*(?:[a-z0-9_.-]+\\s*,\\s*)?'([a-z0-9._-]+)'~",$t,$m))foreach($m[1] as $v)$d[]='resources/views/'.str_replace('.','/',$v).'.blade.php';}
    elseif(str_ends_with($p,'.php')&&preg_match_all('~^use (App\\\\[A-Za-z0-9_\\\\]+);~m',$t,$m))foreach($m[1] as $fq)$d[]='app/'.str_replace('\\','/',substr($fq,4)).'.php';
    return $d;};
// A modified service or model that loses a public method would break its old callers between the groups: the generator refuses it instead of guessing an order.
$re='/\\bpublic\\s+(?:static\\s+)?function\\s+(\\w+)\\s*\\(/';
foreach(array_keys($mod) as $p)if(str_starts_with($p,'app/')&&str_ends_with($p,'.php')){preg_match_all($re,$blob($base,$p),$o1);preg_match_all($re,$blob($src,$p),$o2);if(array_diff($o1[1],$o2[1])!==[])throw new RuntimeException('GENERATE_A_MODIFIED_CLASS_LOSES_A_PUBLIC_METHOD_ORDER_IT_BY_HAND_'.$p.'_'.implode(',',array_diff($o1[1],$o2[1])));}
$isMig=static fn(string $p):bool=>str_starts_with($p,'database/migrations/');
$newOrdered=array_merge(array_values(array_filter($new,static fn($p)=>!$isMig($p))),array_values(array_filter($new,$isMig)));
$steps=[];foreach($newOrdered as $p)$steps[]=[$p,'new','A','M'];
$byGroup=[];foreach(array_keys($mod) as $p)$byGroup[$groupOf($p)][]=$p;
foreach(['B','C','E','F'] as $g){$list=$byGroup[$g]??[];if($g==='F')usort($list,static fn($a,$b)=>[$viewRank($a),$a]<=>[$viewRank($b),$b]);else sort($list,SORT_STRING);
    $set=array_flip($list);$done=[];$order=[];$visit=static function(string $p)use(&$visit,&$done,&$order,$set,$deps):void{if(isset($done[$p]))return;$done[$p]=false;foreach($deps($p) as $q)if(isset($set[$q])&&!array_key_exists($q,$done))$visit($q);$done[$p]=true;$order[]=$p;};
    foreach($list as $p)$visit($p);foreach($order as $p)$steps[]=[$p,'modified',$g,'M'];}
if(count($steps)!==EXPECTED_NEW+EXPECTED_MODIFIED_SHIPPED)throw new RuntimeException('GENERATE_STEP_COUNT');
$digests=[];foreach($steps as [$p,$k]){$digests[$p]=[$k==='new'?null:$pre[$p],hash('sha256',$blob($src,$p))];if($k==='modified'&&$digests[$p][0]===$digests[$p][1])throw new RuntimeException('GENERATE_UNCHANGED_'.$p);}
$groups=array_values(array_unique(array_column($steps,2)));
$guards=['E'=>'classes'];if(!in_array('E',$groups,true)||in_array('D',$groups,true)||isset($digests['public/assets/css/ald1n-admin.css']))throw new RuntimeException('GENERATE_GUARDS');
// ---- no migration in this payload
$migNames=[];$tables=[];$cols=[];
// ---- routes: the declared lines are added, none is removed
$rd=(string)$git(['diff','--no-renames','-U0',$base,$src,'--',CMS.'routes/web.php']);$added=[];
foreach(explode("\n",$rd) as $l){if(str_starts_with($l,'+++')||str_starts_with($l,'---'))continue;if(preg_match('~^\+\s*Route::(get|post|put|patch|delete)\(.*->name\(\'([A-Za-z0-9._-]+)\'\)~',$l,$m))$added[]=strtoupper($m[1]).' '.$m[2];elseif(preg_match('~^[+-]\s*(?://.*)?$~D',$l)||$l===''||str_starts_with($l,'@@')||str_starts_with($l,'diff ')||str_starts_with($l,'index '))continue;else throw new RuntimeException('GENERATE_ROUTES_DIFF_HAS_A_LINE_THAT_IS_NOT_A_PLAIN_ADDED_ROUTE_'.trim($l));}
$expectLines=[];foreach(NEW_ROUTES as $n=>$mth)$expectLines[]=$mth.' '.substr($n,strlen('admin.'));sort($expectLines);$gotLines=$added;sort($gotLines);
if($expectLines!==$gotLines)throw new RuntimeException('GENERATE_ADDED_ROUTES_ARE_NOT_THE_DECLARED_ONES_'.implode(',',$gotLines));
$routes=B1177InstallCoordinator::B1176_ROUTES;$routesAfter=$routes+count(NEW_ROUTES);
// ---- source markers, proof classes, prior markers --------------------------------------------------------------------------------------------------------------------------------
$markers=[];$mi=0;
foreach($steps as [$p,$k]){if(!str_ends_with($p,'.php')&&!str_ends_with($p,'.css'))continue;if($isMig($p))continue;$after=$blob($src,$p);$before=$k==='modified'?$blob($base,$p):'';$needle=null;
    if($k==='new'&&str_ends_with($p,'.php')&&preg_match('~^((?:final |abstract )?(?:class|trait|interface|enum) \w+)~m',$after,$m))$needle=$m[1];
    else foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||str_contains($before,$t)||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'/*')||preg_match('~->(update|insert|upsert|delete|set|put)\(|mail\(|Mail::|uapi|migrate:|opcache_reset|php_flag|--seed|:cache|CURLOPT_|HostProcessGuard|DomainInfo|public_storefront_open|/usr/local/cpanel~i',$t)===1)continue;$needle=$t;break;}
    if($needle===null)continue;
    $markers['m'.sprintf('%02d',++$mi)]=[$p,$needle];}
if(count($markers)>40){$keep=[];$n=count($markers);$j=0;$stp=$n/40;foreach($markers as $k=>$v){if(floor($j/$stp)!==floor(($j-1)/$stp)||$j===0)$keep[$k]=$v;$j++;}$markers=array_slice($keep,0,40,true);}
if($markers===[])throw new RuntimeException('GENERATE_NO_SOURCE_MARKER');
$prior=[];$seen=[];
foreach([B1176Payload::SOURCE_MARKERS,B1176Payload::PRIOR_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if(count($prior)<40&&$a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[])throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$newClasses=[];foreach($steps as [$p,$k])if($k==='new'&&str_starts_with($p,'app/')&&str_ends_with($p,'.php'))$newClasses[]='App\\'.str_replace('/','\\',substr($p,4,-4));
$proofMod=array_values(array_filter(array_column(array_filter($steps,static fn($s)=>$s[1]==='modified'),0),static fn($p)=>str_starts_with($p,'app/')&&str_ends_with($p,'.php')&&!str_ends_with($p,'.blade.php')&&!str_starts_with($p,'app/Http/Controllers/')));
usort($proofMod,static fn($x,$y)=>[preg_match('~^app/(Models|Services|Support)/~',$x)?0:1,$x]<=>[preg_match('~^app/(Models|Services|Support)/~',$y)?0:1,$y]);
$proof=array_slice(array_merge($newClasses,array_map(static fn($p)=>'App\\'.str_replace('/','\\',substr($p,4,-4)),$proofMod)),0,8);
$viewChecks=array_values(array_filter(array_column($steps,0),static fn($p)=>str_ends_with($p,'.blade.php')));
if(count($viewChecks)>120)throw new RuntimeException('GENERATE_MORE_THAN_120_VIEWS_FOR_THE_ONE_COMPILE_CHECK');
$newBin=array_values(array_filter(array_column($steps,0),static fn($p)=>str_starts_with($p,'bin/')));
$storefrontPins=[];
// ---- chain report ----------------------------------------------------------------------------------------------------------------------------------------------------------------
$treeBefore=B1177InstallCoordinator::B1176_TREE_FILES;$treeAfter=$treeBefore+count($new);
$reportSha=null;$stateId=null;
if($reportFile===null){$d=$repo.'/docs/operations';foreach(glob($d.'/1148-B1176-INSTALLER-*.md')?:[] as $f)$reportFile=$f;}
if($reportFile!==null){
    if(preg_match(B1177InstallCoordinator::B1176_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1148_B1176_'.basename($reportFile));
    $rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
    if(!preg_match('~\.ald1n-b1176-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
    foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$treeBefore.'[,}]~','~"routeCount":'.$routes.'[,}]~','~^B1176_FINAL='.preg_quote(B1177InstallCoordinator::B1176_PASS,'~').'$~m','~^B1176_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1176_TERMINAL_PASS_'.$rx);
    if(!hash_equals(B1177InstallCoordinator::B1176_REPORT_SHA256,$reportSha)||$stateId!==B1177InstallCoordinator::B1176_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1148');}
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$b1176Layer=[];foreach(B1176Payload::STEPS as [$p])$b1176Layer[$p]=[B1176Payload::DIGESTS[$p][0],B1176Payload::DIGESTS[$p][1]];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1177/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1177Payload\n{\n";
$out.="    // ===== B1177_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1177_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=".$v($guards).";\n    public const NEW_MIGRATIONS=".$v($migNames).";\n    public const NEW_TABLES=".$v($tables).";\n    public const NEW_COLUMNS=".$v($cols).";\n";
$out.="    public const RAN=".B1176Payload::RAN_AFTER.";\n    public const RAN_AFTER=".(B1176Payload::RAN_AFTER+count($migNames)).";\n    public const ORPHANS_ALL=".$v(B1176Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routesAfter.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=".$v(NEW_ROUTES).";\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=".$v($newBin).";\n    public const VIEW_CHECKS=".$v($viewChecks).";\n    public const SOURCE_MARKERS=".$v($markers).";\n    public const PROOF_CLASSES=".$v($proof).";\n    public const PROVIDER_BINDINGS=".$v(B1176Payload::PROVIDER_BINDINGS).";\n";
$out.="    public const ADMIN_CSS_PATHS=".$v([]).";\n    public const TIGHT_ORDER=array (\n);\n";
$out.="    public const EXCLUDED_FILES=".$v($excluded).";\n";
$out.="    public const STOREFRONT_DIGESTS=[\n";foreach($storefrontPins as $p=>$sha)$out.="        ".$v($p)."=>".$v($sha).",\n";$out.="    ];\n";
$out.="    public const B1172_LAYER=".$v(B1176Payload::B1172_LAYER).";\n    public const B1173_LAYER=".$v(B1176Payload::B1173_LAYER).";\n    public const B1174_LAYER=".$v(B1176Payload::B1174_LAYER).";\n    public const B1175_LAYER=".$v(B1176Payload::B1175_LAYER).";\n    public const B1176_LAYER=".$v($b1176Layer).";\n    public const PRE_PROVENANCE=".$v($provenance).";\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".count($new).";\n    public const MODIFIED_FILES=".(count($steps)-count($new)).";\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha??str_repeat('0',64)).";\n    public const CHAIN_STATE_ID=".$v($stateId??str_repeat('0',32)).";\n    public const CHAIN_PINS_FILLED=".($reportSha===null?'false':'true').";\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$chainReport=1148;$nextReport=$chainReport;
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $label=static fn(string $g):string=>['A'=>'novi, neaktivni dok ih ne ucita neki izmijenjeni fajl','B'=>'biblioteke','C'=>'kontroleri, bin i javni resursi','E'=>'rute','F'=>'pogledi'][$g]??$g;
    $list=implode("\n",array_map(static fn($s)=>'- `'.$s[0].'` ('.($s[1]==='new'?'novi':'izmijenjen').', grupa '.$s[2].')',$steps));
    $exList=implode("\n",array_map(static fn($p)=>'- `'.$p.'`',array_keys($excluded)));
    $gc=array_count_values(array_column($steps,2));ksort($gc);$gl=implode(', ',array_map(static fn($g,$n)=>$g.' '.$n,array_keys($gc),$gc));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)count($new),'{{MOD}}'=>(string)(count($steps)-count($new)),'{{FILE_LIST}}'=>$list,'{{EXCLUDED_LIST}}'=>$exList,'{{EXCLUDED}}'=>(string)count($excluded),'{{GROUPS}}'=>$gl,'{{VIEWS}}'=>(string)count($viewChecks),'{{MIGRATION}}'=>'','{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{ROUTES_AFTER}}'=>(string)$routesAfter,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport,'{{RAN}}'=>(string)B1175Payload::RAN_AFTER,'{{RAN_AFTER}}'=>(string)(B1175Payload::RAN_AFTER+count($migNames))];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>count($steps),'new'=>count($new),'modified'=>count($steps)-count($new),'excluded'=>array_keys($excluded),'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'routesAfter'=>$routesAfter,'priorMarkers'=>count($prior),'markers'=>count($markers),'groups'=>$gc,'guards'=>$guards,'proof'=>$proof,'newBin'=>$newBin,'provenance'=>array_count_values($provenance),'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
