<?php

declare(strict_types=1);

namespace App\Tests\Unit\LegacyImport\Mapping;

use App\Enum\Tutor\DbsCheckStatus;
use App\Enum\Tutor\IdCheckStatus;
use App\Enum\Tutor\IntroCallStatus;
use App\Enum\Tutor\MockLessonStatus;
use App\Enum\Tutor\OnboardingFlag;
use App\Enum\Tutor\ProfileReviewStatus;
use App\Enum\Tutor\ReferenceStatus;
use App\LegacyImport\Mapping\OnboardingMap;
use App\LegacyImport\UnmappedLegacyValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Status merges agreed in docs/migration/data-model.md §4 (decision D18).
 */
final class OnboardingMapTest extends TestCase
{
    /**
     * @return iterable<string, array{string, IntroCallStatus|null}>
     */
    public static function introCalls(): iterable
    {
        yield 'current: Successful'           => ['Successful', IntroCallStatus::Successful];
        yield 'old spelling: Call Successful' => ['Call Successful', IntroCallStatus::Successful];
        yield 'Call Unsuccessful'             => ['Call Unsuccessful', IntroCallStatus::Unsuccessful];
        yield 'Call Failed'                   => ['Call Failed', IntroCallStatus::Unsuccessful];
        yield 'Invited (2)'                   => ['Invited (2)', IntroCallStatus::Invited2];
        yield 'voicemail left'                => ['Call Made / Voicemail Left', IntroCallStatus::CallMadeVoicemailLeft];
        yield 'not started'                   => ['', null];
    }

    #[DataProvider('introCalls')]
    public function testIntroCallStatusesMergeOldSpellings(string $legacy, ?IntroCallStatus $expected): void
    {
        self::assertSame($expected, OnboardingMap::introCall($legacy));
    }

    public function testRetiredIntroCallStatusesAreNotOfferedForNewRecords(): void
    {
        self::assertTrue(IntroCallStatus::CallMadeVoicemailLeft->isRetired());
        self::assertFalse(IntroCallStatus::Invited1->isRetired());
    }

    public function testChecksMergeTheShortAndNumberedSpellings(): void
    {
        self::assertSame(IdCheckStatus::Checked, OnboardingMap::idCheck('Checked'));
        self::assertSame(IdCheckStatus::Checked, OnboardingMap::idCheck('2) ID Checked'));
        self::assertNull(OnboardingMap::idCheck('Not Checked'));
        self::assertSame(DbsCheckStatus::CertificateChecked, OnboardingMap::dbsCheck('Checked'));
        self::assertSame(DbsCheckStatus::CertificateChecked, OnboardingMap::dbsCheck('5) Certificate Checked'));
        self::assertSame(DbsCheckStatus::CertificateRequested, OnboardingMap::dbsCheck('4) Certificate Requested'));
        self::assertSame(ProfileReviewStatus::Successful, OnboardingMap::profileReview('yes'));
        self::assertSame(ProfileReviewStatus::Successful, OnboardingMap::profileReview('2) Successful'));
        self::assertSame(ReferenceStatus::DetailsRequested, OnboardingMap::reference('Awaiting Reference Details'));
        self::assertSame(ReferenceStatus::DetailsRequested, OnboardingMap::reference('Awaiting Details'));
        self::assertSame(ReferenceStatus::Requested2, OnboardingMap::reference('Reference Requested (2)'));
        self::assertSame(MockLessonStatus::ToBeScheduledFuture, OnboardingMap::mockLesson('To Be Scheduled (Future)'));
    }

    public function testFlagUsesTheLegacyColourCodes(): void
    {
        self::assertSame(OnboardingFlag::None, OnboardingMap::flag('0'));
        self::assertSame(OnboardingFlag::Orange, OnboardingMap::flag('1'));
        self::assertSame(OnboardingFlag::Red, OnboardingMap::flag('2'));
    }

    public function testUnknownValuesStopTheImport(): void
    {
        $this->expectException(UnmappedLegacyValue::class);
        $this->expectExceptionMessage('tz_tutors_insights.intro_call_status: "Called twice"');

        OnboardingMap::introCall('Called twice');
    }
}
