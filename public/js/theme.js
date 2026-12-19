(() => {
  const key = 'altiora-theme';
  const root = document.documentElement;
  const media = window.matchMedia('(prefers-color-scheme: dark)');
  const valid = value => value === 'light' || value === 'dark';
  let preference = null;
  let printTheme = null;
  function readPreference() {
    try { const value = localStorage.getItem(key); return valid(value) ? value : null; }
    catch (_) { return null; }
  }
  preference = readPreference();
  function current() {
    return preference || (valid(root.dataset.defaultTheme) ? root.dataset.defaultTheme : (media.matches ? 'dark' : 'light'));
  }
  function apply(theme) {
    root.dataset.theme = theme;
    document.querySelectorAll('[data-theme-toggle]').forEach(button => {
      const dark = theme === 'dark';
      button.setAttribute('aria-pressed', String(dark));
      button.setAttribute('aria-label', dark ? 'Switch to light mode' : 'Switch to dark mode');
      button.title = dark ? 'Switch to light mode' : 'Switch to dark mode';
      const label = button.querySelector('.theme-label');
      if (label) label.textContent = dark ? 'Light mode' : 'Dark mode';
    });
  }
  apply(current());
  document.addEventListener('DOMContentLoaded', () => apply(current()));
  document.addEventListener('click', event => {
    const button = event.target.closest('[data-theme-toggle]');
    if (!button) return;
    preference = root.dataset.theme === 'dark' ? 'light' : 'dark';
    try { localStorage.setItem(key, preference); } catch (_) {}
    apply(preference);
  });
  const changed = () => { if (!preference) apply(current()); };
  if (media.addEventListener) media.addEventListener('change', changed);
  else if (media.addListener) media.addListener(changed);
  window.addEventListener('storage', event => {
    if (event.key === key || event.key === null) {
      preference = valid(event.newValue) ? event.newValue : null;
      apply(current());
    }
  });
  window.addEventListener('pageshow', event => {
    if (event.persisted) { preference = readPreference(); apply(current()); }
  });
  window.addEventListener('beforeprint', () => { printTheme = root.dataset.theme; apply('light'); });
  window.addEventListener('afterprint', () => { if (printTheme) apply(printTheme); printTheme = null; });
})();
