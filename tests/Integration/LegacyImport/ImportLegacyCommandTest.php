<?php

declare(strict_types=1);

namespace App\Tests\Integration\LegacyImport;

use App\Entity\User;
use App\Tests\Support\LegacyFixtures;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ImportLegacyCommandTest extends KernelTestCase
{
    public function testRefusesToImportOverExistingDataWithoutPurge(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->persist(User::create('existing@example.com', 'Existing User', ['ROLE_TUTOR']));
        $em->flush();

        $tester = $this->command();
        $tester->execute([]);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('already contains data', $tester->getDisplay());
        self::assertSame(1, $em->getRepository(User::class)->count([]), 'nothing was changed');
    }

    public function testPurgeReplacesExistingDataAndReportsEveryStep(): void
    {
        self::bootKernel();
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $em->persist(User::create('existing@example.com', 'Existing User', ['ROLE_TUTOR']));
        $em->flush();

        $legacy   = self::getContainer()->get('doctrine.dbal.legacy_connection');
        $fixtures = new LegacyFixtures($legacy);
        $fixtures->user(500, 'Jane Tutor', 'jane@example.com', [11]);
        $fixtures->insert('tz_tutors', ['tutor_id' => 500, 'status' => 2]);

        $tester = $this->command();
        $tester->execute(['--purge' => true]);

        $tester->assertCommandIsSuccessful();
        $display = $tester->getDisplay();
        foreach (['lookups', 'staff', 'tutors', 'tutor details', 'onboarding'] as $step) {
            self::assertStringContainsString($step, $display);
        }
        $em->clear();
        self::assertSame(['jane@example.com'], array_map(
            static fn (User $user): ?string => $user->getEmail(),
            $em->getRepository(User::class)->findAll(),
        ));
    }

    private function command(): CommandTester
    {
        $kernel = self::$kernel;
        self::assertNotNull($kernel);

        return new CommandTester((new Application($kernel))->find('app:import-legacy'));
    }
}
