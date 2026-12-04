<?php
define('PROTECTOR', 1);
$headmod = 'season';
$textl = 'Сезонный пропуск';
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include($path.'inc/func.php');
going();
include($path.'inc/core.php');
include_once($path.'inc/season_pass.php');
if (empty($udata['id']) || $user_id != 1) { header('Location: index.php?'); exit; }
// Initialize before task cleanup, so season starts on first use of the feature.
$ready = season_init();
if ($ready) { zad_tablicy(); $ready = season_sync((int)$udata['id']); }
if (empty($_SESSION['season_token'])) { $_SESSION['season_token'] = bin2hex(random_bytes(24)); }
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['token']) && is_string($_POST['token']) ? $_POST['token'] : '';
    if (!$ready) $result = array('ok'=>false, 'message'=>'Пропуск временно недоступен.');
    elseif (!hash_equals($_SESSION['season_token'], $token)) $result = array('ok'=>false, 'message'=>'Сессия устарела. Обновите страницу.');
    else $result = season_claim((int)$udata['id']);
    $_SESSION['season_result'] = $result;
    header('Location: season.php'); exit;
}
$points = $ready ? season_points((int)$udata['id']) : false;
if ($points === false) $ready = false;
$level = $ready ? season_level($points) : 1;
$claim = $ready ? season_claim_row((int)$udata['id']) : false;
$claimed = $claim && (((int)$claim['delivered'] & 31) === 31);
$gender = $claim ? $claim['gender'] : (isset($udata['pol']) ? $udata['pol'] : '');
$kit = season_kit($gender);
include($path.'inc/head.php');
include($path.'inc/zag.php');
echo '<main class="season"><h1>Зимний сезонный пропуск</h1>';
echo '<p>Сезон открыт без установленной даты окончания. Получайте награды за ежедневные и еженедельные задания, чтобы повышать уровень пропуска.</p>';
if (!$ready) echo '<p class="season__notice">Пропуск недоступен: проверьте права базы данных на создание таблиц.</p>';
if (!empty($_SESSION['season_result'])) { echo '<p class="season__notice">'.htmlspecialchars($_SESSION['season_result']['message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['season_result']); }
if ($ready) {
    $next = $level >= 30 ? 100 : (int)$points % 100;
    echo '<div class="season__panel"><b>Уровень '.$level.' / 30</b><span>Очки: '.number_format($points,0,',',' ').'</span>';
    echo '<div class="season__bar" role="progressbar" aria-label="До следующего уровня пропуска" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$next.'"><i style="width:'.$next.'%"></i></div>';
    echo '<small>'.($level >= 30 ? 'Максимальный уровень' : $next.' / 100 до следующего уровня').'</small></div>';
}
echo '<p>Ежедневное задание: <b>10 очков</b> · еженедельное: <b>30 очков</b> · 100 очков за уровень. Очки начисляются при получении награды задания после начала сезона.</p>';
echo '<div class="season__reward"><h2>Награда 30-го уровня</h2>';
if (!$kit) {
    echo '<p>Комплект Деда Мороза или Снегурочки. Пол персонажа не определён — обратитесь к администрации.</p>';
} else {
    echo '<p>Комплект '.($gender === 'w' ? 'Снегурочки' : 'Деда Мороза').': шапка, шуба, штаны, перчатки и сапоги.</p>';
    echo '<ul>';
    foreach ($kit as $part) echo '<li>'.htmlspecialchars($part[1], ENT_QUOTES, 'UTF-8').' — физ. защита '.$part[2].', маг. защита '.$part[3].'</li>';
    echo '</ul><p>Всего: <b>310 физ. защиты и 20 маг. защиты</b>. Надевать можно с 20-го уровня персонажа.</p>';
}
if ($claimed) echo '<p>Комплект получен.</p>';
elseif ($ready && $level >= 30 && $kit) echo '<form action="season.php" method="post"><input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['season_token'], ENT_QUOTES, 'UTF-8').'"><button type="submit">Получить комплект</button></form>';
else echo '<p>Доступно на 30-м уровне пропуска.</p>';
echo '</div><div class="season__links"><a href="job.php">К заданиям</a><a href="inventar.php">Инвентарь</a><a href="gorod.php">В город</a></div></main>';
include($path.'inc/down.php');
