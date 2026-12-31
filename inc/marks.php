<?php
/**
 * Hand-drawn marks: underline, circle, box, highlight, strike, cross and
 * brackets drawn over text in a sketched hand, in the theme colour.
 *
 * Markup is a span the editor or the [mark] shortcode adds:
 *
 *     <span class="tk-hand" data-hand="circle">words</span>
 *
 * assets/js/marks.js draws an SVG beside each mark when it scrolls into view
 * (no animation under reduced motion or with Animate off). Without the
 * script, and in the block editor, a plain CSS version of each mark shows
 * instead (assets/css/marks.css), so the words are never lost.
 *
 * Also used, when switched on, for the Landing design hero headline
 * (rodolfo_hd_hero, Theme Options → Landing design) and for front-page
 * section headings in the Landing design and Newsroom set
 * (rodolfo_hd_headings, Theme Options → Content).
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Mark types and their labels, in menu order. */
function rodolfo_hd_types() {
    return array(
        'underline' => __( 'Underline', 'rodolfo' ),
        'circle'    => __( 'Circle', 'rodolfo' ),
        'box'       => __( 'Box', 'rodolfo' ),
        'highlight' => __( 'Highlight', 'rodolfo' ),
        'strike'    => __( 'Strike through', 'rodolfo' ),
        'cross'     => __( 'Cross out', 'rodolfo' ),
        'bracket'   => __( 'Brackets', 'rodolfo' ),
    );
}

/** A known type, else underline. */
function rodolfo_hd_type( $type ) {
    $type = strtolower( trim( (string) $type ) );
    return array_key_exists( $type, rodolfo_hd_types() ) ? $type : 'underline';
}

/** Wrap already-escaped HTML in a mark. */
function rodolfo_hd_wrap( $html, $type, $tag = 'span' ) {
    $tag = 'em' === $tag ? 'em' : 'span';
    return '<' . $tag . ' class="tk-hand" data-hand="' . esc_attr( rodolfo_hd_type( $type ) ) . '">' . $html . '</' . $tag . '>';
}

/** A section heading's escaped text, marked when Section headings is on. */
function rodolfo_hd_heading( $escaped ) {
    $type = rodolfo_choice( 'rodolfo_hd_headings' );
    return 'off' === $type ? $escaped : rodolfo_hd_wrap( $escaped, $type );
}

/** The hero headline mark type, or '' for the colour style. */
function rodolfo_hd_hero_type() {
    $type = rodolfo_choice( 'rodolfo_hd_hero' );
    return 'colour' === $type ? '' : $type;
}

/** [mark type="circle"]words[/mark] — registered only if no plugin owns [mark]. */
function rodolfo_hd_shortcode( $atts, $content = '' ) {
    $atts = shortcode_atts( array( 'type' => 'underline' ), $atts, 'mark' );
    return rodolfo_hd_wrap( do_shortcode( (string) $content ), $atts['type'] );
}
add_action(
    'init',
    function () {
        if ( ! shortcode_exists( 'mark' ) ) {
            add_shortcode( 'mark', 'rodolfo_hd_shortcode' );
        }
    }
);

/** Whether this request shows any mark. */
function rodolfo_hd_needed() {
    if ( is_singular() ) {
        $post = get_post();
        if ( $post && ( false !== strpos( $post->post_content, 'tk-hand' ) || has_shortcode( $post->post_content, 'mark' ) ) ) {
            return true;
        }
    }
    $hero = '' !== rodolfo_hd_hero_type() && function_exists( 'rodolfo_lx_part' ) && rodolfo_lx_part( 'hero' ) && rodolfo_lp_slider_active();
    if ( $hero ) {
        return true;
    }
    if ( 'off' !== rodolfo_choice( 'rodolfo_hd_headings' ) ) {
        $lx = function_exists( 'rodolfo_lx_part' ) && rodolfo_lx_part( 'front' ) && rodolfo_lp_is_front();
        $nr = function_exists( 'rodolfo_nr_is_front' ) && rodolfo_nr_is_front();
        return $lx || $nr;
    }
    return false;
}

