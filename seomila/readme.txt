=== SeoMila ===
Contributors: Cico Zeljko
Tags: seo, meta description, open graph, schema, redirects
Requires at least: 7.0
Tested up to: 7.2
Requires PHP: 8.0
Stable tag: 0.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, independent WordPress SEO plugin: SEO metadata, social tags, structured data, native sitemap integration and local content analysis.

== Description ==

SeoMila is an independent SEO plugin for WordPress with no accounts, no external services and no tracking. It never calls an AI API: every check runs locally on your site.

What it provides:

* First-run setup wizard: fresh installations are redirected once to a three-step wizard (Basics, Social & Schema, AI Search) using existing validation; existing installations are not redirected, and the wizard can be reopened from Settings.
* Six primary admin sections: Overview, Content SEO, Social & Schema, AI Search, Redirects and Settings, using a design system adapted from Mila WP Reset: teal / amber palette, cream app shell, gradient header with brand mark and real status stats, pill navigation tabs that become dropdown menus on mobile, accordion settings sections, sticky sidebar cards, custom switches and checks, inline SVG icons, cards, notices, tooltips and media pickers.
* Redirects module (opt-in): exact, prefix and regex rules with optional suffix carry-over or $0-$9 captures, optional query-string matching conditions (any/exact/contains, multiple variants per path), 301/302/307/308, 410 Gone and 451 Unavailable For Legal Reasons, local and explicitly confirmed external destinations, optional start/end schedules, per-rule hit counters and last-hit time, per-rule outgoing query handling, loop/cycle blocking, chain/overlap/homepage warnings, searchable/filterable rules list, bulk actions, CSV/JSON import and export with preview, and warnings when another redirect manager is active. Includes a privacy-friendly 404 Log tab with daily WP-Cron retention/row-cap cleanup and one-click redirect prefill, automatic 301 redirects when published posts or public taxonomy terms change URL, `wp seomila redirect` WP-CLI commands, read-only preview imports from Redirection, Rank Math, Yoast SEO Premium, SEOPress PRO, All in One SEO, Simple 301 Redirects, Safe Redirect Manager, EPS 301 Redirects, Quick Page/Post Redirect, Pretty Links, Slim SEO and 404 to 301, and downloadable .htaccess/Nginx snippets (never written automatically). Redirects run on `template_redirect` priority 5 and 404 logging on priority 20, independently of the metadata output mode.
* SEO title, meta description, focus keyword, canonical override and robots directives for every selected post type.
* Term SEO fields for public taxonomies attached to enabled post types (categories, tags, product categories and product tags): SEO title, meta description, canonical override, robots directives and social image. Term fields use the same `_seomila_*` meta keys in the term meta table and are excluded from the native sitemap when noindex is set.
* One tabbed editor meta box in the Classic Editor and block editor with SEO, Social, Preview and Content analysis tabs, social title and social description overrides in the Social tab (empty fields fall back to the SEO title and meta description), a search result preview with a Web/Mobile toggle, favicon/site-name attribution and a mobile thumbnail, character counters, media library picker, SEO JSON import (title, description, primary_keyword, optional canonical and robots keys) and live local content analysis through an authenticated REST endpoint, with an explanatory intro above the Content analysis fields and results, plus a collapsible non-scoring editorial checklist with author and last-updated context.
* One metadata context for posts and taxonomy terms, with fallbacks, templates and the `{title}`, `{site_name}`, `{separator}` and `{category}` placeholders.
* Open Graph and Twitter Card tags with an image fallback chain: custom social image, featured or WooCommerce term image, then the default social image. Empty values are omitted.
* One JSON-LD graph with Organization or Person, WebSite, Article or BlogPosting and BreadcrumbList.
* Site connections: homepage-only webmaster verification meta tags for Google, Bing, Baidu, Yandex, Ahrefs and Pinterest; enter a code or paste a full verification meta tag, and tags print only in Active output mode when no foreign SEO plugin is active.
* Native WordPress sitemap support: post type selection and post/term noindex exclusion. No second sitemap endpoint.
* A shared local content parsing engine used by both the fifteen editor content checks and the AI Search analyzers.
* AI Search: crawler access checks for eight agents, deterministic content, answer, entity and source analysis, a JSON-LD validator, an optional virtual /llms.txt, manual AI citation tracking and recommendations with workflow states and weighted scoring. No AI APIs and no scraping.
* A beginner Help page with a quick-start walkthrough, field explanations, the supported SEO JSON structure and troubleshooting tips. Help and About are linked from Overview/Settings.

