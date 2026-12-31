# Changelog

## [1.20.1]

- Links in the opening answer, the byline and the cards of the blog stay underlined on the live theme.

## [1.20.0]

- The blog, category, tag, author, search and article pages have a calmer look: one coloured block per page, plain cards and fewer boxes.
- An article opens with its title, the streamed answer and the cover in one block. The table of contents, the author box and "بیشتر بخوانید" follow it in a simpler form.
- The floating question bar has no greeting and shows only after the first block is out of view.
- Tables in articles turn into labelled rows on phones, so they no longer scroll sideways.

## [1.19.0]

- The models page lives at /ai-models and the Claude page at /ai-models/claude; /claude answers with a permanent redirect.
- A managed page can sit under another page. Rebuilding a page moves it to its own address.
- On the models page the Claude card opens the Claude page, and the other cards say that they open the chat.

## [1.18.0]

- The header submenus show photos instead of vector icons; assistant and blog submenus are plain text.
- A new "تصویرها" tab lists every menu photo, drawing, icon and sample photo of the site. Each one can be replaced from the media library, removed or put back, everywhere or on one page.
- Chosen pictures are stored outside the page content, so rebuilding a page or updating the plugin keeps them.

## [1.17.1]

- The header stays on one line without sideways scroll on tablets and small laptops when the menu has seven items.
- Menu icons carry only their drawing, so the text of a menu link is its own name and note.
- Assistant pages sit under the assistants page in the breadcrumb and its schema.
- The tools page links photo editing, background removal and ask AI to their own pages.

## [1.17.0]

- The header menu knows the photo editor, background removal, ask AI, Claude, the assistants page and its five assistants, each with its own icon and colour.
- Retirement page: the required record for women stays at 30 years, in the text, the questions and the calculator.
- Subsidy page: a new question on the Iran Wallet share of deciles 8 and 9, and the Friday payday in Dey.
- The question box and the main button of the assistant pages open the assistants list of the app.

## [1.16.0]

- «درباره‌ی ما», «ضمانت بازگشت وجه» and «حریم خصوصی» use the same look as the other pages.
- Home page: each blog card shows the featured image of its own post.
- Eight tool pages have a new help table for results that go wrong, and one more question each.
- Download page: the direct file shows its own version from «نسخه‌ی APK» in «برند و تماس», next to the Cafe Bazaar version.
- Articles have a single main heading; an extra or empty one inside the text is corrected on display.
- These pages need «بازسازی از قالب» once.

## [1.15.3]

- Home page: the blog and news cards show the latest posts and link straight to them.
- The direct Android link follows «پیوند فایل APK» in «برند و تماس» on every page.
- Drawings that repeat on one page no longer share the same ids.
- The home, download, video, animation and tools pages need «بازسازی از قالب» once.

## [1.15.2]

- Home page: the search title is the brand in Persian and English with «هوش مصنوعی آنلاین». Open «بازسازی از قالب» once on the home page to receive it.

## [1.15.1]

- Myket is shown as «به‌زودی» in every download button until its address is filled in «برند و تماس»; the link pointed to a listing that does not exist yet.
- Dark mode: the logo in the header, the mobile menu and the footer is visible, and so is the arrow of the send button in articles.
- The managed home page keeps the title the site already has.
- The download page and the download buttons need «بازسازی از قالب» once for the new wording.

## [1.15.0]

- New look for every landing: one bright colour per page that follows the chosen sample, bolder headings, and a download capsule that opens to Bazaar, Myket and the direct file. The capsule and the start button stay in a bar at the bottom once the hero has scrolled away. Titles, descriptions, headings and keywords are unchanged.
- New page templates, created as drafts only: `/ai-photo-editor`, `/remove-background`, `/ask-ai`, `/ai-assistants` with five assistants, `/models` and `/claude`.
- New section «بلاگ و اخبار»: one switch gives the blog, news, category, tag, author, search, article and 404 pages the new look. The article keeps its chat opening, with a small table of contents that follows the reader. Off by default; content and URLs are not touched.
- New section «قیمت‌ها»: the unit prices of message, image, video, song and podcast are set once and used on every page.
- Header menu: submenus open as a card with an icon, a colour and a one-line note for each page, taken from the description field of the WordPress menu item. The mobile menu shows the same signs.
- Existing pages need «بازسازی از قالب» once to receive the new look.

