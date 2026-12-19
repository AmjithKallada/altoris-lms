(() => {
  const form = document.querySelector('[data-draft-form]');
  if (!form) return;
  const mode = form.querySelector('[data-draft-mode]');
  const consent = form.querySelector('[data-ai-consent]');
  const result = form.querySelector('[data-draft-result]');
  const status = form.querySelector('[data-draft-status]');
  document.querySelectorAll('[data-use-draft]').forEach(button => {
    button.hidden = false;
    button.addEventListener('click', () => {
      result.value = button.closest('details').querySelector('textarea').value;
      status.textContent = 'Class draft prepared locally. Review before sharing.';
      result.focus();
    });
  });
  function updateMode() {
    if (!consent) return;
    consent.hidden = mode.value !== 'ai';
    consent.querySelector('input').required = mode.value === 'ai';
  }
  mode.addEventListener('change', updateMode);
  updateMode();
  form.addEventListener('submit', async event => {
    event.preventDefault();
    const button = form.querySelector('[type=submit]');
    button.disabled = true; status.textContent = 'Preparing draft…';
    try {
      const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}});
      const data = await response.json();
      if (!response.ok) throw new Error(data.message || 'Could not prepare the draft.');
      result.value = data.draft; status.textContent = 'Draft ready for review.'; result.focus();
    } catch (error) { status.textContent = error.message || 'Could not prepare the draft.'; }
    finally { button.disabled = false; }
  });
  form.querySelector('[data-copy-draft]').addEventListener('click', async () => {
    if (!result.value.trim()) { status.textContent = 'Create a draft first.'; return; }
    try { await navigator.clipboard.writeText(result.value); status.textContent = 'Draft copied.'; }
    catch (_) { result.focus(); result.select(); status.textContent = 'Draft selected. Use your device’s copy command.'; }
  });
})();
