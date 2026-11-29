<?php
@set_time_limit(300);
if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}
header('Content-Type: text/html; charset=UTF-8');

$lock_file = __DIR__ . '/inc/installed.lock';
$db_file   = __DIR__ . '/inc/db.php';
$sql_file  = __DIR__ . '/shema.sql';

$has_mysqli = function_exists('mysqli_connect');
$has_mysql  = function_exists('mysql_connect');
$db_ext_ok  = ($has_mysqli || $has_mysql);
$sql_exists = is_file($sql_file) && is_readable($sql_file);
$db_writable = is_writable($db_file) || (!is_file($db_file) && is_writable(__DIR__ . '/inc'));
$inc_writable = is_writable(__DIR__ . '/inc');

// Текущие значения из inc/db.php для предзаполнения формы
$cur_host = 'localhost';
$cur_user = '';
$cur_name = '';
if (is_file($db_file)) {
    $db_src = @file_get_contents($db_file);
    if (preg_match('/\$db_host\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', $db_src, $m)) { $cur_host = $m[1]; }
    if (preg_match('/\$db_user\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', $db_src, $m)) { $cur_user = $m[1]; }
    if (preg_match('/\$db_table\s*=\s*[\'"]([^\'"]*)[\'"]\s*;/', $db_src, $m)) { $cur_name = $m[1]; }
}

$errors = array();
$warnings = array();
$installed_ok = false;
$stats = array('queries' => 0, 'admin' => '');

$is_locked = is_file($lock_file);

