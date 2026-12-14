<?php

declare(strict_types=1);

namespace App\LegacyImport;

use App\Entity\Lookup\Subject;
use App\Entity\StaffMember;
use App\Entity\Tutor\Tutor;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\ClassMetadata;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Runs every import step against the legacy database, inside one transaction: a failure leaves the new database as it
 * was.
 */
final readonly class LegacyImporter
{
    /**
     * @param iterable<ImportStep> $steps highest priority first
     */
    public function __construct(
        #[AutowireIterator('app.legacy_import_step')]
        private iterable $steps,
        #[Autowire(service: 'doctrine.dbal.legacy_connection')]
        private Connection $legacy,
        private EntityManagerInterface $em,
        private ClockInterface $clock,
    ) {
    }

    public function hasImportedData(): bool
    {
        foreach ([User::class, StaffMember::class, Tutor::class, Subject::class] as $entity) {
            if ($this->em->getRepository($entity)->count([]) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Empties every application table. DELETE rather than TRUNCATE, which would commit any open transaction.
     */
    public function purge(): void
    {
        $connection = $this->em->getConnection();
        $tables     = [];
        foreach ($this->em->getMetadataFactory()->getAllMetadata() as $metadata) {
            /** @var ClassMetadata<object> $metadata */
            if ($metadata->isMappedSuperclass || $metadata->isEmbeddedClass) {
                continue;
            }
            $tables[] = $metadata->getTableName();
            foreach ($metadata->getAssociationMappings() as $association) {
                if ($association->isManyToManyOwningSide()) {
                    $tables[] = $association->joinTable->name;
                }
            }
        }

        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach (array_unique($tables) as $table) {
                $connection->executeStatement(\sprintf('DELETE FROM %s', $connection->quoteSingleIdentifier($table)));
            }
        } finally {
            $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        }
        $this->em->clear();
    }

    /**
     * @param \DateTimeImmutable|null $copyTakenOn when the legacy copy was taken (default: now, i.e. a fresh copy)
     *
     * @return list<StepResult>
     */
    public function run(?\DateTimeImmutable $copyTakenOn = null): array
    {
        $context = new ImportContext($this->legacy, $this->em, $copyTakenOn ?? $this->clock->now());

        /** @var list<StepResult> $results */
        $results = $this->em->wrapInTransaction(function () use ($context): array {
            $results = [];
            foreach ($this->steps as $step) {
                $results[] = $step->run($context);
            }

            return $results;
        });

        if ([] !== $context->placeholders && [] !== $results) {
            foreach ($context->placeholders as $placeholder) {
                $results[array_key_last($results)]->note(\sprintf('Created retired lookup entry: %s', $placeholder));
            }
        }

        return $results;
    }
}
