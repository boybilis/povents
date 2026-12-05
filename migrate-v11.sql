-- POVents v11: admin-issued, single-use event-plan vouchers.
CREATE TABLE IF NOT EXISTS plan_vouchers (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(24) NOT NULL,
  pricing_plan_id BIGINT UNSIGNED NOT NULL,
  assigned_user_id BIGINT UNSIGNED NOT NULL,
  created_by BIGINT UNSIGNED NOT NULL,
  credits INT UNSIGNED NOT NULL DEFAULT 1,
  expires_at DATETIME NULL,
  redeemed_at DATETIME NULL,
  redeemed_by BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plan_vouchers_code (code),
  KEY idx_plan_vouchers_assigned (assigned_user_id, redeemed_at),
  KEY idx_plan_vouchers_plan (pricing_plan_id),
  KEY idx_plan_vouchers_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
