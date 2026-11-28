-- ==========================================
-- Copy ALL data from old database to etrending_db
-- Run in phpMyAdmin after importing setup.sql, OR use migrate_from_eazymart.php
-- ==========================================

CREATE DATABASE IF NOT EXISTS etrending_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Option A: If you have mysqldump access, fastest method:
-- mysqldump -u root -p eazymart_db | mysql -u root -p etrending_db

-- Option B: phpMyAdmin — export eazymart_db, then import into etrending_db

-- Option C: SQL copy (run each block; change source DB name if needed)
-- SET @source = 'eazymart_db';
-- SET @target = 'etrending_db';

-- Example for one table (repeat for each table, or use migrate_from_eazymart.php):
-- CREATE TABLE IF NOT EXISTS etrending_db.users LIKE eazymart_db.users;
-- INSERT INTO etrending_db.users SELECT * FROM eazymart_db.users;

-- After migration, update branding:
USE etrending_db;

INSERT INTO site_settings (setting_key, value) VALUES
('store_name', 'ETRENDING.LK'),
('store_tagline', 'Your Trusted Online Shopping Destination'),
('store_email', 'hello@etrending.lk'),
('public_site_url', 'https://etrending.lk')
ON DUPLICATE KEY UPDATE value = VALUES(value);

UPDATE admins SET email = 'hello@etrending.lk', name = 'ETRENDING.LK Admin'
WHERE email LIKE '%ezymart%' OR email LIKE '%eazymart%';
