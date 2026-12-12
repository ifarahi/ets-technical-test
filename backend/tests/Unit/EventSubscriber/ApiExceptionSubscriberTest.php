<?php

declare(strict_types=1);

namespace App\Tests\Unit\EventSubscriber;

use App\EventSubscriber\ApiExceptionSubscriber;
use App\Exception\SessionFullException;
use App\Exception\TooManyRequestsException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Exception\ValidationFailedException;

#[CoversClass(ApiExceptionSubscriber::class)]
final class ApiExceptionSubscriberTest extends TestCase
{
    #[Test]
    public function businessRuleViolationsExposeTheirCodeAndMessage(): void
    {
        // Symfony wraps exceptions declaring #[WithHttpStatus] before we see them.
        $response = $this->handle(new HttpException(409, 'This session is full.', new SessionFullException()));

        self::assertSame(409, $response->getStatusCode());
        self::assertSame('application/problem+json', $response->headers->get('Content-Type'));
        self::assertSame(
            ['type' => 'about:blank', 'title' => 'Conflict', 'status' => 409, 'detail' => 'This session is full.', 'code' => 'session_full'],
            $this->decode($response),
        );
    }

    #[Test]
    public function rateLimitedRequestsTellWhenToRetry(): void
    {
        $response = $this->handle(new TooManyRequestsException(new \DateTimeImmutable('+30 seconds')));

        self::assertSame(429, $response->getStatusCode());
        self::assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    #[Test]
    public function validationFailuresListEveryViolation(): void
    {
        $violations = new ConstraintViolationList([
            new ConstraintViolation('This value should not be blank.', null, [], null, 'name', ''),
            new ConstraintViolation('This value is not a valid email address.', null, [], null, 'email', 'x'),
        ]);
        $exception = new UnprocessableEntityHttpException('', new ValidationFailedException(null, $violations));

        $body = $this->decode($this->handle($exception));

        self::assertSame('validation_failed', $body['code']);
        self::assertSame([
            ['field' => 'name', 'message' => 'This value should not be blank.'],
            ['field' => 'email', 'message' => 'This value is not a valid email address.'],
        ], $body['violations']);
    }

    #[Test]
    public function unexpectedErrorsDoNotLeakDetailsInProduction(): void
    {
        $response = $this->handle(new \RuntimeException('Connection string with password'));
        $body = $this->decode($response);

        self::assertSame(500, $response->getStatusCode());
        self::assertSame('internal_error', $body['code']);
        self::assertStringNotContainsString('password', (string) $response->getContent());
    }

    #[Test]
    public function unexpectedErrorsAreExplainedInDebugMode(): void
    {
        $body = $this->decode($this->handle(new \RuntimeException('Boom'), debug: true));

        self::assertSame(['class' => \RuntimeException::class, 'message' => 'Boom'], $body['debug']);
    }

    #[Test]
    public function requestsOutsideTheApiAreLeftAlone(): void
    {
        $event = $this->event('/', new \RuntimeException());
        new ApiExceptionSubscriber(debug: false)->onKernelException($event);

        self::assertNull($event->getResponse());
    }

    private function handle(\Throwable $exception, bool $debug = false): Response
    {
        $event = $this->event('/api/sessions', $exception);
        new ApiExceptionSubscriber($debug)->onKernelException($event);

        $response = $event->getResponse();
        self::assertNotNull($response);

        return $response;
    }

    private function event(string $path, \Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent(self::createStub(HttpKernelInterface::class), Request::create($path), HttpKernelInterface::MAIN_REQUEST, $exception);
    }

    /** @return array<string, mixed> */
    private function decode(Response $response): array
    {
        $body = json_decode((string) $response->getContent(), true, flags: \JSON_THROW_ON_ERROR);
        self::assertIsArray($body);

        /** @var array<string, mixed> $body */
        return $body;
    }
}
