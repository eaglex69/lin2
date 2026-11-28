<?php
defined('PROTECTOR') or die('Error: restricted access');
////////////////////////////////////////////////////////////
// Выводим информацию внизу страницы                      //
////////////////////////////////////////////////////////////

include($path.'inc/nogi.php');
include($path.'inc/foot_inf.php');

echo '</body></html>';

if (function_exists('info_compress')) info_compress();

exit;
?>
