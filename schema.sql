-- New isolated table; does not read, modify or migrate tbl_user.
CREATE TABLE IF NOT EXISTS tbl_user_v2 (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  first_name TEXT NOT NULL,
  last_name TEXT NOT NULL,
  phone TEXT NOT NULL,
  email TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
