# appgpt-core
WordPress plugin that builds and manages the 13 main pages of appgpt.chat (SEO via Rank Math).

## Development

The WordPress plugin header is `Requires at least: 6.7`. Use PHP 8.1 or later and the current Rank Math SEO release. Run `composer install` and `npm ci`, then `composer lint`, `composer analyse`, `composer test`, `npm run lint:js`, `npm run lint:css`, and `npm run build`.

Activating AppGPT Core adds its administration screen. In «اپ جی‌پی‌تی › برگه‌ها», use a page's «فعال‌سازی» button when its template is ready. New pages start as drafts. For existing pages, confirm adoption after reviewing the page named in the prompt. The plugin saves a WordPress revision before replacing its content and preserves its URL and publication status.

The «اپ جی‌پی‌تی» block category contains the server-rendered blocks. Use the block sidebar to edit fields and repeated rows. The AppGPT page template provides the header and footer parts for managed pages.

## Releases

Current version **1.0.1**. Licensed under GPL-2.0-or-later. See `LICENSE`.

1. Develop through a pull request. Update the plugin version and add its `CHANGELOG.md` entry.
2. Tag the reviewed commit on `main` with the matching version. GitHub Actions verifies the build and publishes `appgpt-core.zip`.
3. For a fresh install or to migrate from 1.0.0, download the ZIP and use **Plugins ? Add New ? Upload Plugin**. For an existing installation, confirm **Replace current with uploaded**.
4. From 1.0.1 on, use **Check for updates** and the WordPress update action on the Plugins screen. The updater reads public GitHub releases and needs no token.
