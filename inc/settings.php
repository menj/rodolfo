<?php
/**
 * Settings data layer: option registry, sanitizer map, and registration.
 *
 * This is the contract every other module writes against: an option only
 * persists if it appears in rodolfo_option_sanitizers(). Kept separate from the
 * admin UI so the rules can be read without wading through 700 lines of markup.
 *
 * Extracted from inc/options-page.php in 3.8.0 — a pure structural move, no
 *
 * @package Rodolfo
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Labels for the optional-module whitelist (slugs in functions.php:
 * RODOLFO_OPTIONAL_MODULES — the loader needs them before any module loads).
 * Rendered by the Features tab; each maps to a rodolfo_disable_<slug> option.
 */
function rodolfo_optional_modules() {
    $labels = array(
        'toc'              => __( 'Table of contents', 'rodolfo' ),
        'related-posts'    => __( 'Related posts', 'rodolfo' ),
        'search-palette'   => __( '⌘K search palette', 'rodolfo' ),
        'tags'             => __( 'Virtual /tags/ page', 'rodolfo' ),
        'unlist'           => __( 'Unlist posts', 'rodolfo' ),
        'aeo'              => __( 'AEO answer blocks', 'rodolfo' ),
        'llms-txt'         => __( 'llms.txt for AI crawlers', 'rodolfo' ),
        'breadcrumbs'      => __( 'Breadcrumbs', 'rodolfo' ),
        'reading-progress' => __( 'Reading progress bar', 'rodolfo' ),
        'views'            => __( 'Post view counts', 'rodolfo' ),
        'author-social'    => __( 'Author social links', 'rodolfo' ),
        'privacy-embeds'   => __( 'Consent-gated embeds', 'rodolfo' ),
        'comment-guard'    => __( 'Comment guard', 'rodolfo' ),
        'post-display'     => __( 'Per-post display options', 'rodolfo' ),
        'guest-authors'    => __( 'Guest authors', 'rodolfo' ),
        'endmark'          => __( 'End-of-article mark', 'rodolfo' ),
        'footnotes'        => __( 'Footnotes', 'rodolfo' ),
        'landing'          => __( 'Landing layout and shortcodes', 'rodolfo' ),
        'read-more'        => __( 'Read-more fold on long posts', 'rodolfo' ),
        'newsroom'         => __( 'Newsroom set (masthead, cover story, category tabs, dark footer)', 'rodolfo' ),
        'lobby'            => __( 'Landing design (hero copy, topic tabs, footer, phone bar)', 'rodolfo' ),
        'marks'            => __( 'Hand-drawn marks (editor button, [mark] shortcode, headings)', 'rodolfo' ),
        'signature'        => __( 'Signature look (homepage hero, star field, header extras, Stay connected, archive polish)', 'rodolfo' ),
    );
    // The constant is the single source of the slugs; labels must match it.
    return array_intersect_key( $labels, array_flip( RODOLFO_OPTIONAL_MODULES ) );
}

// ============================================================
// REGISTER SETTINGS
// ============================================================
// Map of option name → sanitize callback ('scripts' is handled specially:
// Social platforms offered in Theme Options → Social Links. Data-driven: the
// options UI, sanitizers, and footer icons all derive from this map, so adding
// a platform here is the only change needed. key => array( label, placeholder ).
/**
 * Social platforms rendered as footer icons.
 *
 * Each entry: array( label, placeholder, type ). Type defaults to 'url' and
 * determines both the admin input type and how the stored value is turned
 * into an href — 'email' stores a bare address and is rendered as a mailto:
 * link, so users are not asked to type the scheme themselves.
 */
function rodolfo_social_platforms() {
    $platforms = array();
    foreach ( rodolfo_social_groups() as $group ) {
        $platforms += $group[1];
    }
    return $platforms;
}

/**
 * Social platforms by group, in footer order. The Social tab renders one
 * section per group so 46 fields stay scannable.
 *
 * @return array group => array( label, array( key => array( label, placeholder[, type] ) ) )
 */
function rodolfo_social_groups() {
    return array(
        'social'    => array( __( 'Social networks', 'rodolfo' ), array(
            'twitter'   => array( __( 'X (Twitter)', 'rodolfo' ), 'https://x.com/username' ),
            'facebook'  => array( __( 'Facebook', 'rodolfo' ), 'https://facebook.com/username' ),
            'instagram' => array( __( 'Instagram', 'rodolfo' ), 'https://instagram.com/username' ),
            'threads'   => array( __( 'Threads', 'rodolfo' ), 'https://threads.net/@username' ),
            'bluesky'   => array( __( 'Bluesky', 'rodolfo' ), 'https://bsky.app/profile/name.bsky.social' ),
            'mastodon'  => array( __( 'Mastodon', 'rodolfo' ), 'https://mastodon.social/@username' ),
            'linkedin'  => array( __( 'LinkedIn', 'rodolfo' ), 'https://linkedin.com/in/username' ),
            'tiktok'    => array( __( 'TikTok', 'rodolfo' ), 'https://tiktok.com/@username' ),
            'snapchat'  => array( __( 'Snapchat', 'rodolfo' ), 'https://snapchat.com/add/username' ),
            'pinterest' => array( __( 'Pinterest', 'rodolfo' ), 'https://pinterest.com/username' ),
            'reddit'    => array( __( 'Reddit', 'rodolfo' ), 'https://reddit.com/user/username' ),
            'tumblr'    => array( __( 'Tumblr', 'rodolfo' ), 'https://username.tumblr.com' ),
            'quora'     => array( __( 'Quora', 'rodolfo' ), 'https://quora.com/profile/Name' ),
            'wechat'    => array( __( 'WeChat', 'rodolfo' ), 'https://u.wechat.com/…' ),
            'gtribe'    => array( __( 'GTribe', 'rodolfo' ), 'https://gtribe.com/…' ),
        ) ),
        'messaging' => array( __( 'Messaging & community', 'rodolfo' ), array(
            'whatsapp'  => array( __( 'WhatsApp', 'rodolfo' ), 'https://wa.me/15551234567' ),
            'telegram'  => array( __( 'Telegram', 'rodolfo' ), 'https://t.me/username' ),
            'signal'    => array( __( 'Signal', 'rodolfo' ), 'https://signal.me/#p/+15551234567' ),
            'line'      => array( __( 'LINE', 'rodolfo' ), 'https://line.me/ti/p/~username' ),
            'discord'   => array( __( 'Discord', 'rodolfo' ), 'https://discord.gg/invite' ),
            'email'     => array( __( 'Email', 'rodolfo' ), 'you@example.com', 'email' ),
        ) ),
        'media'     => array( __( 'Video, music & streaming', 'rodolfo' ), array(
            'youtube'    => array( __( 'YouTube', 'rodolfo' ), 'https://youtube.com/@channel' ),
            'twitch'     => array( __( 'Twitch', 'rodolfo' ), 'https://twitch.tv/username' ),
            'vimeo'      => array( __( 'Vimeo', 'rodolfo' ), 'https://vimeo.com/username' ),
            'spotify'    => array( __( 'Spotify', 'rodolfo' ), 'https://open.spotify.com/artist/…' ),
            'soundcloud' => array( __( 'SoundCloud', 'rodolfo' ), 'https://soundcloud.com/username' ),
            'suno'       => array( __( 'Suno', 'rodolfo' ), 'https://suno.com/@username' ),
        ) ),
        'creative'  => array( __( 'Creative & code', 'rodolfo' ), array(
            'behance'  => array( __( 'Behance', 'rodolfo' ), 'https://behance.net/username' ),
            'dribbble' => array( __( 'Dribbble', 'rodolfo' ), 'https://dribbble.com/username' ),
            'flickr'   => array( __( 'Flickr', 'rodolfo' ), 'https://flickr.com/photos/username' ),
            'fiverr'   => array( __( 'Fiverr', 'rodolfo' ), 'https://fiverr.com/username' ),
            'github'   => array( __( 'GitHub', 'rodolfo' ), 'https://github.com/username' ),
        ) ),
        'writing'   => array( __( 'Writing & publishing', 'rodolfo' ), array(
            'medium'    => array( __( 'Medium', 'rodolfo' ), 'https://medium.com/@username' ),
            'substack'  => array( __( 'Substack', 'rodolfo' ), 'https://yourname.substack.com' ),
            'wordpress' => array( __( 'WordPress', 'rodolfo' ), 'https://yourname.wordpress.com' ),
            'wporg'     => array( __( 'WordPress.org profile', 'rodolfo' ), 'https://profiles.wordpress.org/username' ),
            'issuu'     => array( __( 'Issuu', 'rodolfo' ), 'https://issuu.com/username' ),
            'scribd'    => array( __( 'Scribd', 'rodolfo' ), 'https://scribd.com/user/…' ),
            'goodreads' => array( __( 'Goodreads', 'rodolfo' ), 'https://goodreads.com/author/show/…' ),
        ) ),
        'research'  => array( __( 'Research & authority records', 'rodolfo' ), array(
            'orcid'     => array( __( 'ORCID', 'rodolfo' ), 'https://orcid.org/0000-0000-0000-0000' ),
            'academia'  => array( __( 'Academia.edu', 'rodolfo' ), 'https://independent.academia.edu/Name' ),
            'wikipedia' => array( __( 'Wikipedia', 'rodolfo' ), 'https://en.wikipedia.org/wiki/Name' ),
            'wikidata'  => array( __( 'Wikidata', 'rodolfo' ), 'https://www.wikidata.org/wiki/Q…' ),
            'isni'      => array( __( 'ISNI', 'rodolfo' ), 'https://isni.org/isni/0000000000000000' ),
            'viaf'      => array( __( 'VIAF', 'rodolfo' ), 'https://viaf.org/viaf/…' ),
            'oclc'      => array( __( 'OCLC / WorldCat', 'rodolfo' ), 'https://id.oclc.org/worldcat/entity/…' ),
        ) ),
    );
}

