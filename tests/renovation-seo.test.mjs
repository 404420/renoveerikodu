import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { test } from 'node:test';
import { runInNewContext } from 'node:vm';

const read = (file) => readFileSync(new URL('../' + file, import.meta.url), 'utf8');
const host = 'https://www.renoveerikodu.ee';
const routes = {
  et: '/korteri-remont/',
  en: '/en/apartment-renovation/',
  ru: '/ru/remont-kvartir/'
};
const alternates = { ...routes, 'x-default': routes.et };
const tariffs = read('hinnakiri.html');
const labels = ['Pahteldus ja lihvimine', 'Värvimine, 2 kihti', 'Laminaatparketi paigaldus', 'Põrandaliistu paigaldus'];
const prices = labels.map((label) => Number(tariffs.match(new RegExp(
  '<tr><td>' + label + '</td><td>(?:m²|jm)</td><td>al (\\d+) €</td></tr>'
))?.[1]));

for (const [language, route] of Object.entries(routes)) {
  const page = read(route.slice(1) + 'index.html');
  test(language + ' landing page is static, reciprocal and indexable', () => {
    const canonical = host + route;
    assert.ok(page.includes('<html lang="' + language + '">'));
    assert.equal((page.match(/<h1\b/g) || []).length, 1);
    assert.ok(page.includes('<link rel="canonical" href="' + canonical + '">'));
    assert.ok(page.includes('<meta property="og:url" content="' + canonical + '">'));
    const sitemapEntry = read('sitemap.xml').split('<url>').find((entry) => entry.includes('<loc>' + canonical + '</loc>'));
    assert.ok(sitemapEntry);
    for (const [locale, target] of Object.entries(alternates)) {
      const alternate = 'rel="alternate" hreflang="' + locale + '" href="' + host + target + '"';
      assert.ok(page.includes('<link ' + alternate));
      assert.ok(sitemapEntry.includes('<xhtml:link ' + alternate));
    }
    const graph = JSON.parse(page.match(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/)[1])['@graph'];
    const webpage = graph.find((item) => item['@type'] === 'WebPage');
    const service = graph.find((item) => item['@type'] === 'Service');
    const provider = graph.find((item) => item['@id'] === service.provider['@id']);
    assert.equal(webpage.url, canonical);
    assert.equal(service.url, canonical);
    assert.equal(webpage.mainEntity['@id'], service['@id']);
    assert.equal(provider.legalName, 'RK Meistrid OÜ');
    assert.equal(provider.identifier, '16541086');
    assert.ok(graph.some((item) => item['@id'] === provider.brand['@id'] && item.name === 'Renoveeri Kodu'));
    const faq = graph.find((item) => item['@type'] === 'FAQPage');
    for (const question of faq.mainEntity) {
      assert.ok(page.includes('<summary>' + question.name + '</summary>'));
      assert.ok(page.includes('<p>' + question.acceptedAnswer.text + '</p>'));
    }
  });

  test(language + ' calculator, hero and inquiry satisfy their markup contracts', () => {
    const form = page.match(/<form id="renovation-calculator"[\s\S]*?<\/form>/)?.[0];
    assert.ok(form);
    assert.match(form, /<fieldset disabled>/);
    assert.match(form, /<output[^>]+aria-live="polite"/);
    assert.ok(prices.every(Number.isFinite));
    assert.deepEqual([...form.matchAll(/data-unit-price="(\d+)"/g)].map((match) => Number(match[1])), prices);
    for (const input of form.matchAll(/<input id="([^"]+)"[^>]+type="number"/g)) {
      assert.ok(form.includes('<label for="' + input[1] + '">'));
    }
    assert.match(page, /<form id="contactForm" method="POST" action="\/api\/contact\.php" enctype="multipart\/form-data"/);
    assert.match(page, /data-recaptcha-widget/);
    assert.match(page, /type="file"[^>]+multiple/);
    assert.match(page, /id="tallinna-linnaosad"/);
    const preload = page.match(/<link rel="preload" as="image"[^>]+>/)?.[0];
    const hero = page.match(/<img class="rk-cover"[^>]+>/)?.[0];
    assert.ok(preload && hero);
    const candidates = hero.match(/srcset="([^"]+)"/)[1];
    assert.ok(preload.includes('imagesrcset="' + candidates + '"'));
    assert.ok(preload.includes('href="' + hero.match(/src="([^"]+)"/)[1] + '"'));
    assert.ok(preload.includes('fetchpriority="high"') && hero.includes('fetchpriority="high"'));
    for (const candidate of candidates.split(',')) {
      const file = candidate.trim().split(/\s+/)[0];
      assert.ok(readFileSync(new URL('..' + file, import.meta.url)).length > 0);
    }
    for (const script of page.matchAll(/<script[^>]+src="\/assets\/js\/[^"]+"[^>]*>/g)) {
      assert.match(script[0], /\bdefer\b/);
    }
  });
}

test('robots publishes the canonical sitemap and landing aliases normalize before the host rule', () => {
  const robots = read('robots.txt');
  assert.match(robots, /^Sitemap: https:\/\/www\.renoveerikodu\.ee\/sitemap\.xml$/m);
  const disallowed = [...robots.matchAll(/^Disallow:\s*(\S+)/gm)].map((match) => match[1]);
  for (const route of Object.values(routes)) {
    assert.ok(disallowed.every((blocked) => !route.startsWith(blocked)));
  }
  const rewrite = read('.htaccess');
  const canonicalHostRule = rewrite.indexOf('RewriteRule ^ ' + host + '%{REQUEST_URI}');
  assert.ok(canonicalHostRule > 0);
  for (const route of Object.values(routes)) {
    const rule = 'RewriteRule ^' + route.slice(1, -1) + '(?:\\.html)?$ ' + host + route + ' [R=301,L,NE]';
    assert.ok(rewrite.indexOf(rule) >= 0 && rewrite.indexOf(rule) < canonicalHostRule);
  }
});

test('calculator totals decimal quantities, handles blank rows and clears stale results', () => {
  const events = {};
  const fields = prices.map((price) => ({ valueAsNumber: NaN, dataset: { unitPrice: String(price) } }));
  const fieldset = { disabled: true, querySelectorAll: () => fields };
  const completions = [];
  const form = { dispatchEvent: event => completions.push(event.type), querySelector: () => fieldset, addEventListener: (key, fn) => { events[key] = fn; } };
  const output = {
    textContent: '',
    getAttribute: (key) => ({ 'data-empty-en': 'Enter a quantity', 'data-prefix-en': 'Starting at' }[key])
  };
  const document = {
    documentElement: { lang: 'en' },
    getElementById: (id) => id === 'renovation-calculator' ? form : output
  };
  runInNewContext(read('assets/js/renovation-calculator.js'), { document, Event });
  assert.equal(fieldset.disabled, false);
  let prevented = false;
  const event = { preventDefault() { prevented = true; } };
  events.submit(event);
  assert.equal(prevented, true);
  assert.equal(output.textContent, 'Enter a quantity');
  fields[0].valueAsNumber = 2.25;
  fields[1].valueAsNumber = 10.1;
  fields[3].valueAsNumber = 1.01;
  events.submit(event);
  assert.equal(output.textContent, 'Starting at €106.10');
  assert.deepEqual(completions, ['rk:estimate']);
  events.input();
  assert.equal(output.textContent, '');
});
