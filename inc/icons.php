<?php
/**
 * Inline SVG icon library — Lucide (https://lucide.dev, ISC licence), rendered server-side.
 *
 * Extracted verbatim from functions.php in 3.4.0 — a pure structural move,
 *
 * @package Rodolfo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ============================================================
// INLINE SVG ICONS — Lucide (https://lucide.dev, ISC licence)
// Rendered server-side: no CDN request, no icon flash, works without JS.
// ============================================================
function rodolfo_icon( $name, $class = 'w-4 h-4' ) {
    static $icons = array(
        'search'        => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'link'          => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
        'bluesky'       => '<path d="M6.6 3.4C9 5.2 11.5 8.8 12 10.7c.5-1.9 3-5.5 5.4-7.3 1.7-1.3 4.6-2.3 4.6.9 0 .7-.4 5.6-.7 6.4-.8 2.6-3.5 3.3-5.9 2.9 4.3.7 5.4 3.2 3 5.6-4.4 4.6-6.3-1.2-6.8-2.7-.5 1.5-2.4 7.3-6.8 2.7-2.4-2.5-1.3-4.9 3-5.6-2.4.4-5.1-.3-5.9-2.9-.3-.8-.7-5.7-.7-6.4 0-3.2 2.9-2.2 4.6-.9Z"/>',
        'mastodon'      => '<path d="M21.6 13.4C21.6 8.4 20.5 5 18.4 3.6c-1.3-.9-3.3-1.3-6-1.4h-.1c-2.7 0-4.7.5-6 1.4-2.1 1.4-3.2 4.8-3.2 9.8 0 1.3.1 2.5.4 3.5.6 2.4 2.4 3.9 5.1 4.4 1.3.3 2.7.3 4 .1.6-.1 1.2-.2 1.9-.4.3-.1.5-.2.6-.3l-.1-1.4c-1 .3-2.1.4-3.2.4-1.9 0-3.4-.5-3.9-2.7 1.7.5 3.4.6 5.1.5 1.4-.1 2.7-.4 3.6-.6.8-.2 1.5-.5 2-.7 1.6-.8 2.4-2 2.4-3.7l.1-.6Z"/><path d="M16 8v5"/><path d="M12 8v5"/><path d="M8 8v5"/>',
        'eye'           => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
        'tag'           => '<path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/>',
        'rss'           => '<path d="M4 11a9 9 0 0 1 9 9"/><path d="M4 4a16 16 0 0 1 16 16"/><circle cx="5" cy="19" r="1"/>',
        'moon'          => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'sun'           => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/>',
        'clock'         => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'calendar'      => '<path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/>',
        'share-2'       => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" x2="15.42" y1="13.51" y2="17.49"/><line x1="15.41" x2="8.59" y1="6.51" y2="10.49"/>',
        'bookmark'      => '<path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16z"/>',
        'chevron-left'  => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'file-x'        => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="m14.5 12.5-5 5"/><path d="m9.5 12.5 5 5"/>',
        'image'         => '<rect width="18" height="18" x="3" y="3" rx="2" ry="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.086-3.086a2 2 0 0 0-2.828 0L6 21"/>',
        'arrow-left'    => '<path d="m12 19-7-7 7-7"/><path d="M19 12H5"/>',
        'github'        => '<path d="M15 22v-4a4.8 4.8 0 0 0-1-3.5c3 0 6-2 6-5.5.08-1.25-.27-2.48-1-3.5.28-1.15.28-2.35 0-3.5 0 0-1 0-3 1.5-2.64-.5-5.36-.5-8 0C6 2 5 2 5 2c-.3 1.15-.3 2.35 0 3.5A5.403 5.403 0 0 0 4 9c0 3.5 3 5.5 6 5.5-.39.49-.68 1.05-.85 1.65-.17.6-.22 1.23-.15 1.85v4"/><path d="M9 18c-4.51 2-5-2-7-2"/>',
        'twitter'       => '<path d="M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z"/>',
        'heart'         => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.29 1.51 4.04 3 5.5l7 7Z"/>',
        'layers'        => '<path d="m12.83 2.18a2 2 0 0 0-1.66 0L2.6 6.08a1 1 0 0 0 0 1.83l8.58 3.91a2 2 0 0 0 1.66 0l8.58-3.9a1 1 0 0 0 0-1.83Z"/><path d="m22 12.18-9.17 4.16a2 2 0 0 1-1.66 0L2 12.18"/><path d="m22 17.18-9.17 4.16a2 2 0 0 1-1.66 0L2 17.18"/>',
        'email'         => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
        'linkedin'      => '<path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"/><rect width="4" height="12" x="2" y="9"/><circle cx="4" cy="4" r="2"/>',
        'facebook'      => '<path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"/>',
        'instagram'     => '<rect width="20" height="20" x="2" y="2" rx="5" ry="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" x2="17.51" y1="6.5" y2="6.5"/>',
        'youtube'       => '<path d="M2.5 17a24.12 24.12 0 0 1 0-10 2 2 0 0 1 1.4-1.4 49.56 49.56 0 0 1 16.2 0A2 2 0 0 1 21.5 7a24.12 24.12 0 0 1 0 10 2 2 0 0 1-1.4 1.4 49.55 49.55 0 0 1-16.2 0A2 2 0 0 1 2.5 17"/><path d="m10 15 5-3-5-3z"/>',
        'threads'       => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
        'tiktok'        => '<path fill="currentColor" stroke="none" d="M16.6 3c.4 2.1 1.9 3.7 4.4 3.9v3.2c-1.7 0-3.2-.5-4.4-1.4v6.4c0 3.8-2.9 6.3-6.3 6.3A6.05 6.05 0 0 1 4 15.3c0-3.5 2.9-6.1 6.5-5.9v3.3c-1.7-.3-3.2.9-3.2 2.6 0 1.6 1.3 2.8 2.9 2.8 1.7 0 3-1.2 3-3.1V3h3.4z"/>',
        'pinterest'     => '<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-3.8 19.3c-.1-.8-.2-2.1 0-3l1.2-4.9s-.3-.6-.3-1.5c0-1.4.8-2.5 1.9-2.5.9 0 1.3.7 1.3 1.4 0 .9-.6 2.2-.9 3.4-.2 1 .5 1.9 1.6 1.9 1.9 0 3.3-2 3.3-4.9 0-2.6-1.8-4.4-4.5-4.4a4.6 4.6 0 0 0-4.8 4.6c0 .9.4 1.9.8 2.4a.3.3 0 0 1 .1.3l-.3 1.2c0 .2-.2.2-.4.1-1.3-.6-2.2-2.6-2.2-4.1 0-3.4 2.4-6.4 7-6.4 3.7 0 6.6 2.6 6.6 6.2 0 3.7-2.3 6.6-5.5 6.6-1.1 0-2.1-.6-2.5-1.2l-.7 2.6c-.2.9-.9 2.1-1.3 2.8A10 10 0 1 0 12 2z"/>',
        'reddit'        => '<path fill="currentColor" stroke="none" d="M22 11.5c0-1.1-.9-2-2-2-.5 0-1 .2-1.4.6-1.4-1-3.3-1.6-5.4-1.7l1-4.4 3.1.7a1.5 1.5 0 1 0 .2-1l-3.6-.8c-.3-.1-.5.1-.6.4l-1.1 5c-2.1.1-4 .7-5.4 1.7-.4-.4-.9-.6-1.4-.6-1.1 0-2 .9-2 2 0 .8.4 1.4 1 1.8v.5c0 3 3.4 5.5 7.6 5.5s7.6-2.5 7.6-5.5v-.5c.6-.4 1-1 1-1.8zM8.5 13a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0zm7.1 4.1c-.9.9-2.4 1-3.6 1s-2.7-.1-3.6-1a.4.4 0 0 1 .6-.6c.6.6 1.9.8 3 .8s2.4-.2 3-.8a.4.4 0 1 1 .6.6zm-.1-2.6a1.5 1.5 0 1 1 0-3 1.5 1.5 0 0 1 0 3z"/>',
        'whatsapp'      => '<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15L2 22l5.2-1.4A10 10 0 1 0 12 2zm0 18.2c-1.5 0-3-.4-4.3-1.2l-.3-.2-3.1.8.8-3-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1-.2.2-.6.8-.8 1-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.4-3c-.3-.4 0-.5.1-.7l.4-.5c.1-.2.1-.3 0-.5s-.6-1.4-.8-1.9c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3-.2.3-.9.9-.9 2.2s.9 2.5 1.1 2.7c.1.2 1.9 2.9 4.6 4.1.6.3 1.1.4 1.5.6.6.2 1.2.2 1.6.1.5-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.2-1.2-.1-.2-.3-.2-.5-.3z"/>',
        'telegram'      => '<path fill="currentColor" stroke="none" d="M21.9 4.6c.3-1.2-.9-2.2-2-1.7L3 9.9c-1.2.5-1.1 2.2.1 2.6l4.7 1.4 1.7 5.4c.3 1 1.6 1.3 2.3.5l2.5-2.5 4.6 3.4c.9.7 2.2.2 2.4-.9l3-15.2zM9.4 13.9l8.5-5.4c.4-.3.9.3.5.6l-7 6.5-.3 3.1-1.7-4.8z"/>',
        'medium'        => '<path fill="currentColor" stroke="none" d="M7 5a7 7 0 1 0 0 14A7 7 0 0 0 7 5zm11 .5c-1.8 0-3.2 2.9-3.2 6.5s1.4 6.5 3.2 6.5 3.2-2.9 3.2-6.5-1.4-6.5-3.2-6.5zm4.9.7c-.6 0-1.1 2.6-1.1 5.8s.5 5.8 1.1 5.8S24 15.2 24 12s-.5-5.8-1.1-5.8z"/>',
        'substack'      => '<path fill="currentColor" stroke="none" d="M4 3h16v2.5H4V3zm0 4.5h16V10H4V7.5zM4 12h16v9l-8-4.5L4 21v-9z"/>',
        'menu'          => '<line x1="4" x2="20" y1="12" y2="12"/><line x1="4" x2="20" y1="6" y2="6"/><line x1="4" x2="20" y1="18" y2="18"/>',
        'x'             => '<path d="M18 6 6 18"/><path d="m6 6 12 12"/>',
        'message-circle' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    );
    if ( ! isset( $icons[ $name ] ) ) {
        return '';
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="' . esc_attr( $class ) . '" aria-hidden="true" focusable="false">' . $icons[ $name ] . '</svg>';
}

// ============================================================
// SOCIAL & PLATFORM ICONS — assets/icons/social/*.svg
// Filled single-colour brand marks (see LICENSE.txt in that folder), inlined
// so they take currentColor and cost no extra request. Keys without a file
// (email, website) fall back to the Lucide line icons above.
// ============================================================

/**
 * Map a social key to its icon file name, or '' when the pack has none.
 * Option keys stay stable (rodolfo_social_twitter) while the art follows the
 * brand (x.svg).
 */