Output modes:

* Active - SeoMila prints the metadata unless a known foreign SEO plugin is active.
* Compatibility - metadata is edited and stored, nothing is printed. This is the default, so a theme or another SEO plugin that already prints metadata does not produce duplicates.
* Disabled - nothing is printed.

Data:

* Options, post metadata and term metadata for SEO features, plus two custom tables created/upgraded with `dbDelta()` (schema 1.3.0): `{$wpdb->prefix}seomila_redirects` for redirect rules (origin, object tracking, schedule, aggregate hit statistics) and `{$wpdb->prefix}seomila_404_logs` for the grouped 404 log.
* Post and term metadata keys are prefixed `_seomila_`.
* Redirect settings live in the separate `seomila_redirect_settings` option (module disabled by default; 404 logging and automatic slug redirects enabled by default when the module is enabled) and redirects are independent of the metadata output mode.
* Deactivation and uninstall keep data by default and clear the daily 404 log cleanup cron event. When retention is explicitly disabled, deactivation or uninstall removes only SeoMila-owned data (including both redirect tables).

== Installation ==

1. Upload the `seomila` folder to `/wp-content/plugins/`.
2. Activate the plugin through the Plugins screen.
3. Open the SeoMila menu and review the Overview status cards.
4. Select post types under Content SEO, configure identity and the default social image under Social & Schema, choose compatibility in Settings and save.

== Frequently Asked Questions ==

= Does SeoMila send data anywhere? =

No. The plugin sends no data to SeoMila or any third party and calls no external service or AI API. The only HTTP requests are checks an administrator runs explicitly from the AI Search screens: the crawler checker and the llms.txt availability probe request this site, and the optional broken-link check requests the external links found in the analysed content.

= Does SeoMila duplicate tags from my theme or another SEO plugin? =

When a known SEO plugin is detected, SeoMila does not print metadata. If your theme prints its own description, Open Graph, Twitter or JSON-LD output, use the Compatibility output mode in Settings. The Overview lists every detected source.

= Does SeoMila create its own sitemap? =

No. It uses the native WordPress sitemap and only filters what is included.

= Is the analysis score a Google ranking score? =

No. The checks are local editorial hints; they do not predict rankings.

== Translations ==

Bundled translations:

* Serbian (Cyrillic) - sr_RS
* Croatian - hr
* Bosnian - bs_BA
* Bulgarian - bg_BG
* Slovenian - sl_SI
* German - de_DE
* Spanish - es_ES
* French - fr_FR
* Russian - ru_RU
* Swedish - sv_SE
* Norwegian BokmÃ¥l - nb_NO
* Welsh - cy

All user-facing strings use the `seomila` text domain, and the plugin ships the `.po` and `.mo` files in `/languages`.

== Screenshots ==

1. SeoMila admin overview and settings screens.

== Changelog ==

= 0.7.0 =
* Redirects module : added read-only import previews for Simple 301 Redirects (option 301_redirects), Safe Redirect Manager (redirect_rule posts + _redirect_rule_* meta), EPS 301 Redirects (redirects table), Quick Page/Post Redirect (quickppr_redirects option + _pprredirect_* post meta), Pretty Links (prli_links table), Slim SEO (ss_redirects option) and 404 to 301 (404_to_301_redirects table) - twelve supported import sources total.
* Careful mapping: sources/targets normalized, query strings split into exact conditions, wildcard Safe Redirect Manager rules mapped to prefix + suffix carry-over, Slim SEO conditions mapped to exact/prefix/regex, 410 targets supported, inactive/disabled rows imported inactive; unsupported rows (wildcards in simple/EPS tables, force-HTTPS, meta-refresh, query-require, deleted records, login-only, custom AIOSEO rules, unsupported statuses) are skipped and counted.
* Import / Export empty-state notice now lists all twelve supported sources.


