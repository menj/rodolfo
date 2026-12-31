<?php
/**
 * Landing design: a fuller design for the Landing layout (inc/landing.php).
 *
 * Theme Options → Landing design. One switch (rodolfo_lx_enabled, off by
 * default) turns it on; each part can then be switched off on its own
 * (rodolfo_lx_{part}, on by default):
 *
 *   header  pill navigation on one row and a bolder logo
 *   hero    the slider becomes a rounded stage with a headline, text and
 *           button on each slide, progress bars instead of dots and, on the
 *           front page, two story tiles beside it
 *   trust   four short highlights under the hero (front page)
 *   front   the front page sections: a Latest grid, then topic tabs (one
 *           large story and four rows per category); no story shows twice
 *   band    a promo band after the topic tabs (front page)
 *   cards   category chips on card images and ruled bylines, site-wide
 *   footer  four-zone footer with social handles; the 18+ notice becomes a
 *           panel inside it
 *   dock    a fixed Log in / Join now bar on phones
 *
 * Colours come from the active Landing scheme (--tk-lp-*); corners from
 * rodolfo_lx_corners (--tk-lx-r, and --tk-lx-btn-r for buttons). Body classes: tk-lx plus tk-lx--{part}.
 * Nothing here runs in the Standard layout.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Parts in display order, with their admin labels. */
function rodolfo_lx_parts() {
    return array(
        'header' => __( 'Header: pill navigation on one row and a bolder logo', 'rodolfo' ),
        'hero'   => __( 'Hero: headline, text and button on each slide, progress bars, and two story tiles on the front page', 'rodolfo' ),
        'trust'  => __( 'Highlights: four short points under the hero on the front page', 'rodolfo' ),
        'front'  => __( 'Front page: a Latest grid and topic tabs, with no story shown twice', 'rodolfo' ),
        'band'   => __( 'Promo band after the topic tabs on the front page', 'rodolfo' ),
        'cards'  => __( 'Cards: category chips on images and ruled bylines, site-wide', 'rodolfo' ),
        'footer' => __( 'Footer: four zones with social handles and the 18+ notice as a panel', 'rodolfo' ),
        'dock'   => __( 'Phone bar: Log in and Join now fixed to the bottom of the screen on phones', 'rodolfo' ),
    );
}

/** Whether the Landing design is on for this request. */
function rodolfo_lx_active() {
    return function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() && '1' === (string) get_option( 'rodolfo_lx_enabled', '' );
}

/** Whether one part applies (parts default on once the design is on). */
function rodolfo_lx_part( $part ) {
    return rodolfo_lx_active() && '0' !== (string) get_option( 'rodolfo_lx_' . $part, '1' );
}

/** Default highlight texts: title and line for each of the four items. */
function rodolfo_lx_trust_defaults() {
    return array(
        1 => array( __( '18+ only', 'rodolfo' ), __( 'For adults, always', 'rodolfo' ) ),
        2 => array( __( 'Play responsibly', 'rodolfo' ), __( 'Set limits that suit you', 'rodolfo' ) ),
        3 => array( __( 'Clear guides', 'rodolfo' ), __( 'Rules, odds and terms explained', 'rodolfo' ) ),
        4 => array( __( 'Help when you need it', 'rodolfo' ), __( 'Support and FAQs', 'rodolfo' ) ),
    );
}

/** Small line icons for the highlights (age, shield, book, help). */
function rodolfo_lx_trust_icon( $n ) {
    $paths = array(
        1 => '<circle cx="12" cy="12" r="9"/><path d="M8 12h8M12 8v8"/>',
        2 => '<path d="M12 3 4 6v6c0 5 3.5 8 8 9 4.5-1 8-4 8-9V6Z"/><path d="m9 12 2 2 4-4"/>',
        3 => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2Z"/><path d="M4 21V5"/>',
        4 => '<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 3.5 2.3c-.7.3-1 .9-1 1.7M12 17h.01"/>',
    );
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $n ] . '</svg>';
}

