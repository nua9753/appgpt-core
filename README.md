# appgpt-core
WordPress plugin that builds and manages the 13 main pages of appgpt.chat (SEO via Yoast SEO).

## Development

The WordPress plugin header is `Requires at least: 6.7`. Use PHP 8.1 or later and the current Yoast SEO Free release on a WordPress version it supports (WordPress 7.0 for Yoast 28.9). Run `composer install` and `npm ci`, then `composer lint`, `composer analyse`, `composer test`, `npm run lint:js`, `npm run lint:css`, and `npm run build`.

Activating AppGPT Core adds its administration screen. In «اپ جی‌پی‌تی › برگه‌ها», use a page's «فعال‌سازی» button when its template is ready. New pages start as drafts. For existing pages, confirm adoption after reviewing the page named in the prompt. The plugin saves a WordPress revision before replacing its content and preserves its URL and publication status.

The «اپ جی‌پی‌تی» block category contains the server-rendered blocks. Use the block sidebar to edit fields and repeated rows. The AppGPT page template provides the header and footer parts for managed pages.

## SEO and routing

- New installations require Yoast SEO, including the free edition. AppGPT Core prefers Yoast when both SEO plugins are active. Existing installations can use Rank Math as a fallback while Yoast is absent.
- In Yoast SEO, enable breadcrumbs. Set the light Brand logo to a Media Library image, then use the SEO identity action in AppGPT Core → Brand to copy the organization and site identity into Yoast's Site representation settings. Yoast generates the metadata, sitemap, breadcrumbs and single schema graph.
- Change a published blog post's slug in the WordPress editor. WordPress saves its previous slug and issues the 301. Configure the `www` to bare-domain 301 at the server or reverse proxy and preserve the path and query string.

## اتصال Claude به وردپرس

پیش از به‌روزرسانی، از پایگاه داده و فایل‌ها نسخهٔ پشتیبان تهیه کنید. در پیشخوان، به «اپ جی‌پی‌تی ← اتصال Claude (MCP)» بروید، ماژول را فعال کنید و آزمون سلامت را اجرا کنید. اگر از اتصال‌های قدیمی MCP استفاده کرده‌اید، رمزهای برنامهٔ مرتبط را در پروفایل وردپرس باطل کنید.

در **Claude** به Settings → Connectors → Add custom connector بروید و نشانی اتصال نمایش‌داده‌شده در پیشخوان را وارد کنید. سپس در صفحهٔ رضایت وردپرس فقط مجوزهای لازم را انتخاب کنید. از `read` شروع کنید و بسته به کار `content`، `seo` یا `media` را اضافه کنید. از یک اتصال جداگانه با عمر کوتاه برای `publish` استفاده کنید.

برای **Claude Code**، نشانی نمونه را با نشانی پیشخوان جایگزین کنید.

```bash
claude mcp add --transport http appgpt-wp https://example.com/wp-json/appgpt/v1/mcp
```

برای **Codex**، کلید را یک‌بار از پیشخوان دریافت کنید و به‌صورت متغیر محیطی `APPGPT_MCP_KEY` در دسترس Codex قرار دهید.

```toml
[mcp_servers.appgpt-wp]
url = "https://example.com/wp-json/appgpt/v1/mcp"
bearer_token_env_var = "APPGPT_MCP_KEY"
```

