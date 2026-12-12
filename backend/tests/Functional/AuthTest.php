<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Lexik\Bundle\JWTAuthenticationBundle\Encoder\JWTEncoderInterface;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

final class AuthTest extends ApiTestCase
{
    #[Test]
    public function registeringCreatesAnAccountAndLogsTheUserIn(): void
    {
        $body = $this->request('POST', '/api/auth/register', [
            'name' => 'Jane Doe',
            'email' => 'Jane.Doe@Example.com ',
            'password' => self::PASSWORD,
        ]);

        self::assertStatus(Response::HTTP_CREATED);
        self::assertIsArray($body);
        self::assertIsString($body['token']);
        self::assertIsArray($body['user']);
        self::assertSame('jane.doe@example.com', $body['user']['email'], 'Emails are stored normalized.');
        self::assertSame(['ROLE_USER'], $body['user']['roles']);
        self::assertArrayNotHasKey('password', $body['user']);

        $this->request('GET', '/api/me', token: $body['token']);
        self::assertResponseIsSuccessful();
    }

    #[Test]
    public function anEmailCanOnlyBeRegisteredOnceWhateverItsCase(): void
    {
        $this->createUser('jane@example.com');

        $body = $this->request('POST', '/api/auth/register', [
            'name' => 'Jane Again',
            'email' => 'JANE@example.com',
            'password' => self::PASSWORD,
        ]);

        self::assertProblem(Response::HTTP_CONFLICT, 'email_already_used', $body);
    }

    #[Test]
    public function registrationRejectsInvalidData(): void
    {
        $body = $this->request('POST', '/api/auth/register', ['name' => 'J', 'email' => 'not-an-email', 'password' => '123']);

        self::assertProblem(Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_failed', $body);
        self::assertIsArray($body);
        self::assertIsArray($body['violations']);
        self::assertSame(['name', 'email', 'password'], array_column($body['violations'], 'field'));
    }

    #[Test]
    public function loginReturnsATokenAndTheUser(): void
    {
        $this->createUser('jane@example.com', 'Jane Doe');

        $body = $this->request('POST', '/api/auth/login', ['email' => 'JANE@example.com', 'password' => self::PASSWORD]);

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertIsString($body['token']);
        self::assertIsArray($body['user']);
        self::assertSame('Jane Doe', $body['user']['name']);
    }

    #[Test]
    public function loginFailsWithAWrongPassword(): void
    {
        $this->createUser('jane@example.com');

        $body = $this->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong-password']);

        self::assertProblem(Response::HTTP_UNAUTHORIZED, 'invalid_credentials', $body);
    }

    #[Test]
    public function loginFailsTheSameWayForAnUnknownEmail(): void
    {
        $body = $this->request('POST', '/api/auth/login', ['email' => 'nobody@example.com', 'password' => self::PASSWORD]);

        self::assertProblem(Response::HTTP_UNAUTHORIZED, 'invalid_credentials', $body);
    }

    #[Test]
    public function loginIsThrottledAfterRepeatedFailures(): void
    {
        $this->createUser('jane@example.com');

        for ($attempt = 1; $attempt <= 5; ++$attempt) {
            $this->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong-password']);
        }
        $body = $this->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => self::PASSWORD]);

        self::assertProblem(Response::HTTP_TOO_MANY_REQUESTS, 'too_many_requests', $body);
    }

    #[Test]
    public function protectedRoutesRequireAToken(): void
    {
        $body = $this->request('GET', '/api/me');

        self::assertProblem(Response::HTTP_UNAUTHORIZED, 'token_missing', $body);
    }

    #[Test]
    public function forgedTokensAreRejected(): void
    {
        $body = $this->request('GET', '/api/me', token: 'eyJhbGciOiJSUzI1NiJ9.eyJzdWIiOiJ4In0.forged');

        self::assertProblem(Response::HTTP_UNAUTHORIZED, 'token_invalid', $body);
    }

    #[Test]
    public function expiredTokensAreRejected(): void
    {
        $user = $this->createUser();
        $expired = static::getContainer()->get(JWTEncoderInterface::class)->encode(['sub' => $user->id, 'roles' => $user->getRoles(), 'exp' => time() - 60]);

        $body = $this->request('GET', '/api/me', token: $expired);

        self::assertProblem(Response::HTTP_UNAUTHORIZED, 'token_expired', $body);
    }

    #[Test]
    public function tokensOfDeletedAccountsAreRejected(): void
    {
        $user = $this->createUser();
        $token = $this->login();
        $this->documentManager()->remove($user);
        $this->documentManager()->flush();

        $this->request('GET', '/api/me', token: $token);

        self::assertResponseStatusCodeSame(Response::HTTP_UNAUTHORIZED);
    }

    #[Test]
    public function tokensStayValidAfterAnEmailChange(): void
    {
        $this->createUser('jane@example.com');
        $token = $this->login('jane@example.com');

        $this->request('PATCH', '/api/me', ['email' => 'jane.new@example.com'], $token);
        self::assertResponseIsSuccessful();

        $body = $this->request('GET', '/api/me', token: $token);
        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertSame('jane.new@example.com', $body['email']);
    }
}
