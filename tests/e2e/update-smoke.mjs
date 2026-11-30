import assert from 'node:assert/strict';
import { createRequire } from 'node:module';
import path from 'node:path';

const { APPGPT_BROWSER_TOOLS, APPGPT_UPGRADE_URL, APPGPT_UPGRADE_PASSWORD, APPGPT_UPGRADE_FROM, APPGPT_UPGRADE_TO } = process.env;
assert(APPGPT_BROWSER_TOOLS && APPGPT_UPGRADE_URL && APPGPT_UPGRADE_PASSWORD && APPGPT_UPGRADE_FROM && APPGPT_UPGRADE_TO);
const { chromium } = createRequire(path.join(APPGPT_BROWSER_TOOLS, 'package.json'))('playwright');
const browser = await chromium.launch({ executablePath: process.env.APPGPT_CHROME || undefined });
try {
	const page = await browser.newPage();
	await page.goto(`${APPGPT_UPGRADE_URL}/wp-login.php`);
	await page.locator('#user_login').fill('appgpt_test');
	await page.locator('#user_pass').fill(APPGPT_UPGRADE_PASSWORD);
	await page.locator('#wp-submit').click();
	await page.goto(`${APPGPT_UPGRADE_URL}/wp-admin/plugins.php`);
	const plugin = page.locator('tr[data-plugin="appgpt-core/appgpt-core.php"]').first();
	assert.match(await plugin.innerText(), new RegExp(`Version ${APPGPT_UPGRADE_FROM.replaceAll('.', '\\.')}`));
	await plugin.getByRole('link', { name: 'Check for updates' }).click();
	const notice = page.locator('#appgpt-core-update');
	await notice.getByText(`View version ${APPGPT_UPGRADE_TO} details`).waitFor();
	await notice.locator('a.update-link').click();
	await page.getByText('Updated!', { exact: true }).first().waitFor({ timeout: 120_000 });
	await page.goto(`${APPGPT_UPGRADE_URL}/wp-admin/admin.php?page=appgpt-core`);
	await page.locator('#appgpt-core-version').getByText(`v${APPGPT_UPGRADE_TO}`, { exact: true }).waitFor();
} finally {
	await browser.close();
}
