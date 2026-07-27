SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

CREATE TABLE users (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL, email VARCHAR(190) NOT NULL, mobile VARCHAR(20) NULL,
 password_hash VARCHAR(255) NOT NULL, role ENUM('admin','seller','buyer') NOT NULL DEFAULT 'buyer',
 status ENUM('active','inactive','blocked') NOT NULL DEFAULT 'active',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_users_email (email), UNIQUE KEY uq_users_mobile (mobile), KEY idx_users_role_status (role,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, parent_id BIGINT UNSIGNED NULL,
 name VARCHAR(100) NOT NULL, slug VARCHAR(140) NOT NULL, description TEXT NULL, sort_order INT NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_categories_slug (slug), KEY idx_categories_parent (parent_id),
 CONSTRAINT fk_categories_parent FOREIGN KEY (parent_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sellers (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
 brand_name VARCHAR(150) NOT NULL, slug VARCHAR(180) NOT NULL, bio TEXT NULL, logo_path VARCHAR(255) NULL, website VARCHAR(255) NULL,
 verified_at DATETIME NULL, products_count INT UNSIGNED NOT NULL DEFAULT 0, sales_count INT UNSIGNED NOT NULL DEFAULT 0, rating DECIMAL(3,2) NOT NULL DEFAULT 0.00,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_sellers_user (user_id), UNIQUE KEY uq_sellers_slug (slug), KEY idx_sellers_verified (verified_at),
 CONSTRAINT fk_sellers_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, seller_id BIGINT UNSIGNED NOT NULL, category_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(190) NOT NULL, slug VARCHAR(220) NOT NULL, short_description VARCHAR(500) NULL, description MEDIUMTEXT NOT NULL,
 price_file DECIMAL(14,0) NOT NULL, price_install DECIMAL(14,0) NOT NULL, price_custom DECIMAL(14,0) NOT NULL,
 evaluation_level ENUM('unverified','tested','audited') NOT NULL DEFAULT 'unverified', status ENUM('draft','pending','published','rejected','archived') NOT NULL DEFAULT 'draft',
 deployment_type ENUM('shared','vps','cloud','all') NOT NULL DEFAULT 'shared', thumbnail_path VARCHAR(255) NULL, technical_specs JSON NULL,
 featured TINYINT(1) NOT NULL DEFAULT 0, views_count INT UNSIGNED NOT NULL DEFAULT 0,
 published_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_products_slug (slug), KEY idx_products_seller (seller_id), KEY idx_products_category_status (category_id,status), KEY idx_products_eval_status (evaluation_level,status), KEY idx_products_featured (featured,status),
 CONSTRAINT fk_products_seller FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE RESTRICT,
 CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_files (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL, original_name VARCHAR(255) NOT NULL, storage_path VARCHAR(500) NOT NULL,
 mime_type VARCHAR(100) NOT NULL, file_size BIGINT UNSIGNED NOT NULL, version VARCHAR(50) NULL, checksum_sha256 CHAR(64) NOT NULL, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_product_file_path (storage_path), KEY idx_product_files_product (product_id,is_active),
 CONSTRAINT fk_product_files_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE licenses (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL, type ENUM('personal','commercial','agency') NOT NULL,
 title VARCHAR(100) NOT NULL, price_modifier DECIMAL(14,0) NOT NULL DEFAULT 0, domain_limit SMALLINT UNSIGNED NOT NULL DEFAULT 1, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uq_licenses_product_type (product_id,type),
 CONSTRAINT fk_licenses_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL, order_code VARCHAR(32) NOT NULL,
 customer_name VARCHAR(120) NOT NULL, customer_mobile VARCHAR(20) NOT NULL, customer_email VARCHAR(190) NOT NULL,
 subtotal DECIMAL(14,0) NOT NULL, total_amount DECIMAL(14,0) NOT NULL, status ENUM('pending','paid','delivered','cancelled','refunded') NOT NULL DEFAULT 'pending',
 paid_at DATETIME NULL, delivered_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_orders_code (order_code), KEY idx_orders_user (user_id), KEY idx_orders_mobile_code (customer_mobile,order_code), KEY idx_orders_status_created (status,created_at),
 CONSTRAINT fk_orders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, product_id BIGINT UNSIGNED NOT NULL, license_id BIGINT UNSIGNED NOT NULL,
 package_type ENUM('file','install','custom') NOT NULL, product_title VARCHAR(190) NOT NULL, unit_price DECIMAL(14,0) NOT NULL, quantity SMALLINT UNSIGNED NOT NULL DEFAULT 1, total_price DECIMAL(14,0) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_order_items_order (order_id), KEY idx_order_items_product (product_id),
 CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
 CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
 CONSTRAINT fk_order_items_license FOREIGN KEY (license_id) REFERENCES licenses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_id BIGINT UNSIGNED NOT NULL, gateway ENUM('zarinpal') NOT NULL DEFAULT 'zarinpal', amount DECIMAL(14,0) NOT NULL,
 authority VARCHAR(100) NULL, ref_id VARCHAR(100) NULL, status ENUM('initiated','pending','verified','failed','cancelled') NOT NULL DEFAULT 'initiated', request_payload JSON NULL, response_payload JSON NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, verified_at DATETIME NULL,
 UNIQUE KEY uq_payments_authority (authority), KEY idx_payments_order_status (order_id,status), KEY idx_payments_ref (ref_id),
 CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE license_keys (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, order_item_id BIGINT UNSIGNED NOT NULL, license_key CHAR(64) NOT NULL, download_token CHAR(64) NOT NULL,
 domain VARCHAR(255) NULL, download_count SMALLINT UNSIGNED NOT NULL DEFAULT 0, download_limit SMALLINT UNSIGNED NOT NULL DEFAULT 5, expires_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 UNIQUE KEY uq_license_keys_key (license_key), UNIQUE KEY uq_license_keys_token (download_token), UNIQUE KEY uq_license_keys_item (order_item_id),
 CONSTRAINT fk_license_keys_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE evaluation_reports (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL,
 security_status ENUM('pending','passed','warning','failed') NOT NULL DEFAULT 'pending', installation_status ENUM('pending','passed','warning','failed') NOT NULL DEFAULT 'pending',
 database_status ENUM('pending','passed','warning','failed') NOT NULL DEFAULT 'pending', documentation_status ENUM('pending','passed','warning','failed') NOT NULL DEFAULT 'pending',
 security_notes TEXT NULL, installation_notes TEXT NULL, database_notes TEXT NULL, documentation_notes TEXT NULL, evaluator_user_id BIGINT UNSIGNED NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_evaluation_product (product_id), KEY idx_evaluation_evaluator (evaluator_user_id),
 CONSTRAINT fk_evaluation_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
 CONSTRAINT fk_evaluation_user FOREIGN KEY (evaluator_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE needs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL, title VARCHAR(190) NOT NULL, business_type VARCHAR(120) NOT NULL, description TEXT NOT NULL,
 budget_min DECIMAL(14,0) NOT NULL, budget_max DECIMAL(14,0) NOT NULL, contact_name VARCHAR(120) NOT NULL, contact_mobile VARCHAR(20) NOT NULL,
 status ENUM('open','reviewing','building','closed') NOT NULL DEFAULT 'open', published_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_needs_user (user_id), KEY idx_needs_status_budget (status,budget_min,budget_max), KEY idx_needs_created (created_at),
 CONSTRAINT fk_needs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE need_proposals (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, need_id BIGINT UNSIGNED NOT NULL, seller_id BIGINT UNSIGNED NOT NULL, proposed_amount DECIMAL(14,0) NOT NULL, delivery_days SMALLINT UNSIGNED NOT NULL, message TEXT NOT NULL,
 status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending', created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_proposal_need_seller (need_id,seller_id), KEY idx_proposals_seller_status (seller_id,status),
 CONSTRAINT fk_proposals_need FOREIGN KEY (need_id) REFERENCES needs(id) ON DELETE CASCADE,
 CONSTRAINT fk_proposals_seller FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leads (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, type ENUM('consultation','seller') NOT NULL, name VARCHAR(120) NOT NULL, mobile VARCHAR(20) NOT NULL, email VARCHAR(190) NULL,
 company VARCHAR(150) NULL, message TEXT NULL, source VARCHAR(100) NULL, status ENUM('new','contacted','qualified','closed') NOT NULL DEFAULT 'new', ip_hash CHAR(64) NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 KEY idx_leads_type_status (type,status), KEY idx_leads_mobile (mobile), KEY idx_leads_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_id BIGINT UNSIGNED NOT NULL, order_item_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NULL,
 rating TINYINT UNSIGNED NOT NULL, title VARCHAR(150) NULL, body TEXT NOT NULL, is_verified_purchase TINYINT(1) NOT NULL DEFAULT 1, status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_reviews_order_item (order_item_id), KEY idx_reviews_product_status (product_id,status), KEY idx_reviews_user (user_id),
 CONSTRAINT fk_reviews_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
 CONSTRAINT fk_reviews_item FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE CASCADE,
 CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
 CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tickets (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NULL, seller_id BIGINT UNSIGNED NULL, product_id BIGINT UNSIGNED NULL, order_id BIGINT UNSIGNED NULL,
 ticket_code VARCHAR(32) NOT NULL, subject VARCHAR(190) NOT NULL, guest_name VARCHAR(120) NULL, guest_email VARCHAR(190) NULL, status ENUM('open','answered','closed') NOT NULL DEFAULT 'open', priority ENUM('low','normal','high') NOT NULL DEFAULT 'normal',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_tickets_code (ticket_code), KEY idx_tickets_user (user_id), KEY idx_tickets_seller_status (seller_id,status), KEY idx_tickets_product (product_id), KEY idx_tickets_order (order_id),
 CONSTRAINT fk_tickets_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL, CONSTRAINT fk_tickets_seller FOREIGN KEY (seller_id) REFERENCES sellers(id) ON DELETE SET NULL,
 CONSTRAINT fk_tickets_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL, CONSTRAINT fk_tickets_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ticket_messages (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, ticket_id BIGINT UNSIGNED NOT NULL, sender_user_id BIGINT UNSIGNED NULL, sender_type ENUM('user','seller','admin','guest') NOT NULL, message TEXT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_ticket_messages_ticket_created (ticket_id,created_at), KEY idx_ticket_messages_sender (sender_user_id),
 CONSTRAINT fk_ticket_messages_ticket FOREIGN KEY (ticket_id) REFERENCES tickets(id) ON DELETE CASCADE,
 CONSTRAINT fk_ticket_messages_sender FOREIGN KEY (sender_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, setting_key VARCHAR(120) NOT NULL, setting_value TEXT NULL, is_secret TINYINT(1) NOT NULL DEFAULT 0,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
