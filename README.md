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
- **Services: One Template, Prices Entered Once:** A service that is sold is a post of its own type (`mh_service`) holding its text, its packages (compared row by row), its single services and their prices. Every service page wears the same bands in the same order, built from those fields, and a band the service has nothing for is left out (`inc/services.php`, `single-mh_service.php`). The "from" price, the related services and the counts on the services page are worked out, never typed. The services page lists every service by group as price lists under a pinned bar of the groups. The hero of a service page sells: it names one item at its own price (the most requested package, the middle one when none is marked, the main single service when there are no packages) and its button adds that item to the order at once; the order bar's empty state repeats it. A service sold by quote keeps one button to the order form.
- **Every Price Read From One Place, Offers on Top:** No price is typed on a page. A price is entered once, on a service's own row (a package or a single service), and a band only names what it shows: a card of the packages band names one row and shows its name, line and price; a block that stands for several services shows the lowest "from" among them; a platform names its service (`inc/prices.php`). Change a price on the service and every page, the sample order of the workflow band and the cart follow. Two kinds of offer sit on top: a row's own offer price with a first and a last day, for the whole site (mirrored to its product as a scheduled sale), and a page's offer, a coupon of the shop's with an end date that the page's cards show (the normal price struck through, the offer price, the last day) and that is taken along when a card is added from that page. A buyer never gets an offer and the bundle discount together: the cart charges every line at its normal price and gives one discount line, the larger of the two.
- **The Theme's Own Cart, WooCommerce Behind It:** The cart is the theme's own markup (a button and a sheet in the header, an order bar on service pages, counters and add buttons). With WooCommerce active it reads and writes the plugin's cart through the Store API, the cart's one discount is applied to the plugin's totals as a fee, and checkout is a band of the theme (`template-parts/bands/checkout.php`) that posts its own form to the plugin's checkout and shows the order-received view. A payment method may send the buyer away to pay: the band follows where the method points, keeps the cart until the payment is made, shows a failed payment in its own line (the plugin's notices, and the reason such a method puts in the checkout's address; the address names are in the filter `media_hub_payment_error_params`), and has a pay-for-order view at the plugin's order-pay address. Payment rows carry the method's ID and logo, and a row whose ID names Apple Pay shows only on a device that has it. Everything that can be bought is mirrored as a hidden, virtual product whose price is entered once, on the service (`inc/shop.php`); products have no page, catalogue, search result or sitemap entry of their own. The plugin's stylesheets and scripts load on its account pages only. Without the plugin the cart lives in the browser and checkout writes the order into the page's request form.
- **Forms That Send, With the Theme's Own Markup:** The request sheet and the contact form keep their designed markup and states. Behind each stands a Contact Form 7 form named in the admin: the script posts to that form's REST address, the plugin validates, sends the notification and, with Flamingo, keeps the entry. A hidden field and a signed, timed token fetched on first touch mark automated submissions as spam (`inc/forms.php`). The plugin's own markup, script and stylesheet are not loaded.
- **Two Headers:** Pages wear the site header (a menu of pages, the current page marked); a landing page can wear a closed header of its own, whose menu lists its own bands.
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
├── acf-json/                  # ACF Pro Local JSON: page bands, page header, site facts, services, packages, case studies, experts
├── assets/
│   ├── css/
│   │   └── style.min.css      # Compiled & minified Tailwind CSS v4 bundle (enqueued)
│   ├── fonts/                 # Self-hosted woff2 (Arabic + Latin subsets)
│   └── js/
│       └── site.js            # Deferred vanilla JS: header sheets, cart, order bar, viewer, forms that send, reels, band motion
├── inc/
│   ├── assets.php             # Enqueues, font preloads, unloaded WordPress block styles
│   ├── bands.php              # Band layouts, tones, and the loop that renders a page
│   ├── forms.php              # Forms that send: where they post, their hidden fields, the spam guard
│   ├── media.php              # Reel slots and pictures
│   ├── prices.php             # Every price a page shows: buyable rows, "from" prices, a row's offer, a page's offer, the bundle rule
│   ├── services.php           # Services: prices, related services, the bands of a service page, the services lists
│   ├── shop.php               # WooCommerce behind the cart: mirrored hidden products, cart totals, checkout fields, the plugin's assets
│   ├── sources.php            # Case studies, experts, platforms and departments, recognitions; cross-band links; inline icons
│   └── site.php               # Site facts, {placeholders}, strokes, breadcrumbs, prices, menus, the two headers, brand marks
├── languages/
│   ├── ar.mo                  # Compiled Arabic translation catalogue
│   ├── ar.po                  # Arabic Gettext translations
│   └── media-hub.pot          # Portable Object Template generated via WP-CLI
├── src/
│   ├── input.css              # Tailwind CSS v4 entry: imports the partials below
│   └── css/                   # Tokens, base, shared parts, tones, header, keyframes
│       └── bands/             # One stylesheet per band
├── template-parts/
│   ├── bands/                 # One template part per band (heroes, story, panels, proof, deck, ledger, document, tiers, menu, shelves, checkout, …)
│   └── site/                  # Mini cart, request form, order bar, large viewer
├── footer.php                 # Site footer & footer navigation
├── functions.php              # Theme setup and includes
├── header.php                 # Document head, brand marks, sticky header, phone menu
├── index.php                  # Semantic fallback loop template
├── page.php                   # Pages: the page's bands in order
├── single-mh_service.php      # A service page: the same bands for every service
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
