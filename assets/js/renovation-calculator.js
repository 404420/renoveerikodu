(function () {
  'use strict';

  const calculator = document.getElementById('renovation-calculator');
  if (!calculator) return;

  const fieldset = calculator.querySelector('fieldset');
  const quantities = fieldset.querySelectorAll('[data-unit-price]');
  const estimate = document.getElementById('renovation-estimate');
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
    estimate.textContent = cents > 0
      ? messages('prefix') + ' ' + currency.format(cents / 100)
      : messages('empty');
    if (cents > 0) calculator.dispatchEvent(new Event('rk:estimate', { bubbles: true }));
  });

  calculator.addEventListener('input', () => {
    estimate.textContent = '';
  });
  fieldset.disabled = false;
})();
