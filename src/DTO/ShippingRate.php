<?php

namespace Jne\DTO;

/**
 * Data Transfer Object untuk tarif pengiriman JNE
 */
class ShippingRate
{
    public function __construct(
        public readonly string $serviceName,
        public readonly string $serviceType,
        public readonly int $price,
        public readonly string $etd,
        public readonly ?string $description = null
    ) {}

    /**
     * Create ShippingRate from parsed HTML data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            serviceName: $data['service_name'] ?? '',
            serviceType: $data['service_type'] ?? '',
            price: $data['price'] ?? 0,
            etd: $data['etd'] ?? '',
            description: $data['description'] ?? null
        );
    }

    /**
     * Get formatted price (IDR)
     */
    public function getFormattedPrice(): string
    {
        return 'IDR ' . number_format($this->price, 0, ',', '.');
    }

    /**
     * Convert to array
     */
    public function toArray(): array
    {
        return [
            'service_name' => $this->serviceName,
            'service_type' => $this->serviceType,
            'price' => $this->price,
            'price_formatted' => $this->getFormattedPrice(),
            'etd' => $this->etd,
            'description' => $this->description,
        ];
    }
}