اگر آزمون سلامت به مسیرهای well-known دسترسی ندارد، تنظیم پیوندهای یکتای وردپرس را بررسی کنید. اگر Apache هدر Authorization را به PHP نمی‌رساند، می‌توانید قطعهٔ نمایش‌داده‌شده در پیشخوان را به تنظیم سرور اضافه کنید. برای فایروال یا محدودیت جغرافیایی، بازهٔ روز Anthropic را در [راهنمای احراز هویت اتصال‌دهنده‌ها](https://claude.com/docs/connectors/building/authentication) بررسی و فقط مسیرهای اتصال و OAuth را برای همان بازه در دسترس قرار دهید.

برای قطع سریع، اتصال‌ها را باطل کنید. `APPGPT_MCP_DISABLED` در `wp-config.php` ماژول را خاموش می‌کند. گزارش‌ها در پیشخوان قابل بررسی و دریافت هستند. نسخه‌های پشتیبان فایل که جداگانه تهیه می‌کنید، هنگام حذف افزونه در محل ذخیرهٔ خود باقی می‌مانند.

ویرایش فایل به‌صورت پیش‌فرض خاموش است. برای استفاده، در تب MCP آن را فعال کنید و مجوز `code_admin` را فقط به اتصال جداگانه بدهید. ویرایش PHP به PHP CLI و lint موفق نیاز دارد. قبل از تغییر، افزونه یک نسخهٔ رمزنگاری‌شده در `wp-content/uploads/appgpt-mcp-backups/` می‌سازد و پس از تغییر سلامت سایت را می‌سنجد. در صورت شکست، نسخهٔ قبلی بازمی‌گردد. فایل‌های پشتیبان هنگام حذف افزونه در محل ذخیرهٔ خود باقی می‌مانند.

نسخه‌های پشتیبان فایل با نمک `AUTH` وردپرس رمزنگاری می‌شوند؛ اگر نمک‌ها در `wp-config.php` عوض شوند، نسخه‌های قبلی دیگر خوانا نیستند و بازگردانی با `file_rollback` ممکن نیست. بررسی سلامت پس از هر ویرایش به درخواست loopback از سرور به نشانی صفحهٔ اصلی خودش نیاز دارد؛ اگر این درخواست کار نکند، هر ویرایش برگردانده می‌شود (تب MCP در «تست سلامت» وضعیت Loopback را نشان می‌دهد). اگر `DISALLOW_FILE_EDIT` یا `DISALLOW_FILE_MODS` فعال باشد، `file_write` خطای `file_edit_disabled` می‌دهد.

متن فایل‌های قالب و افزونه هنگام خواندن فقط در موارد قطعی ماسک می‌شود: مقدار `define` با نام‌هایی مانند KEY، SECRET، TOKEN، PASSWORD و SALT، رشته‌های ۱۶ نویسه‌ای یا بلندتر که به چنین نام‌هایی نسبت داده شده‌اند، بلوک کلید خصوصی و قالب‌های شناخته‌شدهٔ توکن. `file_read` فیلدهای `redacted` و `redacted_lines` را برمی‌گرداند. جایگزینی کامل فایلی که ماسک می‌شود رد می‌شود و باید از `old_string`/`new_string` استفاده کرد. `file_write` فقط فایل موجود را ویرایش می‌کند، مگر برای `wp-content/mu-plugins/appgpt-*.php` و فایل تازه با پسوند مجاز داخل قالب `appgpt-mag`؛ اگر چنین فایل تازه‌ای پس از ساخت ناسالم باشد، به پوشهٔ پشتیبان منتقل می‌شود و حذف نمی‌شود.

برای شمارش بازدید تغییر مسیر، کش شیء پایدار وردپرس یا APCu لازم است. شمارنده‌ها از طریق WP-Cron به‌صورت دسته‌ای ذخیره می‌شوند. گزارش کارایی اندازهٔ فایل‌های محلی CSS و JavaScript را برحسب بایت نشان می‌دهد. گزینهٔ «بررسی درون PHP» در تب MCP به‌صورت پیش‌فرض خاموش است و تنها هنگام نبود PHP CLI به بررسی جایگزین اجازه می‌دهد.

## Releases

Current version **1.7.2**. Licensed under GPL-2.0-or-later. See `LICENSE`.

1. Develop through a pull request. Update the plugin version and add its `CHANGELOG.md` entry.
2. Tag the reviewed commit on `main` with the matching version. GitHub Actions verifies the build and publishes `appgpt-core.zip`.
3. For a fresh install or to migrate from 1.0.0, download the ZIP and use **Plugins ? Add New ? Upload Plugin**. For an existing installation, confirm **Replace current with uploaded**.
4. From 1.0.1 on, use **Check for updates** and the WordPress update action on the Plugins screen. The updater reads public GitHub releases and needs no token.
