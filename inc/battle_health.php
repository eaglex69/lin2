<?php
defined('PROTECTOR') or die('Error: restricted access');
function battle_health_pair($hero, $enemy, $enemy_name) {
    echo '<div class="battle-health battle-health--simple">';
    foreach (array(array('Противник: '.$enemy_name, $enemy), array('Герой: '.(isset($hero['usr']) ? $hero['usr'] : ''), $hero)) as $side) {
        $hp = max(0, (int)$side[1]['hp']); $max = max(1, (int)$side[1]['hpall']);
        $percent = max(0, min(100, round($hp * 100 / $max)));
        echo '<div class="battle-health__side"><b title="'.htmlspecialchars($side[0], ENT_QUOTES, 'UTF-8').'">'.htmlspecialchars($side[0], ENT_QUOTES, 'UTF-8').'</b><div class="battle-health__bar" role="progressbar" aria-label="'.htmlspecialchars($side[0], ENT_QUOTES, 'UTF-8').' HP" aria-valuemin="0" aria-valuemax="100" aria-valuenow="'.$percent.'"><i style="width:'.$percent.'%"></i></div><span>HP '.number_format($hp, 0, ',', ' ').' / '.number_format($max, 0, ',', ' ').'</span></div>';
    }
    echo '</div>';
}
