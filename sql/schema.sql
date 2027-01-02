CREATE TABLE IF NOT EXISTS users (
  phone VARCHAR(15) NOT NULL PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  password_plain VARCHAR(190) NOT NULL DEFAULT '',
  created_at INT NOT NULL,
  app_json LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pay_orders (
  mch_order_no VARCHAR(64) NOT NULL PRIMARY KEY,
  user_phone VARCHAR(15) NOT NULL DEFAULT '',
  purpose VARCHAR(20) NOT NULL DEFAULT 'deposit',
  status VARCHAR(20) NOT NULL DEFAULT 'pending',
  created_at INT NOT NULL DEFAULT 0,
  payload_json LONGTEXT NOT NULL,
  KEY user_phone (user_phone),
  KEY status_created (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tickets (
  id VARCHAR(32) NOT NULL PRIMARY KEY,
  phone VARCHAR(15) NOT NULL,
  created_at INT NOT NULL DEFAULT 0,
  payload_json LONGTEXT NOT NULL,
  KEY phone_created (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kv_store (
  k VARCHAR(64) NOT NULL PRIMARY KEY,
  v LONGTEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(15) NOT NULL,
  title VARCHAR(190) NOT NULL,
  detail VARCHAR(255) NOT NULL,
  created_at INT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  KEY phone_created (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
