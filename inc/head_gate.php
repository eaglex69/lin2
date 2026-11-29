<?php
defined('PROTECTOR') or die('Error: restricted access');
/* ------------------------------------------------------------------
   Шапка страницы входа "Врата Теней".
   Используется вместо inc/head.php только для гостя на главной,
   чтобы отдать чистый HTML5-документ без старой табличной обёртки.
   Внизу страницу закрывает inc/endmain.php (он печатает </body></html>).
   ------------------------------------------------------------------ */

header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');
header('Content-type: text/html; charset=UTF-8');

echo '<!DOCTYPE html>' . "\n";
echo '<html lang="ru">' . "\n";
echo '<head>' . "\n";
echo '<meta charset="utf-8"/>' . "\n";
echo '<meta name="viewport" content="width=device-width, initial-scale=1"/>' . "\n";
echo '<title>Врата Теней — браузерная онлайн-RPG</title>' . "\n";
echo '<meta name="description" content="Врата Теней — браузерная онлайн-RPG в мире Lineage. Осады замков, кланы, PvP, ремёсла и охота. Выбери свой путь: воин, маг или разбойник."/>' . "\n";
echo '<link rel="stylesheet" href="/theme/login.css" type="text/css"/>' . "\n";
echo '</head>' . "\n";
echo '<body class="gate-body">' . "\n";
?>
