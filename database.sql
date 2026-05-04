-- ============================================================
-- QR Attendance System - Database Schema
-- Compatible with MySQL 5.6+ and MariaDB (InfinityFree)
-- ============================================================

CREATE DATABASE IF NOT EXISTS attendance_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE attendance_db;

-- ============================================================
-- USERS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  email       VARCHAR(200) NOT NULL UNIQUE,
  student_id  VARCHAR(50)  DEFAULT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- SESSIONS TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS sessions (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(200)  NOT NULL,
  description   TEXT          DEFAULT NULL,
  token         CHAR(64)      NOT NULL UNIQUE,   -- secure random token embedded in QR
  valid_from    DATETIME      NOT NULL,
  valid_until   DATETIME      NOT NULL,
  created_by    VARCHAR(150)  NOT NULL DEFAULT 'Admin',
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_token (token),
  INDEX idx_valid (valid_from, valid_until)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ATTENDANCE TABLE
-- ============================================================
CREATE TABLE IF NOT EXISTS attendance (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  session_id   INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED DEFAULT NULL,    -- NULL = guest (name captured inline)
  guest_name   VARCHAR(150) DEFAULT NULL,
  guest_email  VARCHAR(200) DEFAULT NULL,
  ip_address   VARCHAR(45)  DEFAULT NULL,
  scanned_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_session_user   (session_id, user_id),
  UNIQUE KEY uq_session_guest  (session_id, guest_email),
  FOREIGN KEY fk_att_session (session_id) REFERENCES sessions(id) ON DELETE CASCADE,
  FOREIGN KEY fk_att_user    (user_id)    REFERENCES users(id)    ON DELETE SET NULL,
  INDEX idx_scanned (scanned_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ============================================================
-- ADMIN TABLE (single admin, hashed password)
-- ============================================================
CREATE TABLE IF NOT EXISTS admins (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username     VARCHAR(80)  NOT NULL UNIQUE,
  password     VARCHAR(255) NOT NULL,   -- PHP password_hash()
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default admin: username = admin | password = Admin@1234
-- Change this immediately after first login!
INSERT IGNORE INTO admins (username, password)
VALUES ('admin', '$2y$12$lkNMSHQAYqHfN5p.ybkxXeMGl3FWFBKPnlcuCkFWBh7PMQbVwHkVe');

-- ============================================================
-- SAMPLE DATA (optional – remove before production)
-- ============================================================
INSERT IGNORE INTO sessions (title, description, token, valid_from, valid_until, created_by) VALUES
('Sample Class – PHP 101', 'Introductory PHP lecture', SHA2(CONCAT('sample', RAND()), 256),
 NOW(), DATE_ADD(NOW(), INTERVAL 2 HOUR), 'Admin');
