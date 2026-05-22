-- ============================================================
--  Inventory ERP - Complete Database Schema
--  Compatible: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";

-- -----------------------------------------------
-- Dropdown Values (Products, MFG, Qty UoM, etc.)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `dropdown_values` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `type`       ENUM('product','mfg','qty_uom','sources') NOT NULL,
  `value`      VARCHAR(150) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_type_value` (`type`,`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Group Products
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `group_products` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(150) NOT NULL,
  `product1_id` INT(11) UNSIGNED NOT NULL,
  `product2_id` INT(11) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_gp_p1` (`product1_id`),
  KEY `fk_gp_p2` (`product2_id`),
  FOREIGN KEY (`product1_id`) REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`product2_id`) REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Company Contacts (Stock Out customers)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`       VARCHAR(200) NOT NULL,
  `address`    TEXT,
  `mobile`     VARCHAR(30),
  `remarks`    TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Company Profile (Own Company for Print header)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `company_profile` (
  `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_name` VARCHAR(200),
  `address`      TEXT,
  `mobile`       VARCHAR(30),
  `email`        VARCHAR(150),
  `logo`         VARCHAR(255),
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `company_profile` (`id`,`company_name`) VALUES (1,'My Company');

-- -----------------------------------------------
-- App Settings (theme, accent, layout)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `app_settings` (
  `key_name`  VARCHAR(80) NOT NULL,
  `key_value` VARCHAR(255),
  PRIMARY KEY (`key_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `app_settings` VALUES
  ('theme','light'),
  ('accent_color','#2563eb'),
  ('layout','auto');

-- -----------------------------------------------
-- Stock In Header
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_in` (
  `id`         INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `date`       DATE NOT NULL,
  `shift`      ENUM('day','night') NOT NULL DEFAULT 'day',
  `mfg_id`     INT(11) UNSIGNED NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_si_mfg` (`mfg_id`),
  FOREIGN KEY (`mfg_id`) REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Stock In Lines (both single & group)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_in_items` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_in_id`   INT(11) UNSIGNED NOT NULL,
  `row_type`      ENUM('single','group') NOT NULL DEFAULT 'single',
  `product_id`    INT(11) UNSIGNED,        -- dropdown product (single)
  `group_id`      INT(11) UNSIGNED,        -- group_products.id (group)
  `qty`           DECIMAL(12,3) DEFAULT 0,
  `qty_uom_id`    INT(11) UNSIGNED,
  `sort_order`    TINYINT UNSIGNED DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_sii_si`  (`stock_in_id`),
  FOREIGN KEY (`stock_in_id`) REFERENCES `stock_in`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`)  REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`group_id`)    REFERENCES `group_products`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`qty_uom_id`)  REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Stock Out Header
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_out` (
  `id`           INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `date`         DATE NOT NULL,
  `invoice`      VARCHAR(80),
  `invoice_auto` TINYINT(1) DEFAULT 0,
  `company_id`   INT(11) UNSIGNED NOT NULL,
  `note`         TEXT,
  `created_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_so_co` (`company_id`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Stock Out Lines
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `stock_out_items` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_out_id`  INT(11) UNSIGNED NOT NULL,
  `row_type`      ENUM('single','group') NOT NULL DEFAULT 'single',
  `product_id`    INT(11) UNSIGNED,
  `group_id`      INT(11) UNSIGNED,
  `qty`           DECIMAL(12,3) DEFAULT 0,
  `qty_uom_id`    INT(11) UNSIGNED,
  `sort_order`    TINYINT UNSIGNED DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_soi_so` (`stock_out_id`),
  FOREIGN KEY (`stock_out_id`) REFERENCES `stock_out`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`)   REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`group_id`)     REFERENCES `group_products`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`qty_uom_id`)   REFERENCES `dropdown_values`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Resin Records
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `resin_records` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `date`          DATE NOT NULL,
  `shift`         ENUM('day','night') NOT NULL DEFAULT 'day',
  `transaction`   ENUM('in','out') NOT NULL DEFAULT 'in',
  `source_id`     INT(11) UNSIGNED,
  `pp`            DECIMAL(10,3) DEFAULT 0,
  `lldpe`         DECIMAL(10,3) DEFAULT 0,
  `hdpe`          DECIMAL(10,3) DEFAULT 0,
  `fg_pp`         DECIMAL(10,3) DEFAULT 0,
  `tpt`           DECIMAL(10,3) DEFAULT 0,
  `cc`            DECIMAL(10,3) DEFAULT 0,
  `bags`          DECIMAL(10,3) DEFAULT 0,
  `kgs`           DECIMAL(10,3) DEFAULT 0,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_rr_src` (`source_id`),
  FOREIGN KEY (`source_id`) REFERENCES `dropdown_values`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Performance indexes
-- -----------------------------------------------
CREATE INDEX IF NOT EXISTS idx_si_date    ON stock_in(date);
CREATE INDEX IF NOT EXISTS idx_si_mfg    ON stock_in(mfg_id);
CREATE INDEX IF NOT EXISTS idx_so_date   ON stock_out(date);
CREATE INDEX IF NOT EXISTS idx_so_co     ON stock_out(company_id);
CREATE INDEX IF NOT EXISTS idx_rr_date   ON resin_records(date);
CREATE INDEX IF NOT EXISTS idx_rr_txn    ON resin_records(transaction);
CREATE INDEX IF NOT EXISTS idx_sii_sid   ON stock_in_items(stock_in_id);
CREATE INDEX IF NOT EXISTS idx_soi_soid  ON stock_out_items(stock_out_id);

-- -----------------------------------------------
-- Users (login system)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `username`      VARCHAR(80) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name`     VARCHAR(150) NOT NULL DEFAULT '',
  `role`          ENUM('admin','user') NOT NULL DEFAULT 'user',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username=admin  password=admin123  (CHANGE THIS after first login)
INSERT IGNORE INTO `users` (`username`,`password_hash`,`full_name`,`role`)
VALUES ('admin', '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- ============================================================
--  Billing Module – Schema (append to database.sql or run separately)
--  Compatible: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

-- -----------------------------------------------
-- Invoices  (one per stock_out delivery)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `invoices` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stock_out_id`  INT(11) UNSIGNED NOT NULL,          -- linked delivery
  `company_id`    INT(11) UNSIGNED NOT NULL,           -- party
  `invoice_no`    VARCHAR(80) NOT NULL,
  `invoice_date`  DATE NOT NULL,
  `due_date`      DATE,
  `subtotal`      DECIMAL(14,2) DEFAULT 0,
  `discount`      DECIMAL(14,2) DEFAULT 0,             -- flat discount
  `tax_pct`       DECIMAL(6,2)  DEFAULT 0,             -- tax %
  `tax_amount`    DECIMAL(14,2) DEFAULT 0,
  `total`         DECIMAL(14,2) DEFAULT 0,
  `note`          TEXT,
  `status`        ENUM('draft','sent','partial','paid','void') NOT NULL DEFAULT 'draft',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_inv_so`  (`stock_out_id`),
  KEY `fk_inv_co`  (`company_id`),
  KEY `idx_inv_no` (`invoice_no`),
  FOREIGN KEY (`stock_out_id`) REFERENCES `stock_out`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`company_id`)   REFERENCES `companies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Invoice Line Items (product / price)
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `invoice_items` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`    INT(11) UNSIGNED NOT NULL,
  `stock_out_item_id` INT(11) UNSIGNED,               -- optional link to SO item
  `description`   VARCHAR(255) NOT NULL,
  `qty`           DECIMAL(12,3) DEFAULT 0,
  `unit`          VARCHAR(40)   DEFAULT '',
  `unit_price`    DECIMAL(14,4) DEFAULT 0,
  `line_total`    DECIMAL(14,2) DEFAULT 0,
  `sort_order`    TINYINT UNSIGNED DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_ii_inv` (`invoice_id`),
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Payments
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
  `id`            INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `invoice_id`    INT(11) UNSIGNED NOT NULL,
  `company_id`    INT(11) UNSIGNED NOT NULL,
  `payment_date`  DATE NOT NULL,
  `amount`        DECIMAL(14,2) NOT NULL,
  `method`        ENUM('cash','bank_transfer','cheque','other') NOT NULL DEFAULT 'cash',
  `reference`     VARCHAR(120)  DEFAULT '',           -- cheque no / txn ref
  `note`          TEXT,
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_pay_inv` (`invoice_id`),
  KEY `fk_pay_co`  (`company_id`),
  FOREIGN KEY (`invoice_id`) REFERENCES `invoices`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Indexes
-- -----------------------------------------------
CREATE INDEX IF NOT EXISTS idx_inv_company  ON invoices(company_id);
CREATE INDEX IF NOT EXISTS idx_inv_status   ON invoices(status);
CREATE INDEX IF NOT EXISTS idx_inv_date     ON invoices(invoice_date);
CREATE INDEX IF NOT EXISTS idx_pay_company  ON payments(company_id);
CREATE INDEX IF NOT EXISTS idx_pay_date     ON payments(payment_date);

-- ============================================================
--  Quotation Module – Schema
-- ============================================================

-- -----------------------------------------------
-- Quotations header
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `quotations` (
  `id`          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `company_id`  INT(11) UNSIGNED NOT NULL,
  `quote_no`    VARCHAR(80)  NOT NULL,
  `quote_date`  DATE         NOT NULL,
  `valid_until` DATE,
  `subtotal`    DECIMAL(14,2) DEFAULT 0,
  `discount`    DECIMAL(14,2) DEFAULT 0,
  `tax_pct`     DECIMAL(6,2)  DEFAULT 0,
  `tax_amount`  DECIMAL(14,2) DEFAULT 0,
  `total`       DECIMAL(14,2) DEFAULT 0,
  `note`        TEXT,
  `terms`       TEXT,
  `status`      ENUM('draft','sent','accepted','rejected','expired') NOT NULL DEFAULT 'draft',
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fk_qt_co` (`company_id`),
  KEY `idx_qt_no` (`quote_no`),
  FOREIGN KEY (`company_id`) REFERENCES `companies`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Quotation line items
-- -----------------------------------------------
CREATE TABLE IF NOT EXISTS `quotation_items` (
  `id`          INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `quote_id`    INT(11) UNSIGNED NOT NULL,
  `description` VARCHAR(255) NOT NULL,
  `qty`         DECIMAL(12,3) DEFAULT 0,
  `unit`        VARCHAR(40)   DEFAULT '',
  `unit_price`  DECIMAL(14,4) DEFAULT 0,
  `line_total`  DECIMAL(14,2) DEFAULT 0,
  `note`        TEXT,
  `sort_order`  TINYINT UNSIGNED DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `fk_qi_qt` (`quote_id`),
  FOREIGN KEY (`quote_id`) REFERENCES `quotations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------
-- Indexes
-- -----------------------------------------------
CREATE INDEX IF NOT EXISTS idx_qt_company ON quotations(company_id);
CREATE INDEX IF NOT EXISTS idx_qt_status  ON quotations(status);
CREATE INDEX IF NOT EXISTS idx_qt_date    ON quotations(quote_date);

-- -----------------------------------------------
-- Migrate invoices: allow quote_id link + optional stock_out_id
-- -----------------------------------------------
ALTER TABLE `invoices`
  ADD COLUMN IF NOT EXISTS `quote_id` INT(11) UNSIGNED NULL AFTER `id`,
  MODIFY COLUMN IF EXISTS `stock_out_id` INT(11) UNSIGNED NULL,
  ADD KEY IF NOT EXISTS `fk_inv_qt` (`quote_id`);

-- Add FK only if not exists (safe on re-run)
SET @fk_exists = (SELECT COUNT(*) FROM information_schema.TABLE_CONSTRAINTS
  WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='invoices' AND CONSTRAINT_NAME='fk_inv_qt');
SET @sql = IF(@fk_exists=0,
  'ALTER TABLE `invoices` ADD CONSTRAINT `fk_inv_qt` FOREIGN KEY (`quote_id`) REFERENCES `quotations`(`id`) ON DELETE SET NULL',
  'SELECT 1');
PREPARE s FROM @sql; EXECUTE s; DEALLOCATE PREPARE s;

-- -----------------------------------------------
-- Migration: add per-item note to quotation_items
-- -----------------------------------------------
ALTER TABLE `quotation_items`
  ADD COLUMN IF NOT EXISTS `note` TEXT NULL AFTER `line_total`;

