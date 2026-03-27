-- Church Digital Library System - Database Schema
-- Run this SQL to create the database and tables

-- IMPORTANT: On InfinityFree, create database first in control panel
-- Then run this SQL starting from CREATE TABLE (not CREATE DATABASE)

-- Users table
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'member') DEFAULT 'member',
    avatar VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    icon VARCHAR(50) DEFAULT 'folder',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Resources table
CREATE TABLE IF NOT EXISTS resources (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    file_path VARCHAR(255) NOT NULL,
    file_type ENUM('document', 'video', 'image', 'audio', 'link') NOT NULL,
    file_size BIGINT DEFAULT 0,
    mime_type VARCHAR(100),
    category_id INT,
    uploaded_by INT NOT NULL,
    is_featured TINYINT(1) DEFAULT 0,
    allow_download TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    download_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE CASCADE
);

-- Bookmarks table
CREATE TABLE IF NOT EXISTS bookmarks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    resource_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    UNIQUE KEY unique_bookmark (user_id, resource_id)
);

-- Comments table
CREATE TABLE IF NOT EXISTS comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    resource_id INT NOT NULL,
    user_id INT NOT NULL,
    comment TEXT NOT NULL,
    parent_id INT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (resource_id) REFERENCES resources(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
);

-- Activity log table
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    description TEXT,
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

-- Insert default admin user (password: admin123) - IGNORE duplicates
INSERT IGNORE INTO users (name, email, password, role) 
VALUES ('Administrator', 'admin@church.org', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert default categories - IGNORE duplicates
INSERT IGNORE INTO categories (name, description, icon) VALUES
('Bible Study', 'Resources for Bible study and commentary', 'book'),
('Sermons', 'Sunday sermons and preaching', 'microphone'),
('Academic', 'Academic and theological resources', 'graduation-cap'),
('Youth', 'Youth ministry materials', 'users'),
('Music', 'Worship music and hymns', 'music'),
('Children', 'Children ministry resources', 'child');

-- Insert sample resources - IGNORE duplicates
INSERT IGNORE INTO resources (title, description, file_path, file_type, category_id, uploaded_by, is_featured) VALUES
('Introduction to Bible Study', 'A comprehensive guide for beginners', 'sample.pdf', 'document', 1, 1, 1),
('Sunday Sermon - March 2024', 'Latest sermon from Pastor John', 'https://youtube.com/watch?v=sample', 'link', 2, 1, 1),
('Worship Service Recording', 'Praise and worship session', 'sample.mp3', 'audio', 5, 1, 0),
('Youth Camp Photos 2024', 'Photos from our youth camp', 'sample.jpg', 'image', 4, 1, 0);
