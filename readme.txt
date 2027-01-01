=== Rodolfo ===
Contributors: menj
Tags: custom-colors, custom-menu, featured-images, threaded-comments, translation-ready, dark-mode, blog
Requires at least: 6.0
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 4.0.5
License: GPLv2 or later
License URI: http://www.gnu.org/licenses/gpl-2.0.html

A fast, text-first blog theme: system fonts, no UI library, full Schema.org structured data, and built-in SEO and GEO tooling.

== Description ==

* Page weight: about 6-9 KB of gzipped HTML plus ~6 KB of gzipped CSS.
* System font stack, no web fonts, no background images.
* One unified Schema.org JSON-LD graph per page (WebSite, Organization or Person, WebPage subtypes, header/footer/navigation, breadcrumbs, articles, FAQ, HowTo, tables, quotations, lists, definitions, images, video, comments).
* Unique titles and descriptions, canonical URLs, noindex rules for search/404, crawlable navigation, HTML sitemap page template (assign "Sitemap" to a page).
* Virtual /llms.txt in four layouts, robots.txt directives for search traps and AI crawlers.
* Optional "Preferred source" button for Google Top Stories (Theme Options).
* Guest authors: per-post custom bylines (one or several names), optional site-wide default, guest Person nodes in the schema graph.
* End mark: a symbol or image after the last paragraph of each article, with per-post opt-out and an [end_mark] shortcode.
* Footnotes: write ((a note)) in a post; numbered, linked notes with back-links appear under the article (per-post list style, merged identical notes, ((ref:N))).
* Unlist: hide any post or page from listings, search, feeds, sitemaps, navigation and prev/next links while its direct URL keeps working (noindex). Publish-box checkbox, Quick Edit, Bulk Edit, list filter.
* Layout switches (home layout, header layout, footer columns) for per-site variation.
* Editorial style (Theme Options → Content): serif reading type, flat ruled cards and a newspaper-style front page with Trending and Most read. Off by default.
* Quote styles (Theme Options → Content): Rule, Mark or Panel quotes and centred pull quotes in the accent, ink or a custom colour, shown the same in the block editor.
* Read-more fold (Theme Options → Read more): folds long posts behind a button while the full text stays in the page for search engines. Off by default.
* Newsroom set (Theme Options → Newsroom): masthead with a category bar, cover lead story, category tags with ruled bylines, dark footer with social handles, display page titles, Round/Soft/Square corners and five colours; plus a Newsroom homepage with category tabs and a [band] promo shortcode. Off by default.
* Optional scroll parallax (Theme Options → Content): separate hero, featured and card image targets, three intensities, layout scope, mobile opt-in and automatic reduced-motion support. Off by default.
* Link-aware excerpts preserve safe clickable hyperlinks in manual and automatic teasers, including the landing layout.
* Signature look (Theme Options → Signature): a centred homepage hero with an emblem image and two pill buttons, a faint star field in dark mode, an accent bar under the current menu item, round social icons and a glowing pill button in the header, a Stay connected section with a newsletter form ([stay_connected]), archive and card polish, and a minimal footer. Each part is off until switched on.
* Hand-drawn marks: underline, circle, box, highlight, strike through, cross out or bracket words from the block editor toolbar or with [mark type="circle"]words[/mark]. Marks draw themselves in as readers reach them, in the theme or a custom colour, with a plain fallback without JavaScript. Optional for Landing hero headlines and front-page section headings.
* Landing design (Theme Options → Landing design): a fuller Landing look with words and a button on each slide, progress bars, story tiles, four highlights, a Latest grid and topic tabs, card chips, a four-zone footer that keeps the 18+ notice, a Log in / Join now bar on phones, larger buttons and Round/Soft/Square corners. Each part can be switched off. Off by default.
* Shared CTA destination (Theme Options → Landing): opt in to one HTTP(S) destination for header and homepage action buttons, with individual button overrides and an optional [cta destination="shared"] shortcode. Tracking parameters are retained; no automatic redirect is used.
* Landing Navigation & Action Buttons: nested native menus, optional sticky header, independent colours and dimensions, and up to four separately configured homepage buttons. Existing header buttons remain the default homepage source.
* Landing layout (Theme Options → Landing): switches the site to an iGaming skin with five colour schemes (four dark, one light), a custom scheme and an optional custom button colour, Log in / Join now header buttons, a full-width image slider, an 18+ responsible-gaming notice, and rel="sponsored" on outbound links. Content shortcodes [cta_buttons]/[cta], [panel] and [tiles]/[tile] work in either layout.
* Social links for 45 platforms (social networks, messaging, video and music, creative, publishing, and research identifiers such as ORCID, ISNI, VIAF and Wikidata), drawn as minimalist single-colour brand marks with four footer styles.

== Installation ==

1. Upload the theme folder to wp-content/themes/ and activate it.
2. Open Appearance > Theme Options and review the General, Content, Signature and Performance tabs.
3. Optional: run rebrand-theme.sh from the theme folder to give each install its own prefix and identity.

