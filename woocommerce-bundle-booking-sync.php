<?php
/*
Plugin Name: WooCommerce Bundle Booking Sync
Description: Syncs stock between bundle products and individual session products in WooCommerce.
Version: 1.1.0
Author: Twoje Imię
License: GPL2
*/

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Bootstrap plugin after plugins are loaded, so WooCommerce APIs are available.
 */
function wcbbs_bootstrap(): void {
    if (!function_exists('WC')) {
        return;
    }

    require_once __DIR__ . '/includes/bundle-sync-functions.php';
}
add_action('plugins_loaded', 'wcbbs_bootstrap');
