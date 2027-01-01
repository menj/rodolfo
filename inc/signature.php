<?php
/**
 * Signature look — optional touches for the Standard layouts.
 *
 * - Hero: a centred block on page 1 of the posts page, with an optional emblem
 *   image, a headline, a tagline and two pill buttons.
 * - Atmosphere: a faint star field behind dark mode, and an accent bar under
 *   the current menu item.
 * - Header: round social icons and a glowing pill button.
 * - Stay connected: social icons and a newsletter card that posts to a form
 *   address you set; on the posts page, or anywhere with [stay_connected].
 * - Archives: a panel heading, the date above card titles, three-line
 *   excerpts, equal-height cards, and a minimal footer.
 *
 * Everything is off until switched on in Theme Options → Signature. The
 * Landing layout has its own header and front page, so the header and hero
 * parts stay out of it. Styles: assets/css/signature.css. No front-end script.
 *
 * @package Rodolfo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/** The switches (option suffix => label), all off by default. */
function rodolfo_sg_switches() {
    return array(
        'hero'       => __( 'Homepage hero', 'rodolfo' ),
        'stars'      => __( 'Star field in dark mode', 'rodolfo' ),
        'navline'    => __( 'Accent bar under the current menu item', 'rodolfo' ),
        'header'     => __( 'Social icons and a pill button in the header', 'rodolfo' ),
        'connect'    => __( 'Stay connected section on the posts page', 'rodolfo' ),
        'cards'      => __( 'Archive and card polish', 'rodolfo' ),
        'footer_min' => __( 'Minimal footer', 'rodolfo' ),
    );
}

/** Whether one switch is on. */
function rodolfo_sg_on( $key ) {
    return '1' === (string) get_option( 'rodolfo_sg_' . $key, '' );
}

/** The Landing layout brings its own header and front page. */
function rodolfo_sg_standard() {
    return ! ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() );
}

/** Whether any part is on (the stylesheet loads only then). */
function rodolfo_sg_any() {
    foreach ( array_keys( rodolfo_sg_switches() ) as $key ) {
        if ( rodolfo_sg_on( $key ) ) {
            return true;
        }
    }
    return false;
}

