-- RedLab accounts
CREATE DATABASE IF NOT EXISTS redlab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE redlab;

-- =============================================
-- Table: users (Platform accounts)
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
