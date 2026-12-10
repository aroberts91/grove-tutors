<?php

declare(strict_types=1);

namespace App\LegacyImport\Mapping;

use App\Enum\Tutor\DbsCheckStatus;
use App\Enum\Tutor\IdCheckStatus;
use App\Enum\Tutor\IntroCallStatus;
use App\Enum\Tutor\MockLessonStatus;
use App\Enum\Tutor\OnboardingFlag;
use App\Enum\Tutor\ProfileReviewStatus;
use App\Enum\Tutor\ReferenceStatus;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\UnmappedLegacyValue;

/**
 * tz_tutors_insights free-text statuses. Merges agreed in docs/migration/data-model.md §4 (D18).
 */
final readonly class OnboardingMap
{
    public static function introCall(?string $value): ?IntroCallStatus
    {
        return match (LegacyValue::text($value)) {
            null                                                => null,
            'Invited (1)'                                       => IntroCallStatus::Invited1,
            'Invited (2)'                                       => IntroCallStatus::Invited2,
            'Invited (3)'                                       => IntroCallStatus::Invited3,
            'Successful', 'Call Successful'                     => IntroCallStatus::Successful,
            'Unsuccessful', 'Call Unsuccessful', 'Call Failed'  => IntroCallStatus::Unsuccessful,
            'Call Made / Voicemail Left'                        => IntroCallStatus::CallMadeVoicemailLeft,
            'Call Made / No Voicemail Left'                     => IntroCallStatus::CallMadeNoVoicemailLeft,
            'No Response'                                       => IntroCallStatus::NoResponse,
            'Call Rescheduled'                                  => IntroCallStatus::Rescheduled,
            default                                             => throw UnmappedLegacyValue::for('tz_tutors_insights.intro_call_status', (string)$value),
        };
    }

    public static function mockLesson(?string $value): ?MockLessonStatus
    {
        return match (LegacyValue::text($value)) {
            null                       => null,
            'Passed'                   => MockLessonStatus::Passed,
            'Failed'                   => MockLessonStatus::Failed,
            'No Show'                  => MockLessonStatus::NoShow,
            'First - Scheduled'        => MockLessonStatus::FirstScheduled,
            'Second - Scheduled'       => MockLessonStatus::SecondScheduled,
            'First - To Be Scheduled'  => MockLessonStatus::FirstToBeScheduled,
            'Second - To Be Scheduled' => MockLessonStatus::SecondToBeScheduled,
            'To Be Scheduled (Future)' => MockLessonStatus::ToBeScheduledFuture,
            'Scheduled'                => MockLessonStatus::Scheduled,
            default                    => throw UnmappedLegacyValue::for('tz_tutors_insights.mock_status', (string)$value),
        };
    }

    public static function reference(?string $value): ?ReferenceStatus
    {
        return match (LegacyValue::text($value)) {
            null                                                                  => null,
            'Details Requested', 'Awaiting Details', 'Awaiting Reference Details' => ReferenceStatus::DetailsRequested,
            'Reference Requested (1)'                                             => ReferenceStatus::Requested1,
            'Reference Requested (2)'                                             => ReferenceStatus::Requested2,
            'Positive'                                                            => ReferenceStatus::Positive,
            'Negative'                                                            => ReferenceStatus::Negative,
            default                                                               => throw UnmappedLegacyValue::for('tz_tutors_insights.reference_status', (string)$value),
        };
    }

    public static function profileReview(?string $value): ?ProfileReviewStatus
    {
        return match (LegacyValue::text($value)) {
            null                   => null,
            '1) CV Requested'      => ProfileReviewStatus::CvRequested,
            '2) Successful', 'yes' => ProfileReviewStatus::Successful,
            '3) Unsuccessful'      => ProfileReviewStatus::Unsuccessful,
            default                => throw UnmappedLegacyValue::for('tz_tutors_insights.profile_review_status', (string)$value),
        };
    }

    public static function idCheck(?string $value): ?IdCheckStatus
    {
        return match (LegacyValue::text($value)) {
            null, 'Not Checked'        => null,
            '1) ID Requested'          => IdCheckStatus::Requested,
            '2) ID Checked', 'Checked' => IdCheckStatus::Checked,
            default                    => throw UnmappedLegacyValue::for('tz_tutors_insights.iddbs_status', (string)$value),
        };
    }

    public static function dbsCheck(?string $value): ?DbsCheckStatus
    {
        return match (LegacyValue::text($value)) {
            null                                => null,
            '1) Application Requested'          => DbsCheckStatus::ApplicationRequested,
            '2) ID Requested'                   => DbsCheckStatus::IdRequested,
            '3) ID Checked'                     => DbsCheckStatus::IdChecked,
            '4) Certificate Requested'          => DbsCheckStatus::CertificateRequested,
            '5) Certificate Checked', 'Checked' => DbsCheckStatus::CertificateChecked,
            default                             => throw UnmappedLegacyValue::for('tz_tutors_insights.dbs_status', (string)$value),
        };
    }

    public static function flag(?string $value): OnboardingFlag
    {
        return match (LegacyValue::text($value)) {
            null, '0' => OnboardingFlag::None,
            '1'       => OnboardingFlag::Orange,
            '2'       => OnboardingFlag::Red,
            default   => throw UnmappedLegacyValue::for('tz_tutors_insights.general_flag', (string)$value),
        };
    }
}
