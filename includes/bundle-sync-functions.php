<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Normalize bundle session IDs from post meta.
 * Supports arrays or comma-separated strings.
 *
 * @param mixed $raw_ids Raw post meta value.
 * @return int[]
 */
function wcbbs_normalize_session_ids($raw_ids): array {
    if (empty($raw_ids)) {
        return [];
    }

    if (is_string($raw_ids)) {
        $raw_ids = array_map('trim', explode(',', $raw_ids));
    }

    if (!is_array($raw_ids)) {
        return [];
    }

    $ids = [];

    foreach ($raw_ids as $value) {
        if (is_numeric($value)) {
            $id = (int) $value;
            if ($id > 0) {
                $ids[] = $id;
            }
        }
    }

    return array_values(array_unique($ids));
}

/**
 * Return session product IDs assigned to a bundle.
 */
function wcbbs_get_bundle_session_ids(int $bundle_id): array {
    $raw_ids = get_post_meta($bundle_id, '_bundle_session_ids', true);

    return wcbbs_normalize_session_ids($raw_ids);
}

/**
 * Get stock quantity with WooCommerce API first, fallback to post meta.
 */
function wcbbs_get_product_stock_qty(int $product_id): int {
    $product = function_exists('wc_get_product') ? wc_get_product($product_id) : null;

    if ($product && method_exists($product, 'get_stock_quantity')) {
        $qty = $product->get_stock_quantity();

        return max(0, (int) ($qty ?? 0));
    }

    return max(0, (int) get_post_meta($product_id, '_stock', true));
}

/**
 * Bundle is available only when each session has stock >= required quantity.
 */
function wcbbs_is_bundle_available(int $bundle_id, int $required_qty = 1): bool {
    $session_ids = wcbbs_get_bundle_session_ids($bundle_id);

    if (empty($session_ids)) {
        return false;
    }

    foreach ($session_ids as $session_id) {
        if (wcbbs_get_product_stock_qty($session_id) < $required_qty) {
            return false;
        }
    }

    return true;
}

/**
 * Decrease session stock when bundle purchase is paid/processed.
 * Protected by order meta for idempotency.
 */
function wcbbs_reduce_sessions_stock_for_bundle_purchase(int $order_id): void {
    $order = wc_get_order($order_id);

    if (!$order) {
        return;
    }

    if ((bool) $order->get_meta('_wcbbs_stock_synced', true)) {
        return;
    }

    foreach ($order->get_items() as $item) {
        if (!is_callable([$item, 'get_product']) || !is_callable([$item, 'get_quantity'])) {
            continue;
        }

        $product = $item->get_product();
        if (!$product || !$product->is_type('bundle')) {
            continue;
        }

        $bundle_id = (int) $item->get_product_id();
        $line_qty = max(1, (int) $item->get_quantity());

        $session_ids = wcbbs_get_bundle_session_ids($bundle_id);
        foreach ($session_ids as $session_id) {
            if (function_exists('wc_update_product_stock')) {
                wc_update_product_stock($session_id, $line_qty, 'decrease');
            } else {
                $current = wcbbs_get_product_stock_qty($session_id);
                update_post_meta($session_id, '_stock', max(0, $current - $line_qty));
            }
        }
    }

    $order->update_meta_data('_wcbbs_stock_synced', 'yes');
    $order->save();
}
add_action('woocommerce_order_status_processing', 'wcbbs_reduce_sessions_stock_for_bundle_purchase', 20);
add_action('woocommerce_order_status_completed', 'wcbbs_reduce_sessions_stock_for_bundle_purchase', 20);

/**
 * Validate bundle and session cart additions against synced stock state.
 */
function wcbbs_validate_add_to_cart(bool $passed, int $product_id, int $quantity): bool {
    $product = wc_get_product($product_id);

    if (!$product) {
        return $passed;
    }

    if ($product->is_type('bundle') && !wcbbs_is_bundle_available($product_id, $quantity)) {
        wc_add_notice(
            __('Nie można kupić bundla: jedna z sesji nie ma wystarczającego stanu magazynowego.', 'woocommerce-bundle-booking-sync'),
            'error'
        );

        return false;
    }

    if ($product->is_type('booking') || $product->is_type('simple')) {
        $bundles = wcbbs_find_bundles_containing_session($product_id);
        foreach ($bundles as $bundle_id) {
            wcbbs_sync_bundle_stock_status((int) $bundle_id);
        }
    }

    return $passed;
}
add_filter('woocommerce_add_to_cart_validation', 'wcbbs_validate_add_to_cart', 10, 3);

/**
 * Find bundle products that include a given session product.
 * Uses object cache to reduce repeated DB lookups.
 *
 * @return int[]
 */
function wcbbs_find_bundles_containing_session(int $session_id): array {
    $cache_key = 'wcbbs_bundles_for_session_' . $session_id;
    $cached = wp_cache_get($cache_key, 'wcbbs');

    if (is_array($cached)) {
        return $cached;
    }

    $bundles = get_posts([
        'post_type' => 'product',
        'fields' => 'ids',
        'posts_per_page' => -1,
        'no_found_rows' => true,
        'suppress_filters' => true,
        'meta_query' => [[
            'key' => '_bundle_session_ids',
            'value' => '"' . $session_id . '"',
            'compare' => 'LIKE',
        ]],
    ]);

    if (empty($bundles)) {
        // fallback for CSV format.
        $bundles = get_posts([
            'post_type' => 'product',
            'fields' => 'ids',
            'posts_per_page' => -1,
            'no_found_rows' => true,
            'suppress_filters' => true,
            'meta_query' => [[
                'key' => '_bundle_session_ids',
                'value' => (string) $session_id,
                'compare' => 'LIKE',
            ]],
        ]);
    }

    $bundles = array_map('intval', $bundles);
    wp_cache_set($cache_key, $bundles, 'wcbbs', 5 * MINUTE_IN_SECONDS);

    return $bundles;
}

/**
 * Keep bundle stock status synced with session-level stock.
 */
function wcbbs_sync_bundle_stock_status(int $bundle_id): void {
    $bundle = wc_get_product($bundle_id);

    if (!$bundle) {
        return;
    }

    $available = wcbbs_is_bundle_available($bundle_id, 1);
    $target_status = $available ? 'instock' : 'outofstock';

    if ($bundle->get_stock_status() !== $target_status) {
        $bundle->set_stock_status($target_status);
        $bundle->save();
    }
}

/**
 * React to session stock updates by refreshing related bundle stock statuses.
 */
function wcbbs_on_session_stock_change($product): void {
    if (!$product || !method_exists($product, 'get_id')) {
        return;
    }

    $session_id = (int) $product->get_id();
    $bundles = wcbbs_find_bundles_containing_session($session_id);

    foreach ($bundles as $bundle_id) {
        wcbbs_sync_bundle_stock_status((int) $bundle_id);
    }
}
add_action('woocommerce_product_set_stock', 'wcbbs_on_session_stock_change', 10);
add_action('woocommerce_variation_set_stock', 'wcbbs_on_session_stock_change', 10);
