<?php

declare(strict_types=1);

namespace App\LegacyImport\Step;

use App\Entity\StaffMember;
use App\Entity\User;
use App\LegacyImport\ImportContext;
use App\LegacyImport\ImportStep;
use App\LegacyImport\LegacyValue;
use App\LegacyImport\StepResult;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

/**
 * Staff become one record per person (D18):
 * - Joomla accounts in "Tutor Admin" (10) or "Consultant" (13) become the person's login;
 * - other admin accounts (Super Users 8, Assistant 17) with the same name are merged into that person;
 * - names found in onboarding history without an account become former staff without a login.
 */
#[AsTaggedItem(priority: 90)]
final readonly class StaffStep implements ImportStep
{
    private const int GROUP_SUPER_USERS = 8;
    private const int GROUP_TUTOR_ADMIN = 10;
    private const int GROUP_CONSULTANT  = 13;
    private const int GROUP_ASSISTANT   = 17;

    /** tz_tutors_insights columns that record which staff member did something, by name. */
    public const array NAME_COLUMNS = [
        'hourly_rate_consultant', 'intro_call_consultant', 'meeting_consultant', 'general_consultant',
        'unapproved_status_consultant', 'reference_consultant', 'profile_review_consultant', 'iddbs_consultant',
        'sen_consultant', 'mock_consultant',
    ];

    public function name(): string
    {
        return 'staff';
    }

    public function run(ImportContext $context): StepResult
    {
        $result = new StepResult($this->name());

        $accounts = $context->rows(\sprintf(
            'SELECT u.id, u.name, u.email, u.password, u.block, u.registerDate, u.lastvisitDate, GROUP_CONCAT(m.group_id) AS `groups`
             FROM quc7o_users u JOIN quc7o_user_usergroup_map m ON m.user_id = u.id
             WHERE u.id IN (SELECT user_id FROM quc7o_user_usergroup_map WHERE group_id IN (%s))
             GROUP BY u.id ORDER BY u.id',
            implode(',', [self::GROUP_SUPER_USERS, self::GROUP_TUTOR_ADMIN, self::GROUP_CONSULTANT, self::GROUP_ASSISTANT]),
        ));

        $secondary = [];
        foreach ($accounts as $account) {
            $result->read();
            $groups = array_map('intval', explode(',', (string)$account['groups']));
            if (!\in_array(self::GROUP_TUTOR_ADMIN, $groups, true) && !\in_array(self::GROUP_CONSULTANT, $groups, true)) {
                $secondary[] = $account;
                continue;
            }

            $user = $context->persist(User::imported(
                (int)$account['id'],
                LegacyValue::text($account['email']),
                trim((string)$account['name']),
                LegacyValue::text($account['password']),
                [\in_array(self::GROUP_TUTOR_ADMIN, $groups, true) ? User::ROLE_ADMIN : User::ROLE_CONSULTANT],
                '1' === $account['block'],
                LegacyValue::dateTime($account['registerDate']),
                LegacyValue::dateTime($account['lastvisitDate']),
            ));
            $context->usersByLegacyId[(int)$account['id']] = $user;
            $this->addPerson($context, trim((string)$account['name']), $user, (int)$account['id']);
            $result->imported();
        }

        foreach ($secondary as $account) {
            $person = $context->staffByName[mb_strtolower(trim((string)$account['name']))] ?? null;
            if (null === $person) {
                $result->skipped('admin-only account without a matching consultant or admin');
                continue;
            }
            $this->addLegacyUserId($context, $person, (int)$account['id']);
            $result->merged('second account of the same person');
        }

        $nameColumns = implode(' UNION ', array_map(
            static fn (string $column): string => "SELECT TRIM($column) AS name FROM tz_tutors_insights",
            self::NAME_COLUMNS,
        ));
        foreach ($context->rows("SELECT DISTINCT name FROM ($nameColumns) names WHERE name <> '' ORDER BY name") as $row) {
            $name = (string)$row['name'];
            if (!isset($context->staffByName[mb_strtolower($name)])) {
                $this->addPerson($context, $name, null, null);
                $result->note(\sprintf('Former staff member without a login: %s', $name));
            }
        }

        $context->em->flush();
        $result->reconcile($context->count(User::class));

        return $result;
    }

    private function addPerson(ImportContext $context, string $name, ?User $user, ?int $legacyUserId): void
    {
        $person                                       = $context->persist(new StaffMember($name, $user, null === $legacyUserId ? [] : [$legacyUserId]));
        $context->staffByName[mb_strtolower($name)]   = $person;
        if (null !== $legacyUserId) {
            $context->staffByLegacyUserId[$legacyUserId] = $person;
        }
    }

    private function addLegacyUserId(ImportContext $context, StaffMember $person, int $legacyUserId): void
    {
        $person->addLegacyUserId($legacyUserId);
        $context->staffByLegacyUserId[$legacyUserId] = $person;
    }
}
