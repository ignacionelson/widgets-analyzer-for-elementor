# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

A WordPress plugin (no build step for PHP) that scans published content for Elementor widget usage, stores the results in a custom table, and shows them in an admin page with tables, modals, charts and export. Requires WordPress 6.2+ (for `%i` in `$wpdb->prepare()`), PHP 7.4+, and Elementor (`Requires Plugins: elementor`).

It targets the WordPress.org plugin directory. A first submission was rejected, so all code must follow the [Detailed Plugin Guidelines](https://developer.wordpress.org/plugins/wordpress-org/detailed-plugin-guidelines/) and pass the **Plugin Check** plugin.

## Commands

- `npm run build` — installs npm deps and copies Chart.js into `assets/js/chart.js`.
- `npm run update-chartjs` — copies `node_modules/chart.js/dist/chart.umd.js` to `assets/js/chart.js` and strips its source map line. After an update, also bump `CHARTJS_VERSION` in `includes/class-wafe-plugin.php` and the version in `readme.txt`.
- `npm run zip` (`bin/build-zip.sh`) — builds `dist/widgetoscope-widget-usage-audit-for-elementor-<version>.zip`, leaving out everything in `.distignore`. Use this zip for WordPress.org, never a zip of the raw folder.
- `php -l <file>` / `node --check assets/js/admin.js` — the only checks available. There are no tests or linters; real testing needs a WordPress install with Elementor active.

WordPress.org listing images (icon, banner, screenshots) live in `.wordpress-org/` (sources in `.wordpress-org/source/`). They are excluded from the zip and go in the SVN `assets/` folder, not in `trunk/`. Releases are published by copying the built zip contents to SVN `trunk/` and `tags/<version>/`.

`assets/js/chart.js` is a committed vendored file. Do not edit it by hand. Chart.js must stay local (no CDN), per WordPress.org rules.

## Architecture

Entry point: `widgetoscope-widget-usage-audit-for-elementor.php`. It defines the `WAFE_*` constants, requires the classes, and on `plugins_loaded` creates `WAFE_Plugin` only if `elementor/loaded` has fired. The table is created on activation and again on `admin_init` whenever the `wafe_db_version` option differs from `WAFE_DB_VERSION` (bump that constant to run a schema change through `dbDelta`). `uninstall.php` drops the table and option on every site.

Classes in `includes/`:

- `WAFE_Plugin` — the hub. Admin menu (slug `widgetoscope-widget-usage-audit-for-elementor`), assets (only on that page), and **all `wp_ajax_wafe_*` handlers**. Every handler starts with `verify_ajax_request()` (nonce `wafe_nonce` + `manage_options`) and reads input through `post_text()`. Export is a normal form submit in a new tab, so it reports errors with `wp_die()`, not JSON.
- `WAFE_Analyzer` — the scan. `analyze_batch($offset)` processes 50 posts per call (offset 0 first **clears the table**). The browser calls `wafe_analyze` repeatedly until `done`. It queries published posts with `_elementor_edit_mode = builder` across public post types + `elementor_library` / `elementor-hf` (filterable via `wafe_post_types`), decodes `_elementor_data`, and walks `elements[]` counting `widgetType`. It also wraps Elementor's `widgets_manager` for display names and the list of registered widgets.
- `WAFE_Database` — owns `{prefix}wafe_widget_analysis` (one row per post + widget type with a count; `analysis_date` is stored in GMT). All aggregate queries live here.
- `WAFE_Admin` — renders the tabs (dashboard, widgets, content types, charts, export). The widgets tab merges DB stats with all registered Elementor widgets to show used / unused. `WAFE_Admin::format_date()` converts stored GMT dates for display.

Frontend: `assets/js/admin.js` (jQuery). Config comes from `wp_localize_script` as the `wafeAdmin` global (`ajaxUrl`, `nonce`, `strings`). Any table with class `wafe-filter-table` is sorted and filtered client-side using `data-*` attributes on its rows; the table's own `data-search/-status/-sort/-order/-reset` attributes point to its controls. Charts are any `canvas[data-chart][data-chart-type]`.

## Conventions

- Prefix everything with `wafe_` / `WAFE_` / `wafe-` (functions, constants, options, AJAX actions, nonce, table, script handles, CSS classes). The old `ewa` prefix was too short for WordPress.org.
- Text domain: `widgetoscope-widget-usage-audit-for-elementor`. Escape all output, `wp_unslash()` + sanitize all input, and use `$wpdb->prepare()` with `%i` for the table name.
- In JS, server data (post titles, widget names) comes from user content: insert it with `.text()` or `$('<a>', {href})`, never by concatenating HTML.
- All user-facing JS strings go in the `strings` array in `enqueue_admin_scripts()` so they are translatable.
- The plugin version appears in the plugin header, `WAFE_PLUGIN_VERSION`, `readme.txt` (`Stable tag` + changelog) and `package.json`. Keep them in sync.
