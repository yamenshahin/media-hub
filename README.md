# Media & Marketing Hub — Custom WordPress Theme

[![WordPress](https://img.shields.io/badge/WordPress-1172B7?style=flat-square&logo=wordpress&logoColor=white)](https://wordpress.org/)
[![PHP](https://img.shields.io/badge/PHP_8.2%2B-777BB4?style=flat-square&logo=php&logoColor=white)](https://www.php.net/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS_v4-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)](https://tailwindcss.com/)
[![ACF Pro](https://img.shields.io/badge/ACF_Pro-00E6A1?style=flat-square&logo=wordpress&logoColor=black)](https://www.advancedcustomfields.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript_ES6%2B-F7DF1E?style=flat-square&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)
[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat-square&logo=html5&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3_(RTL_%2F_LTR)-663399?style=flat-square&logo=css&logoColor=white)](https://developer.mozilla.org/en-US/docs/Web/CSS/CSS_logical_properties_and_values)
[![Node.js](https://img.shields.io/badge/Node.js-339933?style=flat-square&logo=nodedotjs&logoColor=white)](https://nodejs.org/)
[![npm](https://img.shields.io/badge/npm-CB3837?style=flat-square&logo=npm&logoColor=white)](https://www.npmjs.com/)
[![WP-CLI](https://img.shields.io/badge/WP_CLI-000000?style=flat-square&logo=wordpress&logoColor=white)](https://wp-cli.org/)
[![GNU Gettext](https://img.shields.io/badge/Gettext_i18n-A42E2B?style=flat-square&logo=gnu&logoColor=white)](https://www.gnu.org/software/gettext/)

A zero-bloat, standalone Arabic-first (`RTL` / `LTR`) WordPress theme engineered for a B2B media, public relations, and digital marketing hub. Built directly on semantic PHP 8.2+ templates, **ACF Pro (`acf-json/`)**, and **Tailwind CSS v4** — with no parent theme and no page-builder runtime overhead.

---

## Requirements & Tech Stack

| Layer | Stack | Notes |
| :--- | :--- | :--- |
| **Theme Runtime** | WordPress `7.x` · PHP `8.2+` | Standalone classic PHP theme (no parent theme, no page-builder plugins). |
| **Content Model** | ACF Pro (`acf-json/`) | Field groups, custom post types, and taxonomies loaded directly from `acf-json/`. |
| **Styling Pipeline** | Tailwind CSS `v4` (`@tailwindcss/cli`) | CSS-first configuration (`src/input.css` → single minified `assets/css/style.min.css`). |
| **Templates & UI** | Semantic HTML5 · Logical CSS (`RTL` / `LTR`) · Vanilla JS (`ES6+`) | Deferred script loading (`strategy => 'defer'`), zero jQuery dependency on the frontend. |
| **Localization (`i18n`)** | GNU Gettext (`.pot` / `.po` / `.mo`) | English source strings (`__()`) compiled to `languages/ar.mo` via `WP-CLI i18n`. |
| **Build Tooling** | Node.js + npm · WP-CLI | Only needed during development for building CSS and compiling translations. |

---

## Architecture Highlights

- **Pages Made of Bands (ACF Flexible Content, Not a Page Builder):** A page is an ordered list of *bands* — finished sections such as a hero, a pinned scroll story or a packages block. Each band is one layout of a single Flexible Content field (`acf-json/group_mh_page_bands.json`) and one template part in `template-parts/bands/` that receives its content as an array. Bands can be added, removed and reordered in the admin, nothing else: there are no generic "text" or "columns" layouts. Where a band was designed in more than one way it carries a *look* choice. Every band stands alone — its own background *tone* (a named set of background, text, accent and button colours in `src/css/tones.css`), its own motion, no page-wide IDs — so it can sit anywhere on any page.
- **Content Entered Once:** Site facts, contact details, the platforms and departments, the recognitions, the request form's wording and packages live in the database (an ACF options page and post types, all defined in `acf-json/`), and every band that shows them reads the same entry. Band text can name a fact as `{placeholder}`. The theme itself ships structure and generic interface words only.
- **Inner Pages on Their Own Bands:** Pages such as About, Awards, Platforms, Contact and the legal documents are built from bands designed for their content (a headline with reels set in its lines, reading lines, a deck of stacking cards, a ledger with audience bars, a document column with a progress rail), not from the landing pages' bands. A part inside a band can wear a tone of its own (a deck card, a prompt), using the same tone variables.
- **Self-Hosted Fonts, No Third-Party Requests:** Alexandria and IBM Plex Sans Arabic are served from `assets/fonts/` (SIL Open Font License); icons are inline SVG. The one exception is the map band, which embeds a map frame, lazily, on the page that carries it.
- **Progressive Reels:** Video loops are mounted only when their slot nears the screen and play only while visible; until then each slot is a poster frame (`inc/media.php`, `assets/js/site.js`).
- **Single Stylesheet & Zero Block Bloat:** `functions.php` unloads WordPress's default block library (`wp-block-library`, `wp-block-library-rtl`), classic theme styles, and inline global styles (`wp_enqueue_global_styles` in both `<head>` and `wp_footer`). Every page serves **1 compiled stylesheet** (`assets/css/style.min.css`) and **1 deferred script** (`assets/js/site.js`), cache-busted automatically via `filemtime()`.
- **Tailwind CSS v4 (CSS-First):** Configured directly in `src/input.css` using `@theme` tokens and `@source` globs scanning all `.php` templates and `assets/js/*.js` files — no `tailwind.config.js` required.
- **Native Bidirectional (`RTL` + `LTR`) Layout:** All templates and `@layer components` rules use logical utilities and properties (`ms-`, `pe-`, `ps-`, `start-`, `border-s`, `margin-inline`), allowing the same CSS to render natively in both Arabic (`dir="rtl"`) and English (`dir="ltr"`).
- **Version-Controlled Content Model (`acf-json/`):** ACF Pro automatically saves and loads field groups, custom post types, and custom taxonomies from `acf-json/`, keeping schema changes reviewable in Git across Local, Staging, and Production.
- **Clean Gettext Localization:** All UI strings in PHP templates use English source strings under the `media-hub` text domain, with Arabic translations maintained in `languages/ar.po` (including full 6-form Arabic pluralization rules) and compiled to `languages/ar.mo`.

---

## Repository Structure

```text
media-hub/
├── acf-json/                  # ACF Pro Local JSON: page bands, site facts, packages, case studies, experts
├── assets/
│   ├── css/
│   │   └── style.min.css      # Compiled & minified Tailwind CSS v4 bundle (enqueued)
│   ├── fonts/                 # Self-hosted woff2 (Arabic + Latin subsets)
│   └── js/
│       └── site.js            # Deferred vanilla JS: header sheets, cart, reels, band motion
├── inc/
│   ├── assets.php             # Enqueues, font preloads, unloaded WordPress block styles
│   ├── bands.php              # Band layouts, tones, and the loop that renders a page
│   ├── media.php              # Reel slots and pictures
│   ├── packages.php           # Packages: the shared source bands and the cart read
│   ├── sources.php            # Case studies, experts, platforms and departments, recognitions; cross-band links; inline icons
│   └── site.php               # Site facts, {placeholders}, strokes, breadcrumbs, prices, menus, brand marks
├── languages/
│   ├── ar.mo                  # Compiled Arabic translation catalogue
│   ├── ar.po                  # Arabic Gettext translations
│   └── media-hub.pot          # Portable Object Template generated via WP-CLI
├── src/
│   ├── input.css              # Tailwind CSS v4 entry: imports the partials below
│   └── css/                   # Tokens, base, shared parts, tones, header, keyframes
│       └── bands/             # One stylesheet per band
├── template-parts/
│   ├── bands/                 # One template part per band (heroes, story, panels, proof, deck, ledger, document, …)
│   └── site/                  # Mini cart, request form
├── footer.php                 # Site footer & footer navigation
├── functions.php              # Theme setup and includes
├── header.php                 # Document head, brand marks, sticky header, phone menu
├── index.php                  # Semantic fallback loop template
├── page.php                   # Pages: the page's bands in order
├── screenshot.png             # Theme thumbnail shown under Appearance → Themes (a drawing, no site content)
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
