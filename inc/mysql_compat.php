<?php
/**
 * Слой совместимости: старые функции mysql_* поверх mysqli.
 *
 * Расширение ext/mysql удалено из PHP начиная с версии 7.0, а движок
 * игры вызывает его 4795 раз в 184 файлах. Переписывать каждый вызов
 * вручную - это 184 файла правок и столько же шансов опечататься.
 * Вместо этого здесь объявлены функции с теми же именами и теми же
 * сигнатурами, которые внутри работают через mysqli.
 *
 * Файл безвреден на PHP 5: если настоящее расширение присутствует,
 * ни одна функция не объявляется и всё работает как раньше.
 *
 * Важно: старые функции при ошибке возвращали false и печатали
 * warning. mysqli начиная с PHP 8.1 вместо этого бросает исключение,
 * и весь код движка, написанный в расчёте на проверку if(!$res),
 * посыпался бы необработанными исключениями. Поэтому режим отчётов
 * принудительно возвращается к старому поведению.
 *
 * Второе важное отличие. Старые функции, получив false вместо
 * результата запроса, печатали warning и возвращали false. В PHP 8
 * передача false туда, где ожидается mysqli_result, это TypeError,
 * то есть мгновенное падение страницы. В движке конструкция
 * $q = mysql_query(...); while($r = mysql_fetch_array($q)) без
 * проверки $q встречается постоянно, поэтому каждая обёртка здесь
 * сама проверяет тип аргумента и возвращает false, как в PHP 5.
 */

