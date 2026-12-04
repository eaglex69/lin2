<?php
define('PROTECTOR', 1);
include('inc/path.php');
include($path.'inc/db.php');
include($path.'inc/auth.php');
include_once($path.'inc/chat_unread.php');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');
echo json_encode(array('unread' => ($user_id == 1 && !empty($log)) ? (bool)chat_has_unread($log) : false));
