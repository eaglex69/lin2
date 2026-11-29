<?php
defined('PROTECTOR') or die('Error: restricted access');
/* ------------------------------------------------------------------
   Шапка страницы входа "Тёмные миры".
   Используется вместо inc/head.php только для гостя на главной,
   чтобы отдать чистый HTML5-документ без старой табличной обёртки.
   Внизу страницу закрывает inc/foot_gate.php.
   ------------------------------------------------------------------ */

header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Content-type: text/html; charset=UTF-8');

echo '<!DOCTYPE html>' . "\n";
echo '<html lang="ru">' . "\n";
echo '<head>' . "\n";
echo '<meta name="theme-color" content="#0a0d13"/>' . "\n";
echo '<meta charset="utf-8"/>' . "\n";
echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>' . "\n";
echo '<title>Тёмные миры — браузерная RPG</title>' . "\n";
echo '<meta name="description" content="Тёмные миры — браузерная онлайн-RPG. Осады замков, кланы, PvP, ремёсла и охота. Коснись печати и войди в Тёмные миры."/>' . "\n";
echo '<link rel="stylesheet" href="/theme/gate.css" type="text/css"/>' . "\n";
echo '</head>' . "\n";
echo '<body class="gate-body">' . "\n";
?>
