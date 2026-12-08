<?php
defined('PROTECTOR') or die('Error: restricted access');
function chat_live_render($rows, $access) {
    $html = '';
    foreach ($rows as $row) {
        $id = (int)$row['id'];
        $nick = (string)$row['nick'];
        $name = htmlspecialchars($nick, ENT_QUOTES, 'UTF-8');
        $time = htmlspecialchars(strip_tags((string)$row['time']), ENT_QUOTES, 'UTF-8');
        // Old posts contain escaped text, <br> tags and some system HTML.
        // Convert to plain text before escaping; no stored HTML can become script.
        $boss_event = $nick === 'Система' && strpos((string)$row['komentaras'], '<span class="chat-boss-event">') === 0;
        $santa_event = $nick === 'Система' && strpos((string)$row['komentaras'], '<span class="chat-santa-event">') === 0;
        $message = preg_replace('~<br\s*/?>~i', "\n", (string)$row['komentaras']);
        $message = strip_tags($message);
        $message = html_entity_decode($message, ENT_QUOTES, 'UTF-8');
        $message = nl2br(smaily(htmlspecialchars($message, ENT_QUOTES, 'UTF-8')));
        $raw_color = isset($row['color']) ? ltrim($row['color'], '#') : '';
        $color = preg_match('/^[0-9a-f]{6}$/i', $raw_color) ? $raw_color : '';
        $rank = isset($row['dostup']) ? (int)$row['dostup'] : 0;
        if ($rank >= 4) $color = 'f4d06e'; elseif ($rank >= 2) $color = '547ef4';
        $style = $color ? ' style="color:#'.$color.'"' : '';
        $emblem = isset($row['emblema']) ? $row['emblema'] : '';
        $icon = $emblem !== '' && basename($emblem) === $emblem ? '<img src="/pic/clan/'.rawurlencode($emblem).'" alt="Эмблема клана"> ' : '';
        $reply = '/chat.php?otv='.rawurlencode($nick);
        $html .= '<article class="chat-live__message" data-message-id="'.$id.'"><div class="chat-live__meta"><time>'.$time.'</time> '.$icon.'<a href="/search.php?nick='.rawurlencode($nick).'&amp;go=go"'.$style.'><b>'.$name.'</b></a> <a href="'.$reply.'" data-chat-reply="'.$name.'">ответить</a>';
        if ($access >= 2) $html .= ' <a href="/chat.php?mod=del_post&amp;p='.$id.'" aria-label="Удалить сообщение">×</a>';
        $html .= '</div><div class="chat-live__text'.($boss_event ? ' chat-boss-event' : ($santa_event ? ' chat-santa-event' : '')).'">'.$message.'</div></article>';
    }
    return $html === '' ? '<p>Сообщений пока нет.</p>' : $html;
}
