import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {createRequire} from 'node:module';

const tools=process.env.APPGPT_BROWSER_TOOLS;
assert(tools,'Set APPGPT_BROWSER_TOOLS to the tooling directory with jsdom installed.');
const {JSDOM}=createRequire(path.join(tools,'package.json'))('jsdom');

const base=process.env.APPGPT_TEST_URL;
assert(base,'Set APPGPT_TEST_URL to a configured instance containing all 13 managed pages.');
const registry=JSON.parse(await fs.readFile('src/Pages/registry.json','utf8'));
const routes=new Set(Object.values(registry).map(({path})=>path.replace(/\/$/,'')||'/'));
const titleStarts=new Set();
const keywords=new Set();
const snippets=new Map();
const otherLinks=new Set();
const htmlByKey={};
for (const [key,spec] of Object.entries(registry)) {
	const first=spec.title.split(/ \| | - /)[0];
	assert(!titleStarts.has(first),'Duplicate title part '+first);
	titleStarts.add(first);
	for (const keyword of spec.keywords) {
		assert(!keywords.has(keyword),'Duplicate focus keyword '+keyword);
		keywords.add(keyword);
	}
	const url=new URL(spec.path,base);
	const response=await fetch(url);
	assert(response.ok,spec.path);
	const document=new JSDOM(await response.text(),{url:url.href}).window.document;
	htmlByKey[key]=document;
	assert.equal(document.title,spec.title,spec.path);
	assert.equal(document.querySelector('meta[name=description]')?.content,spec.description,spec.path);
	assert.deepEqual([...document.querySelectorAll('h1')].map(node=>node.textContent),[spec.heading],spec.path);
	assert.equal(document.querySelector('meta[property="og:title"]')?.content,spec.title,spec.path);
	assert.equal(document.querySelector('meta[property="og:description"]')?.content,spec.description,spec.path);
	const robots=document.querySelector('meta[name="robots"]')?.content.split(',').map(s=>s.trim())||[];
	assert(robots.includes('index')&&!robots.includes('noindex'),spec.path);
	const markup=['.ag-sitehead','.ag-sitefoot'].map(selector=>document.querySelector(selector)?.outerHTML);
	assert(markup.every(Boolean),spec.path);
	if (!snippets.has('layout')) snippets.set('layout',markup);
	assert.deepEqual(markup,snippets.get('layout'),spec.path);
	const schema=[...document.querySelectorAll('script[type="application/ld+json"]')];
	assert.equal(schema.length,1,spec.path);
	const graph=JSON.parse(schema[0].textContent)['@graph'];
	const types=graph.flatMap(node=>[node['@type']].flat());
	const required={
		pricing:['AggregateOffer','FAQPage'],privacy:['WebPage'], 'money-back':['WebPage','FAQPage'],
		about:['AboutPage','Organization'], terms:['WebPage'], contact:['ContactPage','Organization','FAQPage'],
		tools:['CollectionPage','ItemList','FAQPage'],models:['CollectionPage','ItemList','FAQPage'],
		download:['MobileApplication','FAQPage'],'iranian-ai':['WebPage','FAQPage'],
		blog:['Blog','ItemList'],news:['CollectionPage','ItemList'],home:['WebApplication','Organization','WebSite','FAQPage'],
	};
	for(const type of required[key]) assert(types.includes(type),spec.path+' missing '+type);
	for(const node of document.querySelectorAll('main a[href], header a[href], footer a[href]')) {
		const href=node.getAttribute('href');
		if (href.startsWith('#')) {
			assert(document.getElementById(decodeURIComponent(href.slice(1))),spec.path+' missing '+href);
			continue;
		}
		const target=new URL(href,url);
		const clean=target.pathname.replace(/\/$/,'')||'/';
		if (target.origin!==url.origin||routes.has(clean)||/^\/chat(?:\/|$)/.test(clean)) continue;
		otherLinks.add(target.href);
	}
}
for (const href of otherLinks) {
	const response=await fetch(href);
	assert(response.ok,'Published article or tool URL does not resolve '+href);
}
const calculator=htmlByKey.pricing.querySelector('.ag-calc');
assert(calculator,'Pricing calculator is missing');
const pricePairs=[...calculator.querySelectorAll('[data-ag-price]')].map(el=>[el.name,Number(el.getAttribute('data-ag-price'))]);
const format=new Intl.NumberFormat('fa-IR');
for (const [,value] of pricePairs) {
	const formatted=format.format(value);
	assert(calculator.textContent.includes(formatted),formatted);
	assert(htmlByKey.home.querySelector('main').textContent.includes(formatted+' تومان'),formatted);
}
const prices=[...htmlByKey.pricing.querySelectorAll('.ag-price-amount strong')].map(node=>Number(node.textContent.replaceAll('٬','').replace(/[۰-۹]/g,(digit)=>String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))))*10);
const graph=JSON.parse(htmlByKey.pricing.querySelector('script[type="application/ld+json"]').textContent)['@graph'];
assert.deepEqual(graph.find(node=>node['@type']==='AggregateOffer').offers.map(node=>Number(node.price)),prices);
console.log('Verified 13 rendered pages, shared header/footer, approved metadata, URL resolution and cross-page price consistency.');
