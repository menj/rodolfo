<?php
/**
 * Editorial style: print-inspired presentation for the Standard layout.
 *
 * Three independent switches (Theme Options → Content):
 *   rodolfo_type_style = editorial  serif reading text, heavy serif headlines,
 *                                    small uppercase category labels, flat
 *                                    article shell (body class tk-type-editorial).
 *   rodolfo_card_style = flat       no card boxes; thin rules between stories
 *                                    (body class tk-cards-flat).
 *   rodolfo_home_layout = editorial front page rendered by rodolfo_ed_front():
 *                                    lead story between two side columns, a row
 *                                    of text stories, then a numbered Trending
 *                                    list beside Most read (views module).
 *
 * Fonts are system faces only (Charter, Iowan, Georgia): nothing is
 * downloaded. Styles live in assets/css/editorial.css and load only when one
 * of the switches is on and the Landing layout is not active.
 *
 * The front page uses the main query only, so pagination stays exact: page 2
 * continues where page 1's posts end, in the normal card grid.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

/** Whether any Editorial switch applies to this request. */
function rodolfo_ed_active() {
    if ( function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing() ) {
        return false;
    }
    return 'editorial' === rodolfo_choice( 'rodolfo_type_style' )
        || 'flat' === rodolfo_choice( 'rodolfo_card_style' )
        || 'editorial' === rodolfo_choice( 'rodolfo_home_layout' );
}

function rodolfo_ed_body_class( $classes ) {
    if ( ! rodolfo_ed_active() ) {
        return $classes;
    }
    if ( 'editorial' === rodolfo_choice( 'rodolfo_type_style' ) ) {
        $classes[] = RODOLFO_PREFIX . '-type-editorial';
    }
    if ( 'flat' === rodolfo_choice( 'rodolfo_card_style' ) ) {
        $classes[] = RODOLFO_PREFIX . '-cards-flat';
    }
    return $classes;
}
add_filter( 'body_class', 'rodolfo_ed_body_class' );

function rodolfo_ed_assets() {
    if ( ! rodolfo_ed_active() ) {
        return;
    }
    wp_enqueue_style(
        rodolfo_handle( 'editorial' ),
        get_template_directory_uri() . '/assets/css/editorial' . RODOLFO_ASSET_SUFFIX . '.css',
        array(),
        RODOLFO_VERSION
    );
}
add_action( 'wp_enqueue_scripts', 'rodolfo_ed_assets', 20 );

/** Uppercase byline: guest-author aware through the_author filters. */
function rodolfo_ed_byline() {
    return '<p class="tk-ed-byline">' . esc_html( get_the_author() ) . '</p>';
}

/** Category label above a title (linked). */
function rodolfo_ed_kicker() {
    $cats = get_the_category();
    if ( empty( $cats ) ) {
        return '';
    }
    return '<a class="tk-ed-kicker" href="' . esc_url( get_category_link( $cats[0] ) ) . '">' . esc_html( $cats[0]->name ) . '</a>';
}

