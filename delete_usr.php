<?php
defined('PROTECTOR') or die('Error: restricted access');

// Полное удаление персонажа из всех таблиц.
// Раньше файл не имел тегов PHP (исходник отдавался браузером как текст),
// вызывал несуществующую функцию mysql_querry() и подставлял ник в запрос
// без кавычек и экранирования. Теперь это защищённая функция.
function delete_usr($nick){

$nick = mysql_real_escape_string($nick);
if($nick==''){return false;}

mysql_query("DELETE FROM `users` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `academy` WHERE `student` = '$nick'");
mysql_query("DELETE FROM `adm_chat` WHERE `nick` = '$nick'");
mysql_query("DELETE FROM `anketa` WHERE `nik` = '$nick'");
mysql_query("DELETE FROM `anti_pk` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `baf` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `baf_log` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `bank` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `bazar` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `bazar_col` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `bazar_vip` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `blog` WHERE `nick` = '$nick'");
mysql_query("DELETE FROM `blog_kom` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `chat_otv` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `clan` WHERE `lider` = '$nick'");
mysql_query("UPDATE `clan` SET `zam` = '' WHERE `zam` = '$nick'");
mysql_query("DELETE FROM `clanchat` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `color_akk` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `eve_mob` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `eve_mob_w` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `eve_pk` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `eve_pk_w` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `eve_ny` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `fish_log` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `fish_log_w` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `forum_msg` WHERE `login` = '$nick'");
mysql_query("DELETE FROM `forum_topics` WHERE `authour` = '$nick'");
mysql_query("DELETE FROM `gallery` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `gallery_kom` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `interval` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `invite` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `item` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `job_fish` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `job_mob` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `kill_mob` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `komentarai` WHERE `nick` = '$nick'");
mysql_query("DELETE FROM `kraft` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `moder_event_kom` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `msg_i` WHERE `user_from` = '$nick'");
mysql_query("DELETE FROM `msg_i` WHERE `user_to` = '$nick'");
mysql_query("DELETE FROM `msg_ignor` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `msg_ignor` WHERE `contact` = '$nick'");
mysql_query("DELETE FROM `msg_r` WHERE `user_from` = '$nick'");
mysql_query("DELETE FROM `msg_r` WHERE `user_to` = '$nick'");
mysql_query("DELETE FROM `msg_users` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `msg_users` WHERE `contact` = '$nick'");
mysql_query("DELETE FROM `news_kom` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `online` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `opros` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `options` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `paty` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `paty` WHERE `usr2` = '$nick'");
mysql_query("DELETE FROM `pit` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `pit` WHERE `lord` = '$nick'");
mysql_query("DELETE FROM `ref` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `regenerator` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `rekc` WHERE `kto` = '$nick'");
mysql_query("DELETE FROM `rekc` WHERE `kogo` = '$nick'");
mysql_query("DELETE FROM `res` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `sklad` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `soulshots` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `tchat` WHERE `nick` = '$nick'");
mysql_query("DELETE FROM `teh_news_kom` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `tiket_m` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `tiket_tm` WHERE `avtor` = '$nick'");
mysql_query("DELETE FROM `vhod` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `vip` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `ya_zamujem` WHERE `muj` = '$nick'");
mysql_query("DELETE FROM `ya_zamujem` WHERE `usr` = '$nick'");
mysql_query("DELETE FROM `zamuj` WHERE `clan` = '$nick'");
mysql_query("DELETE FROM `zamuj` WHERE `usr` = '$nick'");

return true;
}
?>
