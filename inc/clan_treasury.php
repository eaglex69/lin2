<?php
defined('PROTECTOR') or die('Error: restricted access');
// MyISAM: a user's reserved payment and the clan's credit marker are each
// committed in one row; the shared clan lock serializes recovery and deposits.
function clan_treasury_schema() {
    $columns=array('users'=>array('clan_deposit_amount'=>'bigint NOT NULL DEFAULT 0','clan_deposit_target'=>'int NOT NULL DEFAULT 0','clan_deposit_credited'=>'tinyint NOT NULL DEFAULT 0'), 'clan'=>array('treasury_pending_user'=>'int NOT NULL DEFAULT 0'));
    foreach ($columns as $table=>$fields) foreach ($fields as $name=>$type) {
        $r=mysql_query("SHOW COLUMNS FROM `$table` LIKE '$name'"); if (!$r) return false;
        if (!mysql_num_rows($r) && !mysql_query("ALTER TABLE `$table` ADD COLUMN `$name` $type")) {
            $r=mysql_query("SHOW COLUMNS FROM `$table` LIKE '$name'"); if (!$r || !mysql_num_rows($r)) return false;
        }
    }
    return true;
}
function clan_treasury_amount($value) {
    if (!is_string($value) || !preg_match('/^[0-9]{1,10}$/D',$value)) return false;
    $n=(int)$value; return $n>=1 && $n<=1000000000 ? $n : false;
}
function clan_treasury_lock($clanId) {
    $lock='clan_shop_'.(int)$clanId; $r=mysql_query("SELECT GET_LOCK('$lock',5) AS `acquired`"); $row=$r ? mysql_fetch_assoc($r) : false;
    return $row && (int)$row['acquired']===1;
}
function clan_treasury_unlock($clanId) { $lock='clan_shop_'.(int)$clanId; mysql_query("SELECT RELEASE_LOCK('$lock')"); }
// Must hold the clan lock. A nonzero clan marker means the credit already
// happened, even if the player's reservation has not yet been cleared.
function clan_treasury_clear_credited($userId,$clanId,$amount) {
    $userId=(int)$userId; $clanId=(int)$clanId; $amount=(int)$amount;
    return mysql_query("UPDATE `users` SET `clan_deposit_target`=0,`clan_deposit_amount`=0,`clan_deposit_credited`=0 WHERE `id`=$userId AND `clan_deposit_target`=$clanId AND `clan_deposit_amount`=$amount AND `clan_deposit_credited`=1 LIMIT 1") && mysql_affected_rows()===1;
}
function clan_treasury_finish_marker($clanId) {
    $clanId=(int)$clanId;
    $r=mysql_query("SELECT `treasury_pending_user` FROM `clan` WHERE `id`=$clanId LIMIT 1"); $clan=$r ? mysql_fetch_assoc($r) : false;
    if (!$clan) return false;
    $userId=(int)$clan['treasury_pending_user']; if (!$userId) return true;
    $r=mysql_query("SELECT `clan_deposit_target`,`clan_deposit_amount`,`clan_deposit_credited` FROM `users` WHERE `id`=$userId LIMIT 1"); $user=$r ? mysql_fetch_assoc($r) : false;
    if (!$user) return false;
    $target=(int)$user['clan_deposit_target']; $amount=(int)$user['clan_deposit_amount']; $credited=(int)$user['clan_deposit_credited'];
    if ($target!==$clanId || $amount<1 || ($credited!==0 && $credited!==1)) return false;
    if (!$credited && (!mysql_query("UPDATE `users` SET `clan_deposit_credited`=1 WHERE `id`=$userId AND `clan_deposit_target`=$clanId AND `clan_deposit_amount`=$amount AND `clan_deposit_credited`=0 LIMIT 1") || mysql_affected_rows()!==1)) return false;
    if (!mysql_query("UPDATE `clan` SET `treasury_pending_user`=0 WHERE `id`=$clanId AND `treasury_pending_user`=$userId LIMIT 1") || mysql_affected_rows()!==1) return false;
    return clan_treasury_clear_credited($userId,$clanId,$amount);
}
function clan_treasury_recover_user_locked($userId,$clanId) {
    $userId=(int)$userId; $clanId=(int)$clanId;
    if (!clan_treasury_finish_marker($clanId)) return false;
    $r=mysql_query("SELECT `clan_deposit_target`,`clan_deposit_amount`,`clan_deposit_credited` FROM `users` WHERE `id`=$userId LIMIT 1"); $user=$r ? mysql_fetch_assoc($r) : false;
    if (!$user) return false;
    $target=(int)$user['clan_deposit_target']; $amount=(int)$user['clan_deposit_amount']; $credited=(int)$user['clan_deposit_credited'];
    if ($target===0 && $amount===0 && $credited===0) return true;
    if ($target!==$clanId || $amount<1 || $amount>1000000000) return false;
    if ($credited===1) return clan_treasury_clear_credited($userId,$clanId,$amount);
    if ($credited!==0) return false;
    $sql="UPDATE `clan` SET `aden`=COALESCE(`aden`,0)+$amount,`treasury_pending_user`=$userId WHERE `id`=$clanId AND `treasury_pending_user`=0 AND COALESCE(`aden`,0)<=9223372036854775807-$amount LIMIT 1";
    if (!mysql_query($sql) || mysql_affected_rows()!==1) return false;
    return clan_treasury_finish_marker($clanId);
}
function clan_treasury_recover_user($userId,$clanId) {
    if (!clan_treasury_lock($clanId)) return false;
    $ok=clan_treasury_recover_user_locked($userId,$clanId); clan_treasury_unlock($clanId); return $ok;
}
function clan_treasury_deposit($userId,$clanId,$amount) {
    $userId=(int)$userId; $clanId=(int)$clanId; $amount=clan_treasury_amount($amount);
    if ($userId<=0 || $clanId<=0 || $amount===false) return 'Укажите целое количество аден от 1 до 1 000 000 000.';
    if (!clan_treasury_lock($clanId)) return 'Казна занята, повторите попытку.';
    $message=clan_treasury_deposit_locked($userId,$clanId,$amount); clan_treasury_unlock($clanId); return $message;
}
function clan_treasury_deposit_locked($userId,$clanId,$amount) {
    if (!clan_treasury_recover_user_locked($userId,$clanId)) return 'Не удалось завершить предыдущий перевод. Обратитесь к администрации.';
    $r=mysql_query("SELECT `aden` FROM `clan` WHERE `id`=$clanId AND COALESCE(`aden`,0)<=9223372036854775807-$amount LIMIT 1");
    $current=$r ? mysql_fetch_assoc($r) : false;
    if (!$current) return 'В казне недостаточно места для этой суммы.';
    $sql="UPDATE `users` SET `money`=`money`-$amount, `clan_deposit_amount`=$amount, `clan_deposit_target`=$clanId WHERE `id`=$userId AND `money` >= $amount AND `clan_deposit_target`=0 AND `clan_deposit_amount`=0 AND `clan_deposit_credited`=0 AND EXISTS (SELECT 1 FROM `clan` WHERE `id`=$clanId AND `lider`=`users`.`clan`) LIMIT 1";
    if (!mysql_query($sql)) return 'Не удалось подготовить перевод.';
    if (mysql_affected_rows()!==1) return 'Недостаточно аден или вы больше не состоите в этом клане.';
    if (!clan_treasury_recover_user_locked($userId,$clanId)) return 'Адена списана и ожидает зачисления. Откройте казну ещё раз или обратитесь к администрации.';
    return 'В казну клана внесено '.number_format($amount,0,',',' ').' аден.';
}
