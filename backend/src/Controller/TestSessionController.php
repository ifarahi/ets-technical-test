<?php

declare(strict_types=1);

namespace App\Controller;

use App\Document\TestSession;
use App\Document\User;
use App\Dto\Request\SessionListQuery;
use App\Dto\Request\TestSessionRequest;
use App\Dto\Response\TestSessionPageResponse;
use App\Dto\Response\TestSessionResponse;
use App\Service\TestSessionService;
use Doctrine\Bundle\MongoDBBundle\Attribute\MapDocument;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/sessions', name: 'api_sessions_')]
#[OA\Tag(name: 'Sessions')]
final class TestSessionController extends AbstractController
{
    public function __construct(private readonly TestSessionService $sessions)
    {
    }

    #[Route('', name: 'list', methods: ['GET'])]
    #[OA\Get(summary: 'List upcoming sessions', description: 'Sessions that have not started yet, soonest first, paginated.')]
    #[OA\Response(response: Response::HTTP_OK, description: 'A page of sessions', content: new Model(type: TestSessionPageResponse::class))]
    public function list(
        #[CurrentUser]
        User $user,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_UNPROCESSABLE_ENTITY)]
        SessionListQuery $query = new SessionListQuery(),
    ): JsonResponse {
        return $this->json($this->sessions->listUpcoming($query, $user));
    }

    #[Route('/{id}', name: 'show', requirements: ['id' => Requirement::MONGODB_ID], methods: ['GET'])]
    #[OA\Get(summary: 'Get a session')]
    #[OA\Response(response: Response::HTTP_OK, description: 'The session', content: new Model(type: TestSessionResponse::class))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown session', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function show(#[MapDocument(id: 'id')] TestSession $session, #[CurrentUser] User $user): JsonResponse
    {
        return $this->json(TestSessionResponse::fromSession($session, $this->sessions->isBookedBy($session, $user)));
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted(User::ROLE_ADMIN)]
    #[OA\Post(summary: 'Create a session (admin)')]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'Session created', content: new Model(type: TestSessionResponse::class))]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Administrators only', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid data', content: new OA\JsonContent(ref: '#/components/schemas/ValidationProblem'))]
    public function create(#[MapRequestPayload] TestSessionRequest $payload): JsonResponse
    {
        $session = $this->sessions->create($payload);

        return $this->json(
            TestSessionResponse::fromSession($session, bookedByMe: false),
            Response::HTTP_CREATED,
            ['Location' => $this->generateUrl('api_sessions_show', ['id' => $session->id])],
        );
    }

    #[Route('/{id}', name: 'update', requirements: ['id' => Requirement::MONGODB_ID], methods: ['PUT'])]
    #[IsGranted(User::ROLE_ADMIN)]
    #[OA\Put(summary: 'Replace a session (admin)', description: 'The capacity cannot go below the number of seats already booked.')]
    #[OA\Response(response: Response::HTTP_OK, description: 'Session updated', content: new Model(type: TestSessionResponse::class))]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Administrators only', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown session', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'Capacity below booked seats (`capacity_below_booked_seats`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid data', content: new OA\JsonContent(ref: '#/components/schemas/ValidationProblem'))]
    public function update(
        #[MapDocument(id: 'id')]
        TestSession $session,
        #[MapRequestPayload]
        TestSessionRequest $payload,
        #[CurrentUser]
        User $user,
    ): JsonResponse {
        $session = $this->sessions->update($session, $payload);

        return $this->json(TestSessionResponse::fromSession($session, $this->sessions->isBookedBy($session, $user)));
    }

    #[Route('/{id}', name: 'delete', requirements: ['id' => Requirement::MONGODB_ID], methods: ['DELETE'])]
    #[IsGranted(User::ROLE_ADMIN)]
    #[OA\Delete(summary: 'Delete a session (admin)', description: 'Only sessions without reservations can be deleted.')]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'Session deleted')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'Administrators only', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'Unknown session', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The session has reservations (`session_has_reservations`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function delete(#[MapDocument(id: 'id')] TestSession $session): Response
    {
        $this->sessions->delete($session);

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
