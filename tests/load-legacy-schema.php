<?php

declare(strict_types=1);

// Recreates the legacy-shaped tables in the importer test database (composer test-db).
// DDL commits implicitly in MariaDB, so this runs once before the suite, not inside test transactions.

use App\Kernel;
use Doctrine\DBAL\Connection;
use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__) . '/vendor/autoload.php';

$_SERVER['APP_ENV'] = $_ENV['APP_ENV'] = 'test';
(new Dotenv())->bootEnv(dirname(__DIR__) . '/.env');

$kernel = new Kernel('test', true);
$kernel->boot();

$connection = $kernel->getContainer()->get('doctrine')->getConnection('legacy');
assert($connection instanceof Connection);

// Never touch a real legacy copy: only a database whose name ends in _test is rebuilt.
if (!str_ends_with((string)$connection->getDatabase(), '_test')) {
    fwrite(\STDERR, sprintf("Refusing to rebuild legacy schema in %s\n", $connection->getDatabase()));
    exit(1);
}

// Tables reference each other in dump order, so foreign key checks are off while rebuilding.
$connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
foreach ($connection->createSchemaManager()->listTableNames() as $table) {
    $connection->executeStatement(sprintf('DROP TABLE `%s`', $table));
}

$schema = (string)preg_replace('/^--.*$/m', '', (string)file_get_contents(__DIR__ . '/Fixtures/legacy-schema.sql'));
foreach (array_filter(array_map('trim', explode(";\n", $schema))) as $statement) {
    $connection->executeStatement($statement);
}
$connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');

$kernel->shutdown();