= 0.6.0 =
* Redirects module: optional query-string matching conditions with modes any (default), exact and contains; conditions are canonicalized (order-independent, RFC 3986) and validated (max 1024 chars, no fragments/control characters). Multiple condition variants per path are supported; matching-condition rules beat any rules, exact beats contains, longer conditions beat shorter, then lower IDs. Outgoing query_mode preserve/ignore remains independent.
* Storage/lookup: schema 1.3.0 adds path_hash, source_query, query_match and the path_lookup index; rules with conditions use composite source_hash while any rules keep legacy source_hash = path_hash; existing rows are backfilled.
* Query fields added to admin form/list/JS, CSV/JSON import/export (query_match, source_query), WP-CLI (--query-match, --source-query), and server-config exclusion (query-conditioned rules listed in header counts).
* Expanded read-only competitor import previews: Yoast SEO Premium options, SEOPress PRO seopress_404 posts/meta, and All in One SEO aioseo_redirects table (defensive column introspection), alongside Redirection and Rank Math. Unsupported/custom-rule/ignore_case/login-only rows are skipped and reported; competitor data is never modified.


= 0.5.0 =
* Redirects module: regex match type with pattern validation (UTF-8, no control characters or # delimiter, 512-character limit, PCRE compile check) and $0-$9 capture substitution in destination path/query; regex rules run after exact and prefix matching.
* Added 451 Unavailable For Legal Reasons rules (no destination) with a dedicated minimal response and hit tracking.
* Added optional rule schedules (starts_at/ends_at stored in UTC, entered in site timezone; imports/exports use UTC), Scheduled/Expired states, list filters and validation.
* Added per-rule hit statistics (hits and UTC last_hit_at, atomic increment on 3xx/410/451 matches; no visitor data) and a bulk Reset hit counters action; rule edits/imports preserve counters.
* Added WP-CLI commands under `wp seomila redirect`: list, add, update, delete, activate, deactivate, import (with --dry-run), export, stats, cleanup-404, test and server-config; registered only when WP_CLI is defined.
* Added read-only third-party import previews from Redirection and Rank Math through the normal validation/apply pipeline; competitor data is never changed and unsupported rows are skipped and reported.
* Added downloadable .htaccess and Nginx configuration snippets for active, unscheduled exact/prefix rules (regex/scheduled rules listed as excluded); no automatic server-file writes.



= 0.4.0 =
* Redirects module (Phase 2): new 404 Log tab listing grouped frontend 404 paths with hit counts, first/last seen dates, search, sort and pagination. Stores only the normalized site-relative path, hit count and UTC timestamps; no IP address, user agent, referrer or query string. Skips reserved paths, static/scanner extensions, feeds, previews and non-GET/HEAD requests.
* 404 log workflow: Create redirect prefills the add-rule form with the logged path; per-row delete, bulk delete and clear-all with nonces and confirmations; saving an active rule removes the matching log row.
* Retention cleanup: daily WP-Cron event `seomila_redirects_cleanup_404` removes entries older than the configured retention window (default 90 days) and trims the log to the maximum row count (default 5000), oldest entries first; both limits and the 404 logging toggle are on the Redirects Settings tab.
* Automatic slug redirects: published public posts, pages, products and public taxonomy terms that change URL get an exact 301 rule with origin Auto; older auto rules for the same content flatten to the newest URL, rules are removed when a URL becomes live again, manual/imported rules are never overwritten, and editing an auto rule detaches it to manual.
* WordPress core 404 URL guessing (`redirect_guess_404_permalink`) is disabled while 404 logging is active.
* Storage and upgrade: schema 1.1.0 adds `object_type`/`object_id` and an object lookup index to the rules table and creates `{$wpdb->prefix}seomila_404_logs`; existing 0.3.0 options gain Phase 2 defaults and keep their values.


= 0.3.0 =
* Redirects module: new opt-in module under a primary Redirects section with Redirects, Import / Export and Settings tabs. Supports exact/prefix rules, optional prefix suffix carry-over, 301/302/307/308/410, local and confirmed external destinations, query preserve/ignore handling, loop/cycle blocking and chain/overlap/homepage/live-source warnings.
* Redirect admin: search, filters, pagination, bulk activate/deactivate/delete, per-rule toggle/delete, field-level validation, notices and warnings, plus best-effort warnings for competing redirect managers without touching other plugin data.
* Redirect import/export: CSV and JSON export, preview-based import with validation/warning report, 1 MB / 1000 row limits, duplicate-row detection, cross-row loop blocking during apply and CSV formula protection.
* Redirect storage and frontend: custom table `{$wpdb->prefix}seomila_redirects` via `dbDelta()`, separate `seomila_redirect_settings` option (off by default), `template_redirect` priority 5 for GET/HEAD frontend requests only, indexed source lookups, and cleanup integrated with SeoMila data retention.


= 0.2.1 =
* Setup wizard: added a three-step first-run setup wizard (Basics, Social & Schema, AI Search) for fresh installations with a guarded one-time redirect, Skip/Finish state, incomplete-setup notice, Settings link and compact step status badges in the setup header; existing installations are unaffected.
* Site connections: added a Site connections section to Social & Schema for Google, Bing, Baidu, Yandex, Ahrefs and Pinterest webmaster verification. Accepts a code or a full verification meta tag, extracts and validates the content value server-side, stores six additive `site_verification_*` settings keys, prints homepage-only verification meta tags in Active output mode when no foreign SEO plugin is active, and explains the output rule with the current mode plus a warning when another SEO plugin suppresses output.
* Editor meta box: reorganized the post editor box into accessible SEO, Social, Preview and Content analysis tabs (ARIA tablist with click and arrow/Home/End keyboard navigation, progressive enhancement without JavaScript). SEO holds title, description, canonical URL, robots and JSON import; Social holds social title, social description (empty fields fall back to SEO title and meta description) and social image; Preview holds the search result preview with a Web/Mobile toggle, favicon/site-name/URL attribution and a mobile thumbnail from the social image fallback chain; Content analysis holds an explanatory intro, focus keyword, local results and a collapsible non-scoring editorial checklist with author and last-updated context.
* Content analysis: expanded to 15 local checks with pass/warn/fail/info severities and a notes count; optional/informational checks no longer fail the result; whole-word/phrase keyword matching with a focus keyword density warning; image ALT checks distinguish missing attributes from decorative `alt=""` and review ALT quality (generic/filename/redundant text, length, duplicates, keyword stuffing); link text checks flag generic or empty anchors; soft over-60-character title and over-160-character description display hints with custom vs generated description wording; the shared Engine preserves block boundaries so word and keyword counts stay accurate.
* Administration UI: sidebar Quick links card is now a collapsible native `<details>`/`<summary>` card (open by default, rotating chevron, keyboard focus styling); setup step progress is shown as compact status badges in the header.
* Social overrides: added post meta `_seomila_social_title` and `_seomila_social_description`; Open Graph and Twitter Card titles/descriptions use them when set and otherwise fall back to the resolved SEO title and meta description; cleanup includes both keys.
* Compatibility and data: added `setup_completed`, `setup_step`, `setup_redirect`, `site_verification_google`, `site_verification_bing`, `site_verification_baidu`, `site_verification_yandex`, `site_verification_ahrefs`, `site_verification_pinterest`, `_seomila_social_title` and `_seomila_social_description`; all existing settings, metadata, options, hooks and output modes are preserved.
* Testing: PHPUnit 11 suite under `dev/` with a dedicated test database; 39 tests and 255 assertions pass locally, including setup wizard, site verification, social overrides/fallbacks, meta box tabs/preview, content analysis severities/keyword/ALT/link/editorial checks and security regressions.
* Translations: updated POT and all twelve bundled locales to 754 strings; all locales validated for placeholders and plural forms.

= 0.2.0 =
* Architecture: added shared Content\Engine parser used by editor and AI Search; added Metadata\Context value object consumed by Metadata, OpenGraph and TwitterCards (legacy post/term helpers kept as adapters); added Admin\Components UI helpers.
* Administration: reduced primary navigation to Overview, Content SEO, Social & Schema, AI Search and Settings; consolidated six legacy settings tabs into three pages; added AI Search status card, quick links and contextual tooltips on Overview; updated Help and About links; sidebar Quick links include Artcentar.org below About.
* Design: full administration redesign adapted from the Mila WP Reset design system (teal / amber palette, cream app shell, brand mark, header stats, pill tabs, accordions, sidebar cards, custom form controls and inline SVG icons); shared component styles scoped to plugin screens; admin script loads only on screens that need it.
* Performance: cached resolved metadata context per request, cached taxonomy discovery per request, stopped llms.txt public GET requests from writing the option, and removed duplicate settings tab templates and editor HTML parsing helpers.
* Data and upgrades: settings version upgrade runs idempotently and preserves existing values; all options, post/term meta keys, REST route, hooks and output modes are unchanged.
* Security: password-protected posts are excluded from frontend SEO metadata and article schema; protected `_seomila_*` post/term meta is not exposed via the core WordPress REST API (`show_in_rest => false`), while `/seomila/v1/analysis` is unchanged.
* Maintenance: llms.txt now excludes noindex categories like it excludes noindex posts; removed unused helper methods, icon definitions and an unused component parameter.
* UI: AI Visibility Monitor's Add observation form uses a responsive 12-column layout with consistent control styling and a dedicated action footer.
* Translations: updated POT and bundled locales; added Croatian, Bosnian, Bulgarian, Slovenian, Swedish, Norwegian BokmÃ¥l and Welsh (twelve locales complete for every source string).

= 0.1.0 =
* Plugin foundation: bootstrap, autoloader, activation without data loss.
* Settings storage, validation and six settings screens.
* Dashboard with real status values and configuration warnings.
* SEO metadata fields and gated frontend output (title, description, canonical, robots).
* Term SEO fields for categories, tags, product categories and product tags: title, description, canonical, robots and social image, with REST support and sitemap exclusion for noindex terms.
* Editor meta box with search preview, counters and media picker.
* SEO JSON import in the editor: choose a .json file with title, description and primary_keyword; the matching fields are filled for review before saving. Slug, related keywords and images are not changed.
* One unified SeoMila menu: Dashboard, Settings (tabs), AI Search Optimization (tabs), About and Help.
* Beginner Help page with a quick-start guide, field descriptions, SEO JSON import structure and troubleshooting.
* AI Search admin pages reuse a short-lived cached analysis result, and the editor analysis reuses the parsed document data.
* Mobile-friendly admin with responsive cards/forms and a single admin stylesheet with no external fonts or libraries.
* Open Graph and Twitter Cards with image fallback, including a media library picker for the default social image.
* JSON-LD graph: Organization/Person, WebSite, Article/BlogPosting, BreadcrumbList.
* Native sitemap integration with post type selection and post/term noindex exclusions.
* Local content analysis with an authenticated REST endpoint.
* AI Search Optimization module: ten screens, 56 checks in seven weighted categories, crawler checker, content analysis, schema validator, virtual llms.txt, visibility monitor, recommendations with completion tracking.
* Translations: POT with plural forms and five bundled locales.
