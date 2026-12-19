// Run after: php tests/smoke.php --scripts
const fs=require('fs'), vm=require('vm'), path=require('path');
const scripts=JSON.parse(fs.readFileSync(path.join(__dirname,'../storage/app/smoke-scripts.json'),'utf8'));
const pages=new Map();
for (const [key,code] of Object.entries(scripts)) {
  const page=key.replace(/ script \d+$/, '');
  if (!pages.has(page)) pages.set(page,[]);
  pages.get(page).push(code);
}
let failed=0;
for (const [page,parts] of pages) {
  try { new vm.Script(parts.join('\n;\n'),{filename:page}); }
  catch(e) { console.error(page,e.message); failed++; }
}
console.log(pages.size+' pages checked, '+failed+' script errors');
process.exitCode=failed?1:0;
