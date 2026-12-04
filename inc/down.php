<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Чат теперь отдельная локация.

   Раньше лента чата подклеивалась снизу к каждой странице игры: она
   тянула за собой четыре запроса к базе на каждый клик, занимала пол
   экрана под городом, боем и инвентарём и мешала нижней панели. Чат
   никуда не делся - он живёт на своей странице chat.php, кнопка на
   него стоит в нижней панели и в меню. Здесь его больше не подключаем. */

/////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////


if (!empty($admin_panel_bottom)) { echo '<div class="admin-bottom">'.$admin_panel_bottom.'</div>'; }
echo'</div></div></div><span style=text-align:center;>';





$foot = mysql_fetch_array(mysql_query("SELECT foot FROM `options` where `usr`='$log' LIMIT 1"));
if (empty($foot['foot']) or $foot['foot']=='pic'){include($path.'inc/foot_pic.php');}else{include($path.'inc/foot_text.php');}





//echo'</div></center>';

include($path.'inc/nogi.php');
include($path.'inc/end.php');


?>







