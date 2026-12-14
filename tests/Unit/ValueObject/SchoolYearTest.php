<?php

declare(strict_types=1);

namespace App\Tests\Unit\ValueObject;

use App\ValueObject\SchoolYear;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Replaces the legacy 1 September cron (update_student_school_year.php), which added one to every school year and
 * double-counted when it ran twice. The year group is stored for an academic year and derived for any later one.
 */
final class SchoolYearTest extends TestCase
{
    /**
     * @return iterable<string, array{int, int, int, string}>
     */
    public static function progressions(): iterable
    {
        yield 'same academic year'             => [7, 2025, 2025, 'Year 7'];
        yield 'one September later'            => [7, 2025, 2026, 'Year 8'];
        yield 'Reception moves to Year 1'      => [SchoolYear::RECEPTION, 2025, 2026, 'Year 1'];
        yield 'Reception two years later'      => [SchoolYear::RECEPTION, 2024, 2026, 'Year 2'];
        yield 'Year 13 leaves for adult'       => [13, 2025, 2026, 'Adult Learner'];
        yield 'adult learners stay adult'      => [SchoolYear::ADULT_LEARNER, 2020, 2026, 'Adult Learner'];
        yield 'university students stay'       => [SchoolYear::UNIVERSITY_STUDENT, 2020, 2026, 'University Student'];
        yield 'earlier year shows as recorded' => [9, 2026, 2025, 'Year 9'];
    }

    #[DataProvider('progressions')]
    public function testYearGroupMovesUpEachAcademicYear(int $recorded, int $recordedIn, int $academicYear, string $expected): void
    {
        self::assertSame($expected, (new SchoolYear($recorded, $recordedIn))->labelIn($academicYear));
    }

    public function testAcademicYearStartsOnTheFirstOfSeptember(): void
    {
        self::assertSame(2025, SchoolYear::academicYearOf(new \DateTimeImmutable('2026-08-31')));
        self::assertSame(2026, SchoolYear::academicYearOf(new \DateTimeImmutable('2026-09-01')));
    }

    public function testRejectsCodesThatAreNotAYearGroup(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new SchoolYear(15, 2025);
    }
}
