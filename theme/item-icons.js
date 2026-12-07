/* Legacy pages can display arbitrary player/admin item names. If the old
   shmot image is absent, show a suitable bundled slot icon instead. */
(function () {
  'use strict';
  var types = {weapon:'weapon',golova:'golova',body:'body',pants:'pants',plash:'plash',ruki:'ruki',nogi:'nogi',shit:'shit',amulet:'amulet',poyas:'poyas',rpoyas:'rpoyas',kolco:'kolco',rkolco:'rkolco'};
  function iconFor(img) {
    var type = img.getAttribute('data-item-type') || new URLSearchParams(location.search).get('o') || '';
    var name = img.getAttribute('src') || '';
    try { name = decodeURIComponent(name); } catch (_) {}
    var base = name.split('/').pop().replace(/\.(png|gif|jpg)$/i, '').split('*')[0];
    var catalogue = window.ITEM_ICON_CATALOG || {};
    if (Object.prototype.hasOwnProperty.call(catalogue, base)) return catalogue[base];
    if (types[type]) return types[type];
    name = name.toLowerCase();
    var rules = [
      [/плащ|cloak|cape/, 'plash'], [/штаны|trousers|pants|gaiters|leggings/, 'pants'],
      [/шлем|шапк|helmet|helm|hat|circlet/, 'golova'], [/сапог|boot|shoe|sandal/, 'nogi'],
      [/перчат|рукав|glove|gauntlet/, 'ruki'], [/брон|доспех|шуб|armor|armour|robe|breastplate|tunic/, 'body'],
      [/щит|shield/, 'shit'], [/амулет|amulet|necklace/, 'amulet'], [/серьг|earring/, 'poyas'], [/кольцо|ring/, 'kolco'],
      [/bow|лук|арбалет/, 'luk'], [/dagger|нож|кинжал/, 'kin'], [/staff|посох/, 'kniga'], [/spear|копь/, 'koppik'], [/axe|hammer|топор/, 'ydar']
    ];
    for (var i=0; i<rules.length; i++) if (rules[i][0].test(name)) return rules[i][1];
    return 'weapon';
  }
  document.addEventListener('error', function (event) {
    var img = event.target;
    if (!img || img.tagName !== 'IMG' || img.dataset.itemFallback) return;
    var src = img.getAttribute('src') || '';
    if (!/(^|\/)shmot\//i.test(src)) return;
    img.dataset.itemFallback = '1';
    img.src = '/theme/g/items/' + iconFor(img) + '.png';
  }, true);
}());
