<?php
/**
 * Include this file from the Hello Elementor child theme's functions.php:
 * require_once get_stylesheet_directory() . '/meet-team-functions.php';
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'init', function () {
    register_post_type( 'meet_team', array(
        'labels' => array(
            'name' => 'Meet Team', 'singular_name' => 'Player', 'add_new_item' => 'Add New Player',
            'edit_item' => 'Edit Player', 'all_items' => 'All Players',
        ),
        'public' => true,
        'has_archive' => true,
        'show_in_rest' => true,
        'menu_icon' => 'dashicons-groups',
        'rewrite' => array( 'slug' => 'meet-team', 'with_front' => false ),
        'supports' => array( 'title', 'thumbnail', 'page-attributes', 'editor' ),
    ) );
} );


if ( ! function_exists( 'mt_image_url' ) ) {
    function mt_image_url( $value, $size = 'full' ) {
        if ( is_array( $value ) ) {
            if ( ! empty( $value['ID'] ) ) { return wp_get_attachment_image_url( absint( $value['ID'] ), $size ); }
            return isset( $value['url'] ) ? $value['url'] : '';
        }
        if ( is_numeric( $value ) ) { return wp_get_attachment_image_url( absint( $value ), $size ); }
        return is_string( $value ) ? $value : '';
    }
}
add_action( 'wp_enqueue_scripts', function () {
    if ( ! is_singular( 'meet_team' ) ) { return; }
    $path = get_stylesheet_directory() . '/assets/meet-team.css';
    wp_enqueue_style( 'mt-player-template', get_stylesheet_directory_uri() . '/assets/meet-team.css', array(), file_exists( $path ) ? filemtime( $path ) : '1.0' );
} );
