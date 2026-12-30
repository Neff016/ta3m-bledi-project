CREATE DATABASE IF NOT EXISTS ta3m_bledi CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ta3m_bledi;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('user','admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS workshops (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(180) NOT NULL,
    category VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    workshop_date DATE NOT NULL,
    start_time TIME NOT NULL DEFAULT '09:00:00',
    duration SMALLINT UNSIGNED NOT NULL DEFAULT 60,
    location VARCHAR(150) NOT NULL,
    capacity INT UNSIGNED NOT NULL DEFAULT 15,
    trainer VARCHAR(120) NOT NULL DEFAULT '',
    image VARCHAR(255) DEFAULT NULL,
    icon VARCHAR(20) NOT NULL DEFAULT '🌱',
    status ENUM('active','draft','cancelled') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registrations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    workshop_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    UNIQUE KEY unique_user_workshop (user_id, workshop_id),
    CONSTRAINT fk_reg_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_reg_workshop FOREIGN KEY (workshop_id) REFERENCES workshops(id) ON DELETE CASCADE
) ENGINE=InnoDB;