- New page `/lucky-wheel` for ad campaigns: an animated wheel with a lit golden rim that visitors spin with the button, the star, or by throwing it. The result shows the prize, its discount code with a copy button, and a link into the app that keeps the ad's `utm_` tags. The page is noindex.
- New section «گردونه شانس»: up to six prizes, each with name, drawing, discount code, chance and an optional limit; campaign end date, days until the same visitor may spin again, how-to text and rules. The real chance of each prize is shown on the page.
- The server picks the prize. Codes are never in the page source, a visitor gets the same prize until the waiting days pass, and a prize never goes past its limit.
- A slice can be blank («پوچ»): it needs no code, and that visitor may spin again after its own, shorter wait.
- The page also introduces the app below the wheel (new block «معرفی اپ جی‌پی‌تی»): its four main jobs with example requests, more tools, what is free, and three steps to start.
- Off by default: it opens only after a prize has a code. Other pages are unchanged. No rebuild needed.
- «خلاصه در ۳۰ ثانیه»: a short chat-style summary above every blog post and news item. It is written once in the background after publishing or a text change, stored with the post, and never requested on a page view.
- New section «خلاصه‌ی مطالب»: on/off switch, address, model and key of any OpenAI-compatible service, one button for all older posts, and rebuild or manual text per post. The key is stored encrypted, bound to its address, and never shown again.
- Without a key, or during an outage, the summary is made of the article's own key sentences. Text written by hand, here or in the post editor, is never replaced automatically. Off by default.
- Gallery covers on the landings line up in one row.

## [1.14.0]

- «قالب‌های این برگه» in the row menu of landings with template cards: pick the cards from the app's own gallery, with search, topics, sort order, reordering, editable card labels and one-click filling with the most used ones. Cover and link come from the app.
- The choice is stored apart from the page content, so «بازسازی از قالب» keeps it. Clearing the list brings the page's own cards back. A chosen template that was removed from the app is hidden on the page and reported in the dashboard.
- The same gallery opens for the cards of «باکس ترند»; a card with a template cover and no prompt opens that template.
- New section «اعلان»: one thin bar above the header with text, button, four colours, start and end dates, optional days left, and a choice of all pages, landings, or blog and news. It follows its dates on cached pages too, does not move the page while loading, and stays closed for a visitor until the next announcement. Off and empty by default.
- Headings, texts and keywords are unchanged. No rebuild needed.

## [1.13.0]

- New look for «اپ جی‌پی‌تی» in the WordPress dashboard: one header and one menu for all five sections, including «اتصال Claude», instead of two stacked tab bars. Every section has its own address, so a reload stays where you were.
- «برگه‌ها»: pages are grouped, can be searched and filtered by status. «بازسازی از قالب» and «غیرفعال‌سازی» moved into the row menu and ask in a dialog. The group actions appear once pages are selected.
- «برند و تماس»: one group at a time with a count of filled settings, and a note where an empty setting changes the site.
- «ضمانت بازگشت وجه» and «باکس ترند»: live preview beside the form, and a warning when the trend date has passed.
- «اتصال Claude»: advanced settings are folded, scopes are checkboxes, connections are a table, and revoking asks first.
- Fixed trend cards that dropped a trailing space while typing and vanished when their title was cleared.
- Only the dashboard changes. No template changes, no rebuild needed.

## [1.12.1]

- Fixed the updater installing the repository source instead of the release zip when GitHub's latest release could not be read. That source has no updater and another main file, so WordPress switched the live plugin off after the 1.12.0 update. Now the updater waits for the release zip and never falls back to the source.
- The release check retries while GitHub starts serving the new release. No template changes, no rebuild needed.

## [1.12.0]

- Fixed pages that were half dark and half light: on a device set to dark mode the landing blocks turned dark while the site theme stayed light. Landings now follow only the site's own light/dark switch.
- One palette for every managed page, taken from the site theme, in light and dark. White cards with invisible text in dark mode (`/tools`, `/ai-music`, `/ai-video`, `/download`, `/money-back`), the prompt box, the closing banner and the site logo are fixed.
- One column width (the same as the header), one heading scale and one panel style on all landings; «اپ را نصب کنید» is now a rounded panel with the copy beside the store buttons.
- Fixed overlapping captions in the animated demo under reduced motion, and checklist lines that broke apart around links.
- `/ai-image`, `/photo-to-anime`, `/photo-enhancer`, `/animate-photo`, `/ai-video`, `/ai-animation` and `/new-home`: drawn placeholder people are replaced by real AppGPT template covers, and the `/ai-image` examples open their template. `/ai-logo` shows a different mark for each business. H1s, headings, texts, titles and keywords are unchanged.
- After updating, run «بازسازی از قالب» on those seven pages and `/ai-logo`. Do not rebuild `/yalda`; it has manual photos and only needs the CSS.

