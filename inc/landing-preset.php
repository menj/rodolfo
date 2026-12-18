<?php
/**
 * Landing starter preset: configures the Landing layout from the site's own
 * content, once, so nobody has to open Theme Options.
 *
 * On the first request after the theme is installed or updated it fills in:
 *
 *   - layout Landing, scheme Light;
 *   - the two header buttons (translatable "Log in" / "Join now");
 *   - the banner slider, from the iGaming photos shipped in
 *     assets/img/landing/ (imported into the Media Library once);
 *   - a Primary menu of the site's own categories that have posts (most
 *     posts first, never Uncategorized). No categories are created and no
 *     posts are moved or edited;
 *   - posts that only sit in the default category sorted into topic categories
 *     by title keyword (created on demand), then the menu built from them.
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

/** Bundled iGaming banners: file => alt text. */
function rodolfo_lpp_banners() {
    return array(
        'vegas-strip.webp' => 'Neon casino strip at night',
        'slot-floor.webp'  => 'Casino floor with slot machines',
        'poker-table.webp' => 'Poker table with chips and cards',
        'craps-table.webp' => 'Players around a casino table',
    );
}

/** Copy a bundled banner into the Media Library; returns array( id, url ) or null. */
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

/** Slider from the bundled iGaming banners, unless slides already exist. */
function rodolfo_lpp_slides_setup() {
    if ( rodolfo_lp_slides() ) {
        return true;
    }
    $i = 1;
    foreach ( rodolfo_lpp_banners() as $file => $alt ) {
        $img = rodolfo_lpp_import( $file, $alt );
        if ( $img ) {
            update_option( "rodolfo_lp_slide_{$i}_id", $img[0] );
            update_option( "rodolfo_lp_slide_{$i}_img", esc_url_raw( $img[1] ) );
            update_option( "rodolfo_lp_slide_{$i}_alt", sanitize_text_field( $alt ) );
            $i++;
        }
    }
    return $i > 1;
}

/**
 * Category rules: slug => array( name, title keywords ). Keywords are matched
 * against the lower-cased, accent-free title; the FIRST rule that matches wins,
 * so order matters. Filterable.
 */
function rodolfo_lpp_cat_rules() {
    return apply_filters( 'rodolfo_lp_preset_cat_rules', array(
        'pix'     => array( 'Pix', array( 'pix', 'saque', 'deposito', 'pagamento' ) ),
        'bonus'   => array( 'Bônus', array( 'bonus', 'cashback', 'promocao', 'rodadas gratis' ) ),
        'ao-vivo' => array( 'Ao vivo', array( 'ao vivo', 'live' ) ),
        'jogos'   => array( 'Jogos', array( 'probabilidade', 'matematica', 'calculo', 'premiac', 'jogos', 'slot', 'roleta' ) ),
    ) );
}

/**
 * Sort posts that sit only in the default category into the categories above,
 * by title keyword. A category is created only when a post matches it. Posts
 * that already have another category are never touched, and nothing is removed
 * except the default category on the posts that get a better one.
 */
function rodolfo_lpp_categorise() {
    $default = (int) get_option( 'default_category', 1 );
    // Give the catch-all category a name that fits the site. Only a stock name
    // is replaced; a name you chose yourself is left alone.
    $term = get_term( $default, 'category' );
    if ( $term && ! is_wp_error( $term ) && in_array( $term->name, array( 'Eclectic', 'Uncategorized' ), true ) ) {
        wp_update_term( $default, 'category', apply_filters( 'rodolfo_lp_preset_default_cat', array( 'name' => 'Cassino', 'slug' => 'cassino' ) ) );
    }
    $ids     = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'posts_per_page' => 500, 'no_found_rows' => true ) );
    foreach ( $ids as $id ) {
        $cur = wp_get_post_categories( $id );
        if ( $cur && array_diff( $cur, array( $default ) ) ) {
            continue;
        }
        $title = strtolower( remove_accents( get_the_title( $id ) ) );
        foreach ( rodolfo_lpp_cat_rules() as $slug => $rule ) {
            foreach ( $rule[1] as $word ) {
                if ( false === strpos( $title, $word ) ) {
                    continue;
                }
                $term = term_exists( $slug, 'category' );
                if ( ! $term ) {
                    $term = wp_insert_term( $rule[0], 'category', array( 'slug' => $slug ) );
                }
                if ( ! is_wp_error( $term ) ) {
                    wp_set_post_categories( $id, array( (int) ( is_array( $term ) ? $term['term_id'] : $term ) ) );
                }
                continue 3;
            }
        }
    }
}

/**
 * Short category descriptions with internal links to sibling categories.
 * Stored on the category (editable under Posts → Categories); only written
 * when the description is still empty.
 */
function rodolfo_lpp_descriptions() {
    $texts = apply_filters( 'rodolfo_lp_preset_descriptions', array(
        'pix'     => array( 'Artigos sobre pagamentos com Pix em cassinos online: depósitos, saques, prazos, limites e taxas.', array( 'bonus', 'jogos' ) ),
        'bonus'   => array( 'Como funcionam bônus e cashback em cassinos online: requisitos de movimentação, condições e o cálculo das recompensas.', array( 'pix', 'ao-vivo' ) ),
        'ao-vivo' => array( 'Cassino ao vivo: como as regras, as probabilidades e a vantagem da casa influenciam os resultados.', array( 'jogos', 'bonus' ) ),
        'jogos'   => array( 'Jogos de cassino online explicados pela matemática: probabilidades, premiações e como interpretar os resultados.', array( 'ao-vivo', 'pix' ) ),
        'cassino' => array( 'Artigos gerais sobre cassino online.', array( 'pix', 'bonus', 'ao-vivo', 'jogos' ) ),
    ) );
    foreach ( $texts as $slug => $row ) {
        $term = get_term_by( 'slug', $slug, 'category' );
        if ( ! $term || '' !== trim( (string) $term->description ) ) {
            continue;
        }
        $links = array();
        foreach ( $row[1] as $other ) {
            $o = get_term_by( 'slug', $other, 'category' );
            if ( $o ) {
                $links[] = '<a href="' . esc_url( get_category_link( $o->term_id ) ) . '">' . esc_html( $o->name ) . '</a>';
            }
        }
        $html = esc_html( $row[0] ) . ( $links ? ' Veja também: ' . implode( ', ', $links ) . '.' : '' );
        wp_update_term( $term->term_id, 'category', array( 'description' => $html ) );
    }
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
    // Categories and menu from the posts' own titles, once. A later run is
    // needed because the first preset run found only the default category.
    if ( ! get_option( 'rodolfo_lp_preset_cats' ) ) {
        update_option( 'rodolfo_lp_preset_cats', time(), false );
        rodolfo_lpp_categorise();
        rodolfo_lpp_menu_setup();
    }
    // Category descriptions with internal links, once (separate marker so sites
    // that already ran the categories step still get them).
    if ( ! get_option( 'rodolfo_lp_preset_desc' ) ) {
        update_option( 'rodolfo_lp_preset_desc', time(), false );
        rodolfo_lpp_descriptions();
    }
    // Banner slider: imported once. Marked first, so a failed import cannot
    // repeat on every page load; slides can still be added in Theme Options.
    if ( ! get_option( 'rodolfo_lp_preset_slides' ) ) {
        update_option( 'rodolfo_lp_preset_slides', time(), false );
        rodolfo_lpp_slides_setup();
    }
}
add_action( 'init', 'rodolfo_lpp_run', 30 );
