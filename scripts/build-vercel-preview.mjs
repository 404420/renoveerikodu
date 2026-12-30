import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

// Vercel serves only this static artifact. PHP remains on the Apache host.
const output = '_site';
fs.mkdirSync(output, { recursive: true });
const roots = fs.readdirSync('.', { withFileTypes: true })
  .filter(entry => entry.isFile() && /\.(?:html|png|ico|webmanifest)$/.test(entry.name))
  .map(entry => entry.name);
for (const name of [...roots, 'robots.txt', 'sitemap.xml', 'assets', 'images', 'korteri-remont', 'en', 'ru']) {
  fs.cpSync(name, path.join(output, name), {
    recursive: true,
    filter: file => fs.statSync(file).isDirectory() || /\.(?:html|css|js|png|jpe?g|webp|svg|ico|webmanifest|xml|txt|woff2?|ttf|eot)$/i.test(file)
  });
}
const notices = {
  et: 'Eelvaates on päringu saatmine välja lülitatud.',
  en: 'Sending enquiries is disabled in this preview.',
  ru: 'Отправка заявок отключена в режиме предпросмотра.'
};
for (const relative of fs.readdirSync(output, { recursive: true }).filter(name => name.endsWith('.html'))) {
  const file = path.join(output, relative);
  const html = fs.readFileSync(file, 'utf8');
  const language = html.match(/<html[^>]+lang="(\w+)"/i)?.[1] || 'et';
  const preview = html.replace(/(<form\b[^>]*\bid="contactForm"[^>]*>)([\s\S]*?)(<\/form>)/gi,
    (_, opening, fields, closing) => opening + '<p role="note">' + notices[language] +
      '</p><fieldset disabled>' + fields.replaceAll('data-recaptcha-widget', 'data-preview-widget') + '</fieldset>' + closing);
  if (preview !== html) fs.writeFileSync(file, preview);
}
for (const script of ['prepare-pages-preview', 'check-pages-preview']) {
  execFileSync(process.execPath, ['scripts/' + script + '.mjs', output, '/'], { stdio: 'inherit' });
}