## [1.11.1]

- «خرید بسته‌ی دلخواه» under the store buttons is now a full-width white button with the same width and corners as the store buttons, and the «اپ را نصب کنید یا بسته بخرید» band gets vertical padding and a centred column. CSS only, no rebuild needed.

## [1.11.0]

- `/ai-image`, `/ai-logo`, `/photo-to-anime`, `/photo-enhancer`, `/animate-photo` and `/yalda` get a «قالب‌های آماده» section with real AppGPT template covers (each card opens `/chat?tpl=<id>`) and a dark «اپ را نصب کنید یا بسته بخرید» box: Bazaar, Myket and APK links from «اپ جی‌پی‌تی › برند» (an empty link shows «به‌زودی»), iPhone to `/download`, and a button to `/chat/pricing`. No prices.
- `/yalda` now carries the two sections that were added by hand on the live site, so a later «بازسازی از قالب» keeps them. The other hand-made photo edits on `/yalda` (hero wall, ideas, before/after) are still manual, so do not rebuild `/yalda` now; rebuild the other five pages after updating.

## [1.10.0]

- Add scoped file inspection, redacted log tails, and opt-in file edits with encrypted backups, syntax checks, atomic writes, and automatic rollback.
- File reads mask only certain secrets (secret `define()` values, long strings assigned to key, token, password or salt names, private keys, known token formats) and report `redacted` and `redacted_lines`. Replacing a masked file with its full text is refused with `redacted_file`; edit it with `old_string` and `new_string`, which are also refused when they contain masked text.
- `file_write` can create `wp-content/mu-plugins/appgpt-*.php` and new files with an allowed extension in the `appgpt-mag` theme. A new file that fails the health check is moved into the backup folder, not deleted.
- Backups are made only after the syntax check passes, so rejected edits leave none behind.
- `file_write` reports `file_edit_disabled` when `DISALLOW_FILE_EDIT` or `DISALLOW_FILE_MODS` blocks edits; the «تست سلامت» button now shows file-edit and loopback status.
- Redirect hits are counted without a persistent object cache or APCu by buffering them in a transient and saving them at most every five minutes; `redirects_list` returns `counter_backend`.
- Document the backup encryption salt and the loopback health check requirement.

## [1.9.0]

- Add managed redirects, canonical slash handling, cache controls, comment moderation, image optimization, and confirmed bulk replacements.
- Add scoped WordPress maintenance tools and encrypted credentials for optional Cloudflare cache purge.

## [1.8.1]

- Keep supported editorial markup intact during targeted edits, enable requested offline access by default, and trim audit history in batches.

## [1.8.0]

- Connect Claude or another MCP client from the «اتصال Claude (MCP)» tab with OAuth or a scoped API key.
- Read site and SEO metadata, create drafts and news, manage media, and review or publish editorial changes with confirmation.
- Review connection activity in the audit log, revoke credentials, or enable read-only mode. The module starts disabled.

## [1.7.2]

- `/about`, `/money-back` and `/tools` redesigned in the landing style: dark hero with visual, value cards, dark highlight band, steps, tables and FAQs.
- `/about`: mission, links to every landing, how the app works, commitments and an FAQ (adds FAQPage schema); settings-driven sections (story, team, legal, e-namad) stay and hide when empty.
- `/money-back`: summary cards, a table of common cases, internal links to the guides, terms and privacy.
- `/tools`: value cards, a highlight band, links to `/money-back` and `/about`; removed the wallet wording.
- Templates only: run «بازسازی از قالب» on these three pages after updating.

## [1.7.1]

- Home page redesigned to look like the chat screen: side menu with links to every landing, centred greeting H1, composer, suggestion chips and a card gallery; the previous H1, title, description and SEO texts are restored, without prices.
- New page `/new-home` (noindex): the same design as a preview, so the live front page is not replaced yet.

## [1.7.0]

