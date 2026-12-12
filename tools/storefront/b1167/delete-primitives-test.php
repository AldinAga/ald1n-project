<?php
declare(strict_types=1);
/**
 * B1167 delete primitives, no CMS, no database: php tools/storefront/b1167/delete-primitives-test.php (prints B1167_DELETE_PRIMITIVES=PASS, exit 0).
 * Runs the real B1167Files trash/untrash/removeEmptyDir/recreateDir on a temporary tree (design 11.7(5), file level): wrong pre digest, symlink on the path or its parent, file already absent,
 * a name already taken in the trash, an unexpected file in a folder to remove, an interruption between the rename and the state write (the copy is found by its derived name and put back),
 * a repeated rollback, and the exact bytes, mode and mtime after the rollback. The coordinator-level cases (preflight, plan, state, resume) need the CI fixture (coordinator-fixture.php).
 * POSIX only parts (modes, group, symlinks) are skipped on Windows and say so.
 * @author Ald1n <https://ald1n.com>
 */
$s=dirname(__DIR__);
require $s.'/b1134/ReleasePrimitives.php';require $s.'/b1134/InstallFileOps.php';foreach(['LeanGates','FreshnessProbe','LeanWeb'] as $c)require $s.'/b1144/'.$c.'.php';require $s.'/b1145/EnvFlags.php';require $s.'/b1145/MigrateUnclampCoordinator.php';require $s.'/b1146/OverlayProbe.php';
foreach(['CatalogWeb','CatalogOverlayCoordinator'] as $c)require $s.'/b1147/'.$c.'.php';foreach(['GlassWeb','GlassOverlayCoordinator'] as $c)require $s.'/b1148/'.$c.'.php';require $s.'/b1149/StorefrontInstallCoordinator.php';foreach(['MediaWeb','MediaInstallCoordinator'] as $c)require $s.'/b1150/'.$c.'.php';
require $s.'/b1151/LegalAccountInstallCoordinator.php';require $s.'/b1152/OriginPinInstallCoordinator.php';require $s.'/b1153/LoadProbe.php';require $s.'/b1153/LogoCatalogInstallCoordinator.php';require $s.'/b1154/AdminShellInstallCoordinator.php';require $s.'/b1155/DashboardReportsInstallCoordinator.php';require $s.'/b1156/CommissionsInstallCoordinator.php';
foreach(['b1157'=>'B1157','b1158'=>'B1158','b1160'=>'B1160','b1161'=>'B1161','b1163'=>'B1163','b1164'=>'B1164','b1165'=>'B1165','b1166'=>'B1166','b1168'=>'B1168','b1169'=>'B1169'] as $d=>$c){require $s.'/'.$d.'/Payload.php';require $s.'/'.$d.'/'.$c.'InstallCoordinator.php';}
require __DIR__.'/Payload.php';require __DIR__.'/OverlayProbe.php';require __DIR__.'/B1167InstallCoordinator.php';
$n=0;$fail=static function(string $m):never{fwrite(STDERR,'B1167_DELETE_PRIMITIVES_FAIL='.$m.PHP_EOL);exit(1);};
$ok=static function(bool $c,string $m)use(&$n,$fail):void{$n++;if(!$c)$fail($m);};
$err=static function(callable $f):string{try{$f();return 'NONE';}catch(Throwable $e){return $e->getMessage();}};
$posix=PHP_OS_FAMILY!=='Windows';

$root=sys_get_temp_dir().'/b1167-delete-'.bin2hex(random_bytes(6));mkdir($root.'/tree/js/vendor/lg',0700,true);mkdir($root.'/trash',0700);
$bytes=random_bytes(300);$sha=hash('sha256',$bytes);$f=$root.'/tree/js/vendor/lg/a.js';file_put_contents($f,$bytes);touch($f,1700000000);if($posix)chmod($f,0640);$modeBefore=fileperms($f)&07777;
$trash=B1167Files::trashPath($root.'/trash',3);
$ok(basename($trash)==='03.del'&&$trash===B1167Files::trashPath($root.'/trash',3),'TRASH_NAME_IS_DERIVED_FROM_THE_STEP_NUMBER');

