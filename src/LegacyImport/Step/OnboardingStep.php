<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\Tutor\TutorOnboarding;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\Mapping\OnboardingMap;
use App\LegacyImport\StepResult;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Tutor vetting records (tz_tutors_insights). Statuses merge as agreed in data-model.md §4; staff are matched by name.
 */
#[AsTaggedItem(priority: 60)]
final readonly class OnboardingStep implements ImportStep
{
    /** Legacy meeting types that the legacy form already treated as "Online". */
    private const array ONLINE_MEETING_TYPES = ['Online', 'Skype', 'Zoom', 'Google Meet'];

    public function name(): string
    {
        return 'onboarding';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());

        foreach ($context->rows('SELECT * FROM tz_tutors_insights ORDER BY tutor_id') as $row) {
            $result->read();
            $tutor = $context->tutorsByLegacyUserId[(int)$row['tutor_id']] ?? null;
            if (null === $tutor) {
                $result->skipped('belongs to a deleted tutor');
                continue;
            }

            $meetingLocation = LegacyValue::text($row['meeting_type']);
            $mockSubject     = LegacyValue::int($row['mock_subject_id']);
            $mockLevel       = LegacyValue::int($row['mock_level_id']);
            $hourlyRate      = LegacyValue::pence(self::decimal($row['hourly_rate_amount']));

            $context->persist(TutorOnboarding::imported($tutor, [
                'introCallDate'        => LegacyValue::date($row['intro_call_date']),
                'introCallBy'          => $context->staffNamed($row['intro_call_consultant']),
                'introCallStatus'      => OnboardingMap::introCall($row['intro_call_status']),
                'introCallNotes'       => LegacyValue::text($row['intro_call_notes']),
                'interviewType'        => LegacyValue::text($row['type']),
                'meetingDate'          => LegacyValue::date($row['meeting_date']),
                'meetingTime'          => self::time($row['meeting_time']),
                'meetingLocation'      => \in_array($meetingLocation, self::ONLINE_MEETING_TYPES, true) ? 'Online' : $meetingLocation,
                'meetingBy'            => $context->staffNamed($row['meeting_consultant']),
                'meetingNotes'         => LegacyValue::text($row['meeting_notes']),
                'meetingUrl'           => LegacyValue::text($row['zoom_meeting_url']),
                'meetingId'            => LegacyValue::text($row['zoom_meeting_id']),
                'meetingPasscode'      => LegacyValue::text($row['zoom_meeting_passcode']),
                'mockLessonStatus'     => OnboardingMap::mockLesson($row['mock_status']),
                'mockLessonSubject'    => null === $mockSubject || 0 === $mockSubject ? null : $context->subject($mockSubject),
                'mockLessonLevel'      => null === $mockLevel || 0 === $mockLevel ? null : $context->level($mockLevel),
                'mockLessonTopic'      => LegacyValue::text($row['mock_topic']),
                'mockLessonEvaluation' => LegacyValue::text($row['mock_evaluation']),
                'referenceDate'        => LegacyValue::date($row['reference_date']),
                'referenceBy'          => $context->staffNamed($row['reference_consultant']),
                'referenceStatus'      => OnboardingMap::reference($row['reference_status']),
                'profileReviewDate'    => LegacyValue::date($row['profile_review_date']),
                'profileReviewBy'      => $context->staffNamed($row['profile_review_consultant']),
                'profileReviewStatus'  => OnboardingMap::profileReview($row['profile_review_status']),
                'idCheckDate'          => LegacyValue::date($row['iddbs_date']),
                'idCheckBy'            => $context->staffNamed($row['iddbs_consultant']),
                'idCheckStatus'        => OnboardingMap::idCheck($row['iddbs_status']),
                'dbsCheckStatus'       => OnboardingMap::dbsCheck($row['dbs_status']),
                'dbsNotes'             => LegacyValue::text($row['dbs_notes']),
                'hourlyRateDate'       => LegacyValue::date($row['hourly_rate_date']),
                'hourlyRateBy'         => $context->staffNamed($row['hourly_rate_consultant']),
                'hourlyRatePence'      => 0 === $hourlyRate ? null : $hourlyRate,
                'hourlyRateNotes'      => LegacyValue::text($row['hourly_rate_notes']),
                'unapprovedDate'       => LegacyValue::date($row['unapproved_status_date']),
                'unapprovedBy'         => $context->staffNamed($row['unapproved_status_consultant']),
                'unapprovedReason'     => LegacyValue::text($row['unapproved_status_reason']),
                'unapprovedNotes'      => LegacyValue::text($row['unapproved_status_notes']),
                'generalNoteDate'      => LegacyValue::date($row['general_date']),
                'generalNoteBy'        => $context->staffNamed($row['general_consultant']),
                'generalNotes'         => LegacyValue::text($row['general_notes']),
                'flag'                 => OnboardingMap::flag($row['general_flag']),
                'flagReasons'          => LegacyValue::csvList($row['general_flag_reason']),
                'senDate'              => LegacyValue::date($row['sen_date']),
                'senBy'                => $context->staffNamed($row['sen_consultant']),
                'senExperience'        => LegacyValue::csvList($row['selected_sen']),
                'semhExperience'       => LegacyValue::csvList($row['selected_semh']),
                'senNotes'             => LegacyValue::text($row['sen_notes']),
                'contactMethods'       => LegacyValue::jsonList($row['contact_methods'], 'tz_tutors_insights.contact_methods'),
                'nickname'             => LegacyValue::text($row['nickname']),
                'positiveFeedback'     => (int)$row['positive_feedback'],
                'neutralFeedback'      => (int)$row['neutral_feedback'],
                'negativeFeedback'     => (int)$row['negative_feedback'],
            ]));
            $result->imported();
        }

        $context->em->flush();
        $result->reconcile($context->count(TutorOnboarding::class));

        return $result;
    }

    /**
     * tz_tutors_insights.hourly_rate_amount is a FLOAT column; MariaDB returns it without trailing zeros ("27.5").
     */
    private static function decimal(?string $value): ?string
    {
        $value = LegacyValue::text($value);

        return null === $value ? null : number_format((float)$value, 2, '.', '');
    }

    private static function time(?string $value): ?\DateTimeImmutable
    {
        $value = LegacyValue::text($value);
        if (null === $value) {
            return null;
        }
        $time = \DateTimeImmutable::createFromFormat('!H:i:s', $value);

        return false === $time ? null : $time;
    }
}
