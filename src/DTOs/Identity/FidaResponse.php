<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Identity;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class FidaResponse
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
        public ?string $fidaCode,
        public ?string $firstName,
        public ?string $lastName,
        public ?string $fatherName,
        public ?string $nationality,
        public ?string $birthDate,
        public ?string $documentStatus,
        public ?string $trackingCode,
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
        /** @var array<string, mixed> $details */
        $details = is_array($result['details'] ?? null) ? $result['details'] : [];
        $statusRaw = isset($data['status']) && is_string($data['status']) ? $data['status'] : 'pending';

        return new self(
            publicId: (string) ($data['public_id'] ?? ''),
            trackId: isset($data['track_id']) && is_string($data['track_id']) ? $data['track_id'] : null,
            requestType: (string) ($data['request_type'] ?? 'fida'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            matched: (bool) ($result['matched'] ?? false),
            fidaCode: isset($details['fida_code']) && is_string($details['fida_code']) ? $details['fida_code'] : null,
            firstName: isset($details['first_name']) && is_string($details['first_name']) ? $details['first_name'] : null,
            lastName: isset($details['last_name']) && is_string($details['last_name']) ? $details['last_name'] : null,
            fatherName: isset($details['father_name']) && is_string($details['father_name']) ? $details['father_name'] : null,
            nationality: isset($details['nationality']) && is_string($details['nationality']) ? $details['nationality'] : null,
            birthDate: isset($details['birth_date']) && is_string($details['birth_date']) ? $details['birth_date'] : null,
            documentStatus: isset($details['status']) && is_string($details['status']) ? $details['status'] : null,
            trackingCode: isset($details['tracking_code']) && is_string($details['tracking_code']) ? $details['tracking_code'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            raw: $data,
        );
    }
}
