# WooCommerce Bundle Booking Sync

## Description
WooCommerce Bundle Booking Sync is a custom plugin designed to manage stock synchronization between individual session products and bundle products in WooCommerce. It ensures that when a bundle is purchased, the stock of individual sessions is automatically updated, and it also manages the availability of bundles based on session stock.

## Features
- Synchronizes stock between bundle products and individual sessions.
- Prevents overbooking of session slots by tracking stock in real-time.
- Automatically adjusts stock when a bundle or a single session is purchased.
- Seamlessly integrates with WooCommerce and WooCommerce Bookings.

## Installation

### 1. Install the Plugin
- Download the plugin zip file from GitHub or clone the repository.
- In your WordPress admin dashboard, go to **Plugins** > **Add New** > **Upload Plugin**.
- Choose the plugin zip file and click **Install Now**.
- After installation, activate the plugin.

### 2. Plugin Configuration
- This plugin works alongside WooCommerce and WooCommerce Bookings.
- Ensure that you have **WooCommerce** and **WooCommerce Bookings** installed and activated.
- The plugin uses custom meta fields to link individual session products to a bundle. Make sure to add the correct session IDs to each bundle product.

### 3. Creating a Bundle
- Create individual session products in WooCommerce.
- Create a new product, select **Simple Product**, and check the **Bundle** option.
- In the **Bundle Session IDs** meta field, add the session product IDs (separate by commas).

### 4. Purchasing a Bundle
- When a customer purchases a bundle, stock for each session in the bundle will be automatically reduced by 1.
- If a customer buys a single session, it will affect the availability of bundles.

### 5. Managing Stock
- Stock for individual sessions is automatically updated when a bundle is purchased or a single session is bought.
- The bundle is unavailable if any session within it runs out of stock.

## Usage

### Bundle Synchronization
1. Ensure that your bundle product has the session product IDs linked.
2. When a bundle is purchased, the system will check stock availability for each session.
3. If all sessions in the bundle have sufficient stock, the bundle will be available for purchase.
4. If a single session runs out of stock, the bundle will be marked as unavailable.

### Handling Stock Failures
- If a customer tries to purchase a bundle that includes a session with 0 stock, they will receive an error and will not be able to proceed with the purchase.

## Requirements
- WordPress 5.0 or higher
- WooCommerce 4.0 or higher
- WooCommerce Bookings (for managing session bookings)
- PHP 7.4 or higher

## Troubleshooting
- If the plugin is not working as expected, check the WooCommerce settings for session products.
- Ensure that all session products have the correct IDs linked to the bundle.

## License
This plugin is licensed under the GPL-2.0 License.

## Support
For issues or feature requests, please open an issue on the GitHub repository.