<?php
/**
 * Opt-in scroll parallax. No front-end assets when disabled or out of scope.
 * @package Rodolfo
 */
defined( 'ABSPATH' ) || exit;

/** Pure scope predicate for the renderer and regression tests. */
function rodolfo_parallax_scope_matches( $scope, $landing ) {
    return 'both' === $scope || ( $landing ? 'landing' === $scope : 'standard' === $scope );
}

function rodolfo_parallax_assets() {
    if ( ! get_option( 'rodolfo_parallax_enabled' ) || is_feed() || is_404() || is_preview() ) {
        return;
    }
    $landing = function_exists( 'rodolfo_is_landing' ) && rodolfo_is_landing();
    if ( ! rodolfo_parallax_scope_matches( rodolfo_choice( 'rodolfo_parallax_scope' ), $landing ) ) {
        return;
    }
    $targets = array();
    if ( $landing && get_option( 'rodolfo_parallax_hero', '1' ) && function_exists( 'rodolfo_lp_slider_active' ) && rodolfo_lp_slider_active() ) {
        $targets[] = '.tk-hero-slide';
    }
    if ( get_option( 'rodolfo_parallax_featured' ) ) {
        $targets[] = '.tk-hero-cover';
        $targets[] = '.tk-parallax-featured';
    }
    if ( get_option( 'rodolfo_parallax_cards' ) ) {
        $targets[] = '.tk-parallax-card';
        if ( $landing ) {
            $targets[] = '.tk-lp-row-img';
        }
    }
    if ( ! $targets ) {
        return;
    }
    $handle = rodolfo_handle( 'parallax' );
    wp_enqueue_style( $handle, get_template_directory_uri() . '/assets/css/parallax' . RODOLFO_ASSET_SUFFIX . '.css', array(), RODOLFO_VERSION );
    wp_enqueue_script( $handle, get_template_directory_uri() . '/assets/js/parallax' . RODOLFO_ASSET_SUFFIX . '.js', array(), RODOLFO_VERSION, true );
    $levels = array( 'subtle' => 0.035, 'medium' => 0.065, 'strong' => 0.10 );
    $config = array(
        'selector' => implode( ',', $targets ),
        'strength' => $levels[ rodolfo_choice( 'rodolfo_parallax_intensity' ) ],
        'mobile'   => (bool) get_option( 'rodolfo_parallax_mobile' ),
    );
    wp_add_inline_script( $handle, 'window.rodolfoParallax=' . wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ';', 'before' );
}
add_action( 'wp_enqueue_scripts', 'rodolfo_parallax_assets', 30 );
