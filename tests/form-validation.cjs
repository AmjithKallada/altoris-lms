const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

class Element {
  constructor(tagName) {
    this.tagName = tagName;
    this.children = [];
    this.attributes = {};
    this.dataset = {};
    this.hidden = false;
    this.textContent = '';
  }
  get firstChild() { return this.children[0] || null; }
  get id() { return this.attributes.id || ''; }
  set id(value) { this.attributes.id = value; }
  setAttribute(name, value) { this.attributes[name] = String(value); }
  getAttribute(name) { return this.attributes[name] || null; }
  removeAttribute(name) { delete this.attributes[name]; }
  appendChild(child) { child.parentElement = this; this.children.push(child); return child; }
  addEventListener(name, handler) { this['on' + name] = handler; }
  matches(selector) { return selector === 'input,select,textarea'; }
  focus() { this.focused = true; }
  querySelectorAll(selector) {
    const matches = [];
    const visit = element => element.children.forEach(child => {
      if (selector === '.field-error' && child.className === 'field-error') matches.push(child);
      visit(child);
    });
    visit(this);
    return matches;
  }
  querySelector(selector) {
    if (selector === 'ul') return this.children.find(child => child.tagName === 'ul') || null;
    return null;
  }
  closest(selector) { return selector === 'label' ? this.parentElement : null; }
  insertAdjacentElement(_, element) {
    element.parentElement = this.parentElement;
    this.parentElement.children.splice(this.parentElement.children.indexOf(this) + 1, 0, element);
  }
  remove() {
    if (this.parentElement) {
      this.parentElement.children.splice(this.parentElement.children.indexOf(this), 1);
    }
  }
}

function labeledField(name) {
  const label = new Element('label');
  const field = new Element('input');
  field.name = name;
  field.type = 'text';
  label.appendChild(field);
  return { label, field };
}

const email = labeledField('email');
const nested = labeledField('team[0][name]');
const required = labeledField('required_title');
required.field.validity = { valueMissing: true };
const summary = new Element('div');
summary.appendChild(new Element('ul'));
const form = new Element('form');
form.querySelectorAll = selector => selector === ':invalid' && required.field.validity.valueMissing ? [required.field] : [];
const handlers = {};
const document = {
  querySelectorAll: selector => {
    if (selector === 'input[name],select[name],textarea[name]') return [email.field, nested.field, required.field];
    if (selector === 'form') return [form];
    return [];
  },
  querySelector: selector => selector === '[data-validation-summary]' ? summary : null,
  addEventListener: (name, handler) => { handlers[name] = handler; },
  createElement: tagName => new Element(tagName)
};
const window = {
  __formValidationErrors: {
    email: ['Email is required.'],
    'team.0.name': ['Enter a name for this team member.'],
    unrelated: ['A related record could not be found.']
  }
};

vm.runInNewContext(fs.readFileSync('public/js/form-validation.js', 'utf8'), { window, document });

assert.equal(email.field.getAttribute('aria-invalid'), 'true');
assert.equal(email.label.querySelectorAll('.field-error')[0].textContent, 'Email is required.');
assert.equal(nested.field.getAttribute('aria-invalid'), 'true');
assert.equal(nested.label.querySelectorAll('.field-error')[0].textContent, 'Enter a name for this team member.');
assert.equal(summary.hidden, false);
assert.equal(summary.querySelector('ul').children[0].textContent, 'A related record could not be found.');

let prevented = false;
form.onsubmit({ currentTarget: form, preventDefault() { prevented = true; } });
assert.equal(form.noValidate, true);
assert.equal(prevented, true);
assert.equal(required.label.querySelectorAll('.field-error')[0].textContent, 'This field is required.');
assert.equal(required.field.focused, true);

handlers.input({ target: email.field });
assert.equal(email.field.getAttribute('aria-invalid'), null);
assert.equal(email.label.querySelectorAll('.field-error').length, 0);

required.field.validity.valueMissing = false;
prevented = false;
form.onsubmit({ currentTarget: form, preventDefault() { prevented = true; } });
assert.equal(prevented, false);

console.log('Shared field and summary validation passed.');
