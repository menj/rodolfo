<?php
/**
 * Landing layout: an iGaming-style skin that can be switched on from
 * Theme Options → Landing.
 *
 * When Site layout is "Landing":
 *   - the site renders in a dark casino skin built from one of four colour
 *     schemes (CSS variables, so a custom CTA colour can override the preset);
 *   - the header drops search/tags/RSS/theme toggle and shows two call-to-action
 *     buttons (for example Log in / Join now);
 *   - a full-width image slider can sit under the header (front page or all
 *     pages);
 *   - an 18+ / play-responsibly notice is added to the footer.
 *
 * Content pieces (work in either layout):
 *   [cta_buttons][cta url="…"]Label[/cta][/cta_buttons]   row of large buttons
 *   [panel style="accent|muted|gold" title="…"]…[/panel]   coloured content box
 *   [tiles columns="4"][tile image="…" url="…" title="…" badge="Hot"][/tiles]
 *                                                         game-tile grid
 *
 * Links pointing off-site from the header, buttons and tiles are marked
 * rel="sponsored nofollow" unless that option is switched off.
 *
 * Assets: assets/css/landing.min.css (only on landing views or where a landing
 * shortcode is used) and assets/js/slider.min.js (only where the slider shows).
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/* ---- State ------------------------------------------------------------- */

/** Is the Landing layout switched on? */
function rodolfo_is_landing() {
    return 'landing' === rodolfo_choice( 'rodolfo_site_layout' );
}

/** Labels for the scheme tokens, in display order. */
function rodolfo_lp_tokens() {
    return array(
        'bg'      => __( 'Page background', 'rodolfo' ),
        'surface' => __( 'Cards and panels', 'rodolfo' ),
        'line'    => __( 'Borders', 'rodolfo' ),
        'text'    => __( 'Text', 'rodolfo' ),
        'muted'   => __( 'Secondary text', 'rodolfo' ),
        'cta'     => __( 'Buttons', 'rodolfo' ),
        'glow'    => __( 'Glow and accent panels', 'rodolfo' ),
    );
}

/** Colour presets: page background, card surface, hairlines, text, muted text, CTA, glow. */
function rodolfo_lp_schemes() {
    return array(
        'midnight' => array( 'bg' => '#0a0e1a', 'surface' => '#121829', 'line' => '#232c45', 'text' => '#e8ebf4', 'muted' => '#98a2bd', 'cta' => '#f5b301', 'glow' => '#7c5cff' ),
        'emerald'  => array( 'bg' => '#05130e', 'surface' => '#0c2119', 'line' => '#1a3b2d', 'text' => '#e6f2ec', 'muted' => '#93b3a4', 'cta' => '#e8b923', 'glow' => '#10b981' ),
        'crimson'  => array( 'bg' => '#13070b', 'surface' => '#211017', 'line' => '#3d1a27', 'text' => '#f4e8ec', 'muted' => '#bf98a5', 'cta' => '#ffc531', 'glow' => '#ef4444' ),
        'royal'    => array( 'bg' => '#090d29', 'surface' => '#111842', 'line' => '#252f6a', 'text' => '#e8ebfb', 'muted' => '#9aa3d6', 'cta' => '#ff8a00', 'glow' => '#3b82f6' ),
        // Light: white page and header, grey nav, orange call to action, blue links/accents.
        'light'    => array( 'bg' => '#ffffff', 'surface' => '#ffffff', 'line' => '#e5e7eb', 'text' => '#1f2937', 'muted' => '#4a4a4a', 'cta' => '#f28b00', 'glow' => '#0d5390' ),
    );
}

