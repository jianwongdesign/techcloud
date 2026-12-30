<?php
namespace TechCloud\Commerce;
defined('ABSPATH') || exit;

function manager_url($tab = 'import') {
    return add_query_arg(['post_type'=>'product','page'=>'tc-manager','tab'=>$tab], admin_url('edit.php'));
}

add_action('admin_menu', function () {
    $hook = add_submenu_page('edit.php?post_type=product', 'TechCloud Product Manager', 'Product Manager',
        'manage_woocommerce', 'tc-manager', __NAMESPACE__ . '\\manager_screen');
    add_action('load-' . $hook, function () {
        wp_enqueue_style('tc-manager', plugins_url('manager.css', __FILE__), [], filemtime(__DIR__.'/manager.css'));
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') return;
        check_admin_referer('tc_manager');
        if (!current_user_can('manage_woocommerce') || !current_user_can('edit_products')) wp_die('Permission denied.');
        try {
            $data = wp_unslash($_POST);
            $action = $data['tc_action'] ?? '';
            if ($action === 'export') export_catalogue();
            if ($action === 'undo') {
                $id = absint($data['batch']);
                commit_batch(get_post_meta($id, '_items', true) ?: [], $id);
                wp_safe_redirect(manager_url('history').'&reversed='.$id);
                exit;
            }
            $prefix = 'tc_plan_' . get_current_user_id() . '_';
            if ($action === 'apply') {
                $key = $prefix . sanitize_key($data['token']);
                $items = get_transient($key);
                check($items, 'This preview has expired. Preview your changes again.');
                $id = commit_batch($items);
                delete_transient($key);
                wp_safe_redirect(manager_url('history').'&tc_saved='.$id);
                exit;
            }
            if ($action === 'edit') {
                $rows = $data['rows'] ?? [];
                check(is_array($rows) && count($rows) === (int)$data['row_count'], 'Incomplete editor submission.');
                // Never redirect a stale table row to a different product.
                foreach ($rows as $id => $row) {
                    $state = snapshot(wc_get_product($id));
                    check($state && wp_verify_nonce($data['versions'][$id] ?? '', 'tc_row_' . serialize($state)), 'The catalogue changed. Reload the editor.');
                    $rows[$id]['sku'] = $state['sku'];
                    foreach ($row as $field=>$value) {
                        check(in_array($field, FIELDS, true), 'Unknown field.');
                        if ($state[$field] === $value) $rows[$id][$field] = '';
                    }
                }
                $plan = preview($rows, 'all');
            } else {
                check($action === 'upload', 'Unknown action.');
                $file = $_FILES['csv'] ?? [];
                check(isset($file['error']) && !$file['error'] && $file['size'] <= 1048576
                    && is_uploaded_file($file['tmp_name']), 'Upload a CSV file up to 1 MB.');
                $plan = preview(read_csv(fopen($file['tmp_name'], 'rb')), $data['scope'], isset($data['drafts']));
            }
            $plan['token'] = wp_generate_uuid4();
            if (!$plan['errors']) {
                check(set_transient($prefix . $plan['token'], $plan['items'], 15 * MINUTE_IN_SECONDS), 'Unable to save preview.');
            }
            $GLOBALS['tc_review'] = $plan;
        } catch (\Throwable $e) {
            $GLOBALS['tc_error'] = $e instanceof \RuntimeException ? $e->getMessage() : 'Could not save this batch. Check the catalogue and retry.';
        }
    });
});

function export_catalogue() {
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="techcloud-catalogue-' . wp_date('Y-m-d') . '.csv"');
    $stream = fopen('php://output', 'w');
    fwrite($stream, "\xEF\xBB\xBF");
    fputcsv($stream, COLUMNS, ',', '"', '');
    $page = 1;
    do {
        $products = wc_get_products(['type'=>'simple','status'=>['publish','draft','private','pending'],
            'limit'=>100,'page'=>$page++,'orderby'=>'ID','order'=>'ASC']);
        foreach ($products as $p) {
            if (!current_user_can('edit_product', $p->get_id()) || $p->get_sku('edit') === '') continue;
            $state = snapshot($p);
            $cells = [];
            foreach (COLUMNS as $key) {
                $value = $state[$key] ?? '';
                // Prevent product text from becoming a spreadsheet formula.
                $cells[] = preg_match('/^\s*[=+@-]/u', $value) ? "'" . $value : $value;
            }
            fputcsv($stream, $cells, ',', '"', '');
        }
    } while (count($products) === 100);
    fclose($stream);
    exit;
}

function form_start($action) {
    echo '<form method="post" enctype="multipart/form-data">';
    wp_nonce_field('tc_manager');
    echo '<input type="hidden" name="tc_action" value="' . esc_attr($action) . '">';
}