/** Image for the current post; the lead is never lazy-loaded (LCP). */
function rodolfo_ed_image( $size, $lead = false ) {
    if ( ! has_post_thumbnail() ) {
        return '';
    }
    $attr = $lead
        ? array( 'loading' => 'eager', 'fetchpriority' => 'high', 'decoding' => 'async' )
        : array( 'loading' => 'lazy', 'decoding' => 'async' );
    return '<a class="tk-ed-img" href="' . esc_url( get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . get_the_post_thumbnail( null, $size, $attr ) . '</a>';
}

/**
 * One story. Variants:
 *   lead  big image, centred title, excerpt, byline
 *   side  image, title, byline
 *   text  title, byline, excerpt (no image)
 *   list  title and byline only
 */
function rodolfo_ed_story( $variant ) {
    $out = '<article class="tk-ed-story tk-ed-' . esc_attr( $variant ) . '">';
    if ( 'lead' === $variant || 'side' === $variant ) {
        $out .= rodolfo_ed_image( 'lead' === $variant ? 'large' : 'medium_large', 'lead' === $variant );
    }
    if ( 'lead' === $variant ) {
        $out .= rodolfo_ed_kicker();
    }
    $tag  = 'lead' === $variant ? 'h2' : 'h3';
    $out .= '<' . $tag . ' class="tk-ed-title"><a href="' . esc_url( get_permalink() ) . '">' . esc_html( get_the_title() ) . '</a></' . $tag . '>';
    if ( 'lead' === $variant ) {
        $out .= '<p class="tk-ed-excerpt">' . wp_kses_post( rodolfo_ed_excerpt( 34 ) ) . '</p>';
    }
    $out .= rodolfo_ed_byline();
    if ( 'text' === $variant ) {
        $out .= '<p class="tk-ed-excerpt">' . wp_kses_post( rodolfo_ed_excerpt( 48 ) ) . '</p>';
    }
    return $out . '</article>';
}

/** Excerpt through the theme's link-aware helper when present. */
function rodolfo_ed_excerpt( $words ) {
    if ( function_exists( 'rodolfo_link_excerpt' ) ) {
        return rodolfo_link_excerpt( null, $words );
    }
    return esc_html( wp_trim_words( get_the_excerpt(), $words ) );
}

/** Section heading with the heavy rule. */
function rodolfo_ed_head( $id, $label ) {
    return '<h2 id="' . esc_attr( $id ) . '" class="tk-ed-head">' . esc_html( $label ) . '</h2>';
}

/**
 * Trending (views in the last 7 days) and Most read (all-time views), from the
 * views module. No post appears in both. Empty arrays when view counting is off.
 *
 * @return array{0: WP_Post[], 1: WP_Post[]}
 */
function rodolfo_ed_ranked_lists() {
    if ( ! function_exists( 'rodolfo_trending_posts' ) || ! get_option( 'rodolfo_views_enabled' ) ) {
        return array( array(), array() );
    }
    $only     = function ( $list ) {
        return array_values( array_filter( (array) $list, function ( $p ) {
            return $p instanceof WP_Post;
        } ) );
    };
    $trending = array_slice( $only( rodolfo_trending_posts( 5, 7 ) ), 0, 5 );
    $seen     = wp_list_pluck( $trending, 'ID' );
    $popular  = array_slice( array_values( array_filter( $only( rodolfo_popular_posts( 12 ) ), function ( $p ) use ( $seen ) {
        return ! in_array( $p->ID, $seen, true );
    } ) ), 0, 6 );
    return array( $trending, $popular );
}

/** The Editorial front page, rendered from the main query. */
function rodolfo_ed_front() {
    $slots = array( 'lead' => '', 'left' => '', 'right' => '', 'row' => '' );
    while ( have_posts() ) {
        the_post();
        $i       = (int) $GLOBALS['wp_query']->current_post;
        if ( 0 === $i ) {
            $slots['lead'] .= rodolfo_ed_story( 'lead' );
        } elseif ( $i <= 2 ) {
            $slots['left'] .= rodolfo_ed_story( 'side' );
        } elseif ( $i <= 4 ) {
            $slots['right'] .= rodolfo_ed_story( 'side' );
        } else {
            $slots['row'] .= rodolfo_ed_story( 'text' );
        }
    }
    rewind_posts();

    list( $trending, $popular ) = rodolfo_ed_ranked_lists();
    ?>
    <main id="content" class="tk-ed-front flex-grow max-w-[1400px] mx-auto px-4 md:px-8 w-full pt-6 md:pt-8 pb-8 md:pb-12">
        <header class="tk-ed-masthead">
            <h1 class="tk-ed-name"><?php bloginfo( 'name' ); ?></h1>
            <?php if ( get_bloginfo( 'description' ) ) : ?>
                <p class="tk-ed-tagline"><?php bloginfo( 'description' ); ?></p>
            <?php endif; ?>
        </header>

        <section class="tk-ed-top" aria-labelledby="tk-ed-top-h">
            <h2 id="tk-ed-top-h" class="screen-reader-text"><?php esc_html_e( 'Top stories', 'rodolfo' ); ?></h2>
            <div class="tk-ed-col tk-ed-col-lead"><?php echo $slots['lead']; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_ed_story(). ?></div>
            <?php if ( $slots['left'] ) : ?>
                <div class="tk-ed-col tk-ed-col-left"><?php echo $slots['left']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
            <?php endif; ?>
            <?php if ( $slots['right'] ) : ?>
                <div class="tk-ed-col tk-ed-col-right"><?php echo $slots['right']; // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
            <?php endif; ?>
        </section>

        <?php if ( $slots['row'] ) : ?>
            <section class="tk-ed-row" aria-labelledby="tk-ed-row-h">
                <h2 id="tk-ed-row-h" class="screen-reader-text"><?php esc_html_e( 'More top stories', 'rodolfo' ); ?></h2>
                <?php echo $slots['row']; // phpcs:ignore WordPress.Security.EscapeOutput ?>
            </section>
        <?php endif; ?>

        <?php if ( $trending || $popular ) : ?>
            <div class="tk-ed-lists<?php echo $trending && $popular ? '' : ' tk-ed-lists-one'; ?>">
                <?php if ( $trending ) : ?>
                    <section class="tk-ed-trending" aria-labelledby="tk-ed-trend-h">
                        <?php echo rodolfo_ed_head( 'tk-ed-trend-h', __( 'Trending', 'rodolfo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                        <ol class="tk-ed-ranked">
                            <?php foreach ( $trending as $post ) : ?>
                                <?php setup_postdata( $GLOBALS['post'] = $post ); ?>
                                <li><a class="tk-ed-ranked-title" href="<?php the_permalink(); ?>"><?php the_title(); ?></a><?php echo rodolfo_ed_byline(); // phpcs:ignore WordPress.Security.EscapeOutput ?></li>
                            <?php endforeach; ?>
                        </ol>
                    </section>
                <?php endif; ?>
                <?php if ( $popular ) : ?>
                    <section class="tk-ed-more" aria-labelledby="tk-ed-more-h">
                        <?php echo rodolfo_ed_head( 'tk-ed-more-h', __( 'Most read', 'rodolfo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                        <div class="tk-ed-more-grid">
                            <?php
                            foreach ( $popular as $post ) {
                                setup_postdata( $GLOBALS['post'] = $post );
                                echo rodolfo_ed_story( 'list' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in rodolfo_ed_story().
                            }
                            ?>
                        </div>
                    </section>
                <?php endif; ?>
                <?php wp_reset_postdata(); ?>
            </div>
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
