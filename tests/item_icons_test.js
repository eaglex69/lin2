const assert=require('assert'), fs=require('fs'), vm=require('vm');
let handler;
const ctx={window:{},location:{search:'?o=pants'},URLSearchParams,document:{addEventListener:(type,fn,capture)=>{assert.equal(type,'error');assert(capture);handler=fn;}}};
vm.runInNewContext(fs.readFileSync('theme/item-icon-catalog.js','utf8'),ctx);
vm.runInNewContext(fs.readFileSync('theme/item-icons.js','utf8'),ctx);
function failed(path) { const img={tagName:'IMG',dataset:{},src:path,getAttribute(n){return n==='src'?path:null;}};handler({target:img});return img.src; }
assert.equal(failed('/shmot/Морозный плащ.png'),'/theme/g/items/winter-plash.png');
assert.equal(failed('/shmot/unknown.png'),'/theme/g/items/pants.png');
assert.equal(failed('/pic/mobs/missing.jpg'),'/pic/mobs/missing.jpg');
console.log('Item icon browser fallback tests passed');
