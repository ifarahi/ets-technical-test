<?php

declare(strict_types=1);

namespace App\Repository;

use App\Document\TestSession;
use App\Enum\Language;
use Doctrine\Bundle\MongoDBBundle\ManagerRegistry;
use Doctrine\Bundle\MongoDBBundle\Repository\ServiceDocumentRepository;
use Doctrine\ODM\MongoDB\Query\Builder;
use MongoDB\BSON\UTCDateTime;
use MongoDB\Driver\Session;
use MongoDB\UpdateResult;

/**
 * Seat counters are only ever changed by single atomic queries guarded by
 * conditions, never by "read, compute, write back": two concurrent requests
 * can therefore never oversell a session.
 *
 * @extends ServiceDocumentRepository<TestSession>
 */
class TestSessionRepository extends ServiceDocumentRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TestSession::class);
    }

    /**
     * Upcoming sessions, soonest first.
     *
     * @return list<TestSession>
     */
    public function findUpcoming(\DateTimeImmutable $now, ?Language $language, int $offset, int $limit): array
    {
        /** @var list<TestSession> */
        return $this->upcomingQuery($now, $language)
            ->sort(['startsAt' => 'asc', 'id' => 'asc']) // id: stable order for sessions starting together
            ->skip($offset)
            ->limit($limit)
            ->getQuery()
            ->toArray();
    }

    public function hasAny(): bool
    {
        return null !== $this->createQueryBuilder()->select('_id')->hydrate(false)->getQuery()->getSingleResult();
    }

    public function countUpcoming(\DateTimeImmutable $now, ?Language $language): int
    {
        $count = $this->upcomingQuery($now, $language)->count()->getQuery()->execute();
        \assert(\is_int($count));

        return $count;
    }

    /**
     * Takes one seat if the session has not started and is not full.
     *
     * @return bool false when no seat could be taken
     */
    public function takeSeat(string $sessionId, \DateTimeImmutable $now, Session $mongoSession): bool
    {
        $result = $this->createQueryBuilder()
            ->updateOne()
            ->field('id')->equals($sessionId)
            ->field('startsAt')->gt($now)
            ->field('availableSeats')->gt(0)
            ->field('availableSeats')->inc(-1)
            ->field('updatedAt')->set($now)
            ->getQuery(['session' => $mongoSession])
            ->execute();

        return $result instanceof UpdateResult && 1 === $result->getModifiedCount();
    }

    /** Gives a seat back (reservation cancelled). */
    public function releaseSeat(string $sessionId, \DateTimeImmutable $now, Session $mongoSession): void
    {
        $this->createQueryBuilder()
            ->updateOne()
            ->field('id')->equals($sessionId)
            ->field('availableSeats')->inc(1)
            ->field('updatedAt')->set($now)
            ->getQuery(['session' => $mongoSession])
            ->execute();
    }

    /**
     * Replaces the editable fields of a session in a single atomic update.
     *
     * The capacity can only shrink down to the number of seats already booked;
     * available seats are recomputed server-side from the current document,
     * so bookings happening at the same moment are never lost.
     *
     * @return bool false when the new capacity is lower than the booked seats
     */
    public function update(
        string $sessionId,
        Language $language,
        \DateTimeImmutable $startsAt,
        string $location,
        int $capacity,
        \DateTimeImmutable $now,
    ): bool {
        $bookedSeats = ['$subtract' => ['$capacity', '$availableSeats']];

        $result = $this->createQueryBuilder()
            ->updateOne()
            ->field('id')->equals($sessionId)
            ->addAnd(['$expr' => ['$lte' => [$bookedSeats, $capacity]]])
            ->pipeline([[
                '$set' => [
                    'language' => $language->value,
                    'startsAt' => new UTCDateTime(TestSession::toUtc($startsAt)),
                    'location' => trim($location),
                    // Evaluated against the current document: concurrent bookings are kept.
                    'availableSeats' => ['$subtract' => [$capacity, $bookedSeats]],
                    'capacity' => $capacity,
                    'updatedAt' => new UTCDateTime($now),
                ],
            ]])
            ->getQuery()
            ->execute();

        return $result instanceof UpdateResult && 1 === $result->getMatchedCount();
    }

    private function upcomingQuery(\DateTimeImmutable $now, ?Language $language): Builder
    {
        $builder = $this->createQueryBuilder()->field('startsAt')->gt($now);

        if (null !== $language) {
            $builder->field('language')->equals($language->value);
        }

        return $builder;
    }
}
