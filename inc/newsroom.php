<?php
/**
 * Newsroom set: a news-site look for the Standard layout.
 *
 * Theme Options → Newsroom. One switch (rodolfo_nr_enabled, off by default)
 * turns the set on; each part can then be switched off on its own:
 *
 *   rodolfo_nr_masthead  three-column masthead (utility links, centred logo,
 *                        buttons) over a category bar with a search drop-down
 *   rodolfo_nr_cover     the Magazine lead story becomes a full-width cover:
 *                        tinted photo, tags, large uppercase headline
 *   rodolfo_nr_tags      category tags on card images and an
 *                        uppercase byline that ends in a hairline rule
 *   rodolfo_nr_footer    dark three-zone footer, social profiles as icon+handle
 *   rodolfo_nr_titles    large uppercase display titles on Pages
 *
 * Homepage layout "newsroom" (Theme Options → Content) renders
 * rodolfo_nr_front(): cover story, a grid of six stories, an optional promo
 * band, category tabs (rodolfo_nr_tab_cats) and "More stories". It uses the
 * main query, so pagination is exact; the category tabs are extra queries.
 *
 * Colours are five CSS variables (--tk-nr-*) from rodolfo_nr_c_*, printed as
 * custom-property declarations only, with --tk-nr-r (rodolfo_nr_corners:
 * round 16px, soft 6px, square 0). The [band] shortcode renders the promo
 * band anywhere. Nothing is loaded in the Landing layout.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Default colours: navy buttons, red highlight, near-black ink, navy tint, near-black footer. */
function rodolfo_nr_default_colours() {
    return array(
        'button'    => '#172554',
        'highlight' => '#b91c1c',
        'ink'       => '#252527',
        'tint'      => '#001735',
        'footer'    => '#252527',
    );
}

/** Saved colours over the defaults; an empty or invalid value keeps the default. */
function rodolfo_nr_colours() {
    $out = rodolfo_nr_default_colours();
    foreach ( $out as $key => $hex ) {
        $saved = sanitize_hex_color( (string) get_option( 'rodolfo_nr_c_' . $key, '' ) );
        if ( $saved ) {
            $out[ $key ] = $saved;
        }
    }
    return $out;
}

/** White or near-black text for a background, by WCAG relative luminance. */
function rodolfo_nr_text_on( $hex ) {
    $hex = ltrim( (string) $hex, '#' );
    if ( 3 === strlen( $hex ) ) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
        return '#ffffff';
    }
    $lin = array();
    foreach ( array( 0, 2, 4 ) as $i ) {
        $c     = hexdec( substr( $hex, $i, 2 ) ) / 255;
        $lin[] = $c <= 0.03928 ? $c / 12.92 : pow( ( $c + 0.055 ) / 1.055, 2.4 );
    }
    $l = 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
    // Contrast against white vs. against #111111 (luminance ~0.0056).
    return ( 1.05 / ( $l + 0.05 ) ) >= ( ( $l + 0.05 ) / 0.0556 ) ? '#ffffff' : '#111111';
}

/** Whether the Newsroom set is switched on for this request. */
function rodolfo_nr_active() {
    if ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() ) {
        return false;
    }
    return '1' === (string) get_option( 'rodolfo_nr_enabled', '' );
}

/** Whether one part of the set applies (parts default on once the set is on). */
function rodolfo_nr_part( $part ) {
    return rodolfo_nr_active() && '0' !== (string) get_option( 'rodolfo_nr_' . $part, '1' );
}

/** Whether this request is page 1 of the posts index in the Newsroom layout. */
function rodolfo_nr_is_front() {
    if ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() ) {
        return false;
    }
    return is_home() && ! is_paged() && 'newsroom' === rodolfo_choice( 'rodolfo_home_layout' );
}

/** Whether the Newsroom stylesheet is needed. */
function rodolfo_nr_needed() {
    if ( rodolfo_nr_active() ) {
        return true;
    }
    if ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() ) {
        return false;
    }
    return 'newsroom' === rodolfo_choice( 'rodolfo_home_layout' ) || ( is_singular() && has_shortcode( (string) get_post_field( 'post_content', get_queried_object_id() ), 'band' ) );
}