// 1. Negative first: a wrong pre digest moves nothing; the file stays exactly as it was.
$ok($err(static fn()=>B1167Files::trashMove($f,$trash,str_repeat('e',64)))==='OVERLAY_DELETE_PRE_DIGEST_DIFFERS'&&hash_file('sha256',$f)===$sha&&!file_exists($trash),'WRONG_PRE_DIGEST_MOVES_NOTHING');
// 2. A file that is already absent (a second run after the move): the scope error, no trash entry made out of nothing.
// 3. A name already taken in the trash is never overwritten.
file_put_contents($trash,'someone');$ok($err(static fn()=>B1167Files::trashMove($f,$trash,$sha))==='OVERLAY_DELETE_TRASH_NAME_TAKEN'&&hash_file('sha256',$f)===$sha&&file_get_contents($trash)==='someone','A_TAKEN_TRASH_NAME_IS_NEVER_OVERWRITTEN');unlink($trash);
// 4. A directory or a missing path is not a plain file.
$ok($err(static fn()=>B1167Files::trashMove($root.'/tree/js/vendor/lg',$trash,$sha))==='OVERLAY_DELETE_TARGET_SCOPE'&&$err(static fn()=>B1167Files::trashMove($root.'/tree/js/vendor/lg/none.js',$trash,$sha))==='OVERLAY_DELETE_TARGET_SCOPE','A_DIRECTORY_OR_A_MISSING_PATH_IS_REFUSED');
// 5. Symlinks: on the target and on the parent (POSIX; creating a link may be refused on Windows without the privilege).
$ln=$root.'/tree/js/vendor/lg/link.js';$parentLink=$root.'/tree/js/vendor/lglink';
if($posix&&@symlink($f,$ln)){$ok($err(static fn()=>B1167Files::trashMove($ln,B1167Files::trashPath($root.'/trash',9),$sha))==='OVERLAY_DELETE_TARGET_SCOPE'&&hash_file('sha256',$f)===$sha,'A_SYMLINK_ON_THE_TARGET_IS_REFUSED');unlink($ln);}else fwrite(STDERR,'NOTE symlink on target skipped'.PHP_EOL);
if($posix&&@symlink($root.'/tree/js/vendor/lg',$parentLink)){$ok($err(static fn()=>B1167Files::trashMove($parentLink.'/a.js',B1167Files::trashPath($root.'/trash',8),$sha))==='OVERLAY_DELETE_TARGET_SCOPE'&&hash_file('sha256',$f)===$sha,'A_SYMLINK_ON_THE_PARENT_IS_REFUSED');unlink($parentLink);}else fwrite(STDERR,'NOTE symlink on parent skipped'.PHP_EOL);

// 6. The positive control: exactly one rename into the trash, the target is gone, the trash holds the exact bytes.
$r=B1167Files::trashMove($f,$trash,$sha);$ok($r['op']==='RENAME_TO_TRASH'&&!file_exists($f)&&B1167Files::trashHolds($trash,$sha)&&!B1167Files::trashHolds($trash,str_repeat('e',64)),'TRASH_MOVE_POSITIVE_CONTROL');
// 7. A second run over the same step (the file is already absent): refused with the scope error and the trash copy is untouched (idempotent at the coordinator: it classifies the step as already deleted first).
$ok($err(static fn()=>B1167Files::trashMove($f,$trash,$sha))==='OVERLAY_DELETE_TARGET_SCOPE'&&B1167Files::trashHolds($trash,$sha),'FILE_ALREADY_ABSENT_IS_REFUSED_AND_THE_TRASH_COPY_IS_KEPT');
// 8. An interruption between the rename and the state write: no state knows the move, the copy is found by its derived name and the rollback puts it back (the same call as the resume).
$ok(B1167Files::trashHolds(B1167Files::trashPath($root.'/trash',3),$sha),'AFTER_AN_INTERRUPTION_THE_COPY_IS_FOUND_BY_ITS_DERIVED_NAME');
// 9. Rollback: the exact bytes, mode and mtime come back; the name must not exist (nothing is clobbered).
file_put_contents($f,'someone');$ok($err(static fn()=>B1167Files::untrash($f,$trash,$sha))==='OVERLAY_UNDELETE_TARGET_EXISTS'&&file_get_contents($f)==='someone'&&B1167Files::trashHolds($trash,$sha),'UNTRASH_NEVER_CLOBBERS');unlink($f);
$ok($err(static fn()=>B1167Files::untrash($f,$trash,str_repeat('e',64)))==='OVERLAY_UNDELETE_TRASH_MISSING_OR_CHANGED'&&!file_exists($f),'UNTRASH_REFUSES_A_CHANGED_TRASH_COPY');
$r=B1167Files::untrash($f,$trash,$sha);clearstatcache();$ok($r['op']==='LINK_FROM_TRASH'&&is_file($f)&&hash_file('sha256',$f)===$sha&&file_get_contents($f)===$bytes&&filemtime($f)===1700000000&&!file_exists($trash),'ROLLBACK_RESTORES_THE_EXACT_BYTES_AND_MTIME');
if($posix)$ok((fileperms($f)&07777)===$modeBefore,'ROLLBACK_RESTORES_THE_MODE');else fwrite(STDERR,'NOTE mode check skipped on Windows'.PHP_EOL);
// 10. A repeated rollback: the file is back and the trash is gone, so the second untrash refuses without touching the restored file.
$ok($err(static fn()=>B1167Files::untrash($f,$trash,$sha))==='OVERLAY_UNDELETE_TARGET_EXISTS'&&hash_file('sha256',$f)===$sha,'A_REPEATED_ROLLBACK_LEAVES_THE_RESTORED_FILE_ALONE');

