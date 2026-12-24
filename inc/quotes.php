<?php
/**
 * Quote styles: Rodolfo's own blockquote and pull-quote design.
 *
 * Replaces the typography plugin's stock blockquote (grey box, blue bar) in
 * post and page content with one of three looks, set under Theme Options →
 * Content:
 *
 *   rodolfo_quote_style  = rule   a slim colour bar beside larger text (default)
 *                          mark   one hanging quotation mark, no box
 *                          panel  a tinted card; square under Flat cards
 *                          plain  the basic typography default (no CSS loaded)
 *   rodolfo_quote_colour = accent the theme accent (lighter shade in dark mode)
 *                          ink    the text colour, for a monochrome page
 *                          custom rodolfo_quote_c
 *
 * Authors can override the site setting on a single Quote block with the
 * block styles registered here (Rule / Mark / Panel). Pull-quote blocks get a
 * matching centred treatment. Fonts follow the Type style: sans by default,
 * the editorial serif under Editorial. Nothing is downloaded; the CSS lives in
 * assets/css/quotes.css and is skipped in the Landing layout, which has its own
 * quote style.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Whether the quote styles apply to this front-end request. */
function rodolfo_q_active() {
    return ! ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() );
}

/** Body classes: tk-quote-{style} (not for Plain) and tk-qc-{colour}. */
function rodolfo_q_body_class( $classes ) {
    if ( ! rodolfo_q_active() ) {
        return $classes;
    }
    $style = rodolfo_choice( 'rodolfo_quote_style' );
    if ( 'plain' !== $style ) {
        $classes[] = RODOLFO_PREFIX . '-quote-' . $style;
    }
    $classes[] = RODOLFO_PREFIX . '-qc-' . rodolfo_choice( 'rodolfo_quote_colour' );
    return $classes;
}
add_filter( 'body_class', 'rodolfo_q_body_class' );

/** The custom colour, or '' when unset or not selected. */
function rodolfo_q_custom_colour() {
    if ( 'custom' !== rodolfo_choice( 'rodolfo_quote_colour' ) ) {
        return '';
    }
    return (string) sanitize_hex_color( (string) get_option( 'rodolfo_quote_c', '' ) );
}

/**
 * Front-end CSS. Loaded even under Plain so per-block styles still work; Plain
 * only drops the body class, so un-styled quotes keep the typography default.
 */
function rodolfo_q_assets() {
    if ( ! rodolfo_q_active() ) {
        return;
    }
    $handle = rodolfo_handle( 'quotes' );
    wp_enqueue_style(
        $handle,
        get_template_directory_uri() . '/assets/css/quotes' . RODOLFO_ASSET_SUFFIX . '.css',
        array(),
        RODOLFO_VERSION
    );
    $custom = rodolfo_q_custom_colour();
    if ( $custom ) {
        wp_add_inline_style( $handle, ':root{--tk-q-custom:' . $custom . '}' );
    }
}
add_action( 'wp_enqueue_scripts', 'rodolfo_q_assets', 21 );

/** Per-block overrides in the editor's Styles panel for core/quote. */
function rodolfo_q_block_styles() {
    if ( ! function_exists( 'register_block_style' ) ) {
        return;
    }
    $styles = array(
        'rule'  => __( 'Rule', 'rodolfo' ),
        'mark'  => __( 'Mark', 'rodolfo' ),
        'panel' => __( 'Panel', 'rodolfo' ),
    );
    foreach ( $styles as $slug => $label ) {
        register_block_style( 'core/quote', array(
            'name'  => RODOLFO_PREFIX . '-' . $slug,
            'label' => $label,
        ) );
    }
}
add_action( 'init', 'rodolfo_q_block_styles' );

/** Theme Options → Content: colour picker, Custom toggle and the live preview. */
function rodolfo_q_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    $handle = rodolfo_handle( 'quotes-admin' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style( $handle, $uri . '/assets/css/quotes-admin' . RODOLFO_ASSET_SUFFIX . '.css', array( 'wp-color-picker' ), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/quotes-admin' . RODOLFO_ASSET_SUFFIX . '.js', array( 'jquery', 'wp-color-picker' ), RODOLFO_VERSION, true );
    $accent = function_exists( 'rodolfo_accent_vars' ) ? rodolfo_accent_vars() : array();
    wp_add_inline_style( $handle, '.tk-q-preview{--tk-q-accent:' . ( isset( $accent['--tk-accent'] ) ? $accent['--tk-accent'] : '#3d54d6' ) . '}' );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_q_admin_assets' );

/** Theme Options → Content fields (called from inc/options-page.php). */
function rodolfo_q_options_fields() {
    rodolfo_opt_select( 'rodolfo_quote_style', __( 'Quote style', 'rodolfo' ), __( 'How quotations in posts and pages look. Rule and Mark keep the page open; Panel sets the quote on a tinted card that turns square under Flat cards. Authors can pick a different style on any single Quote block. Pull quotes get a matching centred style.', 'rodolfo' ) );
    rodolfo_opt_select( 'rodolfo_quote_colour', __( 'Quote colour', 'rodolfo' ), __( 'Theme accent follows the accent colour (a lighter shade in dark mode). Ink keeps quotes monochrome.', 'rodolfo' ) );
    rodolfo_opt_open( __( 'Custom quote colour', 'rodolfo' ), __( 'Used when Quote colour is Custom.', 'rodolfo' ) );
    echo '<div class="tk-field tk-q-custom"><input type="text" class="tk-q-color" id="rodolfo_quote_c" name="rodolfo_quote_c" value="' . esc_attr( get_option( 'rodolfo_quote_c', '' ) ) . '" data-default-color="#3d54d6" /></div>';
    echo '<div class="tk-q-preview" aria-hidden="true">'
        . '<blockquote class="tk-q-sample"><p>' . esc_html__( 'A quotation set in the style above, so you can judge it before saving.', 'rodolfo' ) . '</p><cite>' . esc_html__( 'Author name', 'rodolfo' ) . '</cite></blockquote>'
        . '</div>';
    rodolfo_opt_close();
}
