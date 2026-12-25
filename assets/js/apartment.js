(() => {
  const panel = document.querySelector('.rk-reviews');
  const controls = panel.querySelector('.rk-controls');
  const cards = [...panel.querySelectorAll('.rk-review')];
  const wide = matchMedia('(min-width: 851px)');
  let first = 0;
  function show() {
    const count = wide.matches ? 2 : 1;
    first -= first % count;
    cards.forEach((card, i) => { card.hidden = i < first || i >= first + count; });
    controls.querySelector('span').textContent = (wide.matches ? (first + 1) + '–' + (first + count) : first + 1) + ' / ' + cards.length;
  }
  controls.addEventListener('click', event => {
    const button = event.target.closest('button');
    if (!button) return;
    const step = wide.matches ? 2 : 1;
    first = (first + (button === controls.firstElementChild ? -step : step) + cards.length) % cards.length;
    show();
  });
  wide.addEventListener('change', show);
  show();
  controls.hidden = false;
  panel.dataset.ready = 'true';
  const bar = document.querySelector('.apartment-mobile-actions');
  new IntersectionObserver(([entry]) => { bar.hidden = entry.isIntersecting; }).observe(document.querySelector('#hinnaparing'));
  function track(name) {
    if (!['www.renoveerikodu.ee','renoveerikodu.ee'].includes(location.hostname)) return;
    if (typeof window.gtag === 'function') window.gtag('event', name, {page_language: document.documentElement.lang});
  }
  document.addEventListener('click', event => {
    const link = event.target.closest('a,button,summary');
    if (!link) return;
    if (link.matches('[href="#hinnaparing"]')) track('quote_cta_click');
    else if (link.matches('[href^="tel:"]')) track('phone_click');
    else if (panel.contains(link)) track('review_click');
  });
  const form = document.querySelector('#contactForm');
  form?.addEventListener('input', () => track('form_start'), {once:true});
  document.addEventListener('rk:contact-success', () => track('form_submit_success'));
  document.addEventListener('rk:estimate', () => track('calculator_completed'));
})();