function rodolfo_social_icon_file( $key ) {
    $aliases = array(
        'twitter' => 'x',
        'wporg'   => 'wordpress-profile',
    );
    $file = isset( $aliases[ $key ] ) ? $aliases[ $key ] : (string) $key;
    if ( ! preg_match( '/^[a-z0-9-]+$/', $file ) ) {
        return '';
    }
    return is_readable( get_template_directory() . '/assets/icons/social/' . $file . '.svg' ) ? $file : '';
}

/**
 * Inline SVG for a social platform.
 *
 * @param string $key   Platform key from rodolfo_social_platforms() or an author link.
 * @param string $class Classes for the <svg>.
 * @return string Markup, or '' when neither the pack nor Lucide knows the key.
 */
function rodolfo_social_icon( $key, $class = 'w-4 h-4' ) {
    static $cache = array();

    $file = rodolfo_social_icon_file( $key );
    if ( '' === $file ) {
        return rodolfo_icon( 'website' === $key ? 'link' : $key, $class );
    }
    if ( ! isset( $cache[ $file ] ) ) {
        $svg = (string) file_get_contents( get_template_directory() . '/assets/icons/social/' . $file . '.svg' );
        $vb  = preg_match( '/viewBox="([0-9. -]+)"/', $svg, $m ) ? $m[1] : '0 0 24 24';
        $in  = preg_match( '#<svg[^>]*>(.*)</svg>#s', $svg, $m ) ? $m[1] : '';
        $in  = preg_replace( '/<!--.*?-->/s', '', $in );
        $cache[ $file ] = array( $vb, $in );
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="' . esc_attr( $cache[ $file ][0] ) . '" fill="currentColor" class="' . esc_attr( $class ) . '" aria-hidden="true" focusable="false">' . $cache[ $file ][1] . '</svg>';
}
