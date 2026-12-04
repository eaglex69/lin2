<?php
/**
 * Разгон базы: добавляет недостающие индексы.
 *
 * Почему это нужно. Движок на каждой странице выполняет около полутора
 * сотен запросов, и большая их часть ищет строку по имени игрока
 * (WHERE usr = '...'). В исходной базе индекс есть только на id, так что
 * каждый такой запрос читает таблицу целиком. На живой базе это и даёт
 * многосекундные паузы при открытии страниц.
 *
 * Скрипт идемпотентный: существующие индексы не трогает, запускать можно
 * сколько угодно раз. После выполнения файл удалите.
 */

define('PROTECTOR', 1);
@set_time_limit(0);

include('inc/path.php');
include($path.'inc/db.php');

header('Content-Type: text/html; charset=utf-8');

$INDEXES = array(
    array('users', 'ix_users_usr', array('usr')),
    array('users', 'ix_users_account', array('account')),
    array('users', 'ix_users_clan', array('clan')),
    array('item', 'ix_item_usr_image', array('usr', 'image')),
    array('item', 'ix_item_usr_tip', array('usr', 'tip')),
    array('res', 'ix_res_usr_lat_name', array('usr', 'lat_name')),
    array('clan', 'ix_clan_lider', array('lider')),
    array('clan', 'ix_clan_name', array('name')),
    array('mag', 'ix_mag_usr_tip', array('usr', 'tip')),
    array('pit', 'ix_pit_usr_status', array('usr', 'status')),
    array('pit', 'ix_pit_lord', array('lord')),
    array('pit_item', 'ix_pit_item_usr_image', array('usr', 'image')),
    array('pit_item', 'ix_pit_item_pit', array('pit')),
    array('mesto', 'ix_mesto_usr', array('usr')),
    array('mesto', 'ix_mesto_place', array('place')),
    array('msg_r', 'ix_msg_r_user_to_read', array('user_to', 'read')),
    array('msg_r', 'ix_msg_r_user_from', array('user_from')),
    array('msg_i', 'ix_msg_i_user_from', array('user_from')),
    array('msg_i', 'ix_msg_i_user_to', array('user_to')),
    array('msg_users', 'ix_msg_users_usr', array('usr')),
    array('msg_ignor', 'ix_msg_ignor_usr_contact', array('usr', 'contact')),
    array('bazar', 'ix_bazar_city_baz_tip', array('city', 'baz_tip')),
    array('bazar', 'ix_bazar_usr', array('usr')),
    array('bazar_vip', 'ix_bazar_vip_city_baz_tip', array('city', 'baz_tip')),
    array('bazar_vip', 'ix_bazar_vip_usr', array('usr')),
    array('bazar_wmr', 'ix_bazar_wmr_usr', array('usr')),
    array('bazar_col', 'ix_bazar_col_usr', array('usr')),
    array('color_akk', 'ix_color_akk_usr', array('usr')),
    array('options', 'ix_options_usr', array('usr')),
    array('zamok', 'ix_zamok_city', array('city')),
    array('zamok', 'ix_zamok_clan', array('clan')),
    array('shop_mag', 'ix_shop_mag_klas_storona_prof', array('klas', 'storona', 'prof')),
    array('paty', 'ix_paty_usr', array('usr')),
    array('paty', 'ix_paty_usr2', array('usr2')),
    array('baf', 'ix_baf_usr', array('usr')),
    array('baf_log', 'ix_baf_log_usr', array('usr')),
    array('soulshots', 'ix_soulshots_usr_nlvl', array('usr', 'nlvl')),
    array('tmp', 'ix_tmp_usr', array('usr')),
    array('vip', 'ix_vip_usr', array('usr')),
    array('log', 'ix_log_usr_place', array('usr', 'place')),
    array('anti_pk', 'ix_anti_pk_usr', array('usr')),
    array('invite', 'ix_invite_usr', array('usr')),
    array('smert', 'ix_smert_usr_life', array('usr', 'life')),
    array('arena', 'ix_arena_usr', array('usr')),
    array('kraft', 'ix_kraft_usr', array('usr')),
    array('pk', 'ix_pk_usr', array('usr')),
    array('gifts', 'ix_gifts_id_user', array('id_user')),
    array('bank', 'ix_bank_usr', array('usr')),
    array('blog', 'ix_blog_nick', array('nick')),
    array('fish', 'ix_fish_usr', array('usr')),
    array('fish_log', 'ix_fish_log_usr', array('usr')),
    array('fish_log_w', 'ix_fish_log_w_usr', array('usr')),
    array('kill_mob', 'ix_kill_mob_usr', array('usr')),
    array('regenerator', 'ix_regenerator_usr', array('usr')),
    array('zamuj', 'ix_zamuj_usr', array('usr')),
    array('ya_zamujem', 'ix_ya_zamujem_usr', array('usr')),
    array('tmp_zamok', 'ix_tmp_zamok_usr', array('usr')),
    array('job_fish', 'ix_job_fish_usr', array('usr')),
    array('job_mob', 'ix_job_mob_usr', array('usr')),
    array('job_pvp', 'ix_job_pvp_usr', array('usr')),
    array('ban', 'ix_ban_usr', array('usr')),
    array('ban', 'ix_ban_ban_time', array('ban_time')),
    array('chat_otv', 'ix_chat_otv_usr', array('usr')),
    array('sklad', 'ix_sklad_usr', array('usr')),
    array('sklad_clan', 'ix_sklad_clan_clan', array('clan')),
    array('userquests', 'ix_userquests_usr_status', array('usr', 'status')),
    array('user_kill', 'ix_user_kill_usr_quest', array('usr', 'quest')),
    array('online_time', 'ix_online_time_usr', array('usr')),
    array('account', 'ix_account_nick', array('nick')),
    array('guards', 'ix_guards_city', array('city')),
    array('mobs', 'ix_mobs_okra', array('okra')),
    array('profa', 'ix_profa_name', array('name')),
    array('anketa', 'ix_anketa_nik', array('nik')),
    array('tiket_tm', 'ix_tiket_tm_avtor', array('avtor')),
    array('tiket_m', 'ix_tiket_m_id_tm', array('id_tm')),
    array('blog_kom', 'ix_blog_kom_id_tm', array('id_tm')),
    array('gallery_kom', 'ix_gallery_kom_id_tm', array('id_tm')),
    array('news_kom', 'ix_news_kom_id_tm', array('id_tm')),
    array('teh_news_kom', 'ix_teh_news_kom_id_tm', array('id_tm')),
    array('moder_event_kom', 'ix_moder_event_kom_id_tm', array('id_tm')),
    array('eve_mob', 'ix_eve_mob_usr', array('usr')),
    array('eve_mob_w', 'ix_eve_mob_w_usr', array('usr')),
    array('eve_pk', 'ix_eve_pk_usr', array('usr')),
    array('eve_pk_w', 'ix_eve_pk_w_usr', array('usr')),
    array('eve_ny', 'ix_eve_ny_usr', array('usr')),
    array('ref', 'ix_ref_usr', array('usr')),
    array('ref', 'ix_ref_ref', array('ref')),
    array('sell_res', 'ix_sell_res_city_pers_id', array('city', 'pers_id')),
    array('clanwar', 'ix_clanwar_clan', array('clan')),
    array('okra', 'ix_okra_gorod', array('gorod')),
    array('vhod', 'ix_vhod_usr', array('usr')),
    array('rekc', 'ix_rekc_kogo', array('kogo')),
    array('rekc', 'ix_rekc_kto', array('kto')),
    array('tchat', 'ix_tchat_nick', array('nick')),
    array('adm_chat', 'ix_adm_chat_nick', array('nick')),
    array('komentarai', 'ix_komentarai_nick', array('nick')),
    array('zakaz_col_wm', 'ix_zakaz_col_wm_usr', array('usr')),
    array('mdrop', 'ix_mdrop_lat_name', array('lat_name')),

    /* Горячие места, найденные при разборе медленных страниц.
       Лог боя читается на каждый удар и сортируется по id; чистка
       мобов и боёв идёт по status/hp и по времени; откаты умений
       выбираются по времени. Без этих индексов база каждый раз
       перебирает таблицы целиком. */
    array('log', 'ix_log_usr_place_id', array('usr', 'place', 'id')),
    array('mag', 'ix_mag_usr_time', array('usr', 'time')),
    array('mobs', 'ix_mobs_status_hp', array('status', 'hp')),
    array('mobs', 'ix_mobs_okra_status', array('okra', 'status')),
    array('tmp', 'ix_tmp_mob', array('mob')),
    array('tmp', 'ix_tmp_ltime', array('ltime')),
    array('vip', 'ix_vip_time', array('time')),
    array('anti_pk', 'ix_anti_pk_time', array('time')),
    array('job_mob', 'ix_job_mob_data', array('data')),
    array('job_fish', 'ix_job_fish_data', array('data')),
    array('job_pvp', 'ix_job_pvp_data', array('data')),
    array('job_col', 'ix_job_col_data', array('data')),
    array('paty', 'ix_paty_act', array('act', 'act2')),
    array('item', 'ix_item_time', array('time')),
    array('shop', 'ix_shop_tip', array('tip')),
    array('shop', 'ix_shop_nlvl', array('nlvl')),
    array('shop_lux', 'ix_shop_lux_tip', array('tip')),
    array('shop_vip', 'ix_shop_vip_tip', array('tip')),
    array('shop_gold', 'ix_shop_gold_tip', array('tip')),
    array('shop_gold', 'ix_shop_gold_nlvl', array('nlvl')),
);

echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8"/>';
echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>';
echo '<title>Разгон базы</title><style>';
echo 'body{background:#1a1a17;color:#efe6cf;font:13px Tahoma,sans-serif;max-width:720px;margin:0 auto;padding:16px}';
echo 'h1{color:#e9c877;font-size:18px}.ok{color:#79d45f}.skip{color:#b8ae95}.err{color:#f0705f}';
echo 'table{width:100%;border-collapse:collapse}td{padding:3px 6px;border-bottom:1px solid #332f27}';
echo '</style><link rel="stylesheet" href="/theme/legend.css"></head><body class="utility-page"><h1>Разгон базы: индексы</h1><table>';

$added = 0; $exists = 0; $failed = 0; $absent = 0;

/* какие таблицы вообще есть */
$tables = array();
$rt = mysql_query("SHOW TABLES");
while ($r = mysql_fetch_array($rt)) { $tables[strtolower($r[0])] = true; }

/* ------------------------------------------------------------------
   Тема оформления. Раньше их было четыре, и колонка options.theme
   объявлена как varchar(5) - длинные названия сохранялись обрезанными
   ('emerald' -> 'emera'), файла theme/emera.css нет, и страницы
   грузились вообще без оформления. Сейчас тема в движке одна, поэтому
   колонку расширяем и всем проставляем её.
   ------------------------------------------------------------------ */
