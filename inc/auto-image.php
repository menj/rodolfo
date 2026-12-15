<?php
/**
 * Automatic featured images.
 *
 * A published post without a featured image gets one, without anyone editing
 * the post. In order:
 *
 *   1. the first image already inside the post content;
 *   2. a stock photo found on Pexels or Pixabay from the post title (then its
 *      first category), downloaded into the Media Library;
 *   3. at display time only: the fallback image chosen in Settings → Auto
 *      images. Nothing is saved for this one, so changing it updates every post.
 *
 * Steps 1 and 2 run in the background (WP-Cron) a few seconds after publishing,
 * so saving a post is never slowed down by a network call. Each post is tried
 * once. Settings → Auto images also has a "Fill missing now" button for old posts.
 *
 * API keys live in the database (Settings → Auto images) or, preferably, in
 * wp-config.php as RODOLFO_PEXELS_KEY / RODOLFO_PIXABAY_KEY. They are never part
 * of the theme files, never printed back into the page and never logged.
 *
 * @package Rodolfo
 */

defined( 'ABSPATH' ) || exit;

const RODOLFO_AI_TRIED_META  = '_rodolfo_ai_tried';
const RODOLFO_AI_SOURCE_META = '_rodolfo_ai_source';
const RODOLFO_AI_BATCH       = 10;

/** API key for a provider: wp-config constant first, then the saved option. */
function rodolfo_ai_key( $provider ) {
    $const = 'pexels' === $provider ? 'RODOLFO_PEXELS_KEY' : 'RODOLFO_PIXABAY_KEY';
    if ( defined( $const ) && '' !== (string) constant( $const ) ) {
        return trim( (string) constant( $const ) );
    }
    return trim( (string) get_option( 'rodolfo_ai_' . $provider . '_key', '' ) );
}

/** Is automatic filling switched on? Off until it is saved on once. */
function rodolfo_ai_enabled() {
    return '1' === (string) get_option( 'rodolfo_ai_enabled', '0' );
}

/** Post types that get automatic images. */
function rodolfo_ai_post_types() {
    return apply_filters( 'rodolfo_ai_post_types', array( 'post' ) );
}

/** First <img src> in HTML, or ''. */
function rodolfo_ai_first_image_url( $html ) {
    if ( preg_match( '/<img\b[^>]*?\bsrc\s*=\s*["\']([^"\']+)["\']/i', (string) $html, $m ) ) {
        return esc_url_raw( html_entity_decode( $m[1] ) );
    }
    return '';
}

/** Words from a title that make a usable search query (max 6, no tiny words). */
function rodolfo_ai_query( $title ) {
    $title = wp_strip_all_tags( (string) $title );
    $title = preg_replace( '/[^\p{L}\p{N}\s]+/u', ' ', $title );
    $words = array_filter( preg_split( '/\s+/u', trim( (string) $title ) ) ?: array(), function ( $w ) {
        return ( function_exists( 'mb_strlen' ) ? mb_strlen( $w ) : strlen( $w ) ) > 2;
    } );
    return implode( ' ', array_slice( array_values( $words ), 0, 6 ) );
}

/**
 * Search one provider. Returns array( url, credit, page ) or null.
 */
