<?php
declare(strict_types=1);
// Executed by root on the server, not exposed by Apache.
$master=json_decode(file_get_contents('/etc/roombooking/master.json'),true,512,JSON_THROW_ON_ERROR);
$app=json_decode(file_get_contents('/etc/roombooking/app.json'),true,512,JSON_THROW_ON_ERROR);
$host=getenv('DB_HOST'); $name=getenv('DB_NAME');
$pdo=new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",$master['username'],$master['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::MYSQL_ATTR_SSL_CA=>'/etc/roombooking/rds-ca.pem',PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT=>true]);
foreach (['schema.sql','seed.sql'] as $file) {
    $sql=file_get_contents('/opt/roombooking/database/'.$file);
    foreach(explode(';',$sql) as $statement) if(trim($statement)!=='') $pdo->exec($statement);
}
$password=$pdo->quote($app['password']);
$pdo->exec("CREATE USER IF NOT EXISTS 'roomapp'@'%' IDENTIFIED BY $password");
$pdo->exec("ALTER USER 'roomapp'@'%' IDENTIFIED BY $password");
$pdo->exec("GRANT SELECT, INSERT, UPDATE ON roombooking.* TO 'roomapp'@'%'");
$config=['host'=>$host,'database'=>$name,'username'=>$app['username'],'password'=>$app['password'],'region'=>getenv('AWS_REGION'),'topic'=>getenv('SNS_TOPIC')];
file_put_contents('/etc/roombooking/runtime.php','<?php return '.var_export($config,true).';');
