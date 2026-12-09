CREATE DATABASE IF NOT EXISTS multi_torque
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE multi_torque;

CREATE TABLE IF NOT EXISTS requests (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    organization VARCHAR(160) NULL,
    role VARCHAR(120) NULL,
    interest VARCHAR(24) NOT NULL,
    message TEXT NOT NULL,
    consent TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_requests_created_at (created_at),
    INDEX idx_requests_email (email)
) ENGINE=InnoDB;
