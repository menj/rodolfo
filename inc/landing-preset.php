<?php
/**
 * Landing starter preset: configures the Landing layout by itself, once.
 *
 * On the first request after the theme is installed, updated or activated it
 * fills in everything the Landing layout needs to look finished, so nobody has
 * to open Theme Options:
 *
 *   - layout Landing, scheme Light;
 *   - the two header buttons (log in / join now);
 *   - the banner slider, from the photos shipped in assets/img/landing/
 *     (imported into the Media Library);
 *   - a Primary menu of category links (Thể thao, Nổ hũ, Game bài ...), with
 *     the categories created when they do not exist;
 *   - existing posts filed under those categories by title keyword (only
 *     posts that are still just in Uncategorized), so they show up in the menu.
 *
 * It only fills what is still empty. A value already saved is never replaced,
 * and it runs once (rodolfo_lp_preset_v1). Everything it sets can be edited in
 * Theme Options → Landing and Appearance → Menus. Return false from the
 * `rodolfo_lp_preset_enabled` filter to turn it off.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Menu entries: label => category slug. */
function rodolfo_lpp_menu() {
    return apply_filters( 'rodolfo_lp_preset_menu', array(
        'Thể thao'      => 'the-thao',
        'Nổ hũ'         => 'no-hu',
        'Game bài'      => 'game-bai',
        'Blackjack'     => 'blackjack',
        'Roulette'      => 'roulette',
        'Baccarat'      => 'baccarat',
        'Bắn cá'        => 'ban-ca',
        'Xổ số'         => 'xo-so',
        'Link dự phòng' => 'link-du-phong',
    ) );
}

/** Bundled banners: file => alt text. */
function rodolfo_lpp_slides() {
    return array(
        'vegas-strip.webp' => 'Neon casino strip at night',
        'slot-floor.webp'  => 'Casino floor with slot machines',
        'poker-table.webp' => 'Poker table with chips and cards',
        'craps-table.webp' => 'Players around a casino table',
    );
}

/** Set an option only when it has never been saved or is empty. */
function rodolfo_lpp_fill( $name, $value ) {
    $cur = get_option( $name, false );
    if ( false === $cur || '' === $cur ) {
        update_option( $name, $value );
        return true;
    }
    return false;
}

/** Copy a bundled image into the Media Library; returns array( id, url ) or null. */
function rodolfo_lpp_import( $file, $alt ) {
    $src = get_template_directory() . '/assets/img/landing/' . $file;
    if ( ! is_readable( $src ) ) {
        return null;
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $up = wp_upload_bits( $file, null, (string) file_get_contents( $src ) );
    if ( ! empty( $up['error'] ) ) {
        return null;
    }
    $id = wp_insert_attachment( array(
        'post_mime_type' => 'image/webp',
        'post_title'     => sanitize_text_field( $alt ),
        'post_status'    => 'inherit',
    ), $up['file'] );
    if ( ! $id || is_wp_error( $id ) ) {
        return null;
    }
    wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $up['file'] ) );
    update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
    return array( (int) $id, $up['url'] );
}

/** Build the Primary menu from categories, unless the location is already used. */
function rodolfo_lpp_menu_setup() {
    if ( has_nav_menu( 'primary' ) ) {
        return;
    }
    $menu_id = wp_create_nav_menu( 'Primary' );
    if ( is_wp_error( $menu_id ) ) {
        $menu = wp_get_nav_menu_object( 'Primary' );
        if ( ! $menu || wp_get_nav_menu_items( $menu->term_id ) ) {
            return; // a menu named Primary already has items: leave it alone.
        }
        $menu_id = $menu->term_id;
    }
    foreach ( rodolfo_lpp_menu() as $label => $slug ) {
        $term = term_exists( $slug, 'category' );
        if ( ! $term ) {
            $term = wp_insert_term( $label, 'category', array( 'slug' => $slug ) );
        }
        if ( is_wp_error( $term ) ) {
            continue;
        }
        wp_update_nav_menu_item( $menu_id, 0, array(
            'menu-item-title'     => $label,
            'menu-item-object'    => 'category',
            'menu-item-object-id' => (int) ( is_array( $term ) ? $term['term_id'] : $term ),
            'menu-item-type'      => 'taxonomy',
            'menu-item-status'    => 'publish',
        ) );
    }
    $locations            = (array) get_theme_mod( 'nav_menu_locations', array() );
    $locations['primary'] = (int) $menu_id;
    set_theme_mod( 'nav_menu_locations', $locations );
}