/** Colour and motion classes on <body>. */
function rodolfo_hd_body_class( $classes ) {
    $colour = rodolfo_choice( 'rodolfo_hd_colour' );
    if ( 'accent' !== $colour ) {
        $classes[] = RODOLFO_PREFIX . '-hd-' . $colour;
    }
    if ( '0' === (string) get_option( 'rodolfo_hd_animate', '1' ) ) {
        $classes[] = RODOLFO_PREFIX . '-hd-still';
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_hd_body_class' );

/** The custom colour, or '' unless Custom is chosen and valid. */
function rodolfo_hd_custom_colour() {
    if ( 'custom' !== rodolfo_choice( 'rodolfo_hd_colour' ) ) {
        return '';
    }
    return (string) sanitize_hex_color( (string) get_option( 'rodolfo_hd_c', '' ) );
}

function rodolfo_hd_assets() {
    if ( ! rodolfo_hd_needed() ) {
        return;
    }
    $handle = rodolfo_handle( 'marks' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/marks' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    $custom = rodolfo_hd_custom_colour();
    if ( $custom ) {
        wp_add_inline_style( $handle, ':root{--tk-hd-custom:' . $custom . '}' );
    }
    wp_enqueue_script( $handle, $uri . '/assets/js/marks' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
}
add_action( 'wp_enqueue_scripts', 'rodolfo_hd_assets', 23 );

// ---------------------------------------------------------------------------
// Block editor: a "Hand-drawn mark" control in the text toolbar
// ---------------------------------------------------------------------------

function rodolfo_hd_editor_assets() {
    $handle = rodolfo_handle( 'marks-editor' );
    wp_enqueue_script( $handle, get_template_directory_uri() . '/assets/js/marks-editor' . RODOLFO_ASSET_SUFFIX . '.js', array( 'wp-rich-text', 'wp-block-editor', 'wp-element', 'wp-i18n', 'wp-components' ), RODOLFO_VERSION, true );
    wp_set_script_translations( $handle, 'rodolfo' );
}
add_action( 'enqueue_block_editor_assets', 'rodolfo_hd_editor_assets' );

/** The editor canvas shows the plain CSS version of each mark (it may be an iframe). */
function rodolfo_hd_editor_settings( $settings ) {
    $file = get_template_directory() . '/assets/css/marks' . RODOLFO_ASSET_SUFFIX . '.css';
    $css  = is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions -- local theme file.
    if ( '' === $css ) {
        return $settings;
    }
    $custom = rodolfo_hd_custom_colour();
    $vars   = $custom ? ':root{--tk-hd-custom:' . $custom . '}' : '';
    $colour = rodolfo_choice( 'rodolfo_hd_colour' );
    // The editor has no body class for the colour, so map it onto the mark itself.
    $vars  .= 'ink' === $colour ? '.tk-hand{--tk-hd-c:currentColor}' : ( $custom ? '.tk-hand{--tk-hd-c:var(--tk-hd-custom)}' : '' );
    $settings['styles']   = isset( $settings['styles'] ) && is_array( $settings['styles'] ) ? $settings['styles'] : array();
    $settings['styles'][] = array( 'css' => $css . $vars );
    return $settings;
}
add_filter( 'block_editor_settings_all', 'rodolfo_hd_editor_settings' );

// ---------------------------------------------------------------------------
// Theme Options → Content
// ---------------------------------------------------------------------------

function rodolfo_hd_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    $uri = get_template_directory_uri();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style( rodolfo_handle( 'marks' ), $uri . '/assets/css/marks' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    wp_enqueue_style( rodolfo_handle( 'marks-admin' ), $uri . '/assets/css/marks-admin' . RODOLFO_ASSET_SUFFIX . '.css', array( 'wp-color-picker' ), RODOLFO_VERSION );
    wp_enqueue_script( rodolfo_handle( 'marks' ), $uri . '/assets/js/marks' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
    wp_enqueue_script( rodolfo_handle( 'marks-admin' ), $uri . '/assets/js/marks-admin' . RODOLFO_ASSET_SUFFIX . '.js', array( 'jquery', 'wp-color-picker', rodolfo_handle( 'marks' ) ), RODOLFO_VERSION, true );
    $accent = function_exists( 'rodolfo_accent_vars' ) ? rodolfo_accent_vars() : array();
    wp_add_inline_style( rodolfo_handle( 'marks-admin' ), '.tk-hd-preview{--tk-hd-accent:' . ( isset( $accent['--tk-accent'] ) ? $accent['--tk-accent'] : '#3d54d6' ) . '}' );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_hd_admin_assets' );

/** Content tab fields (called from inc/options-page.php). */
function rodolfo_hd_options_fields() {
    rodolfo_opt_open( __( 'Hand-drawn marks', 'rodolfo' ), __( 'Sketched underlines, circles, boxes, highlights, strike-throughs, crosses and brackets over words in your posts. In the block editor, select text and pick Hand-drawn mark from the toolbar\'s More menu, or write [mark type="circle"]words[/mark]. Marks draw themselves as the reader reaches them.', 'rodolfo' ) );
    $colour = rodolfo_choice( 'rodolfo_hd_colour' );
    echo '<div class="tk-hd-fields">';
    echo '<label class="tk-hd-f"><span>' . esc_html__( 'Colour', 'rodolfo' ) . '</span><select id="rodolfo_hd_colour" name="rodolfo_hd_colour">';
    foreach ( rodolfo_choice_registry()['rodolfo_hd_colour'] as $value => $label ) {
        echo '<option value="' . esc_attr( $value ) . '"' . selected( $colour, $value, false ) . '>' . esc_html( $label ) . '</option>';
    }
    echo '</select></label>';
    echo '<div class="tk-hd-custom"' . ( 'custom' === $colour ? '' : ' hidden' ) . '><input type="text" id="rodolfo_hd_c" name="rodolfo_hd_c" value="' . esc_attr( get_option( 'rodolfo_hd_c', '' ) ) . '" data-default-color="#e11d48" /></div>';
    echo '<label class="tk-hd-check"><input type="checkbox" name="rodolfo_hd_animate" value="1"' . checked( '1', (string) get_option( 'rodolfo_hd_animate', '1' ), false ) . ' /> ' . esc_html__( 'Draw marks in as they scroll into view (never under reduced motion)', 'rodolfo' ) . '</label>';
    echo '</div>';
    echo '<div class="tk-hd-preview" aria-hidden="true"><p>';
    $words = array(
        'underline' => __( 'underline a point', 'rodolfo' ),
        'circle'    => __( 'circle a number', 'rodolfo' ),
        'highlight' => __( 'highlight a phrase', 'rodolfo' ),
        'box'       => __( 'box a term', 'rodolfo' ),
        'strike'    => __( 'strike an old claim', 'rodolfo' ),
        'bracket'   => __( 'bracket an aside', 'rodolfo' ),
    );
    $parts = array();
    foreach ( $words as $type => $text ) {
        $parts[] = rodolfo_hd_wrap( esc_html( $text ), $type );
    }
    /* translators: list of example marks, already marked up */
    echo wp_kses_post( implode( ', ', $parts ) ) . '.';
    echo '</p></div>';
    rodolfo_opt_close();
    rodolfo_opt_select( 'rodolfo_hd_headings', __( 'Section headings', 'rodolfo' ), __( 'A hand-drawn mark under the front-page section titles of the Landing design (Latest, Explore by topic) and the Newsroom set. Off keeps plain headings.', 'rodolfo' ) );
}
