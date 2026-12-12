<?php

declare(strict_types=1);

namespace App\Mongo;

use MongoDB\Driver\Exception\BulkWriteException;
use MongoDB\Driver\Exception\ServerException;

final class MongoErrors
{
    private const int DUPLICATE_KEY = 11000;

    /** Whether a write was rejected by a unique index. */
    public static function isDuplicateKey(\Throwable $exception): bool
    {
        if ($exception instanceof BulkWriteException) {
            foreach ($exception->getWriteResult()->getWriteErrors() as $error) {
                if (self::DUPLICATE_KEY === $error->getCode()) {
                    return true;
                }
            }
        }

        if ($exception instanceof ServerException && self::DUPLICATE_KEY === $exception->getCode()) {
            return true;
        }

        return null !== $exception->getPrevious() && self::isDuplicateKey($exception->getPrevious());
    }
}
