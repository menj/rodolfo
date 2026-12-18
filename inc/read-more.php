<?php
/**
 * Read-more fold: long single posts are folded behind a fade and a
 * "Read Full Article" button.
 *
 * Ported from the Read More Gate 1.1.0 module by the same author and fitted
 * to the theme's conventions: options live in Theme Options → Read more
 * (rodolfo_rm_*), assets are files under assets/css and assets/js, and there
 * is no inline script of its own.
 *
 * How it works:
 *   1. A late the_content filter (priority 10000, after the endmark at 9999)
 *      appends a small .tk-rm-gate element holding the button. Footnotes,
 *      the endmark and anything else appended earlier sit inside the fold.
 *   2. <html> gets data-rm="all" or data-rm="<breakpoint>". The dark-mode
 *      boot script in header.php turns that into .tk-rm-on before the first
 *      paint, so the fold appears without a layout shift.
 *   3. CSS finds the content container with :has(> .tk-rm-gate) and limits
 *      its height. No wrapper element is added around the article.
 *   4. assets/js/read-more.js opens the fold on the button, on keyboard focus
 *      below the fold, and on links to anchors inside it (footnotes, TOC).
 *
 * The full article is always in the HTML for every visitor and crawler; no
 * user agent or IP is ever checked. Without JavaScript, without :has()
 * support, and in print, the article shows in full. The gate carries
 * data-nosnippet. Do not add paywall structured data: the article is free.
 *
 * Filters:
 *   rodolfo_rm_applies( bool $applies, WP_Post $post )  final say per post.
 *   rodolfo_rm_content_priority( int 10000 )            the_content priority.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** The six colour tokens: option suffix => CSS variable suffix. */
function rodolfo_rm_tokens() {
    return array(
        'fade'       => __( 'Fade (page background)', 'rodolfo' ),
        'bg'         => __( 'Button background', 'rodolfo' ),
        'text'       => __( 'Button text', 'rodolfo' ),
        'border'     => __( 'Button border', 'rodolfo' ),
        'hover_bg'   => __( 'Hover background', 'rodolfo' ),
        'hover_text' => __( 'Hover text', 'rodolfo' ),
    );
}

/** Preset colour schemes (Custom reads rodolfo_rm_c_*, falling back to Light). */
function rodolfo_rm_schemes() {
    $light = array( 'fade' => '#ffffff', 'bg' => '#ffffff', 'text' => '#111111', 'border' => '#111111', 'hover_bg' => '#111111', 'hover_text' => '#ffffff' );
    return array(
        // Automatic: neutral until the script reads the real colours around the article.
        'auto'   => $light,
        // Theme accent: fade matched like Automatic, button in the Customizer accent.
        'accent' => array( 'fade' => '#ffffff', 'bg' => 'var(--tk-accent, #2563eb)', 'text' => '#ffffff', 'border' => 'var(--tk-accent, #2563eb)', 'hover_bg' => 'var(--tk-accent-700, #1d4ed8)', 'hover_text' => '#ffffff' ),
        'light'  => $light,
        'dark'   => array( 'fade' => '#121212', 'bg' => '#121212', 'text' => '#f2f2f2', 'border' => '#f2f2f2', 'hover_bg' => '#f2f2f2', 'hover_text' => '#121212' ),
    );
}

/** Resolved colours for the active scheme. */
function rodolfo_rm_colours() {
    $schemes = rodolfo_rm_schemes();
    $scheme  = rodolfo_choice( 'rodolfo_rm_scheme' );
    if ( 'custom' !== $scheme ) {
        return $schemes[ $scheme ];
    }
    $out = array();
    foreach ( $schemes['light'] as $key => $fallback ) {
        $hex         = sanitize_hex_color( (string) get_option( 'rodolfo_rm_c_' . $key, '' ) );
        $out[ $key ] = $hex ? $hex : $fallback;
    }
    return $out;
}

/** Saved number, or its default when unsaved. */
function rodolfo_rm_number( $key ) {
    $defaults = array( 'breakpoint' => 782, 'height' => 600, 'min_words' => 350, 'fade_height' => 160, 'radius' => 4 );
    $value    = get_option( 'rodolfo_rm_' . $key, '' );
    return '' === $value || false === $value ? $defaults[ $key ] : (int) $value;
}

