// Verify the bundled browser encoder without a network connection.
const fs = require('fs');
const vm = require('vm');
const path = require('path');
class Element {
  constructor(tag) { this.tag=tag; this.attrs={}; this.children=[]; }
  setAttribute(key,value) { this.attrs[key]=String(value); }
  appendChild(child) { this.children.push(child); }
  replaceChildren(...children) { this.children=children; }
}
const context = {
  window: {},
  document: {createElementNS: (_,tag) => new Element(tag)}
};
vm.runInNewContext(fs.readFileSync(path.join(__dirname,'../public/js/qr-local.js'),'utf8'),context);
for (const text of ['upi://pay?pa=school@bank&am=125.00&cu=INR', 'upi://pay?pa=academy@bank&pn='+ 'Campus'.repeat(30)]) {
  const target = new Element('div');
  new context.window.QRCode(target,{text,width:220,height:220});
  const svg=target.children[0], data=svg.children[1].attrs.d;
  if (svg.tag !== 'svg' || !data || data.length < 100) throw new Error('Invalid QR output');
}
console.log('QR rendering passed');
