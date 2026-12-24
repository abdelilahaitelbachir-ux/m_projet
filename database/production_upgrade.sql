USE `airfly.1`;

-- Run once after backing up the database. Safe to re-run for the CREATE TABLE statements.
ALTER TABLE users ADD COLUMN IF NOT EXISTS session_version INT NOT NULL DEFAULT 1;
ALTER TABLE flights ADD COLUMN IF NOT EXISTS flight_number VARCHAR(12) NULL;
UPDATE flights SET flight_number=CONCAT('AF',LPAD(id,5,'0')) WHERE flight_number IS NULL;
UPDATE users SET password='$2y$12$UGKz4RlVz/c2ncmquJ/itucQ4/HX3vkNLBDbCcr.tPwjqtuWWUJz2' WHERE email='admin@airfly.test' AND role='admin' AND password='$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';
ALTER TABLE seats MODIFY status ENUM('available','held','booked') NOT NULL DEFAULT 'available';
ALTER TABLE bookings MODIFY status ENUM('pending_payment','confirmed','cancelled','expired','payment_failed') NOT NULL DEFAULT 'pending_payment';
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS hold_expires_at DATETIME NULL;
ALTER TABLE bookings ADD COLUMN IF NOT EXISTS paid_at DATETIME NULL;

CREATE UNIQUE INDEX uq_flights_flight_number ON flights(flight_number);

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  provider VARCHAR(20) NOT NULL DEFAULT 'stripe',
  status ENUM('creating','pending','paid','failed','expired','cancelled','refund_pending','refund_failed','refunded') NOT NULL DEFAULT 'creating',
  amount DECIMAL(12,2) NOT NULL,
  currency CHAR(3) NOT NULL DEFAULT 'mad',
  stripe_session_id VARCHAR(255) NULL UNIQUE,
  stripe_payment_intent_id VARCHAR(255) NULL,
  stripe_refund_id VARCHAR(255) NULL,
  checkout_url TEXT NULL,
  idempotency_key VARCHAR(255) NULL UNIQUE,
  paid_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_payment_booking (booking_id),
  CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stripe_webhook_events (
  event_id VARCHAR(255) PRIMARY KEY,
  event_type VARCHAR(120) NOT NULL,
  received_at DATETIME NOT NULL,
  INDEX idx_webhook_received (received_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  action_type VARCHAR(80) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id BIGINT NULL,
  metadata_json JSON NULL,
  ip_address VARCHAR(45) NOT NULL,
  user_agent VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_audit_admin_date (admin_id,created_at),
  INDEX idx_audit_entity_date (entity_type,entity_id,created_at),
  CONSTRAINT fk_audit_admin FOREIGN KEY (admin_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  requested_at DATETIME NOT NULL,
  INDEX idx_reset_request_ip_time (ip_hash,requested_at),
  INDEX idx_reset_request_email_time (email_hash,requested_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_tokens (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reset_user_expiry (user_id,expires_at),
  CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS security_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  event_type VARCHAR(80) NOT NULL,
  identifier_hash CHAR(64) NULL,
  ip_hash CHAR(64) NOT NULL,
  user_agent VARCHAR(500) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_security_event_date (event_type,created_at),
  INDEX idx_security_ip_date (ip_hash,created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS login_throttles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  identifier_hash CHAR(64) NOT NULL,
  ip_hash CHAR(64) NOT NULL,
  failed_count INT NOT NULL DEFAULT 0,
  first_failed_at DATETIME NOT NULL,
  last_failed_at DATETIME NOT NULL,
  blocked_until DATETIME NULL,
  UNIQUE KEY uq_login_identifier_ip (identifier_hash,ip_hash),
  INDEX idx_login_blocked (blocked_until)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS email_outbox (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  message_type VARCHAR(80) NOT NULL,
  status ENUM('queued','processing','sent','failed') NOT NULL DEFAULT 'queued',
  attempts INT NOT NULL DEFAULT 0,
  last_error VARCHAR(500) NULL,
  locked_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  sent_at DATETIME NULL,
  UNIQUE KEY uq_outbox_booking_type (booking_id,message_type),
  INDEX idx_outbox_status_created (status,created_at),
  CONSTRAINT fk_outbox_booking FOREIGN KEY (booking_id) REFERENCES bookings(id)
) ENGINE=InnoDB;

-- Workload-oriented indexes. Existing indexes are retained.
CREATE INDEX idx_bookings_user_status_date ON bookings(user_id,status,created_at,id);
CREATE INDEX idx_bookings_flight_status ON bookings(flight_id,status);
CREATE INDEX idx_flights_route_departure_status ON flights(origin,destination,departure_at,status);
CREATE INDEX idx_flights_departure_status ON flights(departure_at,status);
CREATE INDEX idx_seats_flight_status_class ON seats(flight_id,status,class,id);
CREATE INDEX idx_booking_seats_seat_booking ON booking_seats(seat_id,booking_id);

-- Audit records are append-only for the application's DB account.
-- For stronger immutability, grant the app account INSERT/SELECT only on this table (no UPDATE/DELETE).

-- Prevent accidental mutation of audit history. Run this migration once.
DELIMITER $$
CREATE TRIGGER trg_audit_no_update BEFORE UPDATE ON admin_audit_logs FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit log is append-only'; END$$
CREATE TRIGGER trg_audit_no_delete BEFORE DELETE ON admin_audit_logs FOR EACH ROW BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Audit log is append-only'; END$$
DELIMITER ;
