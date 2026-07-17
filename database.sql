-- Run this SQL in phpMyAdmin or MySQL to create the database

CREATE DATABASE IF NOT EXISTS sendafrica_test;
USE sendafrica_test;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    phone VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    phone_verified TINYINT(1) DEFAULT 0,

    reg_otp_hash VARCHAR(255),
    reg_otp_created_at DATETIME,

    login_otp_hash VARCHAR(255),
    login_otp_created_at DATETIME,

    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);
