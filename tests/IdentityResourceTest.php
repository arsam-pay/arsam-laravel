<?php

declare(strict_types=1);

use Arsam\Laravel\Enums\InquiryStatusEnum;
use Arsam\Laravel\Facades\Arsam;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

it('verifies Shahkar match with Idempotency-Key header', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/shahkar' => Http::response([
            'public_id' => 'iv_shahkar_a1b2c3d4',
            'track_id' => 'track_order_99812',
            'request_type' => 'shahkar',
            'status' => 'completed',
            'code' => 'MATCHED',
            'billable' => true,
            'fee_amount_rials' => 1000,
            'result' => [
                'matched' => true,
                'provider_code' => 'cra_shahkar',
                'latency_ms' => 45,
                'details' => [
                    'matched' => true,
                    'operator' => 'همراه اول',
                    'tracking_code' => 'SIM-SHK-8f2b1a',
                ],
            ],
        ]),
    ]);

    $response = Arsam::identity()->shahkar(
        nationalId: '0012345678',
        mobile: '09123456789',
        trackId: 'track_order_99812',
        idempotencyKey: 'idemp_shk_123',
    );

    expect($response->matched)->toBeTrue()
        ->and($response->operator)->toBe('همراه اول')
        ->and($response->status)->toBe(InquiryStatusEnum::COMPLETED)
        ->and($response->latencyMs)->toBe(45);

    Http::assertSent(fn (Request $request): bool => $request->hasHeader('Idempotency-Key', 'idemp_shk_123')
        && $request->data() === [
            'national_id' => '0012345678',
            'mobile' => '09123456789',
            'track_id' => 'track_order_99812',
        ]);
});

it('queries Civil Registry KYC and national card endpoints', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/*' => Http::response([
            'public_id' => 'iv_kyc_1',
            'request_type' => 'civil_registry_kyc',
            'status' => 'completed',
            'code' => 'MATCHED',
            'billable' => true,
            'fee_amount_rials' => 1500,
            'result' => [
                'matched' => true,
                'details' => [
                    'national_id' => '0012345678',
                    'birth_date' => '1370-01-01',
                    'first_name' => 'مهدی',
                    'last_name' => 'ابراهیمی',
                    'father_name' => 'حسین',
                    'gender' => 'مرد',
                    'alive' => true,
                ],
            ],
        ]),
    ]);

    $kyc = Arsam::identity()->kyc('0012345678', '1370-01-01');
    $card = Arsam::identity()->nationalCard('0012345678', '1370-01-01');

    expect($kyc->firstName)->toBe('مهدی')
        ->and($kyc->alive)->toBeTrue()
        ->and($card->lastName)->toBe('ابراهیمی');
});

it('queries FIDA foreign national identity endpoint', function (): void {
    Http::fake([
        'https://api.arsam.tech/v1/inquiries/fida' => Http::response([
            'public_id' => 'iv_fida_1',
            'request_type' => 'fida',
            'status' => 'completed',
            'billable' => true,
            'result' => [
                'matched' => true,
                'details' => [
                    'fida_code' => '123456789012',
                    'first_name' => 'احمد',
                    'last_name' => 'حسینی',
                    'nationality' => 'افغانستان',
                    'status' => 'معتبر',
                ],
            ],
        ]),
    ]);

    $response = Arsam::identity()->fida('123456789012', '1992/04/10');

    expect($response->fidaCode)->toBe('123456789012')
        ->and($response->nationality)->toBe('افغانستان')
        ->and($response->documentStatus)->toBe('معتبر');
});
