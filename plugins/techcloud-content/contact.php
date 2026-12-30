<?php
defined('ABSPATH') || exit;

add_action('init', function () {
    register_post_type('tc_enquiry', [
        'labels' => ['name' => 'Enquiries', 'singular_name' => 'Enquiry'],
        'public' => false, 'publicly_queryable' => false, 'exclude_from_search' => true,
        'show_ui' => true, 'show_in_rest' => false, 'rewrite' => false, 'query_var' => false,
        'menu_icon' => 'dashicons-email-alt', 'supports' => ['title', 'editor'],
        'capabilities' => array_fill_keys(['edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts'], 'manage_options') + ['create_posts' => 'do_not_allow'],
        'map_meta_cap' => false,
    ]);
});

function tc_enquiry_email() {
    return sanitize_email(get_theme_mod('tc_email', 'hello@techcloud.sg'));
}
function tc_enquiry_bcc() {
    $email = get_option('tc_enquiry_bcc', '');
    return is_string($email) && is_email($email) ? $email : '';
}
function tc_enquiry_sanitize_bcc($value) {
    $email = is_string($value) ? trim($value) : '';
    if ($email === '' || is_email($email)) return $email;
    add_settings_error('tc_enquiry_bcc', 'invalid_bcc', 'Enter one valid BCC email address, or leave it blank.');
    return tc_enquiry_bcc();
}
add_action('admin_init', function () {
    register_setting('tc_enquiry_email_settings', 'tc_enquiry_bcc', ['type' => 'string', 'sanitize_callback' => 'tc_enquiry_sanitize_bcc', 'default' => '']);
});
add_action('admin_menu', function () {
    add_submenu_page('edit.php?post_type=tc_enquiry', 'Enquiry email settings', 'Email settings', 'manage_options', 'tc-enquiry-email', function () {
        if (!current_user_can('manage_options')) return;
        echo '<div class="wrap"><h1>Enquiry email settings</h1>';
        settings_errors();
        echo '<p>Contact-form notifications are sent to <strong>' . esc_html(tc_enquiry_email()) . '</strong>.</p><form action="options.php" method="post">';
        settings_fields('tc_enquiry_email_settings');
        echo '<table class="form-table"><tr><th scope="row"><label for="tc-enquiry-bcc">BCC email</label></th><td><input type="email" class="regular-text" id="tc-enquiry-bcc" name="tc_enquiry_bcc" value="' . esc_attr(tc_enquiry_bcc()) . '"><p class="description">Receive a hidden copy of each contact-form notification. Leave blank to disable.</p></td></tr></table>';
        submit_button();
        echo '</form></div>';
    });
});
function tc_enquiry_services() {
    return ['managed-it' => 'Managed IT services', 'end-user-support' => 'End-user IT support', 'staffing' => 'IT staffing', 'project-management' => 'Project management', 'infrastructure' => 'IT installation & infrastructure', 'not-sure' => 'Not sure yet'];
}
function tc_enquiry_service_for_page() {
    $pages = [
        'services/managed-it-services' => 'managed-it',
        'services/end-user-it-support' => 'end-user-support',
        'services/it-staffing' => 'staffing',
        'services/project-management' => 'project-management',
        'services/it-installation-infrastructure-setup' => 'infrastructure',
    ];
    if (!is_page()) return '';
    return $pages[get_page_uri(get_queried_object_id())] ?? '';
}

// The project-management detail page has a link instead of an inline form.
add_filter('the_content', function ($html) {
    if (!in_the_loop() || !is_main_query() || tc_enquiry_service_for_page() !== 'project-management') return $html;
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('a')) {
        if (in_array($tags->get_attribute('href'), ['/contact/#contact-form', home_url('/contact/#contact-form'), 'https://techcloud.sg/contact/#contact-form'], true)) {
            $tags->set_attribute('href', add_query_arg('service', 'project-management', home_url('/contact/')) . '#contact-form');
        }
    }
    return $tags->get_updated_html();
}, 20);

