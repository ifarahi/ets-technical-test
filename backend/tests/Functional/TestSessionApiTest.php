<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Enum\Language;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

final class TestSessionApiTest extends ApiTestCase
{
    private const array VALID_SESSION = [
        'language' => 'fr',
        'startsAt' => '2099-03-15T09:00:00+01:00',
        'location' => 'ETS Test Center - Lyon',
        'capacity' => 20,
    ];

    #[Test]
    public function upcomingSessionsArePaginatedSoonestFirst(): void
    {
        $this->createUser();
        $this->createSession(startsIn: '-1 day'); // past: never listed
        $third = $this->createSession(startsIn: '+3 days');
        $first = $this->createSession(startsIn: '+1 day');
        $second = $this->createSession(startsIn: '+2 days');

        $body = $this->request('GET', '/api/sessions?page=1&limit=2', token: $this->login());

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertIsArray($body['items']);
        self::assertSame([$first->id, $second->id], array_column($body['items'], 'id'));
        self::assertSame(['page' => 1, 'limit' => 2, 'totalItems' => 3, 'totalPages' => 2], $body['pagination']);

        $body = $this->request('GET', '/api/sessions?page=2&limit=2', token: $this->login());
        self::assertIsArray($body);
        self::assertIsArray($body['items']);
        self::assertSame([$third->id], array_column($body['items'], 'id'));
    }

    #[Test]
    public function sessionsCanBeFilteredByLanguage(): void
    {
        $this->createUser();
        $this->createSession(language: Language::English);
        $french = $this->createSession(language: Language::French);

        $body = $this->request('GET', '/api/sessions?language=fr', token: $this->login());

        self::assertIsArray($body);
        self::assertIsArray($body['items']);
        self::assertSame([$french->id], array_column($body['items'], 'id'));
    }

    #[Test]
    public function invalidListParametersAreRejected(): void
    {
        $this->createUser();

        $body = $this->request('GET', '/api/sessions?limit=500&language=klingon', token: $this->login());

        self::assertProblem(Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_failed', $body);
        self::assertIsArray($body);
        self::assertIsArray($body['violations']);
        self::assertSame(['limit', 'language'], array_column($body['violations'], 'field'));
    }

    #[Test]
    public function aSessionExposesItsSeatsAndWhetherIBookedIt(): void
    {
        $this->createUser();
        $session = $this->createSession(capacity: 12);

        $body = $this->request('GET', '/api/sessions/'.$session->id, token: $this->login());

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertSame('en', $body['language']);
        self::assertSame(12, $body['capacity']);
        self::assertSame(12, $body['availableSeats']);
        self::assertFalse($body['isFull']);
        self::assertFalse($body['bookedByMe']);
        self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+00:00$/', self::string($body['startsAt']), 'Dates are ISO 8601 in UTC.');
    }

    #[Test]
    public function anUnknownSessionIsNotFound(): void
    {
        $this->createUser();

        $body = $this->request('GET', '/api/sessions/aaaaaaaaaaaaaaaaaaaaaaaa', token: $this->login());

        self::assertProblem(Response::HTTP_NOT_FOUND, 'not_found', $body);
    }

    #[Test]
    public function anAdministratorCanCreateASession(): void
    {
        $this->createAdmin();

        $body = $this->request('POST', '/api/sessions', self::VALID_SESSION, $this->login('admin@example.com'));

        self::assertStatus(Response::HTTP_CREATED);
        self::assertIsArray($body);
        self::assertResponseHeaderSame('Location', '/api/sessions/'.self::string($body['id']));
        self::assertSame('2099-03-15T08:00:00+00:00', $body['startsAt'], 'Stored and returned in UTC.');
        self::assertSame(20, $body['availableSeats']);
    }

    #[Test]
    public function sessionDataIsValidated(): void
    {
        $this->createAdmin();

        $body = $this->request('POST', '/api/sessions', [
            'language' => 'xx',
            'startsAt' => '2001-01-01T09:00:00Z',
            'location' => '',
            'capacity' => 0,
        ], $this->login('admin@example.com'));

        self::assertProblem(Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_failed', $body);
        self::assertIsArray($body);
        self::assertIsArray($body['violations']);
        self::assertSame(['language', 'startsAt', 'location', 'capacity'], array_column($body['violations'], 'field'));
    }

    #[Test]
    public function candidatesCannotManageSessions(): void
    {
        $this->createUser();
        $session = $this->createSession();
        $token = $this->login();

        $this->request('POST', '/api/sessions', self::VALID_SESSION, $token);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $this->request('PUT', '/api/sessions/'.$session->id, self::VALID_SESSION, $token);
        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);

        $body = $this->request('DELETE', '/api/sessions/'.$session->id, token: $token);
        self::assertProblem(Response::HTTP_FORBIDDEN, 'access_denied', $body);
    }

    #[Test]
    public function updatingTheCapacityKeepsTheBookedSeats(): void
    {
        $this->createAdmin();
        $session = $this->createSession(capacity: 10);
        $this->bookSeats($session->id, 3);

        $body = $this->request('PUT', '/api/sessions/'.$session->id, [...self::VALID_SESSION, 'capacity' => 5], $this->login('admin@example.com'));

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertSame(5, $body['capacity']);
        self::assertSame(2, $body['availableSeats'], '3 seats are booked out of 5.');
        self::assertSame('fr', $body['language']);
    }

    #[Test]
    public function theCapacityCannotGoBelowTheBookedSeats(): void
    {
        $this->createAdmin();
        $session = $this->createSession(capacity: 10);
        $this->bookSeats($session->id, 3);

        $body = $this->request('PUT', '/api/sessions/'.$session->id, [...self::VALID_SESSION, 'capacity' => 2], $this->login('admin@example.com'));

        self::assertProblem(Response::HTTP_CONFLICT, 'capacity_below_booked_seats', $body);
        self::assertSame(7, $this->availableSeats($session));
    }

    #[Test]
    public function aSessionWithoutReservationsCanBeDeleted(): void
    {
        $this->createAdmin();
        $session = $this->createSession();
        $token = $this->login('admin@example.com');

        $this->request('DELETE', '/api/sessions/'.$session->id, token: $token);
        self::assertStatus(Response::HTTP_NO_CONTENT);

        $this->request('GET', '/api/sessions/'.$session->id, token: $token);
        self::assertStatus(Response::HTTP_NOT_FOUND);
    }

    #[Test]
    public function aSessionWithReservationsCannotBeDeleted(): void
    {
        $this->createAdmin();
        $session = $this->createSession();
        $this->bookSeats($session->id, 1);

        $body = $this->request('DELETE', '/api/sessions/'.$session->id, token: $this->login('admin@example.com'));

        self::assertProblem(Response::HTTP_CONFLICT, 'session_has_reservations', $body);
    }

    /** Books seats with distinct candidates, through the API. */
    private function bookSeats(?string $sessionId, int $seats): void
    {
        for ($i = 1; $i <= $seats; ++$i) {
            $this->createUser(\sprintf('candidate%d@example.com', $i));
            $this->request('POST', '/api/reservations', ['sessionId' => $sessionId], $this->login(\sprintf('candidate%d@example.com', $i)));
            self::assertStatus(Response::HTTP_CREATED);
        }
    }
}
