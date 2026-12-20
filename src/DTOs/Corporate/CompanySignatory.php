<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs\Corporate;

final readonly class CompanySignatory
{
    public function __construct(
        public string $fullName,
        public string $nationalId,
        public ?string $position,
        public bool $hasSigningRight,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            fullName: (string) ($data['full_name'] ?? ''),
            nationalId: (string) ($data['national_id'] ?? ''),
            position: isset($data['position']) && is_string($data['position']) ? $data['position'] : null,
            hasSigningRight: (bool) ($data['has_signing_right'] ?? false),
        );
    }
}
