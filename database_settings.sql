-- Add site_settings table for logo and background images
-- Run this SQL to create the settings table

-- IMPORTANT: Select your database first in phpMyAdmin (the one InfinityFree gave you)
-- Then run this SQL

-- Create site_settings table
CREATE TABLE IF NOT EXISTS site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings - IGNORE duplicates
INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES 
('site_logo', 'logo.png'),
('site_background', '');
