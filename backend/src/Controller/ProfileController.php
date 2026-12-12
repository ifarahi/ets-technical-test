<?php

declare(strict_types=1);

namespace App\Controller;

use App\Document\User;
use App\Dto\Request\UpdateProfileRequest;
use App\Dto\Response\UserResponse;
use App\Service\AccountService;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/api/me', name: 'api_me_')]
#[OA\Tag(name: 'Account')]
final class ProfileController extends AbstractController
{
    #[Route('', name: 'show', methods: ['GET'])]
    #[OA\Get(summary: 'Get my account')]
    #[OA\Response(response: Response::HTTP_OK, description: 'The authenticated user', content: new Model(type: UserResponse::class))]
    public function show(#[CurrentUser] User $user): JsonResponse
    {
        return $this->json(UserResponse::fromUser($user));
    }

    #[Route('', name: 'update', methods: ['PATCH'])]
    #[OA\Patch(summary: 'Update my name and/or email', description: 'Only the fields sent are changed.')]
    #[OA\Response(response: Response::HTTP_OK, description: 'Updated account', content: new Model(type: UserResponse::class))]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'Email already used (`email_already_used`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid data', content: new OA\JsonContent(ref: '#/components/schemas/ValidationProblem'))]
    public function update(
        #[CurrentUser]
        User $user,
        #[MapRequestPayload]
        UpdateProfileRequest $payload,
        AccountService $accounts,
    ): JsonResponse {
        return $this->json(UserResponse::fromUser($accounts->updateProfile($user, $payload)));
    }
}
