-- CultureMarket LS Database Schema
-- Run this via setup.php or import directly into phpMyAdmin

CREATE DATABASE IF NOT EXISTS culturemarket_db
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE culturemarket_db;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    address VARCHAR(255) DEFAULT NULL,
    city VARCHAR(100) DEFAULT NULL,
    role ENUM('customer', 'vendor', 'admin') NOT NULL DEFAULT 'customer',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- BRANDS TABLE (Managed by Vendors)
-- ============================================================
CREATE TABLE IF NOT EXISTS brands (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT DEFAULT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    logo VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- CATEGORIES TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    image VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT NOT NULL,
    brand_id INT DEFAULT NULL,
    category_id INT DEFAULT NULL,
    name VARCHAR(200) NOT NULL,
    slug VARCHAR(220) NOT NULL UNIQUE,
    description TEXT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    compare_price DECIMAL(10,2) DEFAULT NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    featured TINYINT(1) DEFAULT 0,
    status ENUM('active', 'draft', 'out_of_stock') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- ORDERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    delivery_method ENUM('pickup', 'local_delivery', 'courier') DEFAULT 'local_delivery',
    payment_method ENUM('mpesa', 'ecocash', 'cod') DEFAULT 'cod',
    subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    shipping_address VARCHAR(255) DEFAULT NULL,
    shipping_city VARCHAR(100) DEFAULT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    notes TEXT DEFAULT NULL,
    promo_code VARCHAR(50) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ORDER ITEMS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    unit_price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- REVIEWS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_review (user_id, product_id)
) ENGINE=InnoDB;

-- ============================================================
-- PROMOTIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id INT DEFAULT NULL,
    code VARCHAR(50) NOT NULL,
    discount_percent INT NOT NULL DEFAULT 10,
    min_order DECIMAL(10,2) DEFAULT 0.00,
    max_uses INT DEFAULT NULL,
    used_count INT DEFAULT 0,
    active TINYINT(1) DEFAULT 1,
    expires_at DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_code_vendor (code, vendor_id),
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- CART TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    session_id VARCHAR(128) DEFAULT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- WISHLIST TABLE (User favorites)
-- ============================================================
CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_wishlist (user_id, product_id)
) ENGINE=InnoDB;

-- ============================================================
-- PRODUCT LIKES TABLE (User engagement)
-- ============================================================
CREATE TABLE IF NOT EXISTS product_likes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    UNIQUE KEY unique_like (user_id, product_id)
) ENGINE=InnoDB;

-- ============================================================
-- REVIEW VOTES TABLE (Helpful/Unhelpful on reviews)
-- ============================================================
CREATE TABLE IF NOT EXISTS review_votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    review_id INT NOT NULL,
    vote_type ENUM('helpful', 'unhelpful') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (review_id) REFERENCES reviews(id) ON DELETE CASCADE,
    UNIQUE KEY unique_vote (user_id, review_id)
) ENGINE=InnoDB;

-- ============================================================
-- NOTIFICATIONS TABLE (System notifications for users)
-- ============================================================
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('order_status', 'product_alert', 'promotion', 'review', 'message') NOT NULL,
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    related_id INT DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB;

