<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\DTO;

use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;

final readonly class PickupPointImportDTO
{
    public function __construct(
        public string $externalId,
        public string $carrier,
        public PickupPointTypeEnum $type,
        public PickupPointStatusEnum $status,
        public string $city,
        public string $name,
        public string $address,
        public string $zipCode,
        public string $country,
        public string $latitude,
        public string $longitude,
        public ?string $openingHours = null,
    ) {
    }
}
