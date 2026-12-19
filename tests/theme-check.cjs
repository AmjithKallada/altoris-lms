const assert=require('node:assert/strict'), vm=require('node:vm'), fs=require('node:fs');
const source=fs.readFileSync('public/js/theme.js','utf8');
function setup(saved,systemDark){
  const events={}, winEvents={}, mediaEvents={}, storage={value:saved};
  const label={textContent:''};
  const button={attrs:{},querySelector:()=>label,setAttribute(k,v){this.attrs[k]=v;}};
  const document={documentElement:{dataset:{}},querySelectorAll:()=>[button],addEventListener(k,v){events[k]=v;}};
  const media={matches:systemDark,addEventListener(k,v){mediaEvents[k]=v;}};
  const window={matchMedia:()=>media,addEventListener(k,v){winEvents[k]=v;}};
  const localStorage={getItem:()=>storage.value,setItem:(k,v)=>{storage.value=v;}};
  vm.runInNewContext(source,{window,document,localStorage});
  events.DOMContentLoaded();
  return {document,button,label,events,winEvents,media,mediaEvents,storage};
}
const t=setup(null,true);
assert.equal(t.document.documentElement.dataset.theme,'dark');
assert.equal(t.button.attrs['aria-pressed'],'true');
t.events.click({target:{closest:()=>t.button}});
assert.equal(t.storage.value,'light');
assert.equal(t.document.documentElement.dataset.theme,'light');
t.winEvents.storage({key:'altiora-theme',newValue:'dark'});
assert.equal(t.document.documentElement.dataset.theme,'dark');
t.winEvents.beforeprint(); assert.equal(t.document.documentElement.dataset.theme,'light');
t.winEvents.afterprint(); assert.equal(t.document.documentElement.dataset.theme,'dark');
const system=setup(null,false);
system.media.matches=true; system.mediaEvents.change();
assert.equal(system.document.documentElement.dataset.theme,'dark');
console.log('Theme preference, system changes and print behavior passed.');
