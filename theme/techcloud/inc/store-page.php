<?php
defined('ABSPATH') || exit;
get_header();
?>
<main id="main" class="wrap tc-store tc-store-service">
    <?php while (have_posts()) : the_post();
        $title = get_the_title();
        if (is_order_received_page()) $title = 'Order confirmation';
        ?>
        <header class="tc-service-head">
            <a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">← Back to shop</a>
            <h1><?php echo esc_html($title); ?></h1>
        </header>
        <?php tc_store_navigation(); ?>
        <div class="tc-store-body"><?php the_content(); ?></div>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
