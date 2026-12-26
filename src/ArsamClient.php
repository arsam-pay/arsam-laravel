<?php

declare(strict_types=1);

namespace Arsam\Laravel;

use Arsam\Laravel\DTOs\ApiInfoResponse;
use Arsam\Laravel\DTOs\InquiryRecordResponse;
use Arsam\Laravel\Exceptions\ArsamException;
use Arsam\Laravel\Resources\BankingResource;
use Arsam\Laravel\Resources\CorporateResource;
use Arsam\Laravel\Resources\IdentityResource;
use Arsam\Laravel\Resources\PostalResource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Throwable;

final class ArsamClient
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = 'https://api.arsam.tech',
        private readonly string $version = 'v1',
        private readonly int $timeout = 15,
        private readonly int $connectTimeout = 5,
        private readonly int $retryTimes = 2,
        private readonly int $retrySleepMs = 300,
    ) {}

    /**
     * Return a new immutable client instance scoped to a specific business API key.
     */
    public function withApiKey(string $apiKey): self
    {
        return new self(
            apiKey: $apiKey,
            baseUrl: $this->baseUrl,
            version: $this->version,
            timeout: $this->timeout,
            connectTimeout: $this->connectTimeout,
            retryTimes: $this->retryTimes,
            retrySleepMs: $this->retrySleepMs,
        );
    }

    public function identity(): IdentityResource
    {
        return new IdentityResource($this);
    }

    public function banking(): BankingResource
    {
        return new BankingResource($this);
    }

    public function corporate(): CorporateResource
    {
        return new CorporateResource($this);
    }

    public function postal(): PostalResource
    {
        return new PostalResource($this);
    }

    /**
     * Fetch public API name and running version (GET /v1/).
     */
    public function info(): ApiInfoResponse
    {
        $data = $this->get('/', authenticated: false);

        return ApiInfoResponse::fromArray($data);
    }

    /**
     * Retrieve a previously executed inquiry record by its public identifier.
     */
    public function find(string $publicId): InquiryRecordResponse
    {
        $data = $this->get('/inquiries/'.rawurlencode($publicId));

        return InquiryRecordResponse::fromArray($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function get(string $path, bool $authenticated = true): array
    {
        $request = $this->makeRequest(
            authenticated: $authenticated,
            safeToRetry: true,
        );

        $response = $request->get($this->buildPath($path));

        return $this->parseResponse($response);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function post(string $path, array $payload, ?string $idempotencyKey = null): array
    {
        $filtered = array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );

        $hasIdempotency = $idempotencyKey !== null && trim($idempotencyKey) !== '';

        $request = $this->makeRequest(
            authenticated: true,
            safeToRetry: $hasIdempotency,
        );

        if ($hasIdempotency) {
            $request = $request->withHeaders([
                'Idempotency-Key' => trim($idempotencyKey),
            ]);
        }

        $response = $request->post($this->buildPath($path), $filtered);

        return $this->parseResponse($response);
    }

    private function makeRequest(bool $authenticated, bool $safeToRetry): PendingRequest
    {
        $base = rtrim($this->baseUrl, '/');

        $request = Http::baseUrl($base)
            ->withUserAgent('arsam-laravel-sdk/1.0')
            ->acceptJson()
            ->asJson()
            ->timeout($this->timeout)
            ->connectTimeout($this->connectTimeout);

        if ($authenticated) {
            if (trim($this->apiKey) === '') {
                throw new InvalidArgumentException('Arsam API key is not configured. Set ARSAM_API_KEY or use Arsam::withApiKey($businessKey).');
            }

            $scheme = strtolower((string) parse_url($base, PHP_URL_SCHEME));
            $host = strtolower((string) parse_url($base, PHP_URL_HOST));
            $isLocal = in_array($host, ['localhost', '127.0.0.1', '::1'], true);
            if ($scheme !== 'https' && ! $isLocal) {
                throw new InvalidArgumentException('Arsam API base URL must use HTTPS when sending API keys.');
            }

            $request = $request->withToken($this->apiKey);
        }

        // Only auto-retry safe requests (GET or POST with Idempotency-Key) to avoid duplicate billing.
        if ($safeToRetry && $this->retryTimes > 0) {
            $request = $request->retry(
                times: $this->retryTimes,
                sleepMilliseconds: $this->retrySleepMs,
                when: static fn (Throwable $exception): bool => $exception instanceof ConnectionException
                    || ($exception->getCode() === 429 || $exception->getCode() >= 500),
                throw: false,
            );
        }

        return $request;
    }

    private function buildPath(string $path): string
    {
        $version = trim($this->version, '/');
        $normalized = '/'.ltrim($path, '/');

        return '/'.$version.$normalized;
    }

    /**
     * @return array<string, mixed>
     */
    private function parseResponse(Response $response): array
    {
        if ($response->failed()) {
            throw ArsamException::fromResponse($response);
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }
}
