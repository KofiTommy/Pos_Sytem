<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit();}
require __DIR__.'/backup-lib.php';backup_load_config();require __DIR__.'/../php/db-connection.php';
$defaults=null;$sqlPath=null;$created=false;$exitCode=0;$testDatabase='ceditill_restore_test_'.bin2hex(random_bytes(6));
try{
    $path=realpath($argv[1]??'');
    if(!$path||!preg_match('/^ceditill-[a-zA-Z0-9-]+\.tar\.gz$/D',basename($path)))throw new RuntimeException('Provide a CediTill backup archive path.');
    $expected=trim((string)@file_get_contents($path.'.sha256'));
    if(!preg_match('/^[a-f0-9]{64}$/D',$expected)||hash_file('sha256',$path)!==$expected)throw new RuntimeException('Archive checksum does not match.');
    $archive=new PharData($path);$manifest=json_decode($archive['manifest.json']->getContent(),true,512,JSON_THROW_ON_ERROR);
    $sqlPath=tempnam(sys_get_temp_dir(),'ceditill-restore-');chmod($sqlPath,0600);file_put_contents($sqlPath,$archive['database.sql']->getContent());
    if(hash_file('sha256',$sqlPath)!==$manifest['database_sha256'])throw new RuntimeException('SQL checksum does not match.');
    $sql=file_get_contents($sqlPath);
    if(preg_match('/^\s*(?:USE\s|(?:CREATE|DROP)\s+DATABASE\s)/mi',$sql)||stripos($sql,'DEFINER=')!==false)throw new RuntimeException('Automatic restore testing refuses database-switching SQL or stored executable objects. Review this backup in a dedicated isolated server.');
    unset($sql);
    foreach($manifest['images'] as $relative=>$digest){if(strpos($relative,'..')!==false||!isset($archive['images/'.$relative])||hash_file('sha256','phar://'.$path.'/images/'.$relative)!==$digest)throw new RuntimeException('An image checksum does not match.');}
    if(!preg_match('/^ceditill_restore_test_[a-f0-9]{12}$/D',$testDatabase)||$testDatabase===$database)throw new RuntimeException('Invalid restore-test target.');
    $conn->query('CREATE DATABASE `'.$testDatabase.'` CHARACTER SET utf8mb4');$created=true;
    $defaults=backup_defaults($host,$username,$password);
    backup_run([backup_client('mysql'),'--defaults-extra-file='.$defaults,'--max-allowed-packet=64M',$testDatabase],$sqlPath);
    $tables=$conn->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='".$testDatabase."'")->fetch_all(MYSQLI_ASSOC);
    $tableNames=array_column($tables,'TABLE_NAME');
    foreach(['orders','order_items','products','users'] as $required)if(!in_array($required,$tableNames,true))throw new RuntimeException('Restored database is missing '.$required);
    foreach($tableNames as $table){$safe=str_replace('`','``',$table);$rows=$conn->query('CHECK TABLE `'.$testDatabase.'`.`'.$safe.'`')->fetch_all(MYSQLI_ASSOC);foreach($rows as $row)if(($row['Msg_type']??'')==='error')throw new RuntimeException('A restored table failed its integrity check.');}
    echo 'Restore verified in an isolated database: '.count($tableNames).' tables; '.count($manifest['images']).' images passed checksums. Original database unchanged.'.PHP_EOL;
}catch(Throwable $e){fwrite(STDERR,'Restore test failed: '.$e->getMessage().PHP_EOL);$exitCode=1;}
finally{
    if($created)$conn->query('DROP DATABASE `'.$testDatabase.'`');
    if($defaults&&is_file($defaults))unlink($defaults);
    if($sqlPath&&is_file($sqlPath))unlink($sqlPath);
}
exit($exitCode);
