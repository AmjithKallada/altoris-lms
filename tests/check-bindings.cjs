// Check direct event bindings against IDs in the rendered pages.
const fs=require('fs'), path=require('path');
const read=name=>JSON.parse(fs.readFileSync(path.join(__dirname,'../storage/app',name),'utf8'));
const scripts=read('smoke-scripts.json'), pages=read('smoke-page-ids.json');
const missing=new Set();
for (const [key,code] of Object.entries(scripts)) {
  const page=key.replace(/ script \d+$/, '');
  if (!pages[page]) continue;
  for (const m of code.matchAll(/\$\(['"]#([\w-]+)['"]\)\.(?:click|change|on)\(/g)) {
    if (!pages[page].includes(m[1])) missing.add(page+' #'+m[1]);
  }
}
for (const item of missing) console.log('Optional or missing binding:',item);
console.log(missing.size+' absent direct event targets across '+Object.keys(pages).length+' pages');
