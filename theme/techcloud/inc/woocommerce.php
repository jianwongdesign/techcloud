<?php
defined('ABSPATH') || exit;

// Let WooCommerce own the catalogue, product and checkout templates.
add_action('after_setup_theme', function () {
    if (!class_exists('WooCommerce')) return;
    remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
    remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
    remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    add_action('woocommerce_before_main_content', function () {
        echo '<main id="main" class="wrap tc-store">';
        echo '<nav class="tc-store-nav" aria-label="Store navigation">';
        foreach (['shop' => 'Shop', 'cart' => 'Cart', 'myaccount' => 'My account'] as $page => $label) {
            if (wc_get_page_id($page) > 0) {
                printf('<a href="%s">%s</a>', esc_url(wc_get_page_permalink($page)), esc_html($label));
            }
        }
        echo '</nav>';
    }, 10);
    add_action('woocommerce_after_main_content', function () { echo '</main>'; }, 10);
});
add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_woocommerce') || !is_woocommerce()) return;
    wp_enqueue_style('techcloud-store', get_theme_file_uri('assets/store.css'), ['techcloud-rich'], filemtime(get_theme_file_path('assets/store.css')));
});