/**
 * Resolve a stored social value to an href. Email addresses gain the mailto:
 * scheme at render time so the stored option stays a plain address.
 */
function rodolfo_social_href( $key, $value ) {
    $platforms = rodolfo_social_platforms();
    $type      = isset( $platforms[ $key ][2] ) ? $platforms[ $key ][2] : 'url';

    if ( 'email' === $type ) {
        // Tolerate a user-typed scheme: every other field in this tab wants a
        // full URL, so "mailto:you@example.com" is a natural thing to enter.
        $email = sanitize_email( preg_replace( '/^\s*mailto:/i', '', (string) $value ) );
        return $email ? 'mailto:' . $email : '';
    }
    return esc_url_raw( $value );
}

// stored raw, but only for users with the unfiltered_html capability).
function rodolfo_option_sanitizers() {
    $map = array(
        'rodolfo_sticky_title'           => 'rodolfo_sanitize_checkbox',
        'rodolfo_footer_text'            => 'sanitize_text_field',
        'rodolfo_progress_enabled'       => 'rodolfo_sanitize_checkbox',
        'rodolfo_progress_height'        => 'rodolfo_sanitize_progress_height',
        'rodolfo_progress_position'      => 'rodolfo_sanitize_progress_position',
        'rodolfo_link_sitemap'           => 'esc_url_raw',
        'rodolfo_social_style'           => 'rodolfo_sanitize_social_style',
        'rodolfo_disable_emojis'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_disable_embeds'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_disable_jquery_migrate' => 'rodolfo_sanitize_checkbox',
        'rodolfo_maintenance_mode'       => 'rodolfo_sanitize_maintenance_mode',
        'rodolfo_maintenance_title'      => 'sanitize_text_field',
        'rodolfo_maintenance_body'       => 'sanitize_textarea_field',
        'rodolfo_reading_time_enabled'   => 'rodolfo_sanitize_checkbox',
        'rodolfo_series_enabled'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_feed_full_content'      => 'rodolfo_sanitize_checkbox',
        'rodolfo_card_variant'           => 'rodolfo_sanitize_card_variant',
        'rodolfo_sidebar_enabled'        => 'rodolfo_sanitize_checkbox',
        'rodolfo_sidebar_scope'          => 'rodolfo_sanitize_sidebar_scope',
        'rodolfo_keynav_enabled'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_site_updated_enabled'   => 'rodolfo_sanitize_checkbox',
        'rodolfo_views_enabled'          => 'rodolfo_sanitize_checkbox',
        'rodolfo_privacy_embeds'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_comment_guard'          => 'rodolfo_sanitize_checkbox',
        'rodolfo_turnstile_site'         => 'sanitize_text_field',
        'rodolfo_turnstile_secret'       => 'sanitize_text_field',
        'rodolfo_views_show_meta'        => 'rodolfo_sanitize_checkbox',
        'rodolfo_resume_enabled'         => 'rodolfo_sanitize_checkbox',
        'rodolfo_excerpt_length_card'    => 'absint',
        'rodolfo_excerpt_length_search'  => 'absint',
        'rodolfo_site_updated_mode'      => 'rodolfo_sanitize_site_updated_mode',
        'rodolfo_nav_locations'          => 'rodolfo_sanitize_nav_locations',
        'rodolfo_nav_order'              => 'rodolfo_sanitize_int_map',
        'rodolfo_footer_util'            => 'rodolfo_sanitize_footer_util',
        // --- Layout & link-equity switches ---------------------------------
        'rodolfo_parallax_enabled' => 'rodolfo_sanitize_checkbox',
        'rodolfo_parallax_hero' => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_parallax_featured' => 'rodolfo_sanitize_checkbox',
        'rodolfo_parallax_cards' => 'rodolfo_sanitize_checkbox',
        'rodolfo_parallax_mobile' => 'rodolfo_sanitize_checkbox',
        'rodolfo_parallax_scope' => 'rodolfo_sanitize_parallax_scope',
        'rodolfo_parallax_intensity' => 'rodolfo_sanitize_parallax_intensity',
        'rodolfo_home_layout'            => 'rodolfo_sanitize_home_layout',
        'rodolfo_type_style'             => 'rodolfo_sanitize_type_style',
        'rodolfo_card_style'             => 'rodolfo_sanitize_card_style',
        'rodolfo_quote_style'            => 'rodolfo_sanitize_quote_style',
        'rodolfo_quote_colour'           => 'rodolfo_sanitize_quote_colour',
        'rodolfo_quote_c'                => 'sanitize_hex_color',
        // --- Newsroom (inc/newsroom.php) --------------------------------------
        'rodolfo_nr_enabled'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_nr_masthead'            => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_nr_cover'               => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_nr_tags'                => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_nr_footer'              => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_nr_titles'              => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_nr_corners'             => 'rodolfo_sanitize_nr_corners',
        'rodolfo_nr_btn1_label'          => 'sanitize_text_field',
        'rodolfo_nr_btn1_url'            => 'esc_url_raw',
        'rodolfo_nr_btn2_label'          => 'sanitize_text_field',
        'rodolfo_nr_btn2_url'            => 'esc_url_raw',
        'rodolfo_nr_tab_cats'            => 'rodolfo_sanitize_id_list',
        'rodolfo_nr_band_label'          => 'sanitize_text_field',
        'rodolfo_nr_band_title'          => 'sanitize_text_field',
        'rodolfo_nr_band_button'         => 'sanitize_text_field',
        'rodolfo_nr_band_url'            => 'esc_url_raw',
        'rodolfo_nr_c_button'            => 'sanitize_hex_color',
        'rodolfo_nr_c_highlight'         => 'sanitize_hex_color',
        'rodolfo_nr_c_ink'               => 'sanitize_hex_color',
        'rodolfo_nr_c_tint'              => 'sanitize_hex_color',
        'rodolfo_nr_c_footer'            => 'sanitize_hex_color',
        'rodolfo_hd_colour'              => 'rodolfo_sanitize_hd_colour',
        'rodolfo_hd_c'                   => 'sanitize_hex_color',
        'rodolfo_hd_animate'             => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_hd_headings'            => 'rodolfo_sanitize_hd_headings',
        'rodolfo_hd_hero'                => 'rodolfo_sanitize_hd_hero',
        'rodolfo_sg_hero'                => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_stars'               => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_navline'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_header'              => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_connect'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_cards'               => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_footer_min'          => 'rodolfo_sanitize_checkbox',
        'rodolfo_sg_hero_img'            => 'esc_url_raw',
        'rodolfo_sg_hero_img_id'         => 'absint',
        'rodolfo_sg_hero_alt'            => 'sanitize_text_field',
        'rodolfo_sg_hero_title'          => 'sanitize_text_field',
        'rodolfo_sg_hero_text'           => 'sanitize_text_field',
        'rodolfo_sg_b1_label'            => 'sanitize_text_field',
        'rodolfo_sg_b1_url'              => 'esc_url_raw',
        'rodolfo_sg_b2_label'            => 'sanitize_text_field',
        'rodolfo_sg_b2_url'              => 'esc_url_raw',
        'rodolfo_sg_pill_label'          => 'sanitize_text_field',
        'rodolfo_sg_pill_url'            => 'esc_url_raw',
        'rodolfo_sg_connect_title'       => 'sanitize_text_field',
        'rodolfo_sg_connect_text'        => 'sanitize_text_field',
        'rodolfo_sg_nl_action'           => 'esc_url_raw',
        'rodolfo_sg_nl_field'            => 'rodolfo_sanitize_sg_field',
        'rodolfo_sg_nl_title'            => 'sanitize_text_field',
        'rodolfo_sg_nl_text'             => 'sanitize_text_field',
        'rodolfo_sg_nl_button'           => 'sanitize_text_field',
        'rodolfo_sg_nl_note'             => 'sanitize_text_field',
        'rodolfo_lx_enabled'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_lx_header'                   => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_hero'                     => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_trust'                    => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_front'                    => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_band'                     => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_cards'                    => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_footer'                   => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_dock'                     => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lx_corners'             => 'rodolfo_sanitize_lx_corners',
        'rodolfo_lx_terms'                    => 'sanitize_text_field',
        'rodolfo_lx_link_label'               => 'sanitize_text_field',
        'rodolfo_lx_band_label'               => 'sanitize_text_field',
        'rodolfo_lx_band_title'               => 'sanitize_text_field',
        'rodolfo_lx_band_text'                => 'sanitize_text_field',
        'rodolfo_lx_band_button'              => 'sanitize_text_field',
        'rodolfo_lx_link_url'                 => 'esc_url_raw',
        'rodolfo_lx_band_url'                 => 'esc_url_raw',
        'rodolfo_lx_tab_cats'            => 'rodolfo_sanitize_id_list',
        'rodolfo_lx_trust_1_title'            => 'sanitize_text_field',
        'rodolfo_lx_trust_1_text'             => 'sanitize_text_field',
        'rodolfo_lx_trust_2_title'            => 'sanitize_text_field',
        'rodolfo_lx_trust_2_text'             => 'sanitize_text_field',
        'rodolfo_lx_trust_3_title'            => 'sanitize_text_field',
        'rodolfo_lx_trust_3_text'             => 'sanitize_text_field',
        'rodolfo_lx_trust_4_title'            => 'sanitize_text_field',
        'rodolfo_lx_trust_4_text'             => 'sanitize_text_field',
        'rodolfo_lp_slide_1_eyebrow'     => 'sanitize_text_field',
        'rodolfo_lp_slide_1_title'       => 'sanitize_text_field',
        'rodolfo_lp_slide_1_text'        => 'sanitize_text_field',
        'rodolfo_lp_slide_1_button'      => 'sanitize_text_field',
        'rodolfo_lp_slide_2_eyebrow'     => 'sanitize_text_field',
        'rodolfo_lp_slide_2_title'       => 'sanitize_text_field',
        'rodolfo_lp_slide_2_text'        => 'sanitize_text_field',
        'rodolfo_lp_slide_2_button'      => 'sanitize_text_field',
        'rodolfo_lp_slide_3_eyebrow'     => 'sanitize_text_field',
        'rodolfo_lp_slide_3_title'       => 'sanitize_text_field',
        'rodolfo_lp_slide_3_text'        => 'sanitize_text_field',
        'rodolfo_lp_slide_3_button'      => 'sanitize_text_field',
        'rodolfo_lp_slide_4_eyebrow'     => 'sanitize_text_field',
        'rodolfo_lp_slide_4_title'       => 'sanitize_text_field',
        'rodolfo_lp_slide_4_text'        => 'sanitize_text_field',
        'rodolfo_lp_slide_4_button'      => 'sanitize_text_field',
        'rodolfo_home_content_mode'      => 'rodolfo_sanitize_home_content_mode',
        'rodolfo_header_layout'          => 'rodolfo_sanitize_header_layout',
        'rodolfo_footer_columns'         => 'rodolfo_sanitize_footer_columns',
        // --- Read-more fold (inc/read-more.php) -------------------------------
        'rodolfo_rm_enabled'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_rm_post_types'          => 'rodolfo_sanitize_rm_post_types',
        'rodolfo_rm_devices'             => 'rodolfo_sanitize_rm_devices',
        'rodolfo_rm_breakpoint'          => 'rodolfo_sanitize_rm_breakpoint',
        'rodolfo_rm_height'              => 'rodolfo_sanitize_rm_height',
        'rodolfo_rm_min_words'           => 'rodolfo_sanitize_rm_min_words',
        'rodolfo_rm_label'               => 'sanitize_text_field',
        'rodolfo_rm_scheme'              => 'rodolfo_sanitize_rm_scheme',
        'rodolfo_rm_c_fade'              => 'sanitize_hex_color',
        'rodolfo_rm_c_bg'                => 'sanitize_hex_color',
        'rodolfo_rm_c_text'              => 'sanitize_hex_color',
        'rodolfo_rm_c_border'            => 'sanitize_hex_color',
        'rodolfo_rm_c_hover_bg'          => 'sanitize_hex_color',
        'rodolfo_rm_c_hover_text'        => 'sanitize_hex_color',
        'rodolfo_rm_fade_height'         => 'rodolfo_sanitize_rm_fade_height',
        'rodolfo_rm_radius'              => 'rodolfo_sanitize_rm_radius',
        'rodolfo_rm_exclude_terms'       => 'rodolfo_sanitize_id_list',
        'rodolfo_rm_exclude_ids'         => 'rodolfo_sanitize_id_list',
        'rodolfo_rm_skip_logged_in'      => 'rodolfo_sanitize_checkbox',
        // --- Auto images (inc/auto-image.php; keys are saved by its own form, never registered here)
        'rodolfo_ai_enabled'             => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_ai_fallback_id'         => 'absint',
        // --- Landing layout (inc/landing.php) ----------------------------------
        'rodolfo_site_layout'            => 'rodolfo_sanitize_site_layout',
        'rodolfo_lp_scheme'              => 'rodolfo_sanitize_lp_scheme',
        'rodolfo_lp_cta_color'           => 'sanitize_hex_color',
        'rodolfo_lp_c_bg'                    => 'sanitize_hex_color',
        'rodolfo_lp_c_surface'               => 'sanitize_hex_color',
        'rodolfo_lp_c_line'                  => 'sanitize_hex_color',
        'rodolfo_lp_c_text'                  => 'sanitize_hex_color',
        'rodolfo_lp_c_muted'                 => 'sanitize_hex_color',
        'rodolfo_lp_c_cta'                   => 'sanitize_hex_color',
        'rodolfo_lp_c_glow'                  => 'sanitize_hex_color',
        'rodolfo_lp_cta_shared_enabled' => 'rodolfo_sanitize_checkbox',
        'rodolfo_lp_cta_destination'    => 'rodolfo_sanitize_lp_cta_destination',
        'rodolfo_lp_btn1_override'      => 'rodolfo_sanitize_checkbox',
        'rodolfo_lp_btn2_override'      => 'rodolfo_sanitize_checkbox',
        'rodolfo_lp_btn1_label'          => 'sanitize_text_field',
        'rodolfo_lp_btn1_url'            => 'esc_url_raw',
        'rodolfo_lp_btn2_label'          => 'sanitize_text_field',
        'rodolfo_lp_btn2_url'            => 'esc_url_raw',
        'rodolfo_lp_sponsored'           => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lp_nav_enabled' => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lp_nav_sticky' => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lp_home_actions' => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lp_nav_align' => 'rodolfo_sanitize_lp_nav_align',
        'rodolfo_lp_nav_width_mode' => 'rodolfo_sanitize_lp_nav_width_mode',
        'rodolfo_lp_header_scope' => 'rodolfo_sanitize_lp_header_scope',
        'rodolfo_lp_home_source' => 'rodolfo_sanitize_lp_home_source',
        'rodolfo_lp_home_mobile' => 'rodolfo_sanitize_lp_home_mobile',
        'rodolfo_lp_nav_max_width' => 'rodolfo_sanitize_lp_optional_number',
        'rodolfo_lp_header_radius' => 'rodolfo_sanitize_lp_optional_number',
        'rodolfo_lp_home_width' => 'rodolfo_sanitize_lp_optional_number',
        'rodolfo_lp_home_gap' => 'rodolfo_sanitize_lp_optional_number',
        'rodolfo_lp_home_radius' => 'rodolfo_sanitize_lp_optional_number',
        'rodolfo_lp_nav_bg' => 'sanitize_hex_color',
        'rodolfo_lp_nav_text' => 'sanitize_hex_color',
        'rodolfo_lp_btn1_color' => 'sanitize_hex_color',
        'rodolfo_lp_btn2_color' => 'sanitize_hex_color',
        'rodolfo_lp_slider_scope'        => 'rodolfo_sanitize_lp_slider_scope',
        'rodolfo_lp_slider_interval'     => 'rodolfo_sanitize_lp_interval',
        'rodolfo_lp_slide_1_img'         => 'esc_url_raw',
        'rodolfo_lp_slide_1_id'          => 'absint',
        'rodolfo_lp_slide_1_url'         => 'esc_url_raw',
        'rodolfo_lp_slide_1_alt'         => 'sanitize_text_field',
        'rodolfo_lp_slide_2_img'         => 'esc_url_raw',
        'rodolfo_lp_slide_2_id'          => 'absint',
        'rodolfo_lp_slide_2_url'         => 'esc_url_raw',
        'rodolfo_lp_slide_2_alt'         => 'sanitize_text_field',
        'rodolfo_lp_slide_3_img'         => 'esc_url_raw',
        'rodolfo_lp_slide_3_id'          => 'absint',
        'rodolfo_lp_slide_3_url'         => 'esc_url_raw',
        'rodolfo_lp_slide_3_alt'         => 'sanitize_text_field',
        'rodolfo_lp_slide_4_img'         => 'esc_url_raw',
        'rodolfo_lp_slide_4_id'          => 'absint',
        'rodolfo_lp_slide_4_url'         => 'esc_url_raw',
        'rodolfo_lp_slide_4_alt'         => 'sanitize_text_field',
        'rodolfo_lp_rg_enabled'          => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_lp_rg_text'             => 'sanitize_text_field',
        'rodolfo_lp_rg_url'              => 'esc_url_raw',
        // --- Content / GEO -----------------------------------------------------
        'rodolfo_llms_txt_template'      => 'rodolfo_sanitize_llms_template',
        'rodolfo_ps_mode'                => 'rodolfo_sanitize_ps_mode',
        'rodolfo_ps_placement'           => 'rodolfo_sanitize_ps_placement',
        'rodolfo_ps_anchor'              => 'sanitize_text_field',
        // --- Schema.org entity -------------------------------------------------
        'rodolfo_org_type'               => 'rodolfo_sanitize_org_type',
        'rodolfo_org_name'               => 'sanitize_text_field',
        'rodolfo_org_knows_about'        => 'sanitize_text_field',
        'rodolfo_article_type'           => 'rodolfo_sanitize_article_type',
        // --- Guest authors -----------------------------------------------------
        'rodolfo_ga_default'             => 'sanitize_text_field',
        'rodolfo_ga_join'                => 'rodolfo_sanitize_ga_join',
        'rodolfo_ga_scope'               => 'rodolfo_sanitize_ga_scope',
        // --- Footnotes ---------------------------------------------------------
        'rodolfo_fn_open'                => 'rodolfo_sanitize_fn_delimiter',
        'rodolfo_fn_close'               => 'rodolfo_sanitize_fn_delimiter',
        'rodolfo_fn_style'               => 'rodolfo_sanitize_fn_style',
        'rodolfo_fn_backlink'            => 'sanitize_text_field',
        'rodolfo_fn_back_pos'            => 'rodolfo_sanitize_fn_back_pos',
        'rodolfo_fn_sup'                 => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_fn_combine'             => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_fn_listings'            => 'rodolfo_sanitize_checkbox',
        'rodolfo_fn_heading'             => 'sanitize_text_field',
        // --- End mark ----------------------------------------------------------
        'rodolfo_em_enabled'             => 'rodolfo_sanitize_checkbox_on',
        'rodolfo_em_pages'               => 'rodolfo_sanitize_checkbox',
        'rodolfo_em_type'                => 'rodolfo_sanitize_em_type',
        'rodolfo_em_symbol'              => 'sanitize_text_field',
        'rodolfo_em_image'               => 'esc_url_raw',
        'rodolfo_em_size'                => 'rodolfo_sanitize_em_size',
        'rodolfo_em_placement'           => 'rodolfo_sanitize_em_placement',
        'rodolfo_em_selector'            => 'rodolfo_sanitize_simple_selector',
        'rodolfo_em_min_words'           => 'absint',
        'rodolfo_em_exclude'             => 'rodolfo_sanitize_csv_ids',
        'rodolfo_em_hide_small'          => 'rodolfo_sanitize_checkbox',
        'rodolfo_em_margin'              => 'rodolfo_sanitize_css_length',
        // --- Performance ---------------------------------------------------------
        'rodolfo_inline_css'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_font_woff2'             => 'rodolfo_sanitize_checkbox',
        'rodolfo_dequeue_block_library'  => 'rodolfo_sanitize_checkbox',
        'rodolfo_dequeue_global_styles'  => 'rodolfo_sanitize_checkbox',
        'rodolfo_header_scripts'         => 'scripts',
        'rodolfo_body_scripts'           => 'scripts',
        'rodolfo_footer_scripts'         => 'scripts',
    );

    for ( $i = 1; $i <= 4; $i++ ) {
        $map[ "rodolfo_lp_home_btn{$i}_label" ] = 'sanitize_text_field';
        $map[ "rodolfo_lp_home_btn{$i}_url" ] = 'esc_url_raw';
        $map[ "rodolfo_lp_home_btn{$i}_override" ] = 'rodolfo_sanitize_checkbox';
        $map[ "rodolfo_lp_home_btn{$i}_color" ] = 'sanitize_hex_color';
    }
    // One disable switch per optional module (Features tab) — generated from
    // the whitelist, so a new optional module needs no registry edit here.
    foreach ( RODOLFO_OPTIONAL_MODULES as $slug ) {
        $map[ 'rodolfo_disable_' . $slug ] = 'rodolfo_sanitize_checkbox';
    }

    // One URL (or address) per social platform — generated from the list.
    foreach ( rodolfo_social_platforms() as $key => $p ) {
        $map[ 'rodolfo_social_' . $key ] = ( isset( $p[2] ) && 'email' === $p[2] ) ? 'rodolfo_sanitize_social_email' : 'esc_url_raw';
    }
    return $map;
}


