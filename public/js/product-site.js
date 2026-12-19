(() => {
  const tabs = [...document.querySelectorAll('[data-preview-tab]')];
  function selectTab(key, focus = false) {
    const selected = tabs.find(tab => tab.dataset.previewTab === key);
    if (!selected) return;
    tabs.forEach(tab => {
      const active = tab === selected;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
      const panel = document.getElementById(tab.getAttribute('aria-controls'));
      if (panel) panel.hidden = !active;
    });
    if (focus) selected.focus();
  }
  tabs.forEach((tab, index) => {
    tab.addEventListener('click', () => selectTab(tab.dataset.previewTab));
    tab.addEventListener('keydown', event => {
      let next;
      if (event.key === 'ArrowRight' || event.key === 'ArrowDown') next = (index + 1) % tabs.length;
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') next = (index + tabs.length - 1) % tabs.length;
      else if (event.key === 'Home') next = 0;
      else if (event.key === 'End') next = tabs.length - 1;
      else return;
      event.preventDefault();
      selectTab(tabs[next].dataset.previewTab, true);
    });
  });
  const tablist = document.querySelector('.preview-tabs');
  if (tablist) {
    const compact = window.matchMedia('(max-width:760px)');
    const updateOrientation = () => tablist.setAttribute('aria-orientation', compact.matches ? 'horizontal' : 'vertical');
    updateOrientation();
    compact.addEventListener('change', updateOrientation);
  }
  document.querySelectorAll('[data-preview-link]').forEach(link => {
    link.addEventListener('click', () => selectTab(link.dataset.previewLink));
  });
  const menu = document.querySelector('.site-menu');
  if (menu) {
    menu.querySelectorAll('a').forEach(link => link.addEventListener('click', () => { menu.open = false; }));
    document.addEventListener('click', event => { if (!menu.contains(event.target)) menu.open = false; });
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && menu.open) {
        menu.open = false;
        menu.querySelector('summary').focus();
      }
    });
  }
})();