/** Black or white, whichever reads better on $hex (WCAG relative luminance). */
function rodolfo_lp_ink( $hex ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( ! preg_match( '/^[0-9a-f]{6}$/i', $hex ) ) {
        return '#111111';
    }
    $lum = 0;
    foreach ( array( 0.2126, 0.7152, 0.0722 ) as $i => $weight ) {
        $c    = hexdec( substr( $hex, $i * 2, 2 ) ) / 255;
        $c    = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
        $lum += $weight * $c;
    }
    // Contrast against black (lum + .05) / .05 vs. against white 1.05 / (lum + .05).
    return ( $lum + 0.05 ) / 0.05 >= 1.05 / ( $lum + 0.05 ) ? '#111111' : '#ffffff';
}

/** The landing CSS variables for the active scheme and CTA override. */
function rodolfo_lp_vars() {
    $schemes = rodolfo_lp_schemes();
    $choice  = rodolfo_choice( 'rodolfo_lp_scheme' );
    $scheme  = isset( $schemes[ $choice ] ) ? $schemes[ $choice ] : $schemes['midnight'];
    if ( 'custom' === $choice ) {
        // Custom starts from Midnight Gold; every colour picked replaces one token.
        foreach ( array_keys( $scheme ) as $token ) {
            $hex = sanitize_hex_color( (string) get_option( 'rodolfo_lp_c_' . $token, '' ) );
            if ( $hex ) {
                $scheme[ $token ] = $hex;
            }
        }
    }
    $cta     = sanitize_hex_color( (string) get_option( 'rodolfo_lp_cta_color', '' ) );
    if ( $cta ) {
        $scheme['cta'] = $cta;
    }
    $vars = array();
    foreach ( $scheme as $key => $value ) {
        $vars[ '--tk-lp-' . $key ] = $value;
    }
    $vars['--tk-lp-cta-ink'] = rodolfo_lp_ink( $scheme['cta'] );
    $vars['--tk-lp-cta-hi']  = function_exists( 'rodolfo_accent_mix' ) ? rodolfo_accent_mix( $scheme['cta'], 0.25 ) : $scheme['cta'];
    $vars['--tk-lp-cta-lo']  = function_exists( 'rodolfo_accent_mix' ) ? rodolfo_accent_mix( $scheme['cta'], -0.18 ) : $scheme['cta'];
    return $vars;
}

/** Landing-only dimensions and colours; defaults preserve existing layouts. */
function rodolfo_lp_nav_number( $key, $default, $min, $max ) {
    $value = rodolfo_sanitize_lp_optional_number( get_option( 'rodolfo_lp_' . $key, '' ) );
    return '' === $value ? $default : max( $min, min( $max, (int) $value ) );
}

