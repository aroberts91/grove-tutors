<?php

declare(strict_types=1);

namespace App\LegacyImport\Mapping;

use App\Enum\Tutor\Gender;
use App\Enum\Tutor\QualificationStage;
use App\Enum\Tutor\TeachingExperience;
use App\Enum\Tutor\TutoringExperience;
use App\Enum\Tutor\TutorStatus;
use App\Enum\Tutor\TutorType;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\UnmappedLegacyValue;

/**
 * tz_tutors codes. Status and type ids come from tz_tutor_statuses / tz_tutor_types; experience keys from the
 * option arrays in tutorzone/mp_my_profile.php.
 */
final readonly class TutorMap
{
    public static function status(?string $value): TutorStatus
    {
        return match (LegacyValue::text($value)) {
            '0'     => TutorStatus::Registered,
            '1'     => TutorStatus::PendingReview,
            '2'     => TutorStatus::Approved,
            '3'     => TutorStatus::Unapproved,
            default => throw UnmappedLegacyValue::for('tz_tutors.status', (string)$value),
        };
    }

    public static function type(?string $value): ?TutorType
    {
        return match (LegacyValue::text($value)) {
            null, '0' => null,
            '1'       => TutorType::QualifiedTeacher,
            '2'       => TutorType::Graduate,
            '3'       => TutorType::PostgraduateStudent,
            '4'       => TutorType::UndergraduateStudent,
            default   => throw UnmappedLegacyValue::for('tz_tutors.tutor_type', (string)$value),
        };
    }

    public static function tutoringExperience(?string $value): ?TutoringExperience
    {
        return match (LegacyValue::text($value)) {
            null    => null,
            '0'     => TutoringExperience::None,
            '1'     => TutoringExperience::OneToFive,
            '5'     => TutoringExperience::FiveToTen,
            '10'    => TutoringExperience::TenToTwentyFive,
            '50'    => TutoringExperience::TwentyFivePlus,
            default => throw UnmappedLegacyValue::for('tz_tutors.tutoring_experience', (string)$value),
        };
    }

    public static function teachingExperience(?string $value): ?TeachingExperience
    {
        return match (LegacyValue::text($value)) {
            null    => null,
            '0'     => TeachingExperience::UpToFive,
            '5'     => TeachingExperience::FiveToTen,
            '10'    => TeachingExperience::TenToFifteen,
            '15'    => TeachingExperience::FifteenPlus,
            default => throw UnmappedLegacyValue::for('tz_tutors.teaching_experience', (string)$value),
        };
    }

    public static function gender(?string $value): ?Gender
    {
        return match (strtolower((string)LegacyValue::text($value))) {
            ''       => null,
            'female' => Gender::Female,
            'male'   => Gender::Male,
            default  => throw UnmappedLegacyValue::for('tz_tutors.gender', (string)$value),
        };
    }

    public static function qualificationStage(?string $value): QualificationStage
    {
        return match (LegacyValue::text($value)) {
            '1416'  => QualificationStage::Gcse,
            '1618'  => QualificationStage::ALevel,
            default => throw UnmappedLegacyValue::for('tz_tutors_qualifications.type', (string)$value),
        };
    }
}
