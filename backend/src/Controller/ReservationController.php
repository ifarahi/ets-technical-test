<?php

declare(strict_types=1);

namespace App\Controller;

use App\Document\Reservation;
use App\Document\User;
use App\Dto\Request\CreateReservationRequest;
use App\Dto\Response\ReservationResponse;
use App\Security\Voter\ReservationVoter;
use App\Service\ReservationService;
use Doctrine\Bundle\MongoDBBundle\Attribute\MapDocument;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[OA\Tag(name: 'Reservations')]
final class ReservationController extends AbstractController
{
    public function __construct(private readonly ReservationService $reservations)
    {
    }

    #[Route('/api/me/reservations', name: 'api_me_reservations', methods: ['GET'])]
    #[OA\Get(summary: 'List my reservations', description: 'Most recent first, past sessions included.')]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'My reservations',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: ReservationResponse::class))),
    )]
    public function mine(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(array_map(ReservationResponse::fromReservation(...), $this->reservations->listFor($user)));
    }

    #[Route('/api/reservations', name: 'api_reservations_create', methods: ['POST'])]
    #[OA\Post(summary: 'Book a session')]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'Seat booked', content: new Model(type: ReservationResponse::class))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown session', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(
        response: Response::HTTP_CONFLICT,
        description: 'Session full (`session_full`), already booked (`session_already_booked`) or already started (`session_not_bookable`)',
        content: new OA\JsonContent(ref: '#/components/schemas/Problem'),
    )]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid data', content: new OA\JsonContent(ref: '#/components/schemas/ValidationProblem'))]
    public function create(#[CurrentUser] User $user, #[MapRequestPayload] CreateReservationRequest $payload): JsonResponse
    {
        $reservation = $this->reservations->book($user, $payload->sessionId);

        return $this->json(
            ReservationResponse::fromReservation($reservation),
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_reservations_show', ['id' => $reservation->id])],
        );
    }

    #[Route('/api/reservations/{id}', name: 'api_reservations_show', requirements: ['id' => Requirement::MONGODB_ID], methods: ['GET'])]
    #[IsGranted(ReservationVoter::VIEW, subject: 'reservation')]
    #[OA\Get(summary: 'Get one of my reservations')]
    #[OA\Response(response: Response::HTTP_OK, description: 'The reservation', content: new Model(type: ReservationResponse::class))]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Not your reservation', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown reservation', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function show(#[MapDocument(id: 'id')] Reservation $reservation): JsonResponse
    {
        return $this->json(ReservationResponse::fromReservation($reservation));
    }

    #[Route('/api/reservations/{id}', name: 'api_reservations_cancel', requirements: ['id' => Requirement::MONGODB_ID], methods: ['DELETE'])]
    #[IsGranted(ReservationVoter::CANCEL, subject: 'reservation')]
    #[OA\Delete(summary: 'Cancel one of my reservations', description: 'Frees the seat. Not possible once the session has started.')]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Reservation cancelled')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Not your reservation', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown reservation', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'Session already started (`reservation_not_cancellable`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function cancel(#[MapDocument(id: 'id')] Reservation $reservation): Response
    {
        $this->reservations->cancel($reservation);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
