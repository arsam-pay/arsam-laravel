<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Postal;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class PostalCodeResponse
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
        public ?string $province,
        public ?string $city,
        public ?string $district,
        public ?string $locality,
        public ?string $address,
        public ?string $postalCode,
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
            requestType: (string) ($data['request_type'] ?? 'postal_code'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            province: isset($result['province']) && is_string($result['province']) ? $result['province'] : null,
            city: isset($result['city']) && is_string($result['city']) ? $result['city'] : null,
            district: isset($result['district']) && is_string($result['district']) ? $result['district'] : null,
            locality: isset($result['locality']) && is_string($result['locality']) ? $result['locality'] : null,
            address: isset($result['address']) && is_string($result['address']) ? $result['address'] : null,
            postalCode: isset($result['postal_code']) && is_string($result['postal_code']) ? $result['postal_code'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            raw: $data,
        );
    }
}
