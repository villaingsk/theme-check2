=== Theme Check2 ===
Contributors: Kref Studio
Requires at Least: 6.0
Tested Up To: 6.8
Requires PHP: 7.4
Stable tag: 0.2.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Tags: themes, audit, lint, performance, security, accessibility

Modern theme auditing plugin with structured checks, runtime probes, JSON export, and WP-CLI support.

== Description ==

Theme Check2 is a modern theme auditing plugin for WordPress themes.

It is designed more like an audit suite than the legacy Theme Check model:

- Structured categories
- Severity-based results
- Static and runtime signals
- Admin UI filters
- JSON export
- WP-CLI integration

Current check categories include:

- General
- Theme Repo
- Security
- Performance
- Accessibility

Current capabilities include:

- Static file collection for PHP, CSS, JS, JSON, block templates, and other assets
- Runtime asset probe for the active theme
- General metadata checks for `style.css`, `theme.json`, `functions.php`, screenshots, and text domain consistency
- Theme repo checks for submission-oriented metadata, screenshot requirements, and Theme URI policy
- Security heuristics for output escaping and input sanitization using token-based PHP analysis
- Performance checks for remote assets, duplicate assets, large files, theme asset size, enqueue scope, footer loading, and CDN references
- Accessibility checks such as `.screen-reader-text` support and `accessibility-ready` tag signaling

Theme Check2 currently exposes:

- Admin screen under `Tools > Theme Check2`
- Filterable scan results by severity and category
- JSON export of the current filtered report
- WP-CLI command: `wp theme-check2 run <theme-slug>`

Example WP-CLI usage:

`wp theme-check2 run twentytwentyfive`

`wp theme-check2 run twentytwentyfive --format=json`

`wp theme-check2 run twentytwentyfive --severity=warning --category=security`

== Important Notes ==

- Runtime checks only run against the currently active theme.
- Security findings are heuristics and should be reviewed by a developer before being treated as definitive vulnerabilities.
- Theme Repo checks are intentionally separated from general engineering checks so commercial or internal themes can still use the plugin with less policy noise.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/theme-check2/`
2. Activate the plugin through the WordPress admin
3. Open `Tools > Theme Check2`
4. Select a theme and run a scan

== Frequently Asked Questions ==

= Is this a replacement for the legacy Theme Check plugin? =

Not exactly. Theme Check2 is built as a modern audit-oriented checker with structured results, runtime probes, and export/CLI workflows. It can overlap with legacy Theme Check in some areas, but it is not a line-by-line clone.

= Does it support WordPress.org theme review checks? =

Partially. Theme Repo checks exist as their own category, but the plugin is not yet a full mirror of every historical WordPress.org review rule.

= Can it scan inactive themes? =

Yes for static checks. Runtime checks are only available for the active theme.

= Can I automate scans? =

Yes. Use the WP-CLI command or export JSON from the admin page.

== Changelog ==

= 0.2.0 - 2026-10-22 =
* Added: Multi-select checkbox filters for Severity and Category with color-coded badge styling.
* Added: Select All / Deselect All quick toggle actions for filter checkboxes.
* Added: Live client-side search and instant table filtering without reloading the page.
* Added: In-browser code snippet preview ("Lihat Kode") displaying contextual lines around reported issues.
* Added: Third-party directory exclusion filtering to ignore node_modules, vendor, .git, tests, dist, and build directories.
* Added: Child theme awareness (exempts index.php requirement for child themes and validates Template header).
* Added: Block theme (Full Site Editing) fallback template support (templates/index.html).
* Added: Dangerous & prohibited PHP functions check (eval, exec, system, passthru, shell_exec, popen, proc_open, base64_decode).
* Added: Deprecated WordPress functions check (create_function, screen_icon, wp_title, get_currentuserinfo, etc.).
* Added: Direct database query preparation check ($wpdb queries lacking prepare()).
* Added: Transient caching for scan results with a manual rescan cache-busting button.
* Added: WP-CLI support for comma-separated multiple severity and category filters.
* Improved: Table layout changed to 100% full width with proportional, compact column sizing and path tooltips.
* Improved: Expanded PHP token analyzer whitelist for WordPress escaping and sanitizing functions.

= 0.1.1 - 2026-06-15 =
* Fixed an issue where the scan ran automatically on page load instead of waiting for form submission.
* Fixed an issue where theme check results were cached and showed stale data after fixing theme files.

= 0.1.0 - 2026-04-2 =
* Initial public scaffold and architecture.
* Added admin scan screen with severity/category filtering.
* Added static checks across general, accessibility, performance, security, and theme repo categories.
* Added runtime asset probe for active theme enqueue inspection.
* Added JSON export support.
* Added WP-CLI support via `wp theme-check2 run`.
* Added token-based PHP analyzer for core security heuristics.
* Added lightweight local test fixtures and test runner.
