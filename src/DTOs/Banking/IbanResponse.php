<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Banking;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class IbanResponse
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $publicId,
        public ?string $trackId,
        public string $requestType,
        public InquiryStatusEnum $status,
        public ?string $iban,
        public ?string $bankName,
        public ?string $ownerName,
        public ?string $depositNumber,
        public bool $billable,
        public ?int $feeAmountRials,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $result */
        $result = is_array($data['result'] ?? null) ? $data['result'] : [];
        $statusRaw = isset($data['status']) && is_string($data['status']) ? $data['status'] : 'pending';

        return new self(
            publicId: (string) ($data['public_id'] ?? ''),
            trackId: isset($data['track_id']) && is_string($data['track_id']) ? $data['track_id'] : null,
            requestType: (string) ($data['request_type'] ?? 'iban'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            iban: isset($result['iban']) && is_string($result['iban']) ? $result['iban'] : null,
            bankName: isset($result['bank_name']) && is_string($result['bank_name']) ? $result['bank_name'] : null,
            ownerName: isset($result['owner_name']) && is_string($result['owner_name']) ? $result['owner_name'] : null,
            depositNumber: isset($result['deposit_number']) && is_string($result['deposit_number']) ? $result['deposit_number'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            raw: $data,
        );
    }
}
