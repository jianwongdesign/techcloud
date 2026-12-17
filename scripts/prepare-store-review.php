<?php
// Set up a repeatable, loopback-only WooCommerce review in the project fixture.
if (!defined('WP_CLI') || !WP_CLI) exit;
if (home_url() !== 'http://localhost:8129' || get_stylesheet() !== 'techcloud') WP_CLI::error('Use the TechCloud local review site.');
if (!class_exists('WooCommerce')) WP_CLI::error('Install and activate WooCommerce first.');
$shop = get_page_by_path('shop');
$terms = get_page_by_path('terms-and-conditions');
if (!$shop || !$terms) WP_CLI::error('The existing Shop and Terms pages are required.');
if ($shop->post_title === 'Your next IT purchase starts here.') {
    wp_save_post_revision($shop->ID);
    $result = wp_update_post(['ID' => $shop->ID, 'post_title' => 'Shop', 'post_content' => '', 'post_excerpt' => ''], true);
    if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
}
update_option('woocommerce_shop_page_id', $shop->ID);
WC_Install::create_pages();
update_option('woocommerce_terms_page_id', $terms->ID);
update_option('woocommerce_default_country', 'SG');
update_option('woocommerce_currency', 'SGD');
update_option('woocommerce_allowed_countries', 'specific');
update_option('woocommerce_specific_allowed_countries', ['SG']);
update_option('woocommerce_coming_soon', 'no');
update_option('woocommerce_cheque_settings', [
    'enabled' => 'yes', 'title' => 'Local test order',
    'description' => 'Review checkout only. No money is collected.', 'instructions' => '',
]);
$sku = 'TC-LOCAL-CHECKOUT';
if (!wc_get_product_id_by_sku($sku)) {
    $product = new WC_Product_Simple();
    $product->set_name('Demo IT service');
    $product->set_slug('demo-it-service');
    $product->set_description('Local checkout sample for the TechCloud team.');
    $product->set_sku($sku);
    $product->set_regular_price('1.00');
    $product->set_virtual(true);
    $product->set_status('publish');
    $product->save();
}
flush_rewrite_rules(false);
WP_CLI::success('The local store, SGD review product, Terms link and offline test payment method are ready.');
