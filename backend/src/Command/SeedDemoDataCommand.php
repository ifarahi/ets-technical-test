<?php

declare(strict_types=1);

namespace App\Command;

use App\Document\TestSession;
use App\Document\User;
use App\Enum\Language;
use App\Repository\TestSessionRepository;
use App\Repository\UserRepository;
use App\Service\ReservationService;
use Doctrine\ODM\MongoDB\DocumentManager;
use Psr\Clock\ClockInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Loads demo accounts and an upcoming session catalog.
 *
 * Idempotent: existing accounts are left untouched and sessions are only
 * created when the catalog is empty, so it runs safely on every start.
 */
#[AsCommand(name: 'app:seed', description: 'Load demo users, sessions and reservations (idempotent).')]
final readonly class SeedDemoDataCommand
{
    public const string ADMIN_EMAIL = 'admin@ets.test';
    public const string ADMIN_PASSWORD = 'Admin#2026';
    public const string CANDIDATE_EMAIL = 'candidate@ets.test';
    public const string CANDIDATE_PASSWORD = 'Candidate#2026';

    private const array LOCATIONS = [
        'ETS Test Center - Paris La Défense',
        'ETS Test Center - Lyon Part-Dieu',
        'ETS Test Center - London Bridge',
        'ETS Test Center - Madrid Castellana',
        'ETS Test Center - Berlin Mitte',
        'ETS Test Center - Casablanca Maarif',
        'ETS Test Center - Dubai Knowledge Park',
        'ETS Test Center - Amsterdam Zuid',
    ];

    public function __construct(
        private DocumentManager $documentManager,
        private UserRepository $users,
        private TestSessionRepository $sessions,
        private ReservationService $reservations,
        private UserPasswordHasherInterface $passwordHasher,
        private ClockInterface $clock,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $admin = $this->ensureUser('Alex Martin', self::ADMIN_EMAIL, self::ADMIN_PASSWORD, [User::ROLE_ADMIN]);
        $candidate = $this->ensureUser('Camille Durand', self::CANDIDATE_EMAIL, self::CANDIDATE_PASSWORD);

        if ($this->sessions->hasAny()) {
            $io->success('Demo data already present, nothing to do.');

            return 0;
        }

        $sessions = $this->createSessions();
        $this->createReservations($sessions, $admin, $candidate);

        $io->success(\sprintf('Created %d sessions. Log in as %s or %s.', \count($sessions), self::CANDIDATE_EMAIL, self::ADMIN_EMAIL));

        return 0;
    }

    /** @param list<string> $roles */
    private function ensureUser(string $name, string $email, string $password, array $roles = []): User
    {
        $user = $this->users->findOneByEmail($email);
        if (null !== $user) {
            return $user;
        }

        $user = new User($name, $email, hashedPassword: '', roles: $roles);
        $user->changePassword($this->passwordHasher->hashPassword($user, $password));
        $this->users->save($user);

        return $user;
    }

    /** @return list<TestSession> */
    private function createSessions(): array
    {
        $languages = Language::cases();
        $paris = new \DateTimeZone('Europe/Paris');
        $firstDay = $this->clock->now()->setTimezone($paris)->setTime(0, 0)->modify('+2 days');

        $sessions = [];
        for ($i = 0; $i < 48; ++$i) {
            $startsAt = $firstDay
                ->modify(\sprintf('+%d days', intdiv($i * 5, 2)))
                ->setTime(0 === $i % 2 ? 9 : 14, 0)
                ->setTimezone(new \DateTimeZone('UTC'));

            $sessions[] = $session = new TestSession(
                $languages[$i % \count($languages)],
                $startsAt,
                self::LOCATIONS[($i * 3) % \count(self::LOCATIONS)],
                capacity: [12, 20, 25, 30, 15][$i % 5],
            );
            $this->documentManager->persist($session);
        }

        // A tiny session, to show what a full session looks like.
        $sessions[] = $full = new TestSession(Language::English, $firstDay->setTime(10, 0)->setTimezone(new \DateTimeZone('UTC')), self::LOCATIONS[0], capacity: 1);
        $this->documentManager->persist($full);

        $this->documentManager->flush();

        return $sessions;
    }

    /** @param list<TestSession> $sessions */
    private function createReservations(array $sessions, User $admin, User $candidate): void
    {
        $full = $sessions[\count($sessions) - 1]; // the tiny session, created last
        \assert(null !== $full->id);
        $this->reservations->book($admin, $full->id);

        foreach ([1, 4, 9] as $index) {
            $sessionId = $sessions[$index]->id;
            \assert(null !== $sessionId);
            $this->reservations->book($candidate, $sessionId);
        }
    }
}
