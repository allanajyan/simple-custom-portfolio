# Simple Custom Portfolio 2.4.0

A lightweight portfolio manager by an indie WordPress developer who didn't want to pay for a premium plugin just to showcase their own work. Multiple portfolios, project galleries, and simple display controls.

Developed by [The Geekly Gal](https://projects.thegeeklygal.com/). **KISS: Keep It Simple, Stupid.**

## How to use
1. Install and activate the ZIP. Go to **Portfolios → All Portfolios**.
2. Create a portfolio, set its name, cover, description, optional type label and project types (one per line). Save to open the Projects tab. Use Portfolio Details, Project Types and Display Settings to manage the collection.
3. Click **Add Project** to add projects with names, descriptions, optional links, cover images, gallery images and project types.
4. Copy the portfolio-specific shortcode and paste into Gutenberg, Elementor or another shortcode-compatible builder. Example: `[simple_portfolio id="YOUR-PORTFOLIO-ID"]`. Optional overrides: `layout="masonry" columns="3"`.
5. Click a project to open a gallery with image navigation, thumbnails, project details and optional website link. On small screens details appear below the gallery.

## Appearance customization
Display Settings groups controls into expandable Layout & general, Project titles & hover styling, Cover images, Filter appearance, and Pagination sections. Save once to apply all changes. Display Settings includes title visibility (always, hover/focus or hidden), font family, weight, alignment, padding, normal and hover colors, cover image fit and position, image hover effects, and filter alignment and colors. Custom fonts must already be loaded by the site. Hover-only titles remain visible on touch-only devices; hidden titles remain accessible in the gallery. Filters default to centered.

## Pagination and gallery management
In Display Settings, choose None, Numbered pages, Bullets / dots, Previous / Next or Load More and set 1–100 projects per page. Existing portfolios default to None. Pagination appearance is configurable per portfolio: alignment, font size and weight, spacing, padding, dot size, border width and radius, normal/active/hover colors, navigation labels and project count visibility. Filtering resets pagination; each shortcode instance works independently. Pagination is client-side, so all project markup is rendered initially. Admin projects are searchable and paginated at 12 per page. Rename or clear project types to update assigned projects. Use the Reorder Projects tab to drag projects or move them with arrow buttons, then save. The saved order applies to all frontend layouts and pagination. Gallery images can be reordered by dragging or arrow buttons and removed individually.

## Storage and permissions
No custom post type, block editor or ACF dependency. Structured portfolio and project records are stored in a non-autoloaded WordPress option; images remain in the Media Library. Administrator access is required. Intended for small to medium portfolios, not a large multi-editor content system. No independent project URLs.


## Requirements
WordPress 6.3+, PHP 8.0+, modern browser with native dialog support. GPL-2.0-or-later.
