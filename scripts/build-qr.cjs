// Bundle the vendored MIT-licensed QR encoder for offline browser use.
const fs = require('fs');
const path = require('path');
const root = path.resolve(__dirname, '..');
const dir = path.join(root, 'resources/vendor/qr');
const modules = fs.readdirSync(dir).filter(f => f.endsWith('.js')).map(f => {
  const name = f.slice(0, -3);
  return JSON.stringify(name) + ':function(module,exports,require){\n' +
    fs.readFileSync(path.join(dir, f), 'utf8') + '\n}';
});
const adapter = `
const cache = {};
function load(name) {
  if (name.startsWith('./')) name = name.slice(2);
  if (name.endsWith('.js')) name = name.slice(0, -3);
  if (!cache[name]) {
    if (!modules[name]) throw new Error('Unknown QR module');
    const m = cache[name] = {exports:{}};
    modules[name](m, m.exports, load);
  }
  return cache[name].exports;
}
const Encoder = load('index');
const levels = load('QRErrorCorrectLevel');
window.QRCode = function(element, options) {
  const qr = new Encoder(-1, levels.M);
  qr.addData(options.text);
  qr.make();
  const n = qr.getModuleCount(), margin = 4;
  const ns = 'http://www.w3.org/2000/svg';
  const svg = document.createElementNS(ns, 'svg');
  svg.setAttribute('viewBox', '0 0 '+(n+margin*2)+' '+(n+margin*2));
  svg.setAttribute('width', options.width || 180);
  svg.setAttribute('height', options.height || 180);
  svg.setAttribute('role', 'img');
  svg.setAttribute('aria-label', 'Payment QR code');
  svg.setAttribute('shape-rendering', 'crispEdges');
  const bg = document.createElementNS(ns, 'rect');
  bg.setAttribute('width', '100%'); bg.setAttribute('height', '100%'); bg.setAttribute('fill', '#fff');
  svg.appendChild(bg);
  let d = '';
  for (let r=0; r<n; r++) for (let c=0; c<n; c++) {
    if (qr.isDark(r,c)) d += 'M'+(c+margin)+' '+(r+margin)+'h1v1h-1z';
  }
  const p = document.createElementNS(ns, 'path');
  p.setAttribute('d', d); p.setAttribute('fill', '#000'); svg.appendChild(p);
  element.replaceChildren(svg);
};
`;
fs.writeFileSync(path.join(root, 'public/js/qr-local.js'),
  '/* QRCode for JavaScript, Kazuhiko Arase, MIT license. See resources/vendor/qr/LICENSE.txt. */\n(function(){\nconst modules={'+modules.join(',\n')+'};\n'+adapter+'\n})();\n');
