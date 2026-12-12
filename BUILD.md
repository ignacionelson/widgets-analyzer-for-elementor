# Build Instructions

This document explains how to build and manage dependencies for the Widgetoscope – Widget Usage Audit for Elementor plugin.

## Prerequisites

- Node.js (version 14 or higher)
- npm (comes with Node.js)

## Dependencies

The plugin uses the following JavaScript dependencies:

- **Chart.js**: For creating interactive charts and graphs

## Build Process

### Initial Setup

1. **Install Dependencies**
   ```bash
   npm install
   ```

2. **Copy Chart.js to Assets**
   ```bash
   npm run update-chartjs
   ```

### Development Workflow

1. **Update Dependencies**
   ```bash
   npm update
   npm run update-chartjs
   ```

2. **Full Build**
   ```bash
   npm run build
   ```

### Available Scripts

- `npm run update-chartjs`: Copy Chart.js from node_modules to `assets/js/chart.js` (and remove its source map reference)
- `npm run build`: Install dependencies and update Chart.js
- `npm run zip`: Build `dist/widgetoscope-widget-usage-audit-for-elementor-<version>.zip` for WordPress.org

When you update Chart.js, also update `CHARTJS_VERSION` in `includes/class-wafe-plugin.php` and the version in `readme.txt`.

## File Structure

```
widgetoscope-widget-usage-audit-for-elementor/
├── assets/
│   ├── js/
│   │   ├── admin.js          # Main admin JavaScript
│   │   └── chart.js          # Local copy of Chart.js
│   └── css/
│       └── admin.css         # Admin styles
├── includes/                  # PHP classes
├── node_modules/             # npm dependencies (gitignored)
├── package.json              # npm configuration
├── .gitignore               # Git ignore rules
└── BUILD.md                 # This file
```

## WordPress Compliance

- All external libraries are loaded locally (no CDN dependencies)
- Chart.js is bundled with the plugin
- No external network requests for JavaScript libraries

## Distribution

When distributing the plugin:

1. Run `npm run build` to ensure all dependencies are up to date
2. Run `npm run zip`. It leaves out everything listed in `.distignore` (`node_modules/`, `package.json`, docs for developers, etc.)
3. The `assets/js/chart.js` file is included in the zip

## Troubleshooting

### Chart.js Not Loading

1. Check that `assets/js/chart.js` exists
2. Run `npm run update-chartjs` to copy the latest version
3. Clear browser cache and WordPress cache

### Build Errors

1. Ensure Node.js and npm are installed
2. Delete `node_modules/` and run `npm install`
3. Check that all file paths are correct 