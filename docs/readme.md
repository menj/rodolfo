# Rodolfo Theme

Rodolfo is a modern, developer-friendly WordPress theme designed for high performance, rapid iteration, and clean typography. It utilises modern utility-first CSS and native browser APIs to deliver a premium user experience without bloated dependencies.

**Version:** 4.0.4
**Author:** [MENJ](https://github.com/menj)
**Inspired by:** [Rodolfo Berrios' personal blog](https://rodolfoberrios.com/) — an aesthetic reference, not a technical one (that site runs VuePress, not WordPress). The homage is visual: the "blogging since YEAR" footer line, the minimal nav, and the tag-driven structure.

## Tech stack & architecture

- **Core CSS** (`assets/css/theme.min.css`): the theme's compiled utility/design-token stylesheet, built with Tailwind CSS v4 and shipped pre-compiled. The source and build toolchain are not part of the 4.0.0 theme (see Development setup). There is no UI library.
- **Feature CSS/JS**: every feature that needs its own styles or scripts ships them as separate files in `assets/css/` and `assets/js/` (for example `landing.css`, `slider.js`, `landing-admin.js`), enqueued only where needed. No inline `<script>` or `<style>` blocks are printed, apart from the pre-paint dark-mode boot script in `header.php` and CSS custom-property declarations.
- **Icons**: two inline-SVG sets, rendered server-side by `inc/icons.php` with no CDN request: [Lucide](https://lucide.dev/) line icons (ISC) via `rodolfo_icon()`, and 45 single-colour brand marks in `assets/icons/social/` (Minimalist Social & Platform Icons Pack, GPL; LinkedIn and Scribd are Font Awesome Free, CC BY 4.0) via `rodolfo_social_icon()`. Both take `currentColor`.
- **Typography**: the native system font stack by default (zero bytes, zero requests). `inc/fonts.php` can serve optional self-hosted WOFF2 subsets from `assets/fonts/` when enabled under Theme Options → Performance.
- **Brand accent**: an owned cobalt-indigo (`#3d54d6`), NOT Tailwind's default blue, overridable from Customizer → Colors (`inc/accent.php`). Per-category accents (`inc/category-color.php`) layer on top.
- **Asset suffix**: `RODOLFO_ASSET_SUFFIX` (default `.min`) picks the file every enqueue loads. The 4.0.0 assets ship as `.min` files only; files added since (landing, slider, landing-admin, reading, preferred-source) ship a readable source next to the `.min` twin. Regenerate the twin after editing a source, or nothing changes live.
- **Feature modules**: `functions.php` requires self-contained modules from `inc/`, in the order listed there. Modules in `RODOLFO_OPTIONAL_MODULES` can be switched off under Theme Options → Features (a disabled module is never loaded) — see §7.
- **Layouts**: the Standard editorial blog, or the switchable **Landing** layout (`inc/landing.php`, Theme Options → Landing): a dark skin with colour schemes, header call-to-action buttons, a hero slider and content shortcodes. See §9. The optional **Landing design** (§14) gives it a fuller look and front page. Within the Standard layout, the **Editorial style** (§11) and the **Newsroom set** (§13) add optional looks and front pages.
- **Dark mode**: Tailwind `class` strategy, **opt-in**. Light is the default everywhere; the inline `<head>` script adds `.dark` only when `localStorage.theme === 'dark'`, so the OS `prefers-color-scheme` setting is deliberately not consulted (see 3.3.0). The script runs before paint to prevent FOUC.

## Key developer features

### 1. Custom term meta — category emojis

The theme extends the category taxonomy with a custom `category_icon` term meta field, registered entirely in `functions.php`.

- Form hooks: `category_add_form_fields`, `category_edit_form_fields`
- Both form callbacks include a `wp_nonce_field()` for CSRF protection.
- Save hooks: `edited_category`, `create_category`
- Save handler verifies nonce and `current_user_can('manage_categories')` before writing.
- Data sanitised with `sanitize_text_field()` before database insertion.

### 2. Customizer API — background media

- Registered via `customize_register` hook.
- Setting: `rodolfo_background_video` — accepts an `.mp4` URL (sanitised with `esc_url_raw`).
- Rendered in `header.php` via native `<video autoplay loop muted playsinline>`, hidden under `prefers-reduced-motion`. With no video set, no background media loads.

### 3. Theme Options page

A dedicated admin page at `Appearance → Theme Options` (registered via `add_theme_page()`) exposes settings not suited to the Customizer, organised in thirteen tabs (ordered by setup flow):

- **General**: copyright line; Sitemap URL override; Site setup (present/missing/empty scaffolding table); maintenance mode (503 Maintenance / 200 Coming soon) with an optional custom headline and message
- **Navigation**: per-Page placement (header menu / footer row / hidden) and order; built-in footer links (FAQ, Terms of Use, Privacy Policy, Sitemap, RSS) with show/rename/reorder. Shows a warning callout when an assigned WordPress menu is overriding these settings
- **Content**: Editorial style switches (type style, card style), quote style and quote colour (with a live preview), hand-drawn marks (colour, draw-in animation, section headings; §15) next to the homepage layout (Stream, Grid, Magazine, Editorial, Newsroom); post view counter + "Resume where you left off" pill; per-context excerpt length (cards vs search); reading progress bar; numbered keyboard nav; footer date stamp; reading-time estimate; post-series navigation; full-content RSS; social-card style; optional widget sidebar with scope; guest authors, end mark, footnotes and Preferred-source settings
- **Signature**: the Signature look (§16) — seven switches (homepage hero, star field, menu bar, header extras, Stay connected, card polish, minimal footer); hero emblem image (Media Library picker), headline, text and two buttons; header pill button; Stay connected heading, text and newsletter card (form address, email field name, card words)
- **Newsroom**: the Newsroom set (§13) — master switch; part switches (masthead, cover lead, tags and bylines, dark footer, display titles); corners (Round, Soft, Square); two masthead buttons; category tabs (up to six categories); promo band; five colour pickers with a live preview. Admin assets: `assets/css/newsroom-admin.css` and `assets/js/newsroom-admin.js`.
- **Read more**: the read-more fold — on/off, post types, devices (all / mobile with a breakpoint), visible height, minimum words, button label, colour scheme as preview cards (Automatic, Theme accent, Light, Dark, Custom with six colour pickers), fade height, button corners, a live preview, and exclusions (categories, post IDs, logged-in users). Admin assets: `assets/css/read-more-admin.css` and `assets/js/read-more-admin.js`.
- **Landing**: site layout (Standard / Landing); colour scheme as preview cards (Midnight, Emerald, Crimson, Royal, Light, Custom) with seven WordPress colour pickers for the Custom scheme; button colour; two header buttons and the `rel="sponsored"` switch; slider scope, autoplay interval and four slides, each with a Media Library picker; the 18+ responsible-gaming notice. Admin assets: `assets/css/landing-admin.css` and `assets/js/landing-admin.js`, loaded on this screen only.
- **Landing design**: the Landing design (§14) — master switch; eight part switches (header, hero, highlights, front page, promo band, cards, footer, phone bar); corners (Round, Soft, Square); label, headline, text and button text for each slide, a second link and small print; four highlights; topic tab categories (up to six); promo band; a preview in the current scheme. Admin assets: `assets/css/lobby-admin.css` and `assets/js/lobby-admin.js`.
- **Social Links**: an icon style (outlined circles, rounded squares, filled circles, icons only) and 46 profile fields — 45 platforms plus email — grouped into Social networks, Messaging & community, Video/music & streaming, Creative & code, Writing & publishing, and Research & authority records. Each field shows its icon, which fills with the accent once a value is set. Entries are `array( label, placeholder, type )` from `rodolfo_social_groups()`; `type` defaults to `url`, and `email` stores a bare address that `rodolfo_social_href()` renders as a `mailto:` link.
- **Performance**: disable emojis, oEmbeds, jQuery Migrate; inline CSS; WOFF2 fonts; block-library and global-styles dequeue
- **Features**: per-module off switches for every slug in `RODOLFO_OPTIONAL_MODULES`
- **Custom Scripts**: header/body/footer script injection — requires the `unfiltered_html` capability
- **System Info**: theme-scoped diagnostics — Environment, Feature health, Active settings, Recommendations and Utility pages — with a JSON download. Links to Tools → Site Health for general environment checks rather than duplicating them

Tabs are data-driven: the `$tabs` array drives both the pill nav and the `data-panel` wrappers, and the switcher JS matches them generically, so adding a tab needs no JS changes.

**Maintenance mode.** Goes through `wp_die()`, themed via the `wp_die_handler` filter — `wp_die()`'s own stylesheet can't be overridden from the message argument, since it emits `<style>` after the body. `rodolfo_maintenance_die_handler()` renders the full document: site logo when set, brand accent, light palette to match the site default, and a fish that's suppressed under `prefers-reduced-motion`. Copy comes from `rodolfo_maintenance_copy()` — built-in defaults, overridden by `rodolfo_maintenance_title`/`_body`, then filterable via `rodolfo_maintenance_copy`. Bypass is `edit_theme_options`, not merely logged-in.

**Navigation precedence.** An assigned WordPress menu in the `primary` or `secondary` location always overrides the per-Page settings above — `rodolfo_primary_nav_links()` only falls back to the Page-driven list when no menu is assigned. The Navigation tab surfaces this explicitly rather than failing silently. A third location, **Utility Links** (`utility`), is used only by the Newsroom masthead and dark footer (§13); without a menu there, they show the header Pages.

The page uses a modern-minimalist design: a gradient hero header displaying the current theme version (read live from `wp_get_theme()`), pill tabs, rounded panel cards, and a gradient primary button. Styles live in `assets/css/admin.min.css` and the tab switcher in `assets/js/admin.min.js`; both load only on this screen.

Settings registered via `register_setting()` under the `rodolfo_options_group` group, each with a `sanitize_callback`. The option-key→sanitizer map (`rodolfo_option_sanitizers()`) is the single source of truth shared by settings registration, export, import, and reset; per-platform social and per-module disable entries are generated from their lists. Export/Import as JSON and a Reset button are built in. Exports never include the Turnstile secret, and leave out the script fields for users without `unfiltered_html`; imports are capped at 1 MB.

### 4. Dynamic footer

The footer is composed of a brand block (custom logo or the site's initial in a neutral disc, wordmark with the last word accented in blue, tagline), an "Explore Topics" column driven by the site's top categories (content, not Pages), an accent divider with a centred star ornament, and a bottom bar with:

- **© line**: current year plus the footer text override, or the auto-generated "Site Name blogging since YEAR" — the start year is derived from the oldest published post via `get_posts()`, falling back to `wp_date('Y')`.
- **Legal row**: dot-separated Privacy · Terms · Accessibility · Sitemap · RSS. Privacy resolves via `rodolfo_privacy_page()` — Settings → Privacy first, then a page at `/privacy-policy` or `/privacy` — so it no longer disappears when Settings → Privacy is unset. Terms and Accessibility are ordinary Pages (their old URL options were removed in 2.1.0) — Terms resolves via the `terms` or `terms-of-use` slug, and both can be placed via Theme Options → Navigation; Sitemap uses the Theme Options override or falls back to core's `get_sitemap_url('index')` (`/wp-sitemap.xml`).
- **Social icons**: brand marks from `assets/icons/social/` in the style chosen under Social Links, rendered only for configured profiles, in group order. Profile links open in a new tab with `rel="me noopener noreferrer"` (`rel="me"` lets Mastodon and similar services verify the link); email opens the mail client.
- **18+ notice**: in the Landing layout, `rodolfo_lp_rg_notice()` prints the responsible-gaming line at the foot of the footer. With the Landing design footer (§14) it becomes a panel inside the footer; it is never removed.

### 5. Reading time

`rodolfo_get_reading_time()` in `functions.php` strips HTML, counts words with a Unicode-aware `preg_match_all('/\S+/u')`, and calculates reading time at 200 WPM. Returns an `esc_html()`-escaped, translatable string.

### 6. Share and Bookmark

Both buttons on single post pages are fully implemented in `main.js`:

- **Share**: calls `navigator.share()` with a `navigator.clipboard.writeText()` fallback. Shows a 2-second colour confirmation on clipboard copy. Reads post title and URL from `data-title` / `data-url` attributes on the button.
- **Bookmark**: persists an array of post IDs in `localStorage` under the key `rodolfo_bookmarks`. Restores state on page load. Toggles `aria-pressed` and a colour class for visual feedback. Reads the post ID from `data-post-id`.

### 7. Feature modules (`inc/`)

Required by `functions.php`; each hooks itself. See `docs/ssot.md` for the binding rules.

- **`meta-tags.php`** — canonical, meta description, Open Graph, Twitter Card on `wp_head` @ 5; noindex for thin views through the `wp_robots` filter. Draft, password-protected and coming-soon views get no description, share image or tags at all (metadata can be cached apart from the password form). `rodolfo_seo_plugin_active()` detects Yoast / Rank Math / AIOSEO / SEOPress / The SEO Framework and self-disables (filterable via `rodolfo_seo_plugin_active`).
- **`schema.php`** — one JSON-LD `@graph` per page (WebSite, Organization or Person, WebPage subtypes, breadcrumbs, articles, content blocks). Skipped on 404s and on draft or password-protected views; encoded with the full `JSON_HEX_*` set so content cannot close the script tag. A page is never typed `FAQPage` from its slug alone — FAQPage comes only from rendered `[faq]` items. Same SEO-plugin guard.
- **`social-card.php`** — GD-rendered 1200×630 title card at `?rodolfo_card=<id>`, used as the OG image when a post has no featured image. Returns '' (falls back to the site icon) when GD or its font is missing. Cards tint toward their category colour and carry the site logo. Remote avatars are fetched with `wp_safe_remote_get()`, one redirect and a 512 KB cap, and checked with `getimagesizefromstring()`; draft and password-protected posts get no card.
- **`favicon.php`** — links the bundled `assets/icons/site-icon.*` mark; short-circuits on `has_site_icon()`.
- **`category-color.php`** — per-category accent. `rodolfo_category_color()` returns the validated `category_color` term meta or an auto colour from `rodolfo_category_palette()` (8 muted hues, filterable) keyed by term ID; `rodolfo_category_pill_style()` returns the tinted-pill inline style. Colour picker on both category term screens, saved via the existing `rodolfo_save_category_icon` nonce.
- **`toc.php`** — auto table of contents. Filters `the_content` @ 7 to inject stable IDs into `h2`/`h3` and stash TOC markup, shown by `rodolfo_the_toc()` above the article body — only on single posts with ≥3 headings (threshold filterable via `rodolfo_toc_min_headings`). The current section highlights as you read, and on phones the TOC collapses to its heading.
- **`related-posts.php`** — `rodolfo_get_related_posts()` finds up to 3 posts by shared tags, topping up from shared categories; published, listed, non-password posts only (pins included). `rodolfo_render_related_posts()` outputs a card grid on single view (nothing when none).
- **`fonts.php`** — system font stack by default; optional self-hosted WOFF2 `@font-face` + preload from `assets/fonts/` when enabled.
- **`editor.php`** — block editor parity: loads the compiled theme CSS into the editor canvas via `editor-styles`, plus a shim (`assets/css/editor.min.css`) mapping the editor's wrappers to the front-end type scale, content width and serif headings. Registers `editor-color-palette` from `rodolfo_category_palette()` and `editor-font-sizes` from the front-end scale, and disables gradients. Quote styles reach the editor canvas from `quotes.php` (§12).
- **`reading-time.php`** — word-count reading estimate (code blocks weighted at half rate), the `rodolfo_series` taxonomy with "Part N of M" navigation, and the optional full-content RSS filter.
- **`sidebar.php`** — optional widget area, off by default and hidden when empty. The theme is a single centred column by design; this exists for sites that need widgets.
- **`setup.php`** — idempotent scaffolding (never overwrite, never delete): FAQ/Terms/Privacy/Accessibility pages on `after_switch_theme`, re-runnable from Theme Options. Alias-aware via `rodolfo_setup_find_page()`, so an existing `/privacy` or `/terms-of-use` is recognised rather than duplicated. New pages are seeded with block-markup starter content, and existing pages that are still empty are backfilled with it (3.3.1) — never-overwrite applies to non-empty content only; FAQ and Accessibility ship usable skeletons, while Privacy and Terms ship an explicitly-labelled draft outline (not legal advice) pointing at WordPress's own generator at Settings → Privacy. Creates no menus (nav is Page-driven).
- **`click-to-tweet.php`** — `[bctt]` shortcode (attrs `tweet`/`via`/`url`/`prompt`/`nofollow`) rendering an accented pull-quote with an X intent link + optional UTM tagging; registers only if the Better Click To Tweet plugin isn't already providing `[bctt]`. Handle from the `rodolfo_twitter_handle` option. Also ships as a native editor block (`rodolfo/click-to-tweet`) — a visual quote block with via/prompt controls that renders server-side through the shortcode.
- **`privacy-embeds.php`** — consent-gated embeds (off by default): YouTube / Vimeo / SoundCloud / Spotify iframes render as a click-to-load placeholder, so no third-party connection happens until the reader presses play. The placeholder is deliberately generic — a provider thumbnail would itself be a third-party request. "Always load X embeds" is remembered in the reader's own browser only. Script-based embeds (X/Twitter) pass through ungated.
- **`comment-guard.php`** — comment-form bot protection (off by default): a hidden honeypot plus a signed minimum-time trap, zero dependencies and invisible to readers; Cloudflare Turnstile as an optional second layer whose script loads only when the comment field is focused.
- **`accent.php`** — one Customizer colour control (Colors → Accent colour) recolours the whole theme: links, buttons, pills, the progress bar, login and maintenance pages. Hover/focus shades derive from the picked hue automatically; at the default cobalt the module outputs nothing.
- **`post-display.php`** — per-post Display box: hide the title (kept for screen readers), hide the featured image (share cards still use it), or go full width.
- **`unlist.php`** — Publish-box "Unlist this post" toggle; unlisted IDs (`rodolfo_unlisted_posts` option, mirrors `_rodolfo_unlisted` meta) excluded from front-end listing queries via `pre_get_posts`; singular URL stays live with `noindex`. The Posts list table gains an Unlisted column, an \"Unlisted only\" filter, and a quick-edit toggle prefilled with the real state.
- **`login.php`** — brands wp-login with the Custom Logo (or Site Icon), links it home, tints button/focus with the brand accent.
- **`breadcrumbs.php`** — `rodolfo_breadcrumbs()`: visible trail on single posts, deferring to Rank Math/Yoast breadcrumb renderers when active (trail always matches plugin schema); own Home › Category › Title fallback.
- **`llms-txt.php`** — virtual `/llms.txt` (llmstxt.org) Markdown summary for AI crawlers in four layouts: pages, recent posts, topics. Built live like the `/tags/` route and served on **any permalink structure** (plain permalinks answered via a direct request-path check); unlisted, draft, password-protected and coming-soon entries never appear in it, and it answers 404 when the site discourages search engines or is in maintenance mode. The `robots_txt` addition puts search traps in the generic group and a pointer to llms.txt, writes nothing when the site is not public, and adds no named `Allow:` groups that would override wildcard rules; `rodolfo_llms_txt_enabled`/`rodolfo_llms_txt` filters; a physical file in the web root takes precedence.
- **`aeo.php`** — AI-answer (AEO) content blocks: `[answer label]` quick-answer box; `[proof metric label cite cite_label]` verifiable-result callout; `[faqs title]` + `[faq q open]` accessible `<details>` items that also emit **FAQPage JSON-LD** in `wp_footer` from the exact on-page Q/As (only where [faq] rendered, only on published, non-password singular views; nested shortcodes render once; stays on under SEO plugins since their FAQ blocks can't see our shortcodes — suppress via the `rodolfo_faq_jsonld` filter); `[compare a b caption]` table, one `Factor | A | B` row per line.

  **Writing for answer engines — author guidance.** The AEO blocks only work as well as what you put in them:
  - *Comparisons*: pick 3–4 factors readers actually decide on (price, setup time, lock-in, support), not ten trivia rows — answer engines quote small honest tables and skip sprawling ones. Name a winner per factor when there is one; "it depends" rows teach nothing.
  - *FAQs*: source questions from real objections — support tickets, reviews, comment threads, the question a reader asks *before* buying the argument. One crisp answer per `[faq]`, front-loaded: verdict first, reasoning second. Never pad with keyword-bait questions nobody asks; FAQPage JSON-LD amplifies whatever you write, filler included.
  - *`[answer]`*: put the direct answer in the first sentence, scoped and dated where it matters ("As of 2026…"). It exists to be quoted whole.
  - *`[proof]`*: one verifiable number beats three adjectives — cite the source with `cite`/`cite_label` or leave the block out.
- **`reading-progress.php`** — fixed scroll-fill bar on singular posts/pages; script in `assets/js/reading.js`. Options `rodolfo_progress_enabled`/`_height`/`_position`.
- **`icons.php`** — `rodolfo_icon()` (Lucide line icons) and `rodolfo_social_icon()` / `rodolfo_social_icon_file()`, which inline the brand marks from `assets/icons/social/` (cached per request; keys are checked against `^[a-z0-9-]+$`; `twitter` draws `x.svg`, `wporg` draws `wordpress-profile.svg`; `email` and `website` fall back to Lucide). Footer, Social tab and author cards all use it.
- **`landing.php`** — the switchable Landing layout, its shortcodes and admin screen assets. See §9.
- **`signature.php`** — Signature look: homepage hero, star field, menu bar, header extras, Stay connected, card polish, minimal footer. See §16.
- **`marks.php`** — hand-drawn marks: the block editor format, the `[mark]` shortcode, marked hero words and section headings. See §15.
- **`lobby.php`** — the Landing design: hero with slide text and story tiles, highlights, Latest grid and topic tabs, card chips, four-zone footer, phone bar and the Landing design tab of Theme Options. See §14.
- **`landing-preset.php`** — one-time Landing starter. On the first request after install or update it fills any **empty** Landing setting (layout Landing, Light scheme, Log in / Join now buttons, slider from the stock photos in `assets/img/landing/`), sorts posts that only sit in the default category into keyword categories, and builds a Primary menu from them. Saved values are never replaced. Turn it off with `add_filter( 'rodolfo_lp_preset_enabled', '__return_false' );`.
- **`auto-image.php`** — automatic featured images (Settings → Auto images): first image in the post, else a Pexels/Pixabay stock photo, else a fallback image at display time. Runs in WP-Cron after publish. Keys go in the database or in `wp-config.php` as `RODOLFO_PEXELS_KEY` / `RODOLFO_PIXABAY_KEY`; never in theme files.
- **`excerpts.php`** — link-aware excerpts on cards, search, the featured story and landing rows. Feeds and meta descriptions keep core excerpts.
- **`parallax.php`** — opt-in image parallax with hero/featured/card targets, three intensities, layout scope and a mobile switch. Nothing loads when it is off; reduced motion disables it.
- **`quotes.php`** — quote and pull-quote styles: body classes `tk-quote-{rule|mark|panel}` and `tk-qc-{accent|ink|custom}`, `assets/css/quotes.css`, and the `tk-rule` / `tk-mark` / `tk-panel` block styles for core/quote. See §12.
- **`newsroom.php`** — the Newsroom set: masthead header, cover lead story, category tags with ruled bylines, dark footer, display page titles, the Newsroom homepage with category tabs, the `[band]` shortcode and the Newsroom tab of Theme Options. See §13.
- **`editorial.php`** — the Editorial style: body classes `tk-type-editorial` / `tk-cards-flat`, `assets/css/editorial.css`, and the Editorial front page. See §11.
- **`read-more.php`** — folds long single posts behind a fade and a "Read Full Article" button. See §10.
- **`author-social.php`** — author profile links on author cards, using the same brand marks.
- **`footnotes.php`**, **`endmark.php`**, **`guest-authors.php`**, **`preferred-sources.php`**, **`content-hygiene.php`**, **`page-states.php`**, **`views.php`** — see `docs/ssot.md` for their options and data. `views.php` throttles repeat views with a salted `wp_hash()` of a validated IP and the post ID; the user agent is not used.
- **`donate.php`** — `[donate url label]` shortcode → accented button linking to the owner's gateway URL (`rodolfo_donate_url`/`_label`). Can also place itself automatically: the `rodolfo_donate_auto` option (`posts` / `posts_pages`) appends the button to the content end via `the_content`, no shortcode needed; `rodolfo_donate_button()` is the shared render helper and `rodolfo_donate_auto_block` filters the auto-placed markup. Presentational only; payment processing stays in a dedicated plugin.

### 8. Test harness

`tests/test-theme.php` runs without WordPress (`php tests/test-theme.php`): static source checks, unit tests of pure helpers under small WordPress stubs, `php -l` on every PHP file, `node --check` on every script, and a dry run of `rebrand-theme.sh` on a temporary copy. Add a check in the same release a regression is fixed. Current count: 1378 checks.

### 9. Landing layout (`inc/landing.php`)

Switched on with Theme Options → Landing → Site layout = Landing (`rodolfo_site_layout`). Off by default; the module can also be disabled under Features.

- **Skin**: `html[data-skin="landing"]` (via `language_attributes`) and `body.tk-landing`; the `header.php` boot script forces dark mode. Styles: `assets/css/landing.css`. Colours are CSS variables (`--tk-lp-bg`, `-surface`, `-line`, `-text`, `-muted`, `-cta`, `-glow`, plus derived `-cta-ink`/`-cta-hi`/`-cta-lo`) printed from `rodolfo_lp_vars()`.
- **Colour schemes**: `rodolfo_lp_schemes()` returns Midnight, Emerald, Crimson, Royal and Light (a light page tone, `html[data-lp-tone="light"]`). The Custom scheme reads `rodolfo_lp_c_{bg,surface,line,text,muted,cta,glow}`; an empty or invalid colour falls back to Midnight. `rodolfo_lp_cta_color` overrides the button colour on any scheme, and `rodolfo_lp_ink()` picks dark or white button text by WCAG contrast.
- **Header**: two buttons (`rodolfo_lp_btn1/2_label/url`) replace search, tags, RSS and the theme toggle; on phones the primary button stays in the bar and both appear in the mobile menu.
- **Slider**: up to four slides (`rodolfo_lp_slide_{1-4}_img/id/url/alt`), on the front page, every page or off (`rodolfo_lp_slider_scope`), autoplay 0 or 3–30 s (`rodolfo_lp_slider_interval`). Script `assets/js/slider.js`: scroll-snap track, arrows, dots, pause on hover/focus/hidden tab, no autoplay under reduced motion. The countdown restarts whenever a slide comes into view, and the hero carries `.is-running` while it counts (the Landing design's progress bars use it). With the Landing design hero on, `rodolfo_lp_slider()` hands over to `rodolfo_lx_hero()`; the `header.php` call is unchanged. A slide picked from the Media Library stores its attachment ID and renders through `wp_get_attachment_image()` (responsive `srcset`); a hand-typed URL clears the ID and is used as is. The first slide loads with `fetchpriority="high"`, the rest lazily.
- **Links**: outbound links from buttons, slides and shortcodes get `rel="sponsored nofollow noopener"` (`rodolfo_lp_sponsored`, default on); internal links get none.
- **Responsible gaming**: an 18+ notice in the footer (`rodolfo_lp_rg_enabled`, `_text`, `_url`), on by default.
- **Front page**: below the home buttons, up to four category sections. A post filed in several categories shows once, under the first. With the Landing design front part on, `rodolfo_lp_front_intro()` prints nothing and `rodolfo_lp_front_posts()` hands over to `rodolfo_lx_front()`.
- **Shortcodes** (work in either layout; `landing.css` loads whenever a post uses them): `[cta_buttons]` with `[cta url style size]` (styles `cta`, `ghost`), `[panel style]` (`accent`, `muted`, `gold`), `[tiles columns]` (2–6) with `[tile image url title badge]`. `rodolfo_lp_unautop()` strips the stray `<p>`/`<br>` wpautop adds around them.

### 10. Read-more fold (`inc/read-more.php`)

Off by default; switch it on under Theme Options → Read more.

- **Same HTML for everyone.** The full article is always in the page source. Search engines and AI crawlers read the complete text, and no user agent or IP is checked. The gate carries `data-nosnippet`. Do not add paywall structured data: the article is free.
- **Markup.** A `the_content` filter at priority 10000 (after the endmark at 9999; filter `rodolfo_rm_content_priority`) appends `<div class="tk-rm-gate">` with the button. Footnotes, the endmark and the Preferred-source box sit inside the fold. CSS finds the container with `:has(> .tk-rm-gate)`, so no wrapper is added.
- **No layout shift, no new inline script.** `<html>` gets `data-rm="all"` (or the mobile breakpoint), and the existing dark-mode boot script in `header.php` adds `.tk-rm-on` before the first paint.
- **Fallbacks.** Without JavaScript, without `:has()` support, and in print, the article shows in full. An article that only just passes the visible height opens at once.
- **Opening.** `assets/js/read-more.js` opens the fold on the button, when keyboard focus moves below the fold, and on links to anchors inside it (footnotes, table of contents, shared `#` links). Focus moves into the article after the button disappears. Reduced motion skips the animation.
- **Colours.** Automatic reads the first painted background behind the article and its text colour, and follows the dark-mode toggle and the Landing skin. Theme accent matches the fade the same way and uses the Customizer accent for the button. Light, Dark and Custom use fixed colours (`--tk-rm-*`).
- **Applies when** the module and the switch are on, the view is a single post of a chosen type, and the post is not a feed, preview or password-protected. It is skipped for excluded categories and post IDs, for logged-in users when that is ticked, and for posts below the minimum word count. `rodolfo_rm_applies( $applies, $post )` has the final say.

### 11. Editorial style (`inc/editorial.php`)

A print-inspired look for the Standard layout, set under Theme Options → Content. The three switches work alone or together, and all default to the existing look.

- **Type style** (`rodolfo_type_style`: `sans` | `editorial`). Editorial sets the article body in `--tk-ed-serif` (Charter, Bitstream Charter, Sitka Text, Iowan Old Style, Cambria, Georgia) at 1.25rem/1.6 in a 42rem column. Headlines use the heavy display serif and article sub-headings a strong sans. Category pills (`.tk-pill`) become uppercase labels, and the article (`.tk-article`) loses its card border and shadow. These are system fonts, so nothing is downloaded; macOS and iOS show Charter, other systems fall back down the list.
- **Card style** (`rodolfo_card_style`: `rounded` | `flat`). Flat strips card boxes, the colour strip, avatars and the hover lift, and separates stories with thin rules. Keyboard focus shows as an accent outline.
- **Homepage layout `editorial`.** `index.php` hands page 1 of the posts index to `rodolfo_ed_front()`:
  - post 1 is the lead, with a category label and excerpt; its image loads eagerly with `fetchpriority="high"`;
  - posts 2–5 sit in the side columns;
  - the rest form a ruled row of text stories, four per line;
  - below come Trending (`rodolfo_trending_posts()`, 7 days) and Most read (`rodolfo_popular_posts()`), with no post in both. Both need view counting on; otherwise the section is left out.
  
  The layout reads only the main query, so pagination is exact. Later pages use the normal card grid.
- **Loading.** `editorial.min.css` loads only when a switch is on and the Landing layout is not active. Colours come from `--tk-ed-*` variables, with dark-mode values under `html.dark`, plus the accent variables.

### 12. Quote styles (`inc/quotes.php`)

Rodolfo's own quotation design for post and page content, set under Theme Options → Content.

- **Quote style** (`rodolfo_quote_style`: `rule` | `mark` | `panel` | `plain`, default `rule`). Rule puts a 2px colour bar beside larger, medium-weight text. Mark sets one large opening quotation mark above the text, with no box. Panel puts the quote on a tinted card with a colour edge; the corners follow Card style (square under Flat). Plain leaves the typography default. In every style but Plain, a citation (`<cite>`) is a small uppercase label after a short colour dash.
- **Quote colour** (`rodolfo_quote_colour`: `accent` | `ink` | `custom`, plus `rodolfo_quote_c`). Accent uses `--tk-accent`, and `--tk-accent-400` in dark mode for contrast. Ink makes quotes monochrome. Custom adds `--tk-q-custom` through `wp_add_inline_style`. A preview under the colour field follows both selects.
- **Per block.** The Quote block's Styles panel offers Rule, Mark and Panel (`is-style-tk-*`). A block style wins over the site setting, and also works when the site is set to Plain.
- **Pull quotes** (`.wp-block-pullquote`) are centred, larger and bold, under a short colour bar and above a hairline rule, whatever the quote style.
- **Type.** Quotes use the body font, or the editorial serif under Type style: Editorial. Tokens are `--tk-q-*` on `body`, with dark values under `html.dark body`.
- **Block editor.** `rodolfo_q_editor_css()` rewrites `assets/css/quotes.css` for the editor canvas and adds it through `block_editor_settings_all`: the selectors for the current quote style, colour, Type style and Card style are kept, the rest point at `.tk-qe-off`, and dark mode is dropped (the editor stays light). WordPress scopes the result to `.editor-styles-wrapper`. The readable source is used because its selectors are stable; edit `quotes.css` and both the front end and the editor follow. Under Plain, the editor keeps its usual quote look and the per-block styles still show.
- **Loading.** `quotes.min.css` loads on every Standard-layout page. The Landing layout keeps its own quote style and skips the file.

### 13. Newsroom set (`inc/newsroom.php`)

A news-site look for the Standard layout, under Theme Options → Newsroom. The master switch `rodolfo_nr_enabled` is off by default, so nothing changes until you tick it. Once it is on, each part can be switched off on its own (`rodolfo_nr_{part}`, all on by default):

- **Masthead** (`masthead`). A three-column header: utility links on the left (the **Utility Links** menu location, else the first four header Pages), the logo or the site name as a bold uppercase wordmark in the centre, and the dark-mode toggle plus up to two buttons on the right (`rodolfo_nr_btn1_*` light, `rodolfo_nr_btn2_*` solid; empty labels hide them). Under it, between hairlines, a category bar from the Primary menu (else the eight most-used categories) and a search button. With JavaScript the button opens the theme's instant-search dialog; without it, a `<details>` drop-down holds a plain search form. On phones the hamburger sits on the left and the buttons move into the mobile menu. The IDs `#tk-mobile-toggle`, `#tk-mobile-menu` and `#theme-toggle` are kept, so `main.js` drives them unchanged.
- **Cover lead** (`cover`). On the Magazine homepage the lead post becomes a full-width cover: the featured image in greyscale under the cover tint (a multiply duotone), category tags, a large uppercase headline (`clamp(2rem, 5.4vw, 4.75rem)`), the excerpt and an author / date byline. The image loads eagerly with `fetchpriority="high"`. Posts without an image get a plain tinted panel.
- **Tags and bylines** (`tags`). Cards across the site lose their border, colour strip and topic line; category tags sit on the image, and the author line becomes an uppercase byline that runs into a hairline rule.
- **Dark footer** (`footer`). Three zones: brand (logo or wordmark, tagline, preferred-source link), social profiles shown as icon plus handle (`x.com/name`; email shows the address), and the utility links. Below a hairline: © year with the footer text, and the Secondary menu (else the footer links). The 18+ notice stays in the Landing layout only, as before.
- **Display titles** (`titles`). Page titles (`.tk-page-title` in `page.php`) become large uppercase display type.
- **Corners** (`rodolfo_nr_corners`: `round` | `soft` | `square`, default `round`). One variable, `--tk-nr-r` (16px, 6px or 0), rounds the cover, images and the promo band; buttons, tags and fields use half of it (`--tk-nr-r-sm`).
- **Colours** (`rodolfo_nr_c_{button|highlight|ink|tint|footer}`, defaults `#172554`, `#b91c1c`, `#252527`, `#001735`, `#252527`). Printed as `--tk-nr-*` custom properties only. Text on buttons, tags and the footer is white or near-black, whichever contrasts more (`rodolfo_nr_text_on()`, WCAG luminance). Dark mode swaps the ink, rules and panels. The tab has a colour picker per role and a live preview.

**Newsroom homepage.** Set Homepage layout to *Newsroom* (Theme Options → Content). Page 1 of the posts index becomes:

- post 1 as the cover;
- posts 2–7 in a three-column grid;
- the promo band (`rodolfo_nr_band_*`; hidden while its title is empty);
- the category tabs (`rodolfo_nr_tab_cats`, up to six): for each category, one large story and four small ones from a five-post `WP_Query` with `no_found_rows`. Every panel is in the HTML: without JavaScript they stack under their own headings, and `assets/js/newsroom.js` turns them into ARIA tabs (arrow keys, Home, End, the URL hash);
- the rest of the main query under *More stories*, with every third story text-only and a *Show all* link to page 2;
- pagination.

The stories come from the main query, so pagination is exact; page 2 and later use the normal card grid. The page's `<h1>` is the site name, visually hidden.

**Promo band shortcode.** `[band label="Weekly briefing" title="Get the week's reporting" button="Sign up" url="https://…"]Optional text[/band]` renders the same band inside any post or page. It is registered only if no plugin has claimed `[band]`.

**Loading.** `newsroom.min.css` loads when the set is on, on the Newsroom homepage, or on a page that uses `[band]`. `newsroom.min.js` loads only with the masthead or the category tabs. Nothing loads in the Landing layout, and no fonts are downloaded.

### 14. Landing design (`inc/lobby.php`)

A fuller look for the Landing layout, under Theme Options → Landing design. The master switch `rodolfo_lx_enabled` is off by default. Once it is on, each part can be switched off on its own (`rodolfo_lx_{part}`, all on by default):

- **header**: the menu sits in a pill on one row; on mid-size screens it scrolls sideways instead of wrapping. The logo mark takes the button colour.
- **hero**: the slider becomes a rounded stage. Each slide can carry a label, a headline (`*asterisks*` set words in the button colour), text and a button (`rodolfo_lp_slide_{1-4}_{eyebrow,title,text,button}`). The button links to the slide's link, or to header button 2. A second link (`rodolfo_lx_link_label/_url`) and small print (`rodolfo_lx_terms`, default "18+ · Terms apply · Play responsibly") follow. Progress bars replace the dots and fill while autoplay counts down (`assets/js/slider.js` sets `.is-running`). On the front page, the two newest posts sit beside the stage as tiles. On phones the words move below the picture.
- **trust**: four highlights under the hero on the front page (`rodolfo_lx_trust_{1-4}_title/_text`). The first defaults to "18+ only". An empty title hides a highlight.
- **front**: the front page becomes a Latest grid of six, then topic tabs (`rodolfo_lx_tab_cats`, else the four most-used categories), each with one large story and four rows. No story shows twice on the page. Without JavaScript the panels stack, each under its name; `assets/js/lobby.js` turns them into keyboard-accessible tabs.
- **band**: a promo band in the scheme's glow colour after the topic tabs (`rodolfo_lx_band_{label,title,text,button,url}`). An empty title hides it.
- **cards**: category chips on card images and uppercase ruled bylines on theme cards everywhere in the Landing layout.
- **footer**: brand, Explore (top categories), Help (footer links) and Follow (social links as icon and handle). The 18+ notice becomes a panel inside the footer; it is never removed.
- **dock**: on phones the two header buttons move to a bar fixed to the bottom of the screen, with safe-area padding.

Corners come from `rodolfo_lx_corners` (Round 24px, Soft 12px, Square), printed as `--tk-lx-r`. Buttons are larger than in the plain Landing look and take their shape from the same setting (`--tk-lx-btn-r`: pill, 12px or square); a header button radius set under the Landing tab still wins, and the homepage buttons keep their own settings. Colours come from the active Landing scheme, so every scheme and the Light tone work without extra settings. Body classes are `tk-lx` and `tk-lx--{part}`. The CSS (`assets/css/lobby.css`) loads only while the design is on; `lobby.min.js` loads only on the front page with the front part on. Nothing runs in the Standard layout, and no fonts are downloaded.

### 15. Hand-drawn marks (`inc/marks.php`)

Sketched marks over words: underline, circle, box, highlight, strike through, cross out and brackets. The markup is `<span class="tk-hand" data-hand="circle">words</span>`. Authors add it in three ways:

- **Block editor**: select text and pick a *Hand-drawn …* entry from the text toolbar's More menu (`assets/js/marks-editor.js`, a rich-text format `rodolfo/hand`). Picking the active type again removes it.
- **Shortcode**: `[mark type="circle"]words[/mark]`. It is registered only if no plugin owns `[mark]`.
- **Landing hero**: Theme Options → Landing design → *Marked words* (`rodolfo_hd_hero`) gives the `*asterisk*` words in slide headlines a mark instead of the colour style.

Theme Options → Content sets the colour (`rodolfo_hd_colour`: theme accent, which is the button colour in the Landing layout; ink; or a custom colour `rodolfo_hd_c`), the draw-in animation (`rodolfo_hd_animate`, on) and *Section headings* (`rodolfo_hd_headings`: off, underline or highlight) for the front-page section titles of the Landing design and Newsroom set. A preview draws the marks live.

**Drawing.** `assets/js/marks.js` puts an SVG just before each mark, positioned from its containing block, and draws when the words scroll into view. Strokes wobble and go over twice; the wobble is seeded from the words, so a redraw after resizing looks the same. Circles and boxes follow each line, so wrapped words are marked line by line. Under reduced motion, or with the animation off (`body.tk-hd-still`), marks appear without drawing in. The SVG is `aria-hidden`; the words stay ordinary text.

**Without the script.** `assets/css/marks.css` gives each type a plain CSS version (underline, background highlight, line-through, outline, rounded outline, side borders). It shows before drawing, without JavaScript, in print and in the block editor canvas (fed through `block_editor_settings_all`). The CSS and script load only on posts that contain a mark, or where the hero or heading options use one. The code is the theme's own; no library is bundled.

### 16. Signature look (`inc/signature.php`)

Optional touches for the Standard layouts, each off until switched on under Theme Options → **Signature**. Everything takes the theme accent, so it follows the colour you set. Styles are in `assets/css/signature.css`; there is no front-end script.

- **Homepage hero** (`rodolfo_sg_hero`): a centred block on page 1 of the posts page, in place of the site name, with an optional emblem image (Media Library picker, `assets/js/signature-admin.js`), a headline, a line of text and up to two pill buttons. An empty headline or text falls back to the site name and tagline.
- **Star field** (`rodolfo_sg_stars`): a faint fixed dot pattern behind the page, in dark mode only (`body.tk-sg--stars`).
- **Menu bar** (`rodolfo_sg_navline`): an accent line under the current menu item that also grows under links on hover. The automatic page menu now marks the current page with `aria-current="page"`, as WordPress menus already do.
- **Header extras** (`rodolfo_sg_header`): round icons for the first three social links from 1280px, and a glowing pill button (`rodolfo_sg_pill_label`, `rodolfo_sg_pill_url`) from 768px; below that the button moves into the menu panel. While this is on, a long menu scrolls sideways within its own space, with a fade at its edge, and the tagline shortens, so the page never scrolls sideways.
- **Stay connected** (`rodolfo_sg_connect`): a heading, all your social links as round icons and a newsletter card, under the posts on page 1 of the posts page, or anywhere with `[stay_connected]` (registered only if no plugin owns the tag). The card appears once a form address is set (`rodolfo_sg_nl_action`); the email field name (`rodolfo_sg_nl_field`, default `email`) must match your newsletter service. The form posts straight to that service in a new tab.
- **Archive and card polish** (`rodolfo_sg_cards`): archive, search and paged-home headings in a panel, the date above each card title (instead of under the author), three lines of excerpt, equal-height cards and a slight lift on hover.
- **Minimal footer** (`rodolfo_sg_footer_min`): only the bottom bar (copyright line, links, social icons).

The Landing layout has its own header and front page, so the hero and header extras show only in the Standard layouts. The Newsroom set replaces the header and footer with its own masthead and footer when those parts are on.

## Template hierarchy

```text
rodolfo/
├── style.css                        # Theme header + skip link, mobile nav, footer utilities
├── functions.php                    # Enqueues, setup, hooks, Theme Options, rodolfo_icon()
├── readme.txt                       # WordPress.org readme (end users) — must stay in root
├── screenshot.png                   # 1200×900 theme screenshot
├── header.php                       # <head>, nav, background, logo (Newsroom masthead branch; Signature header extras)
├── footer.php                       # Footer, social links, wp_footer() (Newsroom and Landing design footer branches; Signature minimal footer)
├── index.php                        # Home loop + magazine hero; Editorial / Newsroom front pages; Signature hero and Stay connected
├── single.php                       # Single post (delegates to content-single)
├── page.php                         # Static page (.tk-page-title for display titles)
├── archive.php                      # Date, author, CPT archives
├── category.php                     # Category archives (emoji icon header)
├── tag.php                          # Tag archives
├── search.php                       # Search results
├── 404.php                          # Not-found page
├── comments.php                     # Comment list + form
├── searchform.php                   # Themed get_search_form() markup
├── sidebar.php                      # Optional widget column (guarded)
├── tags-page.php                    # Virtual /tags/ index template
├── page-sitemap.php                 # Page template: HTML sitemap
├── .gitattributes                   # Excludes tests, docs and scripts from git archive
├── build-release.sh                 # Validates versions/tests and builds a clean release zip
├── sync-assets.sh                   # Re-minifies readable CSS/JS sources via esbuild
├── rebrand-theme.sh                 # Rewrites the tk- prefix and theme identity
├── inc/                             # Feature modules (required by functions.php)
│   ├── accent.php                # Customizer accent colour
│   ├── aeo.php                   # AEO shortcodes + FAQPage JSON-LD
│   ├── author-social.php         # Per-user social contact fields
│   ├── auto-image.php            # Automatic featured images: content image, stock photo, fallback
│   ├── breadcrumbs.php           # Breadcrumb trail (defers to Rank Math)
│   ├── category-color.php        # Per-category accent colour
│   ├── click-to-tweet.php        # [bctt] click-to-tweet quote shortcode
│   ├── comment-guard.php         # Honeypot + time trap + optional Turnstile
│   ├── content-hygiene.php       # Image alt/size, link rel handling, per-post SEO box
│   ├── donate.php                # [donate] button + optional auto-placement
│   ├── editor.php                # Block editor parity: styles, palette, font sizes
│   ├── editorial.php             # Editorial style: serif type, flat cards, editorial front page
│   ├── endmark.php               # End mark after the last paragraph
│   ├── excerpts.php              # Display-only, link-aware listing excerpts
│   ├── favicon.php               # Site-icon fallback
│   ├── fonts.php                 # System stack; optional self-hosted WOFF2
│   ├── footnotes.php             # ((note)) footnotes, numbered and linked
│   ├── guest-authors.php         # Custom bylines instead of the WordPress user
│   ├── icons.php                 # Lucide icons + social brand marks — loads first
│   ├── landing-preset.php        # Landing starter preset (first-run configuration)
│   ├── landing.php               # Landing layout, slider, CTA/panel/tile shortcodes
│   ├── lobby.php                 # Landing design: hero copy, topic tabs, footer, phone bar
│   ├── marks.php                 # Hand-drawn marks: editor format, [mark], hero and headings
│   ├── signature.php             # Signature look: hero, star field, header extras, Stay connected, card polish
│   ├── llms-txt.php              # Virtual /llms.txt (llmstxt.org)
│   ├── login.php                 # Branded wp-login screen
│   ├── maintenance.php           # Maintenance / coming-soon holding page (wp_die_handler)
│   ├── meta-tags.php             # SEO description / OG / Twitter
│   ├── nav.php                   # Page-driven nav (current page gets aria-current), privacy resolver, footer utility links
│   ├── newsroom.php              # Newsroom set: masthead, cover, tags, dark footer, homepage
│   ├── options-actions.php       # Admin CSS, export/import/reset, menu
│   ├── options-page.php          # Theme Options screen, settings registration, sanitizers
│   ├── page-states.php           # Coming-soon Pages + latest-post stamp
│   ├── parallax.php              # Opt-in, motion-aware image parallax
│   ├── performance.php           # Perf toggles + header/body/footer script injection
│   ├── post-display.php          # Per-post display flags
│   ├── preferred-sources.php     # Google Search Preferred Sources link/button
│   ├── privacy-embeds.php        # Consent-gated iframe embeds
│   ├── quotes.php                # Quote and pull-quote styles, front end and editor
│   ├── read-more.php             # Read-more fold for long posts
│   ├── reading-progress.php      # Scroll progress bar
│   ├── reading-time.php          # Reading estimate, series taxonomy, feed content
│   ├── related-posts.php         # Related posts on single view
│   ├── schema.php                # JSON-LD structured data
│   ├── search-palette.php        # ⌘K search palette
│   ├── settings.php              # Option registry + sanitizers (persistence contract)
│   ├── setup.php                 # Idempotent page scaffolding + starter content
│   ├── sidebar.php               # Optional widget area (off by default)
│   ├── social-card.php           # Generated OG card (?rodolfo_card=<id>)
│   ├── system-report.php         # Theme-scoped diagnostics + JSON export
│   ├── tags.php                  # Virtual /tags/ route
│   ├── toc.php                   # Auto table of contents
│   ├── unlist.php                # Per-post unlisting
│   └── views.php                 # Post view counts, Trending and Most read data
├── tests/
│   └── test-theme.php               # No-WordPress regression checks
├── docs/
│   ├── readme.md                    # This file — developer documentation
│   ├── changelog.md                 # Full technical changelog
│   ├── upgrading.md                 # Roadmap (extension points + planned work) + migration history
│   └── ssot.md                      # Canonical inventory — wins on conflict
├── template-parts/
│   └── content/
│       ├── content-card.php         # Post card — used by all loop templates (Signature date above the title)
│       ├── content-single.php       # Single post article — used by single.php
│       └── series-nav.php           # Previous/next links within a post series
└── assets/
    ├── css/
    │   ├── theme.min.css            # Compiled core CSS — enqueued by WordPress
    │   ├── extras.css, editor.css, admin.css, parallax.css (+ .min twins)
    │   ├── landing.css (+ .min)     # Landing skin and shortcodes
    │   ├── landing-admin.css (+ .min) # Theme Options → Landing: scheme cards, pickers
    │   ├── lobby.css (+ .min)       # Landing design
    │   ├── lobby-admin.css (+ .min) # Theme Options → Landing design: preview
    │   ├── marks.css (+ .min)       # Hand-drawn marks and their plain CSS versions
    │   ├── marks-admin.css (+ .min) # Theme Options → Content: marks preview
    │   ├── signature.css (+ .min)   # Signature look
    │   ├── signature-admin.css (+ .min) # Theme Options → Signature fields
    │   ├── editorial.css (+ .min)   # Editorial style
    │   ├── newsroom.css (+ .min)    # Newsroom set
    │   ├── newsroom-admin.css (+ .min) # Theme Options → Newsroom: colour preview
    │   ├── quotes.css (+ .min)      # Quote styles (also rewritten for the editor canvas)
    │   ├── quotes-admin.css (+ .min) # Theme Options → Content: quote preview
    │   └── read-more.css, read-more-admin.css (+ .min twins) # Read-more fold and its tab
    ├── icons/
    │   ├── site-icon.svg + PNGs     # Favicon fallback
    │   └── social/                  # 45 brand marks (*.svg) + LICENSE.txt
    └── js/
        ├── main.js (+ .min)         # Dark mode, mobile menu, share, bookmark, TOC, ⌘K
        ├── reading.js, preferred-source.js, slider.js, landing-admin.js (+ .min twins)
        ├── read-more.js, read-more-admin.js, quotes-admin.js (+ .min twins)
        ├── newsroom.js, newsroom-admin.js (+ .min twins) # Category tabs, search; colour pickers
        ├── lobby.js, lobby-admin.js (+ .min twins) # Landing design topic tabs; corners preview
        ├── marks.js, marks-editor.js, marks-admin.js (+ .min twins) # Draw marks; editor format; options preview
        ├── signature-admin.js (+ .min) # Theme Options → Signature: emblem image picker
        └── admin.js, resume.js, bctt-block.js, unlist-quick-edit.js, parallax.js (+ .min twins)
```

## Development setup

The 4.0.0 theme ships its compiled assets and no build toolchain: there is no `package.json`, `input.css` or `tailwind.config.js` in the theme. `assets/css/theme.min.css` is the compiled Tailwind v4 output.

- **Editing CSS or JS**: every script and feature stylesheet has a readable source twin alongside its `.min` file (only `assets/css/theme.min.css` is compiled Tailwind output). Edit the readable `.css` or `.js` file, then run `./sync-assets.sh` (or any minifier) to update its `.min` twin. Under `SCRIPT_DEBUG`, `rodolfo_debug_asset_src()` serves the readable twin when present on disk.
- **Packaging a release**: run `./build-release.sh` to verify version parity, run `tests/test-theme.php`, and build `dist/rodolfo.zip` without `.git/`, `tests/`, `docs/` or developer scripts.
- **Tailwind utilities**: only classes already compiled into `theme.min.css` are available. New styling belongs in a feature stylesheet (like `landing.css`) rather than new utility classes.
- **Tests**: run `php tests/test-theme.php` before every commit. It needs PHP 7.4+, and Node.js for the script syntax checks.
- **Rebranding**: `rebrand-theme.sh` rewrites the `tk-` prefix and theme identity in PHP, CSS, JS and SVG files.

## Roadmap

See `docs/upgrading.md` for the roadmap (near/mid-term enhancements, extension points) and the per-version migration history.
