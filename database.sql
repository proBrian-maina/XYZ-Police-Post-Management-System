-- XYZ Police Post Occurrence Book Management System
-- Run this file in phpMyAdmin or import it.

CREATE DATABASE IF NOT EXISTS police_ob_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE police_ob_db;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(150) NOT NULL,
    work_id VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS occurrences (
    id INT AUTO_INCREMENT PRIMARY KEY,
    ob_number VARCHAR(50) NOT NULL,
    occurrence_date DATE NOT NULL,
    occurrence_time TIME NOT NULL,
    complainant_name VARCHAR(150) NOT NULL,
    incident_type VARCHAR(80) NOT NULL,
    description TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
