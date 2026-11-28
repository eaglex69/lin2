<?php
defined('PROTECTOR') or die('Error: restricted access');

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

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo "\n" . '<!DOCTYPE html PUBLIC "-//WAPFORUM//DTD XHTML Mobile 1.0//EN" "http://www.wapforum.org/DTD/xhtml-mobile10.dtd">';
echo "\n" . '<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="ru">';
echo "\n" . "<head><meta http-equiv='content-type' content='application/xhtml+xml; charset=utf-8'/>
<meta name='google-site-verification' content='SLDULLi_vnVsXEtqnTJY2D_WJLeyyIEpEv3ij-WF-OY' />
<meta name='google-site-verification' content='bp9g83Rt2lovVNjvxSP27NrFKSPOftVsi_FRmkyjuWQ' />
<meta name='yandex-verification' content='53feb7d73bbd3a08' />
";
echo "\n" . '
<meta name="keywords" content="
LIN2.LOL,lin2.lol,мрачные миры,онлайн,игра,lineage,wap,бесплатно,играть,линейдж 2 онлайн,l2 ОНЛАЙН,битвы,атака,бои,осады,la2,warriors,mmorpg,l2,онлайн lineage 2,онлайн игра,грэн каин,Lineage,lineage,хит игра
" />
<meta name="description" content="
Мрачные миры (LIN2.LOL) — браузерная онлайн-RPG с атмосферным тёмным фэнтези оформлением, осадами замков, кланами, мировым боссом, ареной PvP, ремёслами и знакомыми классами героев!
" /><title>'.(!empty($log) ? htmlspecialchars((string)$log, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8').' | LIN2.LOL' : 'Мрачные миры | LIN2.LOL').'</title>';


/*опции настройка тем. Если есть, то выбранную включаем, нету, стандарт*/

$user_opt = mysql_fetch_array(mysql_query("SELECT theme FROM `options` where `usr`='$log' LIMIT 1"));
if (empty($user_opt['theme'])){$style = 'osn';}else{$style = $user_opt['theme'];}
echo "\n" . '<link rel="stylesheet" href="/theme/'.$style.'.css" type="text/css" />';
echo "\n" . '<link rel="stylesheet" href="/theme/osn.css" type="text/css" />';
/* fantasy theme: theme/fantasy.css goes LAST (it overrides osn.css), ajax.js = page changes without reloads,
   battle.js = animated battle screen. */
include_once dirname(__FILE__) . '/lin2_ui.php';
include_once dirname(__FILE__) . '/world_boss.php';
echo "\n" . '<meta name="viewport" content="width=device-width, initial-scale=1" />';
echo "\n" . '<link rel="stylesheet" href="' . lin2_ui_asset('fantasy.css') . '" type="text/css" />';
echo "\n" . '<script type="text/javascript" src="' . lin2_ui_asset('ajax.js') . '" defer="defer"></script>';
echo "\n" . '<script type="text/javascript" src="' . lin2_ui_asset('battle.js') . '" defer="defer"></script>';
echo "\n" . '<script type="text/javascript" src="' . lin2_ui_asset('blocks.js') . '" defer="defer"></script>';
echo "\n" . '<script type="text/javascript" src="' . lin2_ui_asset('wb_notify.js') . '" defer="defer"></script>';
/*------------------------------------------------------------------------------------------------------*/




echo "\n" . '</head><body>';
/* frame of every page: dark window, copper title bar with the title of the page, one table cell for the content.
   The title is the page's own $textl ('Магазин', 'Инвентарь' ...); «LIN2.LOL» when a page has none.
   The small square cross (top right) leads to the main menu; the menu itself and the guest pages do not need it.
   The single-cell table is deliberate: the old pages print stray </div> tags and a table cell keeps them from
   closing the frame. inc/nogi.php closes it. */
$lx_title = isset($textl) ? trim((string)$textl) : '';
if ($lx_title === '') {
    $lx_ribbon = 'LIN2.<i>LOL</i>';
    $lx_size = '';
} else {
    $lx_ribbon = htmlspecialchars($lx_title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $lx_len = function_exists('mb_strlen') ? mb_strlen($lx_title, 'UTF-8') : strlen($lx_title);
    $lx_size = $lx_len > 22 ? ' xs' : ($lx_len > 14 ? ' s' : '');
}
$lx_script = isset($_SERVER['SCRIPT_NAME']) ? basename((string)$_SERVER['SCRIPT_NAME']) : '';
$lx_is_splash = (empty($user_id) && $lx_script === 'index.php' && empty($_GET['mod']));
$lx_close = (!empty($user_id) && $lx_script !== 'index.php' && $lx_script !== 'main.php')
    ? '<a class="lx-x" href="/?" title="В меню"></a>' : '';
$lx_mail = '';
if (!empty($user_id) && !empty($log)) {
    $lx_log_esc = mysql_real_escape_string((string)$log);
    $lx_mr_p = (int)mysql_result(mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$lx_log_esc' AND `user_from` != 'Система' AND `user_from` != 'Рассылка от администрации' AND `read` = '1'"), 0);
    $lx_mr_r = (int)mysql_result(mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$lx_log_esc' AND `user_from` = 'Рассылка от администрации' AND `read` = '1'"), 0);
    $lx_mr_s = (int)mysql_result(mysql_query("SELECT COUNT(*) FROM `msg_r` WHERE `user_to` = '$lx_log_esc' AND `user_from` = 'Система' AND `read` = '1'"), 0);
    $lx_mr_tot = $lx_mr_p + $lx_mr_r + $lx_mr_s;
    $lx_mr_href = '/msg.php?mod=read';
    if ($lx_mr_p === 0 && $lx_mr_r > 0) {
        $lx_mr_href = '/msg.php?mod=ras';
    } elseif ($lx_mr_p === 0 && $lx_mr_s > 0) {
        $lx_mr_href = '/msg.php?mod=sys';
    }
    $lx_mr_badge = $lx_mr_tot > 0 ? '<i class="bd">' . ($lx_mr_tot > 99 ? '99+' : $lx_mr_tot) . '</i>' : '';
    $lx_mail = '<a class="lx-mail" href="' . $lx_mr_href . '" title="Почта' . ($lx_mr_tot > 0 ? ' (+' . $lx_mr_tot . ')' : '') . '">' . $lx_mr_badge . '</a>';
}
$lx_wb_alert = lin2_wb_top_alert_html($user_id, $lx_script);
echo '
<div class="lx-app' . ($lx_is_splash ? ' lx-guest-splash' : '') . '" id="lx-app">
<div class="lx-banner-wrap">' . $lx_mail . '<div class="lx-banner' . $lx_size . '"><b>' . $lx_ribbon . '</b></div></div>' . $lx_close . $lx_wb_alert . '
<table class="lx-frame" cellspacing="0" cellpadding="0"><tr><td class="centertd">';
///////////////////
}
///получаем положение
?>