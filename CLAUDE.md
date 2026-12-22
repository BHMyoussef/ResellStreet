# CustomImpulse theme — project rules

Custom classic WordPress theme for WooCommerce shoe & apparel stores (UK market, GBP): ResellStreet (first store,
the local site) and ResellYard (second store, 2026-10-13). User rule: the stores share the same images and texts;
ONLY the logo (+ footer logo, favicon), the store name and optionally the colours (default = current navy/sand) differ.
So the theme ships ResellStreet's content as starter settings, and texts never contain the store name or email:
they use `{brand}` (Site Title) / `{email}` (Site Identity → Support email), replaced by `ci_mod()`
(`ci_placeholders()`). Folder name, text domain `customimpulse` and `ci_` prefixes stay as they are (renaming would orphan the
stores' Customizer settings, which are stored per theme folder).
Design reference: a Shopify Impulse-style layout (captures and theme export in `reference/`, local only, never in the
repo). Its look and feel is the model.
Local site: http://resellstreet.local

## Architecture
- Standalone classic theme. No parent theme, no page builder, no block theme / FSE.
- `add_theme_support( 'woocommerce' )` plus `wc-product-gallery-zoom`, `wc-product-gallery-lightbox`, `wc-product-gallery-slider`.
- WooCommerce hooks first (`remove_action` / `add_action` in `inc/woocommerce.php`).
  Template overrides in `/woocommerce` only when hooks can't do it, and every override must be listed below.
- Design tokens are CSS custom properties in ONE file: `assets/css/tokens.css`, values taken from
  `reference/.../config/settings_data.json`. Components never hard-code colors, fonts or sizes. They use tokens.
- Mobile-first CSS (`min-width` media queries only; breakpoint 769px matches the reference).
- Vanilla JS (ES modules or IIFE, `defer`). No jQuery dependency in theme code, no frameworks.
  (WooCommerce core may still load jQuery on its own pages. Our code must not depend on it.)
- Fonts: same as the Shopify store when it is a Google Font, otherwise the closest Google equivalent.
  Always self-hosted as woff2 in `/assets/fonts`, never loaded from Google's CDN.
  - Headings: Montserrat 800, uppercase, 0.04em tracking (matches ResellStreet's logo)
  - Body: Outfit 300, bold 600 (same as live store; one variable woff2 file covers 300–600).
    NOTE: the export's settings_data.json says "Twentieth Century", but the live theme renders Outfit.
    The live store wins: match what customers see.
- When the export and the live site disagree, measure the live site (computed styles via Playwright) and follow it.

## Content & editability
- No hardcoded store content in templates. Editable via the Customizer (`inc/customizer.php`, defaults in
  `ci_defaults()`): announcement messages, hero slides (image/heading/text/buttons), collection tiles,
  image-with-text block, footer contact info, newsletter text, payment icons, copyright.
- Navigation via WP Menus (`primary`, `footer`). Real store content is seeded into the DB with
  `tools/seed.sh` (WP-CLI), never written into templates.
- Starter settings (`inc/starter.php`): runs once per site (option `ci_starter_version`; theme activation or next
  admin page) and only fills MISSING Customizer settings: first from this theme's settings under another folder name
  in the same DB (theme mods are stored per folder; WP Pusher names the folder after the repo), then from
  `assets/starter/settings.json` (ResellStreet's texts with {brand}/{email}; images → media library from
  `assets/starter/*.jpg`, brands/categories by slug, `{shop}`/`{home}` URLs) + product brand logos
  (`assets/starter/brands`) for brands without one + "Brands" page if missing. Store-specific settings are never
  exported: custom_logo, footer_logo, support_email, social_*, brand_* colours, menus.
  After changing the local Customizer: `tools/wp eval-file tools/starter-export.php` (warns if a text still contains
  the store name or an email; bump `CI_STARTER_VERSION` to re-run the import on existing sites).
- `tools/wp` = WP-CLI wrapper for the Local site (uses Local's PHP and MySQL socket).

## Commerce rules
- AJAX cart uses the WooCommerce Store API with its nonce (`Nonce` header, refreshed from responses).
  After every successful add/update, also trigger jQuery `added_to_cart` / `updated_cart_totals` on
  `document.body` *if jQuery is present*, so Meta Pixel plugins (PixelYourSite, Facebook for WooCommerce) still fire.
- Meta Pixel + CAPI = `inc/meta-tracking.php` (user's drop-in, keep unchanged; off until `NV_META_PIXEL_ID` /
  `NV_META_CAPI_TOKEN` are defined in wp-config.php). Browser AddToCart is queued server-side in the `div.nv-meta-q`
  cart fragment: cart.js fetches fragments after an add (also without jQuery) and calls `nvMeta.drain()`.
  Consent required by default (`nvMeta.grant()`); the theme has no consent banner. Disable PixelYourSite when it goes live.
- TikTok Pixel + Events API 2.0 = `inc/tiktok-tracking.php` (theme code, loaded after meta-tracking.php and reuses its
  consent cookie/switch, hashing and product IDs; off until `NV_TT_PIXEL_ID` / `NV_TT_ACCESS_TOKEN` are defined,
  `NV_TT_TEST_CODE` while testing). Same moments as Meta: Pageview (browser only, ttq.page() can't carry an event ID),
  ViewContent / InitiateCheckout (browser + relay REST `nv-tt/v1/event`), AddToCart (server + `div.nv-tt-q` fragment,
  cart.js drains it), Purchase (server on Processing/Completed + thank-you page, ID `purchase_{order_id}`).
  `nvMeta.grant()` also grants TikTok (wrapped; a stub `nvMeta` exists when the Meta pixel is off). ttclid from the
  ad URL kept in cookie `nv_ttclid` (30 days, after consent); `_ttp` / ttclid stamped on the order.
- Cart and Checkout pages use the classic shortcodes (`[woocommerce_cart]`, `[woocommerce_checkout]`), not blocks.
- Variation buttons: sold-out options crossed out and disabled; must work in AJAX variation mode
  (> 30 variations, `woocommerce_ajax_variation_threshold`). The native `<select>` stays in the DOM (visually hidden)
  for plugin compatibility. Buttons drive the select and fire `change`.
- Product page: sticky Add to Cart bar on mobile. Hook slots: `ci_product_after_title` (theme star rating + count)
  and `ci_product_after_add_to_cart` (trust badges, static theme component).
- Size guide: theme modal, content set per product category (term meta).
- Search is enabled (header icon + overlay + product search results).
- Shopify apps: trust badges = static theme component; no "Get £5" widget.

## Reviews (replaces the earlier Judge.me plan; Judge.me no longer supports WooCommerce)
- Reviews are native WooCommerce product reviews (comments, type `review`, meta `rating`), collected with the
  "Customer Reviews for WooCommerce" (CusRev) plugin. CusRev's job: review request emails + photo upload on the
  review form. Its frontend widgets, templates and CSS are NOT used; the theme renders everything (Loox-style):
  1. Star rating + review count under the product title (links to #reviews), via `ci_product_after_title`.
  2. Product page review section: rating summary, photo grid, review cards (stars, name, date, text, photos,
     verified-buyer badge), "Load more".
  3. Homepage (v2): rating summary (average + count of all approved reviews, `ci_store_rating()`) next to the
     video reviews. The v1 text-testimonials carousel was removed with homepage v2.
- CusRev data: photos = comment meta `ivole_review_image2` (one row per attachment ID; legacy `ivole_review_image`,
  videos `ivole_review_video2` / `ivole_review_video`, count `ivole_media_count`). Verified buyer = WooCommerce
  comment meta `verified` OR CusRev `ivole_order` (order ID).
- Disable CusRev's frontend output wherever the theme replaces it; keep its review emails and the photo upload field
  on the review form working (its upload script stays, its CSS doesn't).
- Schema: WooCommerce already outputs Product JSON-LD with `aggregateRating`; CusRev filters it. The theme adds review
  schema only if it's missing, so it never appears twice. (Verified: exactly once; theme adds none.)
- Implementation (`inc/reviews.php`, `template-parts/product/reviews.php` + `review-card.php`, product.js `initReviews`):
  stars = `ci_stars()` (one element, CSS mask, partial fill, in base.css). Section: summary + breakdown, customer
  photo strip, masonry cards (CSS grid + JS row spans), "Load more" via REST `ci/v1/reviews/<id>?page=N`
  (`ci_reviews_per_page` filter, default 6), photo lightbox dialog, review form = WooCommerce form args + CusRev's
  upload field (`ivole_attach_image` = yes, set by seed).
  CusRev frontend CSS/JS/colcade dequeued site-wide (it loads them + jQuery on every page). On product pages its upload
  script is loaded on demand when "Write a review" is hovered/opened; a file picked before it's ready is replayed via a
  jQuery ready callback (CusRev binds in one, and jQuery 3 runs those async). CusRev's email review form is a
  standalone page with its own assets (unaffected).
- Shopify CSV → WooCommerce CSV (`tools/shopify-to-woo.mjs`, `npm run convert:shopify -- "X.csv"
  [-o out.csv] [--category "A > B"]`; no WP needed). Input: Shopify exports in `reference/Shopify Export/` (a bare file
  name is looked up there). Output = exactly the columns of WooCommerce's sample_products.csv (weight/dimension headers
  in store units kg/cm, so the importer auto-maps them), written to `reference/WooCommerce Import/<name> - WooCommerce.csv`;
  import via Products → Import (downloads the images). User rules: Shopify
  metafields ignored; colours simple ("light-blue-1" → Light Blue, gray → Grey); sizes "-" → "." (nothing else changed,
  e.g. 39/40 stay). Options with one value (the product's only colour) = plain attribute; variations only on the
  varying options (variation rows only carry those). Price → sale, Compare At → regular (decimal comma → dot). Optional hand-added columns `brand` → WC "Brands" column
  (product_brand) and category = `--category` > brand > `collection` (user choice: Shoes > Adidas > Adidas Samba). SKUs generated from the handle
  link variations to parents (re-import with "update existing"). Verified with WC's importer in a rolled-back
  transaction (HK Collection: 10 products, 160 variations, 0 failed).
- `npm run cleanup:local` (tools/cleanup-local.php): wipes products, test/sample images, orders, test user/coupon,
  old size attributes, empty sample categories. Back up first (`tools/wp db export file.sql`; the wrapper puts Local's
  mysqldump on PATH).
- Search (`inc/search.php`, `template-parts/header/search.php`, `search.js`): <dialog> over the header row (Impulse
  look), predictive results from REST `ci/v1/search?q=` (≈1 KB: name, link, 150px thumb, `ci_price_html`) instead of
  the Store API (≈13 KB+ with all gallery srcsets). Debounced, aborts stale requests, caches per query, combobox
  keyboard nav. Results page = WC product archive with visible title + search form; plain `?s=` → redirected to
  `post_type=product`. WordPress adds `search-results` to <body> on search pages: never use that as a component class.
- `ci_reviews_cache_version` (inc/home.php) is bumped on any comment/comment-meta change; cached review data keys on it.
- Test reviews: `npm run fixtures` (8 reviews, tagged `_ci_fixture`). WooCommerce excludes reviews from untyped
  comment queries: always pass `'type' => 'review'`.

## Performance (paid Meta traffic, mostly mobile)
- Keep CSS small. One critical global stylesheet plus per-template CSS enqueued conditionally.
- JS `defer`, loaded per template. No render-blocking third-party scripts.
- `font-display: swap`. Preload only the 1–2 above-the-fold font files.
- Responsive images (`srcset`/`sizes`), lazy-load below the fold, explicit width/height. The LCP image is never lazy and gets `fetchpriority="high"`.
- Dequeue WooCommerce/WP assets that aren't needed (block library CSS, wc-blocks, cart-fragments where replaced, etc.).

## Reference export (`/reference`, git- and dist-ignored)
- Read `config/settings_data.json` for design tokens and `templates/*.json` for section order and content.
- You may read `sections/`, `snippets/`, `assets/` to understand layout and behavior.
  NEVER copy Impulse Liquid, CSS or JS. All code is written from scratch.
- `reference/screens/` holds Playwright captures of the design reference (1440px and 390px) for visual comparison.

## New store setup (e.g. ResellYard)
Install the theme (WP Pusher) + WooCommerce, then open any admin page once: the starter import fills the homepage and
every Customizer text/image with ResellStreet's content ({brand} and {email} show this store's name and email).
Then set what differs per store:
1. **Settings → General → Site Title** (the store name: shown in texts via {brand}, copyright, logo alt, emails,
   contact form sender). Also the Administration Email Address.
2. **Customize → Site Identity**: Logo (header; wide wordmark ~10:1), Site Icon (favicon, square ≥ 512px),
   **Support email** ({email} in the contact column).
3. **Customize → CustomImpulse theme → Footer → Footer logo** (light version for the dark footer) + social links.
4. Optional: **CustomImpulse theme → Brand colours** (Primary / Accent / Page background; defaults = ResellStreet's
   navy / sand / #FAFAFA). Primary must be dark (white button text ≥ 4.5:1); primary text on the accent ≥ 4.5:1.
5. Content the import can't create: products and categories (incl. **Sneakers** for the Trending tab, size guide
   on Shoes), Products → Brands (the 12 homepage slots match by slug), Products → Video reviews, Menus ("Main menu":
   Shop all · New in · Brands with CSS class `mega`, children = brands, grandchildren = models · Best sellers ·
   Help › Track my order / Contact / About; "Footer"), Contact page (WPForms), policy pages.
6. **WooCommerce**: classic Cart/Checkout shortcode pages, Free shipping minimum, Site visibility "Live", payments,
   email sender name/address.
7. Optional **wp-config.php**: Meta Pixel `NV_META_PIXEL_ID` / `NV_META_CAPI_TOKEN` (+ consent: a banner calling
   `nvMeta.grant()`, or `NV_META_REQUIRE_CONSENT` false).
Never run `npm run fixtures` or `tools/seed.sh` on a live store (seed.sh is ResellStreet's local content).

## Workflow
- Build order: foundation → collection page → product page → AJAX cart drawer → homepage sections
  → cart/checkout/account styling → search overlay.
- After each section: screenshot http://resellstreet.local with `npm run shots:local` and compare
  against `reference/screens`. Then commit (one commit per completed section).

## Build status (update after every completed section)
| # | Section | Status |
|---|---------|--------|
| 0 | Setup: CLAUDE.md, ignores, Playwright captures in `reference/screens` | ✅ done |
| 1 | Foundation: tokens, fonts, buttons, announcement bar, sticky header, mobile menu drawer, footer | ✅ done |
| 2 | Collection page: promo banner, count, grid, product card, pagination | ✅ done |
| 3 | Product page: gallery, variation buttons (sold-out crossed, AJAX >30 variations, hidden native select), sticky mobile ATC, hook slots `ci_product_after_title` / `ci_product_after_add_to_cart`, trust badges, size guide modal (per category), tabs | ✅ done |
| 4 | AJAX cart drawer (Store API + nonce, jQuery `added_to_cart`/`updated_cart_totals` for Meta Pixel) + Quick Shop "Shop Now" on cards; dequeue WC jQuery scripts where unused | ✅ done |
| 5 | Homepage `front-page.php`: slideshow, collection tiles, testimonials, image-with-text (all Customizer) | ✅ done |
| 6 | Cart/checkout/account styling; switch Cart & Checkout pages to classic shortcodes; test logged-in cart (X-WP-Nonce) | ✅ done |
| 3b | Reviews on the product page (CusRev data, theme display): stars under title, review section, test reviews | ✅ done |
| 5b | Homepage testimonials from real reviews (Customizer: count, min rating, photos) | ✅ done |
| 7 | Search overlay (header icon already links to product search) + results page | ✅ done |
| 9 | Product import from the Shopify CSV in `/reference` (converter done: brand, collection, decimal prices; 215 products imported) | ✅ done |
| 10 | Homepage v2 (`reference/homepage-v2`), branch `homepage-v2`: hero, new arrivals, image with text, brands, banner, trending, video reviews, trust row | ✅ built, awaiting approval to merge |
| 11 | Product page v2 (`reference/product-v2`), branch `product-v2` (from homepage-v2): gallery, info column, accordions, reviews, video reviews, you may also like, recently viewed, sticky ATC, cart drawer | ✅ built, awaiting approval |
| 12 | Main menu v2, branch `menu-v2`: shopping menu, desktop mega panel (brand logos + models + promo), mobile drill-down drawer (search, brand logo grid, account, free shipping note) | ✅ done (merged to main 2026-10-20) |

### Decisions made so far
- Body font is Outfit (live store), not Twentieth Century (export). Desktop/mobile sizes measured from live computed styles.
- Drawers are native `<dialog data-drawer="name">`, opened by `[data-drawer-open="name"]`; API `window.CustomImpulse.openDrawer/closeDrawer`.
- Main menu v2 (`inc/menu.php`, `CI_Nav_Walker`, header.css, global.js): the WP menu drives everything. A top-level item
  with CSS class `mega` = full-width panel (children = columns; brand logo when the item is a product_brand or a
  product_cat with a brand's slug, `ci_menu_item_logo()`; grandchildren = links; "View all brands" button = the
  mega item's URL; promo tile from Customizer → Main menu `menu_promo_*`, desktop only). Logos are trimmed to their
  ink, so `ci_menu_logo_img()` sizes each one for equal visual area (height = base / √ratio, capped), inline style
  (user: logos must look the same size). Grid 3 columns, 6 from 1280px. Other parents = small dropdown. JS: hover opens, closes after 200ms,
  focus opens, Esc closes, first tap opens on touch screens. Full nav from 1024px (5 items don't fit on one line
  below); 769–1023px keep the menu button + drawer. Drawer = root panel (search button → search overlay, menu,
  "Shop by brand" logo grid from the mega children, account, `ci_menu_shipping_note()`), every sub-menu moved by
  global.js into a flat panel sliding over it (back button + "View all" = parent URL unless "#"; Esc goes back one
  level). Local menu built by `tools/main-menu.php` (seed.sh): top 6 brands by product count (user: not too many brands), top 6 models each
  (brand name dropped), New in = shop `?orderby=date`, Best sellers = `?orderby=popularity` (WC total_sales).
- Product card is built on WC loop hooks in `inc/woocommerce.php`; `ci_price_html()` is shared with the product page.
- Card images: square frame (homepage v2 design, user choice): WC thumbnail forced uncropped 600w in code
  (`woocommerce_get_image_size_thumbnail`, inc/setup.php) + `ci-card-sm` 360w uncropped for srcset; the card keeps
  `object-fit: cover` for square photos (user choice 2026-10-17); photos > 10% off square get `product-card__img--fit` (contain on white, `ci_card_img_class()`), so wide shots keep toe and heel. Regenerate thumbnails after changing sizes.
  Card shows the brand (`ci_product_brand()`, product_brand) above the title. Loop prop `ci_badge`: 'new' / 'none'.
- Newsletter form only renders with a provider shortcode or action URL (Customizer → Footer). Provider not chosen yet.
- Product page lives in `inc/product.php` (hooks only). Variation buttons: radios drive WC's hidden selects
  (set in attribute order + native `change`), availability/price/stock from our own JSON map
  (`.ci-variant-data`, works in AJAX mode). Option availability only considers attributes *before* it;
  later attributes auto-switch to their first available option. WC's variation JS (jQuery) still runs.
- Sticky ATC clicks the main `.single_add_to_cart_button` (so step 4's AJAX handler only needs to hook the main form).
- Gallery = WC flexslider/zoom/photoswipe; first image shown before JS (opacity override) for LCP.
  Design v2: full-width square slides on phones (no peek), bar dots, "1 / N" counter + Sale/Sold out badge
  (printed after the gallery, moved in by product.js), zoom button = "Hover to zoom" label on desktop.
  Main image sizes "(min-width: 769px) 590px, 87vw" (87vw caps 3× phones at the 1024px file).
  The main image is NEVER cropped (user rule): square frame, `object-fit: contain` on the slide background;
  only thumbnails may be cropped. `npm run check:product` fails if it is (390/768/1440, every slide, variation swap).
- Product page v2 (design `reference/product-v2/*.html` = canvas of 4 frames: mobile page, sticky state, drawer
  state, desktop; compare an area with `node tools/product-compare.mjs <area>`): 1200px page, gallery 686 + 64 + 450.
  Info column (all hooks): brand eyebrow (product_brand), rating "★ 4.8 128 reviews" (.product-rating), price row,
  colour row = this product + its other colourways (`ci_product_colourways()`, same deepest category =
  `ci_product_model_category()`; only when that category's "Group colourways" box is ticked, term meta
  `ci_group_colourways`, `ci_product_colourway_group()`; user rules: opt-in per collection, and every colourway page
  lists the swatches in the same order (menu order, then title) so the picked colour keeps its place), option heads "SIZE (UK): 8" (`.variant-head`, value synced by product.js;
  `ci_size_system()` = Customizer size_system_label unless the attribute names a system, e.g. "Size (USA)"),
  size grid 5/6 cols, stock line ("– select your size" before a choice), qty stepper (product.js), express
  checkout slot (`ci_product_express_checkout` action; divider hidden when empty), trust lines (selling point
  slots), authenticity box (Customizer product_auth_*; link hidden until a URL is set).
  Accordions under the product (`ci_product_accordions()`): Description (open), Product details (short desc,
  else `ci_product_details_list()`), Shipping & returns / Authenticity guarantee (Customizer product_shipping_*,
  product_authenticity_*, per-product override meta `_ci_shipping_text` / `_ci_authenticity_text`), plugin tabs.
  The 3 old Customizer tabs and "description inline" are gone (seed migrated the text).
  Then: reviews (even 3-col cards, all photos as 72px thumbs, masonry JS removed), video reviews (shared
  component `template-parts/components/video-reviews.php` + video-reviews.css/js, also on the homepage),
  "You may also like" (upsells + related, same-model last; ci_badge 'recent' = New ≤ 30 days), recently viewed
  (localStorage `ci_recent`, REST `ci/v1/cards?ids=`, compact cards). Full-bleed lines/bands inside the
  1200px column use `border-image` outsets (no horizontal scroll).
- Colour swatches: pa_color (label "Colour") term per colourway from the product title; hex measured from the
  product photo, guided by colour words in the name (`tools/product-colours.mjs` + `.php`, run by seed.sh;
  term meta `ci_swatch` "#hex" or "#hex1,#hex2"; admin field in inc/swatches.php). 33 products without a colour
  in their title have none.
- Cart drawer v2: Store API cart-item extension `ci` (brand / title / variant, inc/cart.php
  `ci_cart_item_display_data()`), "Added to cart" banner + "UK shipping: Free" from the Free shipping method's
  minimum (`ci_free_shipping_threshold()`), Remove link. Writes/nonce/queue/pixel events unchanged.
  Verified: PixelYourSite sends one AddToCart (variation ID) from the main and the sticky add to cart.
- Fixture "Test Runner" (Mint Blue/Black/Cream; UK 3–13, 4.5/9.5/11 sold out, UK 8 = 2 left, sale) for the
  product page states. Fixture review photos are their own attachments (CusRev deletes a review's photos).
- Modals: `<dialog data-modal="name">` + `[data-modal-open]` (global.js, fires `ci:modal:open` with the opener). Size guide =
  `ci_size_guide` term meta on product_cat (Shoes content: `tools/size-guide.php`, UK/EU/foot cm, run by seed.sh; user:
  no US columns), rendered by `ci_size_guide_modal()`: bottom sheet on phones, the selected size's row highlighted.
- Full-page Playwright captures of the product page on mobile show flexslider/sticky-bar artifacts; trust viewport shots + `npm run check:product`.
- Cart (`inc/cart.php`, `assets/js/cart.js`): drawer rendered client-side from Store API JSON (cache-safe).
  `Nonce` header on writes, refreshed from every response; invalid/missing nonce → GET /cart + one retry.
  Logged-in users also send `X-WP-Nonce`. Writes are queued (one at a time).
  Add-to-cart forms with unknown fields (plugin add-ons) fall back to a normal POST.
  After writes: refresh `wc-ajax=get_refreshed_fragments` + jQuery `added_to_cart` / `updated_cart_totals` /
  `removed_from_cart` / `wc_fragments_refreshed` (only when jQuery exists), plus native `ci:cart:*` events.
  Clicks during WC's ~300ms "disabled while re-checking" window are held and submitted when it re-enables.
- Quick Shop: REST `ci/v1/quick-shop/<id>` renders `template-parts/product/quick-shop.php` (forces WC AJAX
  variation mode to keep payload small); product.css/js are loaded on demand on first use. product.js runs
  "standalone" (sets variation_id/image itself) when WC's variation script isn't on the page.
- WC jQuery scripts (woocommerce, add-to-cart, blockUI, js-cookie) are dequeued except on product/cart/checkout/account
  → home and collection pages ship no jQuery (plugins may still add it).
- Homepage v2 (design `reference/homepage-v2/*.html`; compare a section with `node tools/home-compare.mjs <section>`):
  `front-page.php` loops `CI_HOME_SECTIONS` → `template-parts/home/<section>.php`. Settings: `inc/customizer-home.php`
  (Customizer → Homepage, one section each; content defaults empty, seed.sh fills them). Data: `inc/home.php`
  (`ci_home_products()` = shop card via wc_get_template_part, `ci_brand_tiles()` + `[ci_brands]` "Brands" page,
  trending tabs + REST `ci/v1/trending/<cat>` (only configured tabs, else 404), `ci_store_rating()`, hero preload).
  - Hero: <picture> phone source ≤1024px, eager + fetchpriority=high + <link rel=preload> per media query.
    Overlays are solid navy at the Customizer % (hero 75 with a 70→100% gradient, banner 80): text ≥ 4.5:1 worst case.
  - Brands = WooCommerce Brands (product_brand), NOT a pa_brand attribute (user choice). Logos = brand thumbnails,
    real logos rendered navy by `tools/brand-logos.mjs` (sources: Wikimedia/Wikipedia + Simple Icons) into
    reference/media/brands, imported by `tools/home-data.php` (also creates Jordan, Reebok, The North Face,
    the Sneakers category and the `trending` tag). 12 Customizer slots = order/visibility.
  - Trending: tabs = label + category (up to 4), tab bar only from 2 tabs; user: only Sneakers for now.
  - Video reviews: post type `ci_video_review` (inc/video-reviews.php, Products → Video reviews): title = name,
    featured image = poster, video file or URL, rating, product, Order field. Video only requested on tap.
    `npm run fixtures` adds 6 "Test reviewer N" entries (never seed fake reviews into the store).
  - Carousels: CSS scroll-snap; home.js only adds arrows (video reviews) and the trending tabs. No slider library.
  - brands.css loads on the front page and pages with [ci_brands]; collection.css (cards) also on the front page.
- Homepage media for seeding lives in `reference/media/` (downloaded from the live store).
- The reference store's URL, pages and test variant live in `reference/target.json` (local only; read by
  `tools/lib/reference.mjs` for `measure.mjs` and `screens.mjs ref`). `LIVE_IP=<ip>` pins its host if Chromium can't resolve it.
- Cart/checkout/account (`inc/wc-pages.php`, `wc-pages.css/js`), hooks only:
  cart = Impulse layout, subtotal only (no shipping calc / coupon on cart), "Check out" button, auto-update steppers
  (clicks WC's hidden Update button → WC fires updated_cart_totals).
  Checkout = Shopify-checkout look from checkout_* settings (tokens `--checkout-*`, system font), minimal
  header/footer (`ci_is_minimal_checkout()`), payment moved to the left column, discount code row inside the
  summary table (posts to wc-ajax=apply_coupon, then triggers WC `update_checkout`), mobile summary toggle.
  Order-received/order-pay = single column (`ci-checkout-page--single`).
  Checkout errors (user rule): field errors → highlighted field + message under it (WC `li[data-id]` moved out of
  the notice list; "Billing "/"Shipping " prefix stripped; blur validation gets messages too); general errors →
  `.checkout-errors` banner above the form, page scrolls to top and focuses it. Field-only errors: no banner,
  focus + scroll to the first invalid field. Error text uses `--checkout-error-text` (darkened #ff6d6d for contrast).
  selectWoo/select2 and wc-add-to-cart are dequeued everywhere (native selects; country→state still works).
  Checkout branding (user request 2026-12-21): header = `ci_logo('checkout')` (links home): Customizer → Checkout →
  Checkout logo (`checkout_logo`, own widths `checkout_logo_width_mobile/desktop`, 0 = Site Identity widths; user request
  2026-12-22, store-specific so never exported), else the Site Identity logo, + bag icon (cart) in the site
  header colours, then a sand trust band (`ci_checkout_trust_lines()`, Customizer → Checkout `checkout_trust_1..3`,
  defaults Free UK shipping / 30-day returns / Secure checkout, icons truck / return / lock). Tab title
  "Checkout – {Site Title}" (en dash) on the checkout form only, via `pre_get_document_title` + `rank_math/frontend/title`.
  Stripe card form (`ci_checkout_uses_stripe()` = gateway available; Stripe enqueues late, so <head> can't ask
  wp_script_is): preconnect js.stripe.com + api.stripe.com; inline script after `stripe` wraps Stripe() → elements()
  (a getter: redefined with defineProperty) → create('payment'|'card') to fire `ci:stripe-ready`; body
  `ci-stripe-loading` shows opaque placeholder fields (161px = Stripe's form height) over the element until then
  (12s fallback), then cross-fades. "Place order" sits above WC's blockUI overlay; a click during a checkout refresh is
  held (spinner) and replayed when the payment area is back (wc-pages.js).
- Full-width images on phones: add a `<source media="(max-width: 768px)">` with `ci_mobile_srcset()` (files ≤ 1024px),
  otherwise 3x phones pick the 1600px+ original. Gallery thumb srcset capped at 300px (flexslider sets srcset before sizes).
- Add to Cart clicked before WC resolves the default variation (variation_id 0) is held in cart.js until it resolves.
- Global CSS stays as separate cached files: inlining it was measured (Lighthouse) and gave no LCP gain. Both font preloads stay.
- MutationObserver callbacks must only write to the DOM when the value changed (writing textContent inside an
  observed subtree re-triggers the observer → infinite loop; this froze the checkout once).
- My account (user choice 2026-10-11): same Shopify-account look as the checkout (`--checkout-*` tokens, system
  font, cards, flat buttons) inside the normal site header/footer. `inc/account.php`, `template-parts/account/*`,
  `account.css/js` (account pages don't load wc-pages.css/js). Menu: Overview, Orders, Addresses, Account details,
  Log out (Payment methods only if the customer has a saved card; Downloads dropped). Overview replaces the dashboard
  template; Orders = cards (own renderer, still fires `woocommerce_before/after_account_orders` and uses
  `wc_get_account_orders_actions`). Wording via `gettext_woocommerce` on account pages only.
- Brand colours (user rules, ResellStreet defaults): primary navy #1C253B (text, buttons, header icons, footer bg),
  accent sand #C1A584 (announcement bar with primary text, sale badges, cart dot, selected variation, button hover,
  footer links on the footer), background #FAFAFA (cards/fields: `--color-surface` white). Red only for sale prices /
  "Save X%". Never accent text on a light background (sand: 2.3:1). Muted text = `--color-text-muted` (primary mixed
  70% with white), not see-through primary. Tokens `--brand-primary` / `--brand-accent` / `--brand-bg` in tokens.css;
  Customizer → CustomImpulse theme → Brand colours overrides them (`ci_customizer_css()`, only values ≠ default).
  Headings Montserrat 800 uppercase 0.04em (self-hosted).
  Logo / footer logo / favicon: NOT bundled. Site Identity logo (header + checkout header since 2026-12-21; the earlier no-logo checkout was reversed by the user), Footer → Footer logo (light
  version), Site Identity → Site Icon; empty = site title as text. ResellStreet's files: `reference/media/brand`
  (local; regenerate with tools/brand-logo.py / brand-favicon.py), imported by seed.sh. The Shopify design reference
  is only used by the comparison tools and the local reference captures.
- Contact Us = WPForms form (Name, Email, Message, "Send", like the live store) created by `tools/contact-form.php`
  (seed.sh runs it; idempotent, form id in option `ci_contact_form_id`). WPForms styling = "Base styles only";
  the look is `assets/css/forms.css` (only on pages with a form) + theme `.btn` on the submit button.
- Footer "Sign up and save" = the theme's own form, no plugin (user choice): posts to admin-post `ci_subscribe`
  (`inc/subscribers.php`; honeypot + min fill time, no nonce because pages are cached), global.js submits in place.
  Emails go to `{prefix}ci_subscribers`, no email per sign-up (Users → Subscribers: search, delete, CSV; privacy
  export/erase). A shortcode / external URL in Customizer → Footer replaces it.
- Track my order = WC `[woocommerce_order_tracking]` page (`ci_is_order_tracking_page()`, inc/wc-pages.php +
  `track-order.css`, only there): status pill + "Placed on" instead of the yellow <mark> sentence, cards like the
  account's view order, NO product thumbnails (user choice; the account thumbnail filters skip this page),
  "Track another order" link.
- Redirect after order (`inc/order-redirect.php`): WooCommerce → Settings → Advanced → "Redirect after order"
  (options `rs_redirect_enabled` / `rs_redirect_url` / `rs_redirect_delay` 0–30 s, user-named `rs_` prefix).
  `woocommerce_thankyou` priority 99 prints a notice + JS `setTimeout` redirect (never `wp_redirect`: the Meta Pixel
  Purchase event must fire first). Skipped for failed orders. Notice styled in wc-pages.css.
  User choice (replaced the {tags} URL template): "Data to send" checkboxes (`rs_redirect_send_{field}`, personal
  fields off by default) → one parameter `?o=<base64url JSON>.<signature>` (HMAC-SHA256 with `wp_salt('auth')`, 16 bytes;
  no encryption, user choice). Page template `template-order-confirmation.php` ("Order confirmation (from link)") +
  `template-parts/order/confirmation.php` = the order-received page rebuilt from that data only (same WC markup/classes,
  minimal checkout header via `ci_is_minimal_checkout()`, wc-pages.css; pixel-identical to the real page at 390/1440).
  Edited/missing/broken link → plain "Thank you" without details. Page: no-cache (+ LiteSpeed), noindex (WP + Rank Math).
  Not shown on the copy: payment gateway instructions ("Pay with cash upon delivery."). Pixel on the copy: user's job.

### Local site state (not in git: recreate with `tools/seed.sh`)
- Theme activated; WooCommerce "coming soon" mode turned OFF so Playwright sees the site.
- Seeded pages, menus (Main menu, Footer), Customizer content, logo, catalog 3×7, square thumbnails,
  homepage content + media, categories Shoes / Sets / Bags (Accessories existed) with thumbnails.
- Catalogue = test fixtures only (2026-10-10): the 313 imported Shopify products were dropped (backup of the imported
  state: `resellstreet/backup-before-drop-import-2026-10-10.sql`) and `npm run fixtures` re-run. WooCommerce sample
  data is gone (removed by cleanup:local), so the 2 fixture reviews on "Hoodie" are skipped. Categories: Shoes,
  Accessories (under Clothing), Sets, Bags, Uncategorized.
- The test suites (`npm run check:*`) depend on `npm run fixtures` (test products/reviews/customer); re-running it
  re-adds those test items to the store.
- Dev test products from `npm run fixtures` (tools/fixtures.php): "Test Sneaker" (21 variations, inline mode) and
  "Test Sneaker XL" (33 variations, AJAX mode) in category "Shoes" (has a size guide). Delete them after step 9.
  Fixtures also enable Cash on delivery, create coupon TEST10 (10%) and customer `ci-test-customer`
  (password in `tools/fixtures.php`; local test account, never run fixtures on a live site). Test orders exist from `npm run check:pages`.
  Also: "Test Gallery Ratios" (4:5 main, square/3:2/3:4/200×150 gallery, UK 7/8 own images; generated GD images
  tagged `_ci_fixture_ratio`), "Test Cap" (simple, 200×150 image) and "Test Sold Out Tee" (simple, out of stock).
- Cart & Checkout pages contain the classic shortcodes; My Account registration is enabled (both via seed.sh).
- Plugin "Customer Reviews for WooCommerce" (CusRev) installed + active; photo uploads on (`ivole_attach_image`, seed.sh).

### Resume checklist
1. `npm run shots:local` / `npm run measure -- <profile>` (global|collection|product|home) / `npm run check:all`.
   Product profile/screens point at the imported Flaireve product: re-import it (step 9) to use them.
   Tests select fixture products by exact title (found via product search) and don't assume catalogue size.
   `npm run check:a11y` = axe WCAG 2 A/AA (contrast reported separately). Store sells to GB only and Stripe is the
   default payment: tests pick Cash on delivery and skip the US country check.
2. Compare with `reference/screens/*`, then continue with the next ⏭ row above.

## Deployment (WP Pusher)
- WP Pusher installs the theme from the GitHub repo (`main`) and copies the WHOLE repo into the theme folder.
  Only theme files + dev files that must stay (CLAUDE.md, tools/ tests and scripts, package*.json) are tracked;
  local data never is (`.gitignore`: reference/, node_modules/, *.sql, *.log, *.wpress, .env*).
- `.htaccess` (theme root) blocks public access to tools/, tests/, node_modules/, reference/, dotfiles and
  *.md / *.json / *.lock / *.yml / *.mjs / *.sh / *.py (403; verified with Apache; Hostinger = LiteSpeed reads it).
  Every tools/*.php starts with `defined( 'ABSPATH' ) || exit;`.
- The database/content is managed on each site (All-in-One WP Migration export without themes). Never run
  `npm run fixtures` on a live site.

## WooCommerce template overrides
_(none yet. Add every file in `/woocommerce` here with the reason)_

Use the Grep/Glob/Read/Edit tools for searching and editing files, never grep/find/cat/python heredocs in Bash.