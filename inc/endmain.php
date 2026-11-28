<?php
defined('PROTECTOR') or die('Error: restricted access');

include($path . 'inc/nogi.php');
include($path . 'inc/foot_inf.php');

echo '</body></html>';

info_compress();

exit;
?>