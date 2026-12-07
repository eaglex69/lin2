<?php
defined('PROTECTOR') or die('Error: restricted access');
function admin_news_tables($type) {
    if ($type === 'game') return array('news', 'news_kom');
    if ($type === 'technical') return array('teh_news', 'teh_news_kom');
    return false;
}
function admin_news_delete($type, $id) {
    $tables = admin_news_tables($type);
    if (!$tables || !is_scalar($id) || !ctype_digit((string)$id) || (int)$id < 1) return 'Некорректный запрос.';
    $id = (int)$id;
    if (!mysql_query("DELETE FROM `{$tables[0]}` WHERE `id`=$id LIMIT 1")) return 'Не удалось удалить новость.';
    if (mysql_affected_rows() !== 1) return 'Новость уже удалена или не найдена.';
    if (!mysql_query("DELETE FROM `{$tables[1]}` WHERE `id_tm`=$id")) return 'Новость удалена, но комментарии удалить не удалось. Обратитесь к администратору базы.';
    return 'Новость и её комментарии удалены.';
}
