<?php
defined('ABSPATH') || exit;

add_filter('manage_tc_enquiry_posts_columns', function ($columns) {
    $columns['tc_notification'] = 'Email notification';
    return $columns;
});
add_action('manage_tc_enquiry_posts_custom_column', function ($column, $id) {
    if ($column !== 'tc_notification') return;
    $status = get_post_meta($id, '_tc_notification', true);
    echo esc_html($status ?: 'No recorded status');
}, 10, 2);

add_action('wp_dashboard_setup', function () {
    if (!current_user_can('manage_options')) return;
    wp_add_dashboard_widget('tc_failed_notifications', 'TechCloud enquiry email failures', function () {
        $failures = new WP_Query([
            'post_type' => 'tc_enquiry', 'post_status' => 'private', 'posts_per_page' => 5,
            'meta_key' => '_tc_notification', 'meta_value' => 'Email notification failed — enquiry retained here',
        ]);
        if (!$failures->have_posts()) {
            echo '<p>No failed enquiry notifications recorded.</p>';
            return;
        }
        echo '<p>' . esc_html(number_format_i18n($failures->found_posts)) . ' saved enquiries have a recorded email failure. Open a record to follow up.</p><ul>';
        foreach ($failures->posts as $record) {
            echo '<li><a href="' . esc_url(get_edit_post_link($record->ID)) . '">Enquiry #' . (int) $record->ID . '</a> · ' . esc_html(get_the_date('', $record)) . '</li>';
        }
        echo '</ul><a href="' . esc_url(admin_url('edit.php?post_type=tc_enquiry')) . '">View all enquiries</a>';
    });
});
