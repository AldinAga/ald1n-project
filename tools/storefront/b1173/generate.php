<?php
declare(strict_types=1);
/**
 * B1173 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1173/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1143-B1172-INSTALLER-*.md>] [--base <sha>] [--check]
 * B1173 ships three merged pull requests of main over the B1172 payload source: the administrator account deletion (PR 390), the restore credential registration fix (PR 392) and the IG slides v2 (PR 393):
 * 2 new files (app/Services/RestoreCredentialRegistrationOptions.php, config/account_deletion.php) and 17 modified ones. No route is added or removed (604 stay 604), no migration, no vendor bytes, no composer.lock, nothing is deleted.
 * The MCP server (PR 391: app/Mcp, the two Mcp commands, McpController, AuthenticateMcpToken, config/mcp.php, routes/mcp.php and its edit of bootstrap/app.php) is deliberately NOT shipped: those paths are recorded in EXCLUDED_FILES and printed in the README.
 * The PRE digest of every modified step is the digest the host holds after B1172. It is proven, never assumed: the three files B1172 shipped take the B1172 payload post digest (config/ig_slides.php, IgDeviceType.php, IgSlideRenderer.php); every other file must equal the post digest of the LAST pinned layer (tools/storefront/b11NN/Payload.php) that ships it,
 * and the git blob of the base (the B1172 payload source) must equal that digest. PublicLegalPagesService.php was shipped by B1146 and is proven by the unchanged blob of its B1146 commit.
 * The diff base..target must be EXACTLY the expected set (anything else throws). Reads git only (never a working tree). Writes Payload.php (class B1173Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
// The base is the B1172 payload source: the code that is live after B1172 (Report1143).
const DEFAULT_BASE='367114449aec29bf720119c8cce9556e3e63a61e';
// Changed paths of the diff that are deliberately NOT shipped (recorded in EXCLUDED_FILES). The MCP server (PR 391) goes with its own installer; the host digest of bootstrap/app.php and CHANGELOG.md is not pinned here.
const NOT_SHIPPED_RX='~^(app/Mcp/[A-Za-z0-9_/]+\.php|app/Console/Commands/Mcp(?:Token|Revoke)Command\.php|app/Http/Controllers/McpController\.php|app/Http/Middleware/AuthenticateMcpToken\.php|config/mcp\.php|routes/mcp\.php|bootstrap/app\.php|CHANGELOG\.md)$~D';
const NEW_EXPECTED=['app/Services/RestoreCredentialRegistrationOptions.php','config/account_deletion.php'];
const MODIFIED_EXPECTED=['app/Console/Commands/AccountDeletionsProcessCommand.php','app/Http/Controllers/AccountDeletionController.php','app/Http/Controllers/Admin/UserController.php','app/Http/Controllers/Api/V1/AccountController.php','app/Http/Controllers/Api/V1/Admin/UserController.php','app/Http/Controllers/Api/V1/RestoreCredentialController.php','app/Notifications/AccountDeletionNotification.php','app/Services/IgSlides/IgDeviceType.php','app/Services/IgSlides/IgSlideRenderer.php','app/Services/PublicLegalPagesService.php','app/Services/UserDeletionService.php','app/Services/UserRetirementService.php','app/Support/PublicLegalTemplates.php','config/ig_slides.php','resources/views/account/show.blade.php','resources/views/admin/users/retirement-preview.blade.php','routes/api.php'];
// The pinned installed layers in chain order (their Payload.php digests are what the host holds); B1171 never installed and is not a layer.
const LAYERS=['b1157','b1158','b1160','b1161','b1163','b1164','b1165','b1166','b1168','b1169','b1167','b1172'];
const B1146_COMMIT='eabe16af8c19fade882e25c70425eb43c3e17ed9';
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$baseArg=null;$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--ship-vendor'||$a==='--ship-config'||$a==='--exclude'||$a==='--pin'||$a==='--host-state')throw new RuntimeException('GENERATE_OPTION_IS_NOT_AVAILABLE_IN_B1173_'.$a);
    elseif($a==='--base')$baseArg=$args[++$i];elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
// Only constants that do not need Payload.php are read from the coordinator (class constants are evaluated lazily), so the very first run works without a Payload.
require __DIR__.'/B1173InstallCoordinator.php';
require __DIR__.'/../b1172/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$base=trim((string)$git(['rev-parse','--verify',($baseArg??DEFAULT_BASE).'^{commit}']));
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if($base!==B1172Payload::SOURCE_COMMIT)throw new RuntimeException('GENERATE_BASE_IS_NOT_THE_B1172_PAYLOAD_SOURCE');
if($git(['merge-base','--is-ancestor',$base,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_NOT_A_DESCENDANT_OF_THE_BASE');
if($src===$base)throw new RuntimeException('GENERATE_TARGET_IS_THE_BASE');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
$diff=[];foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',$base,$src,'--',rtrim(CMS,'/')]))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');$diff[$m[2]]=$m[1];}
ksort($diff,SORT_STRING);
$new=[];$mod=[];$excluded=[];
foreach($diff as $p=>$k){
    if(str_starts_with($p,'tests/')||str_starts_with($p,'docs/'))continue;
    if(preg_match(NOT_SHIPPED_RX,$p)===1){$h=static fn(string $c)=>($bb=$git(['show',$c.':'.CMS.$p],false))===null?null:hash('sha256',$bb);$excluded[$p]=[$k==='A'?null:$h($base),$h($src)];continue;}
    if($k==='D')throw new RuntimeException('GENERATE_THE_DIFF_DELETES_'.$p);
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..'))throw new RuntimeException('GENERATE_PATH_'.$p);
    if($k==='M'){if(!in_array($p,MODIFIED_EXPECTED,true))throw new RuntimeException('GENERATE_UNEXPECTED_MODIFIED_PATH_'.$p);$mod[$p]=null;continue;}
    if(!in_array($p,NEW_EXPECTED,true))throw new RuntimeException('GENERATE_UNEXPECTED_NEW_PATH_'.$p);
    $new[]=$p;}
foreach(MODIFIED_EXPECTED as $p)if(!array_key_exists($p,$mod))throw new RuntimeException('GENERATE_EXPECTED_MODIFIED_PATH_NOT_IN_THE_DIFF_'.$p);
sort($new,SORT_STRING);if($new!==NEW_EXPECTED||count($mod)!==17)throw new RuntimeException('GENERATE_EXPECTED_2_NEW_AND_17_MODIFIED_FOUND_'.count($new).'_'.count($mod));
if($excluded===[]||!isset($excluded['bootstrap/app.php'],$excluded['routes/mcp.php'],$excluded['config/mcp.php']))throw new RuntimeException('GENERATE_THE_MCP_PATHS_ARE_NOT_IN_THE_DIFF');
// The pre digest of a modified step: the B1172 post digest for what B1172 shipped, else the post digest of the last pinned layer that ships it, which the git blob of the base must equal. Nothing is taken from a working tree or from the host.
$layerPost=static function(string $p):?array{$last=null;foreach(LAYERS as $l){$t=(string)file_get_contents(dirname(__DIR__).'/'.$l.'/Payload.php');if(preg_match("~'".preg_quote($p,'~')."'=>\\[(?:NULL|'[a-f0-9]{64}'),'([a-f0-9]{64})'\\]~",$t,$m))$last=[$l,$m[1]];}return $last;};
$pre=[];$provenance=[];
foreach(array_keys($mod) as $p){
    $blobSha=hash('sha256',$blob($base,$p));
    if(isset(B1172Payload::DIGESTS[$p])){$d=B1172Payload::DIGESTS[$p][1];if($d!==$blobSha)throw new RuntimeException('GENERATE_B1172_POST_DIGEST_IS_NOT_THE_BASE_BLOB_'.$p);$pre[$p]=$d;$provenance[$p]='b1172';continue;}
    $lp=$layerPost($p);
    if($lp!==null){if($lp[1]!==$blobSha)throw new RuntimeException('GENERATE_LAST_LAYER_DIGEST_IS_NOT_THE_BASE_BLOB_'.$p.'_'.$lp[0]);$pre[$p]=$lp[1];$provenance[$p]=$lp[0];continue;}
    // Not in any pinned layer: only PublicLegalPagesService.php (new in B1146, unchanged since): the blob of the B1146 commit equals the blob of the base and the B1146 overlay lists it as a new file.
    if($p==='app/Services/PublicLegalPagesService.php'){$b46=$tryBlob(B1146_COMMIT,$p);$b1146=(string)file_get_contents(dirname(__DIR__).'/b1146/OverlayCoordinator.php');
        if($b46===null||hash('sha256',$b46)!==$blobSha||!str_contains($b1146,"['".$p."','new','A']"))throw new RuntimeException('GENERATE_NO_PROVENANCE_FOR_'.$p);$pre[$p]=$blobSha;$provenance[$p]='b1146';continue;}
    throw new RuntimeException('GENERATE_NO_PROVENANCE_FOR_'.$p);}
// Group of a modified file: A new files (inert), B libraries and config, C controllers, E routes (guard: classes), F views. No provider and no admin stylesheet ship, so there is no group D and no asset guard.
$groupOf=static function(string $p):string{
    if($p==='app/Providers/AppServiceProvider.php'||$p==='routes/web.php')throw new RuntimeException('GENERATE_FORBIDDEN_STEP_'.$p);
    if($p==='routes/api.php')return 'E';
    if(str_ends_with($p,'.blade.php'))return 'F';
    if(str_starts_with($p,'app/Http/Controllers/'))return 'C';
    return 'B';
};
$viewRank=static fn(string $p):int=>str_contains($p,'/layouts/')?0:(str_contains($p,'/partials/')?1:2);
$steps=[];
usort($new,static fn($x,$y)=>[preg_match('~^app/~',$x)?0:(str_starts_with($x,'config/')?1:2),$x]<=>[preg_match('~^app/~',$y)?0:(str_starts_with($y,'config/')?1:2),$y]);
foreach($new as $p)$steps[]=[$p,'new','A','M'];
$byGroup=[];$lateC=[];$mixed=[];$tight=[];
foreach(array_keys($mod) as $p){$grp=$groupOf($p);
    if($grp==='B'&&str_starts_with($p,'app/')&&str_ends_with($p,'.php')){$re='/\\bpublic\\s+(?:static\\s+)?function\\s+(\\w+)\\s*\\(/';preg_match_all($re,$blob($base,$p),$o1);preg_match_all($re,$blob($src,$p),$o2);
        // A service that loses a public method goes to the END of group C (the old controllers that still call it are replaced first); one that also gains methods is reported (mixed) and placed by the same rules as in B1157.
        if(array_diff($o1[1],$o2[1])!==[]){if(array_diff($o2[1],$o1[1])!==[]){$mixed[$p]=[array_values(array_diff($o1[1],$o2[1])),array_values(array_diff($o2[1],$o1[1]))];continue;}else{$lateC[]=$p;continue;}}}
    $byGroup[$grp][]=$p;}
sort($lateC,SORT_STRING);
$followers=[];
foreach($mixed as $sv=>[$rem,$add]){foreach($byGroup['B']??[] as $k=>$q){if($q===$sv||!str_ends_with($q,'.php'))continue;$nb=$blob($src,$q);
    foreach($add as $m)if(str_contains($nb,'->'.$m.'(')||str_contains($nb,'::'.$m.'(')){$followers[$sv][]=$q;unset($byGroup['B'][$k]);break;}}
    $byGroup['B']=array_values($byGroup['B']??[]);sort($followers[$sv],SORT_STRING);}
$deps=static function(string $p)use($blob,$src):array{$t=$blob($src,$p);$d=[];
    if(str_ends_with($p,'.blade.php')){if(preg_match_all("~@(?:include|extends|includeIf|includeWhen|includeFirst)\\(\\s*(?:[a-z0-9_.-]+\\s*,\\s*)?'([a-z0-9._-]+)'~",$t,$m))foreach($m[1] as $v)$d[]='resources/views/'.str_replace('.','/',$v).'.blade.php';}
    elseif(str_ends_with($p,'.php')&&preg_match_all('~^use (App\\\\[A-Za-z0-9_\\\\]+);~m',$t,$m))foreach($m[1] as $fq)$d[]='app/'.str_replace('\\','/',substr($fq,4)).'.php';
    return $d;};
foreach(['B','C','E','F'] as $g){$list=$byGroup[$g]??[];if($g==='F')usort($list,static fn($a,$b)=>[$viewRank($a),$a]<=>[$viewRank($b),$b]);else sort($list,SORT_STRING);
    $set=array_flip($list);$done=[];$order=[];$visit=static function(string $p)use(&$visit,&$done,&$order,$set,$deps):void{if(isset($done[$p]))return;$done[$p]=false;foreach($deps($p) as $q)if(isset($set[$q])&&!array_key_exists($q,$done))$visit($q);$done[$p]=true;$order[]=$p;};
    foreach($list as $p)$visit($p);if($g!=='C')foreach($order as $p)$steps[]=[$p,'modified',$g,'M'];
    if($g==='C'){$cl=$order;foreach($lateC as $p)$cl[]=$p;
        foreach($mixed as $sv=>[$rem,$add]){$cr=[];$cn=[];
            foreach(array_keys($mod) as $q){if($q===$sv||!str_ends_with($q,'.php')||str_ends_with($q,'.blade.php'))continue;$ob=$blob($base,$q);$nb=$blob($src,$q);
                foreach($rem as $m)if(str_contains($ob,'->'.$m.'(')||str_contains($ob,'::'.$m.'('))$cr[$q]=true;
                foreach($add as $m)if(str_contains($nb,'->'.$m.'(')||str_contains($nb,'::'.$m.'('))$cn[$q]=true;}
            $bad=[];
            foreach(array_merge(array_keys($cr),array_keys($cn)) as $q)if(!in_array($q,$cl,true)&&!in_array($q,$followers[$sv]??[],true)){$grp=$groupOf($q);if(isset($cr[$q])&&$grp>'C')$bad[]=$q;if(isset($cn[$q])&&$grp<'C')$bad[]=$q;}
            if($bad!==[]||isset($cr[$sv]))throw new RuntimeException('GENERATE_SERVICE_REMOVES_AND_ADDS_PUBLIC_METHODS_NO_SAFE_POSITION_'.$sv.'_'.implode(',',$bad));
            $late=array_values(array_intersect($cl,$lateC));$core=array_values(array_diff($cl,$lateC));
            foreach($followers[$sv]??[] as $fw){$fc=preg_quote(basename($fw,'.php'),'/');foreach($core as $q){if($q!==$fw&&preg_match('/^use [A-Za-z0-9_\\\\]*\\\\'.$fc.';/m',$blob($src,$q)))$cn[$q]=true;}}
            $both=array_keys(array_intersect_key($cr,$cn));
            $first=array_values(array_filter($core,static fn($q)=>isset($cr[$q])&&!isset($cn[$q])));$last=array_values(array_filter($core,static fn($q)=>isset($cn[$q])&&!isset($cr[$q])));$mid=array_values(array_filter($core,static fn($q)=>!isset($cr[$q])&&!isset($cn[$q])));
            $cl=array_merge($first,$mid,[$sv],$followers[$sv]??[],array_values(array_intersect($core,$both)),$last,$late);$tight[$sv]=$both;
            fwrite(STDERR,'NOTE '.$sv.' is installed inside group C after its old callers of '.implode(',',$rem).' and before the new callers of '.implode(',',$add).PHP_EOL);}
        foreach($cl as $p)$steps[]=[$p,'modified','C','M'];}}
// Inside group B the config comes after the libraries only by the alphabetical rule; groups never decrease (A, B, C, E, F).
usort($steps,static fn($x,$y)=>strcmp($x[2],$y[2])?:0);
if(count($steps)!==19)throw new RuntimeException('GENERATE_EXPECTED_19_STEPS_FOUND_'.count($steps));
$digests=[];
foreach($steps as [$p,$k]){
    $post=hash('sha256',$blob($src,$p));
    if($k==='new'){if($tryBlob($base,$p)!==null)throw new RuntimeException('GENERATE_NEW_PATH_EXISTS_AT_THE_BASE_'.$p);$digests[$p]=[null,$post];continue;}
    if($pre[$p]===$post)throw new RuntimeException('GENERATE_UNCHANGED_'.$p);
    $digests[$p]=[$pre[$p],$post];}
// The two config files are the whole config allowlist of B1173: the digests must be the pinned ones of the coordinator.
foreach(['config/ig_slides.php','config/account_deletion.php'] as $c)if($digests[$c]!==B1173InstallCoordinator::SHIP_CONFIG[$c])throw new RuntimeException('GENERATE_CONFIG_BYTES_ARE_NOT_THE_PINNED_ONES_'.$c);
if(array_keys(B1173InstallCoordinator::SHIP_CONFIG)!==['config/ig_slides.php','config/account_deletion.php'])throw new RuntimeException('GENERATE_SHIP_CONFIG_KEYS');
// No route is added or removed: the route names of web.php and api.php are identical at the base and at the target, and the Route:: declaration counts of the two shipped files agree.
$rn=static function(string $b):array{preg_match_all("~->name\\(\\s*'([^']+)'~",$b,$m);return array_values(array_unique($m[1]));};
foreach(['routes/web.php','routes/api.php'] as $rf){if($rn($blob($base,$rf))!==$rn($blob($src,$rf)))throw new RuntimeException('GENERATE_ROUTE_NAMES_DIFFER_IN_'.$rf);}
$decl=static fn(string $b):int=>(int)preg_match_all('~Route::(get|post|put|patch|delete|options|any)\(~',$b);
if($decl($blob($base,'routes/api.php'))!==$decl($blob($src,'routes/api.php')))throw new RuntimeException('GENERATE_API_ROUTE_DECLARATION_COUNT_DIFFERS');
// Source markers (one needle per PHP step, max 40): the class declaration of a new class, else an added line that the pre-state bytes (git base) do not hold; a comment line only when nothing else is added (routes/api.php).
$markers=[];$mi=0;
foreach($steps as [$p,$k]){if(!str_ends_with($p,'.php'))continue;$after=$blob($src,$p);$before=$k==='modified'?$blob($base,$p):'';$needle=null;
    if($k==='new'&&preg_match('~^((?:final |abstract )?(?:class|trait|interface|enum) \w+)~m',$after,$m))$needle=$m[1];
    elseif($k==='new'){foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'/*'))continue;$needle=$t;break;}}
    else foreach([false,true] as $allowComment){foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||str_contains($before,$t)||substr_count($after,$t)!==1)continue;$isComment=str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'{{--');if($isComment&&!$allowComment)continue;$needle=$t;break;}if($needle!==null)break;}
    // A step whose change leaves no single-occurrence added line (pure removals or line edits that reuse existing text) has no marker; its pre and post digests prove it anyway.
    if($needle===null){fwrite(STDERR,'NOTE no source marker for '.$p.PHP_EOL);continue;}
    $markers['m'.sprintf('%02d',++$mi)]=[$p,$needle];}
if($markers===[]||count($markers)>40)throw new RuntimeException('GENERATE_SOURCE_MARKER_COUNT');
$viewChecks=array_values(array_filter(array_column($steps,0),static fn($p)=>str_ends_with($p,'.blade.php')));
// The web-SAPI class proof (pinned LoadProbe: at most 8): concrete classes only (no interface, trait or enum) of the payload that load without side effects.
$proofCandidates=[];foreach($steps as [$p]){if(!str_starts_with($p,'app/Services/')||!str_ends_with($p,'.php'))continue;if(preg_match('~^(?:final |abstract )?class \w+~m',$blob($src,$p))!==1)continue;$proofCandidates[]='App\\'.str_replace('/','\\',substr($p,4,-4));}
$proof=array_slice($proofCandidates,0,8);if($proof===[])throw new RuntimeException('GENERATE_NO_PROOF_CLASS');
foreach($proof as $c)if(!isset($digests['app/'.str_replace('\\','/',substr($c,4)).'.php']))throw new RuntimeException('GENERATE_PROOF_CLASS_NOT_IN_THE_PAYLOAD_'.$c);
// Prior markers: those of the B1172 payload that are still true in the base and in the target bytes.
$prior=[];$seen=[];
foreach([B1172Payload::PRIOR_MARKERS,B1172Payload::SOURCE_MARKERS] as $list)foreach($list as [$p,$needle]){$a=$tryBlob($base,$p);$b=$tryBlob($src,$p);if($a!==null&&$b!==null&&str_contains($a,$needle)&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[]||count($prior)>40)throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
$newFiles=count($new);$treeBefore=B1173InstallCoordinator::B1172_TREE_FILES;$treeAfter=$treeBefore+$newFiles;
$routes=B1173InstallCoordinator::B1172_ROUTES;
if($reportFile===null)$reportFile=$repo.'/docs/operations/1143-B1172-INSTALLER-20261213-220728.md';
if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_PASS_--chain-report');
if(preg_match(B1173InstallCoordinator::B1172_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1143_B1172_'.basename($reportFile));
$rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
if(!preg_match('~\.ald1n-b1172-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$treeBefore.'[,}]~','~"routeCount":'.$routes.'[,}]~','~^B1172_FINAL='.preg_quote(B1173InstallCoordinator::B1172_PASS,'~').'$~m','~^B1172_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1172_TERMINAL_PASS_'.$rx);
if(!hash_equals(B1173InstallCoordinator::B1172_REPORT_SHA256,$reportSha)||$stateId!==B1173InstallCoordinator::B1172_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1143');
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
// The B1172 layer the host holds (the digests of the B1172 payload, post state): embedded, so the installer never needs the B1172 payload class on the host.
$b1172Layer=[];foreach(B1172Payload::STEPS as [$p,$kind])$b1172Layer[$p]=[B1172Payload::DIGESTS[$p][0],B1172Payload::DIGESTS[$p][1]];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1173/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1173Payload\n{\n";
$out.="    // ===== B1173_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v($base).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1173_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=".$v(['E'=>'classes']).";\n    public const NEW_MIGRATIONS=array (\n);\n    public const NEW_TABLES=array (\n);\n    public const NEW_COLUMNS=array (\n);\n";
$out.="    public const RAN=80;\n    public const RAN_AFTER=80;\n    public const ORPHANS_ALL=".$v(B1172Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routes.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=array (\n);\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=array (\n);\n    public const VIEW_CHECKS=".$v($viewChecks).";\n    public const SOURCE_MARKERS=".$v($markers).";\n    public const PROOF_CLASSES=".$v($proof).";\n    public const PROVIDER_BINDINGS=".$v(B1172Payload::PROVIDER_BINDINGS).";\n    public const ADMIN_CSS_PATHS=array (\n);\n    public const TIGHT_ORDER=".$v($tight).";\n";
$out.="    public const EXCLUDED_FILES=".$v($excluded).";\n    public const STOREFRONT_DIGESTS=[\n    ];\n";
$out.="    public const B1172_LAYER=".$v($b1172Layer).";\n    public const PRE_PROVENANCE=".$v($provenance).";\n";
$out.="    public const FILES=".count($steps).";\n    public const NEW_FILES=".$newFiles.";\n    public const MODIFIED_FILES=".(count($steps)-$newFiles).";\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha).";\n    public const CHAIN_STATE_ID=".$v($stateId).";\n    public const CHAIN_PINS_FILLED=true;\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$chainReport=(int)substr(basename($reportFile),0,4);$nextReport=max($chainReport,1143);
foreach(explode("\n",trim((string)$git(['ls-tree','--name-only',$src,'docs/operations/']))) as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]);
$nextReport++;
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $list=implode("\n",array_map(static fn($s)=>'- `'.$s[0].'` ('.($s[1]==='new'?'novi':'izmijenjen').', grupa '.$s[2].')',$steps));
    $exList=implode("\n",array_map(static fn($p)=>'- `'.$p.'`',array_keys($excluded)));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)count($steps),'{{NEW}}'=>(string)$newFiles,'{{MOD}}'=>(string)(count($steps)-$newFiles),'{{FILE_LIST}}'=>$list,'{{EXCLUDED_LIST}}'=>$exList,'{{EXCLUDED}}'=>(string)count($excluded),'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{ROUTES_AFTER}}'=>(string)$routes,'{{CHAIN_REPORT}}'=>(string)$chainReport,'{{NEXT_REPORT}}'=>(string)$nextReport];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>count($steps),'new'=>$newFiles,'modified'=>count($steps)-$newFiles,'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'priorMarkers'=>count($prior),'markers'=>count($markers),'excluded'=>count($excluded),'groups'=>array_count_values(array_column($steps,2)),'tight'=>$tight,'proof'=>$proof,'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