-- ============================================================
-- VENDOR INFO TABLE (Brand/Vendor storefront details)
-- ============================================================
CREATE TABLE IF NOT EXISTS vendor_info (
    id INT AUTO_INCREMENT PRIMARY KEY,
    brand_id INT NOT NULL UNIQUE,
    vendor_user_id INT DEFAULT NULL,
    commission_rate DECIMAL(5,2) DEFAULT 15.00,
    shop_description TEXT DEFAULT NULL,
    shop_banner VARCHAR(255) DEFAULT NULL,
    total_sales DECIMAL(12,2) DEFAULT 0.00,
    total_earnings DECIMAL(12,2) DEFAULT 0.00,
    is_verified TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE CASCADE,
    FOREIGN KEY (vendor_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- SEED DATA
-- ============================================================

-- Admin user (password: admin123)
INSERT INTO users (name, email, password, phone, role) VALUES
('Admin CultureMarket', 'admin@culturemarket.co.ls', '$2y$10$xN5R5aG1LZ.NE8Q9SHWgie1d0E7Z5m3j7sMYa7BqFgMrJKG0u2Bmu', '+26650001111', 'admin');

-- Vendor users (password: vendor123)
INSERT INTO users (name, email, password, phone, role) VALUES
('Sthembile Vendor', 'sthembile@vendor.co.ls', '$2y$10$6EadKjL.8/n/wlGjF4mH3uRvBP5L9K1mCnZqV5X.7yZ3DeXqW5Vm6', '+26652225566', 'vendor'),
('Kabelo Streetwear', 'kabelo@vendor.co.ls', '$2y$10$6EadKjL.8/n/wlGjF4mH3uRvBP5L9K1mCnZqV5X.7yZ3DeXqW5Vm6', '+26654447788', 'vendor'),
('Palesa Crafts', 'palesa@vendor.co.ls', '$2y$10$6EadKjL.8/n/wlGjF4mH3uRvBP5L9K1mCnZqV5X.7yZ3DeXqW5Vm6', '+26656669900', 'vendor');

-- Demo customer (password: customer123)
INSERT INTO users (name, email, password, phone, address, city, role) VALUES
('Lineo Moshoeshoe', 'lineo@gmail.com', '$2y$10$u3B8gV7p9XkFjKz4Nl5YeO8WvLo.cK3HjQ9S5TtRm1D2A4E6G8I0K', '+26658001234', '123 Kingsway Road', 'Maseru', 'customer'),
('Thabo Mokhachane', 'thabo.m@gmail.com', '$2y$10$u3B8gV7p9XkFjKz4Nl5YeO8WvLo.cK3HjQ9S5TtRm1D2A4E6G8I0K', '+26663005678', '45 Pioneer Road', 'Maseru', 'customer');

-- Brands (now linked to vendors)
INSERT INTO brands (vendor_id, name, slug, description, logo) VALUES
(2, 'Seanamarena Heritage', 'seanamarena-heritage', 'Authentic Basotho blankets reimagined for modern fashion. Each piece carries generations of cultural significance and artisan craftsmanship.', 'brands/seanamarena.jpg'),
(3, 'Thaba-Bosiu Streetwear', 'thaba-bosiu-streetwear', 'Urban streetwear inspired by the mountain fortress. Bold designs that blend Basotho heritage with contemporary street culture.', 'brands/thababosiu.jpg'),
(4, 'Mokorotlo Accessories', 'mokorotlo-accessories', 'Handcrafted accessories inspired by the iconic Basotho hat. Sustainable materials, timeless designs.', 'brands/mokorotlo.jpg');

-- Categories
INSERT INTO categories (name, slug, description, image) VALUES
('Streetwear', 'streetwear', 'Modern urban fashion inspired by Basotho culture. Hoodies, tees, and jackets with authentic designs.', 'categories/streetwear.jpg'),
('Heritage Textiles', 'heritage-textiles', 'Traditional Basotho blankets and fabrics reimagined for everyday wear and home decor.', 'categories/heritage.jpg'),
('Accessories', 'accessories', 'Handcrafted bags, jewelry, and hats celebrating Sotho artistry.', 'categories/accessories.jpg'),
('Limited Editions', 'limited-editions', 'Exclusive drops and collaboration pieces. Once they are gone, they are gone.', 'categories/limited.jpg');

-- Products (now linked to vendors)
INSERT INTO products (vendor_id, brand_id, category_id, name, slug, description, price, compare_price, stock, image, featured, status) VALUES
-- Sthembile Vendor - Heritage Textiles Brand
(2, 1, 2, 'Seanamarena Classic Blanket', 'seanamarena-classic-blanket', 'Authentic Basotho blanket in the classic Victoria pattern. Handwoven from premium wool blend. A cultural treasure for your home or wardrobe.', 1800.00, 2200.00, 10, 'products/blanket-classic.jpg', 1, 'active'),
(2, 1, 2, 'Modern Seshoeshoe Wrap', 'modern-seshoeshoe-wrap', 'Contemporary take on the traditional Seshoeshoe fabric. Lightweight cotton wrap in vibrant geometric patterns. Versatile styling for any occasion.', 450.00, NULL, 35, 'products/wrap-seshoeshoe.jpg', 1, 'active'),
(2, 1, 2, 'Heritage Scarf Collection', 'heritage-scarf-collection', 'Set of three silk-blend scarves featuring traditional Basotho motifs in modern colorways. Each scarf tells a different story of Sotho heritage.', 680.00, 850.00, 20, 'products/scarves-heritage.jpg', 0, 'active'),
(2, 1, 2, 'Basotho Table Runner', 'basotho-table-runner', 'Hand-embroidered table runner with traditional Basotho patterns. Made from organic cotton with natural dye techniques. 180cm x 35cm.', 520.00, NULL, 15, 'products/table-runner.jpg', 0, 'active'),

-- Kabelo Streetwear
(3, 2, 1, 'Thaba-Bosiu Heritage Hoodie', 'thaba-bosiu-heritage-hoodie', 'Premium heavyweight hoodie featuring geometric Basotho blanket patterns embroidered on the chest and back. Made from 100% organic cotton fleece. Available in deep indigo and stone grey.', 850.00, 1050.00, 25, 'products/hoodie-heritage.jpg', 1, 'active'),
(3, 2, 1, 'Lesotho Mountains Tee', 'lesotho-mountains-tee', 'Relaxed-fit t-shirt with a stylized Maluti Mountains graphic printed using eco-friendly water-based inks. Soft ring-spun cotton for everyday comfort.', 350.00, NULL, 50, 'products/tee-mountains.jpg', 1, 'active'),
(3, 2, 1, 'Mokorotlo Bomber Jacket', 'mokorotlo-bomber-jacket', 'Lightweight bomber jacket with mokorotlo-inspired embroidery on the back panel. Water-resistant shell with satin lining. Two-tone design in black and gold.', 1200.00, 1500.00, 15, 'products/bomber-jacket.jpg', 1, 'active'),
(3, 2, 1, 'Basotho Pony Joggers', 'basotho-pony-joggers', 'Tapered joggers with subtle Basotho pony silhouette embroidery on the thigh. French terry cotton with ribbed cuffs. Perfect for casual outings.', 550.00, NULL, 30, 'products/joggers-pony.jpg', 0, 'active'),
(3, 2, 1, 'Kingdom in the Sky Crewneck', 'kingdom-sky-crewneck', 'Oversized crewneck sweatshirt with "Kingdom in the Sky" lettering in traditional Sesotho typography. Heavy 400gsm cotton blend.', 650.00, 800.00, 20, 'products/crewneck-kingdom.jpg', 0, 'active'),

-- Palesa Crafts - Accessories
(4, 3, 3, 'Mokorotlo Bucket Hat', 'mokorotlo-bucket-hat', 'Modern bucket hat inspired by the iconic Mokorotlo. Made from waxed cotton with traditional pattern lining. One size fits most.', 280.00, 350.00, 40, 'products/bucket-hat.jpg', 1, 'active'),
(4, 3, 3, 'Woven Mahobelo Tote Bag', 'woven-mahobelo-tote-bag', 'Hand-woven tote bag using traditional Basotho weaving techniques. Reinforced leather handles and base. Perfect for everyday carry or market trips.', 480.00, NULL, 25, 'products/tote-bag.jpg', 0, 'active'),
(4, 3, 3, 'Litema Beaded Bracelet Set', 'litema-beaded-bracelet-set', 'Set of three beaded bracelets featuring Litema geometric patterns. Handcrafted by artisan women in Maseru. Adjustable sizing.', 220.00, NULL, 60, 'products/bracelet-set.jpg', 0, 'active'),
(4, 3, 3, 'Heritage Leather Belt', 'heritage-leather-belt', 'Full-grain leather belt with brass buckle featuring an engraved Basotho shield design. Hand-finished edges. Available in brown and black.', 380.00, 450.00, 20, 'products/leather-belt.jpg', 0, 'active'),

-- Limited Editions (Kabelo)
(3, 2, 4, 'Independence Day Drop Hoodie', 'independence-day-drop-hoodie', 'LIMITED EDITION - Commemorative hoodie celebrating Lesotho Independence Day. Features the national flag reimagined in streetwear style. Numbered edition of 100 pieces.', 1100.00, NULL, 8, 'products/ltd-hoodie.jpg', 1, 'active'),

-- Limited Editions (Sthembile)
(2, 1, 4, 'Golden Seanamarena Throw', 'golden-seanamarena-throw', 'LIMITED EDITION - Luxury blanket throw with gold-threaded embroidery. Premium merino wool blend. Each piece comes with a certificate of authenticity.', 3500.00, 4200.00, 5, 'products/ltd-blanket.jpg', 1, 'active'),

-- Limited Editions (Palesa)
(4, 3, 4, 'Artist Collab Crossbody Bag', 'artist-collab-crossbody-bag', 'LIMITED EDITION - Crossbody bag designed in collaboration with Maseru-based artist Nthabiseng Mokhesi. Hand-painted canvas with leather trim.', 750.00, NULL, 12, 'products/ltd-crossbody.jpg', 0, 'active');

-- Promotions (vendor-specific)
INSERT INTO promotions (vendor_id, code, discount_percent, min_order, max_uses, active, expires_at) VALUES
(2, 'HERITAGE20', 20, 500.00, 50, 1, '2026-06-30'),
(3, 'STREET15', 15, 300.00, NULL, 1, '2026-12-31'),
(4, 'CRAFT10', 10, 200.00, 100, 1, '2026-12-31');
