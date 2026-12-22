<?php
// Run with ./scripts/local-wp.sh --user=techcloud-admin eval-file /scripts/check-commerce.php
use function TechCloud\Commerce\{preview,commit_batch,snapshot,read_csv};
if (!defined('WP_CLI') || !WP_CLI || home_url() !== 'http://localhost:8129') exit;
if (!current_user_can('manage_woocommerce')) WP_CLI::error('Run as local administrator.');
add_filter('pre_wp_mail','__return_true');
$prefix = 'TC-QA-' . wp_generate_password(8,false) . '-';
$a = $prefix.'1';
$b = $prefix.'2';
$records = [];
$ids = [];
$verify = function($test,$message) {
    if (!$test) throw new RuntimeException($message);
    WP_CLI::log('OK ' . $message);
};
$apply = function($plan) use (&$records) {
    if ($plan['errors']) throw new RuntimeException(implode(', ', $plan['errors']));
    $id = commit_batch($plan['items']);
    $records[] = $id;
    return $id;
};
$reverse = function($id) { commit_batch(get_post_meta($id,'_items',true),$id); };
try {
    $file = fopen('php://memory','w+');
    fwrite($file,"\xEF\xBB\xBFSKU,name,price,stock,mode,tiers,cost,markup\r\n$a,\"Laptop, 14 inch\",,12,buy,5:5|10:10,80,25\r\n$b,Office setup,,,quote,,,\r\n");
    rewind($file);
    $rows = read_csv($file);
    $verify(count(preview($rows,'all')['errors'])===2,'Unknown SKUs blocked by default');
    $plan = preview($rows,'all',true);
    $verify(!wc_get_product_id_by_sku($a) && !$plan['errors'],'Preview has no side effects');
    $drafts = $apply($plan);
    $ids = [wc_get_product_id_by_sku($a),wc_get_product_id_by_sku($b)];
    $one = wc_get_product($ids[0]);
    $two = wc_get_product($ids[1]);
    $verify($one->get_status()==='draft' && (float)$one->get_price()===100.0 && $one->get_stock_quantity()===12 && $two->get_status()==='draft','Markup, stock and draft creation');
    $bad = preview([['sku'=>$a,'price'=>'-1'],['sku'=>$a],['sku'=>$b,'stock'=>'1.3'],['sku'=>'','price'=>'0']],'all');
    $verify(count($bad['errors'])===4,'Invalid prices, duplicates, bad stock and missing SKU blocked');
    $verify(!empty(preview([['sku'=>$a,'tiers'=>'5:10|10:5']],'all')['errors']),'Reject declining discount');
    $p = $apply(preview([['sku'=>$a,'price'=>'110','stock'=>'3','name'=>'Ignored']],'price'));
    $s = snapshot(wc_get_product($ids[0]));
    $verify($s['price']==='110.00' && $s['stock']==='12' && $s['name']==='Laptop, 14 inch','Price-only scope');
    $reverse($p);
    $verify(snapshot(wc_get_product($ids[0]))['price']==='100.00','Undo regular price');
    $two->set_status('publish');
    $two->set_regular_price('12');
    $two->save();
    $one->set_status('publish');
    $one->save();
    $verify(!wc_get_product($ids[1])->is_purchasable(),'Quote-only product with price cannot be purchased');
    $stale = preview([['sku'=>$a,'price'=>'111'],['sku'=>$b,'price'=>'99']],'price');
    $stock = $apply(preview([['sku'=>$b,'price'=>'999','stock'=>'0']],'stock'));
    $s = snapshot(wc_get_product($ids[1]));
    $verify($s['stock']==='0' && $s['price']==='12.00' && $s['availability']==='outofstock','Stock only, including zero');
    $blocked = false;
    try { $apply($stale); } catch (RuntimeException $e) { $blocked = str_contains($e->getMessage(),'changed since review'); }
    $verify($blocked && snapshot(wc_get_product($ids[0]))['price']==='100.00','Stale second row rolls back first row');
    $reverse($stock);
    $verify(!wc_get_product($ids[1])->get_manage_stock() && wc_get_product($ids[1])->is_in_stock(),'Reverse tracking and restore availability');
    $blocked = false;
    try { $reverse($drafts); } catch (RuntimeException $e) { $blocked = true; }
    $verify($blocked && get_post_status($ids[0])==='publish','Protect published drafts from undo');
    $line = new class(wc_get_product($ids[0])) {
        public $quantity = 10;
        function __construct(public $product) {}
        function get_cart(){return [['data'=>$this->product, 'quantity'=>$this->quantity]];}
    };
    foreach ([10,10,5,4] as $qty) {
        $line->quantity = $qty;
        do_action('woocommerce_before_calculate_totals',$line);
        $verify((float)$line->product->get_price()===($qty>=10?90.0:($qty>=5?95.0:100.0)),'Unit price at quantity '.$qty);
    }
    $c = $prefix.'3';
    $temp = $apply(preview([['sku'=>$c,'name'=>'Test draft','mode'=>'quote']],'all',true));
    $ids[] = wc_get_product_id_by_sku($c);
    $reverse($temp);
    $verify(get_post_status(end($ids))==='trash','Untouched draft moved to Trash');
} finally {
    foreach (array_merge($ids,$records) as $id) if ($id) wp_delete_post($id,true);
}
