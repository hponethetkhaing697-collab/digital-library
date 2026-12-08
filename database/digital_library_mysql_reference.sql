-- Digital Library Management System
-- MySQL 8.0+ / MariaDB compatible schema based on the supplied ERD
-- IMPORTANT: Use EITHER this SQL script OR Laravel migrations, not both on the same empty database.

CREATE DATABASE IF NOT EXISTS digital_library
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE digital_library;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  name VARCHAR(255) NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  role ENUM('admin','member') NOT NULL DEFAULT 'member',
  status ENUM('active','suspended') NOT NULL DEFAULT 'active',
  email_verified_at TIMESTAMP NULL,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS authors (
  author_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  author_name VARCHAR(180) NOT NULL,
  biography TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  category_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_name VARCHAR(120) NOT NULL UNIQUE,
  description TEXT NULL,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS books (
  book_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(255) NOT NULL,
  isbn VARCHAR(30) NULL UNIQUE,
  publisher VARCHAR(255) NULL,
  published_year SMALLINT UNSIGNED NULL,
  borrowing_fee DECIMAL(10,2) NOT NULL DEFAULT 2000.00,
  total_copies INT UNSIGNED NOT NULL DEFAULT 0,
  available_copies INT UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  cover_image VARCHAR(255) NULL,
  description TEXT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT fk_books_category FOREIGN KEY (category_id) REFERENCES categories(category_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS book_authors (
  book_id INT UNSIGNED NOT NULL,
  author_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (book_id, author_id),
  CONSTRAINT fk_book_authors_book FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
  CONSTRAINT fk_book_authors_author FOREIGN KEY (author_id) REFERENCES authors(author_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS borrowings (
  borrowing_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  book_id INT UNSIGNED NOT NULL,
  request_date DATETIME NOT NULL,
  approved_at DATETIME NULL,
  due_date DATE NULL,
  returned_at DATETIME NULL,
  fee_snapshot DECIMAL(10,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_borrowings_status (status),
  INDEX idx_borrowings_user (user_id),
  CONSTRAINT fk_borrowings_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_borrowings_book FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  payment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  borrowing_id INT UNSIGNED NOT NULL UNIQUE,
  amount DECIMAL(10,2) NOT NULL,
  payment_method VARCHAR(60) NOT NULL,
  transaction_reference VARCHAR(120) NOT NULL,
  receipt_path VARCHAR(255) NULL,
  submitted_at DATETIME NOT NULL,
  verified_by BIGINT UNSIGNED NULL,
  verified_at DATETIME NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_payments_status (status),
  CONSTRAINT fk_payments_borrowing FOREIGN KEY (borrowing_id) REFERENCES borrowings(borrowing_id) ON DELETE CASCADE,
  CONSTRAINT fk_payments_verifier FOREIGN KEY (verified_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS return_requests (
  return_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  borrowing_id INT UNSIGNED NOT NULL UNIQUE,
  request_date DATETIME NOT NULL,
  condition_notes TEXT NULL,
  late_fee DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  processed_by BIGINT UNSIGNED NULL,
  processed_at DATETIME NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX idx_returns_status (status),
  CONSTRAINT fk_returns_borrowing FOREIGN KEY (borrowing_id) REFERENCES borrowings(borrowing_id) ON DELETE CASCADE,
  CONSTRAINT fk_returns_processor FOREIGN KEY (processed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS reviews (
  review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  book_id INT UNSIGNED NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comment TEXT NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY uq_reviews_user_book (user_id, book_id),
  CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_reviews_book FOREIGN KEY (book_id) REFERENCES books(book_id) ON DELETE CASCADE,
  CONSTRAINT chk_reviews_rating CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  notification_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(255) NOT NULL,
  message TEXT NOT NULL,
  is_read BOOLEAN NOT NULL DEFAULT FALSE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_notifications_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS library_settings (
  setting_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  setting_key VARCHAR(255) NOT NULL UNIQUE,
  setting_value TEXT NULL,
  updated_by BIGINT UNSIGNED NULL,
  updated_at DATETIME NULL,
  CONSTRAINT fk_settings_user FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Default library settings (safe to run more than once)
INSERT INTO library_settings (setting_key, setting_value) VALUES
('default_borrowing_fee','2000'),
('currency','MMK'),
('borrowing_period_days','14'),
('maximum_active_loans','3'),
('late_fee_per_day','500'),
('grace_period_days','0'),
('payment_provider','KBZPay'),
('payment_account_name','Digital Library'),
('payment_account_number',''),
('require_receipt_upload','1'),
('auto_activate_borrowing','0')
ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value);

-- Example starter category rows; optional
INSERT INTO categories (category_name, description) VALUES
('Fiction','Fiction books'),('Science','Science and technology books'),('History','History books')
ON DUPLICATE KEY UPDATE description=VALUES(description);

-- EXAMPLE QUERIES ------------------------------------------------------------
-- 1. Browse active books with category and author names
-- SELECT b.book_id,b.title,b.isbn,b.borrowing_fee,b.available_copies,c.category_name,
--        GROUP_CONCAT(a.author_name SEPARATOR ', ') AS authors
-- FROM books b LEFT JOIN categories c ON c.category_id=b.category_id
-- LEFT JOIN book_authors ba ON ba.book_id=b.book_id LEFT JOIN authors a ON a.author_id=ba.author_id
-- WHERE b.status='active' GROUP BY b.book_id ORDER BY b.title;
--
-- 2. Member borrowing history
-- SELECT br.borrowing_id,b.title,br.request_date,br.due_date,br.returned_at,br.fee_snapshot,br.status
-- FROM borrowings br JOIN books b ON b.book_id=br.book_id
-- WHERE br.user_id=1 ORDER BY br.request_date DESC;
--
-- 3. Payment history
-- SELECT p.payment_id,p.transaction_reference,b.title,p.amount,p.payment_method,p.submitted_at,p.status
-- FROM payments p JOIN borrowings br ON br.borrowing_id=p.borrowing_id
-- JOIN books b ON b.book_id=br.book_id WHERE br.user_id=1 ORDER BY p.submitted_at DESC;
--
-- 4. Pending payment verification for admin
-- SELECT p.payment_id,u.full_name,b.title,p.amount,p.transaction_reference,p.receipt_path,p.submitted_at
-- FROM payments p JOIN borrowings br ON br.borrowing_id=p.borrowing_id
-- JOIN users u ON u.id=br.user_id JOIN books b ON b.book_id=br.book_id
-- WHERE p.status='pending' ORDER BY p.submitted_at;
--
-- 5. Monthly payment totals (verified only)
-- SELECT DATE_FORMAT(verified_at,'%Y-%m') AS month, SUM(amount) AS total_mmk
-- FROM payments WHERE status='verified' GROUP BY DATE_FORMAT(verified_at,'%Y-%m') ORDER BY month;
