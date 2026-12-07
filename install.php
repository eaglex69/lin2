<?php
/**
 * Установщик «Пустошь Теней» / lin2.
 *
 * Намеренно написан на mysqli и длинных тегах <?php, чтобы запускаться
 * и на PHP 5, и на PHP 7/8 - иначе он не смог бы сообщить о том, что
 * сам движок на такой версии не заработает.
 *
 * Шаги: проверка окружения -> подключение к БД -> импорт shema.sql ->
 * создание администратора -> запись inc/config.php и самоудаление.
 *
 * После установки появляется inc/config.php, и повторный запуск
 * блокируется, чтобы случайно не залить дамп поверх живой базы.
 */

error_reporting(E_ALL);
ini_set('display_errors', '1');
@set_time_limit(0);
session_start();

/* Начиная с PHP 8.1 mysqli при любой ошибке бросает исключение, а весь
   установщик написан в старом стиле "запрос вернул false - разбираемся".
   Без этой строки первая же мелочь (таблица уже есть, строка-дубль,
   неверный пароль) вылетает необработанным Fatal error вместо понятного
   сообщения на экране. Возвращаем поведение PHP 5. */
if (function_exists('mysqli_report')) {
    mysqli_report(defined('MYSQLI_REPORT_OFF') ? MYSQLI_REPORT_OFF : 0);
}

define('DUMP_FILE',   'shema.sql');
define('CONFIG_FILE', 'inc/config.php');
define('TIME_BUDGET', 15);   // секунд на один проход импорта

$step = isset($_GET['step']) ? (int)$_GET['step'] : 1;

/* ------------------------------------------------------------------ */
/* Защита от повторной установки                                       */
/* ------------------------------------------------------------------ */
$already = file_exists(CONFIG_FILE);
if ($already && $step < 90) {
    render_head();
    echo '<div class="box err"><h2>Игра уже установлена</h2>'
       . '<p>Файл <code>' . CONFIG_FILE . '</code> существует, значит установка уже выполнялась.</p>'
       . '<p>Если установку нужно пройти заново — удалите <code>' . CONFIG_FILE . '</code> вручную. '
       . 'Имейте в виду: повторный импорт дампа затрёт текущую базу со всеми игроками.</p>'
       . '<p><a class="btn" href="install.php?step=99">Удалить установщик</a></p></div>';
    render_foot();
    exit;
}

/* ------------------------------------------------------------------ */
/* Вспомогательные функции                                             */
/* ------------------------------------------------------------------ */

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function db_connect($host, $user, $pass, $name = null) {
    try {
        $link = @new mysqli($host, $user, $pass, $name);
    } catch (Exception $e) {
        return array(null, $e->getMessage());
    }
    if ($link->connect_errno) {
        return array(null, $link->connect_error);
    }
    @$link->set_charset('utf8');
    return array($link, null);
}

/**
 * Разбор SQL-дампа на отдельные запросы.
 *
 * Простой explode(';') здесь не годится: в дампе есть точки с запятой
 * внутри строк (названия мобов, тексты писем) и комментарии. Поэтому
 * идём посимвольно и учитываем кавычки ' " `, экранирование обратным
 * слэшем, удвоенную кавычку '' , однострочные комментарии -- и #
 * и блочные комментарии. Условные комментарии MySQL
 * (открывающиеся восклицательным знаком) сохраняем - их исполняет сервер.
 */
