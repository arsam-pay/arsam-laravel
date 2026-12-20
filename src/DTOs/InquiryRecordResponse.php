<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class InquiryRecordResponse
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
        public bool $billable,
        public ?int $feeAmountRials,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $statusRaw = isset($data['status']) && is_string($data['status']) ? $data['status'] : 'pending';

        return new self(
            publicId: (string) ($data['public_id'] ?? ''),
            trackId: isset($data['track_id']) && is_string($data['track_id']) ? $data['track_id'] : null,
            requestType: (string) ($data['request_type'] ?? ''),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials'])
                ? (int) $data['fee_amount_rials']
                : null,
            raw: $data,
        );
    }
}
