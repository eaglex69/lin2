<?php
defined('PROTECTOR') or die('Error: restricted access');
include_once(__DIR__.'/item_icons.php');

$path2='';
//include($path2.'inc/gzips.php');
////////////////////////////////////////////////////////
//ini_set(‘zlib.output_compression’, ‘On’);
//ini_set(‘zlib.output_compression_level’, ’1′);

$req = mysql_query("SELECT * FROM `mesto` WHERE `usr` = '$log' LIMIT 1");
////////////////////////////
$mestouser = mysql_fetch_assoc($req);
///////////////////
if(empty($header)){
///////
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Content-type: text/html; charset=UTF-8');

/* Обычный современный тип страницы. Раньше здесь стоял XHTML Mobile
   с заголовком application/xhtml+xml: по такому объявлению телефон
   считает страницу старой wap-разметкой и берёт урезанный набор
   стилей - без него не работали ни сетка, ни flex, и всё, что должно
   стоять рядами (плитки города, числа в бою), вытягивалось в столбик. */
echo '<!DOCTYPE html>';
echo "\n" . '<html lang="ru">';
/* Без этой строки телефон рисует страницу в виртуальные 980px и
   уменьшает её целиком: вёрстка выглядит мелкой и разъезжается. */
echo "\n" . "<head><meta name='viewport' content='width=device-width, initial-scale=1'/>
<meta http-equiv='content-type' content='text/html; charset=utf-8'/>
<meta name='google-site-verification' content='SLDULLi_vnVsXEtqnTJY2D_WJLeyyIEpEv3ij-WF-OY' />
<meta name='google-site-verification' content='bp9g83Rt2lovVNjvxSP27NrFKSPOftVsi_FRmkyjuWQ' />
<meta name='yandex-verification' content='53feb7d73bbd3a08' />
";
echo "\n" . '
<meta name="keywords" content="lineage 2 mobile; lineage 2M; l2M; lineage 2: revolution; л2 мобайл; ла2 мобайл; lineage 2 на телефоне; lineage 2 для смартфона" />
<meta name="description" content="Погрузись в мир, где сталь решает всё, а слава достаётся лишь самым стойким. В lin2.lol оживают легенды Эпохи Хаоса: древние расы ведут вечную борьбу за власть, гильдии плетут интриги, а каждый шаг может стать решающим. Исследуй бескрайние земли, сражайся с легендарными монстрами и завоюй своё место в истории этого жестокого, но прекрасного мира. Готов ли ты вписать своё имя в летописи?" /><title>'.$log.' | Пустошь Теней</title>';


/* Оформление. Раньше тем было четыре и игрок выбирал её в настройках.
   Поддерживать четыре набора стилей на каждую новую страницу нереально:
   три из них отстали и ломали вёрстку. Осталась одна - тёмно-бронзовая,
   она же самая новая. Выбор темы из настроек убран.

   osn.css - общая основа, emerald.css - сама тема, ui.css - слой с
   шапкой, плитками и нижней панелью. Порядок важен: каждый следующий
   файл переопределяет предыдущий. */
echo "\n" . '<link rel="stylesheet" href="/theme/osn.css" type="text/css" />';
echo "\n" . '<link rel="stylesheet" href="/theme/emerald.css" type="text/css" />';
echo "\n" . '<link rel="stylesheet" href="/theme/ui.css" type="text/css" />';
if (!empty($headmod) && $headmod == 'gorod') {
    echo '<link rel="stylesheet" href="/theme/city.css" type="text/css"/>';
}
echo '<link rel="stylesheet" href="/theme/legend.css" type="text/css"/>';
echo '<link rel="stylesheet" href="/theme/ref-ui.css" type="text/css"/>';
echo '<link rel="stylesheet" href="/theme/battle-layout.css" type="text/css"/>';
echo '<script src="/theme/item-icon-catalog.js"></script><script src="/theme/item-icons.js"></script>';
if (!empty($headmod) && $headmod === 'chat') { echo '<link rel="stylesheet" href="/theme/chat-live.css?v=2" type="text/css"/><script src="/theme/chat-bbcode.js?v=1" defer></script>'; }
if (!empty($headmod) && $headmod === 'scroll') { echo '<link rel="stylesheet" href="/theme/scroll-confirm.css" type="text/css"/>'; }
if (!empty($headmod) && $headmod === 'bank') { echo '<link rel="stylesheet" href="/theme/bank-deposit.css" type="text/css"/>'; }
if (!empty($headmod) && in_array($headmod, array('clanroom','fish'), true)) { echo '<link rel="stylesheet" href="/theme/clan-fish.css" type="text/css"/>'; }
if (!empty($headmod) && $headmod === 'account_register') { echo '<link rel="stylesheet" href="/theme/register-gate.css" type="text/css"/>'; }
/*------------------------------------------------------------------------------------------------------*/




/* Раньше здесь фоновая картинка подключалась тегом <script src="...gif">.
   Браузер останавливает разбор страницы, пока не скачает скрипт, а это
   вообще не скрипт - пустая задержка на каждой странице. Убрано. */
$body_class = (!empty($headmod) && $headmod == 'gorod') ? 'city-page' : ((!empty($headmod) && $headmod === 'account_register') ? 'account-register-page' : '');
$battle_script = isset($_SERVER['SCRIPT_NAME']) ? basename($_SERVER['SCRIPT_NAME']) : '';
if (in_array($battle_script, array('battle.php', 'arena_fight.php', 'fight.php', 'combat.php'), true) || !empty($battle_view)) $body_class .= ' battle-page';
echo "\n" . '</head><body' . ($body_class !== '' ? ' class="'.trim($body_class).'"' : '') . '>';
/* Рамка страницы. Здесь было две поломки разметки, из-за которых
   таблицу перекашивало в любом браузере:
     1) перед таблицей стоял бесхозный <td> вне всякой таблицы;
     2) у открывающего <table ...> не было закрывающей скобки, и
        следующая строка <tr> уезжала к нему в атрибуты.
   Теперь таблица открыта правильно, строки закрыты. */
/* Полоса с названием сайта сверху убрана: она занимала 48 точек на
   каждой странице и ничего не делала. Рамка страницы начинается
   сразу с игрового поля. */
echo '
<table class="game-frame" width="100%" border="0" cellpadding="0" cellspacing="0">
<tr>
<td width="19" class="l">&nbsp;</td>
<td class="centertd">';
///////////////////
}
///получаем положение
?>