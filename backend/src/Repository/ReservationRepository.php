<?php

declare(strict_types=1);

namespace App\Repository;

use App\Document\Reservation;
use App\Document\TestSession;
use App\Document\User;
use App\Mongo\MongoErrors;
use Doctrine\Bundle\MongoDBBundle\ManagerRegistry;
use Doctrine\Bundle\MongoDBBundle\Repository\ServiceDocumentRepository;
use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Exception\BulkWriteException;
use MongoDB\Driver\Session;

/**
 * @extends ServiceDocumentRepository<Reservation>
 */
class ReservationRepository extends ServiceDocumentRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * All reservations of a user, most recent first, with their sessions
     * loaded in one extra query (no N+1).
     *
     * @return list<Reservation>
     */
    public function findByUser(User $user): array
    {
        /** @var list<Reservation> */
        return $this->createQueryBuilder()
            ->field('user')->references($user)
            ->sort('reservedAt', 'desc')
            ->field('session')->prime(true)
            ->getQuery()
            ->toArray();
    }

    public function existsFor(User $user, TestSession $session): bool
    {
        return null !== $this->createQueryBuilder()
            ->field('user')->references($user)
            ->field('session')->references($session)
            ->select('_id')
            ->hydrate(false)
            ->getQuery()
            ->getSingleResult();
    }

    public function existsForSession(string $sessionId, ?Session $mongoSession = null): bool
    {
        return null !== $this->createQueryBuilder()
            ->field('session')->equals(new ObjectId($sessionId))
            ->select('_id')
            ->hydrate(false)
            ->getQuery(null !== $mongoSession ? ['session' => $mongoSession] : [])
            ->getSingleResult();
    }

    /**
     * Ids of the sessions, among the given ones, that the user has booked.
     *
     * @param list<string> $sessionIds
     *
     * @return list<string>
     */
    public function findBookedSessionIds(User $user, array $sessionIds): array
    {
        if ([] === $sessionIds) {
            return [];
        }

        $documents = $this->createQueryBuilder()
            ->field('user')->references($user)
            ->field('session')->in(array_map(static fn (string $id): ObjectId => new ObjectId($id), $sessionIds))
            ->select('session')
            ->hydrate(false)
            ->getQuery()
            ->toArray();

        $bookedIds = [];
        foreach ($documents as $document) {
            if (\is_array($document) && ($document['sessionId'] ?? null) instanceof ObjectId) {
                $bookedIds[] = (string) $document['sessionId'];
            }
        }

        return $bookedIds;
    }

    /**
     * Writes a reservation as part of a transaction.
     *
     * Written with the driver because the ODM unit of work cannot take part
     * in a transaction opened by the caller.
     *
     * @return bool false when the user has already booked this session (unique index)
     */
    public function insert(Reservation $reservation, Session $mongoSession): bool
    {
        \assert(null !== $reservation->id && null !== $reservation->session->id && null !== $reservation->user->id);

        try {
            $this->getDocumentManager()->getDocumentCollection(Reservation::class)->insertOne(
                [
                    '_id' => new ObjectId($reservation->id),
                    'sessionId' => new ObjectId($reservation->session->id),
                    'userId' => new ObjectId($reservation->user->id),
                    'reservedAt' => new UTCDateTime($reservation->reservedAt),
                ],
                ['session' => $mongoSession],
            );
        } catch (BulkWriteException $exception) {
            if (MongoErrors::isDuplicateKey($exception)) {
                return false;
            }

            throw $exception;
        }

        return true;
    }

    /** @return bool false when the reservation no longer exists */
    public function delete(string $reservationId, Session $mongoSession): bool
    {
        $result = $this->getDocumentManager()->getDocumentCollection(Reservation::class)->deleteOne(
            ['_id' => new ObjectId($reservationId)],
            ['session' => $mongoSession],
        );

        return 1 === $result->getDeletedCount();
    }
}
