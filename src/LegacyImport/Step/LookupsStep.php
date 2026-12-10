<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\BlockedEmail;
use App\Entity\Lookup\Instrument;
use App\Entity\Lookup\Level;
use App\Entity\Lookup\Subject;
use App\Entity\PostcodeLocation;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\ReconciliationFailed;
use App\LegacyImport\StepResult;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Subjects, instruments, levels, the postcode geocode cache and the enquiry spam block-list.
 */
#[AsTaggedItem(priority: 100)]
final readonly class LookupsStep implements ImportStep
{
    public function name(): string
    {
        return 'lookups';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());

        foreach ($context->rows('SELECT id, name FROM tz_academic_subjects ORDER BY id') as $row) {
            $result->read();
            $context->subjects[(int)$row['id']] = $context->persist(new Subject(trim((string)$row['name']), false, (int)$row['id']));
            $result->imported();
        }

        foreach ($context->rows('SELECT id, name FROM tz_instruments ORDER BY id') as $row) {
            $result->read();
            $context->instruments[(int)$row['id']] = $context->persist(new Instrument(trim((string)$row['name']), false, (int)$row['id']));
            $result->imported();
        }

        // Two legacy level lists share ids: tz_arrangement_levels (the full ordered list) and tz_levels (a subset
        // used on tutor profiles). They become one list.
        $levels = [];
        foreach ($context->rows('SELECT id, name, level_order FROM tz_arrangement_levels ORDER BY level_order') as $row) {
            $result->read();
            $levels[(int)$row['id']] = ['name' => trim((string)$row['name']), 'position' => (int)$row['level_order']];
        }
        foreach ($context->rows('SELECT id, name, level_order FROM tz_levels ORDER BY level_order') as $row) {
            $result->read();
            $id = (int)$row['id'];
            if (isset($levels[$id])) {
                if ($levels[$id]['name'] !== trim((string)$row['name'])) {
                    throw new ReconciliationFailed(\sprintf('Level #%d is "%s" in tz_arrangement_levels but "%s" in tz_levels.', $id, $levels[$id]['name'], (string)$row['name']));
                }
                $result->merged('level also in tz_arrangement_levels');
                continue;
            }
            $levels[$id] = ['name' => trim((string)$row['name']), 'position' => 100 + (int)$row['level_order']];
        }
        foreach ($levels as $id => $level) {
            $context->levels[$id] = $context->persist(new Level($level['name'], $level['position'], false, $id));
            $result->imported();
        }

        $postcodes = [];
        foreach ($context->rows('SELECT postcode, lat, lng FROM tz_postcodes ORDER BY id') as $row) {
            $result->read();
            $postcode = self::normalisePostcode((string)$row['postcode']);
            if (isset($postcodes[$postcode])) {
                $result->merged('duplicate postcode');
                continue;
            }
            $postcodes[$postcode] = true;
            $context->persist(new PostcodeLocation($postcode, (string)$row['lat'], (string)$row['lng']));
            $result->imported();
        }

        $emails = [];
        foreach ($context->rows('SELECT email FROM tz_spam_email') as $row) {
            $result->read();
            $email = mb_strtolower((string)LegacyValue::text($row['email']));
            if ('' === $email) {
                $result->skipped('empty email');
                continue;
            }
            if (isset($emails[$email])) {
                $result->merged('duplicate email');
                continue;
            }
            $emails[$email] = true;
            $context->persist(new BlockedEmail($email));
            $result->imported();
        }

        $context->em->flush();
        $result->reconcile(
            $context->count(Subject::class) + $context->count(Instrument::class) + $context->count(Level::class)
            + $context->count(PostcodeLocation::class) + $context->count(BlockedEmail::class),
        );

        return $result;
    }

    private static function normalisePostcode(string $postcode): string
    {
        $compact = strtoupper((string)preg_replace('/\s+/', '', $postcode));

        return \strlen($compact) > 3 ? substr($compact, 0, -3) . ' ' . substr($compact, -3) : $compact;
    }
}
