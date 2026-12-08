-- =====================================================================
--  Hisense Ghana Store — database schema + seed data
--  Import with:  mysql -u root < database/shoppn.sql
--  (or phpMyAdmin → Import). Creates the `hisense_shoppn` database.
--
--  Seed logins (test accounts for local development only):
--    Admin     admin@hisense.test     / Admin@2026
--    Customer  customer@hisense.test  / Customer@2026
--    Trade     trade@hisense.test     / Trade@2026  (approved dealer)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `hisense_shoppn`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `hisense_shoppn`;

SET FOREIGN_KEY_CHECKS = 0;
DROP VIEW IF EXISTS `product_ratings`, `product_prices`, `product_season`;
DROP TABLE IF EXISTS `product_resources`, `quote_items`, `quotes`, `trade_accounts`, `installations`, `warranty_registrations`,
  `order_status_log`, `wishlist`, `reviews`, `sale_seasons`, `payment`, `orderdetails`, `orders`, `cart`, `products`, `categories`, `brands`, `customer`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
CREATE TABLE `customer` (
  `customer_id`      INT NOT NULL AUTO_INCREMENT,
  `customer_name`    VARCHAR(100) NOT NULL,
  `customer_email`   VARCHAR(100) NOT NULL,
  `customer_pass`    VARCHAR(255) NOT NULL,
  `customer_country` VARCHAR(30)  NOT NULL,
  `customer_city`    VARCHAR(30)  NOT NULL,
  `customer_contact` VARCHAR(15)  NOT NULL,
  `customer_image`   VARCHAR(150) DEFAULT NULL,
  `user_role`        TINYINT NOT NULL DEFAULT 2 COMMENT '1 = admin, 2 = customer',
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`),
  UNIQUE KEY `customer_email` (`customer_email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `brands` (
  `brand_id`   INT NOT NULL AUTO_INCREMENT,
  `brand_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`brand_id`),
  UNIQUE KEY `brand_name` (`brand_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
  `cat_id`   INT NOT NULL AUTO_INCREMENT,
  `cat_name` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`cat_id`),
  UNIQUE KEY `cat_name` (`cat_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `product_id`       INT NOT NULL AUTO_INCREMENT,
  `product_cat`      INT NOT NULL,
  `product_brand`    INT NOT NULL,
  `product_title`    VARCHAR(200) NOT NULL,
  `product_price`    DECIMAL(10,2) NOT NULL,
  `product_old_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Optional "was" price for discount badges',
  `product_desc`     TEXT DEFAULT NULL,
  `product_image`    VARCHAR(150) DEFAULT NULL,
  `product_keywords` VARCHAR(255) DEFAULT NULL,
  `product_specs`    TEXT DEFAULT NULL COMMENT 'One "Label: value" per line; used on the product page, compare and spec sheets',
  `product_stock`    INT NOT NULL DEFAULT 10,
  `is_featured`      TINYINT(1) NOT NULL DEFAULT 0,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`),
  KEY `product_cat` (`product_cat`),
  KEY `product_brand` (`product_brand`),
  FULLTEXT KEY `ft_search` (`product_title`, `product_keywords`, `product_desc`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`product_cat`)   REFERENCES `categories` (`cat_id`)  ON UPDATE CASCADE,
  CONSTRAINT `products_ibfk_2` FOREIGN KEY (`product_brand`) REFERENCES `brands` (`brand_id`)   ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- `ip_add` holds the guest cart key (random per-browser token) when c_id is NULL
CREATE TABLE `cart` (
  `cart_id` INT NOT NULL AUTO_INCREMENT,
  `p_id`    INT NOT NULL,
  `ip_add`  VARCHAR(50) NOT NULL,
  `c_id`    INT DEFAULT NULL,
  `qty`     INT NOT NULL DEFAULT 1,
  PRIMARY KEY (`cart_id`),
  KEY `p_id` (`p_id`),
  KEY `c_id` (`c_id`),
  KEY `ip_add` (`ip_add`),
  CONSTRAINT `cart_ibfk_1` FOREIGN KEY (`p_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `cart_ibfk_2` FOREIGN KEY (`c_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `order_id`         INT NOT NULL AUTO_INCREMENT,
  `customer_id`      INT NOT NULL,
  `invoice_no`       VARCHAR(30) NOT NULL,
  `order_date`       DATETIME NOT NULL,
  `order_status`     VARCHAR(30) NOT NULL DEFAULT 'Paid',
  `order_amount`     DECIMAL(10,2) NOT NULL DEFAULT 0,
  `delivery_fee`     DECIMAL(10,2) NOT NULL DEFAULT 0,
  `shipping_name`    VARCHAR(100) NOT NULL DEFAULT '',
  `shipping_phone`   VARCHAR(20)  NOT NULL DEFAULT '',
  `shipping_address` VARCHAR(255) NOT NULL DEFAULT '',
  `shipping_city`    VARCHAR(60)  NOT NULL DEFAULT '',
  `shipping_region`  VARCHAR(60)  NOT NULL DEFAULT '',
  `payment_type`     VARCHAR(20)  NOT NULL DEFAULT 'Online' COMMENT 'Online or Cash on delivery',
  `quote_id`         INT DEFAULT NULL COMMENT 'Set when the order came from an accepted trade quote',
  PRIMARY KEY (`order_id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orderdetails` (
  `order_id`   INT NOT NULL,
  `product_id` INT NOT NULL,
  `qty`        INT NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL DEFAULT 0,
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `orderdetails_ibfk_1` FOREIGN KEY (`order_id`)   REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `orderdetails_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `payment` (
  `pay_id`         INT NOT NULL AUTO_INCREMENT,
  `amt`            DECIMAL(10,2) NOT NULL,
  `customer_id`    INT NOT NULL,
  `order_id`       INT NOT NULL,
  `currency`       VARCHAR(5) NOT NULL DEFAULT 'GHS',
  `payment_date`   DATETIME NOT NULL,
  `payment_method` VARCHAR(30) NOT NULL DEFAULT 'card',
  `transaction_ref` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`pay_id`),
  UNIQUE KEY `transaction_ref` (`transaction_ref`),
  KEY `customer_id` (`customer_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `payment_ibfk_2` FOREIGN KEY (`order_id`)    REFERENCES `orders` (`order_id`)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Sales seasons: time-boxed, store-wide or targeted percentage discounts.
--  A season applies to the product's list price (its "was" price, or its
--  price when it has none). Shoppers always get the lower of the product's
--  own price and the best live season price.
-- ---------------------------------------------------------------------
CREATE TABLE `sale_seasons` (
  `season_id`      INT NOT NULL AUTO_INCREMENT,
  `season_name`    VARCHAR(80) NOT NULL,
  `season_tagline` VARCHAR(140) DEFAULT NULL,
  `discount_pct`   TINYINT UNSIGNED NOT NULL,
  `season_cat`     INT DEFAULT NULL COMMENT 'NULL = every category',
  `season_brand`   INT DEFAULT NULL COMMENT 'NULL = every brand',
  `starts_at`      DATETIME NOT NULL,
  `ends_at`        DATETIME NOT NULL,
  `is_active`      TINYINT(1) NOT NULL DEFAULT 1,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`season_id`),
  KEY `season_window` (`is_active`, `starts_at`, `ends_at`),
  CONSTRAINT `sale_seasons_cat`   FOREIGN KEY (`season_cat`)   REFERENCES `categories` (`cat_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `sale_seasons_brand` FOREIGN KEY (`season_brand`) REFERENCES `brands` (`brand_id`)  ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `sale_seasons_pct`   CHECK (`discount_pct` BETWEEN 1 AND 90),
  CONSTRAINT `sale_seasons_dates` CHECK (`ends_at` > `starts_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Customer feedback and lists
-- ---------------------------------------------------------------------
CREATE TABLE `reviews` (
  `review_id`    INT NOT NULL AUTO_INCREMENT,
  `product_id`   INT NOT NULL,
  `customer_id`  INT NOT NULL,
  `rating`       TINYINT UNSIGNED NOT NULL,
  `review_title` VARCHAR(100) NOT NULL,
  `review_body`  TEXT NOT NULL,
  `created_at`   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `one_review_each` (`product_id`, `customer_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `reviews_product`  FOREIGN KEY (`product_id`)  REFERENCES `products` (`product_id`)  ON DELETE CASCADE,
  CONSTRAINT `reviews_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `reviews_rating`   CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `wishlist` (
  `customer_id` INT NOT NULL,
  `product_id`  INT NOT NULL,
  `added_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`customer_id`, `product_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `wishlist_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `wishlist_product`  FOREIGN KEY (`product_id`)  REFERENCES `products` (`product_id`)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Every status an order passes through, for the tracking timeline.
CREATE TABLE `order_status_log` (
  `log_id`     INT NOT NULL AUTO_INCREMENT,
  `order_id`   INT NOT NULL,
  `status`     VARCHAR(30) NOT NULL,
  `changed_at` DATETIME NOT NULL,
  PRIMARY KEY (`log_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `status_log_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  After-sales service
-- ---------------------------------------------------------------------
CREATE TABLE `warranty_registrations` (
  `warranty_id`    INT NOT NULL AUTO_INCREMENT,
  `customer_id`    INT NOT NULL,
  `product_id`     INT NOT NULL,
  `order_id`       INT DEFAULT NULL COMMENT 'NULL when bought in a showroom or from a dealer',
  `serial_no`      VARCHAR(40) NOT NULL,
  `purchase_date`  DATE NOT NULL,
  `purchased_from` VARCHAR(100) NOT NULL DEFAULT 'Hisense Ghana online store',
  `status`         VARCHAR(20) NOT NULL DEFAULT 'Pending' COMMENT 'Pending, Verified or Rejected',
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`warranty_id`),
  UNIQUE KEY `serial_no` (`serial_no`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `warranty_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `warranty_product`  FOREIGN KEY (`product_id`)  REFERENCES `products` (`product_id`),
  CONSTRAINT `warranty_order`    FOREIGN KEY (`order_id`)    REFERENCES `orders` (`order_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `installations` (
  `install_id`     INT NOT NULL AUTO_INCREMENT,
  `customer_id`    INT NOT NULL,
  `order_id`       INT NOT NULL,
  `product_id`     INT NOT NULL,
  `preferred_date` DATE NOT NULL,
  `time_slot`      VARCHAR(20) NOT NULL COMMENT 'Morning or Afternoon',
  `contact_phone`  VARCHAR(20) NOT NULL,
  `address`        VARCHAR(255) NOT NULL,
  `notes`          VARCHAR(500) DEFAULT NULL,
  `status`         VARCHAR(20) NOT NULL DEFAULT 'Requested' COMMENT 'Requested, Scheduled, Completed or Cancelled',
  `scheduled_for`  DATE DEFAULT NULL,
  `created_at`     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`install_id`),
  UNIQUE KEY `one_booking_per_item` (`order_id`, `product_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `install_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE,
  CONSTRAINT `install_order`    FOREIGN KEY (`order_id`)    REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `install_product`  FOREIGN KEY (`product_id`)  REFERENCES `products` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Trade portal: dealers, retailers and corporate buyers
-- ---------------------------------------------------------------------
CREATE TABLE `trade_accounts` (
  `trade_id`         INT NOT NULL AUTO_INCREMENT,
  `customer_id`      INT NOT NULL,
  `business_name`    VARCHAR(120) NOT NULL,
  `business_type`    VARCHAR(20) NOT NULL COMMENT 'Dealer, Retailer or Corporate',
  `registration_no`  VARCHAR(40) NOT NULL COMMENT 'Registrar-General business registration number',
  `tin`              VARCHAR(20) NOT NULL COMMENT 'GRA taxpayer identification number',
  `business_phone`   VARCHAR(20) NOT NULL,
  `business_address` VARCHAR(255) NOT NULL,
  `region`           VARCHAR(60) NOT NULL,
  `status`           VARCHAR(20) NOT NULL DEFAULT 'Pending' COMMENT 'Pending, Approved or Rejected',
  `admin_note`       VARCHAR(255) DEFAULT NULL,
  `created_at`       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `reviewed_at`      DATETIME DEFAULT NULL,
  PRIMARY KEY (`trade_id`),
  UNIQUE KEY `customer_id` (`customer_id`),
  CONSTRAINT `trade_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quotes` (
  `quote_id`      INT NOT NULL AUTO_INCREMENT,
  `quote_no`      VARCHAR(30) NOT NULL,
  `customer_id`   INT NOT NULL,
  `status`        VARCHAR(20) NOT NULL DEFAULT 'Requested' COMMENT 'Requested, Quoted, Declined, Ordered',
  `customer_note` VARCHAR(1000) DEFAULT NULL,
  `admin_note`    VARCHAR(1000) DEFAULT NULL,
  `valid_until`   DATE DEFAULT NULL,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `quoted_at`     DATETIME DEFAULT NULL,
  PRIMARY KEY (`quote_id`),
  UNIQUE KEY `quote_no` (`quote_no`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `quotes_customer` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`customer_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `quote_items` (
  `quote_id`     INT NOT NULL,
  `product_id`   INT NOT NULL,
  `qty`          INT NOT NULL,
  `list_price`   DECIMAL(10,2) NOT NULL COMMENT 'Store price when the quote was requested',
  `quoted_price` DECIMAL(10,2) DEFAULT NULL COMMENT 'Unit price offered by Hisense',
  PRIMARY KEY (`quote_id`, `product_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `quote_items_quote`   FOREIGN KEY (`quote_id`)   REFERENCES `quotes` (`quote_id`) ON DELETE CASCADE,
  CONSTRAINT `quote_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `quote_items_qty`     CHECK (`qty` BETWEEN 1 AND 999)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Manuals, brochures and certificates uploaded by the admin (PDF).
CREATE TABLE `product_resources` (
  `resource_id`   INT NOT NULL AUTO_INCREMENT,
  `product_id`    INT NOT NULL,
  `title`         VARCHAR(120) NOT NULL,
  `resource_type` VARCHAR(20) NOT NULL COMMENT 'Manual, Brochure, Certificate or Spec sheet',
  `file_path`     VARCHAR(150) NOT NULL,
  `file_size`     INT NOT NULL DEFAULT 0,
  `created_at`    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`resource_id`),
  KEY `product_id` (`product_id`),
  CONSTRAINT `resources_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Best live season for each product (highest discount wins).
CREATE VIEW `product_season` AS
SELECT p.product_id,
       (SELECT s.season_id FROM sale_seasons s
         WHERE s.is_active = 1 AND s.starts_at <= NOW() AND s.ends_at > NOW()
           AND (s.season_cat IS NULL OR s.season_cat = p.product_cat)
           AND (s.season_brand IS NULL OR s.season_brand = p.product_brand)
         ORDER BY s.discount_pct DESC, s.season_id ASC LIMIT 1) AS season_id
FROM products p;

-- What a shopper pays right now.
CREATE VIEW `product_prices` AS
SELECT p.product_id,
       COALESCE(p.product_old_price, p.product_price) AS list_price,
       LEAST(p.product_price,
             COALESCE(ROUND(COALESCE(p.product_old_price, p.product_price) * (100 - s.discount_pct) / 100, 0), p.product_price)) AS sale_price,
       (s.season_id IS NOT NULL
        AND ROUND(COALESCE(p.product_old_price, p.product_price) * (100 - s.discount_pct) / 100, 0) < p.product_price) AS in_season,
       s.season_id, s.season_name, s.discount_pct AS season_pct, s.ends_at AS season_ends_at
FROM products p
JOIN product_season ps ON ps.product_id = p.product_id
LEFT JOIN sale_seasons s ON s.season_id = ps.season_id;

-- Average star rating and review count per product.
CREATE VIEW `product_ratings` AS
SELECT product_id, ROUND(AVG(rating), 1) AS avg_rating, COUNT(*) AS review_count
FROM reviews GROUP BY product_id;

-- =====================================================================
--  Seed data
-- =====================================================================
INSERT INTO `customer` (`customer_name`,`customer_email`,`customer_pass`,`customer_country`,`customer_city`,`customer_contact`,`user_role`) VALUES
('Store Admin',   'admin@hisense.test',    '$2y$10$RlvngAqTYwJgQhkW0Eyt7udpPkWsyhYPn4M1gBWdwgw0b6sSA6WTy', 'Ghana', 'Accra',  '0244000001', 1),
('Ama Mensah',    'customer@hisense.test', '$2y$10$naHY5tvf.9x.EOyTrN7CdOENrIg1trtjH4abHldaFCS24LWmXfCp.', 'Ghana', 'Kumasi', '0244000002', 2),
('Kofi Boateng',  'trade@hisense.test',    '$2y$10$6IuKZTysNbpODfEPzX34be.zPJIQz/9CcktPlFMKJjjh/ORUZLCPS', 'Ghana', 'Accra',  '0244000003', 2),
('Esi Owusu',     'esi@example.test',      '$2y$10$2fv7lR5/TYNK/Kv3tnzgL.WsC18mI8L9UZYqORroQMRl6Mqu0erH2', 'Ghana', 'Takoradi', '0244000004', 2),
('Yaw Asante',    'yaw@example.test',      '$2y$10$2fv7lR5/TYNK/Kv3tnzgL.WsC18mI8L9UZYqORroQMRl6Mqu0erH2', 'Ghana', 'Kumasi', '0244000005', 2),
('Akosua Darko',  'akosua@example.test',   '$2y$10$2fv7lR5/TYNK/Kv3tnzgL.WsC18mI8L9UZYqORroQMRl6Mqu0erH2', 'Ghana', 'Tema',   '0244000006', 2),
('Kwame Mensah',  'kwame@example.test',    '$2y$10$2fv7lR5/TYNK/Kv3tnzgL.WsC18mI8L9UZYqORroQMRl6Mqu0erH2', 'Ghana', 'Cape Coast', '0244000007', 2);

INSERT INTO `brands` (`brand_id`,`brand_name`) VALUES
(1,'Hisense'),(2,'Toshiba'),(3,'Gorenje'),(4,'Asko');

INSERT INTO `categories` (`cat_id`,`cat_name`) VALUES
(1,'Televisions'),(2,'Refrigerators'),(3,'Freezers'),(4,'Air Conditioners'),
(5,'Washing Machines'),(6,'Audio & Soundbars'),(7,'Kitchen Appliances'),(8,'Phones & Wearables');

-- Product photos come from hisense.com.gh. Prices are sample figures (the
-- official site lists most prices as "available in the showroom").
INSERT INTO `products` (`product_cat`,`product_brand`,`product_title`,`product_price`,`product_old_price`,`product_desc`,`product_image`,`product_keywords`,`product_stock`,`is_featured`) VALUES
(1,1,'Hisense 43" Smart Digital Satellite TV',3899.00,4299.00,
 'Full HD smart TV with a built-in digital satellite tuner, so you can watch free-to-air channels without a decoder. VIDAA smart platform with YouTube and Netflix, Wi-Fi and 2 HDMI ports.',
 'images/products/tv-43-smart.jpg','tv television 43 inch smart satellite full hd',25,0),
(1,1,'Hisense 43" Smart QLED 2K TV',4299.00,NULL,
 'Quantum-dot colour in a compact 43-inch frame. Dolby Audio, game mode and screen mirroring from your phone.',
 'images/products/tv-43-qled.jpg','tv television 43 inch qled smart',20,0),
(1,1,'Hisense 55" Smart 4K UHD TV',6999.00,7699.00,
 'Sharp 4K Ultra HD picture with HDR10 and Dolby Vision. DVB-T2 tuner, Bluetooth audio and a slim bezel-less design.',
 'images/products/tv-55-4k.jpg','tv television 55 inch 4k uhd smart',18,0),
(1,1,'Hisense 55" Smart QLED 4K TV',8499.00,NULL,
 'Quantum Dot colour for over a billion shades, Dolby Vision HDR and Dolby Atmos sound in a sleek metal frame.',
 'images/products/tv-55-qled.jpg','tv television 55 inch qled 4k',15,0),
(1,1,'Hisense 55" Smart Mini-LED TV',10999.00,12499.00,
 'Thousands of Mini-LEDs with local dimming deliver deep blacks and bright highlights. 144Hz Game Mode Pro for smooth play.',
 'images/products/tv-55-miniled.jpg','tv television 55 inch mini led uled 4k',12,1),
(1,1,'Hisense 65" Smart Premium QLED 4K TV',13499.00,14999.00,
 'A big-screen QLED with full-array local dimming, Dolby Vision IQ and a 2.1 channel speaker system.',
 'images/products/tv-65-qled.jpg','tv television 65 inch qled premium 4k',10,1),
(1,1,'Hisense 65" Smart Premium Mini-LED TV',17999.00,NULL,
 'ULED Mini-LED with up to 1,500 nits peak brightness, 144Hz refresh and IMAX Enhanced certification.',
 'images/products/tv-65-miniled.jpg','tv television 65 inch mini led uled premium',8,0),
(1,1,'Hisense 75" Smart QLED 4K TV',18999.00,20999.00,
 'Cinema-sized 75-inch QLED panel with HDR10+, Dolby Atmos and hands-free voice control.',
 'images/products/tv-75-qled.jpg','tv television 75 inch qled 4k',6,0),
(1,1,'Hisense 75" Smart Mini-LED Pro 8K TV',29999.00,NULL,
 'Four times the detail of 4K. The AI 8K processor upscales everything you watch on a Mini-LED Pro panel.',
 'images/products/tv-75-8k.jpg','tv television 75 inch 8k mini led pro',4,0),
(1,1,'Hisense 85" Smart Premium Mini-LED TV',34999.00,38999.00,
 'A wall of light: 85 inches of Mini-LED with thousands of dimming zones and a 4.1.2 Dolby Atmos speaker system.',
 'images/products/tv-85-miniled.jpg','tv television 85 inch mini led uled',4,1),
(1,1,'Hisense 110" ULED X Mini-LED 4K TV',189999.00,NULL,
 'The flagship ULED X: over 40,000 local dimming zones and 10,000 nits peak brightness on a 110-inch screen.',
 'images/products/tv-110-uledx.jpg','tv television 110 inch uled x mini led flagship',2,0),
(1,1,'Hisense 100" L9 TriChroma Laser Cinema TV',89999.00,99999.00,
 'Ultra short throw laser TV that projects a 100-inch 4K picture from just inches away from the wall. Ambient light rejecting screen included.',
 'images/products/laser-100-l9.jpg','laser tv cinema 100 inch trichroma projector',3,1),
(1,1,'Hisense PX1-PRO TriChroma Laser Cinema',39999.00,NULL,
 'Portable ultra short throw projector with up to 130-inch images, TriChroma laser colour and Dolby Atmos.',
 'images/products/laser-px1.jpg','laser projector px1 pro cinema trichroma',5,0),
(1,2,'Toshiba 65" Smart QLED 4K TV',11999.00,12999.00,
 'REGZA engine with QLED colour, Dolby Vision and built-in satellite tuner.',
 'images/products/toshiba-65-qled.jpg','toshiba tv television 65 inch qled',8,0),
(2,1,'Hisense 150L Single Door Refrigerator',2899.00,NULL,
 'Compact single-door fridge with a chiller box, adjustable glass shelves and low energy use.',
 'images/products/fridge-150-single.jpg','fridge refrigerator single door 150l',20,0),
(2,1,'Hisense 156L Double Door Refrigerator',3399.00,3699.00,
 'Top-mount freezer with a separate fresh-food compartment. Reversible door and quiet compressor.',
 'images/products/fridge-156-double.jpg','fridge refrigerator double door 156l',18,0),
(2,1,'Hisense 223L Refrigerator (Silver)',4499.00,NULL,
 'Spacious double-door fridge with a large vegetable crisper and tempered glass shelves.',
 'images/products/fridge-223.jpg','fridge refrigerator 223l silver',15,0),
(2,1,'Hisense 264L Refrigerator with Water Dispenser',5299.00,5799.00,
 'Cold water on tap without opening the door. Multi-airflow cooling keeps every shelf at the same temperature.',
 'images/products/fridge-264-dispenser.jpg','fridge refrigerator 264l water dispenser',12,0),
(2,1,'Hisense 243L Double Door Refrigerator',4799.00,NULL,
 'Frost-free double-door fridge with LED lighting and a total no-frost freezer.',
 'images/products/fridge-243-double.jpg','fridge refrigerator double door 243l',10,0),
(2,1,'Hisense 528L Side-by-Side Refrigerator with Ice Maker',13999.00,15499.00,
 'Side-by-side fridge with automatic ice maker, water dispenser and inverter compressor for quiet, efficient cooling.',
 'images/products/fridge-528-sbs.jpg','fridge refrigerator side by side 528l ice maker water dispenser',7,1),
(2,1,'Hisense 470L Cross Door Refrigerator',12499.00,NULL,
 'Four-door cross design with a convertible zone you can switch between fridge and freezer.',
 'images/products/fridge-470-cross.jpg','fridge refrigerator cross door 470l french',6,0),
(2,1,'Hisense 605L Cross Door Luxury Inverter Refrigerator',18999.00,20999.00,
 'Black glass cross-door fridge with an inverter compressor, touch control and dual cooling system.',
 'images/products/fridge-605-cross.jpg','fridge refrigerator cross door 605l inverter black luxury',5,1),
(2,1,'Hisense 630L French Door Refrigerator',21999.00,NULL,
 'French doors over a bottom freezer drawer, with an ice maker and water dispenser.',
 'images/products/fridge-630-french.jpg','fridge refrigerator french door 630l ice maker',4,0),
(2,4,'Asko 248L Bottom Mount Refrigerator',15999.00,NULL,
 'Scandinavian-designed bottom-mount fridge with adaptive cooling and soft-close drawers.',
 'images/products/asko-248-bottom.jpg','asko fridge refrigerator bottom mount 248l',3,0),
(3,1,'Hisense 198L Chest Freezer',3499.00,3799.00,
 'Chest freezer with a lockable lid, a wire basket and fast-freeze mode. Keeps food frozen for hours during power cuts.',
 'images/products/freezer-198-chest.jpg','freezer chest 198l',20,0),
(3,1,'Hisense 310L Chest Freezer',4699.00,NULL,
 'Large-capacity chest freezer for families and small businesses, with a drain plug for easy defrosting.',
 'images/products/freezer-310-chest.jpg','freezer chest 310l',15,0),
(3,1,'Hisense 420L Chest Freezer',5999.00,6499.00,
 'Extra-large chest freezer with two baskets, interior light and tropical-climate compressor.',
 'images/products/freezer-420-chest.jpg','freezer chest 420l large',10,0),
(3,1,'Hisense 235L Upright Freezer',5299.00,NULL,
 'Upright freezer with clear drawers so you can find food without digging.',
 'images/products/freezer-235-upright.jpg','freezer upright 235l drawers',8,0),
(3,1,'Hisense 353L Display Freezer',7999.00,NULL,
 'Sliding glass-top display freezer for shops and cold stores.',
 'images/products/freezer-353-display.jpg','freezer display glass top 353l shop commercial',6,0),
(4,1,'Hisense 1.5HP Split Inverter Air Conditioner',6499.00,7299.00,
 'Inverter compressor cuts power use by up to 50%. Fast cooling, sleep mode and anti-corrosion gold fins.',
 'images/products/ac-15-inverter.jpg','ac air conditioner 1.5hp split inverter',20,1),
(4,1,'Hisense 1.5HP R290 Split Inverter Air Conditioner',6999.00,NULL,
 'Eco-friendly R290 refrigerant with an inverter compressor and a 4-way air swing.',
 'images/products/ac-15-r290.jpg','ac air conditioner 1.5hp r290 eco inverter',15,0),
(4,1,'Hisense 1.5HP Inverter Wi-Fi & Smart Eye Air Conditioner (Black)',7899.00,8499.00,
 'Control it from your phone. The Smart Eye sensor follows people in the room and directs the airflow.',
 'images/products/ac-15-smart.jpg','ac air conditioner 1.5hp wifi smart black',10,0),
(4,1,'Hisense 2.5HP Split Inverter Air Conditioner',9899.00,NULL,
 'Powerful cooling for living rooms and offices, with self-cleaning and turbo mode.',
 'images/products/ac-25-inverter.jpg','ac air conditioner 2.5hp split inverter',12,0),
(4,1,'Hisense 2.5HP Floor Standing Inverter Air Conditioner (Gold)',16999.00,18499.00,
 'Floor-standing tower unit with heating and cooling, a long throw and an elegant gold finish.',
 'images/products/ac-25-floor.jpg','ac air conditioner floor standing 2.5hp gold',5,0),
(4,1,'Hisense 2.5HP Inverter Cassette Air Conditioner',18999.00,NULL,
 'Ceiling cassette with 360-degree airflow for shops, offices and open-plan spaces.',
 'images/products/ac-25-cassette.jpg','ac air conditioner cassette ceiling 2.5hp commercial',4,0),
(5,1,'Hisense 7.5kg Twin Tub Washing Machine',2499.00,2799.00,
 'Wash and spin at the same time. A tough, simple twin tub that uses little water.',
 'images/products/washer-75-twin.jpg','washing machine twin tub 7.5kg semi automatic',20,0),
(5,1,'Hisense 9kg Fully Automatic Top Loader',3999.00,NULL,
 'Fully automatic top loader with 8 programmes, child lock and a delay timer.',
 'images/products/washer-9-top.jpg','washing machine top load 9kg automatic',15,0),
(5,1,'Hisense 8kg Front Loading Washing Machine',5899.00,6299.00,
 '1200 rpm front loader with 15 programmes, a steam hygiene cycle and a quick 15-minute wash.',
 'images/products/washer-8-front.jpg','washing machine front load 8kg',10,0),
(5,1,'Hisense 12kg Front Loader Inverter with Wi-Fi',9999.00,10999.00,
 'Large-drum inverter front loader you can start from the ConnectLife app. Quiet, efficient and gentle on clothes.',
 'images/products/washer-12-front.jpg','washing machine front load 12kg inverter wifi',8,1),
(5,1,'Hisense 12kg Washer Dryer with TFT Screen',12999.00,NULL,
 'Wash and dry in one machine. Colour TFT touch screen and steam refresh programme.',
 'images/products/washer-12-dryer.jpg','washing machine washer dryer 12kg tft screen',5,0),
(5,4,'Asko 9kg Front Loading Washing Machine',19999.00,NULL,
 'Premium Swedish front loader with a steel-built frame and a 1600 rpm spin.',
 'images/products/asko-9-front.jpg','asko washing machine front load 9kg',3,0),
(6,1,'Hisense HS214 2.1ch Soundbar',1299.00,1499.00,
 'All-in-one 2.1 soundbar with a built-in subwoofer, Bluetooth and HDMI ARC.',
 'images/products/soundbar-hs214.jpg','soundbar sound bar hs214 2.1 audio speaker',30,0),
(6,1,'Hisense AX3120Q 3.1.2ch Soundbar 500W',4499.00,4999.00,
 'Dolby Atmos with up-firing speakers and a wireless subwoofer. 500W of room-filling sound.',
 'images/products/soundbar-ax3120q.jpg','soundbar sound bar ax3120q dolby atmos 3.1.2 subwoofer',12,1),
(6,1,'Hisense AX5100Q 5.1ch Soundbar 580W',5999.00,NULL,
 'True 5.1 surround with rear speakers and a semi-wireless subwoofer.',
 'images/products/soundbar-ax5100q.jpg','soundbar sound bar ax5100q 5.1 surround',8,0),
(6,1,'Hisense Saturn 4.1.2ch Dolby Atmos Speakers 720W',8999.00,NULL,
 'Modular Dolby Atmos speakers that pair with a wireless subwoofer for a true home-cinema setup.',
 'images/products/soundbar-saturn.jpg','speaker surround saturn dolby atmos 4.1.2 subwoofer',5,0),
(6,1,'Hisense HP500FM PartyThunder Speaker 620W',4999.00,5499.00,
 'Rechargeable party speaker with light show, karaoke mic input and FM radio.',
 'images/products/party-hp500.jpg','party speaker hp500 bluetooth karaoke rechargeable',10,0),
(6,2,'Toshiba 3.1ch Soundbar with Wireless Subwoofer 500W',3299.00,NULL,
 'Clear dialogue centre channel plus a wireless subwoofer for deep bass.',
 'images/products/toshiba-soundbar-31.jpg','toshiba soundbar sound bar 3.1 subwoofer',10,0),
(7,1,'Hisense 20L Mechanical Microwave (Silver)',899.00,999.00,
 'Simple dial controls, 5 power levels and a defrost setting.',
 'images/products/microwave-20.jpg','microwave 20l mechanical oven',30,0),
(7,1,'Hisense 34L Digital Microwave (Black)',1899.00,NULL,
 'Large digital microwave with auto-cook menus and a child lock.',
 'images/products/microwave-34.jpg','microwave 34l digital oven grill',15,0),
(7,1,'Hisense 4.2L Digital Air Fryer',999.00,1199.00,
 'Crispy food with little or no oil. Eight preset programmes and a dishwasher-safe basket.',
 'images/products/airfryer-42.jpg','air fryer 4.2l digital',25,0),
(7,1,'Hisense 5.7L Digital Air Fryer',1299.00,1499.00,
 'Family-size air fryer with a viewing window, touch controls and shake reminder.',
 'images/products/airfryer-57.jpg','air fryer 5.7l digital',20,1),
(7,1,'Hisense 8L Dual Zone Air Fryer',1799.00,NULL,
 'Two independent baskets so you can cook two dishes at once and finish them together.',
 'images/products/airfryer-dual.jpg','air fryer dual zone 8l',12,0),
(7,1,'Hisense 60x60 Vitroceramic Cooker with 70L Oven',7499.00,NULL,
 'Smooth glass hob with four zones over a 70L fan oven.',
 'images/products/cooker-vitro.jpg','cooker electric vitroceramic oven 60x60',6,0),
(7,1,'Hisense 90x60 5-Burner Gas Cooker with Oven',6999.00,7699.00,
 'Five burners including a wok burner, flame-failure safety and a large gas oven.',
 'images/products/cooker-90-gas.jpg','gas cooker 5 burner 90x60 oven',6,0),
(7,1,'Hisense 13 Place Automatic Dishwasher',7999.00,NULL,
 'Cleans 13 place settings with 6 programmes and a half-load option.',
 'images/products/dishwasher-13.jpg','dishwasher 13 place stainless steel',5,0),
(7,3,'Gorenje 90x60 5-Burner Gas Cooker with Oven',11999.00,NULL,
 'European-built gas cooker with a large multi-function oven and cast-iron supports.',
 'images/products/gorenje-cooker-90.jpg','gorenje gas cooker 5 burner 90x60 oven',3,0),
(8,1,'Hisense Infinity H72 Pro Smartphone',2499.00,2799.00,
 '6.8-inch display, 50MP AI camera and a 5000mAh battery with fast charging.',
 'images/products/phone-h72pro.jpg','phone smartphone mobile h72 pro infinity',20,1),
(8,1,'Hisense E73 Smartphone',1799.00,NULL,
 'Big screen, long battery life and dual SIM at an everyday price.',
 'images/products/phone-e73.jpg','phone smartphone mobile e73',20,0),
(8,1,'Hisense U70 Pro Smartphone',1399.00,NULL,
 'Slim smartphone with a punch-hole display and a triple camera.',
 'images/products/phone-u70pro.jpg','phone smartphone mobile u70 pro',15,0),
(8,1,'Hisense U53 Smartphone',999.00,1099.00,
 'Reliable starter smartphone with dual SIM and a 4000mAh battery.',
 'images/products/phone-u53.jpg','phone smartphone mobile u53',25,0),
(8,1,'Hisense U1 Smart Watch',499.00,599.00,
 'Heart-rate, sleep and step tracking with call and message alerts.',
 'images/products/watch-u1.jpg','smart watch wearable u1 fitness',30,0);

-- Key specifications (shown on product pages, compare and spec sheets).
UPDATE `products` SET `product_specs` = 'Screen size: 43 inches\nResolution: Full HD (1920 x 1080)\nPanel: LED\nSmart platform: VIDAA\nTuner: DVB-S2 satellite + DVB-T2\nPorts: 2 x HDMI, 1 x USB\nEnergy rating: A' WHERE `product_id` = 1;
UPDATE `products` SET `product_specs` = 'Screen size: 43 inches\nResolution: 2K Full HD\nPanel: QLED\nSmart platform: VIDAA\nPorts: 2 x HDMI, 1 x USB\nAudio: 2 x 8W, Dolby Audio\nEnergy rating: A' WHERE `product_id` = 2;
UPDATE `products` SET `product_specs` = 'Screen size: 55 inches\nResolution: 4K UHD (3840 x 2160)\nPanel: LED\nHDR: HDR10, HLG\nSmart platform: VIDAA\nPorts: 3 x HDMI, 2 x USB\nEnergy rating: A' WHERE `product_id` = 3;
UPDATE `products` SET `product_specs` = 'Screen size: 55 inches\nResolution: 4K UHD\nPanel: QLED Quantum Dot\nHDR: Dolby Vision, HDR10+\nRefresh rate: 60Hz\nPorts: 3 x HDMI, 2 x USB\nEnergy rating: A+' WHERE `product_id` = 4;
UPDATE `products` SET `product_specs` = 'Screen size: 55 inches\nResolution: 4K UHD\nPanel: Mini-LED, local dimming\nHDR: Dolby Vision IQ, HDR10+\nRefresh rate: 144Hz\nPorts: 4 x HDMI (2 x HDMI 2.1)\nEnergy rating: A+' WHERE `product_id` = 5;
UPDATE `products` SET `product_specs` = 'Screen size: 65 inches\nResolution: 4K UHD\nPanel: Premium QLED\nHDR: Dolby Vision, HDR10+\nRefresh rate: 120Hz\nPorts: 4 x HDMI, 2 x USB\nEnergy rating: A+' WHERE `product_id` = 6;
UPDATE `products` SET `product_specs` = 'Screen size: 65 inches\nResolution: 4K UHD\nPanel: Mini-LED, 1,000+ dimming zones\nHDR: Dolby Vision IQ\nRefresh rate: 144Hz\nAudio: 2.1ch 40W, Dolby Atmos\nEnergy rating: A+' WHERE `product_id` = 7;
UPDATE `products` SET `product_specs` = 'Screen size: 75 inches\nResolution: 4K UHD\nPanel: QLED\nHDR: Dolby Vision, HDR10+\nRefresh rate: 120Hz\nPorts: 4 x HDMI, 2 x USB\nEnergy rating: A' WHERE `product_id` = 8;
UPDATE `products` SET `product_specs` = 'Screen size: 75 inches\nResolution: 8K (7680 x 4320)\nPanel: Mini-LED Pro\nHDR: Dolby Vision IQ, HDR10+\nRefresh rate: 144Hz\nAudio: 2.1.2ch 60W, Dolby Atmos\nEnergy rating: A' WHERE `product_id` = 9;
UPDATE `products` SET `product_specs` = 'Screen size: 85 inches\nResolution: 4K UHD\nPanel: Premium Mini-LED\nHDR: Dolby Vision IQ\nRefresh rate: 144Hz\nAudio: 2.1.2ch 60W, Dolby Atmos\nEnergy rating: A' WHERE `product_id` = 10;
UPDATE `products` SET `product_specs` = 'Screen size: 110 inches\nResolution: 4K UHD\nPanel: ULED X Mini-LED\nPeak brightness: 10,000 nits\nRefresh rate: 144Hz\nAudio: 4.2.2ch 120W, Dolby Atmos\nEnergy rating: B' WHERE `product_id` = 11;
UPDATE `products` SET `product_specs` = 'Screen size: 100 inches (projected)\nResolution: 4K UHD\nLight source: TriChroma laser\nThrow: ultra short throw, 25cm\nAudio: 40W Dolby Atmos\nAmbient light rejecting screen: included\nEnergy rating: A' WHERE `product_id` = 12;
UPDATE `products` SET `product_specs` = 'Screen size: 80–130 inches (projected)\nResolution: 4K UHD\nLight source: TriChroma laser\nThrow: ultra short throw\nAudio: 30W Dolby Atmos\nBrightness: 2,200 ANSI lumens\nEnergy rating: A' WHERE `product_id` = 13;
UPDATE `products` SET `product_specs` = 'Screen size: 65 inches\nResolution: 4K UHD\nPanel: QLED\nHDR: Dolby Vision, HDR10\nSmart platform: VIDAA\nAudio: REGZA Power Audio 24W\nEnergy rating: A' WHERE `product_id` = 14;
UPDATE `products` SET `product_specs` = 'Capacity: 150 litres\nType: Single door\nCooling: Direct cool\nEnergy rating: A+\nNoise: 40 dB\nDimensions (WxHxD): 50 x 120 x 55 cm' WHERE `product_id` = 15;
UPDATE `products` SET `product_specs` = 'Capacity: 156 litres\nType: Double door, top freezer\nCooling: Direct cool\nEnergy rating: A+\nNoise: 40 dB\nDimensions (WxHxD): 50 x 135 x 55 cm' WHERE `product_id` = 16;
UPDATE `products` SET `product_specs` = 'Capacity: 223 litres\nType: Double door, top freezer\nCooling: Frost free\nFinish: Silver\nEnergy rating: A+\nDimensions (WxHxD): 55 x 155 x 60 cm' WHERE `product_id` = 17;
UPDATE `products` SET `product_specs` = 'Capacity: 264 litres\nType: Double door with water dispenser\nCooling: Frost free\nEnergy rating: A+\nNoise: 41 dB\nDimensions (WxHxD): 60 x 165 x 65 cm' WHERE `product_id` = 18;
UPDATE `products` SET `product_specs` = 'Capacity: 243 litres\nType: Double door, top freezer\nCooling: Frost free\nEnergy rating: A+\nNoise: 41 dB\nDimensions (WxHxD): 55 x 160 x 63 cm' WHERE `product_id` = 19;
UPDATE `products` SET `product_specs` = 'Capacity: 528 litres\nType: Side-by-side\nCooling: Total no frost, inverter\nExtras: Ice maker, water dispenser\nEnergy rating: A+\nDimensions (WxHxD): 91 x 179 x 72 cm' WHERE `product_id` = 20;
UPDATE `products` SET `product_specs` = 'Capacity: 470 litres\nType: Cross door\nCooling: Total no frost, inverter\nEnergy rating: A+\nNoise: 40 dB\nDimensions (WxHxD): 79 x 181 x 70 cm' WHERE `product_id` = 21;
UPDATE `products` SET `product_specs` = 'Capacity: 605 litres\nType: Cross door\nCooling: Total no frost, inverter\nExtras: Multi-air flow, holiday mode\nEnergy rating: A++\nDimensions (WxHxD): 91 x 180 x 73 cm' WHERE `product_id` = 22;
UPDATE `products` SET `product_specs` = 'Capacity: 630 litres\nType: French door\nCooling: Total no frost, inverter\nExtras: Water dispenser, smart temperature control\nEnergy rating: A++\nDimensions (WxHxD): 91 x 183 x 75 cm' WHERE `product_id` = 23;
UPDATE `products` SET `product_specs` = 'Capacity: 248 litres\nType: Bottom mount freezer\nCooling: No frost\nFinish: Stainless steel\nEnergy rating: A++\nDimensions (WxHxD): 60 x 185 x 64 cm' WHERE `product_id` = 24;
UPDATE `products` SET `product_specs` = 'Capacity: 198 litres\nType: Chest freezer\nModes: Freezer / fridge convertible\nEnergy rating: A+\nLock: Yes\nDimensions (WxHxD): 90 x 85 x 57 cm' WHERE `product_id` = 25;
UPDATE `products` SET `product_specs` = 'Capacity: 310 litres\nType: Chest freezer\nModes: Freezer / fridge convertible\nEnergy rating: A+\nLock: Yes\nDimensions (WxHxD): 113 x 85 x 67 cm' WHERE `product_id` = 26;
UPDATE `products` SET `product_specs` = 'Capacity: 420 litres\nType: Chest freezer\nModes: Freezer / fridge convertible\nEnergy rating: A+\nLock: Yes\nDimensions (WxHxD): 140 x 85 x 72 cm' WHERE `product_id` = 27;
UPDATE `products` SET `product_specs` = 'Capacity: 235 litres\nType: Upright freezer\nDrawers: 7\nCooling: Frost free\nEnergy rating: A+\nDimensions (WxHxD): 60 x 165 x 65 cm' WHERE `product_id` = 28;
UPDATE `products` SET `product_specs` = 'Capacity: 353 litres\nType: Glass-top display freezer\nUse: Shops and supermarkets\nEnergy rating: A\nLock: Yes\nDimensions (WxHxD): 125 x 88 x 68 cm' WHERE `product_id` = 29;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 1.5HP (12,000 BTU)\nType: Split wall-mounted\nCompressor: Inverter\nRefrigerant: R32\nEnergy rating: A++\nRoom size: up to 20 m²' WHERE `product_id` = 30;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 1.5HP (12,000 BTU)\nType: Split wall-mounted\nCompressor: Inverter\nRefrigerant: R290 (eco-friendly)\nEnergy rating: A+++\nRoom size: up to 20 m²' WHERE `product_id` = 31;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 1.5HP (12,000 BTU)\nType: Split wall-mounted\nCompressor: Inverter\nSmart: Wi-Fi app control, Smart Eye sensor\nEnergy rating: A++\nRoom size: up to 20 m²' WHERE `product_id` = 32;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 2.5HP (24,000 BTU)\nType: Split wall-mounted\nCompressor: Inverter\nRefrigerant: R32\nEnergy rating: A++\nRoom size: up to 40 m²' WHERE `product_id` = 33;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 2.5HP (24,000 BTU)\nType: Floor standing\nCompressor: Inverter\nFinish: Gold\nEnergy rating: A+\nRoom size: up to 45 m²' WHERE `product_id` = 34;
UPDATE `products` SET `product_specs` = 'Cooling capacity: 2.5HP (24,000 BTU)\nType: Ceiling cassette, 4-way airflow\nCompressor: Inverter\nUse: Offices and shops\nEnergy rating: A+\nRoom size: up to 45 m²' WHERE `product_id` = 35;
UPDATE `products` SET `product_specs` = 'Capacity: 7.5 kg\nType: Twin tub, semi-automatic\nSpin speed: 1,350 rpm\nPrograms: 3\nEnergy rating: A\nDimensions (WxHxD): 75 x 90 x 45 cm' WHERE `product_id` = 36;
UPDATE `products` SET `product_specs` = 'Capacity: 9 kg\nType: Top loader, fully automatic\nSpin speed: 800 rpm\nPrograms: 8\nEnergy rating: A+\nDimensions (WxHxD): 55 x 95 x 58 cm' WHERE `product_id` = 37;
UPDATE `products` SET `product_specs` = 'Capacity: 8 kg\nType: Front loader\nSpin speed: 1,200 rpm\nPrograms: 15\nEnergy rating: A+++\nDimensions (WxHxD): 60 x 85 x 55 cm' WHERE `product_id` = 38;
UPDATE `products` SET `product_specs` = 'Capacity: 12 kg\nType: Front loader\nMotor: Inverter\nSpin speed: 1,400 rpm\nSmart: Wi-Fi app control\nEnergy rating: A+++' WHERE `product_id` = 39;
UPDATE `products` SET `product_specs` = 'Capacity: 12 kg wash / 8 kg dry\nType: Washer dryer\nMotor: Inverter\nSpin speed: 1,400 rpm\nDisplay: TFT screen\nEnergy rating: A' WHERE `product_id` = 40;
UPDATE `products` SET `product_specs` = 'Capacity: 9 kg\nType: Front loader\nMotor: Inverter\nSpin speed: 1,600 rpm\nPrograms: 20\nEnergy rating: A+++' WHERE `product_id` = 41;
UPDATE `products` SET `product_specs` = 'Channels: 2.1ch\nTotal power: 240W\nSubwoofer: Built-in\nConnectivity: Bluetooth, HDMI ARC, optical\nDolby Audio: Yes' WHERE `product_id` = 42;
UPDATE `products` SET `product_specs` = 'Channels: 3.1.2ch\nTotal power: 500W\nSubwoofer: Wireless\nConnectivity: Bluetooth, HDMI eARC, optical\nDolby Atmos: Yes, DTS:X' WHERE `product_id` = 43;
UPDATE `products` SET `product_specs` = 'Channels: 5.1ch\nTotal power: 580W\nSubwoofer: Wireless\nRear speakers: Wireless\nConnectivity: Bluetooth, HDMI eARC, optical\nDolby Atmos: Yes' WHERE `product_id` = 44;
UPDATE `products` SET `product_specs` = 'Channels: 4.1.2ch\nTotal power: 720W\nSubwoofer: Wireless\nConnectivity: Bluetooth, HDMI eARC\nDolby Atmos: Yes, DTS:X' WHERE `product_id` = 45;
UPDATE `products` SET `product_specs` = 'Type: Portable party speaker\nTotal power: 620W\nBattery: Up to 12 hours\nExtras: Light show, karaoke mic input, FM radio\nConnectivity: Bluetooth, USB, AUX' WHERE `product_id` = 46;
UPDATE `products` SET `product_specs` = 'Channels: 3.1ch\nTotal power: 500W\nSubwoofer: Wireless\nConnectivity: Bluetooth, HDMI ARC, optical\nDolby Audio: Yes' WHERE `product_id` = 47;
UPDATE `products` SET `product_specs` = 'Capacity: 20 litres\nType: Solo microwave, mechanical dial\nPower: 700W\nPower levels: 5\nFinish: Silver' WHERE `product_id` = 48;
UPDATE `products` SET `product_specs` = 'Capacity: 34 litres\nType: Digital microwave with grill\nPower: 1,000W\nAuto-cook menus: 10\nExtras: Child lock\nFinish: Black' WHERE `product_id` = 49;
UPDATE `products` SET `product_specs` = 'Capacity: 4.2 litres\nPower: 1,500W\nPrograms: 8\nTemperature: 80–200°C\nBasket: Non-stick, dishwasher safe' WHERE `product_id` = 50;
UPDATE `products` SET `product_specs` = 'Capacity: 5.7 litres\nPower: 1,700W\nPrograms: 8\nTemperature: 80–200°C\nExtras: Viewing window, shake reminder' WHERE `product_id` = 51;
UPDATE `products` SET `product_specs` = 'Capacity: 8 litres (2 x 4L)\nPower: 2,400W\nPrograms: 8\nExtras: Dual zone, sync finish\nTemperature: 80–200°C' WHERE `product_id` = 52;
UPDATE `products` SET `product_specs` = 'Size: 60 x 60 cm\nHob: 4-zone vitroceramic\nOven: 70 litres, fan assisted\nFuel: Electric\nExtras: Timer, oven light' WHERE `product_id` = 53;
UPDATE `products` SET `product_specs` = 'Size: 90 x 60 cm\nHob: 5 gas burners incl. wok burner\nOven: Gas, 105 litres\nSafety: Flame-failure device\nIgnition: Auto' WHERE `product_id` = 54;
UPDATE `products` SET `product_specs` = 'Capacity: 13 place settings\nPrograms: 6\nExtras: Half load, delay start\nNoise: 49 dB\nEnergy rating: A++' WHERE `product_id` = 55;
UPDATE `products` SET `product_specs` = 'Size: 90 x 60 cm\nHob: 5 gas burners\nOven: Multi-function electric, 116 litres\nSupports: Cast iron\nMade in: Europe (Slovenia)' WHERE `product_id` = 56;
UPDATE `products` SET `product_specs` = 'Display: 6.8-inch HD+\nCamera: 50MP AI main camera\nBattery: 5,000 mAh, fast charging\nStorage: 256 GB\nRAM: 8 GB\nNetwork: 4G, dual SIM' WHERE `product_id` = 57;
UPDATE `products` SET `product_specs` = 'Display: 6.6-inch HD+\nCamera: 13MP\nBattery: 5,000 mAh\nStorage: 128 GB\nRAM: 4 GB\nNetwork: 4G, dual SIM' WHERE `product_id` = 58;
UPDATE `products` SET `product_specs` = 'Display: 6.5-inch punch-hole\nCamera: Triple, 16MP main\nBattery: 4,500 mAh\nStorage: 128 GB\nRAM: 4 GB\nNetwork: 4G, dual SIM' WHERE `product_id` = 59;
UPDATE `products` SET `product_specs` = 'Display: 6.0-inch\nCamera: 8MP\nBattery: 4,000 mAh\nStorage: 64 GB\nRAM: 3 GB\nNetwork: 4G, dual SIM' WHERE `product_id` = 60;
UPDATE `products` SET `product_specs` = 'Display: 1.4-inch AMOLED\nTracking: Heart rate, sleep, steps\nBattery: Up to 10 days\nWater resistance: IP68\nCompatible with: Android and iOS' WHERE `product_id` = 61;

-- Sample reviews (customers 2 and 5–7 are demo shoppers).
INSERT INTO `reviews` (`product_id`,`customer_id`,`rating`,`review_title`,`review_body`,`created_at`) VALUES
(4,2,5,'Brilliant picture for the price','Colours are rich and the VIDAA apps load fast. Setup took ten minutes.', DATE_SUB(NOW(), INTERVAL 20 DAY)),
(4,5,4,'Great TV, average sound','Picture is excellent. I added a soundbar for movies.', DATE_SUB(NOW(), INTERVAL 12 DAY)),
(5,6,5,'Mini-LED is worth it','Deep blacks even in a bright living room. Football looks amazing at 144Hz.', DATE_SUB(NOW(), INTERVAL 9 DAY)),
(6,7,5,'Perfect for the family','Big, bright and easy to use. Delivery to Cape Coast took three days.', DATE_SUB(NOW(), INTERVAL 30 DAY)),
(3,5,4,'Solid 4K TV','Good value. The remote is simple enough for my parents.', DATE_SUB(NOW(), INTERVAL 18 DAY)),
(20,2,5,'Huge and quiet','Fits all our groceries and the ice maker is a blessing in the dry season.', DATE_SUB(NOW(), INTERVAL 25 DAY)),
(20,6,4,'Very spacious','Excellent fridge. Make sure your doorway is at least 95 cm wide.', DATE_SUB(NOW(), INTERVAL 6 DAY)),
(22,7,5,'Keeps food fresh for long','The inverter is very quiet and our ECG bill did not go up.', DATE_SUB(NOW(), INTERVAL 14 DAY)),
(26,5,5,'Survives dumsor','Stays cold for hours during power cuts. Good for my shop.', DATE_SUB(NOW(), INTERVAL 40 DAY)),
(25,6,4,'Good small freezer','Freezes quickly. Lock and key is useful.', DATE_SUB(NOW(), INTERVAL 22 DAY)),
(30,2,5,'Cools the room in minutes','Inverter saves power and installation was free and neat.', DATE_SUB(NOW(), INTERVAL 15 DAY)),
(30,7,4,'Quiet and efficient','Very quiet at night. The installer arrived on time.', DATE_SUB(NOW(), INTERVAL 4 DAY)),
(32,5,5,'Love the app control','I switch it on from the car before I get home.', DATE_SUB(NOW(), INTERVAL 8 DAY)),
(33,6,4,'Strong cooling','Cools our big hall well. A bit loud on turbo mode.', DATE_SUB(NOW(), INTERVAL 27 DAY)),
(39,2,5,'Washes and spins perfectly','Large drum takes all the bedsheets. Wi-Fi alerts are handy.', DATE_SUB(NOW(), INTERVAL 11 DAY)),
(36,7,4,'Reliable twin tub','Uses little water and handles heavy clothes well.', DATE_SUB(NOW(), INTERVAL 35 DAY)),
(43,5,5,'Cinema at home','Dolby Atmos makes a big difference. Pairs easily with the Hisense TV.', DATE_SUB(NOW(), INTERVAL 7 DAY)),
(51,6,5,'Healthy and quick','Chips and chicken come out crispy with no oil.', DATE_SUB(NOW(), INTERVAL 16 DAY)),
(57,7,4,'Battery lasts all day','Great camera for the price. Charges quickly.', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(54,2,4,'Cooks for the whole family','The wok burner is powerful. Oven heats evenly.', DATE_SUB(NOW(), INTERVAL 19 DAY));

-- Trade accounts: one approved dealer (log in as trade@hisense.test) and one application waiting for review.
INSERT INTO `trade_accounts` (`customer_id`,`business_name`,`business_type`,`registration_no`,`tin`,`business_phone`,`business_address`,`region`,`status`,`admin_note`,`created_at`,`reviewed_at`) VALUES
(3,'Boateng Electricals Ltd','Dealer','CS123456789','C0012345678','0302123456','Shop 14, Kwame Nkrumah Avenue, Adabraka','Greater Accra','Approved','Documents checked.', DATE_SUB(NOW(), INTERVAL 60 DAY), DATE_SUB(NOW(), INTERVAL 58 DAY)),
(4,'Owusu Home Appliances','Retailer','BN987654321','P0098765432','0312012345','Market Circle, Takoradi','Western','Pending',NULL, DATE_SUB(NOW(), INTERVAL 1 DAY), NULL);

-- A sample quote request from the approved dealer, waiting for Hisense to price it.
INSERT INTO `quotes` (`quote_id`,`quote_no`,`customer_id`,`status`,`customer_note`,`created_at`) VALUES
(1,'QT-DEMO-0001',3,'Requested','Restocking for our Christmas season. Delivery to Adabraka in one drop, please.', DATE_SUB(NOW(), INTERVAL 2 DAY));
INSERT INTO `quote_items` (`quote_id`,`product_id`,`qty`,`list_price`) VALUES
(1,3,10,(SELECT sale_price FROM product_prices WHERE product_id = 3)),
(1,30,8,(SELECT sale_price FROM product_prices WHERE product_id = 30)),
(1,25,6,(SELECT sale_price FROM product_prices WHERE product_id = 25));

-- Sample seasons, dated relative to the import so the demo always has one
-- live, one upcoming and one finished season.
INSERT INTO `sale_seasons` (`season_name`,`season_tagline`,`discount_pct`,`season_cat`,`season_brand`,`starts_at`,`ends_at`,`is_active`) VALUES
('Festive Cool-Down','Beat the Harmattan heat: extra savings on every inverter AC.',15,4,NULL,
  DATE_SUB(CURDATE(), INTERVAL 3 DAY), DATE_ADD(CURDATE(), INTERVAL 14 DAY), 1),
('Christmas TV Countdown','Bring the big screen home for the holidays.',12,1,NULL,
  DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 28 DAY), 1),
('Black Friday','Store-wide savings for one weekend only.',10,NULL,NULL,
  DATE_SUB(CURDATE(), INTERVAL 40 DAY), DATE_SUB(CURDATE(), INTERVAL 36 DAY), 1);
