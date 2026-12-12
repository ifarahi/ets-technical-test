<?php

declare(strict_types=1);

namespace App\Mongo;

use Doctrine\ODM\MongoDB\DocumentManager;
use MongoDB\Driver\ReadConcern;
use MongoDB\Driver\Session;
use MongoDB\Driver\WriteConcern;

use function MongoDB\with_transaction;

/**
 * Runs a unit of work inside a MongoDB multi-document transaction.
 *
 * Transient errors (e.g. a write conflict with a concurrent booking) make the
 * driver retry the whole callback, so the callback must be idempotent: it may
 * run more than once and must only write through the given session.
 */
final readonly class TransactionRunner
{
    public function __construct(private DocumentManager $documentManager)
    {
    }

    /**
     * @template T
     *
     * @param callable(Session): T $operation
     *
     * @return T
     */
    public function run(callable $operation): mixed
    {
        $session = $this->documentManager->getClient()->startSession();
        $result = null;

        try {
            with_transaction(
                $session,
                static function (Session $session) use ($operation, &$result): void {
                    $result = $operation($session);
                },
                [
                    'readConcern' => new ReadConcern(ReadConcern::SNAPSHOT),
                    'writeConcern' => new WriteConcern(WriteConcern::MAJORITY),
                ],
            );
        } finally {
            $session->endSession();
        }

        /** @var T $result with_transaction() only returns once the callback has completed */
        return $result;
    }
}