/**
 * Enumerated option registries. One source of truth for the sanitizers, the
 * options screen and the renderers that read them.
 */
function rodolfo_choice_registry() {
    return array(
        'rodolfo_parallax_scope' => array( 'landing' => __( 'Landing only', 'rodolfo' ), 'standard' => __( 'Standard only', 'rodolfo' ), 'both' => __( 'Both layouts', 'rodolfo' ) ),
        'rodolfo_parallax_intensity' => array( 'subtle' => __( 'Subtle', 'rodolfo' ), 'medium' => __( 'Medium', 'rodolfo' ), 'strong' => __( 'Strong', 'rodolfo' ) ),
        'rodolfo_home_layout'       => array( 'stream' => __( 'Stream — single-column editorial feed', 'rodolfo' ), 'grid' => __( 'Grid — uniform 2/3-column cards', 'rodolfo' ), 'magazine' => __( 'Magazine — lead post + grid', 'rodolfo' ), 'editorial' => __( 'Editorial — front page with lead story, columns and trending list', 'rodolfo' ), 'newsroom' => __( 'Newsroom — cover story, story grid, category tabs and more stories', 'rodolfo' ) ),
        'rodolfo_type_style'        => array( 'sans' => __( 'Sans — clean system sans-serif', 'rodolfo' ), 'editorial' => __( 'Editorial — serif reading text and heavy serif headlines', 'rodolfo' ) ),
        'rodolfo_card_style'        => array( 'rounded' => __( 'Rounded — bordered cards that lift on hover', 'rodolfo' ), 'flat' => __( 'Flat — no boxes, thin rules between stories', 'rodolfo' ) ),
        'rodolfo_hd_colour'         => array( 'accent' => __( 'Theme accent (the button colour in the Landing layout)', 'rodolfo' ), 'ink' => __( 'Ink — the text colour', 'rodolfo' ), 'custom' => __( 'Custom', 'rodolfo' ) ),
        'rodolfo_hd_headings'       => array( 'off' => __( 'Off — plain headings', 'rodolfo' ), 'underline' => __( 'Underline', 'rodolfo' ), 'highlight' => __( 'Highlight', 'rodolfo' ) ),
        'rodolfo_hd_hero'           => array( 'colour' => __( 'Colour — the words take the button colour', 'rodolfo' ), 'underline' => __( 'Hand-drawn underline', 'rodolfo' ), 'circle' => __( 'Hand-drawn circle', 'rodolfo' ), 'highlight' => __( 'Hand-drawn highlight', 'rodolfo' ), 'box' => __( 'Hand-drawn box', 'rodolfo' ) ),
        'rodolfo_lx_corners'        => array( 'round' => __( 'Round — generous corners and pill buttons', 'rodolfo' ), 'soft' => __( 'Soft — gently rounded', 'rodolfo' ), 'square' => __( 'Square — sharp corners', 'rodolfo' ) ),
        'rodolfo_nr_corners'        => array( 'round' => __( 'Round — soft, generous corners', 'rodolfo' ), 'soft' => __( 'Soft — slightly rounded', 'rodolfo' ), 'square' => __( 'Square — sharp newspaper corners', 'rodolfo' ) ),
        'rodolfo_quote_style'       => array( 'rule' => __( 'Rule — a slim colour bar beside larger text', 'rodolfo' ), 'mark' => __( 'Mark — one hanging quotation mark, no box', 'rodolfo' ), 'panel' => __( 'Panel — a tinted card that follows the card style', 'rodolfo' ), 'plain' => __( 'Plain — the basic typography default', 'rodolfo' ) ),
        'rodolfo_quote_colour'      => array( 'accent' => __( 'Theme accent', 'rodolfo' ), 'ink' => __( 'Ink — the text colour', 'rodolfo' ), 'custom' => __( 'Custom', 'rodolfo' ) ),
        'rodolfo_home_content_mode' => array( 'card_excerpt' => __( 'Card excerpt (short)', 'rodolfo' ), 'long_excerpt' => __( 'Long excerpt (150+ words)', 'rodolfo' ), 'full' => __( 'Full post content', 'rodolfo' ) ),
        'rodolfo_site_layout'       => array( 'standard' => __( 'Standard — editorial blog', 'rodolfo' ), 'landing' => __( 'Landing — iGaming skin (dark or light) with header buttons and slider', 'rodolfo' ) ),
        'rodolfo_lp_scheme'         => array( 'midnight' => __( 'Midnight Gold — navy and gold', 'rodolfo' ), 'emerald' => __( 'Emerald Table — felt green and gold', 'rodolfo' ), 'crimson' => __( 'Crimson Vegas — deep red and amber', 'rodolfo' ), 'royal' => __( 'Royal Blue — indigo and orange', 'rodolfo' ), 'light' => __( 'Light — white page, red buttons, blue accents', 'rodolfo' ), 'custom' => __( 'Custom — your own colours', 'rodolfo' ) ),
        'rodolfo_social_style'      => array( 'circle' => __( 'Outlined circles', 'rodolfo' ), 'square' => __( 'Rounded squares', 'rodolfo' ), 'filled' => __( 'Filled circles', 'rodolfo' ), 'plain' => __( 'Icons only', 'rodolfo' ) ),
        'rodolfo_lp_nav_align' => array( 'left' => __( 'Left', 'rodolfo' ), 'center' => __( 'Centre', 'rodolfo' ), 'right' => __( 'Right', 'rodolfo' ) ),
        'rodolfo_lp_nav_width_mode' => array( 'contained' => __( 'Contained', 'rodolfo' ), 'full' => __( 'Full width', 'rodolfo' ) ),
        'rodolfo_lp_header_scope' => array( 'all' => __( 'Every landing-layout page', 'rodolfo' ), 'front' => __( 'Homepage only', 'rodolfo' ), 'off' => __( 'Off', 'rodolfo' ) ),
        'rodolfo_lp_home_source' => array( 'header' => __( 'Reuse header buttons (existing behaviour)', 'rodolfo' ), 'custom' => __( 'Independent homepage buttons', 'rodolfo' ) ),
        'rodolfo_lp_home_mobile' => array( 'stack' => __( 'Stacked', 'rodolfo' ), 'pair' => __( 'Two per row', 'rodolfo' ) ),
        'rodolfo_lp_slider_scope'   => array( 'front' => __( 'Front page only', 'rodolfo' ), 'all' => __( 'Every page', 'rodolfo' ), 'off' => __( 'Off', 'rodolfo' ) ),
        'rodolfo_header_layout'     => array( 'left' => __( 'Left — logo left, navigation right', 'rodolfo' ), 'centered' => __( 'Centered — stacked logo and navigation', 'rodolfo' ), 'minimal' => __( 'Minimal — compact single row', 'rodolfo' ) ),
        'rodolfo_footer_columns'    => array( '1' => __( '1 column', 'rodolfo' ), '2' => __( '2 columns', 'rodolfo' ), '3' => __( '3 columns', 'rodolfo' ) ),
        'rodolfo_llms_txt_template' => array( 'editorial' => __( 'Editorial', 'rodolfo' ), 'minimal' => __( 'Minimal', 'rodolfo' ), 'structured' => __( 'Structured', 'rodolfo' ), 'directory' => __( 'Directory', 'rodolfo' ) ),
        'rodolfo_ps_mode'           => array( 'deeplink' => __( 'Text link (no JavaScript)', 'rodolfo' ), 'js_standard' => __( 'Google button (loads Google JavaScript)', 'rodolfo' ), 'disabled' => __( 'Disabled', 'rodolfo' ) ),
        'rodolfo_ps_placement'      => array( 'none' => __( 'Shortcode only', 'rodolfo' ), 'after_post' => __( 'After each post', 'rodolfo' ), 'footer' => __( 'Site footer', 'rodolfo' ), 'sidebar' => __( 'Sidebar', 'rodolfo' ) ),
        'rodolfo_ga_join'           => array( 'natural' => __( 'A, B and C', 'rodolfo' ), 'comma' => __( 'A, B, C', 'rodolfo' ), 'ampersand' => __( 'A & B & C', 'rodolfo' ) ),
        'rodolfo_ga_scope'          => array( 'all' => __( 'Everywhere the byline is shown', 'rodolfo' ), 'singular' => __( 'Single posts only', 'rodolfo' ) ),
        'rodolfo_fn_style'          => array( 'decimal' => '1, 2, 3', 'decimal-leading-zero' => '01, 02, 03', 'lower-alpha' => 'a, b, c', 'upper-alpha' => 'A, B, C', 'lower-roman' => 'i, ii, iii', 'upper-roman' => 'I, II, III' ),
        'rodolfo_fn_back_pos'       => array( 'end' => __( 'After the note', 'rodolfo' ), 'start' => __( 'Before the note', 'rodolfo' ) ),
        'rodolfo_em_type'           => array( 'symbol' => __( 'Symbol', 'rodolfo' ), 'image' => __( 'Image', 'rodolfo' ) ),
        'rodolfo_em_placement'      => array( 'last_paragraph' => __( 'End of the last paragraph', 'rodolfo' ), 'before_footnotes' => __( 'Before the footnotes', 'rodolfo' ), 'append' => __( 'After all content', 'rodolfo' ), 'selector' => __( 'Before a CSS class or id', 'rodolfo' ) ),
        'rodolfo_org_type'          => array( 'Organization' => __( 'Organization', 'rodolfo' ), 'Person' => __( 'Person', 'rodolfo' ) ),
        'rodolfo_article_type'      => array( 'BlogPosting' => 'BlogPosting', 'Article' => 'Article', 'NewsArticle' => 'NewsArticle' ),
        'rodolfo_rm_devices'        => array( 'all' => __( 'All devices', 'rodolfo' ), 'mobile' => __( 'Mobile only', 'rodolfo' ) ),
        'rodolfo_rm_scheme'         => array( 'auto' => __( 'Automatic', 'rodolfo' ), 'accent' => __( 'Theme accent', 'rodolfo' ), 'light' => __( 'Light', 'rodolfo' ), 'dark' => __( 'Dark', 'rodolfo' ), 'custom' => __( 'Custom', 'rodolfo' ) ),
    );
}

