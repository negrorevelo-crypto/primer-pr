-- Radar Amazon · esquema inicial (SQLite, solo pruebas locales)
CREATE TABLE IF NOT EXISTS users (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) NOT NULL,
  slug VARCHAR(60) NOT NULL,
  bio TEXT NULL,
  avatar_path VARCHAR(120) NULL,
  public_enabled INTEGER NOT NULL DEFAULT 0,
  is_admin INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  UNIQUE (email),
  UNIQUE (slug)
);

CREATE TABLE IF NOT EXISTS invites (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  code VARCHAR(40) NOT NULL,
  note VARCHAR(120) NULL,
  created_by INT NOT NULL,
  used_by INT NULL,
  used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  created_at DATETIME NOT NULL,
  UNIQUE (code),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS login_attempts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  ip_hash CHAR(64) NOT NULL,
  email_hash CHAR(64) NOT NULL,
  attempted_at DATETIME NOT NULL
);

CREATE TABLE IF NOT EXISTS products (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INT NOT NULL,
  marketplace VARCHAR(20) NOT NULL,
  asin CHAR(10) NOT NULL,
  title VARCHAR(400) NULL,
  category VARCHAR(160) NULL,
  image_url VARCHAR(600) NULL,
  affiliate_url VARCHAR(600) NULL,
  notes TEXT NULL,
  is_demo INTEGER NOT NULL DEFAULT 0,
  saved_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (user_id, marketplace, asin),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS observations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  product_id INT NOT NULL,
  source_type VARCHAR(20) NOT NULL,
  source_name VARCHAR(160) NULL,
  source_url VARCHAR(600) NULL,
  rank_type VARCHAR(30) NULL,
  rank_category VARCHAR(160) NULL,
  rank_position INT NULL,
  price_amount DECIMAL(12,2) NULL,
  price_currency CHAR(3) NULL,
  rating DECIMAL(2,1) NULL,
  review_count INT NULL,
  bought_badge VARCHAR(80) NULL,
  observed_at DATETIME NOT NULL,
  imported_at DATETIME NOT NULL,
  is_demo INTEGER NOT NULL DEFAULT 0,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS affiliate_tags (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INT NOT NULL,
  marketplace VARCHAR(20) NOT NULL,
  tag VARCHAR(64) NOT NULL,
  updated_at DATETIME NOT NULL,
  UNIQUE (user_id, marketplace),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS posts (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  user_id INT NOT NULL,
  product_id INT NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NULL,
  channel VARCHAR(20) NOT NULL,
  scheduled_at DATETIME NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'borrador',
  video_url VARCHAR(600) NULL,
  published_url VARCHAR(600) NULL,
  show_on_profile INTEGER NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS post_media (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  post_id INT NOT NULL,
  path VARCHAR(120) NOT NULL,
  mime VARCHAR(40) NOT NULL,
  bytes INT NOT NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS ix_login_ip ON login_attempts (ip_hash, attempted_at);
CREATE INDEX IF NOT EXISTS ix_login_email ON login_attempts (email_hash, attempted_at);
CREATE INDEX IF NOT EXISTS ix_products_saved ON products (user_id, saved_at);
CREATE INDEX IF NOT EXISTS ix_obs_product ON observations (product_id, observed_at);
CREATE INDEX IF NOT EXISTS ix_posts_user ON posts (user_id, status);
