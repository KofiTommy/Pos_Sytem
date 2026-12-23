<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit();}

function backup_load_config(): void {
    $path=trim((string)getenv('BACKUP_CONFIG_FILE'));
    if($path==='')return;
    $resolved=realpath($path);$project=strtolower(str_replace('\\','/',realpath(__DIR__.'/..'))).'/';
    if(!$resolved||strpos(strtolower(str_replace('\\','/',$resolved)).'/',$project)===0)throw new RuntimeException('Backup configuration must be outside the public application.');
    $config=json_decode(file_get_contents($resolved),true,512,JSON_THROW_ON_ERROR);
    foreach(['DB_HOST','DB_USER','DB_PASS','DB_NAME','APP_ENV','BACKUP_DIR','BACKUP_REMOTE','BACKUP_RETENTION_DAYS','MYSQL_DUMP_BIN','MYSQL_CLIENT_BIN','RCLONE_BIN'] as $key){
        if(isset($config[$key])){if(!is_scalar($config[$key])||strpos((string)$config[$key],"\0")!==false)throw new RuntimeException('Invalid backup configuration value.');putenv($key.'='.(string)$config[$key]);}
    }
}

function backup_run(array $command, ?string $inputPath=null): void {
    $null=PHP_OS_FAMILY==='Windows'?'NUL':'/dev/null';
    $descriptors=[0=>$inputPath?['file',$inputPath,'r']:['file',$null,'r'],1=>['file',$null,'w'],2=>['pipe','w']];
    $process=proc_open($command,$descriptors,$pipes);
    if(!is_resource($process))throw new RuntimeException('Could not start the database/backup utility.');
    $error=stream_get_contents($pipes[2]);fclose($pipes[2]);$code=proc_close($process);
    if($code!==0)throw new RuntimeException('Backup utility failed (exit '.$code.'). Check database permissions and utility installation.');
}
function backup_client(string $kind): string {
    $configured=trim((string)getenv($kind==='dump'?'MYSQL_DUMP_BIN':'MYSQL_CLIENT_BIN'));
    if($configured!=='')return $configured;
    $name=$kind==='dump'?'mysqldump':'mysql';
    return PHP_OS_FAMILY==='Windows'?'C:/xampp/mysql/bin/'.$name.'.exe':$name;
}
function backup_defaults(string $host,string $user,string $password): string {
    $path=tempnam(sys_get_temp_dir(),'ceditill-db-');
    if($path===false)throw new RuntimeException('Cannot create private client configuration.');
    chmod($path,0600);
    $quote=static function(string $value):string{return '"'.str_replace(["\\","\"","\n","\r"],["\\\\","\\\"","\\n","\\r"],$value).'"';};
    file_put_contents($path,"[client]\nhost=".$quote($host)."\nuser=".$quote($user)."\npassword=".$quote($password)."\n");
    return $path;
}
function backup_private_directory(): string {
    $directory=trim((string)getenv('BACKUP_DIR'));
    if($directory===''||!preg_match('~^(?:[A-Za-z]:[\\\\/]|/)~',$directory))throw new RuntimeException('Set BACKUP_DIR to an absolute directory outside public_html/the application.');
    if(!is_dir($directory)&&!mkdir($directory,0700,true))throw new RuntimeException('Cannot create backup directory.');
    $directory=realpath($directory);
    $project=realpath(__DIR__.'/..');
    $publicRoot=$project;
    if(preg_match('~^(.*[\\\\/]public_html)(?:[\\\\/]|$)~i',$project,$match))$publicRoot=$match[1];
    $normalize=static function($path){return strtolower(rtrim(str_replace('\\','/',$path),'/')).'/';};
    if(strpos($normalize($directory),$normalize($publicRoot))===0)throw new RuntimeException('Backups must be stored outside the public website directory.');
    return $directory;
}
