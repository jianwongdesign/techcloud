<?php
// Install both reading formats on the existing local WordPress Terms page.
if (!defined('WP_CLI') || !WP_CLI) exit;
if (!in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['localhost', '127.0.0.1'], true)) WP_CLI::error('Local review only.');
$page = get_page_by_path('terms-and-conditions');
if (!$page) WP_CLI::error('The existing Terms page is required.');
$content = file_get_contents(__DIR__ . '/content/terms-of-service-20261214.html');
if (!$content) WP_CLI::error('Terms content could not be read.');
if (get_post_meta($page->ID, '_tc_terms_version', true) === '2026-12-14') {
    WP_CLI::success('Review already prepared.');
    return;
}
wp_save_post_revision($page->ID);
$result = wp_update_post(wp_slash([
    'ID' => $page->ID,
    'post_title' => 'Terms of Service',
    'post_excerpt' => '',
    'post_content' => $content,
    'page_template' => 'terms-of-service.php',
]), true);
if (is_wp_error($result)) WP_CLI::error($result->get_error_message());
update_post_meta($page->ID, '_tc_terms_version', '2026-12-14');
WP_CLI::success('Both Terms formats are ready on the existing local page.');