function tc_enquiry_values($raw) {
    $values = [];
    foreach (['name', 'email', 'company', 'phone', 'service', 'message', 'website', 'submission_token', 'item', 'quantity', 'needed_by'] as $field) {
        $value = isset($raw[$field]) && is_string($raw[$field]) ? trim($raw[$field]) : '';
        $values[$field] = $field === 'message' ? sanitize_textarea_field($value) : sanitize_text_field($value);
    }
    $values['equipment'] = ($raw['request_type'] ?? '') === 'equipment';
    if ($values['equipment']) $values['service'] = 'equipment';
    return $values;
}
function tc_enquiry_validate($values) {
    $errors = [];
    if (mb_strlen($values['name']) < 2 || mb_strlen($values['name']) > 120) $errors['name'] = 'Enter your name (2–120 characters).';
    if (!is_email($values['email']) || strlen($values['email']) > 254) $errors['email'] = 'Enter a valid email address.';
    if (mb_strlen($values['company']) > 160) $errors['company'] = 'Keep the company name under 160 characters.';
    if ($values['phone'] && !preg_match('/^[+0-9() .-]{6,40}$/', $values['phone'])) $errors['phone'] = 'Enter a phone number, or leave this field blank.';
    if ($values['equipment']) {
        if ($values['item'] === '' || mb_strlen($values['item']) > 200) $errors['item'] = 'Enter the item or model (up to 200 characters).';
        if (!preg_match('/^[1-9][0-9]{0,4}$/D', $values['quantity'])) $errors['quantity'] = 'Enter a quantity between 1 and 99,999.';
        $date = $values['needed_by'];
        if ($date !== '') {
            $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date, wp_timezone());
            if (!$parsed || $parsed->format('Y-m-d') !== $date || $date < current_datetime()->format('Y-m-d')) {
                $errors['needed_by'] = 'Choose today or a future date, or leave this blank.';
            }
        }
        if (mb_strlen($values['message']) > 5000) $errors['message'] = 'Keep your additional requirements under 5,000 characters.';
    } else {
        if (!array_key_exists($values['service'], tc_enquiry_services())) $errors['service'] = 'Choose a service, or select “Not sure yet”.';
        if (mb_strlen($values['message']) < 10 || mb_strlen($values['message']) > 5000) $errors['message'] = 'Describe what you need in 10–5,000 characters.';
    }
    return $errors;
}

// Return the stored enquiry ID. A mail failure does not discard the enquiry.
function tc_process_enquiry($raw, $ip) {
    $nonce = isset($raw['tc_nonce']) && is_string($raw['tc_nonce']) ? $raw['tc_nonce'] : '';
    if (!wp_verify_nonce($nonce, 'tc_send_enquiry')) return new WP_Error('expired', 'This form has expired. Please review your details and try again.');
    $values = tc_enquiry_values($raw);
    if ($values['website']) return new WP_Error('spam', 'Your enquiry could not be submitted. Please email us directly.');
    $errors = tc_enquiry_validate($values);
    if ($errors) return new WP_Error('validation', 'Please check the highlighted fields.', $errors);
    if (!preg_match('/^[a-f0-9-]{36}$/', $values['submission_token'])) return new WP_Error('expired', 'Please reload the form and try again.');
    $identity = hash_hmac('sha256', (string) $ip, wp_salt('nonce'));
    $receipt_key = 'tc_enquiry_done_' . hash('sha256', $identity . $values['submission_token']);
    $existing = get_transient($receipt_key);
    if ($existing) return (int) $existing;
    $rate_key = 'tc_enquiry_rate_' . $identity;
    $rate = get_transient($rate_key);
    if ($rate && ($rate['count'] >= 5 || time() - $rate['last'] < 30)) return new WP_Error('rate', 'Please wait a moment before sending another enquiry, or email us directly.');
    $id = wp_insert_post(wp_slash([
        'post_type' => 'tc_enquiry', 'post_status' => 'private',
        'post_title' => $values['name'] . ($values['company'] ? ' — ' . $values['company'] : ''),
        'post_content' => $values['message'],
    ]), true);
    if (is_wp_error($id)) return new WP_Error('storage', 'We could not save your enquiry. Please try again or email us directly.');
    foreach (['name', 'email', 'company', 'phone', 'service'] as $key) update_post_meta($id, '_tc_' . $key, $values[$key]);
    set_transient($receipt_key, $id, HOUR_IN_SECONDS);
    set_transient($rate_key, ['count' => ($rate['count'] ?? 0) + 1, 'last' => time()], HOUR_IN_SECONDS);
    $service = $values['equipment'] ? 'Equipment quote' : tc_enquiry_services()[$values['service']];
    $details = $values['message'];
    if ($values['equipment']) {
        foreach (['item', 'quantity', 'needed_by'] as $key) update_post_meta($id, '_tc_' . $key, wp_slash($values[$key]));
        $details = "Item: {$values['item']}\nQuantity: {$values['quantity']}\nNeeded by: " . ($values['needed_by'] ?: 'Flexible') . "\n\n" . $details;
    }
    $message = "New website enquiry\n\nName: {$values['name']}\nEmail: {$values['email']}\nCompany: {$values['company']}\nPhone: {$values['phone']}\nService: {$service}\n\n{$details}\n\nView in WordPress: " . admin_url('post.php?post=' . $id . '&action=edit');
    $headers = ['Reply-To: ' . sanitize_email($values['email'])];
    $bcc = tc_enquiry_bcc();
    if ($bcc) $headers[] = 'Bcc: ' . $bcc;
    $subject = $values['equipment'] ? 'TechCloud equipment quote #' : 'TechCloud website enquiry #';
    $sent = wp_mail(tc_enquiry_email(), $subject . $id, $message, $headers);
    update_post_meta($id, '_tc_notification_bcc', $bcc);
    update_post_meta($id, '_tc_notification', $sent ? 'Accepted by mail transport' : 'Email notification failed — enquiry retained here');
    return $id;
}