- New landings: `/ai-logo` (ساخت لوگو با هوش مصنوعی), `/photo-enhancer` (افزایش کیفیت عکس), `/photo-to-anime` (تبدیل عکس به انیمه, with nine ready prompts for doing it in the app) and the `/ai-video` hub (ساخت ویدیو با هوش مصنوعی) with two guides under it: `/ai-animation` and `/animate-photo`. Each has steps, prompt tables, comparisons, honest pricing notes and 10–12 FAQs, plus WebApplication schema.
- `[appgpt_catalog set="video"]`: the video hub, 9 uses in 3 groups, linking each card to its guide once published and to the app with a ready prompt before that.
- Home template rebuilt around «سایت هوش مصنوعی فارسی»: illustrated hero, links to every landing, comparison table and 12 FAQs. It no longer prints prices (prices live only in the app).
- The «لازم نیست مدل انتخاب کنید» diagram (auto-engine block) is removed from every page template.
- Art block: new `anime`, `logo` and `video` pictures and `blur`, `old` and `motion` effects; the comparison and demo pictures now sit beside the hero text. Prompt cards (music-demo `styles`) take a `mode` (image, video, chat) and a short `note`.
- Internal links: every new page links to the related pages, and `/ai-image` and the home page link to the new ones.

## [1.6.0]

