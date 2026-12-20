<?php

declare(strict_types=1);

namespace Arsam\Laravel\Resources;

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\DTOs\Postal\PostalCodeResponse;

final readonly class PostalResource
{
    public function __construct(
        private ArsamClient $client,
    ) {}

    /**
     * Query official Iranian postal address from a 10-digit postal code.
     */
    public function postalCode(
        string $postalCode,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): PostalCodeResponse {
        $data = $this->client->post('/inquiries/postal-code', [
            'postal_code' => $postalCode,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return PostalCodeResponse::fromArray($data);
    }
}