function manager_screen() {
    $tabs = ['import'=>'CSV import','edit'=>'Quick editor','history'=>'History'];
    $tab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'import';
    ?>
    <div class="wrap tcm">
        <header><span>TECHCLOUD &nbsp; / &nbsp; <?php echo esc_html(get_woocommerce_currency()); ?></span>
        <h1>Product Manager</h1></header><hr class="wp-header-end">
        <nav aria-label="Product management"><?php foreach ($tabs as $key=>$title) : ?>
            <a href="<?php echo esc_url(manager_url($key)); ?>" <?php if ($key === $tab) echo 'aria-current="page"'; ?>><?php echo esc_html($title); ?></a>
        <?php endforeach; ?></nav>
        <?php
        if (isset($GLOBALS['tc_error'])) echo '<p class="tcm-error" role="alert">'.esc_html($GLOBALS['tc_error']).'</p>';
        if (isset($GLOBALS['tc_review'])) review_screen($GLOBALS['tc_review']);
        elseif ($tab === 'history') history_screen();
        elseif ($tab === 'edit') editor_screen();
        else import_screen();
        ?>
    </div>
    <?php
}

function import_screen() {
    ?>
    <div class="tcm-split"><section>
        <h2>Update products by SKU</h2>
        <p>Upload up to <?php echo LIMIT; ?> simple products per file. Review each change before saving.</p>
        <?php form_start('upload'); ?>
        <label class="tcm-upload">Choose a UTF-8 CSV file<input type="file" required name="csv" accept=".csv,text/csv"></label>
        <fieldset><legend>Fields to update</legend>
            <label><input type="radio" name="scope" value="price" checked> Prices only</label>
            <label><input type="radio" name="scope" value="stock"> Stock only</label>
            <label><input type="radio" name="scope" value="all"> All supplied fields</label>
        </fieldset>
        <label class="tcm-drafts"><input type="checkbox" name="drafts" value="1"> Create unknown SKUs as drafts</label>
        <div class="tcm-bar"><button class="button button-primary">Preview changes</button>
        <a download href="<?php echo esc_url(plugins_url('techcloud-products.csv', __FILE__)); ?>">Download template</a></div>
        </form>
        <hr>
        <h3>Start with existing products</h3>
        <p>Export editable simple products with SKUs. Keep the SKU column as text to preserve leading zeros.</p>
        <?php form_start('export'); ?>
        <button class="button">Export catalogue CSV</button></form>
    </section><section><h2>Preparing the sheet</h2>
    <p>Keep SKU spelling and case exact. Blank cells leave existing values alone. Remove unused columns if you prefer.</p>
    <dl><dt>Price</dt><dd>Regular unit price, or enter cost and markup instead. A cost of 100 with a markup of 20 sets the price to 120. Cost and markup are discarded after calculation.</dd>
    <dt>Stock</dt><dd>Enter the new total on hand. Zero means no units left. A number enables quantity tracking.</dd>
    <dt>Mode</dt><dd>Use <code>buy</code> for checkout and quotes, or <code>quote</code> for enquiries only. New items need a name and a price unless quote only.</dd>
    <dt>Volume discounts</dt><dd>Enter <code>5:3|10:7</code> in tiers for 3% off at 5 units and 7% at 10. Use <code>-</code> to remove all tiers.</dd></dl>
    </section></div>
    <?php
}

function change_table($items) {
    echo '<div class="tcm-scroll"><table><thead><tr><th>SKU</th><th>Product</th><th>Changes</th></tr></thead><tbody>';
    foreach ($items as $item) {
        $old = $item['before'];
        $changes = $item['changes'];
        echo '<tr><td>'.esc_html($item['sku']).'</td><td>'.esc_html($old['name'] ?? $changes['name']).'</td><td>';
        if (!$old) echo '<strong>New draft</strong><br>';
        if (!$changes) echo 'Unchanged';
        foreach ($changes as $k=>$v) {
            $from = ($old[$k] ?? '') === '' ? '—' : $old[$k];
            echo esc_html(ucfirst($k) . ' · ' . $from . ' → ') . '<strong>'.esc_html($v === '' ? '—' : $v).'</strong><br>';
        }
        echo '</td></tr>';
    }
    echo '</tbody></table></div>';
}

function review_screen($plan) {
    $items = $plan['items'];
    $errors = $plan['errors'];
    $changed = count(array_filter($items, fn($r) => $r['changes']));
    $new = count(array_filter($items, fn($r) => !$r['before']));
    $counts = ['New drafts'=>$new, 'Updates'=>$changed-$new, 'Unchanged'=>count($items)-$changed, 'Errors'=>count($errors)];
    echo '<section><h2>Review changes</h2><div class="tcm-stats">';
    foreach ($counts as $title=>$n) echo '<div><b>'.intval($n).'</b>'.esc_html($title).'</div>';
    echo '</div>';
    if ($errors) {
        echo '<div role="alert" class="tcm-error"><strong>Fix all errors and preview again.</strong>';
        foreach ($errors as $error) echo '<p>'.esc_html($error).'</p>';
        echo '</div>';
    }
    change_table($items);
    echo '<div class="tcm-bar">';
    if ($changed && !$errors) {
        form_start('apply');
        echo '<input type="hidden" name="token" value="'.esc_attr($plan['token']).'"><button class="button button-primary">Apply changes ('.intval($changed).')</button></form> Preview expires in 15 minutes.';
    }
    echo '<a href="'.esc_url(manager_url(($_GET['tab'] ?? '') === 'edit' ? 'edit' : 'import')).'">Start over</a></div></section>';
}