function rodolfo_choice_default( $option ) {
    $defaults = array(
        'rodolfo_parallax_scope' => 'landing', 'rodolfo_parallax_intensity' => 'subtle',
        'rodolfo_home_layout' => 'magazine', 'rodolfo_home_content_mode' => 'card_excerpt',
        'rodolfo_lp_nav_align' => 'left', 'rodolfo_lp_nav_width_mode' => 'contained', 'rodolfo_lp_header_scope' => 'all', 'rodolfo_lp_home_source' => 'header', 'rodolfo_lp_home_mobile' => 'stack',
        'rodolfo_type_style' => 'sans', 'rodolfo_card_style' => 'rounded',
        'rodolfo_hd_colour' => 'accent', 'rodolfo_hd_headings' => 'off', 'rodolfo_hd_hero' => 'colour', 'rodolfo_lx_corners' => 'round', 'rodolfo_nr_corners' => 'round', 'rodolfo_quote_style' => 'rule', 'rodolfo_quote_colour' => 'accent',
        'rodolfo_header_layout' => 'left', 'rodolfo_footer_columns' => '2',
        'rodolfo_site_layout' => 'standard', 'rodolfo_lp_scheme' => 'midnight', 'rodolfo_lp_slider_scope' => 'front', 'rodolfo_social_style' => 'circle',
        'rodolfo_llms_txt_template' => 'editorial', 'rodolfo_ps_mode' => 'deeplink',
        'rodolfo_ps_placement' => 'none', 'rodolfo_org_type' => 'Organization',
        'rodolfo_article_type' => 'BlogPosting',
        'rodolfo_rm_devices' => 'all', 'rodolfo_rm_scheme' => 'auto',
        'rodolfo_ga_join' => 'natural', 'rodolfo_ga_scope' => 'all',
        'rodolfo_fn_style' => 'decimal', 'rodolfo_fn_back_pos' => 'end',
        'rodolfo_em_type' => 'symbol', 'rodolfo_em_placement' => 'last_paragraph',
    );
    return isset( $defaults[ $option ] ) ? $defaults[ $option ] : '';
}

