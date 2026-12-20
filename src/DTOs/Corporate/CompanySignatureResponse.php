<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Corporate;

use Arsam\Laravel\Enums\InquiryStatusEnum;

final readonly class CompanySignatureResponse
{
    /**
     * @param  array<int, CompanySignatory>  $signatories
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public string $publicId,
        public ?string $trackId,
        public string $requestType,
        public InquiryStatusEnum $status,
        public ?string $code,
        public bool $matched,
        public ?string $companyId,
        public ?string $companyName,
        public array $signatories,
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

        /** @var array<int, CompanySignatory> $signatories */
        $signatories = [];
        if (isset($details['signatories']) && is_array($details['signatories'])) {
            foreach ($details['signatories'] as $item) {
                if (is_array($item)) {
                    /** @var array<string, mixed> $item */
                    $signatories[] = CompanySignatory::fromArray($item);
                }
            }
        }

        return new self(
            publicId: (string) ($data['public_id'] ?? ''),
            trackId: isset($data['track_id']) && is_string($data['track_id']) ? $data['track_id'] : null,
            requestType: (string) ($data['request_type'] ?? 'company_signature'),
            status: InquiryStatusEnum::tryFrom($statusRaw) ?? InquiryStatusEnum::PENDING,
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            matched: (bool) ($result['matched'] ?? false),
            companyId: isset($details['company_id']) && is_string($details['company_id']) ? $details['company_id'] : null,
            companyName: isset($details['company_name']) && is_string($details['company_name']) ? $details['company_name'] : null,
            signatories: $signatories,
            trackingCode: isset($details['tracking_code']) && is_string($details['tracking_code']) ? $details['tracking_code'] : null,
            billable: (bool) ($data['billable'] ?? false),
            feeAmountRials: isset($data['fee_amount_rials']) && is_numeric($data['fee_amount_rials']) ? (int) $data['fee_amount_rials'] : null,
            raw: $data,
        );
    }
}