function rodolfo_ai_search( $provider, $query ) {
    $key = rodolfo_ai_key( $provider );
    if ( '' === $key || '' === $query ) {
        return null;
    }
    if ( 'pexels' === $provider ) {
        $res = wp_remote_get(
            add_query_arg( array( 'query' => $query, 'orientation' => 'landscape', 'size' => 'large', 'per_page' => 5 ), 'https://api.pexels.com/v1/search' ),
            array( 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 1024 * 1024, 'headers' => array( 'Authorization' => $key ) )
        );
        if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
            return null;
        }
        $data = json_decode( wp_remote_retrieve_body( $res ), true );
        $hit  = isset( $data['photos'][0] ) ? $data['photos'][0] : null;
        if ( ! $hit || empty( $hit['src']['large2x'] ) ) {
            return null;
        }
        return array(
            'url'    => esc_url_raw( $hit['src']['large2x'] ),
            'credit' => sprintf( 'Photo by %s on Pexels', sanitize_text_field( $hit['photographer'] ?? '' ) ),
            'page'   => esc_url_raw( $hit['url'] ?? '' ),
        );
    }
    $res = wp_remote_get(
        add_query_arg( array( 'key' => $key, 'q' => $query, 'image_type' => 'photo', 'orientation' => 'horizontal', 'safesearch' => 'true', 'per_page' => 5 ), 'https://pixabay.com/api/' ),
        array( 'timeout' => 15, 'redirection' => 0, 'limit_response_size' => 1024 * 1024 )
    );
    if ( is_wp_error( $res ) || 200 !== (int) wp_remote_retrieve_response_code( $res ) ) {
        return null;
    }
    $data = json_decode( wp_remote_retrieve_body( $res ), true );
    $hit  = isset( $data['hits'][0] ) ? $data['hits'][0] : null;
    if ( ! $hit || empty( $hit['largeImageURL'] ) ) {
        return null;
    }
    return array(
        'url'    => esc_url_raw( $hit['largeImageURL'] ),
        'credit' => sprintf( 'Image by %s on Pixabay', sanitize_text_field( $hit['user'] ?? '' ) ),
        'page'   => esc_url_raw( $hit['pageURL'] ?? '' ),
    );
}

/** Download a remote image into the Media Library; returns the attachment ID or 0. */
function rodolfo_ai_sideload( $url, $post_id, $caption = '' ) {
    if ( '' === $url ) {
        return 0;
    }
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/media.php';
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $id = media_sideload_image( $url, $post_id, get_the_title( $post_id ), 'id' );
    if ( is_wp_error( $id ) || ! $id ) {
        return 0;
    }
    if ( '' !== $caption ) {
        wp_update_post( array( 'ID' => $id, 'post_excerpt' => $caption ) );
    }
    return (int) $id;
}

/**
 * Give one post a featured image. Returns the source used ('content', 'pexels',
 * 'pixabay') or '' when nothing was found. Safe to call repeatedly.
 */
function rodolfo_ai_fill_post( $post_id ) {
    $post = get_post( $post_id );
    if ( ! $post || ! in_array( $post->post_type, rodolfo_ai_post_types(), true ) || 'publish' !== $post->post_status || ! empty( $post->post_password ) ) {
        return '';
    }
    if ( rodolfo_ai_has_real_thumbnail( $post_id ) ) {
        return '';
    }
    update_post_meta( $post_id, RODOLFO_AI_TRIED_META, time() );

    // 1. First image in the content: reuse the Media Library copy when there is one.
    $url = rodolfo_ai_first_image_url( $post->post_content );
    if ( '' !== $url ) {
        $att = attachment_url_to_postid( $url );
        if ( ! $att ) {
            $home = wp_parse_url( home_url(), PHP_URL_HOST );
            $host = wp_parse_url( $url, PHP_URL_HOST );
            $att  = $host && $host !== $home ? rodolfo_ai_sideload( $url, $post_id ) : 0;
        }
        if ( $att ) {
            set_post_thumbnail( $post_id, $att );
            update_post_meta( $post_id, RODOLFO_AI_SOURCE_META, 'content' );
            return 'content';
        }
    }

    // 2. Stock photo from the title, then from the first category.
    $queries = array( rodolfo_ai_query( $post->post_title ) );
    $cats    = get_the_category( $post_id );
    if ( $cats && 1 !== (int) $cats[0]->term_id ) { // term 1 is "Uncategorized"
        $queries[] = rodolfo_ai_query( $cats[0]->name );
    }
    foreach ( array( 'pexels', 'pixabay' ) as $provider ) {
        foreach ( array_unique( array_filter( $queries ) ) as $q ) {
            $hit = rodolfo_ai_search( $provider, $q );
            if ( $hit ) {
                $att = rodolfo_ai_sideload( $hit['url'], $post_id, $hit['credit'] );
                if ( $att ) {
                    set_post_thumbnail( $post_id, $att );
                    update_post_meta( $post_id, RODOLFO_AI_SOURCE_META, $provider );
                    return $provider;
                }
            }
        }
    }
    return '';
}

