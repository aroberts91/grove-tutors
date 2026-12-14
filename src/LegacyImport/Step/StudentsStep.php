<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\Client\Student;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\Mapping\ClientMap;
use App\LegacyImport\StepResult;
use App\LegacyImport\UnmappedLegacyValue;
use App\ValueObject\SchoolYear;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Students (tz_tutees). The legacy school year was moved on by a 1 September cron, so the stored value is the year
 * group in the academic year the legacy copy was taken.
 */
#[AsTaggedItem(priority: 40)]
final readonly class StudentsStep implements ImportStep
{
    public function name(): string
    {
        return 'students';
    }

    public function run(ImportContext $context): StepResult
    {
        $result       = new StepResult($this->name());
        $academicYear = SchoolYear::academicYearOf($context->copyTakenOn);

        foreach ($context->rows('SELECT * FROM tz_tutees ORDER BY id') as $row) {
            $result->read();
            $client = $context->clients[(int)$row['client_id']] ?? throw UnmappedLegacyValue::for('tz_tutees.client_id', (string)$row['client_id']);
            $year   = LegacyValue::int($row['school_year']);
            $active = LegacyValue::text($row['active']);

            $context->persist(Student::imported((int)$row['id'], $client, trim((string)$row['student_name']), [
                'dateOfBirth'         => LegacyValue::dateFromUnix($row['dob']),
                'gender'              => ClientMap::gender($row['gender']),
                'school'              => LegacyValue::text($row['school']),
                // 0 was the form's empty value.
                'schoolYear'          => null === $year || 0 === $year ? null : new SchoolYear($year, $academicYear),
                'sen'                 => LegacyValue::csvList($row['sen']),
                'semh'                => LegacyValue::csvList($row['semh']),
                'mobile'              => LegacyValue::text($row['mobile']),
                'skypeId'             => LegacyValue::text($row['skype_id']),
                'consultantNotesDate' => LegacyValue::date($row['notes_date']),
                'consultantNotesBy'   => $context->staff($row['notes_consultant'], 'tz_tutees.notes_consultant'),
                'notes'               => LegacyValue::text($row['extra']),
                // Whether a student is active follows from their arrangements; this column stopped being used.
                'legacyData'          => null === $active ? [] : ['active' => $active],
            ]));
            $result->imported();
        }

        $context->em->flush();
        $result->reconcile($context->count(Student::class));

        return $result;
    }
}
