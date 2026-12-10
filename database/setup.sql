-- ==========================================
-- Cinnamon Lanka E-Commerce Database Setup
-- Run this in phpMyAdmin (SQL tab) or: mysql -u root -p < database/setup.sql
-- ==========================================

CREATE DATABASE IF NOT EXISTS cinnamon_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE cinnamon_db;

-- ==========================================
-- CORE TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NULL,
    password VARCHAR(255) NOT NULL,
    remember_token VARCHAR(64) NULL,
    points INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('super_admin', 'admin') DEFAULT 'admin',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL,
    token VARCHAR(64) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS login_otps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    attempts INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_otp_phone (phone),
    INDEX idx_login_otp_expires (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- PRODUCT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subcategories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    description TEXT NULL,
    image VARCHAR(255) NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    subcategory_id INT NULL DEFAULT NULL,
    name VARCHAR(255) NOT NULL,
    slug VARCHAR(255) NOT NULL UNIQUE,
    description TEXT NULL,
    details TEXT NULL,
    price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) NULL,
    cost_price DECIMAL(10,2) NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255) NULL,
    images TEXT NULL,
    author VARCHAR(100) DEFAULT 'Cinnamon Lanka',
    status ENUM('active', 'inactive') DEFAULT 'active',
    featured TINYINT(1) DEFAULT 0,
    sort_order INT DEFAULT 0,
    has_variations TINYINT(1) NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_variation_options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    option_name VARCHAR(100) NOT NULL,
    option_values TEXT NOT NULL,
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_variation_options_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS product_variations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    sku VARCHAR(100) NULL,
    options_json TEXT NOT NULL,
    options_label VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NULL,
    stock INT NOT NULL DEFAULT 0,
    image VARCHAR(255) NULL,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    sort_order INT NOT NULL DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    INDEX idx_product_variations_product (product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    user_name VARCHAR(100) NOT NULL,
    rating INT NOT NULL DEFAULT 5,
    comment TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS mega_deals (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL UNIQUE,
    deal_price DECIMAL(10,2) NOT NULL,
    original_price DECIMAL(10,2) NOT NULL,
    start_date DATE NULL,
    end_date DATE NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS restock_notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    variation_key VARCHAR(255) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) NULL,
    user_id INT NULL,
    notified_at DATETIME NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_restock_notify (product_id, variation_key, email),
    INDEX idx_product_pending (product_id, notified_at),
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- SHOPPING TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS cart (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    variation_id INT NOT NULL DEFAULT 0,
    quantity INT NOT NULL DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_cart_item (user_id, product_id, variation_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS wishlist (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist_item (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_type ENUM('percentage', 'fixed') DEFAULT 'percentage',
    discount_value DECIMAL(10,2) NOT NULL,
    min_order DECIMAL(10,2) DEFAULT 0,
    max_uses INT DEFAULT 0,
    used_count INT DEFAULT 0,
    expires_at DATE NULL,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- ORDER TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_number VARCHAR(50) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    phone VARCHAR(20) NOT NULL,
    shipping_country VARCHAR(5) DEFAULT 'LK',
    district VARCHAR(50) NOT NULL,
    city VARCHAR(100) NOT NULL,
    postal_code VARCHAR(10) NULL,
    address_1 VARCHAR(255) NOT NULL,
    address_2 VARCHAR(255) NULL,
    notes TEXT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    discount DECIMAL(10,2) DEFAULT 0,
    delivery_fee DECIMAL(10,2) DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    coupon_code VARCHAR(50) NULL,
    delivery_method VARCHAR(20) DEFAULT 'standard',
    payment_method VARCHAR(30) DEFAULT 'cod',
    payment_gateway VARCHAR(30) NULL,
    payment_surcharge DECIMAL(10,2) DEFAULT 0,
    payment_status ENUM('pending', 'paid', 'failed') DEFAULT 'pending',
    order_status ENUM('pending', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    tracking_id VARCHAR(120) NULL,
    courier_company VARCHAR(120) NULL,
    points_earned INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    product_name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    variation_id INT NULL,
    variation_label VARCHAR(255) NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- USER RELATED TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS user_saved_addresses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    label VARCHAR(50) DEFAULT 'Home',
    full_name VARCHAR(100) NULL,
    phone VARCHAR(20) NULL,
    address VARCHAR(255) NOT NULL,
    city VARCHAR(100) NULL,
    district VARCHAR(100) NULL,
    postal_code VARCHAR(10) NULL,
    is_default TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL,
    INDEX idx_user_id (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS points_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    points INT NOT NULL,
    type ENUM('earned', 'redeemed') DEFAULT 'earned',
    description VARCHAR(255) NULL,
    order_id INT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- CONTENT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS banners (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NULL,
    image VARCHAR(255) NOT NULL,
    link VARCHAR(255) NULL,
    sort_order INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS testimonials (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NULL,
    rating INT NOT NULL DEFAULT 5,
    message TEXT NOT NULL,
    order_number VARCHAR(50) NULL,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    status ENUM('active', 'unsubscribed') DEFAULT 'active',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reference_no VARCHAR(24) NOT NULL UNIQUE,
    full_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NULL,
    email VARCHAR(150) NULL,
    topic VARCHAR(80) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_contact_ref (reference_no),
    INDEX idx_contact_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    value TEXT NULL,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sms_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    campaign_name VARCHAR(150) NULL,
    recipient VARCHAR(20) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('sent','failed') NOT NULL DEFAULT 'sent',
    error_message VARCHAR(255) NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_created (created_at),
    INDEX idx_campaign (campaign_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- CHAT TABLES
-- ==========================================

CREATE TABLE IF NOT EXISTS chat_conversations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    guest_name VARCHAR(100) NULL,
    guest_email VARCHAR(150) NULL,
    status ENUM('bot', 'awaiting_email', 'human_requested', 'human_active', 'closed') DEFAULT 'bot',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_user_id (user_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS chat_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    conversation_id INT NOT NULL,
    sender ENUM('user', 'bot', 'admin') DEFAULT 'user',
    message TEXT NOT NULL,
    message_type ENUM('text', 'products', 'quick_replies', 'categories') DEFAULT 'text',
    metadata JSON NULL,
    is_read TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_conversation (conversation_id),
    INDEX idx_sender (sender)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ==========================================
-- DEFAULT DATA
-- ==========================================

-- Default admin (email: info@cinnamonlanka.com, password: Admin@123)
INSERT INTO admins (name, email, password, role) VALUES
('Cinnamon Lanka Admin', 'info@cinnamonlanka.com', '$2y$10$8WxYfKzR1t5J5rQXtHkVxOZ1xGfF5HXJN0q5v5PJZV9b0kFz5XQWK', 'super_admin')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Store & system settings
INSERT INTO site_settings (setting_key, value) VALUES
('store_name', 'Cinnamon Lanka'),
('store_tagline', 'Premium Ceylon Cinnamon'),
('store_email', 'info@cinnamonlanka.com'),
('public_site_url', 'https://cinnamonlanka.com'),
('store_phone', '+94777776492'),
('whatsapp_number', '+94777776492'),
('store_address', 'No. 197/1, Pollawwa, Batapola'),
('owner_name', 'Udaya Isantha'),
('owner_company', 'Cinnamon Lanka (Pvt) Ltd'),
('owner_title', 'Owner'),
('low_stock_threshold', '5'),
('delivery_fee', '350'),
('free_delivery_min', '2500'),
('mega_deals_enabled', '1'),
('checkout_place_order_enabled', '1'),
('checkout_whatsapp_order_enabled', '1'),
('sms_enabled', '0'),
('sms_api_provider', 'notify_lk'),
('sms_order_placed_enabled', '1'),
('sms_order_status_enabled', '1'),
('sms_admin_new_order_enabled', '1'),
('sms_admin_low_stock_enabled', '1'),
('google_analytics_enabled', '0'),
('google_analytics_id', '')
ON DUPLICATE KEY UPDATE value = VALUES(value);

-- Categories (Cinnamon, Tea, Spices, Dehydrated Food, Herbal Care, Gift Packs)
INSERT INTO categories (id, name, slug, status, sort_order) VALUES
(1, 'Ceylon Cinnamon', 'ceylon-cinnamon', 'active', 1),
(2, 'Ceylon Tea', 'ceylon-tea', 'active', 2),
(3, 'Ceylon Spices', 'ceylon-spices', 'active', 3),
(4, 'Dehydrated Food', 'dehydrated-food', 'active', 4),
(5, 'Herbal Care', 'herbal-care', 'active', 5),
(6, 'Gift Packs & Hampers', 'gift-packs-hampers', 'active', 6)
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Subcategories
INSERT INTO subcategories (category_id, name, slug, status) VALUES
(1, 'Cinnamon Quills', 'cinnamon-quills', 'active'),
(1, 'Cinnamon Powder', 'cinnamon-powder', 'active'),
(1, 'Cinnamon Tea', 'cinnamon-tea', 'active'),
(1, 'Cinnamon Oil', 'cinnamon-oil', 'active'),
(2, 'Black Tea', 'black-tea', 'active'),
(2, 'Green Tea', 'green-tea', 'active'),
(2, 'Flavored Tea', 'flavored-tea', 'active'),
(2, 'Herbal Tea', 'herbal-tea', 'active'),
(3, 'Pepper', 'pepper', 'active'),
(3, 'Cloves', 'cloves', 'active'),
(3, 'Cardamom', 'cardamom', 'active'),
(3, 'Nutmeg', 'nutmeg', 'active'),
(4, 'Fruit', 'dehydrated-fruit', 'active'),
(4, 'Coconut', 'dehydrated-coconut', 'active'),
(4, 'Vegetables', 'dehydrated-vegetables', 'active'),
(4, 'Herbs', 'dehydrated-herbs', 'active'),
(5, 'Soaps', 'herbal-soaps', 'active'),
(5, 'Oils', 'herbal-oils', 'active'),
(5, 'Skin Care', 'skin-care', 'active'),
(6, 'Cinnamon Gift Pack', 'cinnamon-gift-pack', 'active'),
(6, 'Herbal Care Gift Pack', 'herbal-care-gift-pack', 'active')
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Featured Cinnamon Products
INSERT INTO products (category_id, name, slug, description, price, original_price, stock, author, status, featured, sort_order) VALUES
(1, 'Alba Grade Pure Ceylon Cinnamon Quills (100g)', 'alba-grade-ceylon-cinnamon-quills-100g', 'The highest prize grade of Ceylon Cinnamon. Slender pencil-thin quills with smooth golden-brown layers, delicate sweet taste, and exceptionally low coumarin levels.', 1850.00, 2200.00, 50, 'Cinnamon Lanka', 'active', 1, 1),
(1, 'C5 Special Ceylon Cinnamon Sticks (250g)', 'c5-special-ceylon-cinnamon-sticks-250g', 'Premium export-grade C5 Special cinnamon quills grown and hand-rolled in Batapola, Sri Lanka. Highly aromatic and ideal for culinary and daily wellness use.', 2400.00, 2800.00, 75, 'Cinnamon Lanka', 'active', 1, 2),
(2, 'Pure Organic Ceylon Cinnamon Powder (200g)', 'pure-organic-ceylon-cinnamon-powder-200g', '100% pure authentic Ceylon cinnamon finely ground from freshly harvested bark. Free from cassia, artificial colors, and chemical additives.', 1250.00, 1500.00, 120, 'Cinnamon Lanka', 'active', 1, 3),
(3, 'Pure Ceylon Cinnamon Bark Essential Oil (15ml)', 'pure-ceylon-cinnamon-bark-essential-oil-15ml', 'Concentrated steam-distilled essential oil from true Ceylon cinnamon bark. Powerful natural aroma, warm spicy notes, and therapeutic grade quality.', 3500.00, 4000.00, 30, 'Cinnamon Lanka', 'active', 1, 4),
(4, 'Ceylon Cinnamon Wellness Herbal Tea (25 Bags)', 'ceylon-cinnamon-wellness-herbal-tea-25-bags', 'Naturally caffeine-free herbal infusion crafted with pure Ceylon cinnamon. A soothing brew offering digestive and metabolism support.', 950.00, 1150.00, 80, 'Cinnamon Lanka', 'active', 1, 5),
(6, 'Ceylon Cinnamon Connoisseur Gift Hamper', 'ceylon-cinnamon-connoisseur-gift-hamper', 'A luxury handcrafted gift box featuring Alba cinnamon quills, pure ground cinnamon, cinnamon leaf oil, and cinnamon wellness tea.', 5800.00, 6500.00, 25, 'Cinnamon Lanka', 'active', 1, 6)
ON DUPLICATE KEY UPDATE name = VALUES(name);
-- Featured Sample Products across all 6 Categories & 21 Subcategories
INSERT INTO products (category_id, subcategory_id, name, slug, description, price, original_price, stock, image, author, status, featured, sort_order) VALUES
(1, 1, 'Alba Grade Pure Ceylon Cinnamon Quills (100g)', 'alba-grade-ceylon-cinnamon-quills-100g', 'The highest prize grade of Ceylon Cinnamon. Slender pencil-thin quills with smooth golden-brown layers, delicate sweet taste, and exceptionally low coumarin levels.', 1850.00, 2200.00, 60, 'assets/uploads/products/sample_cinnamon_quills.png', 'Cinnamon Lanka', 'active', 1, 1),
(1, 2, 'Pure Organic Ceylon Cinnamon Powder (200g)', 'pure-organic-ceylon-cinnamon-powder-200g', '100% pure authentic Ceylon cinnamon finely ground from freshly harvested bark. Free from cassia, artificial colors, and chemical additives.', 1250.00, 1500.00, 120, 'assets/uploads/products/sample_cinnamon_powder.png', 'Cinnamon Lanka', 'active', 1, 2),
(1, 3, 'Ceylon Cinnamon Wellness Herbal Tea (25 Bags)', 'ceylon-cinnamon-wellness-herbal-tea-25-bags', 'Naturally soothing herbal cinnamon infusion crafted from sweet Batapola Ceylon cinnamon bark. Ideal for daily warmth and metabolism support.', 950.00, 1150.00, 85, 'assets/uploads/products/sample_cinnamon_tea.png', 'Cinnamon Lanka', 'active', 1, 3),
(1, 4, 'Pure Ceylon Cinnamon Bark Essential Oil (15ml)', 'pure-ceylon-cinnamon-bark-essential-oil-15ml', 'Concentrated steam-distilled essential oil from true Ceylon cinnamon bark. Warm spicy notes and therapeutic-grade purity.', 3500.00, 4000.00, 35, 'assets/uploads/products/sample_cinnamon_oil.png', 'Cinnamon Lanka', 'active', 1, 4),
(2, 5, 'Pure Ceylon Orange Pekoe Black Tea (200g)', 'pure-ceylon-orange-pekoe-black-tea-200g', 'Single-origin whole-leaf Ceylon Orange Pekoe black tea hand-plucked from misty highland estates. Crisp bright liquor with brisk floral aroma.', 1650.00, 1950.00, 75, 'assets/uploads/products/sample_black_tea.png', 'Cinnamon Lanka', 'active', 1, 5),
(2, 6, 'Uva Highlands Pure Ceylon Green Tea (100g)', 'uva-highlands-pure-ceylon-green-tea-100g', 'Gently steamed antioxidant-rich whole leaf green tea grown in the scenic Uva hills. Smooth refreshing taste with delicate herbaceous sweetness.', 1450.00, 1700.00, 65, 'assets/uploads/products/sample_green_tea.png', 'Cinnamon Lanka', 'active', 0, 6),
(2, 7, 'Ceylon Cinnamon & Vanilla Flavored Tea (100g)', 'ceylon-cinnamon-vanilla-flavored-tea-100g', 'Artisanal loose-leaf Ceylon black tea blended with genuine Ceylon cinnamon bark chips and aromatic vanilla notes.', 1550.00, 1850.00, 55, 'assets/uploads/products/sample_flavored_tea.png', 'Cinnamon Lanka', 'active', 0, 7),
(2, 8, 'Ceylon Lemongrass & Ginger Herbal Tea (20 Bags)', 'ceylon-lemongrass-ginger-herbal-tea-20-bags', 'Caffeine-free botanical infusion combining sun-dried Sri Lankan lemongrass and spicy heirloom ginger for immunity and relaxation.', 1100.00, 1350.00, 90, 'assets/uploads/products/sample_herbal_tea.png', 'Cinnamon Lanka', 'active', 0, 8),
(3, 9, 'Kandy Whole Organic Ceylon Black Peppercorns (150g)', 'kandy-whole-organic-ceylon-black-peppercorns-150g', 'High-piperine Sri Lankan whole black peppercorns harvested in Kandy and Matale spice gardens. Bold pungency and rich essential oil content.', 1380.00, 1650.00, 95, 'assets/uploads/products/sample_black_pepper.png', 'Cinnamon Lanka', 'active', 1, 9),
(3, 10, 'Matale Hand-Picked Whole Ceylon Cloves (100g)', 'matale-hand-picked-whole-ceylon-cloves-100g', 'Sun-cured intact Ceylon clove buds rich in natural eugenol oil. Deep warm aroma perfect for curries, mulled beverages, and spice blends.', 1490.00, 1750.00, 70, 'assets/uploads/products/sample_cloves.png', 'Cinnamon Lanka', 'active', 0, 10),
(3, 11, 'Knuckles Mountain Green Ceylon Cardamom Pods (50g)', 'knuckles-mountain-green-ceylon-cardamom-pods-50g', 'Shade-grown whole green cardamom pods from the Knuckles forest reserve. Intensely fragrant seeds prized in gourmet tea and baking.', 1950.00, 2300.00, 45, 'assets/uploads/products/sample_cardamom.png', 'Cinnamon Lanka', 'active', 0, 11),
(3, 12, 'Ceylon Sun-Dried Whole Nutmeg & Mace (100g)', 'ceylon-sun-dried-whole-nutmeg-mace-100g', 'Naturally sun-dried Ceylon whole nutmeg kernels paired with vibrant crimson mace blades for warming sweet and savory recipes.', 1290.00, 1550.00, 60, 'assets/uploads/products/sample_nutmeg.png', 'Cinnamon Lanka', 'active', 0, 12),
(4, 13, 'Dehydrated Ceylon Pineapple & Mango Slices (150g)', 'dehydrated-ceylon-pineapple-mango-slices-150g', 'Slowly solar-dehydrated sweet Sri Lankan pineapple rings and mango strips with zero added sugar or preservatives.', 1350.00, 1600.00, 80, 'assets/uploads/products/sample_dehydrated_fruit.png', 'Cinnamon Lanka', 'active', 1, 13),
(4, 14, 'Crispy Organic Toasted Coconut Chips (200g)', 'crispy-organic-toasted-coconut-chips-200g', 'Lightly toasted fresh Ceylon coconut kernel flakes from Sri Lanka’s Coconut Triangle. Crunchy, wholesome snacking.', 1150.00, 1400.00, 95, 'assets/uploads/products/sample_dehydrated_coconut.png', 'Cinnamon Lanka', 'active', 0, 14),
(4, 15, 'Sun-Dried Ceylon Jackfruit & Vegetable Crisps (150g)', 'sun-dried-ceylon-jackfruit-vegetable-crisps-150g', 'Crunchy dehydrated young jackfruit, carrot, and farm vegetable medallions prepared in low-temperature air dryers.', 1280.00, 1500.00, 55, 'assets/uploads/products/sample_dehydrated_vegetables.png', 'Cinnamon Lanka', 'active', 0, 15),
(4, 16, 'Dehydrated Organic Curry Leaves & Moringa (75g)', 'dehydrated-organic-curry-leaves-moringa-75g', 'Vibrant gently dried organic Ceylon curry leaves and moringa flakes preserving essential aroma, chlorophyll, and kitchen convenience.', 890.00, 1050.00, 110, 'assets/uploads/products/sample_dehydrated_herbs.png', 'Cinnamon Lanka', 'active', 0, 16),
(5, 17, 'Handcrafted Ceylon Cinnamon & Coconut Herbal Soap (100g)', 'handcrafted-ceylon-cinnamon-coconut-herbal-soap-100g', 'Cold-process artisan herbal soap crafted with virgin Ceylon coconut oil, cinnamon leaf extract, and natural botanical clay.', 780.00, 950.00, 140, 'assets/uploads/products/sample_herbal_soaps.png', 'Cinnamon Lanka', 'active', 1, 17),
(5, 18, 'Cold-Pressed King Coconut & Cinnamon Body Oil (100ml)', 'cold-pressed-king-coconut-cinnamon-body-oil-100ml', 'Traditional Sri Lankan Ayurvedic nourishing body oil infused with golden king coconut oil, true cinnamon bark warmth, and vetiver roots.', 2450.00, 2900.00, 50, 'assets/uploads/products/sample_herbal_oils.png', 'Cinnamon Lanka', 'active', 0, 18),
(5, 19, 'Ayurvedic Ceylon Sandalwood & Cinnamon Face Scrub (120g)', 'ayurvedic-ceylon-sandalwood-cinnamon-face-scrub-120g', 'Creamy exfoliating botanical scrub combining pure sandalwood powder, gentle Ceylon cinnamon essence, and wild honey moisture.', 2150.00, 2550.00, 45, 'assets/uploads/products/sample_skin_care.png', 'Cinnamon Lanka', 'active', 0, 19),
(6, 20, 'Ceylon Cinnamon Connoisseur Gift Hamper', 'ceylon-cinnamon-connoisseur-gift-hamper', 'A luxury handcrafted Sri Lankan gift box featuring Alba cinnamon quills, pure ground cinnamon, cinnamon leaf oil, and spiced wellness tea.', 5800.00, 6500.00, 30, 'assets/uploads/products/sample_cinnamon_gift_pack.png', 'Cinnamon Lanka', 'active', 1, 20),
(6, 21, 'Sri Lankan Ayurvedic Herbal Care Gift Pack', 'sri-lankan-ayurvedic-herbal-care-gift-pack', 'Signature wellness gift hamper curated with handcrafted cinnamon coconut soap, cold-pressed herbal body oil, and sandalwood facial scrub.', 4950.00, 5600.00, 25, 'assets/uploads/products/sample_herbal_gift_pack.png', 'Cinnamon Lanka', 'active', 1, 21)
ON DUPLICATE KEY UPDATE category_id = VALUES(category_id), subcategory_id = VALUES(subcategory_id), image = VALUES(image), name = VALUES(name);

-- Banners
INSERT INTO banners (title, image, link, sort_order, status) VALUES
('100% Pure Ceylon Cinnamon - Handcrafted in Batapola', 'assets/images/logo.png', 'shop.php', 1, 'active')
ON DUPLICATE KEY UPDATE title = VALUES(title);
