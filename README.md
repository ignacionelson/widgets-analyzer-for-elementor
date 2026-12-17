# Widgetoscope – Widget Usage Audit for Elementor

A comprehensive WordPress plugin that analyzes and tracks Elementor widget usage across all content types in your WordPress site.

> **Note**: This plugin was built as an experiment using [Cursor](https://cursor.sh), an AI-powered code editor, and [Google's Gemini](https://gemini.google.com), to explore the capabilities of AI-assisted development for WordPress plugins.

## Features

### 🔍 **Comprehensive Analysis**
- Analyzes all posts, pages, and custom post types
- Automatically detects and lists all available custom post types
- Scans Elementor builder content for widget usage
- Tracks widget instances and frequency

### 📊 **Dashboard Interface**
- **Dashboard Tab**: Overview with summary cards and analysis controls
- **Widget Statistics Tab**: Detailed widget usage statistics
- **Content Types Tab**: Analysis breakdown by content type

### 📈 **Detailed Statistics**
- Total content analyzed
- Unique widgets found
- Total widget instances
- Widget usage per content type
- Content count per widget

### 🔍 **Detailed Views**
- View all content using a specific widget
- See widget usage within specific content types
- Modal popups for detailed information
- Direct links to edit content

## Installation

### For End Users

1. **Upload the Plugin**
   - Upload the `widgetoscope-widget-usage-audit-for-elementor` folder to your `/wp-content/plugins/` directory
   - Or zip the folder and upload via WordPress admin

2. **Activate the Plugin**
   - Go to **Plugins** > **Installed Plugins**
   - Find "Widgetoscope – Widget Usage Audit for Elementor" and click **Activate**

3. **Access the Dashboard**
   - Navigate to **Widgetoscope** in your WordPress admin menu
   - The plugin requires Elementor to be installed and activated

### For Developers

1. **Clone the Repository**
   ```bash
   git clone https://github.com/ignacionelson/widgets-analyzer-for-elementor.git
   cd widgets-analyzer-for-elementor
   ```

2. **Install Dependencies**
   ```bash
   npm install
   npm run update-chartjs
   ```

3. **Build a zip for WordPress.org**
   ```bash
   npm run zip
   ```
   This creates `dist/widgetoscope-widget-usage-audit-for-elementor-<version>.zip` without the development files listed in `.distignore`.

**Note**: The plugin includes Chart.js locally to comply with WordPress plugin guidelines. Use `npm run update-chartjs` to update the local Chart.js file after updating dependencies.

## Usage

### Running Analysis

1. **Access the Dashboard**
   - Go to **Widgetoscope** in your admin menu
   - You'll see the main dashboard with summary cards

2. **Run Analysis**
   - Click the **"Run Analysis"** button
   - The plugin scans your content in batches of 50 items
   - A progress bar shows how many items have been analyzed
   - Results will be stored in a custom database table

3. **View Results**
   - **Dashboard**: Overview of analysis results
   - **Widget Statistics**: See which widgets are used most, and which are unused.
   - **Content Types**: Breakdown by post type

### Understanding the Results

#### Dashboard Overview
- **Total Content Analyzed**: Number of posts/pages with Elementor content
- **Unique Widgets Found**: Different widget types discovered
- **Total Widget Instances**: Total count of all widget usages
- **Content Types**: Number of different post types analyzed

#### Widget Statistics
- **Widget Name**: Display name and technical name
- **Content Count**: How many pieces of content use this widget
- **Total Usage**: Total instances of this widget across all content
- **Content Types**: Which post types use this widget
- **View Details**: Click to see all content using this widget

#### Content Types Analysis
- **Content Type**: Post type name and technical name
- **Content Count**: Number of items of this type analyzed
- **Unique Widgets**: Different widget types used in this content type
- **Total Widgets**: Total widget instances in this content type
- **View Widgets**: Click to see widgets used in this content type

## Database Structure

The plugin creates a custom table `{prefix}wafe_widget_analysis`, with one row per (post, widget type):

```sql
CREATE TABLE {prefix}wafe_widget_analysis (
    id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    post_id bigint(20) unsigned NOT NULL,
    post_type varchar(50) NOT NULL,
    post_title varchar(255) NOT NULL DEFAULT '',
    widget_name varchar(100) NOT NULL,
    widget_count int(11) unsigned NOT NULL DEFAULT 1,
    analysis_date datetime NOT NULL, -- GMT
    PRIMARY KEY (id)
);
```

The table and the `wafe_db_version` option are removed when the plugin is deleted (`uninstall.php`).

## Requirements

- **WordPress**: 6.2 or higher
- **Elementor**: Any recent version (declared with the `Requires Plugins` header)
- **PHP**: 7.4 or higher
- **MySQL**: 5.6 or higher

## Security

- All AJAX requests are protected with nonces and a `manage_options` capability check
- Input is unslashed, sanitized and validated against allowed values
- All SQL goes through `$wpdb->prepare()` (table names use `%i`)
- Data from user content (post titles, widget names) is inserted in the admin page as text, never as HTML
- CSV exports are protected against spreadsheet formula injection

## Troubleshooting

### Plugin Not Working
1. **Check Elementor**: Ensure Elementor is installed and activated
2. **Check Permissions**: Make sure you have administrator privileges
3. **Check PHP Version**: Ensure PHP 7.4 or higher is installed

### No Data Found
1. **Run Analysis**: Click "Run Analysis" to scan your content
2. **Check Content**: Ensure you have posts/pages with Elementor content
3. **Check Post Status**: Only published content is analyzed

### Performance Issues
1. **Large Sites**: Analysis may take time on sites with many posts
2. **Server Resources**: Ensure adequate memory and processing time
3. **Database**: Check if your database can handle the custom table

## Support

For support and feature requests, please contact the plugin developer.

## Changelog

### Version 1.0.1
- Elementor internal items (with no name) are no longer listed as unused widgets
- Content type names instead of internal codes in the widget statistics table
- Grey "Others" slice in the distribution chart

### Version 1.0.0
- Initial release
- Comprehensive widget analysis
- Dashboard interface with tabs
- Detailed statistics and reporting
- Modal popups for detailed views
- Responsive design
- Security features and data validation
- **Export functionality**: Export analysis data in CSV and JSON formats
- **Charts and graphs**: Interactive visualizations using Chart.js 4.6.3 (loaded locally)
  - Widget usage bar charts
  - Content types doughnut charts
  - Widget distribution pie charts
  - Top widgets bar charts
  - Dashboard overview chart
- **Advanced filtering and sorting**:
  - Real-time search functionality for widgets and content types
  - Sortable columns with visual indicators
  - Multiple sort options (name, count, usage)
  - Ascending/descending order controls
  - Reset filters functionality
  - Responsive filter layout
- **Enhanced user experience**:
  - Client-side filtering and sorting for instant results
  - Improved responsive design for mobile devices
  - Better visual feedback for sorting states

## License

This plugin is licensed under the GPL v2 or later.

---

**Note**: This plugin is designed to work with Elementor and will show a notice if Elementor is not active. Make sure Elementor is installed and activated before using this plugin. 