function rodolfo_lp_navigation_vars() {
    $vars = array();
    $align = array( 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' );
    $vars['--tk-lp-nav-align'] = $align[ rodolfo_choice( 'rodolfo_lp_nav_align' ) ];
    $max = rodolfo_lp_nav_number( 'nav_max_width', 0, 0, 2400 );
    if ( 'full' === rodolfo_choice( 'rodolfo_lp_nav_width_mode' ) ) {
        $vars['--tk-lp-nav-width'] = '100%';
    } elseif ( $max > 0 ) {
        $vars['--tk-lp-nav-width'] = max( 640, $max ) . 'px';
    }
    foreach ( array( 'bg', 'text' ) as $key ) {
        $color = sanitize_hex_color( (string) get_option( 'rodolfo_lp_nav_' . $key, '' ) );
        if ( $color ) {
            $vars['--tk-lp-nav-' . $key] = $color;
        }
    }
    $radius = rodolfo_lp_nav_number( 'header_radius', null, 0, 999 );
    if ( null !== $radius ) {
        $vars['--tk-lp-header-radius'] = $radius . 'px';
    }
    $vars['--tk-lp-home-width'] = rodolfo_lp_nav_number( 'home_width', 765, 240, 2400 ) . 'px';
    $vars['--tk-lp-home-gap'] = rodolfo_lp_nav_number( 'home_gap', 24, 0, 64 ) . 'px';
    $vars['--tk-lp-home-radius'] = rodolfo_lp_nav_number( 'home_radius', 8, 0, 999 ) . 'px';
    foreach ( array( 'header' => 2, 'home' => 4 ) as $context => $count ) {
        for ( $i = 1; $i <= $count; $i++ ) {
            $key = 'header' === $context ? "rodolfo_lp_btn{$i}_color" : "rodolfo_lp_home_btn{$i}_color";
            $color = sanitize_hex_color( (string) get_option( $key, '' ) );
            if ( $color ) {
                $vars[ "--tk-lp-{$context}-{$i}-bg" ] = $color;
                $vars[ "--tk-lp-{$context}-{$i}-ink" ] = rodolfo_lp_ink( $color );
            }
        }
    }
    return $vars;
}

/** rel for a link: sponsored + nofollow when it leaves the site and the option is on. */
function rodolfo_lp_rel( $url ) {
    $host = wp_parse_url( (string) $url, PHP_URL_HOST );
    $home = wp_parse_url( home_url(), PHP_URL_HOST );
    if ( ! $host || ( $home && strtolower( $host ) === strtolower( $home ) ) ) {
        return '';
    }
    return '0' === get_option( 'rodolfo_lp_sponsored', '1' ) ? 'noopener' : 'sponsored nofollow noopener';
}

/** ' rel="…"' or ''. */
function rodolfo_lp_rel_attr( $url ) {
    $rel = rodolfo_lp_rel( $url );
    return $rel ? ' rel="' . esc_attr( $rel ) . '"' : '';
}

/** Configured slides: array of array( n, img, id, url, alt ); n is the slide's option number (1–4). */
function rodolfo_lp_slides() {
    $slides = array();
    for ( $i = 1; $i <= 4; $i++ ) {
        $img = (string) get_option( "rodolfo_lp_slide_{$i}_img", '' );
        if ( '' === $img ) {
            continue;
        }
        $slides[] = array(
            'n'   => $i,
            'img' => $img,
            'id'  => absint( get_option( "rodolfo_lp_slide_{$i}_id", 0 ) ),
            'url' => (string) get_option( "rodolfo_lp_slide_{$i}_url", '' ),
            'alt' => (string) get_option( "rodolfo_lp_slide_{$i}_alt", '' ),
        );
    }
    // No slides saved: show the banners shipped with the theme, straight from
    // its folder, so the slider works with no import step. Switch the slider
    // off with Theme Options → Landing → Slider → Off (or the filter).
    if ( ! $slides && apply_filters( 'rodolfo_lp_default_slides', true ) ) {
        $base = get_template_directory_uri() . '/assets/img/landing/';
        $n = 0;
        foreach ( array( 'vegas-strip' => 'Neon casino strip at night', 'slot-floor' => 'Casino floor with slot machines', 'poker-table' => 'Poker table with chips and cards', 'craps-table' => 'Players around a casino table' ) as $file => $alt ) {
            $slides[] = array( 'n' => ++$n, 'img' => $base . $file . '.webp', 'id' => 0, 'url' => '', 'alt' => $alt );
        }
    }
    return $slides;
}

/**
 * <img> for one slide. A Media Library image (chosen with the picker) gets
 * width/height and a srcset sized to the viewport; a pasted URL, or an ID
 * whose file has since been deleted, falls back to a plain <img>.
 */
function rodolfo_lp_slide_img( array $s, $first ) {
    $attr = array(
        'alt'      => $s['alt'],
        'decoding' => 'async',
        'sizes'    => '100vw',
    );
    if ( $first ) {
        $attr['fetchpriority'] = 'high';
        $attr['loading']       = false;
    } else {
        $attr['loading'] = 'lazy';
    }
    if ( ! empty( $s['id'] ) && function_exists( 'wp_get_attachment_image' ) ) {
        $html = wp_get_attachment_image( $s['id'], 'full', false, $attr );
        if ( $html ) {
            return $html;
        }
    }
    return '<img src="' . esc_url( $s['img'] ) . '" alt="' . esc_attr( $s['alt'] ) . '" decoding="async"'
        . ( $first ? ' fetchpriority="high"' : ' loading="lazy"' ) . ' />';
}

/** Does the slider render on this view? */
function rodolfo_lp_slider_active() {
    if ( ! rodolfo_is_landing() || ! rodolfo_lp_slides() ) {
        return false;
    }
    $scope = rodolfo_choice( 'rodolfo_lp_slider_scope' );
    return 'all' === $scope || ( 'front' === $scope && is_front_page() );
}

/** Shortcode tags this module owns. */
function rodolfo_lp_shortcodes() {
    return array( 'cta_buttons', 'cta', 'panel', 'tiles', 'tile' );
}

/** Does the current singular content use a landing shortcode? */
function rodolfo_lp_content_uses_shortcodes() {
    if ( ! is_singular() ) {
        return false;
    }
    $post = get_post();
    if ( ! $post ) {
        return false;
    }
    foreach ( array( 'cta_buttons', 'panel', 'tiles' ) as $tag ) {
        if ( has_shortcode( $post->post_content, $tag ) ) {
            return true;
        }
    }
    return false;
}

/* ---- Wiring ------------------------------------------------------------ */

/** Assets, loaded only where they are used. */
function rodolfo_lp_assets() {
    $landing = rodolfo_is_landing();
    if ( $landing || rodolfo_lp_content_uses_shortcodes() ) {
        $handle = rodolfo_handle( 'landing' );
        wp_enqueue_style(
            $handle,
            get_template_directory_uri() . '/assets/css/landing' . RODOLFO_ASSET_SUFFIX . '.css',
            array( rodolfo_handle( 'theme' ) ),
            RODOLFO_VERSION
        );
        $css = ':root{';
        foreach ( array_merge( rodolfo_lp_vars(), rodolfo_lp_navigation_vars() ) as $var => $value ) {
            $css .= $var . ':' . $value . ';';
        }
        wp_add_inline_style( $handle, $css . '}' );
    }
    if ( rodolfo_lp_slider_active() ) {
        wp_enqueue_script(
            rodolfo_handle( 'slider' ),
            get_template_directory_uri() . '/assets/js/slider' . RODOLFO_ASSET_SUFFIX . '.js',
            array(),
            RODOLFO_VERSION,
            array( 'in_footer' => true, 'strategy' => 'defer' )
        );
    }
}
add_action( 'wp_enqueue_scripts', 'rodolfo_lp_assets', 25 );

/** <html data-skin="landing">: the dark-mode boot script keeps .dark on for it. */
function rodolfo_lp_html_attr( $output ) {
    if ( ! rodolfo_is_landing() || is_admin() ) {
        return $output;
    }
    $vars  = rodolfo_lp_vars();
    // A scheme whose page colour wants dark text is a light tone: the skin then
    // keeps the .dark class off and uses the light rules in landing.css.
    $tone  = '#111111' === rodolfo_lp_ink( $vars['--tk-lp-bg'] ) ? 'light' : 'dark';
    return $output . ' data-skin="landing" data-lp-tone="' . $tone . '"';
}
add_filter( 'language_attributes', 'rodolfo_lp_html_attr' );

function rodolfo_lp_body_class( $classes ) {
    if ( rodolfo_is_landing() ) {
        $classes[] = RODOLFO_PREFIX . '-landing';
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_lp_body_class' );

/**
 * Theme Options → Landing helpers: the Media Library picker for slide images
 * and WordPress's colour picker for the scheme colours. wp_enqueue_media()
 * and wp-color-picker are core; assets/js/landing-admin.js only wires them
 * to the fields.
 */
function rodolfo_lp_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    wp_enqueue_media();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style(
        rodolfo_handle( 'landing-admin' ),
        get_template_directory_uri() . '/assets/css/landing-admin' . RODOLFO_ASSET_SUFFIX . '.css',
        array( 'wp-color-picker' ),
        RODOLFO_VERSION
    );
    wp_enqueue_script(
        rodolfo_handle( 'landing-admin' ),
        get_template_directory_uri() . '/assets/js/landing-admin' . RODOLFO_ASSET_SUFFIX . '.js',
        array( 'jquery', 'wp-color-picker', 'media-editor' ),
        RODOLFO_VERSION,
        true
    );
    wp_localize_script( rodolfo_handle( 'landing-admin' ), 'tkLandingL10n', array(
        'title'  => __( 'Choose a slide image', 'rodolfo' ),
        'button' => __( 'Use this image', 'rodolfo' ),
    ) );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_lp_admin_assets' );

/* ---- Template parts ---------------------------------------------------- */

/** Resolve a header/home CTA destination without changing the stored per-button URL.
 * Shared mode is opt-in. An explicit per-button override keeps its original link.
 * An empty shared destination hides inherited buttons rather than guessing a URL.
 */
function rodolfo_lp_cta_destination( $option_prefix ) {
    if ( get_option( 'rodolfo_lp_cta_shared_enabled' ) && ! get_option( $option_prefix . '_override' ) ) {
        return rodolfo_sanitize_lp_cta_destination( get_option( 'rodolfo_lp_cta_destination', '' ) );
    }
    return trim( (string) get_option( $option_prefix . '_url', '' ) );
}

/** Existing header buttons and independent homepage actions use one renderer. */
function rodolfo_lp_header_buttons( $context = 'bar' ) {
    if ( ! rodolfo_is_landing() ) {
        return;
    }
    $home = 'home' === $context;
    if ( $home ) {
        if ( ! rodolfo_lp_is_front() || '0' === (string) get_option( 'rodolfo_lp_home_actions', '1' ) ) {
            return;
        }
    } else {
        $scope = rodolfo_choice( 'rodolfo_lp_header_scope' );
        if ( 'off' === $scope || ( 'front' === $scope && ! is_front_page() ) ) {
            return;
        }
    }
    $custom = $home && 'custom' === rodolfo_choice( 'rodolfo_lp_home_source' );
    $prefix = $custom ? 'rodolfo_lp_home_btn' : 'rodolfo_lp_btn';
    $count = $custom ? 4 : 2;
    $out = '';
    for ( $i = 1; $i <= $count; $i++ ) {
        $label = trim( (string) get_option( $prefix . $i . '_label', '' ) );
        $raw_url = rodolfo_lp_cta_destination( $prefix . $i );
        $url = esc_url( $raw_url, array( 'http', 'https' ) );
        if ( '' === $label || '' === $url ) {
            continue;
        }
        $style = ! $home && 1 === $i ? 'ghost' : 'cta';
        $key = $custom ? 'home' : 'header';
        $out .= '<a class="tk-lp-btn tk-lp-btn--' . esc_attr( $style ) . ' tk-lp-action-' . esc_attr( $key ) . '-' . (int) $i . '" href="' . $url . '"' . rodolfo_lp_rel_attr( $raw_url ) . '>' . esc_html( $label ) . '</a>';
    }
    if ( '' !== $out ) {
        $mobile = $home ? ' tk-lp-home-mobile-' . rodolfo_choice( 'rodolfo_lp_home_mobile' ) : '';
        echo '<div class="tk-lp-actions tk-lp-actions--' . esc_attr( $context . $mobile ) . '">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
    }
}

/** Full-width image slider under the header. */
function rodolfo_lp_slider() {
    if ( ! rodolfo_lp_slider_active() ) {
        return;
    }
    if ( function_exists( 'rodolfo_lx_part' ) && rodolfo_lx_part( 'hero' ) ) {
        rodolfo_lx_hero(); // Landing design hero (inc/lobby.php).
        return;
    }
    $slides   = rodolfo_lp_slides();
    $count    = count( $slides );
    $interval = (int) get_option( 'rodolfo_lp_slider_interval', 6 );
    ?>
    <section class="tk-hero" aria-roledescription="<?php esc_attr_e( 'carousel', 'rodolfo' ); ?>" aria-label="<?php esc_attr_e( 'Featured', 'rodolfo' ); ?>" data-interval="<?php echo (int) $interval; ?>">
        <div class="tk-hero-track" tabindex="0">
            <?php foreach ( $slides as $i => $s ) :
                $img = rodolfo_lp_slide_img( $s, 0 === $i );
                ?>
                <div class="tk-hero-slide" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'rodolfo' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total */ __( '%1$d of %2$d', 'rodolfo' ), $i + 1, $count ) ); ?>">
                    <?php if ( '' !== $s['url'] ) : ?>
                        <a href="<?php echo esc_url( $s['url'] ); ?>"<?php echo rodolfo_lp_rel_attr( $s['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></a>
                    <?php else : ?>
                        <?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ( $count > 1 ) : ?>
            <button type="button" class="tk-hero-nav tk-hero-prev" aria-label="<?php esc_attr_e( 'Previous slide', 'rodolfo' ); ?>">&#8249;</button>
            <button type="button" class="tk-hero-nav tk-hero-next" aria-label="<?php esc_attr_e( 'Next slide', 'rodolfo' ); ?>">&#8250;</button>
            <div class="tk-hero-dots">
                <?php for ( $i = 0; $i < $count; $i++ ) : ?>
                    <button type="button" class="tk-hero-dot" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: slide number */ __( 'Go to slide %d', 'rodolfo' ), $i + 1 ) ); ?>"<?php echo 0 === $i ? ' aria-current="true"' : ''; ?>></button>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

/** 18+ / play-responsibly strip at the foot of the page. */
function rodolfo_lp_rg_notice() {
    if ( ! rodolfo_is_landing() || '0' === get_option( 'rodolfo_lp_rg_enabled', '1' ) ) {
        return;
    }
    $text = trim( (string) get_option( 'rodolfo_lp_rg_text', '' ) );
    $text = '' !== $text ? $text : __( 'Gambling can be addictive. Play responsibly. Only for players aged 18 and over.', 'rodolfo' );
    $url  = (string) get_option( 'rodolfo_lp_rg_url', '' );
    ?>
    <div class="tk-lp-rg" role="note">
        <span class="tk-lp-rg-age" aria-hidden="true">18+</span>
        <span class="tk-lp-rg-text"><?php echo esc_html( $text ); ?></span>
        <?php if ( '' !== $url ) : ?>
            <a class="tk-lp-rg-link" href="<?php echo esc_url( $url ); ?>" rel="noopener" target="_blank"><?php esc_html_e( 'Get help', 'rodolfo' ); ?></a>
        <?php endif; ?>
    </div>
    <?php
}

/* ---- Shortcodes -------------------------------------------------------- */

/**
 * Clean what wpautop leaves inside a container shortcode. $flat (buttons,
 * tiles: shortcodes only) drops every <p>/<br>; otherwise (panel: prose) only
 * the unbalanced </p> at the start and <p> at the end are trimmed.
 */
function rodolfo_lp_unautop( $content, $flat = false ) {
    $content = (string) $content;
    if ( $flat ) {
        return trim( preg_replace( '#</?p\b[^>]*>|<br\s*/?>#i', '', $content ) );
    }
    return trim( preg_replace( array( '#^\s*</p>#i', '#<p>\s*$#i' ), '', $content ) );
}

function rodolfo_lp_cta_buttons_shortcode( $atts, $content = '' ) {
    $atts = shortcode_atts( array( 'align' => 'center' ), $atts, 'cta_buttons' );
    $align = in_array( $atts['align'], array( 'left', 'center', 'right' ), true ) ? $atts['align'] : 'center';
    return '<div class="tk-lp-buttons tk-lp-buttons--' . esc_attr( $align ) . '">' . do_shortcode( rodolfo_lp_unautop( $content, true ) ) . '</div>';
}

function rodolfo_lp_cta_shortcode( $atts, $content = '' ) {
    $atts  = shortcode_atts( array( 'url' => '', 'style' => 'cta', 'destination' => 'individual' ), $atts, 'cta' );
    $label = trim( wp_strip_all_tags( (string) $content ) );
    $raw_url = 'shared' === $atts['destination'] ? rodolfo_sanitize_lp_cta_destination( get_option( 'rodolfo_lp_cta_destination', '' ) ) : trim( $atts['url'] );
    $url = esc_url( $raw_url, array( 'http', 'https' ) );
    if ( '' === $label || '' === $url ) {
        return '';
    }
    $style = in_array( $atts['style'], array( 'cta', 'ghost' ), true ) ? $atts['style'] : 'cta';
    return '<a class="tk-lp-btn tk-lp-btn--' . esc_attr( $style ) . ' tk-lp-btn--lg" href="' . $url . '"' . rodolfo_lp_rel_attr( $raw_url ) . '>' . esc_html( $label ) . '</a>';
}

function rodolfo_lp_panel_shortcode( $atts, $content = '' ) {
    $atts  = shortcode_atts( array( 'style' => 'accent', 'title' => '' ), $atts, 'panel' );
    $style = in_array( $atts['style'], array( 'accent', 'muted', 'gold' ), true ) ? $atts['style'] : 'accent';
    $title = '' !== trim( $atts['title'] ) ? '<p class="tk-lp-panel-title">' . esc_html( $atts['title'] ) . '</p>' : '';
    return '<div class="tk-lp-panel tk-lp-panel--' . esc_attr( $style ) . '">' . $title . do_shortcode( rodolfo_lp_unautop( $content ) ) . '</div>';
}

function rodolfo_lp_tiles_shortcode( $atts, $content = '' ) {
    $atts = shortcode_atts( array( 'columns' => '4' ), $atts, 'tiles' );
    $cols = max( 2, min( 6, (int) $atts['columns'] ) );
    return '<div class="tk-lp-tiles tk-lp-cols-' . (int) $cols . '">' . do_shortcode( rodolfo_lp_unautop( $content, true ) ) . '</div>';
}

function rodolfo_lp_tile_shortcode( $atts ) {
    $atts = shortcode_atts( array( 'image' => '', 'url' => '', 'title' => '', 'badge' => '', 'cta' => __( 'Play', 'rodolfo' ) ), $atts, 'tile' );
    if ( '' === trim( $atts['image'] ) ) {
        return '';
    }
    $inner = '<img src="' . esc_url( $atts['image'] ) . '" alt="' . esc_attr( $atts['title'] ) . '" loading="lazy" decoding="async" />'
        . ( '' !== trim( $atts['badge'] ) ? '<span class="tk-lp-tile-badge">' . esc_html( $atts['badge'] ) . '</span>' : '' )
        . ( '' !== trim( $atts['title'] ) ? '<span class="tk-lp-tile-title">' . esc_html( $atts['title'] ) . '</span>' : '' );
    if ( '' !== trim( $atts['url'] ) ) {
        $inner .= '<span class="tk-lp-tile-cta" aria-hidden="true">' . esc_html( $atts['cta'] ) . '</span>';
        return '<a class="tk-lp-tile" href="' . esc_url( $atts['url'] ) . '"' . rodolfo_lp_rel_attr( $atts['url'] ) . '>' . $inner . '</a>';
    }
    return '<div class="tk-lp-tile">' . $inner . '</div>';
}

add_shortcode( 'cta_buttons', 'rodolfo_lp_cta_buttons_shortcode' );
add_shortcode( 'cta', 'rodolfo_lp_cta_shortcode' );
add_shortcode( 'panel', 'rodolfo_lp_panel_shortcode' );
add_shortcode( 'tiles', 'rodolfo_lp_tiles_shortcode' );
add_shortcode( 'tile', 'rodolfo_lp_tile_shortcode' );

/**
 * Landing front page, laid out like a classic affiliate landing page: under the
 * slider come two wide link buttons and a centred title, then a single column
 * of articles grouped under their category headings.
 *
 * rodolfo_lp_front_intro() prints the buttons and title; rodolfo_lp_front_posts()
 * prints the article sections. page.php calls both on the front page only.
 * Turn the sections off with add_filter( 'rodolfo_lp_front_posts', '__return_zero' );
 * return another number to change how many posts show (default 9).
 */
function rodolfo_lp_is_front() {
    return rodolfo_is_landing() && is_front_page() && ( is_page() || ( is_home() && ! is_paged() ) );
}

function rodolfo_lp_front_intro() {
    if ( ! rodolfo_lp_is_front() ) {
        return;
    }
    if ( function_exists( 'rodolfo_lx_part' ) && rodolfo_lx_part( 'front' ) ) {
        return; // The Landing design front page prints its own heading (inc/lobby.php).
    }
    echo '<div class="tk-lp-home tk-lp-home--intro">';
    rodolfo_lp_header_buttons( 'home' );
    echo '<h1 class="tk-lp-home-title">' . esc_html( get_bloginfo( 'name' ) ) . '</h1>';
    $tag = trim( (string) get_bloginfo( 'description' ) );
    if ( '' !== $tag ) {
        echo '<p class="tk-lp-home-lead">' . esc_html( $tag ) . '</p>';
    }
    echo '</div>';
}

/** One article row: thumbnail left, title, short excerpt, date. */
function rodolfo_lp_front_row( $id ) {
    $url = get_permalink( $id );
    echo '<article class="tk-lp-row">';
    if ( has_post_thumbnail( $id ) ) {
        echo '<a class="tk-lp-row-img" href="' . esc_url( $url ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( $id, 'medium_large', array( 'loading' => 'lazy', 'alt' => '' ) ) . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput -- core markup.
    }
    echo '<div class="tk-lp-row-body"><h3><a href="' . esc_url( $url ) . '">' . esc_html( get_the_title( $id ) ) . '</a></h3>';
    echo '<p class="tk-excerpt">' . rodolfo_link_excerpt( $id, 28 ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput -- sanitised inline HTML.
    echo '<time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( get_the_date( '', $id ) ) . '</time></div></article>';
}

function rodolfo_lp_front_posts() {
    if ( ! rodolfo_lp_is_front() ) {
        return false;
    }
    if ( function_exists( 'rodolfo_lx_part' ) && rodolfo_lx_part( 'front' ) ) {
        return rodolfo_lx_front(); // Landing design front page (inc/lobby.php).
    }
    $count = (int) apply_filters( 'rodolfo_lp_front_posts', 9 );
    if ( $count < 1 ) {
        return false;
    }
    $count = min( 24, $count );
    $cats  = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true, 'number' => 4, 'parent' => 0 ) );
    $out   = '';
    $shown = 0;
    $seen  = array();
    ob_start();
    if ( count( $cats ) >= 2 ) {
        $per = max( 1, (int) ceil( $count / count( $cats ) ) );
        foreach ( $cats as $cat ) {
            // A post in several categories shows once, under the first.
            $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => $per, 'cat' => $cat->term_id, 'post__not_in' => $seen, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
            if ( ! $ids ) {
                continue;
            }
            echo '<h2 class="tk-lp-home-h2"><a href="' . esc_url( get_category_link( $cat->term_id ) ) . '">' . esc_html( $cat->name ) . '</a></h2>';
            foreach ( $ids as $id ) {
                rodolfo_lp_front_row( $id );
                $seen[] = $id;
                $shown++;
            }
        }
    }
    if ( ! $shown ) {
        $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => $count, 'no_found_rows' => true, 'ignore_sticky_posts' => true ) );
        if ( $ids ) {
            echo '<h2 class="tk-lp-home-h2">' . esc_html__( 'Latest posts', 'rodolfo' ) . '</h2>';
            foreach ( $ids as $id ) {
                rodolfo_lp_front_row( $id );
                $shown++;
            }
        }
    }
    $out = ob_get_clean();
    if ( ! $shown ) {
        return false;
    }
    echo '<div class="tk-lp-home tk-lp-home--posts">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
    return true;
}