/** Title keywords per menu category (accents and case ignored). */
function rodolfo_lpp_keywords() {
    return apply_filters( 'rodolfo_lp_preset_keywords', array(
        'the-thao'      => array( 'the thao', 'bong da', 'sports', 'sport', 'ty le', 'keo', 'esports' ),
        'no-hu'         => array( 'no hu', 'slot', 'jackpot' ),
        'game-bai'      => array( 'game bai', 'poker', 'sic bo', 'bai cao' ),
        'blackjack'     => array( 'blackjack', 'xi dach' ),
        'roulette'      => array( 'roulette' ),
        'baccarat'      => array( 'baccarat' ),
        'ban-ca'        => array( 'ban ca' ),
        'xo-so'         => array( 'xo so', 'lottery', 'lo de', 'loto' ),
        'link-du-phong' => array( 'link vao', 'link du phong', 'duong dan', 'dang nhap', 'dang ky', 'trang chu' ),
    ) );
}

/**
 * File existing posts that sit only in Uncategorized into the menu categories
 * their titles mention, so the menu is not full of empty pages. Posts that
 * already have a real category are left alone; nothing is ever removed.
 */
function rodolfo_lpp_file_posts() {
    $default = (int) get_option( 'default_category', 1 );
    $ids     = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'no_found_rows' => true ) );
    foreach ( $ids as $id ) {
        $cur = wp_get_post_categories( $id );
        if ( $cur && array_diff( $cur, array( $default ) ) ) {
            continue;
        }
        $title = strtolower( remove_accents( str_replace( array( 'Đ', 'đ' ), 'd', get_the_title( $id ) ) ) );
        $add   = array();
        foreach ( rodolfo_lpp_keywords() as $slug => $words ) {
            foreach ( $words as $w ) {
                if ( false !== strpos( $title, $w ) ) {
                    $term = get_term_by( 'slug', $slug, 'category' );
                    if ( $term ) {
                        $add[] = (int) $term->term_id;
                    }
                    break;
                }
            }
        }
        if ( $add ) {
            wp_set_post_categories( $id, $add );
        }
    }
}

function rodolfo_lpp_run() {
    if ( ! function_exists( 'rodolfo_lp_slides' ) || get_option( 'rodolfo_lp_preset_v1' ) || ! apply_filters( 'rodolfo_lp_preset_enabled', true ) ) {
        return;
    }
    // Mark first: a failure halfway must not repeat on every page load.
    update_option( 'rodolfo_lp_preset_v1', time(), false );

    rodolfo_lpp_fill( 'rodolfo_site_layout', 'landing' );
    rodolfo_lpp_fill( 'rodolfo_lp_scheme', 'light' );

    rodolfo_lpp_fill( 'rodolfo_lp_btn1_label', 'Đăng nhập' );
    rodolfo_lpp_fill( 'rodolfo_lp_btn1_url', wp_login_url() );
    rodolfo_lpp_fill( 'rodolfo_lp_btn2_label', 'Tham gia ngay' );
    rodolfo_lpp_fill( 'rodolfo_lp_btn2_url', home_url( '/' ) );

    if ( ! rodolfo_lp_slides() ) {
        $i = 1;
        foreach ( rodolfo_lpp_slides() as $file => $alt ) {
            $img = rodolfo_lpp_import( $file, $alt );
            if ( $img ) {
                update_option( "rodolfo_lp_slide_{$i}_id", $img[0] );
                update_option( "rodolfo_lp_slide_{$i}_img", esc_url_raw( $img[1] ) );
                update_option( "rodolfo_lp_slide_{$i}_alt", sanitize_text_field( $alt ) );
                $i++;
            }
        }
    }

    rodolfo_lpp_menu_setup();
    rodolfo_lpp_file_posts();
}
add_action( 'init', 'rodolfo_lpp_run', 30 );
