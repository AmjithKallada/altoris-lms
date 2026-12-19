(function () {
  const validationErrors = window.__formValidationErrors || {};
  let generatedMessageId = 0;

  function fieldNamesFor(key) {
    const parts = key.split('.');
    const names = [key, parts[0] + parts.slice(1).map(part => '[' + part + ']').join('')];
    if (parts.length === 1) names.push(parts[0] + '[]');
    if (parts.length > 1 && /^\d+$/.test(parts[1])) names.push(parts[0] + '[]');
    return names;
  }

  function fieldsFor(key) {
    const names = fieldNamesFor(key);
    return Array.from(document.querySelectorAll('input[name],select[name],textarea[name]'))
      .filter(field => field.type !== 'hidden' && (names.includes(field.name) || field.id === key));
  }

  function messageFor(field) {
    const container = field.closest('label') || field.parentElement;
    if (!container) return null;
    const messages = Array.from(container.querySelectorAll('.field-error'));
    return messages.find(message => message.dataset.validationField === field.name)
      || (messages.length === 1 ? messages[0] : null);
  }

  function describeFieldError(field, text) {
    let message = messageFor(field);
    if (!message) {
      message = document.createElement('span');
      message.className = 'field-error';
      message.dataset.validationGenerated = 'true';
      message.dataset.validationField = field.name;
      message.setAttribute('role', 'alert');
      field.insertAdjacentElement('afterend', message);
    }

    if (!message.id) {
      generatedMessageId++;
      message.id = 'field-validation-' + generatedMessageId;
    }
    message.textContent = text;
    message.hidden = false;
    field.setAttribute('aria-invalid', 'true');

    const descriptions = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
    if (!descriptions.includes(message.id)) descriptions.push(message.id);
    field.setAttribute('aria-describedby', descriptions.join(' '));
  }

  function constraintMessage(field) {
    const validity = field.validity || {};
    if (validity.valueMissing) return 'This field is required.';
    if (validity.typeMismatch && field.type === 'email') return 'Enter a valid email address.';
    if (validity.typeMismatch && field.type === 'url') return 'Enter a valid URL.';
    if (validity.tooShort) return 'Enter at least ' + field.minLength + ' characters.';
    if (validity.tooLong) return 'Enter no more than ' + field.maxLength + ' characters.';
    if (validity.rangeUnderflow) return 'Enter a value of at least ' + field.min + '.';
    if (validity.rangeOverflow) return 'Enter a value no greater than ' + field.max + '.';
    if (validity.patternMismatch && field.title) return field.title;
    return 'Enter a valid value.';
  }

  function validateForm(event) {
    const form = event.currentTarget;
    const submitter = event.submitter || document.activeElement;
    if (submitter && submitter.formNoValidate) return;

    const invalidFields = Array.from(form.querySelectorAll(':invalid'))
      .filter(field => field.matches('input,select,textarea') && !field.disabled);
    if (!invalidFields.length) return;

    event.preventDefault();
    invalidFields.forEach(field => describeFieldError(field, constraintMessage(field)));
    invalidFields[0].focus();
  }

  function clearFieldError(field) {
    if (field.getAttribute('aria-invalid') !== 'true') return;
    const message = messageFor(field);
    field.removeAttribute('aria-invalid');
    if (!message) return;

    const descriptions = (field.getAttribute('aria-describedby') || '').split(/\s+/)
      .filter(id => id && id !== message.id);
    if (descriptions.length) field.setAttribute('aria-describedby', descriptions.join(' '));
    else field.removeAttribute('aria-describedby');

    if (message.dataset.validationGenerated === 'true') message.remove();
    else {
      message.textContent = '';
      message.hidden = true;
    }
  }

  function summaryForErrors(messages) {
    let summary = document.querySelector('[data-validation-summary]');
    if (!summary) {
      summary = document.createElement('div');
      summary.className = 'validation-summary';
      summary.setAttribute('data-validation-summary', '');
      summary.setAttribute('role', 'alert');
      summary.innerHTML = '<strong>Please fix the following errors</strong><ul></ul>';
      const main = document.querySelector('main') || document.body;
      main.insertBefore(summary, main.firstChild);
    }

    const list = summary.querySelector('ul');
    while (list.firstChild) list.removeChild(list.firstChild);
    messages.forEach(text => {
      const item = document.createElement('li');
      item.textContent = text;
      list.appendChild(item);
    });
    summary.hidden = messages.length === 0;
  }

  window.displayValidationErrors = function (errors) {
    const unmatched = [];
    Object.entries(errors || {}).forEach(([key, entries]) => {
      const text = (Array.isArray(entries) ? entries : [entries]).map(String).join(' ');
      const fields = fieldsFor(key);
      if (fields.length) fields.forEach(field => describeFieldError(field, text));
      else unmatched.push(text);
    });
    summaryForErrors(unmatched);
    return Object.keys(errors || {}).length > 0;
  };

  document.addEventListener('input', event => clearFieldError(event.target));
  document.addEventListener('change', event => clearFieldError(event.target));
  Array.from(document.querySelectorAll('form')).forEach(form => {
    form.noValidate = true;
    form.addEventListener('submit', validateForm);
  });
  window.displayValidationErrors(validationErrors);
})();
