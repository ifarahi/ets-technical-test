<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Document\Reservation;
use App\Document\TestSession;
use App\Document\User;
use App\Enum\Language;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

use function Symfony\Component\Clock\now;

/**
 * Base class of the HTTP tests: real kernel, real security, real MongoDB
 * (the isolated "ets_test" database, emptied before every test).
 */
abstract class ApiTestCase extends WebTestCase
{
    use ClockSensitiveTrait;

    protected const string PASSWORD = 'Str0ng#Passw0rd';

    protected KernelBrowser $client;

    private static bool $indexesCreated = false;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->resetDatabase();
        $this->resetRateLimiters();
    }

    /**
     * Sends a JSON request and returns the decoded JSON body (null when empty).
     *
     * @param array<string, mixed>|null $body
     *
     * @return array<mixed>|null
     */
    protected function request(string $method, string $uri, ?array $body = null, ?string $token = null): ?array
    {
        $server = ['HTTP_ACCEPT' => 'application/json'];
        if (null !== $token) {
            $server['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }
        if (null !== $body) {
            $server['CONTENT_TYPE'] = 'application/json';
        }

        $this->client->request($method, $uri, server: $server, content: null !== $body ? json_encode($body, \JSON_THROW_ON_ERROR) : null);

        $content = (string) $this->client->getResponse()->getContent();
        if ('' === $content) {
            return null;
        }

        $decoded = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($decoded);

        return $decoded;
    }

    /** Narrows a decoded JSON value to a string, failing the test otherwise. */
    protected static function string(mixed $value): string
    {
        self::assertIsString($value);

        return $value;
    }

    protected static function assertStatus(int $expected): void
    {
        self::assertResponseStatusCodeSame($expected);
    }

    /** Asserts an RFC 9457 problem response with the given status and error code. */
    protected static function assertProblem(int $status, string $code, mixed $body): void
    {
        self::assertResponseStatusCodeSame($status);
        self::assertResponseHeaderSame('Content-Type', 'application/problem+json');
        self::assertIsArray($body);
        self::assertSame($status, $body['status']);
        self::assertSame($code, $body['code']);
        self::assertIsString($body['detail']);
    }

    /** @param list<string> $roles */
    protected function createUser(string $email = 'jane@example.com', string $name = 'Jane Doe', array $roles = []): User
    {
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $user = new User($name, $email, hashedPassword: '', roles: $roles);
        $user->changePassword($hasher->hashPassword($user, self::PASSWORD));

        $this->documentManager()->persist($user);
        $this->documentManager()->flush();

        return $user;
    }

    protected function createAdmin(string $email = 'admin@example.com'): User
    {
        return $this->createUser($email, 'Admin', [User::ROLE_ADMIN]);
    }

    protected function login(string $email = 'jane@example.com', string $password = self::PASSWORD): string
    {
        $body = $this->request('POST', '/api/auth/login', ['email' => $email, 'password' => $password]);
        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertIsString($body['token']);

        return $body['token'];
    }

    protected function createSession(
        int $capacity = 10,
        string $startsIn = '+10 days',
        Language $language = Language::English,
        string $location = 'Paris',
    ): TestSession {
        // Relative to the (possibly mocked) application clock.
        $session = new TestSession($language, now($startsIn), $location, $capacity);

        $this->documentManager()->persist($session);
        $this->documentManager()->flush();

        return $session;
    }

    /** Seats as currently stored in the database (bypasses the identity map). */
    protected function availableSeats(TestSession $session): int
    {
        $this->documentManager()->clear();
        $fresh = $this->documentManager()->find(TestSession::class, $session->id);
        self::assertInstanceOf(TestSession::class, $fresh);

        return $fresh->availableSeats;
    }

    protected function reservationCount(): int
    {
        return $this->documentManager()->getDocumentCollection(Reservation::class)->countDocuments();
    }

    protected function documentManager(): DocumentManager
    {
        return static::getContainer()->get('doctrine_mongodb.odm.document_manager');
    }

    /** Login throttling state is persisted between requests: start every test clean. */
    private function resetRateLimiters(): void
    {
        static::getContainer()->get('cache.rate_limiter')->clear();
    }

    private function resetDatabase(): void
    {
        $documentManager = $this->documentManager();

        // Safety net: never wipe a database that is not dedicated to tests.
        $database = (string) $documentManager->getConfiguration()->getDefaultDB();
        if (!str_ends_with($database, '_test')) {
            self::fail(\sprintf('Refusing to empty the "%s" database: tests must run against a "*_test" database.', $database));
        }

        if (!self::$indexesCreated) {
            $documentManager->getSchemaManager()->ensureIndexes();
            self::$indexesCreated = true;
        }

        // Emptying collections is much faster than dropping them, and keeps the indexes.
        foreach ([User::class, TestSession::class, Reservation::class] as $class) {
            $documentManager->getDocumentCollection($class)->deleteMany([]);
        }
        $documentManager->clear();
    }
}
