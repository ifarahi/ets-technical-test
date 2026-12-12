<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Document\User;
use App\Dto\Response\AuthResponse;
use App\Dto\Response\UserResponse;
use App\Http\ProblemResponse;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationSuccessEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Aligns the authentication responses of LexikJWTAuthenticationBundle with
 * the rest of the API: login returns the same body as registration, and
 * every authentication error is a problem response with a stable code.
 */
final readonly class JwtAuthenticationSubscriber implements EventSubscriberInterface
{
    public function __construct(private NormalizerInterface $normalizer)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            Events::AUTHENTICATION_SUCCESS => 'onAuthenticationSuccess',
            Events::AUTHENTICATION_FAILURE => 'onAuthenticationFailure',
            Events::JWT_NOT_FOUND => 'onJwtNotFound',
            Events::JWT_INVALID => 'onJwtInvalid',
            Events::JWT_EXPIRED => 'onJwtExpired',
        ];
    }

    public function onAuthenticationSuccess(AuthenticationSuccessEvent $event): void
    {
        $user = $event->getUser();
        $token = $event->getData()['token'] ?? null;
        if (!$user instanceof User || !\is_string($token)) {
            return;
        }

        /** @var array<string, mixed> $data */
        $data = $this->normalizer->normalize(new AuthResponse($token, UserResponse::fromUser($user)));
        $event->setData($data);
    }

    public function onAuthenticationFailure(AuthenticationFailureEvent $event): void
    {
        $event->setResponse(
            $event->getException() instanceof TooManyLoginAttemptsAuthenticationException
                ? ProblemResponse::create(Response::HTTP_TOO_MANY_REQUESTS, 'too_many_requests', 'Too many failed login attempts. Please try again in a minute.')
                : ProblemResponse::create(Response::HTTP_UNAUTHORIZED, 'invalid_credentials', 'Invalid email or password.'),
        );
    }

    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse(ProblemResponse::create(Response::HTTP_UNAUTHORIZED, 'token_missing', 'Authentication is required.'));
    }

    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse(ProblemResponse::create(Response::HTTP_UNAUTHORIZED, 'token_invalid', 'Your authentication token is invalid.'));
    }

    public function onJwtExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse(ProblemResponse::create(Response::HTTP_UNAUTHORIZED, 'token_expired', 'Your session has expired. Please log in again.'));
    }
}
