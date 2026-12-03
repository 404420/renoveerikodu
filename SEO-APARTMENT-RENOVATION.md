# Apartment renovation landing page audit

Reviewed on 3 December 2026. Primary URL is `https://www.renoveerikodu.ee/korteri-remont/` and primary query is **korteri remont Tallinnas**. The English and Russian URLs are service equivalents with their own canonical URLs.

## Benchmarks

| Page | Observed | Application |
| --- | --- | --- |
| [RemondiAbi24](https://remondiabi24.ee/kodu-remont/) | Compares refresh and full renovation, explains price drivers and links to completed work. | Keep the scope comparison, add sourced starting prices and link to documented projects. |
| [Remont Ja Viimistlus](https://remontjaviimistlus.ee/teenused/korteri-remont) | Explains how a photo-based enquiry progresses through inspection, revised scope and scheduling. | Ask for useful photos, quantities and known conditions at enquiry time. Explain which checks should happen before demolition and before work is covered. |
| [Easy Service](https://easyservice.ee/korteri-remont) | Offers a direct enquiry form with optional photos and itemized starting prices. | Retain the existing inquiry pattern and provide a calculator for separately measured items. |

## Content and conversion

- Updated page title, description, social metadata and lead copy across all three language versions. The landing page identifies RK Meistrid OÜ as the company behind the Renoveeri Kodu brand.
- Added three published sample packages and four published unit rates, using the [company price list](https://www.renoveerikodu.ee/hinnakiri). The source does not specify VAT treatment for these lines. The text directs readers to the quote for scope, inclusions and VAT. Edit the source price list and calculator markup together when pricing changes. Regression tests compare the calculator rates against the source rows.
- The standalone calculator sums selected quantities at their starting unit prices. It has native input validation, keyboard submission, a polite result announcement, and static rates with manual calculation instructions when JavaScript is unavailable. It sends no requests and is independent of the inquiry form.
- Added a localized inline enquiry experience to English and Russian from the existing Estonian form. All three send multipart POSTs to the existing endpoint and use the same upload, honeypot, reCAPTCHA and status hooks. Existing analytics configuration and shared navigation are retained.
- Added links to two published projects for renovation stages: [bathroom tiling](https://www.renoveerikodu.ee/vannitoa-plaatimine-tallinn) and [LED lighting installation](https://www.renoveerikodu.ee/led-valgustuse-paigaldus-tallinn). These are examples of individual work packages. The retired parquet case-study URL remains a redirect to the parquet service. No independently verified full-apartment case study was available in the reviewed sources.
- Added practical planning guidance for Mustamäe, Lasnamäe, Põhja-Tallinn, Kesklinn and Haabersti within the service page. The examples concern the property's construction, access and scope. No district landing pages or project-location claims were added.
- Added FAQ answers on coordinating demolition and documenting concealed work. Visible FAQs and structured data are kept in sync. The FAQ markup documents page content and does not imply eligibility for a Google FAQ rich result.

## Technical SEO audit

- Verified the repository's robots file advertises the HTTPS WWW sitemap and allows the three service paths and their assets. `robots.txt` needed no change. Public sitemap entries were already reciprocal and use Estonian for `x-default`. Only the three landing page dates changed.
- Added GET/HEAD redirects for slashless and legacy `.html` variants of each service directory to the corresponding HTTPS WWW canonical URL. The existing generic folder-index rule handles direct `index.html` requests. The production server loads `.htaccess` on Apache. The root file named `htaccess` is separate and is not the active Apache configuration under the documented setup.
- Reused the site's existing WebSite and service provider identifiers. The WebPage points to the Service as its main entity and the Service points to RK Meistrid OÜ. The provider has the company's registry identifier and references a shared Renoveeri Kodu Brand node. English and Russian counterparts are generated from the master page and translation catalog.

## Mobile performance and verification

- Preloaded the existing WebP hero at high priority to start discovery ahead of CSS. A solid hero background preserves legibility while the image loads. Deferred the landing scripts in their existing dependency order to reduce parser blocking. The existing form reserves space for reCAPTCHA, the calculator reserves space for results, and project images retain dimensions and lazy loading.
- Run `npm test` and `npm run check:seo` from the repository root. The renovation tests cover reciprocal language targets, sitemap, robots, redirect ordering, structured data, hero and scripts, form compatibility, calculator accessibility markup and arithmetic. Use `npm run build:languages` when editing the translation source. The build regenerates all languages and the sitemap.
- Repeat mobile Lighthouse runs against an Apache staging deployment before and after the change. Compare median LCP and CLS, record interaction traces for the menu, calculator and form, then evaluate production INP with field data when available. Check canonical and alias URLs with GET and HEAD and exercise a valid inquiry with an attachment and reCAPTCHA against a staging mailbox. This change has no production Web Vitals measurement or live inquiry submission.

## Search intent review for “korteri remont Tallinn”, 3 December 2026

The web search sample included service pages, classifieds and directories. Direct Google Estonia SERP access was unavailable. Positions, search volume, map-pack visibility and AI Overview citations were not measured. The GEO observations below assess how easily a reader or answer engine could extract a supported answer from the visible content.

| Service provider | Observed SEO strength | GEO inference |
| --- | --- | --- |
| [Abimeister](https://abimeister.ee/teenused/korteri-remont/tallinn) | Local service H1, local conditions, scope and FAQ headings | A reader can identify the service area and extract an answer to a specific question. |
| [Easy Service](https://easyservice.ee/korteri-remont) | Price tables, inclusion details, district coverage and enquiry CTA | Pairing rates with units and inclusions reduces ambiguity in quoted answers. |
| [TANTAL](https://tantal.ee/et/) | Separate service types and linked Tallinn projects with location and scope | Identifiable project records support claims about completed work. |
| [Tunnitasu](https://www.tunnitasu.ee/teenused/korteri-remont/) | Explains how labour and materials relate to the cost per square metre | The explanation gives context to estimates and helps distinguish renovation scopes. |

The hero now introduces cosmetic and capital renovation under the provider's own name and links directly to prices, the itemized calculator and Tallinn work examples. The price section uses a descriptive local heading and three semantic term/value pairs sourced from the company's existing price list. The visual comparison stacks at mobile widths. All three languages retain their existing canonical URLs. Performance and organic or AI search uplift require post-deployment measurement.
