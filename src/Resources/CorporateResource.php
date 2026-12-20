<?php

declare(strict_types=1);

namespace Arsam\Laravel\Resources;

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\DTOs\Corporate\CompanyInfoResponse;
use Arsam\Laravel\DTOs\Corporate\CompanySignatureResponse;

final readonly class CorporateResource
{
    public function __construct(
        private ArsamClient $client,
    ) {}

    /**
     * Query legal entity registration details (KYB).
     */
    public function companyInfo(
        string $nationalId,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): CompanyInfoResponse {
        $data = $this->client->post('/inquiries/company-info', [
            'national_id' => $nationalId,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return CompanyInfoResponse::fromArray($data);
    }

    /**
     * Query authorized company signatories and board members.
     */
    public function companySignature(
        string $nationalId,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): CompanySignatureResponse {
        $data = $this->client->post('/inquiries/company-signature', [
            'national_id' => $nationalId,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return CompanySignatureResponse::fromArray($data);
    }
}
