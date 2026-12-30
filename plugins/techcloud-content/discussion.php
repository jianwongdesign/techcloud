<?php
defined('ABSPATH') || exit;

// TechCloud's editorial content does not accept visitor comments or pingbacks.
function tc_editorial_post_types() {
    return ['post', 'page', 'attachment', 'tc_case'];
}
add_action('init', function () {
    foreach (tc_editorial_post_types() as $type) {
        remove_post_type_support($type, 'comments');
        remove_post_type_support($type, 'trackbacks');
    }
}, 99);
function tc_editorial_discussion_open($open, $post_id) {
    return in_array(get_post_type($post_id), tc_editorial_post_types(), true) ? false : $open;
}
add_filter('comments_open', 'tc_editorial_discussion_open', 99, 2);
add_filter('pings_open', 'tc_editorial_discussion_open', 99, 2);

// Keep the moderation tools if a future extension enables its own reviews.
function tc_uses_comment_moderation() {
    foreach (get_post_types(['show_ui' => true], 'names') as $type) {
        if (post_type_supports($type, 'comments')) return true;
    }
    return false;
}
add_action('admin_menu', function () {
    if (!tc_uses_comment_moderation()) remove_menu_page('edit-comments.php');
}, 99);
add_action('admin_bar_menu', function ($bar) {
    if (!tc_uses_comment_moderation()) $bar->remove_node('comments');
}, 999);

add_action('admin_enqueue_scripts', function ($screen) {
    if ($screen !== 'index.php' || tc_uses_comment_moderation()) return;
    wp_add_inline_style('dashboard', '#dashboard_right_now .comment-count, #dashboard_right_now .comment-mod-count, #dashboard_activity #latest-comments { display: none; }');
});