function rodolfo_lx_body_class( $classes ) {
    if ( ! rodolfo_lx_active() ) {
        return $classes;
    }
    $classes[] = RODOLFO_PREFIX . '-lx';
    foreach ( array_keys( rodolfo_lx_parts() ) as $part ) {
        if ( rodolfo_lx_part( $part ) ) {
            $classes[] = RODOLFO_PREFIX . '-lx--' . $part; // tk-lx--hero etc. (element classes use one dash)
        }
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_lx_body_class' );

function rodolfo_lx_assets() {
    if ( ! rodolfo_lx_active() ) {
        return;
    }
    $handle = rodolfo_handle( 'lobby' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/lobby' . RODOLFO_ASSET_SUFFIX . '.css', array( rodolfo_handle( 'landing' ) ), RODOLFO_VERSION );
    // Corners for panels and images, and the matching button shape (Round = pill).
    $radii   = array( 'round' => '24px', 'soft' => '12px', 'square' => '0px' );
    $buttons = array( 'round' => '999px', 'soft' => '12px', 'square' => '0px' );
    $corners = rodolfo_choice( 'rodolfo_lx_corners' );
    wp_add_inline_style( $handle, ':root{--tk-lx-r:' . $radii[ $corners ] . ';--tk-lx-btn-r:' . $buttons[ $corners ] . '}' );
    // Script: topic tabs only (the hero runs on assets/js/slider.js).
    if ( function_exists( 'rodolfo_lp_is_front' ) && rodolfo_lp_is_front() && rodolfo_lx_part( 'front' ) ) {
        wp_enqueue_script( $handle, $uri . '/assets/js/lobby' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
    }
}
add_action( 'wp_enqueue_scripts', 'rodolfo_lx_assets', 21 );

// ---------------------------------------------------------------------------
// Story pieces
// ---------------------------------------------------------------------------

/** Category chips for a post: the first category, linked (cards and tiles). */
function rodolfo_lx_chips( $id = null, $max = 1 ) {
    $cats = get_the_category( $id ? $id : get_the_ID() );
    if ( empty( $cats ) ) {
        return '';
    }
    $out = '';
    foreach ( array_slice( $cats, 0, (int) $max ) as $i => $cat ) {
        $out .= '<a class="tk-lx-chip' . ( $i ? ' tk-lx-chip--alt' : '' ) . '" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
    }
    return '<span class="tk-lx-chips">' . $out . '</span>';
}

/** Uppercase byline that runs into a hairline rule; optional date. */
function rodolfo_lx_byline( $id = null, $with_date = false ) {
    $id   = $id ? $id : get_the_ID();
    $text = esc_html( get_the_author_meta( 'display_name', (int) get_post_field( 'post_author', $id ) ) );
    if ( $with_date ) {
        $text .= ' · <time datetime="' . esc_attr( get_the_date( 'c', $id ) ) . '">' . esc_html( get_the_date( 'M j', $id ) ) . '</time>';
    }
    return '<p class="tk-lx-byline"><span>' . $text . '</span></p>';
}

/** Image for a post at a size, lazy unless $lead. */
function rodolfo_lx_image( $id, $size, $lead = false ) {
    if ( ! has_post_thumbnail( $id ) ) {
        return '<span class="tk-lx-img-empty" aria-hidden="true"></span>';
    }
    $attr = $lead ? array( 'loading' => 'eager', 'decoding' => 'async', 'alt' => '' ) : array( 'loading' => 'lazy', 'decoding' => 'async', 'alt' => '' );
    return get_the_post_thumbnail( $id, $size, $attr );
}

/**
 * One story. Variants:
 *   big   image behind, chip, large title, excerpt, byline (topic tabs)
 *   row   small image left, title, byline (topic tabs)
 *   card  image with chip, title, excerpt, byline (Latest)
 *   tile  image behind, chip, title (hero tiles)
 */
function rodolfo_lx_story( $id, $variant, $heading = 'h3' ) {
    $url   = esc_url( get_permalink( $id ) );
    $title = esc_html( get_the_title( $id ) );
    $h     = tag_escape( $heading );
    switch ( $variant ) {
        case 'big':
        case 'tile':
            $size = 'big' === $variant ? 'large' : 'medium_large';
            $out  = '<article class="tk-lx-' . $variant . '"><div class="tk-lx-cover-img" aria-hidden="true">' . rodolfo_lx_image( $id, $size ) . '</div>'
                . '<div class="tk-lx-cover-body">' . rodolfo_lx_chips( $id )
                . '<' . $h . ' class="tk-lx-title"><a class="tk-lx-stretch" href="' . $url . '">' . $title . '</a></' . $h . '>';
            if ( 'big' === $variant ) {
                $excerpt = rodolfo_lx_excerpt( $id, 26 );
                $out    .= ( '' !== $excerpt ? '<p class="tk-lx-excerpt">' . $excerpt . '</p>' : '' ) . rodolfo_lx_byline( $id, true );
            }
            return $out . '</div></article>';
        case 'row':
            return '<article class="tk-lx-row"><div class="tk-lx-row-img" aria-hidden="true">' . rodolfo_lx_image( $id, 'medium' ) . '</div>'
                . '<div class="tk-lx-row-body"><' . $h . ' class="tk-lx-title"><a class="tk-lx-stretch" href="' . $url . '">' . $title . '</a></' . $h . '>' . rodolfo_lx_byline( $id ) . '</div></article>';
        default:
            $excerpt = rodolfo_lx_excerpt( $id, 20 );
            return '<article class="tk-lx-card"><div class="tk-lx-card-img">' . rodolfo_lx_image( $id, 'medium_large' ) . rodolfo_lx_chips( $id ) . '</div>'
                . '<' . $h . ' class="tk-lx-title"><a class="tk-lx-stretch" href="' . $url . '">' . $title . '</a></' . $h . '>'
                . ( '' !== $excerpt ? '<p class="tk-lx-excerpt">' . $excerpt . '</p>' : '' ) . rodolfo_lx_byline( $id ) . '</article>';
    }
}

/** Plain-text excerpt (no links: the whole story is one link target). */
function rodolfo_lx_excerpt( $id, $words ) {
    $post = get_post( $id );
    if ( ! $post ) {
        return '';
    }
    $text = '' !== trim( $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
    return esc_html( wp_trim_words( wp_strip_all_tags( strip_shortcodes( $text ) ), $words ) );
}

/** Latest published post IDs, skipping $exclude. */
function rodolfo_lx_ids( $count, $exclude = array(), $cat = 0 ) {
    $args = array(
        'post_type'           => 'post',
        'post_status'         => 'publish',
        'fields'              => 'ids',
        'posts_per_page'      => (int) $count,
        'post__not_in'        => array_map( 'intval', $exclude ),
        'no_found_rows'       => true,
        'ignore_sticky_posts' => true,
    );
    if ( $cat ) {
        $args['cat'] = (int) $cat;
    }
    return get_posts( $args );
}

// ---------------------------------------------------------------------------
// Hero
// ---------------------------------------------------------------------------

/** Copy for slide $n; slide 1 falls back to the site name, tagline and Join button. */
function rodolfo_lx_slide_copy( $n ) {
    $copy = array();
    foreach ( array( 'eyebrow', 'title', 'text', 'button' ) as $key ) {
        $copy[ $key ] = trim( (string) get_option( "rodolfo_lp_slide_{$n}_{$key}", '' ) );
    }
    if ( 1 === (int) $n && '' === $copy['title'] && '' === $copy['text'] ) {
        $copy['title'] = (string) get_bloginfo( 'name' );
        $copy['text']  = trim( (string) get_bloginfo( 'description' ) );
    }
    return $copy;
}

/** Where a slide's button goes: its own link, else the header's second button. */
function rodolfo_lx_slide_target( array $slide ) {
    if ( '' !== $slide['url'] ) {
        return $slide['url'];
    }
    return function_exists( 'rodolfo_lp_cta_destination' ) ? rodolfo_lp_cta_destination( 'rodolfo_lp_btn2' ) : '';
}

/** Button label for a slide: its own, else the header's second button label. */
function rodolfo_lx_slide_label( array $copy ) {
    if ( '' !== $copy['button'] ) {
        return $copy['button'];
    }
    return trim( (string) get_option( 'rodolfo_lp_btn2_label', '' ) );
}

/** The hero: a rounded stage (the slider) and, on the front page, two story tiles. */
function rodolfo_lx_hero() {
    $slides   = rodolfo_lp_slides();
    $count    = count( $slides );
    $interval = (int) get_option( 'rodolfo_lp_slider_interval', 6 );
    $front    = rodolfo_lp_is_front();
    $tiles    = $front ? rodolfo_lx_ids( 2 ) : array();
    if ( count( $tiles ) < 2 ) {
        $tiles = array();
    }
    $GLOBALS['rodolfo_lx_used'] = $tiles;
    $terms      = trim( (string) get_option( 'rodolfo_lx_terms', __( '18+ · Terms apply · Play responsibly', 'rodolfo' ) ) );
    $link_label = trim( (string) get_option( 'rodolfo_lx_link_label', '' ) );
    $link_url   = (string) get_option( 'rodolfo_lx_link_url', '' );
    $heading    = $front ? 'h2' : 'p';
    ?>
    <div class="tk-lx-hero<?php echo $tiles ? ' has-tiles' : ''; ?>">
        <?php if ( $front && rodolfo_lx_part( 'front' ) ) : ?>
            <h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
        <?php endif; ?>
        <section class="tk-hero tk-lx-stage" aria-roledescription="<?php esc_attr_e( 'carousel', 'rodolfo' ); ?>" aria-label="<?php esc_attr_e( 'Featured', 'rodolfo' ); ?>" data-interval="<?php echo (int) $interval; ?>" style="--tk-lx-int:<?php echo (int) max( 0, $interval ); ?>s">
            <div class="tk-hero-track" tabindex="0">
                <?php foreach ( $slides as $i => $s ) :
                    $img    = rodolfo_lp_slide_img( $s, 0 === $i );
                    $copy   = rodolfo_lx_slide_copy( $s['n'] );
                    $has    = '' !== $copy['title'] || '' !== $copy['text'];
                    $target = rodolfo_lx_slide_target( $s );
                    $label  = rodolfo_lx_slide_label( $copy );
                    ?>
                    <div class="tk-hero-slide<?php echo $has ? ' has-copy' : ''; ?>" role="group" aria-roledescription="<?php esc_attr_e( 'slide', 'rodolfo' ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: slide number, 2: total */ __( '%1$d of %2$d', 'rodolfo' ), $i + 1, $count ) ); ?>">
                        <?php if ( ! $has && '' !== $s['url'] ) : ?>
                            <a class="tk-lx-slide-img" href="<?php echo esc_url( $s['url'] ); ?>"<?php echo rodolfo_lp_rel_attr( $s['url'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></a>
                        <?php else : ?>
                            <div class="tk-lx-slide-img"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- built from escaped parts. ?></div>
                        <?php endif; ?>
                        <?php if ( $has ) : ?>
                            <div class="tk-lx-copy">
                                <?php if ( '' !== $copy['eyebrow'] ) : ?>
                                    <span class="tk-lx-eyebrow"><span aria-hidden="true"></span><?php echo esc_html( $copy['eyebrow'] ); ?></span>
                                <?php endif; ?>
                                <?php if ( '' !== $copy['title'] ) : ?>
                                    <<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput -- fixed tag. ?> class="tk-lx-headline"><?php echo rodolfo_lx_headline( $copy['title'] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_lx_headline(). ?></<?php echo $heading; // phpcs:ignore WordPress.Security.EscapeOutput ?>>
                                <?php endif; ?>
                                <?php if ( '' !== $copy['text'] ) : ?>
                                    <p class="tk-lx-lead"><?php echo esc_html( $copy['text'] ); ?></p>
                                <?php endif; ?>
                                <?php if ( ( '' !== $label && '' !== $target ) || ( '' !== $link_label && $link_url ) ) : ?>
                                    <div class="tk-lx-actions">
                                        <?php if ( '' !== $label && '' !== $target ) : ?>
                                            <a class="tk-lp-btn tk-lp-btn--cta tk-lx-btn-lg" href="<?php echo esc_url( $target ); ?>"<?php echo rodolfo_lp_rel_attr( $target ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $label ); ?></a>
                                        <?php endif; ?>
                                        <?php if ( '' !== $link_label && $link_url ) : ?>
                                            <a class="tk-lp-btn tk-lp-btn--ghost tk-lx-btn-lg tk-lx-btn-glass" href="<?php echo esc_url( $link_url ); ?>"<?php echo rodolfo_lp_rel_attr( $link_url ); // phpcs:ignore WordPress.Security.EscapeOutput ?>><?php echo esc_html( $link_label ); ?></a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ( '' !== $terms ) : ?>
                                    <p class="tk-lx-terms"><?php echo esc_html( $terms ); ?></p>
                                <?php endif; ?>
                            </div>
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
        <?php if ( $tiles ) : ?>
            <div class="tk-lx-tiles">
                <?php foreach ( $tiles as $id ) { echo rodolfo_lx_story( $id, 'tile', 'h2' ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_lx_story(). ?>
            </div>
        <?php endif; ?>
    </div>
    <?php
    if ( $front && rodolfo_lx_part( 'trust' ) ) {
        rodolfo_lx_trust();
    }
}

/**
 * Headline text, escaped. Text between *asterisks* is set in the button
 * colour: "Your night out, *without the queue*".
 */
function rodolfo_lx_headline( $text ) {
    $safe = esc_html( $text );
    // Hand-drawn style (inc/marks.php): the marked words get a sketched mark instead.
    $hand = function_exists( 'rodolfo_hd_hero_type' ) ? rodolfo_hd_hero_type() : '';
    $open = '' !== $hand ? '<em class="tk-hand" data-hand="' . esc_attr( $hand ) . '">' : '<em>';
    return (string) preg_replace( '/\*([^*]+)\*/', $open . '$1</em>', $safe );
}

/** Four highlights under the hero (front page). */
function rodolfo_lx_trust() {
    $items = '';
    foreach ( rodolfo_lx_trust_defaults() as $n => $default ) {
        $title = trim( (string) get_option( "rodolfo_lx_trust_{$n}_title", $default[0] ) );
        $text  = trim( (string) get_option( "rodolfo_lx_trust_{$n}_text", $default[1] ) );
        if ( '' === $title ) {
            continue;
        }
        $items .= '<li>' . rodolfo_lx_trust_icon( $n ) . '<span><strong>' . esc_html( $title ) . '</strong>' . ( '' !== $text ? '<small>' . esc_html( $text ) . '</small>' : '' ) . '</span></li>';
    }
    if ( '' !== $items ) {
        echo '<div class="tk-lx-wrap"><ul class="tk-lx-trust" aria-label="' . esc_attr__( 'Highlights', 'rodolfo' ) . '">' . $items . '</ul></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
    }
}

// ---------------------------------------------------------------------------
// Front page
// ---------------------------------------------------------------------------

/** Categories for the topic tabs: the chosen ones, else the four most used. */
function rodolfo_lx_tab_terms() {
    $ids   = rodolfo_sanitize_id_list( get_option( 'rodolfo_lx_tab_cats', array() ) );
    $terms = array();
    foreach ( array_slice( $ids, 0, 6 ) as $id ) {
        $term = get_term( $id, 'category' );
        if ( $term instanceof WP_Term && $term->count > 0 ) {
            $terms[] = $term;
        }
    }
    if ( ! $terms ) {
        $terms = get_categories( array( 'orderby' => 'count', 'order' => 'DESC', 'hide_empty' => true, 'number' => 4, 'parent' => 0 ) );
    }
    return $terms;
}

/** Section heading with an optional "— Show all" link. */
function rodolfo_lx_head( $id, $title, $sub = '', $url = '', $extra = '' ) {
    $text = function_exists( 'rodolfo_hd_heading' ) ? rodolfo_hd_heading( esc_html( $title ) ) : esc_html( $title );
    $out  = '<div class="tk-lx-head"><div><h2 id="' . esc_attr( $id ) . '">' . $text . '</h2>' . ( '' !== $sub ? '<p>' . esc_html( $sub ) . '</p>' : '' ) . '</div>';
    if ( $url ) {
        $out .= '<a class="tk-lx-more" href="' . esc_url( $url ) . '">' . esc_html__( 'Show all', 'rodolfo' ) . '</a>';
    }
    return $out . $extra . '</div>';
}

/**
 * The front page sections (from rodolfo_lp_front_posts()). Every story shows
 * once: Latest skips the hero tiles, and each topic panel skips everything
 * before it. Returns whether anything printed.
 */
function rodolfo_lx_front() {
    $used = isset( $GLOBALS['rodolfo_lx_used'] ) ? (array) $GLOBALS['rodolfo_lx_used'] : array();
    $out  = '';

    // Latest.
    $latest = rodolfo_lx_ids( 6, $used );
    if ( $latest ) {
        $used  = array_merge( $used, $latest );
        $cards = '';
        foreach ( $latest as $id ) {
            $cards .= rodolfo_lx_story( $id, 'card' );
        }
        $posts_page = (int) get_option( 'page_for_posts' );
        $all        = $posts_page ? get_permalink( $posts_page ) : ( is_home() && $GLOBALS['wp_query']->max_num_pages > 1 ? get_pagenum_link( 2 ) : '' );
        $out       .= '<section class="tk-lx-sec" aria-labelledby="tk-lx-latest-h">' . rodolfo_lx_head( 'tk-lx-latest-h', __( 'Latest', 'rodolfo' ), '', $all ) . '<div class="tk-lx-grid">' . $cards . '</div></section>';
    }

    // Topic tabs.
    $tabs   = '';
    $panels = '';
    foreach ( rodolfo_lx_tab_terms() as $term ) {
        $ids = rodolfo_lx_ids( 5, $used, $term->term_id );
        if ( ! $ids ) {
            continue;
        }
        $used  = array_merge( $used, $ids );
        $pid   = 'tk-lx-panel-' . $term->term_id;
        $tid   = 'tk-lx-tab-' . $term->term_id;
        $tabs .= '<a class="tk-lx-tab" id="' . esc_attr( $tid ) . '" href="#' . esc_attr( $pid ) . '">' . esc_html( $term->name ) . '</a>';
        $rows  = '';
        foreach ( array_slice( $ids, 1 ) as $id ) {
            $rows .= rodolfo_lx_story( $id, 'row', 'h4' );
        }
        $panels .= '<div class="tk-lx-panel" id="' . esc_attr( $pid ) . '" aria-labelledby="' . esc_attr( $tid ) . '">'
            . '<h3 class="tk-lx-panel-name"><a href="' . esc_url( get_category_link( $term ) ) . '">' . esc_html( $term->name ) . '</a></h3>'
            . '<div class="tk-lx-panel-grid">' . rodolfo_lx_story( $ids[0], 'big' ) . ( $rows ? '<div class="tk-lx-rows">' . $rows . '</div>' : '' ) . '</div></div>';
    }
    if ( '' !== $panels ) {
        $list = substr_count( $tabs, 'class="tk-lx-tab"' ) > 1 ? '<nav class="tk-lx-tablist" aria-label="' . esc_attr__( 'Topics', 'rodolfo' ) . '">' . $tabs . '</nav>' : '';
        $out .= '<section class="tk-lx-sec tk-lx-tabs" aria-labelledby="tk-lx-tabs-h" data-tk-lx-tabs>'
            . rodolfo_lx_head( 'tk-lx-tabs-h', __( 'Explore by topic', 'rodolfo' ), '', '', $list )
            . $panels . '</section>';
    }

    // Promo band.
    if ( rodolfo_lx_part( 'band' ) ) {
        $out .= rodolfo_lx_band();
    }

    if ( '' === $out ) {
        return false;
    }
    echo '<div class="tk-lx-front">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
    return true;
}

/** Promo band: label, title, text and a button; hidden while the title is empty. */
function rodolfo_lx_band() {
    $title = trim( (string) get_option( 'rodolfo_lx_band_title', '' ) );
    if ( '' === $title ) {
        return '';
    }
    $label  = trim( (string) get_option( 'rodolfo_lx_band_label', '' ) );
    $text   = trim( (string) get_option( 'rodolfo_lx_band_text', '' ) );
    $button = trim( (string) get_option( 'rodolfo_lx_band_button', '' ) );
    $url    = (string) get_option( 'rodolfo_lx_band_url', '' );
    $out    = '<aside class="tk-lx-band"><div>' . ( '' !== $label ? '<small>' . esc_html( $label ) . '</small>' : '' )
        . '<p class="tk-lx-band-title">' . esc_html( $title ) . '</p>' . ( '' !== $text ? '<p>' . esc_html( $text ) . '</p>' : '' ) . '</div>';
    if ( '' !== $button && $url ) {
        $out .= '<a class="tk-lp-btn tk-lp-btn--cta tk-lx-btn-lg" href="' . esc_url( $url ) . '"' . rodolfo_lp_rel_attr( $url ) . '>' . esc_html( $button ) . '</a>';
    }
    return $out . '</aside>';
}

// ---------------------------------------------------------------------------
// Footer and phone bar
// ---------------------------------------------------------------------------

/** A short handle for a social link: host and path, or the email address. */
function rodolfo_lx_handle( $url ) {
    $url = (string) $url;
    if ( 0 === strpos( $url, 'mailto:' ) ) {
        return substr( $url, 7 );
    }
    return rtrim( (string) preg_replace( '~^https?://(www\.)?~i', '', $url ), '/' );
}

/** The four-zone footer (footer.php). */
function rodolfo_lx_footer() {
    $explore = '';
    foreach ( rodolfo_footer_topics( 6 ) as $term ) {
        $explore .= '<li><a href="' . esc_url( get_category_link( $term->term_id ) ) . '">' . esc_html( $term->name ) . '</a></li>';
    }
    $help = '';
    foreach ( rodolfo_footer_nav_items() as $item ) {
        $help .= '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a></li>';
    }
    $follow = '';
    foreach ( rodolfo_social_platforms() as $key => $platform ) {
        $value = get_option( 'rodolfo_social_' . $key );
        $url   = $value ? rodolfo_social_href( $key, $value ) : '';
        if ( ! $url ) {
            continue;
        }
        $mail    = 0 === strpos( $url, 'mailto:' );
        $follow .= '<li><a href="' . esc_url( $url ) . '"' . ( $mail ? '' : ' target="_blank" rel="me noopener noreferrer"' ) . '>' . rodolfo_social_icon( $key, 'w-4 h-4' )
            . '<span class="screen-reader-text">' . esc_html( $platform[0] ) . ': </span><span>' . esc_html( rodolfo_lx_handle( $url ) ) . '</span></a></li>';
    }
    $footer_text = trim( (string) get_option( 'rodolfo_footer_text', '' ) );
    $initial     = function_exists( 'mb_substr' ) ? mb_substr( get_bloginfo( 'name' ), 0, 1 ) : substr( get_bloginfo( 'name' ), 0, 1 );
    ?>
    <footer id="site-footer" class="tk-lx-footer mt-auto z-10 relative">
        <div class="tk-lx-wrap">
            <div class="tk-lx-footer-top">
                <div class="tk-lx-footer-brand">
                    <a class="tk-lx-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>">
                        <?php if ( has_custom_logo() && ( $src = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' ) ) ) : ?>
                            <img src="<?php echo esc_url( $src[0] ); ?>" width="<?php echo (int) $src[1]; ?>" height="<?php echo (int) $src[2]; ?>" alt="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" loading="lazy" decoding="async" />
                        <?php else : ?>
                            <span class="tk-lx-mark" aria-hidden="true"><?php echo esc_html( strtoupper( $initial ) ); ?></span><span><?php bloginfo( 'name' ); ?></span>
                        <?php endif; ?>
                    </a>
                    <?php if ( get_bloginfo( 'description' ) ) : ?>
                        <p><?php bloginfo( 'description' ); ?></p>
                    <?php endif; ?>
                </div>
                <?php if ( $explore ) : ?>
                    <nav aria-labelledby="tk-lx-f-explore"><h2 id="tk-lx-f-explore"><?php esc_html_e( 'Explore', 'rodolfo' ); ?></h2><ul><?php echo $explore; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></ul></nav>
                <?php endif; ?>
                <?php if ( $help ) : ?>
                    <nav aria-labelledby="tk-lx-f-help"><h2 id="tk-lx-f-help"><?php esc_html_e( 'Help', 'rodolfo' ); ?></h2><ul><?php echo $help; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></ul></nav>
                <?php endif; ?>
                <?php if ( $follow ) : ?>
                    <nav aria-labelledby="tk-lx-f-follow"><h2 id="tk-lx-f-follow"><?php esc_html_e( 'Follow', 'rodolfo' ); ?></h2><ul class="tk-lx-follow"><?php echo $follow; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></ul></nav>
                <?php endif; ?>
            </div>
            <?php if ( function_exists( 'rodolfo_lp_rg_notice' ) ) { rodolfo_lp_rg_notice(); } ?>
            <div class="tk-lx-footer-bottom">
                <p>&copy; <?php echo esc_html( wp_date( 'Y' ) . ' ' . ( '' !== $footer_text ? $footer_text : get_bloginfo( 'name' ) ) ); ?></p>
                <a href="#site-header" class="tk-lx-top"><?php esc_html_e( 'Back to top', 'rodolfo' ); ?></a>
            </div>
        </div>
    </footer>
    <?php
}

/** Log in / Join now fixed to the bottom of the screen on phones. */
function rodolfo_lx_dock() {
    if ( ! rodolfo_lx_part( 'dock' ) ) {
        return;
    }
    ob_start();
    rodolfo_lp_header_buttons( 'dock' );
    $buttons = trim( (string) ob_get_clean() );
    if ( '' !== $buttons ) {
        echo '<div class="tk-lx-dock">' . $buttons . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_lp_header_buttons().
    }
}
add_action( 'wp_footer', 'rodolfo_lx_dock', 5 );

// ---------------------------------------------------------------------------
// Theme Options → Landing design
// ---------------------------------------------------------------------------

function rodolfo_lx_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    $handle = rodolfo_handle( 'lobby-admin' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/lobby-admin' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/lobby-admin' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_lx_admin_assets' );

/** One labelled text field (name = option, value = saved or default). */
function rodolfo_lx_field( $option, $label, $default = '', $type = 'text', $placeholder = '' ) {
    echo '<label class="tk-lx-f"><span>' . esc_html( $label ) . '</span><input type="' . esc_attr( $type ) . '" class="regular-text" name="' . esc_attr( $option ) . '" value="' . esc_attr( get_option( $option, $default ) ) . '"' . ( '' !== $placeholder ? ' placeholder="' . esc_attr( $placeholder ) . '"' : '' ) . ' /></label>';
}

/** The Landing design tab's fields (called from inc/options-page.php). */
function rodolfo_lx_options_panel() {
    if ( ! function_exists( 'rodolfo_is_landing' ) ) {
        echo '<div class="notice notice-warning inline"><p>' . esc_html__( 'The Landing module is switched off under Features. Turn it on to use these settings.', 'rodolfo' ) . '</p></div>';
        return;
    }
    if ( ! rodolfo_is_landing() ) {
        echo '<div class="notice notice-info inline"><p>' . esc_html__( 'These settings apply to the Landing layout. Switch Site layout to Landing under the Landing tab to see them on the site.', 'rodolfo' ) . '</p></div>';
    }

    rodolfo_opt_check( 'rodolfo_lx_enabled', __( 'Landing design', 'rodolfo' ), __( 'A fuller design for the Landing layout: a hero with words on it, topic tabs, chips and bylines on cards, a four-zone footer and a phone bar for your two buttons. It uses your colour scheme. Each part can be switched off below.', 'rodolfo' ), __( 'Use the Landing design', 'rodolfo' ) );

    rodolfo_opt_open( __( 'Parts', 'rodolfo' ), __( 'Applied while the Landing design is on. All are on by default.', 'rodolfo' ) );
    echo '<div class="tk-lx-checks">';
    foreach ( rodolfo_lx_parts() as $key => $label ) {
        $opt = 'rodolfo_lx_' . $key;
        echo '<label><input type="checkbox" name="' . esc_attr( $opt ) . '" value="1"' . checked( '1', (string) get_option( $opt, '1' ), false ) . ' /> ' . esc_html( $label ) . '</label>';
    }
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_select( 'rodolfo_lx_corners', __( 'Corners', 'rodolfo' ), __( 'Rounding for the hero, images, panels, the promo band and the buttons. Round gives pill-shaped buttons; a header button radius set under the Landing tab still wins.', 'rodolfo' ) );

    rodolfo_opt_open( __( 'Slide text', 'rodolfo' ), __( 'Words on each slide of the hero. Put *asterisks* around part of the headline to set it in the button colour. The button links to the slide\'s link (Landing tab), or to header button 2 when the slide has none. With no text, a slide shows its image only; slide 1 then uses your site name and tagline.', 'rodolfo' ) );
    echo '<div class="tk-lx-slides">';
    for ( $i = 1; $i <= 4; $i++ ) {
        /* translators: %d: slide number */
        echo '<fieldset><legend>' . esc_html( sprintf( __( 'Slide %d', 'rodolfo' ), $i ) ) . '</legend>';
        rodolfo_lx_field( "rodolfo_lp_slide_{$i}_eyebrow", __( 'Label', 'rodolfo' ), '', 'text', __( 'Welcome offer', 'rodolfo' ) );
        rodolfo_lx_field( "rodolfo_lp_slide_{$i}_title", __( 'Headline', 'rodolfo' ), '', 'text', __( 'Your night out, *without the queue*', 'rodolfo' ) );
        rodolfo_lx_field( "rodolfo_lp_slide_{$i}_text", __( 'Text', 'rodolfo' ) );
        rodolfo_lx_field( "rodolfo_lp_slide_{$i}_button", __( 'Button text', 'rodolfo' ), '', 'text', __( 'Header button 2 text', 'rodolfo' ) );
        echo '</fieldset>';
    }
    echo '</div>';
    echo '<div class="tk-lx-pair">';
    rodolfo_lx_field( 'rodolfo_lx_link_label', __( 'Second link on every slide — text', 'rodolfo' ), '', 'text', __( 'How it works', 'rodolfo' ) );
    rodolfo_lx_field( 'rodolfo_lx_link_url', __( 'Second link — address', 'rodolfo' ), '', 'url', 'https://' );
    rodolfo_lx_field( 'rodolfo_lx_terms', __( 'Small print under the buttons', 'rodolfo' ), __( '18+ · Terms apply · Play responsibly', 'rodolfo' ) );
    echo '</div>';
    rodolfo_opt_close();
    if ( function_exists( 'rodolfo_hd_types' ) ) {
        rodolfo_opt_select( 'rodolfo_hd_hero', __( 'Marked words', 'rodolfo' ), __( 'How the *asterisk* words in a headline stand out: in the button colour, or with a hand-drawn mark in the button colour that draws itself in.', 'rodolfo' ) );
    }

    rodolfo_opt_open( __( 'Highlights', 'rodolfo' ), __( 'Four short points under the hero on the front page. Leave a title empty to hide that point. Keep them true for your site: no promises you cannot keep.', 'rodolfo' ) );
    echo '<div class="tk-lx-slides">';
    foreach ( rodolfo_lx_trust_defaults() as $n => $default ) {
        /* translators: %d: highlight number */
        echo '<fieldset><legend>' . esc_html( sprintf( __( 'Highlight %d', 'rodolfo' ), $n ) ) . '</legend>';
        rodolfo_lx_field( "rodolfo_lx_trust_{$n}_title", __( 'Title', 'rodolfo' ), $default[0] );
        rodolfo_lx_field( "rodolfo_lx_trust_{$n}_text", __( 'Line', 'rodolfo' ), $default[1] );
        echo '</fieldset>';
    }
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Topic tabs', 'rodolfo' ), __( 'Up to six categories for the front page tabs, each with one large story and four rows. Leave all unticked to use your four most-used categories.', 'rodolfo' ) );
    $chosen = rodolfo_sanitize_id_list( get_option( 'rodolfo_lx_tab_cats', array() ) );
    echo '<input type="hidden" name="rodolfo_lx_tab_cats[]" value="" /><div class="tk-lx-checks tk-lx-cols">';
    foreach ( get_categories( array( 'hide_empty' => false ) ) as $term ) {
        echo '<label><input type="checkbox" name="rodolfo_lx_tab_cats[]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $chosen, true ), true, false ) . ' /> ' . esc_html( $term->name ) . '</label>';
    }
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Promo band', 'rodolfo' ), __( 'A panel in your scheme\'s glow colour at the end of the front page sections. Leave the title empty to hide it.', 'rodolfo' ) );
    echo '<div class="tk-lx-pair">';
    rodolfo_lx_field( 'rodolfo_lx_band_label', __( 'Label', 'rodolfo' ), '', 'text', __( 'Members', 'rodolfo' ) );
    rodolfo_lx_field( 'rodolfo_lx_band_title', __( 'Title', 'rodolfo' ), '', 'text', __( 'Set your limits before you play', 'rodolfo' ) );
    rodolfo_lx_field( 'rodolfo_lx_band_text', __( 'Text', 'rodolfo' ) );
    rodolfo_lx_field( 'rodolfo_lx_band_button', __( 'Button text', 'rodolfo' ) );
    rodolfo_lx_field( 'rodolfo_lx_band_url', __( 'Button link', 'rodolfo' ), '', 'url', 'https://' );
    echo '</div>';
    rodolfo_opt_close();

    $scheme = function_exists( 'rodolfo_lp_vars' ) ? rodolfo_lp_vars() : array();
    $style  = '';
    foreach ( array( 'bg', 'surface', 'line', 'text', 'muted', 'cta', 'cta-ink', 'glow' ) as $t ) {
        if ( isset( $scheme[ '--tk-lp-' . $t ] ) ) {
            $style .= '--p-' . $t . ':' . $scheme[ '--tk-lp-' . $t ] . ';';
        }
    }
    rodolfo_opt_open( __( 'Preview', 'rodolfo' ), __( 'Your current colour scheme with the corner setting. Change the scheme under the Landing tab.', 'rodolfo' ) );
    echo '<div class="tk-lx-preview" data-corners="' . esc_attr( rodolfo_choice( 'rodolfo_lx_corners' ) ) . '" style="' . esc_attr( $style ) . '" aria-hidden="true">'
        . '<div class="tk-lx-preview-stage"><span class="tk-lx-preview-eyebrow">' . esc_html__( 'Welcome offer', 'rodolfo' ) . '</span><strong>' . esc_html__( 'Your headline', 'rodolfo' ) . ' <em>' . esc_html__( 'in colour', 'rodolfo' ) . '</em></strong><span class="tk-lx-preview-btn">' . esc_html( trim( (string) get_option( 'rodolfo_lp_btn2_label', '' ) ) ? trim( (string) get_option( 'rodolfo_lp_btn2_label', '' ) ) : __( 'Join now', 'rodolfo' ) ) . '</span></div>'
        . '<div class="tk-lx-preview-side"><span class="tk-lx-preview-chip">' . esc_html__( 'Guide', 'rodolfo' ) . '</span><span class="tk-lx-preview-row"></span><span class="tk-lx-preview-row"></span></div>'
        . '</div>';
    rodolfo_opt_close();
}