/** Current value of an enumerated option, always one of its valid keys. */
function rodolfo_choice( $option ) {
    $registry = rodolfo_choice_registry();
    $value    = (string) get_option( $option, rodolfo_choice_default( $option ) );
    return isset( $registry[ $option ][ $value ] ) ? $value : rodolfo_choice_default( $option );
}

function rodolfo_sanitize_choice( $option, $value ) {
    $registry = rodolfo_choice_registry();
    $value    = (string) $value;
    return isset( $registry[ $option ][ $value ] ) ? $value : rodolfo_choice_default( $option );
}
function rodolfo_sanitize_rm_devices( $v ) { return rodolfo_sanitize_choice( 'rodolfo_rm_devices', $v ); }
function rodolfo_sanitize_rm_scheme( $v )  { return rodolfo_sanitize_choice( 'rodolfo_rm_scheme', $v ); }
/** Read-more numbers: blank or non-numeric falls back to the default, else clamped. */
function rodolfo_rm_clamp( $v, $min, $max, $default ) {
    return is_numeric( $v ) ? max( $min, min( $max, (int) $v ) ) : $default;
}
function rodolfo_sanitize_rm_breakpoint( $v )  { return rodolfo_rm_clamp( $v, 320, 1600, 782 ); }
function rodolfo_sanitize_rm_height( $v )      { return rodolfo_rm_clamp( $v, 200, 4000, 600 ); }
function rodolfo_sanitize_rm_min_words( $v )   { return rodolfo_rm_clamp( $v, 0, 20000, 350 ); }
function rodolfo_sanitize_rm_fade_height( $v ) { return rodolfo_rm_clamp( $v, 40, 400, 160 ); }
function rodolfo_sanitize_rm_radius( $v )      { return rodolfo_rm_clamp( $v, 0, 40, 4 ); }
/** Public post-type keys (attachments excluded); an empty list switches the fold off. */
function rodolfo_sanitize_rm_post_types( $value ) {
    if ( ! is_array( $value ) ) {
        return array();
    }
    $public = get_post_types( array( 'public' => true ) );
    unset( $public['attachment'] );
    return array_values( array_intersect( array_map( 'sanitize_key', $value ), array_keys( $public ) ) );
}
function rodolfo_sanitize_parallax_scope( $v ) { return rodolfo_sanitize_choice( 'rodolfo_parallax_scope', $v ); }
function rodolfo_sanitize_parallax_intensity( $v ) { return rodolfo_sanitize_choice( 'rodolfo_parallax_intensity', $v ); }
function rodolfo_sanitize_home_layout( $v )       { return rodolfo_sanitize_choice( 'rodolfo_home_layout', $v ); }
function rodolfo_sanitize_type_style( $v )        { return rodolfo_sanitize_choice( 'rodolfo_type_style', $v ); }
function rodolfo_sanitize_card_style( $v )        { return rodolfo_sanitize_choice( 'rodolfo_card_style', $v ); }
function rodolfo_sanitize_hd_colour( $v )         { return rodolfo_sanitize_choice( 'rodolfo_hd_colour', $v ); }
function rodolfo_sanitize_hd_headings( $v )       { return rodolfo_sanitize_choice( 'rodolfo_hd_headings', $v ); }
function rodolfo_sanitize_hd_hero( $v )           { return rodolfo_sanitize_choice( 'rodolfo_hd_hero', $v ); }
function rodolfo_sanitize_lx_corners( $v )        { return rodolfo_sanitize_choice( 'rodolfo_lx_corners', $v ); }
function rodolfo_sanitize_nr_corners( $v )        { return rodolfo_sanitize_choice( 'rodolfo_nr_corners', $v ); }
function rodolfo_sanitize_quote_style( $v )       { return rodolfo_sanitize_choice( 'rodolfo_quote_style', $v ); }
function rodolfo_sanitize_quote_colour( $v )      { return rodolfo_sanitize_choice( 'rodolfo_quote_colour', $v ); }
function rodolfo_sanitize_home_content_mode( $v ) { return rodolfo_sanitize_choice( 'rodolfo_home_content_mode', $v ); }
function rodolfo_sanitize_header_layout( $v )     { return rodolfo_sanitize_choice( 'rodolfo_header_layout', $v ); }
function rodolfo_sanitize_site_layout( $v )       { return rodolfo_sanitize_choice( 'rodolfo_site_layout', $v ); }
function rodolfo_sanitize_lp_nav_align( $v ) { return rodolfo_sanitize_choice( 'rodolfo_lp_nav_align', $v ); }
function rodolfo_sanitize_lp_nav_width_mode( $v ) { return rodolfo_sanitize_choice( 'rodolfo_lp_nav_width_mode', $v ); }
function rodolfo_sanitize_lp_header_scope( $v ) { return rodolfo_sanitize_choice( 'rodolfo_lp_header_scope', $v ); }
function rodolfo_sanitize_lp_home_source( $v ) { return rodolfo_sanitize_choice( 'rodolfo_lp_home_source', $v ); }
function rodolfo_sanitize_lp_home_mobile( $v ) { return rodolfo_sanitize_choice( 'rodolfo_lp_home_mobile', $v ); }
/** Shared CTA destination must be an absolute HTTP(S) URL without credentials. */
function rodolfo_sanitize_lp_cta_destination( $value ) {
    if ( ! is_string( $value ) ) {
        return '';
    }
    $value = trim( $value );
    if ( '' === $value || ! preg_match( '#^https?://#i', $value ) || preg_match( '/[\x00-\x20\x7f\\\\]/', $value ) ) {
        return '';
    }
    $parts = wp_parse_url( $value );
    if ( ! is_array( $parts ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
        return '';
    }
    return esc_url_raw( $value, array( 'http', 'https' ) );
}

function rodolfo_sanitize_lp_optional_number( $v ) {
    return is_scalar( $v ) && preg_match( '/^\d+$/D', trim( (string) $v ) ) ? (string) min( 2400, (int) $v ) : '';
}
function rodolfo_sanitize_lp_scheme( $v )         { return rodolfo_sanitize_choice( 'rodolfo_lp_scheme', $v ); }
function rodolfo_sanitize_lp_slider_scope( $v )   { return rodolfo_sanitize_choice( 'rodolfo_lp_slider_scope', $v ); }
function rodolfo_sanitize_social_style( $v )      { return rodolfo_sanitize_choice( 'rodolfo_social_style', $v ); }

/** Slider autoplay in seconds: 0 (off) or 3-30. */
function rodolfo_sanitize_lp_interval( $v ) {
    $v = (int) $v;
    return $v <= 0 ? 0 : max( 3, min( 30, $v ) );
}
function rodolfo_sanitize_footer_columns( $v )    { return rodolfo_sanitize_choice( 'rodolfo_footer_columns', $v ); }
function rodolfo_sanitize_llms_template( $v )     { return rodolfo_sanitize_choice( 'rodolfo_llms_txt_template', $v ); }
function rodolfo_sanitize_ps_mode( $v )           { return rodolfo_sanitize_choice( 'rodolfo_ps_mode', $v ); }
function rodolfo_sanitize_ps_placement( $v )      { return rodolfo_sanitize_choice( 'rodolfo_ps_placement', $v ); }
function rodolfo_sanitize_org_type( $v )          { return rodolfo_sanitize_choice( 'rodolfo_org_type', $v ); }
function rodolfo_sanitize_article_type( $v )      { return rodolfo_sanitize_choice( 'rodolfo_article_type', $v ); }
function rodolfo_sanitize_ga_join( $v )           { return rodolfo_sanitize_choice( 'rodolfo_ga_join', $v ); }
function rodolfo_sanitize_ga_scope( $v )          { return rodolfo_sanitize_choice( 'rodolfo_ga_scope', $v ); }
function rodolfo_sanitize_fn_style( $v )         { return rodolfo_sanitize_choice( 'rodolfo_fn_style', $v ); }
function rodolfo_sanitize_fn_back_pos( $v )      { return rodolfo_sanitize_choice( 'rodolfo_fn_back_pos', $v ); }

/** Footnote delimiter: 1-4 visible characters, no angle brackets or whitespace. */
function rodolfo_sanitize_fn_delimiter( $v ) {
    $v = trim( (string) $v );
    return ( '' !== $v && strlen( $v ) <= 4 && ! preg_match( '/[\s<>&"\']/', $v ) ) ? $v : '';
}

function rodolfo_sanitize_em_type( $v )           { return rodolfo_sanitize_choice( 'rodolfo_em_type', $v ); }
function rodolfo_sanitize_em_placement( $v )      { return rodolfo_sanitize_choice( 'rodolfo_em_placement', $v ); }

/** Checkbox that defaults to ON: an unchecked box must be stored as '0', not ''. */
function rodolfo_sanitize_checkbox_on( $v ) {
    return $v ? '1' : '0';
}

/** Comma-separated post IDs. */
function rodolfo_sanitize_csv_ids( $v ) {
    return implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $v ) ) ) );
}

