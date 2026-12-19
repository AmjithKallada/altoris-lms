// Exercise the rendered attendance handlers against a small DOM/jQuery shim.
// Generate fixtures with: php tests/smoke.php --scripts --ui
const fs=require('fs'), vm=require('vm'), path=require('path'), assert=require('assert');
const read=name=>JSON.parse(fs.readFileSync(path.join(__dirname,'../storage/app',name),'utf8'));
const elements=read('smoke-class-ui.json').map(e=>({
  ...e, attrs:{...e.attrs}, value:e.attrs.value, events:{}, checked:Object.hasOwn(e.attrs,'checked'), text:'', style:{},
  hidden:Object.hasOwn(e.attrs,'hidden'), textContent:'',
  setAttribute(name,value){this.attrs[name]=String(value)},
  removeAttribute(name){delete this.attrs[name]},
  addEventListener(event,fn){(this.events[event]??=[]).push(fn)},
  showModal(){this.open=true}
}));
const document={getElementById:id=>elements.find(e=>e.attrs.id===id)||null};
const scripts=read('smoke-scripts.json');
const source=Object.values(scripts).find(s=>s.includes('// attendance') && s.includes('attendanceDirty'));
assert(source,'Attendance script missing');
const code=source;
function match(el,selector) {
  const checked=selector.includes(':checked');
  selector=selector.replace(':checked','');
  if (checked&&!el.checked) return false;
  const id=selector.match(/#([\w-]+)/);
  if(id&&el.attrs.id!==id[1])return false;
  const classes=[...selector.matchAll(/\.([\w-]+)/g)].map(m=>m[1]);
  if(classes.some(cls=>!(el.attrs.class||'').split(/\s+/).includes(cls)))return false;
  for(const m of selector.matchAll(/\[([\w-]+)=([^\]]+)\]/g)) {
    if(String(el.attrs[m[1]])!==m[2])return false;
  }
  return Boolean(id||classes.length);
}
function select(s) {return elements.filter(e=>s.split(',').some(q=>match(e,q.trim())))}
function setChecked(el,v) {
  if(v&&el.attrs.type==='radio') elements.forEach(x=>{
    if(x.attrs.type==='radio'&&x.attrs.name===el.attrs.name)x.checked=false;
  });
  el.checked=v;
}
class Q {
  constructor(items){this.items=items;items.forEach((e,i)=>this[i]=e)}
  get length(){return this.items.length}
  on(event,fn){this.items.forEach(e=>(e.events[event]??=[]).push(fn));return this}
  click(fn){return fn?this.on('click',fn):this.trigger('click')}
  change(fn){return this.on('change',fn)}
  trigger(event){this.items.forEach(e=>(e.events[event]||[]).forEach(fn=>fn.call(e,{target:e})));return this}
  prop(key,value){if(value===undefined)return this.items[0]?.[key];this.items.forEach(e=>key==='checked'?setChecked(e,value):e[key]=value);return this}
  text(value){if(value===undefined)return this.items[0]?.text;this.items.forEach(e=>e.text=String(value));return this}
  css(key,value){this.items.forEach(e=>e.style[key]=value);return this}
  val(value){if(value===undefined)return this.items[0]?.value;this.items.forEach(e=>e.value=value);return this}
  data(key){return this.items[0]?.attrs['data-'+key]}
  attr(key,value){this.items.forEach(e=>e.attrs[key]=String(value));return this}
  is(selector){return this.items.some(e=>selector===':checked'?e.checked:match(e,selector))}
  addClass(c){this.items.forEach(e=>e.attrs.class=[...new Set([...(e.attrs.class||'').split(/\s+/),c])].join(' '));return this}
  removeClass(c){this.items.forEach(e=>e.attrs.class=(e.attrs.class||'').split(/\s+/).filter(x=>x!==c).join(' '));return this}
  toggleClass(c,force){this.items.forEach(e=>{const q=new Q([e]);const on=force===undefined?!q.is('.'+c):force;on?q.addClass(c):q.removeClass(c)});return this}
  focus(){return this}
  closest(){return new Q([])}
  find(){return new Q([])}
  each(fn){this.items.forEach((e,i)=>fn.call(e,i,e));return this}
  map(fn){const values=this.items.map((e,i)=>fn.call(e,i,e));return {get:()=>values}}
}
function $(x){return new Q(typeof x==='string'?select(x):[x])}
const calls=[], warnings=[];
const context={$,document,post:(...args)=>calls.push(args),toast:m=>warnings.push(m),
  location:{hash:'#attendance',search:''},history:{replaceState(){}},URLSearchParams,
  confirm:()=>true,confetti(){},setTimeout(){},console};
