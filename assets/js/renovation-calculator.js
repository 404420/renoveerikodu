(function () {
  'use strict';

  const calculator = document.getElementById('renovation-calculator');
  if (!calculator) return;

  const fieldset = calculator.querySelector('fieldset');
  const quantities = fieldset.querySelectorAll('[data-unit-price]');
  const estimate = document.getElementById('renovation-estimate');
  const transfer = estimate.nextElementSibling;
  const message = document.getElementById('inquiry-message');
  let previousSummary = '';
  const language = document.documentElement.lang;
  const locale = { et: 'et-EE', en: 'en-GB', ru: 'ru-RU' }[language] || 'et-EE';
  const currency = new Intl.NumberFormat(locale, { style: 'currency', currency: 'EUR' });
  const messages = (name) => estimate.getAttribute('data-' + name + '-' + language)
    || estimate.getAttribute('data-' + name + '-et');

  calculator.addEventListener('submit', (event) => {
    event.preventDefault();
    let cents = 0;
    for (const quantity of quantities) {
      // The input step limits quantities to two decimals. Work in integer cents.
      const hundredths = Math.round((quantity.valueAsNumber || 0) * 100);
      cents += hundredths * Number(quantity.dataset.unitPrice);
    }
    if (transfer) transfer.hidden = cents <= 0;
    estimate.textContent = cents > 0
      ? messages('prefix') + ' ' + currency.format(cents / 100)
      : messages('empty');
  });

  calculator.addEventListener('input', () => {
    estimate.textContent = '';
    if (transfer) transfer.hidden = true;
  });
  if (transfer && message) {
    transfer.addEventListener('click', () => {
      const lines = Array.from(quantities)
        .filter((input) => input.valueAsNumber > 0)
        .map((input) => input.labels[0].textContent.trim() + ' × ' + input.valueAsNumber.toLocaleString(locale));
      const summary = [...lines, estimate.textContent].join('\n');
      if (previousSummary && message.value.includes(previousSummary)) {
        message.value = message.value.replace(previousSummary, () => summary);
      } else {
        message.value = [message.value.trimEnd(), summary].filter(Boolean).join('\n\n');
      }
      previousSummary = summary;
      message.dispatchEvent(new Event('input', { bubbles: true }));
      message.focus();
    });
  }
  fieldset.disabled = false;
})();
