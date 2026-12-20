<?php

declare(strict_types=1);

namespace Arsam\Laravel\DTOs;

final readonly class ApiInfoResponse
{
    public function __construct(
        public string $name,
        public string $version,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            name: (string) ($data['name'] ?? ''),
            version: (string) ($data['version'] ?? ''),
        );
    }
}
