<?php

declare(strict_types=1);

namespace App\Controller;

use Doctrine\ODM\MongoDB\DocumentManager;
use OpenApi\Attributes as OA;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;

/** Liveness and readiness probe, used by the Docker healthcheck. */
#[AsController]
final readonly class HealthController
{
    public function __construct(
        private DocumentManager $documentManager,
        #[Autowire('%env(MONGODB_DB)%')]
        private string $database,
    ) {
    }

    #[Route('/api/health', name: 'api_health', methods: ['GET'])]
    #[OA\Get(summary: 'Health check', security: [], tags: ['System'])]
    #[OA\Response(response: Response::HTTP_OK, description: 'The API and its database are up')]
    #[OA\Response(response: Response::HTTP_SERVICE_UNAVAILABLE, description: 'The database is unreachable')]
    public function __invoke(): JsonResponse
    {
        try {
            $this->documentManager->getClient()->getDatabase($this->database)->command(['ping' => 1]);
            $database = 'up';
        } catch (\Throwable) {
            $database = 'down';
        }

        return new JsonResponse(
            ['status' => 'up' === $database ? 'ok' : 'degraded', 'checks' => ['database' => $database]],
            'up' === $database ? Response::HTTP_OK : Response::HTTP_SERVICE_UNAVAILABLE,
            ['Cache-Control' => 'no-store'],
        );
    }
}