vm.createContext(context);
vm.runInContext(code,context);
const students=select('.att[value=present]');
assert(students.length>=2,'Need multiple students');
$(select('.att[value=absent]')[0]).prop('checked',true).trigger('change');
$('#markAllPresent').click();
assert.equal(select('.att[value=present]:checked').length,students.length);
assert.equal($('#cP').text(),String(students.length));
assert.equal($('#cA').text(),'0');
assert($('#attendanceStatus').text().includes('Unsaved changes'));
assert.equal(select('.att[value=absent]:checked').length,0);
$('#sendA').click();
assert.equal(calls.length,0);
assert.equal(warnings.length,1);
$('#saveA').click();
assert.equal(calls[0][0],'/classes/1/attendance');
assert.equal(Object.values(calls[0][1].status).filter(v=>v==='present').length,students.length);
calls[0][2]();
assert.equal($('#attendanceStatus').text(),'Attendance is up to date.');
$('#sendA').click();
assert.equal(calls[1][0],'/classes/1/attendance/send');
$('#allA').prop('checked',true).trigger('change');
assert.equal(select('.pick:checked').length,students.length);
$('#allA').prop('checked',false).trigger('change');
const selectedForBulk=select('.pick')[0];
$(selectedForBulk).prop('checked',true).trigger('change');
$('#bulkAttendanceStatus').val('absent');
$('#applyAttendanceBulk').click();
const bulkAbsent=elements.find(e=>e.attrs.class==='att'&&e.attrs['data-id']===selectedForBulk.attrs.value&&e.attrs.value==='absent');
assert.equal(bulkAbsent.checked,true);
assert.equal($('#attendanceSelectionCount').text(),'1 selected');
assert($('#attendanceStatus').text().includes('Unsaved changes'));
const selectedStudentId=selectedForBulk.attrs.value;
const studentCell=elements.find(e=>e.attrs.class==='attendance-select-cell'&&e.attrs['data-student-id']===selectedStudentId);
$(studentCell).trigger('click');
assert.equal(selectedForBulk.checked,false,'Clicking a non-status cell should clear the student selection');
const statusCell=elements.find(e=>e.attrs.class==='attendance-status'&&e.attrs['data-student-id']===selectedStudentId);
$(statusCell).trigger('click');
assert.equal(selectedForBulk.checked,false,'Clicking status controls should not change student selection');
$('#allP').prop('checked',true).trigger('change');
assert.equal(select('.pc.sel').length,students.length);
$('#kBtn').click();
assert($('#kDlg')[0].open,'Stars dialog did not open');
$('#k_reason').val('Participation');
$('#saveK').click();
assert.equal(calls[2][0],'/classes/1/kudos');
assert.equal(calls[2][1].ids.length,students.length);
$('#sAdd').click();
assert($('#sDlg')[0].open,'Student dialog did not open');
$('#s_name').val('New learner');
$('#addS').click();
assert.equal(calls[3][1].name,'New learner');
calls[3][3]({name:['The name field is required.']});
const studentName=elements.find(e=>e.attrs.id==='s_name');
const studentNameError=elements.find(e=>e.attrs.id==='s_name_error');
assert.equal(studentName.attrs['aria-invalid'],'true');
assert.equal(studentNameError.textContent,'The name field is required.');
assert.equal(studentNameError.hidden,false);
$(studentName).trigger('input');
assert.equal(studentName.attrs['aria-invalid'],undefined);
assert.equal(studentNameError.hidden,true);
$('#aBtn').click();
assert($('#aDlg')[0].open,'Assessment dialog did not open');
$('.mk').val('9').trigger('input');
$('#sendM').click();
assert.equal(calls.length,4,'Unsaved marks must not be sent');
$('#saveM').click();
assert(calls[4][0].endsWith('/scores'));
calls[4][2]();
$('#sendM').click();
assert(calls[5][0].endsWith('/send'));
console.log('Class UI interactions passed for '+students.length+' students');
