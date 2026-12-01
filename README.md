# Simple Custom Portfolio

A lightweight WordPress plugin for showcasing portfolio projects: a Portfolio post type with project types and categories, multi-image galleries (each image with its own description and optional external link), three front-end layouts (grid, masonry, cards), category filtering, pagination, and a swipeable lightbox with the project description alongside.

- **Requires:** WordPress 6.3+, PHP 8.0+
- **Dependencies:** none (no jQuery or third-party libraries on the front end)
- **License:** GPL-2.0-or-later

## Installation

1. Download this repository as a ZIP (**Code → Download ZIP**), or zip the `simple-custom-portfolio` folder.
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, upload the ZIP and click **Activate**.
   Or copy the folder into `wp-content/plugins/` and activate it from **Plugins**.
3. Add projects under **Portfolio → Add Project**.
4. Put the shortcode on any page.

> If you download the ZIP from GitHub, the folder inside may be named after the repository (for example `simple-custom-portfolio-main`). WordPress still installs it correctly.

## Shortcode

```text
[simple_portfolio]
[simple_portfolio style="masonry" columns="4"]
[simple_portfolio style="cards" per_page="6" type="web-design" category="branding,ecommerce" filter="no"]
```

| Attribute  | Default | Values |
|------------|---------|--------|
| `style`    | `grid`  | `grid`, `masonry`, `cards` |
| `per_page` | `9`     | 1–100 |
| `columns`  | `3`     | 1–6 |
| `type`     | (all)   | Comma-separated Project Type slugs |
| `category` | (all)   | Comma-separated Project Category slugs (also limits the filter bar) |
| `filter`   | `yes`   | `yes` / `no` – show the category filter bar |
| `orderby`  | `date`  | `date`, `title`, `menu_order`, `modified`, `rand` |
| `order`    | `DESC`  | `ASC`, `DESC` |

`[portfolio]` works as a short alias unless your theme or another plugin already uses that shortcode.

## Customizing

CSS variables (add to your child theme's `style.css`):

```css
.scp-portfolio { --scp-accent: #c8336b; --scp-accent-soft: #e594b0; --scp-gap: 20px; --scp-radius: 10px; }
```

Filters (add to your child theme's `functions.php`):

| Filter | Purpose |
|--------|---------|
| `scp_portfolio_slug` | URL base for projects (default `portfolio`; re-save Permalinks after changing) |
| `scp_register_shortcode_alias` | Return `false` to skip registering `[portfolio]` |
| `scp_query_args` | Modify the `WP_Query` arguments |
| `scp_empty_message` | Text shown when there are no projects |
| `scp_lightbox_image_size` | Image size used in the lightbox (default `large`) |
| `scp_excerpt_words` | Card excerpt length (default 22) |

## File structure

```text
simple-custom-portfolio.php      Plugin header, activation/deactivation, bootstrap
includes/class-scp-post-types.php Post type, taxonomies, image sizes
includes/class-scp-meta-boxes.php "Project Images" meta box and secure save
includes/class-scp-shortcode.php  Shortcode, layouts, filter, pagination, assets
assets/js/scp-lightbox.js         Dependency-free lightbox (swipe, keyboard, a11y)
assets/js/scp-admin.js            Media picker, sortable image rows
assets/css/                       Front-end and admin styles
```

## Notes

- Deactivating unregisters the post type and flushes permalinks; your projects are kept and return when you reactivate.
- Existing uploads use the nearest image size until thumbnails are regenerated.
- Two portfolios on the same page share the `scp_cat` / `scp_page` URL parameters.
