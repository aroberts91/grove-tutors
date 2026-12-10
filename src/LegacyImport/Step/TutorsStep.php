<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\Embeddable\Address;
use App\Entity\Tutor\Tutor;
use App\Entity\User;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\Mapping\TutorMap;
use App\LegacyImport\StepResult;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Tutors and their logins (tz_tutors + Joomla users in group 11).
 *
 * - The "[Unassigned]" placeholder (user 1108) is not a tutor (D18).
 * - Profiles whose Joomla account was deleted keep their history under a record without a login.
 * - Joomla users in the tutor group without a profile become tutors with status Registered.
 * - When two accounts share an email, the most recently used one keeps the login; the other is kept without one.
 */
#[AsTaggedItem(priority: 80)]
final readonly class TutorsStep implements ImportStep
{
    private const int GROUP_TUTORS           = 11;
    private const int UNASSIGNED_PLACEHOLDER = 1108;

    /** Superseded tz_tutors columns kept read-only in legacyData (data-model.md §6, Q7), in this order. */
    private const array LEGACY_COLUMNS = [
        'zoom_email', 'subjects', 'county', 'telephone2', 'london_tutor', 'skype_id', 'contact_methods', 'nickname',
        'long_time_availability',
    ];

    public function name(): string
    {
        return 'tutors';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());

        $userColumns = 'u.id AS joomla_id, u.name AS user_name, u.email AS user_email, u.password AS user_password,
            u.block AS user_block, u.registerDate AS user_registered, u.lastvisitDate AS user_last_visit';

        $rows = [
            ...$context->rows("SELECT t.*, t.id AS profile_id, t.tutor_id AS user_id, ms.milestone AS hours_milestone, $userColumns
                FROM tz_tutors t
                LEFT JOIN quc7o_users u ON u.id = t.tutor_id
                LEFT JOIN tz_tutor_milestones ms ON ms.tutor_id = t.tutor_id
                ORDER BY t.id"),
            ...$context->rows(\sprintf(
                "SELECT NULL AS profile_id, u.id AS user_id, $userColumns
                 FROM quc7o_users u JOIN quc7o_user_usergroup_map m ON m.user_id = u.id AND m.group_id = %d
                 WHERE NOT EXISTS (SELECT 1 FROM tz_tutors t WHERE t.tutor_id = u.id)
                 ORDER BY u.id",
                self::GROUP_TUTORS,
            )),
        ];

        $loginOwners = $this->loginOwnerPerEmail($rows);

        foreach ($rows as $row) {
            $result->read();
            $userId = (int)$row['user_id'];
            if (self::UNASSIGNED_PLACEHOLDER === $userId) {
                $result->skipped('"[Unassigned]" placeholder');
                continue;
            }

            $legacyData = [];
            $user       = $this->user($context, $row, $loginOwners, $legacyData);
            $user->grantRole(User::ROLE_TUTOR);

            $tutor = null === $row['profile_id']
                ? Tutor::importedWithoutProfile($user, $userId)
                : $this->tutor($user, $row, $legacyData);
            if (null === $row['profile_id']) {
                $result->note(\sprintf('Tutor account #%d had no profile; imported as Registered.', $userId));
            }

            $context->tutorsByLegacyUserId[$userId] = $context->persist($tutor);
            $result->imported();
        }

        $context->em->flush();
        $result->reconcile($context->count(Tutor::class));

        return $result;
    }

    /**
     * @param array<string, string|null> $row
     * @param array<int, true>           $loginOwners
     * @param array<string, scalar>      $legacyData
     */
    private function user(ImportContext $context, array $row, array $loginOwners, array &$legacyData): User
    {
        $joomlaId = LegacyValue::int($row['joomla_id']);
        if (null === $joomlaId) {
            return User::withoutLogin(null, \sprintf('Former tutor (legacy #%d)', (int)$row['user_id']), [User::ROLE_TUTOR]);
        }
        if (isset($context->usersByLegacyId[$joomlaId])) {
            return $context->usersByLegacyId[$joomlaId];
        }

        $name = trim((string)$row['user_name']);
        if (!isset($loginOwners[$joomlaId])) {
            $legacyData['email'] = (string)LegacyValue::text($row['user_email']);

            return $context->usersByLegacyId[$joomlaId] = User::withoutLogin($joomlaId, $name, [User::ROLE_TUTOR]);
        }

        return $context->usersByLegacyId[$joomlaId] = User::imported(
            $joomlaId,
            LegacyValue::text($row['user_email']),
            $name,
            LegacyValue::text($row['user_password']),
            [User::ROLE_TUTOR],
            '1' === $row['user_block'],
            LegacyValue::dateTime($row['user_registered']),
            LegacyValue::dateTime($row['user_last_visit']),
        );
    }

    /**
     * @param array<string, string|null> $row
     * @param array<string, scalar>      $legacyData
     */
    private function tutor(User $user, array $row, array $legacyData): Tutor
    {
        foreach (self::LEGACY_COLUMNS as $column) {
            $value = LegacyValue::text($row[$column]);
            if (null === $value || '[]' === $value || ('london_tutor' === $column && 'Yes' !== $value)) {
                continue;
            }
            $legacyData[$column] = $value;
        }

        $faceToFaceRate = LegacyValue::pence($row['face_to_face_rate']);
        $onlineRate     = LegacyValue::pence($row['online_rate']);

        return Tutor::imported($user, TutorMap::status($row['status']), [
            'legacyId'                     => (int)$row['profile_id'],
            'legacyUserId'                 => (int)$row['user_id'],
            'available'                    => '0' !== $row['availability_status'],
            'type'                         => TutorMap::type($row['tutor_type']),
            'tutoringExperience'           => TutorMap::tutoringExperience($row['tutoring_experience']),
            'teachingExperience'           => TutorMap::teachingExperience($row['teaching_experience']),
            'dateOfBirth'                  => LegacyValue::dateFromUnix($row['dob']),
            'gender'                       => TutorMap::gender($row['gender']),
            'nationality'                  => LegacyValue::text($row['nationality']),
            'country'                      => LegacyValue::text($row['country']),
            'phone'                        => LegacyValue::text($row['telephone1']),
            'address'                      => new Address(
                LegacyValue::text($row['address1']),
                LegacyValue::text($row['address2']),
                LegacyValue::text($row['address3']),
                LegacyValue::text($row['town']),
                null,
                LegacyValue::text($row['postcode']),
            ),
            'additionalPostcode'           => LegacyValue::text($row['additional_location_postcode']),
            'referralSource'               => LegacyValue::text($row['referral_point']),
            'referrerName'                 => LegacyValue::text($row['referrers_name']),
            'offersFaceToFace'             => LegacyValue::bool($row['face_to_face_tutoring']),
            'offersOnline'                 => LegacyValue::bool($row['online_tuition']),
            'travelsToStudents'            => LegacyValue::bool($row['travel_to_students']),
            'transport'                    => LegacyValue::jsonList($row['transport'], 'tz_tutors.transport'),
            'faceToFaceRateOverridePence'  => 0 === $faceToFaceRate ? null : $faceToFaceRate,
            'onlineRateOverridePence'      => 0 === $onlineRate ? null : $onlineRate,
            'weeklyAvailability'           => LegacyValue::jsonList($row['weekly_availability'], 'tz_tutors.weekly_availability'),
            'termAvailability'             => LegacyValue::jsonList($row['term_time_availability'], 'tz_tutors.term_time_availability'),
            'qualificationType14To16'      => LegacyValue::text($row['qualification_type_1416']),
            'qualificationType16To18'      => LegacyValue::text($row['qualification_type_1618']),
            'refereeName'                  => LegacyValue::text($row['ref_name']),
            'refereeType'                  => LegacyValue::text($row['ref_type']),
            'refereeEmail'                 => LegacyValue::text($row['ref_email']),
            'hasDbsCertificate'            => LegacyValue::bool($row['dbs_check']),
            'dbsCertificateNumber'         => LegacyValue::text($row['dbs_cert_number']),
            'dbsUpdateService'             => LegacyValue::bool($row['dbs_update_service']),
            'minimumRequirementsConfirmed' => LegacyValue::bool($row['minimum_requirements']),
            'preferredPlatform'            => LegacyValue::text($row['preferred_platform']),
            'meetingLink'                  => LegacyValue::text($row['meeting_link']),
            'meetingId'                    => LegacyValue::text($row['zoom_meeting_id']),
            'meetingPasscode'              => LegacyValue::text($row['zoom_meeting_passcode']),
            'lastHoursMilestone'           => LegacyValue::int($row['hours_milestone']),
            'legacyData'                   => $legacyData,
        ]);
    }

    /**
     * Joomla ids that keep the login for their email: the most recently used account per (case-insensitive) email.
     *
     * @param list<array<string, string|null>> $rows
     *
     * @return array<int, true>
     */
    private function loginOwnerPerEmail(array $rows): array
    {
        $owners = [];
        foreach ($rows as $row) {
            $joomlaId = LegacyValue::int($row['joomla_id']);
            $email    = mb_strtolower((string)LegacyValue::text($row['user_email']));
            if (null === $joomlaId || '' === $email) {
                continue;
            }
            $lastVisit = (string)$row['user_last_visit'];
            if (!isset($owners[$email]) || $lastVisit > $owners[$email]['lastVisit']) {
                $owners[$email] = ['id' => $joomlaId, 'lastVisit' => $lastVisit];
            }
        }

        return array_fill_keys(array_column($owners, 'id'), true);
    }
}
