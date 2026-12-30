<?php
namespace TechCloud\Commerce;
defined('ABSPATH') || exit;

function quote_only($product) {
    return $product->is_type('simple') && $product->get_meta('_tc_mode') === 'quote';
}

add_filter('woocommerce_is_purchasable', fn($allowed,$p) => $allowed && !quote_only($p), 99, 2);
add_filter('woocommerce_get_price_html', fn($html,$p) => !is_admin() && quote_only($p) ? 'Price on request' : $html, 20, 2);
add_filter('woocommerce_loop_add_to_cart_link', fn($html,$p) => quote_only($p) ? '' : $html, 20, 2);
add_filter('woocommerce_structured_data_product', function ($data,$p) {
    if (quote_only($p)) unset($data['offers']);
    return $data;
}, 20, 2);
// The public Store API builds numeric prices separately from price HTML.
// Keep the original values available to editors and WooCommerce operations.
foreach (['price','regular_price','sale_price'] as $field) {
    add_filter('woocommerce_product_get_' . $field, function ($price, $product) {
        if (defined('REST_REQUEST') && REST_REQUEST &&
            str_starts_with($GLOBALS['wp']->query_vars['rest_route'] ?? '', '/wc/store/') &&
            quote_only($product)) return '';
        return $price;
    }, 20, 2);
}

function product_tiers($product) {
    if (!$product->is_type('simple') || quote_only($product)) return [];
    try {
        return parse_tiers((string)$product->get_meta('_tc_tiers'));
    } catch (\RuntimeException $e) {
        return [];
    }
}

// Read the current catalogue price on every pass so updating quantity also
// removes the discount and repeated Store API calculations never compound it.
add_action('woocommerce_before_calculate_totals', function ($cart) {
    foreach ($cart->get_cart() as $line) {
        $product = $line['data'];
        $tiers = product_tiers($product);
        if (!$tiers) continue;
        $base = wc_get_product($product->get_id())->get_price();
        if ($base === '') continue;
        $percent = 0;
        foreach ($tiers as $minimum=>$discount) {
            if ($line['quantity'] >= $minimum) $percent = $discount;
        }
        $unit = (float)$base * (100-$percent)/100;
        if ($base > 0) $unit = max($unit, 10 ** -wc_get_price_decimals());
        $product->set_price(wc_format_decimal($unit, wc_get_price_decimals()));
    }
}, 20);

add_action('woocommerce_single_product_summary', function () {
    global $product;
    $tiers = product_tiers($product);
    if (!$tiers) return;
    echo '<div class="tcq-tiers"><strong>Volume discounts</strong>';
    foreach ($tiers as $minimum=>$discount) {
        echo '<span>'.intval($minimum).'+ units · '.intval($discount).'% off</span>';
    }
    echo '</div>';
}, 25);

function quote_button() {
    global $product;
    if (!$product instanceof \WC_Product || post_password_required($product->get_id())) return;
    $url = add_query_arg(['tc_quote_product' => $product->get_id(), 'service' => 'not-sure'], home_url('/contact/'));
    printf('<a class="tcq-add %s" href="%s" data-id="%d" data-sku="%s" data-name="%s">Request a bulk quote</a>',
        quote_only($product) ? 'tcq-primary' : '', esc_url($url . '#contact-form'), $product->get_id(), esc_attr($product->get_sku()), esc_attr($product->get_name()));
}
add_filter('tc_enquiry_initial_message', function ($message) {
    $id = filter_input(INPUT_GET, 'tc_quote_product', FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || get_post_type($id) !== 'product') return $message;
    $product = wc_get_product($id);
    if (!$product || $product->get_status() !== 'publish' || post_password_required($id) || !$product->is_visible()) return $message;
    $reference = $product->get_sku() ?: '#' . $id;
    return sprintf("Please send me a bulk quote for %s [%s].\n\nQuantity required: ", $product->get_name(), $reference);
});
add_action('woocommerce_after_shop_loop_item', __NAMESPACE__ . '\\quote_button', 15);
add_action('woocommerce_single_product_summary', __NAMESPACE__ . '\\quote_button', 33);

add_action('wp_enqueue_scripts', function () {
    if (!is_woocommerce() && !is_cart() && !is_account_page() && !is_page('contact')) return;
    wp_enqueue_style('tc-quotes', plugins_url('quotes.css',__FILE__), [], filemtime(__DIR__.'/quotes.css'));
    wp_enqueue_script('tc-quotes', plugins_url('quotes.js',__FILE__), [], filemtime(__DIR__.'/quotes.js'), true);
}, 40);

add_action('wp_footer', function () {
    if (!wp_script_is('tc-quotes','enqueued') || is_page('contact')) return;
    ?>
    <dialog id="tcq" aria-labelledby="tcq-title">
        <div class="tcq-head"><h2 id="tcq-title">Request a bulk quote</h2><button type="button" aria-label="Close" data-close>×</button></div>
        <p>Choose the quantities you need. TechCloud will review your request.</p>
        <div data-lines></div>
        <p role="status"></p>
        <div class="tcq-actions">
            <a href="<?php echo esc_url(wc_get_page_permalink('shop').'#tc-catalog'); ?>">Browse products</a>
            <a class="button" data-request href="<?php echo esc_url(home_url('/contact/?tc_quote=1#contact-form')); ?>">Continue to enquiry</a>
        </div>
    </dialog>
    <?php
});
