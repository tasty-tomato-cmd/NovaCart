-- =====================================================================
-- Extra tables and columns for Customer, Seller, Manager and Delivery.
-- Import AFTER novacart.sql: phpMyAdmin > select novacart_db > Import.
-- It only ADDS things. Your existing data is kept. Safe to run twice.
-- (XAMPP uses MariaDB, which understands "IF NOT EXISTS" for columns.)
-- =====================================================================
USE novacart_db;

-- ---------- NEW TABLES: Manager ----------
CREATE TABLE IF NOT EXISTS manager_action_items (
  item_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manager_id  INT UNSIGNED NOT NULL,
  title       VARCHAR(120) NOT NULL,
  description VARCHAR(500) NOT NULL DEFAULT '',
  due_date    DATE NOT NULL,
  status      ENUM('Pending','In Progress','Completed') NOT NULL DEFAULT 'Pending',
  FOREIGN KEY (manager_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS saved_reports (
  saved_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manager_id INT UNSIGNED NOT NULL,
  name       VARCHAR(120) NOT NULL,
  type       VARCHAR(40)  NOT NULL,
  period     VARCHAR(80)  NOT NULL,
  notes      VARCHAR(500) NOT NULL DEFAULT '',
  FOREIGN KEY (manager_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS manager_profile_records (
  record_id  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manager_id INT UNSIGNED NOT NULL,
  type       VARCHAR(20)  NOT NULL,
  label      VARCHAR(80)  NOT NULL,
  value      VARCHAR(255) NOT NULL,
  FOREIGN KEY (manager_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- NEW TABLES: Seller ----------
CREATE TABLE IF NOT EXISTS seller_tasks (
  task_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name    VARCHAR(120) NOT NULL,
  due     DATE NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS seller_policies (
  policy_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id   INT UNSIGNED NOT NULL,
  title     VARCHAR(120) NOT NULL,
  details   VARCHAR(500) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- NEW TABLES: Customer ----------
CREATE TABLE IF NOT EXISTS customer_addresses (
  address_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id    INT UNSIGNED NOT NULL,
  label      VARCHAR(80)  NOT NULL,
  name       VARCHAR(100) NOT NULL,
  phone      VARCHAR(20)  NOT NULL,
  address    VARCHAR(255) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS customer_notes (
  note_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  note    VARCHAR(300) NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- NEW TABLE: order details (used by all four roles) ----------
CREATE TABLE IF NOT EXISTS order_details (
  order_id       INT UNSIGNED PRIMARY KEY,
  kind           ENUM('Checkout','Seller') NOT NULL,
  reference_code VARCHAR(60)  NULL,
  product_name   VARCHAR(120) NULL,
  recipient      VARCHAR(100) NULL,
  phone          VARCHAR(20)  NULL,
  instructions   VARCHAR(300) NULL,
  payment_method VARCHAR(30)  NULL,
  discount       DECIMAL(10,2) NOT NULL DEFAULT 0,
  FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------- NEW COLUMNS in existing tables ----------
ALTER TABLE users ADD COLUMN IF NOT EXISTS department VARCHAR(100) NULL;
ALTER TABLE products
  ADD COLUMN IF NOT EXISTS description VARCHAR(500) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE coupons ADD COLUMN IF NOT EXISTS student_only TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE customer_profiles ADD COLUMN IF NOT EXISTS student_name VARCHAR(100) NULL;
ALTER TABLE carts ADD COLUMN IF NOT EXISTS coupon_code VARCHAR(30) NULL;
ALTER TABLE orders
  MODIFY customer_id INT UNSIGNED NULL,
  MODIFY delivery_address VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS seller_id INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS seller_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS payment_status ENUM('Pending','Paid','Refunded') NOT NULL DEFAULT 'Pending';
ALTER TABLE orders ADD FOREIGN KEY IF NOT EXISTS fk_order_seller (seller_id) REFERENCES seller_profiles(seller_id) ON DELETE SET NULL;
ALTER TABLE order_items ADD COLUMN IF NOT EXISTS item_name VARCHAR(150) NOT NULL DEFAULT '';
ALTER TABLE campaigns ADD COLUMN IF NOT EXISTS category_label VARCHAR(60) NOT NULL DEFAULT '';
ALTER TABLE complaints
  MODIFY customer_id INT UNSIGNED NULL,
  MODIFY description VARCHAR(1000) NOT NULL,
  MODIFY resolution_note VARCHAR(1000) NULL,
  ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS filed_date DATE NULL;
ALTER TABLE deliveries
  MODIFY order_id INT UNSIGNED NULL,
  MODIFY instructions VARCHAR(300) NULL,
  ADD COLUMN IF NOT EXISTS customer_name VARCHAR(100) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS address VARCHAR(255) NOT NULL DEFAULT '',
  ADD COLUMN IF NOT EXISTS cod DECIMAL(12,2) NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS picked_up_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS out_for_delivery_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS delivered_at DATETIME NULL,
  ADD COLUMN IF NOT EXISTS failed_at DATETIME NULL;

-- ---------- DEMO DATA ----------
-- the demo seller (sazin@novacart.com) gets a verified store with products
INSERT IGNORE INTO seller_profiles (user_id, applicant_name, applied_date, store_name, store_description, verification_status)
SELECT user_id, name, CURRENT_DATE, 'Sazin Store', 'Demo store for the seller panel', 'Verified'
FROM users WHERE email = 'sazin@novacart.com';

INSERT INTO products (seller_id, category_id, product_name, description, price, stock, moderation_status)
SELECT s.seller_id, c.category_id, d.name, d.info, d.price, d.stock, 'Approved'
FROM seller_profiles s
JOIN users u ON u.user_id = s.user_id AND u.email = 'sazin@novacart.com'
JOIN (SELECT 'Bluetooth Speaker' AS name, 'Small portable speaker' AS info, 1450 AS price, 20 AS stock, 'Electronics' AS cat
      UNION ALL SELECT 'Cotton T-Shirt', 'Comfortable everyday wear', 450, 50, 'Clothing'
      UNION ALL SELECT 'Notebook Set', 'Pack of five notebooks', 220, 100, 'Books') d
JOIN categories c ON c.category_name = d.cat
WHERE NOT EXISTS (SELECT 1 FROM products p WHERE p.seller_id = s.seller_id);

UPDATE coupons SET student_only = 1 WHERE code = 'STUDENT15';
