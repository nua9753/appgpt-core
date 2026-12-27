# AGENTS.md — AppGPT Core

The brief, page specifications, and design references are in `_brief/` in the private `nua9753/appgpt-core-dev` repository. Read them there when authorized. Never copy brief files or private reports into this public repository.

Always:
- Build all 13 pages completely: every section, final Persian copy, no lorem, no empty sections. Never invent numbers, prices, ratings, addresses or claims; missing data = a setting, and an empty setting hides its element.
- SEO is stored in and output by the active adapter. Yoast SEO Free takes precedence. Rank Math is the fallback on existing installations. Titles, meta, focus keywords and schema exactly as `content/pages.md`. The plugin prints no title/meta/canonical/sitemap and no second JSON-LD block.
- One H1 per page, no brand in H1, no colon in titles. Internal link anchor = the target's exact keyword; never link to an unpublished page.
- Pages are real WordPress Pages, managed from «اپ جی‌پی‌تی › برگه‌ها» with activate / publish / deactivate. Deactivate = draft, never delete.
- Lean: no extra features, no custom tables, no external requests (exceptions below), assets only on managed pages, no jQuery, self-hosted Vazirmatn.
- Design tokens only; components ported from `design/` as server-rendered blocks; CSS-only motion; under reduced motion slow marquees, stop pulses.
- Escape output, sanitize input, nonces and capabilities everywhere. The WordPress updater uses public release assets without authentication.
- Run PHPCS, PHPStan, PHPUnit, Playwright and Lighthouse before saying a task is done.

**MCP module (approved by the owner on 2026-12-14).** `src/Mcp` is an opt-in module, off by default, and the only part of the plugin allowed to: register OAuth/MCP REST routes and `/.well-known` rewrites; make outbound requests (CIMD document fetch, loopback health checks to the same site, optional Cloudflare purge, optional allow-listed media fetch); and store data in a private custom post type (`appgpt_mcp_log`) and non-autoloaded options. Still forbidden: custom tables, permanent deletes, arbitrary SQL/shell/eval, editing this plugin's own files at runtime. Every write tool is drafts-first and every public or destructive change needs the two-step confirmation.

**Post summaries (asked for by the owner on 2026-12-24).** `src/Blog/Summary.php` may send the text of a published post to the one OpenAI-compatible address the administrator enters under «خلاصه‌ی مطالب». Only in WP-Cron or on an administrator's click, never on a page view. The key is encrypted, bound to that address, and never returned by REST. Without a key the summary comes from the article's own sentences.