function sql_split($sql) {
    $out = array();
    $buf = '';
    $len = strlen($sql);
    $i = 0;
    $q = false;            // текущая кавычка или false

    while ($i < $len) {
        $c = $sql[$i];

        if ($q !== false) {
            $buf .= $c;
            if ($c === '\\' && $q !== '`') {        // экранированный символ
                if ($i + 1 < $len) { $buf .= $sql[$i + 1]; $i += 2; continue; }
            }
            if ($c === $q) {
                if ($i + 1 < $len && $sql[$i + 1] === $q) {   // '' внутри строки
                    $buf .= $sql[$i + 1]; $i += 2; continue;
                }
                $q = false;
            }
            $i++;
            continue;
        }

        // вне строки: комментарии
        if ($c === '-' && $i + 2 < $len && $sql[$i + 1] === '-'
            && ($sql[$i + 2] === ' ' || $sql[$i + 2] === "\t" || $sql[$i + 2] === "\n")) {
            $nl = strpos($sql, "\n", $i);
            $i = ($nl === false) ? $len : $nl + 1;
            continue;
        }
        if ($c === '#') {
            $nl = strpos($sql, "\n", $i);
            $i = ($nl === false) ? $len : $nl + 1;
            continue;
        }
        if ($c === '/' && $i + 1 < $len && $sql[$i + 1] === '*') {
            $cond = ($i + 2 < $len && $sql[$i + 2] === '!');   // /*! ... */
            $end  = strpos($sql, '*/', $i + 2);
            if ($end === false) { $i = $len; continue; }
            if ($cond) { $buf .= substr($sql, $i, $end + 2 - $i); }
            $i = $end + 2;
            continue;
        }

        if ($c === "'" || $c === '"' || $c === '`') { $q = $c; $buf .= $c; $i++; continue; }

        if ($c === ';') {
            $stmt = trim($buf);
            if ($stmt !== '') { $out[] = $stmt; }
            $buf = '';
            $i++;
            continue;
        }

        $buf .= $c;
        $i++;
    }

    $stmt = trim($buf);
    if ($stmt !== '') { $out[] = $stmt; }
    return $out;
}

function render_head() {
    echo '<!DOCTYPE html><html lang="ru"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>Установка «Пустошь Теней»</title><style>'
       . 'body{background:#1b1b1f;color:#ddd;font:15px/1.55 -apple-system,Segoe UI,Roboto,sans-serif;margin:0;padding:24px}'
       . '.wrap{max-width:720px;margin:0 auto}'
       . 'h1{font-size:22px;color:#f4d06e;margin:0 0 4px}'
       . 'h2{font-size:18px;margin:0 0 12px;color:#fff}'
       . '.sub{color:#888;margin:0 0 22px;font-size:13px}'
       . '.box{background:#26262c;border:1px solid #35353d;border-radius:8px;padding:18px 20px;margin-bottom:16px}'
       . '.ok{border-left:3px solid #4caf50}.err{border-left:3px solid #e05252}.warn{border-left:3px solid #e0a052}'
       . 'table{width:100%;border-collapse:collapse}td{padding:6px 4px;border-bottom:1px solid #32323a;vertical-align:top}'
       . 'td.s{width:84px;font-weight:600}.g{color:#4caf50}.r{color:#e05252}.y{color:#e0a052}'
       . 'label{display:block;margin:12px 0 4px;font-size:13px;color:#aaa}'
       . 'input{width:100%;box-sizing:border-box;padding:9px 11px;background:#1b1b1f;border:1px solid #3a3a44;'
       . 'border-radius:5px;color:#eee;font-size:15px}'
       . '.btn{display:inline-block;margin-top:18px;padding:10px 22px;background:#f4d06e;color:#1b1b1f;'
       . 'border:0;border-radius:5px;font-size:15px;font-weight:600;cursor:pointer;text-decoration:none}'
       . '.btn.d{background:#e05252;color:#fff}'
       . 'code{background:#1b1b1f;padding:1px 5px;border-radius:3px;font-size:13px;color:#f4d06e}'
       . '.bar{height:7px;background:#1b1b1f;border-radius:4px;overflow:hidden;margin:14px 0}'
       . '.bar i{display:block;height:100%;background:#f4d06e}'
       . 'ul{margin:8px 0 0 18px;padding:0}li{margin:4px 0}'
       . '</style><link rel="stylesheet" href="/theme/legend.css"></head><body class="utility-page"><div class="wrap">'
       . '<h1>Установка «Пустошь Теней»</h1><p class="sub">Браузерная L2-игра · установка в четыре шага</p>';
}

