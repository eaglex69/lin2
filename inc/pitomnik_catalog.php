<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Add the new breeds to existing installations without replacing
   administrator-edited animals or using fixed IDs. */
function pitomnik_catalog_init() {
    $pets = array(
        array('Лиса', 'fox', 48, 13, 18, 450000, 5),
        array('Медвежонок', 'bear', 65, 10, 30, 550000, 10),
        array('Дракончик', 'dragon', 55, 16, 20, 800000, 20)
    );
    foreach ($pets as $p) {
        $name = mysql_real_escape_string($p[0]);
        $race = mysql_real_escape_string($p[1]);
        mysql_query("INSERT INTO `pitomec` (`city`,`name`,`rasa`,`hp`,`hpall`,`sila`,`prot`,`cena`,`lvl`,`klas`) SELECT 'fornost','$name','$race','$p[2]','$p[2]','$p[3]','$p[4]','$p[5]','$p[6]','not' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM `pitomec` WHERE `rasa`='$race')");
    }
}
