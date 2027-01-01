# SSOT — Rodolfo Theme (Single Source of Truth)

Canonical reference for every setting, hook, template, and convention in the theme.
**If this file and another doc disagree, this file wins — fix the other doc.**

**Accessibility baseline (2.9.0).** Meaningful text never lighter than slate-500 on light backgrounds (slate-400 reserved for dark mode / decorative); global `prefers-reduced-motion` override in style.css — which also hides the autoplay background video entirely (`.rodolfo-bg-video video`); both decorative background wrappers in `header.php` are `aria-hidden`; ⌘K palette restores focus on close; :focus-visible outlines on non-Tailwind interactive elements.

Current version: **4.0.5** (version is read from `style.css` via `wp_get_theme()->get('Version')`, exposed as the `RODOLFO_VERSION` constant; readme.txt `Stable tag` must match).

**Design reference.** The theme is named after and visually modelled on [Rodolfo Berrios' blog](https://rodolfoberrios.com/). The homage is **aesthetic only** — that site runs VuePress, not WordPress, so nothing about its architecture carries over. Concretely, the borrowed elements are the "Name blogging since YEAR" footer line, the deliberately minimal header nav, and the tag-driven structure. When these docs or the theme description reference the blog, use the canonical URL `https://rodolfoberrios.com/` (an earlier `rodolfo.berrios.com` in readme.md was a typo, fixed in 3.0.0).

---

## Feature modules (`inc/`)

`functions.php` requires these on load. Each is self-contained and hooks itself.

| Module | Responsibility | Key guard |
|---|---|---|
| `meta-tags.php` | canonical / description / OG / Twitter tags; noindex via `wp_robots` | `rodolfo_seo_plugin_active()` — stands down under Yoast/Rank Math/AIOSEO/SEOPress/TSF; draft, password-protected and coming-soon singular views emit no description, image or tags |
| `schema.php` | one JSON-LD `@graph` per page | same SEO-plugin guard; skipped on 404 and on draft/password-protected views; encoded with `JSON_HEX_TAG \| JSON_HEX_AMP \| JSON_HEX_APOS \| JSON_HEX_QUOT` |
| `social-card.php` | generated OG card at `?rodolfo_card=<id>`, per-category tint + logo lockup | GD required; else `rodolfo_social_card_url()` returns ''; the gradient's far endpoint blends toward the category colour (light 22% / dark 55%); custom logo bottom-right from the local attachment file (no network), degrading to nothing; remote avatars via `wp_safe_remote_get()` (1 redirect, 512 KB cap, `getimagesizefromstring()` check); no card for draft or password-protected posts |
| `search-palette.php` | ⌘K palette markup + REST endpoint exposure | overlay in wp_footer; searches posts+pages AND categories in parallel (core search endpoint + its term type, wired in main.js); last five queries shown as "recent" rows on open, reader's `localStorage` only; progressive enhancement — the plain search form still works without JS |
| `favicon.php` | bundled site-icon links | `has_site_icon()` short-circuit |
| `category-color.php` | per-category accent (meta + palette) | picked hex validated `^#[0-9a-f]{6}$`, else palette by term ID |
| `toc.php` | auto TOC (h2/h3) on long-form posts + scroll-spy + mobile collapse | only `is_singular('post')` with ≥`rodolfo_toc_min_headings()` (3) headings; heading doubles as a disclosure button (collapses below md only — desktop always open); spy is IntersectionObserver-driven, `is-current` on the accent |
| `related-posts.php` | related posts: pinned → tag overlap → category | manual override via `_rodolfo_related_ids` meta (comma IDs, order kept, published, non-password, listed posts only); every query is `post_type=post`, `publish`, `has_password=false`, unlisted excluded, limit clamped 1–20, built with `array_merge( $base, … )` so stage arguments override the base; tag stage ranks by overlap COUNT scored in PHP over a bounded pool (SQL can't order by intersection size), recency tiebreak; renders nothing when none found |
| `fonts.php` | system font stack; optional self-hosted WOFF2 @font-face + preload | WOFF2 only when enabled (Performance tab) and the files exist in `assets/fonts/`; TTFs never load |
| `icons.php` | inline SVG icons: `rodolfo_icon()` (Lucide, ISC) and `rodolfo_social_icon()` / `rodolfo_social_icon_file()` (brand marks from `assets/icons/social/`) | server-rendered, loads first; social keys must match `^[a-z0-9-]+$` and an existing file, else fall back to Lucide (`email`, `website` → `link`); aliases `twitter`→`x`, `wporg`→`wordpress-profile`; SVGs cached per request, comments stripped, `aria-hidden` + `focusable=false` |
| `nav.php` | Page-driven nav, `rodolfo_privacy_page()`, footer utility links | extracted from functions.php in 3.4.0 |
| `system-report.php` | **theme-scoped** diagnostics + JSON export for System Info | `rodolfo_system_report()` single source; sections Environment / Feature health / **Recommendations** (advice rows, ✓/⚠-prefixed: permalinks, debug output, minification, comment pagination, autoload weight, view-data state — `rodolfo_system_recommendations` filter) / Active settings / Utility pages. **Does not restate Site Health** — no server paths, plugin inventory, DB tables or unrelated constants; a row earns its place only if a Rodolfo feature depends on it or its value explains reported behaviour. `admin_post_rodolfo_system_report` download, `manage_options` + nonce; filterable; loads before options-page |
| `settings.php` | option registry + sanitizer map + social platform registry + `register_setting()` | **the persistence contract** — an option not listed in `rodolfo_option_sanitizers()` does not save |
| `options-actions.php` | admin asset enqueues (`assets/js/admin.min.js`, `assets/css/admin.min.css` — files, never inline: strict-CSP-safe, cacheable), export/import/reset handlers, menu registration | all handlers nonce-checked + `manage_options`; export omits `rodolfo_turnstile_secret` (and the script fields for users without `unfiltered_html`) and sends `nocache_headers()` + `nosniff`; import verifies `is_uploaded_file()` and rejects files over 1 MB before reading |
| `options-page.php` | Theme Options screen markup (tabs, panels, fields) | render only; reads the registry from `settings.php` |
| `maintenance.php` | maintenance / coming-soon holding page (`wp_die_handler`) | extracted from functions.php in 3.4.0 |
| `performance.php` | emoji/embed/jQuery-Migrate toggles + header/body/footer script injection | extracted from functions.php in 3.4.0 |
| `editor.php` | block editor parity | `editor-styles` + `assets/css/editor.min.css` shim; palette derived from `rodolfo_category_palette()`; font sizes mirror front-end scale; gradients disabled; quote styles added to the canvas by `quotes.php` |
| `reading-time.php` | reading estimate, `rodolfo_series` taxonomy, feed content | code blocks weighted at half rate; series ordered by `menu_order` then date, cached per term, flushed on `save_post` |
| `views.php` | post view counter + popular/trending helpers | off by default; `_rodolfo_views` all-time + `_rodolfo_views_daily` 7-day rolling array (date-keyed, pruned on write — **no cron**); bots + editors + throttled repeats excluded (throttle key = salted `wp_hash()` of a validated IP + post ID; invalid IPs are not counted; the user agent is not used); `rodolfo_popular_posts( $count, $scope, $exclude, $window )` — `$window` 1–7 ranks by views *received* in the window via `rodolfo_trending_posts()`, distinct from `$scope` which restricts publish date; both cached per key, flushed on save |
| `author-social.php` | per-user contact fields (Twitter/GitHub/LinkedIn/Mastodon/Bluesky/website) | via native `user_contactmethods`; rendered on the author card with `rodolfo_social_icon()` (same brand marks as the footer) |
| `privacy-embeds.php` | consent-gated iframe embeds (YouTube/Vimeo/SoundCloud/Spotify) | **off by default**; `embed_oembed_html` facade — generic placeholder, deliberately **no provider thumbnail** (that would itself be a third-party request); "always allow" per provider in reader's `localStorage` only; script-based embeds (X) pass through ungated by design; `rodolfo_privacy_embed_providers` filter |
| `comment-guard.php` | comment-form bot protection | **off by default**; honeypot (off-screen, `aria-hidden`, tabindex −1) + signed minimum-time trap (`wp_hash` + `hash_equals`, page-cache-safe: minimum age only) on `preprocess_comment`; never checks logged-in users or ping/trackbacks; Turnstile only when BOTH keys set — script injected on first comment-field focus, never on page load; theme stores only the two keys |
| `accent.php` | Customizer accent colour (Colors → "Accent colour") | the accent system is variable-driven end to end: compiled CSS ships stock blues, style.css re-points blue utilities to `--rodolfo-accent(-700/-500/-400)`, and this module overrides those four vars — **prints nothing at the default cobalt**; shades derived from the one picked hue (never a second stored value); consumed by maintenance page, login, progress fill, embed play button, and the options screen (a one-line dynamic var override — the sole permitted inline admin style) |
| `post-display.php` | per-post hide-title / hide-featured / full-width flags | side meta box, own nonce, `edit_post` capability; a hidden title stays in the accessibility tree as `screen-reader-text`; hidden featured images still feed share cards; templates guard the helper with `function_exists` |
| `page-states.php` | coming-soon Pages + site-updated stamp | post meta `_rodolfo_coming_soon` / `_rodolfo_coming_soon_note`; noindex on coming-soon pages; `rodolfo_site_updated` transient (publish date of newest post — not modified, so old-post edits do not reset it) flushed on save/delete/`transition_post_status` |
| `sidebar.php` | optional widget area | **off by default**; requires enabled + scope match + non-empty, else renders nothing |
| `setup.php` | idempotent page scaffolding + starter content | never overwrites, never deletes; creates no menus; alias-aware (won't duplicate `/privacy` vs `/privacy-policy`, `terms` vs `terms-of-use`) |
| `click-to-tweet.php` | `[bctt]` shortcode + native `rodolfo/click-to-tweet` block (X intent + optional UTM) | shortcode registers only if the BCTT plugin isn't providing `[bctt]`; the **block always registers** and renders through `do_shortcode`, so whichever `[bctt]` implementation is active serves it — block and shortcode cannot drift; editor script `assets/js/bctt-block.js` is buildless vanilla `wp.blocks`, dynamic (`save: null`) |
| `unlist.php` | hide posts from listings (Publish-box toggle + list-table column, quick-edit toggle, filter) | single URL stays live + `noindex`; excluded via `pre_get_posts`; quick-edit checkbox is prefilled by `assets/js/unlist-quick-edit.js` from the column's `data-unlisted` attribute — without the prefill, quick-edit saves would silently re-list; admin filter forces `post__in` `array(0)` when no posts are unlisted (an empty `post__in` would list everything) |
| `llms-txt.php` | virtual /llms.txt summary (GEO) + robots.txt additions | physical files win; serves under **plain permalinks** too (early `REQUEST_URI` check); 404 when `blog_public` is off or maintenance mode is on; unlisted, draft, password-protected and coming-soon entries excluded; robots.txt: nothing added when the site is not public, search traps in the generic group, a pointer to llms.txt, and **no named `Allow:` groups** (they would override wildcard rules); `rodolfo_llms_txt*` / `rodolfo_ai_crawlers_welcome` filters |
| `breadcrumbs.php` | visible Home › Category › Title trail on posts | defers to Rank Math/Yoast renderers; `rodolfo_breadcrumbs_enabled` |
| `aeo.php` | AEO blocks: [answer], [proof], [faqs]/[faq] + FAQPage JSON-LD, [compare], [howto] | JSON-LD only where [faq] rendered and only on published, non-password, non-coming-soon singular views; nested shortcodes in an answer render once; JSON encoded with the full `JSON_HEX_*` set; stays on under SEO plugins (their blocks can't see our shortcodes) — `rodolfo_faq_jsonld` filter suppresses |
| `login.php` | branded wp-login (Custom Logo/Site Icon + accent) | no output if no logo/icon set |
| `reading-progress.php` | scroll reading-progress bar + sticky title strip | script in `assets/js/reading.js` (+ `.min`), never inline; options: enabled/height/position + `rodolfo_sticky_title` (off by default); the strip is `IntersectionObserver`-driven — deliberately no second scroll handler — sits below the site header (height measured at runtime), and appears without animation under reduced motion |
| `landing-preset.php` | one-time Landing starter: fills empty settings (layout Landing, scheme Light, header buttons, slider from `assets/img/landing/`), sorts posts that only sit in the default category into keyword categories (renames the default category), builds a Primary menu, writes category descriptions | runs once per flag (`rodolfo_lp_preset_v1`, `_slides`, `_cats`, `_desc`); never replaces a saved value; off with `add_filter( 'rodolfo_lp_preset_enabled', '__return_false' )`; rules filterable (`rodolfo_lp_preset_cat_rules`, `_default_cat`, `_descriptions`) |
| `auto-image.php` | automatic featured images: first image in the content, then a Pexels/Pixabay stock photo by title/category, then a display-time fallback (Settings → Auto images, own form) | WP-Cron, a few seconds after publish; one try per post; API keys from the database or `RODOLFO_PEXELS_KEY` / `RODOLFO_PIXABAY_KEY` in wp-config, never printed or logged, never in theme files |
| `excerpts.php` | display-only link-aware excerpts for cards, search, featured story and landing rows | core metadata and feed excerpts unchanged; anchors only, no nested anchors |
| `newsroom.php` | Newsroom set: masthead (`rodolfo_nr_masthead()`), cover lead (`rodolfo_nr_cover()`), tags and bylines on cards, dark footer (`rodolfo_nr_footer()`), display page titles, Newsroom homepage (`rodolfo_nr_front()`) with category tabs, `[band]` shortcode, Newsroom tab (`rodolfo_nr_options_panel()`, `newsroom-admin`) | optional module (`rodolfo_disable_newsroom`); master switch `rodolfo_nr_enabled` off by default, parts `rodolfo_nr_{masthead,cover,tags,footer,titles}` default on; body classes `tk-nr`, `tk-nr-{mast,tags,foot,titles}`; templates branch only through `rodolfo_nr_part()`; inactive in the Landing layout; homepage stories from the main query; colours and corners as `--tk-nr-*` custom properties |
| `lobby.php` | Landing design: hero stage with slide text and tiles (`rodolfo_lx_hero()`, called from `rodolfo_lp_slider()`), highlights, Latest grid and topic tabs (`rodolfo_lx_front()`, called from `rodolfo_lp_front_posts()`), chips and bylines on cards, four-zone footer (`rodolfo_lx_footer()`), phone bar (`rodolfo_lx_dock()` on `wp_footer`), Landing design tab (`rodolfo_lx_options_panel()`, `lobby-admin`) | optional module (`rodolfo_disable_lobby`); master switch `rodolfo_lx_enabled` off by default, parts `rodolfo_lx_{header,hero,trust,front,band,cards,footer,dock}` default on; Landing layout only; body classes `tk-lx`, `tk-lx--{part}`; templates branch only through `rodolfo_lx_part()`; no story repeats on the front page; corners as `--tk-lx-r`; colours from the Landing scheme |
| `marks.php` | hand-drawn marks: `<span class="tk-hand" data-hand="…">`, `[mark type]` shortcode, block editor format `rodolfo/hand` (`marks-editor`), hero words (`rodolfo_hd_hero_type()`), section headings (`rodolfo_hd_heading()`), Content-tab fields with a live preview (`marks-admin`) | optional module (`rodolfo_disable_marks`); seven types (`rodolfo_hd_types()`), unknown → underline; `marks.min.css/js` only where a mark is used; plain CSS version before drawing, without JS, in print and in the editor; seeded strokes; reduced motion draws without animation; body classes `tk-hd-{ink,custom}`, `tk-hd-still`; `[mark]` skipped if a plugin owns it; no third-party library |
| `signature.php` | Signature look: homepage hero (`rodolfo_sg_hero()`, index.php), star field, menu bar, header extras (`rodolfo_sg_header()`, `rodolfo_sg_header_menu()`, header.php), Stay connected (`rodolfo_sg_connect()`, `[stay_connected]`), card date (`rodolfo_sg_card_date()`, content-card.php), minimal footer (`rodolfo_sg_footer_min()`, footer.php), Signature tab (`rodolfo_sg_options_panel()`) | optional module (`rodolfo_disable_signature`); seven switches (`rodolfo_sg_switches()`), all off; body classes `tk-sg--{stars,navline,header,cards,footer-min}`; `signature.min.css` only when a switch is on or the post uses the shortcode; hero and header extras skip the Landing layout; no front-end script |
| `quotes.php` | quote styles: `tk-quote-*` / `tk-qc-*` body classes, `quotes.min.css`, core/quote block styles `tk-rule` / `tk-mark` / `tk-panel`, Content-tab fields with preview (`quotes-admin`) | structural module; inactive in the Landing layout; pull quotes always styled; block styles override the site setting; editor canvas gets a rewrite of `quotes.css` via `block_editor_settings_all` |
| `editorial.php` | Editorial style: `tk-type-editorial` / `tk-cards-flat` body classes, `editorial.min.css`, `rodolfo_ed_front()` front page for `rodolfo_home_layout` = `editorial` | structural module; inactive in the Landing layout; front page reads the main query only (exact pagination); Trending/Most read need `rodolfo_views_enabled`; system fonts only |
| `read-more.php` | read-more fold: `.tk-rm-gate` appended at `the_content` priority 10000, `data-rm` on `<html>`, colour vars, Theme Options → Read more admin assets | optional module, off until `rodolfo_rm_enabled`; same HTML for every visitor (no UA/IP checks), `data-nosnippet` gate; `.tk-rm-on` is added by the existing boot script in `header.php` (no inline script of its own); `read-more.min.css/js` only on qualifying posts, admin CSS/JS only on the options screen |
| `parallax.php` | opt-in image parallax (hero, featured, cards; three intensities; landing/standard/both; mobile opt-in) | `parallax.min.css` + script only when enabled and in scope; reduced motion disables it |
| `landing.php` | switchable Landing layout: skin, colour schemes, header CTA buttons, hero slider, 18+ notice, `[cta_buttons]`/`[cta]`, `[panel]`, `[tiles]`/`[tile]` shortcodes, Theme Options → Landing admin assets | optional module; `rodolfo_is_landing()` gates every layout change (`rodolfo_site_layout` = `landing`); `landing.min.css` + inline `--tk-lp-*` vars load only in the Landing layout or when content uses the shortcodes; `slider.min.js` only when the slider is active (it sets `.is-running` on the hero while autoplay counts down); the front page shows each post once across category sections; the hero and front page hand over to `lobby.php` when its parts are on; `landing-admin` CSS/JS + `wp_enqueue_media()` + `wp-color-picker` only on `appearance_page_tk-theme-options`; outbound links `rel="sponsored nofollow noopener"` unless `rodolfo_lp_sponsored` is off; no copied third-party branding |
| `footnotes.php` | `((note))` footnotes with a linked list under the article | protects `pre`/`code`/comments; `<!--startnum=N-->`; per-post list style |
| `endmark.php` | end-of-article mark after the last paragraph + `[end_mark]` | per-post opt-out; respects the footnotes list |
| `guest-authors.php` | per-post custom bylines, guest Person nodes in the schema graph | optional site-wide default |
| `preferred-sources.php` | Google "Preferred source" link or button | script in `assets/js/preferred-source.js`; Google JS only in `js_standard` mode |
| `content-hygiene.php` | image alt/size, nofollow toggle, comment link rel, meta boxes | — |
| `donate.php` | `[donate]` button + optional auto-placement; PayPal-by-email or URL override | builds PayPal hosted `/donate/` URL from `rodolfo_paypal_email`; `rodolfo_donate_auto` appends button via `the_content` on singular views; NO card/token/webhook handling |

**SEO ownership.** `meta-tags.php` + `schema.php` own head SEO output only while no SEO plugin is active. If one is installed, both self-disable; the JSON-LD is generic Article/BreadcrumbList that any plugin also emits, so there is nothing plugin-specific to preserve.

**Build.** The 4.0.0 theme ships compiled assets and no build toolchain (no `package.json`, `input.css` or Tailwind config). `assets/css/theme.min.css` is compiled Tailwind v4 output; only utilities already in it exist. New styling goes in a feature stylesheet (for example `landing.css`), not new utility classes. Dark-mode utilities compile to `.x:is(.dark *)` (specificity 0,2,0), so feature CSS that must beat them uses an id or a body class.

**Asset discipline.** `RODOLFO_ASSET_SUFFIX` defaults to `.min`; every enqueue builds its path with it. As of 4.0.5, every JavaScript asset and every feature stylesheet ships a readable unminified source next to its `.min` twin (`main`, `admin`, `editor`, `extras`, `parallax`, `resume`, `bctt-block`, `unlist-quick-edit`, `landing`, `landing-admin`, `slider`, `reading`, `preferred-source`, `read-more`, `read-more-admin`, `editorial`, `quotes`, `quotes-admin`, `newsroom`, `newsroom-admin`, `lobby`, `lobby-admin`, `marks`, `marks-editor`, `marks-admin`, `signature`, `signature-admin`); only `assets/css/theme.min.css` (compiled Tailwind v4 output) ships minified-only. Under `SCRIPT_DEBUG`, `rodolfo_debug_asset_src()` swaps `.min.(css|js)` URLs to their readable twin after verifying `is_readable()` on disk. Editing a source without regenerating its `.min` twin (`./sync-assets.sh`) changes nothing on a live site. `tests/test-theme.php` asserts both directions of `.min` ↔ source twins. **No inline `<script>` or `<style>` from PHP**, apart from the pre-paint dark-mode boot script and CSS custom-property declarations (accent, landing, read-more, quote, Newsroom, Landing design and mark-colour vars); the test suite scans emitted markup for this.

**Category colour.** Author-picked `category_color` term meta (saved via the shared `rodolfo_save_category_icon` nonce, validated with `sanitize_hex_color`) overrides an auto-assignment from the 8-colour muted palette (`rodolfo_category_palette`, filterable). `rodolfo_category_pill_style( $term_id )` returns `--rc` + tinted background + solid-hue text; consumed by the card, single header, index hero, and category archive. Never introduce a second stored value for a dark-mode variant — the mid-tone hue + alpha tint is designed to work on both grounds.

**Setup invariants.** `inc/setup.php` never overwrites and never deletes; re-runnable from Theme Options. `rodolfo_setup_status()` reports present/missing/empty without side effects; `rodolfo_setup_run()` creates what is absent **and backfills starter content into pages that exist but are empty**, returning a list of what it did. Never-overwrite applies to *non-empty* content only — an empty page has nothing to protect, which is what makes the backfill safe. Existing pages are matched via `rodolfo_setup_find_page()`, which honours alternate slugs, so re-running never produces duplicates. New pages are seeded with block-markup starter content; Privacy/Terms bodies are explicitly-labelled drafts, not legal advice.

**Privacy page resolution.** `rodolfo_privacy_page()` is the single source of truth: Settings → Privacy first, then a published page at `/privacy-policy`, then `/privacy`. Nav exclusion, the footer utility link, and setup all defer to it so they cannot disagree.

**Social platform registry.** `rodolfo_social_groups()` is the source: six groups (social, messaging, media, creative, writing, research), each `array( label, array( key => array( label, placeholder[, type] ) ) )`. `rodolfo_social_platforms()` flattens it in group order, which is also the footer order. `type` defaults to `url` and drives the admin `<input type>` and, via `rodolfo_social_href()`, how a stored value becomes an href — `email` stores a bare address and renders as `mailto:`. Sanitizer entries (`rodolfo_social_<key>`) are **generated** from the list in `rodolfo_option_sanitizers()`. Option keys never change once shipped (`twitter` stays `twitter`; the art follows the brand via the alias in `rodolfo_social_icon_file()`). Adding a platform means: a registry entry, and an SVG in `assets/icons/social/<key>.svg` (single colour, `fill="currentColor"`, no scripts, `href` or event attributes — the test suite checks this and that every file is used); without a file, the Lucide icon of the same name is used if one exists. Footer profile links carry `rel="me noopener noreferrer"`.

**Maintenance page.** Goes through `wp_die()` (canonical path — core status handling and plugin `wp_die` filters still apply), themed via the `wp_die_handler` filter. `wp_die()`'s own stylesheet cannot be overridden from the message argument because it prints `<style>` after the body; replacing the handler is the supported workaround. `rodolfo_maintenance_die_handler()` renders the whole document and `exit`s; the filter is added only inside `rodolfo_maintenance_mode()`, so it never affects other `wp_die()` calls. Because no stylesheet is enqueued on that request, all CSS is inline; it is pinned light to match the site default (no `prefers-color-scheme` block), honours `prefers-reduced-motion`, uses `custom_logo` when set, and sends `noindex` plus `nocache_headers()` so a cached holding page cannot outlive the outage. Copy comes from `rodolfo_maintenance_copy()`: built-in defaults, overridden by the two options above, then filterable via `rodolfo_maintenance_copy`. Bypass remains `edit_theme_options`, not merely logged-in.

**Options module split (3.8.0).** `settings.php` → `options-actions.php` → `options-page.php`, loaded in that order because the latter two read the registry. Adding an option means editing `settings.php` (sanitizer entry) and `options-page.php` (the field); forgetting the former means it silently never saves.

**functions.php scope (3.4.0).** Deliberately lean (guarded by a test, budget 420 since the feature-toggle loader landed): constants, theme supports, enqueues, module loader, and small template helpers only. **Feature toggles**: `RODOLFO_OPTIONAL_MODULES` (slugs; labels via `rodolfo_optional_modules()` in settings.php) — the loader skips a module whose `rodolfo_disable_<slug>` option is truthy, so disabled features are never even required. Only whitelisted modules are skippable; every optional helper a template calls is wrapped in `function_exists`, kept true by the undefined-call test. The Features tab stores **inverted** (a hidden input submits the disable flag, the checkbox — value `''` — overrides it), so an install that never saved the form has everything on. New behaviour belongs in an `inc/` module, not in functions.php. The five structural modules (`icons`, `nav`, `options-page`, `maintenance`, `performance`) load before feature modules because their helpers are called at render time.

**Appearance default.** Light everywhere unless the visitor opts into dark: front end (head script), maintenance page (no `prefers-color-scheme` block), social cards (`rodolfo_card_variant` defaults to `light`), and the editor canvas (pinned light). Adding an OS-preference fallback to any one of these would reintroduce the inconsistency 3.3.0 removed.

**SEO plugin coexistence (invariant).** Detection is `rodolfo_seo_plugin_active()` in `inc/meta-tags.php` — Yoast / Rank Math / AIOSEO / SEOPress / The SEO Framework, plus a filter to force either way. Rules:

| Module | Under an SEO plugin |
|---|---|
| `meta-tags.php` | suppressed entirely |
| `schema.php` | suppressed entirely — two competing graphs is worse than one |
| `breadcrumbs.php` | calls the plugin's own trail |
| `aeo.php` | **keeps emitting** FAQPage — Q/As come from `[faqs]` shortcodes no plugin knows about; opt out via `rodolfo_faq_jsonld` |
| `page-states.php` | filters `wp_robots`, never echoes a robots tag |
| `favicon.php` | unaffected — site icon, not an SEO signal |

**Edit-verification invariant (3.8.2).** When an automated edit inserts a function, verify the *definition* landed (`grep "^function name"`), not merely that the name appears — a call site alone matching is exactly how 3.7.1 shipped a conditional fatal. The harness now enforces the whole-theme call graph: every `rodolfo_*` call must have a definition.

**Never echo a raw `<meta name="robots">` from a `wp_head` hook** — filter `wp_robots` so exactly one tag is emitted. (The maintenance page is the sole exception: it replaces the whole document, so no plugin is running.)

**Schema coverage.** One `@graph` per page, assembled in `rodolfo_schema_output()`: front page → `WebSite`+`Organization`; post → `Article` (+`CreativeWorkSeries` when in a series); Page → `WebPage`/`ContactPage`/`AboutPage` by slug (never `FAQPage` by slug alone); category/tag/tax/date → `CollectionPage`+`ItemList`; author → `ProfilePage`+`Person`; search → `SearchResultsPage`; singular → `BreadcrumbList`. **FAQ Q/As belong to the rendered `[faq]` items** — FAQPage appears only when questions were actually rendered on the page. Whole module self-disables under an SEO plugin.

**Site freshness dates.** Three related but distinct values, deliberately not shared: the footer stamp (`rodolfo_site_updated_time()`, follows `rodolfo_site_updated_mode`), schema `dateModified` (`rodolfo_site_modified_time()`, **always** true modified time — it means "content last changed" and must not follow a display preference), and schema `datePublished` (oldest post). Homepage schema emits its dates whether or not the visible stamp is enabled.

**Editor parity.** The front end styles post content with Tailwind Typography (`prose-lg prose-slate dark:prose-invert`); the editor canvas is a separate document that never receives those classes or the `.dark` toggle. `assets/css/editor.css` restates the scale against `.editor-styles-wrapper` / `.wp-block`. **Keep it in step with `content-single.php`** — if the front-end prose modifier changes, the shim must change too. The editor is pinned light rather than shipping a broken half-dark state.

**Sidebar policy.** The single centred column is the intended reading experience. The sidebar exists for sites that need widgets and is off by default; `rodolfo_has_sidebar()` requires enabled + scope match + non-empty, so neither enabling it alone nor adding widgets alone changes the layout.

**Nav precedence.** An assigned WordPress menu (`primary`/`secondary`) always overrides the per-page location settings — the Navigation tab surfaces a warning callout when this is in effect.

## Documentation ownership

All maintainer/developer docs live in `docs/`; only `readme.txt` stays in the theme root (WordPress.org requires it there). All doc filenames are lowercase.

`upgrading.md` documents **upgrade paths between versions only** — plans and roadmaps belong in `changelog.md` or an issue tracker (the completed 1.0.2 roadmap was archived to a summary in 3.5.2). Since 4.0.0 the docs are not rendered in the dashboard (the Documentation tab and `inc/docs.php` were removed); they are read in the repository.

| File | Audience | Owns |
|---|---|---|
| `docs/ssot.md` | maintainers | canonical inventory (this file) |
| `docs/readme.md` | developers | architecture, dev setup, feature internals |
| `readme.txt` | WP.org / end users | feature blurb, install steps, user-facing changelog |
| `docs/changelog.md` | maintainers | full technical changelog |
| `docs/upgrading.md` | maintainers + site owners | **roadmap** for extending/enhancing the theme (extension points, planned work), plus per-version migration history |

Every functional change updates: `changelog.md` (always), `readme.txt` changelog (user-visible), `readme.md` (if architecture/API changed), `upgrading.md` (if action needed on upgrade), and this file (if inventory changed).

---

## Options (wp_options)

All keys live in the map returned by **`rodolfo_option_sanitizers()`** in `functions.php`.
That map is THE source of truth — settings registration (`rodolfo_register_settings()`),
export, import, and reset all derive their key list from it. To add an option: add it to
the map, add the field to the Theme Options page, done — never hardcode key lists elsewhere.

| Option | Sanitizer | Tab | Rendered in |
|---|---|---|---|
| `rodolfo_footer_text` | `sanitize_text_field` | General | footer © line |
| `rodolfo_nav_locations` | `rodolfo_sanitize_nav_locations` (id⇒header/footer/hidden) | Navigation | per-page location |
| `rodolfo_nav_order` | `rodolfo_sanitize_int_map` (id⇒int) | Navigation | per-page order within its location |
| `rodolfo_footer_util` | `rodolfo_sanitize_footer_util` (key⇒{show,label,order}) | Navigation | built-in footer links (FAQ/Terms of Use/Privacy Policy/Sitemap/RSS) — show, rename, order |
| `rodolfo_link_sitemap` | `esc_url_raw` | General | footer legal row (falls back to `get_sitemap_url('index')`) |
| `rodolfo_maintenance_mode` | whitelist: `'' \| maintenance \| coming_soon` | General | `template_redirect` 503/200 holding page |
| `rodolfo_maintenance_title` | `sanitize_text_field` | General | holding-page headline (blank = built-in copy) |
| `rodolfo_maintenance_body` | `sanitize_textarea_field` | General | holding-page message (blank = built-in copy) |
| `rodolfo_reading_time_enabled` | checkbox (**default on**) | Content | reading estimate in post meta; single engine in `inc/reading-time.php`, `rodolfo_get_reading_time()` is a back-compat wrapper |
| `rodolfo_series_enabled` | checkbox | Content | series nav box on posts |
| `rodolfo_feed_full_content` | checkbox | Content | full posts in RSS (overrides Settings → Reading) |
| `rodolfo_card_variant` | whitelist: `dark \| light` (default **light**) | Content | social share card gradient |
| `rodolfo_sidebar_enabled` | checkbox | Content | master switch for the widget area |
| `rodolfo_keynav_enabled` | checkbox | Content | numbers header nav 1–9 (`data-keynav`, first nav only) |
| `rodolfo_site_updated_enabled` | checkbox | Content | footer date stamp beside the copyright line |
| `rodolfo_views_enabled` | checkbox | Content | count post views (self-hosted) |
| `rodolfo_views_show_meta` | checkbox | Content | show view count in post meta line |
| `rodolfo_resume_enabled` | checkbox | Content | offer "Resume where you left off" pill on return visits |
| `rodolfo_excerpt_length_card` | `absint` (default 24) | Content | excerpt length for card contexts |
| `rodolfo_excerpt_length_search` | `absint` (default 40) | Content | excerpt length for search results |
| `rodolfo_site_updated_mode` | whitelist: `published \| modified` (default `published`) | Content | which date the stamp reports; label follows the mode |
| `rodolfo_sidebar_scope` | `rodolfo_sanitize_sidebar_scope` (`archives \| posts \| everywhere`) | Content | where the sidebar shows |
| `rodolfo_progress_enabled` / `_height` / `_position` | checkbox / `rodolfo_sanitize_progress_height` (2–20px, <2→4) / whitelist `top\|bottom` | Content | reading-progress bar (`inc/reading-progress.php`) |
| `rodolfo_donate_auto` | whitelist: `'' \| posts \| posts_pages` | Content | auto-appends `[donate]` button to content end (`the_content` @ 20) |
| `rodolfo_paypal_email` / `_donate_url` / `_donate_currency` / `_donate_label` | `sanitize_email` / `esc_url_raw` / `rodolfo_sanitize_currency` / `sanitize_text_field` | Content | Donate button destination + label |
| `rodolfo_social_<key>` (45 URL keys, generated) | `esc_url_raw` | Social | footer brand-mark link (hidden when blank); keys from `rodolfo_social_groups()` |
| `rodolfo_social_email` | `rodolfo_sanitize_social_email` (strips a pasted `mailto:`, then `sanitize_email`) | Social | footer link; stored as a **bare address**, rendered as `mailto:` by `rodolfo_social_href()`; no `target="_blank"` |
| `rodolfo_social_style` | whitelist: `circle \| square \| filled \| plain` (default `circle`) | Social | footer link shape |
| `rodolfo_site_layout` | whitelist: `standard \| landing` (default `standard`) | Landing | switches the Landing layout on |
| `rodolfo_lp_scheme` | whitelist: `midnight \| emerald \| crimson \| royal \| light \| custom` (default `midnight`) | Landing | colour scheme (`--tk-lp-*` vars) |
| `rodolfo_lp_c_{bg,surface,line,text,muted,cta,glow}` | `sanitize_hex_color` | Landing | Custom scheme colours; empty/invalid → Midnight value; ignored unless `custom` is chosen |
| `rodolfo_lp_cta_color` | `sanitize_hex_color` | Landing | button colour override on any scheme; text ink picked by contrast |
| `rodolfo_lp_btn{1,2}_label` / `_url` / `_override` | `sanitize_text_field` / `esc_url_raw` / checkbox | Landing | header buttons (bar + mobile menu); `_override` keeps the button's own URL when the shared destination is on |
| `rodolfo_lp_cta_shared_enabled` / `rodolfo_lp_cta_destination` | checkbox (default off) / `rodolfo_sanitize_lp_cta_destination` (HTTP(S) only) | Landing | one destination for every CTA button; no automatic redirect |
| `rodolfo_lp_nav_enabled` / `_sticky` / `_align` / `_width_mode` / `_max_width` / `_bg` / `_text` | checkbox on / checkbox on / `left \| center \| right` / `contained \| full` / optional number / hex / hex | Landing | Landing-only navigation bar |
| `rodolfo_lp_header_scope` / `rodolfo_lp_header_radius` | `all \| front \| off` / optional number | Landing | where the header buttons show; their radius |
| `rodolfo_lp_home_actions` / `_source` / `_mobile` / `_width` / `_gap` / `_radius` | checkbox on / `header \| custom` / `stack \| pair` / optional numbers | Landing | homepage action-button row |
| `rodolfo_lp_home_btn{1-4}_label` / `_url` / `_override` / `_color` | `sanitize_text_field` / `esc_url_raw` / checkbox / hex (generated) | Landing | independent homepage buttons (used when `_source` = `custom`) |
| `rodolfo_lp_sponsored` | checkbox (**default on**) | Landing | `rel="sponsored nofollow noopener"` on outbound links |
| `rodolfo_lp_slider_scope` | whitelist: `front \| all \| off` (default `front`) | Landing | where the hero slider shows |
| `rodolfo_lp_slider_interval` | `rodolfo_sanitize_lp_interval` (0 = off, else 3–30) | Landing | autoplay seconds |
| `rodolfo_lp_slide_{1-4}_img` / `_id` / `_url` / `_alt` | `esc_url_raw` / `absint` / `esc_url_raw` / `sanitize_text_field` | Landing | slides; a non-zero `_id` renders via `wp_get_attachment_image()`, else the URL |
| `rodolfo_lp_rg_enabled` / `_text` / `_url` | checkbox (**default on**) / `sanitize_text_field` / `esc_url_raw` | Landing | 18+ responsible-gaming notice in the footer |
| `rodolfo_lp_slide_{1-4}_{eyebrow,title,text,button}` | `sanitize_text_field` | Landing design | words on each slide; `*text*` in the headline takes the button colour; empty → image only (slide 1 falls back to site name and tagline) |
| `rodolfo_parallax_enabled` / `_hero` / `_featured` / `_cards` / `_mobile` / `_scope` / `_intensity` | checkboxes (hero on) / `landing \| standard \| both` / `subtle \| medium \| strong` | Performance | image parallax |
| `rodolfo_home_layout` | whitelist: `stream \| grid \| magazine \| editorial \| newsroom` (default `magazine`) | Content | posts-index layout; `editorial` renders `rodolfo_ed_front()` and `newsroom` renders `rodolfo_nr_front()` on page 1 |
| `rodolfo_type_style` | whitelist: `sans \| editorial` (default `sans`) | Content | Editorial reading type (`tk-type-editorial`) |
| `rodolfo_card_style` | whitelist: `rounded \| flat` (default `rounded`) | Content | flat cards with rules (`tk-cards-flat`) |
| `rodolfo_quote_style` | whitelist: `rule \| mark \| panel \| plain` (default `rule`) | Content | article quote design (`tk-quote-*`; none under `plain`) |
| `rodolfo_quote_colour` / `rodolfo_quote_c` | whitelist `accent \| ink \| custom` (default `accent`) / `sanitize_hex_color` | Content | quote colour (`tk-qc-*`, `--tk-q-custom`) |
| `rodolfo_nr_enabled` | checkbox (default off) | Newsroom | switches the Newsroom set on (Standard layout only) |
| `rodolfo_nr_{masthead,cover,tags,footer,titles}` | checkbox on (`'1' \| '0'`, default on) | Newsroom | each part of the set; read through `rodolfo_nr_part()` |
| `rodolfo_nr_corners` | whitelist: `round \| soft \| square` (default `round`) | Newsroom | `--tk-nr-r` (16px / 6px / 0); buttons and tags use half |
| `rodolfo_nr_btn{1,2}_label` / `_url` | `sanitize_text_field` / `esc_url_raw` | Newsroom | masthead buttons (1 light, 2 solid); empty label hides |
| `rodolfo_nr_tab_cats` | `rodolfo_sanitize_id_list` (category IDs; first six used) | Newsroom | category tabs on the Newsroom homepage |
| `rodolfo_nr_band_{label,title,button,url}` | `sanitize_text_field` / `esc_url_raw` | Newsroom | promo band on the Newsroom homepage; empty title hides |
| `rodolfo_nr_c_{button,highlight,ink,tint,footer}` | `sanitize_hex_color`; empty → default | Newsroom | `--tk-nr-*` colours (defaults `#172554`, `#b91c1c`, `#252527`, `#001735`, `#252527`) |
| `rodolfo_hd_colour` | whitelist: `accent \| ink \| custom` (default `accent`) | Content | mark colour; accent is the Landing button colour in the Landing layout |
| `rodolfo_hd_c` | `sanitize_hex_color` | Content | custom mark colour (`--tk-hd-custom`); used only with `custom` |
| `rodolfo_hd_animate` | `rodolfo_sanitize_checkbox_on` (default on) | Content | draw marks in on scroll; never under reduced motion |
| `rodolfo_hd_headings` | whitelist: `off \| underline \| highlight` (default `off`) | Content | marks on front-page section headings (Landing design, Newsroom) |
| `rodolfo_hd_hero` | whitelist: `colour \| underline \| circle \| highlight \| box` (default `colour`) | Landing design | how `*asterisk*` words in hero headlines stand out |
| `rodolfo_sg_hero`, `rodolfo_sg_stars`, `rodolfo_sg_navline`, `rodolfo_sg_header`, `rodolfo_sg_connect`, `rodolfo_sg_cards`, `rodolfo_sg_footer_min` | `rodolfo_sanitize_checkbox` (default off) | Signature | the seven Signature look switches |
| `rodolfo_sg_hero_img`, `rodolfo_sg_hero_img_id`, `rodolfo_sg_hero_alt` | `esc_url_raw`, `absint`, `sanitize_text_field` | Signature | hero emblem image; alt falls back to the library's alt text |
| `rodolfo_sg_hero_title`, `rodolfo_sg_hero_text` | `sanitize_text_field` | Signature | hero words; blank → site name, tagline |
| `rodolfo_sg_b1_label`, `rodolfo_sg_b1_url`, `rodolfo_sg_b2_label`, `rodolfo_sg_b2_url` | `sanitize_text_field`, `esc_url_raw` | Signature | hero buttons (each needs text and a link) |
| `rodolfo_sg_pill_label`, `rodolfo_sg_pill_url` | `sanitize_text_field`, `esc_url_raw` | Signature | header pill button |
| `rodolfo_sg_connect_title`, `rodolfo_sg_connect_text` | `sanitize_text_field` | Signature | Stay connected heading and text |
| `rodolfo_sg_nl_action` | `esc_url_raw` | Signature | newsletter form address; the card shows only when set |
| `rodolfo_sg_nl_field` | `rodolfo_sanitize_sg_field` (letters, digits, `_-[]`; blank → `email`) | Signature | name of the email input |
| `rodolfo_sg_nl_title`, `rodolfo_sg_nl_text`, `rodolfo_sg_nl_button`, `rodolfo_sg_nl_note` | `sanitize_text_field` | Signature | newsletter card words |
| `rodolfo_lx_enabled` | checkbox (default off) | Landing design | master switch; Landing layout only |
| `rodolfo_lx_{header,hero,trust,front,band,cards,footer,dock}` | `rodolfo_sanitize_checkbox_on` (default on) | Landing design | part switches |
| `rodolfo_lx_corners` | whitelist: `round \| soft \| square` (default `round`) | Landing design | `--tk-lx-r` (24px, 12px, 0) and the button shape `--tk-lx-btn-r` (pill, 12px, 0) |
| `rodolfo_lx_link_label` / `rodolfo_lx_link_url` | `sanitize_text_field` / `esc_url_raw` | Landing design | second link on every slide |
| `rodolfo_lx_terms` | `sanitize_text_field` (default "18+ · Terms apply · Play responsibly") | Landing design | small print under the slide buttons; empty hides |
| `rodolfo_lx_trust_{1-4}_title` / `_text` | `sanitize_text_field` | Landing design | front-page highlights; empty title hides |
| `rodolfo_lx_tab_cats` | `rodolfo_sanitize_id_list` (category IDs; first six used) | Landing design | topic tabs; empty → four most-used categories |
| `rodolfo_lx_band_{label,title,text,button,url}` | `sanitize_text_field` / `esc_url_raw` | Landing design | promo band on the front page; empty title hides |
| `rodolfo_rm_enabled` | checkbox (default off) | Read more | switches the fold on |
| `rodolfo_rm_post_types` | `rodolfo_sanitize_rm_post_types` (array of public post-type keys; unsaved = `post`, empty = off) | Read more | where the fold applies |
| `rodolfo_rm_devices` / `rodolfo_rm_breakpoint` | whitelist `all \| mobile` / clamp 320–1600 (default 782) | Read more | mobile-only mode and its breakpoint |
| `rodolfo_rm_height` / `rodolfo_rm_min_words` / `rodolfo_rm_fade_height` / `rodolfo_rm_radius` | clamp 200–4000 (600) / 0–20000 (350) / 40–400 (160) / 0–40 (4); blank → default | Read more | fold height, length threshold, fade height, button corners |
| `rodolfo_rm_label` | `sanitize_text_field` (blank → "Read Full Article") | Read more | button text |
| `rodolfo_rm_scheme` | whitelist `auto \| accent \| light \| dark \| custom` (default `auto`) | Read more | colour scheme |
| `rodolfo_rm_c_{fade,bg,text,border,hover_bg,hover_text}` | `sanitize_hex_color` | Read more | Custom scheme colours; empty → Light value |
| `rodolfo_rm_exclude_terms` / `rodolfo_rm_exclude_ids` | `rodolfo_sanitize_id_list` (array; IDs field accepts CSV) | Read more | categories and posts that always show in full |
| `rodolfo_rm_skip_logged_in` | checkbox | Read more | logged-in users see full articles |
| `rodolfo_ai_enabled` / `rodolfo_ai_fallback_id` | checkbox on / `absint` | Settings → Auto images | automatic featured images; provider keys are saved by that page's own form and are not part of export |
| `rodolfo_disable_emojis` | checkbox → `'1' \| ''` | Performance | `init` |
| `rodolfo_disable_embeds` | checkbox → `'1' \| ''` | Performance | `init` |
| `rodolfo_disable_jquery_migrate` | checkbox → `'1' \| ''` | Performance | `wp_default_scripts` |
| `rodolfo_header_scripts` | raw, gated on `unfiltered_html` | Scripts | `wp_head` @ 99 |
| `rodolfo_body_scripts` | raw, gated on `unfiltered_html` | Scripts | `wp_body_open` @ 99 |
| `rodolfo_footer_scripts` | raw, gated on `unfiltered_html` | Scripts | `wp_footer` @ 99 |

Security invariants:
- Scripts options: users without `unfiltered_html` cannot change them (sanitize callback returns the previous value); import skips them.
- Import runs every value through the same sanitizer map.
- Maintenance bypass requires `current_user_can('edit_theme_options')` — NOT `is_user_logged_in()`. 503 responses send `Retry-After: 3600`.
- Admin email / Gravatar must never appear in public HTML — logo fallback is the site's initial in a disc.

## Other stored data

| Data | Storage | Registered / written by |
|---|---|---|
| `category_icon` (emoji) | term meta on `category` | form: `category_add_form_fields`, `category_edit_form_fields`; save: `edited_category`, `create_category` (nonce `rodolfo_save_category_icon` + `manage_categories`) |
| `rodolfo_background_video` | theme mod (Customizer) | `customize_register` → section `rodolfo_background_section`; no background media when unset |
| `custom_logo` | core theme mod | Customizer → Site Identity |
| `rodolfo_bookmarks` | visitor `localStorage` | `main.js` bookmark button |
| `theme` (`dark`/`light`) | visitor `localStorage` | inline `<head>` script + `main.js` toggle. **Light is the default**: the head script sets dark *only* when `localStorage.theme === 'dark'`; OS `prefers-color-scheme` is deliberately not consulted, so dark mode is strictly opt-in |

## Theme supports, menus, admin pages

- Supports: `automatic-feed-links`, `title-tag`, `post-thumbnails`, `html5`, `custom-logo` (80×80 flex), `align-wide`, `responsive-embeds`.
- Menu locations (two tiers): `primary` (header desktop nav + mobile panel via `rodolfo_primary_nav_links()`); `secondary` (below-copyright footer row via `rodolfo_footer_nav_items()`). A third, `utility`, is read only by the Newsroom masthead and dark footer (`rodolfo_nr_utility_links()`, falling back to header Pages). Both are Page-driven: each top-level Page has a **location** (header/footer/hidden) and an **order**, set in Theme Options → Navigation (`rodolfo_nav_location()` / `rodolfo_nav_order_val()`). The footer row merges footer-assigned Pages with the enabled built-in links (Privacy Policy / Sitemap / RSS, each with show+order via `rodolfo_footer_util_config()`), all sorted by order. **Bottom-bar wrap contract**: the ©/legal/social row stays stacked-and-centred below `lg`; every `·` separator shares a `whitespace-nowrap` unit with the link that follows it; the freshness stamp wraps whole; social circles wrap into a centred width-capped grid (pinned by tests — the three-groups-squeezed regression). The designated Privacy Policy page is excluded from the Pages list so it appears once, via the built-in link. The footer "Explore Topics" column is separate and content-driven (top-6 categories). Setup creates no menus.
- Tags page: built-in virtual `/tags/` route (`inc/tags.php` + `tags-page.php`) listing every non-empty tag as a linked pill cloud; no page/menu setup. `rodolfo_tags_url()` handles pretty/plain permalinks; reached via the header Tags icon only (no nav-menu link).
- Admin page: Appearance → Theme Options (`rodolfo-theme-options`), tabs General / Navigation / Content / Signature / Newsroom / Read more / Landing / Landing design / Social Links / Performance / Features / Custom Scripts / System Info (ordered by setup flow). General carries footer text, sitemap override, the **Site setup** block (present/missing/empty table + “Create missing pages & fill empty ones”, posting to `admin_post_rodolfo_run_setup`; creates absent pages and backfills starter content into empty ones, never touching non-empty content). Settings group `rodolfo_options_group`. Tabs are **progressively enhanced**: anchors carry real `?tab=` URLs (server renders the right panel from `$_GET['tab']`, clamped to known tabs), upgraded to client-side switching by the enqueued `assets/js/admin.min.js`. **Never put admin JS in an inline `<script>`** — a CSP without `unsafe-inline` (common via security plugins) silently kills it, which is exactly what 3.8.1 fixed. Styled as a modern-minimalist card UI: gradient hero header showing the live theme version (from `wp_get_theme()`), pill tabs, rounded (16px) panel cards, gradient primary button — all CSS in `assets/css/admin.min.css`, loaded only on this screen. The Landing tab adds `landing-admin` CSS/JS, the Media Library and `wp-color-picker` on the same screen only. On the same screen only: the Read more tab adds `read-more-admin` CSS/JS, the Content tab's quote fields add `quotes-admin` CSS/JS, the Newsroom tab adds `newsroom-admin` CSS/JS with `wp-color-picker`, the Landing design tab adds `lobby-admin` CSS/JS, the Content tab's mark fields add `marks-admin` CSS/JS with the front-end `marks` script for the preview, and the Signature tab adds `signature-admin` CSS/JS (emblem picker, `wp_enqueue_media()`). Reset form is separate from the settings form (nested forms are invalid HTML) — button targets it via the HTML5 `form` attribute. The **System Info** tab renders `rodolfo_system_report()` and offers a nonce-guarded JSON download (`admin_post_rodolfo_system_report`); the export mirrors the on-screen data exactly. It links out to Tools → Site Health rather than duplicating general environment checks.
- `admin_post_*` handlers: `rodolfo_export_settings`, `rodolfo_import_settings`, `rodolfo_reset_settings` (all nonce-checked, `manage_options`).

## Templates

| Template | Handles | Notes |
|---|---|---|
| `index.php` | home | page 1: **magazine hero** — featured + up to 2 secondary via `the_post()`, grid continues from the 4th; never a secondary WP_Query (the lead becomes `rodolfo_nr_cover()` under the Newsroom cover part; the Editorial and Newsroom layouts return early with their own front page). No archive/search branches (dead since 1.2.0). |
| `single.php` → `template-parts/content/content-single.php` | posts | share/bookmark buttons |
| `page.php` | pages | |
| `archive.php` | date/author/CPT | |
| `category.php` | category | emoji icon header; description escaped w/ `wp_strip_all_tags` |
| `tag.php` | tag | same escaping |
| `search.php`, `404.php`, `comments.php` | | |
| all loops | | card via `template-parts/content/content-card.php` |

Every `<main>` has `id="content"` (skip-link target from `header.php`).

## Frontend conventions

- **Custom logo**: never render via `the_custom_logo()` inside a link — it outputs its own home anchor (nested `<a>`) and the full-size image. Both header and footer output a constrained `<img>` from `wp_get_attachment_image_src( $id, 'thumbnail' )`.
- **Pagination**: `the_posts_pagination()` with a custom `class` arg REPLACES the default `pagination` class — CSS must target `.navigation` / `.page-numbers` (style.css), never `.pagination`.
- **Icons**: inline SVG via `rodolfo_icon( $name, $class )` (Lucide, ISC) and `rodolfo_social_icon( $key, $class )` (brand marks) in `inc/icons.php`. Never `<i data-lucide>`, never a CDN script. Add line icons to the `$icons` array; add brand marks as files in `assets/icons/social/`.
- **Fonts**: system stack by default. No remote font requests (GDPR / WP.org). Optional self-hosted WOFF2 via `inc/fonts.php`.
- **CSS**: Tailwind compiled to `assets/css/theme.min.css` (see readme.md Development setup). `style.css` carries theme header + plain-CSS backfills (skip link, mobile nav, footer utilities, pagination, `.screen-reader-text`) for classes missing from the stale compiled sheet — remove backfills after recompiling (pagination + screen-reader-text styles stay; core markup doesn't use Tailwind utilities).
- **JS**: one file per feature in `assets/js/` (`main.min.js` for dark mode, mobile menu, share, bookmark; `reading`, `preferred-source`, `slider`, `resume`, admin scripts), each enqueued only where needed. No external scripts except Google's, opt-in, for the Preferred-source button. Works-without-JS is the baseline; JS enhances.
- **Escaping**: every output escaped (`esc_html`, `esc_attr`, `esc_url`); `$_POST` unslashed + sanitised before use; translatable strings in text domain `rodolfo` with translator comments; counts via `_n()` + `number_format_i18n()`; dates via `wp_date()` not `date()`. **JS strings** are localized through the `rodolfoL10n` object (`wp_localize_script` on `rodolfo-script`) — never hardcode user-facing English in `main.js`; the literals after `||` there are last-resort fallbacks only.
- **Reading time**: `rodolfo_get_reading_time()` — Unicode `preg_match_all('/\S+/u')`, 200 WPM, min 1.

## Footer composition (top → bottom)

1. Brand block: custom logo or initial-disc; wordmark with LAST word in blue accent; tagline.
2. "Explore Topics": content-driven only — top-6 categories (never Pages; those live in the primary/secondary nav). Built BEFORE the heading, which renders only when categories exist.
3. Divider: hairlines + centred blue star SVG ornament.
4. Bottom bar: © `wp_date('Y')` + footer text (auto: "Site Name blogging since {first post year}") · legal row (Privacy from Settings → Privacy, Terms, Accessibility, Sitemap, RSS — each hidden when unset, dot separators generated between rendered links only) · social links (brand marks from `assets/icons/social/`, shape from `rodolfo_social_style`, `rel="me"`).
5. Landing layout only: the 18+ responsible-gaming notice (`rodolfo_lp_rg_notice()`).

## Release checklist

1. Bump `Version` in `style.css` + `Stable tag` in `readme.txt` (must match) and `Current version` in this file — all three. (The theme ships no `package.json` since 4.0.0.)
2. Update the docs — **all five, by name**, since the last two drift most:
   - `docs/changelog.md` — the release entry
   - `readme.txt` — plain-language changelog entry (check parity with the above **across the full history, not just recent entries** — a 2.2.1–2.3.1 gap survived twenty releases because checks only compared recent ranges)
   - `docs/ssot.md` — option table, module table, invariants
   - `docs/readme.md` — feature descriptions, tab list, `inc/` file tree
   - `docs/upgrading.md` — a migration note if behaviour or defaults changed
   Naming them individually is deliberate: "update all docs" was the instruction for several releases and `readme.md`/`upgrading.md` still went stale three times.
3. Regenerate the `.min` twin of every edited CSS/JS source.
4. `screenshot.png` stays 1200×900.
5. Zip folder name `rodolfo/` (no version suffix) — run `./build-release.sh` (or `git archive` with `.gitattributes`) so `.git/`, `tests/`, `docs/`, and root shell scripts are excluded from distributable zips while runtime assets (`assets/css/quotes.css`, `assets/icons/social/LICENSE.txt`) remain.
6. Ship `assets/icons/social/LICENSE.txt` with the icons, and keep the Credits section of `readme.txt` (the two Font Awesome icons are CC BY 4.0 and require attribution).
7. Run `php tests/test-theme.php` (no WordPress required) and `php -l` over changed files.
