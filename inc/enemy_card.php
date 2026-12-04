<?php
defined('PROTECTOR') or die('Error: restricted access');

/* Shared presentation only: availability and combat rules stay with the caller. */
function enemy_card($name, $level, $hp, $max_hp, $image, $fight_url, $info_url, $status, $respawn_seconds = null) {
    $esc = function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
    if (!is_file($image)) { $image = 'pic/arena_fighter.jpg'; }
    $hp = max(0, (int)$hp);
    $max_hp = max(0, (int)$max_hp);
    $percent = $max_hp ? min(100, round($hp * 100 / $max_hp)) : 0;
    echo '<article class="enemy-card'.($fight_url === '' ? ' enemy-card--inactive' : '').'">';
    echo '<div class="enemy-card__portrait"><img src="'.$esc($image).'" alt="" loading="lazy"></div>';
    echo '<div class="enemy-card__body"><div class="enemy-card__name">'.$esc($name).'</div>';
    echo '<div class="enemy-card__level">Ур. '.max(0, (int)$level).'</div>';
    echo '<div class="enemy-card__bar" role="progressbar" aria-label="Здоровье" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$percent.'"><span style="width:'.$percent.'%"></span></div>';
    echo '<div class="enemy-card__health">HP '.number_format($hp, 0, ',', ' ').' / '.number_format($max_hp, 0, ',', ' ').'</div>';
    if ($respawn_seconds !== null) {
        $seconds = max(0, (int)$respawn_seconds);
        echo '<div class="enemy-card__status enemy-card__respawn" data-seconds="'.$seconds.'">Возрождение через '.floor($seconds / 60).' мин. '.($seconds % 60).' сек.</div>';
    } elseif ($status !== '') { echo '<div class="enemy-card__status">'.$esc($status).'</div>'; }
    echo '</div><div class="enemy-card__actions">';
    if ($fight_url !== '') { echo '<a class="enemy-card__fight" href="'.$esc($fight_url).'">В бой</a>'; }
    if ($info_url !== '') { echo '<a class="enemy-card__info" href="'.$esc($info_url).'">Инфо</a>'; }
    echo '</div></article>';
}

/* The server remains authoritative: once the timer ends, refresh to request respawn. */
function enemy_card_countdown_script() {
    echo '<script>(function(){var nodes=document.querySelectorAll(".enemy-card__respawn[data-seconds]");Array.prototype.forEach.call(nodes,function(el){var end=Date.now()+(parseInt(el.getAttribute("data-seconds"),10)||0)*1000;function tick(){var s=Math.max(0,Math.ceil((end-Date.now())/1000));if(!s){el.textContent="Можно обновить список";clearInterval(timer);return;}el.textContent="Возрождение через "+Math.floor(s/60)+" мин. "+(s%60)+" сек.";}var timer=setInterval(tick,1000);tick();});})();</script>';
}
