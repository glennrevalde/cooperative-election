-- ------------------------------------------------------------
-- Cooperative Election System
-- Master database (ces_master)
-- Staff accounts, the list of election databases and who may use each one.
-- Generated 2026-12-21. Compatible with MySQL 5.5.3 and later.
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- Cooperative Election System - master database structure
-- Holds staff accounts, the list of election databases and
-- who may use each one. Compatible with MySQL 5.5.3 and later.
-- ------------------------------------------------------------
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS roles;
CREATE TABLE roles (
  code VARCHAR(40) NOT NULL,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) NOT NULL DEFAULT '',
  sort_order TINYINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS users;
CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  is_superadmin TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,
  failed_logins INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  password_changed_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS user_2fa;
CREATE TABLE user_2fa (
  user_id INT UNSIGNED NOT NULL,
  secret_enc VARCHAR(255) NOT NULL,
  enabled_at DATETIME NOT NULL,
  last_used_step BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_2fa_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS key_holders;
CREATE TABLE key_holders (
  user_id INT UNSIGNED NOT NULL,
  public_key VARCHAR(64) NOT NULL,
  secret_enc TEXT NOT NULL,
  salt VARCHAR(64) NOT NULL,
  nonce VARCHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (user_id),
  CONSTRAINT fk_kh_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS election_databases;
CREATE TABLE election_databases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  label VARCHAR(150) NOT NULL,
  db_host VARCHAR(100) NOT NULL DEFAULT '',
  db_port INT UNSIGNED NOT NULL DEFAULT 3306,
  db_name VARCHAR(64) NOT NULL,
  db_user VARCHAR(80) NOT NULL DEFAULT '',
  db_pass_enc VARCHAR(255) NOT NULL DEFAULT '',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  notes VARCHAR(255) NOT NULL DEFAULT '',
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_db_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS user_access;
CREATE TABLE user_access (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NOT NULL,
  database_id INT UNSIGNED NOT NULL,
  role_code VARCHAR(40) NOT NULL,
  granted_by INT UNSIGNED NULL,
  granted_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_access (user_id, database_id, role_code),
  KEY ix_access_db (database_id),
  CONSTRAINT fk_access_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_access_db FOREIGN KEY (database_id) REFERENCES election_databases (id) ON DELETE CASCADE,
  CONSTRAINT fk_access_role FOREIGN KEY (role_code) REFERENCES roles (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS login_attempts;
CREATE TABLE login_attempts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username VARCHAR(60) NOT NULL DEFAULT '',
  ip VARCHAR(45) NOT NULL DEFAULT '',
  success TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_la_ip (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS master_audit_log;
CREATE TABLE master_audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  username VARCHAR(60) NOT NULL DEFAULT '',
  action VARCHAR(60) NOT NULL,
  details TEXT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  prev_hash CHAR(64) NOT NULL,
  row_hash CHAR(64) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_mal_action (action)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS master_audit_head;
CREATE TABLE master_audit_head (
  id TINYINT UNSIGNED NOT NULL,
  head CHAR(64) NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

DROP TRIGGER IF EXISTS trg_maudit_no_update;
CREATE TRIGGER trg_maudit_no_update BEFORE UPDATE ON master_audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log is append-only';
DROP TRIGGER IF EXISTS trg_maudit_no_delete;
CREATE TRIGGER trg_maudit_no_delete BEFORE DELETE ON master_audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log is append-only';

INSERT INTO roles (code, name, description, sort_order) VALUES
('sysadmin', 'System Administrator', 'Kiosk registration, settings, backups and the cooperative profile', 1),
('elecom_chair', 'Election Committee Chair', 'Runs the election and approves critical actions with one other member', 2),
('elecom_member', 'Election Committee Member', 'Sets up elections, screens candidates, holds a key share', 3),
('kiosk_officer', 'Kiosk Officer', 'Verifies members at the venue and issues kiosk passes', 4),
('auditor', 'Watcher or Auditor', 'Read-only access to turnout, reports, audit log and integrity checks', 5);

-- Starting data
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO `users` (`id`, `username`, `full_name`, `email`, `password_hash`, `is_superadmin`, `is_active`, `must_change_password`, `failed_logins`, `locked_until`, `last_login_at`, `password_changed_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'superadmin', 'Super Admin', 'superadmin@example.com', '$2y$10$1RsZfOZust3Qp/J.0NllO.TeIrYhCe1a4pdZPDqBffPwfDVvnMc1u', 1, 1, 1, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(2, 'admin', 'Demo System Administrator', 'admin@example.com', '$2y$10$x0wk0WMcS7WHyXOJHWj8E.eCPaZfHc7S0agClcQcGN0zqK1unaotm', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(3, 'chair', 'Rosario Dimaculangan', 'chair@example.com', '$2y$10$9r3AdScHNZ6GUOjYmdc1oeKhWEqjopbc24mRoP1CwJTG.WpiRXqqO', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(4, 'elecom1', 'Benjamin Alcantara', 'elecom1@example.com', '$2y$10$bWZUH3gnbgilyozUu0o2X.U/Y9jcwjt/t5StGe2.ZyyI5TmH/Sgs.', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(5, 'elecom2', 'Imelda Sarmiento', 'elecom2@example.com', '$2y$10$XBuqxSMSPR6yHIkGJi3RE.9Ui7qWgd6S0oBLV83Uus56F9PIWXR9q', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(6, 'officer', 'Danilo Pacquing', 'officer@example.com', '$2y$10$cO5vqA8mi/YbtMXKwYmBeuMB8dCkBITG4qlt.HTMs9S7GZDwHfroK', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL),
(7, 'auditor', 'Corazon Villareal', 'auditor@example.com', '$2y$10$VCY7VEm0OFx4Xt0dH2AdKeEcP5SUB0Ha/T4L7Q76aeFahHEuq7h9q', 0, 1, 0, 0, NULL, NULL, NULL, 1, '2026-12-20 08:00:00', NULL);

INSERT INTO `user_2fa` (`user_id`, `secret_enc`, `enabled_at`, `last_used_step`) VALUES
(2, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0),
(3, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0),
(4, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0),
(5, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0),
(6, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0),
(7, 'plain:JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', '2026-12-20 08:00:00', 0);

INSERT INTO `key_holders` (`user_id`, `public_key`, `secret_enc`, `salt`, `nonce`, `created_at`, `updated_at`) VALUES
(3, '5Rn6eS08Jh2GIxISJ8a13XYcXEjl4VnlwLC+nkyCgQE=', 'G5LXXLYV65gWlwc+071HwH2V9hpYOSU73vxkefB7LAz2iZqIjJhNERA3v4PPlYY0', 'xnP3m8gAAOst++oUV/SrcA==', 'ZYmwOVs3cPH4DzrcQaLEhZ+G/TGeeYwZ', '2026-12-20 08:00:00', NULL),
(4, 'QT1AkCDDewksFtQB8WROM8J3oDlehnb87rKoQEfZ1gk=', 'NRx99Hrn1Q3WFFjr/FJJs1ck4K6y59Pb/DH/bxjiE5q3UNO3013j2n6YBVnzd+td', 'UPSvvMkw9/uQh4pCNqkGbg==', '0OkROoZnJpIyeUY3+fcvQko+cSq64bZD', '2026-12-20 08:00:00', NULL),
(5, 'dkNOooUtQR7gQ7z+muqu+w/sRrGJK8vg6S9VcFoj6EQ=', 'iksfIvGyZEkeQhScP3RA6HCba0kzLulJVM7DwgUThG74ykxFK3cDycmxXYBgnqvN', 'dQrnE8N708EILXnDqJZU0A==', 'ExRz8wRjxxlN3tPviSq6RzqMcNFwfNqJ', '2026-12-20 08:00:00', NULL);

INSERT INTO `election_databases` (`id`, `code`, `label`, `db_host`, `db_port`, `db_name`, `db_user`, `db_pass_enc`, `is_active`, `is_default`, `notes`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'demo', 'Demo Cooperative (sample data)', '', 3306, 'ces_demo', '', '', 1, 1, 'Sample data for testing', 1, '2026-12-20 08:00:00', NULL),
(2, 'main', 'Clean Database', '', 3306, 'ces_clean', '', '', 1, 0, 'Start here for a real election', 1, '2026-12-20 08:00:00', NULL);

INSERT INTO `user_access` (`id`, `user_id`, `database_id`, `role_code`, `granted_by`, `granted_at`) VALUES
(1, 2, 1, 'sysadmin', 1, '2026-12-20 08:00:00'),
(2, 3, 1, 'elecom_chair', 1, '2026-12-20 08:00:00'),
(3, 4, 1, 'elecom_member', 1, '2026-12-20 08:00:00'),
(4, 5, 1, 'elecom_member', 1, '2026-12-20 08:00:00'),
(5, 6, 1, 'kiosk_officer', 1, '2026-12-20 08:00:00'),
(6, 7, 1, 'auditor', 1, '2026-12-20 08:00:00');

INSERT INTO `master_audit_head` (`id`, `head`, `updated_at`) VALUES
(1, '0000000000000000000000000000000000000000000000000000000000000000', '2026-12-20 00:00:00');

SET FOREIGN_KEY_CHECKS = 1;
