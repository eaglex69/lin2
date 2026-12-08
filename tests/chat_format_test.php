<?php
define('PROTECTOR',1);
function smaily($x) {return $x;}
require __DIR__.'/../inc/chat_format.php';
function check_format($ok,$message){if(!$ok){fwrite(STDERR,"FAIL: $message\n");exit(1);}}
function submit_chat($text) { return chat_prepare_message(addslashes(htmlentities($text, ENT_QUOTES, 'UTF-8'))); }
function message_text($html) { return html_entity_decode(strip_tags($html),ENT_QUOTES | ENT_HTML5,'UTF-8'); }
$input='Он сказал "привет", «друг» — да & нет, \'цитата\'.';
$stored=submit_chat($input); $html=chat_render_message($stored);
check_format(message_text($html)===$input, 'quotes, dash and ampersand survive write and render');
check_format(message_text(chat_render_message('Привет &amp;quot;мир&amp;quot; &amp;mdash; да'))==='Привет "мир" — да','old double escaped messages recovered');
check_format(message_text(chat_render_message(submit_chat('literal &mdash; &quot; &#34;')))==='literal &mdash; &quot; &#34;','literal entity text remains literal');
check_format(chat_render_message(submit_chat('[b]жирный[/b] [i]курсив[/i] [u]подч[/u] [s]зачёркнутый[/s]'))==='<strong>жирный</strong> <em>курсив</em> <u>подч</u> <s>зачёркнутый</s>','four basic buttons');
check_format(chat_render_message(submit_chat('[quote]цитата [b]текст[/b][/quote]'))==='<blockquote>цитата <strong>текст</strong></blockquote>','quote and nested formatting');
foreach (array('#ff6666','#70cf78','#79b8ff','#ffd166') as $color) check_format(chat_render_message(submit_chat('[color='.$color.']тест[/color]'))==='<span style="color:'.$color.'">тест</span>', 'color '.$color);
$urls=array('[url]https://example.com/path?q=1&x=2[/url]','[url=https://example.com/?q=1&x=2]сайт[/url]');
foreach ($urls as $url) { $rendered=chat_render_message(submit_chat($url)); check_format(strpos($rendered,'href="https://example.com/')!==false && strpos($rendered,'rel="nofollow noopener noreferrer"')!==false && strpos($rendered,'&amp;')!==false,'valid safe links'); }
$bad=array('[url=javascript:alert(1)]click[/url]','[url]javascript:alert(1)[/url]','[color=red;position:absolute]x[/color]', '<img src=x onerror=alert(1)>', '[url=https://example.com/" onmouseover="x]click[/url]');
foreach ($bad as $value) { $rendered=chat_render_message(submit_chat($value)); check_format(strpos($rendered,'<img')===false && strpos($rendered,'<a ')===false && strpos($rendered,'<span style=')===false,'malicious input stays inert'); }
check_format(strpos(chat_render_message(submit_chat('[b]незакрыто')), '[b]')!==false,'unclosed tags preserved');
check_format(message_text(chat_render_message(submit_chat(str_repeat('я',512).'конец')))===str_repeat('я',512),'unicode length limit without cutting UTF-8');
ob_start(); chat_bb_toolbar(); $toolbar=ob_get_clean(); foreach (array('b','i','u','s','quote','url') as $tag) check_format(strpos($toolbar,'data-bb="'.$tag.'"')!==false,'button '.$tag);
$page=file_get_contents(__DIR__.'/../chat.php'); check_format(substr_count($page,'chat_render_message($koment)')===2 && strpos($page,'chat_prepare_message($filtered)')!==false,'initial, post and ajax paths share renderer');
echo "Chat format tests passed\n";
