<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Banking;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class CardResponse
{
    /**
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $publicId,
        public ?string $trackId,
        public string $requestType,
        public InquiryStatusEnum $status,
        public ?string $code,
        public bool $matched,
        public ?string $bankName,
        public ?string $ownerName,
        public ?string $cardStatus,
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
            requestType: (string) ($data['request_type'] ?? 'card_inquiry'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            matched: (bool) ($result['matched'] ?? false),
            bankName: isset($result['bank_name']) && is_string($result['bank_name']) ? $result['bank_name'] : null,
            ownerName: isset($result['owner_name']) && is_string($result['owner_name']) ? $result['owner_name'] : null,
            cardStatus: isset($result['card_status']) && is_string($result['card_status']) ? $result['card_status'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            raw: $data,
        );
    }
}
