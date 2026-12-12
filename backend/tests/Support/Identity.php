<?php

declare(strict_types=1);

namespace App\Tests\Support;

/** Gives an id to a document without a database, as the ODM does on persist. */
final class Identity
{
    /**
     * @template T of object
     *
     * @param T $document
     *
     * @return T
     */
    public static function assign(object $document, string $id): object
    {
        new \ReflectionProperty($document, 'id')->setValue($document, $id);

        return $document;
    }
}
