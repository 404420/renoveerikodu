import {test} from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
const read=f=>readFileSync(new URL('../'+f,import.meta.url),'utf8');
const site='https://www.renoveerikodu.ee';
const urls=new Set([...read('sitemap.xml').matchAll(/<loc>(.*?)<\/loc>/g)].map(m=>m[1]));
test('AI guides only reference public pages, using the published prices',()=>{
  const full=read('llms-full.txt');
  for(const guide of [full,read('llms.txt')]){
    for(const [,link] of guide.matchAll(/\]\(([^)]+)\)/g))assert.ok(urls.has(link)||link===site+'/llms-full.txt',link);
    for(const fact of ['16541086','3-aastane garantii','info@renoveerikodu.ee','Tallinnas ja Harjumaal'])assert.ok(guide.includes(fact));
  }
  const lines=[...read('hinnakiri.html').matchAll(/<tr><td>([^<]+)<\/td><td>([^<]+)<\/td><td>al ([0-9 ]+) €<\/td>(?:<td>([^<]+)<\/td>)?<\/tr>/gu)];
  assert.ok(lines.length>=25);
  for(const [,title,unit,price,materials] of lines){
    const row=title+' ('+unit+') — alates '+price+' €'+(materials?', koos materjaliga '+materials.replace(/^al /,'alates '):'');
    assert.ok(full.includes(row),row);
  }
});
test('Visible FAQs and price rows have matching JSON-LD across languages',()=>{
  for(const url of urls){
    const rel=url.slice(site.length+1),html=read(rel+(url.endsWith('/')?'index.html':'.html'));
    const nodes=[...html.matchAll(/<script type="application\/ld\+json">([\s\S]*?)<\/script>/g)].flatMap(m=>JSON.parse(m[1])['@graph']);
    const find=type=>nodes.find(n=>n['@type']===type);
    assert.ok(find('BreadcrumbList'),url);
    assert.equal(find('FAQPage')?.mainEntity.length??0,(html.match(/<summary\b/g)||[]).length,url);
    const catalog=find('OfferCatalog');
    if(catalog){
      const prices=[...html.matchAll(/<tr><td>[^<]+<\/td><td>[^<]+<\/td><td>[^<]*?(\d+) €<\/td>/gu)].map(m=>Number(m[1]));
      assert.deepEqual(catalog.itemListElement.map(o=>o.priceSpecification.minPrice),prices);
    }
  }
});
