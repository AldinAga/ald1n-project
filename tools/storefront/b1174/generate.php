<?php
declare(strict_types=1);
/**
 * B1174 payload generator: the ONE command from a target commit to Payload.php and README-SR.md.
 *   php tools/storefront/b1174/generate.php <target sha> [--repo <dir>] [--chain-report <docs/operations/1144-B1173-INSTALLER-*.md>] [--check]
 * B1174 ships the MCP server of PR 391 (merge commit 49e1c56b) over the host state after B1173 (Report1144): the files that the B1173 payload deliberately left out (B1173Payload::EXCLUDED_FILES),
 * without CHANGELOG.md, tests and docs. 26 new files (group A, inert until the routes are loaded) and bootstrap/app.php (group E, the one edit that loads routes/mcp.php). No migration, no vendor bytes, no composer.lock,
 * nothing is deleted. The routes go from 604 to 606 (POST /mcp as mcp.handle, GET /mcp as mcp.stream). The installer sets no environment variable (MCP_ENABLED stays untouched) and never writes .env.
 * Proofs, all from git and from the pinned chain (nothing is read from a working tree or from the host):
 *  - the shipped path set equals the added files of the PR 391 merge (49e1c56b against its first parent) minus tests/ and docs/, plus its one modified file bootstrap/app.php, and equals B1173Payload::EXCLUDED_FILES minus CHANGELOG.md;
 *  - the git blob digest of every shipped file at the target equals the one in B1173Payload::EXCLUDED_FILES and the one at the merge commit (later commits did not touch them);
 *  - bootstrap/app.php: the pre digest is the blob at the first parent of the merge and equals the post digest B1155 pinned (DashboardReportsInstallCoordinator), and no layer from B1156 to B1173 has a step for it, so the host holds it unchanged since B1155;
 *  - every new path is absent in the pinned B1173 layer and at the parent of the merge.
 * Writes Payload.php (class B1174Payload) and README-SR.md (from README-SR.tpl.md) next to this file. --check writes nothing and fails when the committed Payload.php differs.
 * @author Ald1n <https://ald1n.com>
 */
const CMS='apps/cms/current/';
const MCP_MERGE='49e1c56b8aee63cf5e43ce17b63c47206ff09df6';
const MCP_PARENT='c16a4ae7e2bfb3bc8faa7854c7e878f9fc437757';
// The pinned installed layers in chain order whose tooling must not step bootstrap/app.php (B1155 wrote it last).
const LAYER_DIRS=['b1156','b1157','b1158','b1160','b1161','b1163','b1164','b1165','b1166','b1168','b1169','b1167','b1172','b1173'];
$args=array_slice($argv,1);$target=null;$repo=dirname(__DIR__,3);$reportFile=null;$check=false;
for($i=0;$i<count($args);$i++){$a=$args[$i];
    if($a==='--repo')$repo=$args[++$i];
    elseif($a==='--chain-report'){$reportFile=$args[++$i];if(!is_file($reportFile))throw new RuntimeException('GENERATE_CHAIN_REPORT_MISSING_'.$reportFile);}
    elseif($a==='--check')$check=true;
    elseif(preg_match('/^[a-f0-9]{7,40}$/D',$a))$target=$a;else throw new RuntimeException('GENERATE_ARGUMENT_'.$a);}
