<?php

declare(strict_types=1);

namespace App\Tests\Integration\LegacyImport;

use App\Entity\StaffMember;
use App\Entity\Tutor\Tutor;
use App\Entity\Tutor\TutorOnboarding;
use App\Entity\User;
use App\Enum\Tutor\IntroCallStatus;
use App\Enum\Tutor\QualificationStage;
use App\Enum\Tutor\ReferenceStatus;
use App\Enum\Tutor\TutoringExperience;
use App\Enum\Tutor\TutorStatus;
use App\Enum\Tutor\TutorType;
use App\LegacyImport\LegacyImporter;
use App\LegacyImport\UnmappedLegacyValue;
use App\Tests\Support\LegacyFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class StaffAndTutorImportTest extends KernelTestCase
{
    private LegacyFixtures $legacy;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $connection   = self::getContainer()->get('doctrine.dbal.legacy_connection');
        $this->legacy = new LegacyFixtures($connection);
        $em           = self::getContainer()->get(EntityManagerInterface::class);
        $this->em     = $em;

        $this->seedLookups();
    }

    public function testStaffBecomeOnePersonEachWithFormerStaffKeptWithoutALogin(): void
    {
        $this->legacy->user(95, 'Nick Joyce', 'nick-joomla@example.com', [8]);
        $this->legacy->user(99, 'Nick Joyce', 'nick@example.com', [10, 13]);
        $this->legacy->user(1682, 'Isabelle Cooke', 'isabelle@example.com', [13]);
        $this->legacy->user(1358, 'Tutor Admin Assistant', 'assistant@example.com', [17]);
        $this->tutor(500, 'Jane Tutor', 'jane@example.com');
        $this->legacy->insert('tz_tutors_insights', [
            'tutor_id'              => 500,
            'intro_call_status'     => 'Successful',
            'intro_call_consultant' => 'Yvette Castillo',
        ]);

        $this->import();

        $staff = $this->staffByName();
        self::assertSame(['Isabelle Cooke', 'Nick Joyce', 'Yvette Castillo'], array_keys($staff));

        self::assertSame('nick@example.com', $staff['Nick Joyce']->getUser()?->getEmail());
        self::assertSame(['ROLE_ADMIN'], $staff['Nick Joyce']->getUser()->getStaffRoles());
        self::assertSame([95, 99], $staff['Nick Joyce']->getLegacyUserIds());
        self::assertSame(['ROLE_CONSULTANT'], $staff['Isabelle Cooke']->getUser()?->getStaffRoles());
        self::assertNull($staff['Yvette Castillo']->getUser());
        self::assertNull($this->userByLegacyId(1358));
    }

    public function testTutorProfileIsImportedWithItsLoginAndPassword(): void
    {
        $this->tutor(500, 'Jane Tutor', 'jane@example.com', [
            'status'                => 2,
            'tutor_type'            => 2,
            'tutoring_experience'   => 10,
            'dob'                   => 631152000, // 1990-01-01
            'address1'              => '1 High Street',
            'town'                  => 'Windsor',
            'postcode'              => 'SL4 1AA',
            'telephone1'            => '07700 900000',
            'face_to_face_tutoring' => 1,
            'online_tuition'        => 1,
            'online_rate'           => '27.50',
            'transport'             => '["public","car"]',
            'weekly_availability'   => '["Weekday Evenings","Weekends"]',
            'zoom_email'            => 'old-zoom@example.com',
            'london_tutor'          => 'Yes',
        ]);
        $this->legacy->insert('tz_tutors_subjects', ['tutor_id' => 500, 'subject_id' => 1, 'level_id' => '[3,1]']);
        $this->legacy->insert('tz_tutors_degrees', ['tutor_id' => 500, 'degree_title' => 'BSc Mathematics', 'university' => 'Durham', 'start_year' => 2008, 'finish_year' => 2011]);
        $this->legacy->insert('tz_tutors_qualifications', ['tutor_id' => 500, 'subject_id' => 1, 'grade' => 'A*', 'type' => '1618']);

        $this->import();

        $tutor = $this->tutorByLegacyUserId(500);
        $user  = $tutor->getUser();
        self::assertSame('Jane Tutor', $user->getName());
        self::assertSame('jane@example.com', $user->getEmail());
        self::assertContains('ROLE_TUTOR', $user->getRoles());
        self::assertTrue($this->passwordHasher()->isPasswordValid($user, 'secret123'), 'Joomla bcrypt hashes must keep working');

        self::assertSame(TutorStatus::Approved, $tutor->getStatus());
        self::assertSame(TutorType::Graduate, $tutor->getType());
        self::assertSame(TutoringExperience::TenToTwentyFive, $tutor->getTutoringExperience());
        self::assertSame('1990-01-01', $tutor->getDateOfBirth()?->format('Y-m-d'));
        self::assertSame('Windsor', $tutor->getAddress()->getTown());
        self::assertSame(2750, $tutor->getOnlineRateOverridePence());
        self::assertNull($tutor->getFaceToFaceRateOverridePence());
        self::assertSame(['public', 'car'], $tutor->getTransport());
        self::assertSame(['Weekday Evenings', 'Weekends'], $tutor->getWeeklyAvailability());
        self::assertSame(['zoom_email' => 'old-zoom@example.com', 'london_tutor' => 'Yes'], $tutor->getLegacyData());

        self::assertCount(1, $tutor->getSubjects());
        self::assertSame('Maths', $tutor->getSubjects()[0]->getSubject()?->getName());
        self::assertSame(['A-Level', 'GCSE'], array_map(static fn ($level): string => $level->getName(), $tutor->getSubjects()[0]->getLevels()));
        self::assertSame('Durham', $tutor->getDegrees()[0]->getUniversity());
        self::assertSame(QualificationStage::ALevel, $tutor->getQualifications()[0]->getStage());
    }

    public function testOnboardingStepsMergeSpellingsAndLinkStaffByName(): void
    {
        $this->legacy->user(1682, 'Isabelle Cooke', 'isabelle@example.com', [13]);
        $this->tutor(500, 'Jane Tutor', 'jane@example.com');
        $this->legacy->insert('tz_tutors_insights', [
            'tutor_id'              => 500,
            'intro_call_date'       => '2025-03-04',
            'intro_call_status'     => 'Call Successful',
            'intro_call_consultant' => 'Isabelle Cooke',
            'reference_status'      => 'Awaiting Reference Details',
            'reference_consultant'  => 'Isabelle Cooke',
            'positive_feedback'     => 3,
        ]);

        $this->import();

        $onboarding = $this->em->getRepository(TutorOnboarding::class)->findOneBy(['tutor' => $this->tutorByLegacyUserId(500)]);
        self::assertNotNull($onboarding);
        self::assertSame(IntroCallStatus::Successful, $onboarding->getIntroCallStatus());
        self::assertSame('2025-03-04', $onboarding->getIntroCallDate()?->format('Y-m-d'));
        self::assertSame('Isabelle Cooke', $onboarding->getIntroCallBy()?->getName());
        self::assertSame(ReferenceStatus::DetailsRequested, $onboarding->getReferenceStatus());
        self::assertSame(3, $onboarding->getPositiveFeedback());
    }

    public function testEdgeCasesKeepHistoryWithoutCreatingBadLogins(): void
    {
        // The "[Unassigned]" placeholder that open enquiries pointed at is not a tutor (D18).
        $this->tutor(1108, '[Unassigned]', 'unassigned@example.com');
        // Tutor profile whose Joomla account was deleted.
        $this->legacy->insert('tz_tutors', ['tutor_id' => 600, 'status' => 1]);
        // Two accounts with the same email: the most recently used one keeps the login.
        $this->tutor(700, 'Sam Old', 'sam@example.com', [], ['lastvisitDate' => '2020-01-08 18:00:00']);
        $this->tutor(701, 'Sam New', 'SAM@example.com', [], ['lastvisitDate' => '2022-09-13 00:01:00']);
        // Registered in Joomla but never got a tutor profile.
        $this->legacy->user(800, 'No Profile', 'noprofile@example.com', [11]);
        // Onboarding record for a tutor that no longer exists.
        $this->legacy->insert('tz_tutors_insights', ['tutor_id' => 999]);

        $this->import();

        self::assertNull($this->userByLegacyId(1108));

        $orphan = $this->tutorByLegacyUserId(600);
        self::assertNull($orphan->getUser()->getEmail());
        self::assertFalse($orphan->getUser()->canLogIn());
        self::assertSame('Former tutor (legacy #600)', $orphan->getUser()->getName());

        self::assertSame('sam@example.com', $this->tutorByLegacyUserId(701)->getUser()->getEmail());
        $old = $this->tutorByLegacyUserId(700)->getUser();
        self::assertNull($old->getEmail());
        self::assertFalse($old->canLogIn());
        self::assertSame('Sam Old', $old->getName());
        self::assertSame(['email' => 'sam@example.com'], $this->tutorByLegacyUserId(700)->getLegacyData());

        self::assertSame(TutorStatus::Registered, $this->tutorByLegacyUserId(800)->getStatus());
        self::assertSame(0, $this->em->getRepository(TutorOnboarding::class)->count([]), 'the orphan onboarding row is not imported');
    }

    public function testDeletedLookupRowsBecomeRetiredEntriesUsingRecoveredNamesWhereKnown(): void
    {
        $this->tutor(500, 'Jane Tutor', 'jane@example.com');
        // Subject 56 was deleted from tz_academic_subjects in Dec 2025/Jan 2026; an older copy names it. #41 is unknown.
        $this->legacy->insert('tz_tutors_subjects', ['tutor_id' => 500, 'subject_id' => 56, 'level_id' => '[]']);
        $this->legacy->insert('tz_tutors_subjects', ['tutor_id' => 500, 'subject_id' => 41, 'level_id' => '[]']);

        $this->import();

        $subjects = array_map(static fn ($subject) => $subject->getSubject(), $this->tutorByLegacyUserId(500)->getSubjects());
        self::assertSame(['Proofreading', 'Unknown subject (legacy #41)'], array_map(static fn ($subject): string => (string)$subject?->getName(), $subjects));
        self::assertTrue((bool)$subjects[0]?->isRetired());
    }

    public function testAnUnknownStatusStopsTheImportAndNamesTheField(): void
    {
        $this->tutor(500, 'Jane Tutor', 'jane@example.com');
        $this->legacy->insert('tz_tutors_insights', ['tutor_id' => 500, 'mock_status' => 'Rescheduled twice']);

        $this->expectException(UnmappedLegacyValue::class);
        $this->expectExceptionMessage('tz_tutors_insights.mock_status: "Rescheduled twice"');

        $this->import();
    }

    private function seedLookups(): void
    {
        $this->legacy->insert('tz_academic_subjects', ['id' => 1, 'name' => 'Maths']);
        $this->legacy->insert('tz_levels', ['id' => 1, 'name' => 'A-Level', 'academic' => 1, 'level_order' => 2]);
        $this->legacy->insert('tz_levels', ['id' => 3, 'name' => 'GCSE', 'academic' => 1, 'level_order' => 3]);
        $this->legacy->insert('tz_arrangement_levels', ['id' => 1, 'name' => 'A-Level', 'academic' => 1, 'level_order' => 2]);
        $this->legacy->insert('tz_arrangement_levels', ['id' => 3, 'name' => 'GCSE', 'academic' => 1, 'level_order' => 6]);
        $this->legacy->insert('tz_arrangement_levels', ['id' => 13, 'name' => 'IB', 'academic' => 1, 'level_order' => 4]);
    }

    /**
     * @param array<string, scalar|null> $profile
     * @param array<string, scalar|null> $userOverrides
     */
    private function tutor(int $userId, string $name, string $email, array $profile = [], array $userOverrides = []): void
    {
        $this->legacy->user($userId, $name, $email, [11], $userOverrides);
        $this->legacy->insert('tz_tutors', ['tutor_id' => $userId, 'status' => 0, ...$profile]);
    }

    private function import(): void
    {
        $importer = self::getContainer()->get(LegacyImporter::class);
        $importer->run();
        $this->em->clear();
    }

    private function tutorByLegacyUserId(int $legacyUserId): Tutor
    {
        $tutor = $this->em->getRepository(Tutor::class)->findOneBy(['legacyUserId' => $legacyUserId]);
        self::assertNotNull($tutor, "tutor for legacy user $legacyUserId");

        return $tutor;
    }

    private function userByLegacyId(int $legacyId): ?User
    {
        return $this->em->getRepository(User::class)->findOneBy(['legacyId' => $legacyId]);
    }

    /**
     * @return array<string, StaffMember>
     */
    private function staffByName(): array
    {
        $staff = [];
        foreach ($this->em->getRepository(StaffMember::class)->findBy([], ['name' => 'ASC']) as $member) {
            $staff[$member->getName()] = $member;
        }

        return $staff;
    }

    private function passwordHasher(): UserPasswordHasherInterface
    {
        $hasher = self::getContainer()->get('test.user_password_hasher');

        return $hasher;
    }
}
