-- The importer connects with a SELECT-only account (docs/decisions.md D15: never write to legacy data).
CREATE USER IF NOT EXISTS 'legacy_reader'@'%' IDENTIFIED BY 'legacy_reader';
GRANT SELECT ON grove_legacy.* TO 'legacy_reader'@'%';
