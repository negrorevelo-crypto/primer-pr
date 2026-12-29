-- Radar Amazon · esquema inicial (MySQL / MariaDB)
CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  bio TEXT NULL,
  avatar_path VARCHAR(120) NULL,
  public_enabled TINYINT(1) NOT NULL DEFAULT 0,
  is_admin TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_users_email (email),
  UNIQUE KEY uq_users_slug (slug)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS invites (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(40) NOT NULL,
  note VARCHAR(120) NULL,
  created_by INT UNSIGNED NOT NULL,
  used_by INT UNSIGNED NULL,
  used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE KEY uq_invites_code (code),
  CONSTRAINT fk_invites_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip_hash CHAR(64) NOT NULL,
  email_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL,
  KEY ix_login_ip (ip_hash, attempted_at),
  KEY ix_login_email (email_hash, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  marketplace VARCHAR(20) NOT NULL,
  asin CHAR(10) NOT NULL,
  title VARCHAR(400) NULL,
  category VARCHAR(160) NULL,
  image_url VARCHAR(600) NULL,
  affiliate_url VARCHAR(600) NULL,
  notes TEXT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  saved_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_products_owner (user_id, marketplace, asin),
  KEY ix_products_saved (user_id, saved_at),
  CONSTRAINT fk_products_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS observations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  source_type VARCHAR(20) NOT NULL,
  source_name VARCHAR(160) NULL,
  source_url VARCHAR(600) NULL,
  rank_type VARCHAR(30) NULL,
  rank_category VARCHAR(160) NULL,
  rank_position INT UNSIGNED NULL,
  price_amount DECIMAL(12,2) NULL,
  price_currency CHAR(3) NULL,
  rating DECIMAL(2,1) NULL,
  review_count INT UNSIGNED NULL,
  bought_badge VARCHAR(80) NULL,
  observed_at DATETIME NOT NULL,
  imported_at DATETIME NOT NULL,
  is_demo TINYINT(1) NOT NULL DEFAULT 0,
  KEY ix_obs_product (product_id, observed_at),
  CONSTRAINT fk_obs_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS affiliate_tags (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  marketplace VARCHAR(20) NOT NULL,
  tag VARCHAR(64) NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE KEY uq_tags (user_id, marketplace),
  CONSTRAINT fk_tags_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NULL,
  channel VARCHAR(20) NOT NULL,
  scheduled_at DATETIME NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'borrador',
  video_url VARCHAR(600) NULL,
  published_url VARCHAR(600) NULL,
  show_on_profile TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  KEY ix_posts_user (user_id, status),
  CONSTRAINT fk_posts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_posts_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_media (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id INT UNSIGNED NOT NULL,
  path VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  bytes INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  CONSTRAINT fk_media_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
