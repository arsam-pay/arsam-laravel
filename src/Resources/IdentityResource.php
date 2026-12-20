<?php

declare(strict_types=1);

namespace Arsam\Laravel\Resources;

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\DTOs\Identity\FidaResponse;
use Arsam\Laravel\DTOs\Identity\KycResponse;
use Arsam\Laravel\DTOs\Identity\ShahkarResponse;

final readonly class IdentityResource
{
    public function __construct(
        private ArsamClient $client,
    ) {}

    /**
     * Match mobile number ownership against national ID (Shahkar).
     */
    public function shahkar(
        string $nationalId,
        string $mobile,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): ShahkarResponse {
        $data = $this->client->post('/inquiries/shahkar', [
            'national_id' => $nationalId,
            'mobile' => $mobile,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return ShahkarResponse::fromArray($data);
    }

    /**
     * Query Civil Registry identity details (KYC).
     */
    public function kyc(
        string $nationalId,
        string $birthDate,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): KycResponse {
        $data = $this->client->post('/inquiries/kyc', [
            'national_id' => $nationalId,
            'birth_date' => $birthDate,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return KycResponse::fromArray($data);
    }

    /**
     * Query smart national card issuance status.
     */
    public function nationalCard(
        string $nationalId,
        string $birthDate,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): KycResponse {
        $data = $this->client->post('/inquiries/national-card', [
            'national_id' => $nationalId,
            'birth_date' => $birthDate,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return KycResponse::fromArray($data);
    }

    /**
     * Query foreign national universal code (FIDA).
     */
    public function fida(
        string $fidaCode,
        ?string $birthDate = null,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): FidaResponse {
        $data = $this->client->post('/inquiries/fida', [
            'fida_code' => $fidaCode,
            'birth_date' => $birthDate,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return FidaResponse::fromArray($data);
    }
}
