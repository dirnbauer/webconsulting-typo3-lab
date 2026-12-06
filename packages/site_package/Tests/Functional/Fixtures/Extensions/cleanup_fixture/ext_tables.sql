# An MM table with its own semantics: no TCA column names it, so the cleanup
# must never judge its rows, whatever they point to.
CREATE TABLE tx_cleanupfixture_own_mm (
    uid_local int(11) unsigned DEFAULT '0' NOT NULL,
    uid_foreign int(11) unsigned DEFAULT '0' NOT NULL,
    note varchar(255) DEFAULT '' NOT NULL,
    KEY uid_local (uid_local),
    KEY uid_foreign (uid_foreign)
);

CREATE TABLE sys_category (
    tx_cleanupfixture_elements int(11) unsigned DEFAULT '0' NOT NULL
);
