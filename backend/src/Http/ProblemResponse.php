<?php

declare(strict_types=1);

namespace App\Http;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Builds error responses following RFC 9457 "Problem Details for HTTP APIs".
 *
 * Every API error has the same shape:
 *   { "type", "title", "status", "detail", "code", ["violations"] }
 * where "code" is a stable, machine-readable identifier for clients.
 */
final class ProblemResponse
{
    public const string CONTENT_TYPE = 'application/problem+json';

    /**
     * @param array<string, mixed>  $extra   additional members (e.g. "violations")
     * @param array<string, string> $headers
     */
    public static function create(int $status, string $code, string $detail, array $extra = [], array $headers = []): JsonResponse
    {
        return new JsonResponse(
            [
                'type' => 'about:blank',
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'status' => $status,
                'detail' => $detail,
                'code' => $code,
                ...$extra,
            ],
            $status,
            ['Content-Type' => self::CONTENT_TYPE, ...$headers],
        );
    }
}
