<?php

declare(strict_types=1);

namespace App\Service;

use App\Document\Reservation;
use App\Document\TestSession;
use App\Document\User;
use App\Exception\ReservationNotCancellableException;
use App\Exception\ResourceNotFoundException;
use App\Exception\SessionAlreadyBookedException;
use App\Exception\SessionFullException;
use App\Exception\SessionNotBookableException;
use App\Mongo\TransactionRunner;
use App\Repository\ReservationRepository;
use App\Repository\TestSessionRepository;
use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Driver\Session;
use Psr\Clock\ClockInterface;

/**
 * Booking and cancellation.
 *
 * Each operation changes two documents (the reservation and the seat counter
 * of its session) inside one MongoDB transaction: they can never disagree,
 * even when requests run concurrently or the process crashes mid-way.
 */
final readonly class ReservationService
{
    public function __construct(
        private TestSessionRepository $sessions,
        private ReservationRepository $reservations,
        private DocumentManager $documentManager,
        private TransactionRunner $transaction,
        private ClockInterface $clock,
    ) {
    }

    /** @return list<Reservation> */
    public function listFor(User $user): array
    {
        return $this->reservations->findByUser($user);
    }

    public function book(User $user, string $sessionId): Reservation
    {
        $session = $this->sessions->find($sessionId) ?? throw new ResourceNotFoundException('This session does not exist.');
        $now = $this->clock->now();

        // Fast, friendly checks. The transaction below re-checks them atomically.
        if ($session->hasStarted($now)) {
            throw new SessionNotBookableException();
        }
        if ($this->reservations->existsFor($user, $session)) {
            throw new SessionAlreadyBookedException();
        }

        $reservation = new Reservation($session, $user, $now);

        $this->transaction->run(function (Session $mongoSession) use ($session, $reservation, $now): void {
            \assert(null !== $session->id);

            if (!$this->sessions->takeSeat($session->id, $now, $mongoSession)) {
                throw $session->hasStarted($this->clock->now()) ? new SessionNotBookableException() : new SessionFullException();
            }

            if (!$this->reservations->insert($reservation, $mongoSession)) {
                // Aborting the transaction also gives the seat back.
                throw new SessionAlreadyBookedException();
            }
        });

        return $this->reload($reservation, $session);
    }

    public function cancel(Reservation $reservation): void
    {
        $session = $reservation->session;
        $now = $this->clock->now();

        if ($session->hasStarted($now)) {
            throw new ReservationNotCancellableException();
        }

        $this->transaction->run(function (Session $mongoSession) use ($reservation, $session, $now): void {
            \assert(null !== $reservation->id && null !== $session->id);

            // Already deleted by a concurrent request: do not release the seat twice.
            if (!$this->reservations->delete($reservation->id, $mongoSession)) {
                throw new ResourceNotFoundException('This reservation does not exist.');
            }

            $this->sessions->releaseSeat($session->id, $now, $mongoSession);
        });

        $this->documentManager->detach($reservation);
        $this->documentManager->refresh($session);
    }

    /** Returns the managed reservation, with an up-to-date seat counter on its session. */
    private function reload(Reservation $reservation, TestSession $session): Reservation
    {
        $this->documentManager->refresh($session);

        return $this->reservations->find($reservation->id) ?? throw new \LogicException('The reservation was just created.');
    }
}
