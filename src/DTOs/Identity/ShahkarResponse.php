<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Identity;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class ShahkarResponse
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
        public ?string $operator,
        public ?string $trackingCode,
        public bool $billable,
        public ?int $feeAmountRials,
        public ?string $providerCode,
        public ?int $latencyMs,
        public array $raw,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        /** @var array<string, mixed> $result */
        $result = is_array($data['result'] ?? null) ? $data['result'] : [];
        /** @var array<string, mixed> $details */
        $details = is_array($result['details'] ?? null) ? $result['details'] : [];
        $statusRaw = isset($data['status']) && is_string($data['status']) ? $data['status'] : 'pending';

        return new self(
            publicId: (string) ($data['public_id'] ?? ''),
            trackId: isset($data['track_id']) && is_string($data['track_id']) ? $data['track_id'] : null,
            requestType: (string) ($data['request_type'] ?? 'shahkar'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            matched: (bool) ($result['matched'] ?? $details['matched'] ?? false),
            operator: isset($details['operator']) && is_string($details['operator']) ? $details['operator'] : null,
            trackingCode: isset($details['tracking_code']) && is_string($details['tracking_code']) ? $details['tracking_code'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            providerCode: isset($result['provider_code']) && is_string($result['provider_code']) ? $result['provider_code'] : null,
            latencyMs: isset($result['latency_ms']) && is_numeric($result['latency_ms']) ? (int) $result['latency_ms'] : null,
            raw: $data,
        );
    }
}
