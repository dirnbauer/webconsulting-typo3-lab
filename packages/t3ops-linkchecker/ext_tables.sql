CREATE TABLE tx_t3opslinks_job (
  id varchar(64) NOT NULL,
  kind varchar(16) NOT NULL,
  status varchar(16) NOT NULL,
  payload mediumtext NOT NULL,
  result mediumtext NOT NULL,
  created_at int unsigned NOT NULL,
  updated_at int unsigned NOT NULL,
  PRIMARY KEY (id),
  KEY pending (status, created_at)
);
CREATE TABLE tx_t3opslinks_nonce (
  nonce varchar(36) NOT NULL,
  created_at int unsigned NOT NULL,
  PRIMARY KEY (nonce)
);