/** CSS length such as .25em, 4px or 0. */
function rodolfo_sanitize_css_length( $v ) {
    $v = trim( (string) $v );
    return preg_match( '/^-?[0-9.]+(em|rem|px|%)?$/', $v ) ? $v : '';
}

/** Simple .class or #id selector. */
function rodolfo_sanitize_simple_selector( $v ) {
    $v = trim( (string) $v );
    return preg_match( '/^[.#][A-Za-z0-9_-]+$/', $v ) ? $v : '';
}

function rodolfo_sanitize_em_size( $v ) {
    return max( 8, min( 64, (int) $v ) );
}

/**
 * A form field name for the newsletter email input: letters, digits and
 * _-[] only (names like EMAIL, email_address or fields[email]), else "email".
 */
function rodolfo_sanitize_sg_field( $value ) {
    $value = preg_replace( '/[^A-Za-z0-9_\-\[\]]/', '', (string) $value );
    return '' !== $value ? substr( $value, 0, 64 ) : 'email';
}

function rodolfo_sanitize_checkbox( $value ) {
    return $value ? '1' : '';
}

function rodolfo_sanitize_maintenance_mode( $value ) {
    return in_array( $value, array( 'maintenance', 'coming_soon' ), true ) ? $value : '';
}

function rodolfo_sanitize_progress_position( $value ) {
    return in_array( $value, array( 'top', 'bottom' ), true ) ? $value : 'top';
}

