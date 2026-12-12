<?php
declare(strict_types=1);
/**
 * B1171 package byte test: php tools/storefront/b1171/package-test.php <repo root> <b1171-operator.zip> <empty scratch directory>
 * Proves that every payload member of the built ZIP is byte for byte the git blob of the source commit (fonts and PNG logos included), that the extraction (what `unzip -o` does on the host)
 * writes the same bytes back, and that one flipped byte in a binary member is caught by the pinned digest. Prints B1171_PACKAGE_BYTES=PASS and exits 0; any difference exits 1.
 * @author Ald1n <https://ald1n.com>
 */
require __DIR__.'/Payload.php';
[$self,$repo,$zipPath,$scratch]=$argv+array_fill(0,4,null);
$fail=static function(string $m):never{fwrite(STDERR,'B1171_PACKAGE_BYTES_FAIL='.$m.PHP_EOL);exit(1);};
if(!is_string($repo)||!is_file($zipPath??'')||!is_string($scratch)||!is_dir($scratch)||count(array_diff(scandir($scratch)?:[],['.','..']))!==0)$fail('ARGUMENTS_OR_SCRATCH_NOT_EMPTY');
$blob=static function(string $path)use($repo,$fail):string{$p=proc_open(['git','-C',$repo,'-c','core.autocrlf=false','show',B1171Payload::SOURCE_COMMIT.':apps/cms/current/'.$path],[1=>['pipe','w'],2=>['pipe','w']],$pipes);$o=stream_get_contents($pipes[1]);stream_get_contents($pipes[2]);if(proc_close($p)!==0)$fail('GIT_SHOW_'.$path);return $o;};
$zip=new ZipArchive();if($zip->open($zipPath)!==true)$fail('ZIP_OPEN');
$pkg=json_decode((string)$zip->getFromName('incoming/b1171-package.json'),true,64,JSON_THROW_ON_ERROR);
if(count($pkg['overlay'])!==count(B1171Payload::STEPS)||count(B1171Payload::STEPS)!==18)$fail('OVERLAY_COUNT');
$magic=['ttf'=>"\x00\x01\x00\x00",'png'=>"\x89PNG\r\n\x1a\n"];$binary=[];$n=0;
foreach($pkg['overlay'] as $i=>$e){
    [$path,$kind]=B1171Payload::STEPS[$i];if($e['path']!==$path||$e['kind']!==$kind)$fail('ORDER_'.$path);
    $member=$zip->getFromName('incoming/'.$e['payload']);if(!is_string($member))$fail('MEMBER_MISSING_'.$e['payload']);
    $git=$blob($path);
    if(!hash_equals(hash('sha256',$git),hash('sha256',$member))||$member!==$git)$fail('MEMBER_DIFFERS_FROM_THE_GIT_BLOB_'.$path);
    if($e['payloadSHA256']!==B1171Payload::DIGESTS[$path][1]||hash('sha256',$member)!==B1171Payload::DIGESTS[$path][1])$fail('MEMBER_DIGEST_IS_NOT_THE_PINNED_ONE_'.$path);
    $ext=strtolower(pathinfo($path,PATHINFO_EXTENSION));
    if(isset($magic[$ext])){if(!str_starts_with($member,$magic[$ext]))$fail('BINARY_MAGIC_'.$path);$binary[$e['payload']]=$path;}
    $n++;
}
// The binary members really are binary: the two fonts and the two logos (a text-mode copy or an LF/CRLF conversion would have changed their digests above).
if(count($binary)!==4||array_map('basename',array_values($binary))!==['Inter-Bold.ttf','Inter-Regular.ttf','ap-logo-emblem.png','ap-logo-source.png'])$fail('BINARY_MEMBERS_'.json_encode(array_values($binary)));
// Extraction: ZipArchive::extractTo writes the stored bytes as they are, like `unzip -o` on the host.
if(!$zip->extractTo($scratch))$fail('EXTRACT');$zip->close();
foreach($pkg['overlay'] as $e){$f=$scratch.'/incoming/'.$e['payload'];if(!is_file($f)||hash_file('sha256',$f)!==$e['payloadSHA256'])$fail('EXTRACTED_BYTES_DIFFER_'.$e['payload']);}
// Negative control: one flipped byte in an extracted font (and in a logo) no longer matches its pin.
foreach($binary as $member=>$path){$f=$scratch.'/incoming/'.$member;$orig=(string)file_get_contents($f);$b=$orig;$k=intdiv(strlen($b),2);$b[$k]=chr(ord($b[$k])^1);file_put_contents($f,$b);if(hash_file('sha256',$f)===B1171Payload::DIGESTS[$path][1])$fail('FLIPPED_BYTE_NOT_DETECTED_'.$path);file_put_contents($f,$orig);if(hash_file('sha256',$f)!==B1171Payload::DIGESTS[$path][1])$fail('RESTORE_'.$path);}
echo 'B1171_PACKAGE_MEMBERS=',$n,PHP_EOL,'B1171_PACKAGE_BINARY_MEMBERS=',count($binary),PHP_EOL,'B1171_PACKAGE_BYTES=PASS',PHP_EOL;
