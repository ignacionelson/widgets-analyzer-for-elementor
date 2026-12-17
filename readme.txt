=== Widgetoscope – Widget Usage Audit for Elementor ===
Contributors: subwaydesign
Tags: elementor, widgets, analytics, audit, page builder
Requires at least: 6.2
Tested up to: 7.2
Requires PHP: 7.4
Requires Plugins: elementor
Stable tag: 1.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

See which Elementor widgets your site uses, where they are used, and which installed widgets are never used.

== Description ==

Widgetoscope scans the Elementor content of your site and shows which widgets are used, how often, and on which pages, posts, templates and custom post types.

It is useful when you want to:

* Find widgets you never use, so you can disable them or remove the add-on that provides them.
* Find every page that uses a given widget before you change or remove it.
* Understand how a site was built when you take over a project.

= Features =

* **Widget statistics:** every widget found, with the number of items that use it and the total number of instances.
* **Unused widgets:** compare the widgets in your content with all the widgets registered in Elementor, including Elementor Pro and third-party add-ons.
* **Content types:** a breakdown per post type (pages, posts, Elementor templates, custom post types).
* **Details:** see every item that uses a widget, with a link to edit it.
* **Charts:** bar, pie and doughnut charts of widget usage.
* **Export:** download the results as CSV or JSON.
* **Search, sort and filter** in every table.

The analysis runs in small batches from your browser, so it also works on large sites.

Widgetoscope is an independent plugin. It is not affiliated with or endorsed by Elementor.

= What is analyzed =

Published content that is edited with Elementor, in all public post types plus Elementor templates. Developers can change the list of post types with the `wafe_post_types` filter.

= Privacy =

This plugin does not send any data to external services and does not track users. Analysis results are stored in a database table on your own site, and are deleted when you delete the plugin.

= Source code and libraries =

The full source code is available on GitHub: https://github.com/ignacionelson/widgets-analyzer-for-elementor

This plugin includes [Chart.js](https://www.chartjs.org/) 4.6.3 (MIT license) in `assets/js/chart.js`. That file is the official minified build from npm. Its readable source is at https://github.com/chartjs/Chart.js. To update it, run `npm run build` in the plugin folder (see BUILD.md in the GitHub repository).

== Installation ==

1. Install and activate Elementor.
2. Upload the plugin to the `/wp-content/plugins/widgetoscope-widget-usage-audit-for-elementor` folder, or install it from the Plugins screen in WordPress.
3. Activate the plugin from the Plugins screen.
4. Go to **Widgetoscope** in the admin menu and click **Run Analysis**.

== Frequently Asked Questions ==

= Does it work with Elementor Pro and third-party widget add-ons? =

Yes. Any widget registered in Elementor is listed, and any widget found in your content is counted.

= Will this plugin slow down my site? =

No. The plugin only runs in the admin area, and only when you run an analysis. It adds nothing to the front end of your site.

= Which content is included? =

Published items that are edited with Elementor. Drafts, private items and items not built with Elementor are not included.

= Are the results updated automatically? =

No. Run the analysis again after you make changes to your content. Each run replaces the previous results.

= Who can use it? =

Only users with the `manage_options` capability (administrators).

== Screenshots ==

1. Dashboard with summary cards and the overview chart.
2. Widget statistics, with used and unused widgets.
3. Charts tab.

== Changelog ==

= 1.0.1 =
* Elementor's internal items (with no name) are no longer listed as unused widgets.
* The widget statistics table shows content type names instead of internal codes.
* The "Others" slice in the distribution chart is now grey.

= 1.0.0 =
* Initial release.

== Upgrade Notice ==

= 1.0.1 =
Small display fixes.

= 1.0.0 =
Initial release.
