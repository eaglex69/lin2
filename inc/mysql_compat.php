<?php
/**
 * PHP 8.1+ compatibility layer for the removed ext/mysql API, backed by mysqli.
 */

if (function_exists('mysqli_report')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}

if (!defined('MYSQL_ASSOC')) {
    define('MYSQL_ASSOC', defined('MYSQLI_ASSOC') ? MYSQLI_ASSOC : 1);
}
if (!defined('MYSQL_NUM')) {
    define('MYSQL_NUM', defined('MYSQLI_NUM') ? MYSQLI_NUM : 2);
}
if (!defined('MYSQL_BOTH')) {
    define('MYSQL_BOTH', defined('MYSQLI_BOTH') ? MYSQLI_BOTH : 3);
}

if (!function_exists('mysql_connect')) {
    $GLOBALS['__mysql_compat_link'] = null;
    $GLOBALS['__mysql_compat_last_error'] = '';
    $GLOBALS['__mysql_compat_last_errno'] = 0;

    function __mysql_compat_resolve_link($link_identifier = null)
    {
        if ($link_identifier instanceof mysqli) {
            return $link_identifier;
        }
        if (isset($GLOBALS['__mysql_compat_link']) && $GLOBALS['__mysql_compat_link'] instanceof mysqli) {
            return $GLOBALS['__mysql_compat_link'];
        }
        return null;
    }

    function mysql_connect($server = null, $username = null, $password = null, $new_link = false, $client_flags = 0)
    {
        if (!function_exists('mysqli_connect')) {
            $GLOBALS['__mysql_compat_last_error'] = 'mysqli extension is not available';
            $GLOBALS['__mysql_compat_last_errno'] = 2000;
            return false;
        }

        $host = ($server === null || $server === '') ? (ini_get('mysqli.default_host') ?: 'localhost') : (string)$server;
        $user = ($username === null) ? (string)ini_get('mysqli.default_user') : (string)$username;
        $pass = ($password === null) ? (string)ini_get('mysqli.default_pw') : (string)$password;
        $port = null;
        $socket = null;

        $persistent_prefix = '';
        if (strpos($host, 'p:') === 0) {
            $persistent_prefix = 'p:';
            $host = substr($host, 2);
        }

        if (strpos($host, ':/') !== false) {
            list($host, $socket) = explode(':', $host, 2);
        } elseif (substr_count($host, ':') === 1) {
            list($h, $p) = explode(':', $host, 2);
            if ($p !== '' && ctype_digit($p)) {
                $host = $h;
                $port = (int)$p;
            }
        }

        $host = $persistent_prefix . ($host !== '' ? $host : 'localhost');

        $link = @mysqli_init();
        if (!$link) {
            $GLOBALS['__mysql_compat_last_error'] = 'mysqli_init failed';
            $GLOBALS['__mysql_compat_last_errno'] = 2000;
            return false;
        }

        $ok = @mysqli_real_connect($link, $host, $user, $pass, '', $port ?: (int)ini_get('mysqli.default_port'), $socket ?: (ini_get('mysqli.default_socket') ?: null), (int)$client_flags);
        if (!$ok) {
            $GLOBALS['__mysql_compat_last_error'] = mysqli_connect_error() ?: 'Connection failed';
            $GLOBALS['__mysql_compat_last_errno'] = mysqli_connect_errno();
            return false;
        }

        $GLOBALS['__mysql_compat_link'] = $link;
        $GLOBALS['__mysql_compat_last_error'] = '';
        $GLOBALS['__mysql_compat_last_errno'] = 0;
        return $link;
    }

    function mysql_pconnect($server = null, $username = null, $password = null, $client_flags = 0)
    {
        $server_str = ($server === null || $server === '') ? 'localhost' : (string)$server;
        if (strpos($server_str, 'p:') !== 0) {
            $server_str = 'p:' . $server_str;
        }
        return mysql_connect($server_str, $username, $password, false, $client_flags);
    }

    function mysql_select_db($database_name, $link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if (!$link) {
            return false;
        }
        return @mysqli_select_db($link, (string)$database_name);
    }

    function mysql_set_charset($charset, $link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if (!$link) {
            return false;
        }
        return @mysqli_set_charset($link, (string)$charset);
    }

    function mysql_query($query, $link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if (!$link) {
            return false;
        }
        return @mysqli_query($link, (string)$query);
    }

    function mysql_fetch_array($result, $result_type = MYSQL_BOTH)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_array($result, (int)$result_type);
        return ($row === null) ? false : $row;
    }

    function mysql_fetch_assoc($result)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_assoc($result);
        return ($row === null) ? false : $row;
    }

    function mysql_fetch_row($result)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $row = mysqli_fetch_row($result);
        return ($row === null) ? false : $row;
    }

    function mysql_fetch_object($result, $class_name = 'stdClass', $params = array())
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $obj = $params ? mysqli_fetch_object($result, $class_name, $params) : mysqli_fetch_object($result, $class_name);
        return ($obj === null) ? false : $obj;
    }

    function mysql_num_rows($result)
    {
        if (!($result instanceof mysqli_result)) {
            return 0;
        }
        return mysqli_num_rows($result);
    }

    function mysql_numrows($result)
    {
        return mysql_num_rows($result);
    }

    function mysql_num_fields($result)
    {
        if (!($result instanceof mysqli_result)) {
            return 0;
        }
        return mysqli_num_fields($result);
    }

    function mysql_fetch_field($result, $field_offset = 0)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        if ($field_offset > 0) {
            @mysqli_field_seek($result, (int)$field_offset);
        }
        return mysqli_fetch_field($result);
    }

    function mysql_field_name($result, $field_offset = 0)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        $info = @mysqli_fetch_field_direct($result, (int)$field_offset);
        return $info ? $info->name : false;
    }

    function mysql_data_seek($result, $row_number)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        return @mysqli_data_seek($result, (int)$row_number);
    }

    function mysql_result($result, $row, $field = 0)
    {
        if (!($result instanceof mysqli_result)) {
            return false;
        }
        if (!@mysqli_data_seek($result, (int)$row)) {
            return false;
        }
        if (is_int($field) || (is_string($field) && ctype_digit($field))) {
            $data = mysqli_fetch_row($result);
            $idx = (int)$field;
            return (is_array($data) && array_key_exists($idx, $data)) ? $data[$idx] : false;
        }
        $data = mysqli_fetch_assoc($result);
        if (!is_array($data)) {
            return false;
        }
        if (array_key_exists($field, $data)) {
            return $data[$field];
        }
        if (strpos((string)$field, '.') !== false) {
            $parts = explode('.', (string)$field);
            $col = end($parts);
            if (array_key_exists($col, $data)) {
                return $data[$col];
            }
        }
        return false;
    }

    function mysql_real_escape_string($unescaped_string, $link_identifier = null)
    {
        $str = (string)($unescaped_string ?? '');
        $link = __mysql_compat_resolve_link($link_identifier);
        if ($link) {
            return mysqli_real_escape_string($link, $str);
        }
        return strtr($str, array(
            "\x00" => '\\0',
            "\n"   => '\\n',
            "\r"   => '\\r',
            '\\'   => '\\\\',
            "'"    => "\\'",
            '"'    => '\\"',
            "\x1a" => '\\Z',
        ));
    }

    function mysql_escape_string($unescaped_string)
    {
        return mysql_real_escape_string($unescaped_string);
    }

    function mysql_insert_id($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        return $link ? mysqli_insert_id($link) : 0;
    }

    function mysql_affected_rows($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        return $link ? mysqli_affected_rows($link) : -1;
    }

    function mysql_error($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if ($link) {
            return mysqli_error($link);
        }
        return $GLOBALS['__mysql_compat_last_error'];
    }

    function mysql_errno($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if ($link) {
            return mysqli_errno($link);
        }
        return $GLOBALS['__mysql_compat_last_errno'];
    }

    function mysql_free_result($result)
    {
        if ($result instanceof mysqli_result) {
            mysqli_free_result($result);
            return true;
        }
        return false;
    }

    function mysql_close($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        if (!$link) {
            return false;
        }
        $closed = @mysqli_close($link);
        if ($link === $GLOBALS['__mysql_compat_link']) {
            $GLOBALS['__mysql_compat_link'] = null;
        }
        return $closed;
    }

    function mysql_ping($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        return $link ? @mysqli_ping($link) : false;
    }

    function mysql_client_encoding($link_identifier = null)
    {
        $link = __mysql_compat_resolve_link($link_identifier);
        return $link ? mysqli_character_set_name($link) : 'utf8';
    }
}
