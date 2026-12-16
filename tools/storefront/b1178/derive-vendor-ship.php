<?php
declare(strict_types=1);
/**
 * B1178 CI helper: derives vendor-ship.tsv from the NEW composer runtime (composer install --no-dev --optimize-autoloader of the new composer.lock, run in CI over the B1168 runtime, never on the host).
 *   php derive-vendor-ship.php <new runtime dir> <runtime-manifest.json> <out tsv> [<old runtime dir>]
 * A row (path, pre, post) exists for every vendor file whose digest in the new runtime differs from the digest the LIVE chain holds (B1168 and B1166 vendor steps, the B1161 and B1160 host states, the runtime manifest of ef3f927b);
 * pre is ABSENT when the live chain has no such file. The run stops (exit 2) when
 *  - a differing path is not on the allowlist (the twelve packages and the composer metadata of B1178InstallCoordinator::shippedVendor): the loader files autoload_real.php, autoload.php, ClassLoader.php, InstalledVersions.php and platform_check.php must stay byte-identical;
 *  - a live vendor file of an allowlisted package is missing from the new runtime (an upstream deletion: B1178 deletes nothing);
 *  - a path named by the new autoload_classmap.php or autoload_files.php does not exist in the new runtime.
 * The tsv is written even when the run stops, so CI can upload it as an artifact. It prints counts per package.
 * @author Ald1n <https://ald1n.com>
 */
[$self,$root,$manifestPath,$out,$old]=$argv+[null,null,null,null,null];$sameAsOld=[];
if(!is_dir((string)$root.'/vendor')||!is_file((string)$manifestPath)||$out===null)throw new RuntimeException('DERIVE_USAGE_php_derive-vendor-ship.php_<new runtime dir>_<runtime-manifest.json>_<out tsv>');
$t=dirname(__DIR__);
foreach(['b1160','b1161','b1166','b1168'] as $d)require $t.'/'.$d.'/Payload.php';
require __DIR__.'/B1178InstallCoordinator.php';
$manifest=json_decode((string)file_get_contents($manifestPath),true,512,JSON_THROW_ON_ERROR);$byPath=[];foreach($manifest['files'] as $f)$byPath[$f['path']]=$f['sha256'];
// The live digest of a vendor path: the newest layer that wrote it (B1168, B1166), else the host states (B1161, B1160), else the runtime manifest.
$live=static function(string $p)use($byPath):?string{
    foreach([B1168Payload::DIGESTS,B1166Payload::DIGESTS] as $d)if(array_key_exists($p,$d))return $d[$p][1];
    foreach([B1161Payload::HOST_STATE,B1160Payload::HOST_STATE] as $d)if(array_key_exists($p,$d))return $d[$p][1];
    return $byPath[$p]??null;};
$rows=[];$bad=[];$seen=[];
$it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/vendor',FilesystemIterator::SKIP_DOTS));
foreach($it as $fi){
    if($fi->isLink())throw new RuntimeException('DERIVE_RUNTIME_HAS_A_LINK');
    if(!$fi->isFile())continue;
    $p=str_replace('\\','/',substr($fi->getPathname(),strlen($root)+1));$seen[$p]=true;$post=hash_file('sha256',$fi->getPathname());$pre=$live($p);
    if($pre===$post)continue;
    // A file outside the allowlist that is byte-identical to the B1168 runtime (built by the host composer 2.10.2) is not a change; only a difference to that runtime stops the run.
    if(!B1178InstallCoordinator::shippedVendor($p)&&$old!==null&&is_file($old.'/'.$p)&&hash_file('sha256',$old.'/'.$p)===$post){$sameAsOld[]=$p;continue;}
    if(!B1178InstallCoordinator::shippedVendor($p)){$bad[]='NOT_ALLOWED '.$p.' live='.($pre??'ABSENT');continue;}
    $rows[$p]=[$pre,$post];}
ksort($rows,SORT_STRING);
// Upstream deletions: a live vendor file of an allowlisted package that the new runtime no longer has (files of other packages are only counted).
$gone=[];$goneOther=0;$allLive=array_keys($byPath);foreach([B1168Payload::DIGESTS,B1166Payload::DIGESTS,B1161Payload::HOST_STATE,B1160Payload::HOST_STATE] as $d)foreach($d as $p=>$unused)$allLive[]=$p;
foreach(array_unique($allLive) as $p){if(!str_starts_with($p,'vendor/')||isset($seen[$p])||$live($p)===null)continue;if(B1178InstallCoordinator::shippedVendor($p))$gone[]=$p;else $goneOther++;}
foreach($gone as $p)$bad[]='UPSTREAM_DELETION '.$p;
// The autoload files must name only existing files.
$base=$root;$vendorDir=$root.'/vendor';
foreach(['autoload_classmap.php','autoload_files.php'] as $name){$f=$root.'/vendor/composer/'.$name;if(!is_file($f)){$bad[]='MISSING '.$name;continue;}
    $map=(static function(string $file){return include $file;})($f);if(!is_array($map)){$bad[]='NOT_AN_ARRAY '.$name;continue;}
    foreach($map as $k=>$path)if(!is_string($path)||!is_file($path))$bad[]='AUTOLOAD_PATH_MISSING '.$name.' '.$k.' '.(is_string($path)?str_replace($root.'/','',str_replace('\\','/',$path)):'?');}
$text="path\tpre\tpost\n";foreach($rows as $p=>[$a,$b])$text.=$p."\t".($a??'ABSENT')."\t".$b."\n";
file_put_contents($out,$text);
$pk=[];foreach($rows as $p=>$unused){$k=preg_match('~^vendor/([^/]+/[^/]+)/~',$p,$m)===1?$m[1]:$p;$pk[$k]=($pk[$k]??0)+1;}ksort($pk);
echo 'rows='.count($rows).' new='.count(array_filter($rows,static fn($r)=>$r[0]===null)).' sha256='.hash('sha256',$text).' upstreamDeletionsInShippedPackages='.count($gone).' liveFilesOfOtherPackagesAbsentFromTheRuntime='.$goneOther.' unshippedFilesEqualToTheOldRuntimeButNotTheChainPin='.count($sameAsOld).PHP_EOL;
foreach($sameAsOld as $p)echo '  INFO_NOT_SHIPPED_EQUAL_TO_THE_OLD_RUNTIME '.$p.PHP_EOL;
foreach($pk as $k=>$n)echo '  '.$k.' '.$n.PHP_EOL;
if($bad!==[]){foreach(array_slice($bad,0,200) as $b)fwrite(STDERR,$b.PHP_EOL);fwrite(STDERR,'DERIVE_STOP_'.count($bad).'_PROBLEMS'.PHP_EOL);exit(2);}
echo 'DERIVE_OK'.PHP_EOL;
