<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit();}
require __DIR__.'/backup-lib.php';
backup_load_config();
require __DIR__.'/../php/db-connection.php';
$defaults=null;$dumpPath=null;$tarPath=null;$lock=null;$exitCode=0;
try{
    $directory=backup_private_directory();
    $lock=fopen($directory.'/backup.lock','c');
    if(!$lock||!flock($lock,LOCK_EX|LOCK_NB))throw new RuntimeException('A backup job is already running.');
    $stamp=gmdate('Ymd-His').'-'.bin2hex(random_bytes(3));
    $tarPath=$directory.'/ceditill-'.$stamp.'.tar';$dumpPath=$directory.'/.database-'.$stamp.'.sql';
    $defaults=backup_defaults($host,$username,$password);
    backup_run([backup_client('dump'),'--defaults-extra-file='.$defaults,'--single-transaction','--routines','--events','--triggers','--hex-blob','--default-character-set=utf8mb4','--result-file='.$dumpPath,$database]);
    chmod($dumpPath,0600);
    $archive=new PharData($tarPath);$archive->addFile($dumpPath,'database.sql');
    $manifest=['created_at'=>gmdate('c'),'database'=>$database,'database_sha256'=>hash_file('sha256',$dumpPath),'images'=>[]];
    $imagesRoot=realpath(__DIR__.'/../assets/images');
    if($imagesRoot){
        $iterator=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($imagesRoot,FilesystemIterator::SKIP_DOTS));
        foreach($iterator as $file){
            if(!$file->isFile()||$file->isLink()||!in_array(strtolower($file->getExtension()),['jpg','jpeg','png','gif','webp','svg','ico'],true))continue;
            if(strpos(strtolower(str_replace('\\','/',$file->getRealPath())),strtolower(str_replace('\\','/',$imagesRoot)).'/')!==0)continue;
            $relative=str_replace('\\','/',substr($file->getPathname(),strlen($imagesRoot)+1));
            if(preg_match('~(?:^|/)\.~',$relative))continue;
            $archive->addFile($file->getPathname(),'images/'.$relative);
            $manifest['images'][$relative]=hash_file('sha256',$file->getPathname());
        }
    }
    $archive->addFromString('manifest.json',json_encode($manifest,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR));
    $archive->compress(Phar::GZ);unset($archive);$backupPath=$tarPath.'.gz';chmod($backupPath,0600);
    $digest=hash_file('sha256',$backupPath);file_put_contents($backupPath.'.sha256',$digest."\n");chmod($backupPath.'.sha256',0600);
    $remote=trim((string)getenv('BACKUP_REMOTE'));
    if($remote!==''){
        $rclone=trim((string)getenv('RCLONE_BIN'))?:'rclone';
        backup_run([$rclone,'copyto',$backupPath,rtrim($remote,'/').'/'.basename($backupPath),'--checksum']);
        backup_run([$rclone,'copyto',$backupPath.'.sha256',rtrim($remote,'/').'/'.basename($backupPath).'.sha256','--checksum']);
    }
    file_put_contents($directory.'/last-backup.json',json_encode(['success'=>true,'created_at'=>$manifest['created_at'],'archive'=>basename($backupPath),'sha256'=>$digest,'images'=>count($manifest['images']),'offsite_uploaded'=>$remote!==''],JSON_PRETTY_PRINT));
    chmod($directory.'/last-backup.json',0600);
    $days=max(7,min(365,intval(getenv('BACKUP_RETENTION_DAYS')?:14)));
    foreach(glob($directory.'/ceditill-*.tar.gz')?:[] as $old){if($old!==$backupPath&&filemtime($old)<time()-$days*86400){unlink($old);if(is_file($old.'.sha256'))unlink($old.'.sha256');}}
    echo 'Backup created: '.$backupPath.PHP_EOL.'Images: '.count($manifest['images']).PHP_EOL.'Off-site upload: '.($remote!==''?'completed':'not configured').PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Backup failed: '.$e->getMessage().PHP_EOL);$exitCode=1;}
finally{
    if($defaults&&is_file($defaults))unlink($defaults);
    if($dumpPath&&is_file($dumpPath))unlink($dumpPath);
    if($tarPath&&is_file($tarPath))unlink($tarPath);
    if(is_resource($lock)){flock($lock,LOCK_UN);fclose($lock);}
}
exit($exitCode);
