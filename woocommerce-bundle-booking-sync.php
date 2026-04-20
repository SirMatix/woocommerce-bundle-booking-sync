<?php
/*
Plugin Name: WooCommerce Bundle Booking Sync
Description: Custom WooCommerce plugin for syncing stock between bundle products and individual sessions.
Version: 1.0
Author: Twoje Imię
License: GPL2
*/

// Hook to register the plugin
add_action('init', 'woocommerce_bundle_booking_sync_init');

function woocommerce_bundle_booking_sync_init() {
    // Include necessary files for your logic
    include_once('includes/bundle-sync-functions.php');
}