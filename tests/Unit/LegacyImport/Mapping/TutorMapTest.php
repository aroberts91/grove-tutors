<?php

declare(strict_types=1);

namespace App\Tests\Unit\LegacyImport\Mapping;

use App\Enum\Tutor\TeachingExperience;
use App\Enum\Tutor\TutoringExperience;
use App\Enum\Tutor\TutorStatus;
use App\Enum\Tutor\TutorType;
use App\LegacyImport\Mapping\TutorMap;
use App\LegacyImport\UnmappedLegacyValue;
use PHPUnit\Framework\TestCase;

final class TutorMapTest extends TestCase
{
    public function testStatusFollowsTzTutorStatuses(): void
    {
        self::assertSame(TutorStatus::Registered, TutorMap::status('0'));
        self::assertSame(TutorStatus::PendingReview, TutorMap::status('1'));
        self::assertSame(TutorStatus::Approved, TutorMap::status('2'));
        self::assertSame(TutorStatus::Unapproved, TutorMap::status('3'));
    }

    public function testTypeFollowsTzTutorTypesAndTreatsZeroAsNotGiven(): void
    {
        self::assertSame(TutorType::QualifiedTeacher, TutorMap::type('1'));
        self::assertSame(TutorType::UndergraduateStudent, TutorMap::type('4'));
        self::assertNull(TutorMap::type('0'));
        self::assertNull(TutorMap::type(null));
    }

    public function testExperienceUsesTheProfileFormBuckets(): void
    {
        self::assertSame(TutoringExperience::None, TutorMap::tutoringExperience('0'));
        self::assertSame(TutoringExperience::OneToFive, TutorMap::tutoringExperience('1'));
        self::assertSame(TutoringExperience::TwentyFivePlus, TutorMap::tutoringExperience('50'));
        self::assertNull(TutorMap::tutoringExperience(null));
        self::assertSame(TeachingExperience::UpToFive, TutorMap::teachingExperience('0'));
        self::assertSame(TeachingExperience::FifteenPlus, TutorMap::teachingExperience('15'));
        self::assertSame('25+ Students', TutoringExperience::TwentyFivePlus->label());
    }

    public function testUnknownStatusStopsTheImport(): void
    {
        $this->expectException(UnmappedLegacyValue::class);

        TutorMap::status('7');
    }
}
