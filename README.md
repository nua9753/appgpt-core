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

## Releases

Current version **1.6.0**. Licensed under GPL-2.0-or-later. See `LICENSE`.

1. Develop through a pull request. Update the plugin version and add its `CHANGELOG.md` entry.
2. Tag the reviewed commit on `main` with the matching version. GitHub Actions verifies the build and publishes `appgpt-core.zip`.
3. For a fresh install or to migrate from 1.0.0, download the ZIP and use **Plugins ? Add New ? Upload Plugin**. For an existing installation, confirm **Replace current with uploaded**.
4. From 1.0.1 on, use **Check for updates** and the WordPress update action on the Plugins screen. The updater reads public GitHub releases and needs no token.
