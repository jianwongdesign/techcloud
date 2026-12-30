<?php
defined('ABSPATH') || exit;

// Place the same marks after the homepage service selector and the main shop loop.
add_filter('render_block_core/group', function ($html, $block) {
    if (!is_front_page() || !in_the_loop() || !is_main_query()) return $html;
    $classes = preg_split('/\s+/', $block['attrs']['className'] ?? '');
    if (!in_array('brief-services', $classes, true)) return $html;
    ob_start();
    get_template_part('inc/brand-grid');
    return $html . ob_get_clean();
}, 10, 2);

add_action('woocommerce_after_main_content', function () {
    if (is_shop() && !is_search() && !is_paged()) get_template_part('inc/brand-grid');
}, 8);

add_action('wp_enqueue_scripts', function () {
    if (!is_front_page() && !(function_exists('is_shop') && is_shop())) return;
    wp_enqueue_style('techcloud-brands', get_theme_file_uri('assets/brands.css'), ['techcloud-rich'], filemtime(get_theme_file_path('assets/brands.css')));
    wp_enqueue_script('techcloud-brands', get_theme_file_uri('assets/brands.js'), [], filemtime(get_theme_file_path('assets/brands.js')), true);
}, 25);
