<?php
// Парная часть мёртвого gk.php, из того же чужого движка:
//   - колонки udata0/udata8/udata9/udata20/udata23/udata37 в users
//     отсутствуют, поэтому каждый запрос падал с Unknown column;
//   - таблицы getekeeper нет в схеме.
// Перемещение между городами выполняет portal.php (case 'go'), там же
// списывается стоимость портала и проверяется уровень.
header('Location: portal.php');
exit;
?>