function rodolfo_sg_body_class( $classes ) {
    foreach ( array( 'stars', 'navline', 'header', 'cards', 'footer_min' ) as $key ) {
        if ( rodolfo_sg_on( $key ) ) {
            $classes[] = RODOLFO_PREFIX . '-sg--' . str_replace( '_', '-', $key ); // tk-sg--stars etc.
        }
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_sg_body_class' );

function rodolfo_sg_assets() {
    if ( ! rodolfo_sg_any() && ! rodolfo_sg_shortcode_used() ) {
        return;
    }
    wp_enqueue_style( rodolfo_handle( 'signature' ), get_template_directory_uri() . '/assets/css/signature' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
}
add_action( 'wp_enqueue_scripts', 'rodolfo_sg_assets', 22 );

/** The current post uses [stay_connected] (styles then load with every part off). */
function rodolfo_sg_shortcode_used() {
    $post = is_singular() ? get_post() : null;
    return $post && has_shortcode( $post->post_content, 'stay_connected' );
}

/**
 * The site's social links (Theme Options → Social Links), in their order.
 *
 * @return array[] Each: key, url, label, mail.
 */
function rodolfo_sg_social_items() {
    $items = array();
    foreach ( rodolfo_social_platforms() as $key => $platform ) {
        $value = get_option( 'rodolfo_social_' . $key );
        $url   = $value ? rodolfo_social_href( $key, $value ) : '';
        if ( $url ) {
            $items[] = array(
                'key'   => $key,
                'url'   => $url,
                'label' => $platform[0],
                'mail'  => 0 === strpos( $url, 'mailto:' ),
            );
        }
    }
    return $items;
}

/** A row of round social icons. */
function rodolfo_sg_social_row( $class, $max = 0, $label = '' ) {
    $items = rodolfo_sg_social_items();
    if ( $max ) {
        $items = array_slice( $items, 0, $max );
    }
    if ( ! $items ) {
        return '';
    }
    $html = '<ul class="tk-sg-social ' . esc_attr( $class ) . '" aria-label="' . esc_attr( $label ? $label : __( 'Follow', 'rodolfo' ) ) . '">';
    foreach ( $items as $item ) {
        $html .= '<li><a href="' . esc_url( $item['url'] ) . '"' . ( $item['mail'] ? '' : ' target="_blank" rel="me noopener noreferrer"' ) . ' aria-label="' . esc_attr( $item['label'] ) . '">' . rodolfo_social_icon( $item['key'], 'w-4 h-4' ) . '</a></li>';
    }
    return $html . '</ul>';
}

/** The header pill button, or '' when it has no text or link. */
function rodolfo_sg_pill( $class = '' ) {
    $label = trim( (string) get_option( 'rodolfo_sg_pill_label', '' ) );
    $url   = (string) get_option( 'rodolfo_sg_pill_url', '' );
    if ( '' === $label || '' === $url ) {
        return '';
    }
    return '<a class="tk-sg-pill ' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

/** Header extras, before the search field (header.php). */
function rodolfo_sg_header() {
    if ( ! rodolfo_sg_on( 'header' ) || ! rodolfo_sg_standard() ) {
        return;
    }
    echo rodolfo_sg_social_row( 'tk-sg-social--header', 3 ) . rodolfo_sg_pill( 'tk-sg-pill--header' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helpers.
}

/** The pill button again in the phone menu panel (header.php). */
function rodolfo_sg_header_menu() {
    if ( rodolfo_sg_on( 'header' ) && rodolfo_sg_standard() ) {
        echo rodolfo_sg_pill( 'tk-sg-pill--menu' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helper.
    }
}

/** The hero shows on page 1 of the posts page (index.php). */
function rodolfo_sg_hero_on() {
    return rodolfo_sg_on( 'hero' ) && rodolfo_sg_standard() && is_home() && ! is_paged();
}

/** One hero button, or ''. */
function rodolfo_sg_button( $n, $class ) {
    $label = trim( (string) get_option( "rodolfo_sg_b{$n}_label", '' ) );
    $url   = (string) get_option( "rodolfo_sg_b{$n}_url", '' );
    if ( '' === $label || '' === $url ) {
        return '';
    }
    return '<a class="tk-sg-btn ' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
}

/** The hero (replaces the plain site-name heading on the posts page). */
function rodolfo_sg_hero() {
    $title = trim( (string) get_option( 'rodolfo_sg_hero_title', '' ) );
    $text  = trim( (string) get_option( 'rodolfo_sg_hero_text', '' ) );
    $title = '' !== $title ? $title : get_bloginfo( 'name' );
    $text  = '' !== $text ? $text : get_bloginfo( 'description' );
    $img   = (string) get_option( 'rodolfo_sg_hero_img', '' );
    $img_id = (int) get_option( 'rodolfo_sg_hero_img_id', 0 );
    $alt   = trim( (string) get_option( 'rodolfo_sg_hero_alt', '' ) );
    if ( '' === $alt && $img_id ) {
        $alt = (string) get_post_meta( $img_id, '_wp_attachment_image_alt', true );
    }
    $buttons = rodolfo_sg_button( 1, 'tk-sg-btn--primary' ) . rodolfo_sg_button( 2, 'tk-sg-btn--ghost' );

    echo '<header class="tk-sg-hero">';
    if ( '' !== $img ) {
        echo '<img class="tk-sg-emblem" src="' . esc_url( $img ) . '" alt="' . esc_attr( $alt ) . '" decoding="async" fetchpriority="high" />';
    }
    echo '<h1 class="tk-sg-title">' . esc_html( $title ) . '</h1>';
    if ( '' !== $text ) {
        echo '<p class="tk-sg-text">' . esc_html( $text ) . '</p>';
    }
    if ( '' !== $buttons ) {
        echo '<div class="tk-sg-buttons">' . $buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_sg_button().
    }
    echo '</header>';
}

/**
 * The Stay connected block: heading, social icons and a newsletter card.
 * The newsletter card shows only once a form address is set.
 */
function rodolfo_sg_connect_html() {
    $title  = trim( (string) get_option( 'rodolfo_sg_connect_title', '' ) );
    $text   = trim( (string) get_option( 'rodolfo_sg_connect_text', '' ) );
    $action = (string) get_option( 'rodolfo_sg_nl_action', '' );
    $social = rodolfo_sg_social_row( 'tk-sg-social--connect', 0, __( 'Follow us', 'rodolfo' ) );
    if ( '' === $social && '' === $action ) {
        return '';
    }
    $title = '' !== $title ? $title : __( 'Stay connected', 'rodolfo' );
    $id    = wp_unique_id( 'tk-sg-connect-' );

    $html  = '<section class="tk-sg-connect" aria-labelledby="' . esc_attr( $id ) . '">';
    $html .= '<h2 class="tk-sg-connect-title" id="' . esc_attr( $id ) . '">' . esc_html( $title ) . '</h2>';
    if ( '' !== $text ) {
        $html .= '<p class="tk-sg-connect-text">' . esc_html( $text ) . '</p>';
    }
    $html .= $social;

    if ( '' !== $action ) {
        $field  = (string) get_option( 'rodolfo_sg_nl_field', '' );
        $field  = '' !== $field ? $field : 'email';
        $nl     = trim( (string) get_option( 'rodolfo_sg_nl_title', '' ) );
        $nltext = trim( (string) get_option( 'rodolfo_sg_nl_text', '' ) );
        $button = trim( (string) get_option( 'rodolfo_sg_nl_button', '' ) );
        $note   = trim( (string) get_option( 'rodolfo_sg_nl_note', '' ) );
        $input  = $id . '-email';

        $html .= '<div class="tk-sg-nl">';
        $html .= '<h3 class="tk-sg-nl-title">' . esc_html( '' !== $nl ? $nl : __( 'Newsletter', 'rodolfo' ) ) . '</h3>';
        if ( '' !== $nltext ) {
            $html .= '<p class="tk-sg-nl-text">' . esc_html( $nltext ) . '</p>';
        }
        $html .= '<form class="tk-sg-nl-form" method="post" action="' . esc_url( $action ) . '" target="_blank">';
        $html .= '<label for="' . esc_attr( $input ) . '">' . esc_html__( 'Email address', 'rodolfo' ) . '</label>';
        $html .= '<div class="tk-sg-nl-row"><input type="email" id="' . esc_attr( $input ) . '" name="' . esc_attr( $field ) . '" required autocomplete="email" placeholder="' . esc_attr__( 'you@example.com', 'rodolfo' ) . '" />';
        $html .= '<button type="submit" class="tk-sg-btn tk-sg-btn--primary">' . esc_html( '' !== $button ? $button : __( 'Subscribe', 'rodolfo' ) ) . '</button></div>';
        $html .= '</form>';
        if ( '' !== $note ) {
            $html .= '<p class="tk-sg-nl-note">' . esc_html( $note ) . '</p>';
        }
        $html .= '</div>';
    }
    return $html . '</section>';
}

/** Stay connected under the posts on page 1 of the posts page (index.php). */
function rodolfo_sg_connect() {
    if ( rodolfo_sg_on( 'connect' ) && rodolfo_sg_standard() && is_home() && ! is_paged() ) {
        echo rodolfo_sg_connect_html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in the helper.
    }
}

/** [stay_connected] — the same block anywhere. Skipped if a plugin owns the tag. */
function rodolfo_sg_register_shortcode() {
    if ( ! shortcode_exists( 'stay_connected' ) ) {
        add_shortcode( 'stay_connected', 'rodolfo_sg_connect_html' );
    }
}
add_action( 'init', 'rodolfo_sg_register_shortcode' );

/** The date above a card title (content-card.php), with card polish on. */
function rodolfo_sg_card_date() {
    if ( ! rodolfo_sg_on( 'cards' ) ) {
        return '';
    }
    return '<time class="tk-sg-date relative z-20" datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>';
}

/** Footer top area (brand, About column, divider) is left out (footer.php). */
function rodolfo_sg_footer_min() {
    return rodolfo_sg_on( 'footer_min' );
}

// ── Theme Options → Signature ─────────────────────────────────────────────

function rodolfo_sg_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    wp_enqueue_media();
    $handle = rodolfo_handle( 'signature-admin' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/signature-admin' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/signature-admin' . RODOLFO_ASSET_SUFFIX . '.js', array( 'media-editor' ), RODOLFO_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_sg_admin_assets' );

/** One labelled field. */
function rodolfo_sg_field( $option, $label, $placeholder = '', $type = 'text' ) {
    echo '<label class="tk-sg-f"><span>' . esc_html( $label ) . '</span><input type="' . esc_attr( $type ) . '" class="regular-text" name="' . esc_attr( $option ) . '" value="' . esc_attr( (string) get_option( $option, '' ) ) . '"' . ( '' !== $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '' ) . ' /></label>';
}

/** One switch. */
function rodolfo_sg_switch( $key ) {
    $opt = 'rodolfo_sg_' . $key;
    echo '<label class="tk-sg-switch"><input type="checkbox" name="' . esc_attr( $opt ) . '" value="1"' . checked( true, rodolfo_sg_on( $key ), false ) . ' /> ' . esc_html( rodolfo_sg_switches()[ $key ] ) . '</label>';
}

/** The Signature tab (called from inc/options-page.php). */
function rodolfo_sg_options_panel() {
    if ( ! rodolfo_sg_standard() ) {
        echo '<div class="notice notice-info inline"><p>' . esc_html__( 'The site uses the Landing layout, which has its own header and front page. The star field, menu bar, Stay connected block, archive polish and minimal footer still apply; the hero and header extras show in the Standard layouts.', 'rodolfo' ) . '</p></div>';
    }

    rodolfo_opt_open( __( 'Homepage hero', 'rodolfo' ), __( 'A centred block at the top of the posts page, in place of the site name: an emblem image, a headline, a line of text and up to two buttons. Empty headline and text fall back to your site name and tagline.', 'rodolfo' ) );
    rodolfo_sg_switch( 'hero' );
    $img = (string) get_option( 'rodolfo_sg_hero_img', '' );
    echo '<div class="tk-sg-media" data-tk-sg-media>';
    echo '<span class="tk-sg-label">' . esc_html__( 'Emblem image (optional)', 'rodolfo' ) . '</span>';
    echo '<div class="tk-sg-media-preview"' . ( '' === $img ? ' hidden' : '' ) . '><img src="' . esc_url( $img ) . '" alt="" /></div>';
    echo '<div class="tk-sg-media-row"><input type="text" class="regular-text tk-sg-media-url" name="rodolfo_sg_hero_img" value="' . esc_attr( $img ) . '" placeholder="https://" aria-label="' . esc_attr__( 'Emblem image address', 'rodolfo' ) . '" />';
    echo '<input type="hidden" class="tk-sg-media-id" name="rodolfo_sg_hero_img_id" value="' . (int) get_option( 'rodolfo_sg_hero_img_id', 0 ) . '" />';
    echo '<button type="button" class="button tk-sg-media-choose">' . esc_html__( 'Choose image', 'rodolfo' ) . '</button>';
    echo '<button type="button" class="button-link tk-sg-media-remove"' . ( '' === $img ? ' hidden' : '' ) . '>' . esc_html__( 'Remove', 'rodolfo' ) . '</button></div></div>';
    echo '<div class="tk-sg-grid">';
    rodolfo_sg_field( 'rodolfo_sg_hero_alt', __( 'Image alt text', 'rodolfo' ), __( 'Filled from the library when blank', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_hero_title', __( 'Headline', 'rodolfo' ), get_bloginfo( 'name' ) );
    rodolfo_sg_field( 'rodolfo_sg_hero_text', __( 'Text', 'rodolfo' ), get_bloginfo( 'description' ) );
    rodolfo_sg_field( 'rodolfo_sg_b1_label', __( 'Button 1 text', 'rodolfo' ), __( 'Start here', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_b1_url', __( 'Button 1 link', 'rodolfo' ), 'https://', 'url' );
    rodolfo_sg_field( 'rodolfo_sg_b2_label', __( 'Button 2 text', 'rodolfo' ), __( 'Read articles', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_b2_url', __( 'Button 2 link', 'rodolfo' ), 'https://', 'url' );
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Atmosphere', 'rodolfo' ), __( 'Quiet details. The star field is a faint, fixed dot pattern behind the page in dark mode only. The menu bar is an accent line under the page you are on, which also grows under links on hover.', 'rodolfo' ) );
    rodolfo_sg_switch( 'stars' );
    rodolfo_sg_switch( 'navline' );
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Header', 'rodolfo' ), __( 'Round icons for your first three social links (Social Links tab) on wide screens, and a pill button with a soft glow in the accent colour beside the search field. On smaller screens the button moves into the menu panel. It needs both text and a link. A long menu leaves less room: keep the top level short.', 'rodolfo' ) );
    rodolfo_sg_switch( 'header' );
    echo '<div class="tk-sg-grid">';
    rodolfo_sg_field( 'rodolfo_sg_pill_label', __( 'Button text', 'rodolfo' ), __( 'Members', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_pill_url', __( 'Button link', 'rodolfo' ), 'https://', 'url' );
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Stay connected', 'rodolfo' ), __( 'A heading, all your social links as round icons, and a newsletter card. The card appears once a form address is set: paste the address your newsletter service gives for its sign-up form, and the name of its email field. Show it under the posts on the posts page, or anywhere with [stay_connected].', 'rodolfo' ) );
    rodolfo_sg_switch( 'connect' );
    echo '<div class="tk-sg-grid">';
    rodolfo_sg_field( 'rodolfo_sg_connect_title', __( 'Heading', 'rodolfo' ), __( 'Stay connected', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_connect_text', __( 'Text', 'rodolfo' ), __( 'Follow, watch and subscribe for new posts.', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_nl_action', __( 'Newsletter form address', 'rodolfo' ), 'https://', 'url' );
    rodolfo_sg_field( 'rodolfo_sg_nl_field', __( 'Email field name', 'rodolfo' ), 'email' );
    rodolfo_sg_field( 'rodolfo_sg_nl_title', __( 'Card heading', 'rodolfo' ), __( 'Newsletter', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_nl_text', __( 'Card text', 'rodolfo' ), __( 'New posts in one short email.', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_nl_button', __( 'Button text', 'rodolfo' ), __( 'Subscribe', 'rodolfo' ) );
    rodolfo_sg_field( 'rodolfo_sg_nl_note', __( 'Small print', 'rodolfo' ), __( 'One email a week. Unsubscribe any time.', 'rodolfo' ) );
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Archives and footer', 'rodolfo' ), __( 'Card polish sets archive and search headings in a panel, puts the date above each card title, allows three lines of excerpt and keeps cards in a row the same height. The minimal footer keeps only the bottom bar: copyright line, links and social icons.', 'rodolfo' ) );
    rodolfo_sg_switch( 'cards' );
    rodolfo_sg_switch( 'footer_min' );
    rodolfo_opt_close();
}
