<?php
declare(strict_types=1);
/**
 * B1172 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1172/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1140-B1167-INSTALLER-*.md>] [--base <sha>] [--check]
 * B1172 ships the IG slide generator of PR 381: 3 modified files (AppServiceProvider.php, routes/web.php, AdFeedService.php) and 15 new ones (PHP classes, config/ig_slides.php, two fonts with their licence, two PNG logos).
 * Nothing is deleted, no migration, no vendor bytes, no composer.lock. CHANGELOG.md is a changed path of the diff that is NOT shipped (the host digest of it is unknown): it is recorded in EXCLUDED_FILES and printed in the README.
 * The PRE digest of a modified step is the pin of the host baseline (B1172InstallCoordinator::HOST_ADOPTED / HOST_ADOPTED_NEW, report 1140), NEVER the git blob of the base: the hand-merged provider and routes of the host are not in git.
 * The diff base..target must be EXACTLY the expected set (anything else throws), the allowed shapes are checked by path rules. Binary members are hashed as raw bytes.
 * Reads git only (never a working tree). Writes Payload.php (class B1172Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
// The base is the B1167 payload source (the commit B1167b was built from): the last main state the host feed files equal in AdFeedService / config/services / AdFeedController.
const DEFAULT_BASE='0b55fbc0d304ab04abbd27c4b1c6628515e0b830';
// Changed paths of the diff that are deliberately NOT shipped (recorded in EXCLUDED_FILES): the host digest of CHANGELOG.md is unknown and the tests are not part of the runtime.
const NOT_SHIPPED=['CHANGELOG.md'];
const MODIFIED_EXPECTED=['app/Providers/AppServiceProvider.php'=>'D','app/Services/AdFeedService.php'=>'B','routes/web.php'=>'E'];
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$baseArg=null;$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--ship-vendor'||$a==='--ship-config'||$a==='--exclude'||$a==='--pin'||$a==='--host-state')throw new RuntimeException('GENERATE_OPTION_IS_NOT_AVAILABLE_IN_B1172_'.$a);
    elseif($a==='--base')$baseArg=$args[++$i];elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
// Only constants that do not need Payload.php are read from the coordinator (class constants are evaluated lazily), so the very first run works without a Payload.
require __DIR__.'/B1172InstallCoordinator.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=trim((string)$git(['rev-parse','--verify',($baseArg??DEFAULT_BASE).'^{commit}']));
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_BASE');
if($src===$base)throw new RuntimeException('GENERATE_TARGET_IS_THE_BASE');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
$diff=[];foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',$base,$src,'--',rtrim(CMS,'/')]))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');$diff[$m[2]]=$m[1];}
ksort($diff,SORT_STRING);
$new=[];$mod=[];$excluded=[];
foreach($diff as $p=>$k){
    if(str_starts_with($p,'tests/')||str_starts_with($p,'docs/'))continue;
    if(in_array($p,NOT_SHIPPED,true)){$h=static fn(string $c)=>($bb=$git(['show',$c.':'.CMS.$p],false))===null?null:hash('sha256',$bb);$excluded[$p]=[$k==='A'?null:$h($base),$h($src)];fwrite(STDERR,'NOTE '.$p.' is not shipped: the host keeps its bytes (host digest unknown)'.PHP_EOL);continue;}
    if($k==='D')throw new RuntimeException('GENERATE_THE_DIFF_DELETES_'.$p);
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..'))throw new RuntimeException('GENERATE_PATH_'.$p);
    if($k==='M'){if(!isset(MODIFIED_EXPECTED[$p]))throw new RuntimeException('GENERATE_UNEXPECTED_MODIFIED_PATH_'.$p);$mod[$p]=MODIFIED_EXPECTED[$p];continue;}
    // New files: PHP under app/, the one allowed config file, fonts (ttf, licence text) and the two PNG logos. Anything else (migrations, routes, views, bin, public) stops the build.
    $ok=preg_match('~^app/[A-Za-z0-9_/]+\.php$~D',$p)===1||isset(B1172InstallCoordinator::SHIP_CONFIG[$p])||preg_match('~^resources/fonts/[A-Za-z0-9._-]+\.(ttf|txt)$~D',$p)===1||preg_match('~^resources/ig/[A-Za-z0-9._-]+\.png$~D',$p)===1;
    if(!$ok)throw new RuntimeException('GENERATE_UNEXPECTED_NEW_PATH_'.$p);
    $new[]=$p;}
foreach(array_keys(MODIFIED_EXPECTED) as $p)if(!isset($mod[$p]))throw new RuntimeException('GENERATE_EXPECTED_MODIFIED_PATH_NOT_IN_THE_DIFF_'.$p);
if(count($new)!==15||count($mod)!==3)throw new RuntimeException('GENERATE_EXPECTED_15_NEW_AND_3_MODIFIED_FOUND_'.count($new).'_'.count($mod));
// Group A (new files, inert), then B (AdFeedService), D (provider: guard), E (routes: guard). Inside A: PHP classes first, config, then the binary resources, alphabetical.
usort($new,static fn($x,$y)=>[preg_match('~^app/~',$x)?0:(str_starts_with($x,'config/')?1:2),$x]<=>[preg_match('~^app/~',$y)?0:(str_starts_with($y,'config/')?1:2),$y]);
$steps=[];foreach($new as $p)$steps[]=[$p,'new','A','M'];
$modOrder=['B','D','E'];foreach($modOrder as $g)foreach($mod as $p=>$grp)if($grp===$g)$steps[]=[$p,'modified',$g,'M'];
// The pre digests of the modified steps are the host pins; the git base must agree for the files the host did NOT hand-merge (AdFeedService equals the base blob: report 1139 and the B1167b install).
$pins=B1172InstallCoordinator::HOST_ADOPTED+B1172InstallCoordinator::HOST_ADOPTED_NEW;
$digests=[];
foreach($steps as [$p,$k]){
    $post=hash('sha256',$blob($src,$p));
    if($k==='new'){if($tryBlob($base,$p)!==null)throw new RuntimeException('GENERATE_NEW_PATH_EXISTS_AT_THE_BASE_'.$p);$digests[$p]=[null,$post];continue;}
    if(!isset($pins[$p]))throw new RuntimeException('GENERATE_NO_HOST_PIN_FOR_'.$p);
    if($p==='app/Services/AdFeedService.php'&&hash('sha256',$blob($base,$p))!==$pins[$p])throw new RuntimeException('GENERATE_ADFEEDSERVICE_BASE_BLOB_IS_NOT_THE_HOST_PIN');
    if($pins[$p]===$post)throw new RuntimeException('GENERATE_UNCHANGED_'.$p);
    $digests[$p]=[$pins[$p],$post];}
if($digests['config/ig_slides.php'][1]!==B1172InstallCoordinator::SHIP_CONFIG['config/ig_slides.php'][1])throw new RuntimeException('GENERATE_CONFIG_BYTES_ARE_NOT_THE_PINNED_ONES');
// Binary members must be what git holds: hash and length of the raw blob (no text conversion anywhere).
foreach($steps as [$p])if(preg_match('~\.(ttf|png)$~D',$p)===1&&strlen($blob($src,$p))<1000)throw new RuntimeException('GENERATE_BINARY_MEMBER_IS_SUSPICIOUSLY_SMALL_'.$p);
// The route this payload adds, by name; the count after is measured by the CI fixture and by the host acceptance (603 -> 604).
$rn=static function(string $b):array{preg_match_all("~->name\\(\\s*'([^']+)'~",$b,$m);return array_values(array_unique($m[1]));};
$addedN=array_values(array_diff($rn($blob($src,'routes/web.php')),$rn($blob($base,'routes/web.php'))));$removedN=array_diff($rn($blob($base,'routes/web.php')),$rn($blob($src,'routes/web.php')));
if($addedN!==['ig-slides.show']||$removedN!==[])throw new RuntimeException('GENERATE_ROUTE_NAMES_ADDED_'.implode(',',$addedN).'_REMOVED_'.implode(',',$removedN));
$newWeb=['ig-slides.show'=>'GET'];
// Source markers (one needle per PHP step, max 40): the class declaration of a new class, else an added line that the pre-state bytes (git base) do not hold.
$markers=[];$mi=0;
foreach($steps as [$p,$k]){if(!str_ends_with($p,'.php'))continue;$after=$blob($src,$p);$before=$k==='modified'?$blob($base,$p):'';$needle=null;
    if($k==='new'&&preg_match('~^((?:final |abstract )?(?:class|trait|interface|enum) \w+)~m',$after,$m))$needle=$m[1];
    elseif($k==='new')$needle='<?php';
    else foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||str_contains($before,$t)||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#'))continue;$needle=$t;break;}
    if($needle===null)throw new RuntimeException('GENERATE_NO_SOURCE_MARKER_'.$p);
    $markers['m'.sprintf('%02d',++$mi)]=[$p,$needle];}
if(count($markers)>40)throw new RuntimeException('GENERATE_MORE_THAN_40_MARKERS');
// The web-SAPI class proof (pinned LoadProbe: at most 8): concrete classes only (no interface, no enum), all loadable without the imagick extension.
$proof=['App\\Services\\IgSlides\\IgSlideRenderer','App\\Services\\IgSlides\\IgSlideCache','App\\Services\\IgSlides\\IgSlideUnavailable','App\\Services\\IgSlides\\GdSlideCanvas','App\\Http\\Controllers\\IgSlideController','App\\Console\\Commands\\IgSlidesCommand'];
foreach($proof as $c)if(!isset($digests['app/'.str_replace('\\','/',substr($c,4)).'.php']))throw new RuntimeException('GENERATE_PROOF_CLASS_NOT_IN_THE_PAYLOAD_'.$c);
// The provider is guard group D itself: bootProof() resolves the bindings the payload provider registers (CommissionCalculator and the others).
$bindings=[];if(preg_match_all('~->(?:bind|singleton|scoped)\(\s*\\\\?([A-Za-z0-9_\\\\]+)::class~',$blob($src,'app/Providers/AppServiceProvider.php'),$mb))$bindings=array_values(array_filter(array_unique(array_map(static fn($c)=>str_starts_with($c,'App\\')?$c:'',$mb[1]))));
// Prior markers: those of the B1167 payload that are still true in the base and in the target bytes (the host files equal the base for all of them except the hand-merged provider/routes, whose needles were proven on the host by the B1167b install).
require __DIR__.'/../b1167/Payload.php';
$prior=[];$seen=[];
foreach([B1167Payload::PRIOR_MARKERS,B1167Payload::SOURCE_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if($a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[]||count($prior)>40)throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$newFiles=count($new);$treeBefore=B1172InstallCoordinator::B1167_TREE_FILES;$treeAfter=$treeBefore+$newFiles;
$routes=B1172InstallCoordinator::B1167_ROUTES;$routesAfter=$routes+1;
if($reportFile===null)$reportFile=$repo.'/docs/operations/1140-B1167-INSTALLER-20261212-175109.md';
if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_PASS_--chain-report');
if(preg_match(B1172InstallCoordinator::B1167_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1140_B1167_'.basename($reportFile));
$rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
if(!preg_match('~\.ald1n-b1167-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$treeBefore.'[,}]~','~"routeCount":'.$routes.'[,}]~','~^B1167_FINAL='.preg_quote(B1172InstallCoordinator::B1167_PASS,'~').'$~m','~^B1167_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1167_TERMINAL_PASS_'.$rx);
if(!hash_equals(B1172InstallCoordinator::B1167_REPORT_SHA256,$reportSha)||$stateId!==B1172InstallCoordinator::B1167_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1140');
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1172/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1172Payload\n{\n";
$out.="    // ===== B1172_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1172_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=".$v(['D'=>'classes','E'=>'classes']).";\n    public const NEW_MIGRATIONS=array (\n);\n    public const NEW_TABLES=array (\n);\n    public const NEW_COLUMNS=array (\n);\n";
$out.="    public const RAN=80;\n    public const RAN_AFTER=80;\n    public const ORPHANS_ALL=".$v(B1167Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routesAfter.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=".$v($newWeb).";\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=array (\n);\n    public const VIEW_CHECKS=array (\n);\n    public const SOURCE_MARKERS=".$v($markers).";\n    public const PROOF_CLASSES=".$v($proof).";\n    public const PROVIDER_BINDINGS=".$v($bindings).";\n    public const ADMIN_CSS_PATHS=array (\n);\n    public const TIGHT_ORDER=array (\n);\n";
$out.="    public const EXCLUDED_FILES=".$v($excluded).";\n    public const STOREFRONT_DIGESTS=[\n    ];\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".$newFiles.";\n    public const MODIFIED_FILES=".(count($steps)-$newFiles).";\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha).";\n    public const CHAIN_STATE_ID=".$v($stateId).";\n    public const CHAIN_PINS_FILLED=true;\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$chainReport=(int)substr(basename($reportFile),0,4);$nextReport=max($chainReport,1142);
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $list=implode("\n",array_map(static fn($s)=>'- `'.$s[0].'` ('.($s[1]==='new'?'novi':'izmijenjen').', grupa '.$s[2].')',$steps));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)$newFiles,'{{MOD}}'=>(string)(count($steps)-$newFiles),'{{FILE_LIST}}'=>$list,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{ROUTES_AFTER}}'=>(string)$routesAfter,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>count($steps),'new'=>$newFiles,'modified'=>count($steps)-$newFiles,'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'routesAfter'=>$routesAfter,'priorMarkers'=>count($prior),'markers'=>count($markers),'excluded'=>array_keys($excluded),'bindings'=>$bindings,'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
