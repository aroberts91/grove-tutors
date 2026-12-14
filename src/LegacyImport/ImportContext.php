<?php

declare(strict_types=1);

namespace App\LegacyImport;

use App\Entity\Client\Client;
use App\Entity\Lookup\Instrument;
use App\Entity\Lookup\Level;
use App\Entity\Lookup\Subject;
use App\Entity\StaffMember;
use App\Entity\Tutor\Tutor;
use App\Entity\User;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Shared state of one import run: the two connections and the legacy-id lookups earlier steps build for later ones.
 */
final class ImportContext
{
    /**
     * Names of deleted lookup rows recovered from older copies of the legacy database. Subject 56 is in the Laragon
     * copy of Dec 2025 and gone from the live dump of 15 Jan 2026. No copy or commit holds the other deleted rows.
     */
    private const array RECOVERED_SUBJECT_NAMES = [56 => 'Proofreading'];

    /** @var array<int, Subject> */
    public array $subjects = [];
    /** @var array<int, Instrument> */
    public array $instruments = [];
    /** @var array<int, Level> */
    public array $levels = [];
    /** @var array<string, StaffMember> lower-cased name => staff member */
    public array $staffByName = [];
    /** @var array<int, StaffMember> Joomla user id => staff member */
    public array $staffByLegacyUserId = [];
    /** @var array<int, User> Joomla user id => user */
    public array $usersByLegacyId = [];
    /** @var array<int, Tutor> Joomla user id => tutor */
    public array $tutorsByLegacyUserId = [];
    /** @var list<string> retired lookup entries created for ids missing from the legacy lookup tables */
    public array $placeholders = [];
    /** @var array<int, Client> */
    public array $clients = [];

    /**
     * @param \DateTimeImmutable $copyTakenOn when the legacy copy was taken; legacy values that change over time (such
     *                                        as school years) are read as of this date
     */
    public function __construct(
        public readonly Connection $legacy,
        public readonly EntityManagerInterface $em,
        public readonly \DateTimeImmutable $copyTakenOn,
    ) {
    }

    /**
     * @return list<array<string, string|null>>
     */
    public function rows(string $sql): array
    {
        /** @var list<array<string, string|null>> $rows */
        $rows = array_map(
            static fn (array $row): array => array_map(
                static fn (mixed $value): ?string => null === $value ? null : (\is_scalar($value) ? (string)$value : throw new \UnexpectedValueException('Non-scalar legacy value.')),
                $row,
            ),
            $this->legacy->fetchAllAssociative($sql),
        );

        return $rows;
    }

    public function staffNamed(?string $name): ?StaffMember
    {
        $name = LegacyValue::text($name);

        return null === $name ? null : ($this->staffByName[mb_strtolower($name)] ?? throw UnmappedLegacyValue::for('staff name', $name));
    }

    /**
     * Ids missing from the legacy lookup tables (deleted rows) become retired placeholders, so history keeps a
     * reference; they are listed in the import report for renaming.
     */
    /**
     * A legacy reference to a staff member by Joomla user id ("99") or, in older rows, by name ("Nick Joyce").
     */
    public function staff(?string $value, string $field): ?StaffMember
    {
        $value = LegacyValue::text($value);
        if (null === $value) {
            return null;
        }

        return ctype_digit($value)
            ? $this->staffByLegacyUserId[(int)$value] ?? throw UnmappedLegacyValue::for($field, $value)
            : $this->staffByName[mb_strtolower($value)] ?? throw UnmappedLegacyValue::for($field, $value);
    }

    public function subject(int $legacyId): Subject
    {
        return $this->subjects[$legacyId] ??= $this->persist(new Subject(
            self::RECOVERED_SUBJECT_NAMES[$legacyId] ?? $this->placeholder('subject', $legacyId),
            true,
            $legacyId,
        ));
    }

    public function instrument(int $legacyId): Instrument
    {
        return $this->instruments[$legacyId] ??= $this->persist(new Instrument($this->placeholder('instrument', $legacyId), true, $legacyId));
    }

    public function level(int $legacyId): Level
    {
        return $this->levels[$legacyId] ??= $this->persist(new Level($this->placeholder('level', $legacyId), 1000 + $legacyId, true, $legacyId));
    }

    private function placeholder(string $kind, int $legacyId): string
    {
        $name                 = \sprintf('Unknown %s (legacy #%d)', $kind, $legacyId);
        $this->placeholders[] = $name;

        return $name;
    }

    /**
     * @template T of object
     *
     * @param T $entity
     *
     * @return T
     */
    public function persist(object $entity): object
    {
        $this->em->persist($entity);

        return $entity;
    }

    /**
     * @param class-string $entityClass
     */
    public function count(string $entityClass): int
    {
        return $this->em->getRepository($entityClass)->count([]);
    }
}
