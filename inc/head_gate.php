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
/* Описание и ключевые слова те же, что и на внутренних страницах
   (inc/head.php): гостевая страница - единственное, что видят
   поисковики, поэтому текст должен совпадать. */
echo '<meta name="description" content="Погрузись в мир, где сталь решает всё, а слава достаётся лишь самым стойким. В lin2.lol оживают легенды Эпохи Хаоса: древние расы ведут вечную борьбу за власть, гильдии плетут интриги, а каждый шаг может стать решающим. Исследуй бескрайние земли, сражайся с легендарными монстрами и завоюй своё место в истории этого жестокого, но прекрасного мира. Готов ли ты вписать своё имя в летописи?"/>' . "\n";
echo '<meta name="keywords" content="lineage 2 mobile; lineage 2M; l2M; lineage 2: revolution; л2 мобайл; ла2 мобайл; lineage 2 на телефоне; lineage 2 для смартфона"/>' . "\n";
echo '<link rel="stylesheet" href="/theme/gate.css" type="text/css"/>' . "\n";
echo '<link rel="stylesheet" href="/theme/legend.css" type="text/css"/>' . "\n";
echo '</head>' . "\n";
echo '<body class="gate-body">' . "\n";
?>
