<?php
/**
 * Landing starter preset: configures the Landing layout from the site's own
 * content, once, so nobody has to open Theme Options.
 *
 * On the first request after the theme is installed or updated it fills in:
 *
 *   - layout Landing, scheme Light;
 *   - the two header buttons (translatable "Log in" / "Join now");
 *   - the banner slider, from the featured images of the latest posts, each
 *     slide linking to its post (retried hourly until posts have images);
 *   - a Primary menu of the site's own categories that have posts (most
 *     posts first, never Uncategorized). No categories are created and no
 *     posts are moved or edited.
 *
 * It only fills what is still empty: a saved value is never replaced. Edit
 * everything in Theme Options → Landing and Appearance → Menus. Return false
 * from the `rodolfo_lp_preset_enabled` filter to turn it off.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Set an option only when it has never been saved or is empty. */
function rodolfo_lpp_fill( $name, $value ) {
    $cur = get_option( $name, false );
    if ( false === $cur || '' === $cur ) {
        update_option( $name, $value );
    }
}

/** Primary menu from the site's own categories, unless a menu is already in use. */
function rodolfo_lpp_menu_setup() {
    if ( has_nav_menu( 'primary' ) ) {
        return;
    }
    $cats = get_categories( array(
        'orderby'    => 'count',
        'order'      => 'DESC',
        'hide_empty' => true,
        'exclude'    => array( (int) get_option( 'default_category', 1 ) ),
        'number'     => 8,
        'parent'     => 0,
    ) );
    if ( ! $cats ) {
        return; // nothing to list: the theme's automatic Page nav stays.
    }
    $menu_id = wp_create_nav_menu( 'Primary' );
    if ( is_wp_error( $menu_id ) ) {
        $menu = wp_get_nav_menu_object( 'Primary' );
        if ( ! $menu || wp_get_nav_menu_items( $menu->term_id ) ) {
            return; // a menu named Primary already has items: leave it alone.
        }
        $menu_id = $menu->term_id;
    }
    foreach ( $cats as $cat ) {
        wp_update_nav_menu_item( $menu_id, 0, array(
            'menu-item-title'     => $cat->name,
            'menu-item-object'    => 'category',
            'menu-item-object-id' => (int) $cat->term_id,
            'menu-item-type'      => 'taxonomy',
            'menu-item-status'    => 'publish',
        ) );
    }
    $locations            = (array) get_theme_mod( 'nav_menu_locations', array() );
    $locations['primary'] = (int) $menu_id;
    set_theme_mod( 'nav_menu_locations', $locations );
}

/** Slider from the latest posts that have a featured image. Returns true when filled. */
function rodolfo_lpp_slides_setup() {
    if ( rodolfo_lp_slides() ) {
        return true;
    }
    $ids = get_posts( array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'fields'         => 'ids',
        'posts_per_page' => 4,
        'no_found_rows'  => true,
        'meta_query'     => array( array( 'key' => '_thumbnail_id', 'compare' => 'EXISTS' ) ),
    ) );
    $i = 1;
    foreach ( $ids as $id ) {
        $thumb = (int) get_post_thumbnail_id( $id );
        $url   = $thumb ? wp_get_attachment_image_url( $thumb, 'full' ) : '';
        if ( ! $url ) {
            continue;
        }
        update_option( "rodolfo_lp_slide_{$i}_id", $thumb );
        update_option( "rodolfo_lp_slide_{$i}_img", esc_url_raw( $url ) );
        update_option( "rodolfo_lp_slide_{$i}_url", esc_url_raw( get_permalink( $id ) ) );
        update_option( "rodolfo_lp_slide_{$i}_alt", sanitize_text_field( get_the_title( $id ) ) );
        $i++;
    }
    return $i > 1;
}

function rodolfo_lpp_run() {
    if ( ! function_exists( 'rodolfo_lp_slides' ) || ! apply_filters( 'rodolfo_lp_preset_enabled', true ) ) {
        return;
    }
    if ( ! get_option( 'rodolfo_lp_preset_v1' ) ) {
        // Mark first: a failure halfway must not repeat on every page load.
        update_option( 'rodolfo_lp_preset_v1', time(), false );
        rodolfo_lpp_fill( 'rodolfo_site_layout', 'landing' );
        rodolfo_lpp_fill( 'rodolfo_lp_scheme', 'light' );
        rodolfo_lpp_fill( 'rodolfo_lp_btn1_label', __( 'Log in', 'rodolfo' ) );
        rodolfo_lpp_fill( 'rodolfo_lp_btn1_url', wp_login_url() );
        rodolfo_lpp_fill( 'rodolfo_lp_btn2_label', __( 'Join now', 'rodolfo' ) );
        rodolfo_lpp_fill( 'rodolfo_lp_btn2_url', home_url( '/' ) );
        rodolfo_lpp_menu_setup();
        rodolfo_lpp_fill( 'rodolfo_ai_enabled', '1' ); // posts without an image get one once a stock key is saved.
    }
    // Slides need featured images, which new posts may only get a little later
    // (see inc/auto-image.php): retry at most once an hour until there are some.
    if ( ! get_option( 'rodolfo_lp_preset_slides' ) && ! get_transient( 'rodolfo_lp_preset_slides_try' ) ) {
        set_transient( 'rodolfo_lp_preset_slides_try', 1, HOUR_IN_SECONDS );
        if ( rodolfo_lpp_slides_setup() ) {
            update_option( 'rodolfo_lp_preset_slides', time(), false );
        }
    }
}
add_action( 'init', 'rodolfo_lpp_run', 30 );