/** Post types the fold applies to (default: posts). */
function rodolfo_rm_post_types() {
    $types = get_option( 'rodolfo_rm_post_types', false );
    return false === $types ? array( 'post' ) : array_filter( (array) $types, 'is_string' );
}

/** Words in post content; splits on whitespace so Malay, Arabic and others count correctly. */
function rodolfo_rm_word_count( $content ) {
    $words = preg_split( '/\s+/u', wp_strip_all_tags( strip_shortcodes( (string) $content ) ), -1, PREG_SPLIT_NO_EMPTY );
    return is_array( $words ) ? count( $words ) : 0;
}

/** Whether the fold applies to the current request (cached). */
function rodolfo_rm_applies() {
    static $applies = null;
    if ( null !== $applies ) {
        return $applies;
    }
    if ( is_admin() || ! did_action( 'wp' ) ) {
        return false;
    }
    $applies = false;
    // The standalone Read More Gate plugin is active: let it run alone, never two gates.
    if ( class_exists( 'MENJ_Read_More' ) ) {
        return $applies;
    }
    $types   = rodolfo_rm_post_types();
    if ( ! get_option( 'rodolfo_rm_enabled' ) || ! $types || is_feed() || is_preview() || ! is_singular( $types ) ) {
        return $applies;
    }
    if ( get_option( 'rodolfo_rm_skip_logged_in' ) && is_user_logged_in() ) {
        return $applies;
    }
    $post = get_queried_object();
    if ( ! $post instanceof WP_Post || post_password_required( $post ) ) {
        return $applies;
    }
    if ( in_array( (int) $post->ID, rodolfo_sanitize_id_list( get_option( 'rodolfo_rm_exclude_ids', array() ) ), true ) ) {
        return $applies;
    }
    $terms = rodolfo_sanitize_id_list( get_option( 'rodolfo_rm_exclude_terms', array() ) );
    if ( $terms && has_term( $terms, 'category', $post ) ) {
        return $applies;
    }
    if ( rodolfo_rm_word_count( $post->post_content ) < rodolfo_rm_number( 'min_words' ) ) {
        return $applies;
    }
    $applies = (bool) apply_filters( 'rodolfo_rm_applies', true, $post );
    return $applies;
}

/** Button label (falls back to the translated default). */
function rodolfo_rm_label() {
    $label = trim( (string) get_option( 'rodolfo_rm_label', '' ) );
    return '' !== $label ? $label : __( 'Read Full Article', 'rodolfo' );
}

/**
 * Append the gate to the main post's content. It is a sibling of the article
 * blocks, so CSS can find the container with :has() and no wrapper is needed.
 */
function rodolfo_rm_append_gate( $content ) {
    if ( ! rodolfo_rm_applies()
        || ! in_the_loop()
        || doing_action( 'wp_head' )
        || doing_filter( 'get_the_excerpt' )
        || doing_filter( 'wp_trim_excerpt' )
        || (int) get_the_ID() !== (int) get_queried_object_id()
        || false !== strpos( (string) $content, 'class="tk-rm-gate"' ) ) {
        return $content;
    }
    $auto = rodolfo_choice( 'rodolfo_rm_scheme' );
    $auto = 'auto' === $auto ? 'all' : ( 'accent' === $auto ? 'fade' : '' );
    return $content . sprintf(
        '<div class="tk-rm-gate" data-nosnippet data-height="%1$d" data-fade="%2$d" data-auto="%3$s"><button type="button" class="tk-rm-button" aria-expanded="false">%4$s</button></div>',
        rodolfo_rm_number( 'height' ),
        rodolfo_rm_number( 'fade_height' ),
        esc_attr( $auto ),
        esc_html( rodolfo_rm_label() )
    );
}
function rodolfo_rm_hook_content() {
    add_filter( 'the_content', 'rodolfo_rm_append_gate', (int) apply_filters( 'rodolfo_rm_content_priority', 10000 ) );
}
add_action( 'after_setup_theme', 'rodolfo_rm_hook_content', 99 );

/** <html data-rm>: read by the boot script in header.php to add .tk-rm-on before paint. */
function rodolfo_rm_html_attr( $output ) {
    if ( ! rodolfo_rm_applies() ) {
        return $output;
    }
    $flag = 'mobile' === rodolfo_choice( 'rodolfo_rm_devices' ) ? (string) rodolfo_rm_number( 'breakpoint' ) : 'all';
    return $output . ' data-rm="' . esc_attr( $flag ) . '"';
}
add_filter( 'language_attributes', 'rodolfo_rm_html_attr' );

