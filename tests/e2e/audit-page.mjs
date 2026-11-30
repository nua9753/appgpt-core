import assert from 'node:assert/strict';
import fs from 'node:fs/promises';
import http from 'node:http';
import path from 'node:path';
import { createRequire } from 'node:module';
import { pathToFileURL } from 'node:url';

const key = process.argv[2];
const root = process.cwd();
const tools = process.env.APPGPT_BROWSER_TOOLS;
const chromePath = process.env.APPGPT_CHROME;
const base = process.env.APPGPT_TEST_URL;
if (!key || !tools || !chromePath || !base) throw new Error('Set APPGPT_BROWSER_TOOLS, APPGPT_CHROME, APPGPT_TEST_URL and pass a page key.');
const requireTool = createRequire(path.join(tools, 'package.json'));
const { chromium } = requireTool('playwright');
const { default: lighthouse } = await import(pathToFileURL(requireTool.resolve('lighthouse')));
const { launch } = await import(pathToFileURL(requireTool.resolve('chrome-launcher')));
const registry = JSON.parse(await fs.readFile('src/Pages/registry.json','utf8'));
const definition = registry[key];
assert(definition, key);
const liveUrl = new URL(definition.path, base).href;
const response = await fetch(liveUrl);
assert(response.ok, String(response.status));
const snapshot = await response.text();
const saved = new Map();
saved.set(definition.path,{ body: Buffer.from(snapshot), mime: 'text/html; charset=utf-8' });
const server = http.createServer(async (req,res)=>{
	try {
		const url = new URL(req.url,base);
		const cacheKey = url.pathname;
		let resource = saved.get(cacheKey);
		if (!resource) {
			// The HTML is frozen. Assets are cached in memory after their first request.
			const remote = await fetch(new URL(req.url,base));
			resource = { body: Buffer.from(await remote.arrayBuffer()), mime: remote.headers.get('content-type'), status: remote.status };
			saved.set(cacheKey,resource);
		}
		res.writeHead(resource.status || 200, {'Content-Type':resource.mime || 'application/octet-stream'});
		const origin = 'http://127.0.0.1:'+server.address().port;
		res.end(cacheKey === definition.path ? resource.body.toString().replaceAll(base,origin) : resource.body);
	} catch { res.writeHead(404).end(); }
});
await new Promise((resolve)=>server.listen(0,'127.0.0.1',resolve));
const metricUrl = 'http://127.0.0.1:'+server.address().port+definition.path;
const directory = path.join('reports','screenshots');
await fs.mkdir(directory,{recursive:true});
try {
	let browserLcp = '';
	const browser = await chromium.launch({executablePath:chromePath,headless:true});
	try {
		for (const width of [1440,390,360]) {
			const page = await browser.newPage({viewport:{width,height:950},javaScriptEnabled:width!==360,reducedMotion:'reduce'});
			if (width===390) await page.addInitScript(() => {
				new PerformanceObserver((list)=>{
					const el=list.getEntries().at(-1)?.element;
					if (el) window.appgptLcp = el.tagName.toLowerCase()+(el.classList.length ? '.'+Array.from(el.classList).join('.') : '');
				}).observe({type:'largest-contentful-paint',buffered:true});
			});
			await page.goto(metricUrl,{waitUntil:'networkidle',timeout:90000});
			assert.equal(await page.title(),definition.title);
			assert.equal(await page.locator('meta[name=description]').getAttribute('content'),definition.description);
			assert.deepEqual(await page.locator('h1').allTextContents(),[definition.heading]);
			const headings=await page.locator('main :is(h1,h2,h3,h4,h5,h6)').evaluateAll((items)=>items.map((item)=>Number(item.tagName.substring(1))));
			headings.forEach((level,index)=>assert(index===0 ? level===1 : level<=headings[index-1]+1, JSON.stringify(headings)));
			assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth),width);
			assert.equal(await page.locator('header.ag-sitehead').count(),1);
			assert.equal(await page.locator('footer.ag-sitefoot').count(),1);
			const graph = await page.locator('script[type="application/ld+json"]').allTextContents();
			assert.equal(graph.length,1);
			assert(Array.isArray(JSON.parse(graph[0])['@graph']));
			if (width===390) {
				browserLcp = await page.evaluate(()=>window.appgptLcp || '');
				await page.addScriptTag({path:path.join(root,'node_modules','axe-core','axe.min.js')});
				const problems=await page.evaluate(async()=> (await window.axe.run()).violations.filter((item)=>['serious','critical'].includes(item.impact)).map(({id,nodes})=>({id,html:nodes.map(n=>n.html)})));
				assert.deepEqual(problems,[]);
			}
			if (width!==360) await page.screenshot({path:path.join(directory,key+'-'+width+'.png'),fullPage:true,animations:'disabled'});
			await page.close();
		}
	} finally { await browser.close(); }
	const chrome = await launch({chromePath,chromeFlags:['--headless','--disable-gpu','--no-sandbox']});
	try {
		const { lhr } = await lighthouse(metricUrl,{port:chrome.port,logLevel:'error',onlyCategories:['performance','accessibility','seo']});
		const a=lhr.audits;
		const result={performance:Math.round(lhr.categories.performance.score*100),accessibility:Math.round(lhr.categories.accessibility.score*100),seo:Math.round(lhr.categories.seo.score*100),lcp:a['largest-contentful-paint'].numericValue,cls:a['cumulative-layout-shift'].numericValue,tbt:a['total-blocking-time'].numericValue,lcpElement:a['largest-contentful-paint-element']?.details?.items?.[0]?.items?.[0]?.node?.snippet || a['lcp-discovery-insight']?.details?.items?.find(i=>i.type==='node')?.snippet || browserLcp};
		await fs.mkdir('build/audit',{recursive:true});
		await fs.writeFile('build/audit/'+key+'.json',JSON.stringify(result,null,2)+'\n');
		console.log(JSON.stringify(result));
	} finally { await chrome.kill(); }
} finally { server.close(); }