== Changelog ==

= Unreleased =
* New: Newsroom set (Theme Options → Newsroom, off by default): masthead header with a category bar, a cover lead story, category tags with ruled bylines, a dark footer with social handles, display titles on Pages, Round/Soft/Square corners and five colour pickers with a live preview. Each part can be switched off.
* New: Newsroom homepage layout (cover story, story grid, promo band, category tabs, More stories) and a [band] shortcode for promo bands in posts.
* New: Landing design (Theme Options → Landing design, off by default): a hero with words and a button on each slide, progress bars and story tiles; four highlights; a Latest grid and topic tabs; category chips on cards; a four-zone footer with the 18+ notice as a panel; and a Log in / Join now bar on phones. Larger buttons and rounded corners (Round, Soft or Square). Each part can be switched off, and colours follow the Landing scheme.
* New: Signature look — homepage hero, star field, menu bar, header social icons and pill button, Stay connected with a newsletter form, archive and card polish, minimal footer (Theme Options → Signature).
* New: hand-drawn marks — a Hand-drawn mark control in the block editor, a [mark] shortcode, and options for Landing hero headlines and front-page section headings (Theme Options → Content and Landing design).
* Fixed: the Landing front page no longer shows a post twice when it is filed in several categories, and card topic lists are separated by a comma and a space.

= 4.0.5 =
* New: Editorial style — serif reading type, flat ruled cards and a newspaper-style front page with Trending and Most read (Theme Options → Content). Off by default; system fonts only.
* New: Rodolfo quote styles — Rule, Mark or Panel quotes and centred pull quotes in the accent, ink or a custom colour, with a live preview (Theme Options → Content). The block editor shows the same styles. Set Quote style to Plain to keep the old look.
* New: read-more fold for long posts (Theme Options → Read more, off by default). The full text stays in the page for search engines and AI crawlers; without JavaScript and in print, articles show in full. Five colour schemes, mobile-only mode and exclusions.
* New: release packager (build-release.sh, .gitattributes) excludes .git, tests, developer docs and shell scripts from production theme zips while enforcing version parity.
* Improved: compressed screenshot.png from 1.43 MB to under 300 KB at 1200x900.
* Improved: every feature script and stylesheet now ships a readable unminified source twin alongside its .min file, with disk-checked SCRIPT_DEBUG loading.

= 4.0.4 =
* Fix: restored missing dark-mode background, hover-border and text utilities for cards, author panels and avatars.

= 4.0.3 =
* New: optional shared CTA destination for all Landing buttons, with per-button overrides. Off by default.

= 4.0.2 =
* New: optional image parallax (hero, featured, cards) with intensity, scope and mobile settings. Respects reduced motion.

= 4.0.1 =
* New: Landing starter preset fills empty Landing settings once (layout, Light scheme, buttons, slider, menu). Turn off with the rodolfo_lp_preset_enabled filter.
* New: automatic featured images from the post content, Pexels/Pixabay, or a fallback (Settings → Auto images).
* New: link-aware excerpts; Landing navigation controls; up to four homepage action buttons.
* New: Landing layout (Theme Options → Landing) with colour schemes, header buttons, a hero slider, an 18+ notice and rel="sponsored" on outbound links. Off by default.
* New: [cta_buttons]/[cta], [panel] and [tiles]/[tile] content shortcodes, usable in either layout.
* New: Media Library picker for slide images (responsive srcset when picked from the library).
* New: colour changer — scheme preview cards and a Custom scheme with seven colour pickers.
* New: 45 minimalist social & platform icons (footer and author cards), 46 footer profile fields grouped by kind, and an icon-style choice. Footer profile links carry rel="me". Saved links are kept.
* Security: no meta tags, share images or structured data for draft, password-protected or coming-soon content; safer JSON-LD encoding; llms.txt respects privacy and site visibility; robots.txt no longer overrides your rules for AI crawlers; safer avatar fetching; related posts skip private posts; settings export omits the Turnstile secret; import limited to 1 MB.
* Changed: reading-progress and Preferred-source scripts moved to files under assets/js.
* Fix: the core stylesheet's box-sizing reset skipped ordinary elements, so full-width containers with side padding overflowed the viewport.
* Fix: SCRIPT_DEBUG no longer points at missing unminified files.

= 4.0.0 =
* Rebuilt for performance, structured data and GEO. Login, donate and click-to-tweet modules are off by default.
* Footnotes: write ((a note)) in a post for numbered, linked notes under the article.
* Unlist now works for every public post type, with Bulk Edit and prev/next exclusion.

== Credits ==

* Line icons: Lucide (https://lucide.dev), ISC License.
* Social & platform icons (assets/icons/social): Minimalist Social & Platform Icons Pack, GPL; most marks from CC0 sources. linkedin.svg and scribd.svg: Font Awesome Free (https://fontawesome.com), CC BY 4.0. See assets/icons/social/LICENSE.txt. Brand names and logos are trademarks of their owners.
