<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\Request\RegisterUserRequest;
use App\Dto\Response\AuthResponse;
use App\Dto\Response\UserResponse;
use App\Exception\TooManyRequestsException;
use App\Service\AccountService;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api/auth', name: 'api_auth_')]
#[OA\Tag(name: 'Authentication')]
final class AuthController extends AbstractController
{
    #[Route('/register', name: 'register', methods: ['POST'])]
    #[OA\Post(
        summary: 'Create an account',
        description: 'Creates a candidate account and logs it in right away.',
        security: [],
    )]
    #[OA\Response(response: Response::HTTP_CREATED, description: 'Account created', content: new Model(type: AuthResponse::class))]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'Email already used (`email_already_used`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'Invalid data', content: new OA\JsonContent(ref: '#/components/schemas/ValidationProblem'))]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many registrations from this IP', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function register(
        #[MapRequestPayload]
        RegisterUserRequest $payload,
        Request $request,
        AccountService $accounts,
        JWTTokenManagerInterface $tokens,
        RateLimiterFactoryInterface $registrationLimiter,
    ): JsonResponse {
        $limit = $registrationLimiter->create($request->getClientIp())->consume();
        if (!$limit->isAccepted()) {
            throw new TooManyRequestsException($limit->getRetryAfter());
        }

        $user = $accounts->register($payload);

        return $this->json(
            new AuthResponse($tokens->create($user), UserResponse::fromUser($user)),
            Response::HTTP_CREATED,
        );
    }

    /**
     * Never executed: requests are handled by the `json_login` authenticator
     * of the "login" firewall (see config/packages/security.yaml). The method
     * exists to declare the route and to document the endpoint.
     */
    #[Route('/login', name: 'login', methods: ['POST'])]
    #[OA\Post(
        summary: 'Log in',
        description: 'Exchanges credentials for a JWT. Limited to 5 failed attempts per minute.',
        security: [],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['email', 'password'],
            properties: [
                new OA\Property(property: 'email', type: 'string', format: 'email', example: 'candidate@ets.test'),
                new OA\Property(property: 'password', type: 'string', format: 'password', example: 'Candidate#2026'),
            ],
        )),
    )]
    #[OA\Response(response: Response::HTTP_OK, description: 'Authenticated', content: new Model(type: AuthResponse::class))]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'Invalid credentials (`invalid_credentials`)', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many failed attempts', content: new OA\JsonContent(ref: '#/components/schemas/Problem'))]
    public function login(): never
    {
        throw new \LogicException('This code should never be reached: the "login" firewall handles this route.');
    }
}
