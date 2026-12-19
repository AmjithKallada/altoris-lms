// Run with node tests/browser-smoke.cjs. Requires PHP, Node 22+ and Microsoft Edge.
// All data, sessions and browser state live in a disposable temporary directory.
const fs = require('node:fs'), os = require('node:os'), path = require('node:path');
const net = require('node:net'), {spawn, spawnSync} = require('node:child_process');
const assert = require('node:assert/strict');
const root = path.resolve(__dirname, '..');
const temp = fs.mkdtempSync(path.join(os.tmpdir(), 'altiora-test-'));
const sleep = ms => new Promise(r => setTimeout(r, ms));
let server, edge, ws, logs = '', failures = [];
async function freePort() {
  const s = net.createServer();
  await new Promise((resolve, reject) => s.once('error', reject).listen(0, '127.0.0.1', resolve));
  const port = s.address().port;
  await new Promise(r => s.close(r));
  return port;
}
async function waitFor(fn, label, timeout = 20000) {
  const end = Date.now() + timeout;
  while (Date.now() < end) {
    try { const value = await fn(); if (value) return value; } catch (_) {}
    await sleep(150);
  }
  throw new Error('Timed out: ' + label);
}
function stop(child) {
  if (!child || child.exitCode !== null) return;
  if (process.platform === 'win32') spawnSync('taskkill', ['/PID', String(child.pid), '/T', '/F'], {windowsHide:true});
  else child.kill();
}
async function main() {
  const port = await freePort(), debug = await freePort();
  const base = 'http://127.0.0.1:' + port;
  const db = path.join(temp, 'browser.sqlite');
  const env = {...process.env, APP_ENV:'testing', APP_DEBUG:'false', APP_URL:base,
    APP_KEY:'base64:' + Buffer.alloc(32, 7).toString('base64'), APP_CONFIG_CACHE:path.join(temp, 'no-config-cache.php'),
    DB_CONNECTION:'sqlite', DB_DATABASE:db, DB_URL:'', TEST_BROWSER_DATABASE:db,
    SESSION_DRIVER:'database', CACHE_STORE:'array', MAIL_MAILER:'array', OPENAI_API_KEY:''};
  const seed = spawnSync('php', ['tests/browser-fixture.php'], {cwd:root, env, encoding:'utf8', windowsHide:true});
  if (seed.status !== 0) throw new Error('Fixture failed: ' + seed.stderr + seed.stdout);
  const router = path.join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php');
  server = spawn('php', ['-S', '127.0.0.1:' + port, '-t', '.', router], {cwd:path.join(root, 'public'), env, windowsHide:true});
  server.stderr.on('data', d => logs = (logs + d).slice(-4000));
  await waitFor(async () => (await fetch(base + '/login')).ok, 'PHP server');
  const candidates = [process.env.EDGE_PATH, 'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
    'C:/Program Files/Microsoft/Edge/Application/msedge.exe'].filter(Boolean);
  const executable = candidates.find(p => fs.existsSync(p));
  if (!executable) throw new Error('Set EDGE_PATH to a Microsoft Edge executable.');
  edge = spawn(executable, ['--headless=new', '--disable-gpu', '--disable-background-networking', '--no-first-run',
    '--no-default-browser-check', '--remote-debugging-port=' + debug, '--user-data-dir=' + path.join(temp, 'edge'), 'about:blank'], {windowsHide:true});
  await waitFor(async () => (await fetch('http://127.0.0.1:' + debug + '/json/version')).ok, 'Edge debugger');
  const target = await (await fetch('http://127.0.0.1:' + debug + '/json/new?about:blank', {method:'PUT'})).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise((r, j) => {ws.onopen=r; ws.onerror=j});
  let seq = 0; const pending = new Map();
  ws.onmessage = event => {
    const msg = JSON.parse(event.data);
    if (msg.id && pending.has(msg.id)) {
      const [resolve, reject] = pending.get(msg.id); pending.delete(msg.id);
      msg.error ? reject(new Error(msg.error.message)) : resolve(msg.result);
    }
    if (msg.method === 'Runtime.exceptionThrown') {
      const d = msg.params.exceptionDetails;
      failures.push('Browser exception ' + (d.url || '') + ':' + (d.lineNumber + 1) + ' ' +
        (d.exception?.description || d.text) + ' ' + JSON.stringify(d.stackTrace?.callFrames?.slice(0, 3) || []));
    }
  };
  const cdp = (method, params = {}) => new Promise((resolve, reject) => {
    const id = ++seq; pending.set(id, [resolve, reject]); ws.send(JSON.stringify({id, method, params}));
  });
  const evaluate = async expression => {
    const r = await cdp('Runtime.evaluate', {expression, returnByValue:true, awaitPromise:true});
    if (r.exceptionDetails) throw new Error(r.exceptionDetails.exception?.description || r.exceptionDetails.text);
    return r.result.value;
  };
  await cdp('Page.enable'); await cdp('Runtime.enable');
  await cdp('Network.enable');
  await cdp('Network.setBlockedURLs', {urls:['*fonts.googleapis.com*', '*fonts.gstatic.com*']});
  async function go(url, selector = 'body') {
    await cdp('Page.navigate', {url:base + url});
    await waitFor(() => evaluate('location.href.startsWith(' + JSON.stringify(base + url) + ') && document.readyState !== "loading" && !!document.querySelector(' + JSON.stringify(selector) + ')'), url);
  }
  async function login(role, destination) {
    await go('/login', 'form[action="/login"]');
    await evaluate('document.querySelector("[name=email]").value=' + JSON.stringify(role + '@browser.test') +
      '; document.querySelector("[name=password]").value="browser-password"; document.querySelector("form").requestSubmit()');
    await waitFor(() => evaluate('location.pathname.startsWith(' + JSON.stringify(destination) + ') && document.readyState !== "loading"'), role + ' login');
  }
  async function logout() {
    await evaluate('(async()=>{const token=document.querySelector(\'meta[name="csrf"]\')?.content; await fetch("/logout",{method:"POST",headers:{"X-CSRF-TOKEN":token},redirect:"manual"});})()');
  }
  await go('/faq', '[data-faq-search]');
  await evaluate('document.querySelector("#help-query").value="timetables"; document.querySelector("#help-query").dispatchEvent(new Event("input",{bubbles:true}))');
  assert(await evaluate('document.querySelectorAll("[data-faq-item]:not([hidden])").length > 0'), 'FAQ search');
  await login('admin', '/dashboard');
  await go('/assistant', '[data-draft-form]');
  await evaluate('document.querySelector("[data-draft-form]").requestSubmit()');
  await waitFor(() => evaluate('document.querySelector("[data-draft-result]").value.length > 20'), 'draft generation');
  await go('/settings', '#brandColor');
  await evaluate('document.querySelector("[data-theme-toggle]").click()');
  assert(await evaluate('["light","dark"].includes(document.documentElement.dataset.theme)'), 'theme toggle');
  await go('/fees', '#addFeeBtn');
  await evaluate('document.querySelector("#addFeeBtn").click(); document.querySelector("#f_search").value="Student"; document.querySelector("#f_search").dispatchEvent(new Event("input",{bubbles:true}))');
  await waitFor(() => evaluate('document.querySelectorAll("#f_stu option").length > 1'), 'fee student search');
  await evaluate('document.querySelector("#feeDlg").close()');
  await go('/classes/1', '#markAllPresent');
  await evaluate('document.querySelector(\'.tabs [data-t="attendance"]\').click(); document.querySelector("#markAllPresent").click(); document.querySelector("#saveA").click()');
  await waitFor(() => evaluate('document.querySelector("#attendanceStatus").textContent.includes("up to date")'), 'attendance save');
  await evaluate('document.querySelector(\'.tabs [data-t="feedback"]\').click()');
  assert(await evaluate('!document.querySelector("#feedback").classList.contains("tab") || document.querySelector("#feedback").classList.contains("on")'), 'feedback tab');
  await cdp('Emulation.setDeviceMetricsOverride', {width:390, height:844, deviceScaleFactor:1, mobile:true});
  for (const url of ['/dashboard','/classes','/classes/1','/settings','/teachers','/fees','/assistant','/feedback']) {
    await go(url);
    const size = await evaluate('({scroll:document.documentElement.scrollWidth, width:window.innerWidth})');
    if (size.scroll > size.width + 2) failures.push('Mobile horizontal overflow ' + url + ': ' + JSON.stringify(size));
  }
  await cdp('Emulation.clearDeviceMetricsOverride');
  await logout();
  await login('teacher', '/classes');
  await go('/classes/1/assistant', '[data-draft-form]');
  await logout();
  await login('super', '/super');
  await go('/company/staff');
  await go('/company/support');
  if (failures.length) throw new Error(failures.join('\n'));
  console.log('Browser smoke passed: FAQ, login, drafts, theme, attendance, class tabs, mobile layouts and role workspaces.');
}
main().catch(e => { console.error(e.message); process.exitCode=1; }).finally(async () => {
  if (ws) ws.close();
  stop(edge); stop(server);
  await sleep(700);
  if (path.dirname(temp) === os.tmpdir() && path.basename(temp).startsWith('altiora-test-')) {
    try { fs.rmSync(temp, {recursive:true, force:true, maxRetries:5, retryDelay:200}); } catch (_) { console.error('Temporary browser files remain at ' + temp); }
  }
});
