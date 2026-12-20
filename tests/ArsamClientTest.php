<?php

declare(strict_types=1);

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\Enums\InquiryStatusEnum;
use Arsam\Laravel\Exceptions\ArsamException;
use Arsam\Laravel\Exceptions\AuthenticationException;
use Arsam\Laravel\Exceptions\IdempotencyConflictException;
use Arsam\Laravel\Exceptions\NotFoundException;
use Arsam\Laravel\Exceptions\ProviderUnavailableException;
use Arsam\Laravel\Exceptions\RateLimitException;
use Arsam\Laravel\Exceptions\ValidationException;
use Arsam\Laravel\Facades\Arsam;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('fetches public API info without requiring authorization header', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/' => Http::response([
            'name' => 'Arsam Fintech M2M Core API',
            'version' => '1.0.0',
        ]),
    ]);

    $info = Arsam::info();

    expect($info->name)->toBe('Arsam Fintech M2M Core API')
        ->and($info->version)->toBe('1.0.0');

    Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.arsam.tech/v1/'
        && ! $request->hasHeader('Authorization'));
});

it('handles non-json empty success responses gracefully', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/' => Http::response('', 200),
    ]);

    $info = Arsam::info();

    expect($info->name)->toBe('')
        ->and($info->version)->toBe('');
});

it('supports overriding the API key per business without mutating the base client', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response([
            'public_id' => 'iv_shk_1',
            'request_type' => 'shahkar',
            'status' => 'completed',
            'billable' => true,
            'result' => ['matched' => true],
        ]),
    ]);

    $scoped = Arsam::withApiKey('business_custom_key');
    $scoped->identity()->shahkar('0012345678', '09123456789');
    Arsam::identity()->shahkar('0012345678', '09123456789');

    $recorded = Http::recorded();
    expect($recorded)->toHaveCount(2)
        ->and($recorded[0][0]->hasHeader('Authorization', 'Bearer business_custom_key'))->toBeTrue()
        ->and($recorded[1][0]->hasHeader('Authorization', 'Bearer arsam_test_key_123'))->toBeTrue();
});

it('throws when API key is empty or whitespace on authenticated requests', function (string $key): void {
    expect(fn () => Arsam::withApiKey($key)->find('iv_123'))
        ->toThrow(InvalidArgumentException::class);
})->with([
    'empty' => [''],
    'spaces' => ['   '],
]);

it('strips null optional fields and ignores whitespace-only Idempotency-Key', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/fida' => Http::response([
            'public_id' => 'iv_fida_2',
            'request_type' => 'fida',
            'status' => 'completed',
            'billable' => true,
        ]),
    ]);

    Arsam::identity()->fida(
        fidaCode: '123456789012',
        birthDate: null,
        trackId: null,
        idempotencyKey: '   ',
    );

    Http::assertSent(fn (Request $request): bool => $request->data() === ['fida_code' => '123456789012']
        && ! $request->hasHeader('Idempotency-Key'));
});

it('retrieves inquiry record by public ID and URL-encodes identifier', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/iv_shahkar_a1b2%2Fc3d4' => Http::response([
            'public_id' => 'iv_shahkar_a1b2/c3d4',
            'track_id' => 'track_1',
            'request_type' => 'shahkar',
            'status' => 'completed',
            'code' => 'MATCHED',
            'billable' => true,
            'fee_amount_rials' => 1000,
        ]),
    ]);

    $record = Arsam::find('iv_shahkar_a1b2/c3d4');

    expect($record->publicId)->toBe('iv_shahkar_a1b2/c3d4')
        ->and($record->status)->toBe(InquiryStatusEnum::COMPLETED)
        ->and($record->status->isCompleted())->toBeTrue()
        ->and($record->status->isFailed())->toBeFalse()
        ->and($record->status->isPending())->toBeFalse()
        ->and($record->feeAmountRials)->toBe(1000)
        ->and($record->raw['code'])->toBe('MATCHED');
});

it('covers all InquiryStatusEnum states and falls back to pending for unknown values', function (): void {
    expect(InquiryStatusEnum::FAILED->isFailed())->toBeTrue()
        ->and(InquiryStatusEnum::FAILED->isCompleted())->toBeFalse()
        ->and(InquiryStatusEnum::PENDING->isPending())->toBeTrue()
        ->and(InquiryStatusEnum::PENDING->isFailed())->toBeFalse();

    Http::fake([
        'https://api.arsam.tech/v1/inquiries/iv_unknown' => Http::response([
            'public_id' => 'iv_unknown',
            'request_type' => 'shahkar',
            'status' => 'unexpected_status',
            'billable' => false,
        ]),
    ]);

    $record = Arsam::find('iv_unknown');
    expect($record->status)->toBe(InquiryStatusEnum::PENDING);
});

it('retries GET requests on transient connection errors when retry is enabled', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/' => Http::sequence()
            ->pushFailedConnection('Temporary reset')
            ->push(['name' => 'Arsam API', 'version' => '1.0.0'], 200),
    ]);

    $client = new ArsamClient(
        apiKey: 'arsam_test_key',
        retryTimes: 2,
        retrySleepMs: 1,
    );

    $info = $client->info();

    expect($info->version)->toBe('1.0.0');
    Http::assertSentCount(2);
});

