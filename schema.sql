CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(30) NOT NULL DEFAULT 'admin',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    date DATE NOT NULL,
    year INT NOT NULL,
    month INT NOT NULL,
    type ENUM('income', 'expense') NOT NULL,
    source VARCHAR(120) NULL,
    category VARCHAR(160) NOT NULL,
    description TEXT NULL,
    counterparty VARCHAR(160) NULL,
    variety VARCHAR(120) NULL,
    quantity_kg DECIMAL(12,2) NULL,
    unit_price DECIMAL(12,2) NULL,
    amount DECIMAL(14,2) NOT NULL,
    origin_file VARCHAR(255) NULL,
    origin_sheet VARCHAR(120) NULL,
    created_by VARCHAR(80) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_transactions_year_month (year, month),
    INDEX idx_transactions_type (type),
    INDEX idx_transactions_source (source),
    INDEX idx_transactions_category (category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
