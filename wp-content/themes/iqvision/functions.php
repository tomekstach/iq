<?php
/**
 * IQ Vision Theme functions and definitions
 *
 * @link https://developer.wordpress.org/themes/basics/theme-functions/
 *
 * @package IQ Vision
 * @since 1.0.0
 */

/**
 * Define Constants
 */
define('CHILD_THEME_IQ_VISION_VERSION', '1.0.0');

/**
 * Enqueue styles
 */
function child_enqueue_styles()
{
    wp_enqueue_style('iq-vision-theme-css', get_stylesheet_directory_uri() . '/style.css', ['astra-theme-css'], CHILD_THEME_IQ_VISION_VERSION, 'all');
}

add_action('wp_enqueue_scripts', 'child_enqueue_styles', 15);

function ace_block_wp_admin()
{
    if (is_admin() && ! current_user_can('administrator') &&
        ! current_user_can('usermanager') &&
        ! (defined('DOING_AJAX') && DOING_AJAX)) {
        wp_safe_redirect(home_url());
        exit;
    }
}
add_action('admin_init', 'ace_block_wp_admin');

add_action('init', function () {
    pll_register_string('iqvision-theme', 'Show more');
    pll_register_string('iqvision-theme', 'Show less');
});
