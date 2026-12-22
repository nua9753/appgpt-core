import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import path from 'node:path';
import {createRequire} from 'node:module';

const tools=process.env.APPGPT_BROWSER_TOOLS;
assert(tools,'Set APPGPT_BROWSER_TOOLS to the tooling directory with jsdom installed.');
const {JSDOM}=createRequire(path.join(tools,'package.json'))('jsdom');

const base=process.env.APPGPT_TEST_URL;
assert(base,'Set APPGPT_TEST_URL to a configured instance containing all managed pages.');
const registry=JSON.parse(await fs.readFile('src/Pages/registry.json','utf8'));
if (process.env.APPGPT_PAGE_SPEC) {
	const spec = await fs.readFile(process.env.APPGPT_PAGE_SPEC, 'utf8');
	for (const page of Object.values(registry)) {
		const section = spec.split(/^## [\u06f0-\u06f9]+\. /m).slice(1).find((text) => text.split('\n')[0].includes('`' + page.path + '`'));
		assert(section, page.path);
		for (const [label, field] of [['H1','heading'],['Title','title'],['Meta','description']]) {
			const line = section.split('\n').find((row) => row.startsWith('- ' + label + ': '));
			assert.equal(line?.split('`')[1], page[field], page.path + ' ' + label);
		}
	}
}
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
	const themes=[...document.body.classList].filter(name=>name.startsWith('appgpt-theme-'));
	assert.deepEqual(themes,spec.theme?['appgpt-theme-'+spec.theme]:[],spec.path+' theme class');
	for (const theme of new Set(Object.values(registry).map(page=>page.theme).filter(Boolean))) {
		assert.equal(Boolean(document.querySelector('link[href*="assets/css/'+theme+'.css"]')),spec.theme===theme,spec.path+' theme stylesheet');
	}
	assert.equal(document.title,spec.title,spec.path);
	assert.equal(document.querySelector('meta[name=description]')?.content,spec.description,spec.path);
	assert.deepEqual([...document.querySelectorAll('h1')].map(node=>node.textContent),[spec.heading],spec.path);
	assert.equal(document.querySelector('meta[property="og:title"]')?.content,spec.title,spec.path);
	assert.equal(document.querySelector('meta[property="og:description"]')?.content,spec.description,spec.path);
	const robots=document.querySelector('meta[name="robots"]')?.content.split(',').map(s=>s.trim())||[];
	const policy = spec.robots || ['index', 'follow'];
	assert.deepEqual(robots.filter((value) => /^(no)?(?:index|follow)$/.test(value)).sort(), policy.toSorted(), spec.path + ' robots');
	const canonical = [...document.querySelectorAll('link[rel="canonical"]')].map((node) => node.href);
	if (!policy.includes('noindex')) assert.deepEqual(canonical, [spec.canonical || response.url], spec.path + ' canonical');
	const markup=['.ag-sitehead','.ag-sitefoot'].map(selector=>document.querySelector(selector)?.outerHTML);
	assert(markup.every(Boolean),spec.path);
	if (!snippets.has('layout')) snippets.set('layout',markup);
	assert.deepEqual(markup,snippets.get('layout'),spec.path);
	const schema=[...document.querySelectorAll('script[type="application/ld+json"]')];
	assert.equal(schema.length,1,spec.path);
	const graph=JSON.parse(schema[0].textContent)['@graph'];
	if (process.env.APPGPT_SEO_PROVIDER === 'yoast') {
		assert(schema[0].classList.contains('yoast-schema-graph'), spec.path);
		if (key !== 'home' && key !== 'new-home') {
			const visible = document.querySelector('.ag-crumb');
			const crumbs = graph.find(node => node['@type'] === 'BreadcrumbList');
			assert(visible && crumbs, spec.path + ' breadcrumbs');
			const links = [...visible.querySelectorAll('a')].map(node => [node.href, node.textContent.trim()]);
			assert.deepEqual(links, crumbs.itemListElement.filter(item => item.item).map(item => [item.item, item.name]), spec.path);
			assert.equal(visible.querySelector('.breadcrumb_last')?.textContent.trim(), crumbs.itemListElement.at(-1).name, spec.path);
		}
	}
	const types=graph.flatMap(node=>[node['@type']].flat());
	const required={
		pricing:['AggregateOffer','FAQPage'],privacy:['WebPage'], 'money-back':['WebPage','FAQPage'],
		about:['AboutPage','Organization','FAQPage'], terms:['WebPage'], contact:['ContactPage','Organization','FAQPage'],
		tools:['CollectionPage','ItemList','FAQPage'],models:['CollectionPage','ItemList','FAQPage'],
		download:['MobileApplication','FAQPage'],'ai-image':['WebPage','WebApplication','FAQPage'],'ai-music':['WebPage','WebApplication','FAQPage'],'birthday-song':['WebPage','WebApplication','FAQPage'],yalda:['WebPage','WebApplication','FAQPage'],'ai-logo':['WebPage','WebApplication','FAQPage'],'ai-video':['WebPage','WebApplication','FAQPage'],'ai-animation':['WebPage','WebApplication','FAQPage'],'animate-photo':['WebPage','WebApplication','FAQPage'],'photo-enhancer':['WebPage','WebApplication','FAQPage'],'photo-to-anime':['WebPage','WebApplication','FAQPage'],'iranian-ai':['WebPage','FAQPage'],
		blog:['Blog','ItemList'],news:['CollectionPage','ItemList'],home:['WebApplication','Organization','WebSite','FAQPage'],'new-home':['WebPage'],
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
}
const prices=[...htmlByKey.pricing.querySelectorAll('.ag-price-amount strong')].map(node=>Number(node.textContent.replaceAll('٬','').replace(/[۰-۹]/g,(digit)=>String('۰۱۲۳۴۵۶۷۸۹'.indexOf(digit))))*10);
const graph=JSON.parse(htmlByKey.pricing.querySelector('script[type="application/ld+json"]').textContent)['@graph'];
assert.deepEqual(graph.find(node=>node['@type']==='AggregateOffer').offers.map(node=>Number(node.price)),prices);
console.log('Verified '+Object.keys(registry).length+' rendered pages, shared header/footer, approved metadata, URL resolution and cross-page price consistency.');
