<?php

declare(strict_types=1);

namespace App\ValueObject;

/**
 * A student's school year group, recorded for an academic year and derived for later ones, so no yearly update job
 * is needed (replaces legacy cron update_student_school_year.php). Codes follow the legacy form.
 */
final readonly class SchoolYear
{
    public const int RECEPTION          = -1;
    public const int ADULT_LEARNER      = 14;
    public const int UNIVERSITY_STUDENT = 999;

    public function __construct(
        public int $yearGroup,
        public int $recordedForAcademicYear,
    ) {
        if (!\in_array($yearGroup, [self::RECEPTION, self::ADULT_LEARNER, self::UNIVERSITY_STUDENT], true) && ($yearGroup < 1 || $yearGroup > 13)) {
            throw new \InvalidArgumentException(\sprintf('%d is not a school year code.', $yearGroup));
        }
    }

    /**
     * The academic year a date falls in, named by its starting calendar year (1 September to 31 August).
     */
    public static function academicYearOf(\DateTimeInterface $date): int
    {
        $year = (int)$date->format('Y');

        return (int)$date->format('n') >= 9 ? $year : $year - 1;
    }

    public function yearGroupIn(int $academicYear): int
    {
        $elapsed = $academicYear - $this->recordedForAcademicYear;
        if ($elapsed <= 0 || \in_array($this->yearGroup, [self::ADULT_LEARNER, self::UNIVERSITY_STUDENT], true)) {
            return $this->yearGroup;
        }

        // Reception is followed by Year 1.
        $start = self::RECEPTION === $this->yearGroup ? 0 : $this->yearGroup;

        return min($start + $elapsed, self::ADULT_LEARNER);
    }

    public function labelIn(int $academicYear): string
    {
        return match ($yearGroup = $this->yearGroupIn($academicYear)) {
            self::RECEPTION          => 'Reception',
            self::ADULT_LEARNER      => 'Adult Learner',
            self::UNIVERSITY_STUDENT => 'University Student',
            default                  => \sprintf('Year %d', $yearGroup),
        };
    }
}
