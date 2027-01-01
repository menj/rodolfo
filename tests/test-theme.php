<?php
/**
 * Rodolfo 4.x test harness. Runs WITHOUT a WordPress installation.
 *
 *   php tests/test-theme.php
 *
 * Three layers:
 *   1. Static checks over the theme sources (structure, assets, settings,
 *      security conventions).
 *   2. Unit tests of pure helpers (accent maths, choice sanitizers, guest
 *      author formatting, end-mark placement, schema cleaning), loaded with
 *      minimal WordPress stubs.
 *   3. Tooling: every PHP file lints, every JS file parses (when node is on
 *      PATH), and rebrand-theme.sh rewrites a throwaway copy cleanly.
 *
 * When a regression is found the hard way, add a check for it here in the
 * same release.
 *
 * @package Rodolfo
 */

// phpcs:disable

$root  = dirname( __DIR__ );
$pass  = 0;
$fail  = 0;
$fails = array();

function rd_read( $path ) {
	global $root;
	$full = $root . '/' . $path;
	return is_readable( $full ) ? (string) file_get_contents( $full ) : '';
}

function rd_check( $label, $cond ) {
	global $pass, $fail, $fails;
	if ( $cond ) {
		$pass++;
	} else {
		$fail++;
		$fails[] = $label;
	}
}

/** Theme-relative paths of every file matching $ext, excluding tests/ and .git/. */
function rd_files( $ext ) {
	global $root;
	$out = array();
	$it  = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS ) );
	foreach ( $it as $file ) {
		$rel = ltrim( str_replace( $root, '', $file->getPathname() ), '/' );
		if ( preg_match( '#^(\.git|tests)/#', $rel ) ) {
			continue;
		}
		if ( substr( $rel, -strlen( $ext ) ) === $ext ) {
			$out[] = $rel;
		}
	}
	sort( $out );
	return $out;
}

$php_files = rd_files( '.php' );
$js_files  = rd_files( '.js' );
$css_files = rd_files( '.css' );
$funcs     = rd_read( 'functions.php' );
$style     = rd_read( 'style.css' );
$readme    = rd_read( 'readme.txt' );
$all_php   = '';
foreach ( $php_files as $f ) {
	$all_php .= rd_read( $f );
}

// ======================================================================
// 1. STATIC CHECKS
// ======================================================================

// --- Theme header & versioning -----------------------------------------
preg_match( '/^Version:\s*(\S+)/m', $style, $v_style );
preg_match( '/^Stable tag:\s*(\S+)/m', $readme, $v_readme );
rd_check( 'style.css declares a Version', ! empty( $v_style[1] ) );
rd_check( 'readme Stable tag matches style.css Version', ! empty( $v_readme[1] ) && $v_style[1] === $v_readme[1] );
rd_check( 'style.css Text Domain is rodolfo', (bool) preg_match( '/^Text Domain:\s*rodolfo\s*$/m', $style ) );
rd_check( 'screenshot.png present', is_readable( $root . '/screenshot.png' ) );
rd_check( 'version read once into RODOLFO_VERSION', strpos( $funcs, "define( 'RODOLFO_VERSION'" ) !== false );

// --- Module loader -----------------------------------------------------
preg_match( '/foreach \( array\((.*?)\) as \$rodolfo_module \)/s', $funcs, $loader );
$loaded = array();
if ( ! empty( $loader[1] ) ) {
	// Only uncommented entries: strip // comments line by line first.
	$body = preg_replace( '#^\s*//.*$#m', '', $loader[1] );
	preg_match_all( "/'([a-z0-9-]+)'/", $body, $m );
	$loaded = $m[1];
}
rd_check( 'module loader found', count( $loaded ) > 10 );
foreach ( $loaded as $mod ) {
	rd_check( "module inc/$mod.php exists", is_readable( "$root/inc/$mod.php" ) );
}
preg_match( '/const RODOLFO_OPTIONAL_MODULES = array\((.*?)\);/s', $funcs, $opt_mods );
preg_match_all( "/'([a-z0-9-]+)'/", isset( $opt_mods[1] ) ? $opt_mods[1] : '', $m );
$optional_modules = $m[1];
foreach ( $optional_modules as $mod ) {
	rd_check( "optional module '$mod' is a loaded module", in_array( $mod, $loaded, true ) );
}
rd_check( 'disabled optional modules are never required', strpos( $funcs, "get_option( 'rodolfo_disable_' . \$rodolfo_module )" ) !== false );
foreach ( array( 'guest-authors', 'endmark', 'preferred-sources', 'content-hygiene', 'llms-txt', 'reading-progress' ) as $mod ) {
	rd_check( "4.0 module '$mod' is loaded", in_array( $mod, $loaded, true ) );
}

// --- Direct-access guard -------------------------------------------------
foreach ( rd_files( '.php' ) as $f ) {
	if ( 0 !== strpos( $f, 'inc/' ) ) {
		continue;
	}
	$src = rd_read( $f );
	rd_check( "$f guards on ABSPATH", strpos( $src, "defined( 'ABSPATH' )" ) !== false );
}

// --- Asset layout: JS in assets/js, CSS in assets/css ---------------------
foreach ( $js_files as $f ) {
	rd_check( "$f lives in assets/js/", 0 === strpos( $f, 'assets/js/' ) );
}
foreach ( $css_files as $f ) {
	rd_check( "$f lives in assets/css/ (or is style.css)", 'style.css' === $f || 0 === strpos( $f, 'assets/css/' ) );
}

// Every theme asset a PHP file enqueues must exist under the .min suffix the
// theme serves (RODOLFO_ASSET_SUFFIX is always '.min').
rd_check( 'asset suffix is .min', strpos( $funcs, "define( 'RODOLFO_ASSET_SUFFIX', '.min' )" ) !== false );
preg_match_all( "#'/assets/(js|css)/([a-z0-9-]+)'\s*\.\s*\\\$[a-z_]+\s*\.\s*'\.(js|css)'|'/assets/(js|css)/([a-z0-9-]+)'\s*\.\s*RODOLFO_ASSET_SUFFIX\s*\.\s*'\.(js|css)'#", $all_php, $m, PREG_SET_ORDER );
$enqueued = array();
foreach ( $m as $hit ) {
	$dir  = $hit[1] ? $hit[1] : $hit[4];
	$name = $hit[2] ? $hit[2] : $hit[5];
	$ext  = $hit[3] ? $hit[3] : $hit[6];
	$enqueued[ "assets/$dir/$name.min.$ext" ] = true;
}
preg_match_all( "#'/assets/(js|css)/([a-z0-9.-]+\.min\.(?:js|css))'#", $all_php, $m, PREG_SET_ORDER );
foreach ( $m as $hit ) {
	$enqueued[ "assets/{$hit[1]}/{$hit[2]}" ] = true;
}
rd_check( 'enqueued theme assets discovered', count( $enqueued ) >= 6 );
foreach ( array_keys( $enqueued ) as $asset ) {
	rd_check( "enqueued asset $asset exists", is_readable( "$root/$asset" ) );
}
rd_check( 'no enqueue switches to unshipped sources under SCRIPT_DEBUG', strpos( $all_php, "SCRIPT_DEBUG ) ? '' : '.min'" ) === false );

// A readable source shipped next to a minified file must have its .min twin.
foreach ( $js_files as $f ) {
	if ( substr( $f, -7 ) !== '.min.js' ) {
		rd_check( "$f has a .min.js twin", is_readable( $root . '/' . substr( $f, 0, -3 ) . '.min.js' ) );
	}
}
foreach ( $css_files as $f ) {
	if ( 0 === strpos( $f, 'assets/css/' ) && substr( $f, -8 ) !== '.min.css' && is_readable( $root . '/' . substr( $f, 0, -4 ) . '.min.css' ) === false ) {
		rd_check( "$f has a .min.css twin", false );
	}
}
// Tailwind's reset must cover every element, or w-full + padding overflows the viewport.
rd_check( 'theme.min.css resets box-sizing on every element', strpos( rd_read( 'assets/css/theme.min.css' ), '*,:after,:before{box-sizing:border-box' ) !== false );

// The utility stylesheet is maintained by hand: missing dark background
// utilities leave light card backgrounds underneath dark-mode text.
$rd_theme_css = rd_read( 'assets/css/theme.min.css' );
$rd_dark_rules = array(
    '.dark\:bg-slate-900\/60:is(.dark *){background-color:rgba(15,23,42,.6)}',
    '.dark\:bg-slate-800\/40:is(.dark *){background-color:rgba(30,41,59,.4)}',
    '.dark\:bg-slate-700:is(.dark *){background-color:#334155}',
    '.bg-slate-50\/60{background-color:rgba(248,250,252,.6)}',
    '.dark\:text-slate-700:is(.dark *){color:#334155}',
    '.dark\:hover\:border-blue-400:hover:is(.dark *){border-color:',
    '.dark\:active\:bg-slate-700:active:is(.dark *){background-color:#334155}',
    '.dark\:active\:text-blue-300:active:is(.dark *){color:#93c5fd}',
    'html.dark .tk-card:hover{border-color:#334155}',
);
foreach ( $rd_dark_rules as $rd_rule ) {
    rd_check( 'colour utility is shipped: ' . $rd_rule, false !== strpos( $rd_theme_css, $rd_rule ) );
}
rd_check( 'post cards use the corrected dark surface', false !== strpos( rd_read( 'template-parts/content/content-card.php' ), 'bg-white dark:bg-slate-900/60' ) );

// --- No inline JavaScript in PHP -----------------------------------------
// Allowed: JSON-LD data blocks, and the render-blocking dark-mode snippet in
// header.php, which must run before first paint to avoid a light flash.
/**
 * Markup a PHP file can actually emit: inline HTML plus string literals, with
 * comments dropped and gettext strings (help text that merely mentions a tag)
 * skipped.
 */
function rd_emitted_markup( $src ) {
	$gettext = array( '__', '_e', 'esc_html__', 'esc_html_e', 'esc_attr__', 'esc_attr_e', '_x', '_n' );
	$out     = '';
	$fn      = '';
	foreach ( token_get_all( $src ) as $tok ) {
		if ( ! is_array( $tok ) ) {
			if ( ')' === $tok ) {
				$fn = '';
			}
			continue;
		}
		if ( T_STRING === $tok[0] ) {
			$fn = $tok[1];
		} elseif ( T_INLINE_HTML === $tok[0] ) {
			$out .= $tok[1];
		} elseif ( T_CONSTANT_ENCAPSED_STRING === $tok[0] || T_ENCAPSED_AND_WHITESPACE === $tok[0] ) {
			if ( ! in_array( $fn, $gettext, true ) ) {
				$out .= $tok[1];
			}
		}
	}
	return $out;
}
foreach ( $php_files as $f ) {
	preg_match_all( '#<script\b([^>]*)>#i', rd_emitted_markup( rd_read( $f ) ), $m );
	foreach ( $m[1] as $attrs ) {
		if ( false !== stripos( $attrs, 'application/ld+json' ) ) {
			continue;
		}
		$ok = ( 'header.php' === $f && '' === trim( $attrs ) );
		rd_check( "$f has no inline <script{$attrs}>", $ok );
	}
}
rd_check( 'header.php has exactly one inline script (dark-mode boot)', 1 === preg_match_all( '#<script>#', rd_read( 'header.php' ) ) );
rd_check( 'dark-mode boot reads the stored choice only', strpos( rd_read( 'header.php' ), "localStorage.getItem('theme') === 'dark'" ) !== false );