/** Queue a background fill when a post is published without an image. */
function rodolfo_ai_on_save( $post_id, $post ) {
    if ( ! rodolfo_ai_enabled() || wp_is_post_revision( $post_id ) || wp_is_post_autosave( $post_id ) ) {
        return;
    }
    if ( ! $post || 'publish' !== $post->post_status || ! in_array( $post->post_type, rodolfo_ai_post_types(), true ) || ! empty( $post->post_password ) ) {
        return;
    }
    if ( rodolfo_ai_has_real_thumbnail( $post_id ) || get_post_meta( $post_id, RODOLFO_AI_TRIED_META, true ) ) {
        return;
    }
    if ( ! wp_next_scheduled( 'rodolfo_ai_fill_event', array( (int) $post_id ) ) ) {
        wp_schedule_single_event( time() + 5, 'rodolfo_ai_fill_event', array( (int) $post_id ) );
    }
}
add_action( 'save_post', 'rodolfo_ai_on_save', 20, 2 );
/** Queued jobs must respect the current setting, not the setting at enqueue time. */
function rodolfo_ai_run_queued( $post_id ) {
    if ( rodolfo_ai_enabled() ) {
        rodolfo_ai_fill_post( $post_id );
    }
}
add_action( 'rodolfo_ai_fill_event', 'rodolfo_ai_run_queued' );

/**
 * Background backfill: a few posts per run, then again 30 seconds later until
 * none are left (each post is tried once, so this always ends). Started by
 * saving Settings -> Auto images with filling switched on.
 */
function rodolfo_ai_backfill() {
    if ( ! rodolfo_ai_enabled() ) {
        return;
    }
    foreach ( rodolfo_ai_missing_ids( 3 ) as $id ) {
        rodolfo_ai_fill_post( $id );
    }
    if ( rodolfo_ai_missing_ids( 1 ) ) {
        wp_schedule_single_event( time() + 30, 'rodolfo_ai_backfill_event' );
    }
}
add_action( 'rodolfo_ai_backfill_event', 'rodolfo_ai_backfill' );

/** Read real thumbnail metadata without the display-only fallback. */
function rodolfo_ai_has_real_thumbnail( $post_id ) {
    $priority = has_filter( 'get_post_metadata', 'rodolfo_ai_fallback_thumbnail' );
    if ( false !== $priority ) {
        remove_filter( 'get_post_metadata', 'rodolfo_ai_fallback_thumbnail', $priority );
    }
    try {
        return has_post_thumbnail( $post_id );
    } finally {
        if ( false !== $priority ) {
            add_filter( 'get_post_metadata', 'rodolfo_ai_fallback_thumbnail', $priority, 4 );
        }
    }
}

/** Fallback image at display time (front end only, nothing saved). */
function rodolfo_ai_fallback_thumbnail( $value, $object_id, $meta_key, $single ) {
    if ( '_thumbnail_id' !== $meta_key || is_admin() || wp_doing_cron() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || null !== $value ) {
        return $value;
    }
    static $busy = false;
    if ( $busy ) {
        return $value;
    }
    $fallback = absint( get_option( 'rodolfo_ai_fallback_id', 0 ) );
    if ( ! $fallback || ! wp_attachment_is_image( $fallback ) || ! in_array( get_post_type( $object_id ), rodolfo_ai_post_types(), true ) ) {
        return $value;
    }
    $busy = true;
    $own  = get_post_meta( $object_id, '_thumbnail_id', true );
    $busy = false;
    return $own ? $value : ( $single ? $fallback : array( $fallback ) );
}
add_filter( 'get_post_metadata', 'rodolfo_ai_fallback_thumbnail', 10, 4 );

