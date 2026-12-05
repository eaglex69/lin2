<?php
define('PROTECTOR', 1);
$queries = array(); $affected = 1; $fail = false;
function mysql_query($query) { global $queries, $fail; $queries[] = $query; return !$fail; }
function mysql_affected_rows() { global $affected; return $affected; }
require __DIR__.'/../inc/bank_deposit.php';
function check_bank($ok, $message) { if (!$ok) { fwrite(STDERR, "FAIL: $message\n"); exit(1); } }
check_bank(bank_deposit_amount('1000') === 1000 && bank_deposit_amount('100000000') === 100000000, 'limits');
foreach (array('999', '100000001', '-1', '1.5', '1e3', ' 1000', array('1000')) as $bad) check_bank(bank_deposit_amount($bad) === false, 'bad amount');
check_bank(bank_deposit_return(1001, 5, 2000, 1999) === 1001, 'early closure');
check_bank(bank_deposit_return(1001, 5, 2000, 2000) === 1051, 'maturity and rounding');
check_bank(strpos(bank_deposit_open(4, '1000', 100), 'открыт') !== false, 'open');
check_bank(strpos($queries[0], '`money`=`money`-1000') !== false && strpos($queries[0], '`money` >= 1010') !== false && strpos($queries[0], '`deposit_amount`=0') !== false && strpos($queries[0], '`deposit_until`=604900') !== false, 'atomic opening and term');
$bank = array('deposit_amount'=>1001, 'deposit_until'=>2000, 'deposit_rate'=>5);
check_bank(strpos(bank_deposit_close(4, $bank, 1999), 'без процентов') !== false, 'early notice');
check_bank(strpos(end($queries), '`money`=`money`+1001') !== false, 'early payout');
check_bank(strpos(bank_deposit_close(4, $bank, 2000), 'проценты') !== false, 'maturity notice');
check_bank(strpos(end($queries), '`money`=`money`+1051') !== false && strpos(end($queries), '`deposit_amount`=0') !== false, 'atomic close');
$affected = 0; check_bank(strpos(bank_deposit_close(4, $bank, 2000), 'уже закрыт') !== false, 'duplicate closure');
$fail = true; check_bank(strpos(bank_deposit_open(4, '1000', 100), 'Не удалось') !== false, 'database failure');
echo "Bank deposit tests passed\n";
