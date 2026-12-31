USE redlab;
CREATE TABLE IF NOT EXISTS project_documents (
    project_id INT PRIMARY KEY,
    document_json JSON NOT NULL,
    revision INT NOT NULL DEFAULT 1,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS quiz_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    quiz_slug VARCHAR(100) NOT NULL,
    score INT NOT NULL,
    total INT NOT NULL,
    answers_json JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX (user_id, quiz_slug)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS user_preferences (
    user_id INT PRIMARY KEY,
    leaderboard_opt_in TINYINT(1) NOT NULL DEFAULT 0,
    theme VARCHAR(10) NOT NULL DEFAULT 'light',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS learning_content (
    kind ENUM('course','mission') NOT NULL,
    slug VARCHAR(80) NOT NULL,
    content_json JSON NOT NULL,
    published TINYINT(1) NOT NULL DEFAULT 1,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (kind, slug)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS simulation_runs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    project_id INT NOT NULL,
    result_json JSON NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    INDEX (project_id, created_at)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS login_rate_limits (
    bucket CHAR(64) PRIMARY KEY,
    failures INT NOT NULL DEFAULT 0,
    window_start BIGINT NOT NULL
) ENGINE=InnoDB;

ALTER TABLE quiz_attempts MODIFY quiz_slug VARCHAR(100) NOT NULL;