// Clamp bar height to a visible, sane range. Blank/0/1 would render an
// invisible hairline; anything over 20px is unreasonable for a progress bar.
function rodolfo_sanitize_progress_height( $value ) {
    $value = (int) $value;
    if ( $value < 2 ) {
        return 4; // fall back to the default rather than an invisible bar
    }
    return min( 20, $value );
}


// Accept a bare address or a pasted "mailto:you@example.com"; store bare.
function rodolfo_sanitize_social_email( $value ) {
    return sanitize_email( preg_replace( '/^\s*mailto:/i', '', (string) $value ) );
}

function rodolfo_sanitize_site_updated_mode( $value ) {
    return ( 'modified' === $value ) ? 'modified' : 'published';
}

function rodolfo_sanitize_card_variant( $value ) {
    return in_array( $value, array( 'dark', 'light' ), true ) ? $value : 'light';
}


// page_id => 'header'|'footer'|'hidden'. Drops invalid ids/values.
function rodolfo_sanitize_nav_locations( $value ) {
    if ( ! is_array( $value ) ) {
        return array();
    }
    $out = array();
    foreach ( $value as $id => $loc ) {
        $id = absint( $id );
        if ( $id && in_array( $loc, array( 'header', 'footer', 'hidden' ), true ) ) {
            $out[ $id ] = $loc;
        }
    }
    return $out;
}

