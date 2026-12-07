<?php
defined('PROTECTOR') or die('Error: restricted access');
include_once($path.'inc/clan_progress.php');
$clan_new_exp = clan_level_threshold($clan['lvl']);
