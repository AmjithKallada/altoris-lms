(() => {
  const root = document.querySelector('[data-faq-root]');
  const form = document.querySelector('[data-faq-search]');
  if (!root || !form) return;
  const input = form.querySelector('[name="q"]');
  const categoryInput = form.querySelector('[data-faq-category-input]');
  const topics = [...root.querySelectorAll('[data-faq-topic]')];
  const groups = [...root.querySelectorAll('[data-faq-group]')];
  const count = root.querySelector('[data-faq-count]');
  const empty = root.querySelector('[data-faq-empty]');
  const validTopics = new Set(topics.map(link => link.dataset.faqTopic));
  let category = root.dataset.category;

  function makeUrl(topic, query) {
    const url = new URL(form.action, location.href);
    if (topic !== 'all') url.searchParams.set('category', topic);
    if (query.trim()) url.searchParams.set('q', query.trim());
    return url;
  }

  function render() {
    const query = input.value.trim().toLocaleLowerCase();
    let visible = 0;
    groups.forEach(group => {
      let groupCount = 0;
      group.querySelectorAll('[data-faq-item]').forEach(item => {
        const matches = (category === 'all' || category === group.dataset.faqGroup)
          && (!query || item.textContent.toLocaleLowerCase().includes(query));
        item.hidden = !matches;
        if (matches) groupCount++;
      });
      group.hidden = groupCount === 0;
      visible += groupCount;
    });
    topics.forEach(link => {
      if (link.dataset.faqTopic === category) link.setAttribute('aria-current', 'true');
      else link.removeAttribute('aria-current');
      link.href = makeUrl(link.dataset.faqTopic, input.value).href;
    });
    categoryInput.value = category;
    count.textContent = visible + (visible === 1 ? ' question' : ' questions');
    empty.hidden = visible > 0;
  }

  input.addEventListener('input', () => {
    render();
    history.replaceState(null, '', makeUrl(category, input.value));
  });
  form.addEventListener('submit', event => {
    event.preventDefault();
    render();
    history.replaceState(null, '', makeUrl(category, input.value));
  });
  topics.forEach(link => link.addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    category = link.dataset.faqTopic;
    render();
    history.pushState(null, '', makeUrl(category, input.value));
  }));
  root.querySelector('[data-faq-reset]').addEventListener('click', event => {
    if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    category = 'all';
    input.value = '';
    render();
    history.pushState(null, '', makeUrl(category, ''));
    input.focus();
  });
  window.addEventListener('popstate', () => {
    const params = new URL(location.href).searchParams;
    const topic = params.get('category') || 'all';
    category = validTopics.has(topic) ? topic : 'all';
    input.value = (params.get('q') || '').slice(0, 120);
    render();
  });
  render();
})();