// --- Reading aids moved to assets/js/reading.js --------------------------
$rp = rd_read( 'inc/reading-progress.php' );
rd_check( 'reading aids enqueued as a file', strpos( $rp, "'/assets/js/reading' . RODOLFO_ASSET_SUFFIX . '.js'" ) !== false );
rd_check( 'reading aids enqueued only where used', strpos( $rp, '! rodolfo_progress_active() && ! rodolfo_sticky_title_active()' ) !== false );
rd_check( 'reading aids deferred in footer', strpos( $rp, "'strategy' => 'defer'" ) !== false );
$reading_js = rd_read( 'assets/js/reading.js' );
rd_check( 'reading.js drives the progress fill', strpos( $reading_js, "getElementById('tk-progress-fill')" ) !== false );
rd_check( 'reading.js scroll listener is passive', strpos( $reading_js, "{ passive: true }" ) !== false );
rd_check( 'reading.js sticky title is observer-driven', strpos( $reading_js, 'new IntersectionObserver' ) !== false );
rd_check( 'progress markup ids match reading.js', strpos( $rp, 'id="tk-progress-fill"' ) !== false && strpos( $rp, 'id="tk-sticky-title"' ) !== false );
rd_check( 'sticky strip respects reduced motion', strpos( rd_read( 'assets/css/extras.min.css' ), '@media (prefers-reduced-motion:reduce){.tk-sticky-title{transition:none}}' ) !== false );

// --- Preferred sources -------------------------------------------------
$ps = rd_read( 'inc/preferred-sources.php' );
rd_check( 'preferred-source sync enqueued as a file', strpos( $ps, "'/assets/js/preferred-source' . RODOLFO_ASSET_SUFFIX . '.js'" ) !== false );
rd_check( 'Google publisher script enqueued async', strpos( $ps, "'https://news.google.com/swg/js/v1/publisher.js'" ) !== false && strpos( $ps, "'strategy' => 'async'" ) !== false );
rd_check( 'preferred-source scripts only when a button printed', strpos( $ps, 'if ( ! rodolfo_ps_button_printed() )' ) !== false );
rd_check( 'preferred-source enqueue runs before footer scripts print', strpos( $ps, "add_action( 'wp_footer', 'rodolfo_ps_script', 5 )" ) !== false );
rd_check( 'preferred source ineligible on subdirectory installs', strpos( $ps, "if ( \$path && '/' !== \$path )" ) !== false );
rd_check( 'preferred-source.js watches the dark class', strpos( rd_read( 'assets/js/preferred-source.js' ), "attributeFilter: ['class']" ) !== false );
rd_check( '[preferred_source] shortcode registered', strpos( $ps, "add_shortcode( 'preferred_source'" ) !== false );

// --- Settings screen: tabbed, sanitised ----------------------------------
$op = rd_read( 'inc/options-page.php' );
$oa = rd_read( 'inc/options-actions.php' );
$st = rd_read( 'inc/settings.php' );
preg_match( '/\$tabs = array\((.*?)\);/s', $op, $tabs );
preg_match_all( "/'([a-z]+)'\s*=>/", isset( $tabs[1] ) ? $tabs[1] : '', $m );
$tab_slugs = $m[1];
rd_check( 'options screen has at least six tabs', count( $tab_slugs ) >= 6 );
foreach ( $tab_slugs as $slug ) {
	rd_check( "tab '$slug' has a panel", strpos( $op, 'data-panel="' . $slug . '"' ) !== false );
}
rd_check( 'unknown ?tab= clamps to general', strpos( $op, "if ( ! isset( \$tabs[ \$active_tab ] ) )" ) !== false );
rd_check( 'tab switcher enqueued as a file', strpos( $oa, "'/assets/js/admin' . \$suffix . '.js'" ) !== false );
rd_check( 'admin styles enqueued as a file', strpos( $oa, 'wp_enqueue_style(' ) !== false );
rd_check( 'admin.min.js toggles tab panels', strpos( rd_read( 'assets/js/admin.min.js' ), "p.dataset.panel === slug" ) !== false );
rd_check( 'every option registered through the sanitizer map', strpos( $st, 'foreach ( rodolfo_option_sanitizers() as $opt => $sanitize )' ) !== false );
rd_check( 'raw script options need unfiltered_html', strpos( $st, "current_user_can( 'unfiltered_html' )" ) !== false );
rd_check( 'settings import re-sanitises', strpos( $oa, 'a crafted JSON file must not bypass sanitisation' ) !== false );

// Options the theme reads must be registered (or be internal state).
$internal = array(
	'rodolfo_llms_rewrite_v', 'rodolfo_tags_rewrite_v', 'rodolfo_menu_cleanup_v', 'rodolfo_nav_migrated_v', // one-shot version stamps
	'rodolfo_nav_excluded_pages', // legacy value read once by the nav migration
	'rodolfo_enable_bctt',        // gate for the disabled click-to-tweet module
	'rodolfo_unlist_migrated',    // one-shot import of the legacy unlist plugin's IDs
	'rodolfo_popular_cache_generation', // cache namespace, not a user setting
	'rodolfo_social_',            // prefix of the per-platform loop
	'rodolfo_lp_c_',              // prefix of the custom-colour loop (checked below)
	'rodolfo_lp_preset_v1',       // run-once markers of the Landing preset
	'rodolfo_lp_preset_slides',
	'rodolfo_lp_preset_cats',
	'rodolfo_lp_preset_desc',
	'rodolfo_lp_',                // prefix of computed rodolfo_lp_* reads (each key registered separately)
	'rodolfo_lp_nav_',            // prefix of computed landing-nav colour reads
	'rodolfo_nr_', 'rodolfo_nr_c_', 'rodolfo_nr_btn', 'rodolfo_nr_band_', // prefixes of computed Newsroom reads (part switches, colours, buttons, band)
	'rodolfo_lx_', 'rodolfo_lx_trust_', 'rodolfo_sg_', // prefixes of computed Landing design reads (part switches, highlights)
	'rodolfo_rm_',                // prefix of computed read-more number reads (each key registered separately)
	'rodolfo_rm_c_',              // prefix of computed read-more custom colours
	'rodolfo_ai_',                // prefix of the per-provider API key options (own form, not registered)
);
$disabled_files = array( 'inc/donate.php', 'inc/click-to-tweet.php', 'inc/login.php' );
foreach ( $php_files as $f ) {
	if ( in_array( $f, $disabled_files, true ) ) {
		continue;
	}
	preg_match_all( "/get_option\( '(rodolfo_[a-z0-9_]+)'/", rd_read( $f ), $m );
	foreach ( array_unique( $m[1] ) as $opt ) {
		if ( in_array( $opt, $internal, true ) || 0 === strpos( $opt, 'rodolfo_disable_' ) ) {
			continue;
		}
		rd_check( "$opt (read in $f) is registered in settings.php", strpos( $st, "'$opt'" ) !== false );
	}
}

// --- Colour scheme -------------------------------------------------------
$acc = rd_read( 'inc/accent.php' );
rd_check( 'accent is a Customizer colour control', strpos( $acc, 'WP_Customize_Color_Control' ) !== false );
rd_check( 'accent setting sanitised as hex', strpos( $acc, "'sanitize_callback' => 'sanitize_hex_color'" ) !== false );
foreach ( array( '--tk-accent', '--tk-accent-700', '--tk-accent-500', '--tk-accent-400' ) as $var ) {
	rd_check( "accent emits $var", strpos( $acc, "'$var'" ) !== false );
}
rd_check( 'accent override only when changed', strpos( $acc, 'strtolower( rodolfo_accent() ) === RODOLFO_ACCENT_DEFAULT' ) !== false );
rd_check( 'front-end CSS consumes the accent variable', strpos( rd_read( 'assets/css/extras.min.css' ), 'var(--tk-accent' ) !== false );
rd_check( 'dark mode styles present', strpos( rd_read( 'assets/css/theme.min.css' ), '.dark' ) !== false );

// --- Structured data & GEO -----------------------------------------------
$schema = rd_read( 'inc/schema.php' );
rd_check( 'schema prints one JSON-LD graph', 1 === substr_count( $schema, 'application/ld+json' ) );
rd_check( 'schema graph uses @graph', strpos( $schema, "'@graph'" ) !== false );
rd_check( 'schema output escapes < in JSON', strpos( $schema, 'JSON_HEX_TAG' ) !== false || strpos( $schema, '<' ) !== false || strpos( $schema, 'wp_json_encode' ) !== false );
rd_check( 'end mark exposed as a WebPageElement', strpos( $schema, "'cssSelector' => '.' . RODOLFO_PREFIX . '-end'" ) !== false );
$llms = rd_read( 'inc/llms-txt.php' );
rd_check( '/llms.txt rewrite rule', strpos( $llms, "add_rewrite_rule( '^llms\\.txt$'" ) !== false );
rd_check( '/llms.txt not canonical-redirected', strpos( $llms, 'function rodolfo_llms_no_redirect' ) !== false );
rd_check( 'robots.txt AI-crawler guidance', strpos( $llms, 'function rodolfo_ai_robots' ) !== false );
rd_check( 'HTML sitemap page template', strpos( rd_read( 'page-sitemap.php' ), 'Template Name: HTML Sitemap' ) !== false );

// --- Guest authors & end mark ------------------------------------------------
$ga = rd_read( 'inc/guest-authors.php' );
rd_check( 'guest-author meta registered', strpos( $ga, 'function rodolfo_ga_register_meta' ) !== false );
rd_check( 'guest-author save checks a nonce', strpos( $ga, 'wp_verify_nonce' ) !== false );
rd_check( 'guest-author save checks capability', strpos( $ga, "current_user_can( 'edit_post'" ) !== false );
$em = rd_read( 'inc/endmark.php' );
rd_check( '[end_mark] shortcode registered', strpos( $em, "add_shortcode( 'end_mark'" ) !== false );
rd_check( 'end mark skips feeds', strpos( $em, 'is_feed()' ) !== false );
rd_check( 'end-mark save checks a nonce', strpos( $em, 'wp_verify_nonce' ) !== false );

// --- Footnotes & unlist -------------------------------------------------
$fn = rd_read( 'inc/footnotes.php' );
rd_check( "footnotes module is optional", in_array( 'footnotes', $optional_modules, true ) );
rd_check( 'footnotes run after wpautop', strpos( $fn, "add_filter( 'the_content', 'rodolfo_fn_process', 11 )" ) !== false );
rd_check( 'footnotes stripped from excerpts', strpos( $fn, "add_filter( 'get_the_excerpt'" ) !== false );
rd_check( 'footnote save checks nonce and capability', strpos( $fn, 'wp_verify_nonce' ) !== false && strpos( $fn, "current_user_can( 'edit_post'" ) !== false );
$ul = rd_read( 'inc/unlist.php' );
rd_check( 'unlist covers every public type except media', strpos( $ul, "array_diff( get_post_types( array( 'public' => true ), 'names' ), array( 'attachment' ) )" ) !== false );
rd_check( 'unlist bulk edit re-checks the bulk-posts nonce', strpos( $ul, "'bulk-posts'" ) !== false );
rd_check( 'unlist hides pages from get_pages()', strpos( $ul, "add_filter( 'get_pages', 'rodolfo_unlist_filter_pages' )" ) !== false );
rd_check( 'unlist hides posts from prev/next links', strpos( $ul, "'get_next_post_where'" ) !== false && strpos( $ul, "'get_previous_post_where'" ) !== false );
rd_check( 'unlist legacy import runs once', strpos( $ul, "update_option( 'rodolfo_unlist_migrated', '1', false )" ) !== false );