/* ---- Settings page -------------------------------------------------------- */

function rodolfo_ai_menu() {
    add_options_page( __( 'Auto images', 'rodolfo' ), __( 'Auto images', 'rodolfo' ), 'manage_options', 'rodolfo-auto-images', 'rodolfo_ai_page' );
}
add_action( 'admin_menu', 'rodolfo_ai_menu' );

/** Posts of the covered types that are published, have no image and were not tried. */
function rodolfo_ai_missing_ids( $limit ) {
    return get_posts( array(
        'post_type'      => rodolfo_ai_post_types(),
        'post_status'    => 'publish',
        'has_password'   => false,
        'fields'         => 'ids',
        'posts_per_page' => (int) $limit,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'no_found_rows'  => true,
        'meta_query'     => array(
            'relation' => 'AND',
            array( 'key' => '_thumbnail_id', 'compare' => 'NOT EXISTS' ),
            array( 'key' => RODOLFO_AI_TRIED_META, 'compare' => 'NOT EXISTS' ),
        ),
    ) );
}

function rodolfo_ai_handle_post() {
    if ( ! current_user_can( 'manage_options' ) ) {
        wp_die( esc_html__( 'You are not allowed to do this.', 'rodolfo' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'rodolfo_ai_save' );
    $notice = 'saved';
    if ( isset( $_POST['rodolfo_ai_fill_now'] ) ) {
        $done = 0;
        foreach ( rodolfo_ai_missing_ids( RODOLFO_AI_BATCH ) as $id ) {
            if ( '' !== rodolfo_ai_fill_post( $id ) ) {
                $done++;
            }
        }
        $notice = 'filled-' . $done;
    } else {
        update_option( 'rodolfo_ai_enabled', isset( $_POST['rodolfo_ai_enabled'] ) ? '1' : '0' );
        if ( isset( $_POST['rodolfo_ai_enabled'] ) && ! wp_next_scheduled( 'rodolfo_ai_backfill_event' ) ) {
            wp_schedule_single_event( time() + 5, 'rodolfo_ai_backfill_event' ); // fills existing posts on its own.
        }
        update_option( 'rodolfo_ai_fallback_id', absint( $_POST['rodolfo_ai_fallback_id'] ?? 0 ) );
        // A blank key field keeps the saved key; "clear" removes it.
        foreach ( array( 'pexels', 'pixabay' ) as $p ) {
            if ( ! empty( $_POST[ 'rodolfo_ai_' . $p . '_clear' ] ) ) {
                delete_option( 'rodolfo_ai_' . $p . '_key' );
            } elseif ( ! empty( $_POST[ 'rodolfo_ai_' . $p . '_key' ] ) ) {
                update_option( 'rodolfo_ai_' . $p . '_key', preg_replace( '/[^A-Za-z0-9_\-]/', '', wp_unslash( $_POST[ 'rodolfo_ai_' . $p . '_key' ] ) ), false );
            }
        }
    }
    wp_safe_redirect( add_query_arg( array( 'page' => 'rodolfo-auto-images', 'ai' => $notice ), admin_url( 'options-general.php' ) ) );
    exit;
}
add_action( 'admin_post_rodolfo_ai_save', 'rodolfo_ai_handle_post' );

function rodolfo_ai_page() {
    if ( ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $missing = count( rodolfo_ai_missing_ids( 500 ) );
    $notice  = isset( $_GET['ai'] ) ? sanitize_text_field( wp_unslash( $_GET['ai'] ) ) : '';
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Auto images', 'rodolfo' ); ?></h1>
        <?php if ( 'saved' === $notice ) : ?>
            <div class="notice notice-success"><p><?php esc_html_e( 'Saved.', 'rodolfo' ); ?></p></div>
        <?php elseif ( 0 === strpos( $notice, 'filled-' ) ) : ?>
            <div class="notice notice-success"><p><?php echo esc_html( sprintf( /* translators: %d: posts */ __( 'Added images to %d posts. Run it again for the next batch.', 'rodolfo' ), (int) substr( $notice, 7 ) ) ); ?></p></div>
        <?php endif; ?>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="rodolfo_ai_save">
            <?php wp_nonce_field( 'rodolfo_ai_save' ); ?>
            <table class="form-table" role="presentation">
                <tr><th scope="row"><?php esc_html_e( 'Fill new posts automatically', 'rodolfo' ); ?></th>
                    <td><label><input type="checkbox" name="rodolfo_ai_enabled" value="1" <?php checked( rodolfo_ai_enabled() ); ?>> <?php esc_html_e( 'When a post is published without a featured image, add one in the background.', 'rodolfo' ); ?></label></td></tr>
                <?php foreach ( array( 'pexels' => 'Pexels', 'pixabay' => 'Pixabay' ) as $p => $label ) :
                    $const = 'pexels' === $p ? 'RODOLFO_PEXELS_KEY' : 'RODOLFO_PIXABAY_KEY'; ?>
                <tr><th scope="row"><label for="rodolfo_ai_<?php echo esc_attr( $p ); ?>_key"><?php echo esc_html( $label ); ?> API key</label></th>
                    <td>
                        <?php if ( defined( $const ) ) : ?>
                            <em><?php echo esc_html( sprintf( /* translators: %s: constant */ __( 'Set in wp-config.php (%s).', 'rodolfo' ), $const ) ); ?></em>
                        <?php else : ?>
                            <input type="password" autocomplete="off" class="regular-text" id="rodolfo_ai_<?php echo esc_attr( $p ); ?>_key" name="rodolfo_ai_<?php echo esc_attr( $p ); ?>_key" placeholder="<?php echo '' !== rodolfo_ai_key( $p ) ? esc_attr__( 'Saved — leave blank to keep', 'rodolfo' ) : ''; ?>">
                            <?php if ( '' !== rodolfo_ai_key( $p ) ) : ?>
                                <label><input type="checkbox" name="rodolfo_ai_<?php echo esc_attr( $p ); ?>_clear" value="1"> <?php esc_html_e( 'Remove saved key', 'rodolfo' ); ?></label>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td></tr>
                <?php endforeach; ?>
                <tr><th scope="row"><label for="rodolfo_ai_fallback_id"><?php esc_html_e( 'Fallback image ID', 'rodolfo' ); ?></label></th>
                    <td><input type="number" min="0" class="small-text" id="rodolfo_ai_fallback_id" name="rodolfo_ai_fallback_id" value="<?php echo esc_attr( (string) absint( get_option( 'rodolfo_ai_fallback_id', 0 ) ) ); ?>">
                        <p class="description"><?php esc_html_e( 'Media Library attachment ID shown for posts that still have no image. Nothing is saved on the posts. 0 = none.', 'rodolfo' ); ?></p></td></tr>
            </table>
            <?php submit_button( __( 'Save', 'rodolfo' ) ); ?>
        </form>
        <hr>
        <form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
            <input type="hidden" name="action" value="rodolfo_ai_save">
            <?php wp_nonce_field( 'rodolfo_ai_save' ); ?>
            <h2><?php esc_html_e( 'Existing posts', 'rodolfo' ); ?></h2>
            <p><?php echo esc_html( sprintf( /* translators: %d: posts */ __( '%d published posts have no featured image and have not been tried yet.', 'rodolfo' ), $missing ) ); ?></p>
            <?php submit_button( sprintf( /* translators: %d: batch size */ __( 'Fill missing now (%d at a time)', 'rodolfo' ), RODOLFO_AI_BATCH ), 'secondary', 'rodolfo_ai_fill_now' ); ?>
        </form>
        <p class="description"><?php esc_html_e( 'Stock photos are credited in the image caption. Check the Pexels and Pixabay licence terms for your use.', 'rodolfo' ); ?></p>
    </div>
    <?php
}
