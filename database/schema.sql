-- =====================================================================
--  CARETAKER GO — multi-account SaaS for family-owned rental blocks
--  One database; every account-owned row carries account_id.
--    az_   Azania (platform owner): admins, settings, plan invoices, tickets, announcements, audit
--    acc_  Accounts (landlord businesses), their users, branding, sequences, notifications
--    ppt_  Property: properties, units, tenants, tenancies, recurring charges, meter readings
--    bil_  Billing: rent bills, lines, payments, allocations
--    ops_  Operations: repair requests, expenses, notices, outgoing messages
--    sys_  System: rate limits, files, sessions
-- =====================================================================
SET NAMES utf8mb4;

-- ---------------- Azania ----------------
CREATE TABLE az_admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('owner','support','finance') NOT NULL DEFAULT 'support',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_settings (
  skey VARCHAR(60) PRIMARY KEY,
  svalue TEXT NULL,
  label VARCHAR(160) NULL,
  grp VARCHAR(40) NOT NULL DEFAULT 'plan',
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_announcements (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  body TEXT NULL,
  tone ENUM('info','success','warning','promo') NOT NULL DEFAULT 'info',
  audience ENUM('all','free','premium','trial') NOT NULL DEFAULT 'all',
  link_url VARCHAR(255) NULL,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_announcement_dismissals (
  announcement_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (announcement_id, user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_audit (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  actor_type ENUM('azania','user','tenant','system') NOT NULL,
  actor_id INT UNSIGNED NULL,
  account_id INT UNSIGNED NULL,
  action VARCHAR(60) NOT NULL,
  summary VARCHAR(255) NOT NULL,
  ip VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_audit_acc (account_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Accounts ----------------
CREATE TABLE acc_accounts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  uuid CHAR(36) NOT NULL UNIQUE,
  code VARCHAR(12) NOT NULL UNIQUE,                 -- short code used in the tenant portal link
  name VARCHAR(120) NOT NULL,                       -- e.g. "Kamau Flats"
  slogan VARCHAR(160) NULL,
  logo_path VARCHAR(255) NULL,
  palette VARCHAR(30) NOT NULL DEFAULT 'battle',
  color_primary CHAR(7) NOT NULL DEFAULT '#0D98FF',
  color_nav CHAR(7) NOT NULL DEFAULT '#000000',
  color_soft CHAR(7) NOT NULL DEFAULT '#F4F7FB',
  phone VARCHAR(30) NULL,
  email VARCHAR(160) NULL,
  town VARCHAR(80) NULL,
  plan ENUM('free','premium') NOT NULL DEFAULT 'free',
  plan_status ENUM('active','trial','past_due','lapsed','comped') NOT NULL DEFAULT 'active',
  trial_ends_at DATETIME NULL,
  comped_until DATE NULL,
  premium_since DATETIME NULL,
  status ENUM('active','suspended','closed') NOT NULL DEFAULT 'active',
  suspended_reason VARCHAR(255) NULL,
  onboarding_step TINYINT UNSIGNED NOT NULL DEFAULT 0,  -- 0 profile, 1 property, 2 units, 3 done
  invoice_day TINYINT UNSIGNED NOT NULL DEFAULT 1,
  due_day TINYINT UNSIGNED NOT NULL DEFAULT 5,
  late_fee_type ENUM('none','fixed','percent') NOT NULL DEFAULT 'none',
  late_fee_value DECIMAL(10,2) NOT NULL DEFAULT 0,
  late_fee_grace_days TINYINT UNSIGNED NOT NULL DEFAULT 5,
  water_rate DECIMAL(10,2) NOT NULL DEFAULT 0,          -- KSh per m³ (premium metered billing)
  mpesa_type ENUM('none','paybill','till') NOT NULL DEFAULT 'none',
  mpesa_number VARCHAR(20) NULL,
  mpesa_live TINYINT(1) NOT NULL DEFAULT 0,             -- 0 = test mode
  mpesa_creds TEXT NULL,                                -- encrypted JSON (consumer key/secret, passkey)
  receipt_footer VARCHAR(255) NULL,
  notes_azania TEXT NULL,
  last_active_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_acc_plan (plan, plan_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE acc_users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  phone VARCHAR(30) NULL,
  password_hash VARCHAR(255) NULL,
  role ENUM('owner','manager','caretaker') NOT NULL DEFAULT 'caretaker',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  invite_token_hash CHAR(64) NULL,
  invite_expires_at DATETIME NULL,
  reset_token_hash CHAR(64) NULL,
  reset_expires_at DATETIME NULL,
  theme ENUM('system','light','dark') NOT NULL DEFAULT 'system',
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_acc (account_id),
  CONSTRAINT fk_user_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE acc_sequences (
  account_id INT UNSIGNED NOT NULL,
  skey VARCHAR(20) NOT NULL,
  next_value INT UNSIGNED NOT NULL DEFAULT 1,
  PRIMARY KEY (account_id, skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE acc_notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NULL,                         -- NULL = all users of the account
  title VARCHAR(160) NOT NULL,
  body VARCHAR(255) NULL,
  icon VARCHAR(40) NULL,
  link_url VARCHAR(255) NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notif (account_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- subscription invoices from Azania to accounts (KSh per active unit)
CREATE TABLE az_plan_invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(30) NOT NULL UNIQUE,
  account_id INT UNSIGNED NOT NULL,
  period CHAR(7) NOT NULL,                           -- YYYY-MM
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  active_units INT UNSIGNED NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  prorate_factor DECIMAL(6,4) NOT NULL DEFAULT 1,
  amount DECIMAL(12,2) NOT NULL,
  paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('unpaid','paid','void') NOT NULL DEFAULT 'unpaid',
  due_date DATE NOT NULL,
  paid_at DATETIME NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_plan_period (account_id, period, period_start),
  KEY idx_plan_status (status, due_date),
  CONSTRAINT fk_planinv_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_plan_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NULL,
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('mpesa','card','bank','manual') NOT NULL,
  reference VARCHAR(60) NULL,
  phone VARCHAR(30) NULL,
  is_test TINYINT(1) NOT NULL DEFAULT 0,
  recorded_by INT UNSIGNED NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_pp_acc (account_id),
  CONSTRAINT fk_pp_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- support desk between accounts and Azania
CREATE TABLE az_tickets (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  number VARCHAR(20) NOT NULL UNIQUE,
  account_id INT UNSIGNED NOT NULL,
  opened_by INT UNSIGNED NULL,                       -- acc_users.id
  subject VARCHAR(160) NOT NULL,
  category ENUM('question','bug','billing','feature','account','other') NOT NULL DEFAULT 'question',
  priority ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  status ENUM('open','pending_azania','pending_customer','resolved','closed') NOT NULL DEFAULT 'open',
  assigned_to INT UNSIGNED NULL,                     -- az_admins.id
  last_message_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tk_status (status, last_message_at),
  CONSTRAINT fk_tk_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE az_ticket_messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ticket_id INT UNSIGNED NOT NULL,
  author_type ENUM('user','azania') NOT NULL,
  author_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  is_internal TINYINT(1) NOT NULL DEFAULT 0,
  attachment_path VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tm (ticket_id, created_at),
  CONSTRAINT fk_tm_tk FOREIGN KEY (ticket_id) REFERENCES az_tickets(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Property ----------------
CREATE TABLE ppt_properties (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  location VARCHAR(160) NULL,
  floors TINYINT UNSIGNED NOT NULL DEFAULT 1,
  caretaker_name VARCHAR(120) NULL,
  caretaker_phone VARCHAR(30) NULL,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_prop_acc (account_id),
  CONSTRAINT fk_prop_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ppt_units (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NOT NULL,
  unit_no VARCHAR(20) NOT NULL,
  floor_label VARCHAR(30) NULL,
  floor_no TINYINT NOT NULL DEFAULT 0,
  unit_type ENUM('single','bedsitter','one_bed','two_bed','three_bed','shop','other') NOT NULL DEFAULT 'one_bed',
  rent DECIMAL(12,2) NOT NULL DEFAULT 0,
  deposit DECIMAL(12,2) NOT NULL DEFAULT 0,
  water_meter_no VARCHAR(40) NULL,
  status ENUM('vacant','occupied','maintenance') NOT NULL DEFAULT 'vacant',
  notes VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_unit (property_id, unit_no),
  KEY idx_unit_acc (account_id, status),
  CONSTRAINT fk_unit_prop FOREIGN KEY (property_id) REFERENCES ppt_properties(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ppt_tenants (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  number VARCHAR(20) NOT NULL,
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(160) NULL,
  id_number VARCHAR(30) NULL,
  next_of_kin VARCHAR(160) NULL,
  occupation VARCHAR(80) NULL,
  notes TEXT NULL,
  -- self-service portal
  portal_username VARCHAR(40) NULL,
  portal_password_hash VARCHAR(255) NULL,
  portal_status ENUM('none','invited','active','disabled') NOT NULL DEFAULT 'none',
  portal_invite_hash CHAR(64) NULL,
  portal_invite_expires DATETIME NULL,
  portal_otp_hash CHAR(64) NULL,
  portal_otp_expires DATETIME NULL,
  portal_last_login DATETIME NULL,
  credit DECIMAL(12,2) NOT NULL DEFAULT 0,          -- overpayments kept for the next bill
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tenant_no (account_id, number),
  UNIQUE KEY uq_tenant_user (account_id, portal_username),
  KEY idx_tenant_phone (account_id, phone),
  CONSTRAINT fk_ten_acc FOREIGN KEY (account_id) REFERENCES acc_accounts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ppt_tenancies (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  tenant_id INT UNSIGNED NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NULL,
  rent DECIMAL(12,2) NOT NULL,
  deposit DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('active','ended') NOT NULL DEFAULT 'active',
  moved_out_at DATE NULL,
  move_out_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_tcy_acc (account_id, status),
  KEY idx_tcy_unit (unit_id, status),
  CONSTRAINT fk_tcy_unit FOREIGN KEY (unit_id) REFERENCES ppt_units(id) ON DELETE CASCADE,
  CONSTRAINT fk_tcy_ten FOREIGN KEY (tenant_id) REFERENCES ppt_tenants(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ppt_charges (                           -- extra monthly charges on a tenancy (garbage, security, water flat rate…)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  tenancy_id INT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_chg_tcy FOREIGN KEY (tenancy_id) REFERENCES ppt_tenancies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ppt_readings (                          -- water meter readings (premium billing)
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NOT NULL,
  period CHAR(7) NOT NULL,
  previous_reading DECIMAL(12,2) NOT NULL,
  current_reading DECIMAL(12,2) NOT NULL,
  units_used DECIMAL(12,2) NOT NULL,
  rate DECIMAL(10,2) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  billed_invoice_id INT UNSIGNED NULL,
  read_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reading (unit_id, period),
  CONSTRAINT fk_rd_unit FOREIGN KEY (unit_id) REFERENCES ppt_units(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Billing ----------------
CREATE TABLE bil_invoices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  number VARCHAR(20) NOT NULL,
  share_token CHAR(32) NOT NULL UNIQUE,
  tenancy_id INT UNSIGNED NULL,
  tenant_id INT UNSIGNED NOT NULL,
  unit_id INT UNSIGNED NULL,
  kind ENUM('rent','deposit','other') NOT NULL DEFAULT 'rent',
  period CHAR(7) NULL,
  issue_date DATE NOT NULL,
  due_date DATE NOT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  paid DECIMAL(12,2) NOT NULL DEFAULT 0,
  balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('unpaid','partial','paid','void') NOT NULL DEFAULT 'unpaid',
  sent_at DATETIME NULL,
  reminded_at DATETIME NULL,
  void_reason VARCHAR(160) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_inv_no (account_id, number),
  KEY idx_inv_acc (account_id, status, due_date),
  KEY idx_inv_ten (tenant_id),
  KEY idx_inv_period (account_id, period)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_invoice_lines (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id INT UNSIGNED NOT NULL,
  description VARCHAR(160) NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_line_inv FOREIGN KEY (invoice_id) REFERENCES bil_invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_payments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  number VARCHAR(20) NOT NULL,
  tenant_id INT UNSIGNED NULL,                      -- NULL = M-Pesa money we could not match yet
  amount DECIMAL(12,2) NOT NULL,
  method ENUM('cash','mpesa','bank','card','other') NOT NULL DEFAULT 'mpesa',
  reference VARCHAR(60) NULL,
  payer_name VARCHAR(120) NULL,
  payer_phone VARCHAR(30) NULL,
  account_ref VARCHAR(40) NULL,
  source ENUM('manual','mpesa_auto','tenant_app') NOT NULL DEFAULT 'manual',
  is_test TINYINT(1) NOT NULL DEFAULT 0,
  allocated DECIMAL(12,2) NOT NULL DEFAULT 0,
  to_credit DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('matched','unmatched','reversed') NOT NULL DEFAULT 'matched',
  paid_at DATETIME NOT NULL,
  notes VARCHAR(255) NULL,
  recorded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_pay_no (account_id, number),
  KEY idx_pay_acc (account_id, paid_at),
  KEY idx_pay_ref (account_id, reference)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bil_allocations (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  payment_id INT UNSIGNED NOT NULL,
  invoice_id INT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_al_pay FOREIGN KEY (payment_id) REFERENCES bil_payments(id) ON DELETE CASCADE,
  CONSTRAINT fk_al_inv FOREIGN KEY (invoice_id) REFERENCES bil_invoices(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- Operations ----------------
CREATE TABLE ops_requests (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  number VARCHAR(20) NOT NULL,
  unit_id INT UNSIGNED NULL,
  tenant_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  details TEXT NULL,
  category ENUM('plumbing','electrical','water','security','cleaning','structure','other') NOT NULL DEFAULT 'other',
  priority ENUM('low','normal','urgent') NOT NULL DEFAULT 'normal',
  status ENUM('new','in_progress','done','closed') NOT NULL DEFAULT 'new',
  photo_path VARCHAR(255) NULL,
  fundi VARCHAR(120) NULL,
  cost DECIMAL(12,2) NULL,
  source ENUM('staff','tenant_app') NOT NULL DEFAULT 'staff',
  resolved_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_req_acc (account_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ops_request_updates (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_id INT UNSIGNED NOT NULL,
  author_type ENUM('user','tenant') NOT NULL,
  author_id INT UNSIGNED NULL,
  body TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_ru_req FOREIGN KEY (request_id) REFERENCES ops_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ops_expenses (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NULL,
  unit_id INT UNSIGNED NULL,
  request_id INT UNSIGNED NULL,
  category VARCHAR(60) NOT NULL,
  description VARCHAR(255) NULL,
  amount DECIMAL(12,2) NOT NULL,
  spent_on DATE NOT NULL,
  paid_to VARCHAR(120) NULL,
  receipt_path VARCHAR(255) NULL,
  recorded_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_exp_acc (account_id, spent_on)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ops_notices (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NOT NULL,
  property_id INT UNSIGNED NULL,
  title VARCHAR(160) NOT NULL,
  body TEXT NOT NULL,
  is_urgent TINYINT(1) NOT NULL DEFAULT 0,
  sms_sent TINYINT(1) NOT NULL DEFAULT 0,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_notice_acc (account_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE ops_messages (                          -- every SMS / email sent (simulated until a gateway is set)
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NULL,                      -- NULL = sent by Azania
  channel ENUM('sms','email') NOT NULL,
  to_address VARCHAR(160) NOT NULL,
  subject VARCHAR(160) NULL,
  body TEXT NOT NULL,
  kind VARCHAR(40) NOT NULL DEFAULT 'general',
  tenant_id INT UNSIGNED NULL,
  status ENUM('queued','sent','failed','simulated') NOT NULL DEFAULT 'simulated',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_msg_acc (account_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------- System ----------------
CREATE TABLE sys_rate_limits (
  bucket VARCHAR(120) PRIMARY KEY,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  window_ends DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sys_mpesa_log (                         -- raw callbacks for troubleshooting
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  account_id INT UNSIGNED NULL,
  kind VARCHAR(30) NOT NULL,
  payload MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
