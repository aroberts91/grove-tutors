<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\Tutor\TutorDegree;
use App\Entity\Tutor\TutorQualification;
use App\Entity\Tutor\TutorSubject;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\Mapping\TutorMap;
use App\LegacyImport\StepResult;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Subjects/instruments with levels, degrees and qualification grades of each tutor.
 */
#[AsTaggedItem(priority: 70)]
final readonly class TutorDetailsStep implements ImportStep
{
    public function name(): string
    {
        return 'tutor details';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());

        foreach ($context->rows('SELECT tutor_id, subject_id, instrument_id, level_id FROM tz_tutors_subjects ORDER BY id') as $row) {
            $result->read();
            $tutor = $context->tutorsByLegacyUserId[(int)$row['tutor_id']] ?? null;
            if (null === $tutor) {
                $result->skipped('belongs to a deleted tutor');
                continue;
            }
            $levels = array_map(
                static fn (string $id): \App\Entity\Lookup\Level => $context->level((int)$id),
                LegacyValue::jsonList($row['level_id'], 'tz_tutors_subjects.level_id'),
            );
            $instrumentId = LegacyValue::int($row['instrument_id']);
            $context->persist(null !== $instrumentId
                ? new TutorSubject($tutor, null, $context->instrument($instrumentId), $levels)
                : new TutorSubject($tutor, $context->subject((int)$row['subject_id']), null, $levels));
            $result->imported();
        }

        foreach ($context->rows('SELECT tutor_id, degree_title, university, start_year, finish_year FROM tz_tutors_degrees ORDER BY id') as $row) {
            $result->read();
            $tutor = $context->tutorsByLegacyUserId[(int)$row['tutor_id']] ?? null;
            if (null === $tutor) {
                $result->skipped('belongs to a deleted tutor');
                continue;
            }
            $context->persist(new TutorDegree(
                $tutor,
                trim((string)$row['degree_title']),
                trim((string)$row['university']),
                self::year($row['start_year']),
                self::year($row['finish_year']),
            ));
            $result->imported();
        }

        foreach ($context->rows('SELECT tutor_id, subject_id, grade, type FROM tz_tutors_qualifications ORDER BY id') as $row) {
            $result->read();
            $tutor = $context->tutorsByLegacyUserId[(int)$row['tutor_id']] ?? null;
            if (null === $tutor) {
                $result->skipped('belongs to a deleted tutor');
                continue;
            }
            $context->persist(new TutorQualification(
                $tutor,
                $context->subject((int)$row['subject_id']),
                trim((string)$row['grade']),
                TutorMap::qualificationStage($row['type']),
            ));
            $result->imported();
        }

        $context->em->flush();
        $result->reconcile(
            $context->count(TutorSubject::class) + $context->count(TutorDegree::class) + $context->count(TutorQualification::class),
        );

        return $result;
    }

    private static function year(?string $value): ?int
    {
        $year = LegacyValue::int($value);

        return null === $year || 0 === $year ? null : $year;
    }
}
