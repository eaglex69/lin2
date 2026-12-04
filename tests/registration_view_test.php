<?php
/* Exercise the existing registration form renderer without a database. */
$source = file_get_contents(__DIR__.'/../account.php');
$start = strpos($source, 'function first()');
$end = strpos($source, 'function goreg()', $start);
if ($start === false || $end === false) { echo "FAIL: form function missing\n"; exit(1); }
function reg_podpis($t) { return 'test-signature'; }
eval(substr($source, $start, $end - $start));
ob_start(); first(); $html = ob_get_clean();
function reg_check($ok, $message) { if (!$ok) { echo 'FAIL: '.$message."\n"; exit(1); } }
reg_check(strpos($html, 'Пустошь Теней') !== false, 'game title');
reg_check(strpos($html, 'action="account.php?mod=goreg" method="post"') !== false, 'original handler');
foreach (array('nick', 'pass', 'repass', 't', 'tp', 'email2') as $field) reg_check(strpos($html, 'name="'.$field.'"') !== false, 'field '.$field);
reg_check(strpos($html, 'test-signature') !== false && strpos($html, 'rules.php') !== false, 'signature and rules retained');
reg_check(substr_count($html, '<form') === 1 && substr_count($html, '</form>') === 1, 'form closed');
reg_check(strpos($html, 'index.php') !== false, 'login link');
$boss = file_get_contents(__DIR__.'/../wboss.php');
reg_check(strpos($boss, 'height:clamp(100px,24vh,180px);object-fit:contain') !== false, 'boss portrait constrained');
reg_check(strpos($boss, 'wboss.php?mod=udar') !== false, 'attack link retained');
echo "Registration and boss view tests passed\n";
