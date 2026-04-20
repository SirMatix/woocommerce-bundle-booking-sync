// Sprawdzamy stock dla sesji i aktywujemy/dezaktywujemy dostępność bundla
function check_bundle_availability($bundle_id) {
    // Pobierz wszystkie produkty w bundle
    $product_ids = get_post_meta($bundle_id, '_bundle_session_ids', true); // Zakładając, że sesje są przechowywane jako meta

    $min_stock = 9999; // Aby znaleźć minimalny stock

    foreach($product_ids as $product_id) {
        $stock = get_post_meta($product_id, '_stock', true);
        if($stock < $min_stock) {
            $min_stock = $stock;
        }
    }

    // Jeśli minimalny stock = 0, bundle jest niedostępny
    if($min_stock == 0) {
        return false; // Bundle unavailable
    }

    return true; // Bundle available
}

// Funkcja, która będzie odliczać stock z sesji
function update_session_stock_after_bundle_purchase($order_id) {
    $order = wc_get_order($order_id);
    foreach($order->get_items() as $item) {
        if($item->get_product()->is_type('bundle')) {
            // Odnajdź produkty sesji powiązane z tym bundlem
            $product_ids = get_post_meta($item->get_product_id(), '_bundle_session_ids', true);
            foreach($product_ids as $product_id) {
                // Zmniejszamy stock sesji
                $stock = get_post_meta($product_id, '_stock', true);
                update_post_meta($product_id, '_stock', $stock - 1);
            }
        }
    }
}

add_action('woocommerce_order_status_completed', 'update_session_stock_after_bundle_purchase');

// Funkcja sprawdzająca dostępność bundla przy zakupie pojedynczej sesji
function check_single_session_availability($product_id) {
    $bundle_products = get_posts([
        'post_type' => 'product',
        'meta_query' => [
            [
                'key' => '_bundle_session_ids',
                'value' => $product_id,
                'compare' => 'LIKE',
            ]
        ]
    ]);

    // Jeśli jakieś bundle ma ten produkt, sprawdzamy jego stock
    foreach($bundle_products as $bundle_product) {
        if (!check_bundle_availability($bundle_product->ID)) {
            // Zablokuj zakup sesji, jeśli bundla brak
            wc_add_notice(__('Sorry, this session is no longer available as part of the bundle.'), 'error');
            return false;
        }
    }

    return true;
}

add_action('woocommerce_before_add_to_cart_button', 'check_single_session_availability');