if (!function_exists('mysql_query')) {

    if (!extension_loaded('mysqli')) {
        die('Для работы нужно расширение mysqli. Включите его в настройках PHP.');
    }

    // Возврат к поведению PHP 5: ошибки не бросают исключений.
    mysqli_report(MYSQLI_REPORT_OFF);

    if (!defined('MYSQL_ASSOC')) { define('MYSQL_ASSOC', MYSQLI_ASSOC); }
    if (!defined('MYSQL_NUM'))   { define('MYSQL_NUM',   MYSQLI_NUM); }
    if (!defined('MYSQL_BOTH'))  { define('MYSQL_BOTH',  MYSQLI_BOTH); }

    $GLOBALS['__mysql_compat_link'] = null;

    /**
     * Последнее открытое соединение - его подставляют функции,
     * вызванные без явного указания связи.
     */
    function __mysql_compat_link($link = null)
    {
        if ($link instanceof mysqli) {
            return $link;
        }
        if (isset($GLOBALS['__mysql_compat_link'])
            && $GLOBALS['__mysql_compat_link'] instanceof mysqli) {
            return $GLOBALS['__mysql_compat_link'];
        }
        return null;
    }

    /** Результат запроса или false, если передали что-то другое. */
    function __mysql_compat_result($result)
    {
        return ($result instanceof mysqli_result) ? $result : false;
    }

    function mysql_connect($server = null, $username = null, $password = null,
                           $new_link = false, $client_flags = 0)
    {
        $host = $server;
        $port = null;
        $socket = null;

        if (is_string($host) && $host !== '') {
            // Старый формат "хост:порт" и "хост:/путь/к/сокету".
            $colon = strrpos($host, ':');
            if ($colon !== false) {
                $tail = substr($host, $colon + 1);
                $head = substr($host, 0, $colon);
                if ($tail !== '' && ctype_digit($tail)) {
                    $host = $head;
                    $port = (int)$tail;
                } elseif (substr($tail, 0, 1) === '/') {
                    $host = $head;
                    $socket = $tail;
                }
            }
        }

        if ($port === null) {
            $port = (int)ini_get('mysqli.default_port');
            if ($port <= 0) { $port = 3306; }
        }

        $link = @mysqli_connect($host, $username, $password, null, $port, $socket);
        if (!$link) {
            return false;
        }
        $GLOBALS['__mysql_compat_link'] = $link;
        return $link;
    }

    function mysql_pconnect($server = null, $username = null, $password = null,
                            $client_flags = 0)
    {
        // Постоянное соединение в mysqli включается префиксом p: у хоста.
        if (is_string($server) && $server !== '' && substr($server, 0, 2) !== 'p:') {
            $server = 'p:' . $server;
        }
        return mysql_connect($server, $username, $password);
    }

    function mysql_select_db($database_name, $link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return @mysqli_select_db($l, $database_name);
    }

    function mysql_query($query, $link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return @mysqli_query($l, $query);
    }

    function mysql_unbuffered_query($query, $link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return @mysqli_query($l, $query, MYSQLI_USE_RESULT);
    }

    function mysql_fetch_array($result, $result_type = null)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        if ($result_type === null) { $result_type = MYSQLI_BOTH; }
        return mysqli_fetch_array($r, $result_type);
    }

    function mysql_fetch_assoc($result)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        return mysqli_fetch_assoc($r);
    }

    function mysql_fetch_row($result)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        return mysqli_fetch_row($r);
    }

    function mysql_fetch_object($result, $class_name = null, $params = null)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        if ($class_name === null) { return mysqli_fetch_object($r); }
        if ($params === null)     { return mysqli_fetch_object($r, $class_name); }
        return mysqli_fetch_object($r, $class_name, $params);
    }

    function mysql_num_rows($result)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return 0; }
        return mysqli_num_rows($r);
    }

    /** Псевдоним из очень старых версий PHP, встречается в bonus/. */
    function mysql_numrows($result)
    {
        return mysql_num_rows($result);
    }

    function mysql_num_fields($result)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return 0; }
        return mysqli_num_fields($r);
    }

    /**
     * Старая mysql_result брала произвольную ячейку: номер строки и
     * либо номер поля, либо его имя, либо "таблица.поле".
     */
    function mysql_result($result, $row, $field = 0)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        if ($row < 0 || $row >= mysqli_num_rows($r)) { return false; }
        if (!mysqli_data_seek($r, $row)) { return false; }

        if (is_int($field) || (is_string($field) && ctype_digit($field))) {
            $line = mysqli_fetch_row($r);
            $i = (int)$field;
            return ($line !== null && $line !== false && isset($line[$i])) ? $line[$i] : false;
        }

        $line = mysqli_fetch_assoc($r);
        if ($line === null || $line === false) { return false; }
        if (array_key_exists($field, $line)) { return $line[$field]; }

        // Форма "таблица.поле": сравниваем по части после точки.
        $dot = strpos($field, '.');
        if ($dot !== false) {
            $short = substr($field, $dot + 1);
            if (array_key_exists($short, $line)) { return $line[$short]; }
        }
        return false;
    }

    function mysql_data_seek($result, $row_number)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        return mysqli_data_seek($r, $row_number);
    }

    function mysql_fetch_field($result, $field_offset = null)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        if ($field_offset !== null) {
            if (!mysqli_field_seek($r, $field_offset)) { return false; }
        }
        return mysqli_fetch_field($r);
    }

    function mysql_field_name($result, $field_offset)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        $f = mysqli_fetch_field_direct($r, $field_offset);
        return $f ? $f->name : false;
    }

    function mysql_free_result($result)
    {
        $r = __mysql_compat_result($result);
        if (!$r) { return false; }
        mysqli_free_result($r);
        return true;
    }

    function mysql_affected_rows($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return -1; }
        return mysqli_affected_rows($l);
    }

    function mysql_insert_id($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return 0; }
        return mysqli_insert_id($l);
    }

    function mysql_real_escape_string($unescaped_string, $link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) {
            // Без соединения экранировать нечем - ведём себя как PHP 5.
            return addslashes($unescaped_string);
        }
        return mysqli_real_escape_string($l, $unescaped_string);
    }

    /** Удалена ещё в PHP 7.0, в движке остался один вызов. */
    function mysql_escape_string($unescaped_string)
    {
        return mysql_real_escape_string($unescaped_string);
    }

    function mysql_error($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return (string)mysqli_connect_error(); }
        return mysqli_error($l);
    }

    function mysql_errno($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return (int)mysqli_connect_errno(); }
        return mysqli_errno($l);
    }

    function mysql_close($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        $ok = @mysqli_close($l);
        if (isset($GLOBALS['__mysql_compat_link'])
            && $GLOBALS['__mysql_compat_link'] === $l) {
            $GLOBALS['__mysql_compat_link'] = null;
        }
        return $ok;
    }

    function mysql_set_charset($charset, $link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return mysqli_set_charset($l, $charset);
    }

    function mysql_get_server_info($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return mysqli_get_server_info($l);
    }

    function mysql_ping($link = null)
    {
        $l = __mysql_compat_link($link);
        if (!$l) { return false; }
        return mysqli_ping($l);
    }
}
