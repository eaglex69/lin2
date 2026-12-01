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
echo '</style></head><body><h1>Разгон базы: индексы</h1><table>';

$added = 0; $exists = 0; $failed = 0; $absent = 0;

/* какие таблицы вообще есть */
$tables = array();
$rt = mysql_query("SHOW TABLES");
while ($r = mysql_fetch_array($rt)) { $tables[strtolower($r[0])] = true; }

/* ------------------------------------------------------------------
   Починка схемы. options.theme объявлена как varchar(5), а названия
   тем длиннее: 'emerald' сохранялся обрезанным до 'emera', файла
   theme/emera.css нет, и страницы грузились вообще без оформления.
   ------------------------------------------------------------------ */
if (isset($tables['options'])) {
    $shirina = 0;
    $rc = mysql_query("SHOW COLUMNS FROM `options` LIKE 'theme'");
    if ($rc && ($c = mysql_fetch_assoc($rc))) {
        if (preg_match('/\((\d+)\)/', $c['Type'], $mm)) { $shirina = (int)$mm[1]; }
    }
    if ($shirina >= 16) {
        echo '<tr><td class="skip">options</td><td class="skip">theme — уже расширена</td></tr>';
    } elseif (mysql_query("ALTER TABLE `options` MODIFY `theme` varchar(16) NOT NULL DEFAULT 'emerald'")) {
        mysql_query("UPDATE `options` SET `theme`='emerald' WHERE `theme`='emera'");
        mysql_query("UPDATE `options` SET `theme`='sphere'  WHERE `theme`='spher'");
        echo '<tr><td class="ok">options</td><td class="ok">theme — расширена до 16 символов, обрезанные названия восстановлены</td></tr>';
    } else {
        echo '<tr><td class="err">options</td><td class="err">theme — '.htmlspecialchars(mysql_error()).'</td></tr>';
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

echo '</table><hr/>';
echo '<p>Добавлено: <b class="ok">'.$added.'</b> &middot; уже было: <b>'.$exists.'</b>';
echo ' &middot; таблиц нет: <b>'.$absent.'</b> &middot; ошибок: <b class="err">'.$failed.'</b></p>';
echo '<p>Теперь <b>удалите файл optimize.php</b> с сервера.</p>';
echo '</body></html>';
?>