function tc_handle_enquiry() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { wp_safe_redirect(home_url('/contact/#contact-form')); exit; }
    $raw = wp_unslash($_POST);
    $target = home_url(($raw['request_type'] ?? '') === 'equipment' ? '/shop/' : '/contact/');
    $result = tc_process_enquiry($raw, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (is_wp_error($result)) {
        $feedback = wp_generate_password(32, false, false);
        set_transient('tc_form_' . $feedback, ['message' => $result->get_error_message(), 'errors' => $result->get_error_data() ?: [], 'values' => tc_enquiry_values($raw)], 10 * MINUTE_IN_SECONDS);
        wp_safe_redirect(add_query_arg('form_feedback', $feedback, $target) . '#contact-form');
    } else {
        wp_safe_redirect(add_query_arg('enquiry', 'received', $target) . '#contact-form');
    }
    exit;
}
add_action('admin_post_nopriv_tc_send_enquiry', 'tc_handle_enquiry');
add_action('admin_post_tc_send_enquiry', 'tc_handle_enquiry');

add_shortcode('techcloud_contact_form', function () { return tc_render_enquiry_form(false); });
add_shortcode('techcloud_equipment_quote', function () { return tc_render_enquiry_form(true); });

function tc_render_enquiry_form($equipment) {
    $feedback = []; $values = tc_enquiry_values([]); $errors = [];
    $values['quantity'] = '1';
    if (!$equipment) {
        $values['message'] = apply_filters('tc_enquiry_initial_message', '');
        $requested = isset($_GET['service']) && is_string($_GET['service']) ? sanitize_key(wp_unslash($_GET['service'])) : '';
        $values['service'] = is_page('contact') && isset(tc_enquiry_services()[$requested]) ? $requested : tc_enquiry_service_for_page();
    }
    $key = isset($_GET['form_feedback']) && is_string($_GET['form_feedback']) ? sanitize_text_field(wp_unslash($_GET['form_feedback'])) : '';
    if (preg_match('/^[A-Za-z0-9]{32}$/', $key)) {
        $feedback = get_transient('tc_form_' . $key) ?: [];
        delete_transient('tc_form_' . $key);
        $values = $feedback['values'] ?? $values; $errors = $feedback['errors'] ?? [];
    }
    $received = isset($_GET['enquiry']) && $_GET['enquiry'] === 'received';
    $status = $feedback['message'] ?? ($received ? 'Thank you. Your enquiry has been received.' : '');
    $error_attrs = function ($name) use ($errors) { return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="tc-' . esc_attr($name) . '-error"' : ''; };
    $error_text = function ($name) use ($errors) { if (isset($errors[$name])) echo '<p class="field-error" id="tc-' . esc_attr($name) . '-error">' . esc_html($errors[$name]) . '</p>'; };
    ob_start(); ?>
    <form id="contact-form" class="enquiry-form" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" data-contact-form data-contact-email="<?php echo esc_attr(tc_enquiry_email()); ?>">
        <h2><?php echo $equipment ? 'Equipment quote request' : 'Send us an enquiry'; ?></h2>
        <p class="form-intro"><?php echo $equipment ? 'Tell us what you need and our team will follow up.' : 'Tell us what you need help with.'; ?> Fields marked * are required.</p>
        <div class="form-status <?php echo $feedback ? 'is-error' : 'is-success'; ?>" role="status" aria-live="polite" tabindex="-1" <?php echo $status ? '' : 'hidden'; ?>><p><?php echo esc_html($status); ?></p></div>
        <?php wp_nonce_field('tc_send_enquiry', 'tc_nonce', false); ?>
        <?php if ($equipment) : ?><input type="hidden" name="request_type" value="equipment"><?php endif; ?>
        <input type="hidden" name="action" value="tc_send_enquiry">
        <input type="hidden" name="submission_token" value="<?php echo esc_attr(wp_generate_uuid4()); ?>">
        <div class="form-trap" aria-hidden="true"><label for="tc-website">Leave this field empty</label><input id="tc-website" type="text" name="website" tabindex="-1" autocomplete="off"></div>
        <div class="form-fields">
            <div class="form-field"><label for="tc-name">Name *</label><input id="tc-name" name="name" autocomplete="name" maxlength="120" minlength="2" required value="<?php echo esc_attr($values['name']); ?>"<?php echo $error_attrs('name'); ?>><?php $error_text('name'); ?></div>
            <div class="form-field"><label for="tc-email">Email *</label><input id="tc-email" type="email" name="email" autocomplete="email" maxlength="254" required value="<?php echo esc_attr($values['email']); ?>"<?php echo $error_attrs('email'); ?>><?php $error_text('email'); ?></div>
            <div class="form-field"><label for="tc-company">Company <span>(optional)</span></label><input id="tc-company" name="company" autocomplete="organization" maxlength="160" value="<?php echo esc_attr($values['company']); ?>"<?php echo $error_attrs('company'); ?>><?php $error_text('company'); ?></div>
            <div class="form-field"><label for="tc-phone">Phone <span>(optional)</span></label><input id="tc-phone" type="tel" name="phone" autocomplete="tel" maxlength="40" value="<?php echo esc_attr($values['phone']); ?>"<?php echo $error_attrs('phone'); ?>><?php $error_text('phone'); ?></div>
            <?php if ($equipment) : ?>
            <div class="form-field form-field-wide"><label for="tc-item">Item or model *</label><input id="tc-item" name="item" maxlength="200" required value="<?php echo esc_attr($values['item']); ?>"<?php echo $error_attrs('item'); ?>><?php $error_text('item'); ?></div>
            <div class="form-field"><label for="tc-quantity">Quantity *</label><input id="tc-quantity" name="quantity" type="number" min="1" max="99999" step="1" required value="<?php echo esc_attr($values['quantity']); ?>"<?php echo $error_attrs('quantity'); ?>><?php $error_text('quantity'); ?></div>
            <div class="form-field"><label for="tc-needed_by">Needed by <span>(optional)</span></label><input id="tc-needed_by" name="needed_by" type="date" value="<?php echo esc_attr($values['needed_by']); ?>"<?php echo $error_attrs('needed_by'); ?>><?php $error_text('needed_by'); ?></div>
            <?php else : ?>
            <div class="form-field form-field-wide"><label for="tc-service">What can we help with? *</label><select id="tc-service" name="service" required<?php echo $error_attrs('service'); ?>><option value="">Select a service</option><?php foreach (tc_enquiry_services() as $key => $label) : ?><option value="<?php echo esc_attr($key); ?>" <?php selected($values['service'], $key); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?></select><?php $error_text('service'); ?></div>
            <?php endif; ?>
            <div class="form-field form-field-wide"><label for="tc-message"><?php echo $equipment ? 'Additional requirements (optional)' : 'Your message *'; ?></label><textarea id="tc-message" name="message" rows="5" maxlength="5000"<?php if (!$equipment) echo ' minlength="10" required'; ?><?php echo $error_attrs('message'); ?>><?php echo esc_textarea($values['message']); ?></textarea><?php $error_text('message'); ?></div>
        </div>
        <p class="form-note">We’ll use these details to respond to your enquiry.</p>
        <button class="button" type="submit"><?php echo $equipment ? 'Request a quote' : 'Send enquiry'; ?> <svg class="arrow-icon" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M5 19 19 5M5 5h14v14"/></svg></button>
    </form>
    <?php return ob_get_clean();
}

add_action('add_meta_boxes_tc_enquiry', function () {
    add_meta_box('tc-enquiry-details', 'Contact details', function ($post) {
        $equipment = get_post_meta($post->ID, '_tc_service', true) === 'equipment';
        $fields = ['name' => 'Name', 'email' => 'Email', 'company' => 'Company', 'phone' => 'Phone', 'service' => 'Service', 'notification' => 'Notification', 'notification_bcc' => 'Notification BCC'];
        if ($equipment) $fields += ['item' => 'Item or model', 'quantity' => 'Quantity', 'needed_by' => 'Needed by'];
        foreach ($fields as $key => $label) {
            $value = get_post_meta($post->ID, '_tc_' . $key, true);
            if ($key === 'service') $value = $equipment ? 'Equipment quote' : (tc_enquiry_services()[$value] ?? $value);
            echo '<p><strong>' . esc_html($label) . ':</strong> ' . esc_html($value ?: '—') . '</p>';
        }
    }, 'tc_enquiry', 'side');
});
