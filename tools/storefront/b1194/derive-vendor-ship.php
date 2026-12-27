<?php
declare(strict_types=1);
/**
 * B1194 CI helper: derives vendor-ship.tsv (path, pre, post) from the composer runtime of the new composer.lock (PR 520), in CI only, never on the host.
 *   php derive-vendor-ship.php <new runtime dir> <runtime-manifest.json> <out tsv> <old runtime dir>
 * pre is the digest the live chain holds (B1178, B1168, B1166 vendor steps, the B1161 and B1160 host states, the runtime manifest), ABSENT for a new file.
 * Stops (exit 2) on: a changed path outside the 14 packages and the composer metadata, an upstream deletion, a row whose pre is not the byte of the old runtime,
 * a changed loader file or autoload_files.php, or an autoload path that does not exist.
 * @author Ald1n <https://ald1n.com>
 */
const PACKAGES=['guzzlehttp/guzzle','guzzlehttp/promises','guzzlehttp/psr7','laravel/serializable-closure','league/commonmark','nesbot/carbon','spomky-labs/pki-framework','symfony/error-handler','symfony/http-foundation','symfony/http-kernel','symfony/mailer','symfony/mime','symfony/routing','symfony/serializer'];
const META=['vendor/composer/autoload_classmap.php','vendor/composer/autoload_psr4.php','vendor/composer/autoload_static.php','vendor/composer/installed.php','vendor/composer/installed.json'];
const UNTOUCHED=['vendor/autoload.php','vendor/composer/autoload_real.php','vendor/composer/autoload_files.php','vendor/composer/ClassLoader.php','vendor/composer/InstalledVersions.php','vendor/composer/platform_check.php'];
[,$root,$manifestPath,$out,$old]=$argv+[null,null,null,null,null];
if(!is_dir((string)$root.'/vendor')||!is_file((string)$manifestPath)||$out===null||!is_dir((string)$old.'/vendor'))throw new RuntimeException('DERIVE_USAGE');
$t=dirname(__DIR__);
foreach(['b1160','b1161','b1166','b1168','b1178'] as $d)require $t.'/'.$d.'/Payload.php';
$manifest=json_decode((string)file_get_contents($manifestPath),true,512,JSON_THROW_ON_ERROR);$byPath=array_column($manifest['files'],'sha256','path');
$layers=[B1178Payload::DIGESTS,B1168Payload::DIGESTS,B1166Payload::DIGESTS,B1161Payload::HOST_STATE,B1160Payload::HOST_STATE];
$live=static function(string $p)use($layers,$byPath):?string{foreach($layers as $d)if(array_key_exists($p,$d))return $d[$p][1];return $byPath[$p]??null;};
$shipped=static function(string $p):bool{if(in_array($p,META,true))return true;foreach(PACKAGES as $k)if(str_starts_with($p,'vendor/'.$k.'/'))return true;return false;};
$sha=static fn(string $f):?string=>is_file($f)?hash_file('sha256',$f):null;
$rows=[];$bad=[];$seen=[];
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/vendor',FilesystemIterator::SKIP_DOTS)) as $fi){
    if($fi->isLink())throw new RuntimeException('DERIVE_RUNTIME_HAS_A_LINK');
    if(!$fi->isFile())continue;
    $p=str_replace('\\','/',substr($fi->getPathname(),strlen($root)+1));$seen[$p]=true;$post=hash_file('sha256',$fi->getPathname());$pre=$live($p);
    if($pre===$post)continue;
    if(!$shipped($p)){if($sha($old.'/'.$p)!==$post)$bad[]='NOT_ALLOWED '.$p;continue;}
    if($sha($old.'/'.$p)!==$pre)$bad[]='PRE_IS_NOT_THE_OLD_RUNTIME_BYTE '.$p;
    $rows[$p]=[$pre,$post];}
ksort($rows,SORT_STRING);
$all=$byPath;foreach($layers as $d)$all+=$d;
foreach(array_keys($all) as $p)if($shipped($p)&&str_starts_with($p,'vendor/')&&!isset($seen[$p])&&$live($p)!==null)$bad[]='UPSTREAM_DELETION '.$p;
foreach(UNTOUCHED as $p){$a=$sha($old.'/'.$p);if($a===null||$a!==$sha($root.'/'.$p))$bad[]='LOADER_FILE_CHANGED_OR_MISSING '.$p;}
foreach(['autoload_classmap.php','autoload_files.php'] as $name){
    $map=(static fn(string $f)=>include $f)($root.'/vendor/composer/'.$name);
    foreach($map as $k=>$path)if(!is_file($path))$bad[]='AUTOLOAD_PATH_MISSING '.$name.' '.$k;}
if($rows===[]||!isset($rows['vendor/composer/installed.json']))$bad[]='NO_ROWS_OR_NO_INSTALLED_JSON';
$text="path\tpre\tpost\n";foreach($rows as $p=>[$a,$b])$text.=$p."\t".($a??'ABSENT')."\t".$b."\n";
file_put_contents($out,$text);
$pk=[];foreach($rows as $p=>$unused){$k=preg_match('~^vendor/([^/]+/[^/]+)/~',$p,$m)===1?$m[1]:$p;$pk[$k]=($pk[$k]??0)+1;}ksort($pk);
echo 'rows='.count($rows).' new='.count(array_filter($rows,static fn($r)=>$r[0]===null)).' sha256='.hash('sha256',$text).PHP_EOL;
foreach($pk as $k=>$n)echo '  '.$k.' '.$n.PHP_EOL;
if($bad!==[]){foreach(array_slice($bad,0,200) as $b)fwrite(STDERR,$b.PHP_EOL);fwrite(STDERR,'DERIVE_STOP_'.count($bad).'_PROBLEMS'.PHP_EOL);exit(2);}
echo 'DERIVE_OK'.PHP_EOL;