- `/ai-music` becomes a hub: a «ابزارهای ساخت آهنگ با هوش مصنوعی» section with 14 music uses in 4 groups (occasions, styles, video and business, lyrics). Each card opens its guide page once published, otherwise the app with a ready prompt. New H3 on Yalda and occasion songs.
- New page `/birthday-song` (ساخت آهنگ تولد با اسم): player with the name in the lyrics, who-is-it-for strip, six sample cards, steps, what to give the AI, name pronunciation, three sample lyrics, prompt table, ideas per person, gifting, comparison with ordering from a composer and 12 FAQs.
- New page `/yalda` (عکس شب یلدا با هوش مصنوعی): Yalda hero, trend countdown box, photo-with-your-face steps, eight idea cards with prompts, profile/story/card sections, prompt table, greeting texts, Yalda song, theme symbols and 10 FAQs.
- News items (the theme's news type) now open in the theme's article template, the same design as blog posts.

## [1.5.2]

- The site theme's own article and news design is back. The plugin no longer moves the theme's `agm_news` news type off `/news` and no longer rewrites news post addresses; news lives in the theme's news type again, and blog posts use the theme's templates.

## [1.5.1]

- News posts now live under `/news/{slug}/`, apart from blog posts (`/blog/{slug}/`). Old `/blog/` addresses of news posts redirect permanently (301) to `/news/`, and a blog post opened under `/news/` redirects back. Canonicals and sitemaps follow the new addresses.

## [1.5.0]

- Admin screen redesigned: dark header, pill tabs with a one-line hint each, page stats, card rows with status pills and only the actions that apply, settings grouped into cards, sticky save bar. The trend tab's groups are now cards too.
- Prices are no longer edited in the plugin: the «قیمت‌ها» tab is gone, pricing is controlled from the app and its pricing page.
- New page `/ai-music` (ساخت آهنگ با هوش مصنوعی): music try-box, animated player, six style cards that open the app with a ready prompt, steps, poem-to-song tips, use cases, prompt table, comparison, usage rights and 12 FAQs. New block `appgpt/music-demo`.
- `/tools` rebuilt as a real hub: 16 tools in 6 groups with a sticky group menu; each card opens its guide page when published, otherwise the app with a ready prompt.
- `/money-back` redesigned as a short, simple page built from the policy settings.
- Prose H3s on tool pages no longer render larger than H2s.
- `/news` now shows the managed news page: the theme's empty news post type no longer takes over that address. News posts go in the «اخبار هوش مصنوعی» category (slug `news`).

## [1.4.1]

- Deeper content on `/download` and `/iranian-ai` after checking Google's top results (competitors run 630–830 words; both pages now ~1,050 with more sections and FAQs). `/download`: «برنامه هوش مصنوعی برای گوشی…» (2.9K searches) with feature H3s, first steps after install, computer use, 2 more FAQs. `/iranian-ai`: use-case H3s, who it suits, three-step start, why not a foreign account, 3 more FAQs.
- Cards in a feature grid no longer sit at different heights.

## [1.4.0]

- `/download` redesigned and re-optimised: H1 «دانلود هوش مصنوعی فارسی برای اندروید و آیفون», store buttons in the hero (کافه‌بازار، مایکت، فایل APK، آیفون), animated phone, Android cards, an animated iPhone «افزودن به صفحه‌ی اصلی» walkthrough, features, free-use panel, version comparison, safe-download section and 10 FAQs. Title unchanged.
- `/iranian-ai` redesigned and re-optimised: title unchanged (home owns «هوش مصنوعی رایگان فارسی»), H1 «هوش مصنوعی ایرانی رایگان، فارسی و بدون فیلترشکن», chat composer and animated phone in the hero, moving prompt strip, reasons, what the free Iranian AI does, wider comparison, how to choose, mobile app and 9 FAQs. Earlier texts kept.
- New blocks: `appgpt/store-buttons` and `appgpt/phone-demo` (CSS-only animated phone: app or iPhone add-to-home). New brand setting «پیوند مایکت»; a store with no link shows «به‌زودی».
- Hover no longer turns cards blue: the site theme redefines `--accent` as its brand blue, so plugin styles now use the neutral surface tokens.

## [1.3.1]

- The dark breadcrumb band on `/ai-image` now spans the full width (a generic page rule capped it and left a white block beside it).

## [1.3.0]

- New «ترند» tab (اپ جی‌پی‌تی › ترند): the seasonal box on `/ai-image` (Yalda today) is now edited from settings: on/off, hide after the date, hero chip, H2, text, date and countdown texts, background/gradient/text/accent colours with ready presets, background photo and up to 8 cards (title, prompt, photo or illustration) with a live preview. New `appgpt/trend` block renders it.
- The try box now looks and behaves like the AppGPT app composer: mode tray (خودکار، گفتگو، تصویر، ویدئو، موسیقی) with per-mode hint, placeholder and quota line, attach button and round send button.
- Redesigned breadcrumb: pill links with a home icon, brand name as the first crumb (also in BreadcrumbList), and on `/ai-image` it sits inside the dark hero.
- Motion keeps running when the visitor's system asks for reduced motion; the site theme was switching every animation off.
- Fix multi-line settings splitting on Persian text containing «م».

## [1.2.2]

- Managed pages and articles now use the active theme's own header and footer when the theme is a classic theme with `header.php` and `footer.php`, so they match the home page and the rest of the site. The plugin's own header and footer stay as the fallback for block themes.
- New filter `appgpt_core_use_theme_chrome` to switch this off per page.

## [1.2.1]

- Rebuild `/ai-image` to match the approved design: two-column dark hero with an animated illustrated wall (mobile strips), styled brand trio, example cards with copy and "make this" actions, full-width Yalda band with a day countdown and cards, typing demo next to the steps, dark "no model choice" card with an automatic before/after wipe, and colour-coded tool groups.
- New `appgpt/art` block for these lightweight SVG illustrations with CSS-only motion; motion slows or stops under reduced motion and pauses off-screen.
- SEO texts, headings, links and FAQ are unchanged.

## [1.2.0]

- Add the `/ai-image` hub page («ساخت عکس با هوش مصنوعی») as a managed page: animated dark hero with image try box and rotating words, category strip, brand trio, seasonal Yalda block (a section that can be switched off), typing demo with steps, auto-engine block, a 30-tool hub in four groups, long-form guide with two tables, author box, CTA and a 14-question FAQ.
- Price and discount in the FAQ read the Pricing settings, so they stay current.
- Add WebApplication and an ItemList of published tool pages to the `/ai-image` schema graph; FAQPage comes from the visible FAQ as before.
- Add icons used by the tool hub.

## [1.1.0]

- Integrate Yoast SEO Free as the primary provider for managed metadata, indexables, breadcrumbs and the shared schema graph.
- Keep Rank Math as a fallback on existing installations.
- Use WordPress old-slug redirects for renamed blog posts.

## [1.0.1]

- Updates from the public release repo; no token needed.

## [1.0.0]

- Deliver the 13 managed pages, including WordPress blog and news templates, with the approved Persian SEO metadata.
- Keep activation draft-first and save a revision before adopting an existing page. Preserve owner-edited page content on plugin updates.
- Add responsive attachment images, a subset variable font, and editable pricing, brand and policy data.
- Add an optional homepage marquee, eight-card Media Library gallery with prompt actions, and Brand-configured video teaser.
- Document launch thresholds for the tools and models catalogs and the news sitemap supplied by `appgpt-news`.
- Provide the release workflow, page audit report, screenshots, and the go-live checklist.

## [0.9.1]

- Show the installed plugin version in the AppGPT administration screen for the WordPress update smoke test.

## [0.9.0]

- Build all 13 managed pages and the individual blog and news article layouts.
- Add responsive attachment images and reduce the variable Vazirmatn font to 46,488 bytes.
- Package the managed pages and blocks for testing the private GitHub release update in WordPress.

## [0.2.0]

- Apply the approved SEO specifications and require WordPress 6.7 or later.
- Add the 30 AppGPT blocks, managed layout, local font, and e-namad HTML field.

## [0.1.0]

- Add the admin screen, settings, Rank Math integration, and draft-first page lifecycle.
