const fs=require('fs'),vm=require('vm'),assert=require('assert');
const callbacks=[], ids={}, calls=[];
function node(){return {textContent:'',style:{},hidden:false,children:[],appendChild(x){this.children.push(x)}}}
['santa-status','santa-result','santa-enemy-bar','santa-enemy-hp','santa-hero-bar','santa-hero-hp'].forEach(id=>ids[id]=node());
const forms=['attack','flee'].map(action=>{let token={value:'t1'},button={disabled:false};return {action:'/santa.php',token,button,hidden:false,querySelector(q){return q==='button'?button:token},addEventListener(_,fn){callbacks.push(fn)}}});
const root={querySelectorAll(){return forms}};
const document={querySelector(){return root},getElementById(id){return ids[id]},createElement(){return node()}};
const window={fetch:true,FormData:true};
const context={document,window,FormData:class{constructor(form){this.form=form}},fetch(url,opts){calls.push({url,opts});return Promise.resolve({ok:true,json(){return Promise.resolve({state:2,token:'t2',enemy_hp:0,enemy_max:100,hp:50,hpall:100,money:50000,coin:10,snow:20,message:'Победа!'})}})}};
vm.runInNewContext(fs.readFileSync('theme/santa-ajax.js','utf8'),context);
callbacks[0]({preventDefault(){}}); callbacks[0]({preventDefault(){}});
setImmediate(()=>{assert.equal(calls.length,1);assert.equal(calls[0].url,'santa.php?ajax=1');assert.equal(forms[0].token.value,'t2');assert.equal(forms[1].token.value,'t2');assert.equal(ids['santa-enemy-bar'].style.width,'0%');assert.equal(ids['santa-hero-bar'].style.width,'50%');assert(forms.every(f=>f.hidden));assert(ids['santa-result'].children[0].textContent.includes('20 снежинок'));console.log('Santa AJAX tests passed')});
