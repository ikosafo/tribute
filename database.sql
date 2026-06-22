-- ============================================================
--  ETERNAL — Tribute & Funeral Memorial
--  Database schema + seed data
--  Import this file via phpMyAdmin or:
--    mysql -u root -p < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS `tribute_db`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `tribute_db`;

-- ------------------------------------------------------------
--  Admin users
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id`         INT AUTO_INCREMENT PRIMARY KEY,
  `username`   VARCHAR(100) NOT NULL UNIQUE,
  `password`   VARCHAR(255) NOT NULL,
  `name`       VARCHAR(150) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default login -> username: admin   password: admin123
-- (CHANGE THIS IMMEDIATELY after first login)
INSERT INTO `admins` (`username`, `password`, `name`) VALUES
('admin', '$2y$10$SegmxN2beY.t5loEpuWaIebZVowOQTWmgBzpajJB25WpbPjp1Xcce', 'Site Administrator');
-- NOTE: the hash above corresponds to "admin123". You can also reset it
--       from /generate_hash.php (delete that file afterwards).

-- ------------------------------------------------------------
--  Settings (key/value) — all editable from the admin panel
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
  `id`    INT AUTO_INCREMENT PRIMARY KEY,
  `skey`  VARCHAR(100) NOT NULL UNIQUE,
  `svalue` TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `settings` (`skey`, `svalue`) VALUES
('full_name',        'Adwoa Serwaa Mensah'),
('title',            'Beloved Mother, Teacher & Friend'),
('epitaph',          'Her light did not go out — it simply moved to where we cannot yet follow.'),
('birth_date',       '1948-04-12'),
('death_date',       '2024-11-03'),
('portrait',         ''),
('hero_quote',       'Forever in our hearts'),
('obituary',         'Adwoa Serwaa Mensah was born in Kumasi on a bright April morning in 1948. A devoted teacher for over four decades, she shaped thousands of young minds with patience, laughter and an unshakeable belief in every child she met.\n\nShe found joy in the smallest things — the first rain of the season, a well-kept garden, the sound of her grandchildren''s feet running down the hallway. She gave generously, loved fiercely, and never let anyone leave her home hungry.\n\nShe is survived by her four children, eleven grandchildren, and a community that called her "Maa". Her memory will remain a quiet, steady flame in all who knew her.'),
('service_date',     '2024-12-14'),
('service_time',     '9:00 AM'),
('service_venue',    'Christ the King Cathedral'),
('service_address',  '12 Liberation Road, Accra, Ghana'),
('service_map',      'https://maps.google.com/?q=Christ+the+King+Cathedral+Accra'),
('burial_note',      'Private burial to follow at Osu Cemetery. A reception will be held at the family home thereafter.'),
('donation_title',   'Support the Family'),
('donation_text',    'Your kindness helps the family with funeral arrangements and honours Maa''s lifelong spirit of giving. Every contribution, large or small, is received with deep gratitude.'),
('donation_goal',    '50000'),
('currency',         'GHS'),
('paystack_public',  'pk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'),
('paystack_secret',  'sk_test_xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx'),
('site_url',         'http://localhost/tribute/'),
('contact_phone',    '+233 20 000 0000'),
('contact_email',    'family@example.com');

-- ------------------------------------------------------------
--  Life timeline
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `timeline`;
CREATE TABLE `timeline` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `year`      VARCHAR(20) NOT NULL,
  `title`     VARCHAR(200) NOT NULL,
  `body`      TEXT,
  `image`     VARCHAR(255) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `timeline` (`year`, `title`, `body`, `sort_order`) VALUES
('1948', 'A Star is Born', 'Born in Kumasi to a family of farmers, the fourth of seven children.', 1),
('1969', 'A Calling to Teach', 'Graduated from Wesley College and began her lifelong vocation as a teacher.', 2),
('1972', 'Marriage & Family', 'Married the love of her life and began raising a family of four.', 3),
('1995', 'Headmistress', 'Appointed headmistress, leading her school to national recognition.', 4),
('2012', 'Retirement & Garden', 'Retired after 43 years of service and devoted herself to her beloved garden.', 5),
('2024', 'Eternal Rest', 'Passed peacefully surrounded by family, leaving a legacy of love.', 6);

-- ------------------------------------------------------------
--  Photo gallery
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `image`     VARCHAR(255) NOT NULL,
  `caption`   VARCHAR(255) DEFAULT NULL,
  `sort_order` INT DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ------------------------------------------------------------
--  Tributes / condolences (moderated)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `tributes`;
CREATE TABLE `tributes` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `name`      VARCHAR(150) NOT NULL,
  `relation`  VARCHAR(150) DEFAULT NULL,
  `message`   TEXT NOT NULL,
  `approved`  TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `tributes` (`name`, `relation`, `message`, `approved`) VALUES
('Kofi Mensah', 'Son', 'Maa, you taught us everything we know about love. Rest well until we meet again.', 1),
('Grace Owusu', 'Former Student', 'She believed in me when no one else did. I became a teacher because of her.', 1),
('The Asante Family', 'Neighbours', 'Twenty years next door and not a single day without her warm smile. Heaven gained an angel.', 1);

-- ------------------------------------------------------------
--  Donations (recorded after Paystack verification)
-- ------------------------------------------------------------
DROP TABLE IF EXISTS `donations`;
CREATE TABLE `donations` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `name`      VARCHAR(150) DEFAULT NULL,
  `email`     VARCHAR(190) DEFAULT NULL,
  `amount`    DECIMAL(12,2) NOT NULL,
  `currency`  VARCHAR(10) DEFAULT 'GHS',
  `reference` VARCHAR(190) NOT NULL UNIQUE,
  `message`   VARCHAR(255) DEFAULT NULL,
  `status`    VARCHAR(30) DEFAULT 'success',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