// key/id => int order. Keys kept as-is (int-cast), values absint.
function rodolfo_sanitize_int_map( $value ) {
    if ( ! is_array( $value ) ) {
        return array();
    }
    $out = array();
    foreach ( $value as $id => $order ) {
        $id = absint( $id );
        if ( $id && '' !== $order ) {
            $out[ $id ] = absint( $order );
        }
    }
    return $out;
}

// Built-in footer link config: key => array( show:bool, label:string, order:int ).
function rodolfo_sanitize_footer_util( $value ) {
    $out = array();
    foreach ( array( 'faq', 'terms', 'privacy', 'sitemap', 'rss' ) as $key ) {
        $out[ $key ] = array(
            'show'  => ! empty( $value[ $key ]['show'] ),
            'label' => isset( $value[ $key ]['label'] ) ? sanitize_text_field( $value[ $key ]['label'] ) : '',
            'order' => isset( $value[ $key ]['order'] ) ? absint( $value[ $key ]['order'] ) : 0,
        );
    }
    return $out;
}

// Sanitise a list of Page IDs (from checkbox array or CSV) to unique positive ints.
function rodolfo_sanitize_id_list( $value ) {
    if ( ! is_array( $value ) ) {
        $value = explode( ',', (string) $value );
    }
    return array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) );
}

/** Structured settings have a different input contract from text settings. */
function rodolfo_array_option_sanitizers() {
    return array( 'rodolfo_sanitize_id_list', 'rodolfo_sanitize_nav_locations', 'rodolfo_sanitize_int_map', 'rodolfo_sanitize_footer_util', 'rodolfo_sanitize_rm_post_types' );
}

/** Reject malformed options without casting arrays to strings or numbers. */
function rodolfo_option_value_valid( $sanitize, $value ) {
    if ( null === $value || false === $value ) {
        return true; // Unset options are exported as false.
    }
    if ( ! in_array( $sanitize, rodolfo_array_option_sanitizers(), true ) ) {
        return is_scalar( $value );
    }
    if ( 'rodolfo_sanitize_id_list' === $sanitize && is_scalar( $value ) ) {
        return true; // Legacy CSV format.
    }
    if ( ! is_array( $value ) ) {
        return false;
    }
    foreach ( $value as $entry ) {
        if ( 'rodolfo_sanitize_footer_util' === $sanitize ) {
            if ( ! is_array( $entry ) ) {
                return false;
            }
            foreach ( $entry as $field ) {
                if ( ! is_scalar( $field ) && null !== $field ) {
                    return false;
                }
            }
        } elseif ( ! is_scalar( $entry ) && null !== $entry ) {
            return false;
        }
    }
    return true;
}

function rodolfo_register_settings() {
    foreach ( rodolfo_option_sanitizers() as $opt => $sanitize ) {
        if ( 'scripts' === $sanitize ) {
            register_setting( 'rodolfo_options_group', $opt, array(
                'type'              => 'string',
                'sanitize_callback' => function ( $value ) use ( $opt ) {
                    // Only users with unfiltered_html may store raw markup;
                    // for anyone else the previous value is kept unchanged.
                    if ( current_user_can( 'unfiltered_html' ) && rodolfo_option_value_valid( 'scripts', $value ) ) {
                        return (string) $value;
                    }
                    return (string) get_option( $opt, '' );
                },
            ) );
        } else {
            register_setting( 'rodolfo_options_group', $opt, array(
                'type'              => in_array( $sanitize, rodolfo_array_option_sanitizers(), true ) ? 'array' : 'string',
                'sanitize_callback' => function ( $value ) use ( $opt, $sanitize ) {
                    if ( ! rodolfo_option_value_valid( $sanitize, $value ) ) {
                        add_settings_error( $opt, 'rodolfo_invalid_value', __( 'An invalid setting was ignored.', 'rodolfo' ) );
                        return get_option( $opt );
                    }
                    // Normalize unset scalar options to a string before core
                    // sanitizers such as esc_url_raw and sanitize_hex_color.
                    return call_user_func( $sanitize, $value ?? '' );
                },
            ) );
        }
    }
}
add_action( 'admin_init', 'rodolfo_register_settings' );
