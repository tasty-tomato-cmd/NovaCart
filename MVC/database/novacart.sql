-- =====================================================================
-- NovaCart database (MySQL / MariaDB, XAMPP)
-- Import: phpMyAdmin > Import > choose this file > Go
-- To start again from zero: drop the database novacart_db, then import.
-- Tables follow the ER diagram of the project proposal.
-- Lines marked [ADDED] are extensions; the reason is written beside them.
-- =====================================================================
CREATE DATABASE IF NOT EXISTS novacart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE novacart_db;
SET time_zone = '+06:00';

-- [ADDED] lookup table for the five roles (the ER "role" attribute, normalised)
CREATE TABLE roles (
  role_id    TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  role_name  VARCHAR(30) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE users (
  user_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  email           VARCHAR(150) NOT NULL UNIQUE,
  password_hash   VARCHAR(255) NOT NULL,
  phone           VARCHAR(20)  NULL,
  role_id         TINYINT UNSIGNED NOT NULL,
  account_status  ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
  profile_picture VARCHAR(100) NULL,               -- file name only
  date_of_birth   DATE NULL,                       -- [ADDED] admin profile page
  address         VARCHAR(255) NULL,               -- [ADDED] admin profile page
  joined_date     DATE NOT NULL DEFAULT (CURRENT_DATE), -- [ADDED] "Joined Date" column
  CONSTRAINT fk_users_role FOREIGN KEY (role_id) REFERENCES roles(role_id),
  INDEX idx_users_role_status (role_id, account_status),
  INDEX idx_users_name (name)
) ENGINE=InnoDB;

CREATE TABLE customer_profiles (
  customer_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL UNIQUE,
  address        VARCHAR(255) NULL,
  student_status ENUM('Not Student','Pending','Verified') NOT NULL DEFAULT 'Not Student',
  university     VARCHAR(120) NULL,
  student_id     VARCHAR(40)  NULL,
  CONSTRAINT fk_customer_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE seller_profiles (
  seller_id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NULL UNIQUE,     -- NULL: application not yet linked to an account
  applicant_name      VARCHAR(100) NOT NULL,        -- [ADDED] "Applicant Name" in the admin form
  applied_date        DATE NOT NULL,                -- [ADDED] "Application Date" in the admin form
  store_name          VARCHAR(100) NOT NULL UNIQUE,
  store_address       VARCHAR(255) NULL,
  store_description   VARCHAR(500) NOT NULL,
  store_policies      TEXT NULL,                    -- [ADDED] seller "store policies"
  verification_status ENUM('Pending','Verified','Rejected') NOT NULL DEFAULT 'Pending',
  CONSTRAINT fk_seller_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_seller_status (verification_status)
) ENGINE=InnoDB;

CREATE TABLE delivery_partner_profiles (
  partner_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL UNIQUE,
  vehicle_type  ENUM('Bicycle','Motorbike','Van') NULL,
  delivery_area VARCHAR(120) NULL,
  CONSTRAINT fk_partner_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE categories (
  category_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(60) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE products (
  product_id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id         INT UNSIGNED NOT NULL,
  category_id       INT UNSIGNED NULL,
  product_name      VARCHAR(150) NOT NULL,
  price             DECIMAL(10,2) NOT NULL,
  stock             INT UNSIGNED NOT NULL DEFAULT 0,
  moderation_status ENUM('Pending','Approved','Rejected','Removed') NOT NULL DEFAULT 'Approved',
  added_by_admin    TINYINT(1) NOT NULL DEFAULT 0,  -- [ADDED] created from the "Add Reported Product" form
  CONSTRAINT fk_product_seller   FOREIGN KEY (seller_id)   REFERENCES seller_profiles(seller_id),
  CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL,
  CONSTRAINT chk_product_price CHECK (price >= 0),
  INDEX idx_product_name (product_name),
  INDEX idx_product_status (moderation_status)
) ENGINE=InnoDB;

-- [ADDED] a report has its own reason and date, and can be deleted without deleting the product
CREATE TABLE product_reports (
  report_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id  INT UNSIGNED NOT NULL,
  reason      VARCHAR(255) NOT NULL,
  report_date DATE NOT NULL,
  CONSTRAINT fk_report_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE carts (
  cart_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id INT UNSIGNED NOT NULL UNIQUE,
  CONSTRAINT fk_cart_customer FOREIGN KEY (customer_id) REFERENCES customer_profiles(customer_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  cart_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  cart_id      INT UNSIGNED NOT NULL,
  product_id   INT UNSIGNED NOT NULL,
  quantity     INT UNSIGNED NOT NULL DEFAULT 1,
  UNIQUE KEY uq_cart_product (cart_id, product_id),
  CONSTRAINT fk_item_cart    FOREIGN KEY (cart_id)    REFERENCES carts(cart_id) ON DELETE CASCADE,
  CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
  CONSTRAINT chk_cart_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

CREATE TABLE coupons (
  coupon_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(30) NOT NULL UNIQUE,
  discount_type  ENUM('Percentage','Fixed') NOT NULL,
  discount_value DECIMAL(10,2) NOT NULL,
  expiry_date    DATE NOT NULL,
  CONSTRAINT chk_coupon_value CHECK (discount_value > 0 AND (discount_type = 'Fixed' OR discount_value <= 100))
) ENGINE=InnoDB;

CREATE TABLE orders (
  order_id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id      INT UNSIGNED NOT NULL,
  coupon_id        INT UNSIGNED NULL,
  order_date       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  order_status     ENUM('Placed','Pending','Processing','Ready for Dispatch','Completed','Shipped','Delivered','Cancelled') NOT NULL DEFAULT 'Placed',
  delivery_address VARCHAR(255) NOT NULL,
  order_note       VARCHAR(500) NULL,
  total_amount     DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_order_customer FOREIGN KEY (customer_id) REFERENCES customer_profiles(customer_id),
  CONSTRAINT fk_order_coupon   FOREIGN KEY (coupon_id)   REFERENCES coupons(coupon_id),
  INDEX idx_order_date (order_date),
  INDEX idx_order_status (order_status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  order_item_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id      INT UNSIGNED NOT NULL,
  product_id    INT UNSIGNED NOT NULL,
  quantity      INT UNSIGNED NOT NULL,
  sale_price    DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_oi_order   FOREIGN KEY (order_id)   REFERENCES orders(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY (product_id) REFERENCES products(product_id),
  CONSTRAINT chk_oi_qty CHECK (quantity > 0)
) ENGINE=InnoDB;

-- [ADDED] the Seller role can add, edit and delete notes on each order
CREATE TABLE order_notes (
  note_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id   INT UNSIGNED NOT NULL,
  note_text  VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_note_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Only the chosen method is stored. There is no payment gateway.
CREATE TABLE payments (
  payment_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id       INT UNSIGNED NOT NULL UNIQUE,
  method         ENUM('Cash on Delivery','bKash','Nagad','Credit or Debit Card') NOT NULL,
  amount         DECIMAL(10,2) NOT NULL,
  payment_status ENUM('Unpaid','Paid') NOT NULL DEFAULT 'Unpaid',
  CONSTRAINT fk_payment_order FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE campaigns (
  campaign_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  manager_id       INT UNSIGNED NULL,
  category_id      INT UNSIGNED NULL,              -- NULL: all-store campaign
  name             VARCHAR(120) NOT NULL,
  discount_percent DECIMAL(5,2) NOT NULL,
  start_date       DATE NOT NULL,
  end_date         DATE NOT NULL,
  approved_budget  DECIMAL(12,2) NOT NULL DEFAULT 0,
  status           ENUM('Active','Upcoming','Expired','Draft') NOT NULL DEFAULT 'Draft',
  CONSTRAINT fk_campaign_manager  FOREIGN KEY (manager_id)  REFERENCES users(user_id) ON DELETE SET NULL,
  CONSTRAINT fk_campaign_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL,
  CONSTRAINT chk_campaign CHECK (discount_percent BETWEEN 0 AND 100 AND end_date >= start_date)
) ENGINE=InnoDB;

CREATE TABLE promotion_requests (
  request_id       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  seller_id        INT UNSIGNED NOT NULL,
  campaign_name    VARCHAR(120) NOT NULL,
  discount_percent DECIMAL(5,2) NOT NULL,
  start_date       DATE NOT NULL,
  end_date         DATE NOT NULL,
  approval_status  ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  CONSTRAINT fk_promo_seller FOREIGN KEY (seller_id) REFERENCES seller_profiles(seller_id) ON DELETE CASCADE,
  CONSTRAINT chk_promo CHECK (discount_percent BETWEEN 0 AND 100 AND end_date >= start_date)
) ENGINE=InnoDB;

CREATE TABLE deliveries (
  delivery_id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        INT UNSIGNED NOT NULL UNIQUE,
  partner_id      INT UNSIGNED NULL,
  delivery_status ENUM('Assigned','Picked Up','Out for Delivery','Delivered','Failed Delivery') NOT NULL DEFAULT 'Assigned',
  failure_reason  VARCHAR(255) NULL,
  instructions    VARCHAR(255) NULL,
  updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, -- [ADDED] history by period
  CONSTRAINT fk_delivery_order   FOREIGN KEY (order_id)   REFERENCES orders(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_delivery_partner FOREIGN KEY (partner_id) REFERENCES delivery_partner_profiles(partner_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE delivery_issues (
  issue_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  delivery_id INT UNSIGNED NOT NULL,
  issue_type  VARCHAR(60)  NOT NULL,
  description VARCHAR(500) NOT NULL,
  reported_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_issue_delivery FOREIGN KEY (delivery_id) REFERENCES deliveries(delivery_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE complaints (
  complaint_id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id        INT UNSIGNED NOT NULL,
  customer_id     INT UNSIGNED NOT NULL,
  description     VARCHAR(500) NOT NULL,           -- [ADDED] what the customer complained about
  priority        ENUM('Low','Medium','High','Urgent') NOT NULL DEFAULT 'Medium',
  status          ENUM('Open','In Progress','Resolved') NOT NULL DEFAULT 'Open',
  resolution_note VARCHAR(500) NULL,
  CONSTRAINT fk_complaint_order    FOREIGN KEY (order_id)    REFERENCES orders(order_id) ON DELETE CASCADE,
  CONSTRAINT fk_complaint_customer FOREIGN KEY (customer_id) REFERENCES customer_profiles(customer_id)
) ENGINE=InnoDB;

CREATE TABLE notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  message         VARCHAR(255) NOT NULL,
  is_read         TINYINT(1) NOT NULL DEFAULT 0,
  created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notification_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
  INDEX idx_notification_user (user_id, is_read)
) ENGINE=InnoDB;

-- [ADDED] dashboard "Recent Activity" (activity) and "System Logs" (log)
CREATE TABLE activity_logs (
  log_id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id    INT UNSIGNED NULL,
  entry_type  ENUM('activity','log') NOT NULL DEFAULT 'log',
  description VARCHAR(255) NOT NULL,
  time_label  VARCHAR(40) NULL,                    -- optional text typed in the "Time" box
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_admin FOREIGN KEY (admin_id) REFERENCES users(user_id) ON DELETE SET NULL,
  INDEX idx_log_created (entry_type, created_at)
) ENGINE=InnoDB;

-- [ADDED] platform commission and future settings
CREATE TABLE platform_settings (
  setting_key   VARCHAR(50) PRIMARY KEY,
  setting_value VARCHAR(100) NOT NULL,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- [ADDED] monthly figures that the administrator can add, edit and delete
CREATE TABLE monthly_reports (
  report_id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  month_label VARCHAR(8) NOT NULL UNIQUE,
  revenue     DECIMAL(12,2) NOT NULL,
  order_count INT UNSIGNED NOT NULL,
  CONSTRAINT chk_revenue CHECK (revenue >= 0)
) ENGINE=InnoDB;

-- ===================== INITIAL DATA =====================
INSERT INTO roles (role_id, role_name) VALUES
(1,'Customer'),(2,'Seller'),(3,'Manager'),(4,'Administrator'),(5,'Delivery Partner');

-- Demo passwords (only hashes are stored): see MVC/README.md
INSERT INTO users (user_id,name,email,password_hash,phone,role_id,account_status,profile_picture,date_of_birth,address,joined_date) VALUES
(1,'Lubaba','lubaba@novacart.com','$2y$10$ou8My7R8B9xoaBlwOW8Ade7YLLtJLM8CrDME5QPws3jvZOcufCaDS',NULL,1,'Active',NULL,NULL,NULL,'2025-01-15'),
(2,'Sazin','sazin@novacart.com','$2y$10$2nvX45qoOBpuwgeuPvKV8eI8WXQTgC8IYdEFVjfHJ58bL4Zeq1iMa',NULL,2,'Active',NULL,NULL,NULL,'2025-01-14'),
(3,'Fahad','fahad@novacart.com','$2y$10$ldu7inrely4G.1ZQm.oQUuGgsWd5j5MB9EuRCejAmbEDq5FARxZ2y',NULL,3,'Active',NULL,NULL,NULL,'2025-01-11'),
(4,'Ameya','ameya@novacart.com','$2y$10$1WmKK2soCSrm.6BfKgQdL.awlt5nrLwSCrAfYfyqf06XrY9M7.KU2','+8801712345678',4,'Active','admin-default.jpg','2002-05-15','House 12, Road 5, Dhanmondi, Dhaka','2025-01-12'),
(5,'Razeen','razeen@novacart.com','$2y$10$z0NIYov85SM4eo75FMvEwO0jyXDAxgzlZIlbYW1NJH.uDdxjczW2u',NULL,5,'Active',NULL,NULL,NULL,'2025-01-10');

INSERT INTO customer_profiles (user_id) VALUES (1);
INSERT INTO delivery_partner_profiles (user_id) VALUES (5);

-- Admin panel list first, then the extra customer categories named in the proposal
INSERT INTO categories (category_name) VALUES
('Electronics'),('Fashion'),('Home & Kitchen'),('Books'),('Beauty & Health'),('Sports'),
('Clothing'),('Furniture'),('Others');

INSERT INTO platform_settings (setting_key, setting_value) VALUES ('commission_percent','10');

INSERT INTO coupons (code,discount_type,discount_value,expiry_date) VALUES
('WELCOME10','Percentage',10,'2027-12-31'),
('FREESHIP','Fixed',50,'2027-12-31'),
('STUDENT15','Percentage',15,'2027-03-31'),
('EID100','Fixed',100,'2025-06-30');

INSERT INTO seller_profiles (seller_id,applicant_name,applied_date,store_name,store_description,verification_status) VALUES
(1,'Rafiq Hasan','2025-11-10','TechHub BD','Electronics and mobile accessories','Pending'),
(2,'Nusrat Jahan','2025-11-09','Fashion World','Clothing and fashion items','Pending'),
(3,'Tanvir Ahmed','2025-11-08','Gadget Zone','Smart gadgets and wearables','Pending'),
(4,'Sadia Rahman','2025-11-05','Home Essentials','Kitchen and home products','Verified'),
(5,'Karim Uddin','2025-11-02','BookNest','Books and stationery','Rejected');

INSERT INTO products (product_id,seller_id,category_id,product_name,price,stock,moderation_status) VALUES
(1,1,1,'Wireless Earbuds X2',1850,25,'Pending'),
(2,2,2,'Designer Handbag',3200,10,'Pending'),
(3,3,1,'Smart Watch Pro',4500,15,'Pending'),
(4,4,5,'Herbal Face Cream',650,0,'Removed'),
(5,1,1,'Power Bank 20000mAh',2100,30,'Approved');

INSERT INTO product_reports (product_id,reason,report_date) VALUES
(1,'Misleading product description','2025-11-11'),
(2,'Suspected counterfeit item','2025-11-10'),
(3,'Incorrect price listed','2025-11-09'),
(4,'Prohibited ingredient claim','2025-11-06'),
(5,'Safety concern reported','2025-11-04');

INSERT INTO monthly_reports (month_label,revenue,order_count) VALUES
('Jan',165000,820),('Feb',178000,880),('Mar',192500,940),('Apr',210000,1030),('May',238000,1170),('Jun',262000,1280);

INSERT INTO notifications (user_id,message,is_read,created_at) VALUES
(4,'New seller application received',0,'2025-11-10'),
(4,'Product reported: Smart Watch Pro',0,'2025-11-09'),
(4,'Monthly revenue report is ready',0,'2025-11-08'),
(4,'Commission settings were reviewed',1,'2025-11-05'),
(4,'System backup completed',1,'2025-11-01');

INSERT INTO activity_logs (admin_id,entry_type,description,created_at) VALUES
(4,'activity','New user registered',NOW() - INTERVAL 1 HOUR),
(4,'activity','Product reported',NOW() - INTERVAL 12 MINUTE),
(4,'activity','Seller verified',NOW() - INTERVAL 5 MINUTE),
(4,'activity','New order received',NOW() - INTERVAL 2 MINUTE),
(4,'log','Added a new product category','2025-11-02'),
(4,'log','Updated platform commission','2025-11-03'),
(4,'log','Suspended a user account','2025-11-04'),
(4,'log','Verified seller Home Essentials','2025-11-05');
