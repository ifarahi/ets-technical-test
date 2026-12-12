<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

final class ProfileTest extends ApiTestCase
{
    #[Test]
    public function aUserCanSeeTheirAccount(): void
    {
        $user = $this->createUser('jane@example.com', 'Jane Doe');

        $body = $this->request('GET', '/api/me', token: $this->login());

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertSame($user->id, $body['id']);
        self::assertSame('Jane Doe', $body['name']);
        self::assertSame('jane@example.com', $body['email']);
    }

    #[Test]
    public function onlyTheFieldsSentAreUpdated(): void
    {
        $this->createUser('jane@example.com', 'Jane Doe');

        $body = $this->request('PATCH', '/api/me', ['name' => '  Jane Smith '], $this->login());

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertSame('Jane Smith', $body['name']);
        self::assertSame('jane@example.com', $body['email']);
    }

    #[Test]
    public function anEmailUsedByAnotherAccountIsRefused(): void
    {
        $this->createUser('jane@example.com');
        $this->createUser('john@example.com', 'John Doe');

        $body = $this->request('PATCH', '/api/me', ['email' => 'John@Example.com'], $this->login());

        self::assertProblem(Response::HTTP_CONFLICT, 'email_already_used', $body);
    }

    #[Test]
    public function keepingTheSameEmailIsNotAConflict(): void
    {
        $this->createUser('jane@example.com');

        $this->request('PATCH', '/api/me', ['email' => 'JANE@example.com', 'name' => 'Jane'], $this->login());

        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function invalidProfileDataIsRejected(): void
    {
        $this->createUser('jane@example.com');

        $body = $this->request('PATCH', '/api/me', ['name' => '', 'email' => 'nope'], $this->login());

        self::assertProblem(Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_failed', $body);
        self::assertIsArray($body);
        self::assertIsArray($body['violations']);
        self::assertSame(['name', 'email'], array_column($body['violations'], 'field'));
    }
}
