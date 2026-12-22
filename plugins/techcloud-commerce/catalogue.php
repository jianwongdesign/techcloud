<?php
namespace TechCloud\Commerce;
use RuntimeException;
defined('ABSPATH') || exit;

const COLUMNS = ['sku', 'name', 'price', 'stock', 'mode', 'tiers', 'cost', 'markup'];
const FIELDS = ['name', 'price', 'stock', 'mode', 'tiers'];
const LIMIT = 250;

function check($valid, $reason) {
    if (!$valid) throw new RuntimeException($reason);
}

function read_csv($file) {
    $header = fgetcsv($file, 0, ',', '"', '');
    check($header, 'Choose a non-empty UTF-8 CSV.');
    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
    $header = array_map(fn($value) => strtolower(trim((string)$value)), $header);
    check(in_array('sku', $header, true) && count(array_unique($header)) === count($header)
        && !array_diff($header, COLUMNS), 'Use the template headings once each. SKU is required.');
    $rows = [];
    while (($values = fgetcsv($file, 0, ',', '"', '')) !== false) {
        if ($values === [null]) continue;
        check(count($values) === count($header), 'Wrong number of columns at record ' . (count($rows)+2) . '.');
        check(count($rows) < LIMIT, 'Split the file into batches of up to ' . LIMIT . ' products.');
        $rows[] = array_combine($header, $values);
    }
    check($rows, 'Add product rows below the headings.');
    return $rows;
}

// Quantities must increase, and bigger volumes must give a better discount.
function parse_tiers($text) {
    $tiers = [];
    if ($text === '' || $text === '-') return [];
    foreach (explode('|', $text) as $pair) {
        check(preg_match('/^([1-9]\d{0,5}):([1-9]\d?)$/D', trim($pair), $m)
            && (int)$m[1] > (array_key_last($tiers) ?? 1) && (int)$m[2] > (int)end($tiers),
            'Enter increasing quantities and discounts (5:3|10:7), starting at 2 units. Maximum 99%.');
        $tiers[(int)$m[1]] = (int)$m[2];
    }
    return $tiers;
}

function money($value) {
    check(preg_match('/^\d{1,8}(\.\d{1,2})?$/D', $value) && (float)$value > 0,
        'Use a positive price or cost with up to two decimal places.');
    return wc_format_decimal($value, 2);
}

function snapshot($product) {
    if (!$product) return [];
    check($product->is_type('simple') && in_array($product->get_status(), ['publish','private','draft','pending'], true)
        && current_user_can('edit_product', $product->get_id()), 'Only editable simple products are supported.');
    $price = $product->get_regular_price('edit');
    return [
        'id' => $product->get_id(), 'sku' => $product->get_sku('edit'),
        'status' => $product->get_status(), 'name' => $product->get_name('edit'),
        'price' => $price === '' ? '' : wc_format_decimal($price, 2),
        'sale' => $product->get_sale_price('edit'),
        'stock' => $product->get_manage_stock('edit') ? (string)$product->get_stock_quantity('edit') : '',
        'availability' => $product->get_stock_status('edit'),
        'backorders' => $product->get_backorders('edit'),
        'mode' => $product->get_meta('_tc_mode') ?: 'buy',
        'tiers' => (string)$product->get_meta('_tc_tiers'),
    ];
}