// 11. Folders: an unexpected file in the folder refuses the removal; an empty one goes; recreation is idempotent and refuses a file on the path.
$dir=$root.'/tree/js/vendor/lg';$trash2=B1167Files::trashPath($root.'/trash',4);B1167Files::trashMove($f,$trash2,$sha);
file_put_contents($dir.'/unexpected.js','x');$ok($err(static fn()=>B1167Files::removeEmptyDir($dir))==='OVERLAY_FOLDER_NOT_EMPTY'&&is_dir($dir),'AN_UNEXPECTED_FILE_IN_THE_FOLDER_KEEPS_THE_FOLDER');unlink($dir.'/unexpected.js');
$st=B1167Files::removeEmptyDir($dir);$ok(!is_dir($dir)&&is_int($st['mode'])&&is_int($st['gid']),'EMPTY_FOLDER_IS_REMOVED_AND_MODE_AND_GROUP_ARE_RECORDED');
$ok($err(static fn()=>B1167Files::removeEmptyDir($dir))==='OVERLAY_FOLDER_SCOPE','AN_ABSENT_FOLDER_IS_REFUSED_FOR_REMOVAL');
if($posix){$ok(B1167Files::recreateDir($dir,$st['mode'],$st['gid'])===true&&is_dir($dir)&&B1167Files::recreateDir($dir,$st['mode'],$st['gid'])===false,'RECREATE_IS_IDEMPOTENT');rmdir($dir);file_put_contents($dir,'x');$ok($err(static fn()=>B1167Files::recreateDir($dir,$st['mode'],$st['gid']))==='OVERLAY_FOLDER_PATH_TAKEN','RECREATE_REFUSES_A_FILE_ON_THE_PATH');unlink($dir);}else fwrite(STDERR,'NOTE recreateDir skipped on Windows (POSIX modes)'.PHP_EOL);

// 12. The coordinator's pin set is what these primitives are applied to: five files, the vendor folder pair, nothing else.
$ok(count(B1167InstallCoordinator::DELETE_PINS)===5&&B1167InstallCoordinator::FOLDERS_REMOVED[1]==='public/assets/js/vendor'&&str_starts_with(B1167InstallCoordinator::FOLDERS_REMOVED[0],B1167InstallCoordinator::FOLDERS_REMOVED[1].'/'),'THE_PRIMITIVES_SERVE_THE_FIVE_PINS_AND_THE_TWO_FOLDERS_DEEPEST_FIRST');

foreach(glob($root.'/trash/*')?:[] as $x)@unlink($x);@rmdir($root.'/trash');@rmdir($root.'/tree/js/vendor');@rmdir($root.'/tree/js');@rmdir($root.'/tree');@rmdir($root);
echo 'B1167_DELETE_PRIMITIVES_RUN=',$n,PHP_EOL,'B1167_DELETE_PRIMITIVES=PASS',PHP_EOL;