function render_foot() { echo '</div></body></html>'; }

/* ================================================================== */
/* Шаг 1. Проверка окружения                                          */
/* ================================================================== */
if ($step === 1) {
    render_head();
    $rows = array();
    $fatal = false;

    // Движок переведён на PHP 8: старые mysql_* подменяются слоем
    // inc/mysql_compat.php поверх mysqli, поэтому годится и 5.3, и 8.x.
    if (version_compare(PHP_VERSION, '5.3', '<')) {
        $rows[] = array('r', 'PHP ' . PHP_VERSION, 'Слишком старая версия, нужна хотя бы 5.3.');
        $fatal = true;
    } else {
        $rows[] = array('g', 'PHP ' . PHP_VERSION, 'Подходит.');
    }

    // Слой совместимости обязателен на PHP 7 и новее.
    if (!file_exists('inc/mysql_compat.php')) {
        if (version_compare(PHP_VERSION, '7.0', '>=')) {
            $rows[] = array('r', 'inc/mysql_compat.php',
                'Файл отсутствует. На PHP 7 и новее без него движок не работает: '
              . 'функции <code>mysql_*</code> из ядра удалены. Загрузите файл из сборки.');
            $fatal = true;
        } else {
            $rows[] = array('y', 'inc/mysql_compat.php',
                'Файл отсутствует. На этой версии PHP не обязателен, но при переезде '
              . 'на PHP 7 или 8 движок без него не запустится.');
        }
    } else {
        $rows[] = array('g', 'inc/mysql_compat.php', 'На месте.');
    }

    // Короткие теги переведены в <?php, так что это уже не критично.
    if (!ini_get('short_open_tag')) {
        $rows[] = array('g', 'short_open_tag',
            'Выключен. Это нормально: все файлы движка открываются полным '
          . '<code>&lt;?php</code>.');
    } else {
        $rows[] = array('g', 'short_open_tag', 'Включён. На работу не влияет.');
    }

    foreach (array('mysqli' => true, 'session' => true,
                   'mbstring' => false, 'gd' => false) as $ext => $req) {
        if (extension_loaded($ext)) {
            $rows[] = array('g', $ext, 'Установлено.');
        } elseif ($req) {
            $note = ($ext === 'mysqli')
                ? 'Не установлено. На нём работают и установщик, и весь движок.'
                : 'Не установлено, без него установщик работать не может.';
            $rows[] = array('r', $ext, $note);
            $fatal = true;
        } else {
            $rows[] = array('y', $ext, 'Не установлено. Не критично, но часть функций может не работать.');
        }
    }

    if (!is_readable(DUMP_FILE)) {
        $rows[] = array('r', DUMP_FILE, 'Файл не найден рядом с установщиком.');
        $fatal = true;
    } else {
        $rows[] = array('g', DUMP_FILE, 'Найден, ' . round(filesize(DUMP_FILE) / 1048576, 1) . ' МБ.');
    }

    if (!is_writable('inc')) {
        $rows[] = array('r', 'inc/', 'Каталог недоступен для записи — установщик не сможет '
          . 'создать <code>inc/config.php</code>. Поставьте права 755 или 777.');
        $fatal = true;
    } else {
        $rows[] = array('g', 'inc/', 'Доступен для записи.');
    }

    echo '<div class="box"><h2>Шаг 1 из 4 — проверка сервера</h2><table>';
    foreach ($rows as $r) {
        echo '<tr><td class="s ' . $r[0] . '">' . ($r[0] === 'g' ? '✓' : ($r[0] === 'r' ? '✕' : '!'))
           . ' ' . h($r[1]) . '</td><td>' . $r[2] . '</td></tr>';
    }
    echo '</table>';

    if ($fatal) {
        echo '<p class="r" style="margin-top:16px">Пока отмеченное красным не исправлено, '
           . 'продолжать нельзя.</p><p><a class="btn" href="install.php">Проверить снова</a></p>';
    } else {
        echo '<p><a class="btn" href="install.php?step=2">Дальше</a></p>';
    }
    echo '</div>';
    render_foot();
    exit;
}

