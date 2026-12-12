<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use App\Exception\DomainException;
use App\Exception\TooManyRequestsException;
use App\Http\ProblemResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Exception\ValidationFailedException;

/**
 * Turns every exception raised under /api into an RFC 9457 problem response.
 *
 * - business rule violations (DomainException) expose their message and code;
 * - validation failures list every invalid field;
 * - unexpected errors never leak internals outside debug mode.
 *
 * Runs after the security listener (which turns access errors into HTTP
 * exceptions) and after the error logger, but before Symfony's HTML/JSON
 * error renderer.
 */
final readonly class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        #[Autowire('%kernel.debug%')]
        private bool $debug,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => ['onKernelException', -64]];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $path = $event->getRequest()->getPathInfo();
        if (!str_starts_with($path, '/api/') || str_starts_with($path, '/api/docs')) {
            return;
        }

        $event->setResponse($this->toResponse($event->getThrowable()));
    }

    private function toResponse(\Throwable $exception): Response
    {
        $domainException = $this->findDomainException($exception);
        if (null !== $domainException) {
            return $this->fromDomainException($domainException);
        }

        if ($exception instanceof HttpExceptionInterface) {
            return $this->fromHttpException($exception);
        }

        return ProblemResponse::create(
            Response::HTTP_INTERNAL_SERVER_ERROR,
            'internal_error',
            'An unexpected error occurred. Please try again later.',
            $this->debug ? ['debug' => ['class' => $exception::class, 'message' => $exception->getMessage()]] : [],
        );
    }

    /**
     * Symfony's error logger wraps exceptions declaring #[WithHttpStatus] into
     * an HttpException before this subscriber runs: look down the chain.
     */
    private function findDomainException(\Throwable $exception): ?DomainException
    {
        for ($current = $exception; null !== $current; $current = $current->getPrevious()) {
            if ($current instanceof DomainException) {
                return $current;
            }
        }

        return null;
    }

    private function fromDomainException(DomainException $exception): Response
    {
        $attributes = new \ReflectionClass($exception)->getAttributes(WithHttpStatus::class);
        $status = [] !== $attributes ? $attributes[0]->newInstance()->statusCode : Response::HTTP_CONFLICT;

        $headers = [];
        if ($exception instanceof TooManyRequestsException && null !== $exception->retryAfter) {
            $headers['Retry-After'] = (string) max(1, $exception->retryAfter->getTimestamp() - time());
        }

        return ProblemResponse::create($status, $exception->errorCode(), $exception->getMessage(), headers: $headers);
    }

    private function fromHttpException(HttpExceptionInterface $exception): Response
    {
        $status = $exception->getStatusCode();
        /** @var array<string, string> $headers */
        $headers = $exception->getHeaders();

        $validation = $exception->getPrevious();
        if ($validation instanceof ValidationFailedException) {
            return ProblemResponse::create(
                Response::HTTP_UNPROCESSABLE_ENTITY,
                'validation_failed',
                'The request contains invalid data.',
                ['violations' => $this->formatViolations($validation)],
            );
        }

        [$code, $detail] = match ($status) {
            Response::HTTP_UNAUTHORIZED => ['unauthorized', 'Authentication is required.'],
            Response::HTTP_FORBIDDEN => ['access_denied', 'You are not allowed to perform this action.'],
            Response::HTTP_NOT_FOUND => ['not_found', 'The requested resource was not found.'],
            default => [
                strtolower(str_replace(' ', '_', Response::$statusTexts[$status] ?? 'error')),
                // Messages of 4xx HTTP exceptions are written for clients (e.g. "Invalid JSON").
                $status < 500 && '' !== $exception->getMessage()
                    ? $exception->getMessage()
                    : (Response::$statusTexts[$status] ?? 'Error'),
            ],
        };

        return ProblemResponse::create($status, $code, $detail, headers: $headers);
    }

    /** @return list<array{field: string, message: string}> */
    private function formatViolations(ValidationFailedException $exception): array
    {
        $violations = [];
        foreach ($exception->getViolations() as $violation) {
            $violations[] = [
                'field' => $violation->getPropertyPath(),
                'message' => (string) $violation->getMessage(),
            ];
        }

        return $violations;
    }
}
