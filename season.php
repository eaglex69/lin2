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
    else $result = season_claim((int)$udata['id'], isset($_POST['level']) ? (int)$_POST['level'] : 0);
    $_SESSION['season_result'] = $result;
    header('Location: season.php'); exit;
}
$settings = $ready ? season_reward_settings() : false;
$bonusRows = $ready ? season_bonus_rows((int)$udata['id']) : false;
if ($settings === false || $bonusRows === false) $ready = false;
$shopNames = array();
if ($ready) {
    $items = mysql_query("SELECT `id`,`name` FROM `shop`");
    if (!$items) $ready = false;
    else while ($item = mysql_fetch_assoc($items)) $shopNames[(int)$item['id']] = $item['name'];
}
$ready = $ready && season_reward_schema();
$rewardMask = $ready ? season_reward_mask((int)$udata['id']) : false;
if ($rewardMask === false) $ready = false;
$points = $ready ? season_points((int)$udata['id']) : false;
if ($points === false) $ready = false;
$level = $ready ? season_level($points) : 1;
$claim = $ready ? season_claim_row((int)$udata['id']) : false;
$claimed = $claim && (((int)$claim['delivered'] & 31) === 31);
$gender = $claim ? $claim['gender'] : (isset($udata['pol']) ? $udata['pol'] : '');
$kit = season_kit($gender);
include($path.'inc/head.php');
include($path.'inc/zag.php');
echo '<link rel="stylesheet" href="/theme/season.css">';
echo '<main class="winter-pass"><header class="winter-pass__header"><span>СЕЗОННЫЙ ПРОПУСК</span><h1>ЗИМНЯЯ<br>ЛЕГЕНДА</h1><p>Выполняйте задания и открывайте уровни</p><a class="winter-pass__close" href="gorod.php" aria-label="Вернуться в город">×</a></header>';
if (!$ready) {
    $stage = isset($GLOBALS['season_error_stage']) ? $GLOBALS['season_error_stage'] : 'unknown';
    $messages = array('schema'=>'Не удалось подготовить таблицы пропуска.', 'config'=>'Не удалось сохранить настройки сезона.', 'sync'=>'Не удалось синхронизировать задания.', 'points'=>'Не удалось прочитать очки пропуска.');
    echo '<p class="winter-pass__notice">'.(isset($messages[$stage]) ? $messages[$stage] : 'Пропуск временно недоступен.').' Администратору: проверьте журнал PHP и инструкцию SEASON_SETUP.md.</p>';
}
if (!empty($_SESSION['season_result'])) { echo '<p class="winter-pass__notice">'.htmlspecialchars($_SESSION['season_result']['message'], ENT_QUOTES, 'UTF-8').'</p>'; unset($_SESSION['season_result']); }
if ($ready) {
    $next = $level >= 30 ? 100 : (int)$points % 100;
    echo '<section class="winter-pass__progress"><strong>Уровень '.$level.' / 30</strong><span>'.number_format($points,0,',',' ').' очков</span><div class="winter-pass__bar" role="progressbar" aria-label="До следующего уровня" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$next.'"><i style="width:'.$next.'%"></i></div><small>'.($level >= 30 ? 'Максимальный уровень' : $next.' / 100 до следующего уровня').'</small></section>';
}
echo '<section class="winter-pass__prize"><span class="winter-pass__badge">ЗИМНИЙ КОМПЛЕКТ · 6–30 УРОВНИ</span><h2>'.($gender === 'w' ? 'Комплект Снегурочки' : ($gender === 'm' ? 'Комплект Деда Мороза' : 'Зимний боевой комплект')).'</h2><p>Шлем · броня · штаны · перчатки · сапоги</p><p>310 физ. защиты + 20 маг. защиты · от 20 уровня персонажа</p>';
if ($claimed) echo '<strong>Комплект получен</strong>';
else echo '<strong>Части открываются на 6, 12, 18, 24 и 30 уровнях</strong>';
if ($kit) { echo '<details><summary>Характеристики предметов</summary><ul>'; foreach ($kit as $part) echo '<li>'.htmlspecialchars($part[1], ENT_QUOTES, 'UTF-8').' — физ. защита '.$part[2].', маг. защита '.$part[3].'</li>'; echo '</ul></details>'; }
echo '</section>';
echo '<div class="winter-pass__rules">Ежедневное задание <b>+10</b> · Еженедельное <b>+30</b><br>100 очков за уровень · Сезон без ограничения по времени</div>';
echo '<section class="winter-pass__track" aria-label="Уровни пропуска">';
for ($step = 30; $step >= 1; $step--) {
    $reached = $ready && $level >= $step;
    $reward = season_effective_reward($step, $settings === false ? array() : $settings);
    $moneyClaimed = $ready && (($rewardMask & (1 << ($step-1))) !== 0);
    $part = $reward['part'];
    $partClaimed = $part === null || ($claim && (((int)$claim['delivered'] & (1 << $part)) !== 0));
    $bonus = isset($bonusRows[$step]) ? $bonusRows[$step] : false;
    $bonusPending = $bonus && $bonus['item_data'] !== '' && !(int)$bonus['delivered'];
    $done = $moneyClaimed && $partClaimed && !$bonusPending;
    $state = !$ready ? 'Недоступно' : ($done ? 'Получено' : ($reached ? 'Доступно' : 'Закрыто'));
    echo '<div class="winter-pass__step'.($reached ? ' is-reached' : '').'"><span class="winter-pass__marker">'.$step.'</span><div class="winter-pass__card"><b>'.number_format($reward['money'],0,',',' ').' аден · '.$reward['coin'].' CoL · '.number_format($reward['exp'],0,',',' ').' опыта</b>';
    if ($part !== null) echo '<small>Предмет: '.htmlspecialchars($kit ? $kit[$part][1] : 'часть зимнего комплекта', ENT_QUOTES, 'UTF-8').($partClaimed ? ' (получен)' : '').'</small>';
    if ($bonusPending) {
        $reservedItem = json_decode($bonus['item_data'], true);
        echo '<small>Ожидает выдачи: '.htmlspecialchars(isset($reservedItem['name']) ? $reservedItem['name'] : 'предмет', ENT_QUOTES, 'UTF-8').'</small>';
    } elseif (!$moneyClaimed && $reward['item_id']) {
        echo '<small>Дополнительный предмет: '.htmlspecialchars(isset($shopNames[$reward['item_id']]) ? $shopNames[$reward['item_id']] : 'недоступен', ENT_QUOTES, 'UTF-8').'</small>';
    }
    echo '<small>'.$state.'</small>';
    if ($reached && !$done) echo '<form action="season.php" method="post"><input type="hidden" name="token" value="'.htmlspecialchars($_SESSION['season_token'], ENT_QUOTES, 'UTF-8').'"><input type="hidden" name="level" value="'.$step.'"><button class="winter-pass__claim" type="submit">Получить</button></form>';
    echo '</div></div>';
}
echo '</section><nav class="winter-pass__links"><a href="job.php">К заданиям</a><a href="inventar.php">Инвентарь</a><a href="gorod.php">В город</a></nav></main>';
include($path.'inc/down.php');