/** Front-end assets on qualifying posts only; colours as CSS custom properties. */
function rodolfo_rm_assets() {
    if ( ! rodolfo_rm_applies() ) {
        return;
    }
    $handle = rodolfo_handle( 'read-more' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/read-more' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/read-more' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );

    $vars = array(
        '--tk-rm-height'      => rodolfo_rm_number( 'height' ) . 'px',
        '--tk-rm-fade-height' => rodolfo_rm_number( 'fade_height' ) . 'px',
        '--tk-rm-radius'      => rodolfo_rm_number( 'radius' ) . 'px',
    );
    foreach ( rodolfo_rm_colours() as $key => $value ) {
        $vars[ '--tk-rm-' . str_replace( '_', '-', $key ) ] = $value;
    }
    $css = '';
    foreach ( $vars as $name => $value ) {
        $css .= $name . ':' . $value . ';';
    }
    wp_add_inline_style( $handle, ':root{' . $css . '}' );
}
add_action( 'wp_enqueue_scripts', 'rodolfo_rm_assets' );

/**
 * One-time import of the standalone plugin's settings (menj_rmf_settings),
 * so a site that used Read More Gate keeps its configuration. Runs once in
 * the admin; values pass through the theme's own sanitizers.
 */
function rodolfo_rm_import_plugin_settings() {
    if ( get_option( 'rodolfo_rm_imported' ) ) {
        return;
    }
    $old = get_option( 'menj_rmf_settings' );
    update_option( 'rodolfo_rm_imported', 1, false );
    if ( ! is_array( $old ) || false !== get_option( 'rodolfo_rm_enabled', false ) ) {
        return; // Nothing to import, or the theme's own settings were already saved.
    }
    $map = array(
        'enabled' => 'enabled', 'post_types' => 'post_types', 'devices' => 'devices', 'breakpoint' => 'breakpoint',
        'height' => 'height', 'min_words' => 'min_words', 'label' => 'label', 'scheme' => 'scheme',
        'fade_height' => 'fade_height', 'radius' => 'radius', 'exclude_terms' => 'exclude_terms',
        'exclude_ids' => 'exclude_ids', 'skip_logged_in' => 'skip_logged_in',
        'fade' => 'c_fade', 'button_bg' => 'c_bg', 'button_text' => 'c_text', 'button_border' => 'c_border',
        'button_hover_bg' => 'c_hover_bg', 'button_hover_text' => 'c_hover_text',
    );
    $sanitizers = rodolfo_option_sanitizers();
    foreach ( $map as $from => $to ) {
        $opt = 'rodolfo_rm_' . $to;
        if ( isset( $old[ $from ] ) && isset( $sanitizers[ $opt ] ) && rodolfo_option_value_valid( $sanitizers[ $opt ], $old[ $from ] ) ) {
            $value = 'scheme' === $from && 'theme' === $old[ $from ] ? 'auto' : $old[ $from ];
            update_option( $opt, call_user_func( $sanitizers[ $opt ], $value ) );
        }
    }
}
add_action( 'admin_init', 'rodolfo_rm_import_plugin_settings' );

/** Theme Options → Read more: colour pickers, Custom toggle and the live preview. */
function rodolfo_rm_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    $handle = rodolfo_handle( 'read-more-admin' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style( $handle, $uri . '/assets/css/read-more-admin' . RODOLFO_ASSET_SUFFIX . '.css', array( 'wp-color-picker' ), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/read-more-admin' . RODOLFO_ASSET_SUFFIX . '.js', array( 'jquery', 'wp-color-picker' ), RODOLFO_VERSION, true );
    $schemes = rodolfo_rm_schemes();
    // The accent scheme previews with the current accent colour.
    if ( function_exists( 'rodolfo_accent_vars' ) ) {
        $accent = rodolfo_accent_vars();
        $schemes['accent']['bg']       = $accent['--tk-accent'];
        $schemes['accent']['border']   = $accent['--tk-accent'];
        $schemes['accent']['hover_bg'] = $accent['--tk-accent-700'];
    } else {
        $schemes['accent'] = array_merge( $schemes['accent'], array( 'bg' => '#2563eb', 'border' => '#2563eb', 'hover_bg' => '#1d4ed8' ) );
    }
    wp_localize_script( $handle, 'tkReadMore', array( 'schemes' => $schemes ) );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_rm_admin_assets' );
