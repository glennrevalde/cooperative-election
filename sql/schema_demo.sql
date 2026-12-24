-- ------------------------------------------------------------
-- Cooperative Election System
-- Election database with sample data (ces_demo)
-- Sample cooperative, 60 members, an election with voting open, candidates, kiosks and some votes.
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

-- Sample data
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

INSERT INTO `audit_head` (`id`, `head`, `updated_at`) VALUES
(1, '633e895b8dafb2a2c930df7dc904e1219b66051cc24a4855fc354a6fe94fa74a', '2026-12-21 00:14:40');

INSERT INTO `audit_log` (`id`, `coop_id`, `election_id`, `user_id`, `username`, `member_id`, `role`, `action`, `details`, `ip`, `flagged`, `created_at`, `prev_hash`, `row_hash`) VALUES
(1, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'status_change', '{\"from\":\"draft\",\"to\":\"filing\"}', '', 0, '2026-12-21 00:14:40', '0000000000000000000000000000000000000000000000000000000000000000', '3d3611e093b1bb480cb8f44c90b3cb4dabea5fe648c034266fe5f88db18d15f1'),
(2, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'status_change', '{\"from\":\"filing\",\"to\":\"screening\"}', '', 0, '2026-12-21 00:14:40', '3d3611e093b1bb480cb8f44c90b3cb4dabea5fe648c034266fe5f88db18d15f1', 'de1c20b96251ce8ebfb570d68896f13f5c9dda4c51ec1d1f5b5e895923ca07ef'),
(3, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'status_change', '{\"from\":\"screening\",\"to\":\"list_frozen\"}', '', 0, '2026-12-21 00:14:40', 'de1c20b96251ce8ebfb570d68896f13f5c9dda4c51ec1d1f5b5e895923ca07ef', '94c728593f7c27ba35f6d2f624785d0b53920f3979d4ceb54203d83fe16cd9ec'),
(4, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'config_change', '{\"what\":\"election keys created\",\"threshold\":2,\"shares\":3}', '', 0, '2026-12-21 00:14:40', '94c728593f7c27ba35f6d2f624785d0b53920f3979d4ceb54203d83fe16cd9ec', '40f4a75b73442263fe3c166c070e1d24eb598b25a13b31d80def56e7c5a94637'),
(5, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'status_change', '{\"from\":\"list_frozen\",\"to\":\"ballot_locked\"}', '', 0, '2026-12-21 00:14:40', '40f4a75b73442263fe3c166c070e1d24eb598b25a13b31d80def56e7c5a94637', 'ba3b3de2ec4339d97c094dbd7beba16922e93db9a9b23e8a806ac1a7383a1166'),
(6, 1, 1, 3, 'chair', NULL, 'elecom_chair', 'status_change', '{\"from\":\"ballot_locked\",\"to\":\"open\"}', '', 0, '2026-12-21 00:14:40', 'ba3b3de2ec4339d97c094dbd7beba16922e93db9a9b23e8a806ac1a7383a1166', '442b7e58ad31fa897b60c4692a71b3288cb8dd666e6f4ec99d0cd096f9960184'),
(7, 1, 1, 3, 'chair', 6, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '442b7e58ad31fa897b60c4692a71b3288cb8dd666e6f4ec99d0cd096f9960184', '29619d20782c7e157dca5f878638c627b2f257082d4b642488225b25ef652a2f'),
(8, 1, 1, 3, 'chair', 7, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '29619d20782c7e157dca5f878638c627b2f257082d4b642488225b25ef652a2f', '29e3bf514de1227d3ebf61584d5f96081701cdbe4dd936725cb9eac8e1dfd013'),
(9, 1, 1, 3, 'chair', 8, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '29e3bf514de1227d3ebf61584d5f96081701cdbe4dd936725cb9eac8e1dfd013', 'aad9060a380f4cdf1021a61a42cd6aa0ff809415715249f203f54d3b442ae26d'),
(10, 1, 1, 3, 'chair', 9, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', 'aad9060a380f4cdf1021a61a42cd6aa0ff809415715249f203f54d3b442ae26d', '0e68996b6c7e4286f631705e71d7fdfb0339dd0e2198212825b0b50e69cf8cbb'),
(11, 1, 1, 3, 'chair', 10, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '0e68996b6c7e4286f631705e71d7fdfb0339dd0e2198212825b0b50e69cf8cbb', '2043650f4e1f81ff21443cc06d175917cccd9e0c4ba29d2c38d07b33494f068a'),
(12, 1, 1, 3, 'chair', 11, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '2043650f4e1f81ff21443cc06d175917cccd9e0c4ba29d2c38d07b33494f068a', '17ff35f575dcae75c94fbdf812c1aad84ffbb25baa0d7209b40817687a8a478f'),
(13, 1, 1, 3, 'chair', 12, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '17ff35f575dcae75c94fbdf812c1aad84ffbb25baa0d7209b40817687a8a478f', 'aa8afc04403aa2f352d88875594df20d4d8b2607772ae76147f526d145c688fc'),
(14, 1, 1, 3, 'chair', 13, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', 'aa8afc04403aa2f352d88875594df20d4d8b2607772ae76147f526d145c688fc', '97c06b2bf2c823f07e95d69d81f6178121fc1de5d10f66adee68933b0399d28b'),
(15, 1, 1, 3, 'chair', 14, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '97c06b2bf2c823f07e95d69d81f6178121fc1de5d10f66adee68933b0399d28b', '950d5f989bb7eb31905ac71733ff685004e74b78b34f19a8b53a4daea170f4b2'),
(16, 1, 1, 3, 'chair', 15, 'member', 'vote_cast', '{\"channel\":\"online\"}', '', 0, '2026-12-21 00:00:00', '950d5f989bb7eb31905ac71733ff685004e74b78b34f19a8b53a4daea170f4b2', 'b71034f2ade8b9ef844e93198471767eeae292288e177cf511062079d2620d48'),
(17, 1, 1, 3, 'chair', 16, 'member', 'vote_cast', '{\"channel\":\"kiosk\"}', '', 0, '2026-12-21 00:00:00', 'b71034f2ade8b9ef844e93198471767eeae292288e177cf511062079d2620d48', 'df820120ab806bbd150f28992b363ccc50a553c76f6128e8ad8ad9968048d873'),
(18, 1, 1, 3, 'chair', 17, 'member', 'vote_cast', '{\"channel\":\"kiosk\"}', '', 0, '2026-12-21 00:00:00', 'df820120ab806bbd150f28992b363ccc50a553c76f6128e8ad8ad9968048d873', 'c6c9fd4b1b84b037f15d5708ced9a23ea3bde03f5c9d2d21bacb09b2fee9d923'),
(19, 1, 1, 3, 'chair', 18, 'member', 'vote_cast', '{\"channel\":\"kiosk\"}', '', 0, '2026-12-21 00:00:00', 'c6c9fd4b1b84b037f15d5708ced9a23ea3bde03f5c9d2d21bacb09b2fee9d923', 'c3e5ca667072abd278cca706f809601fff598e34a45db392fbc63719b2baabe1'),
(20, 1, 1, 3, 'chair', 19, 'member', 'vote_cast', '{\"channel\":\"kiosk\"}', '', 0, '2026-12-21 00:00:00', 'c3e5ca667072abd278cca706f809601fff598e34a45db392fbc63719b2baabe1', '4a1c881f8bae658f79aeadada07faee5ee05a53e4a74f66a02c9c846411942e0'),
(21, 1, 1, 3, 'chair', 20, 'member', 'vote_cast', '{\"channel\":\"kiosk\"}', '', 0, '2026-12-21 00:00:00', '4a1c881f8bae658f79aeadada07faee5ee05a53e4a74f66a02c9c846411942e0', '633e895b8dafb2a2c930df7dc904e1219b66051cc24a4855fc354a6fe94fa74a');

INSERT INTO `ballots` (`id`, `election_id`, `ballot_uid`, `ciphertext`, `tracking_hash`, `prev_hash`, `chain_hash`) VALUES
(1, 1, '19ba4cd596d9681485f986f7964397b4', '3+AAnXlB7mOZgEePLeDSBJJ+bT9jTLl0edIrmzqzsWB4OQl+lHPjKG9LhzEbC2BkUe7EZyXlVDqJXt4PuFHXpATgxLgP19G4w2A+B3RsyWSq8xCAGuJ2XkttP3MliRucl2afZyCS25s1va+HItzqyippxFLCeLKF52y384HwILFrWVBtvcd5vD+MWrqjY+ClpHtirqqqRNIgvGX0mc+L0WcrunRPooTlXsKpb9HdEKhr5n5lPcH5SH9jav0uqiASBt5Qa0avLOvJx6o7P8miQ995YtY01WCFXl9YmzI1ffcSRzrnyEAPhO4LCqw21Nt2C/wudd66NuLrmK4VhVnQUrv4YqhXosGUMPW5KCkxdOuuPdPr5fwcgkjTyZ0qX0YvAatIP24e961LDvnK3fBn9gFcctGg6kBa/A2YhOqcpRTwFFJt0ZNOmNGq796gODFCLvtczUE4cxeEAqa+zPFNtVk3b2Y8FNkV2nmFK2dvcWvJO0QezimLjmplgFWC5zxics8Rhqk5EzSUd336fSoJCItMgzmB12NtZW9s+4XP8jDGIDxYR+/BNVlrdkPhuBGyPOqtw2Cqry8Sh3exMmj8F5Dv0OCJeonsDsisH/tqa9BsbIBdu4D7ks5ad4GUiJSdY3G4iG+zB2L+suBV6V1LyXo5FJUWTDtxtwokKVnid7XHmOcd06hPn3QmCaF6R1GxVBnwT/WKnXOXtXksWctXKYwLtKJxDMJ1FvnXpHNXrI8=', 'cead6310ec4045bb6ccfbf3ae4df01462c589998a190a57ab93ace01ac4709f6', '5ff1c8bad7680ad332383c00264041acb1ae7b7624fd4cf6deaacd09de2e154c', '204dbbb8f80ea9ac86de6dbbb0b7780f6031231bbf48c564a838284856d02580'),
(2, 1, '9f93d7449b849ecd0d60d4486b2b37bd', 'tcSJkzhRhhF7uD0u9LPOYno8NV0pT6Qtz9hz0ps0VgNMgIT6WthUsHttIhXYQzqfuTSOA7/zys4idqmK92oqsVxMMvw+5uyPaWpilPdgw5aSYfeiX/HeAejIluE0Jy7ZbG9YzbRN2VcMbYNW58kq9YKWDCTGSj/GRNMz11bqHf7fDz+UO/SocW3BsCQiGF8EiLkJzqGJsO/b6kTwAs1In5M5OoPJwmOzPCIW0L+y+f0wmWb1ZKkc89DOVJP4IynoVAFBg1NvvgNomTOPCg4Eg539ANjokm5Bjmf9UROr4jwmWCMMCtCDqpB/l3ml3bjPiDnIcPUrJlgDpE556CdBEKTzLnG5wH4qOFcH1xBmdksk3250dneUr2ItSleIW3dWxXzAjR4ubIG4gbbyBUc2tulbv5/EpFQMUXkhUEz31SqWSASn5G9pVF1dMpvhI07IiQCVbY7NCw/M6n1v0qxennzwGGEkv6JihdBlThOVUNBb4RP0J6dLvry4QJ6MJurhDxBMs79/kud/5VYjZTGje7X/4uVL+Pg6htp7UN6FxEG08peJsuccvebINOKhXKIvPODpxbHUH2X670jlSfySApDc0fhlYEeZN/4o3My8PLJfuWZDzaMRsVFKBT/kJ6ywn5fRdN6M0XEilqq6ocmaGUSyaBEstOZqNgBff/QfD1X7g0Ru6R+8akTk8vrxwqFKpjzs6qQ5QIUETEE5sZqz9KHPP8fc0EEM8zIucVSi65E=', '967d0c5641b814808c7ddd3f56882d2579de720c5129e6d7001b5958f18b6ec9', '204dbbb8f80ea9ac86de6dbbb0b7780f6031231bbf48c564a838284856d02580', '71daf31dd41af17a0bf1de6e8dc9dd80bd3c25e7e3a9a8510c3fd38672679a6a'),
(3, 1, '2da46f79ac7405acf4c25cc412f2f473', '6OWG5tC81PMJDZeTsfFhDnVsgbgqnTO23G0D1iNJd1wMAKywH3apbFMvIx/E5JuvFmDqgNg0lM6UVwKHUFv1OwVOx9IzrSIn0HshgK5XBCXfm6+kQIA1SEueXhmPy1G9mPVSXsDxE9E5vC973UuSyIj2QeWkXc6iOwfvGZhXW9bLsxItKzzWoLkYcYiMMHUjIO+i9We/YB7X8S/FGb4vFjk6x3/hOQKvqy5k5enlehV4A9zLZ4WDeWIOrBpKBCs7SlrEJcQ0PBupJ+w27w4T0XdM/G0+03zM7fEeNcfpydo6JBJkORGi4A+TtNY3icTrL2l8qw+7nlw8goaD3wcrrrT1FFVixes+HCZUlUHhdBrd10LBRT6nah+r1HHqWLl6FbA2An03kdG5lyaQ7Kp2X4VzIQKt0K6poVDVtJ3f9djNO6eWogbPdmmrZ1wFjflFDmEuXuIoWK/KjnbNjNU17BlSf0ovvB8HcwN/xjnpQVcIU0kW/UOXWWFA85XhszVtwNH7KOIIASduOiu85AHvZfDDKrdCMld7U0zcm4D2Y89QuZJh1387Ifz8oR+onWHdiESO64Xym5eWe0uFJ1dKgb3CjnIQVyddVbiT9ZQsIJl4RQOJw/VLh5XVn8+t/9wp9P2Ob+2HQbA6UdGtd3mAJKm0znmnlriiUf+ES71Bc5/3mJkVfFuj/xHlM1qB/mgRpCU77LBSGZRKYaAqzXbCfKfOG44LEYd91aO6wo1zYs8=', '8090853afed2a4789803e07b75f27097e5dd443d191a7b6b18cb7006b71a6854', '71daf31dd41af17a0bf1de6e8dc9dd80bd3c25e7e3a9a8510c3fd38672679a6a', '960e3c53ac992800add3212e45d6eecc40a37fbe80e5bb60b530b010c7ed5072'),
(4, 1, 'adb340fc6f72be7a72369bf8a9b37fe6', 'Gk4/c3TmrrXsfzygiibNmADCpdQNJTKielbMd6EnK0sr3mdIvung6QOYEukx7+la7r5gA5yMYnba7E6JT1AzFxBc4G8JLe2Fn/vYii0CKCBDtS3P9YFxS1Dyj9N8Vu1rcrpDsMx5M22gejoDHhuuIpdRYK++MA8sl7I03aZQFHViNavwpGeKoNwnH2ACJkV7slgikf3y1nL4C/BI+nW8qSKzt2TQC5N7XDBd9OYUw/KLBMAcgI+xBCZOl7k9k9fDVr1Y8D807AlyXbKEaRYXD4OEAKuVTsfc1GWX+8DTS5uYtCKgl2R44492ICw4sYIQtEAa3kTo/TFsEpmRkiu+ODQmG5TMEA/QqTilaKAwUah8Cr55DbGCVaSMai6PCWnjsgq5otDtQVAJcd4U2Ae8bhf5fVq0pb7cTs61g0fThRW4jHm72BRUxiyn+VySs3Uje/+Ev4m0YV3RflBluHekhdgEY4GdCDPwhJQORzKVnYQGsoNJAgxibJ4kFDZdAz5jWGwOAiae0lxaRwFJ/VynimTE1HJrxsxVUvGOEEABX99w2+OTTsxPAD4m5pRKaCmEEzLl8q4dMPR47uP4upGHEl+16Y49WqwpA1sFVSEG5i5/fmVIfc5wtRVDCtyjQA6vkayUaKViCtznmEmRMu78xkQWhJTeI/Um8xmUirz6X5QPtpDeaPtZ9FKVpVjFU+nQaXAO0s/qlkWYX/oMkiKP7wLMQpe3lJExiga5/J0RxgA=', '9ad100031ac9057688bd4c9c94ce925e878f9ec20ff2b8ad952176f4644db6c9', '960e3c53ac992800add3212e45d6eecc40a37fbe80e5bb60b530b010c7ed5072', '5ee0433de3c325208280d394579f6e1c7db222455fab5601eb2269691f64b7ed'),
(5, 1, '35b5276e3c9b8b80f7657831cc765e8f', 'KaksWPjroIwN+AOd6p9utcfCo5jIi3cH22BxTBFAKWOYxLX9AvKjbHaHzxwZEKIFz42seV9LPPcMGboFyv+zp/apvpziVeKeuYKcamtMsQiEALYRDPwGO+5jtu4JAsAyC1kDvcfdp+wn84x0NhCqaB3hi2iUxzyOlbR4DNv9t0COi0+m7gIqdrKBMllpeoHe9LHSY65xzz17FdeDzhKNZ+N5R5srRwYxcH2F+tzuS1qvLqotTkpscttMPBg9c1k/n62dmGqVADFQjH2lFjG6XYwAQmkPkdL32/HNLeebD2YwAv/odQdf+VJvxL3A0zlKKIs6dZas/3tSZL/fUOfc8K7fGCOAyQV7n6p+yY/bwvAvjEPJyHQUhkhrlEF+NaqF+17rvxClQ6ah92j4r3kMgrWq6PMLGIsUcOkZd/M6snZYqvHVuj8+eF0sKa3SYScrpGnI6UkVrcJcWCJev0HeQyk1qruqvLCCOaizsPamb00K8+sMQHifm8JY71LkoO0O33QnBrCFMd40NmQScfzYWljpAYDV/nJyOGwglaCuHumUYYrrifnS1FYdHh4eNdSWuS7bLFmC6OfkkyEVPm5RisNFGhAL4G1Jyj3s0gyGRRMC+L6NgIrloAz7Jrd7ytf3zBQiglE0l3hCQys80BvuMBXKrY8xV3bOPDrPmr/lY8txZnmKwpUT92xlRvyAZFXwlK6ExvXu8sOWSkKeIOquVrbWIJXuFR2GE5FrjoZFdwg=', 'fdd9064f522f131cae12220386b56ff9836aceab9617aeb3f9ed282a212e19f0', '5ee0433de3c325208280d394579f6e1c7db222455fab5601eb2269691f64b7ed', '02a5016bc48365f462837c3c9a068cbb6e367518f5dcffd7eb3c18d699c01935'),
(6, 1, 'f2aa5bee3ec58380a8ce176c12586af0', 'hQWNXVZtIRLggZ70+MK8vBquwzuoEuUzIVmIcL8NBUue/ifKtAznJ1FbqYUtdppEP1jYsVRq2/GY2MgSZPas+M/J158iVSvbF3d2McUK0Zxzb3KxhYU9Zng8zQH45unDLzGarCffshyFRoXC05Dy2sfNE7PRyVkJKR5358UY2pc1I/V4Inkwcvuqt3DFcbUEoFH0Z9eFFAGjb2ZtWJ6svJBaoy3nIs4Xhuu1W0mgT2NPVCQmoKeT3NO5H6IE4xg4Sx+h0q+jph/F1i6AUOj4oedP1e5iMyhSQ7KbtCMHTworerPEWg4JJ5zSVn/HP1PAwlV2EifLnO00IaP7jc3mXkkH0I3eg5FQb8ZRBX8/uVbvuRkmzSN2bszghZKZ0SRvIgp3sst6RlU49wK8vhhXgkb+JhtSby7qP0DAWgCevRUrPBUUG9QpyeBkrpdzkeJcqxHyXRw9JTFuxzEcCDKjQ2jtFFIFj3JaAnMBsp19h5gxpbNqrFZPkJP/abjCvKm29y9ttCuIjCnvrV3wFPkwdHDeZ3/uCmKnT5QTEmnu/uCmSmtT2VkAHVfNYoRB0nX4o6ftqUBSXx9WC1xCYFwz0cdyUq5E9UEnoQ+c/mJ+u2vwffWCwjBodh5OA9ZFGaoQQceEAUNJYiNNOw0KppLSs3ngZ4n52JNhhLCEZr4mqxFy2yxTbRrwaHLxSfeICSCw0SAO27HVgNQ3IihUWQ6n1G73wMp2orCa/rZ3ql2HA14=', '3ac6a4f508b52bcc45cddc195212d0dc718041814d2e0cc4ebc7aa4857d546a7', '02a5016bc48365f462837c3c9a068cbb6e367518f5dcffd7eb3c18d699c01935', '7cb1da537479c18e624e7c43e3b863e04deaf40817f69c8d8eac966d48fa0b84'),
(7, 1, 'e546e29ace782f544d47529f5805bbf6', 'dTnl80fk/H5XGNNG5jKhsNt1S4pJkHijGt8oZjjB7nuHdgcsjpE1V5Q9NQ1mbHpKC3WsZsHi3+ouldGayPo8nHmTK+6HfQEDQ3Fc/Vb2dCWm0VPgNEwGDJoc/vgh4JWsvbVWjFXN6KXpXOAseiH+XA7t7fDe35eccGxN1x6FiutXAKQYBEBTEw0Vachw6gAUjfeebF/1sKMoXasNfkcHsRUECEyVYuDyU94LncktR4ASa6DF48YepZEl+ysIyxgbc4Qu8NxxCL6Xb5qcFsXhZlZBbiqkCftmkF9VmZ0IMFPbkvqLyDM+SqxsUyH8uuCGotHgjd/NJvuB+yoDWExZhVFxbdtE+XGlIkkQAen+4dK5IQj3KTHjAkSUdfoDF+VnqhQC3dC6B5nzwklpkzrSlUZFTc5gHUeSumFuYrLtEh1LPmqCXQ2JagpVKVaAQnqx+BBHg3yj50Tu/YNpAHYiZc0h6zXCM707i3Rnp2qb/Zea26BRc98yZAoK1kddzpvSgyQo/7E2GkFoWlxtVMkaUNbJvvdYcg5gJDUpHU9OEkGbXL4Qsd8XMkPxFdEg+GQBtvdFBbahOrW2DQVl6gc2Oj9Ju6ov4PiW3SJDQu+GJRVH780PhsNCtYVxs8RrBBX57pecttQrZRpzUYKzBPyG7omL5K1wcTF7bf4TJJaHsaCnSrkVq/g6U1jedD3JHrVXMQtt0FaCiSmdImws/5e4j4sUjZ1DKBXFjUpCOoRB194=', '3e7d44d63087ae75db32434ada1cd05fab5644bec62e8f9434d48d2f6de542de', '7cb1da537479c18e624e7c43e3b863e04deaf40817f69c8d8eac966d48fa0b84', '3ccb8b8948ce27232febe5c98747f2b4b55a01ebe368f695b307e6c5e6d76a6f'),
(8, 1, '99c58b8b0576a65d557e129375137eb1', 'Cb8+n6nfZIT/4MkOxd0KX3hyJQ0SdFYntpCSWRUGpBG+9B8tKj8Krh49TDrofFTlEYgq9YRDJB0Pxj8u1uESTHUOXWbgh5+KmXGuUjUsAAYVJPRdXqQi/FtgaoO7MMmZgqp6sjr7zgZkke65sezK45L2P9+faR4PvOgvftZO0Su7DdWZpcjV+wrUsHaxzEnCd06l0zV9KogUjcU0RWokMDmOlkvTVp4XIz5TjtoJjXxbDEltyOj1QTkX3vc00Sd18wATTefucxZHU/hoIpPl9241/PQSke7yokoIOUQWudGBRGVDiS6WL/GroU0NWBp3CtGCgsr/yERd2FWlYImflvPilTq7TWSfdosLMzWx8BsglxikYHH6IJtSbPrb9W3EcHIzbyGazvPY6mbni7doKFQ5456VxYAzk5MbbVax/EIApJAGgQk1TuBHQdmgqqIQO3oNg4m3G7FSo+7ZU7LW6E/FyJlUfb+vUlBpPqSpVXD04/ShgClCdtcYorGIlgqwTRtJ2bq7PR/XPS7cH0dTS926o0w00iQUGGOvGbnVsnXHqBqQilWj2aNaAhxeob2fNY7tlylIfhpVW3WwkC5PQaI36y5vaLaVn2ckmhzQcAdDTsHMro+TyfONTgD527Mz1ai+QTLCwGd1SmIvQJyT8KQ69fHXbjpR/5xcqehjV3ggWxH+NaUccwGUz38WIUGBlg2o01jY9/EDYsQ7Q0WKvunXF23rT3pjRC4lGe8kcyo=', '6f4bf4d9ed89cb2c7e84f90a0f1a5d8c37a94cf3ffeabc084662d22c6ff19f07', '3ccb8b8948ce27232febe5c98747f2b4b55a01ebe368f695b307e6c5e6d76a6f', '1ef7b335d3533b673dbe7d9254ec7b1050d9e28f2522da5fb67b8954e5ceef2b'),
(9, 1, 'cbea3dafde069e1c571fb76f63c9e125', 'c/dxqamS5KyJXqzY3t/ZcjYrS+pEyWCe9TzC1yDNxQzW13xTHy+MMo6TvoQnhUegyUeebnlv0615fUj3r/qwJqVifbIKvOBe5njAx/Xn/td+9XBTMC7Rd0Hg5eJ1EPTblVWUBqcNh/WACFBzk4jy9mOuxi1uoedVXum6oQ5YbAcJOjcl4VrQdw/iiIDdyvjDlR+thXaUk1CMvmhaA5h3rKO/HoBI6WvU0Nu2ToyKeWDc5BbdGVmcMotb+N6yAPLR5IySmPh4yKLwID1K2UTGwRfNm/WzLw5gf1ES3NMl+NYM/n5bKgFPUJQktcvVEtcg4WK/a/2mvmtT1TymwrQ7Ja8Hk2A3Gb/PMXl3PDPnDmo5TWslfsX89m3c9nwIuPyfP+jqVhyB/LRPGXSkk00FlumrP7G0v82UENpZMAqjlBkkKWfNnKVSM6gAqSWCda42WYh2zCkqb/kVTi5q3piVItTuwryXJuxuXnaVJR7LCq3fuT+jCujQXjhL5571Vd7p3U/q06nTymEWeolxLfc5NjRviuBwhKUQ0Cc1CRRhwbjbXlHSRWjENddjTfEAFHzQCYEQm5foeohUYlJ8se2+2aUVH4ftt/n9SKtTwig3/3xHOEcCa9Ewv+hRRz/aoxZjjh+KOVgE46rNOpWlU0baLBbJK6Jd9D2c+Lm5TgopWtdXHcoJK8T64KcxJI9N16+b5KUpkbS3KbGSLe6EkXpe1V1a4I1C4vftv4Q2klXCjxg=', '385779a52a9c44ac4874558e507bd793a1043ef345658204d0e0636df5af831e', '1ef7b335d3533b673dbe7d9254ec7b1050d9e28f2522da5fb67b8954e5ceef2b', '9e9c8c2406c3cacb1ec90c7ab9b6d3f444ab81cb295d16955ed96d2638304cc3'),
(10, 1, 'fc3ca6e10bdb773ff13b622d72d73e4b', 'GxOyJAFCLOqRE3A7xNrhztMu3040tHP4Eq/LqcmwUi0Rsz2DzgV8/ca2kVhNOEAUV1DX4wroPDBIhbNJjqrYhPRY616oFyvQEaz0AkqMovWbQuOEN64VpAY1XkwEfD5TVpkVJEcDzIlJhiIVNNakXaEUuYXDnIw6Z/ssOeBrcCczOjSDm5ifFBpLkgftQ1N/PsElGXVbCREXNZzRvkjmzhFJ1C6lTz+i6CooPlp4kfpbbu9ukOi8+zqWXFbmAp8y5x5nN8JaYWp0R6irhKFIYxp1YJ6MTa3Kp7zKb5ynbwiU43jo912emUbzS6/1StriZwd5E2Rssj+pduq4MX/WSygqubpHjUJm8MfAz6aIhIN9qBG2faDVhmWk17Y2AiKq1Z2UXxwgtYcHlEd5lyAxlTEz3biZ4B0ZERttZcSX7Hbp7y7pwJ93szqzVh4IsQpm4yxXOm/+elIpFMqUvYuFgTU6W4MGJmjFCKUK14f+ehVjlLxhJwq0DPdhx2DlzzuQYaTwjAXV/MB1XJNTXOoPJzNnAB92s6+oR4mxZo/opPEEBU5ai7PaTclSYl1GkeUhzwZ2nd2qx8BjZavmQKQMjgBVz5UuCJIpLHBapdIe6tOENjWDKQjk55O/8Ov87sUu3St9qAq/Zku7Xxj/zMu56W2DONgyUxihEHBKZzpwy9IV/J40akWwG2I/F1Hn4Wdy1qq1rkcNRDDvVhbT4xcgtudT3xgoSF0vMAFpCS6ErHg=', '9ed917cc7bf6070514e87aab47da651adbd8243d84d444451be7ebdb1b00be83', '9e9c8c2406c3cacb1ec90c7ab9b6d3f444ab81cb295d16955ed96d2638304cc3', '538c6f957f0d316d4803e144dc8a4b164618288da63f5f992782345a3e898d8f'),
(11, 1, 'a49f7ebeab636129549ded78ba7a47e2', 'HvTEbmhNsce2KA1EdCikXAUdTUtKbjua3tx2YNm+KnKYq/sRS1pIIxoNvbMD3+0wLVCQSTrQpJGzepGI7Gvb0gU+Zj/lXaAvwyL0y3iGi2gmXfOFaC6aOK4q62IvIiwWKb/dtyyZcRLvdy8raM/PJNlbbcXU/eEYTE5Eg9O0L52JcHNjZcy6mYAuydG/F3U8SqYvXUOURYH+XdoIJDfjk8L02cnYXlWIrzgoyJET2p0ohyWxlzslowfkFqhLnAV4PCP5z6PYA4h7ivvNxgWsYr843VZUshLbdYELzlXPNI7zz+Rg6H1+rDOGNqqH2GFzDmWF7sp2Q4FFRsWFECN4qKctJl2lifTFMS3eMVFGy6j9/Pqvg1VVIkQ5AHfppR5lLkY+6Q/rBVZNmpwjEl3/ZwrL5vJ8Rz3kWikDwtRkhY/UPOn5BX96I56dHuRPXM+H4l7In4wYB68srXBe4CPZFc4lKa9H+W6GvukxAhJid8sSf0KMwczF6Q6RxGwqk6/7yWtyUMvMXMNJazCvwCuW4za/uzMSRycVfNHwDO+LSrjVFehnEXnH23sk+Y40VrB5T6O1V355HKmJQlQGdiAsw97aGbA5I0I9DqfN6bVEMN2+V2Zbyd2eAtlPyJGSlIrRYEmzTcbFayuqOJ0yOtDlCayrdkcEhymQOHmvOQqn1kGQHXyzPL4lrdG0PC6Wojn6CQ2Xa5kUWFdTWMQp1lmYAebVzEqbL5dNohxLe4VcXaU=', '0b614402f6e93eed7f9db17ed3e6877e48c5d212ae1fe628ab7046532e6ba473', '538c6f957f0d316d4803e144dc8a4b164618288da63f5f992782345a3e898d8f', '702817582f5a48365b1e544f15218629c1602c49cdf8cb0e0929e7f796878333'),
(12, 1, '3cd040a3326da5235fc63310e7ea766f', '6JjFTm+vE4kgxDrZxcKtDnCMh111AC1sqsUXKxGXCGYQnCVpd405K81WfuRNan24qYeurQp6e9E+Le3k6MX/N+/8mUxepwGDwq1rgyTx8BzDrI+HLxP6LKUx0jaC+Q6cEu2s8iplEjKrzQr7uVjj4T2LJZMpEjJbB/l6rQA7VblB45Z+o4E/UCuRzIirZyl3JyREycQkKaGqWKYReY+6065Tx+D3FFUuJVJQ6mdRBHIANxSzcDbtxmZXDnNAKR/vHI0IqcyHfg1zcvnOACG1IdUGBnsm8uQATydmyFSnvTi4L6P9AMVUC8w/y0m6Gc2WME4VyixSyPYIzd3RMT8Q2GfI715yBRPDJVwZlIfcCSMyk2VE1x+5Quw6sDnU/NiATUhW7YDfSw1Ve+6i8bUq4cPBBeFUq3UMiLzNF1p4VEtW6QtnIZyT8XW6D9p/7FHO1KLn+aN5QGi06o2RwRiJ2/mOHP7BGgwktL8C9CXOQuQKONUt2YTK8/H2dYOcluupgaUK1p5+mfjS09+mtc44HmLqiBzn4YVr/qkjqokN5rq7aiT4K6CLwOOMWinUJQnTSITT15AcgUiLGlvSoHNHLS8owbiPjQKz5+Sb/oHYGAUYaatzHsi5FaBzPNaIsEQq4Y6dV8cE5I1VUKVau2WvCNsmpF/yT1Bkh+7GDB7PLrq5+JO6vNRXicIRM6a33wmxMJOqfgNKn7RMHG56lrqJqe6+os0BcCkd5fG9BUa10S0=', '3951229d64150dca9473ccba25ecad24433183970aa44a9e0229a032967adbe9', '702817582f5a48365b1e544f15218629c1602c49cdf8cb0e0929e7f796878333', '67a6a502b2cfaa1387250ebdb2250766126bf4835ba8dc8a98dd4b9dbeb4c861'),
(13, 1, '0b0c4a5ef0f067f702f826ee78c9c8f3', 'aV+Ph60mkHJWbwkx0TmXh1gSzOlbkj6GEAyFgerdESkgDKDhN1g2DGufHppE5oGP66tTxw2nobS9gtKP2IudBwxsUs+rVI/Aw4eMgk9jn6S4AsBb+8OMN9B0RaYwL3OlxJrQrG8haS2zuD7xFGrnOhmVf2Og6EC5LBJn2kxocJtMYdpXzYZVDekQ5CJQFqKZRz3Cxy9JpIjQQAZBoPVqneM44lhkaKTXLfbQjNbUED+UnK2WFok7H0Zv0EODIwZJTN56vfJTmx1z3lKZ+zIsI+Z6ALq78bE90QD+5hiegOrq5wb7xb6LQ68ceRy5RmeN48UJAnOvSx/k2WX/y4Pc1ZzAfnPjuBwF5Yzt6RwQCpAe0Ex5+9rOsoIgmP9MCDQQ1LUWAT3gnmmqeHpb9oJOfuehzrN6yTf4xeBXXbNfNdTG5gcD3hWSHkXX5MwHju+WajEtjBn2d65mOiIe1zhd1ibQ90NycX7fh0J+Uyapb00Ley8Iz+5IZsWe9mMcKagAM8Gs6jLuSQcHpMD2LxUtPGs5jQh2zLzYKiL7XC0YIASO8grwj0NXI9Nk4QaFKcoX/SGHJzxvLvk/lghIJd9f6Hc2uujAJIW48zB8YWfh8jNFGb2YH96B0Cj8aHEwFsdo5ymfU1s/awlhO2eLhEAO5Jdiz1l4H7DLXMRVuquKZL5ZBJTkb8MNKV5me9MNi2fgKImkCZj0Eq5OEmpCOsBhqjvUrlnpf9ujejYXd3IbJ20=', '867526c92b88a050ed166b54fd60f06baf3142e161c01718b87de4ed3e95b3fc', '67a6a502b2cfaa1387250ebdb2250766126bf4835ba8dc8a98dd4b9dbeb4c861', 'c1a8d95346e52b7953142cda58d8f8a68c0b54d199c93eec7b5138b1eb1bbe51'),
(14, 1, '95e7f4e93045f34d22f5472b36d20793', 'UYIDLxDxAc1KFXqXsER2umeL7959aRR44aWyzVvCYGy8qo8MpQZFFMlTtLIDnHM13mm1Yr7REl0fjTUeA+XKNtYDpkXUKgPcKu4dT20mYDsisgro1IcRfGvOf2XE/jcXubICIyFZ5jvhwbEfKpUnIS/OVZBlCT02aNXpMl4KDzZKJ30JwqrYlmsAZceRTOXU3Y3jWlq0RDy0xEYlVliOj1VE7dvLczGY9SotnUGv17r4G4iaIM4717YfOuir7SCKpwp9sy/gA3WvX1F3rLlcHuKzB9DDr8TBswE2NXP+F/YztuqjRUngxEwTlfph1ehxmAhMyWcU2XAJv54W82bAN8tMfNrOdgXbLjdyuhANz1CiOz9OxxTz/HJLF3Fh3WgSF14vBlWqPWi4LzpFcARVSIsYnCmoyFD7KN32UcZFr43eS5Jqns2t/KJoqAAcrmE0MCK3Cu+7P4vSXaPc0U9WHgksaJDZ6piaKgjlviQvjCayRAgI3pZroyY39LMhhKK6M4SMa25f2rcPFZtiaLPZzvfm9OdwqhIrBAIq+iadSzB4uiIesZqfCuB0v+1X5IiY6Mmpttu9/Rx3nfoW91e3v/VWd2OWCzGJzF4e6HKzbXtuHou6jC12+6KSVEeQ26LlHVzJHmkFi1r2U7fn4APorLkeU9n25YDP0/hDT9iN2d1DgXXWFrtkAHXE2tj4Hj3i+DcW4g1se/mwtFRlEenkOHqZcBWpI1KGMUVM68k8XOs=', 'd364ea317e7df09a68ee6d6c6803e5df71d399f6171de072ec89364baaf28b0c', 'c1a8d95346e52b7953142cda58d8f8a68c0b54d199c93eec7b5138b1eb1bbe51', '80cf5446e635daa9aaeb993297e2933d855d82521e090613a9cababaf45caf1b'),
(15, 1, '63c15098ace77408b8ad885301e7c5a2', '/TCsOmU8B+7ifI0wMJ6keF98vkV1UijXrehPegA7cDSUX83d5eN1hAfFzlwRidQHhGZPpnZSyRj63uMQrZanw0Mpl8ewt/eH5o0Ip7Wbk1HKAYUZlkY8q5FuSY7BPhb2gg2KfOCjNauyv0YwyYYJx7HU1wt0ZzWgG0iHeJXLy84CYDj/UvsQVkY7ruhO4aDi/4vBtNR4fhbYXm1FjzAPkMNZLmEoC3fT0ET/iTw/qLkYbTunYzNhDX+e7sJcWnfIws+FnbFFjR+zs2q6YCzmpm7uyE9Lbn0biGDcRbpWARr+owVA52fp/M2LsUvC1rAA7iAb9aiMr3iJ6iHmBNvO6uFdTYUj5tXMDs7eL1luijo1IH2Nhpd/m5bGmeOrMYx3q64jvCUl5J/IAMfePNdhobF0TAC7SztG21lARAut3Gc6XUZmr/XRy7lOrTpmS/3c8LNUeEDAQ9cNG3P9oj4LuqEtfCD66NIVlc/e0Nk5SMDhobxLIINYOKR8m1FyLq4z3TauEnZ/sz56gh2LXl0z3sY1BftBZfa7G6ONJpleiOPvmp7Kf9qi5M2RmxlgUPfRp1FTAIQsHCtqjeYClzaDAGKdxZrS7js5QRq/R/zJMI6IeOA9ycYnuPMdiyTbXYWcWQPQmTByw7VNTBb4cJyg/YoxR4qLm7opk/YOm/Z1/aotqfb+HHckqQYPkxtHjMtulu4qiFcQf/ogBNBdNtJZS1U+0js1RT03TLotk7G6QsM=', '3eab4ef1e79e50a9db83699bed3d1e4432a1e3e33377f2454dbae1f665707806', '80cf5446e635daa9aaeb993297e2933d855d82521e090613a9cababaf45caf1b', '556239a3a85c273a375d1137989aaf1a98fc25d247bb1845f762383b8f575217');

INSERT INTO `candidate_other_qualifications` (`id`, `candidate_id`, `description`) VALUES
(1, 1, 'Barangay agriculture committee member'),
(2, 2, 'CPA licence since 2008'),
(3, 3, 'Senior citizens association officer'),
(4, 4, 'Small business owner for 15 years'),
(5, 5, 'Transport federation secretary'),
(6, 7, 'Volunteer at kiosk voting 2025'),
(7, 8, 'Bookkeeping NC III');

INSERT INTO `candidate_positions_held` (`id`, `candidate_id`, `position_title`, `years`) VALUES
(1, 1, 'Director', '2021-2023'),
(2, 2, 'Treasurer', '2019-2021'),
(3, 2, 'Audit Committee Chair', '2022-2024'),
(4, 3, 'Secretary', '2017-2019'),
(5, 5, 'Credit Committee Member', '2020-2022'),
(6, 6, 'Election Committee Member', '2023-2025'),
(7, 8, 'Bookkeeper (staff)', '2012-2018'),
(8, 10, 'Mediation Committee Member', '2022-2024');

INSERT INTO `candidate_screening` (`id`, `candidate_id`, `rule_id`, `passed`, `note`) VALUES
(1, 1, 1, 1, ''),
(2, 1, 2, 1, ''),
(3, 1, 3, 1, ''),
(4, 1, 4, 1, ''),
(5, 1, 5, 1, ''),
(6, 1, 6, 1, ''),
(7, 1, 7, 1, ''),
(8, 2, 1, 1, ''),
(9, 2, 2, 1, ''),
(10, 2, 3, 1, ''),
(11, 2, 4, 1, ''),
(12, 2, 5, 1, ''),
(13, 2, 6, 1, ''),
(14, 2, 7, 1, ''),
(15, 3, 1, 1, ''),
(16, 3, 2, 1, ''),
(17, 3, 3, 1, ''),
(18, 3, 4, 1, ''),
(19, 3, 5, 1, ''),
(20, 3, 6, 1, ''),
(21, 3, 7, 1, ''),
(22, 4, 1, 1, ''),
(23, 4, 2, 1, ''),
(24, 4, 3, 1, ''),
(25, 4, 4, 1, ''),
(26, 4, 5, 1, ''),
(27, 4, 6, 1, ''),
(28, 4, 7, 1, ''),
(29, 5, 1, 1, ''),
(30, 5, 2, 1, ''),
(31, 5, 3, 1, ''),
(32, 5, 4, 1, ''),
(33, 5, 5, 1, ''),
(34, 5, 6, 1, ''),
(35, 5, 7, 1, ''),
(36, 6, 8, 1, ''),
(37, 6, 9, 1, ''),
(38, 6, 10, 1, ''),
(39, 6, 11, 1, ''),
(40, 6, 12, 1, ''),
(41, 6, 13, 1, ''),
(42, 6, 14, 1, ''),
(43, 7, 8, 1, ''),
(44, 7, 9, 1, ''),
(45, 7, 10, 1, ''),
(46, 7, 11, 1, ''),
(47, 7, 12, 1, ''),
(48, 7, 13, 1, ''),
(49, 7, 14, 1, ''),
(50, 8, 15, 1, ''),
(51, 8, 16, 1, ''),
(52, 8, 17, 1, ''),
(53, 8, 18, 1, ''),
(54, 8, 19, 1, ''),
(55, 8, 20, 1, ''),
(56, 8, 21, 1, ''),
(57, 9, 15, 1, ''),
(58, 9, 16, 1, ''),
(59, 9, 17, 1, ''),
(60, 9, 18, 1, ''),
(61, 9, 19, 1, ''),
(62, 9, 20, 1, ''),
(63, 9, 21, 1, ''),
(64, 10, 15, 1, ''),
(65, 10, 16, 1, ''),
(66, 10, 17, 1, ''),
(67, 10, 18, 1, ''),
(68, 10, 19, 1, ''),
(69, 10, 20, 1, ''),
(70, 10, 21, 1, ''),
(71, 11, 1, 1, ''),
(72, 11, 2, 1, ''),
(73, 11, 3, 0, ''),
(74, 11, 4, 1, ''),
(75, 11, 5, 1, ''),
(76, 11, 6, 1, ''),
(77, 11, 7, 1, '');

INSERT INTO `candidate_trainings` (`id`, `candidate_id`, `title`, `provider`, `year`) VALUES
(1, 1, 'PMES', 'Sample MPC Education Committee', 2012),
(2, 1, 'Cooperative Management and Governance', 'Cooperative Development Authority', 2015),
(3, 1, 'Basic Accounting for Non-Accountants', 'Cooperative Development Authority', 2018),
(4, 2, 'PMES', 'Sample MPC Education Committee', 2013),
(5, 2, 'Fundamentals of Cooperative Accounting', 'Cooperative Development Authority', 2016),
(6, 2, 'Internal Control and Audit', 'Cooperative Development Authority', 2019),
(7, 3, 'PMES', 'Sample MPC Education Committee', 2014),
(8, 3, 'Leadership and Values Formation', 'Cooperative Development Authority', 2017),
(9, 4, 'PMES', 'Sample MPC Education Committee', 2015),
(10, 4, 'Credit Management', 'Cooperative Development Authority', 2018),
(11, 4, 'Strategic Planning', 'Cooperative Development Authority', 2021),
(12, 5, 'PMES', 'Sample MPC Education Committee', 2016),
(13, 5, 'Cooperative Governance', 'Cooperative Development Authority', 2019),
(14, 6, 'PMES', 'Sample MPC Education Committee', 2017),
(15, 6, 'Election Rules and Procedures', 'Cooperative Development Authority', 2020),
(16, 7, 'PMES', 'Sample MPC Education Committee', 2018),
(17, 7, 'Data Privacy Act Awareness', 'Cooperative Development Authority', 2021),
(18, 8, 'PMES', 'Sample MPC Education Committee', 2019),
(19, 8, 'Internal Audit Fundamentals', 'Cooperative Development Authority', 2022),
(20, 9, 'PMES', 'Sample MPC Education Committee', 2020),
(21, 9, 'Anti-Money Laundering Awareness', 'Cooperative Development Authority', 2023),
(22, 10, 'PMES', 'Sample MPC Education Committee', 2021),
(23, 10, 'Conflict Resolution', 'Cooperative Development Authority', 2024),
(24, 11, 'PMES', 'Sample MPC Education Committee', 2022);

INSERT INTO `candidates` (`id`, `coop_id`, `election_id`, `position_id`, `member_id`, `ballot_name`, `nickname`, `photo_file`, `thumb_file`, `area_id`, `years_member`, `education`, `occupation`, `statement`, `status`, `screening_reason`, `screened_by`, `screened_at`, `ballot_order`, `filed_by_member`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 1, 4, 'PASCUAL, Pedro D.', '', '9de77515b15b2601fce32fd2.jpg', '9de77515b15b2601fce32fd2_t.jpg', 1, 18, 'BS Agriculture, Visayas State University', 'Farmer and agri-supply owner', 'I will push for lower interest on production loans and a buying station for members\' produce.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 4, 1, '2026-12-05 10:00:00', NULL),
(2, 1, 1, 1, 9, 'MANALO, Teresa I.', '', '04f6832fc27c560c9ad3998e.jpg', '04f6832fc27c560c9ad3998e_t.jpg', 3, 13, 'BS Accountancy, University of San Carlos', 'Certified Public Accountant', 'Clear books and monthly reports to members. Every peso accounted for.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 3, 0, '2026-12-05 10:00:00', NULL),
(3, 1, 1, 1, 16, 'GONZALES, Rodrigo F.', '', '356be3fb40f972194759e110.jpg', '356be3fb40f972194759e110_t.jpg', 1, 6, 'Bachelor of Elementary Education', 'Retired public school teacher', 'More savings programs for seniors and a scholarship fund for members\' children.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 2, 0, '2026-12-05 10:00:00', NULL),
(4, 1, 1, 1, 27, 'CRUZ, Leonora G.', '', '2cfed52f685456077f8d0ba0.jpg', '2cfed52f685456077f8d0ba0_t.jpg', 3, 15, 'BS Business Administration', 'Sari-sari store and rice retail owner', 'Faster loan release and a mobile app for checking share capital.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 1, 1, '2026-12-05 10:00:00', NULL),
(5, 1, 1, 1, 42, 'TAN, Miguel B.', '', '84973d79d65851d1b2768a65.jpg', '84973d79d65851d1b2768a65_t.jpg', 3, 20, 'Vocational Diploma in Automotive', 'Tricycle operator and federation officer', 'Fair treatment for transport members and a vehicle maintenance loan.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 5, 0, '2026-12-05 10:00:00', NULL),
(6, 1, 1, 2, 12, 'TAN, Miguel B.', '', 'd28d0e0077b0460ac1c27136.jpg', 'd28d0e0077b0460ac1c27136_t.jpg', 3, 10, 'AB Political Science', 'Barangay secretary', 'Clean, open elections where every member can vote, including our seniors.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 2, 0, '2026-12-05 10:00:00', NULL),
(7, 1, 1, 2, 30, 'SALAZAR, Jaime J.', '', '80ad0e397e150504185182a3.jpg', '80ad0e397e150504185182a3_t.jpg', 3, 12, 'BS Information Technology', 'IT support specialist', 'Use technology to make voting easy and safe for everyone.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 1, 1, '2026-12-05 10:00:00', NULL),
(8, 1, 1, 3, 19, 'TORRES, Cristina I.', '', '3471d920f989cf276868464d.jpg', '3471d920f989cf276868464d_t.jpg', 1, 3, 'BS Accountancy', 'Bookkeeper', 'Regular audits and plain-language audit reports at every assembly.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 3, 0, '2026-12-05 10:00:00', NULL),
(9, 1, 1, 3, 37, 'NAVARRO, Elena G.', '', 'f7dae0de977359055a622e1f.jpg', 'f7dae0de977359055a622e1f_t.jpg', 1, 5, 'BS Management Accounting', 'Bank teller', 'Independent checks on loans and cash handling.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 1, 0, '2026-12-05 10:00:00', NULL),
(10, 1, 1, 3, 45, 'RAMOS, Grace E.', '', 'bdf42ab2b149814bea971568.jpg', 'bdf42ab2b149814bea971568_t.jpg', 3, 17, 'Bachelor of Laws (ongoing)', 'Paralegal', 'Protect members by checking that every policy is followed.', 'qualified', 'Meets all qualifications. Documents complete.', 3, '2026-12-10 15:00:00', 2, 1, '2026-12-05 10:00:00', NULL),
(11, 1, 1, 1, 22, 'SORIANO, Alfredo B.', '', '4bc5b5df2412dfc8ca3e263d.jpg', '4bc5b5df2412dfc8ca3e263d_t.jpg', 1, 20, 'High school graduate', 'Fish vendor', 'Support for market vendors.', 'disqualified', 'Has a delinquent loan as of the screening date (Rule: no delinquent loan).', 3, '2026-12-10 15:00:00', 0, 0, '2026-12-05 10:00:00', NULL);

INSERT INTO `channel_windows` (`id`, `election_id`, `channel`, `opens_at`, `closes_at`) VALUES
(1, 1, 'online', '2026-12-01 08:00:00', '2027-12-31 17:00:00'),
(2, 1, 'kiosk', '2026-12-01 08:00:00', '2027-12-31 17:00:00');

INSERT INTO `cooperatives` (`id`, `code`, `name`, `short_name`, `address`, `cda_reg_no`, `logo_file`, `color_primary`, `color_accent`, `contact_email`, `contact_phone`, `privacy_notice`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'samplempc', 'Sample Multi-Purpose Cooperative', 'Sample MPC', 'Mabolo, Cebu City', '9520-07012345', NULL, '#1f6f5c', '#c8892b', 'elecom@samplempc.example', '0917 555 0101', 'The Cooperative uses your member number, name, birth date, contact details, area and membership standing only to confirm that you may vote in this election, to send you election notices and one-time codes, and to keep the list of members who have voted. Your ballot choices are encrypted when you cast them and are never linked to your name. Only the Election Committee and authorized staff can see voter records. Voting credentials and one-time codes are deleted when the election is archived; other election records are kept as required by the by-laws and CDA rules. For questions about your personal data, contact the Election Committee. (Data Privacy Act of 2012, Republic Act 10173)', 1, '2026-12-20 00:00:00', '2026-12-20 08:00:00');

INSERT INTO `election_approvals` (`id`, `election_id`, `action`, `requested_by`, `requested_name`, `requested_at`, `note`, `approved_by`, `approved_name`, `approved_at`, `status`, `result_note`) VALUES
(1, 1, 'to_filing', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', NULL, 4, 'Benjamin Alcantara', '2026-12-21 00:14:40', 'executed', NULL),
(2, 1, 'to_screening', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', NULL, 5, 'Imelda Sarmiento', '2026-12-21 00:14:40', 'executed', NULL),
(3, 1, 'freeze_list', 4, 'Benjamin Alcantara', '2026-12-21 00:14:40', NULL, 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', 'executed', NULL),
(4, 1, 'lock_ballot', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', NULL, 4, 'Benjamin Alcantara', '2026-12-21 00:14:40', 'executed', NULL),
(5, 1, 'open_voting', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', NULL, 5, 'Imelda Sarmiento', '2026-12-21 00:14:40', 'executed', NULL);

INSERT INTO `election_keys` (`election_id`, `public_key`, `threshold`, `share_count`, `created_at`, `created_by`, `destroyed_at`) VALUES
(1, 'HCkVoxQceLpfX2gy5bYsSGYCyPtNRR6heBum8xfs3GU=', 2, 3, '2026-12-21 00:14:40', 4, NULL);

INSERT INTO `election_status_log` (`id`, `election_id`, `from_status`, `to_status`, `requested_by`, `requested_name`, `approved_by`, `approved_name`, `changed_at`, `note`) VALUES
(1, 1, 'draft', 'filing', 3, 'Rosario Dimaculangan', 4, 'Benjamin Alcantara', '2026-12-21 00:14:40', ''),
(2, 1, 'filing', 'screening', 3, 'Rosario Dimaculangan', 5, 'Imelda Sarmiento', '2026-12-21 00:14:40', ''),
(3, 1, 'screening', 'list_frozen', 4, 'Benjamin Alcantara', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', ''),
(4, 1, 'list_frozen', 'ballot_locked', 3, 'Rosario Dimaculangan', 4, 'Benjamin Alcantara', '2026-12-21 00:14:40', ''),
(5, 1, 'ballot_locked', 'open', 3, 'Rosario Dimaculangan', 5, 'Imelda Sarmiento', '2026-12-21 00:14:40', '');

INSERT INTO `elections` (`id`, `coop_id`, `title`, `description`, `assembly_date`, `venue`, `status`, `status_changed_at`, `notice_text`, `auth_methods`, `otp_channel`, `allow_links`, `ballot_mode`, `assist_limit`, `audit_slip`, `key_threshold`, `key_share_count`, `gallery_published`, `ballot_order_mode`, `cutoff_date`, `ballot_chain_head`, `ballot_count`, `zero_report_at`, `zero_ballots`, `zero_voted`, `zero_chain`, `canvass_approved_at`, `canvassed_at`, `ballots_counted`, `invalid_ballots`, `final_chain_hash`, `reconciliation_ok`, `reconciliation_note`, `proclaimed_at`, `keys_destroyed_at`, `archived_at`, `manifest_at`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 1, '2027 Annual General Assembly Election', 'Election of three Board directors, one Election Committee member and one Audit Committee member.', '2027-01-30', 'Sample MPC Function Hall, Mabolo, Cebu City', 'open', '2026-12-21 00:14:40', 'Vote online with your member number and the one-time code sent to your mobile, or with the voting PIN in your sealed envelope.\nYou may also vote at the kiosks in the function hall. Senior citizens, persons with disability and members who need help may use the priority lane; an officer will assist.\nEach regular member in good standing may vote once.', 'both', 'sms', 0, 'single', 3, 0, 2, 3, 1, 'alpha', NULL, '556239a3a85c273a375d1137989aaf1a98fc25d247bb1845f762383b8f575217', 15, '2026-12-21 00:14:40', 0, 0, '5ff1c8bad7680ad332383c00264041acb1ae7b7624fd4cf6deaacd09de2e154c', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, '2026-12-21 00:14:40', 3, '2026-12-20 08:00:00', '2026-12-21 00:14:40');

INSERT INTO `eligibility_rules` (`id`, `election_id`, `rule_type`, `rule_value`, `label`) VALUES
(1, 1, 'regular_only', '', 'Regular members only'),
(2, 1, 'active_only', '', 'Active members only (not suspended, terminated or deceased)'),
(3, 1, 'no_delinquent_loan', '', 'No delinquent loan'),
(4, 1, 'admitted_before', '2026-06-30', 'Admitted on or before a date: Jun 30, 2026');

INSERT INTO `file_manifest` (`id`, `election_id`, `path`, `sha256`, `created_at`) VALUES
(1, 1, '.htaccess', '9d9d73df514d29f2349f6ae3752f00442668380ef447a08335dec88f567494f6', '2026-12-21 00:14:40'),
(2, 1, 'admin/approvals.php', '4e7c121b893eb97a841a81cf2317bf28f64c06fd5a2405e30b09b7c4b41f4e66', '2026-12-21 00:14:40'),
(3, 1, 'admin/areas.php', 'b984f83cb55fcb0fb3f70b3cb1424502b1f021d1115c54d2ece4b0b543b4202e', '2026-12-21 00:14:40'),
(4, 1, 'admin/audit_log.php', '4c2f4c90211bbe5484164a730173f6110c408ec80b878f5d97ee60f192b5a48b', '2026-12-21 00:14:40'),
(5, 1, 'admin/backups.php', 'c6754dada37ed86300ff3b2280c370deb3c999a8c1a86c7434ff2c08e7bb324c', '2026-12-21 00:14:40'),
(6, 1, 'admin/candidate_form.php', 'abd296197358afa91ff565007470714cbc7df5f2d2e2517b226d61dc55c0d71c', '2026-12-21 00:14:40'),
(7, 1, 'admin/candidates.php', '09b085f27d23e0bb2b5958d7491a42ac38588329208252e2926e29d7d9031261', '2026-12-21 00:14:40'),
(8, 1, 'admin/canvass.php', '5b9378329058d9d7a102030b05e75fc808a1dbd97d9d87ebf5e0ef9e717e9ab5', '2026-12-21 00:14:40'),
(9, 1, 'admin/cooperative.php', '2134c4cf277bf58ed9fd244225b910ffab71fe164e43a6f8ab44ee175cfc4b10', '2026-12-21 00:14:40'),
(10, 1, 'admin/dashboard.php', 'a09d59f9c3748d51e639dc9b5de3f69dcec3dc314d83b4cc60b5aa5483c989ee', '2026-12-21 00:14:40'),
(11, 1, 'admin/election_view.php', '44ad18b16f948d5fa5f782fdddb23deb13f70e02d421e3e45d1ace34f4a53547', '2026-12-21 00:14:40'),
(12, 1, 'admin/elections.php', '81858c3b71615d9662506079f03d7b06f3537256230c48b284fea622929b7465', '2026-12-21 00:14:40'),
(13, 1, 'admin/incidents.php', 'b88f4621ef57e34f92839c8490adf4c1dd6a428fe6cfbc3e589840e99a1a3593', '2026-12-21 00:14:40'),
(14, 1, 'admin/integrity.php', 'a30b8e7ef28b1ae8fb70cc0c082b99702d51001ce5eb4211c722fe2670dd42f4', '2026-12-21 00:14:40'),
(15, 1, 'admin/keyholder.php', '87f4ac8710a10b5e6d75f044ab2eb7a00aeba486a0f08f109a2ae4e4401a6abb', '2026-12-21 00:14:40'),
(16, 1, 'admin/kiosks.php', '7b869364cc64c26509535865529983e509a5c35a374c8cd938b4c0fae2bb7c42', '2026-12-21 00:14:40'),
(17, 1, 'admin/login.php', '0bb1e489ecde749566e8ffe67c73f4ab079a5d3def9a9438b4cff7a1330a40e1', '2026-12-21 00:14:40'),
(18, 1, 'admin/logout.php', '40894b64a29cecb930017f4771b9c175c2d00f79480cfb4996baa0eb2c6f0472', '2026-12-21 00:14:40'),
(19, 1, 'admin/member_form.php', '680a9b45cffc6d78033c8ccc24a6290743618987cff32d062dcced2fcd66623e', '2026-12-21 00:14:40'),
(20, 1, 'admin/member_import.php', 'b839bd20681cbd81e5145fc5e53cf5eb61b429bd2a94c97c98e6b3fd068894bd', '2026-12-21 00:14:40'),
(21, 1, 'admin/members.php', 'a23d84b0cc047ebe8590b81fcfc203464c34a9145882010264d0344d9a0de982', '2026-12-21 00:14:40'),
(22, 1, 'admin/notices.php', '13b492a37f3b60095482a08bd235fa1a7c7e653a38d4533d6810d5319eebf87c', '2026-12-21 00:14:40'),
(23, 1, 'admin/pins.php', 'bbca92376f4be7b512e8e5cfb8bbb74e62aa882b848f932f66a141c2a3b846f6', '2026-12-21 00:14:40'),
(24, 1, 'admin/positions.php', '5fee89593c0d746d1fb5e8c1e5585b320252234905d41d3f45d33ee63d721ced', '2026-12-21 00:14:40'),
(25, 1, 'admin/profile.php', 'c9071ccdc108a5dbc9e16e8507709bc72ef0d0482593a104d97dfb9d17f4481f', '2026-12-21 00:14:40'),
(26, 1, 'admin/reports/_report.php', '25e922d964cf0c08651df1bc2c6016c0e682dc8d1d06c68ce5d954546e9a56c8', '2026-12-21 00:14:40'),
(27, 1, 'admin/reports/candidate_list.php', 'a11765fa4e52086cc21aac89dfffe68face4ed169e560f9183678310dd901bef', '2026-12-21 00:14:40'),
(28, 1, 'admin/reports/certificate_of_canvass.php', '5d6f033e83ac4af6f9fa23bc1c62b7dd6a5ab92cb1f39b98ff1c1643753a6d65', '2026-12-21 00:14:40'),
(29, 1, 'admin/reports/election_returns.php', 'efaaedf5bba7318d25c2e2a1ee4bcbe4a2ab5f4f5adddbd56cf087d4baa50b71', '2026-12-21 00:14:40'),
(30, 1, 'admin/reports/index.php', '7f0595eb1e5031c9f6e0d717947095d4fe614495ed8e0e1c5f34117b27c389bf', '2026-12-21 00:14:40'),
(31, 1, 'admin/reports/turnout.php', '39533bc2722e235ab231cddef5b8eba56dd414ed5b5c6d74c19cd9d94f0ac632', '2026-12-21 00:14:40'),
(32, 1, 'admin/reports/voter_list.php', '83e11f9280b2a0c7aa5b8f34701a47d03a2be5b3c8507a185a85a51537ffccf1', '2026-12-21 00:14:40'),
(33, 1, 'admin/reports/zero_report.php', '3a524603603fcaa7c002452935a52770dcd8786845057f998cfc682f426b4f04', '2026-12-21 00:14:40'),
(34, 1, 'admin/results.php', '7b374eb5d94c2148631d165c3c1385c7abfb29b58c42db88b2fd5b8e26e22b91', '2026-12-21 00:14:40'),
(35, 1, 'admin/screening.php', '79d97e8fa54799fd8b076b76c2b5b3d914f16aa9a7a74436c7a70923a5ba6942', '2026-12-21 00:14:40'),
(36, 1, 'admin/select_db.php', '31e02f7688a4cf5737c2bae11d4ed6fbfd37cc06072da015c1d0ce9bae490704', '2026-12-21 00:14:40'),
(37, 1, 'admin/settings.php', '7d5de2095143a4b5b44368d96bbfea5d1329850f38befd8271e87e82c30fc530', '2026-12-21 00:14:40'),
(38, 1, 'admin/setup_2fa.php', '1b8ab5feab8627a5db110e74f6f47c5a8d0401c90170e59787b7e55842b2eb2c', '2026-12-21 00:14:40'),
(39, 1, 'admin/translations.php', '61f4dff2a582df641a58959f0276f0ad60e02301c459347030226b03fc3f68c1', '2026-12-21 00:14:40'),
(40, 1, 'admin/verify_2fa.php', 'c4c6c7f13c1c79eff82ce46a04433e6ca9e53e4301c6a2394756f7ca28b1b0f1', '2026-12-21 00:14:40'),
(41, 1, 'admin/voter_roll.php', '6b305487446e9747630123592c62985bc5b21cfd73c9cd9028fe585a58b474e3', '2026-12-21 00:14:40'),
(42, 1, 'assets/css/app.css', 'c43f7601b43d478abe8fa04d7167b6e25fa320849bfc4c2c475c4fb3f0b7375a', '2026-12-21 00:14:40'),
(43, 1, 'assets/css/kiosk.css', 'c6398715b43b497c5086abe129d15c8edca04dac1bcd39b4d4cb43c7c092378a', '2026-12-21 00:14:40'),
(44, 1, 'assets/js/app.js', 'ec9bccb9f468c9ad8aaec178c7574beb147b129b525f74ffa792ad8556a6e55b', '2026-12-21 00:14:40'),
(45, 1, 'assets/js/ballot.js', 'c18d3f6acedf94f2a39be2aa6577d576ab79bd7b353a99af0913ecbb9fa0848c', '2026-12-21 00:14:40'),
(46, 1, 'assets/js/kiosk.js', '0f8df4e227dea24fc997ee0b0cc73cdde0468abf3316f9c59c4ce0bffb6db413', '2026-12-21 00:14:40'),
(47, 1, 'assets/js/officer.js', '0c5a0d8de31107564757631f82bbc67b36135ec3d56ede7ddb70fc76f74468a5', '2026-12-21 00:14:40'),
(48, 1, 'assets/vendor/qrcode.js', '18ae399f81182bc9de916e9c77b195df20cc58d6f2d55a62b085a299f1bf1780', '2026-12-21 00:14:40'),
(49, 1, 'candidate/_profile_form.php', '9a9a855926f80dfcaf07e5b1c4ee8ef36a7db4a3e85468c0dbe4fae0d565e37a', '2026-12-21 00:14:40'),
(50, 1, 'candidate/profile.php', '9dd8b41abd3579807b3aaadf50485c2c7a986a9f6c7576a18e258f2910a214b6', '2026-12-21 00:14:40'),
(51, 1, 'candidate/status.php', 'aac5786f06f014a35f16e27042dcb2b7859247cbc46a8370d4ad92aab4abe167', '2026-12-21 00:14:40'),
(52, 1, 'cli/.htaccess', 'daf169e9b10adf21b84d114dd4c24aa30b94de4de754b70ea39bd07a2b710249', '2026-12-21 00:14:40'),
(53, 1, 'cli/backup.php', '880482db48a7beb3c37272e5437e3106a4d42f56e0dc57bc5d3cfb6dd9bf6a43', '2026-12-21 00:14:40'),
(54, 1, 'cli/grants.php', '3d4d8ca78363e8503161d4fb328a3d6faa99aabea1018ebf42b485416116c692', '2026-12-21 00:14:40'),
(55, 1, 'cli/make_keys.php', '66969433ff4079c78fb9b5a6e10d7bd93ef611fd1700b9d06e7c147267146e36', '2026-12-21 00:14:40'),
(56, 1, 'cli/restore_backup.php', 'cc4bf34c00b45eecdda7c30ec348db7be7fa872033084f93f0f4af8efe09383a', '2026-12-21 00:14:40'),
(57, 1, 'cli/send_queue.php', '2a60178b795d28c8f881cac4c73a6131a162179aeb17c4bf39ade9639532a149', '2026-12-21 00:14:40'),
(58, 1, 'config/.htaccess', 'daf169e9b10adf21b84d114dd4c24aa30b94de4de754b70ea39bd07a2b710249', '2026-12-21 00:14:40'),
(59, 1, 'config/config.sample.php', 'afec2de24511cb5d2f1aebefd742ace48b1926622d5a76aa2669989953f56d53', '2026-12-21 00:14:40'),
(60, 1, 'download.php', 'bddcbe0360564523c3a50489bef46d424305c6fa9ad9b0ab12124524d4a74897', '2026-12-21 00:14:40'),
(61, 1, 'image.php', '77fdc9daade2f11eb730f80b2507f662156d6224e6cf46a361f5664be35bd0ab', '2026-12-21 00:14:40'),
(62, 1, 'includes/.htaccess', 'daf169e9b10adf21b84d114dd4c24aa30b94de4de754b70ea39bd07a2b710249', '2026-12-21 00:14:40'),
(63, 1, 'includes/audit.php', 'e4ff39482befddd37c9ebf7871d844188b860cb11728798f04ffca83fbdbbafe', '2026-12-21 00:14:40'),
(64, 1, 'includes/auth.php', 'd9eaec5054280dd59f36f1fcc3c63130404b0d2734720194272592215b277e21', '2026-12-21 00:14:40'),
(65, 1, 'includes/backup.php', '3e7561923865160b7c65fcb99c61467da62e5a5fa61f164c8b3b8f8e840667c8', '2026-12-21 00:14:40'),
(66, 1, 'includes/bootstrap.php', '0f6acd2087cae028ee1562e02dd8540a2d6e70c6f15ecc76aefd88cb75388eaf', '2026-12-21 00:14:40'),
(67, 1, 'includes/chain.php', '6bbeef0cdc96a36e54c62926cc066d453539010273ed0c38a2307b87b635c437', '2026-12-21 00:14:40'),
(68, 1, 'includes/crypto.php', '77b0f6d1d101d5065ef4b67ee083e67648b0f8b5091079869284034b9db0ddcf', '2026-12-21 00:14:40'),
(69, 1, 'includes/csrf.php', 'f6a86e47d2b7228454bca6dd646a62c18fc0876e041fbcdc7f556d3cdfb424a7', '2026-12-21 00:14:40'),
(70, 1, 'includes/db.php', '09c2c7fb7ea1cc2c59e3e196531e7404f36677df25a78f032b458b361917354f', '2026-12-21 00:14:40'),
(71, 1, 'includes/election.php', 'a4cce2c1cd7aa7f0ac6618a97dc3a423d24fe3b83da0f7cf3fd2746d838fc61c', '2026-12-21 00:14:40'),
(72, 1, 'includes/footer.php', '35930c8d619efc84c95d42a31efd3e05edd0ff02b5dd5dc5b4abb6336a56dbc1', '2026-12-21 00:14:40'),
(73, 1, 'includes/header.php', '4878eb08736496a22b437a83220d5845e897960cec3a2090f3b59ae2f04bfcbd', '2026-12-21 00:14:40'),
(74, 1, 'includes/helpers.php', '4682a99aad9aeaa30aca294cd8b16bef1c6bf1fe3a00f8be8ab85196fd88e186', '2026-12-21 00:14:40'),
(75, 1, 'includes/i18n.php', 'aa828e89fe2170d0b296011ab7669ffceedeba902e3ddb3339c3cd33e77b07af', '2026-12-21 00:14:40'),
(76, 1, 'includes/images.php', '708c33a07671b36e001ce17746c7e1f88f086be68a950c60fec2a547e09f88c2', '2026-12-21 00:14:40'),
(77, 1, 'includes/integrity.php', '6bc3048beaec1ce7b4d4a2791041ff118121d80480bf4804488ff7c700c90628', '2026-12-21 00:14:40'),
(78, 1, 'includes/mailer.php', '78965a7ef7856d1b1ca2bb860247ea701ae56d69202cc1f21af45526888233ad', '2026-12-21 00:14:40'),
(79, 1, 'includes/member_auth.php', 'ba8322bf34ff32c1c9cbc1e06a6bf4d679e978d1028e9150c4a2ff82f4a1ac1d', '2026-12-21 00:14:40'),
(80, 1, 'includes/notify.php', '44e4803c9a515696768429e3a0ffa2d68b900d82fb115fbaba80d2bdc0a023af', '2026-12-21 00:14:40'),
(81, 1, 'includes/roles.php', 'db513c9c81f5429f4c7cf20f06678560a14a74a36cd133db1655fd97e55e4689', '2026-12-21 00:14:40'),
(82, 1, 'includes/settings.php', '398b99a34d53cbb8254866ee212d19964f8fb919fff36a358c624a9929adbc3e', '2026-12-21 00:14:40'),
(83, 1, 'includes/shamir.php', '6c1d2c618889e9780ca11066c67c2fe9e96e418530c696ea9adb0ebe18abf2ab', '2026-12-21 00:14:40'),
(84, 1, 'includes/sms.php', 'f8ad9107b030dc534fe4b1d4c9623da05106bbfbc185d5e2a046f2751e1bd580', '2026-12-21 00:14:40'),
(85, 1, 'includes/spreadsheet.php', '1b7a05e9f3e538fddf1b3693f0bdbe39d803ecc76d7320fa7cc0bddc11eafc87', '2026-12-21 00:14:40'),
(86, 1, 'includes/tally.php', 'd193b93ad6ea365f0bc76dd2b362007127290f33ccd3515e4e6b4ef4b915b99d', '2026-12-21 00:14:40'),
(87, 1, 'includes/totp.php', 'e6a887beb65a1e2e0b671425acd524e41598b3898123a5598ae9effe7d9b2338', '2026-12-21 00:14:40'),
(88, 1, 'includes/validator.php', 'a21db91779c134d73b41328e3e8fe03b1b4db4167dadd244ccc0b45bcca22713', '2026-12-21 00:14:40'),
(89, 1, 'includes/voting.php', 'd29b7702c7f51e9c61ffe9f3beb4e15f09276338e3f95be7fdffc38c4a4de155', '2026-12-21 00:14:40'),
(90, 1, 'index.php', '1a712fb0bfb7b9d2754f80c5aa810bda02ffa288f12904f14c310d0fde452b12', '2026-12-21 00:14:40'),
(91, 1, 'kiosk/_kiosk.php', 'e9db846a60417190566e40dae22d3243e8f64f22d2ebf1f9fda2c9c086325117', '2026-12-21 00:14:40'),
(92, 1, 'kiosk/ballot.php', '8ac5b55737da5a602f0bcf646bdd8d2f7147b09093242c71caaa3da86670e918', '2026-12-21 00:14:40'),
(93, 1, 'kiosk/cast.php', 'a1e4566f3d6c8276887b047567c9819739d5b6eb3e9583d63d7a9d4d7d0e9989', '2026-12-21 00:14:40'),
(94, 1, 'kiosk/end.php', 'bb704d697c3410eb4274fc9c3ca4c5f6d45f55951caeea102502293c5c282c92', '2026-12-21 00:14:40'),
(95, 1, 'kiosk/heartbeat.php', '2216971d28f79cf4c16a5ce931fcfec15f3ec36aec57f44cbc28f3ed0e0bca9b', '2026-12-21 00:14:40'),
(96, 1, 'kiosk/help.php', '5d6c56c0e378d035089feba08a8aa36c341d22d51acd017d6fea63d7470d5e73', '2026-12-21 00:14:40'),
(97, 1, 'kiosk/index.php', '947fd920315b2b3d4aa4e766ef2d1553f8cd35640f7a29a02098c541589262ff', '2026-12-21 00:14:40'),
(98, 1, 'kiosk/register.php', 'eea3adffcb3129bfd5dfe6f9504c831d6be01f203e9b2c2b77bf795936446579', '2026-12-21 00:14:40'),
(99, 1, 'kiosk/review.php', '02e5b9ac3017d46a5a2a755e91abb6ea1f2df3bbcff50f5e71ca6c9afa3cd884', '2026-12-21 00:14:40'),
(100, 1, 'kiosk/thanks.php', '1603e4b91ed654a228cf9b24248ced6d04c0ce50c69f1799dbbe9c3c9ebdc760', '2026-12-21 00:14:40'),
(101, 1, 'member/candidate.php', '756c4f52bc02b7d872dd8536c855f71dd0af6f7ae8ef2591e076fac01a81a92a', '2026-12-21 00:14:40'),
(102, 1, 'member/candidates.php', '2dcccc531b468a050ab478d8332c78d12ed44c94f278ce26657f036eb90b4d53', '2026-12-21 00:14:40'),
(103, 1, 'member/index.php', '9b22525684f2c4612c8a87a711e4a1ee44b1af952f0406b9b91d8119850aa8df', '2026-12-21 00:14:40'),
(104, 1, 'member/published.php', '4eea3c7d967f829e68f9359127cd3f9e8a691b6a339e1cabbddbd9f8f142b18c', '2026-12-21 00:14:40'),
(105, 1, 'member/results.php', 'eba503e3492a091538970c48530f1fe3e06f89f908a0a9f591b01f579d69e77b', '2026-12-21 00:14:40'),
(106, 1, 'member/track.php', 'beadf040ca29942b839fc0e653c20436dd65a2c7e2edd3bf0fdb443998853663', '2026-12-21 00:14:40'),
(107, 1, 'officer/help_api.php', '6cbbda76a7c0ac2b6001dd0615b90bd0c19cf887e1ece1cbb15828c3fea64736', '2026-12-21 00:14:40'),
(108, 1, 'officer/help_queue.php', '03afa58d64f25177118b3278d09ba03627b1ac09cf9c73a687d12cc45616bfcd', '2026-12-21 00:14:40'),
(109, 1, 'officer/passes.php', '38b2f8a96f1ab4822818b24d93e5e4b680707626feb12e06b71137ba64c19b93', '2026-12-21 00:14:40'),
(110, 1, 'officer/verify.php', 'd8434eafe4851e8ef76dc8bb838f8053d1d46ac85da746fa49ae159817f3b9f2', '2026-12-21 00:14:40'),
(111, 1, 'superadmin/_tabs.php', '633021fb37c81b00aebea42608c4aae6467125454916814c91d3edc59a4cedb2', '2026-12-21 00:14:40'),
(112, 1, 'superadmin/access.php', '6b2162ea3ebc7375f13e02b5ba5fb1430cc3ab942633dab93f4d9d8f7fd65241', '2026-12-21 00:14:40'),
(113, 1, 'superadmin/audit.php', '53db4410f0b6c089e5dcc3598aaed1feed98c170ec28a7b1db31d029a51e0e5f', '2026-12-21 00:14:40'),
(114, 1, 'superadmin/databases.php', '5c1b9b50fc599d541192e53ce1a452d79aecd759533ff6c2cdba4bb7c6067199', '2026-12-21 00:14:40'),
(115, 1, 'superadmin/index.php', '89e3b73a18a32f47428f7d69200129bb0f415403757881297fb129115303ee79', '2026-12-21 00:14:40'),
(116, 1, 'superadmin/user_edit.php', '5391a987347fb928cb4af4c579f1ba0606ef7c5aae51bf51542594b5488ed1f1', '2026-12-21 00:14:40'),
(117, 1, 'superadmin/users.php', '56c6ee7a0cb368da5cbdd1e635d31bbe37868a3b861f8b4efa50e6451782c93c', '2026-12-21 00:14:40'),
(118, 1, 'vote/_common.php', '32be9069786749ebf16a4d5ee2ce5686f758d5aa316b3d01b8bd8db667ff4872', '2026-12-21 00:14:40'),
(119, 1, 'vote/ballot.php', '113c47963a87e931b0ebd55ce09acd0766e2839c9f3ca0a199dd2da2225d7ac2', '2026-12-21 00:14:40'),
(120, 1, 'vote/cast.php', 'fa8ad05229af15f22dbf24bcd61afaef3406e583893f45835f97ab8cd57b481f', '2026-12-21 00:14:40'),
(121, 1, 'vote/index.php', '9c701a986862f3afecf042a9467d9353f6f6aeea3965ef6d878a88a2815f9d5e', '2026-12-21 00:14:40'),
(122, 1, 'vote/login.php', '7ccf57d969997e03acfc1eedaba17aff354155675e89ac8d28591344d40fb38f', '2026-12-21 00:14:40'),
(123, 1, 'vote/logout.php', '4a7698572d89e8bb30541e6b234ce3cd3a80bfa617021ba05fdbe85c69086ac6', '2026-12-21 00:14:40'),
(124, 1, 'vote/otp.php', '4f7975ddd5fd26a5f1652b4948e5f34cc9d685700229149b75f9b2cb67a6cbfb', '2026-12-21 00:14:40'),
(125, 1, 'vote/receipt.php', '368545818dffc108ff3fd82a162c1499344bc292aa0515aea846f6cb6e597fa9', '2026-12-21 00:14:40'),
(126, 1, 'vote/review.php', 'b83c93f440fd34f88ae473bda06eaf504e96e29dd0db47552e30442f6bf208d7', '2026-12-21 00:14:40');

INSERT INTO `incidents` (`id`, `coop_id`, `election_id`, `incident_type`, `reported_by_name`, `description`, `recorded_by`, `recorded_name`, `recorded_at`, `status`, `resolution`, `resolved_by`, `resolved_name`, `resolved_at`) VALUES
(1, 1, 1, 'incident', 'Danilo Pacquing (Kiosk Officer)', 'Thermal printer at Kiosk 2 ran out of paper. Two members received their tracking code on screen only.', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40', 'resolved', 'Paper roll replaced. Members were told they can copy the code from the screen or check their ballot later with the member number.', 3, 'Rosario Dimaculangan', '2026-12-21 00:14:40');

INSERT INTO `key_shares` (`id`, `election_id`, `user_id`, `holder_name`, `share_x`, `sealed_share`, `created_at`) VALUES
(1, 1, 3, 'Rosario Dimaculangan', 1, 'GF10IzV1kNVQ0+rjbU0WarxCdOLUrUK+VD5WlSlHFU1ojgUO4YC1l/R9Yp5iISgvQaAZeD919LDGsU1Pgpz9UUvL8U5viyxF3xuX+cgQzCDI', '2026-12-21 00:14:40'),
(2, 1, 4, 'Benjamin Alcantara', 2, 'UDK3KjlbY4sWOceD4xpIh62HE6/XKC6cC+Gfjy4/yz/Sxew9+kSZTRu4VyvriGzdZbHWZQjIjcW8pdLu8RW7VuzlPMGNtWRiZMneqfk9G6Cb', '2026-12-21 00:14:40'),
(3, 1, 5, 'Imelda Sarmiento', 3, 'E7x3gbLcztgBpFAigaAVhnpb5gVV3vy+oj90Yx7fFmV1vRWmMWVWX1Gj2fymAC+MGGr6irmT/f4xUzLlh06k6KBNP5CiRKvdbSXFr30+LCSb', '2026-12-21 00:14:40');

INSERT INTO `kiosk_passes` (`id`, `election_id`, `member_id`, `code_hash`, `issued_by`, `issued_at`, `expires_at`, `status`, `kiosk_id`, `started_at`, `used_on`, `assisted`) VALUES
(1, 1, 16, '0eb097fe06fd404a9b87dfb5d73dd64e0993212e416bd5819641874045d28af5', 6, '2026-12-21 00:14:40', '2026-12-21 00:14:40', 'used', 1, '2026-12-21 00:14:40', '2026-12-21', 0),
(2, 1, 17, 'ae3cf653393e5eb599080b672ea9aba0c7a2b2ce702b892d1a0eb8fa985594fb', 6, '2026-12-21 00:14:40', '2026-12-21 00:14:40', 'used', 2, '2026-12-21 00:14:40', '2026-12-21', 0),
(3, 1, 18, '54004c58953c5315dd2d4cc9fa1995cb0f26104cd493d9a7db553b8b3eea4b5a', 6, '2026-12-21 00:14:40', '2026-12-21 00:14:40', 'used', 1, '2026-12-21 00:14:40', '2026-12-21', 0),
(4, 1, 19, 'b8c9258a84dfc3d6dba8831b01c6fa5ebb74aea53d8347c52ed4c5be10938521', 6, '2026-12-21 00:14:40', '2026-12-21 00:14:40', 'used', 2, '2026-12-21 00:14:40', '2026-12-21', 0),
(5, 1, 20, '217b3d0f1902e6d16de19a9edda31b3be17894572d6a61d5f197698c40692d3d', 6, '2026-12-21 00:14:40', '2026-12-21 00:14:40', 'used', 1, '2026-12-21 00:14:40', '2026-12-21', 0);

INSERT INTO `kiosks` (`id`, `coop_id`, `name`, `location`, `device_key_hash`, `reg_code_hash`, `reg_expires_at`, `registered_at`, `last_seen_at`, `is_active`, `created_at`) VALUES
(1, 1, 'Kiosk 1', 'Function hall, ground floor, left', NULL, '1430fa60b041d01d2ee10b4a5fe4ffacb43bec7ab069657e1c7b3f9e1780ebd5', '2027-12-31 23:59:59', NULL, NULL, 1, '2026-12-20 08:00:00'),
(2, 1, 'Kiosk 2', 'Function hall, ground floor, right', NULL, '3a8214c846aaaeaccb133434b24079ad0cecbbb98964e826713392ec61402916', '2027-12-31 23:59:59', NULL, NULL, 1, '2026-12-20 08:00:00');

INSERT INTO `member_areas` (`id`, `coop_id`, `code`, `name`) VALUES
(1, 1, 'NORTH', 'North District'),
(2, 1, 'SOUTH', 'South District'),
(3, 1, 'CENTRAL', 'Central District');

INSERT INTO `members` (`id`, `coop_id`, `member_no`, `last_name`, `first_name`, `middle_name`, `suffix`, `birth_date`, `mobile`, `email`, `area_id`, `membership_type`, `status`, `date_admitted`, `share_capital`, `loan_status`, `is_pwd`, `photo_file`, `created_at`, `updated_at`) VALUES
(1, 1, '2010-0001', 'Santos', 'Maria', 'Abella', '', '1948-01-10', '09175551000', 'maria.santos0@example.com', 1, 'regular', 'active', '2005-01-15', '2000.00', 'none', 0, 'ab69b996eb5cd3787b8f5e77.jpg', '2026-12-20 08:00:00', NULL),
(2, 1, '2010-0002', 'Flores', 'Jose', 'Bacus', '', '1966-02-02', '09175551001', 'jose.flores1@example.com', 2, 'regular', 'active', '2006-02-15', '2837.00', 'current', 0, '563f881a24e37ad92faa3970.jpg', '2026-12-20 08:00:00', NULL),
(3, 1, '2010-0003', 'Lim', 'Ana', 'Cortes', '', '1967-03-03', '09175551002', 'ana.lim2@example.com', 3, 'regular', 'active', '2007-03-15', '3674.00', 'current', 0, '1ebb09c4106c82def6939ddd.jpg', '2026-12-20 08:00:00', NULL),
(4, 1, '2010-0004', 'Pascual', 'Pedro', 'Dumaguete', '', '1968-04-04', '09175551003', 'pedro.pascual3@example.com', 1, 'regular', 'active', '2008-04-15', '4511.00', 'none', 0, 'f71c53df19400c29faca82c8.jpg', '2026-12-20 08:00:00', NULL),
(5, 1, '2010-0005', 'Domingo', 'Luz', 'Escaño', '', '1969-05-05', '09175551004', 'luz.domingo4@example.com', 2, 'regular', 'active', '2009-05-15', '5348.00', 'current', 0, '3eac6617123d98cfe0389bbb.jpg', '2026-12-20 08:00:00', NULL),
(6, 1, '2010-0006', 'Mendoza', 'Ramon', 'Fuentes', '', '1953-06-15', '09175551005', 'ramon.mendoza5@example.com', 3, 'regular', 'active', '2010-06-15', '6185.00', 'current', 0, '460463646f20da95c01a701c.jpg', '2026-12-20 08:00:00', NULL),
(7, 1, '2010-0007', 'Navarro', 'Elena', 'Gomez', '', '1971-07-07', '09175551006', 'elena.navarro6@example.com', 1, 'regular', 'active', '2011-07-15', '7022.00', 'none', 0, 'de5f9e3b24482465bca916d8.jpg', '2026-12-20 08:00:00', NULL),
(8, 1, '2010-0008', 'Lopez', 'Carlos', 'Hernandez', '', '1972-08-08', '09175551007', 'carlos.lopez7@example.com', 2, 'regular', 'active', '2012-08-15', '7859.00', 'current', 0, 'd77fa3302b8377d70285c5ff.jpg', '2026-12-20 08:00:00', NULL),
(9, 1, '2010-0009', 'Manalo', 'Teresa', 'Ilagan', '', '1973-09-09', '09175551008', 'teresa.manalo8@example.com', 3, 'regular', 'active', '2013-09-15', '8696.00', 'current', 1, '477f512c4d97def23594d8a8.jpg', '2026-12-20 08:00:00', NULL),
(10, 1, '2010-0010', 'Bautista', 'Antonio', 'Jimenez', '', '1974-10-10', '09175551009', 'antonio.bautista9@example.com', 1, 'regular', 'active', '2014-01-15', '9533.00', 'none', 0, '318dda24ea66d7cefd9b5cc0.jpg', '2026-12-20 08:00:00', NULL),
(11, 1, '2010-0011', 'Aquino', 'Rosa', 'Abella', '', '1958-02-11', '09175551010', 'rosa.aquino10@example.com', 2, 'regular', 'active', '2015-02-15', '10370.00', 'current', 0, '13a1aa1fb9fdf6f01ff509a4.jpg', '2026-12-20 08:00:00', NULL),
(12, 1, '2010-0012', 'Tan', 'Miguel', 'Bacus', '', '1976-12-12', '09175551011', 'miguel.tan11@example.com', 3, 'regular', 'active', '2016-03-15', '11207.00', 'current', 0, '1d935e2e896c79b5bdb465d6.jpg', '2026-12-20 08:00:00', NULL),
(13, 1, '2010-0013', 'Ocampo', 'Linda', 'Cortes', 'Jr.', '1977-01-13', '09175551012', 'linda.ocampo12@example.com', 1, 'regular', 'active', '2017-04-15', '12044.00', 'none', 0, 'fbfc97f447b05e93781458f4.jpg', '2026-12-20 08:00:00', NULL),
(14, 1, '2010-0014', 'Reyes', 'Ernesto', 'Dumaguete', '', '1978-02-14', '09175551013', 'ernesto.reyes13@example.com', 2, 'regular', 'active', '2018-05-15', '12881.00', 'current', 0, 'ad0a5aef016940687a99829e.jpg', '2026-12-20 08:00:00', NULL),
(15, 1, '2010-0015', 'Ramos', 'Grace', 'Escaño', '', '1979-03-15', '09175551014', 'grace.ramos14@example.com', 3, 'regular', 'active', '2019-06-15', '13718.00', 'current', 0, '42e9d45b9787ad44f80c1c47.jpg', '2026-12-20 08:00:00', NULL),
(16, 1, '2010-0016', 'Gonzales', 'Rodrigo', 'Fuentes', '', '1951-07-16', '09175551015', 'rodrigo.gonzales15@example.com', 1, 'regular', 'active', '2020-07-15', '14555.00', 'none', 0, '104ee7c4e7ada729a484a4d9.jpg', '2026-12-20 08:00:00', NULL),
(17, 1, '2010-0017', 'Morales', 'Lourdes', 'Gomez', '', '1981-05-17', '09175551016', 'lourdes.morales16@example.com', 2, 'regular', 'active', '2021-08-15', '15392.00', 'current', 0, '0934aadfa1aea81ad53bcf5b.jpg', '2026-12-20 08:00:00', NULL),
(18, 1, '2010-0018', 'Ignacio', 'Fernando', 'Hernandez', '', '1982-06-18', '09175551017', 'fernando.ignacio17@example.com', 3, 'regular', 'active', '2022-09-15', '16229.00', 'current', 0, 'a489319b01c614e200a39921.jpg', '2026-12-20 08:00:00', NULL),
(19, 1, '2010-0019', 'Torres', 'Cristina', 'Ilagan', '', '1983-07-19', '09175551018', 'cristina.torres18@example.com', 1, 'regular', 'active', '2023-01-15', '17066.00', 'none', 0, '03f5395ea071427ba2813359.jpg', '2026-12-20 08:00:00', NULL),
(20, 1, '2010-0020', 'Dela Cruz', 'Eduardo', 'Jimenez', '', '1984-08-20', '09175551019', 'eduardo.delacruz19@example.com', 2, 'regular', 'active', '2024-02-15', '17903.00', 'current', 0, '66fc906524ac94d90a2ee62b.jpg', '2026-12-20 08:00:00', NULL),
(21, 1, '2010-0021', 'Cabrera', 'Josefina', 'Abella', '', '1956-03-12', '09175551020', 'josefina.cabrera20@example.com', 3, 'regular', 'active', '2005-03-15', '18740.00', 'current', 0, '13d44e2814748942ab6e0e60.jpg', '2026-12-20 08:00:00', NULL),
(22, 1, '2010-0022', 'Soriano', 'Alfredo', 'Bacus', '', '1986-10-22', '09175551021', 'alfredo.soriano21@example.com', 1, 'regular', 'active', '2006-04-15', '19577.00', 'delinquent', 0, '5d728663a9995b2ae42a2272.jpg', '2026-12-20 08:00:00', NULL),
(23, 1, '2010-0023', 'Garcia', 'Marites', 'Cortes', '', '1987-11-23', '09175551022', 'marites.garcia22@example.com', 2, 'regular', 'active', '2007-05-15', '20414.00', 'current', 0, 'f8f0c478f168813d6565560b.jpg', '2026-12-20 08:00:00', NULL),
(24, 1, '2010-0024', 'Castro', 'Rogelio', 'Dumaguete', '', '1988-12-24', '09175551023', 'rogelio.castro23@example.com', 3, 'regular', 'active', '2008-06-15', '21251.00', 'current', 0, '0bbcd9158fa5095db7c65b69.jpg', '2026-12-20 08:00:00', NULL),
(25, 1, '2010-0025', 'Fernandez', 'Norma', 'Escaño', '', '1989-01-25', '09175551024', 'norma.fernandez24@example.com', 1, 'regular', 'active', '2009-07-15', '22088.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(26, 1, '2010-0026', 'Aguilar', 'Arnel', 'Fuentes', '', '1949-08-17', '09175551025', 'arnel.aguilar25@example.com', 2, 'regular', 'active', '2010-08-15', '22925.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(27, 1, '2010-0027', 'Cruz', 'Leonora', 'Gomez', '', '1991-03-27', '09175551026', 'leonora.cruz26@example.com', 3, 'regular', 'active', '2011-09-15', '23762.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(28, 1, '2010-0028', 'Villanueva', 'Rolando', 'Hernandez', '', '1992-04-01', '09175551027', 'rolando.villanueva27@example.com', 1, 'regular', 'active', '2012-01-15', '24599.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(29, 1, '2010-0029', 'Rivera', 'Divina', 'Ilagan', '', '1993-05-02', '09175551028', 'divina.rivera28@example.com', 2, 'regular', 'active', '2013-02-15', '25436.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(30, 1, '2010-0030', 'Salazar', 'Jaime', 'Jimenez', '', '1994-06-03', '09175551029', 'jaime.salazar29@example.com', 3, 'regular', 'active', '2014-03-15', '26273.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(31, 1, '2010-0031', 'Santos', 'Maria', 'Abella', '', '1954-04-13', '09175551030', 'maria.santos30@example.com', 1, 'regular', 'active', '2015-04-15', '27110.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(32, 1, '2010-0032', 'Flores', 'Jose', 'Bacus', '', '1966-08-05', '09175551031', 'jose.flores31@example.com', 2, 'regular', 'active', '2016-05-15', '27947.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(33, 1, '2010-0033', 'Lim', 'Ana', 'Cortes', '', '1967-09-06', '09175551032', 'ana.lim32@example.com', 3, 'regular', 'active', '2017-06-15', '28784.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(34, 1, '2010-0034', 'Pascual', 'Pedro', 'Dumaguete', '', '1968-10-07', '09175551033', 'pedro.pascual33@example.com', 1, 'regular', 'active', '2018-07-15', '29621.00', 'none', 1, NULL, '2026-12-20 08:00:00', NULL),
(35, 1, '2010-0035', 'Domingo', 'Luz', 'Escaño', '', '1969-11-08', '09175551034', 'luz.domingo34@example.com', 2, 'regular', 'active', '2019-08-15', '30458.00', 'delinquent', 0, NULL, '2026-12-20 08:00:00', NULL),
(36, 1, '2010-0036', 'Mendoza', 'Ramon', 'Fuentes', '', '1959-09-18', '09175551035', 'ramon.mendoza35@example.com', 3, 'regular', 'active', '2020-09-15', '31295.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(37, 1, '2010-0037', 'Navarro', 'Elena', 'Gomez', '', '1971-01-10', '09175551036', 'elena.navarro36@example.com', 1, 'regular', 'active', '2021-01-15', '32132.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(38, 1, '2010-0038', 'Lopez', 'Carlos', 'Hernandez', '', '1972-02-11', '09175551037', 'carlos.lopez37@example.com', 2, 'regular', 'active', '2022-02-15', '32969.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(39, 1, '2010-0039', 'Manalo', 'Teresa', 'Ilagan', '', '1973-03-12', '09175551038', 'teresa.manalo38@example.com', 3, 'regular', 'active', '2023-03-15', '33806.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(40, 1, '2010-0040', 'Bautista', 'Antonio', 'Jimenez', '', '1974-04-13', '09175551039', 'antonio.bautista39@example.com', 1, 'regular', 'active', '2024-04-15', '34643.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(41, 1, '2010-0041', 'Aquino', 'Rosa', 'Abella', '', '1952-05-14', '09175551040', 'rosa.aquino40@example.com', 2, 'regular', 'active', '2005-05-15', '35480.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(42, 1, '2010-0042', 'Tan', 'Miguel', 'Bacus', '', '1976-06-15', '09175551041', 'miguel.tan41@example.com', 3, 'regular', 'active', '2006-06-15', '36317.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(43, 1, '2010-0043', 'Ocampo', 'Linda', 'Cortes', '', '1977-07-16', '09175551042', 'linda.ocampo42@example.com', 1, 'regular', 'active', '2007-07-15', '37154.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(44, 1, '2010-0044', 'Reyes', 'Ernesto', 'Dumaguete', '', '1978-08-17', '09175551043', 'ernesto.reyes43@example.com', 2, 'regular', 'active', '2008-08-15', '37991.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(45, 1, '2010-0045', 'Ramos', 'Grace', 'Escaño', '', '1979-09-18', '09175551044', 'grace.ramos44@example.com', 3, 'regular', 'active', '2009-09-15', '38828.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(46, 1, '2010-0046', 'Gonzales', 'Rodrigo', 'Fuentes', '', '1957-01-10', '09175551045', 'rodrigo.gonzales45@example.com', 1, 'regular', 'active', '2010-01-15', '39665.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(47, 1, '2010-0047', 'Morales', 'Lourdes', 'Gomez', '', '1981-11-20', '09175551046', 'lourdes.morales46@example.com', 2, 'regular', 'active', '2011-02-15', '40502.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(48, 1, '2010-0048', 'Ignacio', 'Fernando', 'Hernandez', '', '1982-12-21', '09175551047', 'fernando.ignacio47@example.com', 3, 'regular', 'active', '2012-03-15', '41339.00', 'delinquent', 0, NULL, '2026-12-20 08:00:00', NULL),
(49, 1, '2010-0049', 'Torres', 'Cristina', 'Ilagan', '', '1983-01-22', '09175551048', 'cristina.torres48@example.com', 1, 'regular', 'active', '2013-04-15', '42176.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(50, 1, '2010-0050', 'Dela Cruz', 'Eduardo', 'Jimenez', '', '1984-02-23', '09175551049', 'eduardo.delacruz49@example.com', 2, 'regular', 'active', '2014-05-15', '43013.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(51, 1, '2010-0051', 'Cabrera', 'Josefina', 'Abella', '', '1950-06-15', '09175551050', 'josefina.cabrera50@example.com', 3, 'regular', 'active', '2015-06-15', '43850.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(52, 1, '2010-0052', 'Soriano', 'Alfredo', 'Bacus', '', '1986-04-25', '09175551051', 'alfredo.soriano51@example.com', 1, 'regular', 'active', '2016-07-15', '44687.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(53, 1, '2010-0053', 'Garcia', 'Marites', 'Cortes', '', '1987-05-26', '09175551052', 'marites.garcia52@example.com', 2, 'regular', 'active', '2017-08-15', '45524.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(54, 1, '2010-0054', 'Castro', 'Rogelio', 'Dumaguete', '', '1988-06-27', '09175551053', 'rogelio.castro53@example.com', 3, 'regular', 'active', '2018-09-15', '46361.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(55, 1, '2010-0055', 'Fernandez', 'Norma', 'Escaño', '', '1989-07-01', '09175551054', 'norma.fernandez54@example.com', 1, 'regular', 'active', '2019-01-15', '47198.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(56, 1, '2010-0056', 'Aguilar', 'Arnel', 'Fuentes', '', '1955-02-11', '09175551055', 'arnel.aguilar55@example.com', 2, 'regular', 'suspended', '2020-02-15', '48035.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(57, 1, '2010-0057', 'Cruz', 'Leonora', 'Gomez', '', '1991-09-03', '09175551056', 'leonora.cruz56@example.com', 3, 'regular', 'deceased', '2021-03-15', '48872.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(58, 1, '2010-0058', 'Villanueva', 'Rolando', 'Hernandez', '', '1992-10-04', '09175551057', 'rolando.villanueva57@example.com', 1, 'associate', 'active', '2022-04-15', '49709.00', 'none', 0, NULL, '2026-12-20 08:00:00', NULL),
(59, 1, '2010-0059', 'Rivera', 'Divina', 'Ilagan', '', '1993-11-05', '09175551058', 'divina.rivera58@example.com', 2, 'associate', 'active', '2023-05-15', '2546.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL),
(60, 1, '2010-0060', 'Salazar', 'Jaime', 'Jimenez', '', '1994-12-06', '09175551059', 'jaime.salazar59@example.com', 3, 'associate', 'active', '2024-06-15', '3383.00', 'current', 0, NULL, '2026-12-20 08:00:00', NULL);

INSERT INTO `position_rules` (`id`, `position_id`, `rule_type`, `rule_value`, `label`) VALUES
(1, 1, 'regular_member', '', 'Must be a regular member'),
(2, 1, 'active_member', '', 'Must be an active member'),
(3, 1, 'no_delinquent_loan', '', 'No delinquent loan'),
(4, 1, 'min_years_member', '5', 'Minimum years as a member: 5 years'),
(5, 1, 'min_share_capital', '10000', 'Minimum paid-up share capital: 10,000.00'),
(6, 1, 'required_training', 'PMES', 'Required training completed: PMES'),
(7, 1, 'manual', '', 'Not related within the third degree to a sitting officer or employee'),
(8, 2, 'regular_member', '', 'Must be a regular member'),
(9, 2, 'active_member', '', 'Must be an active member'),
(10, 2, 'no_delinquent_loan', '', 'No delinquent loan'),
(11, 2, 'min_years_member', '3', 'Minimum years as a member: 3 years'),
(12, 2, 'min_share_capital', '5000', 'Minimum paid-up share capital: 5,000.00'),
(13, 2, 'required_training', 'PMES', 'Required training completed: PMES'),
(14, 2, 'manual', '', 'Not related within the third degree to a sitting officer or employee'),
(15, 3, 'regular_member', '', 'Must be a regular member'),
(16, 3, 'active_member', '', 'Must be an active member'),
(17, 3, 'no_delinquent_loan', '', 'No delinquent loan'),
(18, 3, 'min_years_member', '3', 'Minimum years as a member: 3 years'),
(19, 3, 'min_share_capital', '5000', 'Minimum paid-up share capital: 5,000.00'),
(20, 3, 'required_training', 'PMES', 'Required training completed: PMES'),
(21, 3, 'manual', '', 'Not related within the third degree to a sitting officer or employee');

INSERT INTO `position_seat_terms` (`id`, `position_id`, `rank_from`, `rank_to`, `term_years`) VALUES
(1, 1, 1, 2, 2),
(2, 1, 3, 3, 1);

INSERT INTO `positions` (`id`, `coop_id`, `election_id`, `name`, `description`, `vacancies`, `max_votes`, `display_order`, `term_years`, `area_id`, `area_voters_only`, `tie_rule`, `uncontested_mode`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Board of Directors', 'Three seats this year.', 3, 3, 1, 2, NULL, 0, 'draw_lots', 'vote', '2026-12-20 08:00:00', NULL),
(2, 1, 1, 'Election Committee', 'One seat.', 1, 1, 2, 2, NULL, 0, 'draw_lots', 'vote', '2026-12-20 08:00:00', NULL),
(3, 1, 1, 'Audit Committee', 'One seat.', 1, 1, 3, 2, NULL, 0, 'runoff', 'vote', '2026-12-20 08:00:00', NULL);

INSERT INTO `settings` (`id`, `coop_id`, `skey`, `svalue`, `updated_at`) VALUES
(1, 1, 'languages', 'en,fil', '2026-12-20 00:00:00'),
(2, 1, 'language_names', 'en=English,fil=Filipino,ceb=Cebuano', '2026-12-20 00:00:00');

INSERT INTO `turnout_hourly` (`id`, `election_id`, `hour_start`, `channel`, `votes`) VALUES
(1, 1, '2026-12-21 00:00:00', 'online', 10),
(11, 1, '2026-12-21 00:00:00', 'kiosk', 5);

INSERT INTO `voter_roll` (`id`, `election_id`, `member_id`, `eligible`, `reason`, `area_id`, `override_by`, `override_reason`, `override_at`, `created_at`) VALUES
(1, 1, 26, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(2, 1, 56, 0, 'Status: suspended', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(3, 1, 11, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(4, 1, 41, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(5, 1, 10, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(6, 1, 40, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(7, 1, 21, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(8, 1, 51, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(9, 1, 24, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(10, 1, 54, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(11, 1, 27, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(12, 1, 57, 0, 'Status: deceased', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(13, 1, 20, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(14, 1, 50, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(15, 1, 5, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(16, 1, 35, 0, 'Delinquent loan', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(17, 1, 25, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(18, 1, 55, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(19, 1, 2, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(20, 1, 32, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(21, 1, 23, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(22, 1, 53, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(23, 1, 16, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(24, 1, 46, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(25, 1, 18, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(26, 1, 48, 0, 'Delinquent loan', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(27, 1, 3, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(28, 1, 33, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(29, 1, 8, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(30, 1, 38, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(31, 1, 9, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(32, 1, 39, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(33, 1, 6, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(34, 1, 36, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(35, 1, 17, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(36, 1, 47, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(37, 1, 7, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(38, 1, 37, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(39, 1, 13, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(40, 1, 43, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(41, 1, 4, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(42, 1, 34, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(43, 1, 15, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(44, 1, 45, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(45, 1, 14, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(46, 1, 44, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(47, 1, 29, 1, 'Meets all rules', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(48, 1, 59, 0, 'Associate member', 2, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(49, 1, 30, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(50, 1, 60, 0, 'Associate member', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(51, 1, 1, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(52, 1, 31, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(53, 1, 22, 0, 'Delinquent loan', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(54, 1, 52, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(55, 1, 12, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(56, 1, 42, 1, 'Meets all rules', 3, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(57, 1, 19, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(58, 1, 49, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(59, 1, 28, 1, 'Meets all rules', 1, NULL, NULL, NULL, '2026-12-21 00:14:40'),
(60, 1, 58, 0, 'Associate member', 1, NULL, NULL, NULL, '2026-12-21 00:14:40');

INSERT INTO `voter_status` (`id`, `election_id`, `member_id`, `has_voted`, `channel`, `voted_on`) VALUES
(1, 1, 26, 0, NULL, NULL),
(2, 1, 11, 1, 'online', '2026-12-21'),
(3, 1, 41, 0, NULL, NULL),
(4, 1, 10, 1, 'online', '2026-12-21'),
(5, 1, 40, 0, NULL, NULL),
(6, 1, 21, 0, NULL, NULL),
(7, 1, 51, 0, NULL, NULL),
(8, 1, 24, 0, NULL, NULL),
(9, 1, 54, 0, NULL, NULL),
(10, 1, 27, 0, NULL, NULL),
(11, 1, 20, 1, 'kiosk', '2026-12-21'),
(12, 1, 50, 0, NULL, NULL),
(13, 1, 5, 0, NULL, NULL),
(14, 1, 25, 0, NULL, NULL),
(15, 1, 55, 0, NULL, NULL),
(16, 1, 2, 0, NULL, NULL),
(17, 1, 32, 0, NULL, NULL),
(18, 1, 23, 0, NULL, NULL),
(19, 1, 53, 0, NULL, NULL),
(20, 1, 16, 1, 'kiosk', '2026-12-21'),
(21, 1, 46, 0, NULL, NULL),
(22, 1, 18, 1, 'kiosk', '2026-12-21'),
(23, 1, 3, 0, NULL, NULL),
(24, 1, 33, 0, NULL, NULL),
(25, 1, 8, 1, 'online', '2026-12-21'),
(26, 1, 38, 0, NULL, NULL),
(27, 1, 9, 1, 'online', '2026-12-21'),
(28, 1, 39, 0, NULL, NULL),
(29, 1, 6, 1, 'online', '2026-12-21'),
(30, 1, 36, 0, NULL, NULL),
(31, 1, 17, 1, 'kiosk', '2026-12-21'),
(32, 1, 47, 0, NULL, NULL),
(33, 1, 7, 1, 'online', '2026-12-21'),
(34, 1, 37, 0, NULL, NULL),
(35, 1, 13, 1, 'online', '2026-12-21'),
(36, 1, 43, 0, NULL, NULL),
(37, 1, 4, 0, NULL, NULL),
(38, 1, 34, 0, NULL, NULL),
(39, 1, 15, 1, 'online', '2026-12-21'),
(40, 1, 45, 0, NULL, NULL),
(41, 1, 14, 1, 'online', '2026-12-21'),
(42, 1, 44, 0, NULL, NULL),
(43, 1, 29, 0, NULL, NULL),
(44, 1, 30, 0, NULL, NULL),
(45, 1, 1, 0, NULL, NULL),
(46, 1, 31, 0, NULL, NULL),
(47, 1, 52, 0, NULL, NULL),
(48, 1, 12, 1, 'online', '2026-12-21'),
(49, 1, 42, 0, NULL, NULL),
(50, 1, 19, 1, 'kiosk', '2026-12-21'),
(51, 1, 49, 0, NULL, NULL),
(52, 1, 28, 0, NULL, NULL);

SET FOREIGN_KEY_CHECKS = 1;
