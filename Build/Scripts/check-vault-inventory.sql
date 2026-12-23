-- Run with a MariaDB client in a dedicated session. No names or values leave the database.
-- Compare with nr-vault's inventory.missing_secrets, including failed creates.
START TRANSACTION WITH CONSISTENT SNAPSHOT, READ ONLY;

WITH absent AS (
    SELECT
        MAX(CASE WHEN a.action = 'create' THEN a.uid END) AS attempted_create,
        MAX(CASE WHEN a.action = 'create' AND a.success = 1 THEN a.uid END) AS last_create,
        MAX(CASE WHEN a.action = 'delete' AND a.success = 1 THEN a.uid END) AS last_delete
    FROM tx_nrvault_audit_log AS a
    LEFT JOIN tx_nrvault_secret AS s ON s.identifier = a.secret_identifier
    WHERE a.secret_identifier <> '' AND s.uid IS NULL
    GROUP BY a.secret_identifier
)
SELECT
    COUNT(*) AS missing,
    COUNT(CASE WHEN last_create IS NULL THEN 1 END) AS failed_creates_only,
    COUNT(CASE WHEN last_delete > last_create THEN 1 END) AS deleted_after_creation,
    COUNT(CASE WHEN last_create IS NOT NULL AND (last_delete IS NULL OR last_delete < last_create) THEN 1 END) AS unexplained
FROM absent
WHERE attempted_create IS NOT NULL;

-- This describes the stored history. Only the native verifier can authenticate it.
SELECT hmac_key_epoch, COUNT(*) AS entries, MIN(uid) AS first_uid, MAX(uid) AS last_uid
FROM tx_nrvault_audit_log
GROUP BY hmac_key_epoch
ORDER BY hmac_key_epoch;

ROLLBACK;