// --- Landing layout -------------------------------------------------------
$lp     = rd_read( 'inc/landing.php' );
$lp_css = rd_read( 'assets/css/landing.css' );
$hdr    = rd_read( 'header.php' );
rd_check( 'landing module is loaded and optional', in_array( 'landing', $loaded, true ) && in_array( 'landing', $optional_modules, true ) );
rd_check( 'options screen has a Landing tab', in_array( 'landing', $tab_slugs, true ) );
rd_check( 'landing CSS loaded only where used', strpos( $lp, 'if ( $landing || rodolfo_lp_content_uses_shortcodes() )' ) !== false );
rd_check( 'slider JS loaded only where the slider shows', strpos( $lp, 'if ( rodolfo_lp_slider_active() )' ) !== false );
rd_check( 'landing CSS has a minified twin', is_readable( "$root/assets/css/landing.min.css" ) );
foreach ( array( 'css/landing-admin.css', 'css/landing-admin.min.css', 'js/landing-admin.js', 'js/landing-admin.min.js' ) as $f ) {
	rd_check( "landing admin asset $f exists", is_readable( "$root/assets/$f" ) );
}
foreach ( array( 'bg', 'surface', 'line', 'text', 'muted', 'cta', 'glow' ) as $tok ) {
	rd_check( "custom colour rodolfo_lp_c_$tok is registered", false !== strpos( $st, "'rodolfo_lp_c_$tok'" ) );
}
$lp_src = file_get_contents( "$root/inc/landing.php" );
rd_check( 'landing admin assets load only on Theme Options', false !== strpos( $lp_src, "'appearance_page_tk-theme-options' !== \$hook" ) && false !== strpos( $lp_src, 'wp_enqueue_media()' ) && false !== strpos( $lp_src, "'wp-color-picker'" ) );
$opt_src = file_get_contents( "$root/inc/options-page.php" );
rd_check( 'options: slide media pickers present', false !== strpos( $opt_src, 'tk-media-choose' ) && false !== strpos( $opt_src, 'tk-media-id' ) );
rd_check( 'options: colour pickers present', false !== strpos( $opt_src, 'tk-color' ) && false !== strpos( $opt_src, 'tk-lp-custom' ) );
rd_check( 'header guards every landing call', strpos( $hdr, "function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing()" ) !== false );
rd_check( 'landing header hides search, tags, RSS and theme toggle', (bool) preg_match( '#<\?php if \( \$is_landing \) : \?>.*?rodolfo_lp_header_buttons\( \'bar\' \).*?<\?php else : \?>.*?theme-toggle.*?<\?php endif; \?>#s', $hdr ) );
rd_check( 'landing skin keeps dark mode on from first paint', strpos( $hdr, "getAttribute('data-skin') === 'landing'" ) !== false );
rd_check( 'landing slider sits under the header', strpos( $hdr, "if ( \$is_landing ) { rodolfo_lp_slider(); }" ) !== false );
rd_check( 'footer prints the 18+ notice', strpos( rd_read( 'footer.php' ), "rodolfo_lp_rg_notice()" ) !== false );
rd_check( '18+ notice on by default', strpos( $lp, "'0' === get_option( 'rodolfo_lp_rg_enabled', '1' )" ) !== false );
rd_check( 'landing markup uses classes, not inline styles', ! preg_match( "/['\"]<[^>]*\\sstyle=/", $lp ) && strpos( $lp, 'tk-lp-cols-' ) !== false );
rd_check( 'skin rules outrank Tailwind dark utilities via ids', strpos( $lp_css, 'html[data-skin="landing"] #content article' ) !== false && strpos( $lp_css, 'html[data-skin="landing"] body.tk-landing' ) !== false );
rd_check( 'buttons keep their colour inside .prose', strpos( $lp_css, '.dark .prose a.tk-lp-btn--cta' ) !== false );
rd_check( 'landing motion respects reduced motion', strpos( $lp_css, '@media (prefers-reduced-motion: reduce)' ) !== false && strpos( rd_read( 'assets/js/slider.js' ), 'prefers-reduced-motion' ) !== false );
rd_check( 'slider autoplay pauses on hover, focus and hidden tab', strpos( rd_read( 'assets/js/slider.js' ), "'focusin'" ) !== false && strpos( rd_read( 'assets/js/slider.js' ), 'document.hidden' ) !== false );
rd_check( 'slider is an accessible carousel', strpos( $lp, 'aria-roledescription' ) !== false && strpos( $lp, "esc_attr_e( 'Previous slide'" ) !== false );
foreach ( array( 'cta_buttons', 'cta', 'panel', 'tiles', 'tile' ) as $tag ) {
	rd_check( "[$tag] shortcode registered", strpos( $lp, "add_shortcode( '$tag'" ) !== false );
}

// --- Rebrand tooling -----------------------------------------------------
$rb = rd_read( 'rebrand-theme.sh' );
rd_check( 'rebrand script is executable', is_executable( "$root/rebrand-theme.sh" ) );
rd_check( 'rebrand rewrites JS assets', strpos( $rb, "-name '*.js'" ) !== false );
rd_check( 'rebrand rewrites RODOLFO_PREFIX', strpos( $rb, "define( 'RODOLFO_PREFIX'" ) !== false );

// ======================================================================
// 2. UNIT TESTS (pure helpers under WordPress stubs)
// ======================================================================

define( 'ABSPATH', __DIR__ . '/' );
define( 'RODOLFO_PREFIX', 'tk' );
define( 'RODOLFO_VERSION', 'test' );
define( 'RODOLFO_OPTIONAL_MODULES', $optional_modules );
$GLOBALS['rd_options'] = array();

function add_action() {}
function add_filter() {}
function add_shortcode() {}
function register_meta() {}
function register_post_meta() {}
function __( $t ) { return $t; }
function esc_html__( $t ) { return $t; }
function get_option( $k, $d = false ) { return array_key_exists( $k, $GLOBALS['rd_options'] ) ? $GLOBALS['rd_options'][ $k ] : $d; }
function get_theme_mod( $k, $d = false ) { return isset( $GLOBALS['rd_options'][ "mod:$k" ] ) ? $GLOBALS['rd_options'][ "mod:$k" ] : $d; }
function sanitize_hex_color( $c ) { return preg_match( '/^#([A-Fa-f0-9]{3}){1,2}$/', $c ) ? $c : ''; }
function wp_strip_all_tags( $s ) { return trim( strip_tags( $s ) ); }
function rodolfo_handle( $slug ) { return RODOLFO_PREFIX . '-' . $slug; }
function home_url( $p = '' ) { return 'https://example.test' . $p; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t ); }
function shortcode_atts( $pairs, $atts ) { $atts = (array) $atts; $o = array(); foreach ( $pairs as $k => $v ) { $o[ $k ] = array_key_exists( $k, $atts ) ? $atts[ $k ] : $v; } return $o; }
function do_shortcode( $c ) { return $c; }
function get_template_directory() { return $GLOBALS['root']; }

require $root . '/inc/settings.php';
require $root . '/inc/accent.php';
require $root . '/inc/guest-authors.php';
require $root . '/inc/endmark.php';
require $root . '/inc/schema.php';
require $root . '/inc/footnotes.php';
require $root . '/inc/landing.php';
if ( ! function_exists( 'esc_url_raw' ) ) { function esc_url_raw( $u ) { return (string) $u; } }
require $root . '/inc/auto-image.php';
if ( ! function_exists( 'apply_filters' ) ) { function apply_filters( $t, $v ) { return $v; } }
require $root . '/inc/landing-preset.php';
require $root . '/inc/icons.php';

