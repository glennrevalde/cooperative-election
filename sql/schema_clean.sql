-- ------------------------------------------------------------
-- Cooperative Election System
-- Clean election database (ces_clean)
-- Empty structure with a starting cooperative profile. Members, elections and staff access are added in the system.
-- Generated 2026-12-21. Compatible with MySQL 5.5.3 and later.
-- ------------------------------------------------------------

-- ------------------------------------------------------------
-- Cooperative Election System - election database structure
-- Compatible with MySQL 5.5.3 and later (InnoDB, utf8mb4)
-- ------------------------------------------------------------
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS cooperatives;
CREATE TABLE cooperatives (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(40) NOT NULL,
  name VARCHAR(191) NOT NULL,
  short_name VARCHAR(60) NOT NULL DEFAULT '',
  address VARCHAR(255) NOT NULL DEFAULT '',
  cda_reg_no VARCHAR(60) NOT NULL DEFAULT '',
  logo_file VARCHAR(100) NULL,
  color_primary CHAR(7) NOT NULL DEFAULT '#1f6f5c',
  color_accent CHAR(7) NOT NULL DEFAULT '#c8892b',
  contact_email VARCHAR(150) NOT NULL DEFAULT '',
  contact_phone VARCHAR(40) NOT NULL DEFAULT '',
  privacy_notice TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_coop_code (code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS settings;
CREATE TABLE settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  skey VARCHAR(100) NOT NULL,
  svalue TEXT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings (coop_id, skey),
  CONSTRAINT fk_settings_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS member_areas;
CREATE TABLE member_areas (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL,
  name VARCHAR(150) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_area (coop_id, code),
  CONSTRAINT fk_area_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS members;
CREATE TABLE members (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  member_no VARCHAR(40) NOT NULL,
  last_name VARCHAR(80) NOT NULL,
  first_name VARCHAR(80) NOT NULL,
  middle_name VARCHAR(80) NOT NULL DEFAULT '',
  suffix VARCHAR(20) NOT NULL DEFAULT '',
  birth_date DATE NULL,
  mobile VARCHAR(20) NOT NULL DEFAULT '',
  email VARCHAR(150) NOT NULL DEFAULT '',
  area_id INT UNSIGNED NULL,
  membership_type ENUM('regular','associate') NOT NULL DEFAULT 'regular',
  status ENUM('active','inactive','suspended','terminated','deceased') NOT NULL DEFAULT 'active',
  date_admitted DATE NULL,
  share_capital DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  loan_status ENUM('none','current','delinquent') NOT NULL DEFAULT 'none',
  is_pwd TINYINT(1) NOT NULL DEFAULT 0,
  photo_file VARCHAR(100) NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_member_no (coop_id, member_no),
  KEY ix_member_name (coop_id, last_name, first_name),
  KEY ix_member_area (area_id),
  CONSTRAINT fk_member_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE,
  CONSTRAINT fk_member_area FOREIGN KEY (area_id) REFERENCES member_areas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS member_locks;
CREATE TABLE member_locks (
  member_id INT UNSIGNED NOT NULL,
  failed INT NOT NULL DEFAULT 0,
  locked_until DATETIME NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (member_id),
  CONSTRAINT fk_mlock_member FOREIGN KEY (member_id) REFERENCES members (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS elections;
CREATE TABLE elections (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  title VARCHAR(191) NOT NULL,
  description TEXT NULL,
  assembly_date DATE NULL,
  venue VARCHAR(255) NOT NULL DEFAULT '',
  status VARCHAR(20) NOT NULL DEFAULT 'draft',
  status_changed_at DATETIME NULL,
  notice_text TEXT NULL,
  auth_methods VARCHAR(10) NOT NULL DEFAULT 'both',
  otp_channel VARCHAR(10) NOT NULL DEFAULT 'sms',
  allow_links TINYINT(1) NOT NULL DEFAULT 0,
  ballot_mode VARCHAR(10) NOT NULL DEFAULT 'single',
  assist_limit TINYINT UNSIGNED NOT NULL DEFAULT 3,
  audit_slip TINYINT(1) NOT NULL DEFAULT 0,
  key_threshold TINYINT UNSIGNED NOT NULL DEFAULT 2,
  key_share_count TINYINT UNSIGNED NOT NULL DEFAULT 3,
  gallery_published TINYINT(1) NOT NULL DEFAULT 0,
  ballot_order_mode VARCHAR(10) NOT NULL DEFAULT 'alpha',
  cutoff_date DATE NULL,
  ballot_chain_head CHAR(64) NULL,
  ballot_count INT UNSIGNED NOT NULL DEFAULT 0,
  zero_report_at DATETIME NULL,
  zero_ballots INT UNSIGNED NULL,
  zero_voted INT UNSIGNED NULL,
  zero_chain CHAR(64) NULL,
  canvass_approved_at DATETIME NULL,
  canvassed_at DATETIME NULL,
  ballots_counted INT UNSIGNED NULL,
  invalid_ballots INT UNSIGNED NULL,
  final_chain_hash CHAR(64) NULL,
  reconciliation_ok TINYINT(1) NULL,
  reconciliation_note TEXT NULL,
  proclaimed_at DATETIME NULL,
  keys_destroyed_at DATETIME NULL,
  archived_at DATETIME NULL,
  manifest_at DATETIME NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_election_coop (coop_id, status),
  CONSTRAINT fk_election_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS channel_windows;
CREATE TABLE channel_windows (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  channel ENUM('online','kiosk') NOT NULL,
  opens_at DATETIME NULL,
  closes_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_window (election_id, channel),
  CONSTRAINT fk_window_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS election_status_log;
CREATE TABLE election_status_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  from_status VARCHAR(20) NOT NULL,
  to_status VARCHAR(20) NOT NULL,
  requested_by INT UNSIGNED NULL,
  requested_name VARCHAR(150) NOT NULL DEFAULT '',
  approved_by INT UNSIGNED NULL,
  approved_name VARCHAR(150) NOT NULL DEFAULT '',
  changed_at DATETIME NOT NULL,
  note TEXT NULL,
  PRIMARY KEY (id),
  KEY ix_esl_election (election_id),
  CONSTRAINT fk_esl_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS election_approvals;
CREATE TABLE election_approvals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  action VARCHAR(30) NOT NULL,
  requested_by INT UNSIGNED NOT NULL,
  requested_name VARCHAR(150) NOT NULL DEFAULT '',
  requested_at DATETIME NOT NULL,
  note TEXT NULL,
  approved_by INT UNSIGNED NULL,
  approved_name VARCHAR(150) NOT NULL DEFAULT '',
  approved_at DATETIME NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'pending',
  result_note TEXT NULL,
  PRIMARY KEY (id),
  KEY ix_appr_election (election_id, status),
  CONSTRAINT fk_appr_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS positions;
CREATE TABLE positions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  election_id INT UNSIGNED NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT NULL,
  vacancies TINYINT UNSIGNED NOT NULL DEFAULT 1,
  max_votes TINYINT UNSIGNED NOT NULL DEFAULT 1,
  display_order INT NOT NULL DEFAULT 0,
  term_years TINYINT UNSIGNED NOT NULL DEFAULT 2,
  area_id INT UNSIGNED NULL,
  area_voters_only TINYINT(1) NOT NULL DEFAULT 0,
  tie_rule VARCHAR(20) NOT NULL DEFAULT 'draw_lots',
  uncontested_mode VARCHAR(10) NOT NULL DEFAULT 'vote',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_pos_election (election_id, display_order),
  CONSTRAINT fk_pos_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_pos_area FOREIGN KEY (area_id) REFERENCES member_areas (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS position_seat_terms;
CREATE TABLE position_seat_terms (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_id INT UNSIGNED NOT NULL,
  rank_from TINYINT UNSIGNED NOT NULL,
  rank_to TINYINT UNSIGNED NOT NULL,
  term_years TINYINT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY ix_pst_pos (position_id),
  CONSTRAINT fk_pst_pos FOREIGN KEY (position_id) REFERENCES positions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS position_rules;
CREATE TABLE position_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  position_id INT UNSIGNED NOT NULL,
  rule_type VARCHAR(40) NOT NULL,
  rule_value VARCHAR(100) NOT NULL DEFAULT '',
  label VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_prule_pos (position_id),
  CONSTRAINT fk_prule_pos FOREIGN KEY (position_id) REFERENCES positions (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidates;
CREATE TABLE candidates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  election_id INT UNSIGNED NOT NULL,
  position_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  ballot_name VARCHAR(150) NOT NULL,
  nickname VARCHAR(40) NOT NULL DEFAULT '',
  photo_file VARCHAR(100) NULL,
  thumb_file VARCHAR(100) NULL,
  area_id INT UNSIGNED NULL,
  years_member TINYINT UNSIGNED NOT NULL DEFAULT 0,
  education VARCHAR(191) NOT NULL DEFAULT '',
  occupation VARCHAR(150) NOT NULL DEFAULT '',
  statement VARCHAR(500) NOT NULL DEFAULT '',
  status VARCHAR(15) NOT NULL DEFAULT 'pending',
  screening_reason TEXT NULL,
  screened_by INT UNSIGNED NULL,
  screened_at DATETIME NULL,
  ballot_order INT NOT NULL DEFAULT 0,
  filed_by_member TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cand_member (election_id, member_id),
  KEY ix_cand_pos (position_id, status, ballot_order),
  CONSTRAINT fk_cand_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_cand_pos FOREIGN KEY (position_id) REFERENCES positions (id) ON DELETE CASCADE,
  CONSTRAINT fk_cand_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidate_trainings;
CREATE TABLE candidate_trainings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  candidate_id INT UNSIGNED NOT NULL,
  title VARCHAR(191) NOT NULL,
  provider VARCHAR(150) NOT NULL DEFAULT '',
  year SMALLINT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_ct_cand (candidate_id),
  CONSTRAINT fk_ct_cand FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidate_positions_held;
CREATE TABLE candidate_positions_held (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  candidate_id INT UNSIGNED NOT NULL,
  position_title VARCHAR(150) NOT NULL,
  years VARCHAR(40) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_cph_cand (candidate_id),
  CONSTRAINT fk_cph_cand FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidate_other_qualifications;
CREATE TABLE candidate_other_qualifications (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  candidate_id INT UNSIGNED NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_coq_cand (candidate_id),
  CONSTRAINT fk_coq_cand FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidate_documents;
CREATE TABLE candidate_documents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  candidate_id INT UNSIGNED NOT NULL,
  doc_type VARCHAR(60) NOT NULL,
  file_name VARCHAR(100) NOT NULL,
  original_name VARCHAR(191) NOT NULL,
  mime VARCHAR(80) NOT NULL,
  uploaded_by INT UNSIGNED NULL,
  uploaded_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_cd_cand (candidate_id),
  CONSTRAINT fk_cd_cand FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS candidate_screening;
CREATE TABLE candidate_screening (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  candidate_id INT UNSIGNED NOT NULL,
  rule_id INT UNSIGNED NOT NULL,
  passed TINYINT(1) NULL,
  note VARCHAR(255) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_cs (candidate_id, rule_id),
  CONSTRAINT fk_cs_cand FOREIGN KEY (candidate_id) REFERENCES candidates (id) ON DELETE CASCADE,
  CONSTRAINT fk_cs_rule FOREIGN KEY (rule_id) REFERENCES position_rules (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS eligibility_rules;
CREATE TABLE eligibility_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  rule_type VARCHAR(40) NOT NULL,
  rule_value VARCHAR(100) NOT NULL DEFAULT '',
  label VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_er_election (election_id),
  CONSTRAINT fk_er_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS voter_roll;
CREATE TABLE voter_roll (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  eligible TINYINT(1) NOT NULL DEFAULT 0,
  reason VARCHAR(255) NOT NULL DEFAULT '',
  area_id INT UNSIGNED NULL,
  override_by INT UNSIGNED NULL,
  override_reason TEXT NULL,
  override_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roll (election_id, member_id),
  CONSTRAINT fk_roll_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_roll_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS voter_status;
CREATE TABLE voter_status (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  has_voted TINYINT(1) NOT NULL DEFAULT 0,
  channel VARCHAR(10) NULL,
  voted_on DATE NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_vstatus (election_id, member_id),
  KEY ix_vstatus_voted (election_id, has_voted, channel),
  CONSTRAINT fk_vs_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_vs_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS voter_credentials;
CREATE TABLE voter_credentials (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  cred_type ENUM('pin','link') NOT NULL,
  secret_hash CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  used TINYINT(1) NOT NULL DEFAULT 0,
  revoked TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cred_hash (secret_hash),
  KEY ix_cred_member (election_id, member_id, cred_type),
  CONSTRAINT fk_cred_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_cred_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS otp_codes;
CREATE TABLE otp_codes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  channel VARCHAR(10) NOT NULL,
  sent_to VARCHAR(80) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  expires_at DATETIME NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  used_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_otp_member (member_id, created_at),
  CONSTRAINT fk_otp_member FOREIGN KEY (member_id) REFERENCES members (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS kiosks;
CREATE TABLE kiosks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(150) NOT NULL DEFAULT '',
  device_key_hash CHAR(64) NULL,
  reg_code_hash CHAR(64) NULL,
  reg_expires_at DATETIME NULL,
  registered_at DATETIME NULL,
  last_seen_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY ix_kiosk_coop (coop_id),
  CONSTRAINT fk_kiosk_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS kiosk_passes;
CREATE TABLE kiosk_passes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  code_hash CHAR(64) NOT NULL,
  issued_by INT UNSIGNED NOT NULL,
  issued_at DATETIME NULL,
  expires_at DATETIME NULL,
  status VARCHAR(12) NOT NULL DEFAULT 'issued',
  kiosk_id INT UNSIGNED NULL,
  started_at DATETIME NULL,
  used_on DATE NULL,
  assisted TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY ix_pass_code (code_hash),
  KEY ix_pass_member (election_id, member_id, status),
  CONSTRAINT fk_pass_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_pass_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS assisted_votes;
CREATE TABLE assisted_votes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  member_id INT UNSIGNED NOT NULL,
  assistor_name VARCHAR(150) NOT NULL,
  assistor_key VARCHAR(150) NOT NULL,
  assistor_type VARCHAR(12) NOT NULL,
  relationship VARCHAR(60) NOT NULL DEFAULT '',
  recorded_by INT UNSIGNED NOT NULL,
  recorded_on DATE NOT NULL,
  PRIMARY KEY (id),
  KEY ix_av_assistor (election_id, assistor_key),
  CONSTRAINT fk_av_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE,
  CONSTRAINT fk_av_member FOREIGN KEY (member_id) REFERENCES members (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS kiosk_help;
CREATE TABLE kiosk_help (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kiosk_id INT UNSIGNED NOT NULL,
  election_id INT UNSIGNED NULL,
  requested_at DATETIME NOT NULL,
  resolved_at DATETIME NULL,
  resolved_by INT UNSIGNED NULL,
  PRIMARY KEY (id),
  KEY ix_help_open (kiosk_id, resolved_at),
  CONSTRAINT fk_help_kiosk FOREIGN KEY (kiosk_id) REFERENCES kiosks (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS election_keys;
CREATE TABLE election_keys (
  election_id INT UNSIGNED NOT NULL,
  public_key VARCHAR(64) NOT NULL,
  threshold TINYINT UNSIGNED NOT NULL,
  share_count TINYINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL,
  created_by INT UNSIGNED NULL,
  destroyed_at DATETIME NULL,
  PRIMARY KEY (election_id),
  CONSTRAINT fk_ekey_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS key_shares;
CREATE TABLE key_shares (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  holder_name VARCHAR(150) NOT NULL DEFAULT '',
  share_x TINYINT UNSIGNED NOT NULL,
  sealed_share TEXT NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_share (election_id, user_id),
  CONSTRAINT fk_share_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ballot box: append-only, no link to members, no time, no device.
DROP TABLE IF EXISTS ballots;
CREATE TABLE ballots (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  ballot_uid CHAR(32) NOT NULL,
  ciphertext TEXT NOT NULL,
  tracking_hash CHAR(64) NOT NULL,
  prev_hash CHAR(64) NOT NULL,
  chain_hash CHAR(64) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ballot_uid (ballot_uid),
  UNIQUE KEY uq_ballot_tracking (tracking_hash),
  KEY ix_ballot_election (election_id),
  CONSTRAINT fk_ballot_election FOREIGN KEY (election_id) REFERENCES elections (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS turnout_hourly;
CREATE TABLE turnout_hourly (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  hour_start DATETIME NOT NULL,
  channel VARCHAR(10) NOT NULL,
  votes INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_th (election_id, hour_start, channel),
  CONSTRAINT fk_th_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS tracking_codes_published;
CREATE TABLE tracking_codes_published (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  tracking_hash CHAR(64) NOT NULL,
  published_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tcp (election_id, tracking_hash),
  CONSTRAINT fk_tcp_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS tallies;
CREATE TABLE tallies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  position_id INT UNSIGNED NOT NULL,
  candidate_id INT UNSIGNED NOT NULL,
  channel VARCHAR(10) NOT NULL,
  kiosk_id INT UNSIGNED NOT NULL DEFAULT 0,
  votes INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tally (election_id, candidate_id, channel, kiosk_id),
  KEY ix_tally_pos (election_id, position_id),
  CONSTRAINT fk_tally_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS ballot_counts;
CREATE TABLE ballot_counts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  channel VARCHAR(10) NOT NULL,
  kiosk_id INT UNSIGNED NOT NULL DEFAULT 0,
  ballots INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bc (election_id, channel, kiosk_id),
  CONSTRAINT fk_bc_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS tie_breaks;
CREATE TABLE tie_breaks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  position_id INT UNSIGNED NOT NULL,
  boundary_rank TINYINT UNSIGNED NOT NULL,
  candidate_ids VARCHAR(255) NOT NULL,
  method VARCHAR(20) NOT NULL DEFAULT '',
  result_order VARCHAR(255) NULL,
  witnesses TEXT NULL,
  recorded_by INT UNSIGNED NULL,
  recorded_at DATETIME NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'pending',
  PRIMARY KEY (id),
  KEY ix_tb_election (election_id, position_id),
  CONSTRAINT fk_tb_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS proclamations;
CREATE TABLE proclamations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  position_id INT UNSIGNED NOT NULL,
  candidate_id INT UNSIGNED NOT NULL,
  final_rank TINYINT UNSIGNED NOT NULL,
  votes INT UNSIGNED NOT NULL DEFAULT 0,
  term_years TINYINT UNSIGNED NOT NULL,
  unopposed TINYINT(1) NOT NULL DEFAULT 0,
  proclaimed_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_procl (election_id, candidate_id),
  CONSTRAINT fk_procl_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS incidents;
CREATE TABLE incidents (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  election_id INT UNSIGNED NULL,
  incident_type VARCHAR(12) NOT NULL DEFAULT 'incident',
  reported_by_name VARCHAR(150) NOT NULL DEFAULT '',
  description TEXT NOT NULL,
  recorded_by INT UNSIGNED NOT NULL,
  recorded_name VARCHAR(150) NOT NULL DEFAULT '',
  recorded_at DATETIME NOT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'open',
  resolution TEXT NULL,
  resolved_by INT UNSIGNED NULL,
  resolved_name VARCHAR(150) NOT NULL DEFAULT '',
  resolved_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_inc (coop_id, election_id),
  CONSTRAINT fk_inc_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS notices;
CREATE TABLE notices (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  code VARCHAR(40) NOT NULL,
  channel VARCHAR(10) NOT NULL,
  subject VARCHAR(191) NOT NULL DEFAULT '',
  body TEXT NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_notice (coop_id, code, channel),
  CONSTRAINT fk_notice_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS notice_log;
CREATE TABLE notice_log (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  election_id INT UNSIGNED NULL,
  notice_code VARCHAR(40) NOT NULL,
  channel VARCHAR(10) NOT NULL,
  member_id INT UNSIGNED NULL,
  recipient VARCHAR(191) NOT NULL,
  subject VARCHAR(191) NOT NULL DEFAULT '',
  body TEXT NULL,
  status VARCHAR(10) NOT NULL DEFAULT 'queued',
  error VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  PRIMARY KEY (id),
  KEY ix_nl_status (coop_id, status),
  CONSTRAINT fk_nl_coop FOREIGN KEY (coop_id) REFERENCES cooperatives (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS translations;
CREATE TABLE translations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NOT NULL,
  lang VARCHAR(10) NOT NULL,
  tkey VARCHAR(100) NOT NULL,
  ttext TEXT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tr (coop_id, lang, tkey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS file_manifest;
CREATE TABLE file_manifest (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  election_id INT UNSIGNED NOT NULL,
  path VARCHAR(191) NOT NULL,
  sha256 CHAR(64) NOT NULL,
  created_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_fm (election_id, path),
  CONSTRAINT fk_fm_election FOREIGN KEY (election_id) REFERENCES elections (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Audit trail: append-only, each row chained to the one before it.
DROP TABLE IF EXISTS audit_log;
CREATE TABLE audit_log (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  coop_id INT UNSIGNED NULL,
  election_id INT UNSIGNED NULL,
  user_id INT UNSIGNED NULL,
  username VARCHAR(60) NOT NULL DEFAULT '',
  member_id INT UNSIGNED NULL,
  role VARCHAR(40) NOT NULL DEFAULT '',
  action VARCHAR(60) NOT NULL,
  details TEXT NULL,
  ip VARCHAR(45) NOT NULL DEFAULT '',
  flagged TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  prev_hash CHAR(64) NOT NULL,
  row_hash CHAR(64) NOT NULL,
  PRIMARY KEY (id),
  KEY ix_audit_action (coop_id, action),
  KEY ix_audit_flag (election_id, flagged)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS audit_head;
CREATE TABLE audit_head (
  id TINYINT UNSIGNED NOT NULL,
  head CHAR(64) NOT NULL,
  updated_at DATETIME NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- Append-only guards. MySQL 5.5 supports SIGNAL inside triggers.
DROP TRIGGER IF EXISTS trg_ballots_no_update;
CREATE TRIGGER trg_ballots_no_update BEFORE UPDATE ON ballots FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ballots are append-only';
DROP TRIGGER IF EXISTS trg_ballots_no_delete;
CREATE TRIGGER trg_ballots_no_delete BEFORE DELETE ON ballots FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ballots are append-only';
DROP TRIGGER IF EXISTS trg_audit_no_update;
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log is append-only';
DROP TRIGGER IF EXISTS trg_audit_no_delete;
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON audit_log FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Audit log is append-only';

-- ------------------------------------------------------------
-- Starting data: cooperative profile and empty audit chain.
-- Edit the profile in Setup > Cooperative profile after the first sign-in.
-- ------------------------------------------------------------
INSERT INTO cooperatives (id, code, name, short_name, address, cda_reg_no, logo_file, color_primary, color_accent, contact_email, contact_phone, privacy_notice, is_active, created_at, updated_at) VALUES
(1, 'coop', 'My Cooperative', 'My Coop', '', '', NULL, '#1f6f5c', '#c8892b', '', '',
'The Cooperative uses your member number, name, birth date, contact details, area and membership standing only to confirm that you may vote in this election, to send you election notices and one-time codes, and to keep the list of members who have voted. Your ballot choices are encrypted when you cast them and are never linked to your name. Only the Election Committee and authorized staff can see voter records. Voting credentials and one-time codes are deleted when the election is archived; other election records are kept as required by the by-laws and CDA rules. For questions about your personal data, contact the Election Committee. (Data Privacy Act of 2012, Republic Act 10173)',
1, '2026-12-20 00:00:00', NULL);

INSERT INTO settings (coop_id, skey, svalue, updated_at) VALUES
(1, 'languages', 'en,fil', '2026-12-20 00:00:00'),
(1, 'language_names', 'en=English,fil=Filipino,ceb=Cebuano', '2026-12-20 00:00:00');

INSERT INTO audit_head (id, head, updated_at) VALUES (1, '0000000000000000000000000000000000000000000000000000000000000000', '2026-12-20 00:00:00');
