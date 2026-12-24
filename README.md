# SeoMila

![SeoMila](<seomila/banner.png>)

**Lightweight, independent SEO for WordPress.**  
SEO metadata, social sharing, structured data, native sitemap integration, local AI Search analysis and redirect management, all running on your own site.

![SeoMila administration](<seomila/screenshot-1.png>)

| | |
|---|---|
| **Version** | 0.7.0 |
| **Requires WordPress** | 7.0+ |
| **Tested up to** | 7.2 |
| **Requires PHP** | 8.0+ |
| **License** | GPL-2.0-or-later |
| **Author** | [Cico Zeljko](https://artcentar.org/) |
| **Tags** | seo, meta description, open graph, schema, redirects |

## What is SeoMila?

SeoMila is an independent SEO plugin for WordPress that brings the essential tools for search visibility into one clean, local-first package. It does not require an account, a subscription, an external dashboard or an AI service. All settings are stored in WordPress and every content check runs locally on your site.

The plugin covers the full editorial and technical workflow: SEO titles and descriptions, social sharing tags, a validated JSON-LD graph, native WordPress sitemap filtering, local content analysis, AI Search readiness checks and an optional redirect manager with 404 logging.

### Who it is for

- **Site owners** who want reliable on-page SEO without handing data to a third-party SEO service.
- **Editors and writers** who need clear fields, counters and practical content feedback while writing.
- **Developers and agencies** who want clean WordPress APIs, WP-CLI support, import and export tools and no lock-in.
- **Sites that already use a theme or another SEO plugin** and need a safe Compatibility mode without duplicate meta tags.

## Features

### SEO metadata and editorial workflow

- SEO title, meta description, focus keyword, canonical URL, robots directives and social image for every enabled post type.
- Term SEO fields for public taxonomies attached to enabled post types, including categories, tags, product categories and product tags.
- Metadata templates with the `{title}`, `{site_name}`, `{separator}` and `{category}` placeholders.
- One tabbed editor meta box for the Classic Editor and block editor with **SEO**, **Social**, **Preview** and **Content analysis** tabs.
- Search result preview with a Web/Mobile toggle, favicon and site name attribution, and a mobile thumbnail.
- Character counters, media library picker, social title and social description overrides, and SEO JSON import.
- Live local content analysis with 15 deterministic checks and a non-scoring editorial checklist with author and last-updated context.
- Metadata inheritance rules and fallbacks shared by posts and taxonomy terms.

### Social sharing and structured data

- Open Graph and Twitter Card meta tags.
- Image fallback chain: custom social image, featured image or WooCommerce term image, then the default social image.
- Social title and description overrides with automatic fallback to the resolved SEO title and meta description.
- One validated JSON-LD graph with Organization or Person, WebSite, Article or BlogPosting, and BreadcrumbList nodes.
- Homepage-only webmaster verification meta tags for Google, Bing, Baidu, Yandex, Ahrefs and Pinterest. Enter a verification code or paste a complete meta tag.

### Sitemap and search engine integration

- Filtering for the native WordPress XML sitemap.
- Post type selection and automatic exclusion of noindex posts and taxonomy terms.
- No separate sitemap endpoint or duplicate sitemap system.
- Active, Compatibility and Disabled output modes for safe coexistence with themes and other SEO plugins.

### AI Search Optimization

- Deterministic analysis with 56 checks across 7 weighted categories.
- Crawler access checks for eight AI agents.
- Content structure, answer, entity and source analysis.
- JSON-LD schema validator.
- Optional virtual `/llms.txt` file with manual generation and availability check.
- Manual AI visibility and citation tracking with workflow states.
- Recommendations with completion tracking and weighted scoring.

The AI Search score is an internal diagnostic, not a ranking or citation guarantee. SeoMila uses no AI APIs, no scraping and no external analytics.

### Redirects and 404 management (opt-in)

- Exact, prefix and regex rules with optional suffix carry-over or `$0` to `$9` captures.
- Optional query-string matching conditions with `any`, `exact` and `contains` modes, including multiple condition variants per path.
- Redirect statuses: 301, 302, 307, 308, 410 Gone and 451 Unavailable For Legal Reasons.
- Local destinations and explicitly confirmed external destinations.
- Optional start and end schedules, per-rule hit counters and last-hit timestamps.
- Per-rule query handling, loop and cycle blocking, and chain, overlap and homepage warnings.
- Searchable and filterable rules list with bulk actions.
- CSV and JSON import/export with validation preview and duplicate protection.
- Privacy-friendly 404 Log with grouped paths only, daily WP-Cron retention cleanup and one-click redirect prefill.
- Automatic 301 redirects when published posts or public taxonomy terms change URL.
- Read-only import previews from 12 redirect sources: Redirection, Rank Math, Yoast SEO Premium, SEOPress PRO, All in One SEO, Simple 301 Redirects, Safe Redirect Manager, EPS 301 Redirects, Quick Page/Post Redirect, Pretty Links, Slim SEO and 404 to 301.
- Downloadable `.htaccess` and Nginx snippets. Server files are never changed automatically.
- WP-CLI commands under `wp seomila redirect`: `list`, `add`, `update`, `delete`, `activate`, `deactivate`, `import`, `export`, `stats`, `cleanup-404`, `test` and `server-config`.
- Warnings when another redirect manager is active, without modifying other plugin data.

The Redirects module is disabled by default and works independently of the metadata output mode.

### Administration experience

- Six primary admin sections: **Overview**, **Content SEO**, **Social & Schema**, **AI Search**, **Redirects** and **Settings**.
- First-run setup wizard with three steps: Basics, Social & Schema and AI Search. The redirect runs once for fresh installations and the wizard can be reopened from Settings.
- Overview screen with real status cards, configuration warnings and detected compatibility sources.
- Built-in Help and About pages with a quick-start guide, field explanations, SEO JSON structure and troubleshooting tips.
- Lightweight responsive interface with inline SVG icons, accessible controls, focus styles and no external fonts or frontend libraries.
- Bundled translations for 12 locales: Serbian (Cyrillic), Croatian, Bosnian, Bulgarian, Slovenian, German, Spanish, French, Russian, Swedish, Norwegian Bokmål and Welsh.

## Output modes

| Mode | Behavior |
|---|---|
| **Active** | SeoMila prints metadata unless a known foreign SEO plugin is active. |
| **Compatibility** | Metadata is edited and stored, but nothing is printed. This is the default, so a theme or another SEO plugin does not produce duplicate tags. |
| **Disabled** | Nothing is printed. |

## Privacy and security

- No accounts, telemetry, tracking scripts, external SEO dashboards, AI APIs or scraping.
- Frontend requests stay local. Network requests are limited to administrator-triggered checks and standard plugin update checks:
  - crawler and `llms.txt` checks request this site;
  - the optional broken-link check requests external links found in the analyzed content;
  - the plugin update check fetches a JSON manifest from GitHub through the native WordPress update APIs.
- Capability and nonce checks for administrative actions, strict sanitization, contextual escaping and prepared SQL queries.
- No automatic changes to `robots.txt`, content, `.htaccess` or Nginx configuration.
- Data is preserved on deactivation and uninstall by default. When retention is explicitly disabled, only SeoMila-owned data is removed, including both redirect tables.

## Technical overview

- **Architecture:** namespaced PHP 8.0+ codebase with a small PSR-4-style autoloader and no Composer runtime dependencies.
- **Admin assets:** one stylesheet and one script bundle loaded only on SeoMila screens. No plugin CSS or JavaScript is loaded on the frontend.
- **WordPress APIs:** Settings API, REST API, native update APIs, WP-Cron and WP-CLI.
- **REST API:** namespace `seomila/v1` with `/analysis`, `/settings` and `/settings/core` routes.
- **Frontend hooks:** metadata through standard WordPress filters and actions. Redirects run on `template_redirect` priority 5 and 404 logging on priority 20, only when the Redirects module is enabled.
- **Virtual route:** optional `/llms.txt` served through WordPress rewrite rules, not a physical file.
- **Options:** `seomila_settings`, `seomila_ai_settings`, `seomila_ai_llms`, `seomila_ai_visibility`, `seomila_ai_recommendation_status`, `seomila_redirect_settings` and `seomila_redirect_db_version`.
- **Post and term meta:** keys prefixed with `_seomila_`. Protected meta is not exposed through the core WordPress REST API.
- **Custom tables:** `{$wpdb->prefix}seomila_redirects` and `{$wpdb->prefix}seomila_404_logs`, created and upgraded with `dbDelta()` at schema version 1.3.0.
- **Cron event:** daily `seomila_redirects_cleanup_404` retention and row-cap cleanup.
- **Caching:** per-request settings, metadata context and taxonomy caches; short-lived transients for crawler, link, analysis and `llms.txt` checks; indexed redirect lookups and atomic hit updates.
- **Compatibility detection:** detects common SEO plugins and theme metadata output, then suppresses SeoMila metadata when a foreign provider is active.
- **Updates:** WordPress plugin update APIs backed by a remote JSON manifest with host validation, SSL verification and transient caching.
- **Translations:** `seomila` text domain with 12 bundled `.po` and `.mo` locales and 1100 source strings.

## Installation

1. Copy the `seomila` folder to `/wp-content/plugins/` or upload the plugin archive through the WordPress Plugins screen.
2. Activate SeoMila.
3. Open the SeoMila menu and review the Overview status cards.
4. Choose post types under Content SEO, configure identity and the default social image under Social & Schema, then select an output mode in Settings and save.
5. Enable the Redirects module only when you want SeoMila to manage redirects and 404 logging.

## Requirements

- WordPress 7.0 or newer (tested up to 7.2).
- PHP 8.0 or newer.
- No external runtime dependencies or build step.

## Documentation

- [readme.txt](readme.txt) - complete feature reference, FAQ, screenshots and changelog.
- [CHANGELOG.md](CHANGELOG.md) - release history.
- `docs/` - architecture, compatibility, redirects and feature inventory documentation.
- `SECURITY-AUDIT.md` - security audit report and known scanner baseline.

## License

SeoMila is released under the [GPL-2.0-or-later](https://www.gnu.org/licenses/gpl-2.0.html) license.  
Author: [Cico Zeljko](https://artcentar.org/)
