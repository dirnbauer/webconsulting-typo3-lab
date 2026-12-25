CREATE TABLE tx_webconopendata_token (
    token_id varchar(24) DEFAULT '' NOT NULL,
    site varchar(191) DEFAULT '' NOT NULL,
    owner int unsigned DEFAULT 0 NOT NULL,
    session_scope varchar(64) DEFAULT '' NOT NULL,
    label varchar(60) DEFAULT '' NOT NULL,
    secret_hash varchar(64) DEFAULT '' NOT NULL,
    created_at bigint unsigned DEFAULT 0 NOT NULL,
    expires_at bigint unsigned DEFAULT 0 NOT NULL,
    last_used_at bigint unsigned DEFAULT 0 NOT NULL,
    PRIMARY KEY (token_id),
    UNIQUE KEY secret_hash (secret_hash),
    KEY owner_site (owner, site, session_scope),
    KEY expires_at (expires_at)
);