/* ================================================================== */
/* Шаг 2. Подключение к базе                                          */
/* ================================================================== */
if ($step === 2) {
    render_head();
    $err = '';
    $v = array('host' => 'localhost', 'user' => '', 'pass' => '', 'name' => '');
    foreach ($v as $k => $d) { if (isset($_POST[$k])) { $v[$k] = $_POST[$k]; } }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if ($v['user'] === '' || $v['name'] === '') {
            $err = 'Заполните имя пользователя и название базы.';
        } else {
            list($link, $e) = db_connect($v['host'], $v['user'], $v['pass']);
            if (!$link) {
                $err = 'Не удалось подключиться: ' . h($e);
            } else {
                $esc = str_replace('`', '``', $v['name']);
                if (!@$link->select_db($v['name'])) {
                    if (!empty($_POST['create'])) {
                        if (!$link->query("CREATE DATABASE `$esc` DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci")) {
                            $err = 'База не существует и создать её не вышло: ' . h($link->error);
                        } elseif (!@$link->select_db($v['name'])) {
                            $err = 'База создана, но подключиться к ней не удалось.';
                        }
                    } else {
                        $err = 'База <code>' . h($v['name']) . '</code> не найдена. '
                             . 'Отметьте «создать базу», если у пользователя есть на это права.';
                    }
                }
                if ($err === '') {
                    $n = 0;
                    if ($res = $link->query("SHOW TABLES")) { $n = $res->num_rows; }
                    $_SESSION['ins_db'] = $v;
                    $_SESSION['ins_tables'] = $n;
                    $link->close();
                    header('Location: install.php?step=3');
                    exit;
                }
                $link->close();
            }
        }
    }

    echo '<div class="box"><h2>Шаг 2 из 4 — база данных</h2>';
    if ($err) { echo '<p class="r">' . $err . '</p>'; }
    echo '<p class="sub">Доступы выдаёт панель хостинга. Установщик сохранит их в '
       . '<code>inc/config.php</code>, в сам код они не попадут.</p>'
       . '<form method="post" action="install.php?step=2">'
       . '<label>Сервер MySQL</label><input name="host" value="' . h($v['host']) . '">'
       . '<label>Пользователь</label><input name="user" value="' . h($v['user']) . '">'
       . '<label>Пароль</label><input name="pass" type="password" value="' . h($v['pass']) . '">'
       . '<label>Название базы</label><input name="name" value="' . h($v['name']) . '">'
       . '<label style="margin-top:14px"><input type="checkbox" name="create" value="1" '
       . 'style="width:auto;margin-right:7px">Создать базу, если её ещё нет</label>'
       . '<button class="btn" type="submit">Проверить подключение</button></form></div>';
    render_foot();
    exit;
}

