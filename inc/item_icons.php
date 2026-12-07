<?php
defined('PROTECTOR') or die('Error: restricted access');
// Prefer real, administrator-supplied art; every equipment slot has a fallback.
function item_icon_url($name, $type = '') {
    $base = explode('*', (string)$name)[0];
    if ($base !== '' && strpos($base, '/') === false && strpos($base, "\\") === false && is_file(__DIR__.'/../shmot/'.$base.'.png')) return '/shmot/'.rawurlencode($base).'.png';
    static $catalog = null;
    if ($catalog === null) {
        $catalog = json_decode(file_get_contents(__DIR__.'/item_icon_catalog.json'), true);
        if (!is_array($catalog)) $catalog = array();
    }
    if (isset($catalog[$base]) && preg_match('/^[a-z-]+$/', $catalog[$base])) return '/theme/g/items/'.$catalog[$base].'.png';
    $types = array('weapon'=>'weapon', 'golova'=>'golova', 'body'=>'body', 'pants'=>'pants', 'plash'=>'plash', 'ruki'=>'ruki', 'nogi'=>'nogi', 'shit'=>'shit', 'amulet'=>'amulet', 'poyas'=>'poyas', 'rpoyas'=>'rpoyas', 'kolco'=>'kolco', 'rkolco'=>'rkolco');
    $key = isset($types[$type]) ? $types[$type] : 'weapon';
    return '/theme/g/items/'.$key.'.png';
}