if($target===null)throw new RuntimeException('GENERATE_USAGE_php_generate.php_<target sha>');
require __DIR__.'/B1174InstallCoordinator.php';
require __DIR__.'/../b1173/Payload.php';
$git=static function(array $a,bool $fail=true)use($repo):?string{$p=proc_open(array_merge(['git','-C',$repo,'-c','core.autocrlf=false'],$a),[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);$rc=proc_close($p);if($rc!==0){if($fail)throw new RuntimeException('GENERATE_GIT_'.$a[0].'_'.implode('_',array_slice($a,1,2)));return null;}return $o;};
$src=trim((string)$git(['rev-parse','--verify',$target.'^{commit}']));
if($src!==B1173Payload::SOURCE_COMMIT)throw new RuntimeException('GENERATE_TARGET_IS_NOT_THE_B1173_PAYLOAD_SOURCE_WHICH_HOLDS_THE_HOST_TREE');
if(trim((string)$git(['rev-parse','--verify',MCP_MERGE.'^{commit}']))!==MCP_MERGE||trim((string)$git(['rev-parse',MCP_MERGE.'^']))!==MCP_PARENT)throw new RuntimeException('GENERATE_MCP_MERGE_OR_PARENT');
if($git(['merge-base','--is-ancestor',MCP_MERGE,$src],false)===null)throw new RuntimeException('GENERATE_TARGET_DOES_NOT_CONTAIN_PR_391');
$blob=static fn(string $c,string $p):string=>(string)$git(['show',$c.':'.CMS.$p]);
$tryBlob=static fn(string $c,string $p):?string=>$git(['show',$c.':'.CMS.$p],false);
$isTree=static fn(string $p):bool=>str_starts_with($p,'tests/')||str_starts_with($p,'docs/');
// The PR 391 file set: its merge commit against its first parent, inside apps/cms/current.
$added=[];$modified=[];
foreach(explode("\n",trim((string)$git(['diff','--no-renames','--name-status',MCP_PARENT,MCP_MERGE,'--','apps/cms/current']))) as $l){if($l==='')continue;if(!preg_match('~^([AMD])\t'.preg_quote(CMS,'~').'(\S+)$~D',$l,$m))throw new RuntimeException('GENERATE_DIFF_LINE');if($isTree($m[2]))continue;if($m[1]==='A')$added[]=$m[2];elseif($m[1]==='M')$modified[]=$m[2];else throw new RuntimeException('GENERATE_PR391_DELETES_'.$m[2]);}
sort($added,SORT_STRING);
if($modified!==['bootstrap/app.php'])throw new RuntimeException('GENERATE_PR391_MODIFIES_'.implode(',',$modified));
// The same set from the B1173 payload (what it left out), without CHANGELOG.md.
$excluded=B1173Payload::EXCLUDED_FILES;unset($excluded['CHANGELOG.md']);
$fromB1173=array_keys($excluded);sort($fromB1173,SORT_STRING);$want=array_merge($added,['bootstrap/app.php']);sort($want,SORT_STRING);
if($fromB1173!==$want)throw new RuntimeException('GENERATE_PR391_SET_DIFFERS_FROM_THE_B1173_EXCLUDED_SET');
$layer=B1173Payload::DIGESTS;
$digests=[];
foreach($added as $p){
    if(preg_match('~^[A-Za-z0-9_./-]+$~D',$p)!==1||str_contains($p,'..'))throw new RuntimeException('GENERATE_PATH_'.$p);
    if($tryBlob(MCP_PARENT,$p)!==null||isset($layer[$p]))throw new RuntimeException('GENERATE_NEW_PATH_EXISTS_BEFORE_'.$p);
    $post=hash('sha256',$blob($src,$p));
    if($post!==hash('sha256',$blob(MCP_MERGE,$p))||$post!==$excluded[$p][1]||$excluded[$p][0]!==null)throw new RuntimeException('GENERATE_DIGEST_MISMATCH_'.$p);
    $digests[$p]=[null,$post];}
// bootstrap/app.php: the pre digest is the parent blob, equal to the B1173 pin and to the post digest of B1155; no layer after B1155 has a step for it.
$pre=hash('sha256',$blob(MCP_PARENT,'bootstrap/app.php'));$post=hash('sha256',$blob($src,'bootstrap/app.php'));
$b55=(string)file_get_contents(dirname(__DIR__).'/b1155/DashboardReportsInstallCoordinator.php');
if(preg_match("~'bootstrap/app\\.php'=>\\['([a-f0-9]{64})','([a-f0-9]{64})'\\]~",$b55,$m)!==1||$m[2]!==$pre)throw new RuntimeException('GENERATE_BOOTSTRAP_PRE_IS_NOT_THE_B1155_POST_DIGEST');
if($excluded['bootstrap/app.php']!==[$pre,$post]||$post!==hash('sha256',$blob(MCP_MERGE,'bootstrap/app.php'))||$pre===$post)throw new RuntimeException('GENERATE_BOOTSTRAP_DIGESTS');
foreach(LAYER_DIRS as $d)foreach(glob(dirname(__DIR__).'/'.$d.'/*.php')?:[] as $f){$t=(string)file_get_contents($f);
    if(preg_match("~\\[\\s*'bootstrap/app\\.php'\\s*,\\s*'(?:new|modified|delete)'~",$t)===1||(basename($f)==='Payload.php'&&preg_match("~'bootstrap/app\\.php'\\s*=>\\s*(?:array \\(|\\[)\\s*(?:0 =>|')~",$t)===1&&$d!=='b1173'))throw new RuntimeException('GENERATE_A_LAYER_STEPS_BOOTSTRAP_APP_'.$d);}
$digests['bootstrap/app.php']=[$pre,$post];
// Steps: new files first (group A, inert: nothing loads them), the one edit that registers the routes last (group E, the guard group).
$order=static fn(string $p):int=>str_starts_with($p,'app/')?0:(str_starts_with($p,'config/')?1:2);
usort($added,static fn($x,$y)=>[$order($x),$x]<=>[$order($y),$y]);
$steps=[];foreach($added as $p)$steps[]=[$p,'new','A','M'];$steps[]=['bootstrap/app.php','modified','E','M'];
$n=count($steps);if($n!==27||count($added)!==26)throw new RuntimeException('GENERATE_EXPECTED_26_NEW_AND_1_MODIFIED_FOUND_'.count($added).'_'.($n-count($added)));
// config/mcp.php is the whole config allowlist of B1174 (new, pinned post digest).
if(B1174InstallCoordinator::SHIP_CONFIG!==['config/mcp.php'=>[null,$digests['config/mcp.php'][1]]])throw new RuntimeException('GENERATE_CONFIG_BYTES_ARE_NOT_THE_PINNED_ONES');
// Routes: the target holds exactly the two named MCP routes in routes/mcp.php and none of the shipped route files changed after B1173.
$rm=$blob($src,'routes/mcp.php');
if(preg_match_all("~->name\\('([^']+)'\\)~",$rm,$names)!==2||$names[1]!==['mcp.handle','mcp.stream']||!str_contains($rm,"Route::post('/mcp'")||!str_contains($rm,"Route::get('/mcp'"))throw new RuntimeException('GENERATE_MCP_ROUTES');
// Source markers: one added line per PHP step that the pre state does not hold.
$markers=[];$mi=0;
foreach($steps as [$p,$k]){if(!str_ends_with($p,'.php'))continue;$after=$blob($src,$p);$before=$k==='modified'?$blob(MCP_PARENT,$p):'';$needle=null;
    if($k==='new'&&preg_match('~^((?:final |abstract )?(?:class|trait|interface|enum) \w+)~m',$after,$m))$needle=$m[1];
    elseif($k==='new'){foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*')||str_starts_with($t,'#')||str_starts_with($t,'/*'))continue;$needle=$t;break;}}
    else foreach(explode("\n",$after) as $line){$t=trim($line);if(strlen($t)<14||strlen($t)>120||str_contains($before,$t)||substr_count($after,$t)!==1||str_starts_with($t,'//')||str_starts_with($t,'*'))continue;$needle=$t;break;}
    if($needle===null)throw new RuntimeException('GENERATE_NO_SOURCE_MARKER_'.$p);
    $markers['m'.sprintf('%02d',++$mi)]=[$p,$needle];}
if(count($markers)>40)throw new RuntimeException('GENERATE_SOURCE_MARKER_COUNT');
// Prior markers: those of the B1173 payload that are still true in the target bytes (the host holds the B1173 bytes).
$prior=[];$seen=[];
foreach([B1173Payload::PRIOR_MARKERS,B1173Payload::SOURCE_MARKERS] as $list)foreach($list as [$p,$needle]){$b=$tryBlob($src,$p);if(count($prior)<40&&$b!==null&&str_contains($b,$needle)&&!isset($seen[$p."\0".$needle])){$seen[$p."\0".$needle]=true;$prior['m'.sprintf('%02d',count($prior)+1)]=[$p,$needle];}}
if($prior===[])throw new RuntimeException('GENERATE_PRIOR_MARKER_COUNT');
// The web-SAPI class proof (pinned LoadProbe: at most 8 classes): final classes of the payload that load without side effects.
$proof=['App\\Http\\Controllers\\McpController','App\\Http\\Middleware\\AuthenticateMcpToken','App\\Mcp\\FieldSpec','App\\Mcp\\McpServer','App\\Mcp\\McpTokenService','App\\Mcp\\Redactor','App\\Mcp\\ToolRegistry','App\\Mcp\\WriteGuard'];
foreach($proof as $c)if(!isset($digests['app/'.str_replace('\\','/',substr($c,4)).'.php']))throw new RuntimeException('GENERATE_PROOF_CLASS_NOT_IN_THE_PAYLOAD_'.$c);
$treeBefore=B1174InstallCoordinator::B1173_TREE_FILES;$treeAfter=$treeBefore+count($added);$routes=B1174InstallCoordinator::B1173_ROUTES;$routesAfter=$routes+2;
// The chain report: optional. Without it the chain pins stay all zeros and the coordinator HOLDs with B1173_REPORT_PINS_NOT_FILLED_IN; with it the file must be the pinned 1144.
$reportSha=null;$stateId=null;
if($reportFile===null){$d=$repo.'/docs/operations';foreach(glob($d.'/1144-B1173-INSTALLER-*.md')?:[] as $f)$reportFile=$f;}
if($reportFile!==null){
    if(preg_match(B1174InstallCoordinator::B1173_REPORT_PATTERN,basename($reportFile))!==1)throw new RuntimeException('GENERATE_CHAIN_REPORT_IS_NOT_1144_B1173_'.basename($reportFile));
    $rb=(string)file_get_contents($reportFile);if(str_contains($rb,"\r"))throw new RuntimeException('GENERATE_REPORT_HAS_CR');$reportSha=hash('sha256',$rb);
    if(!preg_match('~\.ald1n-b1173-state/([a-f0-9]{32})/~',$rb,$sm))throw new RuntimeException('GENERATE_REPORT_NO_STATE_ID');$stateId=$sm[1];
    foreach(['~^EXIT=0$~m','~"verifiedFiles":'.$treeBefore.'[,}]~','~"routeCount":'.$routes.'[,}]~','~^B1173_FINAL='.preg_quote(B1174InstallCoordinator::B1173_PASS,'~').'$~m','~^B1173_PHASE="INSTALLED_PASS"$~m'] as $rx)if(preg_match($rx,$rb)!==1)throw new RuntimeException('GENERATE_REPORT_NOT_A_B1173_TERMINAL_PASS_'.$rx);
    if(!hash_equals(B1174InstallCoordinator::B1173_REPORT_SHA256,$reportSha)||$stateId!==B1174InstallCoordinator::B1173_STATE_ID)throw new RuntimeException('GENERATE_REPORT_IS_NOT_THE_PINNED_1144');}
$v=static fn(mixed $x):string=>str_replace(" => \n"," =>\n",var_export($x,true));
$b1173Layer=[];foreach(B1173Payload::STEPS as [$p])$b1173Layer[$p]=[B1173Payload::DIGESTS[$p][0],B1173Payload::DIGESTS[$p][1]];
$out="<?php\ndeclare(strict_types=1);\n// GENERATED by tools/storefront/b1174/generate.php for target ".$src.". Do not edit: run the generator again.\n// @author Ald1n <https://ald1n.com>\nfinal class B1174Payload\n{\n";
$out.="    // ===== B1174_PAYLOAD (begin) =====\n";
$out.="    public const BASE_COMMIT=".$v(MCP_PARENT).";\n    public const MCP_COMMIT=".$v(MCP_MERGE).";\n    public const SOURCE_COMMIT=".$v($src).";\n";
$out.="    public const STEPS=[\n";foreach($steps as $st)$out.="        [".$v($st[0]).",".$v($st[1]).",".$v($st[2]).",".$v($st[3])."],\n";$out.="    ];\n";
$out.="    public const DIGESTS=[\n";foreach($digests as $p=>[$a,$b])$out.="        ".$v($p)."=>[".$v($a).",".$v($b)."],\n";$out.="    ];\n";
$out.="    public const ORPHANS=[\n    ];\n";
$out.="    // ===== B1174_PAYLOAD (end) =====\n";
$out.="    public const GUARDS=".$v(['E'=>'classes']).";\n    public const NEW_MIGRATIONS=array (\n);\n    public const NEW_TABLES=array (\n);\n    public const NEW_COLUMNS=array (\n);\n";
$out.="    public const RAN=80;\n    public const RAN_AFTER=80;\n    public const ORPHANS_ALL=".$v(B1173Payload::ORPHANS_ALL).";\n    public const PRIOR_MARKERS=".$v($prior).";\n";
$out.="    public const ROUTES=".$routes.";\n    public const ROUTES_AFTER=".$routesAfter.";\n    public const ROUTES_AFTER_IS_ESTIMATE=false;\n    public const NEW_WEB_ROUTES=".$v(['mcp.handle'=>'POST','mcp.stream'=>'GET']).";\n    public const NEW_API_ROUTES=0;\n";
$out.="    public const NEW_BIN=array (\n);\n    public const VIEW_CHECKS=array (\n);\n    public const SOURCE_MARKERS=".$v($markers).";\n    public const PROOF_CLASSES=".$v($proof).";\n    public const PROVIDER_BINDINGS=".$v(B1173Payload::PROVIDER_BINDINGS).";\n    public const ADMIN_CSS_PATHS=array (\n);\n    public const TIGHT_ORDER=array (\n);\n";
$out.="    public const EXCLUDED_FILES=array (\n);\n    public const STOREFRONT_DIGESTS=[\n    ];\n";
$out.="    public const B1172_LAYER=".$v(B1173Payload::B1172_LAYER).";\n    public const B1173_LAYER=".$v($b1173Layer).";\n    public const PRE_PROVENANCE=".$v(['bootstrap/app.php'=>'b1155']).";\n";
$out.="    public const FILES=".$n.";\n    public const NEW_FILES=".count($added).";\n    public const MODIFIED_FILES=1;\n    public const DELETED_FILES=0;\n    public const TREE_FILES_AFTER=".$treeAfter.";\n    public const TREE_FILES_BEFORE=".$treeBefore.";\n    public const HOST_STATE=array (\n);\n";
$out.="    public const CHAIN_REPORT_SHA256=".$v($reportSha??str_repeat('0',64)).";\n    public const CHAIN_STATE_ID=".$v($stateId??str_repeat('0',32)).";\n    public const CHAIN_PINS_FILLED=".($reportSha===null?'false':'true').";\n}\n";
$dir=__DIR__;
if($check){if(!is_file($dir.'/Payload.php')||file_get_contents($dir.'/Payload.php')!==$out)throw new RuntimeException('GENERATE_CHECK_PAYLOAD_PHP_IS_NOT_THE_GENERATED_ONE');echo "OK payload matches ".$src."\n";exit(0);}
file_put_contents($dir.'/Payload.php',$out);
$nextReport=1145;
foreach(glob(dirname(__DIR__,3).'/docs/operations/*.md')?:[] as $l)if(preg_match('/^(\d+)-/',basename($l),$nm)===1)$nextReport=max($nextReport,(int)$nm[1]+1);
$tpl=$dir.'/README-SR.tpl.md';
if(is_file($tpl)){
    $list=implode("\n",array_map(static fn($s)=>'- `'.$s[0].'` ('.($s[1]==='new'?'novi':'izmijenjen').', grupa '.$s[2].')',$steps));
    $map=['{{SRC8}}'=>substr($src,0,8),'{{SRC}}'=>$src,'{{FILES}}'=>(string)$n,'{{NEW}}'=>(string)count($added),'{{MOD}}'=>(string)($n-count($added)),'{{FILE_LIST}}'=>$list,'{{TREE_BEFORE}}'=>(string)$treeBefore,'{{TREE}}'=>(string)$treeAfter,'{{ROUTES}}'=>(string)$routes,'{{ROUTES_AFTER}}'=>(string)$routesAfter,'{{CHAIN_REPORT}}'=>'1144','{{NEXT_REPORT}}'=>(string)$nextReport];
    file_put_contents($dir.'/README-SR.md',strtr((string)file_get_contents($tpl),$map));}
echo json_encode(['target'=>$src,'files'=>$n,'new'=>count($added),'treeBefore'=>$treeBefore,'treeAfter'=>$treeAfter,'routes'=>$routes,'routesAfter'=>$routesAfter,'priorMarkers'=>count($prior),'markers'=>count($markers),'pinsFilled'=>$reportSha!==null,'nextReport'=>$nextReport],JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES).PHP_EOL;
