<?php
/**
 * Template Name: HTML Sitemap
 *
 * A human- and crawler-readable sitemap: Pages, Categories (with their post
 * counts) and Recent Posts as plain <a href> links. It complements the XML
 * sitemap WordPress serves at /wp-sitemap.xml. Created and linked automatically
 * by inc/setup.php and the footer.
 *
 * @package Rodolfo
 */

get_header();

if ( have_posts() ) {
    the_post(); // Prime the page so the title and id resolve.
}

$sitemap_posts = (int) apply_filters( 'rodolfo_sitemap_recent_posts', 100 );
?>

<main id="content" class="flex-grow max-w-[1400px] mx-auto px-4 md:px-8 w-full pt-8 md:pt-12 pb-8 md:pb-12">
    <?php if ( function_exists( 'rodolfo_breadcrumbs' ) ) { rodolfo_breadcrumbs(); } ?>

    <article id="post-<?php the_ID(); ?>" <?php post_class( 'tk-sm' ); ?>>
        <header class="tk-sm-head">
            <h1 class="tk-sm-title"><?php the_title(); ?></h1>
            <p class="tk-sm-lead">
                <?php
                printf(
                    /* translators: %s: link to the XML sitemap */
                    esc_html__( 'Every page, topic and recent article on this site. Search engines can also read the %s.', 'rodolfo' ),
                    '<a href="' . esc_url( function_exists( 'get_sitemap_url' ) ? get_sitemap_url( 'index' ) : home_url( '/wp-sitemap.xml' ) ) . '">' . esc_html__( 'XML sitemap', 'rodolfo' ) . '</a>'
                );
                ?>
            </p>
        </header>

        <?php
        $front_id = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
        $pages    = get_pages( array( 'sort_column' => 'menu_order,post_title', 'post_status' => 'publish', 'exclude' => $front_id ? array( $front_id ) : array() ) );
        $cats     = get_categories( array( 'orderby' => 'name', 'hide_empty' => true ) );
        ?>
        <div class="tk-sm-top">
            <section id="pages" class="tk-sm-card" aria-labelledby="pages-heading">
                <h2 id="pages-heading" class="tk-sm-h2"><?php esc_html_e( 'Pages', 'rodolfo' ); ?></h2>
                <ul class="tk-sm-list">
                    <li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'rodolfo' ); ?></a></li>
                    <?php foreach ( $pages as $sm_page ) : ?>
                        <?php
                        // Skip pages that must not be indexed (coming-soon stubs).
                        if ( function_exists( 'rodolfo_is_coming_soon' ) && rodolfo_is_coming_soon( $sm_page ) ) {
                            continue;
                        }
                        $depth = count( get_post_ancestors( $sm_page ) );
                        ?>
                        <li<?php echo $depth ? ' style="padding-left:' . (int) ( $depth * 1.25 * 16 ) . 'px"' : ''; ?>><a href="<?php echo esc_url( get_permalink( $sm_page ) ); ?>"><?php echo esc_html( get_the_title( $sm_page ) ); ?></a></li>
                    <?php endforeach; ?>
                    <?php if ( function_exists( 'rodolfo_tags_url' ) ) : ?>
                        <li><a href="<?php echo esc_url( rodolfo_tags_url() ); ?>"><?php esc_html_e( 'All tags', 'rodolfo' ); ?></a></li>
                    <?php endif; ?>
                </ul>
            </section>

            <?php if ( $cats ) : ?>
            <section id="categories" class="tk-sm-card" aria-labelledby="categories-heading">
                <h2 id="categories-heading" class="tk-sm-h2"><?php esc_html_e( 'Categories', 'rodolfo' ); ?></h2>
                <ul class="tk-sm-chips">
                    <?php foreach ( $cats as $sm_cat ) : ?>
                        <li><a href="<?php echo esc_url( get_category_link( $sm_cat->term_id ) ); ?>"><?php echo esc_html( $sm_cat->name ); ?> <span><?php echo (int) $sm_cat->count; ?></span></a></li>
                    <?php endforeach; ?>
                </ul>
            </section>
            <?php endif; ?>
        </div>

        <section id="posts" class="tk-sm-posts" aria-labelledby="posts-heading">
            <h2 id="posts-heading" class="tk-sm-h2 tk-sm-h2--big"><?php esc_html_e( 'Articles', 'rodolfo' ); ?></h2>
            <?php
            // Articles grouped under their category; without categories, one flat list.
            $groups = array();
            foreach ( $cats as $sm_cat ) {
                $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => $sitemap_posts, 'cat' => $sm_cat->term_id, 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
                if ( $ids ) {
                    $groups[] = array( $sm_cat, $ids );
                }
            }
            if ( ! $groups ) {
                $ids = get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'fields' => 'ids', 'numberposts' => $sitemap_posts, 'ignore_sticky_posts' => true, 'no_found_rows' => true ) );
                if ( $ids ) {
                    $groups[] = array( null, $ids );
                }
            }
            ?>
            <div class="tk-sm-groups">
                <?php foreach ( $groups as $group ) : ?>
                    <div class="tk-sm-card">
                        <?php if ( $group[0] ) : ?>
                            <h3 class="tk-sm-h3"><a href="<?php echo esc_url( get_category_link( $group[0]->term_id ) ); ?>"><?php echo esc_html( $group[0]->name ); ?></a></h3>
                        <?php endif; ?>
                        <ul class="tk-sm-list tk-sm-list--posts">
                            <?php foreach ( $group[1] as $sm_id ) : ?>
                                <li>
                                    <a href="<?php echo esc_url( get_permalink( $sm_id ) ); ?>"><?php echo esc_html( get_the_title( $sm_id ) ); ?></a>
                                    <time datetime="<?php echo esc_attr( get_the_date( 'c', $sm_id ) ); ?>"><?php echo esc_html( get_the_date( '', $sm_id ) ); ?></time>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    </article>
</main>

<?php get_footer(); ?>
