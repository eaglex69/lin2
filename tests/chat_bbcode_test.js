const fs=require('fs'),vm=require('vm'),assert=require('assert');
const handlers={}; const document={addEventListener:(name,fn)=>handlers[name]=fn};
vm.runInNewContext(fs.readFileSync('theme/chat-bbcode.js','utf8'),{document,Event:function(type){this.type=type;}});
let input={value:'привет мир',selectionStart:0,selectionEnd:6,maxLength:512,focus(){},setSelectionRange(a,b){this.selectionStart=a;this.selectionEnd=b;},dispatchEvent(e){this.event=e.type;}};
const form={querySelector:()=>input};
for(const tag of ['b','i','u','s','quote','img']){
 input.value='привет мир'; input.selectionStart=0; input.selectionEnd=6;
 let button={closest:s=>s.startsWith('form')?form:button,getAttribute:()=>tag}; handlers.click({target:button});
 assert.equal(input.value,`[${tag}]привет[/${tag}] мир`);assert.equal(input.value.slice(input.selectionStart,input.selectionEnd),'привет');assert.equal(input.event,'input');
}
let select={value:'#ff6666',matches:()=>true,closest:()=>form};input.value='текст';input.selectionStart=0;input.selectionEnd=5;handlers.change({target:select});assert.equal(input.value,'[color=#ff6666]текст[/color]');assert.equal(select.value,'');
input.value='x'.repeat(512);input.selectionStart=input.selectionEnd=512;let button={closest:s=>s.startsWith('form')?form:button,getAttribute:()=>'b'};handlers.click({target:button});assert.equal(input.value.length,512);
console.log('Chat BBCode insertion tests passed');

input.value='https://example.com/image.png';input.selectionStart=0;input.selectionEnd=input.value.length;
let imageButton={closest:s=>s.startsWith('form')?form:imageButton,getAttribute:()=>'img'};handlers.click({target:imageButton});assert.equal(input.value,'[img]https://example.com/image.png[/img]');
input.value='текст';input.selectionStart=0;input.selectionEnd=5;
let linkButton={closest:s=>s.startsWith('form')?form:linkButton,getAttribute:()=>'url'};handlers.click({target:linkButton});assert.equal(input.value,'текст');
