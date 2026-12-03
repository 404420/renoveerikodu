import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { runInNewContext } from 'node:vm';

test('calculator transfers an editable estimate and updates the previous selection', () => {
  const events = {};
  const transfer = { hidden: true, addEventListener(type, fn) { events[type] = fn; } };
  const estimate = { nextElementSibling: transfer, getAttribute: () => 'Alates' };
  const message = { value: 'Töö algus mais.', focus() { this.focused = true; }, dispatchEvent() {} };
  const input = { valueAsNumber: 2, dataset: { unitPrice: '8' }, labels: [{ textContent: 'Värvimine (m²) · alates 8 €/m²' }] };
  const calculator = {
    querySelector: () => ({ querySelectorAll: () => [input] }),
    addEventListener(type, fn) { events[type] = fn; }
  };
  const elements = { 'renovation-calculator': calculator, 'inquiry-message': message, 'renovation-estimate': estimate };
  const document = { documentElement: { lang: 'et' }, getElementById: id => elements[id] };
  runInNewContext(readFileSync('assets/js/renovation-calculator.js', 'utf8'), { document, Event });
  events.submit({ preventDefault() {} });
  assert.equal(transfer.hidden, false);
  events.click();
  assert.match(message.value, /^Töö algus mais\.[\s\S]*× 2/);
  assert.equal(message.focused, true);
  input.valueAsNumber = 3;
  events.input();
  assert.equal(transfer.hidden, true);
  events.submit({ preventDefault() {} });
  events.click();
  assert.match(message.value, /× 3/);
  assert.equal(message.value.split('Värvimine').length, 2);
});
