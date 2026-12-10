-- The test environment uses DATABASE_URL with the "_test" suffix (doctrine.yaml when@test).
CREATE DATABASE IF NOT EXISTS grove_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON grove_test.* TO 'grove'@'%';
