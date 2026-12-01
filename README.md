# Simple Custom Portfolio 2.0.0

A lightweight WordPress portfolio manager developed by [The Geekly Gal](https://projects.thegeeklygal.com/), an indie WordPress developer. **KISS: Keep It Simple, Stupid.**

## How to use
1. Install and activate the ZIP. Go to **Portfolios → All Portfolios**.
2. Create a portfolio, set its name, cover, description, optional type label and project types (one per line). Set layout, columns, spacing, colors, radius and title size. Save.
3. Add projects with names, descriptions, optional links, cover images, gallery images and project types.
4. Copy the portfolio-specific shortcode and paste into Gutenberg, Elementor or another shortcode-compatible builder. Example: `[simple_portfolio id="YOUR-PORTFOLIO-ID"]`. Optional overrides: `layout="masonry" columns="3"`.
5. Click a project to open a gallery with image navigation, thumbnails, project details and optional website link. On small screens details appear below the gallery.

## Storage and permissions
No custom post type, block editor or ACF dependency. Structured portfolio and project records are stored in a non-autoloaded WordPress option; images remain in the Media Library. Administrator access is required. Intended for small to medium portfolios, not a large multi-editor content system. No independent project URLs.

## Upgrading from 1.x
Back up the database and files, preferably test on staging. Use **Import published projects from v1.x** once; this creates an Imported Portfolio and leaves old posts untouched. Titles, text, cover, gallery IDs, types/categories and the first available image link are imported. Individual image descriptions and individual links are not retained in the new project records. Drafts and private posts are not imported. Old settings and shortcode attributes other than layout/style and columns are not carried over. Existing shortcode without ID selects imported portfolio (or the sole portfolio). Replace legacy shortcodes with explicit IDs and redirect old project URLs as needed. Do not delete the old posts until you've verified the import. The plugin does not delete data on deactivation.

## Requirements
WordPress 6.3+, PHP 8.0+, modern browser with native dialog support. GPL-2.0-or-later.
