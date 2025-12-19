<?php

namespace Jne\DTO;

/**
 * Data Transfer Object untuk lokasi JNE (origin/destination)
 */
class Location
{
    public function __construct(
        public readonly string $code,
        public readonly string $label
    ) {}

    /**
     * Create Location from API response array
     */
    public static function fromArray(array $data): self
    {
        return new self(
            code: $data['code'] ?? '',
            label: $data['label'] ?? ''
        );
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'label' => $this->label,
        ];
    }
}
