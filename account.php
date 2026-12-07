<?php
define('PROTECTOR', 1);

$textl='Регистрация аккаунта';
$headmod = 'account_register';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
include($path.'inc/core.php');
include($path.'inc/head.php');

$iiii = mysql_fetch_assoc(mysql_query("SELECT reg FROM option_game WHERE id = 1"));

if ($iiii['reg']=='off'){
echo "<div class=dot> Регистрация закрыта</div>";
echo'<a href="/index.php">Назад</a>';
include($path.'inc/endmain.php');
	exit;
}



if($user_id==0){
echo'<div class="gameBorder">';

/* Подпись метки времени. Нужна одна: чтобы робот не подставил в форму
   своё время и не обошёл проверку "не быстрее трёх секунд". Секрет
   взят из настроек базы - он у каждой установки свой. */
function reg_podpis($t)
{
	global $db_pass, $db_table;
	$sol = (isset($db_pass) ? $db_pass : '') . '|' . (isset($db_table) ? $db_table : 'lin2');
	return substr(md5($t . '|' . $sol . '|reg'), 0, 12);
}

/* Сколько аккаунтов уже создано с этого адреса за последний час.
   Больше трёх - просим подождать: так один робот не наплодит сотню
   учёток, даже если обойдёт остальные проверки. */
function reg_mnogo_s_adresa($ip)
{
	$ip  = mysql_real_escape_string($ip);
	$chas = time() - 3600;
	$req = mysql_query("SELECT COUNT(*) FROM `account`
	                    WHERE `ip` = '" . $ip . "' AND `lvisit` > '" . $chas . "'");
	if (!$req) { return false; }
	$n = mysql_result($req, 0);
	return ($n >= 3);
}

function first()
{

echo '<main class="register-gate"><div class="register-gate__scene">';
echo '<header class="register-gate__hero"><h1>Пустошь Теней</h1><p>Браузерная онлайн-RPG</p></header>';
echo '<div class="account_reg"><h2>Начать игру</h2>';
echo '<p class="register-gate__intro">Создайте аккаунт и выберите свой путь</p>';
echo '<form action="account.php?mod=goreg" method="post">';
echo '<label for="reg-nick">Имя аккаунта</label><small>Латинские буквы, цифры и дефис</small><input class="input" id="reg-nick" type="text" name="nick" maxlength="15" autocomplete="username" required />';
echo '<label for="reg-pass">Пароль</label><input class="input" id="reg-pass" name="pass" type="password" maxlength="15" autocomplete="new-password" required />';
echo '<label for="reg-repass">Повторите пароль</label><input class="input" id="reg-repass" name="repass" type="password" maxlength="15" autocomplete="new-password" required />';

/* Проверочной картинки больше нет. Она требовала библиотеку GD на
   сервере и грузилась отдельным запросом: на телефоне картинка часто
   не приходила вовсе, и зарегистрироваться было невозможно. Роботов
   теперь отсеивают две проверки, которых живой игрок не видит:
   поле-приманка (его заполняют только автоматы) и время - форму
   нельзя отправить быстрее, чем за три секунды. Плюс ограничение на
   число аккаунтов с одного адреса, оно в goreg(). */
$t = time();
echo '<input type="hidden" name="t" value="' . $t . '"/>';
echo '<input type="hidden" name="tp" value="' . reg_podpis($t) . '"/>';
echo '<span style="position:absolute;left:-9999px;top:-9999px">'
   . '<input type="text" name="email2" value="" tabindex="-1" autocomplete="off"/></span>';


echo "<p>Регистрируясь, Вы автоматически соглашаетесь с <a href=\"rules.php\">правилами игры</a>.</p>";

echo '<input class="button_medium" type="submit" value="Начать игру" /></form>';
echo '<a class="register-gate__back" href="index.php">Уже есть аккаунт? Войти</a>';
echo '</div></div></main>';
}




function goreg()
{

/* Поля могут не прийти вовсе - например, если страницу открыли по
   прямой ссылке. Без этих заглушек PHP 8 сыплет предупреждениями. */
foreach (array('nick', 'pass', 'repass', 'keystring', 'email2') as $pole) {
	if (!isset($_POST[$pole])) { $_POST[$pole] = ''; }
}

if(preg_match("~[^a-z0-9-]~i",$_POST['nick']))
{
echo"Логин содержит запрещенные символы.<br/>
<a href=\"account.php?\">Вернуться к регистрации</a><br/>"; 
include('inc/end.php'); exit;
}






$ip=htmlspecialchars(stripslashes($_SERVER['REMOTE_ADDR']));
$pass = $_POST['pass'];
$_POST['nick'] = addslashes($_POST['nick']);
$reg_nick = htmlspecialchars($_POST['nick']);
    
$_POST['pass'] = addslashes($_POST['pass']);    
$reg_pass = htmlspecialchars($_POST['pass']);

$_POST['repass'] = addslashes($_POST['repass']);
$reg_repass = htmlspecialchars($_POST['repass']);
    

	
$tkrs = mysql_query("SELECT * FROM `account` WHERE `nick` = '".mysql_real_escape_string($reg_nick)."'");
$tkr = mysql_num_rows($tkrs);



/* Тихие проверки вместо картинки. Живому игроку они не мешают:
   поле-приманку он не видит, а три секунды на заполнение формы
   уходят в любом случае. */
$pochemu = '';
if (!empty($_POST['email2'])) {
	$pochemu = 'Регистрация не прошла. Попробуйте ещё раз.';
}
$tm = isset($_POST['t']) ? intval($_POST['t']) : 0;
$tp = isset($_POST['tp']) ? $_POST['tp'] : '';
if ($pochemu === '' && ($tm <= 0 || $tp !== reg_podpis($tm))) {
	$pochemu = 'Форма устарела. Откройте страницу заново.';
}
if ($pochemu === '' && time() - $tm < 3) {
	$pochemu = 'Слишком быстро. Заполните форму и отправьте ещё раз.';
}
if ($pochemu === '' && time() - $tm > 7200) {
	$pochemu = 'Форма открыта слишком давно. Откройте страницу заново.';
}
if ($pochemu === '' && reg_mnogo_s_adresa($ip)) {
	$pochemu = 'С вашего адреса уже создано несколько аккаунтов. Попробуйте позже.';
}
if ($pochemu !== '') {
	echo htmlspecialchars($pochemu) . '<br/>';
	echo "<a href=\"account.php?\">Назад</a></div>";
	include('inc/end.php');
	exit;
}
if (@preg_replace("[A-za-zА-яа-я0-9-_]+", "", $reg_nick)){
    
echo "Используете запрещённые символы в логине!<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}


elseif (($tkr < 1) &&($reg_nick) && ($reg_pass) && ($reg_repass) && ($reg_pass == $reg_repass))
{
//Первая проверка на существования такого же логина
//Вторая для проверки на количество аккаунтов данного юзера
//Ну а дальше все понятно
/* В таблице account колонка lvisit целочисленная - туда кладётся
   обычная метка времени. Раньше писалась строка вида "2 декабря,
   2026 10:57:00": MySQL обрезал её до числа 2, и по времени создания
   аккаунта нельзя было ничего посчитать. */
$seichas = time();

$reg_pass = md5($reg_pass);

if(!empty($_GET['ref'])){
$req = $mysql->query("SELECT `ip` FROM `users` WHERE `id` = '$_GET[ref]' LIMIT 1");
// //////////////////////////
$avto = $mysql->num_rows($req);

if ($avto == 1) {
    $refer = $mysql->fetch_assoc($req);
    
    if($ip!=$refer['ip']){
    
    mysql_query("INSERT INTO
        `account` SET
        `nick` = '".$reg_nick."',
        `pass` = '".$reg_pass."',
        `ip` = '".$ip."',
        `ref` = '".mysql_real_escape_string($_GET['ref'])."',
        `lvisit` = '$seichas'");
    }
    
    }
}else{
    mysql_query("INSERT INTO
        `account` SET
        `nick` = '".$reg_nick."',
        `pass` = '".$reg_pass."',
        `ip` = '".$ip."',
        `lvisit` = '$seichas'");
    }

/* Новый аккаунт не должен унаследовать чужой запрет.

   Таблицы MyISAM выдают новому ряду номер "наибольший + 1": если
   удалить самый свежий аккаунт, следующий зарегистрированный получит
   тот же номер - а вместе с ним и строку блокировки прежнего
   владельца. Человек создавал героя и сразу видел "ВАШ АККАУНТ
   ЗАБЛОКИРОВАН". То же самое с именем персонажа: оно освобождается
   после удаления, и запрет на чат доставался новичку.

   Поэтому сразу после создания снимаем всё, что относится к этому
   номеру и к этому имени: заслужить блокировку аккаунт, созданный
   секунду назад, ещё не успел. */
$novyj_id = mysql_insert_id();
if ($novyj_id > 0) {
	mysql_query("DELETE FROM `block_account` WHERE `acc_id` = '" . intval($novyj_id) . "'");
}
mysql_query("DELETE FROM `block` WHERE `usr` = '" . mysql_real_escape_string($reg_nick) . "'");
mysql_query("DELETE FROM `ban`   WHERE `usr` = '" . mysql_real_escape_string($reg_nick) . "'");

$_SESSION['nick'] = $reg_nick;
$_SESSION['password'] = $reg_pass;
Setcookie("reg", "1", 3600*24);
echo "Добро пожаловать в Пустошь Теней!<br/>";
echo "Логин: $reg_nick<br/>
Пароль: $pass</div>";
echo "<div class=\"inoy\"><a href=\"account.php?mod=intro\">Далее</a></div>";
}
else if(!$reg_nick)
{
echo "Вы оставили пустое поле: Логин!<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}
elseif(!$reg_pass)
{
echo "Вы оставили пустое поле: Пароль!<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}
elseif(!$reg_repass)
{
echo "Вы оставили пустое поле: Пароль(повторно)!<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}
elseif($reg_pass != $reg_repass)
{
echo "Пароли не совпадают!<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}
elseif($tkr > 0)
{
echo "Аккаунт с таким логином уже существует! Выберите другой<br/>";
echo "<a href=\"account.php?\">Назад</a></div>";
}
}

function intro(){
if(empty($_SESSION['nick']) or empty($_SESSION['password'])){
echo "Ошибка!</div>";
echo "<div class=\"foot\"><a href=\"account.php?\">Назад</a></div>";
}else{

echo 'Здравствуй! И так немного о игре:<br />
1.Ты можешь создать несколько персонажей на одном аккаунте, не надо регистрировать несколько аккаунтов<br />
2.Для начала игры тебе надо создать персонажа и войти ним в игру<br />
3.Если у тебя есть вопросы обращайся в ЦП или в онлайн чат [Доступно после создания персонажа]';

echo '<hr/><div class="inoy"><a href="office.php?act=new">Создать персонажа</a>';
}
}
$mod = isset($_GET['mod']) ? $_GET['mod'] : '';
if($mod == "")
{first();}
elseif($mod == "goreg")
{goreg();}
elseif($mod == "intro")
{intro();}


}else{
echo 'Здравствуй! И так немного о игре:<br />
1.Ты можешь создать несколько персонажей на одном аккаунте, не надо регистрировать несколько аккаунтов<br />
2.Для начала игры тебе надо создать персонажа и войти ним в игру<br />
3.Если у тебя есть вопросы обращайся в ЦП или в онлайн чат [Доступно после создания персонажа]';

echo '<hr/><div class="inoy"><a href="office.php?act=new">Создать персонажа</a>';

}

include($path.'inc/end.php');
?>