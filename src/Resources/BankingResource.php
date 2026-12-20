<?php

declare(strict_types=1);

namespace Arsam\Laravel\Resources;

use Arsam\Laravel\ArsamClient;
use Arsam\Laravel\DTOs\Banking\CardResponse;
use Arsam\Laravel\DTOs\Banking\IbanResponse;

final readonly class BankingResource
{
    public function __construct(
        private ArsamClient $client,
    ) {}

    /**
     * Query Shetab bank card metadata and owner name.
     */
    public function card(
        string $cardNumber,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): CardResponse {
        $data = $this->client->post('/inquiries/card', [
            'card_number' => $cardNumber,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return CardResponse::fromArray($data);
    }

    /**
     * Convert a 16-digit Shetab bank card number to IBAN.
     */
    public function cardToIban(
        string $cardNumber,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): IbanResponse {
        $data = $this->client->post('/inquiries/card-to-iban', [
            'card_number' => $cardNumber,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return IbanResponse::fromArray($data);
    }

    /**
     * Query IBAN validity, bank name, and account holder name.
     */
    public function iban(
        string $iban,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): IbanResponse {
        $data = $this->client->post('/inquiries/iban', [
            'iban' => $iban,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return IbanResponse::fromArray($data);
    }

    /**
     * Match an IBAN account owner against a national ID.
     */
    public function ibanOwner(
        string $iban,
        string $nationalId,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): CardResponse {
        $data = $this->client->post('/inquiries/iban-owner', [
            'iban' => $iban,
            'national_id' => $nationalId,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return CardResponse::fromArray($data);
    }

    /**
     * Match a bank card number against a mobile number.
     */
    public function cardMobileMatch(
        string $cardNumber,
        string $mobile,
        ?string $trackId = null,
        ?string $idempotencyKey = null,
    ): CardResponse {
        $data = $this->client->post('/inquiries/card-mobile-match', [
            'card_number' => $cardNumber,
            'mobile' => $mobile,
            'track_id' => $trackId,
        ], $idempotencyKey);

        return CardResponse::fromArray($data);
    }
}
