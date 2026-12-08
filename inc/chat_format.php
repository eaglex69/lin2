<?php
defined('PROTECTOR') or die('Error: restricted access');

// AntiHack already applied htmlentities and addslashes to every POST value.
// Decode that layer once, then retain the historic two-layer storage format so
// existing posts and literal entity text can be displayed consistently.
function chat_prepare_message($filtered) {
    if (!is_string($filtered)) return '';
    $text=html_entity_decode(stripslashes($filtered), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text=str_replace(array("\r\n", "\r"), "\n", $text);
    if (preg_match_all('/./us', $text, $chars)) $text=implode('',array_slice($chars[0],0,512));
    else return '';
    $encoded=htmlentities($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $encoded=htmlspecialchars($encoded, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    return str_replace("\n", '<br />', $encoded);
}
function chat_plain_message($stored) {
    $text=preg_replace('~<br\s*/?>~i', "\n", (string)$stored);
    $text=strip_tags($text);
    // Legacy messages were escaped twice; decode before escaping for output,
    // never use decoded text as HTML.
    for ($i=0; $i<2; $i++) $text=html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return $text;
}
function chat_bb_text($text) {
    return nl2br(smaily(htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')));
}
function chat_bb_url($url) {
    $url=trim($url);
    if (strlen($url)>512 || !preg_match('~^https?://~i',$url) || !filter_var($url,FILTER_VALIDATE_URL)) return false;
    $parts=parse_url($url);
    if (!$parts || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return false;
    return $url;
}
function chat_render_message($stored) {
    $text=chat_plain_message($stored);
    $stack=array(array('name'=>'','open'=>'','attr'=>null,'body'=>''));
    $pattern='~\[(/?)(b|i|u|s|quote|color|img)(?:=([^\]\r\n]{1,512}))?\]~i';
    preg_match_all($pattern,$text,$matches,PREG_SET_ORDER | PREG_OFFSET_CAPTURE);
    $position=0;
    foreach ($matches as $match) {
        $top=count($stack)-1; $start=$match[0][1];
        $stack[$top]['body'].=chat_bb_text(substr($text,$position,$start-$position));
        $raw=$match[0][0]; $position=$start+strlen($raw); $closing=$match[1][0]==='/'; $name=strtolower($match[2][0]);
        $attr=isset($match[3]) ? $match[3][0] : null;
        if (!$closing) {
            $valid=($attr===null && $name!=='color') || ($name==='color' && $attr!==null && preg_match('/^#[0-9a-f]{6}$/i',$attr));
            if (!$valid || count($stack)>=13) { $stack[$top]['body'].=chat_bb_text($raw); continue; }
            $stack[]=array('name'=>$name,'open'=>$raw,'attr'=>$attr,'body'=>'','start'=>$position);
        } elseif ($attr===null && $top>0 && $stack[$top]['name']===$name) {
            $frame=array_pop($stack); $body=$frame['body'];
            $tags=array('b'=>'strong','i'=>'em','u'=>'u','s'=>'s','quote'=>'blockquote');
            if (isset($tags[$name])) $body='<'.$tags[$name].'>'.$body.'</'.$tags[$name].'>';
            elseif ($name==='color') $body='<span style="color:'.strtolower($frame['attr']).'">'.$body.'</span>';
            else {
                // Use the original content, not formatted markup, as the URL.
                $candidate=substr($text,$frame['start'],$start-$frame['start']);
                $url=chat_bb_url($candidate);
                if ($url!==false) $body='<img class="chat-bb-image" src="'.htmlspecialchars($url,ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8').'" alt="Изображение из чата" loading="lazy" referrerpolicy="no-referrer" />';
                else $body=chat_bb_text($frame['open']).$body.chat_bb_text($raw);
            }
            $stack[count($stack)-1]['body'].=$body;
        } else $stack[$top]['body'].=chat_bb_text($raw);
    }
    $stack[count($stack)-1]['body'].=chat_bb_text(substr($text,$position));
    while (count($stack)>1) { $frame=array_pop($stack); $stack[count($stack)-1]['body'].=chat_bb_text($frame['open']).$frame['body']; }
    return $stack[0]['body'];
}
function chat_bb_toolbar() {
    echo '<div class="chat-bb" role="toolbar" aria-label="Форматирование сообщения">';
    $buttons=array('b'=>'Жирный','i'=>'Курсив','u'=>'Подчёркнутый','s'=>'Зачёркнутый','quote'=>'Цитата','img'=>'Изображение по ссылке');
    foreach ($buttons as $tag=>$title) echo '<button type="button" data-bb="'.$tag.'" title="'.$title.'" aria-label="'.$title.'">'.($tag==='quote'?'❝':($tag==='img'?'Изображение':strtoupper($tag))).'</button>';
    echo '<label>Цвет <select data-bb-color aria-label="Цвет текста"><option value="">Выбрать</option><option value="#ff6666">Красный</option><option value="#70cf78">Зелёный</option><option value="#79b8ff">Синий</option><option value="#ffd166">Золотой</option></select></label></div>';
}