function rodolfo_nr_body_class( $classes ) {
    if ( ! rodolfo_nr_active() ) {
        return $classes;
    }
    $classes[] = RODOLFO_PREFIX . '-nr';
    foreach ( array( 'masthead' => 'mast', 'tags' => 'tags', 'footer' => 'foot', 'titles' => 'titles' ) as $part => $slug ) {
        if ( rodolfo_nr_part( $part ) ) {
            $classes[] = RODOLFO_PREFIX . '-nr-' . $slug;
        }
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_nr_body_class' );

function rodolfo_nr_assets() {
    if ( ! rodolfo_nr_needed() ) {
        return;
    }
    $handle = rodolfo_handle( 'newsroom' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( $handle, $uri . '/assets/css/newsroom' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    $c     = rodolfo_nr_colours();
    $radii = array( 'round' => '16px', 'soft' => '6px', 'square' => '0px' );
    $css   = ':root{--tk-nr-r:' . $radii[ rodolfo_choice( 'rodolfo_nr_corners' ) ] . ';--tk-nr-btn:' . $c['button'] . ';--tk-nr-btn-text:' . rodolfo_nr_text_on( $c['button'] )
        . ';--tk-nr-hl:' . $c['highlight'] . ';--tk-nr-hl-text:' . rodolfo_nr_text_on( $c['highlight'] )
        . ';--tk-nr-ink:' . $c['ink'] . ';--tk-nr-tint:' . $c['tint'] . ';--tk-nr-footer:' . $c['footer'] . ';--tk-nr-footer-text:' . rodolfo_nr_text_on( $c['footer'] ) . '}';
    wp_add_inline_style( $handle, $css );
    if ( rodolfo_nr_part( 'masthead' ) || ( rodolfo_nr_is_front() && rodolfo_nr_tab_terms() ) ) {
        wp_enqueue_script( $handle, $uri . '/assets/js/newsroom' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
    }
}
add_action( 'wp_enqueue_scripts', 'rodolfo_nr_assets', 22 );

// ---------------------------------------------------------------------------
// Story pieces
// ---------------------------------------------------------------------------

/** Category tags for the current post (linked). */
function rodolfo_nr_tags( $max = 2 ) {
    $cats = get_the_category();
    if ( empty( $cats ) ) {
        return '';
    }
    $out = '';
    foreach ( array_slice( $cats, 0, (int) $max ) as $cat ) {
        $out .= '<a class="tk-nr-tag" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
    }
    return '<span class="tk-nr-tags">' . $out . '</span>';
}

/** Uppercase byline that ends in a hairline rule; optional date. */
function rodolfo_nr_byline( $with_date = false ) {
    $text = esc_html( get_the_author() );
    if ( $with_date ) {
        $text .= '<span class="tk-nr-byline-sep" aria-hidden="true">/</span><time datetime="' . esc_attr( get_the_date( 'c' ) ) . '">' . esc_html( get_the_date() ) . '</time>';
    }
    return '<p class="tk-nr-byline"><span>' . $text . '</span></p>';
}

/** Image for the current post; the lead loads eagerly (LCP). */
function rodolfo_nr_image( $size, $lead = false ) {
    if ( ! has_post_thumbnail() ) {
        return '';
    }
    $attr = $lead
        ? array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' )
        : array( 'loading' => 'lazy', 'decoding' => 'async' );
    return get_the_post_thumbnail( null, $size, $attr );
}

/** Excerpt through the theme's link-aware helper when present. */
function rodolfo_nr_excerpt( $words ) {
    if ( function_exists( 'rodolfo_link_excerpt' ) ) {
        return rodolfo_link_excerpt( null, $words );
    }
    return esc_html( wp_trim_words( get_the_excerpt(), $words ) );
}

/**
 * One story. Variants:
 *   card   image with tags, title, excerpt, byline
 *   big    the same with a much larger title (category tabs)
 *   small  image with tags, title, byline
 *   text   title, excerpt, byline (no image)
 */
function rodolfo_nr_story( $variant, $heading = 'h3' ) {
    $out = '<article class="tk-nr-story tk-nr-' . esc_attr( $variant ) . '">';
    if ( 'text' !== $variant ) {
        $img  = rodolfo_nr_image( 'big' === $variant ? 'large' : 'medium_large' );
        $out .= '<div class="tk-nr-media">'
            . ( $img ? '<a href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>' : '<span class="tk-nr-media-empty" aria-hidden="true"></span>' )
            . rodolfo_nr_tags() . '</div>';
    }
    $out .= '<' . $heading . ' class="tk-nr-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></' . $heading . '>';
    if ( 'small' !== $variant ) {
        $excerpt = rodolfo_nr_excerpt( 'big' === $variant ? 30 : 24 );
        if ( '' !== trim( wp_strip_all_tags( $excerpt ) ) ) {
            $out .= '<p class="tk-nr-excerpt">' . wp_kses_post( $excerpt ) . '</p>';
        }
    }
    return $out . rodolfo_nr_byline() . '</article>';
}

/** The cover lead story for the current post. */
function rodolfo_nr_cover( $heading = 'h2' ) {
    $img     = rodolfo_nr_image( 'full', true );
    $excerpt = rodolfo_nr_excerpt( 30 );
    ?>
    <article class="tk-nr-cover<?php echo $img ? '' : ' tk-nr-cover-plain'; ?>">
        <?php if ( $img ) : ?>
            <div class="tk-nr-cover-media" aria-hidden="true"><?php echo $img; // phpcs:ignore WordPress.Security.EscapeOutput -- core image markup. ?></div>
        <?php endif; ?>
        <div class="tk-nr-cover-body">
            <?php echo rodolfo_nr_tags( 3 ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_tags(). ?>
            <<?php echo tag_escape( $heading ); ?> class="tk-nr-cover-title"><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></<?php echo tag_escape( $heading ); ?>>
            <?php if ( '' !== trim( wp_strip_all_tags( $excerpt ) ) ) : ?>
                <p class="tk-nr-cover-dek"><?php echo wp_kses_post( $excerpt ); ?></p>
            <?php endif; ?>
            <?php echo rodolfo_nr_byline( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_byline(). ?>
        </div>
    </article>
    <?php
}

/** Section header: title on the left, "— link" on the right. */
function rodolfo_nr_head( $id, $title, $url = '', $label = '' ) {
    $text = function_exists( 'rodolfo_hd_heading' ) ? rodolfo_hd_heading( esc_html( $title ) ) : esc_html( $title );
    $out  = '<div class="tk-nr-head"><h2 id="' . esc_attr( $id ) . '" class="tk-nr-head-title">' . $text . '</h2>';
    if ( $url ) {
        $out .= '<a class="tk-nr-more" href="' . esc_url( $url ) . '">' . esc_html( $label ? $label : __( 'Show all', 'rodolfo' ) ) . '</a>';
    }
    return $out . '</div>';
}

// ---------------------------------------------------------------------------
// Promo band
// ---------------------------------------------------------------------------

/** Promo band: small label, large title, optional text and a button. */
function rodolfo_nr_band( $args ) {
    $a = wp_parse_args( $args, array( 'label' => '', 'title' => '', 'text' => '', 'button' => '', 'url' => '' ) );
    if ( '' === trim( $a['title'] ) ) {
        return '';
    }
    $out = '<aside class="tk-nr-band"><div class="tk-nr-band-copy">';
    if ( '' !== trim( $a['label'] ) ) {
        $out .= '<span class="tk-nr-band-label">' . esc_html( $a['label'] ) . '</span>';
    }
    $out .= '<p class="tk-nr-band-title">' . esc_html( $a['title'] ) . '</p>';
    if ( '' !== trim( $a['text'] ) ) {
        $out .= '<p class="tk-nr-band-text">' . esc_html( $a['text'] ) . '</p>';
    }
    $out .= '</div>';
    if ( $a['url'] && '' !== trim( $a['button'] ) ) {
        $out .= '<a class="tk-nr-btn tk-nr-btn-primary" href="' . esc_url( $a['url'] ) . '">' . esc_html( $a['button'] ) . '</a>';
    }
    return $out . '</aside>';
}

/** [band label="" title="" button="" url=""]Optional text[/band] */
function rodolfo_nr_band_shortcode( $atts, $content = '' ) {
    $atts         = shortcode_atts( array( 'label' => '', 'title' => '', 'button' => '', 'url' => '' ), $atts, 'band' );
    $atts['text'] = wp_strip_all_tags( (string) $content );
    return rodolfo_nr_band( $atts );
}
add_action( 'init', function () {
    if ( ! shortcode_exists( 'band' ) ) {
        add_shortcode( 'band', 'rodolfo_nr_band_shortcode' );
    }
} );

// ---------------------------------------------------------------------------
// Category tabs
// ---------------------------------------------------------------------------

/** The chosen tab categories (existing terms only, in saved order, at most six). */
function rodolfo_nr_tab_terms() {
    $ids   = rodolfo_sanitize_id_list( get_option( 'rodolfo_nr_tab_cats', array() ) );
    $terms = array();
    foreach ( array_slice( $ids, 0, 6 ) as $id ) {
        $term = get_term( $id, 'category' );
        if ( $term instanceof WP_Term && $term->count > 0 ) {
            $terms[] = $term;
        }
    }
    return $terms;
}

/**
 * Category tabs: one panel per category with a big story and four small ones.
 * Every panel is in the HTML. Without JavaScript the panels stack, each under
 * its own heading; assets/js/newsroom.js turns them into ARIA tabs.
 */
function rodolfo_nr_cat_tabs() {
    $terms = rodolfo_nr_tab_terms();
    if ( ! $terms ) {
        return;
    }
    $panels = '';
    $tabs   = '';
    foreach ( $terms as $i => $term ) {
        $q = new WP_Query( array(
            'cat'                 => $term->term_id,
            'posts_per_page'      => 5,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        ) );
        if ( ! $q->have_posts() ) {
            continue;
        }
        $pid   = 'tk-nr-panel-' . $term->term_id;
        $tid   = 'tk-nr-tab-' . $term->term_id;
        $tabs .= '<a class="tk-nr-tab" id="' . esc_attr( $tid ) . '" href="#' . esc_attr( $pid ) . '" data-more="' . esc_url( get_category_link( $term ) ) . '">' . esc_html( $term->name ) . '</a>';
        $big   = '';
        $small = '';
        while ( $q->have_posts() ) {
            $q->the_post();
            if ( 0 === $q->current_post ) {
                $big = rodolfo_nr_story( 'big' );
            } else {
                $small .= rodolfo_nr_story( 'small' );
            }
        }
        wp_reset_postdata();
        $panels .= '<div class="tk-nr-panel" id="' . esc_attr( $pid ) . '" aria-labelledby="' . esc_attr( $tid ) . '">'
            . '<h3 class="tk-nr-panel-name">' . esc_html( $term->name ) . '</h3>'
            . '<div class="tk-nr-panel-grid"><div class="tk-nr-panel-big">' . $big . '</div>'
            . ( $small ? '<div class="tk-nr-panel-small">' . $small . '</div>' : '' ) . '</div>'
            /* translators: %s: category name */
            . '<a class="tk-nr-more tk-nr-panel-more" href="' . esc_url( get_category_link( $term ) ) . '">' . esc_html( sprintf( __( 'More on %s', 'rodolfo' ), $term->name ) ) . '</a>'
            . '</div>';
    }
    if ( '' === $panels ) {
        return;
    }
    echo '<section class="tk-nr-tabs" aria-labelledby="tk-nr-tabs-h" data-tk-nr-tabs>'
        . '<h2 id="tk-nr-tabs-h" class="screen-reader-text">' . esc_html__( 'Sections', 'rodolfo' ) . '</h2>'
        . '<div class="tk-nr-tabbar"><nav class="tk-nr-tablist" aria-label="' . esc_attr__( 'Sections', 'rodolfo' ) . '">' . $tabs . '</nav></div>'
        . $panels // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above.
        . '</section>';
}

// ---------------------------------------------------------------------------
// Front page
// ---------------------------------------------------------------------------

/** The Newsroom front page, from the main query. */
function rodolfo_nr_front() {
    $cover = '';
    $grid  = '';
    $more  = '';
    while ( have_posts() ) {
        the_post();
        $i = (int) $GLOBALS['wp_query']->current_post;
        if ( 0 === $i ) {
            ob_start();
            rodolfo_nr_cover();
            $cover = ob_get_clean();
        } elseif ( $i <= 6 ) {
            $grid .= rodolfo_nr_story( 'card' );
        } else {
            // Every third story in More stories is headline-only, like a text column.
            $more .= rodolfo_nr_story( 2 === ( $i - 7 ) % 3 ? 'text' : 'card' );
        }
    }
    rewind_posts();
    $band = rodolfo_nr_band( array(
        'label'  => get_option( 'rodolfo_nr_band_label', '' ),
        'title'  => get_option( 'rodolfo_nr_band_title', '' ),
        'button' => get_option( 'rodolfo_nr_band_button', '' ),
        'url'    => get_option( 'rodolfo_nr_band_url', '' ),
    ) );
    $next = (int) $GLOBALS['wp_query']->max_num_pages > 1 ? get_pagenum_link( 2 ) : '';
    ?>
    <main id="content" class="tk-nr-front flex-grow max-w-[1400px] mx-auto px-4 md:px-8 w-full pt-6 md:pt-10 pb-8 md:pb-12">
        <h1 class="screen-reader-text"><?php bloginfo( 'name' ); ?></h1>
        <?php echo $cover; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_cover(). ?>

        <?php if ( $grid ) : ?>
            <section class="tk-nr-section" aria-labelledby="tk-nr-top-h">
                <h2 id="tk-nr-top-h" class="screen-reader-text"><?php esc_html_e( 'Top stories', 'rodolfo' ); ?></h2>
                <div class="tk-nr-grid"><?php echo $grid; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_story(). ?></div>
            </section>
        <?php endif; ?>

        <?php echo $band; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_band(). ?>

        <?php rodolfo_nr_cat_tabs(); ?>

        <?php if ( $more ) : ?>
            <section class="tk-nr-section tk-nr-more-stories" aria-labelledby="tk-nr-more-h">
                <?php echo rodolfo_nr_head( 'tk-nr-more-h', __( 'More stories', 'rodolfo' ), $next ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_head(). ?>
                <div class="tk-nr-grid"><?php echo $more; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_story(). ?></div>
            </section>
        <?php endif; ?>

        <?php
        the_posts_pagination( array(
            'mid_size'  => 2,
            'prev_text' => rodolfo_icon( 'chevron-left', 'w-5 h-5' ),
            'next_text' => rodolfo_icon( 'chevron-right', 'w-5 h-5' ),
            'class'     => 'flex justify-center items-center gap-2 mt-12 pagination-links',
        ) );
        ?>
    </main>
    <?php
}

// ---------------------------------------------------------------------------
// Masthead and footer
// ---------------------------------------------------------------------------

/** Utility links: the Utility menu, else the header Pages (at most four). */
function rodolfo_nr_utility_links( $class ) {
    if ( has_nav_menu( 'utility' ) ) {
        return (string) wp_nav_menu( array(
            'theme_location' => 'utility',
            'container'      => false,
            'menu_class'     => $class,
            'fallback_cb'    => false,
            'depth'          => 1,
            'echo'           => false,
        ) );
    }
    $out = '';
    foreach ( array_slice( rodolfo_primary_nav_pages(), 0, 4 ) as $page ) {
        $out .= '<li><a href="' . esc_url( get_permalink( $page->ID ) ) . '">' . esc_html( get_the_title( $page->ID ) ) . '</a></li>';
    }
    return $out ? '<ul class="' . esc_attr( $class ) . '">' . $out . '</ul>' : '';
}

/** Category bar: the Primary menu, else the most-used categories. */
function rodolfo_nr_section_links( $class ) {
    if ( has_nav_menu( 'primary' ) ) {
        return (string) wp_nav_menu( array(
            'theme_location' => 'primary',
            'container'      => false,
            'menu_class'     => $class,
            'fallback_cb'    => false,
            'depth'          => 1,
            'echo'           => false,
        ) );
    }
    $out = '';
    foreach ( rodolfo_footer_topics( 8 ) as $term ) {
        $out .= '<li><a href="' . esc_url( get_category_link( $term->term_id ) ) . '">' . esc_html( $term->name ) . '</a></li>';
    }
    return $out ? '<ul class="' . esc_attr( $class ) . '">' . $out . '</ul>' : '';
}

/** The two masthead buttons (secondary, primary); empty ones are skipped. */
function rodolfo_nr_buttons() {
    $out = '';
    foreach ( array( 1 => 'secondary', 2 => 'primary' ) as $n => $kind ) {
        $label = trim( (string) get_option( 'rodolfo_nr_btn' . $n . '_label', '' ) );
        $url   = (string) get_option( 'rodolfo_nr_btn' . $n . '_url', '' );
        if ( '' !== $label && $url ) {
            $out .= '<a class="tk-nr-btn tk-nr-btn-' . $kind . '" href="' . esc_url( $url ) . '">' . esc_html( $label ) . '</a>';
        }
    }
    return $out;
}

/** Logo, or the site name as a bold wordmark. */
function rodolfo_nr_logo( $lazy = false ) {
    if ( has_custom_logo() ) {
        $src = wp_get_attachment_image_src( get_theme_mod( 'custom_logo' ), 'full' );
        if ( $src ) {
            return '<img class="tk-nr-logo-img" src="' . esc_url( $src[0] ) . '" width="' . (int) $src[1] . '" height="' . (int) $src[2] . '" alt="' . esc_attr( get_bloginfo( 'name' ) ) . '" decoding="async"' . ( $lazy ? ' loading="lazy"' : ' fetchpriority="high"' ) . ' />';
        }
    }
    return '<span class="tk-nr-wordmark">' . esc_html( get_bloginfo( 'name' ) ) . '</span>';
}

/** The masthead header (replaces the standard header row; header.php). */
function rodolfo_nr_masthead() {
    $search = '<form role="search" method="get" class="search-form tk-nr-search-form" action="' . esc_url( home_url( '/' ) ) . '">'
        . '<input type="search" name="s" value="' . esc_attr( get_search_query() ) . '" placeholder="' . esc_attr__( 'Search…', 'rodolfo' ) . '" aria-label="' . esc_attr__( 'Search', 'rodolfo' ) . '" />'
        . '<button type="submit" class="tk-nr-btn tk-nr-btn-primary">' . esc_html__( 'Search', 'rodolfo' ) . '</button></form>';
    ?>
    <header id="site-header" data-layout="masthead" class="hdr tk-nr-mast sticky top-0 z-40">
        <div class="tk-nr-mast-top">
            <div class="tk-nr-mast-left">
                <button id="tk-mobile-toggle" class="tk-mobile-toggle tk-nr-icon-btn" aria-expanded="false" aria-controls="tk-mobile-menu" aria-label="<?php esc_attr_e( 'Menu', 'rodolfo' ); ?>">
                    <span class="tk-menu-open"><?php echo rodolfo_icon( 'menu', 'w-5 h-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                    <span class="tk-menu-close"><?php echo rodolfo_icon( 'x', 'w-5 h-5' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                </button>
                <nav class="tk-nr-utility" aria-label="<?php esc_attr_e( 'Utility', 'rodolfo' ); ?>"><?php echo rodolfo_nr_utility_links( 'tk-nr-utility-list' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></nav>
            </div>
            <a class="tk-nr-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" rel="home"><?php echo rodolfo_nr_logo(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_logo(). ?></a>
            <div class="tk-nr-mast-right">
                <button id="theme-toggle" class="tk-nr-icon-btn" aria-label="<?php esc_attr_e( 'Toggle dark mode', 'rodolfo' ); ?>">
                    <?php echo rodolfo_icon( 'moon', 'w-5 h-5 block dark:hidden' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    <?php echo rodolfo_icon( 'sun', 'w-5 h-5 hidden dark:block' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                </button>
                <span class="tk-nr-buttons"><?php echo rodolfo_nr_buttons(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_buttons(). ?></span>
            </div>
        </div>
        <div class="tk-nr-mast-bar">
            <nav class="tk-nr-sections" aria-label="<?php esc_attr_e( 'Primary', 'rodolfo' ); ?>"><?php echo rodolfo_nr_section_links( 'tk-nr-sections-list' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></nav>
            <details class="tk-nr-search">
                <summary class="tk-nr-icon-btn" aria-label="<?php esc_attr_e( 'Search', 'rodolfo' ); ?>"><?php echo rodolfo_icon( 'search', 'w-4 h-4' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></summary>
                <div class="tk-nr-search-pop"><?php echo $search; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></div>
            </details>
        </div>
        <div id="tk-mobile-menu" class="tk-mobile-menu tk-nr-mobile">
            <?php echo $search; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?>
            <nav aria-label="<?php esc_attr_e( 'Mobile', 'rodolfo' ); ?>"><?php echo rodolfo_nr_section_links( 'tk-nr-mobile-list' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></nav>
            <nav aria-label="<?php esc_attr_e( 'Mobile utility', 'rodolfo' ); ?>"><?php echo rodolfo_nr_utility_links( 'tk-nr-mobile-list tk-nr-mobile-utility' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></nav>
            <?php $buttons = rodolfo_nr_buttons(); ?>
            <?php if ( $buttons ) : ?>
                <div class="tk-nr-mobile-buttons"><?php echo $buttons; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_buttons(). ?></div>
            <?php endif; ?>
        </div>
    </header>
    <?php
}

/** A short, readable handle for a social link: host and path, or the email address. */
function rodolfo_nr_social_handle( $url ) {
    $url = (string) $url;
    if ( 0 === strpos( $url, 'mailto:' ) ) {
        return substr( $url, 7 );
    }
    $handle = preg_replace( '~^https?://(www\.)?~i', '', $url );
    return rtrim( (string) $handle, "/\\" );
}

/** The dark footer (replaces the standard footer; footer.php). */
function rodolfo_nr_footer() {
    $socials = '';
    foreach ( rodolfo_social_platforms() as $key => $platform ) {
        $value = get_option( 'rodolfo_social_' . $key );
        $url   = $value ? rodolfo_social_href( $key, $value ) : '';
        if ( ! $url ) {
            continue;
        }
        $mail     = 0 === strpos( $url, 'mailto:' );
        $socials .= '<li><a href="' . esc_url( $url ) . '"' . ( $mail ? '' : ' target="_blank" rel="me noopener noreferrer"' ) . ' class="tk-social tk-social--' . esc_attr( $key ) . '">'
            . rodolfo_social_icon( $key, 'w-4 h-4' )
            . '<span class="screen-reader-text">' . esc_html( $platform[0] ) . ': </span><span>' . esc_html( rodolfo_nr_social_handle( $url ) ) . '</span></a></li>';
    }
    $legal = '';
    if ( has_nav_menu( 'secondary' ) ) {
        $legal = (string) wp_nav_menu( array( 'theme_location' => 'secondary', 'container' => false, 'menu_class' => 'tk-nr-legal-list', 'fallback_cb' => false, 'depth' => 1, 'echo' => false ) );
    }
    if ( ! trim( $legal ) ) {
        foreach ( rodolfo_footer_nav_items() as $item ) {
            $legal .= '<li><a href="' . esc_url( $item['url'] ) . '">' . esc_html( $item['label'] ) . '</a></li>';
        }
        $legal = $legal ? '<ul class="tk-nr-legal-list">' . $legal . '</ul>' : '';
    }
    $footer_text = (string) get_option( 'rodolfo_footer_text', '' );
    $copyright   = '&copy; ' . esc_html( wp_date( 'Y' ) ) . ' ' . esc_html( '' !== trim( $footer_text ) ? $footer_text : get_bloginfo( 'name' ) );
    ?>
    <footer id="site-footer" class="tk-nr-footer mt-auto z-10 relative">
        <div class="tk-nr-footer-top">
            <div class="tk-nr-footer-brand">
                <a class="tk-nr-logo" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo rodolfo_nr_logo( true ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_nr_logo(). ?></a>
                <?php if ( get_bloginfo( 'description' ) ) : ?>
                    <p><?php bloginfo( 'description' ); ?></p>
                <?php endif; ?>
                <?php if ( function_exists( 'rodolfo_preferred_source' ) ) { rodolfo_preferred_source( 'footer' ); } ?>
            </div>
            <?php if ( $socials ) : ?>
                <nav class="tk-nr-footer-social" aria-label="<?php esc_attr_e( 'Social profiles', 'rodolfo' ); ?>"><ul><?php echo $socials; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></ul></nav>
            <?php endif; ?>
            <nav class="tk-nr-footer-links" aria-label="<?php esc_attr_e( 'Site', 'rodolfo' ); ?>"><?php echo rodolfo_nr_utility_links( 'tk-nr-footer-list' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></nav>
        </div>
        <div class="tk-nr-footer-bottom">
            <p><?php echo $copyright; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></p>
            <?php if ( $legal ) : ?>
                <nav aria-label="<?php esc_attr_e( 'Secondary', 'rodolfo' ); ?>"><?php echo $legal; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above. ?></nav>
            <?php endif; ?>
        </div>
    </footer>
    <?php
}

// ---------------------------------------------------------------------------
// Theme Options → Newsroom
// ---------------------------------------------------------------------------

function rodolfo_nr_admin_assets( $hook ) {
    if ( 'appearance_page_tk-theme-options' !== $hook ) {
        return;
    }
    $handle = rodolfo_handle( 'newsroom-admin' );
    $uri    = get_template_directory_uri();
    wp_enqueue_style( 'wp-color-picker' );
    wp_enqueue_style( $handle, $uri . '/assets/css/newsroom-admin' . RODOLFO_ASSET_SUFFIX . '.css', array( 'wp-color-picker' ), RODOLFO_VERSION );
    wp_enqueue_script( $handle, $uri . '/assets/js/newsroom-admin' . RODOLFO_ASSET_SUFFIX . '.js', array( 'jquery', 'wp-color-picker' ), RODOLFO_VERSION, true );
}
add_action( 'admin_enqueue_scripts', 'rodolfo_nr_admin_assets' );

/** The Newsroom tab's fields (called from inc/options-page.php). */
function rodolfo_nr_options_panel() {
    rodolfo_opt_check( 'rodolfo_nr_enabled', __( 'Newsroom set', 'rodolfo' ), __( 'A news-site look: masthead header with a category bar, a cover lead story, category tags with bylines, a dark footer and display titles on Pages. Each part can be switched off below. Standard layout only; the Landing skin keeps its own look.', 'rodolfo' ), __( 'Use the Newsroom set', 'rodolfo' ) );

    rodolfo_opt_open( __( 'Parts', 'rodolfo' ), __( 'Applied while the Newsroom set is on. All are on by default.', 'rodolfo' ) );
    $parts = array(
        'masthead' => __( 'Masthead header: utility links, centred logo, buttons, and a category bar with search', 'rodolfo' ),
        'cover'    => __( 'Cover lead story on the Magazine homepage (the Newsroom homepage always has one)', 'rodolfo' ),
        'tags'     => __( 'Category tags on card images, and bylines that end in a thin rule', 'rodolfo' ),
        'footer'   => __( 'Dark footer with social profiles shown as icon and handle', 'rodolfo' ),
        'titles'   => __( 'Large uppercase display titles on Pages', 'rodolfo' ),
    );
    echo '<div class="tk-nr-parts">';
    foreach ( $parts as $key => $label ) {
        $opt = 'rodolfo_nr_' . $key;
        echo '<label><input type="checkbox" name="' . esc_attr( $opt ) . '" value="1"' . checked( '1', (string) get_option( $opt, '1' ), false ) . ' /> ' . esc_html( $label ) . '</label>';
    }
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_select( 'rodolfo_nr_corners', __( 'Corners', 'rodolfo' ), __( 'Corner rounding for the cover story, images, the promo band, buttons and tags. Buttons and tags use a smaller radius than images.', 'rodolfo' ) );

    rodolfo_opt_open( __( 'Homepage', 'rodolfo' ), __( 'Set Homepage layout to Newsroom under Content for the full front page: cover story, a grid of six stories, the promo band, category tabs and More stories.', 'rodolfo' ) );
    echo '<p class="description">' . esc_html( sprintf( /* translators: %s: current layout name */ __( 'Current homepage layout: %s', 'rodolfo' ), rodolfo_choice_registry()['rodolfo_home_layout'][ rodolfo_choice( 'rodolfo_home_layout' ) ] ) ) . '</p>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Masthead buttons', 'rodolfo' ), __( 'Up to two buttons on the right of the masthead, such as Subscribe or Donate. Leave a label empty to hide that button. The left-hand links come from the Utility Links menu (Appearance → Menus), or your header Pages.', 'rodolfo' ) );
    foreach ( array( 1 => __( 'Light button', 'rodolfo' ), 2 => __( 'Solid button', 'rodolfo' ) ) as $n => $title ) {
        echo '<div class="tk-nr-pair"><strong>' . esc_html( $title ) . '</strong>'
            . '<label>' . esc_html__( 'Label', 'rodolfo' ) . ' <input type="text" class="regular-text" name="rodolfo_nr_btn' . $n . '_label" value="' . esc_attr( get_option( 'rodolfo_nr_btn' . $n . '_label', '' ) ) . '" /></label>'
            . '<label>' . esc_html__( 'Link', 'rodolfo' ) . ' <input type="url" class="regular-text" name="rodolfo_nr_btn' . $n . '_url" value="' . esc_attr( get_option( 'rodolfo_nr_btn' . $n . '_url', '' ) ) . '" placeholder="https://" /></label></div>';
    }
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Category tabs', 'rodolfo' ), __( 'Up to six categories, shown as tabs on the Newsroom homepage: one large story and four smaller ones each. Leave all unticked to hide the section.', 'rodolfo' ) );
    $chosen = rodolfo_sanitize_id_list( get_option( 'rodolfo_nr_tab_cats', array() ) );
    $cats   = get_categories( array( 'hide_empty' => false ) );
    echo '<input type="hidden" name="rodolfo_nr_tab_cats[]" value="" />';
    if ( $cats ) {
        echo '<div class="tk-nr-checks">';
        foreach ( $cats as $term ) {
            echo '<label><input type="checkbox" name="rodolfo_nr_tab_cats[]" value="' . (int) $term->term_id . '"' . checked( in_array( (int) $term->term_id, $chosen, true ), true, false ) . ' /> ' . esc_html( $term->name ) . '</label>';
        }
        echo '</div>';
    } else {
        echo '<p class="description">' . esc_html__( 'No categories yet.', 'rodolfo' ) . '</p>';
    }
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Promo band', 'rodolfo' ), __( 'A full-width band on the Newsroom homepage, after the first stories: a newsletter, a fundraiser or a featured series. Leave the title empty to hide it. Use [band label="…" title="…" button="…" url="…"] for one inside a post or page.', 'rodolfo' ) );
    $band = array(
        'label'  => __( 'Label', 'rodolfo' ),
        'title'  => __( 'Title', 'rodolfo' ),
        'button' => __( 'Button text', 'rodolfo' ),
        'url'    => __( 'Button link', 'rodolfo' ),
    );
    echo '<div class="tk-nr-pair">';
    foreach ( $band as $key => $label ) {
        echo '<label>' . esc_html( $label ) . ' <input type="' . ( 'url' === $key ? 'url' : 'text' ) . '" class="regular-text" name="rodolfo_nr_band_' . esc_attr( $key ) . '" value="' . esc_attr( get_option( 'rodolfo_nr_band_' . $key, '' ) ) . '" /></label>';
    }
    echo '</div>';
    rodolfo_opt_close();

    rodolfo_opt_open( __( 'Colours', 'rodolfo' ), __( 'Two roles do the work: the button colour for buttons and the cover tint, and the highlight colour, kept for tags. Text on buttons and tags turns white or black for contrast automatically. Clear a field to return to its default.', 'rodolfo' ) );
    $labels = array(
        'button'    => __( 'Buttons', 'rodolfo' ),
        'highlight' => __( 'Highlight (tags)', 'rodolfo' ),
        'ink'       => __( 'Headlines', 'rodolfo' ),
        'tint'      => __( 'Cover tint', 'rodolfo' ),
        'footer'    => __( 'Footer', 'rodolfo' ),
    );
    $defaults = rodolfo_nr_default_colours();
    $current  = rodolfo_nr_colours();
    echo '<div class="tk-nr-colours">';
    foreach ( $labels as $key => $label ) {
        $opt = 'rodolfo_nr_c_' . $key;
        echo '<div class="tk-field"><label for="' . esc_attr( $opt ) . '">' . esc_html( $label ) . '</label><input type="text" class="tk-nr-color" id="' . esc_attr( $opt ) . '" name="' . esc_attr( $opt ) . '" value="' . esc_attr( $current[ $key ] ) . '" data-key="' . esc_attr( $key ) . '" data-default-color="' . esc_attr( $defaults[ $key ] ) . '" /></div>';
    }
    echo '</div>';
    $c = rodolfo_nr_colours();
    echo '<div class="tk-nr-preview" aria-hidden="true" style="--p-button:' . esc_attr( $c['button'] ) . ';--p-highlight:' . esc_attr( $c['highlight'] ) . ';--p-ink:' . esc_attr( $c['ink'] ) . ';--p-tint:' . esc_attr( $c['tint'] ) . ';--p-footer:' . esc_attr( $c['footer'] ) . '">'
        . '<div class="tk-nr-preview-cover"><span class="tk-nr-preview-tag">' . esc_html__( 'Section', 'rodolfo' ) . '</span><span class="tk-nr-preview-head">' . esc_html__( 'Cover headline', 'rodolfo' ) . '</span></div>'
        . '<div class="tk-nr-preview-body"><span class="tk-nr-preview-tag">' . esc_html__( 'Section', 'rodolfo' ) . '</span><span class="tk-nr-preview-title">' . esc_html__( 'A story headline in the headline colour', 'rodolfo' ) . '</span><span class="tk-nr-preview-byline">' . esc_html__( 'Author name', 'rodolfo' ) . '</span><span class="tk-nr-preview-btn">' . esc_html__( 'Subscribe', 'rodolfo' ) . '</span></div>'
        . '<div class="tk-nr-preview-footer">' . esc_html__( 'Footer', 'rodolfo' ) . '</div></div>';
    rodolfo_opt_close();
}
