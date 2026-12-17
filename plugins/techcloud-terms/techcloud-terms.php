<?php
/*
Plugin Name: TechCloud Terms of Service
Description: Document and web reading formats for the TechCloud Terms of Service.
Version: 1.0.1
*/
defined('ABSPATH') || exit;
function tc_terms_templates($templates) {
    $templates['tc-terms-reader.php'] = 'TechCloud Terms of Service';
    return $templates;
}
add_filter('theme_page_templates', 'tc_terms_templates');
add_filter('template_include', function ($template) {
    if (is_page() && get_page_template_slug(get_queried_object_id()) === 'tc-terms-reader.php') {
        return __DIR__ . '/reader.php';
    }
    return $template;
}, 99);
register_activation_hook(__FILE__, function () {
    $page = get_page_by_path('terms-and-conditions', OBJECT, 'page');
    if (!$page || $page->ID !== 56 || $page->post_status !== 'publish' || !in_array(wp_parse_url(home_url(), PHP_URL_HOST), ['techcloud.sg', 'www.techcloud.sg'], true)) {
        wp_die('The expected published TechCloud Terms page could not be confirmed.');
    }
    if (get_post_meta($page->ID, '_tc_terms_published_version', true) === '2026-12-14') return;
    $content = file_get_contents(__DIR__ . '/terms-content.html');
    if (!$content || substr_count($content, '<!-- wp:heading') !== 41) wp_die('The Terms content is incomplete.');
    $key = '_tc_terms_before_20261214';
    if (!metadata_exists('post', $page->ID, $key)) {
        $backup = ['title' => $page->post_title, 'excerpt' => $page->post_excerpt, 'content' => $page->post_content, 'template' => get_page_template_slug($page->ID)];
        if (!add_post_meta($page->ID, $key, wp_slash($backup), true)) wp_die('Could not save the previous Terms page.');
    }
    wp_save_post_revision($page->ID);
    $updated = wp_update_post(wp_slash(['ID' => $page->ID, 'post_title' => 'Terms of Service', 'post_content' => $content, 'post_excerpt' => '', 'page_template' => 'tc-terms-reader.php']), true);
    if (is_wp_error($updated)) wp_die(esc_html($updated->get_error_message()));
    update_post_meta($page->ID, '_tc_terms_published_version', '2026-12-14');
});
