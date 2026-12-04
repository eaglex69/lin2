/* Progressive enhancement for explicitly verified, read-only subnavigation.
   Other links and every form continue to use the original page loads. */
(function () {
  'use strict';
  if (!window.fetch || !window.DOMParser || !window.history || !history.pushState || !window.URL) return;
  var city = document.getElementById('ajax-city-content');
  var rating = document.getElementById('ajax-rating-content');
  var news = document.getElementById('ajax-news-content');
  var faq = document.getElementById('ajax-faq-content');
  var forum = document.getElementById('ajax-forum-content');
  var inventory = document.getElementById('ajax-inventory-content');
  var online = document.getElementById('ajax-online-content');
  var shop = document.getElementById('ajax-shop-content');
  var world = document.getElementById('ajax-world-content');
  var users = document.getElementById('ajax-users-content');
  var profession = document.getElementById('ajax-prof-content');
  var academy = document.getElementById('ajax-academy-content');
  var premium = document.getElementById('ajax-premium-shop-content');
  var special = document.getElementById('ajax-special-shop-content');
  var workshop = document.getElementById('ajax-workshop-content');
  var publications = document.getElementById('ajax-publications-content');
  var gallery = document.getElementById('ajax-gallery-content');
  var market = document.getElementById('ajax-market-content');
  var sections = [city, rating, news, faq, forum, inventory, online, shop, world, users, profession, academy, premium, special, workshop, publications, gallery, market];
  var section = sections.filter(function (item) { return !!item; })[0];
  var id = section ? section.id : '';
  if (!id) return;
  var path = city ? '/gorod.php' : (rating ? '/rating.php' : (news ? '/news.php' : (faq ? '/faq.php' : (forum ? '/forum/index.php' : (inventory ? '/inventar.php' : (online ? '/online.php' : (shop ? '/shop.php' : '/okrestnosti.php')))))));
  var serial = 0;

  function allowed(url) {
    if (url.origin !== location.origin || url.hash) return false;
    if (forum) {
      if (url.pathname !== '/forum/' && url.pathname !== '/forum/index.php' && url.pathname !== '/forum/topic.php') return false;
      var forumKeys = Array.from(url.searchParams.keys());
      if (forumKeys.some(function (key) { return ['act', 'id', 'page'].indexOf(key) === -1 || url.searchParams.getAll(key).length !== 1; })) return false;
      if (url.searchParams.has('id') && !/^[0-9]+$/.test(url.searchParams.get('id'))) return false;
      if (url.searchParams.has('page') && !/^[0-9]+$/.test(url.searchParams.get('page'))) return false;
      if (url.pathname === '/forum/topic.php') return url.searchParams.has('id') && !url.searchParams.has('act');
      return !url.searchParams.has('act') ? forumKeys.length === 0 : url.searchParams.get('act') === 'cat_view' && url.searchParams.has('id');
    }
    if (publications || gallery || market) {
      if (url.pathname !== location.pathname) return false;
      var viewKeys = Array.from(url.searchParams.keys());
      if (!viewKeys.length) return true;
      if (publications) return ['/blog.php','/blog_user.php','/news_tex.php'].indexOf(url.pathname) !== -1 && viewKeys.length === 1 && viewKeys[0] === 'page' && /^[0-9]+$/.test(url.searchParams.get('page'));
      if (market) {
        if (url.pathname !== '/bazar_res.php' || viewKeys.length !== 1) return false;
        return (viewKeys[0] === 'p' && /^[0-9]+$/.test(url.searchParams.get('p'))) || (viewKeys[0] === 'mod' && url.searchParams.get('mod') === 'my');
      }
      if (url.pathname !== '/gallery.php') return false;
      if (viewKeys.length === 1 && viewKeys[0] === 'page') return /^[0-9]+$/.test(url.searchParams.get('page'));
      return viewKeys.length === 2 && url.searchParams.getAll('mod').length === 1 && url.searchParams.get('mod') === 'big' && url.searchParams.getAll('id').length === 1 && /^[0-9]+$/.test(url.searchParams.get('id'));
    }
    if (workshop) {
      if (url.pathname !== '/workshop.php') return false;
      var craftKeys = Array.from(url.searchParams.keys());
      if (!craftKeys.length) return true;
      if (craftKeys.length === 1) return craftKeys[0] === 'mod' && url.searchParams.get('mod') === 'shems';
      return craftKeys.length === 2 && url.searchParams.getAll('mod').length === 1 && ['kraft','shema'].indexOf(url.searchParams.get('mod')) !== -1 && url.searchParams.getAll('go').length === 1 && /^[0-9]+$/.test(url.searchParams.get('go'));
    }
    if (premium || special) {
      var currentPath = location.pathname;
      if (premium) {
        var gold = ['/shop_gold.php', '/shopjuvilir_gold.php'];
        if (['/shop_vip.php', '/shop_lux.php', '/shop_chat.php'].indexOf(currentPath) !== -1 ? url.pathname !== currentPath : gold.indexOf(currentPath) === -1 || gold.indexOf(url.pathname) === -1) return false;
      } else if (url.pathname !== currentPath || ['/shopaura.php', '/shoppit.php'].indexOf(currentPath) === -1) return false;
      var shopKeys = Array.from(url.searchParams.keys());
      if (shopKeys.some(function (k) { return ['mod','o','tip2','lvlus','id'].indexOf(k) === -1 || url.searchParams.getAll(k).length !== 1; })) return false;
      if (!shopKeys.length) return true;
      var shopMod = url.searchParams.get('mod');
      if (shopMod === 'info') return shopKeys.length === 2 && /^[0-9]+$/.test(url.searchParams.get('id') || '');
      if (special) return currentPath === '/shoppit.php' && shopKeys.length === 1 && shopKeys[0] === 'o' && ['weapon','golova','body','nogi'].indexOf(url.searchParams.get('o')) !== -1;
      var grade = url.searchParams.get('lvlus');
      if (grade !== null && grade !== '' && ['0','20','40','52','62','76','91','111'].indexOf(grade) === -1) return false;
      if (shopMod === 'w') return shopKeys.length === 1;
      if (url.pathname === '/shopjuvilir_gold.php') return shopMod === 'mag' && !url.searchParams.has('id') && !url.searchParams.has('tip2') && ['amulet','kolco','rkolco'].indexOf(url.searchParams.get('o')) !== -1;
      if (shopMod === 'b') {
        var armor = url.searchParams.get('o');
        return !url.searchParams.has('id') && !url.searchParams.has('tip2') && (armor === null || (['shit','golova','body','poyas','rpoyas','plash','pants','ruki','nogi','grocery','amulet','kolco','rkolco'].indexOf(armor) !== -1 && (url.pathname === '/shop_chat.php' || ['grocery','amulet','kolco','rkolco'].indexOf(armor) === -1) && (['/shop_vip.php','/shop_lux.php'].indexOf(url.pathname) === -1 || armor !== 'rpoyas')));
      }
      if (shopMod === 'weapon') {
        var weapon = url.searchParams.get('tip2');
        return !url.searchParams.has('id') && !url.searchParams.has('o') && (weapon === null || weapon === '' || ['ydar','luk','kin','sdv','kas','kniga','koppik','me4','rap'].indexOf(weapon) !== -1);
      }
      return false;
    }
    if (academy) {
      if (url.pathname !== location.pathname || (url.pathname !== '/akademwar.php' && url.pathname !== '/akademmag.php')) return false;
      var academyKeys = Array.from(url.searchParams.keys());
      if (academyKeys.length === 0) return true;
      if (academyKeys.length === 1 && academyKeys[0] === 'mod') return ['new', 'up'].indexOf(url.searchParams.get('mod')) !== -1;
      return academyKeys.length === 2 && url.searchParams.getAll('mod').length === 1 && ['info', 'upgo'].indexOf(url.searchParams.get('mod')) !== -1 && url.searchParams.getAll('id').length === 1 && /^[0-9]+$/.test(url.searchParams.get('id'));
    }
    if (profession) {
      if (url.pathname !== '/profa.php') return false;
      var profKeys = Array.from(url.searchParams.keys());
      if (!profKeys.length) return true;
      return profKeys.length === 2 && url.searchParams.getAll('mod').length === 1 && url.searchParams.get('mod') === 'info' && url.searchParams.getAll('n').length === 1 && url.searchParams.get('n').length > 0 && url.searchParams.get('n').length <= 200;
    }
    if (users) {
      if (url.pathname !== '/users.php' && url.pathname !== '/users_new.php') return false;
      var userKeys = Array.from(url.searchParams.keys());
      if (userKeys.some(function (k) { return ['page', 'sort'].indexOf(k) === -1 || url.searchParams.getAll(k).length !== 1; })) return false;
      if (url.searchParams.has('page') && !/^[0-9]+$/.test(url.searchParams.get('page'))) return false;
      if (url.searchParams.has('sort') && (url.pathname !== '/users.php' || ['usr','exp','lvl','id'].indexOf(url.searchParams.get('sort')) === -1)) return false;
      return true;
    }
    if (shop) {
      if (url.pathname !== '/shop.php' && url.pathname !== '/shopjuvilir.php') return false;
    } else if (url.pathname !== path) return false;
    var keys = Array.from(url.searchParams.keys());
    if (shop) {
      if (!keys.length) return true;
      if (keys.some(function (k) { return ['mod','o','tip2','lvlus','id'].indexOf(k) === -1 || url.searchParams.getAll(k).length !== 1; })) return false;
      var m = url.searchParams.get('mod');
      var grades = ['0','20','40','52','62','76','91'];
      var grade = url.searchParams.get('lvlus');
      if (grade !== null && grade !== '' && grades.indexOf(grade) === -1) return false;
      if (url.pathname === '/shopjuvilir.php') {
        if (m === 'info') return keys.length === 2 && /^[0-9]+$/.test(url.searchParams.get('id') || '');
        var jewelry = url.searchParams.get('o');
        return m === 'mag' && !url.searchParams.has('id') && !url.searchParams.has('tip2') && ['amulet','kolco','rkolco'].indexOf(jewelry) !== -1;
      }
      if (m === 'w') return keys.length === 1;
      if (m === 'info') return keys.length === 2 && /^[0-9]+$/.test(url.searchParams.get('id') || '');
      if (m === 'b') {
        var armor = url.searchParams.get('o');
        return !url.searchParams.has('id') && !url.searchParams.has('tip2') && (armor === null || ['shit','golova','body','rpoyas','poyas','plash','pants','ruki','nogi'].indexOf(armor) !== -1);
      }
      if (m === 'weapon') {
        var weapon = url.searchParams.get('tip2');
        return !url.searchParams.has('id') && !url.searchParams.has('o') && (weapon === null || weapon === '' || ['ydar','luk','kin','sdv','kas','kniga','koppik','me4','rap'].indexOf(weapon) !== -1);
      }
      return false;
    }
    if (inventory) {
      if (!keys.length) return true;
      var mod = url.searchParams.get('mod');
      if ((mod === 'shemy' || mod === 'shems') && keys.length === 1) return true;
      if (mod === 'info') {
        if (keys.some(function (k) { return ['mod','id','act'].indexOf(k) === -1 || url.searchParams.getAll(k).length !== 1; })) return false;
        var action = url.searchParams.get('act');
        return url.searchParams.has('id') && /^[0-9]+$/.test(url.searchParams.get('id')) && (action === null || ['res','elexir','scroll','shems','aura'].indexOf(action) !== -1);
      }
      if (url.searchParams.get('mod') === 'res') {
        if (keys.some(function (k) { return ['mod', 'tip', 'page'].indexOf(k) === -1 || url.searchParams.getAll(k).length !== 1; })) return false;
        var tip = url.searchParams.get('tip');
        if (tip !== null && ['res','elexirs','scroll'].indexOf(tip) === -1) return false;
        return !url.searchParams.has('page') || (tip === 'res' && /^[0-9]+$/.test(url.searchParams.get('page')));
      }
      var categories = ['weapon','shit','golova','body','rpoyas','poyas','plash','pants','ruki','nogi','amulet','kolco','rkolco'];
      return keys.length === 2 && url.searchParams.getAll('mod').length === 1 && url.searchParams.getAll('o').length === 1 && url.searchParams.get('mod') === 'item' && categories.indexOf(url.searchParams.get('o')) !== -1;
    }
    if (world) {
      if (keys.length === 0) return true;
      if (keys.length === 1 && keys[0] === 'page') return /^[0-9]+$/.test(url.searchParams.get('page'));
      return keys.length === 2 && url.searchParams.getAll('mod').length === 1 && url.searchParams.get('mod') === 'info' && url.searchParams.getAll('id').length === 1 && /^[0-9]+$/.test(url.searchParams.get('id'));
    }
    if (online) return keys.length === 0 || (keys.length === 1 && keys[0] === 'page' && /^[0-9]+$/.test(url.searchParams.get('page')));
    if (city) return keys.length === 0 || (keys.length === 1 && keys[0] === 'pl' && url.searchParams.get('pl') === 'shop_zone');
    if (rating) {
      var valid = ['lvl', 'staty', 'onlain', 'pvp', 'mobs', 'bogatstvo'];
      return keys.length === 0 || (keys.length === 1 && keys[0] === 'mod' && valid.indexOf(url.searchParams.get('mod')) !== -1);
    }
    // Only numeric view and pagination parameters; never intercept admin delete links.
    var permit = news ? ['kom', 'page'] : ['id', 'page'];
    return keys.every(function (key) {
      return permit.indexOf(key) !== -1 && url.searchParams.getAll(key).length === 1 && /^[0-9]+$/.test(url.searchParams.get(key));
    });
  }
  // Never create history entries over a URL with action parameters: returning
  // to it could repeat a state-changing GET (for example deleting a comment).
  if (!allowed(new URL(location.href))) return;
  if (world && !location.search) {
    var initial = new URL(location.href);
    initial.searchParams.set('page', world.getAttribute('data-page') || '0');
    history.replaceState(history.state, '', initial.href);
  }
  var worldQueue = Promise.resolve();
  function navigate(url, push) {
    var request = ++serial;
    var current = document.getElementById(id);
    if (!current) { location.assign(url.href); return; }
    current.setAttribute('aria-busy', 'true');
    function fetchPage() {
      if (request !== serial) return Promise.resolve(null);
      return fetch(url.href, {credentials:'same-origin', cache:'no-store', headers:{'X-Requested-With':'XMLHttpRequest'}});
    }
    // World pagination writes the player's page on the server; serialize it so
    // rapid clicks or Back cannot leave server and browser on different pages.
    var responsePromise = world ? worldQueue.then(fetchPage, fetchPage) : fetchPage();
    if (world) worldQueue = responsePromise.catch(function () {});
    responsePromise.then(function (response) {
        if (request !== serial || response === null) return null;
        if (response.redirected || !response.ok || !(response.headers.get('content-type') || '').includes('text/html')) throw new Error('navigation');
        return response.text();
      })
      .then(function (html) {
        if (html === null || request !== serial) return;
        var doc = new DOMParser().parseFromString(html, 'text/html');
        var next = doc.getElementById(id), old = document.getElementById(id);
        if (!next || !old || next.querySelector('script')) throw new Error('missing content');
        old.replaceWith(document.importNode(next, true));
        document.dispatchEvent(new Event('ajax:content-replaced'));
        var newHud = doc.querySelector('.hud'), oldHud = document.querySelector('.hud');
        if (newHud && oldHud) oldHud.replaceWith(document.importNode(newHud, true));
        if (doc.title) document.title = doc.title;
        if (push) history.pushState({ajaxSection:id}, '', url.href);
        window.scrollTo(0, 0);
      })
      .catch(function () { if (request === serial) location.assign(url.href); });
  }
  document.addEventListener('click', function (event) {
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
    var link = event.target.closest && event.target.closest('a');
    if (!link || !link.closest('#' + id) || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
    var url;
    try { url = new URL(link.href, location.href); } catch (e) { return; }
    if (!allowed(url)) return;
    if (forum) {
      var draft = document.querySelector('#ajax-forum-content textarea');
      if (draft && draft.value.trim() && !window.confirm('В сообщении есть несохранённый текст. Перейти без него?')) { event.preventDefault(); return; }
    }
    event.preventDefault();
    navigate(url, true);
  });
  window.addEventListener('popstate', function () {
    var url = new URL(location.href);
    if (allowed(url)) navigate(url, false);
    else location.reload();
  });
})();
