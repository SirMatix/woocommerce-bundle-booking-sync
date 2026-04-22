<?php

define('ABSPATH', __DIR__);
define('MINUTE_IN_SECONDS', 60);

$GLOBALS['meta'] = [];
$GLOBALS['posts'] = [];
$GLOBALS['cache'] = [];
$GLOBALS['actions'] = [];
$GLOBALS['filters'] = [];
$GLOBALS['notices'] = [];
$GLOBALS['products'] = [];
$GLOBALS['stock_updates'] = [];

function add_action($hook, $callback, $priority = 10, $args = 1) {}
function add_filter($hook, $callback, $priority = 10, $args = 1) {}
function __($text, $domain = null) { return $text; }
function wc_add_notice($msg, $type) { $GLOBALS['notices'][] = [$type, $msg]; }
function wp_cache_get($key, $group = '') { return $GLOBALS['cache'][$group . ':' . $key] ?? false; }
function wp_cache_set($key, $value, $group = '', $expire = 0) { $GLOBALS['cache'][$group . ':' . $key] = $value; }
function get_post_meta($id, $key, $single = true) { return $GLOBALS['meta'][$id][$key] ?? null; }
function update_post_meta($id, $key, $value) { $GLOBALS['meta'][$id][$key] = $value; }
function get_posts($args) { return $GLOBALS['posts']; }
function wc_update_product_stock($id, $qty, $op) { $GLOBALS['stock_updates'][] = [$id, $qty, $op]; }

class FakeProduct {
    private $id;
    private $type;
    private $stock;
    private $status = 'instock';
    public function __construct($id, $type, $stock = 0) { $this->id = $id; $this->type = $type; $this->stock = $stock; }
    public function get_id() { return $this->id; }
    public function is_type($type) { return $this->type === $type; }
    public function get_stock_quantity() { return $this->stock; }
    public function get_stock_status() { return $this->status; }
    public function set_stock_status($status) { $this->status = $status; }
    public function save() {}
}

function wc_get_product($id) {
    return $GLOBALS['products'][$id] ?? null;
}

class FakeOrderItem {
    public function get_product() { return $GLOBALS['products'][200] ?? null; }
    public function get_product_id() { return 200; }
    public function get_quantity() { return 2; }
}
class FakeOrder {
    private $meta = [];
    public function get_items() { return [new FakeOrderItem()]; }
    public function get_meta($k, $single = true) { return $this->meta[$k] ?? ''; }
    public function update_meta_data($k, $v) { $this->meta[$k] = $v; }
    public function save() {}
}
function wc_get_order($order_id) { return new FakeOrder(); }

require_once __DIR__ . '/../includes/bundle-sync-functions.php';

$GLOBALS['meta'][200]['_bundle_session_ids'] = [101, 102];
$GLOBALS['products'][101] = new FakeProduct(101, 'simple', 3);
$GLOBALS['products'][102] = new FakeProduct(102, 'simple', 0);
$GLOBALS['products'][200] = new FakeProduct(200, 'bundle', 0);

assert(wcbbs_normalize_session_ids('1, 2,3') === [1,2,3]);
assert(wcbbs_is_bundle_available(200, 1) === false);

$GLOBALS['products'][102] = new FakeProduct(102, 'simple', 5);
assert(wcbbs_is_bundle_available(200, 1) === true);

wcbbs_reduce_sessions_stock_for_bundle_purchase(300);
assert(count($GLOBALS['stock_updates']) === 2);

echo "OK\n";
