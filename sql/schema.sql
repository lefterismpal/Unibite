-- UniBite schema (MySQL 8 / MariaDB 10.4+, utf8mb4)
-- Import first, then sql/seed.sql
-- Listing status is NOT a stored column: it is computed in the API
--   deleted  = NOW() >= created_at + 48 hours  (row kept for admin stats)
--   inactive = age < 48h AND portions_available = 0
--   active   = age < 48h AND portions_available > 0
-- Soft-delete of a listing uses deleted_at (hidden from feed, kept in DB).

CREATE DATABASE IF NOT EXISTS unibite
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE unibite;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS credit_ledger;
DROP TABLE IF EXISTS ratings;
DROP TABLE IF EXISTS requests;
DROP TABLE IF EXISTS listing_allergens;
DROP TABLE IF EXISTS listings;
DROP TABLE IF EXISTS users;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student', 'admin') NOT NULL DEFAULT 'student',
  credits INT NOT NULL DEFAULT 5,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email),
  CONSTRAINT chk_users_credits CHECK (credits >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE listings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  cook_id INT UNSIGNED NOT NULL,
  title VARCHAR(160) NOT NULL,
  notes TEXT NULL,
  photo_path VARCHAR(255) NULL,
  portions_total INT UNSIGNED NOT NULL,
  portions_available INT UNSIGNED NOT NULL,
  pickup_text VARCHAR(255) NOT NULL,
  lat DECIMAL(10, 7) NOT NULL,
  lng DECIMAL(10, 7) NOT NULL,
  pickup_time DATETIME NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  deleted_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_listings_cook (cook_id),
  KEY idx_listings_created (created_at),
  KEY idx_listings_deleted (deleted_at),
  CONSTRAINT fk_listings_cook
    FOREIGN KEY (cook_id) REFERENCES users (id),
  CONSTRAINT chk_listings_portions_total CHECK (portions_total > 0),
  CONSTRAINT chk_listings_portions_avail CHECK (portions_available <= portions_total)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 14 υποχρεωτικά αλλεργιογόνα EU (EUFIC). Greek labels live in the UI.
-- Codes: gluten, crustaceans, eggs, fish, peanuts, soy, milk,
--        nuts, celery, mustard, sesame, sulphites, lupin, molluscs
CREATE TABLE listing_allergens (
  listing_id INT UNSIGNED NOT NULL,
  allergen_code VARCHAR(32) NOT NULL,
  PRIMARY KEY (listing_id, allergen_code),
  CONSTRAINT fk_la_listing
    FOREIGN KEY (listing_id) REFERENCES listings (id)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  listing_id INT UNSIGNED NOT NULL,
  consumer_id INT UNSIGNED NOT NULL,
  status ENUM('pending', 'approved', 'rejected', 'picked_up', 'no_show')
    NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  decided_at DATETIME NULL,
  picked_up_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_requests_listing_status (listing_id, status),
  KEY idx_requests_consumer_status (consumer_id, status),
  CONSTRAINT fk_requests_listing
    FOREIGN KEY (listing_id) REFERENCES listings (id),
  CONSTRAINT fk_requests_consumer
    FOREIGN KEY (consumer_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ratings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  stars TINYINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ratings_request (request_id),
  CONSTRAINT fk_ratings_request
    FOREIGN KEY (request_id) REFERENCES requests (id),
  CONSTRAINT chk_ratings_stars CHECK (stars BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accounting history for credits (debug + audit). Never only mutate users.credits.
CREATE TABLE credit_ledger (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  delta INT NOT NULL,
  reason VARCHAR(64) NOT NULL,
  request_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ledger_user (user_id),
  KEY idx_ledger_request (request_id),
  CONSTRAINT fk_ledger_user
    FOREIGN KEY (user_id) REFERENCES users (id),
  CONSTRAINT fk_ledger_request
    FOREIGN KEY (request_id) REFERENCES requests (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
