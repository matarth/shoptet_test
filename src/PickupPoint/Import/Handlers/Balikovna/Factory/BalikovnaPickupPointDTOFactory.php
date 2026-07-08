<?php

declare(strict_types=1);

namespace App\PickupPoint\Import\Handlers\Balikovna\Factory;

use App\PickupPoint\Enum\PickupPointCarrierEnum;
use App\PickupPoint\Enum\PickupPointStatusEnum;
use App\PickupPoint\Enum\PickupPointTypeEnum;
use App\PickupPoint\Import\DTO\PickupPointImportDTO;

class BalikovnaPickupPointDTOFactory
{
    public function create(\SimpleXMLElement $element): PickupPointImportDTO
    {
        $type = str_contains(strtolower((string) $element->TYP), 'box')
            ? PickupPointTypeEnum::Box
            : PickupPointTypeEnum::Point;

        return new PickupPointImportDTO(
            externalId: $this->createExternalId($element),
            carrier: PickupPointCarrierEnum::Balikovna->value,
            type: $type,
            status: PickupPointStatusEnum::Available,
            city: (string) $element->OBEC,
            name: (string) $element->NAZEV,
            address: (string) $element->ADRESA,
            zipCode: (string) $element->PSC,
            country: 'CZ',
            latitude: (string) $element->SOUR_Y_WGS84,
            longitude: (string) $element->SOUR_X_WGS84,
        );
    }

    private function createExternalId(\SimpleXMLElement $element): string
    {
        return hash('sha256', implode('|', [
            (string) $element->PSC,
            (string) $element->NAZEV,
            (string) $element->ADRESA,
            (string) $element->SOUR_X_WGS84,
            (string) $element->SOUR_Y_WGS84,
        ]));
    }
}
