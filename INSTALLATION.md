# Quick Installation Guide

## Method 1: Manual Upload

1. **Download the Plugin**
   - Download the `widgetoscope-widget-usage-audit-for-elementor` folder
   - Or copy the entire folder to your computer

2. **Upload to WordPress**
   - Upload the `widgetoscope-widget-usage-audit-for-elementor` folder to `/wp-content/plugins/`
   - The path should be: `/wp-content/plugins/widgetoscope-widget-usage-audit-for-elementor/`

3. **Activate the Plugin**
   - Go to WordPress Admin → Plugins → Installed Plugins
   - Find "Widgetoscope – Widget Usage Audit for Elementor"
   - Click "Activate"

## Method 2: ZIP Upload

1. **Create ZIP File**
   - Run `npm run zip` in the plugin folder
   - The zip is created in `dist/`, without development files

2. **Upload via WordPress**
   - Go to WordPress Admin → Plugins → Add New
   - Click "Upload Plugin"
   - Choose your ZIP file
   - Click "Install Now"
   - Click "Activate Plugin"

## First Use

1. **Access the Dashboard**
   - Look for "Widgetoscope" in your WordPress admin menu
   - Click to open the dashboard

2. **Run Analysis**
   - Click "Run Analysis" button
   - Wait for the analysis to complete
   - View results in the different tabs

## Requirements

- WordPress 6.2+
- Elementor plugin (must be active)
- PHP 7.4+
- Administrator privileges

## Troubleshooting

- **Plugin not showing**: Make sure Elementor is activated
- **No data found**: Run the analysis first
- **Permission errors**: Ensure you're logged in as administrator 