-- =============================================
-- RedLab Database Schema
-- Platforma për Simulimin e Rrjeteve & Cybersecurity
-- =============================================

CREATE DATABASE IF NOT EXISTS redlab
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE redlab;

-- =============================================
-- Tabela: users (Përdoruesit e platformës)
-- =============================================
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) DEFAULT NULL,
    role ENUM('admin', 'user', 'student') DEFAULT 'user',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1
) ENGINE=InnoDB;

-- =============================================
-- Tabela: projects (Projektet e simulimit)
-- =============================================
CREATE TABLE IF NOT EXISTS projects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT DEFAULT NULL,
    mode ENUM('attack', 'defend', 'both') DEFAULT 'both',
    status ENUM('draft', 'active', 'completed', 'archived') DEFAULT 'draft',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Tabela: devices (Pajisjet në topologji)
-- =============================================
CREATE TABLE IF NOT EXISTS devices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    type ENUM('router', 'switch', 'pc', 'server', 'firewall') NOT NULL,
    name VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    mac_address VARCHAR(17) DEFAULT NULL,
    pos_x INT DEFAULT 0,
    pos_y INT DEFAULT 0,
    config_json JSON DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Tabela: connections (Lidhjet mes pajisjeve)
-- =============================================
CREATE TABLE IF NOT EXISTS connections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    device_from INT NOT NULL,
    device_to INT NOT NULL,
    connection_type ENUM('ethernet', 'wifi', 'fiber') DEFAULT 'ethernet',
    bandwidth VARCHAR(20) DEFAULT '100Mbps',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (device_from) REFERENCES devices(id) ON DELETE CASCADE,
    FOREIGN KEY (device_to) REFERENCES devices(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Tabela: attack_logs (Regjistrat e sulmeve)
-- =============================================
CREATE TABLE IF NOT EXISTS attack_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    attack_type VARCHAR(50) NOT NULL,
    source_device INT DEFAULT NULL,
    target_device INT DEFAULT NULL,
    description TEXT DEFAULT NULL,
    severity ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('pending', 'running', 'success', 'failed', 'blocked') DEFAULT 'pending',
    executed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (source_device) REFERENCES devices(id) ON DELETE SET NULL,
    FOREIGN KEY (target_device) REFERENCES devices(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Tabela: defense_rules (Rregullat e mbrojtjes)
-- =============================================
CREATE TABLE IF NOT EXISTS defense_rules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    device_id INT DEFAULT NULL,
    rule_type ENUM('firewall', 'ids', 'ips', 'acl', 'encryption') NOT NULL,
    rule_name VARCHAR(100) NOT NULL,
    rule_config JSON DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (device_id) REFERENCES devices(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================
-- Tabela: activity_log (Aktivitetet e përdoruesit)
-- =============================================
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    action VARCHAR(100) NOT NULL,
    details TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- Insert default admin user (password: admin123)
-- =============================================
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@redlab.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- =============================================
-- Mission & Academy progress
-- =============================================
CREATE TABLE IF NOT EXISTS mission_progress (
    user_id INT NOT NULL,
    mission_slug VARCHAR(80) NOT NULL,
    status ENUM('in_progress', 'completed') NOT NULL DEFAULT 'in_progress',
    completed_steps JSON NOT NULL,
    started_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (user_id, mission_slug),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS academy_lesson_progress (
    user_id INT NOT NULL,
    course_slug VARCHAR(80) NOT NULL,
    lesson_slug VARCHAR(100) NOT NULL,
    completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, course_slug, lesson_slug),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
