-- ============================================================
--  CREDIT SYSTEM DATABASE SCHEMA
--  Tables: admins, customers, shops, transactions, payments
-- ============================================================

CREATE DATABASE IF NOT EXISTS credit_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE credit_system;

-- ============================================================
-- 1. ADMINS
-- ============================================================
CREATE TABLE admins (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)        NOT NULL,
    email       VARCHAR(150)        NOT NULL UNIQUE,
    password    VARCHAR(255)        NOT NULL,   -- bcrypt hash
    created_at  DATETIME            DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed default admin (password: admin123)
INSERT INTO admins (name, email, password) VALUES
('Super Admin', 'admin@system.com', 'admin123');

-- ============================================================
-- 2. CUSTOMERS
-- ============================================================
CREATE TABLE customers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    customer_code   VARCHAR(20)         NOT NULL UNIQUE,   -- e.g. CUST-0001
    name            VARCHAR(100)        NOT NULL,
    phone           VARCHAR(20)         NOT NULL UNIQUE,
    email           VARCHAR(150)                UNIQUE,
    address         TEXT,
    password        VARCHAR(255)        NOT NULL,           -- bcrypt hash
    credit_limit    DECIMAL(12,2)       NOT NULL DEFAULT 0.00,
    used_credit     DECIMAL(12,2)       NOT NULL DEFAULT 0.00,  -- running total owed
    interest_rate   DECIMAL(5,2)        NOT NULL DEFAULT 2.00,  -- % per billing cycle
    qr_code_path    VARCHAR(255),                           -- path to stored QR image
    is_active       TINYINT(1)          NOT NULL DEFAULT 1,
    created_by      INT,                                    -- admin id
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 3. SHOPS
-- ============================================================
CREATE TABLE shops (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    shop_code   VARCHAR(20)         NOT NULL UNIQUE,   -- e.g. SHOP-0001
    name        VARCHAR(150)        NOT NULL,
    owner_name  VARCHAR(100)        NOT NULL,
    phone       VARCHAR(20)         NOT NULL UNIQUE,
    email       VARCHAR(150)                UNIQUE,
    address     TEXT,
    password    VARCHAR(255)        NOT NULL,           -- bcrypt hash
    is_active   TINYINT(1)          NOT NULL DEFAULT 1,
    created_by  INT,
    created_at  DATETIME            DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES admins(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ============================================================
-- 4. TRANSACTIONS  (shop scans QR → enters amount)
-- ============================================================
CREATE TABLE transactions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    txn_reference   VARCHAR(30)         NOT NULL UNIQUE,  -- TXN-20240101-00001
    customer_id     INT                 NOT NULL,
    shop_id         INT                 NOT NULL,
    amount          DECIMAL(12,2)       NOT NULL,
    description     VARCHAR(255),
    status          ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id)     REFERENCES shops(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 5. PAYMENTS  (admin pays shop; customer repays admin)
-- ============================================================
CREATE TABLE payments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    pay_reference   VARCHAR(30)         NOT NULL UNIQUE,  -- PAY-20240101-00001
    transaction_id  INT                 NOT NULL,
    customer_id     INT                 NOT NULL,
    shop_id         INT                 NOT NULL,
    principal       DECIMAL(12,2)       NOT NULL,         -- original txn amount
    interest_amount DECIMAL(12,2)       NOT NULL DEFAULT 0.00,
    total_due       DECIMAL(12,2)       NOT NULL,         -- principal + interest
    admin_paid_shop TINYINT(1)          NOT NULL DEFAULT 0,   -- 1 = admin settled shop
    admin_paid_at   DATETIME,
    customer_paid   TINYINT(1)          NOT NULL DEFAULT 0,   -- 1 = customer repaid admin
    customer_paid_at DATETIME,
    due_date        DATE,
    notes           TEXT,
    created_at      DATETIME            DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME            DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id)    REFERENCES customers(id)    ON DELETE CASCADE,
    FOREIGN KEY (shop_id)        REFERENCES shops(id)        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- INDEXES for common lookups
-- ============================================================
CREATE INDEX idx_txn_customer  ON transactions(customer_id);
CREATE INDEX idx_txn_shop      ON transactions(shop_id);
CREATE INDEX idx_pay_customer  ON payments(customer_id);
CREATE INDEX idx_pay_shop      ON payments(shop_id);
CREATE INDEX idx_pay_txn       ON payments(transaction_id);

-- ============================================================
-- 6. PENDING APPROVALS (shop requests customer to confirm)
-- ============================================================
CREATE TABLE IF NOT EXISTS pending_approvals (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    token        VARCHAR(64)        NOT NULL UNIQUE,
    customer_id  INT                NOT NULL,
    shop_id      INT                NOT NULL,
    shop_name    VARCHAR(150)       NOT NULL,
    amount       DECIMAL(12,2)      NOT NULL,
    description  VARCHAR(255),
    status       ENUM('waiting','approved','rejected') NOT NULL DEFAULT 'waiting',
    txn_reference VARCHAR(30),
    created_at   DATETIME           DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id)     REFERENCES shops(id)     ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- 7. INSTALMENTS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS instalments (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    payment_id      INT            NOT NULL,
    customer_id     INT            NOT NULL,
    instalment_no   TINYINT        NOT NULL,   -- 1, 2, 3
    principal       DECIMAL(12,2)  NOT NULL,   -- base amount / 3
    interest_amount DECIMAL(12,2)  NOT NULL,   -- interest on that month
    total_due       DECIMAL(12,2)  NOT NULL,   -- principal + interest
    due_date        DATE           NOT NULL,
    is_paid         TINYINT(1)     NOT NULL DEFAULT 0,
    paid_at         DATETIME,
    FOREIGN KEY (payment_id)  REFERENCES payments(id)   ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id)  ON DELETE CASCADE
) ENGINE=InnoDB;