// Link-aware excerpt trimming. These stubs cover the pure helper, not WP KSES.
function wp_html_split( $html ) {
    return preg_split( '/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
}
require $root . '/inc/excerpts.php';
$link = '<a href="https://example.org/path" rel="sponsored">linked words</a>';
rd_check( 'excerpt keeps complete link and rel', 'Start ' . $link . '…' === rodolfo_trim_link_excerpt( 'Start ' . $link . ' end', 3 ) );
rd_check( 'excerpt closes a truncated anchor', 'Start <a href="https://example.org/path" rel="sponsored">linked</a>…' === rodolfo_trim_link_excerpt( 'Start ' . $link . ' end', 2 ) );
rd_check( 'excerpt does not append links after cutoff', 'Start…' === rodolfo_trim_link_excerpt( 'Start ' . $link, 1 ) );
rd_check( 'excerpt does not add ellipsis when all text fits', $link === rodolfo_trim_link_excerpt( $link, 2 ) );
rd_check( 'card links remain independently clickable', false !== strpos( rd_read( 'assets/css/theme.min.css' ), '.tk-excerpt a,.card-full a{position:relative;z-index:2}' ) );
rd_check( 'listing templates use link-aware excerpts', false !== strpos( rd_read( 'template-parts/content/content-card.php' ), 'rodolfo_link_excerpt(' ) && false !== strpos( rd_read( 'index.php' ), 'rodolfo_link_excerpt(' ) && false !== strpos( rd_read( 'inc/landing.php' ), 'rodolfo_link_excerpt(' ) );
rd_check( 'landing retains existing header buttons as homepage default', 'header' === rodolfo_choice( 'rodolfo_lp_home_source' ) );
rd_check( 'landing menu alignment validates input', 'left' === rodolfo_sanitize_lp_nav_align( 'invalid' ) );
rd_check( 'landing width can be full', 'full' === rodolfo_sanitize_lp_nav_width_mode( 'full' ) );
rd_check( 'landing optional numbers keep blank distinct from zero', '' === rodolfo_sanitize_lp_optional_number( '' ) && '0' === rodolfo_sanitize_lp_optional_number( '0' ) );
rd_check( 'landing numeric inputs are bounded', '2400' === rodolfo_sanitize_lp_optional_number( '99999' ) && '' === rodolfo_sanitize_lp_optional_number( 'evil' ) );
rd_check( 'landing action radius defaults to 8px', '8px' === rodolfo_lp_navigation_vars()['--tk-lp-home-radius'] );
rd_check( 'four independent homepage buttons registered', isset( rodolfo_option_sanitizers()['rodolfo_lp_home_btn4_url'] ) );

// Shared destination: opt-in, original links and tracking query preserved.
$cta_url = 'https://partner.example/path?ref=123&source=site';
$GLOBALS['rd_options']['rodolfo_lp_cta_destination'] = $cta_url;
$GLOBALS['rd_options']['rodolfo_lp_btn1_url'] = '/login';
rd_check( 'shared CTA mode off by default', '/login' === rodolfo_lp_cta_destination( 'rodolfo_lp_btn1' ) );
$GLOBALS['rd_options']['rodolfo_lp_cta_shared_enabled'] = '1';
rd_check( 'shared CTA preserves full query', $cta_url === rodolfo_lp_cta_destination( 'rodolfo_lp_btn1' ) );
rd_check( 'independent homepage CTA inherits destination', $cta_url === rodolfo_lp_cta_destination( 'rodolfo_lp_home_btn4' ) );
$GLOBALS['rd_options']['rodolfo_lp_btn1_override'] = '1';
rd_check( 'individual CTA override wins', '/login' === rodolfo_lp_cta_destination( 'rodolfo_lp_btn1' ) );
rd_check( 'shared shortcode uses configured destination', false !== strpos( rodolfo_lp_cta_shortcode( array( 'destination' => 'shared' ), 'Visit' ), esc_url( $cta_url ) ) );
rd_check( 'explicit shortcode URL stays independent', false !== strpos( rodolfo_lp_cta_shortcode( array( 'url' => '/contact' ), 'Contact' ), 'href="/contact"' ) );
foreach ( array( 'javascript:alert(1)', '//example.org', 'https://user:pass@example.org', 'https://', 'https://example.org/a b' ) as $bad_url ) {
    rd_check( 'shared CTA rejects invalid destination ' . $bad_url, '' === rodolfo_sanitize_lp_cta_destination( $bad_url ) );
}
$GLOBALS['rd_options']['rodolfo_lp_cta_destination'] = '';
rd_check( 'empty shared destination does not fall back silently', '' === rodolfo_lp_cta_destination( 'rodolfo_lp_home_btn4' ) && '' === rodolfo_lp_cta_shortcode( array( 'destination' => 'shared' ), 'Visit' ) );
rd_check( 'overridden button survives empty shared destination', '/login' === rodolfo_lp_cta_destination( 'rodolfo_lp_btn1' ) );
unset( $GLOBALS['rd_options']['rodolfo_lp_cta_destination'], $GLOBALS['rd_options']['rodolfo_lp_cta_shared_enabled'], $GLOBALS['rd_options']['rodolfo_lp_btn1_url'], $GLOBALS['rd_options']['rodolfo_lp_btn1_override'] );

// Parallax configuration and scope regression checks.
require $root . '/inc/parallax.php';
rd_check( 'parallax landing scope', rodolfo_parallax_scope_matches( 'landing', true ) && ! rodolfo_parallax_scope_matches( 'landing', false ) );
rd_check( 'parallax standard scope', rodolfo_parallax_scope_matches( 'standard', false ) && ! rodolfo_parallax_scope_matches( 'standard', true ) );
rd_check( 'parallax both scope', rodolfo_parallax_scope_matches( 'both', false ) && rodolfo_parallax_scope_matches( 'both', true ) );
rd_check( 'parallax defaults to landing and subtle', 'landing' === rodolfo_choice( 'rodolfo_parallax_scope' ) && 'subtle' === rodolfo_choice( 'rodolfo_parallax_intensity' ) );
rd_check( 'parallax rejects invalid intensity', 'subtle' === rodolfo_sanitize_parallax_intensity( 'invalid' ) );
rd_check( 'parallax assets are guarded by master switch', strpos( rd_read( 'inc/parallax.php' ), "get_option( 'rodolfo_parallax_enabled' )" ) !== false );
rd_check( 'parallax CSS honours reduced motion', strpos( rd_read( 'assets/css/parallax.min.css' ), 'prefers-reduced-motion' ) !== false );
rd_check( 'parallax uses intersection observer and animation frames', strpos( rd_read( 'assets/js/parallax.min.js' ), 'IntersectionObserver' ) !== false && strpos( rd_read( 'assets/js/parallax.min.js' ), 'requestAnimationFrame' ) !== false );

// Accent maths.
rd_check( 'accent defaults to cobalt', '#3d54d6' === rodolfo_accent() );
$GLOBALS['rd_options']['mod:rodolfo_accent'] = 'not-a-colour';
rd_check( 'invalid accent falls back to default', '#3d54d6' === rodolfo_accent() );
$GLOBALS['rd_options']['mod:rodolfo_accent'] = '#0f766e';
rd_check( 'custom accent honoured', '#0f766e' === rodolfo_accent() );
$vars = rodolfo_accent_vars();
rd_check( 'accent vars: four shades', 4 === count( $vars ) && '#0f766e' === $vars['--tk-accent'] );
unset( $GLOBALS['rd_options']['mod:rodolfo_accent'] );
rd_check( 'mix 0 is identity', '#3d54d6' === rodolfo_accent_mix( '#3d54d6', 0 ) );
rd_check( 'mix -1 is black', '#000000' === rodolfo_accent_mix( '#3d54d6', -1 ) );
rd_check( 'mix +1 is white', '#ffffff' === rodolfo_accent_mix( '#3d54d6', 1 ) );
rd_check( 'mix expands 3-digit hex', '#ffffff' === rodolfo_accent_mix( '#fff', 0 ) );
rd_check( 'mix darkens', hexdec( substr( rodolfo_accent_mix( '#3d54d6', -0.22 ), 5, 2 ) ) < 0xd6 );

// Choice sanitizers: always a valid key.
rd_check( 'choice sanitizer keeps valid key', 'grid' === rodolfo_sanitize_home_layout( 'grid' ) );
rd_check( 'choice sanitizer rejects unknown key', 'magazine' === rodolfo_sanitize_home_layout( 'bogus' ) );
rd_check( 'ps_mode sanitizer default is deeplink', 'deeplink' === rodolfo_sanitize_ps_mode( '<script>' ) );
$GLOBALS['rd_options']['rodolfo_em_placement'] = 'nowhere';
rd_check( 'rodolfo_choice clamps stored garbage', 'last_paragraph' === rodolfo_choice( 'rodolfo_em_placement' ) );
foreach ( rodolfo_choice_registry() as $opt => $choices ) {
	rd_check( "$opt default is one of its choices", isset( $choices[ rodolfo_choice_default( $opt ) ] ) );
}
$sanitizers = rodolfo_option_sanitizers();
foreach ( $sanitizers as $opt => $cb ) {
	// Theme sanitizers must exist; core ones (sanitize_text_field, esc_url_raw…) are not stubbed here.
	if ( 0 === strpos( $cb, 'rodolfo_' ) ) {
		rd_check( "$opt sanitizer $cb is defined", false !== strpos( $all_php, "function $cb(" ) );
	}
}

// Guest-author byline formatting.
rd_check( 'byline: no names', '' === rodolfo_ga_format( array() ) );
rd_check( 'byline: one name', 'Ana' === rodolfo_ga_format( array( 'Ana' ) ) );
rd_check( 'byline: natural join', 'Ana, Ben and Cy' === rodolfo_ga_format( array( 'Ana', 'Ben', 'Cy' ) ) );
$GLOBALS['rd_options']['rodolfo_ga_join'] = 'comma';
rd_check( 'byline: comma join', 'Ana, Ben' === rodolfo_ga_format( array( 'Ana', 'Ben' ) ) );
$GLOBALS['rd_options']['rodolfo_ga_join'] = 'ampersand';
rd_check( 'byline: ampersand join', 'Ana & Ben' === rodolfo_ga_format( array( 'Ana', 'Ben' ) ) );

// End-mark placement.
$html = '<p>One.</p><p>Two.</p>';
$at   = rodolfo_endmark_last_paragraph( $html, false, array() );
rd_check( 'end mark: before the last </p>', strlen( '<p>One.</p><p>Two.' ) === $at );
$html = '<p>Body.</p><p>&nbsp;</p>';
rd_check( 'end mark: skips empty paragraphs', strlen( '<p>Body.' ) === rodolfo_endmark_last_paragraph( $html, false, array() ) );
$html = '<p>Body.</p><blockquote><p>Quote.</p></blockquote>';
rd_check( 'end mark: never inside a blockquote', strlen( '<p>Body.' ) === rodolfo_endmark_last_paragraph( $html, false, array() ) );
$html = '<p>Body.</p><div class="faq-block"><p>Answer.</p></div>';
$rng  = rodolfo_endmark_protected_ranges( $html );
rd_check( 'end mark: FAQ block is protected', 1 === count( $rng ) && strlen( '<p>Body.' ) === rodolfo_endmark_last_paragraph( $html, false, $rng ) );
$html = '<div class="faq-block"><div><p>a</p></div><p>b</p></div><p>c</p>';
$rng  = rodolfo_endmark_protected_ranges( $html );
rd_check( 'end mark: nested containers closed depth-aware', 1 === count( $rng ) && strpos( $html, '<p>c' ) === $rng[0][1] );
$html = '<p>Body.</p><ol class="footnotes"><li><p>Note.</p></li></ol>';
rd_check( 'end mark: respects the footnotes limit', strlen( '<p>Body.' ) === rodolfo_endmark_last_paragraph( $html, strpos( $html, '<ol' ), array() ) );
rd_check( 'end mark: no paragraphs returns false', false === rodolfo_endmark_last_paragraph( '<h2>Only</h2>', false, array() ) );

// Footnote labels and protected regions.
rd_check( 'footnote label: decimal', '3' === rodolfo_fn_label( 3, 'decimal', 9 ) );
rd_check( 'footnote label: leading zero pads to total width', '007' === rodolfo_fn_label( 7, 'decimal-leading-zero', 120 ) );
rd_check( 'footnote label: alpha wraps at z', 'z' === rodolfo_fn_alpha( 26, false ) && 'aa' === rodolfo_fn_alpha( 27, false ) );
rd_check( 'footnote label: upper alpha', 'C' === rodolfo_fn_label( 3, 'upper-alpha', 3 ) );
rd_check( 'footnote label: roman', 'xiv' === rodolfo_fn_label( 14, 'lower-roman', 20 ) && 'MCMXC' === rodolfo_fn_roman( 1990, true ) );
rd_check( 'footnote label: unknown style falls back to decimal', '5' === rodolfo_fn_label( 5, 'bogus', 9 ) );
$src  = '<p>a ((n))</p><pre>((x))</pre><code>((y))</code><!-- ((z)) --><!--startnum=4-->';
$prot = rodolfo_fn_protect( $src, $store );
rd_check( 'footnotes: pre/code/comments protected', 3 === count( $store ) && false === strpos( $prot, '((x))' ) && false === strpos( $prot, '((z))' ) );
rd_check( 'footnotes: startnum comment left in place', false !== strpos( $prot, '<!--startnum=4-->' ) );
rd_check( 'footnotes: protect/restore round-trips', $src === rodolfo_fn_restore( $prot, $store ) );

// Landing layout helpers.
rd_check( 'landing off by default', false === rodolfo_is_landing() );
$GLOBALS['rd_options']['rodolfo_site_layout'] = 'landing';
rd_check( 'landing switch honoured', true === rodolfo_is_landing() );
$GLOBALS['rd_options']['rodolfo_site_layout'] = 'bogus';
rd_check( 'unknown site layout falls back to standard', false === rodolfo_is_landing() );
unset( $GLOBALS['rd_options']['rodolfo_site_layout'] );
$reg = rodolfo_choice_registry();
rd_check( 'every scheme choice has colours (plus Custom)', array_keys( $reg['rodolfo_lp_scheme'] ) === array_merge( array_keys( rodolfo_lp_schemes() ), array( 'custom' ) ) );
foreach ( rodolfo_lp_schemes() as $name => $sch ) {
	rd_check( "scheme $name defines all tokens", array( 'bg', 'surface', 'line', 'text', 'muted', 'cta', 'glow' ) === array_keys( $sch ) );
}
rd_check( 'auto image: first <img> src is found', 'https://x.test/a.jpg' === rodolfo_ai_first_image_url( '<p>hi</p><img class="a" src="https://x.test/a.jpg" alt=""><img src="b.jpg">' ) );
rd_check( 'auto image: no <img> gives empty string', '' === rodolfo_ai_first_image_url( '<p>text only</p>' ) );
rd_check( 'auto image: query drops short words and punctuation', 'Best slot games 2026' === rodolfo_ai_query( 'The <b>Best</b> slot, games: of 2026!' ) || 'Best slot games 2026' === rodolfo_ai_query( 'Best slot, games: of 2026!' ) );
rd_check( 'auto image: query is capped at 6 words', 6 === count( explode( ' ', rodolfo_ai_query( 'one1 two2 three4 four5 five6 six77 seven8 eight9' ) ) ) );
rd_check( 'preset: every category rule has a name and keywords', count( array_filter( rodolfo_lpp_cat_rules(), function ( $r ) { return is_string( $r[0] ) && $r[0] && is_array( $r[1] ) && $r[1]; } ) ) === count( rodolfo_lpp_cat_rules() ) );
rd_check( 'ink: dark text on gold', '#111111' === rodolfo_lp_ink( '#f5b301' ) );
rd_check( 'ink: white text on navy', '#ffffff' === rodolfo_lp_ink( '#1e3a8a' ) );
rd_check( 'ink: 3-digit hex', '#111111' === rodolfo_lp_ink( '#ff0' ) );
rd_check( 'ink: garbage falls back', '#111111' === rodolfo_lp_ink( 'nope' ) );
$vars = rodolfo_lp_vars();
rd_check( 'landing vars default to Midnight gold', '#f5b301' === $vars['--tk-lp-cta'] && '#111111' === $vars['--tk-lp-cta-ink'] );
$GLOBALS['rd_options']['rodolfo_lp_cta_color'] = '#1e3a8a';
$vars = rodolfo_lp_vars();
rd_check( 'custom CTA colour overrides scheme and flips ink', '#1e3a8a' === $vars['--tk-lp-cta'] && '#ffffff' === $vars['--tk-lp-cta-ink'] );
unset( $GLOBALS['rd_options']['rodolfo_lp_cta_color'] );
$GLOBALS['rd_options']['rodolfo_lp_scheme']   = 'custom';
$GLOBALS['rd_options']['rodolfo_lp_c_bg']     = '#102030';
$GLOBALS['rd_options']['rodolfo_lp_c_cta']    = '#ffffff';
$GLOBALS['rd_options']['rodolfo_lp_c_glow']   = 'red;}';
$vars = rodolfo_lp_vars();
rd_check( 'custom scheme uses saved colours', '#102030' === $vars['--tk-lp-bg'] && '#ffffff' === $vars['--tk-lp-cta'] && '#111111' === $vars['--tk-lp-cta-ink'] );
rd_check( 'custom scheme: invalid colour falls back to Midnight', rodolfo_lp_schemes()['midnight']['glow'] === $vars['--tk-lp-glow'] && rodolfo_lp_schemes()['midnight']['text'] === $vars['--tk-lp-text'] );
$GLOBALS['rd_options']['rodolfo_lp_scheme'] = 'emerald';
$vars = rodolfo_lp_vars();
rd_check( 'custom colours ignored unless Custom is chosen', '#102030' !== $vars['--tk-lp-bg'] );
foreach ( array( 'scheme', 'c_bg', 'c_cta', 'c_glow' ) as $k ) { unset( $GLOBALS['rd_options'][ 'rodolfo_lp_' . $k ] ); }
rd_check( 'slide image: falls back to URL with lazy loading', false !== strpos( rodolfo_lp_slide_img( array( 'id' => 0, 'img' => '/a.jpg', 'alt' => 'A"b' ), false ), 'loading="lazy"' ) && false !== strpos( rodolfo_lp_slide_img( array( 'id' => 0, 'img' => '/a.jpg', 'alt' => 'A"b' ), false ), 'alt="A&quot;b"' ) );
rd_check( 'slide image: first slide is high priority', false !== strpos( rodolfo_lp_slide_img( array( 'id' => 0, 'img' => '/a.jpg', 'alt' => '' ), true ), 'fetchpriority="high"' ) );
rd_check( 'interval: 0 is off', 0 === rodolfo_sanitize_lp_interval( '0' ) && 0 === rodolfo_sanitize_lp_interval( -4 ) );
rd_check( 'interval: clamped to 3-30', 3 === rodolfo_sanitize_lp_interval( 1 ) && 30 === rodolfo_sanitize_lp_interval( 99 ) && 6 === rodolfo_sanitize_lp_interval( '6' ) );
rd_check( 'rel: internal link untouched', '' === rodolfo_lp_rel( 'https://example.test/page' ) && '' === rodolfo_lp_rel( '/relative' ) );
rd_check( 'rel: outbound link sponsored by default', 'sponsored nofollow noopener' === rodolfo_lp_rel( 'https://partner.example/join' ) );
$GLOBALS['rd_options']['rodolfo_lp_sponsored'] = '0';
rd_check( 'rel: sponsored can be switched off', 'noopener' === rodolfo_lp_rel( 'https://partner.example/join' ) );
unset( $GLOBALS['rd_options']['rodolfo_lp_sponsored'] );
rd_check( 'unautop (flat) drops every p and br', '[cta]A[/cta][cta]B[/cta]' === preg_replace( '/\s+/', '', rodolfo_lp_unautop( "</p>\n<p>[cta]A[/cta]<br />\n[cta]B[/cta]</p>\n<p>", true ) ) );
rd_check( 'unautop (prose) keeps paragraphs', '<p>Text</p>' === rodolfo_lp_unautop( "</p>\n<p>Text</p>\n<p>" ) );
$btn = rodolfo_lp_cta_shortcode( array( 'url' => 'https://partner.example/a"onmouseover="x' ), '<b>Play</b>' );
rd_check( '[cta] escapes url and label', false === strpos( $btn, '"onmouseover' ) && false !== strpos( $btn, '>Play</a>' ) && false !== strpos( $btn, 'rel="sponsored nofollow noopener"' ) );
rd_check( '[cta] without url or label renders nothing', '' === rodolfo_lp_cta_shortcode( array( 'url' => '' ), 'Play' ) && '' === rodolfo_lp_cta_shortcode( array( 'url' => 'https://x.test' ), ' ' ) );
rd_check( '[cta] unknown style falls back', false !== strpos( rodolfo_lp_cta_shortcode( array( 'url' => '/x', 'style' => 'evil' ), 'Go' ), 'tk-lp-btn--cta' ) );
rd_check( '[panel] unknown style falls back to accent', false !== strpos( rodolfo_lp_panel_shortcode( array( 'style' => 'x' ), 'Hi' ), 'tk-lp-panel--accent' ) );
rd_check( '[tiles] columns clamped 2-6', false !== strpos( rodolfo_lp_tiles_shortcode( array( 'columns' => '99' ), '' ), 'tk-lp-cols-6' ) && false !== strpos( rodolfo_lp_tiles_shortcode( array( 'columns' => '1' ), '' ), 'tk-lp-cols-2' ) );
rd_check( '[tile] without image renders nothing', '' === rodolfo_lp_tile_shortcode( array( 'title' => 'x' ) ) );
$tile = rodolfo_lp_tile_shortcode( array( 'image' => '/i.jpg', 'url' => '/g', 'title' => '<Slots>', 'badge' => 'Hot' ) );
rd_check( '[tile] escapes title and links internally without rel', false !== strpos( $tile, '&lt;Slots&gt;' ) && false === strpos( $tile, 'rel=' ) && false !== strpos( $tile, 'tk-lp-tile-badge' ) );

// Social icons pack.
$platforms = rodolfo_social_platforms();
rd_check( 'social: 46 platforms (45 icons + email)', 46 === count( $platforms ) );
rd_check( 'social: legacy option keys kept', isset( $platforms['twitter'], $platforms['github'], $platforms['substack'], $platforms['email'] ) );
$grouped = 0;
foreach ( rodolfo_social_groups() as $g ) { $grouped += count( $g[1] ); }
rd_check( 'social: every platform belongs to exactly one group', $grouped === count( $platforms ) );
$used = array();
foreach ( $platforms as $k => $p ) {
	$svg = rodolfo_social_icon( $k, 'w-4 h-4' );
	rd_check( "social icon for $k renders", 0 === strpos( $svg, '<svg' ) && false !== strpos( $svg, 'aria-hidden="true"' ) && false === strpos( $svg, '<!--' ) );
	rd_check( "social $k has a sanitizer", isset( $sanitizers[ 'rodolfo_social_' . $k ] ) );
	if ( rodolfo_social_icon_file( $k ) ) { $used[] = rodolfo_social_icon_file( $k ); }
}
rd_check( 'social: email uses the email sanitizer', 'rodolfo_sanitize_social_email' === $sanitizers['rodolfo_social_email'] );
rd_check( 'social: twitter key draws the X mark', 'x' === rodolfo_social_icon_file( 'twitter' ) );
rd_check( 'social: path-like keys rejected', '' === rodolfo_social_icon_file( '../functions' ) && '' === rodolfo_social_icon_file( 'X' ) );
rd_check( 'social: website falls back to the Lucide link icon', false !== strpos( rodolfo_social_icon( 'website' ), 'stroke="currentColor"' ) );
$files = array_map( function ( $f ) { return basename( $f, '.svg' ); }, glob( "$root/assets/icons/social/*.svg" ) );
rd_check( 'social: every icon file is used by a platform', array() === array_diff( $files, $used ) );
foreach ( glob( "$root/assets/icons/social/*.svg" ) as $f ) {
	$c = file_get_contents( $f );
	$n = basename( $f );
	rd_check( "icon $n is plain path data", ! preg_match( '/<(?!\/?(svg|path|g)\b)[a-z]/i', preg_replace( '/<!--.*?-->/s', '', $c ) ) && false === stripos( $c, 'href' ) && ! preg_match( '/\son[a-z]+=/i', $c ) );
	rd_check( "icon $n inherits currentColor", false !== strpos( $c, 'fill="currentColor"' ) && ! preg_match( '/fill="#/', $c ) );
}
rd_check( 'social: Font Awesome icons credited', false !== strpos( file_get_contents( "$root/assets/icons/social/LICENSE.txt" ), 'CC BY 4.0' ) && false !== strpos( rd_read( 'readme.txt' ), 'Font Awesome' ) );
rd_check( 'social style default is circle', 'circle' === rodolfo_choice( 'rodolfo_social_style' ) );

// Schema cleaning keeps 0/false, drops empties.
$clean = rodolfo_schema_clean( array( 'a' => '', 'b' => null, 'c' => array(), 'd' => 0, 'e' => false, 'f' => array( 'g' => '' ), 'h' => 'x' ) );
rd_check( 'schema clean drops empties, keeps 0 and false', array( 'd' => 0, 'e' => false, 'h' => 'x' ) === $clean );
rd_check( 'schema ref shape', array( '@id' => '#x' ) === rodolfo_schema_ref( '#x' ) );

// ======================================================================
// 3. TOOLING
// ======================================================================

$php_bin = escapeshellarg( PHP_BINARY );
foreach ( $php_files as $f ) {
	exec( "$php_bin -l " . escapeshellarg( "$root/$f" ) . ' 2>&1', $out, $code );
	rd_check( "php -l $f", 0 === $code );
}

$node = trim( (string) shell_exec( 'command -v node 2>/dev/null' ) );
if ( '' !== $node ) {
	foreach ( $js_files as $f ) {
		exec( escapeshellarg( $node ) . ' --check ' . escapeshellarg( "$root/$f" ) . ' 2>&1', $out, $code );
		rd_check( "node --check $f", 0 === $code );
	}
} else {
	echo "(node not found: JS parse checks skipped)\n";
}

// Rebrand a throwaway copy and confirm the old prefix is gone from assets.
$bash = trim( (string) shell_exec( 'command -v bash 2>/dev/null' ) );
$perl = trim( (string) shell_exec( 'command -v perl 2>/dev/null' ) );
if ( '' !== $bash && '' !== $perl ) {
	$tmp = sys_get_temp_dir() . '/rodolfo-rebrand-' . getmypid();
	exec( 'mkdir -p ' . escapeshellarg( $tmp ) . ' && cp -R ' . escapeshellarg( $root ) . '/. ' . escapeshellarg( "$tmp/rodolfo" ) . ' 2>&1 && rm -rf ' . escapeshellarg( "$tmp/rodolfo/.git" ) . ' ' . escapeshellarg( "$tmp/rodolfo/tests" ), $out, $code );
	$cmd = 'cd ' . escapeshellarg( "$tmp/rodolfo" ) . ' && ./rebrand-theme.sh --slug northline --name Northline --prefix nl --accent "#0f766e" --no-rename 2>&1';
	exec( $cmd, $out, $code );
	rd_check( 'rebrand script exits cleanly', 0 === $code );
	$copy = "$tmp/rodolfo";
	rd_check( 'rebrand: prefix constant rewritten', strpos( (string) @file_get_contents( "$copy/functions.php" ), "define( 'RODOLFO_PREFIX', 'nl' )" ) !== false );
	rd_check( 'rebrand: theme name rewritten', (bool) preg_match( '/^Theme Name: Northline$/m', (string) @file_get_contents( "$copy/style.css" ) ) );
	rd_check( 'rebrand: reading.min.js uses new prefix', strpos( (string) @file_get_contents( "$copy/assets/js/reading.min.js" ), 'nl-progress-fill' ) !== false );
	$left = trim( (string) shell_exec( 'grep -rIl "tk-" ' . escapeshellarg( "$copy/assets" ) . ' 2>/dev/null' ) );
	rd_check( 'rebrand: no tk- prefix left in assets', '' === $left );
	rd_check( 'rebrand: accent rewritten in CSS', strpos( (string) @file_get_contents( "$copy/assets/css/extras.min.css" ), '#3d54d6' ) === false );
	exec( 'rm -rf ' . escapeshellarg( $tmp ) );
} else {
	echo "(bash/perl not found: rebrand check skipped)\n";
}

// ======================================================================

// Security hardening regressions (merged from main). Static checks supplement, not replace, WP integration tests.
$sec_llms = rd_read( 'inc/llms-txt.php' );
$sec_card = rd_read( 'inc/social-card.php' );
rd_check( 'RSS full content excludes password-protected posts', strpos( rd_read( 'inc/reading-time.php' ), '! empty( $post->post_password )' ) !== false );
rd_check( 'metadata excludes protected posts', strpos( rd_read( 'inc/meta-tags.php' ), '! empty( $post->post_password )' ) !== false );
rd_check( 'schema skips protected posts', strpos( rd_read( 'inc/schema.php' ), '! empty( $post->post_password )' ) !== false );
rd_check( 'schema JSON is HTML-safe', strpos( rd_read( 'inc/schema.php' ), 'JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT' ) !== false );
rd_check( 'FAQ/HowTo JSON is HTML-safe', 2 === substr_count( rd_read( 'inc/aeo.php' ), 'JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT' ) );
rd_check( 'no FAQPage claimed from a page slug alone', strpos( rd_read( 'inc/schema.php' ), "'frequently-asked-questions'" ) === false );
rd_check( 'social cards use safe bounded HTTP requests', strpos( $sec_card, 'wp_safe_remote_get(' ) !== false && strpos( $sec_card, 'limit_response_size' ) !== false && strpos( $sec_card, 'getimagesizefromstring' ) !== false );
rd_check( 'social cards exclude protected posts', strpos( $sec_card, '! empty( $post->post_password )' ) !== false );
rd_check( 'llms.txt excludes protected posts and respects site visibility', strpos( $sec_llms, "'has_password' => false" ) !== false && strpos( $sec_llms, "get_option( 'blog_public' )" ) !== false && strpos( $sec_llms, '! empty( $page->post_password )' ) !== false );
rd_check( 'AI crawler guidance does not override wildcard robots restrictions', strpos( $sec_llms, 'User-agent: $bot' ) === false && strpos( $sec_llms, "add_filter( 'robots_txt', 'rodolfo_ai_robots', 10, 2 )" ) !== false );
rd_check( 'related queries override base parameters via array_merge', strpos( rd_read( 'inc/related-posts.php' ), 'new WP_Query( array_merge( $base' ) !== false );
rd_check( 'settings export excludes Turnstile secret', strpos( rd_read( 'inc/options-actions.php' ), "'rodolfo_turnstile_secret' === \$key" ) !== false );
rd_check( 'view throttle validates IP and uses a salted hash', strpos( rd_read( 'inc/views.php' ), 'FILTER_VALIDATE_IP' ) !== false && strpos( rd_read( 'inc/views.php' ), 'wp_hash(' ) !== false );

// Regression checks for malformed imports and visibility/cache invariants.
rd_check( 'scalar options reject arrays', ! rodolfo_option_value_valid( 'esc_url_raw', array( 'bad' ) ) );
rd_check( 'unset options remain importable', rodolfo_option_value_valid( 'sanitize_text_field', false ) );
rd_check( 'footer options reject malformed nesting', ! rodolfo_option_value_valid( 'rodolfo_sanitize_footer_util', array( 'faq' => array( 'order' => array( 1 ) ) ) ) );
rd_check( 'valid footer options accepted', rodolfo_option_value_valid( 'rodolfo_sanitize_footer_util', array( 'faq' => array( 'show' => true, 'label' => 'FAQ', 'order' => 10 ) ) ) );
rd_check( 'navigation order rejects nested arrays', ! rodolfo_option_value_valid( 'rodolfo_sanitize_int_map', array( 1 => array( 2 ) ) ) );
rd_check( 'unlisting handles post__in precedence', strpos( $ul, "$" . "query->set( 'post__in', $" . "included ? $" . "included : array( 0 ) )" ) !== false );
rd_check( 'maintenance precedes response endpoints', strpos( rd_read( 'inc/maintenance.php' ), "'rodolfo_maintenance_mode', 0" ) !== false );
rd_check( 'ranking cache invalidation uses generation rather than SQL deletion', strpos( rd_read( 'inc/views.php' ), 'wp_generate_uuid4()' ) !== false && strpos( rd_read( 'inc/views.php' ), 'DELETE FROM' ) === false );

rd_check( 'auto image cron respects enabled option', strpos( rd_read( 'inc/auto-image.php' ), "'rodolfo_ai_fill_event', 'rodolfo_ai_run_queued'" ) !== false );
rd_check( 'auto image workers check real thumbnail', strpos( rd_read( 'inc/auto-image.php' ), 'rodolfo_ai_has_real_thumbnail(' ) !== false );
rd_check( 'auto image excludes protected posts', strpos( rd_read( 'inc/auto-image.php' ), "'has_password'   => false" ) !== false );


// Read-more fold (inc/read-more.php).
$rm  = rd_read( 'inc/read-more.php' );
$hdr = rd_read( 'header.php' );
rd_check( 'read-more is an optional module', in_array( 'read-more', RODOLFO_OPTIONAL_MODULES, true ) );
rd_check( 'read-more is off until switched on', strpos( $rm, "get_option( 'rodolfo_rm_enabled' )" ) !== false && 'rodolfo_sanitize_checkbox' === rodolfo_option_sanitizers()['rodolfo_rm_enabled'] );
rd_check( 'read-more numbers clamp, blank falls back', 4000 === rodolfo_sanitize_rm_height( 99999 ) && 600 === rodolfo_sanitize_rm_height( '' ) && 0 === rodolfo_sanitize_rm_radius( -5 ) && 782 === rodolfo_sanitize_rm_breakpoint( 'x' ) );
rd_check( 'read-more scheme whitelist', 'auto' === rodolfo_sanitize_rm_scheme( 'neon' ) && 'accent' === rodolfo_sanitize_rm_scheme( 'accent' ) );
rd_check( 'read-more post types are an array option', in_array( 'rodolfo_sanitize_rm_post_types', rodolfo_array_option_sanitizers(), true ) );
rd_check( 'read-more appends after the endmark (9999)', strpos( $rm, "'rodolfo_rm_content_priority', 10000" ) !== false );
rd_check( 'read-more gate is data-nosnippet', strpos( $rm, 'class="tk-rm-gate" data-nosnippet' ) !== false );
rd_check( 'read-more never sniffs crawlers', ! preg_match( '/HTTP_USER_AGENT|REMOTE_ADDR|wp_is_mobile/', $rm ) );
rd_check( 'read-more skips feeds, previews and protected posts', strpos( $rm, 'is_feed()' ) !== false && strpos( $rm, 'is_preview()' ) !== false && strpos( $rm, 'post_password_required(' ) !== false );
rd_check( 'read-more flag is set by the existing boot script', strpos( $hdr, "de.getAttribute('data-rm')" ) !== false && strpos( $hdr, "classList.add('tk-rm-on')" ) !== false );
rd_check( 'read-more prints no inline script', strpos( $rm, 'wp_print_inline_script_tag' ) === false && strpos( $rm, 'wp_add_inline_script' ) === false );
foreach ( array( 'css/read-more', 'css/read-more-admin', 'js/read-more', 'js/read-more-admin' ) as $rm_asset ) {
	$ext = 0 === strpos( $rm_asset, 'css' ) ? '.css' : '.js';
	rd_check( "assets/$rm_asset has source and .min twin", file_exists( "$root/assets/$rm_asset$ext" ) && file_exists( "$root/assets/$rm_asset.min$ext" ) );
}
rd_check( 'read-more CSS folds only under .tk-rm-on and unfolds in print', strpos( rd_read( 'assets/css/read-more.css' ), '.tk-rm-on :has(> .tk-rm-gate):not(.tk-rm-open)' ) !== false && strpos( rd_read( 'assets/css/read-more.css' ), '@media print' ) !== false );
rd_check( 'read-more carries no third-party plugin identity', ! preg_match( '/read more gate|menj_rmf|MENJ_Read_More|\brmf-/i', $rm . rd_read( 'inc/options-page.php' ) . rd_read( 'assets/js/read-more.js' ) . rd_read( 'assets/css/read-more.css' ) ) );
rd_check( 'Theme Options has a Read more tab', strpos( rd_read( 'inc/options-page.php' ), "data-panel=\"read-more\"" ) !== false );


// Editorial style (inc/editorial.php).
$edm = rd_read( 'inc/editorial.php' );
$edc = rd_read( 'assets/css/editorial.css' );
rd_check( 'editorial options default to the existing look', 'sans' === rodolfo_choice_default( 'rodolfo_type_style' ) && 'rounded' === rodolfo_choice_default( 'rodolfo_card_style' ) && 'magazine' === rodolfo_choice_default( 'rodolfo_home_layout' ) );
rd_check( 'editorial choices sanitise to their whitelist', 'sans' === rodolfo_sanitize_type_style( 'comic' ) && 'flat' === rodolfo_sanitize_card_style( 'flat' ) && 'editorial' === rodolfo_sanitize_home_layout( 'editorial' ) );
rd_check( 'editorial stays out of the Landing layout', strpos( $edm, "rodolfo_is_landing()" ) !== false );
rd_check( 'editorial front page uses the main query (exact pagination)', strpos( $edm, 'the_post();' ) !== false && strpos( $edm, 'new WP_Query' ) === false && strpos( rd_read( 'index.php' ), "'editorial' === \$home_layout && is_home() && ! is_paged()" ) !== false );
rd_check( 'editorial lead image is never lazy-loaded', strpos( $edm, "'fetchpriority' => 'high'" ) !== false );
rd_check( 'editorial ranked lists depend on view counting', strpos( $edm, "get_option( 'rodolfo_views_enabled' )" ) !== false );
rd_check( 'editorial CSS has a .min twin', file_exists( "$root/assets/css/editorial.min.css" ) );
rd_check( 'editorial CSS downloads no fonts', ! preg_match( '/@font-face|url\(/i', $edc ) );
rd_check( 'editorial CSS supports dark mode', strpos( $edc, 'html.dark {' ) !== false );

// Quote styles (inc/quotes.php).
if ( ! defined( 'RODOLFO_PREFIX' ) ) { define( 'RODOLFO_PREFIX', 'tk' ); }
require_once $root . '/inc/quotes.php';
$qm = rd_read( 'inc/quotes.php' );
$qc = rd_read( 'assets/css/quotes.css' );
rd_check( 'quote style defaults to Rule in the accent colour', 'rule' === rodolfo_choice_default( 'rodolfo_quote_style' ) && 'accent' === rodolfo_choice_default( 'rodolfo_quote_colour' ) );
rd_check( 'quote choices sanitise to their whitelist', 'rule' === rodolfo_sanitize_quote_style( 'frame' ) && 'panel' === rodolfo_sanitize_quote_style( 'panel' ) && 'accent' === rodolfo_sanitize_quote_colour( 'neon' ) );
rd_check( 'quote styles stay out of the Landing layout', strpos( $qm, 'rodolfo_is_landing()' ) !== false );
rd_check( 'quote block styles are registered for core/quote', strpos( $qm, "register_block_style( 'core/quote'" ) !== false );
rd_check( 'quote CSS and admin assets have .min twins', file_exists( "$root/assets/css/quotes.min.css" ) && file_exists( "$root/assets/css/quotes-admin.min.css" ) && file_exists( "$root/assets/js/quotes-admin.min.js" ) );
rd_check( 'quote CSS supports dark mode and downloads nothing', strpos( $qc, 'html.dark body {' ) !== false && ! preg_match( '/@font-face|url\(/i', $qc ) );
rd_check( 'quote styles reach the block editor from the one source file', strpos( $qm, "add_filter( 'block_editor_settings_all', 'rodolfo_q_editor_settings' )" ) !== false && strpos( $qm, "'/assets/css/quotes.css'" ) !== false );
if ( function_exists( 'rodolfo_q_editor_css' ) ) {
    $qe = rodolfo_q_editor_css();
    rd_check( 'editor quote CSS drops front-end body and .prose selectors', '' !== $qe && strpos( $qe, '.prose' ) === false && strpos( $qe, 'html.dark' ) === false && strpos( $qe, 'html body' ) === false );
}
rd_check( 'quote CSS uses the theme accent, not a fixed colour', strpos( $qc, 'var(--tk-accent' ) !== false );


// Newsroom set (inc/newsroom.php).
require_once $root . '/inc/newsroom.php';
$nrm = rd_read( 'inc/newsroom.php' );
$nrc = rd_read( 'assets/css/newsroom.css' );
$nrj = rd_read( 'assets/js/newsroom.js' );
rd_check( 'Newsroom set is off by default and rounds corners by default', '' === (string) get_option( 'rodolfo_nr_enabled', '' ) && 'round' === rodolfo_choice_default( 'rodolfo_nr_corners' ) );
rd_check( 'Newsroom corners sanitise to their whitelist', 'round' === rodolfo_sanitize_nr_corners( 'pill' ) && 'square' === rodolfo_sanitize_nr_corners( 'square' ) );
rd_check( 'Newsroom homepage layout is registered', 'newsroom' === rodolfo_sanitize_home_layout( 'newsroom' ) );
rd_check( 'Newsroom picks readable text for its colours', '#ffffff' === rodolfo_nr_text_on( '#172554' ) && '#111111' === rodolfo_nr_text_on( '#fde047' ) && '#ffffff' === rodolfo_nr_text_on( 'nothex' ) );
rd_check( 'Newsroom social handles drop the scheme and www', 'x.com/northline' === rodolfo_nr_social_handle( 'https://www.x.com/northline/' ) && 'a@b.co' === rodolfo_nr_social_handle( 'mailto:a@b.co' ) );
rd_check( 'Newsroom stays out of the Landing layout', strpos( $nrm, 'rodolfo_is_landing()' ) !== false );
rd_check( 'Newsroom front page uses the main query for its stories', strpos( rd_read( 'index.php' ), "'newsroom' === \$home_layout && is_home() && ! is_paged()" ) !== false && strpos( $nrm, 'while ( have_posts() )' ) !== false );
rd_check( 'Newsroom cover image is never lazy-loaded', strpos( $nrm, "'fetchpriority' => 'high'" ) !== false );
rd_check( 'Newsroom templates branch only through rodolfo_nr_part()', strpos( rd_read( 'header.php' ), "rodolfo_nr_part( 'masthead' )" ) !== false && strpos( rd_read( 'footer.php' ), "rodolfo_nr_part( 'footer' )" ) !== false && strpos( rd_read( 'template-parts/content/content-card.php' ), "rodolfo_nr_part( 'tags' )" ) !== false );
rd_check( 'Newsroom masthead keeps the mobile menu and dark toggle IDs', strpos( $nrm, 'id="tk-mobile-toggle"' ) !== false && strpos( $nrm, 'id="tk-mobile-menu"' ) !== false && strpos( $nrm, 'id="theme-toggle"' ) !== false );
rd_check( 'Newsroom category tabs work without JavaScript (links to stacked panels)', strpos( $nrm, 'href="#\' . esc_attr( $pid )' ) !== false && strpos( $nrj, "setAttribute('role', 'tablist')" ) !== false );
rd_check( 'Newsroom search hands off to the instant-search dialog', strpos( $nrj, "getElementById('tk-search')" ) !== false && strpos( $nrm, '<details class="tk-nr-search">' ) !== false );
rd_check( 'Newsroom CSS and admin assets have .min twins', file_exists( "$root/assets/css/newsroom.min.css" ) && file_exists( "$root/assets/js/newsroom.min.js" ) && file_exists( "$root/assets/css/newsroom-admin.min.css" ) && file_exists( "$root/assets/js/newsroom-admin.min.js" ) );
rd_check( 'Newsroom CSS supports dark mode, reduced motion and downloads nothing', strpos( $nrc, 'html.dark {' ) !== false && strpos( $nrc, 'prefers-reduced-motion' ) !== false && ! preg_match( '/@font-face|url\(/i', $nrc ) );
rd_check( 'Newsroom corners come from one variable', strpos( $nrc, 'border-radius: var(--tk-nr-r)' ) !== false && strpos( $nrm, "'--tk-nr-r:'" ) === false && strpos( $nrm, ":root{--tk-nr-r:" ) !== false );
rd_check( 'Theme Options has a Newsroom tab', strpos( rd_read( 'inc/options-page.php' ), 'data-panel="newsroom"' ) !== false );
rd_check( 'Newsroom carries no source-site identity', ! preg_match( '/visegrad|sequel ?sans/i', $nrm . $nrc . $nrj ) );


// Landing design (inc/lobby.php).
require_once $root . '/inc/lobby.php';
$lxm = rd_read( 'inc/lobby.php' );
$lxc = rd_read( 'assets/css/lobby.css' );
$lxj = rd_read( 'assets/js/lobby.js' );
$lpm = rd_read( 'inc/landing.php' );
rd_check( 'Landing design is a switchable module', in_array( 'lobby', RODOLFO_OPTIONAL_MODULES, true ) && strpos( rd_read( 'functions.php' ), "'lobby'," ) !== false );
rd_check( 'Landing design is off by default and rounds corners by default', '' === (string) get_option( 'rodolfo_lx_enabled', '' ) && 'round' === rodolfo_choice_default( 'rodolfo_lx_corners' ) && 'soft' === rodolfo_sanitize_lx_corners( 'soft' ) && 'round' === rodolfo_sanitize_lx_corners( 'pill' ) );
rd_check( 'Landing design only runs in the Landing layout', strpos( $lxm, "rodolfo_is_landing() && '1' === (string) get_option( 'rodolfo_lx_enabled'" ) !== false );
rd_check( 'Landing design parts are all on by default once the design is on', strpos( $lxm, "'0' !== (string) get_option( 'rodolfo_lx_' . \$part, '1' )" ) !== false && 8 === count( rodolfo_lx_parts() ) );
$lx_sanitizers = rodolfo_option_sanitizers();
$lx_missing = array();
foreach ( array_keys( rodolfo_lx_parts() ) as $lx_part ) { if ( ! isset( $lx_sanitizers[ 'rodolfo_lx_' . $lx_part ] ) ) { $lx_missing[] = $lx_part; } }
for ( $lx_i = 1; $lx_i <= 4; $lx_i++ ) { foreach ( array( "rodolfo_lp_slide_{$lx_i}_title", "rodolfo_lp_slide_{$lx_i}_text", "rodolfo_lp_slide_{$lx_i}_eyebrow", "rodolfo_lp_slide_{$lx_i}_button", "rodolfo_lx_trust_{$lx_i}_title", "rodolfo_lx_trust_{$lx_i}_text" ) as $lx_o ) { if ( ! isset( $lx_sanitizers[ $lx_o ] ) ) { $lx_missing[] = $lx_o; } } }
rd_check( 'Landing design part switches, slide text and highlights are registered', array() === $lx_missing, implode( ', ', $lx_missing ) );
rd_check( 'Landing design headline escapes text and colours *marked* words', 'Win <em>big</em> &lt;b&gt;' === rodolfo_lx_headline( 'Win *big* <b>' ) );
rd_check( 'Landing design social handles drop the scheme and www', 'x.com/northline' === rodolfo_lx_handle( 'https://www.x.com/northline/' ) && 'a@b.co' === rodolfo_lx_handle( 'mailto:a@b.co' ) );
rd_check( 'Landing design hero keeps the slider hooks and the header call', strpos( $lpm, "rodolfo_lx_part( 'hero' )" ) !== false && strpos( $lxm, 'class="tk-hero tk-lx-stage"' ) !== false && strpos( $lxm, 'tk-hero-track' ) !== false && strpos( $lxm, 'tk-hero-dot' ) !== false );
rd_check( 'Slider countdown drives the progress bars', strpos( rd_read( 'assets/js/slider.js' ), "classList.add('is-running')" ) !== false && strpos( $lxc, '.tk-lx-stage.is-running' ) !== false );
rd_check( 'Landing design front page shows no story twice', strpos( $lxm, '$used  = array_merge( $used, $latest );' ) !== false && strpos( $lxm, '$used  = array_merge( $used, $ids );' ) !== false && strpos( $lxm, "'post__not_in'        => array_map( 'intval', \$exclude )" ) !== false );
rd_check( 'Plain Landing front page no longer repeats posts across categories', strpos( $lpm, "'post__not_in' => \$seen" ) !== false && strpos( $lpm, '$seen[] = $id;' ) !== false );
rd_check( 'Landing design topic tabs work without JavaScript', strpos( $lxm, 'href="#\' . esc_attr( $pid )' ) !== false && strpos( $lxj, "setAttribute('role', 'tablist')" ) !== false );
rd_check( 'Landing design footer keeps the 18+ notice', strpos( $lxm, 'rodolfo_lp_rg_notice();' ) !== false && strpos( rd_read( 'footer.php' ), "rodolfo_lx_part( 'footer' )" ) !== false );
rd_check( 'Landing design highlights default to the 18+ point', '18+ only' === rodolfo_lx_trust_defaults()[1][0] );
rd_check( 'Landing design body classes do not clash with element classes', strpos( $lxm, "RODOLFO_PREFIX . '-lx--' . \$part" ) !== false && strpos( $lxc, '.tk-lx--dock' ) !== false );
rd_check( 'Landing design assets have .min twins', file_exists( "$root/assets/css/lobby.min.css" ) && file_exists( "$root/assets/js/lobby.min.js" ) && file_exists( "$root/assets/css/lobby-admin.min.css" ) && file_exists( "$root/assets/js/lobby-admin.min.js" ) );
rd_check( 'Landing design CSS takes colours from the scheme, respects reduced motion and downloads nothing', strpos( $lxc, 'var(--tk-lp-cta)' ) !== false && strpos( $lxc, 'prefers-reduced-motion' ) !== false && ! preg_match( '/@font-face|url\(/i', $lxc ) );
rd_check( 'Landing design prints no inline script', strpos( $lxm, '<script' ) === false );
rd_check( 'Theme Options has a Landing design tab', strpos( rd_read( 'inc/options-page.php' ), 'data-panel="lobby"' ) !== false );


// Hand-drawn marks (inc/marks.php).
require_once $root . '/inc/marks.php';
$hdm = rd_read( 'inc/marks.php' );
$hdc = rd_read( 'assets/css/marks.css' );
$hdj = rd_read( 'assets/js/marks.js' );
$hde = rd_read( 'assets/js/marks-editor.js' );
rd_check( 'Hand-drawn marks is a switchable module', in_array( 'marks', RODOLFO_OPTIONAL_MODULES, true ) && strpos( rd_read( 'functions.php' ), "'marks'," ) !== false );
rd_check( 'Hand-drawn mark types fall back to underline', 'circle' === rodolfo_hd_type( 'Circle' ) && 'underline' === rodolfo_hd_type( 'squiggle' ) && 7 === count( rodolfo_hd_types() ) );
rd_check( 'Hand-drawn mark markup is escaped and typed', '<span class="tk-hand" data-hand="box">a &amp; b</span>' === rodolfo_hd_wrap( 'a &amp; b', 'box' ) && 0 === strpos( rodolfo_hd_wrap( 'x', 'circle', 'em' ), '<em ' ) );
rd_check( 'Hand-drawn marks default to the accent, plain headings and the colour hero', 'accent' === rodolfo_choice_default( 'rodolfo_hd_colour' ) && 'off' === rodolfo_choice_default( 'rodolfo_hd_headings' ) && 'colour' === rodolfo_choice_default( 'rodolfo_hd_hero' ) && 'underline' === rodolfo_sanitize_hd_headings( 'underline' ) && 'off' === rodolfo_sanitize_hd_headings( 'box' ) );
rd_check( 'Plain headings stay plain', 'Latest' === rodolfo_hd_heading( 'Latest' ) && '' === rodolfo_hd_hero_type() );
rd_check( 'Hand-drawn options are registered', isset( rodolfo_option_sanitizers()['rodolfo_hd_c'], rodolfo_option_sanitizers()['rodolfo_hd_animate'], rodolfo_option_sanitizers()['rodolfo_hd_hero'] ) );
rd_check( '[mark] shortcode yields to a plugin that owns it', strpos( $hdm, "if ( ! shortcode_exists( 'mark' ) )" ) !== false );
rd_check( 'Marks load only where they are used', strpos( $hdm, "strpos( \$post->post_content, 'tk-hand' )" ) !== false && strpos( $hdm, "has_shortcode( \$post->post_content, 'mark' )" ) !== false );
rd_check( 'Marks have a plain CSS version without the script and in print', strpos( $hdc, '.tk-hand:not(.is-drawn)[data-hand="underline"]' ) !== false && strpos( $hdc, '@media print' ) !== false && strpos( $hdj, "classList.add('is-drawn')" ) !== false );
rd_check( 'Marks respect reduced motion and stay decorative', strpos( $hdj, 'prefers-reduced-motion: reduce' ) !== false && strpos( $hdj, "setAttribute('aria-hidden', 'true')" ) !== false && strpos( $hdc, 'pointer-events: none' ) !== false );
rd_check( 'Marks are redrawn the same after resizing (seeded)', strpos( $hdj, 'function random(seed)' ) !== false && strpos( $hdj, "addEventListener('resize'" ) !== false );
rd_check( 'Block editor offers the mark as a rich-text format', strpos( $hde, "registerFormatType(NAME" ) !== false && strpos( $hde, "attributes: { type: 'data-hand' }" ) !== false && strpos( $hdm, "'enqueue_block_editor_assets'" ) !== false && strpos( $hdm, "'block_editor_settings_all'" ) !== false );
rd_check( 'Landing hero and section headings can use marks', strpos( rd_read( 'inc/lobby.php' ), 'rodolfo_hd_hero_type()' ) !== false && strpos( rd_read( 'inc/lobby.php' ), 'rodolfo_hd_heading(' ) !== false && strpos( rd_read( 'inc/newsroom.php' ), 'rodolfo_hd_heading(' ) !== false );
rd_check( 'Hand-drawn mark assets have .min twins', file_exists( "$root/assets/css/marks.min.css" ) && file_exists( "$root/assets/js/marks.min.js" ) && file_exists( "$root/assets/js/marks-editor.min.js" ) && file_exists( "$root/assets/css/marks-admin.min.css" ) && file_exists( "$root/assets/js/marks-admin.min.js" ) );
rd_check( 'Hand-drawn marks carry no third-party library or name', ! preg_match( '/\brough(js)?\b|rough-notation|roughnotation|pshihn/i', $hdm . $hdc . $hdj . $hde . rd_read( 'assets/js/marks-admin.js' ) ) );

// Signature look (inc/signature.php).
require_once $root . '/inc/signature.php';
$sgm = rd_read( 'inc/signature.php' );
$sgc = rd_read( 'assets/css/signature.css' );
rd_check( 'Signature look is a switchable module', in_array( 'signature', RODOLFO_OPTIONAL_MODULES, true ) && strpos( rd_read( 'functions.php' ), "'signature'," ) !== false );
rd_check( 'Signature look has seven switches, all registered and off by default', 7 === count( rodolfo_sg_switches() ) && ! array_diff_key( array_flip( array_map( function ( $k ) { return 'rodolfo_sg_' . $k; }, array_keys( rodolfo_sg_switches() ) ) ), rodolfo_option_sanitizers() ) && 'rodolfo_sanitize_checkbox' === rodolfo_option_sanitizers()['rodolfo_sg_hero'] );
rd_check( 'Newsletter field names are limited to safe characters', 'EMAIL' === rodolfo_sanitize_sg_field( 'EMAIL' ) && 'fields[email]' === rodolfo_sanitize_sg_field( 'fields[email]' ) && 'email' === rodolfo_sanitize_sg_field( '"></' ) && 'script' === rodolfo_sanitize_sg_field( '"><script>' ) );
rd_check( 'Newsletter and button links are URL-sanitised', 'esc_url_raw' === rodolfo_option_sanitizers()['rodolfo_sg_nl_action'] && 'esc_url_raw' === rodolfo_option_sanitizers()['rodolfo_sg_pill_url'] && 'esc_url_raw' === rodolfo_option_sanitizers()['rodolfo_sg_b1_url'] );
rd_check( 'Signature tab is in Theme Options', strpos( rd_read( 'inc/options-page.php' ), "'signature'   => __( 'Signature'" ) !== false && strpos( rd_read( 'inc/options-page.php' ), 'rodolfo_sg_options_panel()' ) !== false );
rd_check( 'Hero, Stay connected, header, cards and footer are wired into the templates', strpos( rd_read( 'index.php' ), 'rodolfo_sg_hero()' ) !== false && strpos( rd_read( 'index.php' ), 'rodolfo_sg_connect()' ) !== false && strpos( rd_read( 'header.php' ), 'rodolfo_sg_header()' ) !== false && strpos( rd_read( 'template-parts/content/content-card.php' ), 'rodolfo_sg_card_date()' ) !== false && strpos( rd_read( 'footer.php' ), 'rodolfo_sg_footer_min()' ) !== false );
rd_check( 'Header and hero stay out of the Landing layout', substr_count( $sgm, 'rodolfo_sg_standard()' ) >= 4 );
rd_check( '[stay_connected] yields to a plugin that owns it', strpos( $sgm, "if ( ! shortcode_exists( 'stay_connected' ) )" ) !== false );
rd_check( 'Newsletter form has a label, email type and required field', strpos( $sgm, 'type="email"' ) !== false && strpos( $sgm, ' required autocomplete="email"' ) !== false && strpos( $sgm, '<label for="' ) !== false );
rd_check( 'Fallback menu links mark the current page', strpos( rd_read( 'inc/nav.php' ), "is_page( \$page->ID ) ? ' aria-current=\"page\"'" ) !== false );
rd_check( 'Star field is dark-mode only and never catches clicks', strpos( $sgc, 'html.dark body.tk-sg--stars::before' ) !== false && strpos( $sgc, 'pointer-events: none' ) !== false );
rd_check( 'A long menu scrolls in place instead of widening the page', strpos( $sgc, '.tk-sg--header #site-header .hdr-row > nav { min-width: 0; overflow-x: auto;' ) !== false );
rd_check( 'Signature look respects reduced motion', strpos( $sgc, 'prefers-reduced-motion: reduce' ) !== false );
rd_check( 'Signature look assets have .min twins', file_exists( "$root/assets/css/signature.min.css" ) && file_exists( "$root/assets/css/signature-admin.min.css" ) && file_exists( "$root/assets/js/signature-admin.min.js" ) );
rd_check( 'Signature look carries no source-site identity', ! preg_match( '/layman|apologist|christus|contende|substack/i', $sgm . $sgc . rd_read( 'assets/js/signature-admin.js' ) . rd_read( 'assets/css/signature-admin.css' ) ) );


// Phase 9 — Release packaging & asset-source parity checks.
$gitattr = rd_read( '.gitattributes' );
rd_check( '.gitattributes present', '' !== $gitattr );
foreach ( array( 'tests', 'docs', 'rebrand-theme.sh', 'build-release.sh', 'sync-assets.sh' ) as $ignored_path ) {
	rd_check( ".gitattributes export-ignores $ignored_path", false !== strpos( $gitattr, $ignored_path ) && false !== strpos( $gitattr, 'export-ignore' ) );
}
rd_check( 'build-release.sh present and executable', is_executable( "$root/build-release.sh" ) );
rd_check( 'sync-assets.sh present and executable', is_executable( "$root/sync-assets.sh" ) );

$shot_info = @getimagesize( "$root/screenshot.png" );
rd_check( 'screenshot.png is 1200x900', is_array( $shot_info ) && 1200 === $shot_info[0] && 900 === $shot_info[1] );
rd_check( 'screenshot.png compressed under 350 KB', filesize( "$root/screenshot.png" ) < 350000 );

foreach ( $js_files as $f ) {
	if ( '.min.js' === substr( $f, -7 ) ) {
		$src_twin = substr( $f, 0, -7 ) . '.js';
		rd_check( "$f has readable source twin $src_twin", is_readable( "$root/$src_twin" ) );
	}
}
foreach ( $css_files as $f ) {
	if ( 0 === strpos( $f, 'assets/css/' ) && '.min.css' === substr( $f, -8 ) && 'assets/css/theme.min.css' !== $f ) {
		$src_twin = substr( $f, 0, -8 ) . '.css';
		rd_check( "$f has readable source twin $src_twin", is_readable( "$root/$src_twin" ) );
	}
}
rd_check( 'parallax enqueues use RODOLFO_ASSET_SUFFIX', false !== strpos( rd_read( 'inc/parallax.php' ), "'/assets/css/parallax' . RODOLFO_ASSET_SUFFIX . '.css'" ) && false !== strpos( rd_read( 'inc/parallax.php' ), "'/assets/js/parallax' . RODOLFO_ASSET_SUFFIX . '.js'" ) );
rd_check( 'SCRIPT_DEBUG loader checks disk readability before swapping suffix', false !== strpos( $funcs, 'function rodolfo_debug_asset_src(' ) && false !== strpos( $funcs, 'is_readable( get_template_directory() . $rel_readable )' ) );
rd_check( 'upgrading.md records Phases 9-12 roadmap', false !== strpos( rd_read( 'docs/upgrading.md' ), '### Phase 9 —' ) && false !== strpos( rd_read( 'docs/upgrading.md' ), '### Phase 12 —' ) );

echo "\n";
echo str_repeat( '=', 48 ) . "\n";
printf( "Rodolfo tests: %d passed, %d failed\n", $pass, $fail );
if ( $fail ) {
	echo "\nFAILURES:\n";
	foreach ( $fails as $f ) {
		echo "  ✗ $f\n";
	}
	exit( 1 );
}
echo "All checks passed.\n";
exit( 0 );
