<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;

final class ReservationApiTest extends ApiTestCase
{
    #[Test]
    public function bookingTakesASeat(): void
    {
        $this->createUser();
        $session = $this->createSession(capacity: 3);

        $body = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $this->login());

        self::assertStatus(Response::HTTP_CREATED);
        self::assertIsArray($body);
        self::assertResponseHeaderSame('Location', '/api/reservations/'.self::string($body['id']));
        self::assertIsArray($body['session']);
        self::assertSame($session->id, $body['session']['id']);
        self::assertSame(2, $body['session']['availableSeats']);
        self::assertTrue($body['session']['bookedByMe']);
        self::assertSame(2, $this->availableSeats($session));
    }

    #[Test]
    public function aSessionCanOnlyBeBookedOnce(): void
    {
        $this->createUser();
        $session = $this->createSession(capacity: 3);
        $token = $this->login();

        $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $token);
        $body = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $token);

        self::assertProblem(Response::HTTP_CONFLICT, 'session_already_booked', $body);
        self::assertSame(2, $this->availableSeats($session), 'The refused booking did not take a seat.');
        self::assertSame(1, $this->reservationCount());
    }

    #[Test]
    public function aFullSessionCannotBeBooked(): void
    {
        $this->createUser('first@example.com');
        $this->createUser('second@example.com');
        $session = $this->createSession(capacity: 1);

        $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $this->login('first@example.com'));
        $body = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $this->login('second@example.com'));

        self::assertProblem(Response::HTTP_CONFLICT, 'session_full', $body);
        self::assertSame(0, $this->availableSeats($session), 'Seats never go negative.');
        self::assertSame(1, $this->reservationCount());
    }

    #[Test]
    public function aStartedSessionCannotBeBooked(): void
    {
        $this->createUser();
        $session = $this->createSession(startsIn: '+1 hour');
        self::mockTime('+2 hours');

        $body = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $this->login());

        self::assertProblem(Response::HTTP_CONFLICT, 'session_not_bookable', $body);
    }

    #[Test]
    public function bookingAnUnknownSessionFails(): void
    {
        $this->createUser();
        $token = $this->login();

        $body = $this->request('POST', '/api/reservations', ['sessionId' => 'aaaaaaaaaaaaaaaaaaaaaaaa'], $token);
        self::assertProblem(Response::HTTP_NOT_FOUND, 'not_found', $body);

        $body = $this->request('POST', '/api/reservations', ['sessionId' => 'not-an-id'], $token);
        self::assertProblem(Response::HTTP_UNPROCESSABLE_ENTITY, 'validation_failed', $body);
    }

    #[Test]
    public function aUserSeesOnlyTheirOwnReservations(): void
    {
        $this->createUser('jane@example.com');
        $this->createUser('john@example.com');
        $first = $this->createSession(startsIn: '+1 day');
        $second = $this->createSession(startsIn: '+2 days');
        $jane = $this->login('jane@example.com');
        $this->request('POST', '/api/reservations', ['sessionId' => $first->id], $jane);
        $this->request('POST', '/api/reservations', ['sessionId' => $second->id], $jane);
        $this->request('POST', '/api/reservations', ['sessionId' => $first->id], $this->login('john@example.com'));

        $body = $this->request('GET', '/api/me/reservations', token: $jane);

        self::assertResponseIsSuccessful();
        self::assertIsArray($body);
        self::assertCount(2, $body);
        self::assertSame([$second->id, $first->id], array_map(static fn (mixed $reservation): mixed => \is_array($reservation) && \is_array($reservation['session']) ? $reservation['session']['id'] : null, $body), 'Most recent first.');
    }

    #[Test]
    public function cancellingFreesTheSeat(): void
    {
        $this->createUser();
        $session = $this->createSession(capacity: 3);
        $token = $this->login();
        $reservation = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $token);
        self::assertIsArray($reservation);

        $this->request('DELETE', '/api/reservations/'.self::string($reservation['id']), token: $token);

        self::assertStatus(Response::HTTP_NO_CONTENT);
        self::assertSame(3, $this->availableSeats($session));
        self::assertSame(0, $this->reservationCount());

        $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $token);
        self::assertStatus(Response::HTTP_CREATED);
    }

    #[Test]
    public function reservationsOfOtherUsersAreOffLimits(): void
    {
        $this->createUser('jane@example.com');
        $this->createUser('john@example.com');
        $session = $this->createSession(capacity: 3);
        $reservation = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $this->login('jane@example.com'));
        self::assertIsArray($reservation);
        $john = $this->login('john@example.com');

        $body = $this->request('GET', '/api/reservations/'.self::string($reservation['id']), token: $john);
        self::assertProblem(Response::HTTP_FORBIDDEN, 'access_denied', $body);

        $body = $this->request('DELETE', '/api/reservations/'.self::string($reservation['id']), token: $john);
        self::assertProblem(Response::HTTP_FORBIDDEN, 'access_denied', $body);
        self::assertSame(1, $this->reservationCount());
    }

    #[Test]
    public function aReservationCannotBeCancelledOnceTheSessionHasStarted(): void
    {
        $this->createUser();
        $session = $this->createSession(startsIn: '+1 hour');
        $token = $this->login();
        $reservation = $this->request('POST', '/api/reservations', ['sessionId' => $session->id], $token);
        self::assertIsArray($reservation);
        self::mockTime('+2 hours');

        $body = $this->request('DELETE', '/api/reservations/'.self::string($reservation['id']), token: $token);

        self::assertProblem(Response::HTTP_CONFLICT, 'reservation_not_cancellable', $body);
        self::assertSame(1, $this->reservationCount());
    }
}
