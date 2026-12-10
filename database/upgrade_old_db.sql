-- Run this once if you imported the first version of schema.sql
USE tracksphere;
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, email VARCHAR(120) UNIQUE NOT NULL,
  phone VARCHAR(20), address VARCHAR(255), city VARCHAR(60), photo VARCHAR(255),
  password VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
ALTER TABLE pets ADD COLUMN user_id INT NULL AFTER id;