if (isset($tables['options'])) {
    $shirina = 0;
    $rc = mysql_query("SHOW COLUMNS FROM `options` LIKE 'theme'");
    if ($rc && ($c = mysql_fetch_assoc($rc))) {
        if (preg_match('/\((\d+)\)/', $c['Type'], $mm)) { $shirina = (int)$mm[1]; }
    }
    if ($shirina < 16) {
        mysql_query("ALTER TABLE `options` MODIFY `theme` varchar(16) NOT NULL DEFAULT 'emerald'");
    }
    if (mysql_query("UPDATE `options` SET `theme` = 'emerald' WHERE `theme` != 'emerald'")) {
        echo '<tr><td class="ok">оформление</td><td class="ok">тема одна на всех — переведено игроков: '
            . intval(mysql_affected_rows()) . '</td></tr>';
    } else {
        echo '<tr><td class="err">оформление</td><td class="err">'.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* ------------------------------------------------------------------
   Отметка о прочитанных вестях. В users появилась колонка newsid - id
   последней новости, которую игрок открывал. По ней шапка показывает
   красный счётчик новых вестей, а страница вестей - пометку "новое".

   Всем, кто уже играет, сразу проставляем последнюю новость: иначе в
   день обновления каждый получит счётчик на весь архив новостей.
   ------------------------------------------------------------------ */
if (isset($tables['users'])) {
    $est = false;
    $rc = mysql_query("SHOW COLUMNS FROM `users` LIKE 'newsid'");
    if ($rc && mysql_num_rows($rc) > 0) { $est = true; }

    if ($est) {
        echo '<tr><td class="skip">users</td><td class="skip">отметка о вестях (newsid) — уже есть</td></tr>';
    } elseif (mysql_query("ALTER TABLE `users` ADD `newsid` int(11) NOT NULL DEFAULT '0'")) {
        $posled = 0;
        if (isset($tables['news'])) {
            $rn = mysql_query("SELECT MAX(`id`) FROM `news`");
            if ($rn) { $posled = intval(mysql_result($rn, 0)); }
        }
        if ($posled > 0) {
            mysql_query("UPDATE `users` SET `newsid` = '".$posled."'");
        }
        echo '<tr><td class="ok">users</td><td class="ok">+ отметка о вестях (newsid), всем проставлена новость №'
            . $posled . '</td></tr>';
    } else {
        echo '<tr><td class="err">users</td><td class="err">newsid — '.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* ------------------------------------------------------------------
   Таблица схем. Код схем в игре был с самого начала (в инвентаре и в
   карточке победы), а таблицы для них в базе не было - поэтому второй
   вид ремесла не работал. Заводим её здесь, чтобы не трогать установку.
   ------------------------------------------------------------------ */
if (isset($tables['shems'])) {
    echo '<tr><td class="skip">shems</td><td class="skip">таблица схем — уже есть</td></tr>';
} elseif (mysql_query("CREATE TABLE IF NOT EXISTS `shems` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `usr` varchar(32) NOT NULL DEFAULT '',
        `idd` int(11) NOT NULL DEFAULT '0',
        `name` varchar(64) NOT NULL DEFAULT '',
        `lat_name` varchar(64) NOT NULL DEFAULT '',
        `tip` varchar(25) NOT NULL DEFAULT '',
        `ruka` varchar(35) NOT NULL DEFAULT '',
        `klas` varchar(16) NOT NULL DEFAULT 'not',
        `nlvl` int(11) NOT NULL DEFAULT '0',
        `patt` int(11) NOT NULL DEFAULT '0',
        `matt` int(11) NOT NULL DEFAULT '0',
        `pdef` int(11) NOT NULL DEFAULT '0',
        `mdef` int(11) NOT NULL DEFAULT '0',
        `soul` int(11) NOT NULL DEFAULT '0',
        `spirit` int(11) NOT NULL DEFAULT '0',
        `time` int(11) NOT NULL DEFAULT '0',
        `cena` int(11) NOT NULL DEFAULT '0',
        `scena` int(11) NOT NULL DEFAULT '0',
        `nead_res` varchar(255) NOT NULL DEFAULT '',
        `kol` int(11) NOT NULL DEFAULT '1',
        `unknow` tinyint(1) NOT NULL DEFAULT '0',
        PRIMARY KEY (`id`),
        KEY `usr` (`usr`),
        KEY `usr_idd` (`usr`,`idd`)
    ) ENGINE=MyISAM DEFAULT CHARSET=utf8")) {
    echo '<tr><td class="ok">shems</td><td class="ok">таблица схем — создана</td></tr>';
} else {
    echo '<tr><td class="err">shems</td><td class="err">'.htmlspecialchars(mysql_error()).'</td></tr>';
}

/* ------------------------------------------------------------------
   Умения гномьих профессий. В базе их почти не было: у Кузнеца одно,
   у Кладоискателя и Мастера - ни одного, поэтому верхние ступени
   гномьей ветки ничего не давали. Досыпаем недостающие строки теми же
   кривыми, что у равных по ступени умений других рас. Названия взяты
   из уже существующих - значит, картинка pic/skils для них есть.
   ------------------------------------------------------------------ */
if (isset($tables['shop_mag'])) {
    $gnom_skily = array(
    array('Warsmith', 'Crush of Doom', 'Crush_of_Doom_ws', 'atack', 'ydar',
          '490|679|788|824|963|1100|1240|1300|1410|1610|2010|2210|2460|2590|2770|3090|3480|4020',
          '41|45|50|54|59|64|70|75|81|88|94|101|109|116|124|132|141|149',
          '0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0', '0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0', '0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0|0',
          '4580|5870|6970|7540|9450|9990|10580|114800|125500|138300|142900|159900|163200|169100|175500|182000|199800|222300',
          '40|42|44|46|48|50|52|54|56|58|60|62|64|66|68|70|72|74', '40', 18),
    array('Fortune Seeker', 'Double attack', 'Double_attack_fs', 'atack', 'rap',
          '5210|5920|7720|15250|21860',
          '183|211|247|287|372',
          '0|0|0|0|0', '0|0|0|0|0', '0|0|0|0|0',
          '12000000|15000000|15000000|15000000|15000000',
          '76|80|85|90|101', '76', 5),
    array('Fortune Seeker', 'Sand Bomb', 'Sand_Bomb_fs', 'atack', '',
          '3650|4140|5400|10680|15300',
          '128|148|173|201|260',
          '0|0|0|0|0', '0|0|0|0|0', '0|0|0|0|0',
          '8000000|10000000|10000000|10000000|10000000',
          '76|80|85|90|101', '76', 5),
    array('Maestro', 'Shield Stun Max', 'Shield_Stun_Max_ms', 'atack', '',
          '5860|6660|8690|17160|24600',
          '206|237|278|322|419',
          '0|0|0|0|0', '0|0|0|0|0', '0|0|0|0|0',
          '12000000|15000000|15000000|15000000|15000000',
          '76|80|85|90|101', '76', 5),
    array('Maestro', 'Tribunal', 'Tribunal_ms', 'hp', '',
          '900|1700',
          '175|205',
          '0|0', '976|1150', '0|0',
          '12000000|15000000',
          '76|76', '76', 2),
    );
    $dobavleno = 0; $bylo = 0; $oshibka = '';
    foreach ($gnom_skily as $sk) {
        list($prof, $name, $lat, $tip, $ruka, $uron, $mp, $hp, $plushp, $plusmp, $cena, $lv, $lvl, $lvlmax) = $sk;
        $est = mysql_query("SELECT `id` FROM `shop_mag` WHERE `storona`='gnom' AND `prof`='"
            . mysql_real_escape_string($prof) . "' AND `name`='" . mysql_real_escape_string($name) . "' LIMIT 1");
        if ($est && mysql_num_rows($est) > 0) { $bylo++; continue; }
        $zapros = "INSERT INTO `shop_mag` (`city`,`klas`,`storona`,`prof`,`name`,`lat_name`,`tip`,`ruka`,"
                . "`uron`,`mp`,`hp`,`plushp`,`plusmp`,`cena`,`lv`,`lvl`,`lvlmax`,`nead_res`) VALUES ("
                . "'fornost','fighert','gnom'"
                . ",'" . mysql_real_escape_string($prof)   . "'"
                . ",'" . mysql_real_escape_string($name)   . "'"
                . ",'" . mysql_real_escape_string($lat)    . "'"
                . ",'" . mysql_real_escape_string($tip)    . "'"
                . ",'" . mysql_real_escape_string($ruka)   . "'"
                . ",'" . mysql_real_escape_string($uron)   . "'"
                . ",'" . mysql_real_escape_string($mp)     . "'"
                . ",'" . mysql_real_escape_string($hp)     . "'"
                . ",'" . mysql_real_escape_string($plushp) . "'"
                . ",'" . mysql_real_escape_string($plusmp) . "'"
                . ",'" . mysql_real_escape_string($cena)   . "'"
                . ",'" . mysql_real_escape_string($lv)     . "'"
                . ",'" . mysql_real_escape_string($lvl)    . "'"
                . ", " . intval($lvlmax) . ", 'net')";
        if (mysql_query($zapros)) { $dobavleno++; }
        else { $oshibka = mysql_error(); }
    }
    if ($oshibka != '') {
        echo '<tr><td class="err">shop_mag</td><td class="err">умения гномов — '.htmlspecialchars($oshibka).'</td></tr>';
    } else {
        echo '<tr><td class="ok">shop_mag</td><td class="ok">умения гномьих профессий — добавлено: '
            . intval($dobavleno) . ', уже было: ' . intval($bylo) . '</td></tr>';
    }
}

/* ------------------------------------------------------------------
   БАЛАНС. Разбор 28.11.2026 показал три перекоса:
   1) до 50 уровня хватало двух убийств на уровень, а после 78 нужно
      было по полторы тысячи - таблица уровней переписана ровно;
   2) в таблице монстров лежали строки с уровнем 300 и 1448, опытом в
      четыре миллиарда и защитой в три миллиона - они ограничены;
   3) подарочные шлемы за ресет давали по 3 000 000 и 10 000 000 ко
      всем статам - урезаны до 120 и 250, у тех, кто уже носит, лишнее
      снимается с персонажа.
   ------------------------------------------------------------------ */

/* 1. Ровная кривая уровней: 5 000 убийств до 76 и 10 000 до 85,
      без провалов и стен. */
if (isset($tables['lvl'])) {
    mysql_query("DELETE FROM `lvl`");
    if (mysql_query("INSERT INTO `lvl` (`lvl`,`exp`) VALUES (0,99),(1,198),(2,543),(3,1376),(4,2996),(5,5726),(6,10726),(7,19416),(8,33316),(9,54616),(10,85416),(11,128916),(12,188116),(13,266616),(14,367616),(15,496616),(16,658616),(17,860616),(18,1109616),(19,1412616),(20,1779616),(21,2220616),(22,2747616),(23,3371616),(24,4156616),(25,5073616),(26,6243616),(27,7683616),(28,9333616),(29,11133616),(30,13183616),(31,15353616),(32,17673616),(33,20303616),(34,23253616),(35,27873616),(36,33833616),(37,40403616),(38,47633616),(39,55603616),(40,63573616),(41,71543616),(42,80293616),(43,89883616),(44,100383616),(45,111883616),(46,124383616),(47,138483616),(48,156483616),(49,175883616),(50,196183616),(51,218083616),(52,239983616),(53,261883616),(54,283783616),(55,308783616),(56,335583616),(57,367283616),(58,401183616),(59,435383616),(60,469583616),(61,515483616),(62,561383616),(63,609083616),(64,659783616),(65,715083616),(66,770383616),(67,825683616),(68,880983616),(69,937583616),(70,1019883616),(71,1106383616),(72,1200183616),(73,1300183616),(74,1418183616),(75,1536183616),(76,1686183616),(77,1902183616),(78,2204183616),(79,2618183616),(80,3085183616),(81,3666183616),(82,4304183616),(83,5109183616),(84,6032183616),(85,7222183616),(86,8532183616),(87,9982183616),(88,11562183616),(89,13292183616),(90,15172183616),(91,17212183616),(92,19422183616),(93,21802183616),(94,24362183616),(95,27102183616),(96,30042183616),(97,33182183616),(98,36522183616),(99,40082183616),(100,43862183616),(101,47882183616),(102,52142183616),(103,56652183616),(104,61412183616),(105,66442183616),(106,71752183616),(107,77342183616),(108,83222183616),(109,89412183616),(110,95912183616),(111,102732183616),(112,109882183616),(113,117372183616),(114,125222183616),(115,133432183616),(116,142012183616),(117,150982183616),(118,160342183616),(119,170112183616),(120,180312183616),(121,190912183616),(122,202012183616),(123,213512183616),(124,225512183616),(125,237912183616),(126,250812183616),(127,264212183616),(128,278112183616),(129,292612183616),(130,307612183616),(131,323212183616),(132,339312183616),(133,356012183616),(134,373312183616),(135,391212183616),(136,409712183616),(137,428912183616),(138,448712183616),(139,469212183616),(140,490412183616),(141,512312183616),(142,534912183616),(143,558212183616),(144,582212183616),(145,607012183616),(146,632612183616),(147,659012183616),(148,686212183616),(149,714212183616),(150,743012183616),(151,772712183616),(152,803312183616),(153,834812183616),(154,867212183616),(155,900512183616),(156,934712183616),(157,969912183616),(158,1006112183616),(159,1043312183616),(160,1081512183616),(161,1120712183616),(162,1161012183616),(163,1202412183616),(164,1244912183616),(165,1288512183616),(166,1333212183616),(167,1379112183616),(168,1426212183616),(169,1474512183616),(170,1524012183616),(171,1574712183616),(172,1626712183616),(173,1680012183616),(174,1734612183616),(175,1790512183616),(176,1847812183616),(177,1906412183616),(178,1966412183616),(179,2027912183616),(180,2090812183616),(181,2155212183616),(182,2221112183616),(183,2288512183616),(184,2357412183616),(185,2427912183616),(186,2500012183616),(187,2573712183616),(188,2649012183616),(189,2726012183616),(190,2804712183616),(191,2885112183616),(192,2967212183616),(193,3051112183616),(194,3136812183616),(195,3224312183616),(196,3313612183616),(197,3404812183616),(198,3497912183616),(199,3592912183616),(200,3689912183616)")) {
        echo '<tr><td class="ok">lvl</td><td class="ok">кривая опыта выровнена — 201 уровень</td></tr>';
    } else {
        echo '<tr><td class="err">lvl</td><td class="err">'.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* 2. Ограничения для монстров. Уровень не выше 85, атака и защита не
      выше 15 за уровень, здоровье не выше 6 000 за уровень, а опыт и
      деньги - не выше своей доли от уровня и здоровья. */
if (isset($tables['mobs'])) {
    $pravki = array(
        'уровень выше 85'      => "UPDATE `mobs` SET `lvl` = 85 WHERE `lvl` > 85",
        'атака'                => "UPDATE `mobs` SET `patt` = GREATEST(1,`lvl`)*15 WHERE `patt` > GREATEST(1,`lvl`)*15",
        /* Защиту считаем от того, что игрок реально может собрать: лучшее
           оружие в лавке даёт 614 атаки, а рамка 15 за уровень разрешала
           мобу 1275 - удар уходил ровно в ноль, и моб был бессмертен.
           4 за уровень совпадает с авторской медианой полосы 76-80. */
        'защита'               => "UPDATE `mobs` SET `pdef` = GREATEST(1,`lvl`)*4 WHERE `pdef` > GREATEST(1,`lvl`)*4",
        /* Магические атака и защита раньше не ограничивались вообще: у мобов
           81-85 уровня mdef доходил до 30 000 при лучшем посохе на 286. */
        'магическая атака'     => "UPDATE `mobs` SET `matt` = GREATEST(1,`lvl`)*15 WHERE `matt` > GREATEST(1,`lvl`)*15",
        'магическая защита'    => "UPDATE `mobs` SET `mdef` = GREATEST(1,`lvl`)*4 WHERE `mdef` > GREATEST(1,`lvl`)*4",
        /* Потолок 6000 за уровень ничем не подкреплён: вся верхняя полоса
           стояла ровно на нём (510 000 здоровья), это 3 300 ударов на одного
           моба. Новая рамка снята с самой же авторской кривой медиан. */
        'запас здоровья'       => "UPDATE `mobs` SET `hpall` = FLOOR(3*POW(GREATEST(1,`lvl`),1.875)) WHERE `hpall` > FLOOR(3*POW(GREATEST(1,`lvl`),1.875))",
        'текущее здоровье'     => "UPDATE `mobs` SET `hp` = `hpall` WHERE `hp` > `hpall`",
        'опыт'                 => "UPDATE `mobs` SET `exp` = GREATEST(FLOOR(40*POW(GREATEST(1,`lvl`),1.5)), FLOOR(`hpall`/3))
                                   WHERE `exp` > GREATEST(FLOOR(40*POW(GREATEST(1,`lvl`),1.5)), FLOOR(`hpall`/3))",
        'деньги'               => "UPDATE `mobs` SET `money` = GREATEST(FLOOR(35*POW(GREATEST(1,`lvl`),1.5)), FLOOR(`hpall`/4))
                                   WHERE `money` > GREATEST(FLOOR(35*POW(GREATEST(1,`lvl`),1.5)), FLOOR(`hpall`/4))",
    );
    foreach ($pravki as $chto => $zapros) {
        if (mysql_query($zapros)) {
            $skolko = mysql_affected_rows();
            echo '<tr><td class="ok">mobs</td><td class="ok">'.htmlspecialchars($chto).' — поправлено строк: '.intval($skolko).'</td></tr>';
        } else {
            echo '<tr><td class="err">mobs</td><td class="err">'.htmlspecialchars($chto).' — '.htmlspecialchars(mysql_error()).'</td></tr>';
        }
    }
}

/* 2a. Именованные монстры с нулевым уровнем. Такой моб давал опыт как
       первоуровневый, хотя здоровья у него было на тридцатый. Уровень
       восстанавливаем по запасу здоровья. */
if (isset($tables['mobs'])) {
    $zapros = "UPDATE `mobs` SET `lvl` = GREATEST(1, LEAST(85, FLOOR(POW(`hpall`/12, 0.6667))))
               WHERE `lvl` <= 0 AND `hpall` > 0 AND `name` <> ''";
    if (mysql_query($zapros)) {
        echo '<tr><td class="ok">mobs</td><td class="ok">нулевой уровень — поправлено строк: '.intval(mysql_affected_rows()).'</td></tr>';
    } else {
        echo '<tr><td class="err">mobs</td><td class="err">нулевой уровень — '.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* 2b. Замковая стража. Раньше fight.php платил за неё плоскую сумму, и
       она не зависела от уровня бойца. Теперь награда считается так же,
       как за моба (exp*уровень), поэтому сами значения в таблице надо
       опустить до нормального уровня - иначе за стража давали бы по
       17 миллионов опыта. */
if (isset($tables['guards'])) {
    $pravki = array(
        'опыт'   => "UPDATE `guards` SET `exp` = 50000 WHERE `exp` > 50000",
        'деньги' => "UPDATE `guards` SET `money` = 4500 WHERE `money` > 4500",
    );
    foreach ($pravki as $chto => $zapros) {
        if (mysql_query($zapros)) {
            echo '<tr><td class="ok">guards</td><td class="ok">'.htmlspecialchars($chto).' — поправлено строк: '.intval(mysql_affected_rows()).'</td></tr>';
        } else {
            echo '<tr><td class="err">guards</td><td class="err">'.htmlspecialchars($chto).' — '.htmlspecialchars(mysql_error()).'</td></tr>';
        }
    }
}

/* 2c. Вещи лавки без цены. Две S-вещи (Arcana Mace, Necklace of Valakas)
       лежали с нулевой ценой и нулевыми характеристиками - их забирали
       даром. Проставляем цену и статы по соседям своего грейда. */
if (isset($tables['shop'])) {
    $pravki = array(
        "UPDATE `shop` SET `cena` = 48800000, `patt` = 245, `matt` = 162, `tip2` = 'ydar', `soul` = 1, `spirit` = 1
         WHERE `name` = 'Arcana Mace' AND `cena` <= 0",
        "UPDATE `shop` SET `cena` = 11840000, `mdef` = 120 WHERE `name` = 'Necklace of Valakas' AND `cena` <= 0",
    );
    $vsego = 0;
    foreach ($pravki as $zapros) {
        if (mysql_query($zapros)) { $vsego += mysql_affected_rows(); }
    }
    echo '<tr><td class="ok">shop</td><td class="ok">бесплатные S-вещи — поправлено строк: '.intval($vsego).'</td></tr>';
}

/* 3. Подарочные шлемы за ресет. Сначала снимаем лишнее с тех, кто их
      носит, потом правим сами вещи. */
if (isset($tables['item']) && isset($tables['users'])) {
    $shlemy = array('Mini Empire Cirklet' => 120, 'Empire Cirklet' => 250);
    foreach ($shlemy as $imya => $norma) {
        $imya_sql = mysql_real_escape_string($imya);
        mysql_query("UPDATE `users` `u`, `item` `i`
            SET `u`.`patt` = GREATEST(1, `u`.`patt` - (`i`.`patt` - $norma)),
                `u`.`matt` = GREATEST(1, `u`.`matt` - (`i`.`matt` - $norma)),
                `u`.`pdef` = GREATEST(1, `u`.`pdef` - (`i`.`pdef` - $norma)),
                `u`.`mdef` = GREATEST(1, `u`.`mdef` - (`i`.`mdef` - $norma))
            WHERE `i`.`usr` = `u`.`usr` AND `i`.`image` = 'yes'
              AND `i`.`name` = '$imya_sql' AND `i`.`patt` > $norma");
        mysql_query("UPDATE `item` SET `patt`='$norma',`matt`='$norma',`pdef`='$norma',`mdef`='$norma'
            WHERE `name` = '$imya_sql' AND `patt` > $norma");
        $skolko = mysql_affected_rows();
        echo '<tr><td class="ok">item</td><td class="ok">'.htmlspecialchars($imya).' — урезано до '.$norma.', штук: '.intval($skolko).'</td></tr>';
    }
    /* на всякий случай: любая вещь со статом выше 10 000 - это поломка */
    foreach (array('patt','matt','pdef','mdef') as $stat) {
        mysql_query("UPDATE `users` `u`, `item` `i`
            SET `u`.`$stat` = GREATEST(1, `u`.`$stat` - (`i`.`$stat` - 1000))
            WHERE `i`.`usr` = `u`.`usr` AND `i`.`image` = 'yes' AND `i`.`$stat` > 10000");
        mysql_query("UPDATE `item` SET `$stat` = 1000 WHERE `$stat` > 10000");
        $skolko = mysql_affected_rows();
        if ($skolko > 0) {
            echo '<tr><td class="ok">item</td><td class="ok">'.$stat.' выше 10 000 — срезано у '.intval($skolko).' вещей</td></tr>';
        }
    }
}

/* 4. Две вещи в магазине с нулевой ценой и нулевыми статами. */
if (isset($tables['shop'])) {
    mysql_query("DELETE FROM `shop` WHERE `cena` <= 0 AND `patt` = 0 AND `matt` = 0 AND `pdef` = 0 AND `mdef` = 0");
    $skolko = mysql_affected_rows();
    if ($skolko > 0) {
        echo '<tr><td class="ok">shop</td><td class="ok">убрано пустых вещей: '.intval($skolko).'</td></tr>';
    }
}

/* 5. Умения. Разбор 28.11.2026 показал, что одинаковые по уровню
      умения отличались по урону втрое, цена в мане бралась с потолка
      (где-то 4 маны за 1 700 урона, где-то 5 000), а самые сильные
      удары стоили больше здоровья, чем его есть у персонажа, - то
      есть ими нельзя было ударить ни разу. Таблица умений выровнена:
      урон идёт ровной линией по уровням, мана - примерно шестнадцатая
      часть запаса, цена в здоровье не выше шести процентов, лечение -
      около трети запаса. Правки ложатся и в магазин умений, и в уже
      выученные умения игроков. */
$SKILY = array(
array('lat'=>'Power_Shot','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'49|50|51|97|99|101|141|144|147','mp'=>'9|9|9|13|13|13|19|19|19'),
array('lat'=>'Power_Strike','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'30|31|31|60|61|62|87|89|91','mp'=>'5|6|6|8|8|8|11|12|12'),
array('lat'=>'Mortal_Blow','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'52|53|54|102|105|107|150|153|156','mp'=>'9|10|10|13|14|14|20|20|20'),
array('lat'=>'Power_Smash','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|108|109|123|124|125|154|156|157|217|220|222|369|373|377','mp'=>'18|18|19|24|25|25|32|32|32|40|41|41|51|51|52','cena'=>'1200|1200|1200|2100|2100|2100|4000|4000|4000|6100|6100|6100|6100|6100|6100'),
array('lat'=>'Wild_Sweep','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|108|109|123|124|125|154|156|157|217|220|222|369|373|377','mp'=>'18|18|19|24|25|25|32|32|32|40|41|41|51|51|52','cena'=>'1200|1200|1200|2100|2100|2100|4000|4000|4000|6100|6100|6100|6100|6100|6100'),
array('lat'=>'Drain_Health','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'29|29|30|31|32|32|34|34|34|36|37|37|39|39|40|40|40|41','mp'=>'18|19|19|24|25|25|31|32|32|40|40|41|50|51|51|51|52|52','cena'=>'1200|1200|1200|2100|2100|2100|4000|4000|4000|6100|6100|6100|6100|6100|6100|6100|6100|6100','lv'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36|36|36|36'),
array('lat'=>'Power_Shot_R','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36|36|36|36','uron'=>'145|146|148|166|167|169|207|209|211|291|294|296|492|496|501|505|510|514','mp'=>'25|25|25|33|33|33|43|43|43|54|55|55|68|68|69|69|70|71'),
array('lat'=>'Mortal_Blow_R','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'145|147|148|167|169|171|210|212|214|296|300|303|503|509|514','mp'=>'25|25|25|33|33|34|43|44|44|55|56|56|69|70|71'),
array('lat'=>'Thunder_Storm','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'479|481|484|725|729|732|804|807|811|944|949|953|1210|1210|1220|1280|1280|1290|1570|1570|1580|1960|1970|2150|2160|2400|2410|2520|2530|2690|2710|3010|3020|3380|3400|3920|3930','mp'=>'40|40|40|46|46|47|53|53|53|60|60|61|68|68|68|76|77|77|85|86|86|92|93|99|99|106|106|113|114|121|121|129|129|137|137|145|146'),
array('lat'=>'Whirlwind','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'483|486|488|732|735|739|811|815|818|953|957|962|1220|1220|1230|1290|1300|1300|1580|1590|1590|1980|1990|2170|2180|2420|2430|2540|2560|2720|2730|3030|3050|3410|3430|3950|3970','mp'=>'40|41|41|47|47|47|53|54|54|61|61|61|68|69|69|77|77|78|86|86|87|93|93|100|100|107|107|114|115|122|122|130|130|138|139|147|147'),
array('lat'=>'SonicBlaster','lv0'=>'43|46|52|55|60|62|68|74','uron'=>'715|800|1200|1280|1960|2180|2720|3930','mp'=>'46|53|67|76|92|100|122|146'),
array('lat'=>'Triple_Sonic_Slash','lv0'=>'43|52|68|74','uron'=>'1180|1980|4330|6460','mp'=>'75|112|194|240','hp'=>'58|87|125|131'),
array('lat'=>'Fatal_Strike','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'558|561|563|845|849|853|936|941|945|1100|1100|1110|1410|1410|1420|1490|1500|1500|1820|1830|1840|2290|2300|2510|2520|2800|2810|2940|2950|3140|3150|3500|3520|3940|3960|4560|4580','mp'=>'47|47|47|54|54|54|62|62|62|70|70|71|79|79|80|89|89|90|99|100|100|107|108|115|116|123|124|132|132|141|141|150|151|159|160|169|170'),
array('lat'=>'Holy_Strike','lv0'=>'46|46|49|49|52|52|55|55|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'781|786|918|924|1170|1180|1240|1250|1520|1530|1910|1920|2100|2110|2350|2370|2480|2500|2660|2680|2980|3000|3370|3390|3910|3930','mp'=>'51|52|58|59|66|66|74|75|83|83|89|90|96|97|104|104|111|112|119|120|127|128|136|137|145|146'),
array('lat'=>'Final_Fortress','lv0'=>'42|52|62|72|78','uron'=>'657|1190|2110|3300|4760','mp'=>'44|67|97|134|162','hp'=>'56|86|124|171|201'),
array('lat'=>'Aggression','lv0'=>'62|62|72|72|78','uron'=>'3490|3640|5710|5940|8570','mp'=>'160|167|231|240|291','hp'=>'114|119|164|171|207'),
array('lat'=>'Aggression','lv0'=>'62|62|72|72|78','uron'=>'3490|3640|5710|5940|8570','mp'=>'160|167|231|240|291','hp'=>'114|119|164|171|207'),
array('lat'=>'Shield_Stun','lv0'=>'40|40|40|40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60||62|62|64|64|66|66|68|68|70|70|72|72|74|74|74','uron'=>'72|72|73|73|73|74|76|77|77|79|80|80|83|83|83|86|86|86|89|89|90|92|93|93|95|95|97|98|100|100|102|103|104|105|107|107|109|110|112|112|113','mp'=>'53|54|54|54|54|55|62|63|63|71|71|72|81|81|81|91|92|92|102|103|103|114|115|115|123|124|132|133|141|142|151|151|161|161|171|172|182|183|193|194|195','lv'=>'40|40|40|40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74'),
array('lat'=>'Backstab','lv0'=>'40|40|40|42|42|42|44|44|44|46|46|46|50|50|50|53|53|53|57|57|57|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74|74|76|76|78|80|80','uron'=>'746|748|751|1030|1040|1040|1200|1210|1210|1260|1260|1270|1670|1680|1680|1880|1880|1890|2120|2130|2140|3000|3010|3290|3300|3660|3670|3830|3850|4090|4100|4560|4570|5120|5140|5920|5940|5960|5980|6000|6700|6720|7340|7360|7380|7410','mp'=>'62|63|63|69|69|69|76|76|76|83|83|83|97|98|98|109|110|110|127|127|127|141|141|151|151|161|162|172|173|183|184|195|196|207|208|220|221|221|222|223|235|236|249|262|263|264','lv'=>'40|40|40|42|42|42|44|44|44|46|46|46|50|50|50|53|53|53|57|57|57|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74|74|76|76|78|80|80|80'),
array('lat'=>'Double_Shot','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74','uron'=>'704|707|711|1070|1070|1080|1180|1190|1190|1390|1390|1400|1770|1780|1790|1880|1880|1890|2300|2310|2320|2880|2890|3160|3170|3520|3540|3700|3710|3950|3960|4400|4420|4960|4980|5730|5760|5780','mp'=>'59|59|60|68|68|69|78|78|78|88|89|89|100|100|101|112|113|113|125|126|126|135|136|145|146|155|156|166|167|177|178|189|189|201|201|213|214|215'),
array('lat'=>'Sand_Bomb','lv0'=>'40|44|52|62|68|72|74','uron'=>'753|1220|1900|3320|4150|5260|6180','mp'=>'63|77|107|152|186|213|230'),
array('lat'=>'Stun_Shot','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'719|723|726|1090|1090|1100|1210|1210|1220|1420|1420|1430|1810|1820|1830|1920|1930|1940|2350|2360|2370|2950|2960|3240|3250|3610|3620|3790|3800|4050|4060|4520|4540|5080|5100|5880|5900','mp'=>'60|61|61|69|70|70|79|80|80|90|91|91|102|102|103|115|115|116|128|129|129|138|139|148|149|159|160|170|171|181|182|193|194|206|206|218|219'),
array('lat'=>'Burst_Shot','lv0'=>'46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'1150|1160|1160|1350|1360|1370|1740|1740|1760|1840|1850|1860|2260|2280|2290|2850|2860|3130|3150|3500|3520|3680|3700|3940|3960|4400|4420|4960|4990|5750|5780','mp'=>'76|76|76|86|87|87|98|98|99|110|111|111|123|124|125|134|134|144|144|154|155|165|166|176|177|188|189|201|202|214|215'),
array('lat'=>'Double_attack','lv0'=>'76|76','uron'=>'5530|6490','mp'=>'194|228'),
array('lat'=>'Final_attack','lv0'=>'76|80|85|90|101','uron'=>'5210|5920|7720|15250|21860','mp'=>'183|211|247|287|372'),
array('lat'=>'Tribunal','lv0'=>'76|76','mp'=>'175|205','plushp'=>'976|1150'),
array('lat'=>'Shield_Stun_Max','lv0'=>'76|80|85|90|101','uron'=>'5860|6660|8690|17160|24600','mp'=>'206|237|278|322|419'),
array('lat'=>'Lethal_Blow','lv0'=>'76|80|90|95|101','uron'=>'5320|6040|14980|19190|22330','mp'=>'187|215|281|325|380'),
array('lat'=>'Lethal_Shot','lv0'=>'76|80|85|90|101','uron'=>'5400|6140|8020|15820|22680','mp'=>'190|219|256|297|386','cena'=>'12500000|14500000|14500000|14500000|14500000'),
array('lat'=>'Wind_Strike','lv0'=>'1|7|7|14|14','uron'=>'11|13|13|20|20','mp'=>'7|9|9|15|15'),
array('lat'=>'Heal','lv0'=>'1|7|7|7|14|14|14','mp'=>'6|8|8|9|14|14|14|15','plushp'=>'37|47|48|49|78|80|82|83','cena'=>'0|160|160|160|700|700|700|700','lv'=>'1|7|7|7|14|14|14|14'),
array('lat'=>'Ice_Bolt','lv0'=>'7|7|14|14','uron'=>'9|10|15|16','mp'=>'6|7|11|12'),
array('lat'=>'Battle_Heal','lv0'=>'14|14|14','mp'=>'12|13|15','plushp'=>'72|78|84'),
array('lat'=>'Vampiric_Touch','lv0'=>'14|14','uron'=>'20|24','mp'=>'12|15'),
array('lat'=>'Aura_Burn','lv0'=>'20|20|25|25|30|30|35|35','uron'=>'20|20|26|26|33|33|39|40','mp'=>'17|17|24|25|33|34|45|46'),
array('lat'=>'Blaze','lv0'=>'20|20|25|25|30|30|35|35','uron'=>'22|22|29|29|36|37|44|45','mp'=>'19|19|27|27|37|38|50|51'),
array('lat'=>'Corpse_Life_Drain','lv0'=>'25|30|35','mp'=>'25|36|50','plushp'=>'162|233|324'),
array('lat'=>'Battle_Heal_Cl','lv0'=>'20|20|20|25|25|25|30|30|30|35|35|35','mp'=>'18|19|19|26|27|27|36|37|37|49|49|50','plushp'=>'103|105|107|147|149|152|203|206|209|273|277|281'),
array('lat'=>'Disrupt_Undead','lv0'=>'20|20|25|25|30|30|35|35','uron'=>'20|20|26|26|33|33|39|40','mp'=>'17|17|24|25|33|34|45|46'),
array('lat'=>'Aura_Bolt','lv0'=>'40|44|48|52|56|58|60|62|64|66|68|70|72|74','uron'=>'29|35|39|48|58|60|62|66|69|72|76|80|88|107','mp'=>'40|48|57|67|77|84|90|97|104|112|120|128|137|146'),
array('lat'=>'Blazing_Circle','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|60|62|64|66|68|70|72|74','uron'=>'31|31|37|37|42|42|51|51|62|63|64|66|70|73|76|80|84|92|112','mp'=>'42|42|50|51|60|61|71|72|83|83|90|97|104|111|119|127|135|144|152'),
array('lat'=>'Prominence','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74|74','uron'=>'39|39|47|47|52|53|63|64|77|77|79|80|82|82|86|87|90|91|94|95|99|100|105|105|115|116|140|141|141|142|143','mp'=>'53|54|64|64|75|76|88|89|102|103|111|111|119|120|128|129|137|138|147|148|157|158|168|169|179|180|190|191|192|193|194','cena'=>'16000|16000|21000|21000|32000|32000|47000|47000|55000|69000|69000|83000|83000|120000|120000|140000|140000|190000|190000|200000|200000|280000|280000|440000|440000|610000|610000|610000|610000|610000|610000'),
array('lat'=>'Rain_of_Fire','lv0'=>'58|60|62|64|66|68|70|72|74','uron'=>'93|97|103|109|115|123|130|145|177','mp'=>'130|141|153|166|180|194|209|224|241'),
array('lat'=>'Vampiric_Claw','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'57|57|60|60|63|63|66|66|69|70|71|72|73|74|75|76|77|78|80|80|82|82|84|84|86|87|88|89','mp'=>'53|54|64|64|76|76|89|89|103|104|111|112|120|121|129|130|139|140|149|150|159|160|170|171|182|183|194|195','cena'=>'16000|1600018000|18000|27000|27000|39000|39000|42000|42000|44000|44000|65000|65000|80000|80000|100000|100000|130000|130000|170000|170000|190000|190000|310000|310000|410000|410000|410000'),
array('lat'=>'Curse_Death_Link','lv0'=>'52|52|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'61|61|74|75|77|77|80|80|84|85|89|89|93|94|98|99|104|105|115|116|140|141|142','mp'=>'85|86|99|100|107|108|116|117|125|126|135|136|145|146|156|157|167|168|178|180|191|192|193','cena'=>'39000|39000|42000|42000|44000|44000|65000|65000|80000|80000|100000|100000|130000|130000|170000|170000|190000|190000|310000|310000|410000|410000|410000','lv'=>'52|52|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74'),
array('lat'=>'Corpse_Life_Drain_Nec','lv0'=>'44|68|70|72|74','mp'=>'63|147|162|178|195','plushp'=>'228|530|584|641|701'),
array('lat'=>'Summon_Kai_the_Cat','lv0'=>'40|44|48|52|56|68|70|72|74','uron'=>'38|46|52|63|78|96|102|114|139','mp'=>'52|63|75|89|104|152|164|176|189'),
array('lat'=>'Summon_Mew_the_Cat','lv0'=>'40|44|48|52|56|68|70|72|74','uron'=>'38|46|52|63|78|96|102|114|139','mp'=>'52|63|75|89|104|152|164|176|189'),
array('lat'=>'Summon_Storm_Cubic','lv0'=>'40|44|48|52|56|68|70|72|74','uron'=>'42|51|57|70|86|106|113|126|154','mp'=>'57|69|83|98|115|168|181|195|209'),
array('lat'=>'Mass_Summon_Storm_Cubic','lv0'=>'52|56|68|70|72|74','uron'=>'74|92|115|124|139|172','mp'=>'103|122|182|199|216|235'),
array('lat'=>'Greater_Battle_Heal','lv0'=>'40|40|40|44|44|44|48|48|48|52|52|52|56|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'53|54|54|64|65|65|76|77|77|90|90|91|104|105|106|113|114|122|122|131|132|140|141|150|151|160|161|171|172|182|183|194|195','plushp'=>'279|280|282|335|337|339|398|400|402|468|470|473|545|547|550|590|593|635|638|682|685|731|735|783|786|836|840|892|896|950|954|1010|1020','cena'=>'12000|12000|12000|14000|14000|21000|21000|21000|28000|28000|28000|28000|28000|44000|44000|63000|63000|90000|90000|100000|100000|140000|140000|170000|170000|200000|200000|340000|340000|440000|440000|440000|440000'),
array('lat'=>'Might_of_Heaven','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|60|62|64|66|68|70|72|74','uron'=>'36|36|43|43|49|49|59|60|72|73|75|77|81|85|89|93|98|108|131','mp'=>'49|49|59|59|70|71|83|83|96|97|105|113|121|129|138|148|157|167|178','cena'=>'18000|18000|21000|21000|32000|32000|42000|42000|42000|80000|125000|170000|210000|280000|330000|390000|680000|880000|880000'),
array('lat'=>'Acumen','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|60|62|64|66|68|70|72|74','uron'=>'36|36|43|43|49|49|59|60|72|73|75|77|81|85|89|93|98|108|131','mp'=>'49|49|59|59|70|71|83|83|96|97|105|113|121|129|138|148|157|167|178','cena'=>'18000|18000|21000|21000|32000|32000|42000|42000|42000|80000|125000|170000|210000|280000|330000|390000|680000|880000|880000'),
array('lat'=>'Rain_of_Fire_Double','lv0'=>'76|76','uron'=>'159|186','mp'=>'202|237'),
array('lat'=>'SummonBindingCubic','lv0'=>'76|76','uron'=>'159|186','mp'=>'202|237'),
array('lat'=>'Dark_Vortex','lv0'=>'76|80|85|90|101','uron'=>'159|178|185|194|257','mp'=>'202|232|272|316|411'),
array('lat'=>'Mortal_Blow_el_fig','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'52|53|54|102|105|107|150|153|156','mp'=>'9|10|10|13|14|14|20|20|20'),
array('lat'=>'Power_Shot_el_fig','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'49|50|51|97|99|101|141|144|147','mp'=>'9|9|9|13|13|13|19|19|19'),
array('lat'=>'Power_Strike_el_fig','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'30|31|31|60|61|62|87|89|91','mp'=>'5|6|6|8|8|8|11|12|12'),
array('lat'=>'Elemental_Heal_el_fig','lv0'=>'15|15|15','mp'=>'13|14|16','plushp'=>'66|72|78'),
array('lat'=>'Elemental_Heal_elf_kni','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','mp'=>'18|19|19|24|25|25|32|32|33|41|41|42|51|52|52','plushp'=>'87|88|89|116|117|118|151|153|154|193|195|197|243|245|248'),
array('lat'=>'Elemental_Heal_sc','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','mp'=>'18|19|19|24|25|25|32|32|33|41|41|42|51|52|52','plushp'=>'87|88|89|116|117|118|151|153|154|193|195|197|243|245|248'),
array('lat'=>'Mortal_Blow_sc','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'145|147|148|167|169|171|210|212|214|296|300|303|503|509|514','mp'=>'25|25|25|33|33|34|43|44|44|55|56|56|69|70|71'),
array('lat'=>'Power_Shot_sc','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'145|147|148|167|169|171|210|212|214|296|300|303|503|509|514','mp'=>'25|25|25|33|33|34|43|44|44|55|56|56|69|70|71'),
array('lat'=>'Elemental_Heal_tem_kn','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'53|54|54|62|62|62|70|71|71|80|80|81|91|91|91|102|102|103|114|114|115|123|123|132|132|141|142|151|152|161|162|172|172|183|183|194|195','plushp'=>'223|225|226|257|259|260|295|296|297|335|336|338|378|380|382|425|427|429|476|478|480|513|516|551|553|590|592|631|633|673|676|717|720|763|766|811|814'),
array('lat'=>'Cubic_Mastery_tem_kn','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'631|634|637|955|959|964|1060|1060|1070|1240|1250|1260|1590|1600|1600|1680|1690|1700|2060|2070|2080|2580|2600|2840|2850|3160|3180|3320|3330|3550|3560|3960|3980|4460|4470|5160|5180','mp'=>'53|53|53|61|61|61|70|70|70|79|79|80|89|90|90|100|101|101|112|113|113|121|122|130|131|139|140|149|150|159|160|169|170|180|181|192|192'),
array('lat'=>'Elemental_Heal_sword','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'53|54|54|62|62|62|70|71|71|80|80|81|91|91|91|102|102|103|114|114|115|123|123|132|132|141|142|151|152|161|162|172|172|183|183|194|195','plushp'=>'223|225|226|257|259|260|295|296|297|335|336|338|378|380|382|425|427|429|476|478|480|513|516|551|553|590|592|631|633|673|676|717|720|763|766|811|814'),
array('lat'=>'Deadly_Blow_pl_wal','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74','uron'=>'744|747|751|1120|1130|1140|1240|1250|1260|1460|1470|1480|1870|1870|1880|1980|1980|1990|2420|2430|2440|3030|3040|3320|3330|3700|3720|3880|3900|4140|4160|4620|4640|5200|5220|6010|6040|6060|6080|6110','mp'=>'62|63|63|72|72|72|82|82|83|93|93|94|105|105|106|118|118|119|132|132|133|142|143|152|153|163|164|174|175|186|187|198|199|210|211|223|224|225|226|227','cena'=>'10000|10000|10000|12000|12000|12000|17000|17000|17000|27000|27000|27000|38000|38000|38000|52000|52000|52000|57000|57000|97000|97000|130000|130000|160000|160000|250000|250000|280000|280000|310000|310000|400000|400000|930000|930000|930000|930000|930000|930000','lv'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74|74'),
array('lat'=>'Elemental_Heal_pl_wal','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'53|54|54|62|62|62|70|71|71|80|80|81|91|91|91|102|102|103|114|114|115|123|123|132|132|141|142|151|152|161|162|172|172|183|183|194|195','plushp'=>'223|225|226|257|259|260|295|296|297|335|336|338|378|380|382|425|427|429|476|478|480|513|516|551|553|590|592|631|633|673|676|717|720|763|766|811|814'),
array('lat'=>'Elemental_Heal_sil_ran','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'53|54|54|62|62|62|70|71|71|80|80|81|91|91|91|102|102|103|114|114|115|123|123|132|132|141|142|151|152|161|162|172|172|183|183|194|195','plushp'=>'223|225|226|257|259|260|295|296|297|335|336|338|378|380|382|425|427|429|476|478|480|513|516|551|553|590|592|631|633|673|676|717|720|763|766|811|814'),
array('lat'=>'Double_Shot_sil_ran','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'706|709|713|1070|1070|1080|1180|1190|1200|1390|1400|1400|1780|1790|1790|1880|1890|1900|2310|2320|2330|2890|2900|3170|3190|3540|3560|3720|3730|3970|3990|4430|4450|4990|5010|5770|5790','mp'=>'59|59|60|68|68|69|78|78|79|89|89|89|100|100|101|112|113|113|126|126|127|136|136|146|146|156|157|167|167|178|179|190|190|202|203|214|215'),
array('lat'=>'Stun_Shot_sil_ran','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|76|76|80|80|90|90','uron'=>'690|693|696|1040|1050|1050|1150|1160|1160|1350|1360|1360|1720|1730|1740|1820|1830|1840|2230|2240|2250|2790|2800|3060|3070|3410|3420|3570|3590|3810|3830|4250|4270|4780|4800|5520|5540|6190|6210|6790|6810|16260|16320','mp'=>'58|58|58|66|67|67|76|76|76|86|86|87|97|97|98|109|109|110|122|122|122|131|131|140|141|150|151|160|161|171|171|182|183|193|194|205|206|217|218|242|243|306|307'),
array('lat'=>'Aura of Hate','lv0'=>'76|76|78|78','uron'=>'4910|5200|5970|6280','mp'=>'173|183|203|213'),
array('lat'=>'Aura_of_Hate_sw_m','lv0'=>'76|76','uron'=>'4970|5830','mp'=>'175|205'),
array('lat'=>'Lethal_Blow_wr','lv0'=>'76|80|90|95|101','uron'=>'5320|6040|14980|19190|22330','mp'=>'187|215|281|325|380'),
array('lat'=>'Lethal_Blow','lv0'=>'76|80|90|95|101','uron'=>'5320|6040|14980|19190|22330','mp'=>'187|215|281|325|380'),
array('lat'=>'Self_Heal_elf_mag','lv0'=>'1|5','mp'=>'6|8','plushp'=>'34|44'),
array('lat'=>'Wind_Strike_elf_mag','lv0'=>'1|7|7|14|14','uron'=>'11|13|13|20|20','mp'=>'7|9|9|15|15'),
array('lat'=>'Heal_elf_mag','lv0'=>'7|7|7|14|14|14','mp'=>'8|8|8|14|14|15','plushp'=>'46|47|49|78|81|83'),
array('lat'=>'Aqua_Swirl_el_wiz','lv0'=>'20|20|25|25|30|30|35|35','uron'=>'22|23|29|29|37|37|44|45','mp'=>'19|19|27|28|38|38|50|52'),
array('lat'=>'Energy_Bolt_el_wiz','lv0'=>'20|25|30|35','uron'=>'16|21|27|33','mp'=>'14|20|28|37'),
array('lat'=>'Solar_Spark_el_wiz','lv0'=>'25|30|35','uron'=>'31|41|51','mp'=>'29|42|58'),
array('lat'=>'Battle_Heal_or','lv0'=>'20|20|20|25|25|25|30|30|30|35|35|35','mp'=>'18|19|19|26|27|27|36|37|37|49|49|50','plushp'=>'103|105|107|147|149|152|203|206|209|273|277|281'),
array('lat'=>'Disrupt_Undead_or','lv0'=>'20|20|25|25|30|30|35|35','uron'=>'20|20|26|26|33|33|39|40','mp'=>'17|17|24|25|33|34|45|46'),
array('lat'=>'SummonAquaCubic_el_sum','lv0'=>'40|44|48|52|56|68|70|72|74','uron'=>'38|46|52|63|78|96|102|114|139','mp'=>'52|63|75|89|104|152|164|176|189'),
array('lat'=>'MassSummonAquaCubic_el_sum','lv0'=>'40|44|48|52|56|68|70|72|74','uron'=>'38|46|52|63|78|96|102|114|139','mp'=>'52|63|75|89|104|152|164|176|189'),
array('lat'=>'Aura_Bolt_spel','lv0'=>'40|44|48|52|56|58|60|62|64|66|68|70|72|74','uron'=>'29|35|39|48|58|60|62|66|69|72|76|80|88|107','mp'=>'40|48|57|67|77|84|90|97|104|112|120|128|137|146'),
array('lat'=>'SolarFlare_spel','lv0'=>'40|44|48|52|56|58|60|62|64|66|68|70|72|74','uron'=>'44|53|60|72|88|91|94|99|104|109|115|121|134|162','mp'=>'61|73|86|101|117|127|137|147|158|170|182|194|207|221'),
array('lat'=>'Hydro_Blast_spel','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'39|40|47|47|53|53|64|65|78|79|80|81|83|84|88|88|92|93|96|97|102|102|107|108|118|119|143|144','mp'=>'54|54|65|65|76|77|90|90|104|105|112|113|121|122|130|131|140|141|150|151|161|161|172|173|183|184|195|196'),
array('lat'=>'Elemental_Symphony_spel','lv0'=>'72|74','uron'=>'137|193','mp'=>'212|263','hp'=>'151|187'),
array('lat'=>'MightofHeaven_elder','lv0'=>'40|40|44|44|48|48|52|52|56|56|58|60|62|64|66|68|70|72|74','uron'=>'36|36|43|43|49|49|59|60|72|73|75|77|81|85|89|93|98|108|131','mp'=>'49|49|59|59|70|71|83|83|96|97|105|113|121|129|138|148|157|167|178','cena'=>'18000|18000|21000|21000|32000|32000|42000|42000|42000|80000|125000|170000|210000|280000|330000|390000|680000|880000|880000'),
array('lat'=>'Greater_Heal_elder','lv0'=>'48|48|48|52|52|52|56|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','mp'=>'74|74|75|87|87|88|101|102|102|110|110|118|119|127|128|136|137|146|147|156|157|166|167|177|178|188|189|190|191|192|193|194|195','plushp'=>'375|377|379|440|443|445|513|516|519|556|559|599|602|643|647|690|693|739|742|789|793|842|846|897|902|955|959|964|968|973|977|982|986','cena'=>'21000|21000|21000|28000|28000|28000|28000|28000|44000|44000|63000|63000|90000|90000|100000|100000|140000|140000|170000|170000|200000|200000|340000|340000|440000|440000|440000|440000|440000|440000|440000|440000|440000','lv'=>'48|48|48|52|52|52|56|56|56|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|74|74|74|74|74|74'),
array('lat'=>'Light_Vortex_mys_mus','lv0'=>'76|76','uron'=>'133|156','mp'=>'169|198'),
array('lat'=>'DD_Double_elmas','lv0'=>'76|80|85|90|101','uron'=>'127|143|149|155|206','mp'=>'162|186|218|253|329','cena'=>'1250000|0|0|0|0'),
array('lat'=>'DoubleX_evs','lv0'=>'76|80|85|90|95','uron'=>'130|146|152|159|180','mp'=>'166|191|223|259|299'),
array('lat'=>'Iron_Punch_or_f','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'32|33|34|64|65|67|94|96|97','mp'=>'6|6|6|8|8|9|12|13|13'),
array('lat'=>'Power_Strike_or_f','lv0'=>'5|5|5|10|10|10|15|15|15','uron'=>'30|31|31|60|61|62|87|89|91','mp'=>'5|6|6|8|8|8|11|12|12'),
array('lat'=>'PowerSmash_ra','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|108|109|123|124|125|154|156|157|217|220|222|369|373|377','mp'=>'18|18|19|24|25|25|32|32|32|40|41|41|51|51|52'),
array('lat'=>'WildSweep_ra','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|108|109|123|124|125|154|156|157|217|220|222|369|373|377','mp'=>'18|18|19|24|25|25|32|32|32|40|41|41|51|51|52'),
array('lat'=>'IronPunch_mo','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|107|109|122|124|125|154|155|157|217|220|222|369|373|377','mp'=>'18|18|19|24|24|25|32|32|32|40|41|41|51|51|52'),
array('lat'=>'StunningFist_mo','lv0'=>'20|20|20|24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'106|107|109|122|124|125|154|155|157|217|220|222|369|373|377','mp'=>'18|18|19|24|24|25|32|32|32|40|41|41|51|51|52','hp'=>'18|18|18|23|24|24|31|31|31|37|37|38|41|42|44'),
array('lat'=>'Force_Blaster_mo','lv0'=>'24|24|24|28|28|28|32|32|32|36|36|36','uron'=>'130|132|134|165|168|170|236|240|243|405|411|416','mp'=>'26|26|27|34|34|35|44|44|45|56|56|57'),
array('lat'=>'Hurricane_Assault_mo','lv0'=>'36|36|36','uron'=>'399|434|469','mp'=>'55|60|64','hp'=>'43|47|50'),
array('lat'=>'Fatal_Strike_dest','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'558|561|563|845|849|853|936|941|945|1100|1100|1110|1410|1410|1420|1490|1500|1500|1820|1830|1840|2290|2300|2510|2520|2800|2810|2940|2950|3140|3150|3500|3520|3940|3960|4560|4580','mp'=>'47|47|47|54|54|54|62|62|62|70|70|71|79|79|80|89|89|90|99|100|100|107|108|115|116|123|124|132|132|141|141|150|151|159|160|169|170'),
array('lat'=>'Whirlwind_dest','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74','uron'=>'558|561|563|845|849|853|936|941|945|1100|1100|1110|1410|1410|1420|1490|1500|1500|1820|1830|1840|2290|2300|2510|2520|2800|2810|2940|2950|3140|3150|3500|3520|3940|3960|4560|4580','mp'=>'47|47|47|54|54|54|62|62|62|70|70|71|79|79|80|89|89|90|99|100|100|107|108|115|116|123|124|132|132|141|141|150|151|159|160|169|170'),
array('lat'=>'Crush_of_Doom_dest','lv0'=>'60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|95|101','uron'=>'3040|3070|3380|3410|3810|3850|4040|4080|4370|4410|4920|4970|5600|5650|6540|6600|23620|26700','mp'=>'143|144|155|157|168|170|181|183|196|198|211|213|226|228|243|245|400|455','hp'=>'107|108|116|117|126|127|136|137|147|148|158|159|170|171|182|184|300|341'),
array('lat'=>'Force_Blaster_tyr','lv0'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|76|76|80|80|84|84|90|90','uron'=>'479|481|482|723|725|728|798|801|804|935|938|941|1190|1190|1200|1260|1260|1270|1540|1540|1540|1920|1920|2100|2110|2340|2340|2450|2460|2610|2620|2910|2920|3270|3280|3770|3790|4220|4240|4630|4640|5170|5180|11150|11190|11220|11260|11290|11330','mp'=>'40|40|40|46|46|46|52|53|53|59|60|60|67|67|67|75|75|76|84|84|84|90|90|96|97|103|103|110|110|117|117|124|125|132|133|140|141|148|149|165|165|182|183|210|210|211|212|212|213','cena'=>'400|400|400|43000|43000|43000|460000|460000|460000|490000|490000|490000|520000|520000|520000|550000|550000|550000|580000|580000|580000|600000|600000|620000|620000|640000|640000|660000|660000|680000|680000|700000|700000|720000|720000|740000|740000|760000|760000|760000|760000|760000|760000|760000|760000|760000|760000|760000|760000','lv'=>'40|40|40|43|43|43|46|46|46|49|49|49|52|52|52|55|55|55|58|58|58|60|60|62|62|64|64|66|66|68|68|70|70|72|72|74|74|76|76|80|80|84|84|90|90|90|90|90|90'),
array('lat'=>'Chill_Flame_ork_mage','lv0'=>'5|14','uron'=>'10|19','mp'=>'7|14'),
array('lat'=>'Life_Drain_ork_mage','lv0'=>'5|14','uron'=>'18|24','mp'=>'7|15'),
array('lat'=>'Frost_Flame_ork_sham','lv0'=>'20|30','uron'=>'24|42','mp'=>'21|43'),
array('lat'=>'Life_Drain_ork_sham','lv0'=>'20|25|30|35','uron'=>'29|33|37|41','mp'=>'18|26|37|50'),
array('lat'=>'Stun_Attack_ork_sham','lv0'=>'20|20|20|25|25|25|30|30|30|35|35|35','uron'=>'27|28|28|36|36|37|45|46|46|54|55|56','mp'=>'24|24|24|33|34|34|46|47|48|62|63|64'),
array('lat'=>'Hammer_Crush_over','lv0'=>'40|40|42|42|44|44|46|46|48|48|52|52|54|54|56|56|58|58|60|60|64|64|68|68|72|72|74|74','uron'=>'46|46|49|49|56|56|59|59|63|64|77|77|85|86|94|95|97|98|100|101|110|110|120|120|137|138|167|168','mp'=>'63|63|69|70|76|77|83|84|91|92|107|108|116|117|126|126|136|136|146|147|167|168|189|190|213|215|227|229'),
array('lat'=>'Steal_Essence_over','lv0'=>'40|40|42|42|44|44|46|46|48|48|52|52|54|54|56|56|58|58|60|60|64|64|68|68|72|72|74|74','uron'=>'43|43|44|44|46|46|47|47|48|49|51|51|52|53|54|54|55|56|57|57|59|60|62|62|65|65|66|67','mp'=>'53|54|59|59|65|65|71|72|78|78|91|92|99|99|107|108|115|116|124|125|142|143|161|162|182|183|194|195'),
array('lat'=>'Steal_Essence_wark','lv0'=>'40|40|42|42|44|44|46|46|48|48|52|52|54|54|56|56|58|58|60|60|64|64|68|68|72|72|74|74','uron'=>'43|43|44|44|46|46|47|47|48|49|51|51|52|53|54|54|55|56|57|57|59|60|62|62|65|65|66|67','mp'=>'53|54|59|59|65|65|71|72|78|78|91|92|99|99|107|108|115|116|124|125|142|143|161|162|182|183|194|195'),
array('lat'=>'Hammer_Crush_wark','lv0'=>'40|40|42|42|44|44|46|46|48|48|52|52|54|54|56|56|58|58|60|60|64|64|68|68|72|72|74|74','uron'=>'60|60|62|62|64|64|66|66|68|68|71|72|73|74|76|76|78|78|80|80|83|84|87|88|91|91|93|94','mp'=>'53|54|59|59|65|65|71|72|78|78|91|92|99|99|107|108|115|116|124|125|142|143|161|162|182|183|194|195'),
array('lat'=>'Stun_Attack_scav','lv0'=>'20|25|30|35','uron'=>'80|103|156|255','mp'=>'14|20|28|37'),
array('lat'=>'Stun_Attack_arist','lv0'=>'20|25|30|35','uron'=>'80|103|156|255','mp'=>'14|20|28|37'),
array('lat'=>'Wild_Sweep_arist','lv0'=>'20|25|30|35','uron'=>'109|140|212|347','mp'=>'19|27|38|51'),
array('lat'=>'Wild_Sweep_arist','lv0'=>'20|25|30|35','uron'=>'109|140|212|347','mp'=>'19|27|38|51'),
array('lat'=>'Polearm_Accuracy_arist','lv0'=>'40|42|44|46|48|50|52|54|56|58|60|62|64|66|68|70|72|74','uron'=>'490|679|788|824|963|1100|1240|1300|1410|1610|2010|2210|2460|2590|2770|3090|3480|4020','mp'=>'41|45|50|54|59|64|70|75|81|88|94|101|109|116|124|132|141|149'),
array('lat'=>'Polearm_Accuracy_bow','lv0'=>'40|42|44|46|48|50|52|54|56|58|60|62|64|66|68|70|72|74','uron'=>'490|679|788|824|963|1100|1240|1300|1410|1610|2010|2210|2460|2590|2770|3090|3480|4020','mp'=>'41|45|50|54|59|64|70|75|81|88|94|101|109|116|124|132|141|149')
);

if (isset($tables['shop_mag']) || isset($tables['mag'])) {
    $shop_up = 0; $mag_up = 0;
    foreach ($SKILY as $s) {
        $nabor = array();
        foreach (array('uron','mp','hp','plushp','cena','lv') as $pole) {
            if (isset($s[$pole])) {
                $nabor[] = '`'.$pole."` = '".mysql_real_escape_string($s[$pole])."'";
            }
        }
        if (!$nabor) { continue; }
        $gde = " WHERE `lat_name` = '".mysql_real_escape_string($s['lat'])."'"
             . " AND `lv` = '".mysql_real_escape_string($s['lv0'])."'";
        if (isset($tables['shop_mag'])) {
            mysql_query("UPDATE `shop_mag` SET ".implode(', ', $nabor).$gde);
            $shop_up += max(0, mysql_affected_rows());
        }
        if (isset($tables['mag'])) {
            mysql_query("UPDATE `mag` SET ".implode(', ', $nabor).$gde);
            $mag_up += max(0, mysql_affected_rows());
        }
    }
    /* Пустое слово NULL в колонке оружия: такого оружия нет ни у кого,
       и умение не показывалось в бою. Значит - подходит любому.
       На базах, залитых со старого дампа, там лежит настоящий SQL NULL,
       поэтому его ловим отдельной проверкой. */
    if (isset($tables['shop_mag'])) {
        mysql_query("UPDATE `shop_mag` SET `ruka` = ''
            WHERE `ruka` IS NULL OR `ruka` IN ('NULL','no','0')");
    }
    if (isset($tables['mag'])) {
        mysql_query("UPDATE `mag` SET `ruka` = ''
            WHERE `ruka` IS NULL OR `ruka` IN ('NULL','no','0')");
        /* Умения, выученные раньше, не получали пометку "включено" и
           пропадали из боя. Выключенным считаем только слово no. */
        mysql_query("UPDATE `mag` SET `activ` = 'yes' WHERE `activ` != 'no'");
    }
    echo '<tr><td class="ok">умения</td><td class="ok">выровнено в магазине: '.intval($shop_up)
       . ', у игроков: '.intval($mag_up).'</td></tr>';
}

/* 6. Задания. Раньше их было пять разных мест: три страницы эвентов и
      две одинаковые плитки в городе, а сами задания были вшиты в код -
      поменять цель или награду можно было только правкой файла. Теперь
      задания лежат в таблице и правятся из админки. Таблицы заводятся
      тут же, чтобы на старой базе всё заработало сразу. */
mysql_query("CREATE TABLE IF NOT EXISTS `zad_spisok` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `vid` varchar(8) NOT NULL DEFAULT 'den',
    `tip` varchar(16) NOT NULL DEFAULT 'mob',
    `cel` bigint(20) NOT NULL DEFAULT '1',
    `name` varchar(64) NOT NULL DEFAULT '',
    `opis` varchar(255) NOT NULL DEFAULT '',
    `exp_proc` float NOT NULL DEFAULT '0',
    `money` bigint(20) NOT NULL DEFAULT '0',
    `col` int(11) NOT NULL DEFAULT '0',
    `sp` int(11) NOT NULL DEFAULT '0',
    `min_lvl` int(11) NOT NULL DEFAULT '0',
    `vkl` tinyint(1) NOT NULL DEFAULT '1',
    `sort` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`id`),
    KEY `vid` (`vid`,`vkl`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8");

mysql_query("CREATE TABLE IF NOT EXISTS `zad_schet` (
    `usr` varchar(32) NOT NULL DEFAULT '',
    `tip` varchar(16) NOT NULL DEFAULT '',
    `period` varchar(16) NOT NULL DEFAULT '',
    `kol` bigint(20) NOT NULL DEFAULT '0',
    PRIMARY KEY (`usr`,`tip`,`period`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8");

mysql_query("CREATE TABLE IF NOT EXISTS `zad_vzyato` (
    `usr` varchar(32) NOT NULL DEFAULT '',
    `zad` int(11) NOT NULL DEFAULT '0',
    `period` varchar(16) NOT NULL DEFAULT '',
    `time` int(11) NOT NULL DEFAULT '0',
    PRIMARY KEY (`usr`,`zad`,`period`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8");

$zad_est = mysql_query("SELECT COUNT(*) FROM `zad_spisok`");
$zad_kol = $zad_est ? intval(mysql_result($zad_est, 0)) : 0;
if ($zad_kol == 0 && is_file('inc/zadaniya.php')) {
    include_once('inc/zadaniya.php');   /* PROTECTOR уже объявлен выше */
    zad_nabor();
    $zad_est = mysql_query("SELECT COUNT(*) FROM `zad_spisok`");
    $zad_kol = $zad_est ? intval(mysql_result($zad_est, 0)) : 0;
    echo '<tr><td class="ok">задания</td><td class="ok">заведён набор: '.$zad_kol.' шт.</td></tr>';
} else {
    echo '<tr><td class="skip">задания</td><td class="skip">уже заведены: '.$zad_kol.' шт.</td></tr>';
}

foreach ($INDEXES as $ix) {
    list($table, $name, $cols) = $ix;

    if (!isset($tables[strtolower($table)])) {
        $absent++;
        echo '<tr><td class="skip">'.htmlspecialchars($table).'</td><td class="skip">нет такой таблицы</td></tr>';
        continue;
    }

    /* уже есть индекс с таким именем? */
    $have = false;
    $ri = mysql_query("SHOW INDEX FROM `".$table."`");
    if ($ri) {
        while ($r = mysql_fetch_assoc($ri)) {
            if (strcasecmp($r['Key_name'], $name) == 0) { $have = true; break; }
        }
    }
    if ($have) {
        $exists++;
        echo '<tr><td class="skip">'.htmlspecialchars($table).'</td><td class="skip">'.htmlspecialchars($name).' — уже есть</td></tr>';
        continue;
    }

    $list = '`' . implode('`, `', $cols) . '`';
    $ok = mysql_query("ALTER TABLE `".$table."` ADD INDEX `".$name."` (".$list.")");
    if ($ok) {
        $added++;
        echo '<tr><td class="ok">'.htmlspecialchars($table).'</td><td class="ok">+ '.htmlspecialchars($name).'</td></tr>';
    } else {
        $failed++;
        echo '<tr><td class="err">'.htmlspecialchars($table).'</td><td class="err">'.htmlspecialchars($name).' — '.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* ------------------------------------------------------------------
   Дубли умений и защита от новых.

   Регистрация и академия спрашивали "такое умение уже есть?" отдельным
   запросом, а потом отдельным запросом вставляли строку. Два запроса,
   пришедших одновременно (двойной тап по кнопке, повтор отправки формы
   браузером), проходили проверку оба - и у игрока появлялись две
   одинаковые строки в mag. В академии они показывались двумя ссылками
   и качались как два разных умения. То же самое со строкой users:
   одно имя могли занять сразу два персонажа.

   Лишние копии убираем, оставляя ту, что прокачана выше, а дорогу новым
   закрываем уникальными ключами - теперь вторая вставка просто не
   проходит, и код по mysql_affected_rows() понимает, что опоздал.
   ------------------------------------------------------------------ */
function kluch_est($tabl, $imya) {
    $ri = mysql_query("SHOW INDEX FROM `".$tabl."`");
    if (!$ri) { return false; }
    while ($r = mysql_fetch_assoc($ri)) {
        if (strcasecmp($r['Key_name'], $imya) == 0) { return true; }
    }
    return false;
}

if (isset($tables['mag'])) {
    $pary = array();
    $rd = mysql_query("SELECT `usr`, `lat_name` FROM `mag`
        GROUP BY `usr`, `lat_name` HAVING COUNT(*) > 1");
    if ($rd) { while ($r = mysql_fetch_assoc($rd)) { $pary[] = $r; } }

    $ubrano = 0;
    foreach ($pary as $r) {
        $rq = mysql_query("SELECT `id` FROM `mag`
            WHERE `usr` = '".mysql_real_escape_string($r['usr'])."'
              AND `lat_name` = '".mysql_real_escape_string($r['lat_name'])."'
            ORDER BY `lvl` DESC, `id` ASC");
        $lishnie = array();
        $pervaya = true;
        while ($m = mysql_fetch_assoc($rq)) {
            if ($pervaya) { $pervaya = false; continue; }  /* самая прокачанная остаётся */
            $lishnie[] = intval($m['id']);
        }
        foreach ($lishnie as $id) {
            mysql_query("DELETE FROM `mag` WHERE `id` = '".$id."' LIMIT 1");
            $ubrano += max(0, mysql_affected_rows());
        }
    }
    if ($ubrano > 0) {
        echo '<tr><td class="ok">умения</td><td class="ok">убрано лишних копий: '.$ubrano.'</td></tr>';
    } else {
        echo '<tr><td class="skip">умения</td><td class="skip">дублей нет</td></tr>';
    }

    if (kluch_est('mag', 'usr_lat')) {
        echo '<tr><td class="skip">mag</td><td class="skip">usr_lat — уже есть</td></tr>';
    } elseif (mysql_query("ALTER TABLE `mag` ADD UNIQUE KEY `usr_lat` (`usr`,`lat_name`)")) {
        echo '<tr><td class="ok">mag</td><td class="ok">+ usr_lat (одно умение — одна строка)</td></tr>';
    } else {
        echo '<tr><td class="err">mag</td><td class="err">usr_lat — '.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

if (isset($tables['users'])) {
    $dubli = array();
    $rd = mysql_query("SELECT `usr`, COUNT(*) AS `kol` FROM `users`
        GROUP BY `usr` HAVING COUNT(*) > 1");
    if ($rd) { while ($r = mysql_fetch_assoc($rd)) { $dubli[] = $r['usr'].' ('.$r['kol'].')'; } }

    if ($dubli) {
        /* Тут не угадать, какого из тёзок удалять: у каждого свои вещи и
           своя история. Показываем имена - решает администратор. */
        echo '<tr><td class="err">users</td><td class="err">одинаковые имена, ключ не поставлен: '
           . htmlspecialchars(implode(', ', $dubli)).'</td></tr>';
    } elseif (kluch_est('users', 'usr')) {
        echo '<tr><td class="skip">users</td><td class="skip">usr — уже есть</td></tr>';
    } elseif (mysql_query("ALTER TABLE `users` ADD UNIQUE KEY `usr` (`usr`)")) {
        echo '<tr><td class="ok">users</td><td class="ok">+ usr (одно имя — один персонаж)</td></tr>';
        /* обычный индекс по тому же полю стал лишним */
        if (kluch_est('users', 'ix_users_usr')) {
            mysql_query("ALTER TABLE `users` DROP INDEX `ix_users_usr`");
        }
    } else {
        echo '<tr><td class="err">users</td><td class="err">usr — '.htmlspecialchars(mysql_error()).'</td></tr>';
    }
}

/* ------------------------------------------------------------------
   Чужие блокировки на новых игроках.

   Три разные находки, из-за которых человек, только что создавший
   аккаунт, сразу упирался в "ВАШ АККАУНТ ЗАБЛОКИРОВАН":

   1. В дампе игры с самого начала лежала забытая строка блокировки -
      аккаунт номер 3, причина "Введите причину". Она попадала в каждую
      новую установку, и третий зарегистрировавшийся получал запрет.
   2. Таблицы MyISAM выдают новому ряду номер "наибольший + 1". Если
      удалить самый свежий аккаунт, следующий зарегистрированный
      получит тот же номер - и вместе с ним чужую блокировку.
   3. Блокировка по адресу писалась с пустым полем ip. Такая строка
      совпадает с любым посетителем, у которого адрес не определился
      (вход через прокси, кривой заголовок) - и блокировала его.

   Чистим всё три случая: сироты без аккаунта, забытая строка из дампа
   и пустые адреса.
   ------------------------------------------------------------------ */
if (isset($tables['block_account'])) {
    $ubrano = 0;

    /* строка из дампа: ровно та, с причиной "Введите причину" */
    if (mysql_query("DELETE FROM `block_account`
                     WHERE `acc_id` = '3' AND `log` = 'Unknown'
                       AND `text` = 'Введите причину'")) {
        $ubrano += intval(mysql_affected_rows());
    }

    /* блокировки аккаунтов, которых больше нет */
    if (isset($tables['account'])) {
        $sirot = array();
        $rb = mysql_query("SELECT `b`.`id` FROM `block_account` AS `b`
                           LEFT JOIN `account` AS `a` ON `a`.`id` = `b`.`acc_id`
                           WHERE `a`.`id` IS NULL");
        if ($rb) {
            while ($r = mysql_fetch_assoc($rb)) { $sirot[] = intval($r['id']); }
        }
        if ($sirot) {
            mysql_query("DELETE FROM `block_account` WHERE `id` IN (".implode(',', $sirot).")");
            $ubrano += intval(mysql_affected_rows());
        }
    }

    if ($ubrano > 0) {
        echo '<tr><td class="ok">block_account</td><td class="ok">снято чужих блокировок: '
           . $ubrano . '</td></tr>';
    } else {
        echo '<tr><td class="skip">block_account</td><td class="skip">чужих блокировок нет</td></tr>';
    }
}

if (isset($tables['block_ip'])) {
    if (mysql_query("DELETE FROM `block_ip` WHERE `ip` = '' OR `ip` IS NULL")) {
        $n = intval(mysql_affected_rows());
        if ($n > 0) {
            echo '<tr><td class="ok">block_ip</td><td class="ok">убрано запретов с пустым адресом: '
               . $n . '</td></tr>';
        } else {
            echo '<tr><td class="skip">block_ip</td><td class="skip">запретов с пустым адресом нет</td></tr>';
        }
    }
}

/* Блокировки персонажей, которых уже удалили. Имя освобождается, его
   берёт новичок - и получает чужой запрет на чат и форум. */
foreach (array('block', 'ban') as $tabl) {
    if (!isset($tables[$tabl]) || !isset($tables['users'])) { continue; }
    $sirot = array();
    $rb = mysql_query("SELECT `b`.`id` FROM `".$tabl."` AS `b`
                       LEFT JOIN `users` AS `u` ON `u`.`usr` = `b`.`usr`
                       WHERE `u`.`usr` IS NULL");
    if ($rb) {
        while ($r = mysql_fetch_assoc($rb)) { $sirot[] = intval($r['id']); }
    }
    if ($sirot) {
        mysql_query("DELETE FROM `".$tabl."` WHERE `id` IN (".implode(',', $sirot).")");
        echo '<tr><td class="ok">'.$tabl.'</td><td class="ok">снято с удалённых персонажей: '
           . intval(mysql_affected_rows()) . '</td></tr>';
    } else {
        echo '<tr><td class="skip">'.$tabl.'</td><td class="skip">запретов на чужих именах нет</td></tr>';
    }
}

echo '</table><hr/>';
echo '<p>Добавлено: <b class="ok">'.$added.'</b> &middot; уже было: <b>'.$exists.'</b>';
echo ' &middot; таблиц нет: <b>'.$absent.'</b> &middot; ошибок: <b class="err">'.$failed.'</b></p>';
echo '<p>Теперь <b>удалите файл optimize.php</b> с сервера.</p>';
echo '</body></html>';
?>
