<?php
defined('PROTECTOR') or die('Error: restricted access');

/* A deposit and the ordinary balance live on the same MyISAM row: moving
   money in either direction is one atomic UPDATE, not two separate writes. */
function bank_deposit_terms() { return array('days'=>7, 'rate'=>5, 'min'=>1000, 'max'=>100000000); }
function bank_deposit_init() {
    $columns = array('deposit_amount'=>'bigint(20) NOT NULL DEFAULT 0', 'deposit_until'=>'int unsigned NOT NULL DEFAULT 0', 'deposit_rate'=>'smallint unsigned NOT NULL DEFAULT 0');
    foreach ($columns as $name=>$type) {
        $result = mysql_query("SHOW COLUMNS FROM `bank` LIKE '$name'");
        if (!$result) return false;
        if (!mysql_num_rows($result) && !mysql_query("ALTER TABLE `bank` ADD COLUMN `$name` $type")) {
            $result = mysql_query("SHOW COLUMNS FROM `bank` LIKE '$name'");
            if (!$result || !mysql_num_rows($result)) return false;
        }
    }
    return true;
}
function bank_deposit_amount($value) {
    $terms = bank_deposit_terms();
    if (!is_string($value) || !preg_match('/^[0-9]{1,9}$/D', $value)) return false;
    $amount = (int)$value;
    return $amount >= $terms['min'] && $amount <= $terms['max'] ? $amount : false;
}
function bank_deposit_return($principal, $rate, $until, $now) {
    $principal = (int)$principal; $rate = (int)$rate;
    return $principal + ($now >= (int)$until ? intdiv($principal * $rate, 100) : 0);
}
function bank_deposit_open($id, $amount, $now) {
    $terms = bank_deposit_terms(); $id = (int)$id;
    $amount = bank_deposit_amount($amount);
    if ($id < 1 || $amount === false) return 'Укажите целую сумму от 1 000 до 100 000 000 Аден.';
    $until = (int)$now + $terms['days'] * 86400; $rate = $terms['rate'];
    $minimum = $amount + 10;
    $sql = "UPDATE `bank` SET `money`=`money`-$amount, `deposit_amount`=$amount, `deposit_until`=$until, `deposit_rate`=$rate WHERE `id`=$id AND `deposit_amount`=0 AND `money` >= $minimum LIMIT 1";
    if (!mysql_query($sql)) return 'Не удалось открыть вклад. Попробуйте позже.';
    if (mysql_affected_rows() !== 1) return 'Недостаточно средств на счёте или у вас уже есть вклад. На счёте должно остаться не менее 10 Аден.';
    return 'Вклад открыт. Сумма переведена с обычного счёта.';
}
function bank_deposit_close($id, $bank, $now) {
    $id = (int)$id;
    $principal = isset($bank['deposit_amount']) ? (int)$bank['deposit_amount'] : 0;
    $until = isset($bank['deposit_until']) ? (int)$bank['deposit_until'] : 0;
    $rate = isset($bank['deposit_rate']) ? (int)$bank['deposit_rate'] : 0;
    if ($id < 1 || $principal <= 0 || $until <= 0 || $rate < 0 || $rate > 100) return 'Активный вклад не найден.';
    $payout = bank_deposit_return($principal, $rate, $until, (int)$now);
    // Never overflow the signed bigint account balance.
    $sql = "UPDATE `bank` SET `money`=`money`+$payout, `deposit_amount`=0, `deposit_until`=0, `deposit_rate`=0 WHERE `id`=$id AND `deposit_amount`=$principal AND `deposit_until`=$until AND `deposit_rate`=$rate AND `money` <= 9223372036854775807-$payout LIMIT 1";
    if (!mysql_query($sql)) return 'Не удалось закрыть вклад. Попробуйте позже.';
    if (mysql_affected_rows() !== 1) return 'Вклад уже закрыт или на счёте недостаточно места для выплаты.';
    return $now >= $until ? 'Вклад закрыт. Сумма и проценты зачислены на ваш банковский счёт.' : 'Вклад закрыт досрочно. Сумма возвращена на счёт без процентов.';
}
