# Media & Marketing Hub — Custom WordPress Theme

[![WordPress](https://img.shields.io/badge/WordPress-1172B7?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP_8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS_v4-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com/)
[![ACF Pro](https://img.shields.io/badge/ACF_Pro-00E6A1?style=flat-square&logo=wordpress&logoColor=black)](https://www.advancedcustomfields.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript_ES6%2B-F7DF1E?style=flat-square&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3_Logical_RTL%2FLTR-1572B6?style=flat-square&logo=css3&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_logical_properties_and_values)
[![MySQL](https://img.shields.io/badge/MySQL_8-4479A1?style=flat-square&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![LiteSpeed](https://img.shields.io/badge/LiteSpeed-2C5AA0?style=flat-square&logo=litespeed&logoColor=white)](https://www.litespeedtech.com/)
[![Nginx](https://img.shields.io/badge/Nginx-009639?style=flat-square&logo=nginx&logoColor=white)](https://nginx.org/)
[![Cloudflare](https://img.shields.io/badge/Cloudflare-F38020?style=flat-square&logo=cloudflare&logoColor=white)](https://www.cloudflare.com/)
[![Rank Math SEO](https://img.shields.io/badge/Rank_Math_SEO-6941C6?style=flat-square&logo=wordpress&logoColor=white)](https://rankmath.com/)
[![Node.js](https://img.shields.io/badge/Node.js-339933?style=flat-square&logo=nodedotjs&logoColor=white)](https://nodejs.org/)
[![npm](https://img.shields.io/badge/npm-CB3837?style=flat-square&logo=npm&logoColor=white)](https://www.npmjs.com/)
[![WP-CLI](https://img.shields.io/badge/WP_CLI-000000?style=flat-square&logo=wordpress&logoColor=white)](https://wp-cli.org/)
[![GNU Gettext](https://img.shields.io/badge/i18n_Gettext_(.po%2F.mo)-0F766E?style=flat-square)](https://www.gnu.org/software/gettext/)
[![Git](https://img.shields.io/badge/Git-F05032?style=flat-square&logo=git&logoColor=white)](https://git-scm.com/)

A zero-bloat, standalone Arabic-first (`RTL` / `LTR`) WordPress theme engineered for a B2B media, public relations, and digital marketing hub. Built directly on semantic PHP 8.2+ templates, **ACF Pro (`acf-json/`)**, and **Tailwind CSS v4** — with no parent theme and no page-builder runtime overhead.

---

## Requirements & Tech Stack

| Layer | Stack | Notes |
| :--- | :--- | :--- |
| **CMS & Runtime** | WordPress `7.x` · PHP `8.2+` / `8.3` | Standalone theme (no parent theme, no page-builder plugins). |
| **Custom Fields & Schema** | ACF Pro (`acf-json/`) | Field groups, custom post types, and taxonomies version-controlled in `acf-json/`. |
| **Styling Pipeline** | Tailwind CSS `v4` (`@tailwindcss/cli`) | CSS-first configuration (`src/input.css` → single minified `assets/css/style.min.css`). |
| **Frontend Scripting** | Vanilla JavaScript (`ES6+`) | Deferred script loading (`strategy => 'defer'`), zero jQuery dependency on the frontend. |
| **Directionality & i18n** | Logical CSS (`RTL` / `LTR`) + GNU Gettext | English source strings (`__()`) compiled to `languages/ar.mo` via `WP-CLI i18n`. |
| **SEO & Edge Delivery** | Rank Math SEO · LiteSpeed / Nginx · Cloudflare | Clean semantic markup, structured metadata, and edge-cached delivery. |
| **Tooling** | Node.js + npm · WP-CLI · MySQL `8` · Git | Build-time CSS compilation and CLI-driven localization/cache workflows. |

---

## Architecture Highlights

- **Single Stylesheet & Zero Block Bloat:** `functions.php` unloads WordPress's default block library (`wp-block-library`, `wp-block-library-rtl`), classic theme styles, and inline global styles (`wp_enqueue_global_styles` in both `<head>` and `wp_footer`). Every page serves **1 compiled stylesheet** (`assets/css/style.min.css`) and **1 small deferred script** (`assets/js/site.js`), cache-busted automatically via `filemtime()`.
- **Tailwind CSS v4 (CSS-First):** Configured directly in `src/input.css` using `@theme` tokens and `@source` globs scanning all `.php` templates and `assets/js/*.js` files — no `tailwind.config.js` required.
- **Native Bidirectional (`RTL` + `LTR`) Layout:** All templates and `@layer components` rules use logical utilities and properties (`ms-`, `pe-`, `ps-`, `start-`, `border-s`, `margin-inline`), allowing the same CSS to render natively in both Arabic (`dir="rtl"`) and English (`dir="ltr"`).
- **Version-Controlled Content Model (`acf-json/`):** ACF Pro automatically saves and loads field groups, custom post types, and custom taxonomies from `acf-json/`, keeping schema changes reviewable in Git across Local, Staging, and Production.
- **Clean Gettext Localization:** All UI strings in PHP templates use English source strings under the `media-hub` text domain, with Arabic translations maintained in `languages/ar.po` (including full 6-form Arabic pluralization rules) and compiled to `languages/ar.mo`.

---

## Repository Structure

```text
media-hub/
├── acf-json/                  # ACF Pro Local JSON (field groups, post types, taxonomies)
├── assets/
│   ├── css/
│   │   └── style.min.css      # Compiled & minified Tailwind CSS v4 bundle (enqueued)
│   └── js/
│       └── site.js            # Deferred vanilla JS (accessible mobile navigation toggle)
├── languages/
│   ├── ar.mo                  # Compiled Arabic translation catalogue
│   ├── ar.po                  # Arabic Gettext translations
│   └── media-hub.pot          # Portable Object Template generated via WP-CLI
├── src/
│   └── input.css              # Tailwind CSS v4 entry (@theme tokens & WP component layers)
├── footer.php                 # Site footer & footer navigation
├── functions.php              # Theme setup, asset pipeline, and block-style dequeueing
├── header.php                 # Document head, skip-link, custom logo & responsive nav
├── index.php                  # Semantic fallback loop template
├── package.json               # Tailwind CSS v4 CLI build & watch scripts
└── style.css                  # WordPress theme metadata header only (not enqueued)
```

---

## Development

### 1. Setup

```bash
cd wp-content/themes/
git clone https://github.com/yamenshahin/media-hub.git
cd media-hub
npm install
```

Activate **Media & Marketing Hub Theme** and ensure **ACF Pro** is active so definitions in `acf-json/` load automatically.

### 2. Building CSS

```bash
# Watch mode during development
npm run dev

# Minified production build
npm run build
```

Commit the rebuilt `assets/css/style.min.css` alongside template or `src/input.css` changes.

### 3. Updating Translations (`i18n`)

```bash
# Regenerate POT template after adding or changing translatable strings
wp i18n make-pot . languages/media-hub.pot --domain=media-hub --exclude=node_modules,acf-json,src,assets/css,languages --skip-js

# Compile languages/ar.po -> languages/ar.mo
wp i18n make-mo languages/ar.po languages
```

### 4. After Deploying

```bash
wp rewrite flush
wp cache flush
```

---

## Got a Project in Mind?

If you're looking for a consultant, or full-stack dev to build, scale, or optimize your next project, let's chat!

- **Email:** [yamenshahin@gmail.com](mailto:yamenshahin@gmail.com)
- **WhatsApp:** [+201097444740](https://wa.me/201097444740)
- **GitHub:** [github.com/yamenshahin](https://github.com/yamenshahin)
