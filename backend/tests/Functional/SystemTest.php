<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

final class SystemTest extends ApiTestCase
{
    #[Test]
    public function theHealthCheckIsPublic(): void
    {
        $body = $this->request('GET', '/api/health');

        self::assertResponseIsSuccessful();
        self::assertSame(['status' => 'ok', 'checks' => ['database' => 'up']], $body);
    }

    #[Test]
    public function theOpenApiDocumentDescribesEveryEndpoint(): void
    {
        $body = $this->request('GET', '/api/docs.json');

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertStringStartsWith('3.', self::string($body['openapi']));
        self::assertIsArray($body['paths']);
        foreach (['/api/auth/register', '/api/auth/login', '/api/me', '/api/me/reservations', '/api/sessions', '/api/sessions/{id}', '/api/reservations', '/api/reservations/{id}'] as $path) {
            self::assertArrayHasKey($path, $body['paths']);
        }
    }

    #[Test]
    public function theSwaggerUiIsServed(): void
    {
        $this->client->request('GET', '/api/docs');

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#swagger-ui');
    }

    #[Test]
    public function unknownApiRoutesAnswerWithAProblem(): void
    {
        $body = $this->request('GET', '/api/does-not-exist');

        self::assertProblem(Response::HTTP_NOT_FOUND, 'not_found', $body);
    }
}