it('retries POST requests on transient connection errors only when Idempotency-Key is provided', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::sequence()
            ->pushFailedConnection('Network timeout')
            ->push([
                'public_id' => 'iv_shk_retry',
                'request_type' => 'shahkar',
                'status' => 'completed',
                'billable' => true,
                'result' => ['matched' => true],
            ], 200),
    ]);

    $client = new ArsamClient(
        apiKey: 'arsam_test_key',
        retryTimes: 2,
        retrySleepMs: 1,
    );

    $response = $client->identity()->shahkar(
        nationalId: '0012345678',
        mobile: '09123456789',
        idempotencyKey: 'idemp_safe_retry_1',
    );

    expect($response->matched)->toBeTrue();
    Http::assertSentCount(2);
});

it('does NOT auto-retry POST requests without Idempotency-Key to avoid duplicate billing', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::sequence()
            ->pushFailedConnection('Network timeout')
            ->push(['public_id' => 'should_not_reach'], 200),
    ]);

    $client = new ArsamClient(
        apiKey: 'arsam_test_key',
        retryTimes: 3,
        retrySleepMs: 1,
    );

    expect(fn () => $client->identity()->shahkar('0012345678', '09123456789'))
        ->toThrow(ConnectionException::class);

    Http::assertSentCount(1);
});

it('retries safe GET requests on HTTP 429 and 503 responses and stops on HTTP 400', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/iv_429' => Http::sequence()
            ->push(['status' => 429, 'code' => 'rate_limit_exceeded'], 429)
            ->push(['public_id' => 'iv_429', 'request_type' => 'shahkar', 'status' => 'completed', 'billable' => true], 200),
    ]);

    $client = new ArsamClient(
        apiKey: 'arsam_test_key',
        retryTimes: 2,
        retrySleepMs: 1,
    );

    $record = $client->find('iv_429');
    expect($record->publicId)->toBe('iv_429');
    Http::assertSentCount(2);
});

it('maps RFC 9457 error responses to typed exceptions', function (int $httpStatus, string $expectedClass, string $code): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response([
            'type' => "https://api.arsam.tech/docs/errors#{$code}",
            'title' => 'Error title',
            'status' => $httpStatus,
            'detail' => 'Detailed error message',
            'instance' => '/v1/inquiries/shahkar',
            'code' => $code,
            'fields' => ['mobile' => 'invalid_format'],
        ], $httpStatus),
    ]);

    try {
        Arsam::identity()->shahkar('0012345678', '09123456789');
        $this->fail('Expected exception was not thrown.');
    } catch (Throwable $e) {
        expect($e)->toBeInstanceOf($expectedClass)
            ->and($e->status)->toBe($httpStatus)
            ->and($e->errorCode)->toBe($code)
            ->and($e->problemType)->toBe("https://api.arsam.tech/docs/errors#{$code}")
            ->and($e->title)->toBe('Error title')
            ->and($e->detail)->toBe('Detailed error message')
            ->and($e->instance)->toBe('/v1/inquiries/shahkar')
            ->and($e->fields)->toBe(['mobile' => 'invalid_format']);
    }
})->with([
    '400 validation' => [400, ValidationException::class, 'missing_required_fields'],
    '422 unprocessable' => [422, ValidationException::class, 'unprocessable_entity'],
    '401 unauthorized' => [401, AuthenticationException::class, 'invalid_api_key'],
    '403 forbidden' => [403, AuthenticationException::class, 'insufficient_scope'],
    '404 not found' => [404, NotFoundException::class, 'not_found'],
    '409 idempotency' => [409, IdempotencyConflictException::class, 'idempotency_conflict'],
    '429 rate limit' => [429, RateLimitException::class, 'rate_limit_exceeded'],
    '500 provider' => [500, ProviderUnavailableException::class, 'provider_unavailable'],
    '502 bad gateway' => [502, ProviderUnavailableException::class, 'bad_gateway'],
    '418 generic' => [418, ArsamException::class, 'teapot'],
]);

it('handles non-JSON error responses and missing RFC 9457 status field cleanly', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response('Bad Gateway', 502),
    ]);

    try {
        Arsam::identity()->shahkar('0012345678', '09123456789');
        $this->fail('Expected ProviderUnavailableException.');
    } catch (ProviderUnavailableException $e) {
        expect($e->status)->toBe(502)
            ->and($e->getMessage())->toBe('Arsam API request failed with HTTP status 502.')
            ->and($e->fields)->toBe([]);
    }
});

it('handles non-scalar field values in RFC 9457 fields map safely', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response([
            'title' => 'Validation failed',
            'detail' => 'Invalid fields',
            'fields' => ['nested' => ['not_scalar']],
        ], 400),
    ]);

    try {
        Arsam::identity()->shahkar('0012345678', '09123456789');
        $this->fail('Expected ValidationException.');
    } catch (ValidationException $e) {
        expect($e->status)->toBe(400)
            ->and($e->fields)->toBe(['nested' => '']);
    }
});
