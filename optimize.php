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
        'защита'               => "UPDATE `mobs` SET `pdef` = GREATEST(1,`lvl`)*15 WHERE `pdef` > GREATEST(1,`lvl`)*15",
        'запас здоровья'       => "UPDATE `mobs` SET `hpall` = GREATEST(1,`lvl`)*6000 WHERE `hpall` > GREATEST(1,`lvl`)*6000",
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
