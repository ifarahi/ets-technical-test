<?php

declare(strict_types=1);

namespace App\Tests\Functional\Command;

use App\Command\SeedDemoDataCommand;
use App\Document\Reservation;
use App\Document\TestSession;
use App\Document\User;
use App\Tests\Functional\ApiTestCase;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class SeedDemoDataCommandTest extends ApiTestCase
{
    #[Test]
    public function itLoadsConsistentDemoDataOnce(): void
    {
        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('app:seed'));

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        $this->documentManager()->clear();

        $sessions = $this->documentManager()->getRepository(TestSession::class)->findAll();
        $reservations = $this->documentManager()->getRepository(Reservation::class)->findAll();
        self::assertCount(49, $sessions);
        self::assertCount(4, $reservations);
        self::assertCount(2, $this->documentManager()->getRepository(User::class)->findAll());

        // Every booked seat is backed by exactly one reservation.
        $booked = array_sum(array_map(static fn (TestSession $session): int => $session->bookedSeats(), $sessions));
        self::assertSame(\count($reservations), $booked);

        // Demo credentials documented in the README work.
        $this->login(SeedDemoDataCommand::CANDIDATE_EMAIL, SeedDemoDataCommand::CANDIDATE_PASSWORD);
        $this->login(SeedDemoDataCommand::ADMIN_EMAIL, SeedDemoDataCommand::ADMIN_PASSWORD);

        $command->execute([]);
        $command->assertCommandIsSuccessful();
        self::assertStringContainsString('nothing to do', $command->getDisplay());
        self::assertSame(49, $this->documentManager()->getDocumentCollection(TestSession::class)->countDocuments());
    }
}
