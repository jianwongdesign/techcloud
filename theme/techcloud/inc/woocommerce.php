<?php
defined('ABSPATH') || exit;

function tc_store_cart_count() {
    $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
    return sprintf(
        '<span id="tc-cart-count" class="tc-cart-count"><span class="tc-count-value">%s</span><span class="screen-reader-text">%s</span></span>',
        esc_html($count),
        $count == 1 ? ' item in cart' : ' items in cart'
    );
}

add_filter('woocommerce_add_to_cart_fragments', function ($fragments) {
    $fragments['#tc-cart-count'] = tc_store_cart_count();
    return $fragments;
});

function tc_store_navigation() {
    $areas = [
        'shop' => ['Shop', is_shop() || is_product_taxonomy()],
        'cart' => ['Cart', is_cart()],
        'myaccount' => ['My account', is_account_page()],
    ];
    echo '<nav class="tc-store-nav" aria-label="Store navigation">';
    foreach ($areas as $page => [$label, $current]) {
        if (wc_get_page_id($page) <= 0) continue;
        $is_cart_link = $page === 'cart';
        printf('<a href="%s"%s%s>%s%s</a>',
            esc_url(wc_get_page_permalink($page)),
            $current ? ' aria-current="page"' : '',
            $is_cart_link ? ' aria-label="Cart" aria-describedby="tc-cart-count"' : '',
            esc_html($label),
            $is_cart_link ? tc_store_cart_count() : ''
        );
    }
    echo '</nav>';
}

function tc_store_archive_hero() {
    if (!is_shop()) return;
    ?>
    <section class="tc-catalog-hero">
        <img src="<?php echo esc_url(get_theme_file_uri('assets/workplace.webp')); ?>" alt="" fetchpriority="high">
        <div>
            <h1>TechCloud shop</h1>
            <p>Request a bulk quote for any item, or buy directly when a price and purchase option are shown.</p>
            <a class="button button-light" href="#tc-catalog">Browse products <span aria-hidden="true">↓</span></a>
            <a class="text-link" href="<?php echo esc_url(home_url('/contact/')); ?>">Ask about equipment <?php echo tc_arrow(); ?></a>
        </div>
    </section>
    <?php
}

add_action('after_setup_theme', function () {
    if (!class_exists('WooCommerce')) return;
    remove_action('woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10);
    remove_action('woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10);
    remove_action('woocommerce_sidebar', 'woocommerce_get_sidebar', 10);
    add_action('woocommerce_before_main_content', function () {
        echo '<main id="main" class="wrap tc-store">';
        tc_store_archive_hero();
        tc_store_navigation();
    }, 10);
    add_filter('single_product_archive_thumbnail_size', function () { return 'woocommerce_single'; });
    add_filter('woocommerce_show_page_title', function ($show) { return is_shop() ? false : $show; });
    add_action('woocommerce_before_main_content', function () {
        if (is_shop()) remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
    }, 15);
    add_action('woocommerce_archive_description', function () {
        if (!is_shop()) return;
        $shop_url = wc_get_page_permalink('shop');
        ?>
        <div class="tc-catalog-heading" id="tc-catalog">
            <h2>Product catalogue</h2>
            <form class="tc-product-search" role="search" aria-label="Product catalogue" method="get" action="<?php echo esc_url($shop_url . '#tc-catalog'); ?>">
                <label for="tc-product-query" class="screen-reader-text">Search products</label>
                <input id="tc-product-query" type="search" name="s" value="<?php echo esc_attr(get_search_query(false)); ?>" placeholder="Search products">
                <input type="hidden" name="post_type" value="product">
                <?php if (isset($_GET['orderby']) && is_string($_GET['orderby'])) : ?>
                    <input type="hidden" name="orderby" value="<?php echo esc_attr(sanitize_key(wp_unslash($_GET['orderby']))); ?>">
                <?php endif; ?>
                <button type="submit">Search</button>
            </form>
        </div>
        <?php if (is_search() && get_search_query(false) !== '') : ?>
            <p class="tc-search-summary">Results for “<?php echo esc_html(get_search_query(false)); ?>” <a href="<?php echo esc_url($shop_url . '#tc-catalog'); ?>">Clear search</a></p>
        <?php endif;
    }, 5);
    add_action('woocommerce_after_main_content', function () { echo '</main>'; }, 10);
});

// Keep single matches in the catalogue so visitors can refine or clear the search.
add_filter('woocommerce_redirect_single_search_result', '__return_false');

add_action('woocommerce_single_product_summary', function () {
    global $product;
    if (!$product instanceof WC_Product) return;
    $contact_url = add_query_arg('enquire_product', $product->get_id(), home_url('/contact/'));
    echo '<a class="tc-product-enquiry" href="' . esc_url($contact_url . '#contact-form') . '">Ask about this product ' . tc_arrow() . '</a>';
}, 35);

add_filter('tc_enquiry_initial_message', function ($message) {
    $id = filter_input(INPUT_GET, 'enquire_product', FILTER_VALIDATE_INT);
    if (!$id || $id < 1 || !function_exists('wc_get_product')) return $message;
    $product = wc_get_product($id);
    if (!$product || $product->get_status() !== 'publish' || post_password_required($id) || !$product->is_visible()) return $message;
    return sprintf('I have a question about %s.', $product->get_name());
});

// Keep WooCommerce's native result count and sorting form in the same toolbar.
add_action('woocommerce_before_shop_loop', function () {
    echo '<div class="tc-catalog-toolbar">';
}, 19);
add_action('woocommerce_before_shop_loop', function () {
    ?>
    <div class="tc-layout-picker" role="group" aria-label="Product layout" hidden>
        <button type="button" data-view="grid" aria-pressed="true">Grid</button>
        <button type="button" data-view="list" aria-pressed="false">List</button>
    </div>
    </div>
    <?php
}, 31);

add_action('wp_enqueue_scripts', function () {
    if (!function_exists('is_woocommerce') || !(is_woocommerce() || is_cart() || is_checkout() || is_account_page())) return;
    if (is_shop() || is_product_taxonomy()) {
        wp_enqueue_script('techcloud-catalog-layout', get_theme_file_uri('assets/catalog-layout.js'), [], filemtime(get_theme_file_path('assets/catalog-layout.js')), true);
    }
    if ((is_cart() || is_checkout()) && !is_order_received_page() && (has_block('woocommerce/cart') || has_block('woocommerce/checkout'))) {
        wp_enqueue_script('techcloud-cart-count', get_theme_file_uri('assets/cart-count.js'), ['wc-blocks-data-store'], filemtime(get_theme_file_path('assets/cart-count.js')), true);
    } else {
        wp_enqueue_script('wc-cart-fragments');
    }
    wp_enqueue_style('techcloud-store', get_theme_file_uri('assets/store.css'), ['techcloud-rich'], filemtime(get_theme_file_path('assets/store.css')));
});

// Submit the same quantity and product fields through WooCommerce validation.
add_action('woocommerce_after_add_to_cart_button', function () {
    global $product;
    if (!$product || !$product->is_type('simple')) return;
    printf('<button class="button tc-buy-now" type="submit" name="add-to-cart" value="%d" formaction="%s">Buy now</button>', $product->get_id(), esc_url(add_query_arg('tc_buy_now', '1', $product->get_permalink())));
});
add_filter('woocommerce_add_to_cart_redirect', function ($url) {
    return isset($_GET['tc_buy_now']) && $_GET['tc_buy_now'] === '1' && isset($_POST['add-to-cart']) ? wc_get_checkout_url() : $url;
});
