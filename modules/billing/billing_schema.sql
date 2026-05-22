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
  UNIQUE KEY `uniq_invoice_no` (`invoice_no`),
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
