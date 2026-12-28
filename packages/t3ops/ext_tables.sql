CREATE TABLE tx_t3ops_result (
  id varchar(191) NOT NULL,
  checked_at int unsigned NOT NULL,
  since_at int unsigned NOT NULL,
  payload mediumtext NOT NULL,
  PRIMARY KEY (id)
);
CREATE TABLE tx_t3ops_run (
  id varchar(64) NOT NULL,
  kind varchar(32) NOT NULL,
  status varchar(16) NOT NULL,
  payload mediumtext NOT NULL,
  result longtext NOT NULL,
  created_at int unsigned NOT NULL,
  started_at int unsigned DEFAULT 0 NOT NULL,
  updated_at int unsigned NOT NULL,
  duration_ms int unsigned DEFAULT 0 NOT NULL,
  PRIMARY KEY (id),
  KEY pending (status, created_at),
  KEY history (kind, updated_at)
);
CREATE TABLE tx_t3ops_nonce (
  nonce varchar(64) NOT NULL,
  created_at int unsigned NOT NULL,
  uses_count int unsigned DEFAULT 0 NOT NULL,
  KEY expiry (created_at),
  PRIMARY KEY (nonce)
);
