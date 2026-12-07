/* Run with node tests/boi_ajax_test.js: a lost response must not repeat a hit. */
const fs = require('fs'), vm = require('vm'), assert = require('assert');
const php = fs.readFileSync('inc/boi_vid.php', 'utf8');
const match = php.match(/function boi_skript\([\s\S]*?<<<'JS'\n([\s\S]*?)\nJS;/);
assert(match, 'combat script not found');
const js = match[1].replace('POSLE_ID', '0').replace('OTKAT_SEK', '3');
const nodes = {}, handlers = {}, requests = [];
function el(tag) { return { tagName:tag, children:[], classList:{add(){},remove(){},contains(){return false}}, appendChild(x){this.children.push(x)}, querySelector(){return null}, setAttribute(){}, getAttribute(){return ''} }; }
nodes.boi = el('div'); nodes['boi-udar'] = el('a');
const document = { getElementById(id){return nodes[id] || null}, querySelectorAll(){return []}, addEventListener(type, fn){handlers[type]=fn}, createElement:el };
const location = {href:'battle.php'};
const context = {document,location,console,setTimeout,clearTimeout,setInterval,clearInterval,fetch(url){requests.push(url);return Promise.reject(new Error('network'))}};
vm.runInNewContext(js, context);
const link = {getAttribute(){return 'battle.php?mod=ataka&udar=at'},closest(){return this},classList:{contains(){return false}}};
const event = {target:link, preventDefault(){},stopPropagation(){}};
handlers.click(event);
setImmediate(()=>{assert.strictEqual(requests.length,1);assert.strictEqual(location.href,'battle.php');assert(nodes.boi.children[0].textContent.includes('мог выполниться'));assert.strictEqual(nodes.boi.children[0].children[0].href,'battle.php');handlers.click(event);assert.strictEqual(requests.length,1);console.log('Combat AJAX lost-response test passed');});
