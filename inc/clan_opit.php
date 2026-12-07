<?php
defined('PROTECTOR') or die('Error: restricted access');
include_once($path.'inc/clan_progress.php');
$expcl = clan_level_percent($clan['lvl'], $clan['exp']);
