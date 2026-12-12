<?php

declare(strict_types=1);

namespace App\Service;

use App\Document\TestSession;
use App\Document\User;
use App\Dto\Request\SessionListQuery;
use App\Dto\Request\TestSessionRequest;
use App\Dto\Response\PaginationMetadata;
use App\Dto\Response\TestSessionPageResponse;
use App\Dto\Response\TestSessionResponse;
use App\Exception\CapacityBelowBookedSeatsException;
use App\Exception\ResourceNotFoundException;
use App\Exception\SessionHasReservationsException;
use App\Mongo\TransactionRunner;
use App\Repository\ReservationRepository;
use App\Repository\TestSessionRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Driver\Session;
use Psr\Clock\ClockInterface;

/**
 * Test session catalog (read side) and administration (write side).
 */
final readonly class TestSessionService
{
    public function __construct(
        private TestSessionRepository $sessions,
        private ReservationRepository $reservations,
        private DocumentManager $documentManager,
        private TransactionRunner $transaction,
        private ClockInterface $clock,
    ) {
    }

    /**
     * Upcoming sessions, paginated, flagged with what the user already booked
     * (two queries per page, whatever its size).
     */
    public function listUpcoming(SessionListQuery $query, User $user): TestSessionPageResponse
    {
        $now = $this->clock->now();

        $sessions = $this->sessions->findUpcoming($now, $query->language(), $query->offset(), $query->limit);
        $total = $this->sessions->countUpcoming($now, $query->language());
        $bookedIds = $this->reservations->findBookedSessionIds(
            $user,
            array_values(array_filter(array_map(static fn (TestSession $session): ?string => $session->id, $sessions))),
        );

        return new TestSessionPageResponse(
            array_map(
                static fn (TestSession $session): TestSessionResponse => TestSessionResponse::fromSession(
                    $session,
                    \in_array($session->id, $bookedIds, true),
                ),
                $sessions,
            ),
            new PaginationMetadata($query->page, $query->limit, $total),
        );
    }

    public function isBookedBy(TestSession $session, User $user): bool
    {
        return $this->reservations->existsFor($user, $session);
    }

    public function create(TestSessionRequest $request): TestSession
    {
        \assert(null !== $request->startsAt && null !== $request->capacity);

        $session = new TestSession($request->language(), $request->startsAt, $request->location, $request->capacity);

        $this->documentManager->persist($session);
        $this->documentManager->flush();

        return $session;
    }

    public function update(TestSession $session, TestSessionRequest $request): TestSession
    {
        \assert(null !== $session->id && null !== $request->startsAt && null !== $request->capacity);

        $updated = $this->sessions->update(
            $session->id,
            $request->language(),
            $request->startsAt,
            $request->location,
            $request->capacity,
            $this->clock->now(),
        );

        if (!$updated) {
            throw new CapacityBelowBookedSeatsException();
        }

        $this->documentManager->refresh($session);

        return $session;
    }

    /**
     * A session with reservations cannot be deleted: its candidates would lose
     * their booking silently. Checked inside a transaction, so a booking made
     * at the same moment either completes first (and blocks the deletion)
     * or fails because the session is gone.
     */
    public function delete(TestSession $session): void
    {
        $sessionId = $session->id ?? throw new ResourceNotFoundException();

        $this->transaction->run(function (Session $mongoSession) use ($sessionId): void {
            if ($this->reservations->existsForSession($sessionId, $mongoSession)) {
                throw new SessionHasReservationsException();
            }

            $this->sessions->createQueryBuilder()
                ->remove()
                ->field('id')->equals($sessionId)
                ->getQuery(['session' => $mongoSession])
                ->execute();
        });

        $this->documentManager->detach($session);
    }
}
