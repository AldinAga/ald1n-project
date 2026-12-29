<?php
declare(strict_types=1);
/**
 * B1197 package byte test: php tools/storefront/b1197/package-test.php <repo root> <b1197-operator.zip> <empty scratch directory>
 * Proves that every payload member of the built ZIP is byte for byte the git blob of the source commit, that the extraction (what `unzip -o` does on the host)
 * writes the same bytes back, and that one flipped byte in a member is caught by the pinned digest. Prints B1197_PACKAGE_BYTES=PASS and exits 0; any difference exits 1.
 * @author Ald1n <https://ald1n.com>
 */
require __DIR__.'/Payload.php';
[$self,$repo,$zipPath,$scratch,$vendorNew]=$argv+array_fill(0,5,null);
$fail=static function(string $m):never{fwrite(STDERR,'B1197_PACKAGE_BYTES_FAIL='.$m.PHP_EOL);exit(1);};
if(!is_string($repo)||!is_file($zipPath??'')||!is_string($scratch)||!is_dir($scratch)||!is_dir((string)$vendorNew.'/vendor')||count(array_diff(scandir($scratch)?:[],['.','..']))!==0)$fail('ARGUMENTS_OR_SCRATCH_NOT_EMPTY');
$blob=static function(string $path)use($repo,$fail):string{$p=proc_open(['git','-C',$repo,'-c','core.autocrlf=false','show',B1197Payload::SOURCE_COMMIT.':apps/cms/current/'.$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);if(proc_close($p)!==0)$fail('GIT_SHOW_'.$path);return $o;};
$zip=new ZipArchive();if($zip->open($zipPath)!==true)$fail('ZIP_OPEN');
$pkg=json_decode((string)$zip->getFromName('incoming/b1197-package.json'),true,64,JSON_THROW_ON_ERROR);
if(count($pkg['overlay'])!==count(B1197Payload::STEPS)||count(B1197Payload::STEPS)!==126)$fail('OVERLAY_COUNT');
$n=0;
foreach($pkg['overlay'] as $i=>$e){
    [$path,$kind]=B1197Payload::STEPS[$i];if($e['path']!==$path||$e['kind']!==$kind)$fail('ORDER_'.$path);
    // A delete has no payload member.
    if($kind==='delete'){if($e['payload']!==null||$e['payloadSHA256']!==null)$fail('DELETE_WITH_A_PAYLOAD_'.$path);continue;}
    $member=$zip->getFromName('incoming/'.$e['payload']);if(!is_string($member))$fail('MEMBER_MISSING_'.$e['payload']);
    // A vendor member is the file of the CI composer runtime of the new lock; every other member is the git blob.
    $git=B1197Payload::STEPS[$i][3]==='V'?(string)file_get_contents($vendorNew.'/'.$path):$blob($path);
    if(!hash_equals(hash('sha256',$git),hash('sha256',$member))||$member!==$git)$fail('MEMBER_DIFFERS_FROM_THE_GIT_BLOB_'.$path);
    if($e['payloadSHA256']!==B1197Payload::DIGESTS[$path][1]||hash('sha256',$member)!==B1197Payload::DIGESTS[$path][1])$fail('MEMBER_DIGEST_IS_NOT_THE_PINNED_ONE_'.$path);
    $n++;
}
// Extraction: ZipArchive::extractTo writes the stored bytes as they are, like `unzip -o` on the host.
if(!$zip->extractTo($scratch))$fail('EXTRACT');$zip->close();
foreach($pkg['overlay'] as $e){if($e['kind']==='delete')continue;$f=$scratch.'/incoming/'.$e['payload'];if(!is_file($f)||hash_file('sha256',$f)!==$e['payloadSHA256'])$fail('EXTRACTED_BYTES_DIFFER_'.$e['payload']);}
// Negative control: one flipped byte in an extracted member no longer matches its pin.
foreach($pkg['overlay'] as $e){if($e['kind']==='delete')continue;$f=$scratch.'/incoming/'.$e['payload'];$path=$e['path'];$orig=(string)file_get_contents($f);$b=$orig;$k=intdiv(strlen($b),2);$b[$k]=chr(ord($b[$k])^1);file_put_contents($f,$b);if(hash_file('sha256',$f)===B1197Payload::DIGESTS[$path][1])$fail('FLIPPED_BYTE_NOT_DETECTED_'.$path);file_put_contents($f,$orig);if(hash_file('sha256',$f)!==B1197Payload::DIGESTS[$path][1])$fail('RESTORE_'.$path);}
echo 'B1197_PACKAGE_MEMBERS=',$n,PHP_EOL,'B1197_PACKAGE_BYTES=PASS',PHP_EOL;