function pagination($tab, $page, $max) {
    echo '<div class="tcm-bar">';
    if ($page>1) echo '<a href="'.esc_url(manager_url($tab).'&paged='.($page-1)).'">← Previous</a>';
    echo 'Page '.intval($page).' of '.max(1,$max);
    if ($page<$max) echo '<a href="'.esc_url(manager_url($tab).'&paged='.($page+1)).'">Next →</a>';
    echo '</div>';
}

function editor_screen() {
    $page = max(1,absint($_GET['paged'] ?? 1));
    $results = wc_get_products(['type'=>'simple','status'=>['publish','draft','private','pending'],
        'limit'=>20,'page'=>$page,'paginate'=>true,'orderby'=>'ID','order'=>'DESC']);
    echo '<section><h2>Quick editor</h2><p>Blank values keep current data. Enter a stock total to enable tracking. Use tiers like 5:3|10:7 or a dash to clear. Preview this page before moving on.</p>';
    form_start('edit');
    echo '<div class="tcm-scroll tcm-editor"><table><thead><tr><th>SKU</th><th>Name</th><th>Price</th><th>Stock</th><th>Mode</th><th>Tiers</th></tr></thead><tbody>';
    $count = 0;
    foreach ($results->products as $p) {
        if (!current_user_can('edit_product', $p->get_id())) continue;
        $s = snapshot($p);
        $id = $s['id'];
        echo '<tr><td><a href="'.esc_url(get_edit_post_link($id)).'">'.esc_html($s['sku'] ?: 'Add SKU').'</a><br>'.esc_html($s['status']).'</td>';
        if (!$s['sku']) { echo '<td colspan="5">'.esc_html($s['name']).'</td></tr>'; continue; }
        $count++;
        foreach (FIELDS as $key) {
            $attrs = 'name="rows['.$id.']['.$key.']" aria-label="'.esc_attr($s['sku'].' '.$key).'"';
            echo '<td data-field="'.esc_attr(ucfirst($key)).'">';
            if ($key === 'name') echo '<input type="hidden" name="versions['.$id.']" value="'.esc_attr(wp_create_nonce('tc_row_'.serialize($s))).'">';
            if ($key === 'mode') echo '<select '.$attrs.'><option value="buy">Buy and quote</option><option value="quote" '.selected($s['mode'],'quote',false).'>Quote only</option></select>';
            else echo '<input '.$attrs.' value="'.esc_attr($s[$key]).'" size="'.($key==='name'?24:10).'">';
            echo '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table></div>';
    if ($count) echo '<input type="hidden" name="row_count" value="'.$count.'"><div class="tcm-bar"><button class="button button-primary">Preview changes</button></div>';
    echo '</form>';
    pagination('edit',$page,$results->max_num_pages);
    echo '</section>';
}

function history_screen() {
    $page = max(1,absint($_GET['paged'] ?? 1));
    $query = new \WP_Query(['post_type'=>'tc_product_batch','post_status'=>'private','posts_per_page'=>10,'paged'=>$page]);
    echo '<section><h2>Batch history</h2><p>Reversing a batch restores previous values and moves untouched new drafts to Trash. Later changes can block reversal.</p>';
    if (!$query->posts) echo '<p>No batches saved yet.</p>';
    foreach ($query->posts as $post) {
        $id = $post->ID;
        $undone = get_post_meta($id, '_undone', true);
        $active = $id === absint($_GET['tc_saved'] ?? $_GET['reversed'] ?? 0);
        echo '<details '.($active ? 'open' : '').'><summary>'.esc_html("#$id · $post->post_date · " . get_the_author_meta('display_name',$post->post_author)
            . ' · ' . $post->post_title . ($undone ? ' · Reversed by '.$undone : ' · Applied')).'</summary>';
        change_table(get_post_meta($id,'_items',true));
        if (!$undone) {
            form_start('undo');
            echo '<input type="hidden" name="batch" value="'.$id.'"><div class="tcm-bar"><label><input type="checkbox" required> Confirm reversal of #'.$id.'</label><button class="button">Reverse batch</button></div></form>';
        }
        echo '</details>';
    }
    pagination('history',$page,$query->max_num_pages);
    echo '</section>';
}
