<?php
/**
 * Plugin Name: TechCloud Product Manager
 * Description: Review SKU updates, manage volume discounts and collect equipment quotation requests.
 * Version: 0.1.0
 * Requires Plugins: woocommerce, techcloud-content
 * Requires PHP: 8.1
 */
namespace TechCloud\Commerce;
defined('ABSPATH') || exit;

add_action('plugins_loaded', function () {
    if (!class_exists('WooCommerce')) return;
    require_once __DIR__ . '/catalogue.php';
    require_once __DIR__ . '/store.php';
    if (is_admin()) require_once __DIR__ . '/manager.php';
    add_action('init', function () {
        register_post_type('tc_product_batch', [
            'public' => false, 'rewrite' => false, 'query_var' => false,
            'can_export' => false, 'supports' => false,
            'capabilities' => array_fill_keys(['read_post','edit_post','delete_post','edit_posts','read_private_posts'], 'manage_woocommerce'),
        ]);
    });
});
