-- The test environment uses DATABASE_URL with the "_test" suffix (doctrine.yaml when@test).
CREATE DATABASE IF NOT EXISTS grove_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON grove_test.* TO 'grove'@'%';

-- Legacy-shaped fixtures for importer tests (written by root from the test environment only).
CREATE DATABASE IF NOT EXISTS grove_legacy_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
