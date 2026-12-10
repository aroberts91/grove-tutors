<?php

declare(strict_types=1);

namespace App\Tests\Support;

use Doctrine\DBAL\Connection;

/**
 * Inserts rows into the legacy-shaped test database (tests/Fixtures/legacy-schema.sql).
 *
 * Legacy tables have many NOT NULL columns without defaults; any such column the test does not mention is filled with
 * the empty value the legacy code itself writes ('' for text, '0000-00-00' for dates, 0 for numbers), so a test only
 * states the columns it is about.
 */
final class LegacyFixtures
{
    /** @var array<string, array<string, string>> table => column => data type, for NOT NULL columns without a default */
    private array $requiredColumns = [];

    public function __construct(private readonly Connection $legacy)
    {
    }

    /**
     * @param array<string, scalar|null> $row
     */
    public function insert(string $table, array $row): void
    {
        foreach ($this->requiredColumns($table) as $column => $type) {
            if (!\array_key_exists($column, $row)) {
                $row[$column] = match (true) {
                    \in_array($type, ['date', 'datetime'], true)                                     => '0000-00-00',
                    \in_array($type, ['int', 'tinyint', 'bigint', 'decimal', 'float', 'year'], true) => 0,
                    default                                                                          => '',
                };
            }
        }

        $this->legacy->insert($table, $row, []);
    }

    /**
     * A Joomla user with group memberships.
     *
     * @param list<int>                  $groups
     * @param array<string, scalar|null> $overrides
     */
    public function user(int $id, string $name, string $email, array $groups, array $overrides = []): void
    {
        $this->insert('quc7o_users', [
            'id'            => $id,
            'name'          => $name,
            'username'      => $email,
            'email'         => $email,
            'password'      => password_hash('secret123', \PASSWORD_BCRYPT, ['cost' => 4]),
            'registerDate'  => '2024-01-10 09:00:00',
            'lastvisitDate' => '2024-02-01 09:00:00',
            ...$overrides,
        ]);

        foreach ($groups as $group) {
            $this->insert('quc7o_user_usergroup_map', ['user_id' => $id, 'group_id' => $group]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function requiredColumns(string $table): array
    {
        if (!isset($this->requiredColumns[$table])) {
            $this->requiredColumns[$table] = [];
            $columns                       = $this->legacy->fetchAllAssociative(
                'SELECT COLUMN_NAME AS name, DATA_TYPE AS type FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND IS_NULLABLE = \'NO\'
                   AND COLUMN_DEFAULT IS NULL AND EXTRA NOT LIKE \'%auto_increment%\'',
                [$table],
            );
            foreach ($columns as ['name' => $name, 'type' => $type]) {
                \assert(\is_string($name) && \is_string($type));
                $this->requiredColumns[$table][$name] = $type;
            }
        }

        return $this->requiredColumns[$table];
    }
}