if (!$is_locked && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = isset($_POST['db_host']) ? trim($_POST['db_host']) : 'localhost';
    $db_name = isset($_POST['db_name']) ? trim($_POST['db_name']) : '';
    $db_user = isset($_POST['db_user']) ? trim($_POST['db_user']) : '';
    $db_pass = isset($_POST['db_pass']) ? $_POST['db_pass'] : '';

    $create_db  = !empty($_POST['create_db']);
    $import_sql = !empty($_POST['import_sql']);

    $admin_nick  = isset($_POST['admin_nick']) ? trim($_POST['admin_nick']) : '';
    $admin_pass  = isset($_POST['admin_pass']) ? $_POST['admin_pass'] : '';
    $admin_email = isset($_POST['admin_email']) ? trim($_POST['admin_email']) : '';

    if (!$db_ext_ok) {
        $errors[] = 'На сервере не найдено расширение MySQLi или MySQL.';
    }
    if ($db_host === '' || $db_name === '' || $db_user === '') {
        $errors[] = 'Заполните хост, имя базы данных и пользователя БД.';
    }
    if ($import_sql && !$sql_exists) {
        $errors[] = 'Файл shema.sql не найден в корне проекта.';
    }
    if (!$db_writable) {
        $errors[] = 'Файл inc/db.php недоступен для записи. Проверьте права доступа (chmod 666/775).';
    }
    if ($admin_nick !== '') {
        if (mb_strlen($admin_nick, 'UTF-8') < 4 || mb_strlen($admin_nick, 'UTF-8') > 15) {
            $errors[] = 'Ник администратора должен быть от 4 до 15 символов.';
        }
        if ($admin_pass === '') {
            $errors[] = 'Укажите пароль для аккаунта администратора.';
        }
    }

    if (empty($errors)) {
        $link = null;
        $use_mysqli = $has_mysqli;

        if ($use_mysqli) {
            $link = @mysqli_connect($db_host, $db_user, $db_pass);
            if (!$link) {
                $errors[] = 'Не удалось подключиться к MySQL (mysqli): ' . mysqli_connect_error();
            } else {
                mysqli_set_charset($link, 'utf8');
                if ($create_db) {
                    $db_esc = str_replace('`', '``', $db_name);
                    if (!@mysqli_query($link, "CREATE DATABASE IF NOT EXISTS `{$db_esc}` DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci")) {
                        $errors[] = 'Ошибка создания базы данных: ' . mysqli_error($link);
                    }
                }
                if (empty($errors) && !@mysqli_select_db($link, $db_name)) {
                    $errors[] = 'Не удалось выбрать базу данных "' . htmlspecialchars($db_name) . '": ' . mysqli_error($link);
                }
            }
        } else {
            $link = @mysql_connect($db_host, $db_user, $db_pass);
            if (!$link) {
                $errors[] = 'Не удалось подключиться к MySQL: ' . mysql_error();
            } else {
                @mysql_query("SET NAMES 'utf8'", $link);
                if ($create_db) {
                    $db_esc = str_replace('`', '``', $db_name);
                    if (!@mysql_query("CREATE DATABASE IF NOT EXISTS `{$db_esc}` DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci", $link)) {
                        $errors[] = 'Ошибка создания базы данных: ' . mysql_error($link);
                    }
                }
                if (empty($errors) && !@mysql_select_db($db_name, $link)) {
                    $errors[] = 'Не удалось выбрать базу данных "' . htmlspecialchars($db_name) . '": ' . mysql_error($link);
                }
            }
        }

        // Хелпер выполнения запроса
        $exec_sql = function($sql) use ($use_mysqli, $link) {
            if ($use_mysqli) {
                return @mysqli_query($link, $sql);
            }
            return @mysql_query($sql, $link);
        };
        $sql_err = function() use ($use_mysqli, $link) {
            return $use_mysqli ? mysqli_error($link) : mysql_error($link);
        };
        $sql_esc = function($v) use ($use_mysqli, $link) {
            return $use_mysqli ? mysqli_real_escape_string($link, $v) : mysql_real_escape_string($v, $link);
        };
        $sql_insert_id = function() use ($use_mysqli, $link) {
            return $use_mysqli ? mysqli_insert_id($link) : mysql_insert_id($link);
        };

        // Импорт shema.sql потоково
        if (empty($errors) && $import_sql) {
            $fh = @fopen($sql_file, 'r');
            if (!$fh) {
                $errors[] = 'Не удалось открыть файл shema.sql для чтения.';
            } else {
                $buffer = '';
                $in_single = false;
                $in_double = false;
                $in_backtick = false;
                $executed = 0;

                while (($line = fgets($fh)) !== false) {
                    $trimmed = ltrim($line);
                    if ($buffer === '' && ($trimmed === '' || strpos($trimmed, '--') === 0 || strpos($trimmed, '#') === 0)) {
                        continue;
                    }
                    // Пропускаем блочные комментарии /* ... */ (кроме условных /*! ... */)
                    if ($buffer === '' && strpos($trimmed, '/*') === 0 && strpos($trimmed, '/*!') !== 0) {
                        if (strpos($trimmed, '*/') === false) {
                            while (($cline = fgets($fh)) !== false) {
                                if (strpos($cline, '*/') !== false) { break; }
                            }
                        }
                        continue;
                    }

                    $len = strlen($line);
                    $escaped = false;
                    for ($i = 0; $i < $len; $i++) {
                        $ch = $line[$i];

                        if ($escaped) {
                            $buffer .= $ch;
                            $escaped = false;
                            continue;
                        }
                        if (($in_single || $in_double) && $ch === '\\') {
                            $buffer .= $ch;
                            $escaped = true;
                            continue;
                        }

                        if ($ch === "'" && !$in_double && !$in_backtick) {
                            $in_single = !$in_single;
                        } elseif ($ch === '"' && !$in_single && !$in_backtick) {
                            $in_double = !$in_double;
                        } elseif ($ch === '`' && !$in_single && !$in_double) {
                            $in_backtick = !$in_backtick;
                        }

                        $buffer .= $ch;

                        if ($ch === ';' && !$in_single && !$in_double && !$in_backtick) {
                            $stmt = trim($buffer);
                            $buffer = '';
                            if ($stmt !== '' && $stmt !== ';') {
                                if (!$exec_sql($stmt)) {
                                    $err_msg = $sql_err();
                                    // Игнорируем некритичные ошибки дубликатов при повторном прогоне
                                    if (stripos($err_msg, 'already exists') === false) {
                                        $warnings[] = 'SQL: ' . htmlspecialchars($err_msg);
                                        if (count($warnings) >= 5) { break 2; }
                                    }
                                } else {
                                    $executed++;
                                }
                            }
                        }
                    }
                }
                fclose($fh);
                $stats['queries'] = $executed;
            }
        }

        // Создание администратора
        if (empty($errors) && $admin_nick !== '') {
            $nick_s = $sql_esc($admin_nick);
            $pass_md5 = md5($admin_pass);
            $email_s = $sql_esc($admin_email);
            $ip_s = $sql_esc(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '127.0.0.1');
            $now = time();

            $chk = $exec_sql("SELECT `id` FROM `account` WHERE `nick` = '{$nick_s}' LIMIT 1");
            $exists_acc = false;
            if ($chk) {
                $exists_acc = ($use_mysqli ? mysqli_num_rows($chk) : mysql_num_rows($chk)) > 0;
            }

            if ($exists_acc) {
                $warnings[] = 'Аккаунт "' . htmlspecialchars($admin_nick) . '" уже существует — создание пропущено.';
            } else {
                $ok_acc = $exec_sql("INSERT INTO `account` (`nick`, `pass`, `email`, `ip`, `ref`, `lvisit`, `active`, `sekret`) VALUES ('{$nick_s}', '{$pass_md5}', '{$email_s}', '{$ip_s}', 0, {$now}, 0, '')");
                if ($ok_acc) {
                    $acc_id = intval($sql_insert_id());
                    $ok_usr = $exec_sql("INSERT INTO `users` SET
                        `usr` = '{$nick_s}',
                        `pass` = '{$pass_md5}',
                        `email` = '{$email_s}',
                        `ip` = '{$ip_s}',
                        `pol` = 'm',
                        `storona` = 'human',
                        `lvl` = '1',
                        `money` = '1000000',
                        `almaz` = '1000',
                        `skill` = '3',
                        `hp` = '200',
                        `hpall` = '200',
                        `mp` = '150',
                        `mpall` = '150',
                        `exp` = '0',
                        `patt` = '55',
                        `matt` = '21',
                        `pdef` = '68',
                        `mdef` = '49',
                        `klas` = 'fighert',
                        `city` = 'Talking Island Village',
                        `lvisit` = '{$now}',
                        `dostup` = '5',
                        `account` = '{$acc_id}'");
                    if ($ok_usr) {
                        $usr_id = intval($sql_insert_id());
                        $exec_sql("UPDATE `account` SET `active` = '{$usr_id}' WHERE `id` = '{$acc_id}'");
                        $exec_sql("INSERT INTO `mesto` SET `usr` = '{$nick_s}', `place` = 'gorod', `page` = '0', `mesto` = 'Shadow of the Monster Tree', `city` = '0'");
                        $exec_sql("INSERT INTO `regenerator` SET `usr` = '{$nick_s}', `last` = '{$now}'");
                        $exec_sql("INSERT INTO `mag` SET `usr` = '{$nick_s}', `name` = 'Strong blow', `lat_name` = 'siln_udar', `tip` = 'atack', `klas` = 'fighert', `uron` = '20|35|48|61|74|87|100|133|157|240', `mp` = '7|9|10|11|12|13|14|15|16|17', `lv` = '1|1|1|3|3|3|5|5|7|7', `hp` = '0|0|0|0|0|0|0|0|0|0', `plushp` = '0|0|0|0|0|0|0|0|0|0', `lvlmax` = '8', `cena` = '5|10|20|38|54|80|112|180|260', `lvl` = '1'");
                        $stats['admin'] = $admin_nick;
                    } else {
                        $warnings[] = 'Не удалось создать персонажа администратора: ' . htmlspecialchars($sql_err());
                    }
                } else {
                    $warnings[] = 'Не удалось создать аккаунт администратора: ' . htmlspecialchars($sql_err());
                }
            }
        }

        // Обновляем inc/db.php
        if (empty($errors)) {
            $db_src = @file_get_contents($db_file);
            if ($db_src !== false) {
                $r_host  = strtr('$db_host = ' . var_export($db_host, true) . ';', array('\\' => '\\\\', '$' => '\\$'));
                $r_user  = strtr('$db_user = ' . var_export($db_user, true) . ';', array('\\' => '\\\\', '$' => '\\$'));
                $r_table = strtr('$db_table = ' . var_export($db_name, true) . ';', array('\\' => '\\\\', '$' => '\\$'));
                $r_pass  = strtr('$db_pass = ' . var_export($db_pass, true) . ';', array('\\' => '\\\\', '$' => '\\$'));

                $db_new = preg_replace('/\$db_host\s*=\s*[^;]+;/', $r_host, $db_src, 1);
                $db_new = preg_replace('/\$db_user\s*=\s*[^;]+;/', $r_user, $db_new, 1);
                $db_new = preg_replace('/\$db_table\s*=\s*[^;]+;/', $r_table, $db_new, 1);
                $db_new = preg_replace('/\$db_pass\s*=\s*[^;]+;/', $r_pass, $db_new, 1);

                if (@file_put_contents($db_file, $db_new) === false) {
                    $errors[] = 'Не удалось записать настройки в inc/db.php.';
                } else {
                    if ($inc_writable) {
                        @file_put_contents($lock_file, 'Installed at ' . date('Y-m-d H:i:s') . "\n");
                    }
                    $installed_ok = true;
                }
            } else {
                $errors[] = 'Не удалось прочитать inc/db.php для обновления.';
            }
        }

        if ($link) {
            if ($use_mysqli) { @mysqli_close($link); }
            else { @mysql_close($link); }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Установка Miniage</title>
  <link rel="stylesheet" href="/theme/osn.css?v=3" type="text/css" />
</head>
<body>
<div class="app-shell">
  <header class="app-header">
    <a class="brand-link" href="install.php">
      <span class="brand-crest" aria-hidden="true">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3 6 6 1-4.5 4.2 1.2 6.3L12 16.5 6.3 19.5l1.2-6.3L3 9l6-1z"/></svg>
      </span>
      <span>MINIAGE</span>
      <span class="brand-sub">INSTALL</span>
    </a>
    <div class="header-right">
      <span class="header-pill">PHP <?= htmlspecialchars(PHP_VERSION) ?></span>
    </div>
  </header>

  <main class="app-content">
    <div class="title">Мастер установки Miniage</div>

    <div class="install-steps">
      <div class="install-step <?= ($is_locked || $installed_ok) ? 'done' : 'active' ?>">1. Окружение</div>
      <div class="install-step <?= $installed_ok ? 'done' : ($is_locked ? 'done' : 'active') ?>">2. База данных</div>
      <div class="install-step <?= ($installed_ok || $is_locked) ? 'done' : '' ?>">3. Запуск</div>
    </div>

    <?php if ($is_locked && !$installed_ok): ?>
      <div class="ok">Игра уже установлена! (найден файл <code>inc/installed.lock</code>)</div>
      <div class="menu">
        <p>Чтобы выполнить повторную установку, удалите файл <code>inc/installed.lock</code> на сервере.</p>
        <p style="color:var(--text-muted);font-size:12.5px;">Рекомендуется также удалить или переименовать <code>install.php</code> после настройки.</p>
        <div style="margin-top:12px;">
          <a class="btn-primary-sm" href="index.php">Перейти в игру →</a>
        </div>
      </div>

    <?php elseif ($installed_ok): ?>
      <div class="ok">Установка успешно завершена!</div>
      <div class="menu">
        <div class="msg">Конфигурация базы данных сохранена в <code>inc/db.php</code>.</div>
        <?php if ($stats['queries'] > 0): ?>
          <div class="msg">Импортировано SQL-запросов из <code>shema.sql</code>: <b><?= intval($stats['queries']) ?></b></div>
        <?php endif; ?>
        <?php if ($stats['admin'] !== ''): ?>
          <div class="msg">Создан аккаунт и персонаж Создателя (<code>dostup=5</code>): <b><?= htmlspecialchars($stats['admin']) ?></b></div>
        <?php endif; ?>
        <?php if (!empty($warnings)): ?>
          <div class="error">
            <b>Предупреждения при импорте:</b><br/>
            <?= implode('<br/>', $warnings) ?>
          </div>
        <?php endif; ?>
        <p style="color:var(--text-muted);font-size:12.5px;margin-top:10px;">Для безопасности удалите <code>install.php</code> с сервера или оставьте файл блокировки <code>inc/installed.lock</code>.</p>
        <div style="margin-top:12px;">
          <a class="btn-primary-sm" href="index.php">Открыть игру →</a>
        </div>
      </div>

    <?php else: ?>
      <div class="menu">
        <div class="section-head" style="margin-top:0;"><span class="section-title">Проверка системы</span></div>
        <div class="loc-grid">
          <div class="loc-card">
            <span class="loc-icon <?= $db_ext_ok ? 'green' : 'red' ?>"><?= $db_ext_ok ? '✓' : '✕' ?></span>
            <span class="loc-body">
              <span class="loc-title">MySQL / MySQLi</span>
              <span class="loc-sub"><?= $has_mysqli ? 'MySQLi доступен' : ($has_mysql ? 'MySQL доступен' : 'Не найден') ?></span>
            </span>
          </div>
          <div class="loc-card">
            <span class="loc-icon <?= $sql_exists ? 'green' : 'red' ?>"><?= $sql_exists ? '✓' : '✕' ?></span>
            <span class="loc-body">
              <span class="loc-title">shema.sql</span>
              <span class="loc-sub"><?= $sql_exists ? round(filesize($sql_file) / 1024) . ' КБ' : 'Не найден' ?></span>
            </span>
          </div>
          <div class="loc-card">
            <span class="loc-icon <?= $db_writable ? 'green' : 'red' ?>"><?= $db_writable ? '✓' : '✕' ?></span>
            <span class="loc-body">
              <span class="loc-title">inc/db.php</span>
              <span class="loc-sub"><?= $db_writable ? 'Доступен для записи' : 'Нет прав записи' ?></span>
            </span>
          </div>
          <div class="loc-card">
            <span class="loc-icon <?= function_exists('mb_strlen') ? 'green' : 'red' ?>"><?= function_exists('mb_strlen') ? '✓' : '✕' ?></span>
            <span class="loc-body">
              <span class="loc-title">mbstring</span>
              <span class="loc-sub"><?= function_exists('mb_strlen') ? 'Включён' : 'Отключён' ?></span>
            </span>
          </div>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
        <div class="error"><?= implode('<br/>', array_map('htmlspecialchars', $errors)) ?></div>
      <?php endif; ?>

      <form method="post" action="install.php" class="auth-card">
        <div class="auth-card-title"><span>Параметры базы данных</span></div>

        <div class="form-field">
          <div class="form-label-row"><label for="db_host">Хост MySQL</label></div>
          <input id="db_host" name="db_host" type="text" value="<?= htmlspecialchars(isset($_POST['db_host']) ? $_POST['db_host'] : $cur_host) ?>" required />
        </div>

        <div class="form-field">
          <div class="form-label-row"><label for="db_name">Имя базы данных</label></div>
          <input id="db_name" name="db_name" type="text" value="<?= htmlspecialchars(isset($_POST['db_name']) ? $_POST['db_name'] : $cur_name) ?>" placeholder="miniage" required />
        </div>

        <div class="form-field">
          <div class="form-label-row"><label for="db_user">Пользователь БД</label></div>
          <input id="db_user" name="db_user" type="text" value="<?= htmlspecialchars(isset($_POST['db_user']) ? $_POST['db_user'] : $cur_user) ?>" placeholder="root" required />
        </div>

        <div class="form-field">
          <div class="form-label-row"><label for="db_pass">Пароль БД</label></div>
          <input id="db_pass" name="db_pass" type="password" value="<?= htmlspecialchars(isset($_POST['db_pass']) ? $_POST['db_pass'] : '') ?>" />
        </div>

        <label class="form-check">
          <input type="checkbox" name="create_db" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['create_db'])) ? 'checked' : '' ?> />
          Создать базу данных, если она не существует
        </label>

        <label class="form-check">
          <input type="checkbox" name="import_sql" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || !empty($_POST['import_sql'])) ? 'checked' : '' ?> />
          Импортировать структуру и данные из <code>shema.sql</code>
        </label>

        <hr/>
        <div class="auth-card-title"><span>Аккаунт Создателя (необязательно)</span></div>

        <div class="form-field">
          <div class="form-label-row"><label for="admin_nick">Ник (4–15 символов)</label></div>
          <input id="admin_nick" name="admin_nick" type="text" maxlength="15" value="<?= htmlspecialchars(isset($_POST['admin_nick']) ? $_POST['admin_nick'] : '') ?>" placeholder="Оставьте пустым, чтобы пропустить" />
        </div>

        <div class="form-field">
          <div class="form-label-row"><label for="admin_pass">Пароль</label></div>
          <input id="admin_pass" name="admin_pass" type="password" maxlength="32" />
        </div>

        <div class="form-field">
          <div class="form-label-row"><label for="admin_email">E-mail</label></div>
          <input id="admin_email" name="admin_email" type="email" maxlength="60" value="<?= htmlspecialchars(isset($_POST['admin_email']) ? $_POST['admin_email'] : '') ?>" />
        </div>

        <button class="button" type="submit" style="width:100%;margin-top:6px;">Установить Miniage</button>
      </form>
    <?php endif; ?>
  </main>

  <footer class="app-footer">
    <div>Miniage Installer · <?= date('Y') ?></div>
  </footer>
</div>
</body>
</html>
