import assert from 'node:assert/strict';
import { createHash, randomBytes } from 'node:crypto';
import { createRequire } from 'node:module';
import path from 'node:path';

const { APPGPT_BROWSER_TOOLS, APPGPT_TEST_URL, APPGPT_UI_PASSWORD } = process.env;
assert(APPGPT_BROWSER_TOOLS && APPGPT_TEST_URL && APPGPT_UI_PASSWORD);
const { chromium } = createRequire(path.join(APPGPT_BROWSER_TOOLS, 'package.json'))('playwright');

const redirect = 'https://claude.ai/api/mcp/auth_callback';
const scope = 'read content seo media offline_access files_read';
const base64url = (bytes) => bytes.toString('base64url');

const browser = await chromium.launch({ executablePath: process.env.APPGPT_CHROME || undefined });
const problems = [];
const responses = [];
let page;
try {
	page = await browser.newPage();

	// A real dynamic client registration, then an authorization request with PKCE S256.
	const registration = await page.request.post(`${APPGPT_TEST_URL}/wp-json/appgpt/v1/oauth/register`, {
		data: { client_name: 'Claude', redirect_uris: [redirect], token_endpoint_auth_method: 'none' },
	});
	assert.equal(registration.status(), 201);
	const { client_id: clientId } = await registration.json();
	const challenge = base64url(createHash('sha256').update(base64url(randomBytes(32))).digest());
	const authorize = new URL(`${APPGPT_TEST_URL}/wp-json/appgpt/v1/oauth/authorize`);
	authorize.search = new URLSearchParams({
		client_id: clientId,
		redirect_uri: redirect,
		response_type: 'code',
		code_challenge: challenge,
		code_challenge_method: 'S256',
		state: base64url(randomBytes(16)),
		scope,
	}).toString();

	await page.goto(`${APPGPT_TEST_URL}/wp-login.php`);
	await page.locator('#user_login').fill('appgpt_test');
	await page.locator('#user_pass').fill(APPGPT_UI_PASSWORD);
	await page.locator('#wp-submit').click();
	await page.waitForURL(/wp-admin/);

	await page.goto(authorize.toString());
	const approved = (name) => page.locator(`input[name="approved[]"][value="${name}"]`);
	for (const granted of ['read', 'content', 'seo', 'media', 'offline_access']) {
		assert.equal(await approved(granted).isChecked(), true, `${granted} should be ticked`);
	}
	assert.equal(await approved('files_read').isChecked(), false, 'files_read must start unticked');
	const warning = page.locator('label', { has: approved('files_read') }).locator('strong');
	assert.equal(await warning.count(), 1);
	assert.equal(await warning.evaluate((element) => getComputedStyle(element).color), 'rgb(170, 0, 0)');
	assert.equal((await page.locator('main strong bdi').innerText()).trim(), 'claude.ai');
	assert.equal(await page.locator('input[name="approved[]"]').count(), 6);

	// Every tab of the admin screen loads without console errors.
	page.on('response', (response) => response.url().includes('/wp-json/') && responses.push(`${response.status()} ${response.url()}`));
	page.on('console', (message) => message.type() === 'error' && problems.push(message.text()));
	page.on('pageerror', (error) => problems.push(String(error)));
	for (const [tab, title, content] of [
		['pages', 'برگه‌ها', '.appgpt-pages'],
		['brand', 'برند و تماس', '.appgpt-savebar'],
		['policy', 'ضمانت بازگشت وجه', '.appgpt-policy'],
		['trend', 'باکس ترند', '.appgpt-trend-preview'],
		['announce', 'اعلان', '.appgpt-site'],
		['wheel', 'گردونه شانس', '.appgpt-prizes'],
		['mcp', 'اتصال Claude (MCP)', '#appgpt-mcp-url'],
	]) {
		await page.goto(`${APPGPT_TEST_URL}/wp-admin/admin.php?page=appgpt-core&appgpt_tab=${tab}`);
		await page.getByRole('heading', { level: 1, name: title }).waitFor();
		await page.locator(content).first().waitFor();
		assert.equal(await page.locator('.appgpt-nav [aria-current="page"]').count(), 1);
		await page.waitForLoadState('networkidle');
	}
	assert.deepEqual(problems, []);
} catch (error) {
	console.log(`::error title=MCP UI test::${String(error.message ?? error).replace(/\s+/g, ' ').slice(0, 900)}`);
	// A timeout alone does not say why a tab stayed empty: show what the browser saw.
	const screen = page ? await page.locator('.appgpt-admin').innerText({ timeout: 1000 }).catch(() => '') : '';
	const seen = JSON.stringify({ url: page?.url(), problems, responses, screen: screen.slice(0, 600) });
	console.log(`::error title=MCP UI page state::${seen}`);
	throw error;
} finally {
	await browser.close();
}
