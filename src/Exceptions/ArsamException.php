<?php

declare(strict_types=1);

namespace Arsam\Laravel\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class ArsamException extends RuntimeException
{
    /**
     * @param  array<string, string>  $fields
     */
    public function __construct(
        string $message,
        public readonly int $status = 0,
        public readonly ?string $problemType = null,
        public readonly ?string $errorCode = null,
        public readonly ?string $title = null,
        public readonly ?string $detail = null,
        public readonly ?string $instance = null,
        public readonly array $fields = [],
    ) {
        parent::__construct($message, $status);
    }

    public static function fromResponse(Response $response): self
    {
        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        $status = isset($body['status']) && is_int($body['status'])
            ? $body['status']
            : $response->status();

        $title = isset($body['title']) && is_string($body['title']) ? $body['title'] : null;
        $detail = isset($body['detail']) && is_string($body['detail']) ? $body['detail'] : null;
        $type = isset($body['type']) && is_string($body['type']) ? $body['type'] : null;
        $code = isset($body['code']) && is_string($body['code']) ? $body['code'] : null;
        $instance = isset($body['instance']) && is_string($body['instance']) ? $body['instance'] : null;

        /** @var array<string, string> $fields */
        $fields = [];
        if (isset($body['fields']) && is_array($body['fields'])) {
            foreach ($body['fields'] as $key => $value) {
                $fields[(string) $key] = is_scalar($value) ? (string) $value : '';
            }
        }

        $message = $detail ?? $title ?? sprintf('Arsam API request failed with HTTP status %d.', $status);

        $exceptionClass = match ($status) {
            400, 422 => ValidationException::class,
            401, 403 => AuthenticationException::class,
            404 => NotFoundException::class,
            409 => IdempotencyConflictException::class,
            429 => RateLimitException::class,
            default => $status >= 500 ? ProviderUnavailableException::class : self::class,
        };

        return new $exceptionClass(
            message: $message,
            status: $status,
            problemType: $type,
            errorCode: $code,
            title: $title,
            detail: $detail,
            instance: $instance,
            fields: $fields,
        );
    }
}
