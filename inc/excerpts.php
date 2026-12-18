<?php
/**
 * Display-only, link-aware excerpts. Core metadata and feed excerpts stay unchanged.
 * @package Rodolfo
 */
defined( 'ABSPATH' ) || exit;

/** Trim a sanitised anchor-only fragment without splitting HTML or entities. */
function rodolfo_trim_link_excerpt( $html, $limit ) {
    $limit = max( 1, (int) $limit );
    $chars = function_exists( 'wp_get_word_count_type' ) && 0 === strpos( wp_get_word_count_type(), 'characters' );
    $out = '';
    $count = 0;
    $open = false;
    $truncated = false;
    $in_word = false;
    foreach ( wp_html_split( $html ) as $part ) {
        if ( '' === $part ) {
            continue;
        }
        if ( preg_match( '/^<a(?:\s|>)/i', $part ) ) {
            if ( $count >= $limit && ( $chars || ! $in_word ) ) {
                $truncated = true;
                break;
            }
            $out .= $part;
            $open = true;
            continue;
        }
        if ( preg_match( '/^<\/a\s*>/i', $part ) ) {
            if ( $open ) {
                $out .= '</a>';
                $open = false;
            }
            continue;
        }
        if ( $chars ) {
            preg_match_all( '/&(?:#\d+|#x[0-9a-f]+|[a-z][a-z0-9]*);|\X/iu', $part, $matches );
            $tokens = $matches[0];
        } else {
            $tokens = preg_split( '/(\s+)/u', $part, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
        }
        foreach ( (array) $tokens as $token ) {
            if ( preg_match( '/^\s+$/u', $token ) ) {
                $out .= ' ';
                $in_word = false;
                continue;
            }
            if ( $chars || ! $in_word ) {
                if ( $count >= $limit ) {
                    $truncated = true;
                    break 2;
                }
                ++$count;
            }
            $out .= $token;
            $in_word = true;
        }
    }
    if ( $open ) {
        $out = rtrim( $out ) . '</a>';
    }
    return trim( $out ) . ( $truncated ? '…' : '' );
}

/**
 * Render stored manual excerpts or a bounded teaser from post content.
 * Do not execute shortcodes or dynamic blocks. Preserve editorial anchor URLs,
 * text and rel attributes; allow only safe link protocols and inline anchors.
 * @param int|WP_Post|null $post Post.
 * @param int|null $length Override automatic excerpt length.
 * @return string Sanitised inline HTML.
 */
function rodolfo_link_excerpt( $post = null, $length = null ) {
    $post = get_post( $post );
    if ( ! $post ) {
        return '';
    }
    if ( post_password_required( $post ) ) {
        return esc_html( wp_strip_all_tags( get_the_excerpt( $post ) ) );
    }
    $manual = '' !== trim( $post->post_excerpt );
    $html = $manual ? get_the_excerpt( $post ) : $post->post_content;
    if ( ! $manual ) {
        $parts = preg_split( '/<!--more(?:.*?)?-->/s', $html, 2 );
        $html = $parts[0];
    }
    $html = strip_shortcodes( $html );
    if ( function_exists( 'rodolfo_fn_strip' ) ) {
        $html = rodolfo_fn_strip( $html );
    }
    $html = preg_replace( '~<(script|style|template|iframe|noscript)\b[^>]*>.*?</\1\s*>~is', ' ', $html );
    $html = preg_replace( '/<!--.*?-->/s', ' ', $html );
    $html = preg_replace( '~</?(?:address|article|aside|blockquote|div|figcaption|figure|h[1-6]|li|ol|p|section|table|td|th|tr|ul|br)\b[^>]*>~i', ' ', $html );
    $html = str_replace( array( '&nbsp;', '&#160;', '&#xA0;', "\xc2\xa0" ), ' ', $html );
    $allowed = array( 'a' => array( 'href' => true, 'title' => true, 'rel' => true ) );
    $protocols = array( 'http', 'https', 'mailto', 'tel' );
    $html = wp_kses( $html, $allowed, $protocols );
    $html = force_balance_tags( wp_kses( make_clickable( $html ), $allowed, $protocols ) );
    if ( ! $manual ) {
        $length = null === $length ? (int) apply_filters( 'excerpt_length', 55 ) : (int) $length;
        $html = rodolfo_trim_link_excerpt( $html, $length );
    }
    if ( get_post_meta( $post->ID, '_theme_nofollow_external', true ) ) {
        $html = rodolfo_add_rel_to_external_links( $html, array( 'nofollow' ) );
    }
    return trim( wp_kses( $html, $allowed, $protocols ) );
}