function plan_row($row, $scope, $allow_new) {
    $sku = $row['sku'];
    $id = wc_get_product_id_by_sku($sku);
    $before = snapshot($id ? wc_get_product($id) : false);
    if (!$before) {
        check(!$id && $scope === 'all' && $allow_new && current_user_can('edit_products'), 'Unknown SKU. Enable new drafts only for new products.');
        check(!empty($row['name']), 'New products need a name.');
    } else {
        check($before['sku'] === $sku, 'Use the exact existing SKU, including capitalisation.');
    }
    $changes = [];
    if ($scope !== 'stock') {
        $price = $row['price'];
        if ($row['cost'] !== '' || $row['markup'] !== '') {
            check($price === '' && preg_match('/^\d{1,3}(\.\d{1,2})?$/D', $row['markup']),
                'Use either price or both cost and markup (%), up to 999.99.');
            $price = wc_format_decimal((float)money($row['cost']) * (1 + $row['markup']/100), 2);
        }
        if ($price !== '') {
            $changes['price'] = money($price);
            check(($before['sale'] ?? '') === '' || (float)$before['sale'] < (float)$changes['price'],
                'Regular price must exceed the existing sale price.');
        }
    }
    if ($scope !== 'price' && $row['stock'] !== '') {
        check(preg_match('/^\d{1,8}$/D', $row['stock']), 'Stock must be a whole quantity of zero or more.');
        check(get_option('woocommerce_manage_stock') === 'yes', 'Enable WooCommerce stock management first.');
        $changes['stock'] = (string)(int)$row['stock'];
    }
    if ($scope === 'all') {
        if ($row['name'] !== '') {
            check(mb_strlen($row['name']) <= 200 && $row['name'] === sanitize_text_field($row['name']), 'Use a plain product name up to 200 characters.');
            $changes['name'] = $row['name'];
        }
        if ($row['mode'] !== '') {
            check(in_array($row['mode'], ['buy','quote'], true), 'Mode must be buy or quote.');
            $changes['mode'] = $row['mode'];
        }
        if ($row['tiers'] !== '') {
            parse_tiers($row['tiers']);
            $changes['tiers'] = $row['tiers'] === '-' ? '' : $row['tiers'];
        }
    }
    $next = $changes + $before;
    if (!$before || isset($changes['mode'])) {
        check(($next['mode'] ?? 'buy') === 'quote' || ($next['price'] ?? '') !== '', 'Purchase mode needs a regular price.');
    }
    $changes = array_filter($changes, fn($v,$k) => ($before[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH);
    return compact('sku','before','changes');
}

function preview($rows, $scope, $allow_new = false) {
    check(in_array($scope, ['price','stock','all'], true) && $rows && count($rows) <= LIMIT, 'Invalid batch.');
    $seen = $errors = $items = [];
    foreach ($rows as $i => $raw) {
        try {
            $row = array_fill_keys(COLUMNS, '');
            foreach ($raw as $key => $val) {
                check(isset($row[$key]) && is_string($val) && mb_check_encoding($val,'UTF-8') && strlen($val) <= 1000, 'Invalid field or encoding.');
                $row[$key] = trim($val);
            }
            $sku = $row['sku'];
            check(preg_match('~^[a-zA-Z0-9][a-zA-Z0-9._/+ -]{0,99}$~D', $sku), 'Enter a valid SKU (1–100 characters).');
            check(!isset($seen[strtolower($sku)]), 'Duplicate SKU ' . $sku . '.');
            $seen[strtolower($sku)] = true;
            $items[] = plan_row($row, $scope, $allow_new);
        } catch (RuntimeException $e) {
            $errors[] = 'Record ' . ($i+1) . ' · ' . ($row['sku'] ? $row['sku'].' · ' : '') . $e->getMessage();
        }
    }
    return compact('items','errors');
}

function write_fields($product, $fields) {
    if (isset($fields['name'])) $product->set_name($fields['name']);
    if (isset($fields['price'])) $product->set_regular_price($fields['price']);
    if (isset($fields['stock'])) {
        $product->set_manage_stock($fields['stock'] !== '');
        $product->set_stock_quantity($fields['stock'] === '' ? null : (int)$fields['stock']);
        if (isset($fields['availability'])) $product->set_stock_status($fields['availability']);
    }
    foreach (['mode','tiers'] as $key) {
        if (isset($fields[$key])) $product->update_meta_data('_tc_' . $key, $fields[$key]);
    }
    check($product->save(), 'Could not save the product.');
}

// Lock managed product records before checking the reviewed state. No partial
// batch is committed on stale input or an exception on the local InnoDB store.
function commit_batch($items, $undo_id = 0) {
    global $wpdb;
    check(current_user_can('manage_woocommerce') && current_user_can('edit_products'), 'Permission denied.');
    $items = array_values(array_filter($items, fn($item) => $item['changes']));
    check($items, 'No changes to apply.');
    $touched = [];
    check($wpdb->query('START TRANSACTION') !== false, 'Could not start the batch.');
    try {
        if ($undo_id) {
            $wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE ID=%d FOR UPDATE", $undo_id));
            wp_cache_delete($undo_id, 'post_meta');
            check(get_post_type($undo_id) === 'tc_product_batch' && !get_post_meta($undo_id, '_undone', true)
                && get_post_meta($undo_id, '_items', true) === $items, 'This history entry is unavailable or already reversed.');
        }
        // Check the entire batch before triggering any product-save hooks.
        $products = [];
        foreach ($items as $index => $item) {
            $expected = $undo_id ? $item['after'] : $item['before'];
            $sku = $item['sku'];
            $id = $expected['id'] ?? 0;
            if ($id) {
                check((int)$wpdb->get_var($wpdb->prepare("SELECT ID FROM $wpdb->posts WHERE ID=%d FOR UPDATE", $id)) === $id, "Could not lock $sku.");
                check(false !== $wpdb->query($wpdb->prepare("SELECT meta_id FROM $wpdb->postmeta WHERE post_id=%d FOR UPDATE", $id)), 'Product is busy.');
                clean_post_cache($id);
            }
            $product = $id ? wc_get_product($id) : false;
            check((int)wc_get_product_id_by_sku($sku) === $id && snapshot($product) === $expected,
                "$sku changed since review. No batch applied. Check the latest catalogue.");
            if ($undo_id && !$item['before']) {
                check(current_user_can('delete_product', $id) && $product->get_status() === 'draft'
                    && draft_signature($product) === $item['signature'] && EMPTY_TRASH_DAYS,
                    "$sku is no longer an untouched draft. Review it manually.");
            }
            $products[$index] = $product;
        }
        foreach ($items as $index => $item) {
            $sku = $item['sku'];
            $product = $products[$index];
            if (!$product) {
                $product = new \WC_Product_Simple();
                $product->set_status('draft');
                $product->set_sku($sku);
            }
            if ($undo_id && !$item['before']) {
                $id = $product->get_id();
                check(wp_trash_post($id), "Could not trash $sku.");
                $touched[] = $id;
                continue;
            }
            $fields = $item['changes'];
            if ($undo_id) {
                $fields = array_intersect_key($item['before'], $fields);
                if (isset($fields['stock'])) $fields['availability'] = $item['before']['availability'];
            }
            write_fields($product, $fields);
            $touched[] = $product->get_id();
            $saved = wc_get_product($product->get_id());
            $after = snapshot($saved);
            check(!array_diff_assoc($fields, $after) && $after['sku'] === $sku, "Could not verify $sku.");
            $items[$index]['after'] = $after;
            if (!$item['before']) $items[$index]['signature'] = draft_signature($saved);
        }
        if ($undo_id) {
            check(add_post_meta($undo_id, '_undone', wp_get_current_user()->display_name . ' · ' . current_time('mysql'), true), 'Could not record reversal.');
            $batch = $undo_id;
        } else {
            $batch = wp_insert_post(['post_type'=>'tc_product_batch','post_status'=>'private','post_title'=>count($items) . ' product changes'], true);
            check(!is_wp_error($batch) && add_post_meta($batch, '_items', wp_slash($items), true), 'Could not save batch history.');
        }
        check(false !== $wpdb->query('COMMIT'), 'Could not commit changes.');
        return $batch;
    } catch (\Throwable $error) {
        $wpdb->query('ROLLBACK');
        foreach ($touched as $id) {
            clean_post_cache($id);
            wc_delete_product_transients($id);
        }
        throw $error;
    }
}

function draft_signature($product) {
    return hash('sha256', serialize($product->get_data()));
}
