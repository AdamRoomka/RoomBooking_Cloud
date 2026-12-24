<?php
declare(strict_types=1);
require __DIR__.'/../src/bootstrap.php';
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
try {
    $u=user();
    if ($_SERVER['REQUEST_METHOD']==='POST') {
        validate_csrf();
        $a=field('action');
        if ($a==='register') {
            $name=field('name');$email=strtolower(field('email'));$password=(string)($_POST['password']??'');
            if ($name==='' || strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || strlen($password)<12 || strlen($password)>72) throw new DomainException('Wpisz poprawne dane i hasło od 12 do 72 bajtów.');
            try {execute('INSERT INTO users(name,email,password_hash) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)]);} catch(PDOException $ex) {if ($ex->getCode()==='23000') throw new DomainException('Konto o tym adresie już istnieje.');throw $ex;}
            flash('Konto utworzone. Zaloguj się.');
        }
        if ($a==='login') {
            $account=execute('SELECT id,password_hash FROM users WHERE email=?',[strtolower(field('email'))])->fetch(PDO::FETCH_ASSOC);
            if (!$account || !password_verify((string)($_POST['password']??''),$account['password_hash'])) throw new DomainException('Niepoprawne dane logowania.');
            session_regenerate_id(true);$_SESSION['uid']=$account['id'];unset($_SESSION['csrf']);flash('Zalogowano.');
        }
        if (!$u) throw new DomainException('Zaloguj się.');
        if ($a==='logout') {session_unset();session_regenerate_id(true);flash('Wylogowano.');}
        if ($a==='reserve') {
            $room=(int)field('room');$start=parsed_time(field('start'));$end=parsed_time(field('end'));
            if ($start<=new DateTimeImmutable() || $end<=$start) throw new DomainException('Wybierz przyszły termin i prawidłowy przedział czasu.');
            $pdo=db();$pdo->beginTransaction();
            try {
                $r=execute('SELECT id,active FROM rooms WHERE id=? FOR UPDATE',[$room])->fetch(PDO::FETCH_ASSOC);
                if (!$r || !$r['active']) throw new DomainException('Sala niedostępna.');
                $conflict=execute("SELECT id FROM reservations WHERE room_id=? AND status='active' AND starts_at < ? AND ends_at > ? LIMIT 1 FOR UPDATE",[$room,utc($end),utc($start)])->fetch();
                if ($conflict) throw new DomainException('W wybranym terminie sala jest już zarezerwowana.');
                execute('INSERT INTO reservations(user_id,room_id,starts_at,ends_at) VALUES(?,?,?,?)',[$u['id'],$room,utc($start),utc($end)]);
                $pdo->commit();
            } catch(Throwable $ex) {if ($pdo->inTransaction()) $pdo->rollBack();throw $ex;}
            try { reservation_created(); } catch(Throwable $ex) { error_log('Notification or metric failure'); }
            flash('Rezerwacja została utworzona.');
        }
        if ($a==='cancel') {
            $id=(int)field('id');
            if (admin($u)) execute("UPDATE reservations SET status='cancelled' WHERE id=? AND status='active'",[$id]);
            else execute("UPDATE reservations SET status='cancelled' WHERE id=? AND user_id=? AND status='active'",[$id,$u['id']]);
            flash('Operacja zakończona.');
        }
        if ($a==='room_save' && admin($u)) {
            $name=field('name');$capacity=(int)field('capacity');$equipment=field('equipment');$id=(int)field('id');
            if ($name==='' || strlen($name)>120 || $capacity<1 || strlen($equipment)>255) throw new DomainException('Niepoprawne dane sali.');
            if ($id) execute('UPDATE rooms SET name=?,capacity=?,equipment=? WHERE id=?',[$name,$capacity,$equipment,$id]);
            else execute('INSERT INTO rooms(name,capacity,equipment) VALUES(?,?,?)',[$name,$capacity,$equipment]);
            flash('Zapisano salę.');
        }
        if ($a==='room_toggle' && admin($u)) {execute('UPDATE rooms SET active=NOT active WHERE id=?',[(int)field('id')]);flash('Zmieniono status sali.');}
        throw new DomainException('Nieznana lub niedozwolona operacja.');
    }
    $rooms=execute('SELECT * FROM rooms'.(admin($u)?'':' WHERE active=1').' ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    $availability=[];
    $from=trim((string)($_GET['from']??'')); $to=trim((string)($_GET['to']??''));
    $filterError='';
    if($from!=='' || $to!=='') {
        try {
            $start=parsed_time($from); $end=parsed_time($to);
            if($end<=$start) throw new DomainException('Koniec terminu musi być później niż początek.');
            $busy=execute("SELECT DISTINCT room_id FROM reservations WHERE status='active' AND starts_at < ? AND ends_at > ?",[utc($end),utc($start)])->fetchAll(PDO::FETCH_COLUMN);
            foreach($busy as $roomId) $availability[(int)$roomId]=true;
        } catch(DomainException $ex) { $filterError=$ex->getMessage(); }
    }
    $res=$u?execute('SELECT r.*,rooms.name AS room_name,users.name AS user_name FROM reservations r JOIN rooms ON rooms.id=r.room_id JOIN users ON users.id=r.user_id'.(admin($u)?'':' WHERE r.user_id=?').' ORDER BY r.starts_at DESC',admin($u)?[]:[$u['id']])->fetchAll(PDO::FETCH_ASSOC):[];
} catch(DomainException $ex) {flash($ex->getMessage());}
catch(Throwable $ex) {error_log('Application error: '.get_class($ex));http_response_code(500);exit('Nie można wykonać operacji. Sprawdź konfigurację serwera.');}
$msg=$_SESSION['flash']??'';unset($_SESSION['flash']);
function token(): void {echo '<input type="hidden" name="csrf" value="'.e(csrf()).'">';}
?>
<!doctype html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>RoomBooking Cloud</title><link rel="stylesheet" href="/style.css"></head>
<body><header><nav><strong>RoomBooking<span> Cloud</span></strong><?php if($u): ?><div><?=e($u['name'])?> · <?=admin($u)?'Administrator':'Użytkownik'?> <form method="post" class="inline"><?php token();?><button name="action" value="logout" class="secondary">Wyloguj</button></form></div><?php else: ?><a href="#login">Zaloguj się</a><?php endif;?></nav></header>
<main><section class="hero"><p>REZERWACJE UCZELNIANE</p><h1>Zaplanuj spotkanie.<br>Zarezerwuj salę.</h1><p>Sprawdź sale, wybierz termin i zarządzaj rezerwacjami w jednym miejscu.</p></section>
<?php if($msg): ?><div role="status" class="notice"><?=e($msg)?></div><?php endif;?>
<?php if(!$u): ?><section class="auth" id="login"><form method="post" class="panel"><?php token();?><h2>Logowanie</h2><label>E-mail<input type="email" name="email" required></label><label>Hasło<input name="password" type="password" required></label><button name="action" value="login">Zaloguj się</button></form><form method="post" class="panel"><?php token();?><h2>Utwórz konto</h2><label>Imię i nazwisko<input name="name" required maxlength="120"></label><label>E-mail<input name="email" type="email" required></label><label>Hasło (min. 12 znaków)<input name="password" type="password" minlength="12" required></label><button name="action" value="register">Zarejestruj się</button></form></section><?php endif;?>
<h2>Sale uczelniane</h2><form method="get" class="panel availability"><h3>Sprawdź dostępność</h3><label>Od<input type="datetime-local" name="from" value="<?=e($from)?>" required></label><label>Do<input type="datetime-local" name="to" value="<?=e($to)?>" required></label><button>Sprawdź</button><a href="/">Wyczyść</a><?php if($filterError): ?><p role="alert"><?=e($filterError)?></p><?php endif;?></form><section class="cards"><?php foreach($rooms as $r): ?><article class="panel room"><div class="room-top"><span class="room-icon">▤</span><span class="pill"><?= !$r['active']?'Wyłączona':(($from && $to && !$filterError)?(isset($availability[(int)$r['id']])?'Zajęta':'Dostępna'):'Aktywna')?></span></div><h3><?=e($r['name'])?></h3><p><?=e($r['capacity'])?> miejsc · <?=e($r['equipment'])?></p><?php if($u && $r['active']): ?><form method="post"><?php token();?><input type="hidden" name="room" value="<?=e($r['id'])?>"><label>Od<input type="datetime-local" name="start" value="<?=e($from)?>" required></label><label>Do<input type="datetime-local" name="end" value="<?=e($to)?>" required></label><button name="action" value="reserve">Zarezerwuj</button></form><?php elseif(!$u): ?><a href="#login">Zaloguj się, aby zarezerwować</a><?php endif;?>
<?php if(admin($u)): ?><details><summary>Edytuj salę</summary><form method="post"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><label>Nazwa<input name="name" value="<?=e($r['name'])?>" required></label><label>Pojemność<input name="capacity" type="number" min="1" value="<?=e($r['capacity'])?>" required></label><label>Wyposażenie<input name="equipment" value="<?=e($r['equipment'])?>"></label><button name="action" value="room_save">Zapisz</button><button name="action" value="room_toggle" class="secondary">Zmień aktywność</button></form></details><?php endif;?></article><?php endforeach;?></section>
<?php if(admin($u)): ?><section class="panel"><h2>Dodaj salę</h2><form method="post"><?php token();?><label>Nazwa<input name="name" required></label><label>Pojemność<input name="capacity" type="number" min="1" required></label><label>Wyposażenie<input name="equipment"></label><button name="action" value="room_save">Dodaj</button></form></section><?php endif;?>
<?php if($u): ?><section class="panel"><h2><?=admin($u)?'Wszystkie rezerwacje':'Moje rezerwacje'?></h2><?php if(!$res): ?><p>Brak rezerwacji.</p><?php else: ?><div class="scroll"><table><thead><tr><th>Sala</th><th>Termin</th><th>Status</th><?php if(admin($u)): ?><th>Użytkownik</th><?php endif;?><th></th></tr></thead><tbody><?php foreach($res as $r): ?><tr><td><?=e($r['room_name'])?></td><td><?=e(local_time($r['starts_at']))?> – <?=e(local_time($r['ends_at']))?></td><td><?= $r['status']==='active'?'Aktywna':'Anulowana'?></td><?php if(admin($u)): ?><td><?=e($r['user_name'])?></td><?php endif;?><td><?php if($r['status']==='active'): ?><form method="post"><?php token();?><input type="hidden" name="id" value="<?=e($r['id'])?>"><button class="secondary" name="action" value="cancel">Anuluj</button></form><?php endif;?></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section><?php endif;?>
</main><footer>RoomBooking Cloud · Projekt studencki</footer></body></html>
