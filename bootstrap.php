<?php
declare(strict_types=1);
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
date_default_timezone_set('Europe/Vilnius');
function db(): PDO {
    static $pdo = null;
    if (!$pdo) {
        $config=is_file('/etc/roombooking/runtime.php') ? require '/etc/roombooking/runtime.php' : [];
        $host=getenv('DB_HOST') ?: ($config['host']??'127.0.0.1');
        $name=getenv('DB_NAME') ?: ($config['database']??'roombooking');
        $user=getenv('DB_USER') ?: ($config['username']??false);
        $pass=getenv('DB_PASSWORD') ?: ($config['password']??false);
        if ($user===false || $pass===false) throw new RuntimeException('Brak konfiguracji bazy danych.');
        $options=[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_EMULATE_PREPARES=>false];
        if($config) { $options[PDO::MYSQL_ATTR_SSL_CA]='/etc/roombooking/rds-ca.pem'; $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT]=true; }
        $pdo=new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4",$user,$pass,$options);
        $pdo->exec("SET time_zone = '+00:00'");
    }
    return $pdo;
}
function e(mixed $v): string {return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function execute(string $sql,array $args=[]): PDOStatement { $s=db()->prepare($sql);$s->execute($args);return $s; }
function user(): ?array {
    if (!isset($_SESSION['uid'])) return null;
    return execute('SELECT id,name,email,role FROM users WHERE id=?',[$_SESSION['uid']])->fetch(PDO::FETCH_ASSOC) ?: null;
}
function admin(?array $u): bool {return ($u['role']??'')==='admin';}
function csrf(): string {return $_SESSION['csrf']??=bin2hex(random_bytes(32));}
function validate_csrf(): void {if (!hash_equals(csrf(),(string)($_POST['csrf']??''))) throw new DomainException('Nieprawidłowy token bezpieczeństwa.');}
function field(string $key): string {return trim((string)($_POST[$key]??''));}
function flash(string $msg): never {$_SESSION['flash']=$msg;header('Location: /',true,303);exit;}
function parsed_time(string $v): DateTimeImmutable {
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$v,new DateTimeZone('Europe/Vilnius'));
    if (!$dt || $dt->format('Y-m-d\TH:i')!==$v) throw new DomainException('Podaj poprawny termin.');
    return $dt;
}
function utc(DateTimeImmutable $d): string {return $d->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');}
function local_time(string $s): string {return (new DateTimeImmutable($s,new DateTimeZone('UTC')))->setTimezone(new DateTimeZone('Europe/Vilnius'))->format('d.m.Y H:i');}

function reservation_created(): void {
    if (!is_file('/etc/roombooking/runtime.php')) return;
    $config=require '/etc/roombooking/runtime.php';
    file_put_contents('/var/log/roombooking/app.log',date('c')." ROOMBOOKING_RESERVATION_CREATED\n",FILE_APPEND|LOCK_EX);
    $command=['/usr/bin/aws','sns','publish','--region',$config['region'],'--topic-arn',$config['topic'],'--subject','RoomBooking: nowa rezerwacja','--message','Utworzono nową rezerwację sali. Sprawdź panel administracyjny.'];
    $process=proc_open($command,[0=>['file','/dev/null','r'],1=>['file','/dev/null','w'],2=>['file','/dev/null','w']],$pipes,null,['PATH'=>'/usr/bin:/bin','HOME'=>'/tmp']);
    if(is_resource($process) && proc_close($process)!==0) error_log('SNS publish failed');
}
