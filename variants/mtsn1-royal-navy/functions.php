<?php
/**
 * Functions for MTsN 1 Royal Navy Academic (Child Theme of mtsn1-modern)
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

add_filter( 'body_class', function( $classes ) {
    $classes[] = 'mtsn1-variant-royal-navy';
    return $classes;
} );

add_action( 'wp_enqueue_scripts', function() {
    $ver = file_exists( get_stylesheet_directory() . '/assets/css/variant.css' )
        ? filemtime( get_stylesheet_directory() . '/assets/css/variant.css' )
        : '1.0.0';
    wp_enqueue_style(
        'mtsn1-royal-navy-skin',
        get_stylesheet_directory_uri() . '/assets/css/variant.css',
        array( 'mtsn1-style' ),
        $ver
    );
}, 20 );
