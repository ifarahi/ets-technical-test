<?php

declare(strict_types=1);

namespace App\Document;

use App\Repository\ReservationRepository;
use Doctrine\ODM\MongoDB\Mapping\Attribute as ODM;
use MongoDB\BSON\ObjectId;

/**
 * A seat booked by a user in a test session.
 *
 * The unique index on (sessionId, userId) is the source of truth for
 * "a user can only book a session once": it holds even under concurrent requests.
 *
 * Reservations are created and deleted inside MongoDB transactions together
 * with the seat counter of their session (see ReservationService).
 */
#[ODM\Document(collection: 'reservations', repositoryClass: ReservationRepository::class, readOnly: true)]
#[ODM\UniqueIndex(keys: ['session' => 'asc', 'user' => 'asc'])]
#[ODM\Index(keys: ['user' => 'asc', 'reservedAt' => 'desc'])]
class Reservation
{
    #[ODM\Id]
    public private(set) ?string $id = null;

    #[ODM\ReferenceOne(name: 'sessionId', targetDocument: TestSession::class, storeAs: 'id')]
    public private(set) TestSession $session;

    #[ODM\ReferenceOne(name: 'userId', targetDocument: User::class, storeAs: 'id')]
    public private(set) User $user;

    #[ODM\Field(type: 'date_immutable')]
    public private(set) \DateTimeImmutable $reservedAt;

    /**
     * The id is assigned upfront so the reservation can be written inside a
     * transaction (outside of the unit of work) and referenced right away.
     */
    public function __construct(TestSession $session, User $user, ?\DateTimeImmutable $reservedAt = null)
    {
        $this->id = (string) new ObjectId();
        $this->session = $session;
        $this->user = $user;
        $this->reservedAt = $reservedAt ?? new \DateTimeImmutable();
    }

    public function isOwnedBy(User $user): bool
    {
        return null !== $user->id && $this->user->id === $user->id;
    }
}
