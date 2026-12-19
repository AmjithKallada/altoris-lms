// Exercise the shared theme controller without changing browser preferences.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync('public/js/theme.js', 'utf8');
const events = {}, windowEvents = {}, stored = new Map();
const root = { dataset: { defaultTheme: 'dark' } };
const label = { textContent: '' };
const button = { attrs: {}, setAttribute(k, v) { this.attrs[k] = v; }, querySelector() { return label; } };
const media = { matches: false, addEventListener(_, fn) { this.change = fn; } };
const document = {
  documentElement: root, querySelectorAll() { return [button]; },
  addEventListener(name, fn) { events[name] = fn; }
};
const window = { matchMedia() { return media; }, addEventListener(name, fn) { windowEvents[name] = fn; } };
const localStorage = { getItem(k) { return stored.get(k) ?? null; }, setItem(k, v) { stored.set(k, v); } };
vm.runInNewContext(source, { window, document, localStorage });
assert.equal(root.dataset.theme, 'dark');
events.DOMContentLoaded();
events.click({ target: { closest() { return button; } } });
assert.equal(root.dataset.theme, 'light');
assert.equal(stored.get('altiora-theme'), 'light');
assert.equal(button.attrs['aria-label'], 'Switch to dark mode');
windowEvents.storage({ key: 'altiora-theme', newValue: 'dark' });
assert.equal(root.dataset.theme, 'dark');
windowEvents.beforeprint();
assert.equal(root.dataset.theme, 'light');
windowEvents.afterprint();
assert.equal(root.dataset.theme, 'dark');
stored.set('altiora-theme', 'light');
windowEvents.pageshow({ persisted: true });
assert.equal(root.dataset.theme, 'light');
console.log('Theme controls passed.');