/* ================================================================== */
/* Шаг 3. Импорт дампа                                                */
/* ================================================================== */
if ($step === 3) {
    if (empty($_SESSION['ins_db'])) { header('Location: install.php?step=2'); exit; }
    $v = $_SESSION['ins_db'];
    $from = isset($_GET['i']) ? (int)$_GET['i'] : 0;

    // показываем предупреждение, если в базе уже есть таблицы
    if ($from === 0 && !isset($_GET['go']) && !empty($_SESSION['ins_tables'])) {
        render_head();
        echo '<div class="box warn"><h2>Шаг 3 из 4 — в базе уже есть данные</h2>'
           . '<p>В выбранной базе найдено таблиц: <b>' . (int)$_SESSION['ins_tables'] . '</b>.</p>'
           . '<p>Импорт выполняет <code>CREATE TABLE IF NOT EXISTS</code>, то есть существующие '
           . 'таблицы он не тронет, но добавит строки из дампа в те, что совпадут по имени. '
           . 'Если это рабочая база с игроками — остановитесь и сделайте резервную копию.</p>'
           . '<p>Если прошлая установка оборвалась на полпути и база осталась наполовину '
           . 'залитой, выберите второй вариант: он сносит все таблицы и импортирует дамп '
           . 'начисто. Данные игроков при этом теряются безвозвратно.</p>'
           . '<p><a class="btn" href="install.php?step=3&amp;go=1">Дозалить поверх</a> '
           . '<a class="btn d" href="install.php?step=3&amp;go=1&amp;wipe=1" '
           . 'onclick="return confirm(\'Все таблицы в базе будут удалены. Продолжить?\')">'
           . 'Очистить базу и импортировать заново</a> '
           . '<a class="btn" style="background:#3a3a44;color:#ddd" href="install.php?step=2">Назад</a></p>'
           . '</div>';
        render_foot();
        exit;
    }

    list($link, $e) = db_connect($v['host'], $v['user'], $v['pass'], $v['name']);
    if (!$link) {
        render_head();
        echo '<div class="box err"><h2>Потеряно соединение с базой</h2><p>' . h($e) . '</p>'
           . '<p><a class="btn" href="install.php?step=2">Назад</a></p></div>';
        render_foot();
        exit;
    }

    /* Очистка базы перед импортом - только на первом проходе и только по
       отдельной кнопке. Нужна после оборванной установки: таблицы уже
       созданы, часть строк залита, и дозаливка наплодила бы дубли. */
    if ($from === 0 && !empty($_GET['wipe'])) {
        $tabs = array();
        if ($res = $link->query('SHOW TABLES')) {
            while ($row = $res->fetch_row()) { $tabs[] = $row[0]; }
        }
        if ($tabs) {
            $link->query('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($tabs as $t) {
                $link->query('DROP TABLE IF EXISTS `' . str_replace('`', '``', $t) . '`');
            }
            $link->query('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    $stmts = sql_split(file_get_contents(DUMP_FILE));
    $total = count($stmts);
    $start = time();
    $done  = $from;
    $fail  = array();

    while ($done < $total) {
        $q = $stmts[$done];
        /* На PHP 8.1+ отчёты об ошибках mysqli выключены выше, но хостер
           мог включить их обратно через auto_prepend - поэтому исключение
           ловим и здесь, иначе вместо понятного списка ошибок установщик
           упал бы с Fatal error. */
        $ok = false; $eno = 0; $etx = '';
        try {
            $ok = $link->query($q);
            if (!$ok) { $eno = $link->errno; $etx = $link->error; }
        } catch (Exception $ex) {
            $eno = (int)$ex->getCode();
            $etx = $ex->getMessage();
        }
        if (!$ok) {
            // дубликаты и уже существующие таблицы при повторе не считаем ошибкой
            if (!in_array($eno, array(1050, 1060, 1061, 1062, 1068, 1091))) {
                $fail[] = array($done, $eno, $etx, substr($q, 0, 120));
            }
        }
        $done++;
        if (count($fail) > 8) { break; }
        if (time() - $start >= TIME_BUDGET) { break; }
    }
    $link->close();

    if ($fail) {
        render_head();
        echo '<div class="box err"><h2>Импорт прерван</h2><ul>';
        foreach ($fail as $f) {
            echo '<li>запрос #' . (int)$f[0] . ', ошибка ' . (int)$f[1] . ': ' . h($f[2])
               . '<br><code>' . h($f[3]) . '…</code></li>';
        }
        echo '</ul><p>Если база осталась наполовину залитой, вернитесь назад и выберите '
           . '«Очистить базу и импортировать заново».</p>'
           . '<p><a class="btn" href="install.php?step=2">Назад к настройкам базы</a></p></div>';
        render_foot();
        exit;
    }

    if ($done < $total) {
        $pct = round($done / $total * 100);
        render_head();
        echo '<div class="box"><h2>Шаг 3 из 4 — импорт базы</h2>'
           . '<div class="bar"><i style="width:' . $pct . '%"></i></div>'
           . '<p>Выполнено ' . $done . ' из ' . $total . ' запросов (' . $pct . '%). '
           . 'Страница обновится сама.</p></div>'
           . '<meta http-equiv="refresh" content="0;url=install.php?step=3&amp;go=1&amp;i=' . $done . '">';
        render_foot();
        exit;
    }

    render_head();
    echo '<div class="box ok"><h2>Шаг 3 из 4 — база импортирована</h2>'
       . '<p>Выполнено запросов: ' . $total . '.</p>'
       . '<p><a class="btn" href="install.php?step=4">Дальше — создать администратора</a></p></div>';
    render_foot();
    exit;
}

/* ================================================================== */
/* Шаг 4. Администратор                                               */
/* ================================================================== */
if ($step === 4) {
    if (empty($_SESSION['ins_db'])) { header('Location: install.php?step=2'); exit; }
    $v = $_SESSION['ins_db'];
    $err = '';
    $f = array('nick' => '', 'pass' => '', 'pass2' => '', 'email' => '',
               'storona' => 'human', 'klas' => 'fighert', 'pol' => 'm');
    foreach ($f as $k => $d) { if (isset($_POST[$k])) { $f[$k] = $_POST[$k]; } }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $cities = array('human' => 'Talking Island Village', 'gnom' => 'Dwarven Village',
                        'elf' => 'Elven Village', 'darkelf' => 'Dark Elven Village',
                        'ork' => 'Orc Village');
        $bonus  = array('human' => 50, 'gnom' => 100, 'elf' => 60, 'darkelf' => 75, 'ork' => 100);

        if (!preg_match('~^[a-zA-Z0-9-]{3,15}$~', $f['nick'])) {
            $err = 'Ник: латиница, цифры и дефис, от 3 до 15 символов. '
                 . 'Так же проверяет регистрация в игре.';
        } elseif (strlen($f['pass']) < 4) {
            $err = 'Пароль короче 4 символов.';
        } elseif ($f['pass'] !== $f['pass2']) {
            $err = 'Пароли не совпадают.';
        } elseif (!isset($cities[$f['storona']])) {
            $err = 'Неизвестная раса.';
        } elseif ($f['klas'] !== 'fighert' && $f['klas'] !== 'wizard') {
            $err = 'Неизвестный класс.';
        } elseif ($f['storona'] === 'gnom' && $f['klas'] === 'wizard') {
            $err = 'Гномы не могут быть магами — так же считает и сама игра.';
        } else {
            list($link, $e) = db_connect($v['host'], $v['user'], $v['pass'], $v['name']);
            if (!$link) {
                $err = 'Нет соединения с базой: ' . h($e);
            } else {
                $nick = $link->real_escape_string($f['nick']);
                $r = $link->query("SELECT id FROM `account` WHERE `nick`='$nick' LIMIT 1");
                $r2 = $link->query("SELECT id FROM `users` WHERE `usr`='$nick' LIMIT 1");
                if (($r && $r->num_rows) || ($r2 && $r2->num_rows)) {
                    $err = 'Такой ник уже занят в базе.';
                } else {
                    $all  = $bonus[$f['storona']];
                    $city = $cities[$f['storona']];
                    if ($f['klas'] === 'wizard') {
                        $hp = 100 + $all; $mp = 100 + $all;
                        $patt = 23; $matt = 56; $pdef = 63; $mdef = 52;
                    } else {
                        $hp = 120 + $all; $mp = 80 + $all;
                        $patt = 55; $matt = 21; $pdef = 68; $mdef = 49;
                    }
                    $md5   = md5($f['pass']);
                    $mail  = $link->real_escape_string($f['email']);
                    $ip    = $link->real_escape_string(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
                    $pol   = ($f['pol'] === 'w') ? 'w' : 'm';
                    $st    = $link->real_escape_string($f['storona']);
                    $kl    = $link->real_escape_string($f['klas']);
                    $cityE = $link->real_escape_string($city);
                    $now   = time();

                    // 1. аккаунт (его проверяет inc/auth.php)
                    $link->query("INSERT INTO `account` SET `nick`='$nick', `pass`='$md5',
                        `email`='$mail', `ip`='$ip', `lvisit`='$now'");
                    $uid = $link->insert_id;

                    // 2. персонаж; dostup=5 - полный доступ, adm_panel требует >=4
                    $link->query("INSERT INTO `users` SET
                        `usr`='$nick', `pass`='$md5', `email`='$mail', `ip`='$ip',
                        `pol`='$pol', `storona`='$st', `klas`='$kl', `city`='$cityE',
                        `lvl`='0', `exp`='0', `skill`='3', `money`='0', `almaz`='0',
                        `hp`='$hp', `hpall`='$hp', `mp`='$mp', `mpall`='$mp',
                        `patt`='$patt', `matt`='$matt', `pdef`='$pdef', `mdef`='$mdef',
                        `lvisit`='$now', `account`='$uid', `dostup`='5'");
                    $pid = $link->insert_id;

                    // 3. стартовая локация и регенерация - без них персонаж нерабочий
                    $link->query("INSERT INTO `mesto` SET `usr`='$nick', `place`='main',
                        `page`='0', `mesto`='Shadow of the Monster Tree', `city`='0'");
                    $link->query("INSERT INTO `regenerator` SET `usr`='$nick', `last`='$now'");

                    // 4. делаем персонажа активным в аккаунте
                    $link->query("UPDATE `account` SET `active`='$pid' WHERE `id`='$uid'");
                    $link->close();

                    $_SESSION['ins_admin'] = $f['nick'];
                    header('Location: install.php?step=5');
                    exit;
                }
                $link->close();
            }
        }
    }

    render_head();
    echo '<div class="box"><h2>Шаг 4 из 4 — администратор</h2>';
    if ($err) { echo '<p class="r">' . $err . '</p>'; }
    echo '<p class="sub">Создаются сразу и аккаунт, и персонаж с полными правами '
       . '(<code>dostup = 5</code>) — то есть доступ в админ-панель.</p>'
       . '<form method="post" action="install.php?step=4">'
       . '<label>Ник (латиница, цифры, дефис)</label><input name="nick" value="' . h($f['nick']) . '">'
       . '<label>Пароль</label><input name="pass" type="password">'
       . '<label>Пароль ещё раз</label><input name="pass2" type="password">'
       . '<label>E-mail (можно оставить пустым)</label><input name="email" value="' . h($f['email']) . '">'
       . '<label>Раса</label><select name="storona" style="width:100%;padding:9px;background:#1b1b1f;'
       . 'border:1px solid #3a3a44;border-radius:5px;color:#eee">';
    foreach (array('human' => 'Человек', 'elf' => 'Эльф', 'darkelf' => 'Тёмный эльф',
                   'ork' => 'Орк', 'gnom' => 'Гном') as $k => $n) {
        echo '<option value="' . $k . '"' . ($f['storona'] === $k ? ' selected' : '') . '>' . $n . '</option>';
    }
    echo '</select><label>Класс</label><select name="klas" style="width:100%;padding:9px;'
       . 'background:#1b1b1f;border:1px solid #3a3a44;border-radius:5px;color:#eee">'
       . '<option value="fighert"' . ($f['klas'] === 'fighert' ? ' selected' : '') . '>Воин</option>'
       . '<option value="wizard"' . ($f['klas'] === 'wizard' ? ' selected' : '') . '>Маг</option>'
       . '</select><label>Пол</label><select name="pol" style="width:100%;padding:9px;'
       . 'background:#1b1b1f;border:1px solid #3a3a44;border-radius:5px;color:#eee">'
       . '<option value="m"' . ($f['pol'] === 'm' ? ' selected' : '') . '>Мужской</option>'
       . '<option value="w"' . ($f['pol'] === 'w' ? ' selected' : '') . '>Женский</option>'
       . '</select><button class="btn" type="submit">Создать администратора</button></form></div>';
    render_foot();
    exit;
}

/* ================================================================== */
/* Шаг 5. Запись конфига и завершение                                 */
/* ================================================================== */
if ($step === 5) {
    if (empty($_SESSION['ins_db'])) { header('Location: install.php?step=2'); exit; }
    $v = $_SESSION['ins_db'];

    $cfg = "<?php\n"
         . "// Доступы к базе. Файл создан установщиком " . date('d.m.Y H:i') . ".\n"
         . "// В репозиторий он не попадает - смотрите .gitignore.\n"
         . "defined('PROTECTOR') or die('Error: restricted access');\n\n"
         . '$db_host  = ' . var_export($v['host'], true) . ";\n"
         . '$db_user  = ' . var_export($v['user'], true) . ";\n"
         . '$db_pass  = ' . var_export($v['pass'], true) . ";\n"
         . '$db_table = ' . var_export($v['name'], true) . ";\n";

    if (@file_put_contents(CONFIG_FILE, $cfg) === false) {
        render_head();
        echo '<div class="box err"><h2>Не удалось записать ' . CONFIG_FILE . '</h2>'
           . '<p>Проверьте права на каталог <code>inc/</code> и обновите страницу.</p>'
           . '<p><a class="btn" href="install.php?step=5">Повторить</a></p></div>';
        render_foot();
        exit;
    }
    @chmod(CONFIG_FILE, 0600);

    $admin = isset($_SESSION['ins_admin']) ? $_SESSION['ins_admin'] : '';
    render_head();
    echo '<div class="box ok"><h2>Установка завершена</h2>'
       . '<p>Доступы записаны в <code>' . CONFIG_FILE . '</code>, '
       . '<code>inc/db.php</code> подхватит их автоматически.</p>';
    if ($admin !== '') {
        echo '<p>Администратор: <b>' . h($admin) . '</b> — вход на главной странице, '
           . 'админ-панель по адресу <code>adm_panel.php</code>.</p>';
    }
    echo '<p class="y" style="margin-top:14px"><b>Удалите установщик прямо сейчас.</b> '
       . 'Пока <code>install.php</code> лежит в корне, его видит кто угодно.</p>'
       . '<p><a class="btn d" href="install.php?step=99">Удалить install.php</a> '
       . '<a class="btn" style="background:#3a3a44;color:#ddd" href="index.php">На главную</a></p>'
       . '</div>'
       . '<div class="box"><h2>Что стоит сделать дальше</h2><ul>'
       . '<li>Сменить пароль <code>12345</code>, который остался в примере <code>inc/db.php</code>.</li>'
       . '<li>Закрыть <code>shema.sql</code> от скачивания — дамп лежит в корне сайта.</li>'
       . '<li>Проверить, что <code>inc/config.php</code> не отдаётся по прямой ссылке.</li>'
       . '</ul></div>';
    render_foot();
    exit;
}

/* ------------------------------------------------------------------ */
/* Самоудаление                                                        */
/* ------------------------------------------------------------------ */
if ($step === 99) {
    $gone = @unlink(__FILE__);
    render_head();
    if ($gone) {
        echo '<div class="box ok"><h2>Установщик удалён</h2>'
           . '<p><a class="btn" href="index.php">На главную</a></p></div>';
    } else {
        echo '<div class="box err"><h2>Удалить не вышло</h2>'
           . '<p>Нет прав на запись в корень сайта. Удалите <code>install.php</code> '
           . 'вручную через файловый менеджер или FTP — это важно.</p></div>';
    }
    render_foot();
    exit;
}

header('Location: install.php?step=1');
exit;
