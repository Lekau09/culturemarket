<?php
/**
 * CultureMarket LS — Application Constants
 */

// Site info
define('SITE_NAME', 'CultureMarket LS');
define('SITE_TAGLINE', 'Authentic Basotho Fashion & Heritage Textiles');
define('SITE_EMAIL', 'hello@culturemarket.co.ls');

// Base URL — adjust if your XAMPP path differs
define('BASE_URL', '/culturemarket');

// File paths
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads/products/');
define('ASSETS_URL', BASE_URL . '/assets');
define('IMAGES_URL', ASSETS_URL . '/images');

// Delivery fees (in Maloti - LSL)
define('DELIVERY_FEE_PICKUP', 0.00);
define('DELIVERY_FEE_LOCAL', 50.00);
define('DELIVERY_FEE_COURIER', 350.00);

// Currency
define('CURRENCY', 'M'); // Maloti symbol

// Pagination
define('PRODUCTS_PER_PAGE', 12);
define('ORDERS_PER_PAGE', 10);
